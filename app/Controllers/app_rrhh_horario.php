<?php
//posme:2026-12-18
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
    const EMPLOYEE_LIST_LIMIT   = 2000;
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

            //Horarios del anio por departamento y sus tramos (una sola consulta de tramos)
            $scheduleByDepartment = array();
            $scheduleIDs          = array();
            foreach ((array)$this->Rrhh_Schedule_Department_Model->get_rowByYear($companyID, $year) as $row) {
                $scheduleByDepartment[(int)$row->departamentID] = $row;
                $scheduleIDs[]                                  = (int)$row->scheduleDepartmentID;
            }
            $blocksBySchedule = $this->core_web_rrhh_horario->agruparFilas(
                $this->Rrhh_Schedule_Block_Model->get_rowBySchedules($companyID, $scheduleIDs),
                "scheduleDepartmentID"
            );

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
                "schedule"      => isset($scheduleByDepartment[0]) ? $this->horarioScheduleToJson($scheduleByDepartment[0], $blocksBySchedule) : null
            );
            $enCatalogo = array(0 => true);
            foreach ($this->horarioDepartmentCatalog($companyID) as $departamentID => $name) {
                $enCatalogo[$departamentID] = true;
                $departments[] = array(
                    "departamentID" => $departamentID,
                    "name"          => $name,
                    "employeeCount" => isset($countByDepartment[$departamentID]) ? (int)$countByDepartment[$departamentID] : 0,
                    "schedule"      => isset($scheduleByDepartment[$departamentID]) ? $this->horarioScheduleToJson($scheduleByDepartment[$departamentID], $blocksBySchedule) : null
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
                    "schedule"      => $this->horarioScheduleToJson($row, $blocksBySchedule)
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
     * Guarda (inserta o actualiza) el horario de un departamento en un anio con sus tramos por dia.
     * Las horas por dia, weeklyHours y la cabecera (entrada/salida del primer dia laborable) las calcula el servidor.
     * Body JSON: {year, departamentID, toleranceInMinutes, toleranceOutMinutes,
     *             maxExtraHoursWeek, extraHourCost, extraHourFactor, days: {'1': [{start, end, lunch}], .. '7': []}}.
     * El almuerzo es por dia (lunch del tramo); lunchMinutes de la cabecera se deriva y el del body se ignora.
     *
     * @return mixed JSON {scheduleDepartmentID, weeklyHours, hoursByDay: {'1'..'7'}}
     */
    function saveSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $userID      = (int)$dataSession["user"]->userID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            //Pantalla vieja en cache: enviaba hoursByDay y no los tramos
            if (!isset($body["days"]) && isset($body["hoursByDay"])) {
                throw new \Exception("Actualice la pantalla (Ctrl+F5).");
            }

            //Validaciones
            $year          = $this->horarioYear(isset($body["year"]) ? $body["year"] : null, "El anio");
            $departamentID = $this->horarioDepartmentID($companyID, isset($body["departamentID"]) ? $body["departamentID"] : null);
            //El almuerzo viene en cada tramo (por dia); lunchMinutes del body se ignora y la cabecera lo deriva
            $tramos        = $this->core_web_rrhh_horario->normalizarTramos(isset($body["days"]) && is_array($body["days"]) ? $body["days"] : array());
            $lunchMinutes  = (int)$tramos["lunchMinutes"];
            $toleranceIn   = (int)$this->horarioNumber(isset($body["toleranceInMinutes"]) ? $body["toleranceInMinutes"] : 0, "La tolerancia de entrada", 0, 240, true);
            $toleranceOut  = (int)$this->horarioNumber(isset($body["toleranceOutMinutes"]) ? $body["toleranceOutMinutes"] : 0, "La tolerancia de salida", 0, 240, true);
            $maxExtra      = $this->horarioNumber(isset($body["maxExtraHoursWeek"]) ? $body["maxExtraHoursWeek"] : 0, "El tope de horas extra por semana", 0, null, false);
            $extraCost     = $this->horarioNumber(isset($body["extraHourCost"]) ? $body["extraHourCost"] : 0, "El costo de la hora extra", 0, null, false);
            //Sin factor se usa el valor por defecto de la tabla (2)
            $extraFactor   = $this->horarioNumber(isset($body["extraHourFactor"]) ? $body["extraHourFactor"] : 2, "El factor de la hora extra", 0, null, false);

            //Horas por dia derivadas de los tramos (columnas hoursMon .. hoursSun, compatibilidad con el formato plano)
            $weekly     = $tramos["weeklyHours"];
            $hours      = array();
            $hoursByDay = array();
            foreach (self::$dayColumns as $d => $column) {
                $hours[$column]         = $tramos["hoursByDay"][$d];
                $hoursByDay[(string)$d] = $tramos["hoursByDay"][$d];
            }

            $objSchedule = array(
                "companyID"           => $companyID,
                "departamentID"       => $departamentID,
                "scheduleYear"        => $year,
                "startTime"           => $tramos["startTime"],
                "endTime"             => $tramos["endTime"],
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

            //Cabecera y tramos en la misma transaccion
            $db = db_connect();
            $db->transStart();
            try {
                $scheduleDepartmentID = (int)$this->Rrhh_Schedule_Department_Model->save_app_posme($objSchedule);
                if ($scheduleDepartmentID <= 0) {
                    throw new \Exception("No se pudo guardar el horario.");
                }
                $this->Rrhh_Schedule_Block_Model->replaceWeek($companyID, $scheduleDepartmentID, 0, $tramos["blocksByDay"], $userID);
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo guardar el horario.");
            }

            return $this->horarioJsonOk(array(
                "scheduleDepartmentID" => $scheduleDepartmentID,
                "weeklyHours"          => $weekly,
                "hoursByDay"           => (object)$hoursByDay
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
            $userID      = (int)$dataSession["user"]->userID;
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
                $this->Rrhh_Schedule_Department_Model->delete_app_posme($companyID, $scheduleDepartmentID, $userID);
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

            $aplicado = $this->horarioDepartmentApplied($companyID, $departamentID, $year);

            return $this->horarioJsonOk(array(
                "source"   => $aplicado["source"],
                "schedule" => $aplicado["schedule"]
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Colaboradores activos de la compania con el origen de su horario y las horas semanales que les aplican.
     * Body JSON: {search?} (codigo o nombre).
     *
     * weeklyHours: horario propio si scheduleSource = 2; si no, el del departamento del anio actual o el GENERAL
     * (null si no hay ninguno). appliedSource: 'EMPLOYEE'|'DEPARTMENT'|'GENERAL'|null.
     *
     * @return mixed JSON [{entityID, employeeNumber, name, departamentID, departamentName, scheduleSource,
     *                      appliedSource, weeklyHours}]
     */
    function getEmployeesSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $search    = isset($body["search"]) && is_string($body["search"]) ? trim($body["search"]) : "";
            $year      = (int)date("Y");
            $employees = (array)$this->Employee_Model->get_rowByCompanyActiveForSchedule($companyID, $search, self::EMPLOYEE_LIST_LIMIT);
            $catalogo  = $this->horarioDepartmentCatalog($companyID);

            //Horarios de departamento del anio actual (incluye GENERAL = 0)
            $scheduleByDepartment = array();
            foreach ((array)$this->Rrhh_Schedule_Department_Model->get_rowByYear($companyID, $year) as $row) {
                $scheduleByDepartment[(int)$row->departamentID] = $row;
            }

            //Tramos propios, en una sola consulta, de los que tienen horario propio
            $ownIDs = array();
            foreach ($employees as $objEmployee) {
                if ((int)$objEmployee->scheduleSource === 2) {
                    $ownIDs[] = (int)$objEmployee->entityID;
                }
            }
            $blocksByEntity = $this->core_web_rrhh_horario->agruparFilas(
                $this->Rrhh_Schedule_Block_Model->get_rowByEntities($companyID, $ownIDs),
                "entityID"
            );

            $result = array();
            foreach ($employees as $objEmployee) {
                $entityID       = (int)$objEmployee->entityID;
                $departamentID  = (int)$objEmployee->departamentID;
                $scheduleSource = (int)$objEmployee->scheduleSource === 2 ? 2 : 1;
                $appliedSource  = null;
                $weeklyHours    = null;

                if ($scheduleSource === 2) {
                    $lunch = max(0, (int)$objEmployee->scheduleLunchMinutes);
                    if (isset($blocksByEntity[$entityID])) {
                        $days = $this->core_web_rrhh_horario->tramosDesdeFilas($blocksByEntity[$entityID]);
                    } else {
                        $days = $this->core_web_rrhh_horario->legadoATramos($objEmployee->scheduleStartTime, $objEmployee->scheduleEndTime, $lunch, (string)$objEmployee->scheduleWorkDays);
                    }
                    $resumen       = $this->core_web_rrhh_horario->resumenSemana($days, $lunch);
                    $appliedSource = "EMPLOYEE";
                    $weeklyHours   = $resumen["weeklyHours"];
                } elseif ($departamentID > 0 && isset($scheduleByDepartment[$departamentID])) {
                    $appliedSource = "DEPARTMENT";
                    $weeklyHours   = round((float)$scheduleByDepartment[$departamentID]->weeklyHours, 2);
                } elseif (isset($scheduleByDepartment[0])) {
                    $appliedSource = "GENERAL";
                    $weeklyHours   = round((float)$scheduleByDepartment[0]->weeklyHours, 2);
                }

                $result[] = array(
                    "entityID"        => $entityID,
                    "employeeNumber"  => (string)$objEmployee->employeNumber,
                    "name"            => (string)$objEmployee->employeeName,
                    "departamentID"   => $departamentID,
                    "departamentName" => $departamentID > 0 ? (isset($catalogo[$departamentID]) ? $catalogo[$departamentID] : "N/D") : "",
                    "scheduleSource"  => $scheduleSource,
                    "appliedSource"   => $appliedSource,
                    "weeklyHours"     => $weeklyHours
                );
            }

            return $this->horarioJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Horario de un colaborador: el propio (tramos o formato plano) y el de departamento/GENERAL que le aplicaria.
     * Body JSON: {entityID, year?}.
     *
     * @return mixed JSON {entityID, employeeNumber, name, departamentID, departamentName, scheduleSource,
     *                     toleranceMinutes, lunchMinutes, days, legacy, weeklyHours, hoursByDay,
     *                     departmentSource: 'DEPARTMENT'|'GENERAL'|null, departmentSchedule: SCHEDULE|null}
     */
    function getEmployeeSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $year        = array_key_exists("year", $body) ? $this->horarioYear($body["year"], "El anio") : (int)date("Y");
            $objEmployee = $this->horarioEmployee($companyID, isset($body["entityID"]) ? $body["entityID"] : 0);

            $resumen       = $this->core_web_rrhh_horario->resumenColaborador($companyID, $objEmployee, $year);
            $departamento  = $resumen["department"];
            $departamentID = (int)$objEmployee->departamentID;
            $catalogo      = $departamentID > 0 ? $this->horarioDepartmentCatalog($companyID) : array();

            return $this->horarioJsonOk(array(
                "entityID"           => (int)$objEmployee->entityID,
                "employeeNumber"     => (string)$objEmployee->employeNumber,
                "name"               => trim((string)$objEmployee->firstName . " " . (string)$objEmployee->lastName),
                "departamentID"      => $departamentID,
                "departamentName"    => $departamentID > 0 ? (isset($catalogo[$departamentID]) ? $catalogo[$departamentID] : "N/D") : "",
                "scheduleSource"     => $resumen["scheduleSource"],
                "toleranceMinutes"   => $resumen["toleranceMinutes"],
                "lunchMinutes"       => $resumen["lunchMinutes"],
                "days"               => (object)$resumen["own"]["days"],
                "legacy"             => $resumen["own"]["legacy"],
                "weeklyHours"        => $resumen["own"]["weeklyHours"],
                "hoursByDay"         => (object)$this->horarioStringKeys($resumen["own"]["hoursByDay"]),
                "departmentSource"   => $departamento["source"],
                "departmentSchedule" => $departamento["row"] !== null ? $this->horarioScheduleToJson($departamento["row"], array((int)$departamento["row"]->scheduleDepartmentID => $departamento["blockRows"])) : null
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Guarda el origen del horario de un colaborador y, si es propio, sus tramos por dia.
     * Body JSON: {entityID, scheduleSource: 1|2, toleranceMinutes, days: {'1': [{start, end, lunch}], .. '7': []}}.
     * El almuerzo es por dia (lunch del tramo); scheduleLunchMinutes se deriva y lunchMinutes del body se ignora.
     *
     * scheduleSource 1 (departamento): solo cambia el origen; los tramos propios se conservan para volver a usarlos.
     * scheduleSource 2 (propio): reemplaza los tramos propios y actualiza en tb_employee el origen, la tolerancia,
     * el almuerzo y la cabecera derivada (scheduleStartTime, scheduleEndTime, scheduleWorkDays).
     *
     * @return mixed JSON {entityID, scheduleSource, weeklyHours, hoursByDay: {'1'..'7'}}
     */
    function saveEmployeeSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $userID      = (int)$dataSession["user"]->userID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $objEmployee    = $this->horarioEmployee($companyID, isset($body["entityID"]) ? $body["entityID"] : 0);
            $entityID       = (int)$objEmployee->entityID;
            $branchID       = (int)$objEmployee->branchID;
            $valorSource    = isset($body["scheduleSource"]) ? (string)$body["scheduleSource"] : "";
            if ($valorSource !== "1" && $valorSource !== "2") {
                throw new \Exception("Indique si el colaborador usa el horario del departamento o un horario propio.");
            }
            $scheduleSource = (int)$valorSource;

            $data       = array("scheduleSource" => $scheduleSource);
            $tramos     = null;
            $weekly     = null;
            $hoursByDay = null;
            if ($scheduleSource === 2) {
                $toleranceMinutes = (int)$this->horarioNumber(isset($body["toleranceMinutes"]) ? $body["toleranceMinutes"] : 0, "La tolerancia", 0, 240, true);
                //El almuerzo viene en cada tramo (por dia); lunchMinutes del body se ignora
                $tramos           = $this->core_web_rrhh_horario->normalizarTramos(isset($body["days"]) && is_array($body["days"]) ? $body["days"] : array());

                $data["scheduleToleranceMinutes"] = $toleranceMinutes;
                $data["scheduleLunchMinutes"]     = (int)$tramos["lunchMinutes"];
                $data["scheduleStartTime"]        = $tramos["startTime"];
                $data["scheduleEndTime"]          = $tramos["endTime"];
                $data["scheduleWorkDays"]         = implode(",", $tramos["workDays"]);
                $weekly                           = $tramos["weeklyHours"];
                $hoursByDay                       = (object)$this->horarioStringKeys($tramos["hoursByDay"]);
            }

            $db = db_connect();
            $db->transStart();
            try {
                if ($tramos !== null) {
                    $this->Rrhh_Schedule_Block_Model->replaceWeek($companyID, 0, $entityID, $tramos["blocksByDay"], $userID);
                }
                $this->Employee_Model->update_app_posme($companyID, $branchID, $entityID, $data);
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo guardar el horario del colaborador.");
            }

            //Con el horario del departamento se devuelven las horas que le aplican
            if ($scheduleSource === 1) {
                $aplicado   = $this->core_web_rrhh_horario->horarioDepartamento($companyID, (int)$objEmployee->departamentID, (int)date("Y"));
                $weekly     = $aplicado["source"] !== null ? $aplicado["weeklyHours"] : null;
                $hoursByDay = $aplicado["source"] !== null ? (object)$this->horarioStringKeys($aplicado["hoursByDay"]) : null;
            }

            return $this->horarioJsonOk(array(
                "entityID"       => $entityID,
                "scheduleSource" => $scheduleSource,
                "weeklyHours"    => $weekly,
                "hoursByDay"     => $hoursByDay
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
     * days son los tramos guardados; sin tramos (legacy = true) se derivan del formato plano.
     *
     * @param object $row
     * @param array  $blocksBySchedule scheduleDepartmentID => filas de tb_rrhh_schedule_block (agruparFilas)
     * @return array scheduleDepartmentID, startTime, endTime, lunchMinutes, toleranceInMinutes, toleranceOutMinutes,
     *               maxExtraHoursWeek, extraHourCost, extraHourFactor, weeklyHours, hoursByDay, days, legacy
     */
    private function horarioScheduleToJson($row, array $blocksBySchedule = array())
    {
        $hoursByDay = array();
        foreach (self::$dayColumns as $d => $column) {
            $hoursByDay[(string)$d] = round((float)$row->$column, 2);
        }
        $scheduleDepartmentID = (int)$row->scheduleDepartmentID;
        $dias                 = $this->core_web_rrhh_horario->diasDeHorarioDepartamento(
            $row,
            isset($blocksBySchedule[$scheduleDepartmentID]) ? $blocksBySchedule[$scheduleDepartmentID] : array()
        );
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
            "hoursByDay"           => (object)$hoursByDay,
            "days"                 => (object)$dias["days"],
            "legacy"               => $dias["legacy"]
        );
    }

    /**
     * Horario de departamento que aplica (el del departamento o el GENERAL) en formato SCHEDULE.
     *
     * @param int $companyID
     * @param int $departamentID
     * @param int $year
     * @return array source ('DEPARTMENT'|'GENERAL'|null), schedule (SCHEDULE|null)
     */
    private function horarioDepartmentApplied($companyID, $departamentID, $year)
    {
        $aplicado = $this->core_web_rrhh_horario->horarioDepartamento($companyID, $departamentID, $year);
        if ($aplicado["row"] === null) {
            return array("source" => null, "schedule" => null);
        }
        $scheduleDepartmentID = (int)$aplicado["row"]->scheduleDepartmentID;
        return array(
            "source"   => $aplicado["source"],
            "schedule" => $this->horarioScheduleToJson($aplicado["row"], array($scheduleDepartmentID => $aplicado["blockRows"]))
        );
    }

    /**
     * Colaborador activo de la compania de la sesion.
     *
     * @param int   $companyID
     * @param mixed $value entityID del JSON.
     * @return object Fila de Employee_Model::get_rowByEntityID.
     * @throws \Exception Si no existe o no pertenece a la compania.
     */
    private function horarioEmployee($companyID, $value)
    {
        $entityID = $this->horarioToInt($value);
        if ($entityID <= 0) {
            throw new \Exception("Seleccione un colaborador.");
        }
        $objEmployee = $this->Employee_Model->get_rowByEntityID($companyID, $entityID);
        if (!$objEmployee) {
            throw new \Exception("El colaborador no existe o no esta activo.");
        }
        return $objEmployee;
    }

    /**
     * Arreglo [1..7] => valor con llaves de texto '1'..'7' (se serializa como objeto JSON).
     *
     * @param array $values
     * @return array
     */
    private function horarioStringKeys(array $values)
    {
        $result = array();
        foreach ($values as $d => $valor) {
            $result[(string)$d] = $valor;
        }
        return $result;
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
