<?php
//posme:2026-12-18
namespace App\Controllers;

use App\Libraries\core_web_rrhh_vigencia;
use App\Models\Rrhh_Schedule_Department_Model;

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
     * @return mixed JSON {year, years, currencySymbol, departments: [{departamentID, name, employeeCount, schedule, schedules}],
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
            $rows                 = (array)$this->Rrhh_Schedule_Department_Model->get_rowByYear($companyID, $year);
            $rowsByDepartment     = array();
            $scheduleIDs          = array();
            foreach ($rows as $row) {
                $rowsByDepartment[(int)$row->departamentID][] = $row;
                $scheduleIDs[]                                = (int)$row->scheduleDepartmentID;
            }
            //Vigencia que rige hoy (o al cierre / inicio del anio consultado)
            $scheduleByDepartment = array();
            foreach (Rrhh_Schedule_Department_Model::pickByDate($rows, $this->core_web_rrhh_horario->fechaReferencia($year)) as $departamentID => $row) {
                if (empty($row->isVoid)) {
                    $scheduleByDepartment[$departamentID] = $row;
                }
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
                "schedule"      => isset($scheduleByDepartment[0]) ? $this->horarioScheduleToJson($scheduleByDepartment[0], $blocksBySchedule) : null,
                "schedules"     => $this->horarioVersionsToJson(isset($rowsByDepartment[0]) ? $rowsByDepartment[0] : array(), $blocksBySchedule)
            );
            $enCatalogo = array(0 => true);
            foreach ($this->horarioDepartmentCatalog($companyID) as $departamentID => $name) {
                $enCatalogo[$departamentID] = true;
                $departments[] = array(
                    "departamentID" => $departamentID,
                    "name"          => $name,
                    "employeeCount" => isset($countByDepartment[$departamentID]) ? (int)$countByDepartment[$departamentID] : 0,
                    "schedule"      => isset($scheduleByDepartment[$departamentID]) ? $this->horarioScheduleToJson($scheduleByDepartment[$departamentID], $blocksBySchedule) : null,
                    "schedules"     => $this->horarioVersionsToJson(isset($rowsByDepartment[$departamentID]) ? $rowsByDepartment[$departamentID] : array(), $blocksBySchedule)
                );
            }
            //Horarios de departamentos que ya no estan en el catalogo: se muestran para poder eliminarlos
            foreach ($rowsByDepartment as $departamentID => $versiones) {
                if (isset($enCatalogo[$departamentID])) {
                    continue;
                }
                $row = $versiones[0];
                $departments[] = array(
                    "departamentID" => $departamentID,
                    "name"          => isset($row->departamentName) ? (string)$row->departamentName : "N/D",
                    "employeeCount" => isset($countByDepartment[$departamentID]) ? (int)$countByDepartment[$departamentID] : 0,
                    "schedule"      => isset($scheduleByDepartment[$departamentID]) ? $this->horarioScheduleToJson($scheduleByDepartment[$departamentID], $blocksBySchedule) : null,
                    "schedules"     => $this->horarioVersionsToJson($versiones, $blocksBySchedule)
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
     * Guarda una vigencia del horario de un departamento en un anio con sus tramos por dia.
     * mode NEW: horario nuevo desde validFrom (el anterior se conserva). mode FIX: corrige la vigencia
     * scheduleDepartmentID (recalcula sus dias) y puede moverla de fecha dentro del anio.
     * useGeneral: desde validFrom el departamento deja de tener horario propio y usa el GENERAL.
     * Las horas por dia, weeklyHours y la cabecera (entrada/salida del primer dia laborable) las calcula el servidor.
     * Body JSON: {mode, scheduleDepartmentID, validFrom, useGeneral, year, departamentID, toleranceInMinutes, toleranceOutMinutes,
     *             maxExtraHoursWeek, extraHourCost, extraHourFactor, days: {'1': [{start, end, lunch}], .. '7': []}}.
     * El almuerzo es por dia (lunch del tramo); lunchMinutes de la cabecera se deriva y el del body se ignora.
     *
     * @return mixed JSON {scheduleDepartmentID, validFrom, weeklyHours, hoursByDay: {'1'..'7'}, warning, nextYearHasSchedule}
     */
    function saveSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $userID      = (int)$dataSession["user"]->userID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            //Pantalla vieja en cache: enviaba hoursByDay y no los tramos, o no enviaba la vigencia
            if (!isset($body["days"]) && isset($body["hoursByDay"])) {
                throw new \Exception("Actualice la pantalla (Ctrl+F5).");
            }
            $mode = $this->horarioMode($body);

            //Validaciones
            $year          = $this->horarioYear(isset($body["year"]) ? $body["year"] : null, "El anio");
            $departamentID = $this->horarioDepartmentID($companyID, isset($body["departamentID"]) ? $body["departamentID"] : null);
            $useGeneral    = $this->horarioToBool(isset($body["useGeneral"]) ? $body["useGeneral"] : false);
            if ($useGeneral && $departamentID === 0) {
                throw new \Exception("El horario GENERAL no puede usar otro horario.");
            }
            $validFrom     = isset($body["validFrom"]) && is_string($body["validFrom"]) ? $body["validFrom"] : "";
            if (!$this->horarioValidDate($validFrom) || (int)substr($validFrom, 0, 4) !== $year) {
                throw new \Exception("La fecha \"Vigente desde\" debe ser valida y del anio " . $year . ".");
            }
            if (!$this->core_web_rrhh_vigencia->isAvailable()) {
                throw new \Exception(core_web_rrhh_vigencia::MESSAGE_SCRIPT);
            }
            $previousID    = $this->horarioVersionToFix($companyID, $mode, $departamentID, $year, $validFrom, isset($body["scheduleDepartmentID"]) ? $body["scheduleDepartmentID"] : 0);
            //El almuerzo viene en cada tramo (por dia); lunchMinutes del body se ignora y la cabecera lo deriva
            $tramos        = $useGeneral
                ? array("blocksByDay" => array(), "lunchMinutes" => 0, "weeklyHours" => 0, "hoursByDay" => array_fill(1, 7, 0), "startTime" => null, "endTime" => null)
                : $this->core_web_rrhh_horario->normalizarTramos(isset($body["days"]) && is_array($body["days"]) ? $body["days"] : array());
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
                "validFrom"           => $validFrom,
                "isVoid"              => $useGeneral ? 1 : 0,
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
                //Vigencia corregida que cambio de fecha: la fila anterior se da de baja
                if ($previousID > 0 && $previousID !== $scheduleDepartmentID) {
                    $this->Rrhh_Schedule_Department_Model->delete_app_posme($companyID, $previousID, $userID);
                }
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo guardar el horario.");
            }

            //Cruce del ultimo turno del horario anterior con el primero del nuevo
            $ayer    = date("Y-m-d", strtotime($validFrom . " -1 day"));
            $antes   = $this->core_web_rrhh_horario->horarioDepartamento($companyID, $departamentID, (int)substr($ayer, 0, 4), $ayer);
            $despues = $this->core_web_rrhh_horario->horarioDepartamento($companyID, $departamentID, $year, $validFrom);

            //Cada anio tiene su propio horario: avisar si el siguiente ya existe
            $nextYear = false;
            foreach ((array)$this->Rrhh_Schedule_Department_Model->get_rowByYear($companyID, $year + 1) as $row) {
                $nextYear = $nextYear || (int)$row->departamentID === $departamentID;
            }

            return $this->horarioJsonOk(array(
                "scheduleDepartmentID" => $scheduleDepartmentID,
                "validFrom"            => $validFrom,
                "weeklyHours"          => $weekly,
                "hoursByDay"           => (object)$hoursByDay,
                "warning"              => $this->core_web_rrhh_vigencia->avisoCruce($antes["days"], $despues["days"], $validFrom),
                "nextYearHasSchedule"  => $nextYear
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Elimina (isActive = 0) una vigencia del horario de un departamento; la anterior del anio se extiende.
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
            $hoy                  = date("Y-m-d");
            foreach (Rrhh_Schedule_Department_Model::pickByDate((array)$this->Rrhh_Schedule_Department_Model->get_rowByYear($companyID, $year), $hoy) as $departamentID => $row) {
                if (empty($row->isVoid)) {
                    $scheduleByDepartment[$departamentID] = $row;
                }
            }

            //Horario y departamento que rigen hoy (una vigencia programada puede haber empezado)
            $this->core_web_rrhh_vigencia->precargar($companyID, array_map(function ($objEmployee) {
                return (int)$objEmployee->entityID;
            }, $employees));
            foreach ($employees as $i => $objEmployee) {
                $employees[$i] = $this->core_web_rrhh_vigencia->colaboradorEnFecha($companyID, $objEmployee, $hoy);
            }

            //Tramos propios, en una sola consulta, de los que tienen horario propio
            $ownIDs = array();
            foreach ($employees as $objEmployee) {
                if ((int)$objEmployee->scheduleSource === 2 && !isset($objEmployee->scheduleBlockRows)) {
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
                    if (!empty($objEmployee->scheduleBlockRows)) {
                        $days = $this->core_web_rrhh_horario->tramosDesdeFilas($objEmployee->scheduleBlockRows);
                    } elseif (isset($blocksByEntity[$entityID])) {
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
     *                     departmentSource: 'DEPARTMENT'|'GENERAL'|null, departmentSchedule: SCHEDULE|null, history}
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
            $departamentID = $resumen["departamentID"];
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
                "departmentSchedule" => $departamento["row"] !== null ? $this->horarioScheduleToJson($departamento["row"], array((int)$departamento["row"]->scheduleDepartmentID => $departamento["blockRows"])) : null,
                "history"            => $this->horarioEmployeeHistory($companyID, $objEmployee)
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Guarda una vigencia del horario de un colaborador: el origen y, si es propio, sus tramos por dia.
     * mode NEW: desde validFrom (lo anterior se conserva). mode FIX: corrige la vigencia employeeScheduleID.
     * Body JSON: {entityID, mode, employeeScheduleID, validFrom, scheduleSource: 1|2, toleranceMinutes, days: {'1': [{start, end, lunch}], .. '7': []}}.
     * El almuerzo es por dia (lunch del tramo); scheduleLunchMinutes se deriva y lunchMinutes del body se ignora.
     *
     * scheduleSource 1 (departamento): solo cambia el origen; los tramos propios se conservan para volver a usarlos.
     * scheduleSource 2 (propio): guarda los tramos, la tolerancia, el almuerzo y la cabecera derivada
     * (scheduleStartTime, scheduleEndTime, scheduleWorkDays). tb_employee queda con lo que rige hoy.
     *
     * @return mixed JSON {entityID, employeeScheduleID, validFrom, scheduleSource, weeklyHours, hoursByDay: {'1'..'7'}, warning}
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
            $mode           = $this->horarioMode($body);
            $validFrom      = isset($body["validFrom"]) && is_string($body["validFrom"]) ? $body["validFrom"] : null;
            $versionID      = $this->horarioToInt(isset($body["employeeScheduleID"]) ? $body["employeeScheduleID"] : 0);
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
                $version = $this->core_web_rrhh_vigencia->guardarHorario($companyID, $objEmployee, $mode, $versionID, $validFrom, $data, $tramos !== null ? $tramos["blocksByDay"] : null, $userID);
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo guardar el horario del colaborador.");
            }

            //Horario aplicado desde la vigencia: horas que se devuelven (origen departamento) y cruce con el turno anterior
            $isBase  = $version->validFrom === core_web_rrhh_vigencia::BASE_DATE;
            $resumen = $this->core_web_rrhh_horario->resumenColaborador($companyID, $objEmployee, (int)date("Y"), $isBase ? null : $version->validFrom);
            if ($scheduleSource === 1) {
                $aplicado   = $resumen["department"];
                $weekly     = $aplicado["source"] !== null ? $aplicado["weeklyHours"] : null;
                $hoursByDay = $aplicado["source"] !== null ? (object)$this->horarioStringKeys($aplicado["hoursByDay"]) : null;
            }
            $warning = null;
            if (!$isBase) {
                $ayer    = date("Y-m-d", strtotime($version->validFrom . " -1 day"));
                $antes   = $this->core_web_rrhh_horario->resumenColaborador($companyID, $objEmployee, (int)substr($ayer, 0, 4), $ayer);
                $warning = $this->core_web_rrhh_vigencia->avisoCruce($antes["days"], $resumen["days"], $version->validFrom);
            }

            return $this->horarioJsonOk(array(
                "entityID"           => $entityID,
                "employeeScheduleID" => $version->employeeScheduleID,
                "validFrom"          => $isBase ? null : $version->validFrom,
                "scheduleSource"     => $scheduleSource,
                "weeklyHours"        => $weekly,
                "hoursByDay"         => $hoursByDay,
                "warning"            => $warning
            ));
        } catch (\Throwable $ex) {
            return $this->horarioJsonFail($ex);
        }
    }

    /**
     * Elimina una vigencia del horario de un colaborador; la anterior se extiende. La primera no se elimina.
     * Body JSON: {entityID, employeeScheduleID}.
     *
     * @return mixed JSON {entityID, employeeScheduleID}
     */
    function deleteEmployeeSchedule()
    {
        try {
            $dataSession = $this->horarioAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $userID      = (int)$dataSession["user"]->userID;
            $body        = $this->horarioReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $objEmployee = $this->horarioEmployee($companyID, isset($body["entityID"]) ? $body["entityID"] : 0);
            $versionID   = $this->horarioToInt(isset($body["employeeScheduleID"]) ? $body["employeeScheduleID"] : 0);
            if ($versionID <= 0) {
                throw new \Exception("Seleccione el horario a eliminar.");
            }

            $db = db_connect();
            $db->transStart();
            try {
                $this->core_web_rrhh_vigencia->eliminarHorario($companyID, $objEmployee, $versionID, $userID);
            } catch (\Throwable $ex) {
                $db->transRollback();
                throw $ex;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo eliminar el horario del colaborador.");
            }

            return $this->horarioJsonOk(array(
                "entityID"           => (int)$objEmployee->entityID,
                "employeeScheduleID" => $versionID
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
     * Modo de guardado de una vigencia. Sin modo es una pantalla vieja en cache, que sobrescribiria el horario.
     *
     * @param array $body
     * @return string 'NEW'|'FIX'
     * @throws \Exception
     */
    private function horarioMode(array $body)
    {
        $mode = isset($body["mode"]) ? $body["mode"] : null;
        if ($mode !== "NEW" && $mode !== "FIX") {
            throw new \Exception("Actualice la pantalla (Ctrl+F5).");
        }
        return $mode;
    }

    /**
     * Valida la vigencia de departamento que se guarda: la fecha no puede ser la de otra vigencia activa y,
     * al corregir, el registro debe ser de la misma compania, departamento y anio.
     *
     * @param int    $companyID
     * @param string $mode          'NEW'|'FIX'
     * @param int    $departamentID
     * @param int    $year
     * @param string $validFrom
     * @param mixed  $value         scheduleDepartmentID del JSON (solo FIX).
     * @return int scheduleDepartmentID que se corrige; 0 si es nueva.
     * @throws \Exception
     */
    private function horarioVersionToFix($companyID, $mode, $departamentID, $year, $validFrom, $value)
    {
        $previousID = $mode === "FIX" ? $this->horarioToInt($value) : 0;
        $found      = $mode === "NEW";
        foreach ((array)$this->Rrhh_Schedule_Department_Model->get_rowByYear($companyID, $year) as $row) {
            if ((int)$row->departamentID !== $departamentID) {
                continue;
            }
            if ($previousID > 0 && (int)$row->scheduleDepartmentID === $previousID) {
                $found = true;
            } elseif (Rrhh_Schedule_Department_Model::dateFrom($row) === $validFrom) {
                throw new \Exception("Ya hay un horario que inicia el " . $validFrom . ". Use Corregir.");
            }
        }
        if (!$found) {
            throw new \Exception("El horario a corregir no existe o ya fue eliminado.");
        }
        return $previousID;
    }

    /**
     * Estado de una vigencia respecto a hoy.
     *
     * @param string|null $from
     * @param string|null $to   null = sigue abierta.
     * @return string 'PAST'|'CURRENT'|'FUTURE'
     */
    private function horarioVersionStatus($from, $to)
    {
        $hoy = date("Y-m-d");
        if ($from !== null && $from > $hoy) {
            return "FUTURE";
        }
        return $to !== null && $to < $hoy ? "PAST" : "CURRENT";
    }

    /**
     * Vigencias de un departamento en un anio, en orden de fecha. validTo se deriva de la siguiente.
     *
     * @param array $rows             Filas del departamento y anio.
     * @param array $blocksBySchedule scheduleDepartmentID => filas de tramos.
     * @return array lista de SCHEDULE + {validFrom, validTo, status, useGeneral}
     */
    private function horarioVersionsToJson(array $rows, array $blocksBySchedule)
    {
        usort($rows, function ($a, $b) {
            return strcmp(Rrhh_Schedule_Department_Model::dateFrom($a), Rrhh_Schedule_Department_Model::dateFrom($b));
        });
        $result = array();
        foreach ($rows as $i => $row) {
            $from     = Rrhh_Schedule_Department_Model::dateFrom($row);
            $to       = isset($rows[$i + 1]) ? date("Y-m-d", strtotime(Rrhh_Schedule_Department_Model::dateFrom($rows[$i + 1]) . " -1 day")) : (int)$row->scheduleYear . "-12-31";
            $result[] = array_merge($this->horarioScheduleToJson($row, $blocksBySchedule), array(
                "validFrom"  => $from,
                "validTo"    => $to,
                "status"     => $this->horarioVersionStatus($from, $to),
                "useGeneral" => !empty($row->isVoid)
            ));
        }
        return $result;
    }

    /**
     * Vigencias del horario de un colaborador, en orden de fecha. Sin historial devuelve una sola (ID 0) con el actual.
     *
     * @param int    $companyID
     * @param object $objEmployee
     * @return array lista de {employeeScheduleID, validFrom, validTo, isBase, status, scheduleSource, toleranceMinutes, days, weeklyHours}
     */
    private function horarioEmployeeHistory($companyID, $objEmployee)
    {
        $fechas = array();
        foreach ($this->core_web_rrhh_vigencia->historial($companyID, (int)$objEmployee->entityID)["schedules"] as $row) {
            $fechas[] = array((int)$row->employeeScheduleID, $row->validFrom);
        }
        if (empty($fechas)) {
            $fechas[] = array(0, core_web_rrhh_vigencia::BASE_DATE);
        }
        $result = array();
        foreach ($fechas as $i => $item) {
            $isBase   = $item[1] === core_web_rrhh_vigencia::BASE_DATE;
            $from     = $isBase ? null : $item[1];
            $to       = isset($fechas[$i + 1]) ? date("Y-m-d", strtotime($fechas[$i + 1][1] . " -1 day")) : null;
            $resumen  = $this->core_web_rrhh_horario->resumenColaborador($companyID, $objEmployee, (int)date("Y"), $item[1]);
            $result[] = array(
                "employeeScheduleID" => $item[0],
                "validFrom"          => $from,
                "validTo"            => $to,
                "isBase"             => $isBase,
                "status"             => $this->horarioVersionStatus($from, $to),
                "scheduleSource"     => $resumen["scheduleSource"],
                "toleranceMinutes"   => $resumen["toleranceMinutes"],
                "days"               => (object)$resumen["own"]["days"],
                "weeklyHours"        => $resumen["scheduleSource"] === 2 ? $resumen["own"]["weeklyHours"] : null
            );
        }
        return $result;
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
