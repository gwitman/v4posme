<?php
//posme:2026-12-07
namespace App\Controllers;

/**
 * Cronograma + Expediente (transaccion CRONOGRAMA, componente tb_transaction_master_schedule).
 * Uso generico: cronograma de visitas, expediente clinico, mantenimiento de vehiculo, etc.
 * La logica de negocio (validacion, guardado de agenda, expediente) esta en core_web_schedule.
 * Endpoints JSON responden {error, message, data}.
 */
class app_sales_schedule extends _BaseController
{
    const COMPONENT_SCHEDULE = "tb_transaction_master_schedule";

    function index($dataViewID = null)
    {
        try {
            //AUTENTICADO
            if (!$this->core_web_authentication->isAuthenticated())
                throw new \Exception(USER_NOT_AUTENTICATED);
            $dataSession = $this->session->get();

            //PERMISO SOBRE LA FUNCTION
            $resultPermission = PERMISSION_ALL;
            if (APP_NEED_AUTHENTICATION == true) {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

                if (!$permited)
                    throw new \Exception(NOT_ACCESS_CONTROL);

                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "index", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE)
                    throw new \Exception(NOT_ACCESS_FUNCTION);
            }

            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_SCHEDULE);
            if (!$objComponent)
                throw new \Exception("EL COMPONENTE '" . self::COMPONENT_SCHEDULE . "' NO EXISTE...");

            //Vista por defecto PC
            if ($dataViewID == null and !$this->request->getUserAgent()->isMobile()) {
                $targetComponentID        = 0;
                $parameter["{companyID}"] = $this->session->get('user')->companyID;
                $dataViewData             = $this->core_web_view->getViewDefault($this->session->get('user'), $objComponent->componentID, CALLERID_LIST, $targetComponentID, $resultPermission, $parameter);
                $dataViewRender           = $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
            }
            //Vista por defecto MOBILE (usa la vista por defecto de la lista)
            else if ($this->request->getUserAgent()->isMobile()) {
                $parameter["{companyID}"] = $this->session->get('user')->companyID;
                $dataViewData             = $this->core_web_view->getViewDefault($this->session->get('user'), $objComponent->componentID, CALLERID_LIST, 0, $resultPermission, $parameter);
                $dataViewRender           = $this->core_web_view->renderGreedMobile($dataViewData, 'ListView', "fnTableSelectedRow");
            }
            //Vista Por Id
            else {
                $parameter["{companyID}"] = $this->session->get('user')->companyID;
                $dataViewData             = $this->core_web_view->getViewBy_DataViewID($this->session->get('user'), $objComponent->componentID, $dataViewID, CALLERID_LIST, $resultPermission, $parameter);
                $dataViewRender           = $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
            }

            $dataView = $this->getBaseDataView($dataSession);

            //Renderizar Resultado
            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_sales_schedule/list_head', $dataView);//--finview
            $dataSession["footer"]       = /*--inicio view*/ view('app_sales_schedule/list_footer', $dataView);//--finview
            $dataSession["body"]         = $dataViewRender;
            $dataSession["script"]       = /*--inicio view*/ view('app_sales_schedule/list_script', $dataView);//--finview
            $dataSession["script"]       = $dataSession["script"] . $this->core_web_javascript->createVar("componentID", $objComponent->componentID);
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

    function news()
    {
        try {
            //AUTENTICADO
            if (!$this->core_web_authentication->isAuthenticated())
                throw new \Exception(USER_NOT_AUTENTICATED);
            $dataSession = $this->session->get();

            //PERMISO SOBRE LA FUNCTION
            if (APP_NEED_AUTHENTICATION == true) {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

                if (!$permited)
                    throw new \Exception(NOT_ACCESS_CONTROL);

                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "add", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE)
                    throw new \Exception(NOT_ALL_INSERT);
            }

            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_SCHEDULE);
            if (!$objComponent)
                throw new \Exception("EL COMPONENTE '" . self::COMPONENT_SCHEDULE . "' NO EXISTE...");

            $dataView                        = $this->getBaseDataView($dataSession);
            $dataView["transactionID"]       = $this->core_web_schedule->getTransactionIDSchedule($dataSession["user"]->companyID);
            $dataView["transactionMasterID"] = 0;
            $dataView["dateToday"]           = date("Y-m-d");

            //Renderizar Resultado
            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_sales_schedule/news_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_sales_schedule/news_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_sales_schedule/news_script', $dataView);//--finview
            $dataSession["footer"]       = "";
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

    function edit()
    {
        try {
            //AUTENTICADO
            if (!$this->core_web_authentication->isAuthenticated())
                throw new \Exception(USER_NOT_AUTENTICATED);
            $dataSession = $this->session->get();

            //PERMISO SOBRE LA FUNCTION
            $resultPermission = PERMISSION_ALL;
            if (APP_NEED_AUTHENTICATION == true) {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

                if (!$permited)
                    throw new \Exception(NOT_ACCESS_CONTROL);

                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "edit", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE)
                    throw new \Exception(NOT_ALL_EDIT);
            }

            $companyID           = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "companyID");//--finuri
            $transactionID       = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionID");//--finuri
            $transactionMasterID = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionMasterID");//--finuri

            if ((!$companyID || !$transactionID || !$transactionMasterID))
                return $this->response->redirect(base_url() . "/" . 'app_sales_schedule/news');

            //Solo documentos de la compania de la sesion
            if ((int)$companyID != (int)$dataSession["user"]->companyID)
                throw new \Exception(NOT_ACCESS_CONTROL);

            $objTM = $this->Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
            if (!$objTM)
                throw new \Exception("NO SE ENCONTRO EL CRONOGRAMA");

            $dataView                        = $this->getBaseDataView($dataSession);
            $dataView["transactionID"]       = (int)$transactionID;
            $dataView["transactionMasterID"] = (int)$transactionMasterID;
            $dataView["transactionNumber"]   = $objTM->transactionNumber;
            $dataView["canEdit"]             = ($resultPermission == PERMISSION_ME && $objTM->createdBy != $dataSession["user"]->userID) ? 0 : 1;

            //Renderizar Resultado
            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_sales_schedule/edit_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_sales_schedule/edit_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_sales_schedule/edit_script', $dataView);//--finview
            $dataSession["footer"]       = "";
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

    /**
     * Pantalla Expediente. URI opcional: entityType/<tipo>/entityID/<id> para abrirlo directo.
     */
    function record()
    {
        try {
            //AUTENTICADO
            if (!$this->core_web_authentication->isAuthenticated())
                throw new \Exception(USER_NOT_AUTENTICATED);
            $dataSession = $this->session->get();

            //PERMISO: menu EXPEDIENTE (app_sales_schedule/record) o CRONOGRAMA (index)
            if (APP_NEED_AUTHENTICATION == true) {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this), "record", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

                if (!$permited)
                    throw new \Exception(NOT_ACCESS_CONTROL);

                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "record", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE)
                    throw new \Exception(NOT_ACCESS_FUNCTION);
            }

            $companyID  = $dataSession["user"]->companyID;
            $entityType = strtoupper(trim((string)/*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "entityType")));//--finuri
            $entityID   = (int)/*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "entityID");//--finuri

            if (!in_array($entityType, \App\Libraries\core_web_schedule::ENTITY_TYPES) || $entityID <= 0) {
                $entityType = "";
                $entityID   = 0;
            }

            $dataView               = $this->getBaseDataView($dataSession);
            $dataView["entityType"] = $entityType;
            $dataView["entityID"]   = $entityID;
            $dataView["entityName"] = $entityID > 0 ? $this->core_web_schedule->getEntityName($companyID, $entityType, $entityID) : "";
            $dataView["dateStart"]  = date("Y-m-d", strtotime("-12 months"));
            $dataView["dateEnd"]    = date("Y-m-d");
            $dataView["pageTitle"]  = $dataView["labels"]["recordTitle"];
            $dataView["transactionID"] = $this->core_web_schedule->getTransactionIDSchedule($companyID);

            //Renderizar Resultado
            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_sales_schedule/record_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_sales_schedule/record_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_sales_schedule/record_script', $dataView);//--finview
            $dataSession["footer"]       = "";
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

    /**
     * JSON POST {transactionMasterID opcional}: catalogos, estados, tipos de entidad, componentes de popups y etiquetas.
     * statuses = estados iniciales (nuevo) o actual + destinos (edicion, si viene transactionMasterID).
     */
    function getCatalogs()
    {
        try {
            $dataSession = $this->validateJsonAccess("record", "record");
            $companyID   = $dataSession["user"]->companyID;
            $branchID    = $dataSession["user"]->branchID;
            $roleID      = $dataSession["role"]->roleID;
            $catalogs    = $this->core_web_schedule->getCatalogs($companyID);

            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            $objListStage        = null;
            if ($transactionMasterID > 0) {
                $objTM = $this->Transaction_Master_Model->get_rowByTransactionMasterID($companyID, $transactionMasterID);
                if (!$objTM)
                    throw new \Exception("NO SE ENCONTRO EL CRONOGRAMA");

                $objListStage = $this->core_web_workflow->getWorkflowStageByStageInitIncludeCurrent(self::COMPONENT_SCHEDULE, "statusID", $objTM->statusID, $companyID, $branchID, $roleID);
            } else {
                $objListStage = $this->core_web_workflow->getWorkflowInitStage(self::COMPONENT_SCHEDULE, "statusID", $companyID, $branchID, $roleID);
            }

            $statuses = array();
            foreach ((array)$objListStage as $objStage) {
                if ($objStage)
                    $statuses[] = array("workflowStageID" => (int)$objStage->workflowStageID, "name" => $objStage->name);
            }

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "types"           => $catalogs["types"],
                    "classifications" => $catalogs["classifications"],
                    "priorities"      => $catalogs["priorities"],
                    "lineStatuses"    => $catalogs["lineStatuses"],
                    "statuses"        => $statuses,
                    "entityTypes"     => \App\Libraries\core_web_schedule::ENTITY_TYPES,
                    "componentIDs"    => array(
                        "customer"    => $this->getComponentIDOrZero("tb_customer"),
                        "employee"    => $this->getComponentIDOrZero("tb_employee"),
                        "provider"    => $this->getComponentIDOrZero("tb_provider"),
                        "fixedAssent" => $this->getComponentIDOrZero("tb_fixed_assent"),
                        "item"        => $this->getComponentIDOrZero("tb_item")
                    ),
                    "today"           => date("Y-m-d"),
                    "now"             => date("Y-m-d H:i"),
                    "labels"          => $this->core_web_schedule->getLabels($dataSession["company"]->type),
                    "itemPopupRows"   => $this->getParameterOrDefault("INVOICE_CANTIDAD_ITEM", $companyID, "10")
                )
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST: crea (transactionMasterID = 0) o actualiza un cronograma con su agenda.
     * Respuesta data: {transactionID, transactionMasterID, transactionNumber}
     */
    function saveJson()
    {
        $db = null;
        try {
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            $isNew               = $transactionMasterID <= 0;
            $dataSession         = $this->validateJsonAccess($isNew ? "add" : "edit");
            $companyID           = $dataSession["user"]->companyID;

            $param = array(
                "statusID"      => /*inicio get post*/ $this->request->getPost("statusID"),
                "transactionOn" => /*inicio get post*/ $this->request->getPost("transactionOn"),
                "title"         => /*inicio get post*/ $this->request->getPost("title"),
                "objective"     => /*inicio get post*/ $this->request->getPost("objective"),
                "process"       => /*inicio get post*/ $this->request->getPost("process"),
                "entityType"    => /*inicio get post*/ $this->request->getPost("entityType"),
                "entityID"      => /*inicio get post*/ $this->request->getPost("entityID"),
                "entityName"    => /*inicio get post*/ $this->request->getPost("entityName"),
                "description"   => /*inicio get post*/ $this->request->getPost("description"),
                "comment"       => /*inicio get post*/ $this->request->getPost("comment"),
                "areaID"        => /*inicio get post*/ $this->request->getPost("areaID"),
                "classID"       => /*inicio get post*/ $this->request->getPost("classID"),
                "priorityID"    => /*inicio get post*/ $this->request->getPost("priorityID"),
                "isTemplate"    => /*inicio get post*/ $this->request->getPost("isTemplate"),
                "detailJson"    => /*inicio get post*/ $this->request->getPost("detailJson")
            );

            if ($isNew) {
                $this->core_web_permission->getValueLicense($companyID, get_class($this) . "/" . "index");

                $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_SCHEDULE);
                if (!$objComponent)
                    throw new \Exception("EL COMPONENTE '" . self::COMPONENT_SCHEDULE . "' NO EXISTE...");

                $db = db_connect();
                $db->transBegin();
                $result = $this->core_web_schedule->createSchedule($dataSession, $param);

                //Carpeta para los archivos del documento
                $pathFolder = PATH_FILE_OF_APP . "/company_" . $companyID . "/component_" . $objComponent->componentID . "/component_item_" . $result["transactionMasterID"];
                if (!file_exists($pathFolder))
                    mkdir($pathFolder, 0700, true);

                $db->transCommit();
            } else {
                $objTM = $this->Transaction_Master_Model->get_rowByTransactionMasterID($companyID, $transactionMasterID);
                if (!$objTM || (int)$objTM->transactionID != $this->core_web_schedule->getTransactionIDSchedule($companyID))
                    throw new \Exception("NO SE ENCONTRO EL CRONOGRAMA");

                if ($this->getLastPermission() == PERMISSION_ME && ($objTM->createdBy != $dataSession["user"]->userID))
                    throw new \Exception(NOT_EDIT);

                $db = db_connect();
                $db->transBegin();
                $result = $this->core_web_schedule->updateSchedule($dataSession, $objTM->transactionID, $transactionMasterID, $param);
                $db->transCommit();
            }

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $result
            ));//--finjson
        } catch (\Exception $ex) {
            $this->rollbackIfActive($db);
            return $this->jsonError($ex);
        }
    }

    function delete()
    {
        $db = null;
        try {
            $dataSession         = $this->validateJsonAccess("delete");
            $companyID           = $dataSession["user"]->companyID;
            $transactionID       = (int)/*inicio get post*/ $this->request->getPost("transactionID");
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");

            if ($transactionID <= 0 || $transactionMasterID <= 0)
                throw new \Exception(NOT_PARAMETER);

            $objTM = $this->Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
            if (!$objTM)
                throw new \Exception("NO SE ENCONTRO EL CRONOGRAMA");

            if ($this->getLastPermission() == PERMISSION_ME && ($objTM->createdBy != $dataSession["user"]->userID))
                throw new \Exception(NOT_DELETE);

            if (!$this->core_web_workflow->validateWorkflowStage(self::COMPONENT_SCHEDULE, "statusID", $objTM->statusID, COMMAND_ELIMINABLE, $companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID))
                throw new \Exception(NOT_WORKFLOW_DELETE);

            $db = db_connect();
            $db->transBegin();
            $this->Transaction_Master_Model->delete_app_posme($companyID, $transactionID, $transactionMasterID);
            $this->Transaction_Master_Detail_Model->deleteWhereTM($companyID, $transactionID, $transactionMasterID);
            $db->transCommit();

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS
            ));//--finjson
        } catch (\Exception $ex) {
            $this->rollbackIfActive($db);
            return $this->jsonError($ex);
        }
    }

    function searchTransactionMaster()
    {
        try {
            $dataSession = $this->validateJsonAccess("index");

            $transactionNumber = /*inicio get post*/ $this->request->getPost("transactionNumber");
            if (!$transactionNumber)
                throw new \Exception(NOT_PARAMETER);

            $objTM = $this->Transaction_Master_Model->get_rowByTransactionNumber($dataSession["user"]->companyID, $transactionNumber);
            if (!$objTM)
                throw new \Exception("NO SE ENCONTRO EL DOCUMENTO");

            return $this->response->setJSON(array(
                'error'               => false,
                'message'             => SUCCESS,
                'companyID'           => $objTM->companyID,
                'transactionID'       => $objTM->transactionID,
                'transactionMasterID' => $objTM->transactionMasterID
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {q opcional}: plantillas de cronograma (isTemplate = 1).
     */
    function getTemplates()
    {
        try {
            $dataSession   = $this->validateJsonAccess("index");
            $companyID     = $dataSession["user"]->companyID;
            $search        = mb_strtolower(trim((string)/*inicio get post*/ $this->request->getPost("q")));
            $transactionID = $this->core_web_schedule->getTransactionIDSchedule($companyID);
            $objList       = $this->Transaction_Master_Model->get_rowScheduleTemplates($companyID, $transactionID);
            $data          = array();

            foreach ((array)$objList as $obj) {
                $item = array(
                    "transactionMasterID" => (int)$obj->transactionMasterID,
                    "transactionNumber"   => (string)$obj->transactionNumber,
                    "title"               => (string)$obj->title,
                    "typeName"            => (string)$obj->typeName,
                    "entityName"          => (string)$obj->referenceClientName,
                    "transactionOn"       => empty($obj->transactionOn) ? "" : substr((string)$obj->transactionOn, 0, 10)
                );

                if ($search != "" && mb_strpos(mb_strtolower($item["transactionNumber"] . " " . $item["title"] . " " . $item["typeName"] . " " . $item["entityName"]), $search) === false)
                    continue;

                $data[] = $item;
            }

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $data
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {transactionMasterID}: contenido de una plantilla para copiarla (sin IDs, uids nuevos).
     */
    function getTemplate()
    {
        try {
            $dataSession         = $this->validateJsonAccess("index");
            $companyID           = $dataSession["user"]->companyID;
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            if ($transactionMasterID <= 0)
                throw new \Exception(NOT_PARAMETER);

            $transactionID = $this->core_web_schedule->getTransactionIDSchedule($companyID);
            $objTM         = $this->Transaction_Master_Model->get_rowByTransactionMasterID($companyID, $transactionMasterID);
            if (!$objTM || (int)$objTM->transactionID != $transactionID || (int)$objTM->isTemplate != 1)
                throw new \Exception("NO SE ENCONTRO LA PLANTILLA");

            $header = $this->core_web_schedule->getScheduleHeader($companyID, $transactionID, $transactionMasterID);
            $detail = $this->core_web_schedule->getScheduleTree($companyID, $transactionID, $transactionMasterID, true);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "header" => array(
                        "title"       => $header["title"],
                        "objective"   => $header["objective"],
                        "process"     => $header["process"],
                        "description" => $header["description"],
                        "comment"     => $header["comment"],
                        "areaID"      => $header["areaID"],
                        "classID"     => $header["classID"],
                        "priorityID"  => $header["priorityID"]
                    ),
                    "detail" => $detail
                )
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {transactionMasterID}: cabecera y agenda de un cronograma (pantalla de edicion).
     */
    function getSchedule()
    {
        try {
            $dataSession         = $this->validateJsonAccess("record", "record");
            $companyID           = $dataSession["user"]->companyID;
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            if ($transactionMasterID <= 0)
                throw new \Exception(NOT_PARAMETER);

            $transactionID = $this->core_web_schedule->getTransactionIDSchedule($companyID);
            $objTM         = $this->Transaction_Master_Model->get_rowByTransactionMasterID($companyID, $transactionMasterID);
            if (!$objTM || (int)$objTM->transactionID != $transactionID)
                throw new \Exception("NO SE ENCONTRO EL CRONOGRAMA");

            //Indicar a la vista si el estado actual permite editar (total o parcial)
            $header             = $this->core_web_schedule->getScheduleHeader($companyID, $transactionID, $transactionMasterID);
            $header["editable"] = $this->core_web_workflow->validateWorkflowStage(self::COMPONENT_SCHEDULE, "statusID", $objTM->statusID, COMMAND_EDITABLE_TOTAL, $companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID)
                || $this->core_web_workflow->validateWorkflowStage(self::COMPONENT_SCHEDULE, "statusID", $objTM->statusID, COMMAND_EDITABLE, $companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "header" => $header,
                    "detail" => $this->core_web_schedule->getScheduleTree($companyID, $transactionID, $transactionMasterID, false)
                )
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {entityType, entityID, dateStart, dateEnd}: expediente de la entidad.
     */
    function getRecord()
    {
        try {
            $dataSession = $this->validateJsonAccess("record", "record");

            $data = $this->core_web_schedule->getRecordByEntity(
                $dataSession["user"]->companyID,
                /*inicio get post*/ $this->request->getPost("entityType"),
                /*inicio get post*/ $this->request->getPost("entityID"),
                /*inicio get post*/ $this->request->getPost("dateStart"),
                /*inicio get post*/ $this->request->getPost("dateEnd")
            );

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $data
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * Impresion A4 del cronograma. URI: companyID/transactionID/transactionMasterID.
     * Plantilla: tb_company_page_setting_large (controller app_sales_schedule, element templateSchedule),
     * primero la del tipo de compania y si no existe la 'demo'.
     */
    function viewRegisterFormatoA4()
    {
        try {
            //AUTENTICADO
            if (!$this->core_web_authentication->isAuthenticated())
                throw new \Exception(USER_NOT_AUTENTICATED);
            $dataSession = $this->session->get();

            //PERMISO: menu CRONOGRAMA o EXPEDIENTE
            if (APP_NEED_AUTHENTICATION == true) {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this), "record", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

                if (!$permited)
                    throw new \Exception(NOT_ACCESS_CONTROL);

                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "record", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE)
                    throw new \Exception(NOT_ACCESS_FUNCTION);
            }

            $companyID           = $dataSession["user"]->companyID;
            $companyIDUri        = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "companyID");//--finuri
            $transactionID       = (int)/*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionID");//--finuri
            $transactionMasterID = (int)/*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionMasterID");//--finuri

            if ($transactionID <= 0 || $transactionMasterID <= 0)
                throw new \Exception(NOT_PARAMETER);

            if ($companyIDUri && (int)$companyIDUri != (int)$companyID)
                throw new \Exception(NOT_ACCESS_CONTROL);

            $objCompany        = $this->Company_Model->get_rowByPK($companyID);
            $objParameterLogo  = $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);
            $header            = $this->core_web_schedule->getScheduleHeader($companyID, $transactionID, $transactionMasterID);
            $detail            = $this->core_web_schedule->getScheduleTree($companyID, $transactionID, $transactionMasterID, false);

            $htmlTemplate = getBahavioLargeDB($objCompany->type, "app_sales_schedule", "templateSchedule", "");
            if ($htmlTemplate == "")
                $htmlTemplate = getBahavioLargeDB("demo", "app_sales_schedule", "templateSchedule", "");
            if ($htmlTemplate == "")
                throw new \Exception("NO ESTA CONFIGURADA LA PLANTILLA A4 DEL CRONOGRAMA (templateSchedule)");

            $data = array(
                "objCompany"  => $objCompany,
                "logo"        => $objParameterLogo ? base_url() . "/resource/img/logos/" . $objParameterLogo->value : "",
                "companyName" => $objCompany->name,
                "companyRuc"  => $this->getParameterOrDefault("CORE_COMPANY_IDENTIFIER", $companyID, ""),
                "phone"       => $this->getParameterOrDefault("CORE_PHONE", $companyID, ""),
                "header"      => $header,
                "detail"      => $detail,
                "printedOn"   => date("Y-m-d H:i"),
                "labels"      => $this->core_web_schedule->getLabels($objCompany->type)
            );

            return helper_RenderStringAsView($htmlTemplate, $data);
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

    /*********************************************************************/
    /* Apoyo (privados: no requieren ruta)                               */
    /*********************************************************************/

    //Permiso del ultimo validateJsonAccess (para PERMISSION_ME)
    private $lastPermission = PERMISSION_ALL;

    /**
     * Autenticacion y permiso para los endpoints JSON.
     * @param string $command    index|add|edit|delete|record
     * @param string $menuMethod Metodo del menu a validar: "index" (CRONOGRAMA) o "record" (acepta EXPEDIENTE o CRONOGRAMA).
     * @return array dataSession
     */
    private function validateJsonAccess($command, $menuMethod = "index")
    {
        if (!$this->core_web_authentication->isAuthenticated())
            throw new \Exception(USER_NOT_AUTENTICATED);
        $dataSession          = $this->session->get();
        $this->lastPermission = PERMISSION_ALL;

        if (APP_NEED_AUTHENTICATION == true) {
            $permited = $this->core_web_permission->urlPermited(get_class($this), $menuMethod, URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
            if (!$permited)
                throw new \Exception(NOT_ACCESS_CONTROL);

            $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), $command, URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
            if ($resultPermission == PERMISSION_NONE) {
                if ($command == "add")
                    throw new \Exception(NOT_ALL_INSERT);
                if ($command == "edit")
                    throw new \Exception(NOT_ALL_EDIT);
                if ($command == "delete")
                    throw new \Exception(NOT_ALL_DELETE);
                throw new \Exception(NOT_ACCESS_FUNCTION);
            }
            $this->lastPermission = $resultPermission;
        }

        return $dataSession;
    }

    private function getLastPermission()
    {
        return $this->lastPermission;
    }

    /**
     * Datos comunes para todas las vistas: compania, etiquetas y sesion.
     * @param array $dataSession
     * @return array
     */
    private function getBaseDataView($dataSession)
    {
        $objCompany = $dataSession["company"];
        $labels     = $this->core_web_schedule->getLabels($objCompany->type);

        return array(
            "objCompany" => $objCompany,
            "labels"     => $labels,
            "pageTitle"  => $labels["scheduleTitle"],
            "companyID"  => $dataSession["user"]->companyID,
            "userID"     => $dataSession["user"]->userID,
            "branchID"   => $dataSession["user"]->branchID,
            "useMobile"  => $dataSession["user"]->useMobile
        );
    }

    /**
     * componentID por nombre o 0 si no existe (para las URL de los popups).
     */
    private function getComponentIDOrZero($componentName)
    {
        $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName($componentName);
        return $objComponent ? (int)$objComponent->componentID : 0;
    }

    /**
     * Valor de un parametro de empresa o el valor por defecto si no existe.
     */
    private function getParameterOrDefault($parameterName, $companyID, $default)
    {
        try {
            $objParameter = $this->core_web_parameter->getParameter($parameterName, $companyID);
            if (!$objParameter || is_null($objParameter->value) || $objParameter->value === "")
                return $default;

            return $objParameter->value;
        } catch (\Exception $ex) {
            return $default;
        }
    }

    /**
     * Revierte la transaccion abierta (incluidos niveles anidados que dejo abiertos una libreria).
     * @param object|null $db
     */
    private function rollbackIfActive($db)
    {
        $guard = 0;
        while ($db && $db->transDepth > 0 && $guard < 10) {
            $db->transRollback();
            $guard++;
        }
    }

    private function jsonError($ex)
    {
        return $this->response->setJSON(array(
            'error'   => true,
            'message' => $ex->getLine() . " " . $ex->getMessage()
        ));//--finjson
    }

    private function renderErrorOrJson($dataSession, $ex)
    {
        if ($this->request->isAJAX())
            return $this->jsonError($ex);

        return $this->renderError($dataSession, $ex);
    }

    private function renderError($dataSession, $ex)
    {
        if (empty($dataSession)) {
            return redirect()->to(base_url("core_acount/login"));
        }

        $data["session"]   = $dataSession;
        $data["exception"] = $ex;
        $data["urlLogin"]  = base_url();
        $data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
        $data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
        return view("core_template/email_error_general", $data);
    }
}
