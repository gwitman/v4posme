<?php
//posme:2026-12-18
namespace App\Libraries;

/**
 * Calculo de horas trabajadas, esperadas, perdidas y extra de un colaborador a partir de sus
 * marcas de asistencia, su horario laboral y sus permisos aprobados.
 *
 * Libreria PURA: no consulta la base de datos ni la sesion; recibe todo por parametro.
 *
 * Jornada (unidad del calculo):
 * - Cada fecha del rango es una JORNADA: el turno que INICIA ese dia. Feriado, LIBRE, semana ISO, fila
 *   del detalle y dashboard se toman de la fecha de inicio del turno (shiftDate).
 * - Plan del dia = tramos [inicio, fin) en minutos desde las 00:00 de la fecha de la jornada; un tramo
 *   puede pasar de 1440 (turno que pasa la medianoche, p. ej. 21:00-03:00 = [1260, 1620)).
 *   Sin blocksByDay el plan es un solo tramo [startTime, endTime] (o jornada corrida, ver minutesByDay).
 * - Marcas: cada marca pertenece a UNA sola jornada. La ventana de la jornada es su dia calendario y,
 *   si el ultimo tramo termina en o despues de la medianoche, se extiende hasta fin + margenJornada.
 *   En la zona compartida con el dia siguiente: ENTRADA (sin BREAK) despues del fin del turno = jornada
 *   siguiente; SALIDA (sin BREAK) antes del inicio del turno siguiente o dia siguiente sin tramos = jornada
 *   anterior; si no, gana el tramo mas cercano (empate = jornada anterior). Las marcas del dia siguiente
 *   se muestran con el sufijo "(+1)".
 *
 * Reglas del dia:
 * - Entrada = primera marca ENTRADA* (sin BREAK); salida = ultima marca SALIDA* (sin BREAK) posterior
 *   a la entrada. Si ninguna marca trae tipo ENTRADA/SALIDA se usan la primera y la ultima marca.
 * - Pausas = cada SALIDA* (BREAK o no) seguida de una ENTRADA* entre la entrada y la salida.
 * - Una sola marca o sin pareja -> INCOMPLETO (trabajadas 0).
 * - Dia laborable sin marcas (fecha <= hoy) -> AUSENTE; fecha > hoy -> FUTURO.
 * - Dia no laborable (LIBRE) o FERIADO con pareja valida: lo trabajado se paga SOLO como extra (con el
 *   factor de la hora extra); trabajadas = 0, sin esperadas ni deuda.
 * - Esperadas = suma de los tramos - almuerzo. Trabajadas = presencia dentro de los tramos (sin pausas):
 *   . un solo tramo con almuerzo (lunchMin del horario plano o 'lunch' del tramo; con tramos NUNCA se usa el
 *     lunchMin de la cabecera): el almuerzo se ubica a la mitad del tramo y solo se descuenta
 *     la parte en que la persona estuvo presente y que no cubren sus pausas;
 *   . un solo tramo sin almuerzo (jornada corrida): las pausas hasta lunchMin se pagan;
 *   . dos o mas tramos (horario quebrado): sin almuerzo; el hueco entre tramos es la pausa, no es esperado
 *     ni extra, y solo compensa (compensateTime) si la persona marco una pausa que toca el hueco.
 * - Tardanza y salida temprana POR TRAMO con la tolerancia de entrada / salida en cada tramo; solo cuentan
 *   minutos de trabajo (no el almuerzo). daysLate cuenta el dia una vez. En horario quebrado, un tramo
 *   completo sin presencia (y no cubierto por permiso) deja sus minutos faltantes y el dia INCOMPLETO.
 * - Permisos aprobados ($permisos): los minutos de los tramos que cubren y en que la persona no estuvo
 *   no son deuda ni tardanza ni salida temprana; se pagan segun paidRatio (1 con goce, 0 sin goce).
 *   El permiso con hora se recorta contra los tramos absolutos; el de dia completo cubre la jornada cuya
 *   fecha de inicio esta en su rango. Si cubren toda la jornada el estado es PERMISO o VACACIONES.
 * - Resumen: totales = suma de los minutos de cada jornada; amountTotal = amountWorked + amountLeavePaid
 *   + amountExtra (componentes ya redondeados).
 *
 * Claves opcionales del horario (sin ellas el resultado es el mismo de siempre):
 * - toleranceInMin / toleranceOutMin / forgiveTolerance: con forgiveTolerance la llegada o salida dentro
 *   de la tolerancia se trata como puntual y la extra dentro de la tolerancia vale 0 (si la pasa, cuenta
 *   completa).
 * - minutesByDay [1..7]: minutos esperados por dia. Si coincide con fin - inicio - almuerzo se usa el
 *   horario con almuerzo; si no, jornada corrida [inicio, inicio + minutos] sin almuerzo.
 * - blocksByDay [1..7 => [['start' => int, 'end' => int, 'lunch' => int], ...]]: tramos en minutos absolutos
 *   desde las 00:00 de la jornada (end > start, pueden pasar de 1440). lunch = almuerzo flotante del dia, solo
 *   con UN tramo (con 2+ tramos se ignora). Si vienen, definen minutesByDay (un tramo: duracion - lunch;
 *   varios: suma) y workDays.
 * - maxExtraMinWeek: tope de extras por semana ISO (0 = sin tope); el excedente va a hoursExtraOverCap.
 *   Con $contextoDesde (lunes ISO) las jornadas anteriores a $fechaInicio solo acumulan el tope.
 * - extraHourCost / extraHourFactor: costo de la hora extra (0 = hourCost * factor).
 * - compensateTime: lo que falta en la jornada (tardanza, exceso de almuerzo, salida temprana) se repone con
 *   el almuerzo / hueco no tomado y con lo trabajado despues del fin / antes del inicio; eso deja de ser
 *   extra. No compensa entre jornadas distintas.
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

    /** Margen por defecto (minutos) despues del fin de un turno que pasa la medianoche. */
    const MARGEN_JORNADA_DEFAULT = 240;

    /** Minutos de un dia habil cuando el colaborador no tiene horario o el dia no es laborable (8 horas). */
    const MINUTOS_DIA_HABIL = 480;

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
     * @param float|array $hourCost   Costo por hora del colaborador, o [['from' => 'Y-m-d', 'cost' => float], ...] por vigencia.
     * @param string|null $hoy        Fecha de corte 'Y-m-d' para no contar ausencias futuras (default hoy).
     * @param array      $feriados    'Y-m-d' => nombre del feriado (ya filtrados).
     * @param array      $permisos    Permisos aprobados: arreglos u objetos con start y end ('Y-m-d H:i:s'),
     *                                name, number, paidRatio (0..1, default 1) e isVacation (bool).
     *                                Inicio y fin a las 00:00 = dias completos con la fecha de fin incluida.
     * @param string|null $contextoDesde Fecha 'Y-m-d' <= $fechaInicio (normalmente el lunes ISO): las jornadas
     *                                anteriores a $fechaInicio solo acumulan el tope semanal de extras; no se
     *                                devuelven ni suman al resumen. null = sin contexto.
     * @param int        $margenJornada Minutos despues del fin de un turno que pasa la medianoche en que las
     *                                marcas aun pertenecen a esa jornada (RRHH_HORAS_MARGEN_JORNADA_MIN).
     * @return array ['schedule' => array|null, 'schedules' => [anio => array|null], 'summary' => array, 'days' => array]
     */
    function calcular(array $marcas, $horario, $fechaInicio, $fechaFin, $hourCost, $hoy = null, array $feriados = array(), array $permisos = array(), $contextoDesde = null, $margenJornada = self::MARGEN_JORNADA_DEFAULT)
    {
        $hoy      = $hoy ? (string)$hoy : date('Y-m-d');
        $costos   = $this->normalizarCostos($hourCost);
        $permisos = $this->normalizarPermisos($permisos);
        $margen   = max(0, min(1440, (int)$margenJornada));

        $inicio = \DateTime::createFromFormat('!Y-m-d', (string)$fechaInicio);
        $fin    = \DateTime::createFromFormat('!Y-m-d', (string)$fechaFin);
        //Rechaza fechas inexistentes (2026-02-30 se desbordaria a marzo) y rangos invertidos
        if (!$inicio || !$fin
            || $inicio->format('Y-m-d') !== (string)$fechaInicio
            || $fin->format('Y-m-d') !== (string)$fechaFin
            || $inicio > $fin) {
            throw new \Exception('El rango de fechas no es valido.');
        }

        //Contexto del tope semanal: solo si es una fecha valida anterior al inicio
        $contexto = clone $inicio;
        if ($contextoDesde !== null && $contextoDesde !== '') {
            $ctx = \DateTime::createFromFormat('!Y-m-d', (string)$contextoDesde);
            if ($ctx && $ctx->format('Y-m-d') === (string)$contextoDesde && $ctx < $inicio) {
                $contexto = $ctx;
            }
        }
        //Jornadas evaluadas para asignar marcas: un dia antes del contexto y un dia despues del fin
        $desde = (clone $contexto)->modify('-1 day');
        $hasta = (clone $fin)->modify('+1 day');

        //Horario de cada fecha (plano, por anio o por vigencias)
        $horarios  = $this->prepararHorario($horario);
        //Horarios que se devuelven: el ultimo de cada anio del rango pedido
        $schedules = array();
        for ($anio = (int)$inicio->format('Y'); $anio <= (int)$fin->format('Y'); $anio++) {
            $schedules[$anio] = $this->horarioDeFecha($horarios, min($anio . '-12-31', $fin->format('Y-m-d')));
        }
        //Horario principal: con vigencias, el que rige al final del rango (sin pasar de hoy);
        //si no, o si ese dia no tiene, el mas reciente del rango; si ninguno, el default
        $schedule = $horarios['periods'] !== null ? $this->horarioDeFecha($horarios, max($inicio->format('Y-m-d'), min($hoy, $fin->format('Y-m-d')))) : null;
        foreach ($schedule === null ? array_reverse($schedules, true) : array() as $item) {
            if ($item !== null) {
                $schedule = $item;
                break;
            }
        }
        if ($schedule === null) {
            $schedule = $horarios['default'];
        }

        //Plan y ventana de cada jornada (fecha de inicio del turno)
        $jornadas = array();
        $anterior = null;
        $cursor   = clone $desde;
        while ($cursor <= $hasta) {
            $fecha     = $cursor->format('Y-m-d');
            $dayNumber = (int)$cursor->format('N');
            $sch       = $this->horarioDeFecha($horarios, $fecha);
            $plan      = $this->planDelDia($sch, $dayNumber);
            $conTramos = $plan['workable'] && !empty($plan['blocks']);
            $lastEnd   = $conTramos ? $plan['blocks'][count($plan['blocks']) - 1][1] : 0;
            //Solo un turno de tramos que termina en o despues de la medianoche extiende su ventana al dia siguiente
            $winEnd    = ($conTramos && $plan['fromBlocks'] && $lastEnd >= 1440) ? min(2880, $lastEnd + $margen) : 1440;
            $jornadas[$fecha] = array(
                'date'      => $fecha,
                'dayNumber' => $dayNumber,
                'year'      => (int)$cursor->format('Y'),
                'baseAbs'   => $this->minutosAbsolutos($fecha . ' 00:00:00'),
                'schedule'  => $sch,
                'plan'      => $plan,
                'conTramos' => $conTramos,
                'lastEnd'   => $lastEnd,
                'winEnd'    => $winEnd,
                'prev'      => $anterior
            );
            $anterior = $fecha;
            $cursor->modify('+1 day');
        }

        //Marcas normalizadas y ordenadas por fecha-hora
        $lista = array();
        foreach ($marcas as $marca) {
            $markOn = trim((string)$this->valor($marca, 'markOn'));
            if (!preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}):(\d{2})(:(\d{2}))?/', $markOn, $m)) {
                continue;
            }
            $base = $this->minutosAbsolutos($m[1] . ' 00:00:00');
            if ($base === null) {
                continue;
            }
            $seg     = isset($m[5]) ? (int)$m[5] : 0;
            $minutos = ((int)$m[2]) * 60 + (int)$m[3];
            $lista[] = array(
                'markOn' => $markOn,
                'key'    => sprintf('%s %02d:%02d:%02d', $m[1], (int)$m[2], (int)$m[3], $seg),
                'date'   => $m[1],
                'time'   => sprintf('%02d:%02d:%02d', (int)$m[2], (int)$m[3], $seg),
                'abs'    => $base + $minutos,
                'type'   => strtoupper(trim((string)$this->valor($marca, 'markType')))
            );
        }
        usort($lista, function ($a, $b) {
            $c = strcmp($a['key'], $b['key']);
            return $c !== 0 ? $c : strcmp($a['markOn'], $b['markOn']);
        });

        //Cada marca pertenece a una sola jornada (minutes = minutos desde las 00:00 de la jornada)
        $marcasPorJornada = array();
        foreach ($lista as $marca) {
            if (!isset($jornadas[$marca['date']])) {
                continue;
            }
            $destino = $marca['date'];
            $prev    = $jornadas[$destino]['prev'];
            if ($prev !== null && $marca['abs'] - $jornadas[$prev]['baseAbs'] < $jornadas[$prev]['winEnd']) {
                $destino = $this->elegirJornada($marca, $jornadas[$prev], $jornadas[$destino]);
            }
            $marca['minutes']             = $marca['abs'] - $jornadas[$destino]['baseAbs'];
            $marcasPorJornada[$destino][] = $marca;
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
        $totalAmtLate   = 0.0;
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
        $totalCompensated = 0;   //minutos repuestos en la misma jornada (compensateTime)
        $extraSemana    = array();
        $days           = array();
        $minutosPorCosto = array(); //costo por hora => minutos trabajados, permiso con goce, faltantes y sin goce
        $costosExtra     = array(); //costos de hora extra usados
        $schedulePeriods = array();
        $hourCosts       = array();
        $desdeSalida    = $inicio->format('Y-m-d');

        $cursor = clone $contexto;
        while ($cursor <= $fin) {
            $fecha       = $cursor->format('Y-m-d');
            $jornada     = $jornadas[$fecha];
            $dayNumber   = $jornada['dayNumber'];
            $daySchedule = $jornada['schedule'];
            $plan        = $jornada['plan'];
            $isHoliday   = isset($feriados[$fecha]);
            $holidayName = $isHoliday ? (string)$feriados[$fecha] : null;
            //Un feriado no es laborable: no tiene esperadas ni deuda
            $workable    = $plan['workable'] && !$isHoliday;
            $listaDia    = isset($marcasPorJornada[$fecha]) ? $marcasPorJornada[$fecha] : array();
            $limite      = max(1440, $jornada['lastEnd']);
            $permisosDia = $this->permisosDeJornada($permisos, $fecha, $jornada['baseAbs'], $limite);
            $dia         = $this->calcularDia($listaDia, $daySchedule, $plan, $workable, $fecha > $hoy, $isHoliday, $permisosDia);

            //Tope semanal de extras (semana ISO de la jornada, acumulado en orden cronologico desde el contexto)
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

            //Jornadas de contexto (antes de fechaInicio): solo acumulan el tope semanal
            if ($fecha < $desdeSalida) {
                $cursor->modify('+1 day');
                continue;
            }

            $overCap        = $extraRaw - $extra;
            $hourCost       = $this->costoDeFecha($costos, $fecha);
            $costoExtraDia  = $this->costoHoraExtra($daySchedule, $hourCost);
            $amountExtraDia = ($extra / 60) * $costoExtraDia;
            if ($extra > 0) {
                $costosExtra[(string)round($costoExtraDia, 4)] = true;
            }
            //Tardanza en dinero: solo los minutos tarde que siguen siendo deuda (sin permiso ni tiempo repuesto)
            $amountLateDia  = round((min($dia['minutesLate'], $dia['missing']) / 60) * $hourCost, 2);
            $totalAmtLate  += $amountLateDia;
            //Periodos del rango en que no cambia el horario / el costo por hora
            $ultimo = count($schedulePeriods) - 1;
            if ($ultimo >= 0 && $schedulePeriods[$ultimo]['schedule'] == $daySchedule) {
                $schedulePeriods[$ultimo]['to'] = $fecha;
            } else {
                $schedulePeriods[] = array('from' => $fecha, 'to' => $fecha, 'schedule' => $daySchedule);
            }
            $ultimo = count($hourCosts) - 1;
            if ($ultimo >= 0 && $hourCosts[$ultimo]['hourCost'] === $hourCost) {
                $hourCosts[$ultimo]['to'] = $fecha;
            } else {
                $hourCosts[] = array('from' => $fecha, 'to' => $fecha, 'hourCost' => $hourCost);
            }
            $claveCosto = (string)$hourCost;
            if (!isset($minutosPorCosto[$claveCosto])) {
                $minutosPorCosto[$claveCosto] = array('cost' => $hourCost, 'worked' => 0, 'leavePaid' => 0, 'missing' => 0, 'leaveUnpaid' => 0);
            }
            foreach (array('worked', 'leavePaid', 'missing', 'leaveUnpaid') as $campo) {
                $minutosPorCosto[$claveCosto][$campo] += $dia[$campo];
            }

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

            //Fecha en que termina la jornada: la mayor entre el fin del ultimo tramo y la ultima marca
            $finRel = ($workable && $jornada['conTramos']) ? $jornada['lastEnd'] - 1 : 0;
            foreach ($listaDia as $marca) {
                $finRel = max($finRel, $marca['minutes']);
            }
            $offsetFin = max(0, intdiv(max(0, $finRel), 1440));
            $endDate   = $offsetFin > 0 ? (clone $cursor)->modify('+' . $offsetFin . ' day')->format('Y-m-d') : $fecha;

            $amountWorkedDia = round(($dia['worked'] / 60) * $hourCost, 2);
            $amountLeaveDia  = round(($dia['leavePaid'] / 60) * $hourCost, 2);
            $amountExtraRed  = round($amountExtraDia, 2);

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
                'amountLate'        => $amountLateDia,
                'status'            => $dia['status'],
                'isHoliday'         => $isHoliday,
                'holidayName'       => $holidayName,
                'hoursExtraRaw'     => $this->horas($extraRaw),
                'hoursExtraOverCap' => $this->horas($overCap),
                'amountExtra'       => $amountExtraRed,
                'leaveName'         => $dia['leaveName'],
                'leaveNumber'       => $dia['leaveNumber'],
                'hoursLeavePaid'    => $this->horas($dia['leavePaid']),
                'hoursLeaveUnpaid'  => $this->horas($dia['leaveUnpaid']),
                'amountLeavePaid'   => $amountLeaveDia,
                'amountLeaveUnpaid' => round(($dia['leaveUnpaid'] / 60) * $hourCost, 2),
                'minutesOut'        => $dia['minutesOut'],
                'minutesCompensated' => $dia['minutesCompensated'],
                //Minutos exactos (los totales del resumen son la suma de estos)
                'minutesWorked'      => $dia['worked'],
                'minutesExpected'    => $dia['expected'],
                'minutesMissing'     => $dia['missing'],
                'minutesExtra'       => $extra,
                'minutesExtraRaw'    => $extraRaw,
                'minutesLeavePaid'   => round($dia['leavePaid'], 2),
                'minutesLeaveUnpaid' => round($dia['leaveUnpaid'], 2),
                'amountWorked'       => $amountWorkedDia,
                //Total de la jornada: trabajado + permiso con goce + extra (componentes redondeados)
                'amountTotal'        => round($amountWorkedDia + $amountLeaveDia + $amountExtraRed, 2),
                'blocks'             => $dia['blocks'],
                'hourCost'           => round($hourCost, 2),
                'shiftDate'          => $fecha,
                'endDate'            => $endDate,
                'crossesMidnight'    => $endDate !== $fecha
            );

            $cursor->modify('+1 day');
        }

        //Totales con el costo por hora de cada dia (un solo costo: minutos del rango x costo)
        $montos = array('worked' => 0.0, 'leavePaid' => 0.0, 'missing' => 0.0, 'leaveUnpaid' => 0.0);
        foreach ($minutosPorCosto as $item) {
            foreach ($montos as $campo => $monto) {
                $montos[$campo] = $monto + ($item[$campo] / 60) * $item['cost'];
            }
        }
        //Costo de referencia: el que rige al final del rango (sin pasar de hoy)
        $hourCost        = $this->costoDeFecha($costos, max($desdeSalida, min($hoy, $fin->format('Y-m-d'))));
        $amountWorked    = round($montos['worked'], 2);
        $amountLeavePaid = round($montos['leavePaid'], 2);
        $amountExtra     = round($totalAmtExtra, 2);

        return array(
            'schedule'  => $schedule,
            'schedules' => $schedules,
            'schedulePeriods' => $schedulePeriods,
            'hourCosts' => $hourCosts,
            'summary'   => array(
                'hoursWorked'       => $this->horas($totalWorked),
                'hoursExpected'     => $this->horas($totalExpected),
                'hoursMissing'      => $this->horas($totalMissing),
                'hoursExtra'        => $this->horas($totalExtra),
                'minutesLate'       => $totalLate,
                'minutesEarlyLeave' => $totalEarly,
                'hourCost'          => round($hourCost, 2),
                'hourCostMixed'     => count($minutosPorCosto) > 1,
                'extraCostMixed'    => count($costosExtra) > 1,
                'amountWorked'      => $amountWorked,
                'amountOwed'        => round($montos['missing'], 2),
                'amountLate'        => round($totalAmtLate, 2),
                'daysWorkable'      => $daysWorkable,
                'daysWorked'        => $daysWorked,
                'daysAbsent'        => $daysAbsent,
                'daysIncomplete'    => $daysIncomplete,
                'daysLate'          => $daysLate,
                'daysHoliday'       => $daysHoliday,
                'hoursExtraRaw'     => $this->horas($totalExtraRaw),
                'hoursExtraOverCap' => $this->horas($totalOverCap),
                'extraHourCost'     => round($this->costoHoraExtra($schedule, $hourCost), 2),
                'amountExtra'       => $amountExtra,
                'daysEarlyLeave'    => $daysEarlyLeave,
                'daysLeave'         => $daysLeave,
                'daysVacation'      => $daysVacation,
                'minutesOut'        => $totalOut,
                'minutesCompensated' => $totalCompensated,
                'hoursLeavePaid'    => $this->horas($totalLeavePaid),
                'hoursLeaveUnpaid'  => $this->horas($totalLeaveUnpaid),
                'amountLeavePaid'   => $amountLeavePaid,
                'amountLeaveUnpaid' => round($montos['leaveUnpaid'], 2),
                //Minutos exactos del rango (suma de los minutos de cada jornada)
                'minutesWorked'      => $totalWorked,
                'minutesExpected'    => $totalExpected,
                'minutesMissing'     => $totalMissing,
                'minutesExtra'       => $totalExtra,
                'minutesLeavePaid'   => round($totalLeavePaid, 2),
                'minutesLeaveUnpaid' => round($totalLeaveUnpaid, 2),
                //Total a pagar: trabajado + permisos con goce + extras, ya redondeados (lo faltante y lo sin goce no se paga)
                'amountTotal'       => round($amountWorked + $amountLeavePaid + $amountExtra, 2)
            ),
            'days'      => $days
        );
    }

    /**
     * Tramos del plan de un dia en minutos desde las 00:00 de la jornada (para mostrar el horario).
     *
     * @param array|null $schedule  Horario normalizado (schedule / schedules del resultado de calcular).
     * @param int        $dayNumber 1 (lunes) .. 7 (domingo).
     * @return array Lista de [inicio, fin, almuerzo]; vacia si el dia no es laborable. El almuerzo solo es > 0
     *               en un dia de un tramo (en el horario plano, el almuerzo del dia si no es jornada corrida).
     */
    function tramosDelDia($schedule, $dayNumber)
    {
        $plan = $this->planDelDia(is_array($schedule) ? $schedule : null, (int)$dayNumber);
        if (!$plan['workable']) {
            return array();
        }
        $result = array();
        foreach ($plan['blocks'] as $b) {
            $result[] = array($b[0], $b[1], count($plan['blocks']) === 1 ? (int)$plan['lunch'] : 0);
        }
        return $result;
    }

    /**
     * Dias (con decimales) que cubre un permiso segun el horario del colaborador.
     * - Inicio y fin a las 00:00: dias calendario completos con la fecha de fin incluida.
     * - Con hora: por cada jornada, minutos cubiertos dentro de los tramos (sin almuerzo) / minutos esperados
     *   del dia, maximo 1. Sin horario o en dia no laborable: minutos cubiertos / 8 horas, maximo 1.
     *
     * @param array|null $horario Mismo formato que recibe calcular (plano, byYear o periods); null = sin horario.
     * @param string     $start   Inicio 'Y-m-d H:i:s'.
     * @param string     $end     Fin 'Y-m-d H:i:s'.
     * @return float Dias con 2 decimales; 0 si las fechas no son validas o no cubre tiempo del horario.
     */
    function diasPermiso($horario, $start, $end)
    {
        $start    = $this->fechaHoraCompleta($start);
        $end      = $this->fechaHoraCompleta($end);
        $startAbs = $start !== null ? $this->minutosAbsolutos($start) : null;
        $endAbs   = $end !== null ? $this->minutosAbsolutos($end) : null;
        if ($startAbs === null || $endAbs === null || $endAbs < $startAbs) {
            return 0.0;
        }
        if (substr($start, 11) === '00:00:00' && substr($end, 11) === '00:00:00') {
            return (float)(intdiv($endAbs - $startAbs, 1440) + 1);
        }

        $horarios  = $this->prepararHorario($horario);
        $dias      = 0.0;
        $finTurno  = 0;
        //Se inicia un dia antes: el turno anterior puede pasar la medianoche
        $primera   = intdiv($startAbs, 1440) * 1440;
        for ($base = $primera - 1440; $base < $endAbs; $base += 1440) {
            $plan = $this->planDelDia($this->horarioDeFecha($horarios, gmdate('Y-m-d', $base * 60)), (int)gmdate('N', $base * 60));
            $a    = $startAbs - $base;
            $b    = $endAbs - $base;

            if (!$plan['workable'] || $plan['expected'] <= 0) {
                //Dia sin turno: no se repite lo que ya cubrio el turno nocturno del dia anterior
                if ($base >= $primera) {
                    $minutos = max(0, min(1440, $b) - max(0, $a, $finTurno));
                    $dias   += min(1, $minutos / self::MINUTOS_DIA_HABIL);
                }
                $finTurno = 0;
                continue;
            }

            $minutos = 0;
            foreach ($plan['blocks'] as $t) {
                $minutos += max(0, min($t[1], $b) - max($t[0], $a));
            }
            //El almuerzo flotante (dia de un tramo) va a la mitad del tramo y no cuenta como tiempo de permiso
            if (count($plan['blocks']) === 1 && $plan['lunch'] > 0) {
                $t        = $plan['blocks'][0];
                $almuerzo = $t[0] + intdiv($t[1] - $t[0] - $plan['lunch'], 2);
                $minutos -= max(0, min($almuerzo + $plan['lunch'], $b) - max($almuerzo, $a));
            }
            $dias    += min(1, $minutos / $plan['expected']);
            $finTurno = max(0, $plan['blocks'][count($plan['blocks']) - 1][1] - 1440);
        }

        //Un permiso de pocos minutos no debe quedar en cero
        return $dias > 0 ? max(0.01, round($dias, 2)) : 0.0;
    }

    /**
     * Elige la jornada de una marca que cae en la zona compartida entre el turno anterior (que pasa la
     * medianoche) y la jornada de su propio dia calendario.
     *
     * @param array $marca Marca normalizada (abs, type).
     * @param array $prev  Jornada anterior (su ventana contiene la marca).
     * @param array $cur   Jornada del dia calendario de la marca.
     * @return string Fecha de la jornada elegida.
     */
    private function elegirJornada(array $marca, array $prev, array $cur)
    {
        $relPrev = $marca['abs'] - $prev['baseAbs'];
        $relCur  = $marca['abs'] - $cur['baseAbs'];
        $tipo    = $marca['type'];
        $esBreak = strpos($tipo, 'BREAK') !== false;

        //Una ENTRADA despues del fin del turno anterior abre la jornada del dia
        if (!$esBreak && strpos($tipo, 'ENTRADA') !== false && $relPrev >= $prev['lastEnd']) {
            return $cur['date'];
        }
        $firstCur = $cur['conTramos'] ? $cur['plan']['blocks'][0][0] : null;
        //Una SALIDA antes del inicio del turno del dia (o en un dia sin turno) cierra el turno anterior
        if (!$esBreak && strpos($tipo, 'SALIDA') !== false && ($firstCur === null || $relCur <= $firstCur)) {
            return $prev['date'];
        }
        if (!$cur['conTramos']) {
            return $prev['date'];
        }
        //Gana el tramo mas cercano; empate = jornada anterior
        return $this->distanciaTramos($relCur, $cur['plan']['blocks']) < $this->distanciaTramos($relPrev, $prev['plan']['blocks'])
            ? $cur['date']
            : $prev['date'];
    }

    /**
     * Distancia en minutos de un minuto al tramo mas cercano (0 si esta dentro de un tramo).
     *
     * @param int   $minuto Minuto relativo a la jornada.
     * @param array $blocks Lista de [inicio, fin].
     * @return int
     */
    private function distanciaTramos($minuto, array $blocks)
    {
        $min = PHP_INT_MAX;
        foreach ($blocks as $b) {
            if ($minuto >= $b[0] && $minuto < $b[1]) {
                return 0;
            }
            $min = min($min, $minuto < $b[0] ? $b[0] - $minuto : $minuto - $b[1] + 1);
        }
        return $min;
    }

    /**
     * Normaliza una sola vez los horarios que recibe calcular / diasPermiso.
     *
     * @param array|null $horario Plano; ['byYear' => [anio => horario|null], 'default' => horario|null]; o con
     *                            'periods' => [['from' => 'Y-m-d', 'schedule' => horario|null], ...] (vigencias, ascendente).
     * @return array {periods: array|null, byYear: array, default: horario normalizado|null}
     */
    private function prepararHorario($horario)
    {
        $porAnio = is_array($horario) && array_key_exists('byYear', $horario);
        $result  = array(
            'periods' => null,
            'byYear'  => array(),
            'default' => $this->normalizarHorario($porAnio ? (isset($horario['default']) ? $horario['default'] : null) : $horario)
        );
        if (!$porAnio) {
            return $result;
        }
        if (!empty($horario['periods'])) {
            $result['periods'] = array();
            foreach ($horario['periods'] as $periodo) {
                $result['periods'][] = array('from' => (string)$periodo['from'], 'schedule' => $this->normalizarHorario($periodo['schedule']));
            }
            return $result;
        }
        foreach (is_array($horario['byYear']) ? $horario['byYear'] : array() as $anio => $item) {
            $result['byYear'][(int)$anio] = $this->normalizarHorario($item);
        }
        return $result;
    }

    /**
     * Horario que rige en una fecha (la de INICIO del turno).
     *
     * @param array  $horarios Resultado de prepararHorario.
     * @param string $fecha    'Y-m-d'.
     * @return array|null Horario normalizado.
     */
    private function horarioDeFecha(array $horarios, $fecha)
    {
        if ($horarios['periods'] !== null) {
            $result = $horarios['periods'][0]['schedule'];
            foreach ($horarios['periods'] as $periodo) {
                if ($periodo['from'] > $fecha) {
                    break;
                }
                $result = $periodo['schedule'];
            }
            return $result;
        }
        $anio = (int)substr($fecha, 0, 4);
        return array_key_exists($anio, $horarios['byYear']) ? $horarios['byYear'][$anio] : $horarios['default'];
    }

    /**
     * Costo por hora como lista de vigencias ordenada.
     *
     * @param float|array $hourCost
     * @return array [['from' => 'Y-m-d', 'cost' => float], ...]; '' = desde siempre.
     */
    private function normalizarCostos($hourCost)
    {
        if (!is_array($hourCost) || empty($hourCost)) {
            return array(array('from' => '', 'cost' => is_array($hourCost) ? 0.0 : (float)$hourCost));
        }
        $result = array();
        foreach ($hourCost as $item) {
            $result[] = array('from' => (string)$item['from'], 'cost' => (float)$item['cost']);
        }
        usort($result, function ($a, $b) {
            return strcmp($a['from'], $b['from']);
        });
        return $result;
    }

    /**
     * Costo por hora que rige en una fecha.
     *
     * @param array  $costos Resultado de normalizarCostos.
     * @param string $fecha  'Y-m-d'.
     * @return float
     */
    private function costoDeFecha(array $costos, $fecha)
    {
        $result = $costos[0]['cost'];
        foreach ($costos as $item) {
            if ($item['from'] <= $fecha) {
                $result = $item['cost'];
            }
        }
        return $result;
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
     * Plan de un dia segun el horario: tramos, almuerzo y minutos esperados.
     * - Con blocksByDay: los tramos del dia; un tramo = almuerzo 'lunch' del tramo (flotante a la mitad del
     *   tramo; 0 = sin almuerzo); dos o mas tramos = sin almuerzo (el hueco es la pausa) y esperadas = suma de
     *   los tramos. El lunchMin de la cabecera no se usa con tramos.
     * - Sin minutesByDay: laborable si el dia esta en workDays y esperadas = fin - inicio - almuerzo.
     * - Con minutesByDay (E): laborable si E > 0; si E == fin - inicio - almuerzo se usa [inicio, fin] con
     *   almuerzo; si no, jornada corrida [inicio, inicio + E] sin almuerzo.
     *
     * @param array|null $schedule  Horario normalizado.
     * @param int        $dayNumber 1 (lunes) .. 7 (domingo).
     * @return array workable, start, end, lunch, lunchMax (pausa pagada en jornada corrida), expected (minutos),
     *               blocks (lista de [inicio, fin]) y fromBlocks (el plan viene de blocksByDay)
     */
    private function planDelDia($schedule, $dayNumber)
    {
        if ($schedule === null) {
            return array('workable' => false, 'start' => 0, 'end' => 0, 'lunch' => 0, 'lunchMax' => 0, 'expected' => 0, 'blocks' => array(), 'fromBlocks' => false);
        }
        $start = $schedule['startMin'];
        $end   = $schedule['endMin'];
        $lunch = $schedule['lunchMin'];

        //Horario por tramos (quebrado y/o turno que pasa la medianoche)
        if ($schedule['blocksByDay'] !== null) {
            $tramos  = isset($schedule['blocksByDay'][$dayNumber]) ? $schedule['blocksByDay'][$dayNumber] : array();
            $minutos = (int)$schedule['minutesByDay'][$dayNumber];
            if (empty($tramos) || $minutos <= 0) {
                return array('workable' => false, 'start' => $start, 'end' => $end, 'lunch' => $lunch, 'lunchMax' => 0, 'expected' => 0, 'blocks' => array(), 'fromBlocks' => true);
            }
            $blocks = array();
            foreach ($tramos as $t) {
                $blocks[] = array($t['start'], $t['end']);
            }
            //Almuerzo del tramo (solo dia de un tramo); el lunchMin de la cabecera no se usa con tramos
            $lunchDia = count($blocks) === 1 ? (int)$tramos[0]['lunch'] : 0;
            return array(
                'workable'   => true,
                'start'      => $blocks[0][0],
                'end'        => $blocks[count($blocks) - 1][1],
                'lunch'      => $lunchDia,
                'lunchMax'   => $lunchDia,
                'expected'   => $minutos,
                'blocks'     => $blocks,
                'fromBlocks' => true
            );
        }

        if ($schedule['minutesByDay'] === null) {
            $workable = in_array($dayNumber, $schedule['workDays'], true);
            return array(
                'workable'   => $workable,
                'start'      => $start,
                'end'        => $end,
                'lunch'      => $lunch,
                'lunchMax'   => $lunch,
                'expected'   => $workable ? max(0, $end - $start - $lunch) : 0,
                'blocks'     => $workable ? array(array($start, $end)) : array(),
                'fromBlocks' => false
            );
        }

        $minutos = (int)$schedule['minutesByDay'][$dayNumber];
        if ($minutos <= 0) {
            return array('workable' => false, 'start' => $start, 'end' => $end, 'lunch' => $lunch, 'lunchMax' => $lunch, 'expected' => 0, 'blocks' => array(), 'fromBlocks' => false);
        }
        $lunchMax = $lunch;
        if ($minutos !== $end - $start - $lunch) {
            $end   = $start + $minutos;
            $lunch = 0;
        }
        return array('workable' => true, 'start' => $start, 'end' => $end, 'lunch' => $lunch, 'lunchMax' => $lunchMax, 'expected' => $minutos, 'blocks' => array(array($start, $end)), 'fromBlocks' => false);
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
     * Calcula los minutos de una jornada.
     *
     * @param array      $lista    Marcas de la jornada ordenadas (key, time, minutes relativos a la jornada, type).
     * @param array|null $schedule  Horario normalizado.
     * @param array      $plan      Plan del dia (planDelDia).
     * @param bool       $workable  Dia laborable (segun el horario y que no sea feriado).
     * @param bool       $isFuture  Fecha posterior a hoy.
     * @param bool       $isHoliday   Dia feriado.
     * @param array      $permisosDia Permisos aprobados de la jornada (permisosDeJornada).
     * @return array worked, expected, missing, extra, minutesLate, minutesEarlyLeave, firstIn, lastOut, marks, paired,
     *               status, leavePaid, leaveUnpaid, leaveName, leaveNumber, leaveFull, minutesOut, minutesCompensated, blocks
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
            'minutesCompensated' => 0,
            'blocks'            => array()
        );

        //Tramos de la jornada (se informan en los dias laborables, tambien futuros)
        $blocks = $workable ? $plan['blocks'] : array();
        foreach ($blocks as $b) {
            $dia['blocks'][] = array(
                'start'             => $this->horaTramo($b[0]),
                'startNextDay'      => $b[0] >= 1440,
                'end'               => $this->horaTramo($b[1]),
                'endNextDay'        => $b[1] >= 1440,
                'minutes'           => $b[1] - $b[0],
                'lunch'             => count($blocks) === 1 ? (int)$plan['lunch'] : 0,
                'present'           => false,
                'minutesLate'       => 0,
                'minutesEarlyLeave' => 0
            );
        }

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

        //Todas las marcas se muestran (las del dia siguiente con "(+1)"); las de BREAK no definen la entrada ni la salida
        $validas = array();
        foreach ($lista as $marca) {
            $dia['marks'][] = trim($marca['time'] . ' ' . $marca['type']) . $this->sufijoDia($marca['minutes']);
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
        $dia['firstIn'] = $entrada ? $entrada['time'] . $this->sufijoDia($entrada['minutes']) : null;
        $dia['lastOut'] = $salida ? $salida['time'] . $this->sufijoDia($salida['minutes']) : null;

        if (count($validas) === 0) {
            if ($isHoliday) {
                $dia['status'] = self::STATUS_FERIADO;
            } elseif ($schedule === null) {
                $dia['status'] = self::STATUS_SIN_HORARIO;
            } elseif ($workable) {
                $dia['status']  = self::STATUS_AUSENTE;
                $dia['missing'] = $expected;
                $this->aplicarPermiso($dia, $permisosDia, $this->mapaPermisos($permisosDia, $blocks), array(), $blocks);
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
                $this->aplicarPermiso($dia, $permisosDia, $this->mapaPermisos($permisosDia, $blocks), array(), $blocks);
            }
            return $dia;
        }

        $dia['paired'] = true;
        $in            = $entrada['minutes'];
        $out           = $salida['minutes'];
        $bruto         = max(0, $out - $in);

        //Feriado (con o sin horario, laborable o no): todo lo trabajado se paga solo como extra y no hay deuda
        if ($isHoliday) {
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

        //Dia no laborable: todo lo trabajado se paga solo como extra y no hay deuda
        if (!$workable) {
            $dia['extra']  = $bruto;
            $dia['status'] = self::STATUS_LIBRE;
            return $dia;
        }

        $multi    = count($blocks) > 1;
        $ultimo   = count($blocks) - 1;
        $start    = $plan['start'];
        $end      = $plan['end'];
        $lunch    = $plan['lunch'];
        $lunchMax = $plan['lunchMax'];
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
        $enPausa      = $this->mapaMinutos($this->buscarPausas($lista, $entrada, $salida));
        $cubierto     = $this->mapaPermisos($permisosDia, $blocks);
        $presenteReal = array();
        for ($m = $in; $m < $out; $m++) {
            if (!isset($enPausa[$m])) {
                $presenteReal[$m] = true;
            }
        }
        $presente = array();
        for ($m = $inEff; $m < $outEff; $m++) {
            if (!isset($enPausa[$m])) {
                $presente[$m] = true;
            }
        }

        //Llegada y salida de cada tramo: el primero usa la entrada del dia, el ultimo la salida;
        //los intermedios el primer / ultimo minuto presente dentro del tramo
        $llegadas = array();
        $salidas  = array();
        foreach ($blocks as $k => $b) {
            $primero = null;
            $ultimoP = null;
            for ($m = $b[0]; $m < $b[1]; $m++) {
                if (isset($presenteReal[$m])) {
                    if ($primero === null) {
                        $primero = $m;
                    }
                    $ultimoP = $m;
                }
            }
            $dia['blocks'][$k]['present'] = $primero !== null;
            $llegadas[$k] = $k === 0 ? $in : $primero;
            $salidas[$k]  = $k === $ultimo ? $out : ($ultimoP !== null ? $ultimoP + 1 : null);
            //Horario quebrado: la tolerancia tambien perdona la llegada / salida de los tramos intermedios
            if ($multi && $forgive && $primero !== null) {
                if ($k > 0 && $primero > $b[0] && $primero <= $b[0] + $tolIn) {
                    for ($m = $b[0]; $m < $primero; $m++) {
                        $presente[$m] = true;
                    }
                }
                if ($k < $ultimo && $ultimoP + 1 < $b[1] && $ultimoP + 1 >= $b[1] - $tolOut) {
                    for ($m = $ultimoP + 1; $m < $b[1]; $m++) {
                        $presente[$m] = true;
                    }
                }
            }
        }

        $presenciaVentana = 0;
        $pausaVentana     = 0;
        $pausaNoCubierta  = 0;
        foreach ($blocks as $b) {
            for ($m = $b[0]; $m < $b[1]; $m++) {
                if (isset($presente[$m])) {
                    $presenciaVentana++;
                } elseif (isset($enPausa[$m])) {
                    $pausaVentana++;
                    if (!isset($cubierto[$m])) {
                        $pausaNoCubierta++;
                    }
                }
            }
        }

        //Horas pagables: presencia dentro de los tramos y el almuerzo segun el tipo de jornada
        $cargoAlmuerzo    = 0;
        $almuerzoNoTomado = 0;
        $inicioAlmuerzo   = null;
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
            //Jornada corrida: las pausas hasta el almuerzo del horario se pagan (horario quebrado: lunchMax = 0)
            $worked         = $presenciaVentana + min($pausaVentana, $lunchMax);
            $pausaPermitida = $lunchMax;
            //Horario quebrado: lo trabajado en el hueco entre tramos solo compensa si marco una pausa que lo toca
            if ($multi) {
                $enHueco      = 0;
                $huecoMarcado = false;
                for ($k = 1; $k <= $ultimo; $k++) {
                    for ($m = $blocks[$k - 1][1]; $m < $blocks[$k][0]; $m++) {
                        if (isset($presente[$m])) {
                            $enHueco++;
                        } elseif (isset($enPausa[$m])) {
                            $huecoMarcado = true;
                        }
                    }
                }
                $almuerzoNoTomado = $huecoMarcado ? $enHueco : 0;
            }
        }
        $worked = max(0, min($worked, $expected));

        //Extra: presencia real antes del primer tramo y despues del ultimo (el hueco entre tramos no es extra;
        //la tolerancia se aplica despues de compensar)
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

        //Tardanza y salida temprana por tramo: solo minutos de trabajo (no el almuerzo) no cubiertos por permiso;
        //un permiso al inicio corre la entrada esperada y uno al final adelanta la salida esperada
        $minutesLate     = 0;
        $minutesEarly    = 0;
        $tramoSinPresencia = false;
        foreach ($blocks as $k => $b) {
            if ($multi && !$dia['blocks'][$k]['present']) {
                //Horario quebrado: tramo completo sin presencia = minutos faltantes (no tardanza); INCOMPLETO si no lo cubre un permiso
                for ($m = $b[0]; $m < $b[1]; $m++) {
                    if (!isset($cubierto[$m])) {
                        $tramoSinPresencia = true;
                        break;
                    }
                }
                continue;
            }
            $entradaEsperada = $b[0];
            while ($entradaEsperada < $b[1] && isset($cubierto[$entradaEsperada])) {
                $entradaEsperada++;
            }
            $lateTramo = 0;
            $llegada   = $llegadas[$k];
            if ($llegada > $entradaEsperada + $tolIn) {
                for ($m = $b[0]; $m < min($llegada, $b[1]); $m++) {
                    if (!isset($cubierto[$m]) && !$this->enAlmuerzo($m, $inicioAlmuerzo, $lunch)) {
                        $lateTramo++;
                    }
                }
            }

            $salidaEsperada = $b[1];
            while ($salidaEsperada > $b[0] && isset($cubierto[$salidaEsperada - 1])) {
                $salidaEsperada--;
            }
            $earlyTramo = 0;
            $salidaT    = $salidas[$k];
            if ($salidaT < $salidaEsperada - $tolOut) {
                for ($m = max($salidaT, $b[0]); $m < $b[1]; $m++) {
                    if (!isset($cubierto[$m]) && !$this->enAlmuerzo($m, $inicioAlmuerzo, $lunch)) {
                        $earlyTramo++;
                    }
                }
            }
            $dia['blocks'][$k]['minutesLate']       = $lateTramo;
            $dia['blocks'][$k]['minutesEarlyLeave'] = $earlyTramo;
            $minutesLate  += $lateTramo;
            $minutesEarly += $earlyTramo;
        }

        $dia['worked']            = $worked;
        $dia['minutesLate']       = $minutesLate;
        $dia['minutesEarlyLeave'] = $minutesEarly;
        $dia['missing']           = max(0, $expected - $worked);
        //Salida temporal no justificada: pausas sin permiso que pasan del almuerzo permitido
        $dia['minutesOut']        = max(0, $pausaNoCubierta - $pausaPermitida);
        //Primero los permisos justifican lo que falta
        $this->aplicarPermiso($dia, $permisosDia, $cubierto, $presente, $blocks);

        //Compensacion (compensateTime): lo que aun falta (tardanza, exceso de almuerzo, salida temprana) se
        //repone en la misma jornada con el almuerzo / hueco no tomado, luego con lo trabajado despues del fin y
        //antes del inicio. Lo usado para compensar deja de ser extra. La tardanza y la salida temprana se siguen informando.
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
            if ($tramoSinPresencia && $dia['missing'] > 0) {
                $dia['status'] = self::STATUS_INCOMPLETO;
            } elseif ($minutesLate > 0) {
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
     * Indica si un minuto cae en la franja del almuerzo flotante (solo jornadas de un tramo con almuerzo).
     *
     * @param int      $minuto
     * @param int|null $inicioAlmuerzo Inicio de la franja (null = sin almuerzo).
     * @param int      $lunch          Minutos de almuerzo.
     * @return bool
     */
    private function enAlmuerzo($minuto, $inicioAlmuerzo, $lunch)
    {
        return $inicioAlmuerzo !== null && $minuto >= $inicioAlmuerzo && $minuto < $inicioAlmuerzo + $lunch;
    }

    /**
     * Cubre con los permisos aprobados los minutos de los tramos en que la persona no estuvo.
     * Lo cubierto deja de ser deuda y se reparte en con goce / sin goce segun paidRatio.
     * Si cubre toda la jornada (sin minutos trabajados) el estado pasa a PERMISO o VACACIONES.
     *
     * @param array $dia         Dia en calculo (se modifica).
     * @param array $permisosDia Permisos de la jornada (permisosDeJornada).
     * @param array $cubierto    Minuto => indice del permiso (mapaPermisos).
     * @param array $presente    Minuto => true cuando la persona estuvo presente.
     * @param array $blocks      Tramos del dia (lista de [inicio, fin]).
     * @return void
     */
    private function aplicarPermiso(array &$dia, array $permisosDia, array $cubierto, array $presente, array $blocks)
    {
        if (empty($cubierto) || $dia['missing'] <= 0) {
            return;
        }
        $minutos    = 0;
        $ratio      = 0.0;
        $vacaciones = 0;
        foreach ($blocks as $b) {
            for ($m = $b[0]; $m < $b[1]; $m++) {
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
     * Pausas de la jornada: cada SALIDA* (BREAK o no) seguida de una ENTRADA* entre la entrada y la salida.
     * Una salida sin entrada posterior antes de la salida del dia se ignora (no se sabe cuando regreso).
     *
     * @param array $lista   Marcas de la jornada ordenadas (key, minutes, type).
     * @param array $entrada Marca de entrada.
     * @param array $salida  Marca de salida.
     * @return array Lista de [inicio, fin] en minutos de la jornada.
     */
    private function buscarPausas(array $lista, array $entrada, array $salida)
    {
        $pausas = array();
        $inicio = null;
        foreach ($lista as $marca) {
            if ($marca['key'] <= $entrada['key'] || $marca['key'] >= $salida['key']) {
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
            for ($m = max(0, $intervalo[0]); $m < $intervalo[1]; $m++) {
                $mapa[$m] = true;
            }
        }
        return $mapa;
    }

    /**
     * Minutos de los tramos cubiertos por permisos: minuto => indice del permiso (gana el primero).
     *
     * @param array $permisosDia Permisos de la jornada con a / b (minutos de la jornada).
     * @param array $blocks      Tramos del dia (lista de [inicio, fin]).
     * @return array
     */
    private function mapaPermisos(array $permisosDia, array $blocks)
    {
        $mapa = array();
        foreach ($permisosDia as $indice => $permiso) {
            foreach ($blocks as $b) {
                for ($m = max($b[0], $permiso['a']); $m < min($b[1], $permiso['b']); $m++) {
                    if (!isset($mapa[$m])) {
                        $mapa[$m] = $indice;
                    }
                }
            }
        }
        return $mapa;
    }

    /**
     * Normaliza los permisos aprobados: minutos absolutos de inicio y fin, nombre, numero, fraccion pagada
     * y si es vacacion. Inicio y fin a las 00:00 = dias completos con la fecha de fin incluida (fullDay).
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
            $fullDay = substr($start, 11) === '00:00:00' && substr($end, 11) === '00:00:00';
            if ($fullDay) {
                $endAbs += 1440;
            }
            if ($endAbs <= $startAbs) {
                continue;
            }
            $ratio    = $this->valor($permiso, 'paidRatio');
            $result[] = array(
                'startAbs'   => $startAbs,
                'endAbs'     => $endAbs,
                'fullDay'    => $fullDay,
                'startDate'  => substr($start, 0, 10),
                'endDate'    => substr($end, 0, 10),
                'name'       => trim((string)$this->valor($permiso, 'name')),
                'number'     => trim((string)$this->valor($permiso, 'number')),
                'paidRatio'  => is_numeric($ratio) ? max(0.0, min(1.0, (float)$ratio)) : 1.0,
                'isVacation' => (bool)$this->valor($permiso, 'isVacation')
            );
        }
        return $result;
    }

    /**
     * Permisos que tocan una jornada, con a / b = minutos de la jornada que cubren.
     * - Dia completo: cubre toda la jornada [0, limite) si la fecha de la jornada esta en su rango.
     * - Con hora: se recorta contra [0, limite) en minutos absolutos (luego mapaPermisos lo recorta a los tramos).
     *
     * @param array  $permisos Permisos normalizados.
     * @param string $fecha    Fecha de la jornada 'Y-m-d'.
     * @param int    $baseAbs  Minutos absolutos de las 00:00 de la jornada.
     * @param int    $limite   Fin de la jornada en minutos (1440 o el fin del ultimo tramo si pasa la medianoche).
     * @return array
     */
    private function permisosDeJornada(array $permisos, $fecha, $baseAbs, $limite)
    {
        $result = array();
        if (empty($permisos)) {
            return $result;
        }
        foreach ($permisos as $permiso) {
            if ($permiso['fullDay']) {
                if ($fecha < $permiso['startDate'] || $fecha > $permiso['endDate']) {
                    continue;
                }
                $a = 0;
                $b = $limite;
            } else {
                $a = max(0, $permiso['startAbs'] - $baseAbs);
                $b = min($limite, $permiso['endAbs'] - $baseAbs);
            }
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
     * Busca la entrada y la salida de la jornada.
     *
     * @param array $validas Marcas de la jornada sin BREAK, ordenadas.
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

        //Sin tipo: primera y ultima marca de la jornada
        if (!$conTipo) {
            if (count($validas) < 2) {
                return array(count($validas) === 1 ? $validas[0] : null, null);
            }
            $primera = $validas[0];
            $ultima  = $validas[count($validas) - 1];
            if ($ultima['key'] <= $primera['key']) {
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
            if (strpos($marca['type'], 'SALIDA') !== false && $marca['key'] > $entrada['key']) {
                $salida = $marca;
            }
        }
        return array($entrada, $salida);
    }

    /**
     * Normaliza el horario recibido; null si no esta configurado o es invalido (fin <= inicio y sin tramos).
     * Con blocksByDay validos el horario es valido aunque la cabecera no tenga inicio / fin: se toman del
     * primer inicio y el ultimo fin de los tramos.
     *
     * @param array|null $horario
     * @return array|null startTime, endTime, toleranceMin, lunchMin, workDays, startMin, endMin, toleranceInMin,
     *                    toleranceOutMin, forgiveTolerance, minutesByDay, blocksByDay, maxExtraMinWeek, extraHourCost,
     *                    extraHourFactor, source, departamentName, compensateTime
     */
    private function normalizarHorario($horario)
    {
        if (!is_array($horario)) {
            return null;
        }
        $lunchMin = max(0, (int)(isset($horario['lunchMin']) ? $horario['lunchMin'] : 0));
        $bloques  = $this->normalizarBloques(isset($horario['blocksByDay']) ? $horario['blocksByDay'] : null);
        $startMin = $this->minutosDeHora(isset($horario['startTime']) ? $horario['startTime'] : '');
        $endMin   = $this->minutosDeHora(isset($horario['endTime']) ? $horario['endTime'] : '');
        if ($startMin === null || $endMin === null || $endMin <= $startMin) {
            if ($bloques === null) {
                return null;
            }
            //Cabecera desde los tramos: primer inicio y ultimo fin de la semana
            $startMin = null;
            $endMin   = null;
            foreach ($bloques as $lista) {
                if (empty($lista)) {
                    continue;
                }
                $startMin = $startMin === null ? $lista[0]['start'] : min($startMin, $lista[0]['start']);
                $endMin   = $endMin === null ? $lista[count($lista) - 1]['end'] : max($endMin, $lista[count($lista) - 1]['end']);
            }
        }

        //Tolerancia de entrada: toleranceInMin o, si no viene, la tolerancia de siempre (toleranceMin)
        $toleranceIn  = isset($horario['toleranceInMin']) ? max(0, (int)$horario['toleranceInMin']) : null;
        $toleranceMin = isset($horario['toleranceMin']) ? max(0, (int)$horario['toleranceMin']) : ($toleranceIn !== null ? $toleranceIn : 0);
        $toleranceIn  = $toleranceIn !== null ? $toleranceIn : $toleranceMin;
        $workDays     = $this->parseWorkDays(isset($horario['workDays']) ? $horario['workDays'] : array());

        //Minutos esperados por dia: si vienen, definen tambien los dias laborables (minutos > 0)
        $minutesByDay = null;
        if ($bloques !== null) {
            //Con tramos: un tramo = duracion - almuerzo del tramo; varios tramos = suma de los tramos (sin almuerzo)
            $minutesByDay = array();
            $workDays     = array();
            for ($d = 1; $d <= 7; $d++) {
                $lista   = $bloques[$d];
                $minutos = 0;
                if (count($lista) === 1) {
                    $minutos = max(0, $lista[0]['end'] - $lista[0]['start'] - $lista[0]['lunch']);
                } else {
                    foreach ($lista as $t) {
                        $minutos += $t['end'] - $t['start'];
                    }
                }
                $minutesByDay[$d] = $minutos;
                if ($minutos > 0) {
                    $workDays[] = $d;
                }
            }
        } elseif (isset($horario['minutesByDay']) && is_array($horario['minutesByDay'])) {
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
            'startTime'        => sprintf('%02d:%02d:00', intdiv($startMin % 1440, 60), $startMin % 60),
            'endTime'          => sprintf('%02d:%02d:00', intdiv($endMin % 1440, 60), $endMin % 60),
            'toleranceMin'     => $toleranceMin,
            'lunchMin'         => $lunchMin,
            'workDays'         => $workDays,
            'startMin'         => $startMin,
            'endMin'           => $endMin,
            'toleranceInMin'   => $toleranceIn,
            'toleranceOutMin'  => isset($horario['toleranceOutMin']) ? max(0, (int)$horario['toleranceOutMin']) : 0,
            'forgiveTolerance' => !empty($horario['forgiveTolerance']),
            'minutesByDay'     => $minutesByDay,
            //Tramos por dia en minutos de la jornada (null = horario plano de una franja)
            'blocksByDay'      => $bloques,
            'maxExtraMinWeek'  => isset($horario['maxExtraMinWeek']) ? max(0, (int)round((float)$horario['maxExtraMinWeek'])) : 0,
            'extraHourCost'    => isset($horario['extraHourCost']) ? max(0.0, (float)$horario['extraHourCost']) : 0.0,
            'extraHourFactor'  => isset($horario['extraHourFactor']) && is_numeric($horario['extraHourFactor']) ? max(0.0, (float)$horario['extraHourFactor']) : 1.0,
            'source'           => isset($horario['source']) ? (string)$horario['source'] : 'EMPLOYEE',
            'departamentName'  => isset($horario['departamentName']) ? (string)$horario['departamentName'] : '',
            //Compensar en la misma jornada lo que falta con almuerzo no tomado y tiempo fuera del horario
            'compensateTime'   => !empty($horario['compensateTime'])
        );
    }

    /**
     * Normaliza los tramos por dia (blocksByDay). Cada tramo: start >= 0, end > start, end <= 2880 (fin del dia
     * siguiente); se ordenan por inicio y se descartan los que se solapan con el anterior o hacen que la
     * jornada dure mas de 24 horas (la validacion completa la hace quien guarda el horario).
     * lunch (minutos de almuerzo flotante) solo vale en un dia de UN tramo y menor que su duracion; con dos o
     * mas tramos se fuerza a 0.
     *
     * @param mixed $valor [1..7 => [['start' => int, 'end' => int, 'lunch' => int], ...]] (arreglos u objetos).
     * @return array|null [1..7 => [['start' => int, 'end' => int, 'lunch' => int], ...]]; null si no hay ningun tramo valido.
     */
    private function normalizarBloques($valor)
    {
        if (!is_array($valor)) {
            return null;
        }
        $result = array();
        $total  = 0;
        for ($d = 1; $d <= 7; $d++) {
            $lista = isset($valor[$d]) ? $valor[$d] : (isset($valor[(string)$d]) ? $valor[(string)$d] : array());
            $tramos = array();
            foreach ((array)$lista as $t) {
                $s = $this->valor($t, 'start');
                $e = $this->valor($t, 'end');
                if (!is_numeric($s) || !is_numeric($e)) {
                    continue;
                }
                $s = (int)$s;
                $e = (int)$e;
                if ($s < 0 || $e <= $s || $e > 2880) {
                    continue;
                }
                $l        = $this->valor($t, 'lunch');
                $tramos[] = array('start' => $s, 'end' => $e, 'lunch' => is_numeric($l) ? max(0, (int)$l) : 0);
            }
            usort($tramos, function ($a, $b) {
                return $a['start'] - $b['start'];
            });
            $validos = array();
            foreach ($tramos as $t) {
                $n = count($validos);
                if ($n > 0 && ($t['start'] < $validos[$n - 1]['end'] || $t['end'] - $validos[0]['start'] > 1440)) {
                    continue;
                }
                $validos[] = $t;
            }
            //Almuerzo solo en dia de un tramo y menor que la duracion del tramo
            foreach ($validos as $i => $t) {
                if (count($validos) > 1 || $t['lunch'] >= $t['end'] - $t['start']) {
                    $validos[$i]['lunch'] = 0;
                }
            }
            $result[$d] = $validos;
            $total     += count($validos);
        }
        return $total > 0 ? $result : null;
    }

    /**
     * Hora 'HH:MM' de un minuto de la jornada (los minutos >= 1440 son del dia siguiente).
     *
     * @param int $minuto
     * @return string
     */
    private function horaTramo($minuto)
    {
        $minuto = (int)$minuto % 1440;
        return sprintf('%02d:%02d', intdiv($minuto, 60), $minuto % 60);
    }

    /**
     * Sufijo de dia para mostrar marcas que caen despues de la fecha de la jornada: " (+1)".
     *
     * @param int $minuto Minuto relativo a las 00:00 de la jornada.
     * @return string Vacio si la marca es del mismo dia.
     */
    private function sufijoDia($minuto)
    {
        $offset = intdiv(max(0, (int)$minuto), 1440);
        return $offset > 0 ? ' (+' . $offset . ')' : '';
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
