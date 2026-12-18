<?php
//posme:2026-12-18
namespace App\Libraries;

use App\Models\Employee_Model;
use App\Models\Rrhh_Asistencia_Model;
use App\Models\Rrhh_Schedule_Department_Model;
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
 * RRHH_HORAS_COMPENSAR_TIEMPO, catalogo de departamentos, feriados por stateID + rango y horarios
 * por departamentID + anios.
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
     * Dependencias: Employee_Model, Rrhh_Asistencia_Model, Rrhh_Schedule_Department_Model, Rrhh_Holiday_Model,
     * Rrhh_Leave_Model, core_web_tools, core_web_catalog, core_web_parameter, core_web_rrhh_horas.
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

        //Marcas y calculo
        $marcas    = (array)$this->obtener(Rrhh_Asistencia_Model::class)->get_rowByEntityAndRange($companyID, $componentID, $entityID, $startOn, $endOn);
        $hourCost  = (float)$objEmployee->hourCost;
        //Los feriados locales van por departamento del PAIS del colaborador (tb_employee.stateID)
        $stateID   = isset($objEmployee->stateID) ? (int)$objEmployee->stateID : 0;
        $years     = range((int)substr($startOn, 0, 4), (int)substr($endOn, 0, 4));
        $horario   = $this->resolverHorario($companyID, $objEmployee, $years, $this->compensarTiempo($companyID));
        $feriados  = $this->resolverFeriados($companyID, $stateID, $startOn, $endOn);
        $permisos  = $this->resolverPermisos($companyID, $entityID, $startOn, $endOn);
        $resultado = $this->obtener(core_web_rrhh_horas::class)->calcular($marcas, $horario, $startOn, $endOn, $hourCost, $hoy ? (string)$hoy : date("Y-m-d"), $feriados, $permisos);

        //Horario para la vista (HH:MM): el principal y el de cada anio del rango
        $schedule  = $resultado["schedule"] !== null ? $this->scheduleVista($resultado["schedule"], $hourCost) : null;
        $schedules = array();
        foreach ($resultado["schedules"] as $year => $item) {
            $schedules[(string)$year] = $item !== null ? $this->scheduleVista($item, $hourCost) : null;
        }

        return array(
            "employee" => array(
                "employeeID" => $employeeID,
                "entityID"   => $entityID,
                "code"       => (string)$objEmployee->employeNumber,
                "name"       => trim((string)$objEmployee->firstName . " " . (string)$objEmployee->lastName),
                "hourCost"   => round($hourCost, 2),
                "schedule"   => $schedule,
                "schedules"  => (object)$schedules
            ),
            "summary"  => $resultado["summary"],
            "days"     => $resultado["days"]
        );
    }

    /**
     * Horario a usar por anio segun la precedencia:
     * - scheduleSource = 2 con horario propio valido: el propio (formato plano, igual que antes).
     * - Si no, por anio: el del departamento; si no, el GENERAL (departamentID 0); si no, el propio si existe; si no, null.
     *
     * @param int    $companyID   Compania de la sesion.
     * @param object $objEmployee Fila de Employee_Model::get_rowByEntityID.
     * @param array  $years       Anios del rango consultado.
     * @param bool   $compensar   Parametro RRHH_HORAS_COMPENSAR_TIEMPO (compensar en el dia lo que falta).
     * @return array|null Horario plano o ['byYear' => [anio => horario|null], 'default' => horario|null].
     */
    function resolverHorario($companyID, $objEmployee, array $years, $compensar = false)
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
        $propioValido   = $this->horarioValido($propio["startTime"], $propio["endTime"]);
        //Sin la columna scheduleSource se conserva el comportamiento anterior (horario propio)
        $scheduleSource = isset($objEmployee->scheduleSource) ? (int)$objEmployee->scheduleSource : 2;
        if ($scheduleSource === 2 && $propioValido) {
            return $propio;
        }

        //Horarios del departamento y GENERAL de los anios del rango
        $departamentID = isset($objEmployee->departamentID) ? (int)$objEmployee->departamentID : 0;
        $porAnio       = array();
        foreach ($this->horariosDepartamento($companyID, $departamentID, $years) as $row) {
            $porAnio[(int)$row->scheduleYear][(int)$row->departamentID] = $row;
        }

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

            $byYear[$year] = $propioValido ? $propio : null;
            foreach ($candidatos as $candidato) {
                list($row, $source, $name) = $candidato;
                if (!$this->horarioValido((string)$row->startTime, (string)$row->endTime)) {
                    continue;
                }
                //Horas por dia (1 = lunes) a minutos; los dias con minutos > 0 son laborables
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
                break;
            }
        }

        return array(
            "byYear"  => $byYear,
            "default" => $propioValido ? $propio : null
        );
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
            "extraHourCost"     => round($extraHourCost, 2),
            "hoursByDay"        => (object)$hoursByDay
        );
    }

    /**
     * Hora de inicio y fin validas (HH:MM[:SS]) con fin > inicio.
     *
     * @param string $startTime
     * @param string $endTime
     * @return bool
     */
    function horarioValido($startTime, $endTime)
    {
        $minutos = function ($hora) {
            if (!preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', trim((string)$hora), $m) || (int)$m[1] > 23 || (int)$m[2] > 59) {
                return null;
            }
            return (int)$m[1] * 60 + (int)$m[2];
        };
        $inicio = $minutos($startTime);
        $fin    = $minutos($endTime);
        return $inicio !== null && $fin !== null && $fin > $inicio;
    }
}
