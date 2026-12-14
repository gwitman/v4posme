<?php
//posme:2026-12-14
namespace App\Controllers;

/**
 * Configuracion de horarios RRHH: horario laboral por departamento y anio (departamentID 0 = GENERAL de
 * la empresa), feriados por departamento del pais (stateID 0 = nacional; tb_employee.stateID) y replica
 * de un anio a otro.
 *
 * Pantalla (index) y endpoints JSON (POST con cuerpo JSON; respuesta {error, message, data}).
 * Todo filtra por la compania de la sesion; las escrituras van en transaccion.
 */
class app_rrhh_horario extends _BaseController
{
    const YEAR_MIN              = 2000;
    const YEAR_MAX              = 2100;
    const NAME_MAX_LENGTH       = 250;
    const GENERAL_NAME          = 'GENERAL (toda la empresa)';
    const MESSAGE_GENERIC_ERROR = 'No se pudo completar la operacion. Intente de nuevo o contacte al administrador.';

    /** @var array Dia (1 = lunes) => columna de horas de tb_rrhh_schedule_department. */
    private static $dayColumns = array(
        1 => 'hoursMon',
        2 => 'hoursTue',
        3 => 'hoursWed',
        4 => 'hoursThu',
        5 => 'hoursFri',
        6 => 'hoursSat',
        7 => 'hoursSun'
    );

    /**
     * Pantalla de configuracion de horarios.
     *
     * @return mixed Vista del masterpage.
     */
    function index()
    {
        try {
            $dataSession = $this->horarioAuthorize(false);

            if (APP_NEED_AUTHENTICATION == true) {
                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "index", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE) {
                    throw new \Exception(NOT_ACCESS_FUNCTION);
                }
            }

            date_default_timezone_set(APP_TIMEZONE);
            $companyID                      = (int)$dataSession["user"]->companyID;
            $dataView["company"]            = $dataSession["company"];
            $dataView["companyPageSetting"] = isset($dataSession["companyPageSetting"]) ? $dataSession["companyPageSetting"] : null;
            $dataView["title"]              = "Configuracion de horarios";
            $dataView["year"]               = (int)date("Y");
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataView["currencySymbol"]     = $this->horarioCurrencySymbol($companyID);

            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = "";
            $dataSession["head"]         = /*--inicio view*/ view('app_rrhh_horario/index_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_rrhh_horario/index_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_rrhh_horario/index_script', $dataView);//--finview
            $dataSession["footer"]       = /*--inicio view*/ view('app_rrhh_horario/index_footer', $dataView);//--finview

            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Throwable $ex) {
            $session = $this->session->get();
            if (empty($session["user"])) {
                return redirect()->to(base_url("core_acount/login"));
            }

            $data["session"]   = $session;
            $data["exception"] = new \Exception($this->horarioClientMessage($ex));
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url() . "/app_rrhh_horario/index";
            $data["urlBack"]   = base_url() . "/app_rrhh_horario/index";

            return view("core_template/email_error_general", $data);
        }
    }

    /**
     * Configuracion de un anio: departamentos con su horario, anios disponibles y conteos.
     * Body JSON: {year}.
     *
     * departments son los departamentos de la EMPRESA (horarios); states son los departamentos del PAIS (feriados locales).
     *
     * @return mixed JSON {year, years, currencySymbol, departments: [{departamentID, name, employeeCount, schedule}],
     *                     states: [{stateID, name}], counts: {schedules, holidays}}
     */
    function getConfig()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $year = array_key_exists("year", $body) ? $this->horarioYear($body["year"], "El anio") : (int)date("Y");

            //Anios con datos mas el consultado y el actual
            $years = array_map('intval', (array)$this->Rrhh_Schedule_Department_Model->get_yearList($companyID));
            $years[] = $year;
            $years[] = (int)date("Y");
            $years   = array_values(array_unique($years));
            sort($years);

            //Horarios del anio por departamento
            $scheduleByDepartment = array();
            foreach ((array)$this->Rrhh_Schedule_Department_Model->get_rowByYear($companyID, $year) as $row) {
                $scheduleByDepartment[(int)$row->departamentID] = $row;
            }

            //Colaboradores activos por departamento (0 = sin departamento)
            $countByDepartment = (array)$this->Employee_Model->get_countByDepartament($companyID);
            $totalEmployees    = 0;
            foreach ($countByDepartment as $count) {
                $totalEmployees += (int)$count;
            }

            //GENERAL siempre primero; su conteo es el total de la compania
            $departments   = array();
            $departments[] = array(
                "departamentID" => 0,
                "name"          => self::GENERAL_NAME,
                "employeeCount" => $totalEmployees,
                "schedule"      => isset($scheduleByDepartment[0]) ? $this->horarioScheduleToJson($scheduleByDepartment[0]) : null
            );
            $enCatalogo = array(0 => true);
            foreach ($this->horarioDepartmentCatalog($companyID) as $departamentID => $name) {
                $enCatalogo[$departamentID] = true;
                $departments[] = array(
                    "departamentID" => $departamentID,
                    "name"          => $name,
                    "employeeCount" => isset($countByDepartment[$departamentID]) ? (int)$countByDepartment[$departamentID] : 0,
                    "schedule"      => isset($scheduleByDepartment[$departamentID]) ? $this->horarioScheduleToJson($scheduleByDepartment[$departamentID]) : null
                );
            }
            //Horarios de departamentos que ya no estan en el catalogo: se muestran para poder eliminarlos
            foreach ($scheduleByDepartment as $departamentID => $row) {
                if (isset($enCatalogo[$departamentID])) {
                    continue;
                }
                $departments[] = array(
                    "departamentID" => $departamentID,
                    "name"          => isset($row->departamentName) ? (string)$row->departamentName : "N/D",
                    "employeeCount" => isset($countByDepartment[$departamentID]) ? (int)$countByDepartment[$departamentID] : 0,
                    "schedule"      => $this->horarioScheduleToJson($row)
                );
            }

            //Departamentos del pais (tb_employee.stateID) para los feriados locales
            $states = array();
            foreach ($this->horarioStateCatalog($companyID) as $stateID => $name) {
                $states[] = array(
                    "stateID" => $stateID,
                    "name"    => $name
                );
            }

            return $this->horarioJsonOk(array(
                "year"           => $year,
                "years"          => $years,
                "currencySymbol" => $this->horarioCurrencySymbol($companyID),
                "departments"    => $departments,
                "states"         => $states,
                "counts"         => array(
                    "schedules" => (int)$this->Rrhh_Schedule_Department_Model->countByYear($companyID, $year),
                    "holidays"  => (int)$this->Rrhh_Holiday_Model->countByYear($companyID, $year)
                )
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Guarda (inserta o actualiza) el horario de un departamento en un anio. weeklyHours lo calcula el servidor.
     * Body JSON: {year, departamentID, startTime, endTime, lunchMinutes, toleranceInMinutes, toleranceOutMinutes,
     *             maxExtraHoursWeek, extraHourCost, extraHourFactor, hoursByDay: {'1'..'7'}}.
     *
     * @return mixed JSON {scheduleDepartmentID, weeklyHours}
     */
    function saveSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            //Validaciones
            $year          = $this->horarioYear(isset($body["year"]) ? $body["year"] : null, "El anio");
            $departamentID = $this->horarioDepartmentID($companyID, isset($body["departamentID"]) ? $body["departamentID"] : null);
            $startMin      = $this->horarioTime(isset($body["startTime"]) ? $body["startTime"] : null, "La hora de entrada");
            $endMin        = $this->horarioTime(isset($body["endTime"]) ? $body["endTime"] : null, "La hora de salida");
            if ($endMin <= $startMin) {
                throw new \Exception("La hora de salida debe ser mayor que la hora de entrada.");
            }
            $lunchMinutes  = (int)$this->horarioNumber(isset($body["lunchMinutes"]) ? $body["lunchMinutes"] : 0, "El almuerzo", 0, 240, true);
            if ($lunchMinutes >= $endMin - $startMin) {
                throw new \Exception("El almuerzo debe ser menor que la jornada (salida - entrada).");
            }
            $toleranceIn   = (int)$this->horarioNumber(isset($body["toleranceInMinutes"]) ? $body["toleranceInMinutes"] : 0, "La tolerancia de entrada", 0, 240, true);
            $toleranceOut  = (int)$this->horarioNumber(isset($body["toleranceOutMinutes"]) ? $body["toleranceOutMinutes"] : 0, "La tolerancia de salida", 0, 240, true);
            $maxExtra      = $this->horarioNumber(isset($body["maxExtraHoursWeek"]) ? $body["maxExtraHoursWeek"] : 0, "El tope de horas extra por semana", 0, null, false);
            $extraCost     = $this->horarioNumber(isset($body["extraHourCost"]) ? $body["extraHourCost"] : 0, "El costo de la hora extra", 0, null, false);
            //Sin factor se usa el valor por defecto de la tabla (2)
            $extraFactor   = $this->horarioNumber(isset($body["extraHourFactor"]) ? $body["extraHourFactor"] : 2, "El factor de la hora extra", 0, null, false);

            //Horas por dia (1 = lunes .. 7 = domingo), de 0 a 24 y al menos un dia con horas
            $hoursByDay = isset($body["hoursByDay"]) && is_array($body["hoursByDay"]) ? $body["hoursByDay"] : array();
            $weekly     = 0.0;
            $hours      = array();
            foreach (self::$dayColumns as $d => $column) {
                $valor          = array_key_exists($d, $hoursByDay) ? $hoursByDay[$d] : 0;
                $hours[$column] = round($this->horarioNumber($valor, "Las horas del dia " . $d, 0, 24, false), 2);
                $weekly        += $hours[$column];
            }
            if ($weekly <= 0) {
                throw new \Exception("Indique las horas de al menos un dia.");
            }
            $weekly = round($weekly, 2);

            $objSchedule = array(
                "companyID"           => $companyID,
                "departamentID"       => $departamentID,
                "scheduleYear"        => $year,
                "startTime"           => sprintf("%02d:%02d:00", intdiv($startMin, 60), $startMin % 60),
                "endTime"             => sprintf("%02d:%02d:00", intdiv($endMin, 60), $endMin % 60),
                "toleranceInMinutes"  => $toleranceIn,
                "toleranceOutMinutes" => $toleranceOut,
                "lunchMinutes"        => $lunchMinutes,
                "weeklyHours"         => $weekly,
                "maxExtraHoursWeek"   => round($maxExtra, 2),
                "extraHourCost"       => round($extraCost, 4),
                "extraHourFactor"     => round($extraFactor, 4)
            );
            $objSchedule = array_merge($objSchedule, $hours);
            $this->core_web_auditoria->setAuditCreated($objSchedule, $dataSession, $this->request);
            $objSchedule["modifiedOn"] = $objSchedule["createdOn"];
            $objSchedule["modifiedBy"] = $objSchedule["createdBy"];

            $db = db_connect();
            $db->transStart();
            try {
                $scheduleDepartmentID = (int)$this->Rrhh_Schedule_Department_Model->save_app_posme($objSchedule);
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false || $scheduleDepartmentID <= 0) {
                throw new \Exception("No se pudo guardar el horario.");
            }

            return $this->horarioJsonOk(array(
                "scheduleDepartmentID" => $scheduleDepartmentID,
                "weeklyHours"          => $weekly
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Elimina (isActive = 0) un horario de departamento.
     * Body JSON: {scheduleDepartmentID}.
     *
     * @return mixed JSON {scheduleDepartmentID}
     */
    function deleteSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();

            $scheduleDepartmentID = $this->horarioToInt(isset($body["scheduleDepartmentID"]) ? $body["scheduleDepartmentID"] : 0);
            if ($scheduleDepartmentID <= 0) {
                throw new \Exception("Seleccione el horario a eliminar.");
            }
            if (!$this->Rrhh_Schedule_Department_Model->get_rowByPK($companyID, $scheduleDepartmentID)) {
                throw new \Exception("El horario no existe o ya fue eliminado.");
            }

            $db = db_connect();
            $db->transStart();
            try {
                $this->Rrhh_Schedule_Department_Model->delete_app_posme($companyID, $scheduleDepartmentID);
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo eliminar el horario.");
            }

            return $this->horarioJsonOk(array("scheduleDepartmentID" => $scheduleDepartmentID));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Feriados activos de un anio.
     * Body JSON: {year}.
     *
     * stateID = 0 es nacional; otro valor es un departamento del pais (tb_employee.stateID).
     *
     * @return mixed JSON [{holidayID, date, name, stateID, stateName, isFixedDate}]
     */
    function getHolidays()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $year = array_key_exists("year", $body) ? $this->horarioYear($body["year"], "El anio") : (int)date("Y");

            $result = array();
            foreach ((array)$this->Rrhh_Holiday_Model->get_rowByYear($companyID, $year) as $row) {
                $result[] = array(
                    "holidayID"   => (int)$row->holidayID,
                    "date"        => substr((string)$row->holidayDate, 0, 10),
                    "name"        => (string)$row->name,
                    "stateID"     => (int)$row->stateID,
                    "stateName"   => (string)$row->stateName,
                    "isFixedDate" => (int)$row->isFixedDate
                );
            }

            return $this->horarioJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Crea feriados (uno por departamento del pais indicado) o edita uno.
     * Body JSON: {holidayID: 0|int, date 'Y-m-d', name, isFixedDate, stateIDs: [0] | [ids]}.
     * stateIDs: [0] = nacional; [ids] = departamentos del pais (catalogo tb_employee.stateID).
     * Con holidayID > 0 se edita ese feriado con stateIDs[0]. Error si queda duplicado con otro activo.
     *
     * @return mixed JSON {holidayIDs: [...]}
     */
    function saveHoliday()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();

            //Validaciones
            $holidayID = $this->horarioToInt(isset($body["holidayID"]) ? $body["holidayID"] : 0);
            $date      = isset($body["date"]) ? trim((string)$body["date"]) : "";
            if (!$this->horarioValidDate($date)) {
                throw new \Exception("La fecha debe tener el formato yyyy-MM-dd.");
            }
            $this->horarioYear((int)substr($date, 0, 4), "El anio de la fecha");
            $name = isset($body["name"]) ? trim((string)$body["name"]) : "";
            if ($name === "") {
                throw new \Exception("Escriba el nombre del feriado.");
            }
            if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
                throw new \Exception("El nombre del feriado no puede pasar de " . self::NAME_MAX_LENGTH . " caracteres.");
            }
            $isFixedDate = $this->horarioToBool(isset($body["isFixedDate"]) ? $body["isFixedDate"] : true) ? 1 : 0;

            //El catalogo de departamentos del pais se lee una sola vez
            $catalogo = $this->horarioStateCatalog($companyID);
            $stateIDs = array();
            foreach ((isset($body["stateIDs"]) && is_array($body["stateIDs"]) ? $body["stateIDs"] : array()) as $valor) {
                $id            = $this->horarioStateID($catalogo, $valor);
                $stateIDs[$id] = $id;
            }
            $stateIDs = array_values($stateIDs);
            if (count($stateIDs) === 0) {
                throw new \Exception("Indique si el feriado es nacional o seleccione al menos un departamento del pais.");
            }
            if (in_array(0, $stateIDs, true) && count($stateIDs) > 1) {
                throw new \Exception("Un feriado nacional no se combina con departamentos del pais.");
            }

            //Edicion de un feriado
            if ($holidayID > 0) {
                $objHoliday = $this->Rrhh_Holiday_Model->get_rowByPK($companyID, $holidayID);
                if (!$objHoliday) {
                    throw new \Exception("El feriado no existe o fue eliminado.");
                }
                $stateID   = $stateIDs[0];
                $duplicado = $this->Rrhh_Holiday_Model->get_rowByDateState($companyID, $date, $stateID);
                if ($duplicado && (int)$duplicado->holidayID !== $holidayID) {
                    throw new \Exception("Ya existe un feriado el " . $date . " para ese departamento del pais.");
                }
                $mismaClave = substr((string)$objHoliday->holidayDate, 0, 10) === $date && (int)$objHoliday->stateID === $stateID;

                $db = db_connect();
                $db->transStart();
                try {
                    if ($mismaClave) {
                        $this->Rrhh_Holiday_Model->update_app_posme($companyID, $holidayID, array(
                            "name"        => $name,
                            "isFixedDate" => $isFixedDate
                        ));
                        $savedID = $holidayID;
                    } else {
                        //Cambio de fecha o departamento del pais: upsert en la clave nueva (reactiva si estaba inactiva) y baja del original
                        $objNew = array(
                            "companyID"   => $companyID,
                            "stateID"     => $stateID,
                            "holidayDate" => $date,
                            "name"        => $name,
                            "isFixedDate" => $isFixedDate,
                            "isPaid"      => isset($objHoliday->isPaid) ? (int)$objHoliday->isPaid : 1
                        );
                        $this->core_web_auditoria->setAuditCreated($objNew, $dataSession, $this->request);
                        $savedID = (int)$this->Rrhh_Holiday_Model->save_app_posme($objNew);
                        if ($savedID !== $holidayID) {
                            $this->Rrhh_Holiday_Model->delete_app_posme($companyID, $holidayID);
                        }
                    }
                } catch (\Throwable $ex) {
                    $db->transRollback();
                    throw $ex;
                }
                $db->transComplete();
                if ($db->transStatus() === false || $savedID <= 0) {
                    throw new \Exception("No se pudo guardar el feriado.");
                }

                return $this->horarioJsonOk(array("holidayIDs" => array($savedID)));
            }

            //Alta: un feriado por departamento del pais; ninguno puede existir activo
            $duplicados = array();
            foreach ($stateIDs as $stateID) {
                if ($this->Rrhh_Holiday_Model->get_rowByDateState($companyID, $date, $stateID)) {
                    $duplicados[] = $stateID === 0 ? "NACIONAL" : (isset($catalogo[$stateID]) ? $catalogo[$stateID] : (string)$stateID);
                }
            }
            if (count($duplicados) > 0) {
                throw new \Exception("Ya existe un feriado el " . $date . " para: " . implode(", ", $duplicados) . ".");
            }

            $holidayIDs = array();
            $db         = db_connect();
            $db->transStart();
            try {
                foreach ($stateIDs as $stateID) {
                    $objNew = array(
                        "companyID"   => $companyID,
                        "stateID"     => $stateID,
                        "holidayDate" => $date,
                        "name"        => $name,
                        "isFixedDate" => $isFixedDate,
                        "isPaid"      => 1
                    );
                    $this->core_web_auditoria->setAuditCreated($objNew, $dataSession, $this->request);
                    $holidayIDs[] = (int)$this->Rrhh_Holiday_Model->save_app_posme($objNew);
                }
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo guardar el feriado.");
            }

            return $this->horarioJsonOk(array("holidayIDs" => $holidayIDs));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Elimina (isActive = 0) un feriado.
     * Body JSON: {holidayID}.
     *
     * @return mixed JSON {holidayID}
     */
    function deleteHoliday()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();

            $holidayID = $this->horarioToInt(isset($body["holidayID"]) ? $body["holidayID"] : 0);
            if ($holidayID <= 0) {
                throw new \Exception("Seleccione el feriado a eliminar.");
            }
            if (!$this->Rrhh_Holiday_Model->get_rowByPK($companyID, $holidayID)) {
                throw new \Exception("El feriado no existe o ya fue eliminado.");
            }

            $db = db_connect();
            $db->transStart();
            try {
                $this->Rrhh_Holiday_Model->delete_app_posme($companyID, $holidayID);
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo eliminar el feriado.");
            }

            return $this->horarioJsonOk(array("holidayID" => $holidayID));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Replica horarios y/o feriados de un anio a otro en una sola transaccion.
     * Body JSON: {fromYear, toYear, includeSchedules, includeHolidays, overwrite}.
     *
     * @return mixed JSON {schedulesCopied, schedulesSkipped, holidaysCopied, holidaysSkipped, holidaysOmitted: [{date, name, reason}], holidaysMovable}
     */
    function replicateYear()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $userID      = (int)$dataSession["user"]->userID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            //Validaciones
            $fromYear         = $this->horarioYear(isset($body["fromYear"]) ? $body["fromYear"] : null, "El anio de origen");
            $toYear           = $this->horarioYear(isset($body["toYear"]) ? $body["toYear"] : null, "El anio de destino");
            $includeSchedules = $this->horarioToBool(isset($body["includeSchedules"]) ? $body["includeSchedules"] : false);
            $includeHolidays  = $this->horarioToBool(isset($body["includeHolidays"]) ? $body["includeHolidays"] : false);
            $overwrite        = $this->horarioToBool(isset($body["overwrite"]) ? $body["overwrite"] : false);
            if ($fromYear === $toYear) {
                throw new \Exception("El anio de destino debe ser distinto al de origen.");
            }
            if (!$includeSchedules && !$includeHolidays) {
                throw new \Exception("Seleccione si desea replicar horarios, feriados o ambos.");
            }

            $result = array(
                "schedulesCopied"  => 0,
                "schedulesSkipped" => 0,
                "holidaysCopied"   => 0,
                "holidaysSkipped"  => 0,
                "holidaysOmitted"  => array(),
                "holidaysMovable"  => 0
            );

            //Los modelos no abren transaccion: horarios y feriados se replican de forma atomica aqui
            $db = db_connect();
            $db->transStart();
            try {
                if ($includeSchedules) {
                    $r = $this->Rrhh_Schedule_Department_Model->replicateYear($companyID, $fromYear, $toYear, $userID, $overwrite);
                    $result["schedulesCopied"]  = (int)$r["copied"];
                    $result["schedulesSkipped"] = (int)$r["skipped"];
                }
                if ($includeHolidays) {
                    $r = $this->Rrhh_Holiday_Model->replicateYear($companyID, $fromYear, $toYear, $userID, $overwrite);
                    $result["holidaysCopied"]  = (int)$r["copied"];
                    $result["holidaysSkipped"] = (int)$r["skipped"];
                    $result["holidaysMovable"] = (int)$r["movable"];
                    foreach ((array)$r["omitted"] as $omitido) {
                        $result["holidaysOmitted"][] = array(
                            "date"   => substr((string)$omitido["date"], 0, 10),
                            "name"   => (string)$omitido["name"],
                            "reason" => (string)$omitido["reason"]
                        );
                    }
                }
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo replicar el anio.");
            }

            return $this->horarioJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Horario que aplicaria a un departamento en un anio: el del departamento o, si no tiene, el GENERAL.
     * Lo usa la pantalla del colaborador para mostrar el horario heredado.
     * Body JSON: {departamentID, year}.
     *
     * @return mixed JSON {source: 'DEPARTMENT'|'GENERAL'|null, schedule: SCHEDULE|null}
     */
    function getDepartmentSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $departamentID = $this->horarioToInt(isset($body["departamentID"]) ? $body["departamentID"] : 0);
            $year          = array_key_exists("year", $body) ? $this->horarioYear($body["year"], "El anio") : (int)date("Y");

            $porDepartamento = array();
            foreach ((array)$this->Rrhh_Schedule_Department_Model->get_rowByDepartmentAndYears($companyID, $departamentID, array($year)) as $row) {
                if ((int)$row->scheduleYear === $year) {
                    $porDepartamento[(int)$row->departamentID] = $row;
                }
            }

            $source   = null;
            $schedule = null;
            if ($departamentID > 0 && isset($porDepartamento[$departamentID])) {
                $source   = "DEPARTMENT";
                $schedule = $this->horarioScheduleToJson($porDepartamento[$departamentID]);
            } elseif (isset($porDepartamento[0])) {
                $source   = "GENERAL";
                $schedule = $this->horarioScheduleToJson($porDepartamento[0]);
            }

            return $this->horarioJsonOk(array(
                "source"   => $source,
                "schedule" => $schedule
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /* =================================================================================
       AUXILIARES
    ================================================================================= */

    /**
     * Fila de tb_rrhh_schedule_department al formato SCHEDULE del JSON.
     *
     * @param object $row
     * @return array scheduleDepartmentID, startTime, endTime, lunchMinutes, toleranceInMinutes, toleranceOutMinutes,
     *               maxExtraHoursWeek, extraHourCost, extraHourFactor, weeklyHours, hoursByDay
     */
    private function horarioScheduleToJson($row)
    {
        $hoursByDay = array();
        foreach (self::$dayColumns as $d => $column) {
            $hoursByDay[(string)$d] = round((float)$row->$column, 2);
        }
        return array(
            "scheduleDepartmentID" => (int)$row->scheduleDepartmentID,
            "startTime"            => substr((string)$row->startTime, 0, 5),
            "endTime"              => substr((string)$row->endTime, 0, 5),
            "lunchMinutes"         => (int)$row->lunchMinutes,
            "toleranceInMinutes"   => (int)$row->toleranceInMinutes,
            "toleranceOutMinutes"  => (int)$row->toleranceOutMinutes,
            "maxExtraHoursWeek"    => round((float)$row->maxExtraHoursWeek, 2),
            "extraHourCost"        => round((float)$row->extraHourCost, 4),
            "extraHourFactor"      => round((float)$row->extraHourFactor, 4),
            "weeklyHours"          => round((float)$row->weeklyHours, 2),
            "hoursByDay"           => (object)$hoursByDay
        );
    }

    /**
     * Departamentos del catalogo tb_employee.departamentID.
     *
     * @param int $companyID
     * @return array departamentID (int) => nombre
     */
    private function horarioDepartmentCatalog($companyID)
    {
        $result = array();
        foreach ((array)$this->core_web_catalog->getCatalogAllItem("tb_employee", "departamentID", $companyID) as $item) {
            $result[(int)$item->catalogItemID] = (string)$item->name;
        }
        return $result;
    }

    /**
     * Valida un departamento: 0 (GENERAL / nacional) o un item del catalogo tb_employee.departamentID.
     *
     * @param int   $companyID
     * @param mixed $value
     * @return int
     * @throws \Exception Si no es valido.
     */
    private function horarioDepartmentID($companyID, $value)
    {
        if ($value === 0 || $value === "0") {
            return 0;
        }
        $id = $this->horarioToInt($value);
        if ($id <= 0) {
            throw new \Exception("Seleccione un departamento valido.");
        }
        $catalogo = $this->horarioDepartmentCatalog($companyID);
        if (!isset($catalogo[$id])) {
            throw new \Exception("El departamento seleccionado no existe.");
        }
        return $id;
    }

    /**
     * Departamentos del PAIS: catalogo tb_employee.stateID (ubicacion del colaborador).
     * Se usan para los feriados locales; no confundir con los departamentos de la empresa.
     *
     * @param int $companyID
     * @return array stateID (int) => nombre
     */
    private function horarioStateCatalog($companyID)
    {
        $result = array();
        foreach ((array)$this->core_web_catalog->getCatalogAllItem("tb_employee", "stateID", $companyID) as $item) {
            $result[(int)$item->catalogItemID] = (string)$item->name;
        }
        return $result;
    }

    /**
     * Valida un departamento del pais para un feriado: 0 (nacional) o un item del catalogo tb_employee.stateID.
     *
     * @param array $catalogo Resultado de horarioStateCatalog.
     * @param mixed $value
     * @return int
     * @throws \Exception Si no es valido.
     */
    private function horarioStateID(array $catalogo, $value)
    {
        if ($value === 0 || $value === "0") {
            return 0;
        }
        $id = $this->horarioToInt($value);
        if ($id <= 0) {
            throw new \Exception("Seleccione un departamento del pais valido.");
        }
        if (!isset($catalogo[$id])) {
            throw new \Exception("El departamento del pais seleccionado no existe.");
        }
        return $id;
    }

    /**
     * Anio entero entre YEAR_MIN y YEAR_MAX.
     *
     * @param mixed  $value
     * @param string $label Nombre del campo para el mensaje.
     * @return int
     * @throws \Exception Si no es valido.
     */
    private function horarioYear($value, $label)
    {
        $year = $this->horarioToInt($value);
        if ($year < self::YEAR_MIN || $year > self::YEAR_MAX) {
            throw new \Exception($label . " debe estar entre " . self::YEAR_MIN . " y " . self::YEAR_MAX . ".");
        }
        return $year;
    }

    /**
     * Hora 'HH:MM' (se aceptan los segundos y se ignoran) a minutos desde medianoche.
     *
     * @param mixed  $value
     * @param string $label
     * @return int
     * @throws \Exception Si no es valida.
     */
    private function horarioTime($value, $label)
    {
        if (!is_string($value) || !preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', trim($value), $m) || (int)$m[1] > 23 || (int)$m[2] > 59) {
            throw new \Exception($label . " debe tener el formato HH:MM.");
        }
        return (int)$m[1] * 60 + (int)$m[2];
    }

    /**
     * Numero dentro de un rango.
     *
     * @param mixed      $value
     * @param string     $label
     * @param float      $min
     * @param float|null $max     null = sin maximo.
     * @param bool       $integer true exige entero.
     * @return float
     * @throws \Exception Si no es valido.
     */
    private function horarioNumber($value, $label, $min, $max, $integer)
    {
        if ($value === null || $value === "") {
            $value = 0;
        }
        if (is_bool($value) || !is_numeric($value)) {
            throw new \Exception($label . " debe ser un numero.");
        }
        $number = (float)$value;
        if (!is_finite($number) || $number < $min || ($max !== null && $number > $max)) {
            throw new \Exception($label . " debe estar entre " . $min . ($max !== null ? " y " . $max : " o mas") . ".");
        }
        if ($integer && floor($number) != $number) {
            throw new \Exception($label . " debe ser un numero entero.");
        }
        return $number;
    }

    /**
     * Autenticacion y permiso de la pantalla (accion "index").
     *
     * @param bool $closeSession true cierra la sesion para no bloquear otras peticiones (JSON).
     * @return array Sesion.
     * @throws \Exception Si no tiene acceso.
     */
    private function horarioAuthorize($closeSession = true)
    {
        if (!$this->core_web_authentication->isAuthenticated()) {
            throw new \Exception(USER_NOT_AUTENTICATED);
        }
        $dataSession = $this->session->get();

        if (APP_NEED_AUTHENTICATION == true) {
            $permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
            if (!$permited) {
                throw new \Exception(NOT_ACCESS_CONTROL);
            }
        }

        if ($closeSession) {
            session_write_close();
        }
        return $dataSession;
    }

    /**
     * Cuerpo JSON de la peticion.
     *
     * @return array Vacio si no es JSON valido.
     */
    private function horarioReadBody()
    {
        try {
            $body = $this->request->getJSON(true);
        } catch (\Throwable $ex) {
            $body = null;
        }
        return is_array($body) ? $body : array();
    }

    /**
     * Entero no negativo desde el JSON.
     *
     * @param mixed $value
     * @return int 0 si no es valido.
     */
    private function horarioToInt($value)
    {
        if (is_int($value)) {
            return $value > 0 ? $value : 0;
        }
        if (is_string($value) && ctype_digit($value) && strlen($value) <= 18) {
            return (int)$value;
        }
        return 0;
    }

    /**
     * Booleano desde el JSON (true, 1, '1', 'true').
     *
     * @param mixed $value
     * @return bool
     */
    private function horarioToBool($value)
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value === 1;
        }
        return in_array(strtolower(trim((string)$value)), array('1', 'true'), true);
    }

    /**
     * Fecha valida yyyy-MM-dd.
     *
     * @param string $value
     * @return bool
     */
    private function horarioValidDate($value)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$value, $m)) {
            return false;
        }
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
    }

    /**
     * Simbolo de la moneda funcional de la compania ('' si no esta configurada).
     *
     * @param int $companyID
     * @return string
     */
    private function horarioCurrencySymbol($companyID)
    {
        try {
            $objCurrency = $this->core_web_currency->getCurrencyDefault($companyID);
            return $objCurrency && isset($objCurrency->simbol) ? (string)$objCurrency->simbol : "";
        } catch (\Throwable $ex) {
            return "";
        }
    }

    /**
     * Mensaje seguro para el usuario: solo los \Exception simples; el resto se registra en el log.
     *
     * @param \Throwable $ex
     * @return string
     */
    private function horarioClientMessage(\Throwable $ex)
    {
        if (get_class($ex) === 'Exception') {
            return $ex->getMessage();
        }
        log_message('error', 'app_rrhh_horario: ' . get_class($ex) . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
        return self::MESSAGE_GENERIC_ERROR;
    }

    /**
     * Respuesta JSON correcta.
     *
     * @param mixed $data
     * @return mixed
     */
    private function horarioJsonOk($data)
    {
        return $this->response->setJSON(array(
            "error"   => false,
            "message" => SUCCESS,
            "data"    => $data
        ));
    }

    /**
     * Respuesta JSON de error.
     *
     * @param \Throwable $ex
     * @return mixed
     */
    private function horarioJsonFail(\Throwable $ex)
    {
        return $this->response->setJSON(array(
            "error"   => true,
            "message" => $this->horarioClientMessage($ex),
            "data"    => null
        ));
    }
}
