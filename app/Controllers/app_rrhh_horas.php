<?php
//posme:2026-12-09
namespace App\Controllers;

/**
 * Horas trabajadas por colaborador: cruza las marcas de asistencia (tb_transaction_master
 * del componente tb_transaction_master_rrhh_asistencia) con el horario del colaborador
 * (tb_employee.schedule*) y calcula horas trabajadas, perdidas, extra y montos.
 *
 * Pantalla (index) y endpoints JSON getEmployees y getHoras. Todo filtra por la compania de la sesion.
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
            foreach ((array)$this->Employee_Model->get_rowByCompanyActiveWithName($companyID, $search, self::EMPLOYEES_LIMIT) as $row) {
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

            $resultado = $this->horasCalcularColaborador($companyID, $this->horasComponentID(), $employeeID, (int)$objEmployeeBase->entityID, $startOn, $endOn);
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

            $componentID = $this->horasComponentID();
            $lista       = (array)$this->Employee_Model->get_rowByCompanyActiveWithName($companyID, "", self::EMPLOYEES_ALL_LIMIT + 1);
            //Se pide uno de mas para avisar si la lista quedo cortada por el limite
            $truncated   = count($lista) > self::EMPLOYEES_ALL_LIMIT;
            $lista       = array_slice($lista, 0, self::EMPLOYEES_ALL_LIMIT);

            $result = array();
            foreach ($lista as $row) {
                $item = $this->horasCalcularColaborador($companyID, $componentID, (int)$row->employeeID, (int)$row->entityID, $startOn, $endOn);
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
     * componentID del componente de asistencia.
     *
     * @return int
     * @throws \Exception Si el componente no existe.
     */
    private function horasComponentID()
    {
        $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName(self::ASISTENCIA_COMPONENT);
        if (!$objComponent) {
            throw new \Exception("El componente '" . self::ASISTENCIA_COMPONENT . "' no existe.");
        }
        return (int)$objComponent->componentID;
    }

    /**
     * Calculo de horas de un colaborador: marcas + horario + feriados con core_web_rrhh_horas.
     *
     * @param int    $companyID   Compania de la sesion.
     * @param int    $componentID Componente de asistencia.
     * @param int    $employeeID
     * @param int    $entityID
     * @param string $startOn     'Y-m-d'.
     * @param string $endOn       'Y-m-d'.
     * @return array|null {employee, summary, days}; null si el colaborador no existe.
     */
    private function horasCalcularColaborador($companyID, $componentID, $employeeID, $entityID, $startOn, $endOn)
    {
        //Detalle con horario y costo por hora
        $objEmployee = $this->Employee_Model->get_rowByEntityID($companyID, $entityID);
        if (!$objEmployee) {
            return null;
        }

        //Marcas y calculo
        $marcas    = (array)$this->Rrhh_Asistencia_Model->get_rowByEntityAndRange($companyID, $componentID, $entityID, $startOn, $endOn);
        $hourCost  = (float)$objEmployee->hourCost;
        //Los feriados locales van por departamento del PAIS del colaborador (tb_employee.stateID)
        $stateID   = isset($objEmployee->stateID) ? (int)$objEmployee->stateID : 0;
        $years     = range((int)substr($startOn, 0, 4), (int)substr($endOn, 0, 4));
        $horario   = $this->horasResolverHorario($companyID, $objEmployee, $years, $this->horasCompensarTiempo($companyID));
        $feriados  = $this->horasResolverFeriados($companyID, $stateID, $startOn, $endOn);
        $permisos  = $this->horasResolverPermisos($companyID, $entityID, $startOn, $endOn);
        $resultado = $this->core_web_rrhh_horas->calcular($marcas, $horario, $startOn, $endOn, $hourCost, date("Y-m-d"), $feriados, $permisos);

        //Horario para la vista (HH:MM): el principal y el de cada anio del rango
        $schedule  = $resultado["schedule"] !== null ? $this->horasScheduleVista($resultado["schedule"], $hourCost) : null;
        $schedules = array();
        foreach ($resultado["schedules"] as $year => $item) {
            $schedules[(string)$year] = $item !== null ? $this->horasScheduleVista($item, $hourCost) : null;
        }

        return array(
            "employee" => array(
                "employeeID" => $employeeID,
                "entityID"   => $entityID,
                "code"       => (string)$objEmployee->employeNumber,
                "name"       => trim((string)$objEmployee->firstName . " " . (string)$objEmployee->lastName),
                "hourCost"   => round($hourCost, 2),
                "schedule"   => $schedule,
                "schedules"  => (object)$schedules
            ),
            "summary"  => $resultado["summary"],
            "days"     => $resultado["days"]
        );
    }

    /**
     * Horario a usar por anio segun la precedencia:
     * - scheduleSource = 2 con horario propio valido: el propio (formato plano, igual que antes).
     * - Si no, por anio: el del departamento; si no, el GENERAL (departamentID 0); si no, el propio si existe; si no, null.
     *
     * @param int    $companyID   Compania de la sesion.
     * @param object $objEmployee Fila de Employee_Model::get_rowByEntityID.
     * @param array  $years       Anios del rango consultado.
     * @param bool   $compensar   Parametro RRHH_HORAS_COMPENSAR_TIEMPO (compensar en el dia lo que falta).
     * @return array|null Horario plano o ['byYear' => [anio => horario|null], 'default' => horario|null].
     */
    private function horasResolverHorario($companyID, $objEmployee, array $years, $compensar = false)
    {
        //El horario propio perdona la tolerancia de entrada igual que el del departamento
        $propio = array(
            "startTime"        => (string)$objEmployee->scheduleStartTime,
            "endTime"          => (string)$objEmployee->scheduleEndTime,
            "toleranceMin"     => (int)$objEmployee->scheduleToleranceMinutes,
            "lunchMin"         => (int)$objEmployee->scheduleLunchMinutes,
            "workDays"         => (string)$objEmployee->scheduleWorkDays,
            "forgiveTolerance" => true,
            "compensateTime"   => $compensar,
            "source"           => "EMPLOYEE"
        );
        $propioValido   = $this->horasHorarioValido($propio["startTime"], $propio["endTime"]);
        //Sin la columna scheduleSource se conserva el comportamiento anterior (horario propio)
        $scheduleSource = isset($objEmployee->scheduleSource) ? (int)$objEmployee->scheduleSource : 2;
        if ($scheduleSource === 2 && $propioValido) {
            return $propio;
        }

        //Horarios del departamento y GENERAL de los anios del rango
        $departamentID = isset($objEmployee->departamentID) ? (int)$objEmployee->departamentID : 0;
        $porAnio       = array();
        foreach ((array)$this->Rrhh_Schedule_Department_Model->get_rowByDepartmentAndYears($companyID, $departamentID, $years) as $row) {
            $porAnio[(int)$row->scheduleYear][(int)$row->departamentID] = $row;
        }

        //Nombre del departamento desde el catalogo
        $departamentName = "";
        foreach ((array)$this->core_web_catalog->getCatalogAllItem("tb_employee", "departamentID", $companyID) as $item) {
            if ((int)$item->catalogItemID === $departamentID) {
                $departamentName = (string)$item->name;
                break;
            }
        }

        $byYear = array();
        foreach ($years as $year) {
            $candidatos = array();
            if ($departamentID > 0 && isset($porAnio[$year][$departamentID])) {
                $candidatos[] = array($porAnio[$year][$departamentID], "DEPARTMENT", $departamentName);
            }
            if (isset($porAnio[$year][0])) {
                $candidatos[] = array($porAnio[$year][0], "GENERAL", "GENERAL");
            }

            $byYear[$year] = $propioValido ? $propio : null;
            foreach ($candidatos as $candidato) {
                list($row, $source, $name) = $candidato;
                if (!$this->horasHorarioValido((string)$row->startTime, (string)$row->endTime)) {
                    continue;
                }
                //Horas por dia (1 = lunes) a minutos; los dias con minutos > 0 son laborables
                $minutesByDay = array();
                $workDays     = array();
                foreach (array(1 => "hoursMon", 2 => "hoursTue", 3 => "hoursWed", 4 => "hoursThu", 5 => "hoursFri", 6 => "hoursSat", 7 => "hoursSun") as $d => $col) {
                    $minutesByDay[$d] = (int)round((float)$row->$col * 60);
                    if ($minutesByDay[$d] > 0) {
                        $workDays[] = $d;
                    }
                }
                $byYear[$year] = array(
                    "startTime"        => (string)$row->startTime,
                    "endTime"          => (string)$row->endTime,
                    "toleranceMin"     => (int)$row->toleranceInMinutes,
                    "toleranceInMin"   => (int)$row->toleranceInMinutes,
                    "toleranceOutMin"  => (int)$row->toleranceOutMinutes,
                    "forgiveTolerance" => true,
                    "lunchMin"         => (int)$row->lunchMinutes,
                    "workDays"         => $workDays,
                    "minutesByDay"     => $minutesByDay,
                    "maxExtraMinWeek"  => (int)round((float)$row->maxExtraHoursWeek * 60),
                    "extraHourCost"    => (float)$row->extraHourCost,
                    "extraHourFactor"  => (float)$row->extraHourFactor,
                    "compensateTime"   => $compensar,
                    "source"           => $source,
                    "departamentName"  => $name
                );
                break;
            }
        }

        return array(
            "byYear"  => $byYear,
            "default" => $propioValido ? $propio : null
        );
    }

    /**
     * Feriados del rango para el colaborador: nacionales (stateID 0) y los locales de su departamento del pais.
     * Si una fecha tiene ambos, prevalece el nombre del feriado local.
     * Sin stateID (0) solo aplican los nacionales.
     *
     * @param int    $companyID Compania de la sesion.
     * @param int    $stateID   Departamento del pais del colaborador (tb_employee.stateID; 0 = sin dato).
     * @param string $startOn   'Y-m-d'.
     * @param string $endOn     'Y-m-d'.
     * @return array 'Y-m-d' => nombre.
     */
    private function horasResolverFeriados($companyID, $stateID, $startOn, $endOn)
    {
        $feriados = array();
        $deLocal  = array();
        foreach ((array)$this->Rrhh_Holiday_Model->get_rowByRange($companyID, $stateID, $startOn, $endOn) as $row) {
            $fecha   = substr((string)$row->holidayDate, 0, 10);
            $esLocal = (int)$row->stateID > 0;
            if (isset($feriados[$fecha]) && isset($deLocal[$fecha]) && !$esLocal) {
                continue;
            }
            $feriados[$fecha] = (string)$row->name;
            if ($esLocal) {
                $deLocal[$fecha] = true;
            }
        }
        return $feriados;
    }

    /**
     * Parametro RRHH_HORAS_COMPENSAR_TIEMPO: true = la tardanza, el exceso de almuerzo y la salida temprana se
     * compensan en el mismo dia con el almuerzo no tomado y el tiempo trabajado fuera del horario.
     * Si el parametro no existe en la compania se conserva el calculo sin compensacion.
     *
     * @param int $companyID Compania de la sesion.
     * @return bool
     */
    private function horasCompensarTiempo($companyID)
    {
        try {
            $valor = strtolower(trim((string)$this->core_web_parameter->getParameter("RRHH_HORAS_COMPENSAR_TIEMPO", $companyID)->value));
        } catch (\Exception $ex) {
            return false;
        }
        return in_array($valor, array("true", "1", "si", "yes"), true);
    }

    /**
     * Permisos APLICADOS del colaborador en el rango (pantalla app_planilla_leave), en el formato de la libreria.
     * El tipo de permiso define el pago: ratio del catalogo (1 con goce, 0 sin goce) y reference1 = VACACIONES.
     * Si el componente de permisos no existe en la instalacion no se aplica ninguno.
     *
     * @param int    $companyID Compania de la sesion.
     * @param int    $entityID  entityID del colaborador.
     * @param string $startOn   'Y-m-d'.
     * @param string $endOn     'Y-m-d'.
     * @return array start, end, name, number, paidRatio, isVacation.
     */
    private function horasResolverPermisos($companyID, $entityID, $startOn, $endOn)
    {
        $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_leave");
        if (!$objComponent) {
            return array();
        }

        $permisos = array();
        foreach ((array)$this->Rrhh_Leave_Model->get_rowAppliedByEntityAndRange($companyID, $objComponent->componentID, $entityID, $startOn, $endOn) as $row) {
            $permisos[] = array(
                "start"      => (string)$row->leaveStart,
                "end"        => $row->leaveEnd !== null ? (string)$row->leaveEnd : (string)$row->leaveStart,
                "name"       => (string)$row->leaveTypeName,
                "number"     => (string)$row->transactionNumber,
                "paidRatio"  => (float)$row->paidRatio,
                "isVacation" => (string)$row->leaveKind === "VACACIONES"
            );
        }
        return $permisos;
    }

    /**
     * Horario normalizado de la libreria convertido al formato de la vista (HH:MM, horas por dia y costo extra efectivo).
     *
     * @param array $item     Horario normalizado por core_web_rrhh_horas.
     * @param float $hourCost Costo por hora del colaborador.
     * @return array
     */
    private function horasScheduleVista(array $item, $hourCost)
    {
        //Horas por dia: minutesByDay si viene; si no, fin - inicio - almuerzo en los dias laborables
        $jornada     = max(0, $item["endMin"] - $item["startMin"] - $item["lunchMin"]);
        $hoursByDay  = array();
        for ($d = 1; $d <= 7; $d++) {
            $minutos = $item["minutesByDay"] !== null ? (int)$item["minutesByDay"][$d] : (in_array($d, $item["workDays"], true) ? $jornada : 0);
            $hoursByDay[(string)$d] = round($minutos / 60, 2);
        }
        //Costo efectivo de la hora extra: extraHourCost, o hourCost x extraHourFactor
        $extraHourCost = $item["extraHourCost"] > 0 ? (float)$item["extraHourCost"] : (float)$hourCost * $item["extraHourFactor"];

        return array(
            "startTime"         => substr($item["startTime"], 0, 5),
            "endTime"           => substr($item["endTime"], 0, 5),
            "toleranceMin"      => (int)$item["toleranceMin"],
            "lunchMin"          => (int)$item["lunchMin"],
            "workDays"          => $item["workDays"],
            "source"            => (string)$item["source"],
            "departamentName"   => (string)$item["departamentName"],
            "toleranceInMin"    => (int)$item["toleranceInMin"],
            "toleranceOutMin"   => (int)$item["toleranceOutMin"],
            "maxExtraHoursWeek" => round($item["maxExtraMinWeek"] / 60, 2),
            "extraHourCost"     => round($extraHourCost, 2),
            "hoursByDay"        => (object)$hoursByDay
        );
    }

    /**
     * Hora de inicio y fin validas (HH:MM[:SS]) con fin > inicio.
     *
     * @param string $startTime
     * @param string $endTime
     * @return bool
     */
    private function horasHorarioValido($startTime, $endTime)
    {
        $minutos = function ($hora) {
            if (!preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', trim((string)$hora), $m) || (int)$m[1] > 23 || (int)$m[2] > 59) {
                return null;
            }
            return (int)$m[1] * 60 + (int)$m[2];
        };
        $inicio = $minutos($startTime);
        $fin    = $minutos($endTime);
        return $inicio !== null && $fin !== null && $fin > $inicio;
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
