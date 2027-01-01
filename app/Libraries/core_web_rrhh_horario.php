<?php
//posme:2026-12-18
namespace App\Libraries;

use App\Models\Rrhh_Schedule_Block_Model;
use App\Models\Rrhh_Schedule_Department_Model;

/**
 * Horarios RRHH por dia con tramos (horario quebrado y turnos que pasan la medianoche).
 *
 * Formato "days" (JSON de las pantallas): {"1": [{start, end, startNextDay, endNextDay, minutes, lunch}], ... "7": []}
 * 1 = lunes .. 7 = domingo es el dia en que INICIA el turno. startNextDay / endNextDay = 1 indican que la
 * hora cae en el dia siguiente (ej. lunes 21:00 -> 03:00 termina el martes).
 *
 * Almuerzo POR DIA: lunch (minutos) del tramo solo vale cuando el dia tiene un tramo; con dos o mas tramos
 * se guarda 0 (el almuerzo es el hueco entre tramos).
 * Horas esperadas del dia: con un tramo = duracion - lunch del tramo; con dos o mas tramos = suma de los tramos.
 *
 * normalizarTramos, tramosDesdeFilas, legadoATramos y resumenSemana no consultan la base de datos;
 * horarioDepartamento y resumenColaborador si (modelos creados bajo demanda, reemplazables en pruebas).
 */
class core_web_rrhh_horario
{
    const MINUTOS_DIA       = 1440;
    const MINUTOS_SEMANA    = 10080;
    const MAX_TRAMOS_DIA    = 4;
    const MAX_MINUTOS_TRAMO = 960;

    /** @var array Dia (1 = lunes) => nombre para los mensajes. */
    private static $nombresDia = array(
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miercoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sabado',
        7 => 'Domingo'
    );

    /** @var array Dia (1 = lunes) => columna de horas de tb_rrhh_schedule_department. */
    private static $columnasDia = array(
        1 => 'hoursMon',
        2 => 'hoursTue',
        3 => 'hoursWed',
        4 => 'hoursThu',
        5 => 'hoursFri',
        6 => 'hoursSat',
        7 => 'hoursSun'
    );

    /** @var array Modelos creados bajo demanda, por nombre corto. */
    private $instancias = array();

    /**
     * Reemplaza una dependencia por nombre corto (pruebas unitarias con modelos falsos).
     * Dependencias: Rrhh_Schedule_Block_Model, Rrhh_Schedule_Department_Model, core_web_rrhh_vigencia.
     *
     * @param string $nombre Nombre corto de la clase.
     * @param object $objeto Instancia a usar.
     * @return void
     */
    function setDependencia($nombre, $objeto)
    {
        $this->instancias[(string)$nombre] = $objeto;
    }

    /**
     * Nombre del dia para mensajes.
     *
     * @param int $dayNumber 1 (lunes) .. 7 (domingo).
     * @return string
     */
    function nombreDia($dayNumber)
    {
        $dayNumber = (int)$dayNumber;
        return isset(self::$nombresDia[$dayNumber]) ? self::$nombresDia[$dayNumber] : ("Dia " . $dayNumber);
    }

    /**
     * Valida y normaliza la semana de tramos recibida de la pantalla.
     *
     * Reglas por dia: hora HH:MM valida; entrada distinta de salida; maximo 4 tramos; cada tramo dura de 1 a 960
     * minutos (16 h); en orden y sin cruzarse (si la entrada es menor que la salida anterior se toma del dia
     * siguiente); del inicio del primer tramo al fin del ultimo como maximo 24 h; el fin del ultimo tramo no puede
     * pasar el inicio del primer tramo del dia siguiente (domingo contra el lunes de la semana siguiente).
     * Debe haber al menos un dia con tramos. Los tramos con entrada y salida vacias se ignoran.
     * Almuerzo (lunch) por tramo, de 0 a 240 minutos: con un tramo en el dia debe ser menor que su duracion y se
     * descuenta; con dos o mas tramos se fuerza a 0.
     *
     * @param array $days         {"1": [{start: 'HH:MM', end: 'HH:MM', lunch: 0}], ... "7": []}
     * @param int   $lunchMinutes Obsoleto: se ignora (el almuerzo viene en cada tramo). Se conserva por compatibilidad.
     * @return array blocksByDay (formato Rrhh_Schedule_Block_Model::replaceWeek, con lunchMinutes), days (formato JSON),
     *               minutesByDay [1..7], hoursByDay [1..7] (2 decimales), weeklyMinutes, weeklyHours, workDays [int],
     *               startTime / endTime ('HH:MM:SS', primer tramo y ultimo fin del primer dia laborable),
     *               lunchMinutes (almuerzo del primer dia laborable de un solo tramo; 0 si no hay)
     * @throws \Exception Con el dia y el tramo con problema.
     */
    function normalizarTramos(array $days, $lunchMinutes = 0)
    {
        //Cabecera derivada: almuerzo del primer dia laborable con un solo tramo
        $lunchCabecera = null;

        foreach (array_keys($days) as $clave) {
            if (!is_numeric($clave) || (int)$clave < 1 || (int)$clave > 7) {
                throw new \Exception("Los dias del horario deben ser del 1 (lunes) al 7 (domingo). Actualice la pantalla (Ctrl+F5).");
            }
        }

        $blocksByDay  = array();
        $daysJson     = $this->diasVacios();
        $minutesByDay = array();
        $hoursByDay   = array();
        $workDays     = array();
        //Primer inicio y ultimo fin de cada dia, en minutos desde la medianoche del dia en que inicia
        $limites      = array();
        $weekly       = 0;

        for ($d = 1; $d <= 7; $d++) {
            $minutesByDay[$d] = 0;
            $hoursByDay[$d]   = 0.0;
            $dia              = $this->nombreDia($d);
            $tramos           = array();
            $entrada          = array_key_exists($d, $days) ? $days[$d] : (array_key_exists((string)$d, $days) ? $days[(string)$d] : array());
            if ($entrada !== null && !is_array($entrada)) {
                throw new \Exception($dia . ": formato de tramos invalido. Actualice la pantalla (Ctrl+F5).");
            }
            foreach ((array)$entrada as $tramo) {
                if (!is_array($tramo)) {
                    throw new \Exception($dia . ": formato de tramos invalido. Actualice la pantalla (Ctrl+F5).");
                }
                $start = isset($tramo["start"]) ? trim((string)$tramo["start"]) : "";
                $end   = isset($tramo["end"]) ? trim((string)$tramo["end"]) : "";
                if ($start === "" && $end === "") {
                    continue;
                }
                $lunch = isset($tramo["lunch"]) && $tramo["lunch"] !== "" ? $tramo["lunch"] : 0;
                if (is_bool($lunch) || !is_numeric($lunch) || floor((float)$lunch) != (float)$lunch || (int)$lunch < 0 || (int)$lunch > 240) {
                    throw new \Exception($dia . ", tramo " . (count($tramos) + 1) . ": el almuerzo debe ser un numero entero de 0 a 240 minutos.");
                }
                $tramos[] = array("start" => $start, "end" => $end, "lunch" => (int)$lunch);
            }
            if (count($tramos) === 0) {
                continue;
            }
            if (count($tramos) > self::MAX_TRAMOS_DIA) {
                throw new \Exception($dia . ": se permiten como maximo " . self::MAX_TRAMOS_DIA . " tramos por dia.");
            }

            $prevEnd    = null;
            $firstStart = 0;
            $suma       = 0;
            $duracion   = 0;
            $unTramo    = count($tramos) === 1;
            foreach ($tramos as $i => $tramo) {
                $n = $i + 1;
                $s = $this->minutosDeHora($tramo["start"]);
                $e = $this->minutosDeHora($tramo["end"]);
                if ($s === null) {
                    throw new \Exception($dia . ", tramo " . $n . ": la hora de entrada debe tener el formato HH:MM.");
                }
                if ($e === null) {
                    throw new \Exception($dia . ", tramo " . $n . ": la hora de salida debe tener el formato HH:MM.");
                }
                if ($s === $e) {
                    throw new \Exception($dia . ", tramo " . $n . ": la hora de entrada y la de salida no pueden ser iguales.");
                }

                //Si la salida es menor o igual que la entrada, el tramo termina al dia siguiente
                $duracion = ($e - $s + self::MINUTOS_DIA) % self::MINUTOS_DIA;
                if ($duracion > self::MAX_MINUTOS_TRAMO) {
                    throw new \Exception($dia . ", tramo " . $n . ": un tramo no puede durar mas de " . (self::MAX_MINUTOS_TRAMO / 60) . " horas.");
                }

                //Inicio absoluto: el primer tramo inicia en el dia; los siguientes, en o despues del fin anterior
                $movido = false;
                if ($prevEnd === null) {
                    $startAbs   = $s;
                    $firstStart = $s;
                } else {
                    $startAbs = $s + intdiv($prevEnd, self::MINUTOS_DIA) * self::MINUTOS_DIA;
                    if ($startAbs < $prevEnd) {
                        $startAbs += self::MINUTOS_DIA;
                        $movido    = true;
                    }
                }
                $endAbs = $startAbs + $duracion;

                if ($endAbs - $firstStart > self::MINUTOS_DIA) {
                    if ($movido) {
                        throw new \Exception($dia . ": los tramos " . ($n - 1) . " y " . $n . " se cruzan.");
                    }
                    throw new \Exception($dia . ": del inicio del primer tramo al fin del ultimo no puede pasar de 24 horas.");
                }

                //Almuerzo: solo con un tramo en el dia; con dos o mas el hueco entre tramos es el almuerzo
                $lunchTramo = $unTramo ? $tramo["lunch"] : 0;
                if ($lunchTramo > 0 && $lunchTramo >= $duracion) {
                    throw new \Exception($dia . ": el almuerzo (" . $lunchTramo . " min) debe ser menor que la duracion del tramo (" . $duracion . " min).");
                }

                $blocksByDay[$d][] = array(
                    "startTime"    => $this->horaTexto($startAbs) . ":00",
                    "startNextDay" => $startAbs >= self::MINUTOS_DIA ? 1 : 0,
                    "endTime"      => $this->horaTexto($endAbs) . ":00",
                    "endNextDay"   => $endAbs >= self::MINUTOS_DIA ? 1 : 0,
                    "lunchMinutes" => $lunchTramo
                );
                $daysJson[(string)$d][] = array(
                    "start"        => $this->horaTexto($startAbs),
                    "end"          => $this->horaTexto($endAbs),
                    "startNextDay" => $startAbs >= self::MINUTOS_DIA ? 1 : 0,
                    "endNextDay"   => $endAbs >= self::MINUTOS_DIA ? 1 : 0,
                    "minutes"      => $duracion,
                    "lunch"        => $lunchTramo
                );

                $suma   += $duracion;
                $prevEnd = $endAbs;
            }

            //Un tramo: duracion - almuerzo del tramo; dos o mas: suma de los tramos
            if ($unTramo) {
                $esperados = $duracion - $tramos[0]["lunch"];
                if ($lunchCabecera === null) {
                    $lunchCabecera = $tramos[0]["lunch"];
                }
            } else {
                $esperados = $suma;
            }

            $minutesByDay[$d] = $esperados;
            $hoursByDay[$d]   = round($esperados / 60, 2);
            $weekly          += $esperados;
            $workDays[]       = $d;
            $limites[$d]      = array("firstStart" => $firstStart, "lastEnd" => $prevEnd);
        }

        if (count($workDays) === 0) {
            throw new \Exception("Indique los tramos de al menos un dia.");
        }

        //El turno de un dia no puede invadir el del dia siguiente (domingo contra el lunes de la semana siguiente)
        foreach ($limites as $d => $limite) {
            $siguiente = $d === 7 ? 1 : $d + 1;
            if (!isset($limites[$siguiente])) {
                continue;
            }
            $finSemana    = ($d - 1) * self::MINUTOS_DIA + $limite["lastEnd"];
            $inicioSemana = ($siguiente - 1) * self::MINUTOS_DIA + $limites[$siguiente]["firstStart"] + ($d === 7 ? self::MINUTOS_SEMANA : 0);
            if ($finSemana > $inicioSemana) {
                throw new \Exception($this->nombreDia($d) . ": el ultimo tramo termina despues de que inicia el primer tramo del " . $this->nombreDia($siguiente) . ".");
            }
        }

        //Cabecera derivada (compatibilidad con el formato plano): primer dia laborable
        $primerDia = $workDays[0];
        $primero   = $blocksByDay[$primerDia][0];
        $ultimo    = $blocksByDay[$primerDia][count($blocksByDay[$primerDia]) - 1];

        return array(
            "blocksByDay"   => $blocksByDay,
            "days"          => $daysJson,
            "minutesByDay"  => $minutesByDay,
            "hoursByDay"    => $hoursByDay,
            "weeklyMinutes" => $weekly,
            "weeklyHours"   => round($weekly / 60, 2),
            "workDays"      => $workDays,
            "startTime"     => $primero["startTime"],
            "endTime"       => $ultimo["endTime"],
            "lunchMinutes"  => $lunchCabecera === null ? 0 : $lunchCabecera
        );
    }

    /**
     * Filas de tb_rrhh_schedule_block (un solo dueño, ordenadas por dayNumber y sequence) al formato "days".
     *
     * @param array $rows Objetos o arreglos con dayNumber, startTime, startNextDay, endTime, endNextDay, lunchMinutes.
     * @return array {"1": [{start, end, startNextDay, endNextDay, minutes, lunch}], ... "7": []}
     */
    function tramosDesdeFilas($rows)
    {
        $days = $this->diasVacios();
        foreach ((array)$rows as $row) {
            $row = (object)$row;
            $d   = (int)$row->dayNumber;
            if ($d < 1 || $d > 7) {
                continue;
            }
            $s = $this->minutosDeHora((string)$row->startTime);
            $e = $this->minutosDeHora((string)$row->endTime);
            if ($s === null || $e === null) {
                continue;
            }
            $startNextDay = empty($row->startNextDay) ? 0 : 1;
            $endNextDay   = empty($row->endNextDay) ? 0 : 1;
            $minutos      = ($e + $endNextDay * self::MINUTOS_DIA) - ($s + $startNextDay * self::MINUTOS_DIA);
            if ($minutos <= 0) {
                $minutos += self::MINUTOS_DIA;
            }
            $days[(string)$d][] = array(
                "start"        => $this->horaTexto($s),
                "end"          => $this->horaTexto($e),
                "startNextDay" => $startNextDay,
                "endNextDay"   => $endNextDay,
                "minutes"      => $minutos,
                "lunch"        => isset($row->lunchMinutes) ? max(0, (int)$row->lunchMinutes) : 0
            );
        }
        return $days;
    }

    /**
     * Agrupa filas de tramos por dueño.
     *
     * @param array  $rows  Resultado de get_rowBySchedules o get_rowByEntities.
     * @param string $campo 'scheduleDepartmentID' o 'entityID'.
     * @return array id (int) => lista de filas del dueño (en el mismo orden)
     */
    function agruparFilas($rows, $campo)
    {
        $result = array();
        foreach ((array)$rows as $row) {
            $row = (object)$row;
            $result[(int)$row->$campo][] = $row;
        }
        return $result;
    }

    /**
     * Horario en formato plano (antes de los tramos) a formato "days": un tramo por dia laborable.
     * Igual que el calculo de horas: si los minutos del dia = fin - inicio - almuerzo, tramo [inicio, fin]
     * con lunch = almuerzo de la cabecera; si no, [inicio, inicio + minutos] con lunch 0 (jornada corrida).
     * Asi las horas esperadas de cada dia se conservan exactas (ej. sabado de 4 h sigue en 4 h).
     * Si la hora de entrada o salida no es valida, o la salida no es mayor que la entrada, no hay tramos.
     *
     * @param string       $startTime              'HH:MM[:SS]'
     * @param string       $endTime                'HH:MM[:SS]'
     * @param int          $lunchMinutes
     * @param array|string $minutesByDayOrWorkDays Minutos por dia [1 => 480, ... 7 => 0] (horario de departamento)
     *                                             o dias laborables: CSV '1,2,3' o lista [1, 2, 3] (horario propio).
     * @return array Formato "days".
     */
    function legadoATramos($startTime, $endTime, $lunchMinutes, $minutesByDayOrWorkDays)
    {
        $days  = $this->diasVacios();
        $s     = $this->minutosDeHora((string)$startTime);
        $e     = $this->minutosDeHora((string)$endTime);
        $lunch = max(0, (int)$lunchMinutes);
        if ($s === null || $e === null || $e <= $s) {
            return $days;
        }
        $jornada = $e - $s - $lunch;

        //Dias laborables (CSV o lista desde 0) => cada dia con la jornada completa
        $minutos = array();
        if (!is_array($minutesByDayOrWorkDays) || array_key_exists(0, $minutesByDayOrWorkDays)) {
            $lista = is_array($minutesByDayOrWorkDays) ? $minutesByDayOrWorkDays : explode(",", (string)$minutesByDayOrWorkDays);
            foreach ($lista as $item) {
                $item = trim((string)$item);
                if (ctype_digit($item) && (int)$item >= 1 && (int)$item <= 7) {
                    $minutos[(int)$item] = $jornada;
                }
            }
        } else {
            foreach ($minutesByDayOrWorkDays as $d => $valor) {
                $minutos[(int)$d] = is_numeric($valor) ? (int)round((float)$valor) : 0;
            }
        }

        for ($d = 1; $d <= 7; $d++) {
            $esperados = isset($minutos[$d]) ? $minutos[$d] : 0;
            if ($esperados <= 0) {
                continue;
            }
            $completa = $esperados === $jornada;
            $fin      = $completa ? $e : min($s + $esperados, $s + self::MINUTOS_DIA);
            $days[(string)$d][] = array(
                "start"        => $this->horaTexto($s),
                "end"          => $this->horaTexto($fin),
                "startNextDay" => 0,
                "endNextDay"   => $fin >= self::MINUTOS_DIA ? 1 : 0,
                "minutes"      => $fin - $s,
                "lunch"        => $completa ? $lunch : 0
            );
        }
        return $days;
    }

    /**
     * Minutos esperados por dia guardados en un horario de departamento (columnas hoursMon .. hoursSun).
     *
     * @param object $row Fila de tb_rrhh_schedule_department.
     * @return array [1..7] => minutos (int)
     */
    function minutosPorDiaDeFila($row)
    {
        $result = array();
        foreach (self::$columnasDia as $d => $columna) {
            $result[$d] = isset($row->$columna) ? (int)round((float)$row->$columna * 60) : 0;
        }
        return $result;
    }

    /**
     * Tramos de un horario de departamento: los guardados o, si no tiene, los derivados del formato plano.
     *
     * @param object $row       Fila de tb_rrhh_schedule_department.
     * @param array  $blockRows Tramos activos de ese horario (puede ser vacio).
     * @return array days (formato "days"), legacy (true = sin tramos guardados)
     */
    function diasDeHorarioDepartamento($row, $blockRows)
    {
        if (count((array)$blockRows) > 0) {
            return array("days" => $this->tramosDesdeFilas($blockRows), "legacy" => false);
        }
        return array(
            "days"   => $this->legadoATramos($row->startTime, $row->endTime, $row->lunchMinutes, $this->minutosPorDiaDeFila($row)),
            "legacy" => true
        );
    }

    /**
     * Horas esperadas de una semana en formato "days" (sin validar; para resumenes).
     * Un tramo: duracion - lunch del tramo (minimo 0); dos o mas: suma de los tramos (el lunch no aplica).
     *
     * @param array $days         Formato "days".
     * @param int   $lunchMinutes Obsoleto: se ignora (el almuerzo viene en cada tramo). Se conserva por compatibilidad.
     * @return array minutesByDay [1..7], hoursByDay [1..7], weeklyMinutes, weeklyHours, workDays [int]
     */
    function resumenSemana(array $days, $lunchMinutes = null)
    {
        $minutesByDay = array();
        $hoursByDay   = array();
        $workDays     = array();
        $weekly       = 0;
        for ($d = 1; $d <= 7; $d++) {
            $tramos = isset($days[$d]) ? (array)$days[$d] : (isset($days[(string)$d]) ? (array)$days[(string)$d] : array());
            $suma   = 0;
            foreach ($tramos as $tramo) {
                $suma += $this->minutosTramo((array)$tramo);
            }
            $lunch            = 0;
            if (count($tramos) === 1) {
                $unico = (array)reset($tramos);
                $lunch = isset($unico["lunch"]) ? max(0, (int)$unico["lunch"]) : 0;
            }
            $esperados        = max(0, $suma - $lunch);
            $minutesByDay[$d] = $esperados;
            $hoursByDay[$d]   = round($esperados / 60, 2);
            $weekly          += $esperados;
            if ($esperados > 0) {
                $workDays[] = $d;
            }
        }
        return array(
            "minutesByDay"  => $minutesByDay,
            "hoursByDay"    => $hoursByDay,
            "weeklyMinutes" => $weekly,
            "weeklyHours"   => round($weekly / 60, 2),
            "workDays"      => $workDays
        );
    }

    /**
     * Fecha de referencia para mostrar el horario de un anio: hoy si es el anio actual; el 31 de diciembre
     * si ya paso; el 1 de enero si es futuro.
     *
     * @param int $year
     * @return string 'Y-m-d'
     */
    function fechaReferencia($year)
    {
        $year   = (int)$year;
        $actual = (int)date("Y");
        if ($year === $actual) {
            return date("Y-m-d");
        }
        return $year . ($year < $actual ? "-12-31" : "-01-01");
    }

    /**
     * Horario que aplica a un departamento en un anio: el del departamento o, si no tiene, el GENERAL (0).
     *
     * @param int $companyID
     * @param int $departamentID
     * @param int $year
     * @param string|null $fecha 'Y-m-d' del anio: vigencia que rige ese dia (null = fechaReferencia del anio).
     * @return array source ('DEPARTMENT'|'GENERAL'|null), row (fila o null), blockRows, days, legacy,
     *               weeklyHours (guardado), hoursByDay [1..7] (guardado)
     */
    function horarioDepartamento($companyID, $departamentID, $year, $fecha = null)
    {
        $departamentID   = (int)$departamentID;
        $year            = (int)$year;
        $porDepartamento = array();
        $filas           = (array)$this->obtener(Rrhh_Schedule_Department_Model::class)->get_rowByDepartmentAndYears($companyID, $departamentID, array($year));
        foreach (Rrhh_Schedule_Department_Model::pickByDate($filas, $fecha !== null ? (string)$fecha : $this->fechaReferencia($year)) as $row) {
            //isVoid: desde esa vigencia el departamento usa el GENERAL
            if (empty($row->isVoid)) {
                $porDepartamento[(int)$row->departamentID] = $row;
            }
        }

        $source = null;
        $row    = null;
        if ($departamentID > 0 && isset($porDepartamento[$departamentID])) {
            $source = "DEPARTMENT";
            $row    = $porDepartamento[$departamentID];
        } elseif (isset($porDepartamento[0])) {
            $source = "GENERAL";
            $row    = $porDepartamento[0];
        }

        if ($row === null) {
            return array(
                "source"      => null,
                "row"         => null,
                "blockRows"   => array(),
                "days"        => $this->diasVacios(),
                "legacy"      => false,
                "weeklyHours" => 0.0,
                "hoursByDay"  => $this->horasVacias()
            );
        }

        $blockRows  = (array)$this->obtener(Rrhh_Schedule_Block_Model::class)->get_rowBySchedules($companyID, array((int)$row->scheduleDepartmentID));
        $dias       = $this->diasDeHorarioDepartamento($row, $blockRows);
        $hoursByDay = array();
        foreach (self::$columnasDia as $d => $columna) {
            $hoursByDay[$d] = round((float)$row->$columna, 2);
        }
        return array(
            "source"      => $source,
            "row"         => $row,
            "blockRows"   => $blockRows,
            "days"        => $dias["days"],
            "legacy"      => $dias["legacy"],
            "weeklyHours" => round((float)$row->weeklyHours, 2),
            "hoursByDay"  => $hoursByDay
        );
    }

    /**
     * Resumen del horario de un colaborador: el propio (tramos o formato plano) y el del departamento/GENERAL,
     * y cual aplica segun scheduleSource (1 = departamento, 2 = propio).
     *
     * @param int    $companyID
     * @param object $objEmployee Fila de Employee_Model::get_rowByEntityID (trae scheduleSource y schedule*).
     * @param int    $year        Anio del horario de departamento.
     * @param string|null $fecha  'Y-m-d': horario que rige ese dia (null = hoy el del colaborador y fechaReferencia el del departamento).
     * @return array scheduleSource, appliedSource ('EMPLOYEE'|'DEPARTMENT'|'GENERAL'|null), toleranceMinutes,
     *               lunchMinutes, own {days, legacy, weeklyHours, hoursByDay}, department (horarioDepartamento),
     *               days, legacy, weeklyHours, hoursByDay (los del horario que aplica)
     */
    function resumenColaborador($companyID, $objEmployee, $year, $fecha = null)
    {
        //Horario y departamento del colaborador que rigen en la fecha
        $objEmployee    = $this->obtener(core_web_rrhh_vigencia::class)->colaboradorEnFecha($companyID, $objEmployee, $fecha !== null ? (string)$fecha : date("Y-m-d"));
        $entityID       = (int)$objEmployee->entityID;
        $scheduleSource = (isset($objEmployee->scheduleSource) && (int)$objEmployee->scheduleSource === 2) ? 2 : 1;
        $lunch          = isset($objEmployee->scheduleLunchMinutes) ? max(0, (int)$objEmployee->scheduleLunchMinutes) : 0;
        $tolerance      = isset($objEmployee->scheduleToleranceMinutes) ? max(0, (int)$objEmployee->scheduleToleranceMinutes) : 0;

        //Horario propio: tramos guardados o el formato plano de tb_employee
        $blockRows = isset($objEmployee->scheduleBlockRows) ? (array)$objEmployee->scheduleBlockRows : (array)$this->obtener(Rrhh_Schedule_Block_Model::class)->get_rowByEntity($companyID, $entityID);
        if (count($blockRows) > 0) {
            $ownDays   = $this->tramosDesdeFilas($blockRows);
            $ownLegacy = false;
        } else {
            $ownDays   = $this->legadoATramos(
                isset($objEmployee->scheduleStartTime) ? $objEmployee->scheduleStartTime : "",
                isset($objEmployee->scheduleEndTime) ? $objEmployee->scheduleEndTime : "",
                $lunch,
                isset($objEmployee->scheduleWorkDays) ? (string)$objEmployee->scheduleWorkDays : ""
            );
            $ownLegacy = true;
        }
        $ownResumen = $this->resumenSemana($ownDays, $lunch);

        $departamento = $this->horarioDepartamento($companyID, isset($objEmployee->departamentID) ? (int)$objEmployee->departamentID : 0, $fecha !== null ? (int)substr($fecha, 0, 4) : $year, $fecha);

        if ($scheduleSource === 2) {
            $applied = array("source" => "EMPLOYEE", "days" => $ownDays, "legacy" => $ownLegacy, "weeklyHours" => $ownResumen["weeklyHours"], "hoursByDay" => $ownResumen["hoursByDay"]);
        } else {
            $applied = array("source" => $departamento["source"], "days" => $departamento["days"], "legacy" => $departamento["legacy"], "weeklyHours" => $departamento["weeklyHours"], "hoursByDay" => $departamento["hoursByDay"]);
        }

        return array(
            "departamentID"    => isset($objEmployee->departamentID) ? (int)$objEmployee->departamentID : 0,
            "scheduleSource"   => $scheduleSource,
            "appliedSource"    => $applied["source"],
            "toleranceMinutes" => $tolerance,
            "lunchMinutes"     => $lunch,
            "own"              => array(
                "days"        => $ownDays,
                "legacy"      => $ownLegacy,
                "weeklyHours" => $ownResumen["weeklyHours"],
                "hoursByDay"  => $ownResumen["hoursByDay"]
            ),
            "department"       => $departamento,
            "days"             => $applied["days"],
            "legacy"           => $applied["legacy"],
            "weeklyHours"      => $applied["weeklyHours"],
            "hoursByDay"       => $applied["hoursByDay"]
        );
    }

    /* =================================================================================
       AUXILIARES
    ================================================================================= */

    /**
     * Instancia unica (por objeto) de un modelo, identificada por su nombre corto.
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
     * Semana sin tramos en formato "days".
     *
     * @return array {"1": [], ... "7": []}
     */
    private function diasVacios()
    {
        $days = array();
        for ($d = 1; $d <= 7; $d++) {
            $days[(string)$d] = array();
        }
        return $days;
    }

    /**
     * Horas en cero por dia.
     *
     * @return array [1..7] => 0.0
     */
    private function horasVacias()
    {
        $result = array();
        for ($d = 1; $d <= 7; $d++) {
            $result[$d] = 0.0;
        }
        return $result;
    }

    /**
     * Duracion en minutos de un tramo en formato "days" (usa minutes si viene; si no, start/end y los dias siguientes).
     *
     * @param array $tramo
     * @return int
     */
    private function minutosTramo(array $tramo)
    {
        if (isset($tramo["minutes"]) && is_numeric($tramo["minutes"])) {
            return max(0, (int)$tramo["minutes"]);
        }
        $s = $this->minutosDeHora(isset($tramo["start"]) ? $tramo["start"] : "");
        $e = $this->minutosDeHora(isset($tramo["end"]) ? $tramo["end"] : "");
        if ($s === null || $e === null) {
            return 0;
        }
        $minutos = ($e + (empty($tramo["endNextDay"]) ? 0 : self::MINUTOS_DIA)) - ($s + (empty($tramo["startNextDay"]) ? 0 : self::MINUTOS_DIA));
        return $minutos > 0 ? $minutos : $minutos + self::MINUTOS_DIA;
    }

    /**
     * Minutos desde medianoche de una hora 'HH:MM' o 'HH:MM:SS' (los segundos se ignoran).
     *
     * @param string $hora
     * @return int|null null si no es valida.
     */
    private function minutosDeHora($hora)
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', trim((string)$hora), $m)) {
            return null;
        }
        $h = (int)$m[1];
        $i = (int)$m[2];
        if ($h > 23 || $i > 59) {
            return null;
        }
        return $h * 60 + $i;
    }

    /**
     * Minutos absolutos (pueden pasar de 1440) a 'HH:MM' del dia correspondiente.
     *
     * @param int $minutos
     * @return string
     */
    private function horaTexto($minutos)
    {
        $minutos = ((int)$minutos % self::MINUTOS_DIA + self::MINUTOS_DIA) % self::MINUTOS_DIA;
        return sprintf("%02d:%02d", intdiv($minutos, 60), $minutos % 60);
    }
}
