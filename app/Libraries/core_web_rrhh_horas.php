<?php
//posme:2026-12-09
namespace App\Libraries;

/**
 * Calculo de horas trabajadas, esperadas, perdidas y extra de un colaborador a partir de sus
 * marcas de asistencia y su horario laboral.
 *
 * Libreria PURA: no consulta la base de datos ni la sesion; recibe todo por parametro.
 *
 * Reglas:
 * - Se evalua cada dia calendario del rango; las marcas cuyo tipo contiene 'BREAK' se ignoran.
 * - Entrada = primera marca ENTRADA*; salida = ultima marca SALIDA* posterior a la entrada.
 *   Si ninguna marca del dia trae tipo ENTRADA/SALIDA se usan la primera y la ultima marca.
 * - Una sola marca o sin pareja -> INCOMPLETO (trabajadas 0).
 * - Dia laborable sin marcas (fecha <= hoy) -> AUSENTE; fecha > hoy -> FUTURO.
 * - Dia no laborable con pareja valida -> LIBRE (todas las horas son extra, sin deuda).
 * - Esperadas = (fin - inicio) - almuerzo. Trabajadas = interseccion de [entrada, salida] con el
 *   horario, menos el almuerzo cuando esa interseccion supera el doble del almuerzo.
 * - Tardanza: si la entrada pasa de inicio + tolerancia se cuentan los minutos desde el inicio.
 */
class core_web_rrhh_horas
{
    const STATUS_COMPLETO    = 'COMPLETO';
    const STATUS_TARDE       = 'TARDE';
    const STATUS_INCOMPLETO  = 'INCOMPLETO';
    const STATUS_AUSENTE     = 'AUSENTE';
    const STATUS_LIBRE       = 'LIBRE';
    const STATUS_FUTURO      = 'FUTURO';
    const STATUS_SIN_HORARIO = 'SIN_HORARIO';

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
     * @param array|null $horario     null o ['startTime','endTime','toleranceMin','lunchMin','workDays'].
     * @param string     $fechaInicio Fecha inicial 'Y-m-d'.
     * @param string     $fechaFin    Fecha final 'Y-m-d' (incluida).
     * @param float      $hourCost    Costo por hora del colaborador.
     * @param string|null $hoy        Fecha de corte 'Y-m-d' para no contar ausencias futuras (default hoy).
     * @return array ['schedule' => array|null, 'summary' => array, 'days' => array]
     */
    function calcular(array $marcas, $horario, $fechaInicio, $fechaFin, $hourCost, $hoy = null)
    {
        $hoy      = $hoy ? (string)$hoy : date('Y-m-d');
        $hourCost = (float)$hourCost;
        $schedule = $this->normalizarHorario($horario);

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
        $totalLate      = 0;
        $totalEarly     = 0;
        $daysWorkable   = 0;
        $daysWorked     = 0;
        $daysAbsent     = 0;
        $daysIncomplete = 0;
        $daysLate       = 0;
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

        while ($cursor <= $fin) {
            $fecha      = $cursor->format('Y-m-d');
            $dayNumber  = (int)$cursor->format('N');
            $workable   = $schedule !== null && in_array($dayNumber, $schedule['workDays'], true);
            $lista      = isset($marcasPorDia[$fecha]) ? $marcasPorDia[$fecha] : array();
            $dia        = $this->calcularDia($lista, $schedule, $workable, $fecha > $hoy);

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

            $totalWorked   += $dia['worked'];
            $totalExpected += $dia['expected'];
            $totalMissing  += $dia['missing'];
            $totalExtra    += $dia['extra'];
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
                'hoursExtra'        => $this->horas($dia['extra']),
                'hoursMissing'      => $this->horas($dia['missing']),
                'minutesLate'       => $dia['minutesLate'],
                'minutesEarlyLeave' => $dia['minutesEarlyLeave'],
                'amountOwed'        => round(($dia['missing'] / 60) * $hourCost, 2),
                'status'            => $dia['status']
            );

            $cursor->modify('+1 day');
        }

        return array(
            'schedule' => $schedule,
            'summary'  => array(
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
                'daysLate'          => $daysLate
            ),
            'days'     => $days
        );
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
     * @param array|null $schedule Horario normalizado.
     * @param bool       $workable Dia laborable segun el horario.
     * @param bool       $isFuture Fecha posterior a hoy.
     * @return array worked, expected, missing, extra, minutesLate, minutesEarlyLeave, firstIn, lastOut, marks, paired, status
     */
    private function calcularDia(array $lista, $schedule, $workable, $isFuture)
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
            'status'            => ''
        );

        //Todas las marcas se muestran; las de BREAK no entran al calculo
        $validas = array();
        foreach ($lista as $marca) {
            $dia['marks'][] = trim($marca['time'] . ' ' . $marca['type']);
            if (strpos($marca['type'], 'BREAK') === false) {
                $validas[] = $marca;
            }
        }

        if ($isFuture) {
            $dia['status'] = self::STATUS_FUTURO;
            return $dia;
        }

        $expected = $workable ? max(0, $schedule['endMin'] - $schedule['startMin'] - $schedule['lunchMin']) : 0;
        $dia['expected'] = $expected;

        //Pareja entrada / salida
        list($entrada, $salida) = $this->buscarPareja($validas);
        $dia['firstIn'] = $entrada ? $entrada['time'] : null;
        $dia['lastOut'] = $salida ? $salida['time'] : null;

        if (count($validas) === 0) {
            if ($schedule === null) {
                $dia['status'] = self::STATUS_SIN_HORARIO;
            } elseif ($workable) {
                $dia['status']  = self::STATUS_AUSENTE;
                $dia['missing'] = $expected;
            } else {
                $dia['status'] = self::STATUS_LIBRE;
            }
            return $dia;
        }

        if (!$entrada || !$salida) {
            $dia['status']  = self::STATUS_INCOMPLETO;
            $dia['missing'] = $expected;
            return $dia;
        }

        $dia['paired'] = true;
        $in            = $entrada['minutes'];
        $out           = $salida['minutes'];
        $bruto         = max(0, $out - $in);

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

        $start = $schedule['startMin'];
        $end   = $schedule['endMin'];
        $lunch = $schedule['lunchMin'];

        //Horas pagables: interseccion con el horario; el almuerzo se descuenta solo si cubre bastante jornada
        $interseccion = max(0, min($out, $end) - max($in, $start));
        $worked       = $interseccion > ($lunch * 2) ? $interseccion - $lunch : $interseccion;
        $worked       = min($worked, $expected);

        //Extra: antes del inicio y despues del fin del horario
        $extra = max(0, min($out, $start) - $in) + max(0, $out - max($in, $end));

        $dia['worked']            = $worked;
        $dia['extra']             = $extra;
        $dia['minutesLate']       = ($in > $start + $schedule['toleranceMin']) ? ($in - $start) : 0;
        $dia['minutesEarlyLeave'] = min($end - $start, max(0, $end - $out));
        $dia['missing']           = max(0, $expected - $worked);
        $dia['status']            = $dia['minutesLate'] > 0 ? self::STATUS_TARDE : self::STATUS_COMPLETO;
        return $dia;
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
     * @return array|null startTime, endTime, toleranceMin, lunchMin, workDays, startMin, endMin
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

        return array(
            'startTime'    => sprintf('%02d:%02d:00', intdiv($startMin, 60), $startMin % 60),
            'endTime'      => sprintf('%02d:%02d:00', intdiv($endMin, 60), $endMin % 60),
            'toleranceMin' => max(0, (int)(isset($horario['toleranceMin']) ? $horario['toleranceMin'] : 0)),
            'lunchMin'     => max(0, (int)(isset($horario['lunchMin']) ? $horario['lunchMin'] : 0)),
            'workDays'     => $this->parseWorkDays(isset($horario['workDays']) ? $horario['workDays'] : array()),
            'startMin'     => $startMin,
            'endMin'       => $endMin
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
