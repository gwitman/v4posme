<?php
//posme:2026-12-06
namespace App\Controllers;

/**
 * Membresias GYM (transaccion MEMBRESIA, componente tb_transaction_master_membership).
 * La logica de negocio (pagado hasta, cambio de plan, facturacion) esta en core_web_membership.
 */
class app_sales_membership extends _BaseController
{
    const COMPONENT_MEMBERSHIP = "tb_transaction_master_membership";

    function edit()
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

                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "edit", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE)
                    throw new \Exception(NOT_ALL_EDIT);
            }

            $companyID           = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "companyID");//--finuri
            $transactionID       = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionID");//--finuri
            $transactionMasterID = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionMasterID");//--finuri
            $branchID            = $dataSession["user"]->branchID;
            $roleID              = $dataSession["role"]->roleID;

            if ((!$companyID || !$transactionID || !$transactionMasterID)) {
                return $this->response->redirect(base_url() . "/" . 'app_sales_membership/add');
            }

            $objComponentMembership = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_MEMBERSHIP);
            if (!$objComponentMembership)
                throw new \Exception("EL COMPONENTE '" . self::COMPONENT_MEMBERSHIP . "' NO EXISTE...");

            $objComponentCustomer = $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
            if (!$objComponentCustomer)
                throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");

            $objTM = $this->Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
            if (!$objTM)
                throw new \Exception("NO SE ENCONTRO LA MEMBRESIA");

            $objTM->transactionOn  = date_format(date_create($objTM->transactionOn), "Y-m-d");
            $objTM->transactionOn2 = empty($objTM->transactionOn2) ? $objTM->transactionOn : date_format(date_create($objTM->transactionOn2), "Y-m-d");

            $dataView["objTransactionMaster"]   = $objTM;
            $dataView["objListCurrency"]        = $this->Company_Currency_Model->getByCompany($companyID);
            $dataView["objCurrency"]            = $this->core_web_currency->getCurrencyDefault($companyID);
            $dataView["companyID"]              = $dataSession["user"]->companyID;
            $dataView["userID"]                 = $dataSession["user"]->userID;
            $dataView["userName"]               = $dataSession["user"]->nickname;
            $dataView["roleID"]                 = $dataSession["role"]->roleID;
            $dataView["roleName"]               = $dataSession["role"]->name;
            $dataView["branchID"]               = $dataSession["branch"]->branchID;
            $dataView["branchName"]             = $dataSession["branch"]->name;
            $dataView["objComponentMembership"] = $objComponentMembership;
            $dataView["objComponentCustomer"]   = $objComponentCustomer;
            $dataView["objListWorkflowStage"]   = $this->core_web_workflow->getWorkflowStageByStageInit(self::COMPONENT_MEMBERSHIP, "statusID", $objTM->statusID, $companyID, $branchID, $roleID);
            $dataView["objListMembershipType"]  = $this->core_web_membership->getMembershipTypes($companyID);
            $dataView["objMembershipType"]      = $this->core_web_membership->getMembershipType($companyID, $objTM->periodPay);
            $dataView["membershipClassName"]    = $this->core_web_membership->getMembershipClassName($objTM->classID);
            $dataView["objPayer"]               = $this->Customer_Model->get_rowByEntity($companyID, $objTM->entityID);
            $dataView["objBeneficiary"]         = $this->Customer_Model->get_rowByEntity($companyID, $objTM->entityIDSecondary);
            $dataView["objPreviousMembership"]  = ((int)$objTM->reference3 > 0) ? $this->Transaction_Master_Model->get_rowByTransactionMasterID($companyID, (int)$objTM->reference3) : null;
            $dataView["objLastInvoice"]         = ((int)$objTM->reference1 > 0) ? $this->Transaction_Master_Model->get_rowByTransactionMasterID($companyID, (int)$objTM->reference1) : null;
            $dataView["objMembershipStatus"]    = $this->core_web_membership->getStatus($companyID, $objTM->entityIDSecondary, date("Y-m-d"));
            $dataView["useMobile"]              = $dataSession["user"]->useMobile;

            //Renderizar Resultado
            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_sales_membership/edit_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_sales_membership/edit_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_sales_membership/edit_script', $dataView);//--finview
            $dataSession["footer"]       = "";
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

    function delete()
    {
        $db = null;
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

                $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), "delete", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE)
                    throw new \Exception(NOT_ALL_DELETE);
            }

            $companyID           = /*inicio get post*/ $this->request->getPost("companyID");
            $transactionID       = /*inicio get post*/ $this->request->getPost("transactionID");
            $transactionMasterID = /*inicio get post*/ $this->request->getPost("transactionMasterID");

            if ((!$companyID || !$transactionID || !$transactionMasterID))
                throw new \Exception(NOT_PARAMETER);

            $objTM = $this->Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
            if (!$objTM)
                throw new \Exception("NO SE ENCONTRO LA MEMBRESIA");

            if ($resultPermission == PERMISSION_ME && ($objTM->createdBy != $dataSession["user"]->userID))
                throw new \Exception(NOT_DELETE);

            if ($this->core_web_accounting->cycleIsCloseByDate($companyID, $objTM->transactionOn))
                throw new \Exception("EL DOCUMENTO NO PUEDE ELIMINARSE, EL CICLO CONTABLE ESTA CERRADO");

            if (!$this->core_web_workflow->validateWorkflowStage(self::COMPONENT_MEMBERSHIP, "statusID", $objTM->statusID, COMMAND_ELIMINABLE, $dataSession["user"]->companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID))
                throw new \Exception(NOT_WORKFLOW_DELETE);

            //Una membresia que ya facturo se anula, no se elimina
            if ((int)$objTM->reference1 > 0)
                throw new \Exception("LA MEMBRESIA YA TIENE FACTURAS, CAMBIE SU ESTADO A ANULADA EN LUGAR DE ELIMINARLA");

            $db = db_connect();
            $db->transBegin();
            $this->Transaction_Master_Model->delete_app_posme($companyID, $transactionID, $transactionMasterID);
            $db->transCommit();

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS
            ));//--finjson
        } catch (\Exception $ex) {
            $this->rollbackIfActive($db);
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getLine() . " " . $ex->getMessage()
            ));//--finjson
        }
    }

    function updateElement($dataSession)
    {
        $db = null;
        try {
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

            $branchID            = $dataSession["user"]->branchID;
            $roleID              = $dataSession["role"]->roleID;
            $companyID           = $dataSession["user"]->companyID;
            $userID              = $dataSession["user"]->userID;
            $transactionID       = /*inicio get post*/ $this->request->getPost("txtTransactionID");
            $transactionMasterID = /*inicio get post*/ $this->request->getPost("txtTransactionMasterID");
            $newStatusID         = (int)/*inicio get post*/ $this->request->getPost("txtStatusID");
            $objTM               = $this->Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
            if (!$objTM)
                throw new \Exception("NO SE ENCONTRO LA MEMBRESIA");

            //Validar Edicion por el Usuario
            if ($resultPermission == PERMISSION_ME && ($objTM->createdBy != $userID))
                throw new \Exception(NOT_EDIT);

            //Validar si el estado permite editar
            if (!$this->core_web_workflow->validateWorkflowStage(self::COMPONENT_MEMBERSHIP, "statusID", $objTM->statusID, COMMAND_EDITABLE_TOTAL, $companyID, $branchID, $roleID))
                throw new \Exception(NOT_WORKFLOW_EDIT);

            if ($this->core_web_accounting->cycleIsCloseByDate($companyID, $objTM->transactionOn))
                throw new \Exception("EL DOCUMENTO NO PUEDE ACTUALIZARCE, EL CICLO CONTABLE ESTA CERRADO");

            $oldIsApplicable = $this->core_web_workflow->validateWorkflowStage(self::COMPONENT_MEMBERSHIP, "statusID", $objTM->statusID, COMMAND_APLICABLE, $companyID, $branchID, $roleID);
            $newIsApplicable = $this->core_web_workflow->validateWorkflowStage(self::COMPONENT_MEMBERSHIP, "statusID", $newStatusID, COMMAND_APLICABLE, $companyID, $branchID, $roleID);
            $applyNow        = ($newIsApplicable && !$oldIsApplicable);

            //Fechas de inicio y de pago (pagado hasta): editables en cualquier estado editable
            //Solo se toma como fecha de pago manual si el usuario la cambio (si no, al aplicar se hereda del plan anterior)
            $postMembership = $this->getPostMembership();
            if (substr(trim((string)$postMembership["paidUntil"]), 0, 10) == $this->core_web_membership->getPaidUntil($objTM))
                $postMembership["paidUntil"] = "";

            //Edicion total valida todo; si el estado solo permite workflow, se validan solo las fechas
            $onlyWorkflow = $this->core_web_workflow->validateWorkflowStage(self::COMPONENT_MEMBERSHIP, "statusID", $objTM->statusID, COMMAND_EDITABLE, $companyID, $branchID, $roleID);
            $param        = $onlyWorkflow
                ? $this->core_web_membership->validateMembershipDates($postMembership["transactionOn"], $postMembership["paidUntil"])
                : $this->core_web_membership->validateMembership($companyID, $postMembership);
            $paidUntilChanged = ($param["paidUntil"] != "");
            if ($this->core_web_accounting->cycleIsCloseByDate($companyID, $param["transactionOn"]))
                throw new \Exception("EL DOCUMENTO NO PUEDE ACTUALIZARCE, EL CICLO CONTABLE DE LA NUEVA FECHA ESTA CERRADO");

            $db = db_connect();
            $db->transBegin();

            //El Estado solo permite editar el workflow y las fechas
            if ($onlyWorkflow) {
                $objTMNew                  = array();
                $objTMNew["transactionOn"] = $param["transactionOn"];
                if ($paidUntilChanged)
                    $objTMNew["transactionOn2"] = $param["paidUntil"];

                if (!$applyNow) {
                    $objTMNew["statusID"]         = $newStatusID;
                    $objTMNew["statusIDChangeOn"] = date("Y-m-d H:i:s");
                    if (!$newIsApplicable)
                        $objTMNew["isApplied"] = 0;
                }
                $this->Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objTMNew);
            } else {
                $objTMNew                      = array();
                $objTMNew["entityID"]          = $param["entityID"];
                $objTMNew["entityIDSecondary"] = $param["entityIDSecondary"];
                $objTMNew["classID"]           = $param["classID"];
                $objTMNew["periodPay"]         = $param["periodPay"];
                $objTMNew["amount"]            = $param["amount"];
                $objTMNew["currencyID"]        = $param["currencyID"];
                $objTMNew["transactionOn"]     = $param["transactionOn"];
                $objTMNew["note"]              = $param["note"];

                //Pagado hasta: el digitado por el usuario; si no lo cambio y no esta aplicada, la fecha de inicio
                if ($paidUntilChanged)
                    $objTMNew["transactionOn2"] = $param["paidUntil"];
                else if (!$oldIsApplicable)
                    $objTMNew["transactionOn2"] = $param["transactionOn"];

                if (!$applyNow) {
                    $objTMNew["statusID"]         = $newStatusID;
                    $objTMNew["statusIDChangeOn"] = date("Y-m-d H:i:s");
                }
                $this->Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objTMNew);
            }

            //Aplicar: hereda pagado hasta del plan anterior (salvo fecha de pago digitada) y anula las anteriores
            if ($applyNow)
                $this->core_web_membership->applyMembership($dataSession, $companyID, $transactionID, $transactionMasterID, $newStatusID, $paidUntilChanged ? $param["paidUntil"] : "");

            $db->transCommit();

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(array(
                    'error'   => false,
                    'message' => SUCCESS,
                    'data'    => array(
                        'transactionID'       => (int)$transactionID,
                        'transactionMasterID' => (int)$transactionMasterID
                    )
                ));//--finjson
            }

            $this->core_web_notification->set_message(false, SUCCESS);
            $this->response->redirect(base_url() . "/" . 'app_sales_membership/edit/companyID/' . $companyID . "/transactionID/" . $transactionID . "/transactionMasterID/" . $transactionMasterID);
        } catch (\Exception $ex) {
            $this->rollbackIfActive($db);
            return $this->renderErrorOrJson($dataSession, $ex);
        }
    }

    function insertElement($dataSession)
    {
        $db = null;
        try {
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

            $this->core_web_permission->getValueLicense($dataSession["user"]->companyID, get_class($this) . "/" . "index");
            $companyID = $dataSession["user"]->companyID;

            $objComponentMembership = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_MEMBERSHIP);
            if (!$objComponentMembership)
                throw new \Exception("EL COMPONENTE '" . self::COMPONENT_MEMBERSHIP . "' NO EXISTE...");

            $param             = $this->getPostMembership();
            $param["statusID"] = (int)/*inicio get post*/ $this->request->getPost("txtStatusID");

            if ($this->core_web_accounting->cycleIsCloseByDate($companyID, $param["transactionOn"]))
                throw new \Exception("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO");

            $db = db_connect();
            $db->transBegin();
            $result = $this->core_web_membership->createMembership($dataSession, $param);

            //Crear la Carpeta para almacenar los Archivos del Documento
            $pathFolder = PATH_FILE_OF_APP . "/company_" . $companyID . "/component_" . $objComponentMembership->componentID . "/component_item_" . $result["transactionMasterID"];
            if (!file_exists($pathFolder))
                mkdir($pathFolder, 0700, true);

            $db->transCommit();

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(array(
                    'error'   => false,
                    'message' => SUCCESS,
                    'data'    => $result
                ));//--finjson
            }

            $this->core_web_notification->set_message(false, SUCCESS);
            $this->response->redirect(base_url() . "/" . 'app_sales_membership/edit/companyID/' . $companyID . "/transactionID/" . $result["transactionID"] . "/transactionMasterID/" . $result["transactionMasterID"]);
        } catch (\Exception $ex) {
            $this->rollbackIfActive($db);
            return $this->renderErrorOrJson($dataSession, $ex);
        }
    }

    function save($mode = "")
    {
        $mode = helper_SegmentsByIndex($this->uri->getSegments(), 1, $mode);
        try {
            //AUTENTICADO
            if (!$this->core_web_authentication->isAuthenticated())
                throw new \Exception(USER_NOT_AUTENTICATED);
            $dataSession = $this->session->get();

            //Validar Formulario
            $this->validation->setRule("txtStatusID", "Estado", "required");
            $this->validation->setRule("txtDate", "Fecha", "required");
            $this->validation->setRule("txtCustomerID", "Pagador", "required");
            $this->validation->setRule("txtCustomerIDSecondary", "Beneficiario", "required");
            $this->validation->setRule("txtClassID", "Tipo de membresia", "required");
            $this->validation->setRule("txtAmount", "Monto", "required");

            if (!$this->validation->withRequest($this->request)->run()) {
                $stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
                if ($this->request->isAJAX())
                    throw new \Exception($stringValidation);

                $this->core_web_notification->set_message(true, $stringValidation);
                return $this->response->redirect(base_url() . "/" . 'app_sales_membership/add');
            }

            //Guardar o Editar Registro
            if ($mode == "new") {
                return $this->insertElement($dataSession);
            } else if ($mode == "edit") {
                return $this->updateElement($dataSession);
            } else {
                $stringValidation = "El modo de operacion no es correcto (new|edit)";
                if ($this->request->isAJAX())
                    throw new \Exception($stringValidation);

                $this->core_web_notification->set_message(true, $stringValidation);
                return $this->response->redirect(base_url() . "/" . 'app_sales_membership/add');
            }
        } catch (\Exception $ex) {
            return $this->renderErrorOrJson(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

    function add()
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

            $companyID = $dataSession["user"]->companyID;
            $branchID  = $dataSession["user"]->branchID;
            $roleID    = $dataSession["role"]->roleID;

            $objComponentMembership = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_MEMBERSHIP);
            if (!$objComponentMembership)
                throw new \Exception("EL COMPONENTE '" . self::COMPONENT_MEMBERSHIP . "' NO EXISTE...");

            $objComponentCustomer = $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
            if (!$objComponentCustomer)
                throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");

            $customerDefault = $this->core_web_parameter->getParameter("INVOICE_BILLING_CLIENTDEFAULT", $companyID);

            $dataView["objListCurrency"]        = $this->Company_Currency_Model->getByCompany($companyID);
            $dataView["objCurrency"]            = $this->core_web_currency->getCurrencyDefault($companyID);
            $dataView["companyID"]              = $dataSession["user"]->companyID;
            $dataView["userID"]                 = $dataSession["user"]->userID;
            $dataView["userName"]               = $dataSession["user"]->nickname;
            $dataView["roleID"]                 = $dataSession["role"]->roleID;
            $dataView["roleName"]               = $dataSession["role"]->name;
            $dataView["branchID"]               = $dataSession["branch"]->branchID;
            $dataView["branchName"]             = $dataSession["branch"]->name;
            $dataView["objComponentMembership"] = $objComponentMembership;
            $dataView["objComponentCustomer"]   = $objComponentCustomer;
            $dataView["objListWorkflowStage"]   = $this->core_web_workflow->getWorkflowInitStage(self::COMPONENT_MEMBERSHIP, "statusID", $companyID, $branchID, $roleID);
            $dataView["objListMembershipType"]  = $this->core_web_membership->getMembershipTypes($companyID);
            $dataView["objListMembershipClass"] = $this->core_web_membership->getMembershipClasses($companyID);
            $dataView["objCustomerDefault"]     = $this->Customer_Model->get_rowByCode($companyID, $customerDefault->value);
            $dataView["objNaturalDefault"]      = $dataView["objCustomerDefault"] ? $this->Natural_Model->get_rowByPK($companyID, $dataView["objCustomerDefault"]->branchID, $dataView["objCustomerDefault"]->entityID) : null;
            $dataView["dateToday"]              = date("Y-m-d");
            $dataView["useMobile"]              = $dataSession["user"]->useMobile;

            //Renderizar Resultado
            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_sales_membership/news_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_sales_membership/news_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_sales_membership/news_script', $dataView);//--finview
            $dataSession["footer"]       = "";
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
        }
    }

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

            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_MEMBERSHIP);
            if (!$objComponent)
                throw new \Exception("EL COMPONENTE '" . self::COMPONENT_MEMBERSHIP . "' NO EXISTE...");

            //Vista por defecto PC
            if ($dataViewID == null and !$this->request->getUserAgent()->isMobile()) {
                $targetComponentID        = 0;
                $parameter["{companyID}"] = $this->session->get('user')->companyID;
                $dataViewData             = $this->core_web_view->getViewDefault($this->session->get('user'), $objComponent->componentID, CALLERID_LIST, $targetComponentID, $resultPermission, $parameter);
                $dataViewRender           = $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
            }
            //Vista por defecto MOBILE
            else if ($this->request->getUserAgent()->isMobile()) {
                $parameter["{companyID}"] = $this->session->get('user')->companyID;
                $dataViewData             = $this->core_web_view->getViewByName($this->session->get('user'), $objComponent->componentID, "DEFAULT_MOBILE_LISTA_MEMBRESIAS", CALLERID_LIST, $resultPermission, $parameter);
                $dataViewRender           = $this->core_web_view->renderGreedMobile($dataViewData, 'ListView', "fnTableSelectedRow");
            }
            //Vista Por Id
            else {
                $parameter["{companyID}"] = $this->session->get('user')->companyID;
                $dataViewData             = $this->core_web_view->getViewBy_DataViewID($this->session->get('user'), $objComponent->componentID, $dataViewID, CALLERID_LIST, $resultPermission, $parameter);
                $dataViewRender           = $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
            }

            //Renderizar Resultado
            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_sales_membership/list_head');//--finview
            $dataSession["footer"]       = /*--inicio view*/ view('app_sales_membership/list_footer');//--finview
            $dataSession["body"]         = $dataViewRender;
            $dataSession["script"]       = /*--inicio view*/ view('app_sales_membership/list_script');//--finview
            $dataSession["script"]       = $dataSession["script"] . $this->core_web_javascript->createVar("componentID", $objComponent->componentID);
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Exception $ex) {
            return $this->renderError(isset($dataSession) ? $dataSession : null, $ex);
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
     * JSON: tipos de membresia (con sequence y monto sugerido), clases, monedas y estados iniciales.
     */
    function getCatalogs()
    {
        try {
            $dataSession = $this->validateJsonAccess("index");
            $companyID   = $dataSession["user"]->companyID;

            $types = array();
            foreach ($this->core_web_membership->getMembershipTypes($companyID) as $objType) {
                if (!$objType)
                    continue;

                $suggested = $this->core_web_membership->getSuggestedAmount($companyID, $objType);
                $types[]   = array(
                    "catalogItemID"   => (int)$objType->catalogItemID,
                    "name"            => $objType->name,
                    "display"         => $objType->display,
                    "sequence"        => (int)$objType->sequence,
                    "itemNumber"      => $suggested["itemNumber"],
                    "itemName"        => $suggested["itemName"],
                    "suggestedAmount" => $suggested["suggestedAmount"]
                );
            }

            //Clases de membresia (catalogo classID: DEFAULT, GYM, TALLER)
            $classes = array();
            foreach ($this->core_web_membership->getMembershipClasses($companyID) as $objClass) {
                if (!$objClass)
                    continue;

                $classes[] = array(
                    "catalogItemID" => (int)$objClass->catalogItemID,
                    "name"          => $objClass->name,
                    "display"       => $objClass->display
                );
            }

            $currencies = array();
            $objListCurrency = $this->Company_Currency_Model->getByCompany($companyID);
            if ($objListCurrency) {
                foreach ($objListCurrency as $objCurrency) {
                    $currencies[] = array(
                        "currencyID" => (int)$objCurrency->currencyID,
                        "name"       => $objCurrency->name,
                        "simbol"     => $objCurrency->simbol
                    );
                }
            }

            $stages = array();
            $objListStage = $this->core_web_workflow->getWorkflowInitStage(self::COMPONENT_MEMBERSHIP, "statusID", $companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID);
            if ($objListStage) {
                foreach ($objListStage as $objStage) {
                    if ($objStage)
                        $stages[] = array("workflowStageID" => (int)$objStage->workflowStageID, "name" => $objStage->name);
                }
            }

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "types"             => $types,
                    "classes"           => $classes,
                    "currencies"        => $currencies,
                    "currencyDefaultID" => (int)$this->core_web_currency->getCurrencyDefault($companyID)->currencyID,
                    "stages"            => $stages,
                    "today"             => date("Y-m-d")
                )
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {entityIDSecondary}: estado de la membresia vigente del beneficiario.
     */
    function getMembershipByBeneficiary()
    {
        try {
            $dataSession       = $this->validateJsonAccess("index");
            $entityIDSecondary = (int)/*inicio get post*/ $this->request->getPost("entityIDSecondary");
            if ($entityIDSecondary <= 0)
                throw new \Exception(NOT_PARAMETER);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $this->core_web_membership->getStatus($dataSession["user"]->companyID, $entityIDSecondary, date("Y-m-d"))
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {entityID}: membresias que paga un cliente.
     */
    function getMembershipByPayer()
    {
        try {
            $dataSession = $this->validateJsonAccess("index");
            $entityID    = (int)/*inicio get post*/ $this->request->getPost("entityID");
            if ($entityID <= 0)
                throw new \Exception(NOT_PARAMETER);

            $companyID     = $dataSession["user"]->companyID;
            $transactionID = $this->core_web_membership->getTransactionIDMembership($companyID);
            $objList       = $this->Transaction_Master_Model->get_rowMembershipByPayer($companyID, $transactionID, $entityID);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "payer"       => array("entityID" => $entityID, "name" => $this->core_web_membership->getEntityName($companyID, $entityID), "customerNumber" => $this->core_web_membership->getEntityNumber($companyID, $entityID)),
                    "memberships" => $objList ? $objList : array(),
                    "overdue"     => $this->core_web_membership->getOverdue($entityID)
                )
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {transactionMasterID, periods}: resumen del cobro anticipado (no modifica nada).
     * Respuesta data: ver core_web_membership::buildAdvanceCharge.
     */
    function getAdvanceChargePreview()
    {
        try {
            $dataSession         = $this->validateJsonAccess("edit");
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            $periods             = (int)/*inicio get post*/ $this->request->getPost("periods");
            if ($transactionMasterID <= 0)
                throw new \Exception(NOT_PARAMETER);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $this->core_web_membership->getAdvanceChargePreview($dataSession["user"]->companyID, $transactionMasterID, $periods, date("Y-m-d"))
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {transactionMasterID, periods, paidUntilExpected}: cobro anticipado de la membresia.
     * Genera UNA factura de credito por los N periodos (igual que la asistencia) y adelanta pagado hasta.
     * Respuesta data: {transactionID, transactionMasterID, transactionNumber, amount, periodStart, periodEnd, paidUntil}
     */
    function generateAdvanceCharge()
    {
        $db = null;
        try {
            $dataSession         = $this->validateJsonAccess("edit");
            $companyID           = $dataSession["user"]->companyID;
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            $periods             = (int)/*inicio get post*/ $this->request->getPost("periods");
            $paidUntilExpected   = trim((string)/*inicio get post*/ $this->request->getPost("paidUntilExpected"));
            $hoy                 = date("Y-m-d");
            //paidUntilExpected obligatorio: es la proteccion contra cobros duplicados
            if ($transactionMasterID <= 0 || $paidUntilExpected == "")
                throw new \Exception(NOT_PARAMETER);

            $this->core_web_permission->getValueLicense($companyID, get_class($this) . "/" . "index");
            if ($this->core_web_accounting->cycleIsCloseByDate($companyID, $hoy))
                throw new \Exception("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO");

            //Todo o nada: factura + actualizacion de la membresia
            $db = db_connect();
            $db->transBegin();
            $result = $this->core_web_membership->processAdvanceCharge($dataSession, $companyID, $dataSession["user"]->branchID, $transactionMasterID, $periods, $hoy, $paidUntilExpected);
            $db->transCommit();

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "transactionID"       => (int)$result["invoice"]["transactionID"],
                    "transactionMasterID" => (int)$result["invoice"]["transactionMasterID"],
                    "transactionNumber"   => $result["invoice"]["transactionNumber"],
                    "amount"              => $result["amountTotal"],
                    "periodStart"         => $result["period"]["start"],
                    "periodEnd"           => $result["period"]["end"],
                    "paidUntil"           => $result["paidUntilNew"]
                )
            ));//--finjson
        } catch (\Exception $ex) {
            $this->rollbackIfActive($db);
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {transactionMasterID, entityID (opcional)}: destinatarios y mensaje de cobro sugerido para la
     * notificacion manual por WhatsApp. El mensaje sale de tb_company_page_setting (tipo de la compania y luego demo,
     * elemento gymMembershipNotificationTemplate); si no hay registro se usa la plantilla por defecto.
     * Respuesta data: ver core_web_membership::getManualNotification.
     */
    function getNotificationPreview()
    {
        try {
            $dataSession         = $this->validateJsonAccess("edit");
            $companyID           = $dataSession["user"]->companyID;
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            $entityID            = (int)/*inicio get post*/ $this->request->getPost("entityID");
            if ($transactionMasterID <= 0)
                throw new \Exception(NOT_PARAMETER);

            $objCompany  = $this->Company_Model->get_rowByPK($companyID);
            $companyType = $objCompany ? $objCompany->type : "";
            $companyName = $objCompany ? $objCompany->name : "";

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $this->core_web_membership->getManualNotification($companyID, $transactionMasterID, $this->getNotificationTemplate($companyType), $companyName, date("Y-m-d"), $entityID)
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {transactionMasterID, phone, message}: envia en el momento la notificacion manual por WhatsApp.
     * Se envia aunque el cliente no acepte cobro por WhatsApp (allowWhatsappCollection = 0): lo decide el usuario.
     * No incrementa ningun contador ni toca reference4 (control del envio automatico).
     * Respuesta data: {phone, provider, messageId}
     */
    function sendNotification()
    {
        try {
            $dataSession         = $this->validateJsonAccess("edit");
            $companyID           = $dataSession["user"]->companyID;
            $transactionMasterID = (int)/*inicio get post*/ $this->request->getPost("transactionMasterID");
            $phone               = $this->core_web_membership->normalizeReminderPhone(/*inicio get post*/ $this->request->getPost("phone"));
            $message             = trim((string)/*inicio get post*/ $this->request->getPost("message"));
            if ($transactionMasterID <= 0)
                throw new \Exception(NOT_PARAMETER);
            if ($phone == "")
                throw new \Exception("EL TELEFONO DEL DESTINATARIO NO ES VALIDO");
            if ($message == "")
                throw new \Exception("ESCRIBA EL MENSAJE A ENVIAR");

            //La membresia debe existir en la compania del usuario
            $transactionID = $this->core_web_membership->getTransactionIDMembership($companyID);
            if (!$this->Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID))
                throw new \Exception("LA MEMBRESIA NO EXISTE");

            $result = $this->core_web_whatsap->sendWhatsapp($companyID, $phone, $message);
            if (!$result["success"])
                throw new \Exception("NO SE PUDO ENVIAR EL WHATSAPP: " . $result["error"]);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "phone"     => $phone,
                    "provider"  => $result["provider"],
                    "messageId" => $result["messageId"]
                )
            ));//--finjson
        } catch (\Exception $ex) {
            return $this->jsonError($ex);
        }
    }

    /**
     * Plantilla del mensaje de cobro manual (tb_company_page_setting): tipo de la compania, luego demo; vacio si no hay.
     * Se usa getBahavioDB directo para que ninguna clave default_ de los helpers impida leer la BD.
     * @param string $companyType
     * @return string
     */
    private function getNotificationTemplate($companyType)
    {
        $template = trim((string)getBahavioDB($companyType, "app_sales_membership", "gymMembershipNotificationTemplate", ""));
        if ($template == "")
            $template = trim((string)getBahavioDB("demo", "app_sales_membership", "gymMembershipNotificationTemplate", ""));

        return $template;
    }

    /**
     * JSON POST {entityID, entityIDSecondary, classID (clase), periodPay (tipo), amount, currencyID, transactionOn, note}:
     * crea y aplica la membresia (cambio de plan automatico).
     * Respuesta data: {transactionID, transactionMasterID, transactionNumber, paidUntil, previousTransactionMasterID}
     */
    function saveJson()
    {
        $db = null;
        try {
            $dataSession = $this->validateJsonAccess("add");
            $companyID   = $dataSession["user"]->companyID;
            $this->core_web_permission->getValueLicense($companyID, get_class($this) . "/" . "index");

            $param = array(
                "entityID"          => /*inicio get post*/ $this->request->getPost("entityID"),
                "entityIDSecondary" => /*inicio get post*/ $this->request->getPost("entityIDSecondary"),
                "classID"           => /*inicio get post*/ $this->request->getPost("classID"),
                "periodPay"         => /*inicio get post*/ $this->request->getPost("periodPay"),
                "amount"            => /*inicio get post*/ $this->request->getPost("amount"),
                "currencyID"        => /*inicio get post*/ $this->request->getPost("currencyID"),
                "transactionOn"     => /*inicio get post*/ $this->request->getPost("transactionOn"),
                "paidUntil"         => /*inicio get post*/ $this->request->getPost("paidUntil"),
                "note"              => /*inicio get post*/ $this->request->getPost("note"),
                "statusID"          => 0
            );

            if ($this->core_web_accounting->cycleIsCloseByDate($companyID, $param["transactionOn"]))
                throw new \Exception("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO");

            $objComponentMembership = $this->core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_MEMBERSHIP);
            if (!$objComponentMembership)
                throw new \Exception("EL COMPONENTE '" . self::COMPONENT_MEMBERSHIP . "' NO EXISTE...");

            $db = db_connect();
            $db->transBegin();
            $result = $this->core_web_membership->createMembership($dataSession, $param);

            $pathFolder = PATH_FILE_OF_APP . "/company_" . $companyID . "/component_" . $objComponentMembership->componentID . "/component_item_" . $result["transactionMasterID"];
            if (!file_exists($pathFolder))
                mkdir($pathFolder, 0700, true);

            $db->transCommit();

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    "transactionID"               => $result["transactionID"],
                    "transactionMasterID"         => $result["transactionMasterID"],
                    "transactionNumber"           => $result["transactionNumber"],
                    "paidUntil"                   => $result["paidUntil"],
                    "previousTransactionMasterID" => $result["previousTransactionMasterID"]
                )
            ));//--finjson
        } catch (\Exception $ex) {
            $this->rollbackIfActive($db);
            return $this->jsonError($ex);
        }
    }

    /**
     * JSON POST {q, limit}: busqueda ligera de clientes por nombre, codigo, cedula o telefono.
     */
    function searchEntity()
    {
        try {
            $dataSession = $this->validateJsonAccess("index");
            $search      = trim((string)/*inicio get post*/ $this->request->getPost("q"));
            $limit       = (int)/*inicio get post*/ $this->request->getPost("limit");
            $limit       = $limit > 0 ? $limit : 20;
            $data        = array();

            if ($search != "") {
                $objList = $this->Customer_Model->get_rowBySearchLight($dataSession["user"]->companyID, $search, $limit);
                if ($objList) {
                    foreach ($objList as $objCustomer) {
                        $data[] = array(
                            "entityID"       => (int)$objCustomer->entityID,
                            "branchID"       => (int)$objCustomer->branchID,
                            "customerNumber" => $objCustomer->customerNumber,
                            "identification" => $objCustomer->identification,
                            "phoneNumber"    => $objCustomer->phoneNumber,
                            "name"           => trim($objCustomer->firstName . " " . $objCustomer->lastName)
                        );
                    }
                }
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

    /*********************************************************************/
    /* Apoyo (privados: no requieren ruta)                               */
    /*********************************************************************/

    /**
     * Autenticacion y permiso para los endpoints JSON.
     * @param string $command index|add|edit|delete
     * @return array dataSession
     */
    private function validateJsonAccess($command)
    {
        if (!$this->core_web_authentication->isAuthenticated())
            throw new \Exception(USER_NOT_AUTENTICATED);
        $dataSession = $this->session->get();

        if (APP_NEED_AUTHENTICATION == true) {
            $permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
            if (!$permited)
                throw new \Exception(NOT_ACCESS_CONTROL);

            $resultPermission = $this->core_web_permission->urlPermissionCmd(get_class($this), $command, URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
            if ($resultPermission == PERMISSION_NONE)
                throw new \Exception($command == "add" ? NOT_ALL_INSERT : NOT_ACCESS_FUNCTION);
        }

        return $dataSession;
    }

    /**
     * Datos de la membresia enviados por el formulario clasico.
     * @return array
     */
    private function getPostMembership()
    {
        return array(
            "entityID"          => /*inicio get post*/ $this->request->getPost("txtCustomerID"),
            "entityIDSecondary" => /*inicio get post*/ $this->request->getPost("txtCustomerIDSecondary"),
            "classID"           => /*inicio get post*/ $this->request->getPost("txtClassID"),
            "periodPay"         => /*inicio get post*/ $this->request->getPost("txtPeriodPay"),
            "amount"            => /*inicio get post*/ $this->request->getPost("txtAmount"),
            "currencyID"        => /*inicio get post*/ $this->request->getPost("txtCurrencyID"),
            "transactionOn"     => /*inicio get post*/ $this->request->getPost("txtDate"),
            "paidUntil"         => /*inicio get post*/ $this->request->getPost("txtDate2"),
            "note"              => /*inicio get post*/ $this->request->getPost("txtNote")
        );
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
