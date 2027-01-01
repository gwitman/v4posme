<?php
//posme:2026-12-18
namespace App\Libraries;

use App\Models\Employee_Model;
use App\Models\Rrhh_Asistencia_Model;
use App\Models\Rrhh_Schedule_Department_Model;
use App\Models\Rrhh_Schedule_Block_Model;
use App\Models\Rrhh_Holiday_Model;
use App\Models\Rrhh_Leave_Model;

/**
 * Datos para el calculo de horas trabajadas de un colaborador: lee de la base de datos las marcas,
 * el horario (propio, del departamento o GENERAL), los feriados y los permisos aplicados, y los
 * entrega a core_web_rrhh_horas::calcular.
 *
 * Se usa desde app_rrhh_horas (pantalla de horas) y app_planilla_dashboards (Inicio de Planilla).
 *
 * Cache en memoria POR INSTANCIA y por compania (sirve para recorrer muchos colaboradores en la
 * misma peticion sin repetir consultas): componentID de asistencia y de permisos, parametro
 * RRHH_HORAS_COMPENSAR_TIEMPO y RRHH_HORAS_MARGEN_JORNADA_MIN, catalogo de departamentos, feriados por
 * stateID + rango, horarios por departamentID + anios y sus tramos por dia (tb_rrhh_schedule_block).
 *
 * Turnos que pasan la medianoche: las marcas, permisos y feriados se leen de [lunes ISO de startOn - 1 dia,
 * endOn + 1 dia] para asignar cada marca a su jornada (fecha de inicio del turno) y acumular el tope semanal
 * de extras desde el lunes; el calculo solo devuelve las jornadas de [startOn, endOn].
 */
class core_web_rrhh_horas_datos
{
    const ASISTENCIA_COMPONENT = 'tb_transaction_master_rrhh_asistencia';
    const LEAVE_COMPONENT      = 'tb_transaction_master_leave';

    /** @var array Cache: companyID => componentID de asistencia. */
    private $cacheAsistenciaID = array();
    /** @var array Cache: companyID => componentID de permisos (0 = el componente no existe). */
    private $cacheLeaveID      = array();
    /** @var array Cache: companyID => bool RRHH_HORAS_COMPENSAR_TIEMPO. */
    private $cacheCompensar    = array();
    /** @var array Cache: companyID => [catalogItemID => nombre del departamento]. */
    private $cacheDepartments  = array();
    /** @var array Cache: "companyID|stateID|startOn|endOn" => feriados 'Y-m-d' => nombre. */
    private $cacheFeriados     = array();
    /** @var array Cache: "companyID|departamentID|anios" => filas de horario por departamento. */
    private $cacheHorarios     = array();
    /** @var array Cache: "companyID|departamentID|anios" => scheduleDepartmentID => tramos por dia. */
    private $cacheBloques      = array();
    /** @var array Cache: companyID => int RRHH_HORAS_MARGEN_JORNADA_MIN. */
    private $cacheMargen       = array();

    /** @var array Modelos y librerias creados bajo demanda (el constructor no consulta nada), por nombre corto. */
    private $instancias        = array();

    /**
     * Instancia unica (por objeto) de un modelo o libreria, identificada por su nombre corto
     * (Employee_Model, core_web_tools...).
     *
     * @param string $clase Nombre de clase completo.
     * @return object
     */
    private function obtener($clase)
    {
        $nombre = substr($clase, strrpos($clase, "\\") + 1);
        if (!isset($this->instancias[$nombre])) {
            $this->instancias[$nombre] = new $clase();
        }
        return $this->instancias[$nombre];
    }

    /**
     * Reemplaza una dependencia por nombre corto (pruebas unitarias con modelos falsos).
     * Dependencias: Employee_Model, Rrhh_Asistencia_Model, Rrhh_Schedule_Department_Model, Rrhh_Schedule_Block_Model,
     * Rrhh_Holiday_Model, Rrhh_Leave_Model, core_web_tools, core_web_catalog, core_web_parameter, core_web_rrhh_horas,
     * core_web_rrhh_vigencia.
     *
     * @param string $nombre  Nombre corto de la clase.
     * @param object $objeto  Instancia a usar.
     * @return void
     */
    function setDependencia($nombre, $objeto)
    {
        $this->instancias[(string)$nombre] = $objeto;
    }

    /**
     * Carga en pocas consultas las vigencias de varios colaboradores (antes de recorrerlos con calcularColaborador).
     *
     * @param int   $companyID Compania de la sesion.
     * @param array $entityIDs
     * @return void
     */
    function precargarVigencias($companyID, array $entityIDs)
    {
        $this->obtener(core_web_rrhh_vigencia::class)->precargar($companyID, $entityIDs);
    }

    /**
     * componentID del componente de asistencia (cache por compania).
     *
     * @param int $companyID Compania de la sesion.
     * @return int
     * @throws \Exception Si el componente no existe.
     */
    function componentIDAsistencia($companyID)
    {
        $companyID = (int)$companyID;
        if (!isset($this->cacheAsistenciaID[$companyID])) {
            $objComponent = $this->obtener(core_web_tools::class)->getComponentIDBy_ComponentName(self::ASISTENCIA_COMPONENT);
            if (!$objComponent) {
                throw new \Exception("El componente '" . self::ASISTENCIA_COMPONENT . "' no existe.");
            }
            $this->cacheAsistenciaID[$companyID] = (int)$objComponent->componentID;
        }
        return $this->cacheAsistenciaID[$companyID];
    }

    /**
     * componentID del componente de permisos (tb_transaction_master_leave, cache por compania).
     *
     * @param int $companyID Compania de la sesion.
     * @return int 0 si el componente no existe en la instalacion.
     */
    function componentIDPermiso($companyID)
    {
        $companyID = (int)$companyID;
        if (!isset($this->cacheLeaveID[$companyID])) {
            $objComponent                   = $this->obtener(core_web_tools::class)->getComponentIDBy_ComponentName(self::LEAVE_COMPONENT);
            $this->cacheLeaveID[$companyID] = $objComponent ? (int)$objComponent->componentID : 0;
        }
        return $this->cacheLeaveID[$companyID];
    }

    /**
     * Calculo de horas de un colaborador: marcas + horario + feriados con core_web_rrhh_horas.
     * Las marcas, permisos y feriados se leen del rango extendido [lunes ISO de startOn - 1 dia, endOn + 1 dia]
     * (turnos que pasan la medianoche y tope semanal de extras); solo se devuelven las jornadas de [startOn, endOn].
     *
     * @param int         $companyID   Compania de la sesion.
     * @param int         $componentID Componente de asistencia.
     * @param int         $employeeID
     * @param int         $entityID
     * @param string      $startOn     'Y-m-d'.
     * @param string      $endOn       'Y-m-d'.
     * @param string|null $hoy         Fecha de corte 'Y-m-d' (null = hoy).
     * @return array|null {employee, summary, days}; null si el colaborador no existe.
     */
    function calcularColaborador($companyID, $componentID, $employeeID, $entityID, $startOn, $endOn, $hoy = null)
    {
        //Detalle con horario y costo por hora
        $objEmployee = $this->obtener(Employee_Model::class)->get_rowByEntityID($companyID, $entityID);
        if (!$objEmployee) {
            return null;
        }

        //Rango extendido: lunes ISO de startOn (contexto del tope semanal) - 1 dia (turno nocturno anterior) a endOn + 1 dia
        $objInicio     = \DateTime::createFromFormat("!Y-m-d", (string)$startOn);
        $objFin        = \DateTime::createFromFormat("!Y-m-d", (string)$endOn);
        $contextoDesde = $objInicio ? (clone $objInicio)->modify("-" . ((int)$objInicio->format("N") - 1) . " day")->format("Y-m-d") : (string)$startOn;
        $leerDesde     = $objInicio ? \DateTime::createFromFormat("!Y-m-d", $contextoDesde)->modify("-1 day")->format("Y-m-d") : (string)$startOn;
        $leerHasta     = $objFin ? (clone $objFin)->modify("+1 day")->format("Y-m-d") : (string)$endOn;

        //Marcas y calculo
        $marcas    = (array)$this->obtener(Rrhh_Asistencia_Model::class)->get_rowByEntityAndRange($companyID, $componentID, $entityID, $leerDesde, $leerHasta);
        $hoy       = $hoy ? (string)$hoy : date("Y-m-d");
        $vigencia  = $this->obtener(core_web_rrhh_vigencia::class);
        //Los feriados locales van por departamento del PAIS del colaborador (tb_employee.stateID)
        $stateID   = isset($objEmployee->stateID) ? (int)$objEmployee->stateID : 0;
        $years     = range((int)substr($leerDesde, 0, 4), (int)substr($leerHasta, 0, 4));
        $horario   = $this->resolverHorario($companyID, $objEmployee, $years, $this->compensarTiempo($companyID), $leerDesde, $leerHasta);
        $feriados  = $this->resolverFeriados($companyID, $stateID, $leerDesde, $leerHasta);
        $permisos  = $this->resolverPermisos($companyID, $entityID, $leerDesde, $leerHasta);
        $resultado = $this->obtener(core_web_rrhh_horas::class)->calcular($marcas, $horario, $startOn, $endOn, $vigencia->costos($companyID, $objEmployee), $hoy, $feriados, $permisos, $contextoDesde, $this->margenJornada($companyID));

        //Horario para la vista (HH:MM): el principal y el de cada anio del rango
        $hourCost  = (float)$vigencia->colaboradorEnFecha($companyID, $objEmployee, max((string)$startOn, min($hoy, (string)$endOn)))->hourCost;
        $schedule  = $resultado["schedule"] !== null ? $this->scheduleVista($resultado["schedule"], $hourCost) : null;
        $schedules = array();
        foreach ($resultado["schedules"] as $year => $item) {
            $schedules[(string)$year] = $item !== null ? $this->scheduleVista($item, $hourCost) : null;
        }

        //Periodos del rango con distinto horario o costo por hora (vacios si solo rige uno)
        $periods   = array();
        foreach (count($resultado["schedulePeriods"]) > 1 ? $resultado["schedulePeriods"] : array() as $periodo) {
            $costoPeriodo = (float)$vigencia->colaboradorEnFecha($companyID, $objEmployee, $periodo["to"])->hourCost;
            $periods[]    = array(
                "from"     => $periodo["from"],
                "to"       => $periodo["to"],
                "schedule" => $periodo["schedule"] !== null ? $this->scheduleVista($periodo["schedule"], $costoPeriodo) : null
            );
        }
        $hourCosts = array();
        foreach (count($resultado["hourCosts"]) > 1 ? $resultado["hourCosts"] : array() as $periodo) {
            $hourCosts[] = array("from" => $periodo["from"], "to" => $periodo["to"], "hourCost" => round($periodo["hourCost"], 2));
        }

        return array(
            "employee" => array(
                "employeeID" => $employeeID,
                "entityID"   => $entityID,
                "code"       => (string)$objEmployee->employeNumber,
                "name"       => trim((string)$objEmployee->firstName . " " . (string)$objEmployee->lastName),
                "hourCost"   => round($hourCost, 2),
                "schedule"   => $schedule,
                "schedules"  => (object)$schedules,
                "schedulePeriods" => $periods,
                "hourCosts"  => $hourCosts
            ),
            "summary"  => $resultado["summary"],
            "days"     => $resultado["days"]
        );
    }

    /**
     * Dias (con decimales) de un permiso segun el horario del colaborador (core_web_rrhh_horas::diasPermiso).
     * El horario solo se lee si el permiso es por horas. Si no se puede leer (instalacion sin las tablas de
     * horarios) se usa el dia habil de 8 horas.
     *
     * @param int         $companyID Compania de la sesion.
     * @param int         $entityID  entityID del colaborador.
     * @param string|null $start     Inicio 'Y-m-d H:i:s'.
     * @param string|null $end       Fin 'Y-m-d H:i:s'.
     * @return float
     */
    function diasPermiso($companyID, $entityID, $start, $end)
    {
        $start   = (string)$start;
        $end     = (string)$end;
        $horario = null;
        $porHora = substr($start, 11) !== "00:00:00" || substr($end, 11) !== "00:00:00";
        if ($start !== "" && $end !== "" && $end > $start && $porHora) {
            try {
                $objEmployee = $this->obtener(Employee_Model::class)->get_rowByEntityID($companyID, $entityID);
                if ($objEmployee) {
                    //Desde un dia antes: el turno anterior puede pasar la medianoche
                    $desde   = date("Y", strtotime(substr($start, 0, 10) . " -1 day"));
                    $horario = $this->resolverHorario($companyID, $objEmployee, range((int)$desde, (int)substr($end, 0, 4)), false, date("Y-m-d", strtotime(substr($start, 0, 10) . " -1 day")), substr($end, 0, 10));
                }
            } catch (\Throwable $ex) {
                log_message("error", "diasPermiso: no se pudo leer el horario del colaborador " . (int)$entityID . ": " . $ex->getMessage());
                $horario = null;
            }
        }
        return $this->obtener(core_web_rrhh_horas::class)->diasPermiso($horario, $start, $end);
    }

    /**
     * Horario a usar en cada fecha del rango. Sin vigencias devuelve lo mismo que horarioPorAnio (plano o por anio).
     * Con vigencias (historial del colaborador u horarios de departamento / GENERAL que empiezan a mitad de anio)
     * agrega 'periods': un corte por cada fecha en que cambia algo, resuelto con los datos que regian ese dia.
     *
     * @param int         $companyID   Compania de la sesion.
     * @param object      $objEmployee Fila de Employee_Model::get_rowByEntityID.
     * @param array       $years       Anios del rango consultado.
     * @param bool        $compensar   Parametro RRHH_HORAS_COMPENSAR_TIEMPO.
     * @param string|null $desde       'Y-m-d' inicio del rango (null = 1 de enero del primer anio).
     * @param string|null $hasta       'Y-m-d' fin del rango (null = 31 de diciembre del ultimo anio).
     * @return array|null Horario plano, ['byYear' => ..., 'default' => ...] o ademas
     *                    'periods' => [['from' => 'Y-m-d', 'schedule' => horario|null], ...].
     */
    function resolverHorario($companyID, $objEmployee, array $years, $compensar = false, $desde = null, $hasta = null)
    {
        $vigencia  = $this->obtener(core_web_rrhh_vigencia::class);
        $historial = $vigencia->historial($companyID, isset($objEmployee->entityID) ? (int)$objEmployee->entityID : 0);
        $fechas    = array();
        $deptos    = array(isset($objEmployee->departamentID) ? (int)$objEmployee->departamentID : 0);
        foreach ($historial["schedules"] as $row) {
            $fechas[] = $row->validFrom;
        }
        foreach ($historial["departamentID"] as $row) {
            $fechas[] = $row->validFrom;
            $deptos[] = (int)$row->fieldValue;
        }
        $conVigencias = !empty($fechas);

        //Horario propio valido sin historial: no depende del departamento
        if (!$conVigencias && (!isset($objEmployee->scheduleSource) || (int)$objEmployee->scheduleSource === 2)) {
            $horario = $this->horarioPorAnio($companyID, $objEmployee, $years, $compensar);
            if (!array_key_exists("byYear", (array)$horario)) {
                return $horario;
            }
        }

        foreach (array_unique($deptos) as $departamentID) {
            foreach ($this->horariosDepartamento($companyID, $departamentID, $years) as $row) {
                $fecha        = Rrhh_Schedule_Department_Model::dateFrom($row);
                $fechas[]     = $fecha;
                $conVigencias = $conVigencias || !empty($row->isVoid) || substr($fecha, 4) !== "-01-01";
            }
        }
        if (!$conVigencias) {
            return $this->horarioPorAnio($companyID, $objEmployee, $years, $compensar);
        }

        $desde = $desde !== null ? (string)$desde : min($years) . "-01-01";
        $hasta = $hasta !== null ? (string)$hasta : max($years) . "-12-31";
        foreach ($years as $year) {
            $fechas[] = $year . "-01-01";
        }
        $cortes = array($desde);
        foreach ($fechas as $fecha) {
            if ($fecha > $desde && $fecha <= $hasta) {
                $cortes[] = $fecha;
            }
        }
        $cortes = array_values(array_unique($cortes));
        sort($cortes);

        $periods = array();
        $byYear  = array_fill_keys($years, null);
        foreach ($cortes as $corte) {
            $year    = (int)substr($corte, 0, 4);
            $horario = $this->horarioPorAnio($companyID, $vigencia->colaboradorEnFecha($companyID, $objEmployee, $corte), array($year), $compensar, $corte);
            if (is_array($horario) && array_key_exists("byYear", $horario)) {
                $horario = $horario["byYear"][$year];
            }
            $byYear[$year] = $horario;
            if (empty($periods) || $periods[count($periods) - 1]["schedule"] != $horario) {
                $periods[] = array("from" => $corte, "schedule" => $horario);
            }
        }
        return array(
            "byYear"  => $byYear,
            "default" => null,
            "periods" => $periods
        );
    }

    /**
     * Horario a usar por anio segun la precedencia:
     * - scheduleSource = 2 con horario propio valido (plano valido o con tramos): el propio (formato plano).
     * - Si no, por anio: el del departamento; si no, el GENERAL (departamentID 0); si no, el propio si existe; si no, null.
     * Los tramos por dia (tb_rrhh_schedule_block) van en la clave blocksByDay del horario, en minutos desde las 00:00
     * de la jornada (start = startTime + 1440 * startNextDay; end = endTime + 1440 * endNextDay). Los del departamento
     * y GENERAL se leen en UNA consulta para todos los anios; los del propio se leen solo si el propio puede aplicar
     * (scheduleSource = 2 o algun anio sin horario de departamento / GENERAL). Si nunca aplica, 'default' lleva
     * el propio plano sin tramos (no se usa: todos los anios del rango vienen en byYear).
     *
     * @param int    $companyID   Compania de la sesion.
     * @param object $objEmployee Fila de Employee_Model::get_rowByEntityID.
     * @param array  $years       Anios del rango consultado.
     * @param bool   $compensar   Parametro RRHH_HORAS_COMPENSAR_TIEMPO (compensar en el dia lo que falta).
     * @param string|null $fecha  'Y-m-d': usa la vigencia de departamento / GENERAL que rige ese dia (null = sin vigencias).
     * @return array|null Horario plano o ['byYear' => [anio => horario|null], 'default' => horario|null].
     */
    private function horarioPorAnio($companyID, $objEmployee, array $years, $compensar = false, $fecha = null)
    {
        //El horario propio perdona la tolerancia de entrada igual que el del departamento
        $propio = array(
            "startTime"        => (string)$objEmployee->scheduleStartTime,
            "endTime"          => (string)$objEmployee->scheduleEndTime,
            "toleranceMin"     => (int)$objEmployee->scheduleToleranceMinutes,
            "lunchMin"         => (int)$objEmployee->scheduleLunchMinutes,
            "workDays"         => (string)$objEmployee->scheduleWorkDays,
            "forgiveTolerance" => true,
            "compensateTime"   => $compensar,
            "source"           => "EMPLOYEE"
        );
        $propioPlano    = $this->horarioValido($propio["startTime"], $propio["endTime"]);
        $propioValido   = $propioPlano;
        $propioCargado  = false;
        $entityID       = isset($objEmployee->entityID) ? (int)$objEmployee->entityID : 0;
        //Tramos del horario propio: se leen una sola vez y solo cuando el propio puede aplicar
        $cargarPropio   = function () use (&$propio, &$propioValido, &$propioCargado, $propioPlano, $companyID, $entityID, $objEmployee) {
            if ($propioCargado) {
                return;
            }
            $propioCargado = true;
            //Con historial, los tramos son los de la version que rige en la fecha
            if (isset($objEmployee->scheduleBlockRows)) {
                $bloques   = $this->bloquesPorDia($objEmployee->scheduleBlockRows);
            } else {
                $bloques   = $entityID > 0 ? $this->bloquesPorDia((array)$this->obtener(Rrhh_Schedule_Block_Model::class)->get_rowByEntity($companyID, $entityID)) : array();
            }
            if (!empty($bloques)) {
                $propio["blocksByDay"] = $bloques;
            }
            $propioValido = $propioPlano || !empty($bloques);
        };

        //Sin la columna scheduleSource se conserva el comportamiento anterior (horario propio)
        $scheduleSource = isset($objEmployee->scheduleSource) ? (int)$objEmployee->scheduleSource : 2;
        if ($scheduleSource === 2) {
            $cargarPropio();
            if ($propioValido) {
                return $propio;
            }
        }

        //Horarios del departamento y GENERAL de los anios del rango, con sus tramos (una consulta para todos)
        $departamentID = isset($objEmployee->departamentID) ? (int)$objEmployee->departamentID : 0;
        $porAnio       = array();
        $filas         = $this->horariosDepartamento($companyID, $departamentID, $years);
        foreach ($fecha !== null ? Rrhh_Schedule_Department_Model::pickByDate($filas, $fecha) : $filas as $row) {
            //isVoid: desde esa vigencia el departamento usa el GENERAL
            if (!empty($row->isVoid)) {
                continue;
            }
            $porAnio[(int)$row->scheduleYear][(int)$row->departamentID] = $row;
        }
        $bloquesDepto  = $this->bloquesDepartamento($companyID, $departamentID, $years);

        //Nombre del departamento desde el catalogo
        $departamentos   = $this->departamentos($companyID);
        $departamentName = isset($departamentos[$departamentID]) ? $departamentos[$departamentID] : "";

        $byYear = array();
        foreach ($years as $year) {
            $candidatos = array();
            if ($departamentID > 0 && isset($porAnio[$year][$departamentID])) {
                $candidatos[] = array($porAnio[$year][$departamentID], "DEPARTMENT", $departamentName);
            }
            if (isset($porAnio[$year][0])) {
                $candidatos[] = array($porAnio[$year][0], "GENERAL", "GENERAL");
            }

            $byYear[$year] = null;
            foreach ($candidatos as $candidato) {
                list($row, $source, $name) = $candidato;
                $scheduleID = isset($row->scheduleDepartmentID) ? (int)$row->scheduleDepartmentID : 0;
                $bloques    = isset($bloquesDepto[$scheduleID]) ? $bloquesDepto[$scheduleID] : array();
                if (!$this->horarioValido((string)$row->startTime, (string)$row->endTime, $bloques)) {
                    continue;
                }
                //Horas por dia (1 = lunes) a minutos; los dias con minutos > 0 son laborables
                //(con tramos, la libreria deriva minutos y dias laborables de los tramos)
                $minutesByDay = array();
                $workDays     = array();
                foreach (array(1 => "hoursMon", 2 => "hoursTue", 3 => "hoursWed", 4 => "hoursThu", 5 => "hoursFri", 6 => "hoursSat", 7 => "hoursSun") as $d => $col) {
                    $minutesByDay[$d] = (int)round((float)$row->$col * 60);
                    if ($minutesByDay[$d] > 0) {
                        $workDays[] = $d;
                    }
                }
                $byYear[$year] = array(
                    "startTime"        => (string)$row->startTime,
                    "endTime"          => (string)$row->endTime,
                    "toleranceMin"     => (int)$row->toleranceInMinutes,
                    "toleranceInMin"   => (int)$row->toleranceInMinutes,
                    "toleranceOutMin"  => (int)$row->toleranceOutMinutes,
                    "forgiveTolerance" => true,
                    "lunchMin"         => (int)$row->lunchMinutes,
                    "workDays"         => $workDays,
                    "minutesByDay"     => $minutesByDay,
                    "maxExtraMinWeek"  => (int)round((float)$row->maxExtraHoursWeek * 60),
                    "extraHourCost"    => (float)$row->extraHourCost,
                    "extraHourFactor"  => (float)$row->extraHourFactor,
                    "compensateTime"   => $compensar,
                    "source"           => $source,
                    "departamentName"  => $name
                );
                if (!empty($bloques)) {
                    $byYear[$year]["blocksByDay"] = $bloques;
                }
                break;
            }
            //Sin horario de departamento ni GENERAL: el propio si existe
            if ($byYear[$year] === null) {
                $cargarPropio();
                $byYear[$year] = $propioValido ? $propio : null;
            }
        }

        return array(
            "byYear"  => $byYear,
            "default" => $propioValido ? $propio : null
        );
    }

    /**
     * Tramos por dia de los horarios de departamento / GENERAL de los anios dados, en una sola consulta
     * (cache por compania + departamento + anios).
     *
     * @param int   $companyID     Compania de la sesion.
     * @param int   $departamentID Departamento de la empresa (0 = sin departamento).
     * @param array $years         Anios del rango.
     * @return array scheduleDepartmentID => [dayNumber => [['start' => int, 'end' => int], ...]].
     */
    private function bloquesDepartamento($companyID, $departamentID, array $years)
    {
        $clave = (int)$companyID . "|" . (int)$departamentID . "|" . implode(",", $years);
        if (isset($this->cacheBloques[$clave])) {
            return $this->cacheBloques[$clave];
        }
        $ids = array();
        foreach ($this->horariosDepartamento($companyID, $departamentID, $years) as $row) {
            if (isset($row->scheduleDepartmentID) && (int)$row->scheduleDepartmentID > 0) {
                $ids[] = (int)$row->scheduleDepartmentID;
            }
        }
        $result = array();
        if (!empty($ids)) {
            $filas = array();
            foreach ((array)$this->obtener(Rrhh_Schedule_Block_Model::class)->get_rowBySchedules($companyID, $ids) as $row) {
                $filas[(int)$row->scheduleDepartmentID][] = $row;
            }
            foreach ($filas as $scheduleID => $lista) {
                $result[$scheduleID] = $this->bloquesPorDia($lista);
            }
        }
        $this->cacheBloques[$clave] = $result;
        return $result;
    }

    /**
     * Filas de tb_rrhh_schedule_block (ordenadas por dia y secuencia) al formato blocksByDay de la libreria:
     * minutos desde las 00:00 del dia en que inicia el turno.
     *
     * @param array $rows Filas con dayNumber, startTime, startNextDay, endTime, endNextDay y lunchMinutes.
     * @return array dayNumber => [['start' => int, 'end' => int, 'lunch' => int], ...]; vacio si no hay tramos validos.
     */
    private function bloquesPorDia(array $rows)
    {
        $result = array();
        foreach ($rows as $row) {
            $dia    = (int)$row->dayNumber;
            $inicio = $this->minutosHora((string)$row->startTime);
            $fin    = $this->minutosHora((string)$row->endTime);
            if ($dia < 1 || $dia > 7 || $inicio === null || $fin === null) {
                continue;
            }
            $inicio += 1440 * ((int)$row->startNextDay === 1 ? 1 : 0);
            $fin    += 1440 * ((int)$row->endNextDay === 1 ? 1 : 0);
            if ($fin <= $inicio) {
                continue;
            }
            //Almuerzo del tramo (la libreria solo lo usa si el dia tiene un tramo)
            $result[$dia][] = array("start" => $inicio, "end" => $fin, "lunch" => isset($row->lunchMinutes) ? max(0, (int)$row->lunchMinutes) : 0);
        }
        return $result;
    }

    /**
     * Filas de horario del departamento y del GENERAL para los anios dados (cache por compania + departamento + anios).
     *
     * @param int   $companyID     Compania de la sesion.
     * @param int   $departamentID Departamento de la empresa (0 = sin departamento).
     * @param array $years         Anios del rango.
     * @return array Filas de Rrhh_Schedule_Department_Model::get_rowByDepartmentAndYears.
     */
    private function horariosDepartamento($companyID, $departamentID, array $years)
    {
        $clave = (int)$companyID . "|" . (int)$departamentID . "|" . implode(",", $years);
        if (!isset($this->cacheHorarios[$clave])) {
            $this->cacheHorarios[$clave] = (array)$this->obtener(Rrhh_Schedule_Department_Model::class)->get_rowByDepartmentAndYears($companyID, $departamentID, $years);
        }
        return $this->cacheHorarios[$clave];
    }

    /**
     * Catalogo de departamentos de la empresa (tb_employee.departamentID), cache por compania.
     * Si un catalogItemID se repite se conserva el primero (igual que la busqueda original).
     *
     * @param int $companyID Compania de la sesion.
     * @return array catalogItemID => nombre.
     */
    private function departamentos($companyID)
    {
        $companyID = (int)$companyID;
        if (!isset($this->cacheDepartments[$companyID])) {
            $mapa = array();
            foreach ((array)$this->obtener(core_web_catalog::class)->getCatalogAllItem("tb_employee", "departamentID", $companyID) as $item) {
                $id = (int)$item->catalogItemID;
                if (!isset($mapa[$id])) {
                    $mapa[$id] = (string)$item->name;
                }
            }
            $this->cacheDepartments[$companyID] = $mapa;
        }
        return $this->cacheDepartments[$companyID];
    }

    /**
     * Feriados del rango para el colaborador: nacionales (stateID 0) y los locales de su departamento del pais.
     * Si una fecha tiene ambos, prevalece el nombre del feriado local.
     * Sin stateID (0) solo aplican los nacionales. Cache por compania + stateID + rango.
     *
     * @param int    $companyID Compania de la sesion.
     * @param int    $stateID   Departamento del pais del colaborador (tb_employee.stateID; 0 = sin dato).
     * @param string $startOn   'Y-m-d'.
     * @param string $endOn     'Y-m-d'.
     * @return array 'Y-m-d' => nombre.
     */
    function resolverFeriados($companyID, $stateID, $startOn, $endOn)
    {
        $clave = (int)$companyID . "|" . (int)$stateID . "|" . $startOn . "|" . $endOn;
        if (isset($this->cacheFeriados[$clave])) {
            return $this->cacheFeriados[$clave];
        }

        $feriados = array();
        $deLocal  = array();
        foreach ((array)$this->obtener(Rrhh_Holiday_Model::class)->get_rowByRange($companyID, $stateID, $startOn, $endOn) as $row) {
            $fecha   = substr((string)$row->holidayDate, 0, 10);
            $esLocal = (int)$row->stateID > 0;
            if (isset($feriados[$fecha]) && isset($deLocal[$fecha]) && !$esLocal) {
                continue;
            }
            $feriados[$fecha] = (string)$row->name;
            if ($esLocal) {
                $deLocal[$fecha] = true;
            }
        }

        $this->cacheFeriados[$clave] = $feriados;
        return $feriados;
    }

    /**
     * Parametro RRHH_HORAS_COMPENSAR_TIEMPO: true = la tardanza, el exceso de almuerzo y la salida temprana se
     * compensan en el mismo dia con el almuerzo no tomado y el tiempo trabajado fuera del horario.
     * Si el parametro no existe en la compania se conserva el calculo sin compensacion. Cache por compania.
     *
     * @param int $companyID Compania de la sesion.
     * @return bool
     */
    function compensarTiempo($companyID)
    {
        $companyID = (int)$companyID;
        if (isset($this->cacheCompensar[$companyID])) {
            return $this->cacheCompensar[$companyID];
        }

        try {
            $valor = strtolower(trim((string)$this->obtener(core_web_parameter::class)->getParameter("RRHH_HORAS_COMPENSAR_TIEMPO", $companyID)->value));
        } catch (\Exception $ex) {
            $this->cacheCompensar[$companyID] = false;
            return false;
        }

        $this->cacheCompensar[$companyID] = in_array($valor, array("true", "1", "si", "yes"), true);
        return $this->cacheCompensar[$companyID];
    }

    /**
     * Parametro RRHH_HORAS_MARGEN_JORNADA_MIN: minutos despues del fin de un turno que pasa la medianoche en que
     * las marcas aun pertenecen a esa jornada (p. ej. turno 21:00-03:00 con 240 = marcas hasta las 07:00 del dia
     * siguiente). Si el parametro no existe o no es numerico se usa 240. Se acota a 0..720. Cache por compania.
     *
     * @param int $companyID Compania de la sesion.
     * @return int Minutos.
     */
    function margenJornada($companyID)
    {
        $companyID = (int)$companyID;
        if (isset($this->cacheMargen[$companyID])) {
            return $this->cacheMargen[$companyID];
        }

        $margen = core_web_rrhh_horas::MARGEN_JORNADA_DEFAULT;
        try {
            $valor = trim((string)$this->obtener(core_web_parameter::class)->getParameter("RRHH_HORAS_MARGEN_JORNADA_MIN", $companyID)->value);
            if (is_numeric($valor)) {
                $margen = max(0, min(720, (int)round((float)$valor)));
            }
        } catch (\Exception $ex) {
            $margen = core_web_rrhh_horas::MARGEN_JORNADA_DEFAULT;
        }

        $this->cacheMargen[$companyID] = $margen;
        return $margen;
    }

    /**
     * Permisos APLICADOS del colaborador en el rango (pantalla app_planilla_leave), en el formato de la libreria.
     * El tipo de permiso define el pago: ratio del catalogo (1 con goce, 0 sin goce) y reference1 = VACACIONES.
     * Si el componente de permisos no existe en la instalacion no se aplica ninguno.
     *
     * @param int    $companyID Compania de la sesion.
     * @param int    $entityID  entityID del colaborador.
     * @param string $startOn   'Y-m-d'.
     * @param string $endOn     'Y-m-d'.
     * @return array start, end, name, number, paidRatio, isVacation.
     */
    function resolverPermisos($companyID, $entityID, $startOn, $endOn)
    {
        $componentID = $this->componentIDPermiso($companyID);
        if ($componentID <= 0) {
            return array();
        }

        $permisos = array();
        foreach ((array)$this->obtener(Rrhh_Leave_Model::class)->get_rowAppliedByEntityAndRange($companyID, $componentID, $entityID, $startOn, $endOn) as $row) {
            $permisos[] = array(
                "start"      => (string)$row->leaveStart,
                "end"        => $row->leaveEnd !== null ? (string)$row->leaveEnd : (string)$row->leaveStart,
                "name"       => (string)$row->leaveTypeName,
                "number"     => (string)$row->transactionNumber,
                "paidRatio"  => (float)$row->paidRatio,
                "isVacation" => (string)$row->leaveKind === "VACACIONES"
            );
        }
        return $permisos;
    }

    /**
     * Horario normalizado de la libreria convertido al formato de la vista (HH:MM, horas por dia y costo extra efectivo).
     * days = tramos de cada dia {d: [{start, startNextDay, end, endNextDay, minutes, lunch}]} en HH:MM; *NextDay = 1 indica
     * que la hora es del dia siguiente (+1). En el horario plano es el tramo unico del dia (o la jornada corrida).
     *
     * @param array $item     Horario normalizado por core_web_rrhh_horas.
     * @param float $hourCost Costo por hora del colaborador.
     * @return array
     */
    function scheduleVista(array $item, $hourCost)
    {
        //Horas por dia: minutesByDay si viene; si no, fin - inicio - almuerzo en los dias laborables
        $jornada     = max(0, $item["endMin"] - $item["startMin"] - $item["lunchMin"]);
        $hoursByDay  = array();
        for ($d = 1; $d <= 7; $d++) {
            $minutos = $item["minutesByDay"] !== null ? (int)$item["minutesByDay"][$d] : (in_array($d, $item["workDays"], true) ? $jornada : 0);
            $hoursByDay[(string)$d] = round($minutos / 60, 2);
        }
        //Costo efectivo de la hora extra: extraHourCost, o hourCost x extraHourFactor
        $extraHourCost = $item["extraHourCost"] > 0 ? (float)$item["extraHourCost"] : (float)$hourCost * $item["extraHourFactor"];

        //Tramos por dia (los mismos que usa el calculo)
        $libHoras = $this->obtener(core_web_rrhh_horas::class);
        $hhmm     = function ($minuto) {
            $minuto = (int)$minuto % 1440;
            return sprintf("%02d:%02d", intdiv($minuto, 60), $minuto % 60);
        };
        $days     = array();
        for ($d = 1; $d <= 7; $d++) {
            $lista = array();
            foreach ($libHoras->tramosDelDia($item, $d) as $tramo) {
                $lista[] = array(
                    "start"        => $hhmm($tramo[0]),
                    "startNextDay" => $tramo[0] >= 1440 ? 1 : 0,
                    "end"          => $hhmm($tramo[1]),
                    "endNextDay"   => $tramo[1] >= 1440 ? 1 : 0,
                    "minutes"      => (int)($tramo[1] - $tramo[0]),
                    "lunch"        => (int)$tramo[2]
                );
            }
            $days[(string)$d] = $lista;
        }

        return array(
            "startTime"         => substr($item["startTime"], 0, 5),
            "endTime"           => substr($item["endTime"], 0, 5),
            "toleranceMin"      => (int)$item["toleranceMin"],
            "lunchMin"          => (int)$item["lunchMin"],
            "workDays"          => $item["workDays"],
            "source"            => (string)$item["source"],
            "departamentName"   => (string)$item["departamentName"],
            "toleranceInMin"    => (int)$item["toleranceInMin"],
            "toleranceOutMin"   => (int)$item["toleranceOutMin"],
            "maxExtraHoursWeek" => round($item["maxExtraMinWeek"] / 60, 2),
            "extraHourCostFixed" => $item["extraHourCost"] > 0,
            "extraHourCost"     => round($extraHourCost, 2),
            "hoursByDay"        => (object)$hoursByDay,
            "hasBlocks"         => isset($item["blocksByDay"]) && $item["blocksByDay"] !== null,
            "days"              => (object)$days
        );
    }

    /**
     * Horario valido: hora de inicio y fin validas (HH:MM[:SS]) con fin > inicio, o con tramos por dia.
     *
     * @param string $startTime
     * @param string $endTime
     * @param array  $bloques   Tramos por dia (bloquesPorDia); con al menos uno el horario es valido.
     * @return bool
     */
    function horarioValido($startTime, $endTime, array $bloques = array())
    {
        if (!empty($bloques)) {
            return true;
        }
        $inicio = $this->minutosHora($startTime);
        $fin    = $this->minutosHora($endTime);
        return $inicio !== null && $fin !== null && $fin > $inicio;
    }

    /**
     * Minutos desde medianoche de una hora HH:MM[:SS].
     *
     * @param string $hora
     * @return int|null null si no es valida.
     */
    private function minutosHora($hora)
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', trim((string)$hora), $m) || (int)$m[1] > 23 || (int)$m[2] > 59) {
            return null;
        }
        return (int)$m[1] * 60 + (int)$m[2];
    }
}
