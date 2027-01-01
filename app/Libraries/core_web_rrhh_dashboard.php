<?php
//posme:2026-12-18
namespace App\Libraries;

/**
 * Indicadores del mes para el Inicio (dashboard) de Planilla.
 *
 * Libreria PURA: no consulta la base de datos ni la sesion. Recibe el resultado de
 * core_web_rrhh_horas_datos::calcularColaborador de cada colaborador y las filas de permisos
 * del mes, y devuelve numeros listos para graficar. No incluye montos (decision del usuario).
 */
class core_web_rrhh_dashboard
{
    const TOP_LIMIT = 10;

    /** Numeros del dia que se pueden abrir con detalleDia. */
    const DETALLE_TIPOS = array('absent', 'incomplete', 'late', 'earlyLeave');

    /** @var array Status en que la persona se presento a trabajar. */
    private static $statusPresente = array('COMPLETO', 'TARDE', 'SALIDA_TEMPRANA', 'INCOMPLETO');

    /** @var array Status de dia cubierto por permiso o vacacion (no cuentan como inasistencia). */
    private static $statusPermiso = array('PERMISO', 'VACACIONES');

    /** @var array Nombre corto del dia segun date('N') (1 = lunes). */
    private static $dayNames = array(1 => 'Lun', 2 => 'Mar', 3 => 'Mie', 4 => 'Jue', 5 => 'Vie', 6 => 'Sab', 7 => 'Dom');

    /**
     * Resume el mes por dia y en KPIs.
     *
     * Por dia (solo fechas <= $hoy y status distinto de FUTURO; para fechas futuras las metricas de asistencia van
     * en null y solo se llenan leaveApproved, leavePending, vacation y leaveRequests):
     * - scheduled        = colaboradores con dia laborable (workable).
     * - present          = status COMPLETO, TARDE, SALIDA_TEMPRANA o INCOMPLETO.
     * - late / earlyLeave = minutesLate > 0 / minutesEarlyLeave > 0 (por minutos, no por status).
     * - withOvertime     = hoursExtraRaw > 0 (incluye LIBRE y FERIADO); overtimeHours = suma de hoursExtraRaw.
     * - Las horas (trabajadas, esperadas, faltantes y extra) se suman desde los minutos exactos del dia
     *   (minutesWorked, minutesExpected, minutesMissing, minutesExtraRaw) y se redondean una sola vez al final;
     *   si el dia no trae minutos se usan sus horas.
     * - absent / incomplete = status AUSENTE / INCOMPLETO.
     * - avgHoursWorked   = suma de hoursWorked de los presentes en dia laborable / esos presentes.
     * - avgHoursExpected = suma de hoursExpected de los programados / scheduled.
     * - attendanceRate   = presentes programados / (scheduled - status PERMISO o VACACIONES) * 100.
     *   Las razones con denominador 0 van en null.
     * Permisos: cada fila se expande de DATE(leaveStart) a DATE(leaveEnd) recortado al mes, un dia por colaborador:
     * - leaveApproved = aplicable = 1 y no es vacacion; vacation = leaveKind VACACIONES y aplicable = 1;
     *   leavePending = aplicable = 0. leaveRequests = solicitudes por DATE(createdOn) dentro del mes.
     *
     * KPIs (workDays = dias pasados con scheduled > 0; denominador 0 = 0):
     * - avgLatePerDay, avgEarlyLeavePerDay, avgOvertimePerDay = suma del mes / workDays.
     * - employeesWithOvertime = colaboradores distintos con hoursExtraRaw > 0 en algun dia pasado.
     * - avgHoursWorkedPerDay = suma hoursWorked / suma presentes en dia laborable (por persona-dia).
     * - avgHoursExpectedPerDay = suma hoursExpected / suma scheduled (por persona-dia).
     * - attendanceRate = suma presentes programados / suma (scheduled - permisos/vacaciones) * 100.
     * - punctualityRate = (suma present - suma late) / suma present * 100.
     * - avgMinutesLate = minutesLateTotal / suma late (minutos por llegada tarde).
     * - leaveDaysApproved, leaveDaysPending, vacationDays = persona-dia del mes; leaveRequests = suma por createdOn.
     *
     * @param array       $colaboradores Resultados {employee, summary, days} de calcularColaborador.
     * @param array       $permisos      Filas (objeto o arreglo) de Rrhh_Leave_Model::get_rowByCompanyAndRange.
     * @param string      $startOn       Primer dia del mes 'Y-m-d'.
     * @param string      $endOn         Ultimo dia del mes 'Y-m-d'.
     * @param string|null $hoy           Fecha de corte 'Y-m-d' (null = hoy).
     * @return array {period, kpis, days, leavesByType, topLate, topAbsent, alerts}
     * @throws \Exception Si el rango no es valido.
     */
    function resumirMes(array $colaboradores, array $permisos, $startOn, $endOn, $hoy = null)
    {
        $hoy     = $hoy ? (string)$hoy : date('Y-m-d');
        $startOn = (string)$startOn;
        $endOn   = (string)$endOn;
        $cursor  = \DateTime::createFromFormat('!Y-m-d', $startOn);
        $fin     = \DateTime::createFromFormat('!Y-m-d', $endOn);
        if (!$cursor || !$fin || $cursor->format('Y-m-d') !== $startOn || $fin->format('Y-m-d') !== $endOn || $cursor > $fin) {
            throw new \Exception('El rango de fechas no es valido.');
        }

        //Acumuladores por dia del mes
        $dias = array();
        while ($cursor <= $fin) {
            $fecha        = $cursor->format('Y-m-d');
            $dias[$fecha] = array(
                'date'            => $fecha,
                'dayNumber'       => (int)$cursor->format('j'),
                'dayName'         => self::$dayNames[(int)$cursor->format('N')],
                'isFuture'        => $fecha > $hoy,
                'scheduled'       => 0,
                'present'         => 0,
                'presentWorkable' => 0,
                'absent'          => 0,
                'incomplete'      => 0,
                'late'            => 0,
                'earlyLeave'      => 0,
                'withOvertime'    => 0,
                'overtimeHours'   => 0.0,
                'onLeaveStatus'   => 0,
                'workedHours'     => 0.0,
                'expectedHours'   => 0.0,
                'minutesLate'     => 0,
                'missingHours'    => 0.0,
                'leaveApproved'   => array(),
                'leavePending'    => array(),
                'vacation'        => array(),
                'leaveRequests'   => 0
            );
            $cursor->modify('+1 day');
        }

        //Asistencia por colaborador
        $conExtra        = array();
        $tardes          = array();
        $ausentes        = array();
        $withoutSchedule = array();
        foreach ($colaboradores as $item) {
            $employee   = isset($item['employee']) ? (array)$item['employee'] : array();
            $employeeID = isset($employee['employeeID']) ? (int)$employee['employeeID'] : 0;
            $code       = isset($employee['code']) ? (string)$employee['code'] : '';
            $name       = isset($employee['name']) ? (string)$employee['name'] : '';

            //Sin horario en ningun anio del rango (el principal es null solo si todos lo son)
            if (array_key_exists('schedule', $employee) && $employee['schedule'] === null) {
                $withoutSchedule[] = array('code' => $code, 'name' => $name);
            }

            foreach ((array)(isset($item['days']) ? $item['days'] : array()) as $day) {
                $day   = (array)$day;
                $fecha = isset($day['date']) ? (string)$day['date'] : '';
                if (!isset($dias[$fecha]) || $dias[$fecha]['isFuture']) {
                    continue;
                }
                $status = isset($day['status']) ? (string)$day['status'] : '';
                if ($status === 'FUTURO') {
                    continue;
                }

                $workable    = !empty($day['workable']);
                $presente    = in_array($status, self::$statusPresente, true);
                $minLate     = isset($day['minutesLate']) ? (int)$day['minutesLate'] : 0;
                $minEarly    = isset($day['minutesEarlyLeave']) ? (int)$day['minutesEarlyLeave'] : 0;
                //Las horas se acumulan desde los minutos exactos del dia (no desde las horas ya redondeadas)
                $extraRaw    = $this->horasDia($day, 'minutesExtraRaw', 'hoursExtraRaw');
                $acc         = &$dias[$fecha];

                if ($workable) {
                    $acc['scheduled']++;
                    $acc['expectedHours'] += $this->horasDia($day, 'minutesExpected', 'hoursExpected');
                    if (in_array($status, self::$statusPermiso, true)) {
                        $acc['onLeaveStatus']++;
                    }
                }
                if ($presente) {
                    $acc['present']++;
                    if ($workable) {
                        $acc['presentWorkable']++;
                        $acc['workedHours'] += $this->horasDia($day, 'minutesWorked', 'hoursWorked');
                    }
                }
                if ($status === 'AUSENTE') {
                    $acc['absent']++;
                    if (!isset($ausentes[$employeeID])) {
                        $ausentes[$employeeID] = array('employeeID' => $employeeID, 'code' => $code, 'name' => $name, 'count' => 0);
                    }
                    $ausentes[$employeeID]['count']++;
                }
                if ($status === 'INCOMPLETO') {
                    $acc['incomplete']++;
                }
                if ($minLate > 0) {
                    $acc['late']++;
                    $acc['minutesLate'] += $minLate;
                    if (!isset($tardes[$employeeID])) {
                        $tardes[$employeeID] = array('employeeID' => $employeeID, 'code' => $code, 'name' => $name, 'count' => 0, 'minutes' => 0);
                    }
                    $tardes[$employeeID]['count']++;
                    $tardes[$employeeID]['minutes'] += $minLate;
                }
                if ($minEarly > 0) {
                    $acc['earlyLeave']++;
                }
                if ($extraRaw > 0) {
                    $acc['withOvertime']++;
                    $acc['overtimeHours'] += $extraRaw;
                    $conExtra[$employeeID] = true;
                }
                $acc['missingHours'] += $this->horasDia($day, 'minutesMissing', 'hoursMissing');
                unset($acc);
            }
        }

        //Permisos: dias del permiso recortados al mes (un dia por colaborador) y solicitudes por fecha de creacion
        $porTipo       = array();
        $pendingLeaves = 0;
        foreach ($permisos as $row) {
            $entityID   = (int)$this->valor($row, 'entityID');
            $aplicable  = (int)$this->valor($row, 'aplicable') === 1;
            $esVacacion = (string)$this->valor($row, 'leaveKind') === 'VACACIONES';
            $inicio     = substr((string)$this->valor($row, 'leaveStart'), 0, 10);
            $final      = $this->valor($row, 'leaveEnd') !== null && (string)$this->valor($row, 'leaveEnd') !== ''
                ? substr((string)$this->valor($row, 'leaveEnd'), 0, 10)
                : $inicio;
            $creado     = substr((string)$this->valor($row, 'createdOn'), 0, 10);
            $tipo       = trim((string)$this->valor($row, 'leaveTypeName'));
            $tipo       = $tipo !== '' ? $tipo : 'SIN TIPO';

            $porTipo[$tipo] = isset($porTipo[$tipo]) ? $porTipo[$tipo] + 1 : 1;
            if (!$aplicable) {
                $pendingLeaves++;
            }
            if (isset($dias[$creado])) {
                $dias[$creado]['leaveRequests']++;
            }

            $clave = !$aplicable ? 'leavePending' : ($esVacacion ? 'vacation' : 'leaveApproved');
            $desde = max($inicio, $startOn);
            $hasta = min($final, $endOn);
            if ($inicio === '' || $desde > $hasta) {
                continue;
            }
            $c = \DateTime::createFromFormat('!Y-m-d', $desde);
            $f = \DateTime::createFromFormat('!Y-m-d', $hasta);
            if (!$c || !$f) {
                continue;
            }
            while ($c <= $f) {
                $fecha = $c->format('Y-m-d');
                if (isset($dias[$fecha])) {
                    $dias[$fecha][$clave][$entityID] = true;
                }
                $c->modify('+1 day');
            }
        }

        //Salida por dia y totales del mes
        $workDays = 0;
        $tot      = array(
            'scheduled' => 0, 'present' => 0, 'presentWorkable' => 0, 'onLeaveStatus' => 0,
            'absent' => 0, 'late' => 0, 'earlyLeave' => 0, 'overtime' => 0.0, 'worked' => 0.0, 'expected' => 0.0,
            'minutesLate' => 0, 'missing' => 0.0, 'leaveApproved' => 0, 'leavePending' => 0, 'vacation' => 0, 'leaveRequests' => 0
        );
        $daysOut = array();
        foreach ($dias as $acc) {
            $leaveApproved = count($acc['leaveApproved']);
            $leavePending  = count($acc['leavePending']);
            $vacation      = count($acc['vacation']);
            $tot['leaveApproved'] += $leaveApproved;
            $tot['leavePending']  += $leavePending;
            $tot['vacation']      += $vacation;
            $tot['leaveRequests'] += $acc['leaveRequests'];

            $out = array(
                'date'             => $acc['date'],
                'dayNumber'        => $acc['dayNumber'],
                'dayName'          => $acc['dayName'],
                'isFuture'         => $acc['isFuture'],
                'scheduled'        => null,
                'present'          => null,
                'absent'           => null,
                'incomplete'       => null,
                'late'             => null,
                'earlyLeave'       => null,
                'withOvertime'     => null,
                'overtimeHours'    => null,
                'leaveApproved'    => $leaveApproved,
                'leavePending'     => $leavePending,
                'vacation'         => $vacation,
                'leaveRequests'    => $acc['leaveRequests'],
                'avgHoursWorked'   => null,
                'avgHoursExpected' => null,
                'attendanceRate'   => null
            );

            if (!$acc['isFuture']) {
                $base                    = $acc['scheduled'] - $acc['onLeaveStatus'];
                $out['scheduled']        = $acc['scheduled'];
                $out['present']          = $acc['present'];
                $out['absent']           = $acc['absent'];
                $out['incomplete']       = $acc['incomplete'];
                $out['late']             = $acc['late'];
                $out['earlyLeave']       = $acc['earlyLeave'];
                $out['withOvertime']     = $acc['withOvertime'];
                $out['overtimeHours']    = round($acc['overtimeHours'], 2);
                $out['avgHoursWorked']   = $acc['presentWorkable'] > 0 ? round($acc['workedHours'] / $acc['presentWorkable'], 2) : null;
                $out['avgHoursExpected'] = $acc['scheduled'] > 0 ? round($acc['expectedHours'] / $acc['scheduled'], 2) : null;
                $out['attendanceRate']   = $base > 0 ? round($acc['presentWorkable'] / $base * 100, 2) : null;

                if ($acc['scheduled'] > 0) {
                    $workDays++;
                }
                $tot['scheduled']       += $acc['scheduled'];
                $tot['present']         += $acc['present'];
                $tot['presentWorkable'] += $acc['presentWorkable'];
                $tot['onLeaveStatus']   += $acc['onLeaveStatus'];
                $tot['absent']          += $acc['absent'];
                $tot['late']            += $acc['late'];
                $tot['earlyLeave']      += $acc['earlyLeave'];
                $tot['overtime']        += $acc['overtimeHours'];
                $tot['worked']          += $acc['workedHours'];
                $tot['expected']        += $acc['expectedHours'];
                $tot['minutesLate']     += $acc['minutesLate'];
                $tot['missing']         += $acc['missingHours'];
            }
            $daysOut[] = $out;
        }

        $baseAsistencia = $tot['scheduled'] - $tot['onLeaveStatus'];
        $kpis           = array(
            'activeEmployees'        => count($colaboradores),
            'avgLatePerDay'          => $this->dividir($tot['late'], $workDays),
            'avgEarlyLeavePerDay'    => $this->dividir($tot['earlyLeave'], $workDays),
            'employeesWithOvertime'  => count($conExtra),
            'overtimeHours'          => round($tot['overtime'], 2),
            'avgOvertimePerDay'      => $this->dividir($tot['overtime'], $workDays),
            'leaveRequests'          => $tot['leaveRequests'],
            'leaveDaysApproved'      => $tot['leaveApproved'],
            'leaveDaysPending'       => $tot['leavePending'],
            'vacationDays'           => $tot['vacation'],
            'absences'               => $tot['absent'],
            'avgHoursWorkedPerDay'   => $this->dividir($tot['worked'], $tot['presentWorkable']),
            'avgHoursExpectedPerDay' => $this->dividir($tot['expected'], $tot['scheduled']),
            'attendanceRate'         => $this->dividir($tot['presentWorkable'] * 100, $baseAsistencia),
            'punctualityRate'        => $this->dividir(max(0, $tot['present'] - $tot['late']) * 100, $tot['present']),
            'minutesLateTotal'       => $tot['minutesLate'],
            'avgMinutesLate'         => $this->dividir($tot['minutesLate'], $tot['late']),
            'hoursMissing'           => round($tot['missing'], 2)
        );

        //Permisos por tipo (cantidad de solicitudes, mayor primero)
        $leavesByType = array();
        arsort($porTipo);
        foreach ($porTipo as $tipo => $cantidad) {
            $leavesByType[] = array('name' => (string)$tipo, 'count' => (int)$cantidad);
        }

        //Top de tardanzas (por minutos y luego por veces) y de ausencias
        $topLate = array_values($tardes);
        usort($topLate, function ($a, $b) {
            if ($a['minutes'] !== $b['minutes']) {
                return $b['minutes'] - $a['minutes'];
            }
            return $b['count'] - $a['count'];
        });
        $topAbsent = array_values($ausentes);
        usort($topAbsent, function ($a, $b) {
            return $b['count'] - $a['count'];
        });

        $cutOffOn = min($hoy, $endOn);

        return array(
            'period'       => array(
                'month'    => substr($startOn, 0, 7),
                'startOn'  => $startOn,
                'endOn'    => $endOn,
                //null si todo el mes es futuro
                'cutOffOn' => $cutOffOn >= $startOn ? $cutOffOn : null,
                'workDays' => $workDays
            ),
            'kpis'         => $kpis,
            'days'         => $daysOut,
            'leavesByType' => $leavesByType,
            'topLate'      => array_slice($topLate, 0, self::TOP_LIMIT),
            'topAbsent'    => array_slice($topAbsent, 0, self::TOP_LIMIT),
            'alerts'       => array(
                'withoutSchedule' => $withoutSchedule,
                'pendingLeaves'   => $pendingLeaves
            )
        );
    }

    /**
     * Colaboradores que forman un numero del dia (mismas condiciones de resumirMes) y el motivo de cada uno.
     * El motivo sale de las marcas, el horario y los permisos registrados; no se inventa una causa personal.
     *
     * @param array       $colaboradores Resultados {employee, summary, days} de calcularColaborador.
     * @param array       $permisos      Filas de Rrhh_Leave_Model::get_rowByCompanyAndRange (con note).
     * @param string      $fecha         Dia 'Y-m-d'.
     * @param string      $tipo          Uno de DETALLE_TIPOS.
     * @param string|null $hoy           Fecha de corte 'Y-m-d' (null = hoy).
     * @return array Lista {employeeID, code, name, shift, marks, minutes, reasons, leaves} ordenada por minutos y nombre.
     */
    function detalleDia(array $colaboradores, array $permisos, $fecha, $tipo, $hoy = null)
    {
        $hoy = $hoy ? (string)$hoy : date('Y-m-d');

        //Permisos que cubren la fecha, por colaborador (cualquier estado)
        $porEntidad = array();
        foreach ($permisos as $row) {
            $inicio = (string)$this->valor($row, 'leaveStart');
            $final  = (string)$this->valor($row, 'leaveEnd');
            $final  = $final !== '' ? $final : $inicio;
            if ($inicio === '' || substr($inicio, 0, 10) > $fecha || substr($final, 0, 10) < $fecha) {
                continue;
            }
            $porEntidad[(int)$this->valor($row, 'entityID')][] = array(
                'number'   => (string)$this->valor($row, 'transactionNumber'),
                'type'     => trim((string)$this->valor($row, 'leaveTypeName')),
                'status'   => trim((string)$this->valor($row, 'statusName')),
                'approved' => (int)$this->valor($row, 'aplicable') === 1,
                'startOn'  => substr($inicio, 0, 16),
                'endOn'    => substr($final, 0, 16),
                'note'     => trim((string)$this->valor($row, 'note'))
            );
        }

        $rows = array();
        foreach ($colaboradores as $item) {
            $employee = isset($item['employee']) ? (array)$item['employee'] : array();
            foreach ((array)(isset($item['days']) ? $item['days'] : array()) as $day) {
                $day = (array)$day;
                if (!isset($day['date']) || (string)$day['date'] !== (string)$fecha || $fecha > $hoy) {
                    continue;
                }
                $status  = isset($day['status']) ? (string)$day['status'] : '';
                $minutos = null;
                if ($tipo === 'late') {
                    $minutos = isset($day['minutesLate']) ? (int)$day['minutesLate'] : 0;
                } elseif ($tipo === 'earlyLeave') {
                    $minutos = isset($day['minutesEarlyLeave']) ? (int)$day['minutesEarlyLeave'] : 0;
                }
                $incluye = ($tipo === 'absent' && $status === 'AUSENTE')
                    || ($tipo === 'incomplete' && $status === 'INCOMPLETO')
                    || ($minutos !== null && $minutos > 0 && $status !== 'FUTURO');
                if (!$incluye) {
                    continue;
                }

                $entityID = isset($employee['entityID']) ? (int)$employee['entityID'] : 0;
                $leaves   = isset($porEntidad[$entityID]) ? $porEntidad[$entityID] : array();
                $shift    = array();
                foreach ((array)(isset($day['blocks']) ? $day['blocks'] : array()) as $b) {
                    $shift[] = $this->textoTramo($b);
                }
                $rows[] = array(
                    'employeeID' => isset($employee['employeeID']) ? (int)$employee['employeeID'] : 0,
                    'code'       => isset($employee['code']) ? (string)$employee['code'] : '',
                    'name'       => isset($employee['name']) ? (string)$employee['name'] : '',
                    'shift'      => $shift,
                    'marks'      => array_map(array($this, 'horaAmPm'), isset($day['marks']) ? array_values((array)$day['marks']) : array()),
                    'minutes'    => $minutos,
                    'reasons'    => $this->motivosDia($day, $employee, $leaves, $tipo, $fecha === $hoy),
                    'leaves'     => $leaves
                );
            }
        }

        usort($rows, function ($a, $b) {
            if ($a['minutes'] !== $b['minutes']) {
                return (int)$b['minutes'] - (int)$a['minutes'];
            }
            return strcasecmp($a['name'], $b['name']);
        });
        return $rows;
    }

    /**
     * Motivos (textos) por los que un dia cuenta como ausente, incompleto, tarde o salida temprana.
     *
     * @param array  $day      Dia de core_web_rrhh_horas.
     * @param array  $employee Colaborador de calcularColaborador (tolerancias en schedule).
     * @param array  $leaves   Permisos que cubren la fecha.
     * @param string $tipo     Uno de DETALLE_TIPOS.
     * @param bool   $esHoy    El dia aun no termina.
     * @return array
     */
    private function motivosDia(array $day, array $employee, array $leaves, $tipo, $esHoy)
    {
        $motivos  = array();
        $blocks   = array_values((array)(isset($day['blocks']) ? $day['blocks'] : array()));
        $marks    = isset($day['marks']) ? (array)$day['marks'] : array();
        $firstIn  = !empty($day['firstIn']) ? $this->horaAmPm($day['firstIn']) : '';
        $lastOut  = !empty($day['lastOut']) ? $this->horaAmPm($day['lastOut']) : '';
        $schedule = isset($employee['schedule']) ? (array)$employee['schedule'] : array();
        $tolIn    = isset($schedule['toleranceInMin']) ? (int)$schedule['toleranceInMin'] : 0;
        $tolOut   = isset($schedule['toleranceOutMin']) ? (int)$schedule['toleranceOutMin'] : 0;

        if ($tipo === 'absent') {
            $motivos[] = count($marks) === 0
                ? 'Tenía turno y no registró ninguna marca.'
                : 'Solo registró marcas de descanso (BREAK), sin entrada ni salida.';
            $aprobados = count(array_filter($leaves, function ($l) {
                return $l['approved'];
            }));
            if (count($leaves) === 0) {
                $motivos[] = 'No tiene permiso ni vacaciones registrados para ese día.';
            } elseif ($aprobados === 0) {
                $motivos[] = 'Tiene un permiso registrado, pero no está aprobado.';
            } else {
                $motivos[] = 'Su permiso aprobado no cubre toda la jornada.';
            }
        } elseif ($tipo === 'incomplete') {
            if ($firstIn === '') {
                $motivos[] = 'Falta la marca de entrada: solo tiene marcas de salida.';
            } elseif ($lastOut === '') {
                $motivos[] = 'Marcó entrada a las ' . $firstIn . ' y falta la marca de salida.';
            } else {
                //Horario quebrado con un tramo completo sin presencia
                foreach ($blocks as $b) {
                    if (empty($b['present'])) {
                        $motivos[] = 'No estuvo presente en el tramo de ' . $this->textoTramo($b);
                    }
                }
            }
        } else {
            $esTarde = $tipo === 'late';
            $clave   = $esTarde ? 'minutesLate' : 'minutesEarlyLeave';
            $ultimo  = count($blocks) - 1;
            foreach ($blocks as $k => $b) {
                $minutos = isset($b[$clave]) ? (int)$b[$clave] : 0;
                if ($minutos <= 0) {
                    continue;
                }
                if ($esTarde && $k === 0) {
                    $motivos[] = 'Entró a las ' . $firstIn . '; su turno inicia a las ' . $this->horaAmPm($b['start']) . ' (tolerancia ' . $tolIn . ' min).';
                } elseif (!$esTarde && $k === $ultimo) {
                    $motivos[] = 'Salió a las ' . $lastOut . '; su turno termina a las ' . $this->horaAmPm($b['end']) . ' (tolerancia ' . $tolOut . ' min).';
                } else {
                    $motivos[] = ($esTarde ? 'Llegó ' . $minutos . ' min tarde al' : 'Salió ' . $minutos . ' min antes del fin del')
                        . ' tramo de ' . $this->textoTramo($b);
                }
            }
            if (!empty($day['minutesCompensated'])) {
                $motivos[] = 'Repuso ' . (int)$day['minutesCompensated'] . ' min en la misma jornada.';
            }
        }

        if ($esHoy && $tipo !== 'late') {
            $motivos[] = 'El día aún no termina: puede cambiar con las próximas marcas.';
        }
        return $motivos;
    }

    /**
     * Texto de un tramo del turno: '08:00 A.M. a 05:00 P.M.'.
     *
     * @param array $b Tramo de core_web_rrhh_horas (start, end, startNextDay, endNextDay).
     * @return string
     */
    private function textoTramo(array $b)
    {
        return $this->horaAmPm($b['start']) . (!empty($b['startNextDay']) ? ' (+1)' : '')
            . ' a ' . $this->horaAmPm($b['end']) . (!empty($b['endNextDay']) ? ' (+1)' : '');
    }

    /**
     * Pasa a 12 horas la hora inicial de un texto: '17:05:10 SALIDA (+1)' -> '05:05 P.M. SALIDA (+1)'.
     *
     * @param string $texto
     * @return string
     */
    private function horaAmPm($texto)
    {
        return preg_replace_callback('/^(\d{2}):(\d{2})(?::\d{2})?/', function ($m) {
            $h = (int)$m[1];
            return sprintf('%02d:%s %s', $h % 12 === 0 ? 12 : $h % 12, $m[2], $h < 12 ? 'A.M.' : 'P.M.');
        }, (string)$texto);
    }

    /**
     * Horas de un dia sin redondear: minutos exactos / 60 si el dia trae la clave de minutos; si no (resultados
     * anteriores al calculo por minutos), las horas ya redondeadas.
     *
     * @param array  $day          Dia del resultado de core_web_rrhh_horas.
     * @param string $claveMinutos Clave en minutos (minutesWorked, minutesExpected, minutesMissing, minutesExtraRaw).
     * @param string $claveHoras   Clave en horas equivalente (hoursWorked...).
     * @return float
     */
    private function horasDia(array $day, $claveMinutos, $claveHoras)
    {
        if (isset($day[$claveMinutos]) && is_numeric($day[$claveMinutos])) {
            return (float)$day[$claveMinutos] / 60;
        }
        return isset($day[$claveHoras]) ? (float)$day[$claveHoras] : 0.0;
    }

    /**
     * Division redondeada a 2 decimales; 0 si el divisor no es positivo.
     *
     * @param float $numerador
     * @param float $divisor
     * @return float
     */
    private function dividir($numerador, $divisor)
    {
        return $divisor > 0 ? round($numerador / $divisor, 2) : 0;
    }

    /**
     * Valor de una clave en un arreglo u objeto.
     *
     * @param array|object $fuente
     * @param string       $clave
     * @return mixed null si no existe.
     */
    private function valor($fuente, $clave)
    {
        if (is_array($fuente)) {
            return array_key_exists($clave, $fuente) ? $fuente[$clave] : null;
        }
        if (is_object($fuente)) {
            return isset($fuente->$clave) ? $fuente->$clave : null;
        }
        return null;
    }
}
