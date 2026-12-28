<?php
//posme:2026-12-08
namespace App\Controllers;

/**
 * Relojes biometricos ZKTeco (protocolo ADMS / push).
 *
 * Protocolo (sin login, el reloj llama a /iclock/...): cdata, getrequest y devicecmd. Responden
 * text/plain. Los GET responden "OK" ante cualquier error para que el reloj no se bloquee; un POST
 * que no se guardo (modulo apagado, reloj no autorizado o error) responde 503 para que el reloj
 * conserve los datos y los reenvie (las marcas repetidas se ignoran al reenviar).
 * La compania es APP_COMPANY (una base de datos por compania).
 *
 * Pantalla (con sesion): index y los endpoints JSON de monitoreo y envio de empleados.
 */
class app_rrhh_iaclock extends _BaseController
{
    const ASISTENCIA_COMPONENT     = 'tb_transaction_master_rrhh_asistencia';
    const ONLINE_SECONDS           = 180;
    const SEND_EMPLOYEES_MAX       = 10000;
    const MESSAGE_GENERIC_ERROR    = 'No se pudo completar la operacion. Intente de nuevo o contacte al administrador.';

    /** @var array Sesion de sistema por sucursal (cache de la peticion). */
    private $iclockSessionCache    = array();

    /** @var array|null Datos fijos para crear asistencias (cache de la peticion). */
    private $iclockAsistenciaCache = null;

    /* =================================================================================
       PROTOCOLO ADMS
    ================================================================================= */

    /**
     * /iclock/cdata: GET entrega la configuracion; POST recibe ATTLOG, OPERLOG y BIODATA.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function cdata()
    {
        $sn     = "";
        $isPost = strtolower((string)$this->request->getMethod()) == "post";
        try {
            //Un POST no guardado se rechaza para que el reloj conserve y reenvie los datos
            if (!$this->iclockEnabled()) {
                return $isPost ? $this->iclockRetry() : $this->iclockText("OK");
            }

            $sn = trim((string)$this->request->getGet("SN"));
            if (!$this->core_web_iclock->isValidSerial($sn)) {
                return $this->iclockText("OK");
            }

            $device = $this->iclockDevice($sn);
            if (!$device || (int)$device->isAuthorized != 1) {
                return $isPost ? $this->iclockRetry() : $this->iclockText("OK");
            }

            if (!$isPost) {
                return $this->iclockText($this->core_web_iclock->buildHandshake($sn, $device, $this->iclockHandshakeOptions($device)));
            }

            $companyID = APP_COMPANY;
            $table     = strtoupper(trim((string)$this->request->getGet("table")));
            $stamp     = substr(trim((string)$this->request->getGet("Stamp")), 0, 50);
            $body      = (string)$this->request->getBody();

            if ($table == "ATTLOG") {
                $parsed = $this->core_web_iclock->parseAttlog($body);
                if (count($parsed["errors"]) > 0) {
                    log_message('error', '[iClock] SN=' . $sn . ' ATTLOG lineas descartadas=' . count($parsed["errors"]) . ': ' . implode('; ', array_slice($parsed["errors"], 0, 5)));
                }
                $saved = $this->iclockSaveAttlog($device, $parsed["rows"]);
                if ($saved["failed"] > 0) {
                    //Alguna marca no se pudo insertar: el reloj reenvia el lote (las ya guardadas se ignoran)
                    return $this->iclockRetry();
                }
                if ($stamp !== "") {
                    $this->Rrhh_Iaclock_Device_Model->updateActivity($companyID, $sn, array("attLogStamp" => $stamp));
                }
                return $this->iclockText("OK: " . (int)$parsed["validCount"]);
            }

            if ($table == "OPERLOG" || $table == "BIODATA") {
                $parsed = $this->core_web_iclock->parseOperlog($body);
                if (count($parsed["errors"]) > 0) {
                    log_message('error', '[iClock] SN=' . $sn . ' ' . $table . ' lineas descartadas=' . count($parsed["errors"]) . ': ' . implode('; ', array_slice($parsed["errors"], 0, 5)));
                }
                $this->iclockSaveOperlog($device, $parsed);
                if ($stamp !== "") {
                    $this->Rrhh_Iaclock_Device_Model->updateActivity($companyID, $sn, array("operLogStamp" => $stamp));
                }
                return $this->iclockText("OK: " . (count($parsed["users"]) + count($parsed["fingers"]) + count($parsed["oplogs"])));
            }

            return $this->iclockText("OK");
        } catch (\Throwable $ex) {
            log_message('error', '[iClock] ERROR cdata SN=' . $sn . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
            return $isPost ? $this->iclockRetry() : $this->iclockText("OK");
        }
    }

    /**
     * /iclock/getrequest: el reloj pide comandos pendientes.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function getrequest()
    {
        $sn = "";
        try {
            if (!$this->iclockEnabled()) {
                return $this->iclockText("OK");
            }

            $sn = trim((string)$this->request->getGet("SN"));
            if (!$this->core_web_iclock->isValidSerial($sn)) {
                return $this->iclockText("OK");
            }

            //iclockDevice actualiza lastActivityOn y, si viene INFO=, firmware/conteos/version de huella
            $device = $this->iclockDevice($sn);
            if (!$device || (int)$device->isAuthorized != 1) {
                return $this->iclockText("OK");
            }

            $companyID   = APP_COMPANY;
            $maxCommands = (int)$this->iclockParameter("RRHH_IACLOCK_MAX_COMMANDS", "20");
            $maxCommands = max(1, min(100, $maxCommands));
            $pending     = $this->Rrhh_Iaclock_Command_Model->get_rowByPendingBySerial($companyID, $sn, $maxCommands);
            if (!$pending) {
                return $this->iclockText("OK");
            }

            $text = $this->core_web_iclock->buildCommandList($pending);
            if ($text === "") {
                return $this->iclockText("OK");
            }

            $ids = array();
            foreach ($pending as $cmd) {
                $ids[] = (int)$cmd->commandID;
            }
            $this->Rrhh_Iaclock_Command_Model->markSent($companyID, $ids);

            return $this->iclockText($text);
        } catch (\Throwable $ex) {
            log_message('error', '[iClock] ERROR getrequest SN=' . $sn . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
            return $this->iclockText("OK");
        }
    }

    /**
     * /iclock/devicecmd: el reloj informa el resultado de los comandos (ID=..&Return=..&CMD=..).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function devicecmd()
    {
        $sn     = "";
        $isPost = strtolower((string)$this->request->getMethod()) == "post";
        try {
            if (!$this->iclockEnabled()) {
                return $isPost ? $this->iclockRetry() : $this->iclockText("OK");
            }

            $sn = trim((string)$this->request->getGet("SN"));
            if (!$this->core_web_iclock->isValidSerial($sn)) {
                return $this->iclockText("OK");
            }

            $device = $this->iclockDevice($sn);
            if (!$device) {
                return $isPost ? $this->iclockRetry() : $this->iclockText("OK");
            }

            $companyID = APP_COMPANY;
            $results   = $this->core_web_iclock->parseDeviceCmd((string)$this->request->getBody());
            foreach ($results as $result) {
                $this->Rrhh_Iaclock_Command_Model->markResult($companyID, $result["id"], $sn, $result["returnCode"], $result["raw"]);
            }

            return $this->iclockText("OK");
        } catch (\Throwable $ex) {
            log_message('error', '[iClock] ERROR devicecmd SN=' . $sn . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
            return $isPost ? $this->iclockRetry() : $this->iclockText("OK");
        }
    }

    /* =================================================================================
       PANTALLA
    ================================================================================= */

    /**
     * Pantalla de relojes: dispositivos, envio de empleados, comandos y marcas.
     *
     * @return mixed Vista del masterpage.
     */
    function index()
    {
        try {
            $dataSession = $this->iclockAuthorize(false);
            $companyID   = (int)$dataSession["user"]->companyID;

            $branches = array();
            foreach ((array)$this->Branch_Model->getByCompany($companyID) as $branch) {
                $branches[] = array("branchID" => (int)$branch->branchID, "name" => (string)$branch->name);
            }

            $dataView["company"]            = $dataSession["company"];
            $dataView["companyPageSetting"] = $dataSession["companyPageSetting"];
            $dataView["title"]              = "Relojes biometricos";
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataView["objListBranchJson"]  = json_encode($branches, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = "";
            $dataSession["head"]         = /*--inicio view*/ view('app_rrhh_iaclock/index_head', $dataView);//--finview
            $dataSession["footer"]       = "";
            $dataSession["script"]       = /*--inicio view*/ view('app_rrhh_iaclock/index_script', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_rrhh_iaclock/index_body', $dataView);//--finview

            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Throwable $ex) {
            $session = $this->session->get();
            if (empty($session["user"])) {
                return redirect()->to(base_url("core_acount/login"));
            }

            $data["session"]   = $session;
            $data["exception"] = new \Exception($this->iclockClientMessage($ex));
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url() . "/app_rrhh_iaclock/index";
            $data["urlBack"]   = base_url() . "/app_rrhh_iaclock/index";

            return view("core_template/email_error_general", $data);
        }
    }

    /**
     * Lista de relojes con estado de conexion y contadores.
     *
     * @return mixed JSON {error, message, data: [...]}
     */
    function getDevices()
    {
        try {
            $dataSession = $this->iclockAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $nowTs       = time();
            $result      = array();

            foreach ((array)$this->Rrhh_Iaclock_Device_Model->get_rowByCompany($companyID) as $row) {
                $lastTs   = $row->lastActivityOn ? strtotime($row->lastActivityOn) : false;
                $result[] = array(
                    "deviceID"        => (int)$row->deviceID,
                    "serialNumber"    => $row->serialNumber,
                    "name"            => $row->name,
                    "model"           => $row->model,
                    "branchID"        => (int)$row->branchID,
                    "branchName"      => $row->branchName,
                    "ipAddress"       => $row->ipAddress,
                    "firmwareVersion" => $row->firmwareVersion,
                    "fpVersion"       => $row->fpVersion,
                    "lastActivityOn"  => $row->lastActivityOn,
                    "isAuthorized"    => (int)$row->isAuthorized,
                    "isOnline"        => ($lastTs !== false && ($nowTs - $lastTs) <= self::ONLINE_SECONDS),
                    "userCount"       => (int)$row->userCount,
                    "fpCount"         => (int)$row->fpCount,
                    "pendingCommands" => (int)$row->pendingCommands,
                    "errorCommands"   => (int)$row->errorCommands,
                    "lastPunchOn"     => $row->lastPunchOn
                );
            }

            return $this->iclockJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->iclockJsonFail($ex);
        }
    }

    /**
     * Guarda nombre, sucursal y autorizacion de un reloj; isActive = 0 lo elimina (borrado logico).
     *
     * @return mixed JSON {error, message, data: {deviceID}}
     */
    function saveDevice()
    {
        try {
            $dataSession = $this->iclockAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->iclockReadBody();
            $deviceID    = $this->iclockToInt(isset($body["deviceID"]) ? $body["deviceID"] : 0);

            $device = $deviceID > 0 ? $this->Rrhh_Iaclock_Device_Model->get_rowByPK($companyID, $deviceID) : null;
            if (!$device) {
                throw new \Exception("El reloj no existe o fue eliminado.");
            }

            if (array_key_exists("isActive", $body) && (string)$body["isActive"] === "0") {
                $this->Rrhh_Iaclock_Device_Model->delete_app_posme($companyID, $deviceID);
                return $this->iclockJsonOk(array("deviceID" => $deviceID));
            }

            $name = trim((string)(isset($body["name"]) ? $body["name"] : ""));
            if ($name === "") {
                throw new \Exception("Ingrese el nombre del reloj.");
            }
            if (mb_strlen($name) > 250) {
                throw new \Exception("El nombre del reloj no puede superar 250 caracteres.");
            }

            $branchID = $this->iclockToInt(isset($body["branchID"]) ? $body["branchID"] : 0);
            if ($branchID < 1 || !$this->Branch_Model->get_rowByPK($companyID, $branchID)) {
                throw new \Exception("Seleccione una sucursal valida.");
            }

            $isAuthorized = isset($body["isAuthorized"]) && ($body["isAuthorized"] === true || (string)$body["isAuthorized"] === "1") ? 1 : 0;

            $this->Rrhh_Iaclock_Device_Model->update_app_posme($companyID, $deviceID, array(
                "name"         => $name,
                "branchID"     => $branchID,
                "isAuthorized" => $isAuthorized
            ));

            return $this->iclockJsonOk(array("deviceID" => $deviceID));
        } catch (\Throwable $ex) {
            return $this->iclockJsonFail($ex);
        }
    }

    /**
     * Empleados activos para enviar a un reloj (PIN = employeeID).
     *
     * @return mixed JSON {error, message, data: [...]}
     */
    function getEmployees()
    {
        try {
            $dataSession = $this->iclockAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->iclockReadBody();
            $search      = trim((string)(isset($body["search"]) ? $body["search"] : ""));
            $counts      = $this->Rrhh_Iaclock_Template_Model->countByEmployee($companyID);
            $result      = array();

            foreach ((array)$this->Employee_Model->get_rowByCompanyActiveWithName($companyID, $search, 200) as $row) {
                $employeeID = (int)$row->employeeID;
                $result[]   = array(
                    "employeeID"  => $employeeID,
                    "entityID"    => (int)$row->entityID,
                    "code"        => $row->code,
                    "name"        => $row->employeeName,
                    "pin"         => (string)$employeeID,
                    "role"        => (int)$row->biometricRole === 14 ? 14 : 0,
                    "fingerCount" => isset($counts[$employeeID]) ? $counts[$employeeID] : 0
                );
            }

            return $this->iclockJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->iclockJsonFail($ex);
        }
    }

    /**
     * Encola USERINFO (y opcionalmente FINGERTMP compatibles) de los empleados hacia un reloj.
     *
     * @return mixed JSON {error, message, data: {commandsQueued, employeesSent, employeesSkipped}}
     */
    function sendEmployees()
    {
        try {
            $dataSession = $this->iclockAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $userID      = (int)$dataSession["user"]->userID;
            $body        = $this->iclockReadBody();
            $deviceID    = $this->iclockToInt(isset($body["deviceID"]) ? $body["deviceID"] : 0);
            $mode        = (string)(isset($body["mode"]) ? $body["mode"] : "");
            $includeFp   = isset($body["includeFingerprints"]) && ($body["includeFingerprints"] === true || (string)$body["includeFingerprints"] === "1");

            $clearUsers  = isset($body["clearUsers"]) && ($body["clearUsers"] === true || (string)$body["clearUsers"] === "1");

            $device = $deviceID > 0 ? $this->Rrhh_Iaclock_Device_Model->get_rowByPK($companyID, $deviceID) : null;
            if (!$device) {
                throw new \Exception("El reloj no existe o fue eliminado.");
            }
            if ((int)$device->isAuthorized != 1) {
                throw new \Exception("El reloj no esta autorizado.");
            }
            //CLEAR DATA tambien borra las marcas del equipo: desconectado podria tener marcas sin enviar a posMe
            $lastTs = $device->lastActivityOn ? strtotime($device->lastActivityOn) : false;
            if ($clearUsers && ($lastTs === false || (time() - $lastTs) > self::ONLINE_SECONDS)) {
                throw new \Exception("El reloj esta desconectado y podria tener marcas sin enviar. Conectelo para limpiar los usuarios, o desmarque la limpieza.");
            }
            if ($mode != "all" && $mode != "selected") {
                throw new \Exception("Modo de envio invalido.");
            }

            @set_time_limit(300);

            $employees = array();
            $skipped   = array();
            if ($mode == "all") {
                foreach ((array)$this->Employee_Model->get_rowByCompanyActiveWithName($companyID, "", self::SEND_EMPLOYEES_MAX) as $row) {
                    $employees[(int)$row->employeeID] = $row;
                }
            } else {
                $ids = array();
                foreach ((array)(isset($body["employeeIDs"]) ? $body["employeeIDs"] : array()) as $id) {
                    $id = $this->iclockToInt($id);
                    if ($id > 0) {
                        $ids[$id] = $id;
                    }
                }
                if (count($ids) == 0) {
                    throw new \Exception("Seleccione al menos un empleado.");
                }
                foreach ($ids as $id) {
                    $row = $this->Employee_Model->get_rowByEmployeeIDActive($companyID, $id);
                    if (!$row) {
                        $skipped[] = array("employeeID" => $id, "name" => "", "reason" => "Empleado inactivo o inexistente");
                        continue;
                    }
                    $employees[$id] = $row;
                }
            }

            //Plantillas compatibles con la version de huella del reloj (vacia = cualquiera)
            $templates = array();
            if ($includeFp && count($employees) > 0) {
                $deviceFpVersion = trim((string)$device->fpVersion);
                foreach (array_chunk(array_keys($employees), 500) as $chunk) {
                    foreach ((array)$this->Rrhh_Iaclock_Template_Model->get_rowByEmployeeIDs($companyID, $chunk) as $tpl) {
                        if ((string)$tpl->templateType !== "FP") {
                            continue;
                        }
                        if ($deviceFpVersion !== "" && (string)$tpl->majorVersion !== $deviceFpVersion) {
                            continue;
                        }
                        $templates[(int)$tpl->employeeID][] = $tpl;
                    }
                }
            }

            $queued = 0;
            $sent   = 0;
            foreach ($employees as $employeeID => $employeeRow) {
                $employeeName = $employeeRow->employeeName;
                $pin          = (string)$employeeID;
                if (!$this->core_web_iclock->isValidPin($pin)) {
                    $skipped[] = array("employeeID" => $employeeID, "name" => $employeeName, "reason" => "PIN invalido");
                    continue;
                }
                //La limpieza va antes del primer usuario (la cola se entrega por commandID); sin usuarios validos no se limpia
                if ($clearUsers && $sent == 0) {
                    $this->iclockEnqueue($device, "CLEAR_DATA", "CLEAR DATA", null, $userID);
                    $queued++;
                }
                $this->iclockEnqueue($device, "DATA_USER", $this->core_web_iclock->buildUserInfoCmd($this->iclockUserInfo($pin, $employeeRow)), $employeeID, $userID);
                $queued++;
                if (isset($templates[$employeeID])) {
                    foreach ($templates[$employeeID] as $tpl) {
                        $text = $this->core_web_iclock->buildFingerCmd(array(
                            "pin"  => $pin,
                            "fid"  => (int)$tpl->fingerIndex,
                            "size" => (int)$tpl->templateSize,
                            "tmp"  => (string)$tpl->templateData
                        ));
                        $this->iclockEnqueue($device, "DATA_FP", $text, $employeeID, $userID);
                        $queued++;
                    }
                }
                $sent++;
            }

            return $this->iclockJsonOk(array(
                "commandsQueued"   => $queued,
                "employeesSent"    => $sent,
                "employeesSkipped" => $skipped
            ));
        } catch (\Throwable $ex) {
            return $this->iclockJsonFail($ex);
        }
    }

    /**
     * Cola de comandos para monitoreo (sin el contenido de las plantillas).
     *
     * @return mixed JSON {error, message, data: [...]}
     */
    function getCommands()
    {
        try {
            $dataSession = $this->iclockAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->iclockReadBody();
            $deviceID    = $this->iclockToInt(isset($body["deviceID"]) ? $body["deviceID"] : 0);
            $limit       = $this->iclockToInt(isset($body["limit"]) ? $body["limit"] : 0);
            $limit       = $limit < 1 ? 100 : min(500, $limit);
            $status      = isset($body["status"]) ? (string)$body["status"] : "";
            if ($status !== "" && !in_array($status, array("0", "1", "2", "3"), true)) {
                throw new \Exception("Estado de comando invalido.");
            }

            $statusText = array(0 => "Pendiente", 1 => "Enviado", 2 => "Ejecutado", 3 => "Error");
            $result     = array();
            foreach ((array)$this->Rrhh_Iaclock_Command_Model->get_rowByDevice($companyID, $deviceID, ($status === "" ? "" : (int)$status), $limit) as $row) {
                $user     = $this->iclockCommandUser($row);
                $summary  = preg_replace('/TMP=\S*/i', 'TMP=...', (string)$row->commandText);
                //La contraseña va en su propio campo; en el resumen quedaria cortada
                $summary  = preg_replace('/\tPasswd=[^\t]*/', '', $summary);
                $summary  = trim(str_replace(array("\t", "\r", "\n"), " ", $summary));
                $result[] = array(
                    "commandID"      => (int)$row->commandID,
                    "serialNumber"   => $row->serialNumber,
                    "deviceName"     => $row->deviceName,
                    "commandType"    => $row->commandType,
                    "commandSummary" => mb_substr($summary, 0, 80),
                    "userPin"        => $user["pin"],
                    "isAdmin"        => $user["isAdmin"],
                    "userPassword"   => $user["password"],
                    "status"         => (int)$row->status,
                    "statusText"     => isset($statusText[(int)$row->status]) ? $statusText[(int)$row->status] : "Desconocido",
                    "createdOn"      => $row->createdOn,
                    "sentOn"         => $row->sentOn,
                    "resultOn"       => $row->resultOn,
                    "returnCode"     => $row->returnCode === null ? null : (int)$row->returnCode,
                    "returnMessage"  => $row->returnMessage
                );
            }

            return $this->iclockJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->iclockJsonFail($ex);
        }
    }

    /**
     * Vuelve a poner un comando en pendiente para que el reloj lo reciba de nuevo.
     *
     * @return mixed JSON {error, message, data: {commandID}}
     */
    function retryCommand()
    {
        try {
            $dataSession = $this->iclockAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->iclockReadBody();
            $commandID   = $this->iclockToInt(isset($body["commandID"]) ? $body["commandID"] : 0);

            $command = $commandID > 0 ? $this->Rrhh_Iaclock_Command_Model->get_rowByPK($companyID, $commandID) : null;
            if (!$command) {
                throw new \Exception("El comando no existe.");
            }
            //Repetir la limpieza sola borraria los usuarios que se enviaron despues de ella
            if ((string)$command->commandType === "CLEAR_DATA") {
                throw new \Exception("La limpieza no se reintenta sola. Vuelva a enviar los empleados al reloj.");
            }

            $this->Rrhh_Iaclock_Command_Model->update_app_posme($companyID, $commandID, array(
                "status"        => 0,
                "returnCode"    => null,
                "returnMessage" => null,
                "sentOn"        => null,
                "resultOn"      => null
            ));

            return $this->iclockJsonOk(array("commandID" => $commandID));
        } catch (\Throwable $ex) {
            return $this->iclockJsonFail($ex);
        }
    }

    /**
     * Ultimas marcas recibidas con su estado de proceso.
     *
     * @return mixed JSON {error, message, data: [...]}
     */
    function getPunches()
    {
        try {
            $dataSession = $this->iclockAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->iclockReadBody();
            $deviceID    = $this->iclockToInt(isset($body["deviceID"]) ? $body["deviceID"] : 0);
            $dateFrom    = trim((string)(isset($body["dateFrom"]) ? $body["dateFrom"] : ""));
            $dateTo      = trim((string)(isset($body["dateTo"]) ? $body["dateTo"] : ""));
            $limit       = $this->iclockToInt(isset($body["limit"]) ? $body["limit"] : 0);
            $limit       = $limit < 1 ? 200 : min(1000, $limit);

            if ($dateFrom !== "" && !$this->iclockValidDate($dateFrom)) {
                throw new \Exception("La fecha inicial no es valida (yyyy-MM-dd).");
            }
            if ($dateTo !== "" && !$this->iclockValidDate($dateTo)) {
                throw new \Exception("La fecha final no es valida (yyyy-MM-dd).");
            }
            if ($dateFrom !== "" && $dateTo !== "" && $dateFrom > $dateTo) {
                throw new \Exception("La fecha inicial no puede ser mayor que la fecha final.");
            }

            $punchTypes    = array(
                "ENTRADA"       => "Entrada",
                "SALIDA"        => "Salida",
                "SALIDA_BREAK"  => "Salida descanso",
                "ENTRADA_BREAK" => "Entrada descanso",
                "ENTRADA_EXTRA" => "Entrada extra",
                "SALIDA_EXTRA"  => "Salida extra"
            );
            $processStatus = array(0 => "Pendiente", 1 => "Procesada", 2 => "Duplicada", 3 => "Sin empleado", 4 => "Error");
            $result        = array();

            foreach ((array)$this->Rrhh_Iaclock_Log_Model->get_rowByLast($companyID, $deviceID, $dateFrom, $dateTo, $limit) as $row) {
                $code     = $this->core_web_iclock->statusToText($row->punchStatus);
                $result[] = array(
                    "logID"               => (int)$row->logID,
                    "pin"                 => $row->pin,
                    "employeNumber"       => $row->employeNumber,
                    "employeeName"        => $row->employeeName,
                    "punchOn"             => $row->punchOn,
                    "punchStatus"         => (int)$row->punchStatus,
                    "punchType"           => isset($punchTypes[$code]) ? $punchTypes[$code] : "Estado " . (int)$row->punchStatus,
                    "verifyType"          => ($row->verifyType === null ? null : (int)$row->verifyType),
                    "deviceName"          => $row->deviceName,
                    "processStatus"       => (int)$row->processStatus,
                    "processStatusText"   => isset($processStatus[(int)$row->processStatus]) ? $processStatus[(int)$row->processStatus] : "Desconocido",
                    "processMessage"      => $row->processMessage,
                    "transactionMasterID" => $row->transactionMasterID === null ? null : (int)$row->transactionMasterID,
                    "transactionID"       => $row->transactionID === null ? null : (int)$row->transactionID,
                    "transactionNumber"   => $row->transactionNumber
                );
            }

            return $this->iclockJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->iclockJsonFail($ex);
        }
    }

    /* =================================================================================
       AUXILIARES DEL PROTOCOLO
    ================================================================================= */

    /**
     * Respuesta de texto plano 200 para el reloj.
     *
     * @param string $body Texto.
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function iclockText($body)
    {
        return $this->response->setStatusCode(200)->setContentType('text/plain')->setBody((string)$body);
    }

    /**
     * Rechazo de un POST no guardado: con 503 el reloj conserva los datos y los reintenta
     * (con "OK" los borraria de su memoria).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function iclockRetry()
    {
        return $this->response->setStatusCode(503)->setContentType('text/plain')->setBody("ERROR");
    }

    /**
     * IP del reloj. Si la peticion llega desde un reenviador de confianza (RRHH_IACLOCK_PROXY_IPS,
     * IPs separadas por coma) se toma la primera IP de X-Forwarded-For; si no, la IP de la conexion.
     *
     * @return string
     */
    private function iclockClientIP()
    {
        $remote  = trim((string)$this->request->getServer("REMOTE_ADDR"));
        $proxies = array_filter(array_map('trim', explode(",", $this->iclockParameter("RRHH_IACLOCK_PROXY_IPS", ""))));
        if ($remote !== "" && in_array($remote, $proxies, true)) {
            $parts     = explode(",", (string)$this->request->getHeaderLine("X-Forwarded-For"));
            $forwarded = trim($parts[0]);
            if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
                return substr($forwarded, 0, 50);
            }
        }
        return substr((string)$this->request->getIPAddress(), 0, 50);
    }

    /**
     * Lee un parametro de la empresa (APP_COMPANY) sin lanzar excepcion.
     *
     * @param string $name    Nombre del parametro.
     * @param string $default Valor si no existe o esta vacio.
     * @return string
     */
    private function iclockParameter($name, $default)
    {
        try {
            $objParameter = $this->core_web_parameter->getParameter($name, APP_COMPANY);
            $value        = $objParameter ? trim((string)$objParameter->value) : "";
            return $value === "" ? (string)$default : $value;
        } catch (\Throwable $ex) {
            return (string)$default;
        }
    }

    /**
     * Interruptor general RRHH_IACLOCK_ENABLED.
     *
     * @return bool
     */
    private function iclockEnabled()
    {
        return strtolower($this->iclockParameter("RRHH_IACLOCK_ENABLED", "false")) == "true";
    }

    /**
     * Opciones del handshake: demoras y zona horaria (la del reloj o RRHH_IACLOCK_TIMEZONE).
     *
     * @param object $device Dispositivo.
     * @return array
     */
    private function iclockHandshakeOptions($device)
    {
        $timeZone = trim((string)$device->timeZone);
        return array(
            "errorDelay" => (int)$this->iclockParameter("RRHH_IACLOCK_ERROR_DELAY", "30"),
            "delay"      => (int)$this->iclockParameter("RRHH_IACLOCK_DELAY", "10"),
            "timeZone"   => $timeZone !== "" ? $timeZone : $this->iclockParameter("RRHH_IACLOCK_TIMEZONE", "-6")
        );
    }

    /**
     * Busca el reloj por serie (lo autorregistra sin autorizar si RRHH_IACLOCK_AUTO_REGISTER = true)
     * y actualiza su actividad: lastActivityOn, ipAddress, pushver e INFO.
     *
     * @param string $sn Serie validada.
     * @return object|null Dispositivo con los datos actualizados.
     */
    private function iclockDevice($sn)
    {
        $companyID = APP_COMPANY;
        $now       = helper_getDateTime();
        $ip        = $this->iclockClientIP();
        $device    = $this->Rrhh_Iaclock_Device_Model->get_rowBySerial($companyID, $sn);

        if (!$device) {
            if (strtolower($this->iclockParameter("RRHH_IACLOCK_AUTO_REGISTER", "true")) != "true") {
                return null;
            }
            $deviceID = $this->Rrhh_Iaclock_Device_Model->insert_app_posme(array(
                "companyID"      => $companyID,
                "branchID"       => APP_BRANCH,
                "serialNumber"   => $sn,
                "name"           => "Reloj " . $sn,
                "isAuthorized"   => 0,
                "lastActivityOn" => $now,
                "ipAddress"      => $ip,
                "createdOn"      => $now,
                "createdBy"      => APP_USERADMIN,
                "createdIn"      => $ip,
                "createdAt"      => APP_BRANCH,
                "isActive"       => 1
            ));
            log_message('error', '[iClock] Reloj nuevo registrado sin autorizar: SN=' . $sn . ' IP=' . $ip);
            $device = $this->Rrhh_Iaclock_Device_Model->get_rowByPK($companyID, $deviceID);
            if (!$device) {
                return null;
            }
        }

        $update = array("lastActivityOn" => $now, "ipAddress" => $ip);

        $pushver = trim((string)$this->request->getGet("pushver"));
        if ($pushver !== "") {
            $update["pushVersion"] = $this->core_web_iclock->sanitize($pushver, 50);
        }

        $info = trim((string)$this->request->getGet("INFO"));
        if ($info !== "") {
            $parsed               = $this->core_web_iclock->parseInfo($info);
            $update["deviceInfo"] = $this->core_web_iclock->sanitize($info, 1000);
            foreach (array("firmwareVersion", "fpVersion", "faceVersion") as $key) {
                if ($parsed[$key] !== "") {
                    $update[$key] = $parsed[$key];
                }
            }
            foreach (array("userCount", "fpCount", "attLogCount", "faceCount") as $key) {
                if ($parsed[$key] !== null) {
                    $update[$key] = $parsed[$key];
                }
            }
        }

        $this->Rrhh_Iaclock_Device_Model->updateActivity($companyID, $sn, $update);
        foreach ($update as $key => $value) {
            $device->$key = $value;
        }
        return $device;
    }

    /**
     * Sesion de sistema con la que se crean las asistencias: usuario RRHH_IACLOCK_USER_ID
     * (o APP_USERADMIN) y rol RRHH_IACLOCK_ROLE_ID (o el de su membresia).
     * El usuario se presenta con la sucursal del reloj para la auditoria (createdAt).
     *
     * @param int $companyID Compania.
     * @param int $branchID  Sucursal del reloj.
     * @return array ['user' => object, 'role' => object, 'roleID' => int, 'userBranchID' => int]
     * @throws \Exception Si no existe el usuario o el rol.
     */
    private function iclockSystemSession($companyID, $branchID)
    {
        $key = (int)$companyID . "|" . (int)$branchID;
        if (isset($this->iclockSessionCache[$key])) {
            return $this->iclockSessionCache[$key];
        }

        $userID = (int)$this->iclockParameter("RRHH_IACLOCK_USER_ID", (string)APP_USERADMIN);
        $user   = $userID > 0 ? $this->User_Model->get_rowByUserID($userID) : null;
        if (!$user || (int)$user->companyID != (int)$companyID) {
            $user = $this->User_Model->get_rowByUserID(APP_USERADMIN);
        }
        if (!$user) {
            throw new \Exception("No existe el usuario de sistema de los relojes (RRHH_IACLOCK_USER_ID).");
        }

        $userBranchID = (int)$user->branchID;
        $roleID       = (int)$this->iclockParameter("RRHH_IACLOCK_ROLE_ID", "0");
        if ($roleID < 1) {
            $membership = $this->Membership_Model->get_rowByCompanyIDBranchIDUserID($companyID, $userBranchID, $user->userID);
            $roleID     = $membership ? (int)$membership->roleID : 0;
        }
        $role = $roleID > 0 ? $this->Role_Model->get_rowByPK($companyID, $userBranchID, $roleID) : null;
        if (!$role) {
            throw new \Exception("No existe el rol de sistema de los relojes (RRHH_IACLOCK_ROLE_ID).");
        }

        $sessionUser           = clone $user;
        $sessionUser->branchID = (int)$branchID;

        $this->iclockSessionCache[$key] = array(
            "user"         => $sessionUser,
            "role"         => $role,
            "roleID"       => $roleID,
            "userBranchID" => $userBranchID
        );
        return $this->iclockSessionCache[$key];
    }

    /**
     * Datos fijos de la asistencia (componente, transaccion, causal, monedas, estado, prioridad).
     *
     * @param int   $companyID Compania.
     * @param array $session   Sesion de sistema.
     * @return array
     * @throws \Exception Si falta configuracion.
     */
    private function iclockAsistenciaContext($companyID, $session)
    {
        if ($this->iclockAsistenciaCache !== null) {
            return $this->iclockAsistenciaCache;
        }

        $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName(self::ASISTENCIA_COMPONENT);
        if (!$objComponent) {
            throw new \Exception("EL COMPONENTE '" . self::ASISTENCIA_COMPONENT . "' NO EXISTE...");
        }

        $transactionID = $this->core_web_transaction->getTransactionID($companyID, self::ASISTENCIA_COMPONENT, 0);
        $currencyID    = $this->core_web_currency->getCurrencyDefault($companyID)->currencyID;
        $currencyID2   = $this->core_web_currency->getCurrencyExternal($companyID)->currencyID;

        //Estado: el configurado o el primer estado inicial del workflow visible para el rol de sistema
        $statusID = $this->iclockParameter("RRHH_IACLOCK_STATUS_ID", "");
        if ($statusID === "") {
            $stages = $this->core_web_workflow->getWorkflowInitStage(self::ASISTENCIA_COMPONENT, "statusID", $companyID, $session["userBranchID"], $session["roleID"]);
            if (!$stages) {
                throw new \Exception("No hay estado inicial del workflow de asistencia para el rol de sistema (RRHH_IACLOCK_STATUS_ID / RRHH_IACLOCK_ROLE_ID).");
            }
            $statusID = $stages[0]->workflowStageID;
        }

        $priorities = $this->core_web_catalog->getCatalogAllItem(self::ASISTENCIA_COMPONENT, "priorityID", $companyID);

        $this->iclockAsistenciaCache = array(
            "componentID"         => $objComponent->componentID,
            "transactionID"       => $transactionID,
            "transactionCausalID" => $this->core_web_transaction->getDefaultCausalID($companyID, $transactionID),
            "currencyID"          => $currencyID,
            "currencyID2"         => $currencyID2,
            "exchangeRate"        => $this->core_web_currency->getRatio($companyID, date("Y-m-d"), 1, $currencyID2, $currencyID),
            "statusID"            => (int)$statusID,
            "priorityID"          => $priorities ? $priorities[0]->catalogItemID : null
        );
        return $this->iclockAsistenciaCache;
    }

    /**
     * Guarda las marcas del lote. Cada marca nueva se resuelve contra el empleado (PIN = employeeID),
     * la ventana anti doble marca y, si RRHH_IACLOCK_CREATE_ASISTENCIA = true, crea la asistencia.
     * Una marca ya existente (reenvio del reloj) no se vuelve a procesar. Nunca lanza excepcion.
     *
     * @param object $device Dispositivo autorizado.
     * @param array  $rows   Filas de parseAttlog.
     * @return array ['inserted' => n, 'existing' => n, 'failed' => n] failed = marcas que no se pudieron insertar.
     */
    private function iclockSaveAttlog($device, $rows)
    {
        $companyID = APP_COMPANY;
        $result    = array("inserted" => 0, "existing" => 0, "failed" => 0);
        if (count($rows) == 0) {
            return $result;
        }

        @set_time_limit(max(60, count($rows) * 2));

        $seconds          = max(0, (int)$this->iclockParameter("RRHH_IACLOCK_DUPLICATE_SECONDS", "60"));
        $createAsistencia = strtolower($this->iclockParameter("RRHH_IACLOCK_CREATE_ASISTENCIA", "true")) == "true";
        $futureMinutes    = max(0, (int)$this->iclockParameter("RRHH_IACLOCK_FUTURE_MINUTES", "10"));

        foreach ($rows as $row) {
            $logID = 0;
            try {
                $insert = $this->Rrhh_Iaclock_Log_Model->insertIgnore_app_posme(array(
                    "companyID"     => $companyID,
                    "branchID"      => (int)$device->branchID,
                    "deviceID"      => (int)$device->deviceID,
                    "serialNumber"  => $device->serialNumber,
                    "pin"           => $row["pin"],
                    "punchOn"       => $row["punchOn"],
                    "punchStatus"   => (int)$row["status"],
                    "verifyType"    => (int)$row["verify"],
                    "workCode"      => $row["workCode"],
                    "rawLine"       => $row["raw"],
                    "processStatus" => 0,
                    "createdOn"     => helper_getDateTime(),
                    "isActive"      => 1
                ));
                if ((int)$insert["affected"] == 0) {
                    $result["existing"]++;
                    continue;
                }
                $result["inserted"]++;
                $logID = (int)$insert["logID"];
                $this->iclockProcessPunch($device, $logID, $row, $seconds, $createAsistencia, $futureMinutes);
            } catch (\Throwable $ex) {
                log_message('error', '[iClock] ERROR marca SN=' . $device->serialNumber . ' PIN=' . $row["pin"] . ' ' . $row["punchOn"] . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
                if ($logID > 0) {
                    //La marca quedo guardada: se marca en Error y no se pide reenvio
                    $this->iclockUpdateLog($logID, array(), 4, $ex->getMessage());
                } else {
                    //La marca no se guardo: cdata pedira al reloj que reenvie el lote
                    $result["failed"]++;
                }
            }
        }
        return $result;
    }

    /**
     * Procesa una marca recien insertada y deja su processStatus final (1, 2, 3 o 4).
     *
     * @param object $device           Dispositivo.
     * @param int    $logID            Marca.
     * @param array  $row              Fila de parseAttlog.
     * @param int    $seconds          Ventana anti doble marca.
     * @param bool   $createAsistencia Crear la transaccion de asistencia.
     * @param int    $futureMinutes    Minutos tolerados hacia el futuro (RRHH_IACLOCK_FUTURE_MINUTES).
     * @return void
     */
    private function iclockProcessPunch($device, $logID, $row, $seconds, $createAsistencia, $futureMinutes = 10)
    {
        $companyID = APP_COMPANY;

        //Reloj sin hora (año < 2010, p. ej. tras perder la pila) o adelantado: la marca queda en Error sin crear asistencia
        if ($this->core_web_iclock->isSuspiciousDate($row["punchOn"], helper_getDateTime(), $futureMinutes)) {
            $this->iclockUpdateLog($logID, array(), 4, "Fecha de la marca no valida (anterior a 2010 o adelantada mas de " . (int)$futureMinutes . " minutos); revise la hora del reloj");
            return;
        }

        $employee  = $this->Employee_Model->get_rowByEmployeeIDActive($companyID, (int)$row["pin"]);
        if (!$employee) {
            $this->iclockUpdateLog($logID, array(), 3, "No existe un empleado activo con employeeID = " . $row["pin"]);
            return;
        }

        $base = array("employeeID" => (int)$employee->employeeID, "entityID" => (int)$employee->entityID);

        if ($seconds > 0) {
            $previous = $this->Rrhh_Iaclock_Log_Model->get_rowByLastPunch($companyID, $row["pin"], $row["punchOn"], $seconds);
            //Solo es duplicada si la ultima marca procesada es del mismo tipo; una entrada seguida de su salida se procesa
            if ($previous && (int)$previous->punchStatus === (int)$row["status"]) {
                $this->iclockUpdateLog($logID, $base, 2, "Marca repetida dentro de " . $seconds . " segundos (logID " . (int)$previous->logID . ")");
                return;
            }
        }

        if (!$createAsistencia) {
            $this->iclockUpdateLog($logID, $base, 1, "Procesada sin crear asistencia (RRHH_IACLOCK_CREATE_ASISTENCIA)");
            return;
        }

        try {
            if ($this->core_web_accounting->cycleIsCloseByDate($companyID, $row["punchOn"])) {
                $this->iclockUpdateLog($logID, $base, 4, "El ciclo contable de la fecha esta cerrado");
                return;
            }
            $session = $this->iclockSystemSession($companyID, (int)$device->branchID);
            $context = $this->iclockAsistenciaContext($companyID, $session);
        } catch (\Throwable $ex) {
            $this->iclockUpdateLog($logID, $base, 4, $ex->getMessage());
            return;
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $transactionMasterID = $this->iclockCreateAsistencia($device, $employee, $row, $logID, $session, $context);
            $base["transactionMasterID"] = $transactionMasterID;
            $this->iclockUpdateLog($logID, $base, 1, "Asistencia creada");
            if ($db->transStatus() === false) {
                throw new \Exception("No se pudo guardar la asistencia.");
            }
            $db->transCommit();
        } catch (\Throwable $ex) {
            $db->transRollback();
            unset($base["transactionMasterID"]);
            $this->iclockUpdateLog($logID, $base, 4, $ex->getMessage());
        }
    }

    /**
     * Crea la transaccion de asistencia de una marca (misma estructura que app_rrhh_asistencia::insertElement,
     * sin sesion de navegador, redirect, carpeta de archivos ni licencia).
     *
     * @param object $device   Dispositivo.
     * @param object $employee Empleado (employeeID, entityID).
     * @param array  $row      Marca (punchOn, status, verify, workCode).
     * @param int    $logID    Marca en tb_rrhh_iaclock_log.
     * @param array  $session  Sesion de sistema.
     * @param array  $context  Datos de iclockAsistenciaContext.
     * @return int transactionMasterID
     */
    private function iclockCreateAsistencia($device, $employee, $row, $logID, $session, $context)
    {
        $companyID = APP_COMPANY;
        $branchID  = (int)$device->branchID;

        $objTM["companyID"]           = $companyID;
        $objTM["transactionID"]       = $context["transactionID"];
        $objTM["branchID"]            = $branchID;
        $objTM["transactionNumber"]   = $this->core_web_counter->goNextNumber($companyID, $branchID, self::ASISTENCIA_COMPONENT, 0);
        $objTM["transactionCausalID"] = $context["transactionCausalID"];
        $objTM["entityID"]            = (int)$employee->entityID;
        $objTM["transactionOn"]       = $row["punchOn"];
        $objTM["statusIDChangeOn"]    = helper_getDateTime();
        $objTM["componentID"]         = $context["componentID"];
        $objTM["note"]                = "verify=" . (int)$row["verify"] . " workcode=" . $row["workCode"];
        $objTM["sign"]                = 0;
        $objTM["currencyID"]          = $context["currencyID"];
        $objTM["currencyID2"]         = $context["currencyID2"];
        $objTM["exchangeRate"]        = $context["exchangeRate"];
        $objTM["reference1"]          = "IACLOCK";
        $objTM["reference2"]          = $this->core_web_iclock->statusToText($row["status"]);
        $objTM["reference3"]          = $device->serialNumber;
        $objTM["reference4"]          = (string)$logID;
        $objTM["statusID"]            = $context["statusID"];
        $objTM["priorityID"]          = $context["priorityID"];
        $objTM["amount"]              = 0;
        $objTM["isApplied"]           = 0;
        $objTM["journalEntryID"]      = 0;
        $objTM["classID"]             = null;
        $objTM["areaID"]              = null;
        $objTM["sourceWarehouseID"]   = null;
        $objTM["targetWarehouseID"]   = null;
        $objTM["isActive"]            = 1;
        $this->core_web_auditoria->setAuditCreated($objTM, $session, $this->request);

        $transactionMasterID = (int)$this->Transaction_Master_Model->insert_app_posme($objTM);
        if ($transactionMasterID < 1) {
            throw new \Exception("No se pudo crear la transaccion de asistencia.");
        }
        return $transactionMasterID;
    }

    /**
     * Actualiza el estado de proceso de una marca.
     *
     * @param int    $logID   Marca.
     * @param array  $data    Columnas adicionales (employeeID, entityID, transactionMasterID).
     * @param int    $status  processStatus.
     * @param string $message processMessage.
     * @return void
     */
    private function iclockUpdateLog($logID, $data, $status, $message)
    {
        $data["processStatus"]  = (int)$status;
        $data["processMessage"] = mb_substr((string)$message, 0, 500);
        $data["processedOn"]    = helper_getDateTime();
        $this->Rrhh_Iaclock_Log_Model->update_app_posme(APP_COMPANY, $logID, $data);
    }

    /**
     * Procesa OPERLOG/BIODATA: los usuarios solo se registran en el log; las huellas de empleados
     * activos se guardan y, si cambiaron y RRHH_IACLOCK_REPLICATE_FP = true, se replican a los
     * demas relojes autorizados con la misma version de huella (o sin version).
     *
     * @param object $device Dispositivo origen.
     * @param array  $parsed Resultado de parseOperlog.
     * @return void
     */
    private function iclockSaveOperlog($device, $parsed)
    {
        $companyID = APP_COMPANY;

        if (count($parsed["users"]) > 0) {
            log_message('info', '[iClock] SN=' . $device->serialNumber . ' usuarios recibidos=' . count($parsed["users"]) . ' (no se crean empleados)');
        }
        if (count($parsed["fingers"]) == 0) {
            return;
        }

        @set_time_limit(max(60, count($parsed["fingers"]) * 2));

        $replicate = strtolower($this->iclockParameter("RRHH_IACLOCK_REPLICATE_FP", "true")) == "true";
        $userID    = (int)$this->iclockParameter("RRHH_IACLOCK_USER_ID", (string)APP_USERADMIN);
        $targets   = null;
        $userSent  = array();

        foreach ($parsed["fingers"] as $fp) {
            try {
                $employee = $this->Employee_Model->get_rowByEmployeeIDActive($companyID, (int)$fp["pin"]);
                if (!$employee) {
                    log_message('error', '[iClock] SN=' . $device->serialNumber . ' huella ignorada: PIN=' . $fp["pin"] . ' no es un empleado activo');
                    continue;
                }

                $majorVersion = $fp["majorVersion"] !== "" ? $fp["majorVersion"] : trim((string)$device->fpVersion);
                $majorVersion = $majorVersion !== "" ? $majorVersion : "10";

                $upsert = $this->Rrhh_Iaclock_Template_Model->upsert_app_posme(array(
                    "companyID"          => $companyID,
                    "employeeID"         => (int)$employee->employeeID,
                    "pin"                => $fp["pin"],
                    "templateType"       => "FP",
                    "fingerIndex"        => (int)$fp["fid"],
                    "majorVersion"       => $majorVersion,
                    "templateSize"       => (int)$fp["size"],
                    "templateData"       => $fp["tmp"],
                    "sourceDeviceID"     => (int)$device->deviceID,
                    "sourceSerialNumber" => $device->serialNumber,
                    "createdBy"          => $userID
                ));

                if (!$upsert["changed"] || !$replicate) {
                    continue;
                }

                if ($targets === null) {
                    $targets = (array)$this->Rrhh_Iaclock_Device_Model->get_rowByCompanyAuthorized($companyID);
                }
                foreach ($targets as $target) {
                    if ((int)$target->deviceID == (int)$device->deviceID) {
                        continue;
                    }
                    $targetVersion = trim((string)$target->fpVersion);
                    if ($targetVersion !== "" && $targetVersion !== $majorVersion) {
                        continue;
                    }
                    //El usuario se envia una sola vez por reloj destino en el lote
                    $userKey = (int)$target->deviceID . "|" . (int)$employee->employeeID;
                    if (!isset($userSent[$userKey])) {
                        $this->iclockEnqueue($target, "DATA_USER", $this->core_web_iclock->buildUserInfoCmd($this->iclockUserInfo($fp["pin"], $employee)), (int)$employee->employeeID, $userID);
                        $userSent[$userKey] = true;
                    }
                    $this->iclockEnqueue($target, "DATA_FP", $this->core_web_iclock->buildFingerCmd($fp), (int)$employee->employeeID, $userID);
                }
            } catch (\Throwable $ex) {
                log_message('error', '[iClock] ERROR huella SN=' . $device->serialNumber . ' PIN=' . $fp["pin"] . ' FID=' . $fp["fid"] . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
            }
        }
    }

    /**
     * Datos del usuario para USERINFO: nombre, rol (0 normal / 14 administrador) y contraseña del reloj
     * tomados de la ficha del colaborador (tb_employee.biometricRole y biometricPassword).
     *
     * @param string $pin      PIN del reloj (employeeID).
     * @param object $employee Fila del empleado (employeeName, biometricRole, biometricPassword).
     * @return array pin, name, pri y password.
     */
    private function iclockUserInfo($pin, $employee)
    {
        return array(
            "pin"      => (string)$pin,
            "name"     => (string)$employee->employeeName,
            "pri"      => isset($employee->biometricRole) && (int)$employee->biometricRole === 14 ? 14 : 0,
            "password" => isset($employee->biometricPassword) ? (string)$employee->biometricPassword : ""
        );
    }

    /**
     * Usuario del reloj contenido en un comando DATA_USER, tal como se envio al equipo.
     * La contraseña solo se devuelve para administradores.
     *
     * @param object $command Fila de tb_rrhh_iaclock_command (commandType, commandText).
     * @return array pin, isAdmin y password (vacios si el comando no es de usuario).
     */
    private function iclockCommandUser($command)
    {
        $result = array("pin" => "", "isAdmin" => false, "password" => "");
        if ((string)$command->commandType !== "DATA_USER") {
            return $result;
        }

        $text = (string)$command->commandText;
        if (preg_match('/\bPIN=([^\t]*)/', $text, $match)) {
            $result["pin"] = trim($match[1]);
        }
        $result["isAdmin"] = (bool)preg_match('/\tPri=14(?:\t|$)/', $text);
        if ($result["isAdmin"] && preg_match('/\tPasswd=([^\t]*)/', $text, $match)) {
            $result["password"] = trim($match[1]);
        }
        return $result;
    }

    /**
     * Encola un comando para un reloj.
     *
     * @param object   $device     Dispositivo destino.
     * @param string   $type       commandType (DATA_USER, DATA_FP...).
     * @param string   $text       Texto del comando sin el prefijo C:id:.
     * @param int|null $employeeID Empleado relacionado.
     * @param int      $userID     Usuario que lo crea.
     * @return int commandID
     */
    private function iclockEnqueue($device, $type, $text, $employeeID, $userID)
    {
        return (int)$this->Rrhh_Iaclock_Command_Model->insert_app_posme(array(
            "companyID"    => APP_COMPANY,
            "deviceID"     => (int)$device->deviceID,
            "serialNumber" => $device->serialNumber,
            "commandType"  => $type,
            "commandText"  => $text,
            "employeeID"   => $employeeID ? (int)$employeeID : null,
            "status"       => 0,
            "createdOn"    => helper_getDateTime(),
            "createdBy"    => (int)$userID,
            "isActive"     => 1
        ));
    }

    /* =================================================================================
       AUXILIARES DE LA PANTALLA
    ================================================================================= */

    /**
     * Autenticacion y permiso de la pantalla (accion "index").
     *
     * @param bool $closeSession true cierra la sesion para no bloquear otras peticiones (JSON).
     * @return array Sesion.
     * @throws \Exception Si no tiene acceso.
     */
    private function iclockAuthorize($closeSession = true)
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
    private function iclockReadBody()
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
    private function iclockToInt($value)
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
     * Fecha valida yyyy-MM-dd.
     *
     * @param string $value
     * @return bool
     */
    private function iclockValidDate($value)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$value, $m)) {
            return false;
        }
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
    }

    /**
     * Mensaje seguro para el usuario: solo los \Exception simples; el resto se registra en el log.
     *
     * @param \Throwable $ex
     * @return string
     */
    private function iclockClientMessage(\Throwable $ex)
    {
        if (get_class($ex) === 'Exception') {
            return $ex->getMessage();
        }
        log_message('error', 'app_rrhh_iaclock: ' . get_class($ex) . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
        return self::MESSAGE_GENERIC_ERROR;
    }

    /**
     * Respuesta JSON correcta.
     *
     * @param mixed $data
     * @return mixed
     */
    private function iclockJsonOk($data)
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
    private function iclockJsonFail(\Throwable $ex)
    {
        return $this->response->setJSON(array(
            "error"   => true,
            "message" => $this->iclockClientMessage($ex),
            "data"    => null
        ));
    }
}
