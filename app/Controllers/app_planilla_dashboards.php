<?php
//posme:2026-12-18
namespace App\Controllers;

use App\Libraries\core_web_rrhh_dashboard;

/**
 * Inicio (dashboard) de Planilla: indicadores del mes de asistencia, tardanzas, salidas tempranas,
 * horas extra, horas trabajadas y permisos de los colaboradores activos.
 *
 * El calculo por colaborador es el mismo de app_rrhh_horas (core_web_rrhh_horas_datos) y el resumen
 * del mes lo arma core_web_rrhh_dashboard. Sin montos. Todo filtra por la compania de la sesion.
 */
class app_planilla_dashboards extends _BaseController
{
    const EMPLOYEES_ALL_LIMIT   = 300;
    const MESSAGE_GENERIC_ERROR = 'No se pudo completar la operacion. Intente de nuevo o contacte al administrador.';

    /**
     * Pantalla de Inicio de Planilla.
     *
     * @return mixed Vista del masterpage.
     */
    function index()
    {
        try {
            $dataSession = $this->dashboardAuthorize(false);

            if (APP_NEED_AUTHENTICATION == true) {
                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "index", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE) {
                    throw new \Exception(NOT_ACCESS_FUNCTION);
                }
            }

            date_default_timezone_set(APP_TIMEZONE);
            $dataView["company"]            = $dataSession["company"];
            $dataView["companyPageSetting"] = isset($dataSession["companyPageSetting"]) ? $dataSession["companyPageSetting"] : null;
            $dataView["title"]              = "Inicio";
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataView["month"]              = date("Y-m");

            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = "";
            $dataSession["head"]         = /*--inicio view*/ view('app_planilla_dashboards/index_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_planilla_dashboards/index_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_planilla_dashboards/index_script', $dataView);//--finview
            $dataSession["footer"]       = /*--inicio view*/ view('app_planilla_dashboards/index_footer', $dataView);//--finview

            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Throwable $ex) {
            $session = $this->session->get();
            if (empty($session["user"])) {
                return redirect()->to(base_url("core_acount/login"));
            }

            $data["session"]   = $session;
            $data["exception"] = new \Exception($this->dashboardClientMessage($ex));
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url() . "/app_planilla_dashboards/index";
            $data["urlBack"]   = base_url() . "/app_planilla_dashboards/index";

            return view("core_template/email_error_general", $data);
        }
    }

    /**
     * Indicadores del mes de todos los colaboradores activos.
     * Body JSON: {month 'Y-m'}.
     *
     * @return mixed JSON {error, message, data: {period, kpis, days, leavesByType, topLate, topAbsent, alerts, truncated}}
     */
    function getDashboard()
    {
        try {
            $dataSession = $this->dashboardAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->dashboardReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $month = isset($body["month"]) ? trim((string)$body["month"]) : "";
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                throw new \Exception("El mes debe tener el formato yyyy-MM.");
            }
            $startOn = $month . "-01";
            $endOn   = date("Y-m-t", strtotime($startOn));
            $hoy     = date("Y-m-d");

            list($colaboradores, $permisos, $truncated) = $this->dashboardDatosRango($companyID, $startOn, $endOn, $hoy);

            $data              = $this->core_web_rrhh_dashboard->resumirMes($colaboradores, $permisos, $startOn, $endOn, $hoy);
            $data["truncated"] = $truncated;

            return $this->dashboardJsonOk($data);
        } catch (\Throwable $ex) {
            return $this->dashboardJsonFail($ex);
        }
    }

    /**
     * Colaboradores que forman un numero de la tabla Detalle por dia y el motivo de cada uno.
     * Body JSON: {date 'Y-m-d', type 'absent'|'incomplete'|'late'|'earlyLeave'}.
     *
     * @return mixed JSON {error, message, data: {date, type, rows, truncated}}
     */
    function getDayDetail()
    {
        try {
            $dataSession = $this->dashboardAuthorize();
            $companyID   = (int)$dataSession["user"]->companyID;
            $body        = $this->dashboardReadBody();
            date_default_timezone_set(APP_TIMEZONE);

            $date = isset($body["date"]) && is_string($body["date"]) ? trim($body["date"]) : "";
            $type = isset($body["type"]) && is_string($body["type"]) ? trim($body["type"]) : "";
            $hoy  = date("Y-m-d");
            $obj  = \DateTime::createFromFormat("!Y-m-d", $date);
            if (!$obj || $obj->format("Y-m-d") !== $date) {
                throw new \Exception("La fecha debe tener el formato yyyy-MM-dd.");
            }
            if ($date > $hoy) {
                throw new \Exception("La fecha es futura: todavia no hay asistencia.");
            }
            if (!in_array($type, core_web_rrhh_dashboard::DETALLE_TIPOS, true)) {
                throw new \Exception("El tipo de detalle no es valido.");
            }

            list($colaboradores, $permisos, $truncated) = $this->dashboardDatosRango($companyID, $date, $date, $hoy);

            return $this->dashboardJsonOk(array(
                "date"      => $date,
                "type"      => $type,
                "rows"      => $this->core_web_rrhh_dashboard->detalleDia($colaboradores, $permisos, $date, $type, $hoy),
                "truncated" => $truncated
            ));
        } catch (\Throwable $ex) {
            return $this->dashboardJsonFail($ex);
        }
    }

    /* =================================================================================
       AUXILIARES
    ================================================================================= */

    /**
     * Calculo de los colaboradores activos y sus permisos en un rango (misma base para el resumen y su detalle).
     *
     * @param int    $companyID Compania de la sesion.
     * @param string $startOn   'Y-m-d'.
     * @param string $endOn     'Y-m-d'.
     * @param string $hoy       Fecha de corte 'Y-m-d'.
     * @return array [colaboradores, permisos, truncated]
     */
    private function dashboardDatosRango($companyID, $startOn, $endOn, $hoy)
    {
        //Colaboradores activos: se pide uno de mas para avisar si la lista quedo cortada por el limite
        $componentID = $this->core_web_rrhh_horas_datos->componentIDAsistencia($companyID);
        $lista       = (array)$this->Employee_Model->get_rowByCompanyActiveWithName($companyID, "", self::EMPLOYEES_ALL_LIMIT + 1, true);
        $truncated   = count($lista) > self::EMPLOYEES_ALL_LIMIT;
        $lista       = array_slice($lista, 0, self::EMPLOYEES_ALL_LIMIT);

        //Vigencias de todos en pocas consultas (no una por colaborador)
        $this->core_web_rrhh_horas_datos->precargarVigencias($companyID, array_map(function ($row) {
            return (int)$row->entityID;
        }, $lista));

        $colaboradores = array();
        foreach ($lista as $row) {
            $item = $this->core_web_rrhh_horas_datos->calcularColaborador($companyID, $componentID, (int)$row->employeeID, (int)$row->entityID, $startOn, $endOn, $hoy);
            if ($item !== null) {
                $colaboradores[] = $item;
            }
        }

        //Permisos del rango (todos los estados); sin el componente de permisos no hay ninguno
        $permisos         = array();
        $leaveComponentID = $this->core_web_rrhh_horas_datos->componentIDPermiso($companyID);
        if ($leaveComponentID > 0) {
            $permisos = (array)$this->Rrhh_Leave_Model->get_rowByCompanyAndRange($companyID, $leaveComponentID, $startOn, $endOn);
        }

        return array($colaboradores, $permisos, $truncated);
    }

    /**
     * Autenticacion y permiso de la pantalla (accion "index").
     *
     * @param bool $closeSession true cierra la sesion para no bloquear otras peticiones (JSON).
     * @return array Sesion.
     * @throws \Exception Si no tiene acceso.
     */
    private function dashboardAuthorize($closeSession = true)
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
    private function dashboardReadBody()
    {
        try {
            $body = $this->request->getJSON(true);
        } catch (\Throwable $ex) {
            $body = null;
        }
        return is_array($body) ? $body : array();
    }

    /**
     * Mensaje seguro para el usuario: solo los \Exception simples; el resto se registra en el log.
     *
     * @param \Throwable $ex
     * @return string
     */
    private function dashboardClientMessage(\Throwable $ex)
    {
        if (get_class($ex) === 'Exception') {
            return $ex->getMessage();
        }
        log_message('error', 'app_planilla_dashboards: ' . get_class($ex) . ': ' . $ex->getLine() . ' ' . $ex->getMessage());
        return self::MESSAGE_GENERIC_ERROR;
    }

    /**
     * Respuesta JSON correcta.
     *
     * @param mixed $data
     * @return mixed
     */
    private function dashboardJsonOk($data)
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
    private function dashboardJsonFail(\Throwable $ex)
    {
        return $this->response->setJSON(array(
            "error"   => true,
            "message" => $this->dashboardClientMessage($ex),
            "data"    => null
        ));
    }
}
