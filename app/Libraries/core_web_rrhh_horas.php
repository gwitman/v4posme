<?php
//posme:2026-12-17
namespace App\Libraries;

/**
 * Calculo de horas trabajadas, esperadas, perdidas y extra de un colaborador a partir de sus
 * marcas de asistencia, su horario laboral y sus permisos aprobados.
 *
 * Libreria PURA: no consulta la base de datos ni la sesion; recibe todo por parametro.
 *
 * Reglas:
 * - Se evalua cada dia calendario del rango.
 * - Entrada = primera marca ENTRADA* (sin BREAK); salida = ultima marca SALIDA* (sin BREAK) posterior
 *   a la entrada. Si ninguna marca del dia trae tipo ENTRADA/SALIDA se usan la primera y la ultima marca.
 * - Pausas = cada SALIDA* (BREAK o no) seguida de una ENTRADA* entre la entrada y la salida del dia.
 * - Una sola marca o sin pareja -> INCOMPLETO (trabajadas 0).
 * - Dia laborable sin marcas (fecha <= hoy) -> AUSENTE; fecha > hoy -> FUTURO.
 * - Dia no laborable con pareja valida -> LIBRE (todas las horas son extra, sin deuda).
 * - Esperadas = (fin - inicio) - almuerzo. Trabajadas = presencia dentro del horario (sin pausas) y:
 *   . con almuerzo: el almuerzo se ubica a la mitad del horario y solo se descuenta la parte en que la
 *     persona estuvo presente y que no cubren sus pausas (jornada corta antes del almuerzo no lo pierde);
 *   . jornada corrida: las pausas hasta lunchMin del horario se pagan; el exceso es salida temporal.
 * - Tardanza: si la entrada pasa de inicio + tolerancia se cuentan los minutos desde el inicio.
 * - Salida temprana: si la salida es antes de fin - tolerancia se cuentan los minutos hasta el fin;
 *   sin tardanza el estado es SALIDA_TEMPRANA.
 * - Permisos aprobados ($permisos): los minutos del horario que cubren y en que la persona no estuvo
 *   no son deuda ni tardanza ni salida temprana; se pagan segun paidRatio (1 con goce, 0 sin goce).
 *   Si cubren toda la jornada el estado es PERMISO o VACACIONES.
 *
 * Claves opcionales del horario (sin ellas el resultado es el mismo de siempre):
 * - toleranceInMin / toleranceOutMin / forgiveTolerance: con forgiveTolerance la llegada o salida dentro
 *   de la tolerancia se trata como puntual y la extra dentro de la tolerancia vale 0 (si la pasa, cuenta
 *   completa).
 * - minutesByDay [1..7]: minutos esperados por dia. Si coincide con fin - inicio - almuerzo se usa el
 *   horario con almuerzo; si no, jornada corrida [inicio, inicio + minutos] sin almuerzo.
 * - maxExtraMinWeek: tope de extras por semana ISO (0 = sin tope); el excedente va a hoursExtraOverCap.
 * - extraHourCost / extraHourFactor: costo de la hora extra (0 = hourCost * factor).
 * - compensateTime: lo que falta en el dia (tardanza, exceso de almuerzo, salida temprana) se repone con el
 *   almuerzo no tomado y con lo trabajado despues del fin / antes del inicio; eso deja de ser extra.
 * - Feriados ($feriados 'Y-m-d' => nombre): status FERIADO, sin esperadas ni deuda; lo trabajado es extra.
 */
class core_web_rrhh_horas
{
    const STATUS_FERIADO     = 'FERIADO';
    const STATUS_COMPLETO    = 'COMPLETO';
    const STATUS_TARDE       = 'TARDE';
    const STATUS_INCOMPLETO  = 'INCOMPLETO';
    const STATUS_AUSENTE     = 'AUSENTE';
    const STATUS_LIBRE       = 'LIBRE';
    const STATUS_FUTURO      = 'FUTURO';
    const STATUS_SIN_HORARIO = 'SIN_HORARIO';
    const STATUS_SALIDA_TEMPRANA = 'SALIDA_TEMPRANA';
    const STATUS_PERMISO     = 'PERMISO';
    const STATUS_VACACIONES  = 'VACACIONES';

    /** @var array Nombre del dia segun date('N') (1 = lunes). */
    private static $dayNames = array(
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miercoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sabado',
        7 => 'Domingo'
    );

    /**
     * Calcula el detalle diario y el resumen de horas de un colaborador.
     *
     * @param array      $marcas      Arreglos u objetos con markOn ('Y-m-d H:i:s') y markType.
     * @param array|null $horario     null, ['startTime','endTime','toleranceMin','lunchMin','workDays', ...claves opcionales]
     *                                o ['byYear' => [anio => horario|null], 'default' => horario|null].
     * @param string     $fechaInicio Fecha inicial 'Y-m-d'.
     * @param string     $fechaFin    Fecha final 'Y-m-d' (incluida).
     * @param float      $hourCost    Costo por hora del colaborador.
     * @param string|null $hoy        Fecha de corte 'Y-m-d' para no contar ausencias futuras (default hoy).
     * @param array      $feriados    'Y-m-d' => nombre del feriado (ya filtrados).
     * @param array      $permisos    Permisos aprobados: arreglos u objetos con start y end ('Y-m-d H:i:s'),
     *                                name, number, paidRatio (0..1, default 1) e isVacation (bool).
     *                                Inicio y fin a las 00:00 = dias completos con la fecha de fin incluida.
     * @return array ['schedule' => array|null, 'schedules' => [anio => array|null], 'summary' => array, 'days' => array]
     */
    function calcular(array $marcas, $horario, $fechaInicio, $fechaFin, $hourCost, $hoy = null, array $feriados = array(), array $permisos = array())
    {
        $hoy      = $hoy ? (string)$hoy : date('Y-m-d');
        $hourCost = (float)$hourCost;
        $permisos = $this->normalizarPermisos($permisos);

        //Marcas agrupadas por dia y ordenadas por fecha-hora
        $marcasPorDia = array();
        foreach ($marcas as $marca) {
            $markOn = trim((string)$this->valor($marca, 'markOn'));
            if (!preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}):(\d{2})(:(\d{2}))?/', $markOn, $m)) {
                continue;
            }
            $marcasPorDia[$m[1]][] = array(
                'markOn'  => $markOn,
                'time'    => sprintf('%02d:%02d:%02d', (int)$m[2], (int)$m[3], isset($m[5]) ? (int)$m[5] : 0),
                'minutes' => ((int)$m[2]) * 60 + (int)$m[3],
                'type'    => strtoupper(trim((string)$this->valor($marca, 'markType')))
            );
        }
        foreach ($marcasPorDia as $fecha => $lista) {
            usort($lista, function ($a, $b) {
                return strcmp($a['markOn'], $b['markOn']);
            });
            $marcasPorDia[$fecha] = $lista;
        }

        //Acumuladores en minutos (los totales se redondean al final para que cuadren)
        $totalWorked    = 0;
        $totalExpected  = 0;
        $totalMissing   = 0;
        $totalExtra     = 0;
        $totalExtraRaw  = 0;
        $totalOverCap   = 0;
        $totalAmtExtra  = 0.0;
        $totalLate      = 0;
        $totalEarly     = 0;
        $daysWorkable   = 0;
        $daysWorked     = 0;
        $daysAbsent     = 0;
        $daysIncomplete = 0;
        $daysLate       = 0;
        $daysHoliday    = 0;
        $daysEarlyLeave = 0;
        $daysLeave      = 0;
        $daysVacation   = 0;
        $totalLeavePaid   = 0.0; //minutos de permiso con goce
        $totalLeaveUnpaid = 0.0; //minutos de permiso sin goce
        $totalOut         = 0;   //minutos de salida temporal no justificada
        $totalCompensated = 0;   //minutos repuestos en el mismo dia (compensateTime)
        $extraSemana    = array();
        $days           = array();

        $cursor = \DateTime::createFromFormat('!Y-m-d', (string)$fechaInicio);
        $fin    = \DateTime::createFromFormat('!Y-m-d', (string)$fechaFin);
        //Rechaza fechas inexistentes (2026-02-30 se desbordaria a marzo) y rangos invertidos
        if (!$cursor || !$fin
            || $cursor->format('Y-m-d') !== (string)$fechaInicio
            || $fin->format('Y-m-d') !== (string)$fechaFin
            || $cursor > $fin) {
            throw new \Exception('El rango de fechas no es valido.');
        }

        //Horario por anio: el formato plano aplica a todo el rango; el formato byYear usa 'default' para los anios sin entrada
        $esPorAnio      = is_array($horario) && array_key_exists('byYear', $horario);
        $horarioDefault = $this->normalizarHorario($esPorAnio ? (isset($horario['default']) ? $horario['default'] : null) : $horario);
        $schedules      = array();
        for ($anio = (int)$cursor->format('Y'); $anio <= (int)$fin->format('Y'); $anio++) {
            $schedules[$anio] = $horarioDefault;
            if ($esPorAnio && is_array($horario['byYear']) && array_key_exists($anio, $horario['byYear'])) {
                $schedules[$anio] = $this->normalizarHorario($horario['byYear'][$anio]);
            }
        }
        //Horario principal: el del anio mas reciente del rango que tenga horario; si ninguno, el default
        $schedule = $horarioDefault;
        foreach (array_reverse($schedules, true) as $item) {
            if ($item !== null) {
                $schedule = $item;
                break;
            }
        }

        while ($cursor <= $fin) {
            $fecha       = $cursor->format('Y-m-d');
            $dayNumber   = (int)$cursor->format('N');
            $daySchedule = $schedules[(int)$cursor->format('Y')];
            $plan        = $this->planDelDia($daySchedule, $dayNumber);
            $isHoliday   = isset($feriados[$fecha]);
            $holidayName = $isHoliday ? (string)$feriados[$fecha] : null;
            //Un feriado no es laborable: no tiene esperadas ni deuda
            $workable    = $plan['workable'] && !$isHoliday;
            $lista       = isset($marcasPorDia[$fecha]) ? $marcasPorDia[$fecha] : array();
            $permisosDia = $this->permisosDelDia($permisos, $fecha);
            $dia         = $this->calcularDia($lista, $daySchedule, $plan, $workable, $fecha > $hoy, $isHoliday, $permisosDia);

            //Tope semanal de extras (semana ISO, acumulado en orden cronologico dentro del rango)
            $semana   = $cursor->format('o-W');
            $extraRaw = $dia['extra'];
            $extra    = $extraRaw;
            $capWeek  = $daySchedule !== null ? $daySchedule['maxExtraMinWeek'] : 0;
            if (!isset($extraSemana[$semana])) {
                $extraSemana[$semana] = 0;
            }
            if ($capWeek > 0) {
                $extra = max(0, min($extraRaw, $capWeek - $extraSemana[$semana]));
            }
            $extraSemana[$semana] += $extra;
            $overCap        = $extraRaw - $extra;
            $amountExtraDia = ($extra / 60) * $this->costoHoraExtra($daySchedule, $hourCost);

            if ($isHoliday) {
                $daysHoliday++;
            }
            if ($workable && $dia['status'] !== self::STATUS_FUTURO) {
                $daysWorkable++;
            }
            if ($dia['paired']) {
                $daysWorked++;
            }
            if ($dia['status'] === self::STATUS_AUSENTE) {
                $daysAbsent++;
            }
            if ($dia['status'] === self::STATUS_INCOMPLETO) {
                $daysIncomplete++;
            }
            if ($dia['minutesLate'] > 0) {
                $daysLate++;
            }
            if ($dia['minutesEarlyLeave'] > 0) {
                $daysEarlyLeave++;
            }
            if ($dia['status'] === self::STATUS_PERMISO) {
                $daysLeave++;
            }
            if ($dia['status'] === self::STATUS_VACACIONES) {
                $daysVacation++;
            }
            $totalLeavePaid   += $dia['leavePaid'];
            $totalLeaveUnpaid += $dia['leaveUnpaid'];
            $totalOut         += $dia['minutesOut'];
            $totalCompensated += $dia['minutesCompensated'];

            $totalWorked   += $dia['worked'];
            $totalExpected += $dia['expected'];
            $totalMissing  += $dia['missing'];
            $totalExtra    += $extra;
            $totalExtraRaw += $extraRaw;
            $totalOverCap  += $overCap;
            $totalAmtExtra += $amountExtraDia;
            $totalLate     += $dia['minutesLate'];
            $totalEarly    += $dia['minutesEarlyLeave'];

            $days[] = array(
                'date'              => $fecha,
                'dayName'           => self::$dayNames[$dayNumber],
                'workable'          => $workable,
                'firstIn'           => $dia['firstIn'],
                'lastOut'           => $dia['lastOut'],
                'marks'             => $dia['marks'],
                'hoursWorked'       => $this->horas($dia['worked']),
                'hoursExpected'     => $this->horas($dia['expected']),
                'hoursExtra'        => $this->horas($extra),
                'hoursMissing'      => $this->horas($dia['missing']),
                'minutesLate'       => $dia['minutesLate'],
                'minutesEarlyLeave' => $dia['minutesEarlyLeave'],
                'amountOwed'        => round(($dia['missing'] / 60) * $hourCost, 2),
                'status'            => $dia['status'],
                'isHoliday'         => $isHoliday,
                'holidayName'       => $holidayName,
                'hoursExtraRaw'     => $this->horas($extraRaw),
                'hoursExtraOverCap' => $this->horas($overCap),
                'amountExtra'       => round($amountExtraDia, 2),
                'leaveName'         => $dia['leaveName'],
                'leaveNumber'       => $dia['leaveNumber'],
                'hoursLeavePaid'    => $this->horas($dia['leavePaid']),
                'hoursLeaveUnpaid'  => $this->horas($dia['leaveUnpaid']),
                'amountLeavePaid'   => round(($dia['leavePaid'] / 60) * $hourCost, 2),
                'amountLeaveUnpaid' => round(($dia['leaveUnpaid'] / 60) * $hourCost, 2),
                'minutesOut'        => $dia['minutesOut'],
                'minutesCompensated' => $dia['minutesCompensated']
            );

            $cursor->modify('+1 day');
        }

        return array(
            'schedule'  => $schedule,
            'schedules' => $schedules,
            'summary'   => array(
                'hoursWorked'       => $this->horas($totalWorked),
                'hoursExpected'     => $this->horas($totalExpected),
                'hoursMissing'      => $this->horas($totalMissing),
                'hoursExtra'        => $this->horas($totalExtra),
                'minutesLate'       => $totalLate,
                'minutesEarlyLeave' => $totalEarly,
                'hourCost'          => round($hourCost, 2),
                'amountWorked'      => round(($totalWorked / 60) * $hourCost, 2),
                'amountOwed'        => round(($totalMissing / 60) * $hourCost, 2),
                'daysWorkable'      => $daysWorkable,
                'daysWorked'        => $daysWorked,
                'daysAbsent'        => $daysAbsent,
                'daysIncomplete'    => $daysIncomplete,
                'daysLate'          => $daysLate,
                'daysHoliday'       => $daysHoliday,
                'hoursExtraRaw'     => $this->horas($totalExtraRaw),
                'hoursExtraOverCap' => $this->horas($totalOverCap),
                'extraHourCost'     => round($this->costoHoraExtra($schedule, $hourCost), 2),
                'amountExtra'       => round($totalAmtExtra, 2),
                'daysEarlyLeave'    => $daysEarlyLeave,
                'daysLeave'         => $daysLeave,
                'daysVacation'      => $daysVacation,
                'minutesOut'        => $totalOut,
                'minutesCompensated' => $totalCompensated,
                'hoursLeavePaid'    => $this->horas($totalLeavePaid),
                'hoursLeaveUnpaid'  => $this->horas($totalLeaveUnpaid),
                'amountLeavePaid'   => round(($totalLeavePaid / 60) * $hourCost, 2),
                'amountLeaveUnpaid' => round(($totalLeaveUnpaid / 60) * $hourCost, 2),
                //Total a pagar: horas trabajadas + permisos con goce + extras (lo faltante y lo sin goce no se paga)
                'amountTotal'       => round((($totalWorked + $totalLeavePaid) / 60) * $hourCost + $totalAmtExtra, 2)
            ),
            'days'      => $days
        );
    }

    /**
     * Costo efectivo de la hora extra: extraHourCost si es > 0; si no, hourCost * extraHourFactor.
     *
     * @param array|null $schedule Horario normalizado (null = factor 1).
     * @param float      $hourCost Costo por hora del colaborador.
     * @return float
     */
    private function costoHoraExtra($schedule, $hourCost)
    {
        if ($schedule === null) {
            return (float)$hourCost;
        }
        if ($schedule['extraHourCost'] > 0) {
            return (float)$schedule['extraHourCost'];
        }
        return (float)$hourCost * $schedule['extraHourFactor'];
    }

    /**
     * Ventana y minutos esperados de un dia segun el horario.
     * Sin minutesByDay: laborable si el dia esta en workDays y esperadas = fin - inicio - almuerzo.
     * Con minutesByDay (E): laborable si E > 0; si E == fin - inicio - almuerzo se usa [inicio, fin] con
     * almuerzo; si no, jornada corrida [inicio, inicio + E] sin almuerzo.
     *
     * @param array|null $schedule  Horario normalizado.
     * @param int        $dayNumber 1 (lunes) .. 7 (domingo).
     * @return array workable, start, end, lunch, expected (minutos)
     */
    private function planDelDia($schedule, $dayNumber)
    {
        if ($schedule === null) {
            return array('workable' => false, 'start' => 0, 'end' => 0, 'lunch' => 0, 'expected' => 0);
        }
        $start = $schedule['startMin'];
        $end   = $schedule['endMin'];
        $lunch = $schedule['lunchMin'];

        if ($schedule['minutesByDay'] === null) {
            $workable = in_array($dayNumber, $schedule['workDays'], true);
            return array(
                'workable' => $workable,
                'start'    => $start,
                'end'      => $end,
                'lunch'    => $lunch,
                'expected' => $workable ? max(0, $end - $start - $lunch) : 0
            );
        }

        $minutos = (int)$schedule['minutesByDay'][$dayNumber];
        if ($minutos <= 0) {
            return array('workable' => false, 'start' => $start, 'end' => $end, 'lunch' => $lunch, 'expected' => 0);
        }
        if ($minutos !== $end - $start - $lunch) {
            $end   = $start + $minutos;
            $lunch = 0;
        }
        return array('workable' => true, 'start' => $start, 'end' => $end, 'lunch' => $lunch, 'expected' => $minutos);
    }

    /**
     * Convierte la lista de dias laborables (CSV '1,2,3' o arreglo) en enteros 1..7 unicos y ordenados.
     *
     * @param mixed $valor CSV, arreglo o null.
     * @return array Enteros 1 (lunes) .. 7 (domingo).
     */
    function parseWorkDays($valor)
    {
        if ($valor === null || $valor === '') {
            return array();
        }
        $lista  = is_array($valor) ? $valor : explode(',', (string)$valor);
        $result = array();
        foreach ($lista as $item) {
            $item = trim((string)$item);
            if (!ctype_digit($item)) {
                continue;
            }
            $dia = (int)$item;
            if ($dia >= 1 && $dia <= 7) {
                $result[$dia] = $dia;
            }
        }
        ksort($result);
        return array_values($result);
    }

    /**
     * Calcula los minutos de un dia.
     *
     * @param array      $lista    Marcas del dia ordenadas (time, minutes, type).
     * @param array|null $schedule  Horario normalizado.
     * @param array      $plan      Ventana del dia (planDelDia).
     * @param bool       $workable  Dia laborable (segun el horario y que no sea feriado).
     * @param bool       $isFuture  Fecha posterior a hoy.
     * @param bool       $isHoliday   Dia feriado.
     * @param array      $permisosDia Permisos aprobados del dia (permisosDelDia).
     * @return array worked, expected, missing, extra, minutesLate, minutesEarlyLeave, firstIn, lastOut, marks, paired,
     *               status, leavePaid, leaveUnpaid, leaveName, leaveNumber, leaveFull, minutesOut
     */
    private function calcularDia(array $lista, $schedule, array $plan, $workable, $isFuture, $isHoliday = false, array $permisosDia = array())
    {
        $dia = array(
            'worked'            => 0,
            'expected'          => 0,
            'missing'           => 0,
            'extra'             => 0,
            'minutesLate'       => 0,
            'minutesEarlyLeave' => 0,
            'firstIn'           => null,
            'lastOut'           => null,
            'marks'             => array(),
            'paired'            => false,
            'status'            => '',
            'leavePaid'         => 0,
            'leaveUnpaid'       => 0,
            'leaveName'         => null,
            'leaveNumber'       => null,
            'leaveFull'         => false,
            'minutesOut'        => 0,
            'minutesCompensated' => 0
        );

        //Permisos del dia: se muestran aunque el dia no sea laborable
        if (!empty($permisosDia)) {
            $nombres = array();
            $numeros = array();
            foreach ($permisosDia as $permiso) {
                $nombres[$permiso['name']]   = $permiso['name'];
                $numeros[$permiso['number']] = $permiso['number'];
            }
            $dia['leaveName']   = implode(', ', array_filter($nombres, 'strlen'));
            $dia['leaveNumber'] = implode(', ', array_filter($numeros, 'strlen'));
        }

        //Todas las marcas se muestran; las de BREAK no definen la entrada ni la salida del dia
        $validas = array();
        foreach ($lista as $marca) {
            $dia['marks'][] = trim($marca['time'] . ' ' . $marca['type']);
            if (strpos($marca['type'], 'BREAK') === false) {
                $validas[] = $marca;
            }
        }

        if ($isFuture) {
            $dia['status'] = $isHoliday ? self::STATUS_FERIADO : self::STATUS_FUTURO;
            return $dia;
        }

        $expected = $workable ? $plan['expected'] : 0;
        $dia['expected'] = $expected;

        //Pareja entrada / salida
        list($entrada, $salida) = $this->buscarPareja($validas);
        $dia['firstIn'] = $entrada ? $entrada['time'] : null;
        $dia['lastOut'] = $salida ? $salida['time'] : null;

        if (count($validas) === 0) {
            if ($isHoliday) {
                $dia['status'] = self::STATUS_FERIADO;
            } elseif ($schedule === null) {
                $dia['status'] = self::STATUS_SIN_HORARIO;
            } elseif ($workable) {
                $dia['status']  = self::STATUS_AUSENTE;
                $dia['missing'] = $expected;
                $this->aplicarPermiso($dia, $permisosDia, $this->mapaPermisos($permisosDia, $plan['start'], $plan['end']), array(), $plan['start'], $plan['end']);
            } else {
                $dia['status'] = self::STATUS_LIBRE;
            }
            return $dia;
        }

        if (!$entrada || !$salida) {
            //En feriado una marca suelta no genera deuda
            $dia['status']  = $isHoliday ? self::STATUS_FERIADO : self::STATUS_INCOMPLETO;
            $dia['missing'] = $expected;
            if ($workable && $schedule !== null) {
                $this->aplicarPermiso($dia, $permisosDia, $this->mapaPermisos($permisosDia, $plan['start'], $plan['end']), array(), $plan['start'], $plan['end']);
            }
            return $dia;
        }

        $dia['paired'] = true;
        $in            = $entrada['minutes'];
        $out           = $salida['minutes'];
        $bruto         = max(0, $out - $in);

        //Feriado (con o sin horario, laborable o no): todo lo trabajado es extra y no hay deuda
        if ($isHoliday) {
            $dia['worked'] = $bruto;
            $dia['extra']  = $bruto;
            $dia['status'] = self::STATUS_FERIADO;
            return $dia;
        }

        //Sin horario: solo horas trabajadas brutas
        if ($schedule === null) {
            $dia['worked'] = $bruto;
            $dia['status'] = self::STATUS_SIN_HORARIO;
            return $dia;
        }

        //Dia no laborable: todo es extra y no hay deuda
        if (!$workable) {
            $dia['worked'] = $bruto;
            $dia['extra']  = $bruto;
            $dia['status'] = self::STATUS_LIBRE;
            return $dia;
        }

        $start    = $plan['start'];
        $end      = $plan['end'];
        $lunch    = $plan['lunch'];
        $lunchMax = $schedule['lunchMin'];
        $tolIn    = $schedule['toleranceInMin'];
        $tolOut   = $schedule['toleranceOutMin'];
        $forgive  = $schedule['forgiveTolerance'];

        //Con forgiveTolerance la llegada / salida dentro de la tolerancia se trata como puntual
        $inEff  = $in;
        $outEff = $out;
        if ($forgive) {
            if ($in > $start && $in <= $start + $tolIn) {
                $inEff = $start;
            }
            if ($out < $end && $out >= $end - $tolOut) {
                $outEff = $end;
            }
        }

        //Pausas (almuerzo y salidas temporales) y minutos presentes dentro de [entrada, salida]
        $enPausa  = $this->mapaMinutos($this->buscarPausas($lista, $entrada, $salida));
        $cubierto = $this->mapaPermisos($permisosDia, $start, $end);
        $presente = array();
        for ($m = $inEff; $m < $outEff; $m++) {
            if (!isset($enPausa[$m])) {
                $presente[$m] = true;
            }
        }
        $presenciaVentana = 0;
        $pausaVentana     = 0;
        $pausaNoCubierta  = 0;
        for ($m = $start; $m < $end; $m++) {
            if (isset($presente[$m])) {
                $presenciaVentana++;
            } elseif (isset($enPausa[$m])) {
                $pausaVentana++;
                if (!isset($cubierto[$m])) {
                    $pausaNoCubierta++;
                }
            }
        }

        //Horas pagables: presencia dentro del horario y el almuerzo segun el tipo de jornada
        $cargoAlmuerzo    = 0;
        $almuerzoNoTomado = 0;
        if ($lunch > 0) {
            //Almuerzo ubicado a la mitad del horario: se descuenta lo que estuvo en esa franja y no cubren sus pausas
            //(si regreso antes del almuerzo, esos minutos trabajados quedan en $cargoAlmuerzo y pueden compensar)
            $inicioAlmuerzo = $start + intdiv($end - $start - $lunch, 2);
            $enFranja       = max(0, min($outEff, $inicioAlmuerzo + $lunch) - max($inEff, $inicioAlmuerzo));
            $cargoAlmuerzo  = max(0, $enFranja - $pausaVentana);
            $worked         = $presenciaVentana - $cargoAlmuerzo;
            //Solo hay "almuerzo no tomado" si marco una pausa dentro de la franja del almuerzo;
            //sin marcas de almuerzo se asume que lo tomo completo y no compensa nada
            $almuerzoMarcado = false;
            for ($m = $inicioAlmuerzo; $m < $inicioAlmuerzo + $lunch; $m++) {
                if (isset($enPausa[$m])) {
                    $almuerzoMarcado = true;
                    break;
                }
            }
            $almuerzoNoTomado = $almuerzoMarcado ? $cargoAlmuerzo : 0;
            $pausaPermitida = $enFranja;
        } else {
            //Jornada corrida: las pausas hasta el almuerzo del horario se pagan
            $worked         = $presenciaVentana + min($pausaVentana, $lunchMax);
            $pausaPermitida = $lunchMax;
        }
        $worked = max(0, min($worked, $expected));

        //Extra: presencia real antes del inicio y despues del fin (la tolerancia se aplica despues de compensar)
        $extraAntes   = 0;
        $extraDespues = 0;
        for ($m = $in; $m < $out; $m++) {
            if (isset($enPausa[$m])) {
                continue;
            }
            if ($m < $start) {
                $extraAntes++;
            } elseif ($m >= $end) {
                $extraDespues++;
            }
        }

        //Tardanza: un permiso al inicio corre la hora esperada de entrada; se cuentan los minutos no cubiertos
        $entradaEsperada = $start;
        while ($entradaEsperada < $end && isset($cubierto[$entradaEsperada])) {
            $entradaEsperada++;
        }
        $minutesLate = 0;
        if ($in > $entradaEsperada + $tolIn) {
            for ($m = $start; $m < min($in, $end); $m++) {
                if (!isset($cubierto[$m])) {
                    $minutesLate++;
                }
            }
        }

        //Salida temprana: un permiso al final adelanta la hora esperada de salida
        $salidaEsperada = $end;
        while ($salidaEsperada > $start && isset($cubierto[$salidaEsperada - 1])) {
            $salidaEsperada--;
        }
        $minutesEarly = 0;
        if ($out < $salidaEsperada - $tolOut) {
            for ($m = max($out, $start); $m < $end; $m++) {
                if (!isset($cubierto[$m])) {
                    $minutesEarly++;
                }
            }
        }

        $dia['worked']            = $worked;
        $dia['minutesLate']       = $minutesLate;
        $dia['minutesEarlyLeave'] = $minutesEarly;
        $dia['missing']           = max(0, $expected - $worked);
        //Salida temporal no justificada: pausas sin permiso que pasan del almuerzo permitido
        $dia['minutesOut']        = max(0, $pausaNoCubierta - $pausaPermitida);
        //Primero los permisos justifican lo que falta
        $this->aplicarPermiso($dia, $permisosDia, $cubierto, $presente, $start, $end);

        //Compensacion (compensateTime): lo que aun falta (tardanza, exceso de almuerzo, salida temprana) se
        //repone en el mismo dia con el almuerzo no tomado, luego con lo trabajado despues del fin y antes del inicio.
        //Lo usado para compensar deja de ser extra. La tardanza y la salida temprana se siguen informando.
        if ($schedule['compensateTime'] && $dia['missing'] > 0) {
            $restante     = $dia['missing'];
            $porAlmuerzo  = min($restante, $almuerzoNoTomado);
            $restante    -= $porAlmuerzo;
            $porDespues   = min($restante, $extraDespues);
            $restante    -= $porDespues;
            $porAntes     = min($restante, $extraAntes);
            $restante    -= $porAntes;
            $extraDespues -= $porDespues;
            $extraAntes   -= $porAntes;
            $dia['minutesCompensated'] = $porAlmuerzo + $porDespues + $porAntes;
            $dia['worked']            += $dia['minutesCompensated'];
            $dia['missing']            = $restante;
        }

        //Con forgiveTolerance la extra que no pasa de la tolerancia vale 0; si la pasa cuenta completa
        if ($forgive) {
            $extraAntes   = $extraAntes > $tolIn ? $extraAntes : 0;
            $extraDespues = $extraDespues > $tolOut ? $extraDespues : 0;
        }
        $dia['extra'] = $extraAntes + $extraDespues;

        if (!$dia['leaveFull']) {
            if ($minutesLate > 0) {
                $dia['status'] = self::STATUS_TARDE;
            } elseif ($minutesEarly > 0) {
                $dia['status'] = self::STATUS_SALIDA_TEMPRANA;
            } else {
                $dia['status'] = self::STATUS_COMPLETO;
            }
        }
        return $dia;
    }

    /**
     * Cubre con los permisos aprobados los minutos del horario en que la persona no estuvo.
     * Lo cubierto deja de ser deuda y se reparte en con goce / sin goce segun paidRatio.
     * Si cubre toda la jornada (sin minutos trabajados) el estado pasa a PERMISO o VACACIONES.
     *
     * @param array $dia         Dia en calculo (se modifica).
     * @param array $permisosDia Permisos del dia (permisosDelDia).
     * @param array $cubierto    Minuto => indice del permiso (mapaPermisos).
     * @param array $presente    Minuto => true cuando la persona estuvo presente.
     * @param int   $start       Inicio del horario del dia (minutos).
     * @param int   $end         Fin del horario del dia (minutos).
     * @return void
     */
    private function aplicarPermiso(array &$dia, array $permisosDia, array $cubierto, array $presente, $start, $end)
    {
        if (empty($cubierto) || $dia['missing'] <= 0) {
            return;
        }
        $minutos    = 0;
        $ratio      = 0.0;
        $vacaciones = 0;
        for ($m = $start; $m < $end; $m++) {
            if (!isset($cubierto[$m]) || isset($presente[$m])) {
                continue;
            }
            $permiso = $permisosDia[$cubierto[$m]];
            $minutos++;
            $ratio += $permiso['paidRatio'];
            if ($permiso['isVacation']) {
                $vacaciones++;
            }
        }
        if ($minutos === 0) {
            return;
        }
        //El permiso no puede cubrir mas que lo que falta (el almuerzo no se paga)
        $aplicado           = min($dia['missing'], $minutos);
        $pagado             = $aplicado * ($ratio / $minutos);
        $dia['leavePaid']   = $pagado;
        $dia['leaveUnpaid'] = $aplicado - $pagado;
        $dia['missing']     = $dia['missing'] - $aplicado;
        if ($dia['worked'] === 0 && $dia['missing'] === 0) {
            $dia['leaveFull'] = true;
            $dia['status']    = $vacaciones === $minutos ? self::STATUS_VACACIONES : self::STATUS_PERMISO;
        }
    }

    /**
     * Pausas del dia: cada SALIDA* (BREAK o no) seguida de una ENTRADA* entre la entrada y la salida.
     * Una salida sin entrada posterior antes de la salida del dia se ignora (no se sabe cuando regreso).
     *
     * @param array $lista   Marcas del dia ordenadas (markOn, minutes, type).
     * @param array $entrada Marca de entrada del dia.
     * @param array $salida  Marca de salida del dia.
     * @return array Lista de [inicio, fin] en minutos.
     */
    private function buscarPausas(array $lista, array $entrada, array $salida)
    {
        $pausas = array();
        $inicio = null;
        foreach ($lista as $marca) {
            if ($marca['markOn'] <= $entrada['markOn'] || $marca['markOn'] >= $salida['markOn']) {
                continue;
            }
            if ($inicio === null && strpos($marca['type'], 'SALIDA') !== false) {
                $inicio = $marca['minutes'];
            } elseif ($inicio !== null && strpos($marca['type'], 'ENTRADA') !== false) {
                if ($marca['minutes'] > $inicio) {
                    $pausas[] = array($inicio, $marca['minutes']);
                }
                $inicio = null;
            }
        }
        return $pausas;
    }

    /**
     * Convierte intervalos [inicio, fin) en minutos a un mapa minuto => true.
     *
     * @param array $intervalos Lista de [inicio, fin].
     * @return array
     */
    private function mapaMinutos(array $intervalos)
    {
        $mapa = array();
        foreach ($intervalos as $intervalo) {
            for ($m = max(0, $intervalo[0]); $m < min(1440, $intervalo[1]); $m++) {
                $mapa[$m] = true;
            }
        }
        return $mapa;
    }

    /**
     * Minutos del horario cubiertos por permisos: minuto => indice del permiso (gana el primero).
     *
     * @param array $permisosDia Permisos del dia con a / b (minutos).
     * @param int   $desde       Inicio del horario (minutos).
     * @param int   $hasta       Fin del horario (minutos).
     * @return array
     */
    private function mapaPermisos(array $permisosDia, $desde, $hasta)
    {
        $mapa = array();
        foreach ($permisosDia as $indice => $permiso) {
            for ($m = max($desde, $permiso['a']); $m < min($hasta, $permiso['b']); $m++) {
                if (!isset($mapa[$m])) {
                    $mapa[$m] = $indice;
                }
            }
        }
        return $mapa;
    }

    /**
     * Normaliza los permisos aprobados: minutos absolutos de inicio y fin, nombre, numero, fraccion pagada
     * y si es vacacion. Inicio y fin a las 00:00 = dias completos con la fecha de fin incluida.
     * Se descartan los permisos con fechas invalidas o fin <= inicio.
     *
     * @param array $permisos Arreglos u objetos con start, end, name, number, paidRatio, isVacation.
     * @return array
     */
    private function normalizarPermisos(array $permisos)
    {
        $result = array();
        foreach ($permisos as $permiso) {
            $start = $this->fechaHoraCompleta($this->valor($permiso, 'start'));
            $end   = $this->fechaHoraCompleta($this->valor($permiso, 'end'));
            if ($start === null) {
                continue;
            }
            if ($end === null) {
                $end = $start;
            }
            $startAbs = $this->minutosAbsolutos($start);
            $endAbs   = $this->minutosAbsolutos($end);
            if ($startAbs === null || $endAbs === null) {
                continue;
            }
            if (substr($start, 11) === '00:00:00' && substr($end, 11) === '00:00:00') {
                $endAbs += 1440;
            }
            if ($endAbs <= $startAbs) {
                continue;
            }
            $ratio    = $this->valor($permiso, 'paidRatio');
            $result[] = array(
                'startAbs'   => $startAbs,
                'endAbs'     => $endAbs,
                'name'       => trim((string)$this->valor($permiso, 'name')),
                'number'     => trim((string)$this->valor($permiso, 'number')),
                'paidRatio'  => is_numeric($ratio) ? max(0.0, min(1.0, (float)$ratio)) : 1.0,
                'isVacation' => (bool)$this->valor($permiso, 'isVacation')
            );
        }
        return $result;
    }

    /**
     * Permisos que tocan un dia, con a / b = minutos del dia que cubren (0..1440).
     *
     * @param array  $permisos Permisos normalizados.
     * @param string $fecha    'Y-m-d'.
     * @return array
     */
    private function permisosDelDia(array $permisos, $fecha)
    {
        $result = array();
        if (empty($permisos)) {
            return $result;
        }
        $inicioDia = $this->minutosAbsolutos($fecha . ' 00:00:00');
        foreach ($permisos as $permiso) {
            $a = max(0, $permiso['startAbs'] - $inicioDia);
            $b = min(1440, $permiso['endAbs'] - $inicioDia);
            if ($b > $a) {
                $permiso['a'] = $a;
                $permiso['b'] = $b;
                $result[]     = $permiso;
            }
        }
        return $result;
    }

    /**
     * Completa una fecha-hora a 'Y-m-d H:i:s' (acepta 'Y-m-d', 'Y-m-d H:i' y 'Y-m-d H:i:s', con T o espacio).
     *
     * @param mixed $valor
     * @return string|null
     */
    private function fechaHoraCompleta($valor)
    {
        $valor = trim(str_replace('T', ' ', (string)$valor));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return $valor . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $valor)) {
            return $valor . ':00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $valor)) {
            return $valor;
        }
        return null;
    }

    /**
     * Minutos desde 1970 (UTC, sin horario de verano) de una fecha-hora 'Y-m-d H:i:s'.
     *
     * @param string $valor
     * @return int|null
     */
    private function minutosAbsolutos($valor)
    {
        $fecha = \DateTime::createFromFormat('!Y-m-d H:i:s', (string)$valor, new \DateTimeZone('UTC'));
        if (!$fecha || $fecha->format('Y-m-d H:i:s') !== (string)$valor) {
            return null;
        }
        return intdiv($fecha->getTimestamp(), 60);
    }

    /**
     * Busca la entrada y la salida del dia.
     *
     * @param array $validas Marcas del dia sin BREAK, ordenadas.
     * @return array [entrada|null, salida|null]
     */
    private function buscarPareja(array $validas)
    {
        $conTipo = false;
        foreach ($validas as $marca) {
            if (strpos($marca['type'], 'ENTRADA') !== false || strpos($marca['type'], 'SALIDA') !== false) {
                $conTipo = true;
                break;
            }
        }

        //Sin tipo: primera y ultima marca del dia
        if (!$conTipo) {
            if (count($validas) < 2) {
                return array(count($validas) === 1 ? $validas[0] : null, null);
            }
            $primera = $validas[0];
            $ultima  = $validas[count($validas) - 1];
            if ($ultima['markOn'] <= $primera['markOn']) {
                return array($primera, null);
            }
            return array($primera, $ultima);
        }

        $entrada = null;
        foreach ($validas as $marca) {
            if (strpos($marca['type'], 'ENTRADA') !== false) {
                $entrada = $marca;
                break;
            }
        }
        if (!$entrada) {
            return array(null, null);
        }

        $salida = null;
        foreach ($validas as $marca) {
            if (strpos($marca['type'], 'SALIDA') !== false && $marca['markOn'] > $entrada['markOn']) {
                $salida = $marca;
            }
        }
        return array($entrada, $salida);
    }

    /**
     * Normaliza el horario recibido; null si no esta configurado o es invalido (fin <= inicio).
     *
     * @param array|null $horario
     * @return array|null startTime, endTime, toleranceMin, lunchMin, workDays, startMin, endMin, toleranceInMin,
     *                    toleranceOutMin, forgiveTolerance, minutesByDay, maxExtraMinWeek, extraHourCost,
     *                    extraHourFactor, source, departamentName
     */
    private function normalizarHorario($horario)
    {
        if (!is_array($horario)) {
            return null;
        }
        $startMin = $this->minutosDeHora(isset($horario['startTime']) ? $horario['startTime'] : '');
        $endMin   = $this->minutosDeHora(isset($horario['endTime']) ? $horario['endTime'] : '');
        if ($startMin === null || $endMin === null || $endMin <= $startMin) {
            return null;
        }

        //Tolerancia de entrada: toleranceInMin o, si no viene, la tolerancia de siempre (toleranceMin)
        $toleranceIn  = isset($horario['toleranceInMin']) ? max(0, (int)$horario['toleranceInMin']) : null;
        $toleranceMin = isset($horario['toleranceMin']) ? max(0, (int)$horario['toleranceMin']) : ($toleranceIn !== null ? $toleranceIn : 0);
        $toleranceIn  = $toleranceIn !== null ? $toleranceIn : $toleranceMin;
        $workDays     = $this->parseWorkDays(isset($horario['workDays']) ? $horario['workDays'] : array());

        //Minutos esperados por dia: si vienen, definen tambien los dias laborables (minutos > 0)
        $minutesByDay = null;
        if (isset($horario['minutesByDay']) && is_array($horario['minutesByDay'])) {
            $minutesByDay = array();
            $workDays     = array();
            for ($d = 1; $d <= 7; $d++) {
                $valor            = isset($horario['minutesByDay'][$d]) ? $horario['minutesByDay'][$d] : 0;
                $valor            = is_numeric($valor) ? (int)round((float)$valor) : 0;
                $minutesByDay[$d] = max(0, min(1440, $valor));
                if ($minutesByDay[$d] > 0) {
                    $workDays[] = $d;
                }
            }
        }

        return array(
            'startTime'        => sprintf('%02d:%02d:00', intdiv($startMin, 60), $startMin % 60),
            'endTime'          => sprintf('%02d:%02d:00', intdiv($endMin, 60), $endMin % 60),
            'toleranceMin'     => $toleranceMin,
            'lunchMin'         => max(0, (int)(isset($horario['lunchMin']) ? $horario['lunchMin'] : 0)),
            'workDays'         => $workDays,
            'startMin'         => $startMin,
            'endMin'           => $endMin,
            'toleranceInMin'   => $toleranceIn,
            'toleranceOutMin'  => isset($horario['toleranceOutMin']) ? max(0, (int)$horario['toleranceOutMin']) : 0,
            'forgiveTolerance' => !empty($horario['forgiveTolerance']),
            'minutesByDay'     => $minutesByDay,
            'maxExtraMinWeek'  => isset($horario['maxExtraMinWeek']) ? max(0, (int)round((float)$horario['maxExtraMinWeek'])) : 0,
            'extraHourCost'    => isset($horario['extraHourCost']) ? max(0.0, (float)$horario['extraHourCost']) : 0.0,
            'extraHourFactor'  => isset($horario['extraHourFactor']) && is_numeric($horario['extraHourFactor']) ? max(0.0, (float)$horario['extraHourFactor']) : 1.0,
            'source'           => isset($horario['source']) ? (string)$horario['source'] : 'EMPLOYEE',
            'departamentName'  => isset($horario['departamentName']) ? (string)$horario['departamentName'] : '',
            //Compensar en el mismo dia lo que falta con almuerzo no tomado y tiempo fuera del horario
            'compensateTime'   => !empty($horario['compensateTime'])
        );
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
     * Minutos a horas decimales con 2 decimales.
     *
     * @param int $minutos
     * @return float
     */
    private function horas($minutos)
    {
        return round($minutos / 60, 2);
    }

    /**
     * Lee una propiedad de un arreglo u objeto.
     *
     * @param array|object $fuente
     * @param string       $clave
     * @return mixed null si no existe.
     */
    private function valor($fuente, $clave)
    {
        if (is_array($fuente)) {
            return isset($fuente[$clave]) ? $fuente[$clave] : null;
        }
        if (is_object($fuente)) {
            return isset($fuente->$clave) ? $fuente->$clave : null;
        }
        return null;
    }
}
