<?php
//posme:2026-12-18
namespace App\Controllers;

/**
 * Horas trabajadas por colaborador: cruza las marcas de asistencia (tb_transaction_master
 * del componente tb_transaction_master_rrhh_asistencia) con el horario del colaborador
 * (tb_employee.schedule*) y calcula horas trabajadas, perdidas, extra y montos.
 *
 * Pantalla (index) y endpoints JSON getEmployees y getHoras. Todo filtra por la compania de la sesion.
 * La lectura de datos y el calculo por colaborador estan en core_web_rrhh_horas_datos.
 */
class app_rrhh_horas extends _BaseController
{
    const ASISTENCIA_COMPONENT  = 'tb_transaction_master_rrhh_asistencia';
    const MAX_RANGE_DAYS        = 93;
    const EMPLOYEES_LIMIT       = 200;
    const EMPLOYEES_ALL_LIMIT   = 300;
    const MESSAGE_GENERIC_ERROR = 'No se pudo completar la operacion. Intente de nuevo o contacte al administrador.';

    /**
     * Pantalla de horas trabajadas.
     *
     * @return mixed Vista del masterpage.
     */
    function index()
    {
        try {
            $dataSession = $this->horasAuthorize(false);

            if (APP_NEED_AUTHENTICATION == true) {
                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "index", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE) {
                    throw new \Exception(NOT_ACCESS_FUNCTION);
                }
            }

            date_default_timezone_set(APP_TIMEZONE);
            $dataView["company"]            = $dataSession["company"];
            $dataView["companyPageSetting"] = isset($dataSession["companyPageSetting"]) ? $dataSession["companyPageSetting"] : null;
            $dataView["title"]              = "Horas trabajadas";
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataView["dateStart"]          = date("Y-m-01");
            $dataView["dateEnd"]            = date("Y-m-d");
            $dataView["maxRangeDays"]       = self::MAX_RANGE_DAYS;

            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = "";
            $dataSession["head"]         = /*--inicio view*/ view('app_rrhh_horas/index_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_rrhh_horas/index_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_rrhh_horas/index_script', $dataView);//--finview
            $dataSession["footer"]       = /*--inicio view*/ view('app_rrhh_horas/index_footer', $dataView);//--finview

            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Throwable $ex) {
            $session = $this->session->get();
            if (empty($session["user"])) {
                return redirect()->to(base_url("core_acount/login"));
            }

            $data["session"]   = $session;
            $data["exception"] = new \Exception($this->horasClientMessage($ex));
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url() . "/app_rrhh_horas/index";
            $data["urlBack"]   = base_url() . "/app_rrhh_horas/index";

            return view("core_template/email_error_general", $data);
        }
    }

    /**
     * Colaboradores activos para el buscador.
     * Body JSON: {search}.
     *
     * @return mixed JSON {error, message, data: [{employeeID, entityID, code, name}]}
     */
    function getEmployees()
    {
        try {
            $dataSession = $this->horasAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horasReadBody();
            $search      = isset($body["search"]) ? mb_substr(trim((string)$body["search"]), 0, 100) : "";

            $result = array();
            foreach ((array)$this->Employee_Model->get_rowByCompanyActiveWithName($companyID, $search, self::EMPLOYEES_LIMIT, true) as $row) {
                $result[] = array(
                    "employeeID" => (int)$row->employeeID,
                    "entityID"   => (int)$row->entityID,
                    "code"       => (string)$row->code,
                    "name"       => (string)$row->employeeName
                );
            }

            return $this->horasJsonOk($result);
        } catch (\Throwable $ex) {
            return $this->horasJsonFail($ex);
        }
    }

    /**
     * Horas trabajadas de un colaborador en un rango de fechas.
     * Body JSON: {employeeID, startOn 'Y-m-d', endOn 'Y-m-d'}.
     *
     * @return mixed JSON {error, message, data: {employee, summary, days}}
     */
    function getHoras()
    {
        try {
            $dataSession = $this->horasAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horasReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $employeeID = $this->horasToInt(isset($body["employeeID"]) ? $body["employeeID"] : 0);
            $startOn    = isset($body["startOn"]) ? trim((string)$body["startOn"]) : "";
            $endOn      = isset($body["endOn"]) ? trim((string)$body["endOn"]) : "";

            //Validaciones
            if ($employeeID <= 0) {
                throw new \Exception("Seleccione un colaborador.");
            }
            $this->horasValidarRango($startOn, $endOn);

            //Colaborador (por employeeID y luego el detalle con horario y costo por hora)
            $objEmployeeBase = $this->Employee_Model->get_rowByEmployeeIDActive($companyID, $employeeID);
            if (!$objEmployeeBase) {
                throw new \Exception("El colaborador no existe o esta inactivo.");
            }

            $resultado = $this->core_web_rrhh_horas_datos->calcularColaborador($companyID, $this->core_web_rrhh_horas_datos->componentIDAsistencia($companyID), $employeeID, (int)$objEmployeeBase->entityID, $startOn, $endOn);
            if ($resultado === null) {
                throw new \Exception("El colaborador no existe o esta inactivo.");
            }

            return $this->horasJsonOk($resultado);
        } catch (\Throwable $ex) {
            return $this->horasJsonFail($ex);
        }
    }

    /**
     * Horas trabajadas de TODOS los colaboradores activos en un rango de fechas.
     * Body JSON: {startOn 'Y-m-d', endOn 'Y-m-d'}.
     *
     * @return mixed JSON {error, message, data: {employees: [{employee, summary, days}], truncated}}
     */
    function getHorasTodos()
    {
        try {
            $dataSession = $this->horasAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->horasReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $startOn = isset($body["startOn"]) ? trim((string)$body["startOn"]) : "";
            $endOn   = isset($body["endOn"]) ? trim((string)$body["endOn"]) : "";
            $this->horasValidarRango($startOn, $endOn);

            $componentID = $this->core_web_rrhh_horas_datos->componentIDAsistencia($companyID);
            $lista       = (array)$this->Employee_Model->get_rowByCompanyActiveWithName($companyID, "", self::EMPLOYEES_ALL_LIMIT + 1, true);
            //Se pide uno de mas para avisar si la lista quedo cortada por el limite
            $truncated   = count($lista) > self::EMPLOYEES_ALL_LIMIT;
            $lista       = array_slice($lista, 0, self::EMPLOYEES_ALL_LIMIT);

            //Vigencias de todos en pocas consultas (no una por colaborador)
            $this->core_web_rrhh_horas_datos->precargarVigencias($companyID, array_map(function ($row) {
                return (int)$row->entityID;
            }, $lista));

            $result = array();
            foreach ($lista as $row) {
                $item = $this->core_web_rrhh_horas_datos->calcularColaborador($companyID, $componentID, (int)$row->employeeID, (int)$row->entityID, $startOn, $endOn);
                if ($item !== null) {
                    $result[] = $item;
                }
            }

            return $this->horasJsonOk(array(
                "employees" => $result,
                "truncated" => $truncated
            ));
        } catch (\Throwable $ex) {
            return $this->horasJsonFail($ex);
        }
    }

    /* =================================================================================
       AUXILIARES
    ================================================================================= */

    /**
     * Valida fechas yyyy-MM-dd, orden y rango maximo.
     *
     * @param string $startOn
     * @param string $endOn
     * @return void
     * @throws \Exception Si el rango no es valido.
     */
    private function horasValidarRango($startOn, $endOn)
    {
        if (!$this->horasValidDate($startOn) || !$this->horasValidDate($endOn)) {
            throw new \Exception("Las fechas deben tener el formato yyyy-MM-dd.");
        }
        if ($startOn > $endOn) {
            throw new \Exception("La fecha inicial no puede ser mayor que la fecha final.");
        }
        $rangeDays = (int)(new \DateTime($startOn))->diff(new \DateTime($endOn))->days + 1;
        if ($rangeDays > self::MAX_RANGE_DAYS) {
            throw new \Exception("El rango no puede ser mayor a " . self::MAX_RANGE_DAYS . " dias.");
        }
    }

    /**
     * Autenticacion y permiso de la pantalla (accion "index").
     *
     * @param bool $closeSession true cierra la sesion para no bloquear otras peticiones (JSON).
     * @return array Sesion.
     * @throws \Exception Si no tiene acceso.
     */
    private function horasAuthorize($closeSession = true)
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
    private function horasReadBody()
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
    private function horasToInt($value)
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
    private function horasValidDate($value)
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
    private function horasClientMessage(\Throwable $ex)
    {
        if (get_class($ex) === 'Exception') {
            return $ex->getMessage();
        }
        log_message('error', 'app_rrhh_horas: ' . get_class($ex) . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
        return self::MESSAGE_GENERIC_ERROR;
    }

    /**
     * Respuesta JSON correcta.
     *
     * @param mixed $data
     * @return mixed
     */
    private function horasJsonOk($data)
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
    private function horasJsonFail(\Throwable $ex)
    {
        return $this->response->setJSON(array(
            "error"   => true,
            "message" => $this->horasClientMessage($ex),
            "data"    => null
        ));
    }
}
