<?php
//posme:2025-01-16
namespace App\Controllers;

use Exception;

class app_planilla_leave extends _BaseController
{

    function index($dataViewID = null)
    {
        try {
            //AUTENTICADO
            if (!$this->core_web_authentication->isAuthenticated()) {
                throw new Exception(USER_NOT_AUTENTICATED);
            }

            $dataSession = $this->session->get();

            //PERSMISO SOBRE LA FUNCION
            if (APP_NEED_AUTHENTICATION == true) {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

                if (!$permited) {
                    throw new Exception(NOT_ACCESS_CONTROL);
                }

                $resultPermission        = $this->core_web_permission->urlPermissionCmd(get_class($this), "index", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
                if ($resultPermission == PERMISSION_NONE) {
                    throw new Exception(NOT_ACCESS_FUNCTION);
                }
            }

            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_leave");
            if (!$objComponent) {
                throw new Exception("00409 EL COMPONENTE 'tb_transaction_master_leave' NO EXISTE");
            }

            //Vista por defecto 
           if ($dataViewID == null || $dataViewID == "null") 
           {
                $targetComponentID           = $this->session->get('company')->flavorID;
                $parameter["{companyID}"]    = $this->session->get('user')->companyID;
                $dataViewData                = $this->core_web_view->getViewDefault($this->session->get('user'), $objComponent->componentID, CALLERID_LIST, $targetComponentID, $resultPermission, $parameter);


                if (!$dataViewData) {
                    $targetComponentID           = 0;
                    $parameter["{companyID}"]    = $this->session->get('user')->companyID;
                    $dataViewData                = $this->core_web_view->getViewDefault($this->session->get('user'), $objComponent->componentID, CALLERID_LIST, $targetComponentID, $resultPermission, $parameter);
                }

                if ($dataSession["user"]->useMobile == 1 || $this->request->getUserAgent()->isMobile()) {
                    $dataViewRender                = $this->core_web_view->renderGreedWithHtmlInFildMobile($dataViewData, 'ListView', "fnTableSelectedRow");
                } else {
                    $dataViewRender                = $this->core_web_view->renderGreedWithHtmlInFild($dataViewData, 'ListView', "fnTableSelectedRow");
                }
            }
            //Otra vista
            else 
            {
                $parameter["{companyID}"]    = $this->session->get('user')->companyID;
                $dataViewData                = $this->core_web_view->getViewBy_DataViewID($this->session->get('user'), $objComponent->componentID, $dataViewID, CALLERID_LIST, $resultPermission, $parameter);

                if ($dataSession["user"]->useMobile == 1 || $this->request->getUserAgent()->isMobile()) {
                    $dataViewRender                = $this->core_web_view->renderGreedMobile($dataViewData, 'ListView', "fnTableSelectedRow");
                } else {
                    $dataViewRender                = $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
                }
            }

            //RENDERIZAR RESULTADO
            $dataSession["notification"]    = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]         = $this->core_web_notification->get_message();
            $dataSession["head"]            = view("app_planilla_leave/list_head");
            $dataSession["footer"]          = view("app_planilla_leave/list_footer");
            $dataSession["body"]            = $dataViewRender;
            $dataSession["script"]          = view("app_planilla_leave/list_script");
            $dataSession["script"]          = $dataSession["script"] . $this->core_web_javascript->createVar("componentID", $objComponent->componentID);
            return view("core_masterpage/default_masterpage", $dataSession);

        } catch (Exception $ex) {
            if (empty($dataSession)) {
                return redirect()->to(base_url("core_acount/login"));
            }

            $data["session"]   = $dataSession;
            $data["exception"] = $ex;
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
            $data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
            $resultView        = view("core_template/email_error_general", $data);

            return $resultView;
        }
    }

    function save($mode = "")
    {
        $mode = helper_SegmentsByIndex($this->uri->getSegments(),1,$mode);
        
        try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//Validar Formulario						
			$this->validation->setRule("txtEmployeeLeaveStatusID","Estado","required");
			
			//Validar Formulario
			if(!$this->validation->withRequest($this->request)->run()){
				$stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
				$this->core_web_notification->set_message(true,$stringValidation);
				$this->response->redirect(base_url()."/".'app_planilla_leave/add');
                return;			
            } 
			
			//Guardar o Editar Registro						
			if($mode == "new"){
				$this->insertElement($dataSession);
			}
			else if ($mode == "edit"){
				$this->updateElement($dataSession);
			}
			else{
				$stringValidation = "El modo de operacion no es correcto (new|edit)";
				$this->core_web_notification->set_message(true,$stringValidation);
				$this->response->redirect(base_url()."/".'app_planilla_leave/add');
				return;
			}
			
			
		}
		catch(Exception $ex){
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}
			
			$data["session"]   = $dataSession;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        = view("core_template/email_error_general",$data);
			
		    echo $resultView;
		}	
    }

    function add()
    {
        try
        {
            if(!$this->core_web_authentication->isAuthenticated())
            {
                throw new Exception(USER_NOT_AUTENTICATED);
            }

            $dataSession    = $this->session->get();

            if(APP_NEED_AUTHENTICATION == true)
            {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this),"add",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
                if(!$permited)
                throw new Exception(NOT_ACCESS_CONTROL);
                
                $resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"add",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                if ($resultPermission 	== PERMISSION_NONE)
                throw new Exception(NOT_ALL_INSERT);	
            }

            $objComponentEmployee	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
            {
                throw new Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
            }

            $companyID  = $dataSession["user"]->companyID; 

			$dataView["company"]				    = $dataSession["company"];
            $dataView["objComponentEmployee"]       = $objComponentEmployee;
			$dataView["objListWorkflowStage"]	    = $this->core_web_workflow->getWorkflowInitStage("tb_transaction_master_leave","statusID",$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID);
			$dataView["objListLeaveStatus"]	        = $this->core_web_catalog->getCatalogAllItem("tb_transaction_master_leave","classID",$companyID);

            //RENDERIZAR RESULTADO
            $dataSession["notification"]    = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]         = $this->core_web_notification->get_message();
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataSession["head"]            = view('app_planilla_leave/news_head',$dataView);
            $dataSession["body"]            = view('app_planilla_leave/news_body',$dataView);
            $dataSession["script"]          = view('app_planilla_leave/news_script', $dataView);
            $dataSession["footer"]          = "";
            return view('core_masterpage/default_masterpage', $dataSession);

        }catch(Exception $ex){
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}
			
			$data["session"]   = $dataSession;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        = view("core_template/email_error_general",$data);
			
		    return $resultView;
		}
    }

    function edit()
    {
        try
        {
            if(!$this->core_web_authentication->isAuthenticated())
            {
                throw new Exception(USER_NOT_AUTENTICATED);
            }

            $dataSession    = $this->session->get();

            if(APP_NEED_AUTHENTICATION == true)
            {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this),"edit",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
                if(!$permited)
                throw new Exception(NOT_ACCESS_CONTROL);
                
                $resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"edit",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                if ($resultPermission 	== PERMISSION_NONE)
                throw new Exception(NOT_ALL_INSERT);	
            }

            $companyID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"companyID");//--finuri
			$transactionID			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"transactionID");//--finuri
			$transactionMasterID	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"transactionMasterID");//--finuri
			$companyID 				= $dataSession["user"]->companyID;
			$branchID 				= $dataSession["user"]->branchID;
			$roleID 				= $dataSession["role"]->roleID;			
			$userID					= $dataSession["user"]->userID;
            

            $objComponentEmployee	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
            {
                throw new Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
            }

            if((!$companyID) || (!$transactionID) || (!$transactionMasterID)  )
			{ 
				$this->response->redirect(base_url()."/".'app_planilla_leave/add');	
			} 	

			$dataView["company"]                = $dataSession["company"];
            $dataView["objTM"]                  = $this->Transaction_Master_Model->get_rowByPk($companyID,$transactionID,$transactionMasterID);
            $dataView["objEmployee"]            = $this->Employee_Model->get_rowByPK($companyID, $branchID, $dataView["objTM"]->entityID);
            $dataView["objListNaturales"]       = $this->Natural_Model->get_rowByPk($companyID, $branchID, $dataView["objTM"]->entityID);
            $dataView["objCatalogItem"]         = $this->Catalog_Item_Model->get_rowByCatalogItemID($dataView["objEmployee"]->areaID);
            $dataView["objListWorkflowStage"]   = $this->core_web_workflow->getWorkflowStageByStageInitIncludeCurrent("tb_transaction_master_leave","statusID",$dataView["objTM"]->statusID,$companyID,$branchID,$roleID);
			$dataView["objListLeaveStatus"]     = $this->core_web_catalog->getCatalogAllItem("tb_transaction_master_leave","classID",$companyID);
            $dataView["objComponentEmployee"]   = $objComponentEmployee;

            //RENDERIZAR RESULTADO
            $dataSession["notification"]    = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]         = $this->core_web_notification->get_message();
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataSession["head"]            = view('app_planilla_leave/edit_head',$dataView);
            $dataSession["body"]            = view('app_planilla_leave/edit_body',$dataView);
            $dataSession["script"]          = view('app_planilla_leave/edit_script', $dataView);
            $dataSession["footer"]          = "";
            return view('core_masterpage/default_masterpage', $dataSession);

        }catch(Exception $ex){
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}
			
			$data["session"]   = $dataSession;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        = view("core_template/email_error_general",$data);
			
		    return $resultView;
		}
    }

    /**
     * Une la fecha y la hora del permiso para guardarlas en el mismo campo datetime.
     * Sin fecha devuelve null; sin hora (o con hora invalida) usa 00:00.
     * @param string $dateField nombre del campo POST con la fecha (yyyy-mm-dd)
     * @param string $timeField nombre del campo POST con la hora (HH:mm)
     * @return string|null fecha y hora en formato Y-m-d H:i:s
     */
    private function getLeaveDateTime($dateField, $timeField)
    {
        $date = trim((string)$this->request->getPost($dateField));
        $time = trim((string)$this->request->getPost($timeField));

        if ($date == "")
            return null;

        $date = explode(" ", $date)[0];
        if (!preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $time))
            $time = "00:00";

        return date("Y-m-d H:i:s", strtotime($date . " " . $time));
    }

    /**
     * Dias del permiso con decimales segun el horario del colaborador; se calculan en el servidor al guardar.
     * @param int         $companyID
     * @param int         $entityID colaborador
     * @param string|null $start    inicio Y-m-d H:i:s
     * @param string|null $end      fin Y-m-d H:i:s
     * @return float
     * @throws Exception si el permiso no cubre tiempo
     */
    private function getLeaveDays($companyID, $entityID, $start, $end)
    {
        $days = $this->core_web_rrhh_horas_datos->diasPermiso($companyID, (int)$entityID, $start, $end);
        if ($days <= 0)
            throw new Exception("EL PERMISO NO CUBRE TIEMPO DEL HORARIO DEL COLABORADOR, REVISE LAS FECHAS Y LAS HORAS");

        return $days;
    }

    /**
     * Devuelve en JSON los dias (con decimales) del permiso segun el horario del colaborador.
     * POST: txtEmployeeEntityID y las fechas y horas de inicio y fin del formulario.
     * @return \CodeIgniter\HTTP\ResponseInterface {error, message, days}
     */
    function calculateDays()
    {
        try{
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();

			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if(!$permited)
				throw new Exception(NOT_ACCESS_CONTROL);

				$resultPermission	= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new Exception(NOT_ACCESS_FUNCTION);
			}

			$days = $this->core_web_rrhh_horas_datos->diasPermiso(
				$dataSession["user"]->companyID,
				(int)$this->request->getPost("txtEmployeeEntityID"),
				$this->getLeaveDateTime("txtEmployeeLeaveStartDate","txtEmployeeLeaveStartTime"),
				$this->getLeaveDateTime("txtEmployeeLeaveEndDate","txtEmployeeLeaveEndTime")
			);

			return $this->response->setJSON(array(
				'error'   => false,
				'message' => SUCCESS,
				'days'    => $days
			));//--finjson
		}
		catch(Exception $ex){

			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine()." ".$ex->getMessage()
			));//--finjson
		}
    }

    /**
     * Descuenta del saldo de vacaciones (tb_employee.vacationBalanceDay) los dias del permiso cuando el
     * permiso pasa de un estado no aplicable a uno aplicable y su tipo es de vacaciones
     * (tb_catalog_item.reference1 = 'VACACIONES'). Si el saldo no alcanza lanza una excepcion.
     * Un permiso aplicado ya no es editable ni eliminable, por eso el saldo no se devuelve.
     * @param array  $dataSession Sesion del usuario
     * @param object $objTM       Permiso ya guardado (tb_transaction_master)
     * @param int    $oldStatusID Estado anterior (0 al crear)
     * @return void
     */
    private function leaveDiscountVacation($dataSession, $objTM, $oldStatusID)
    {
        if (!$objTM)
            return;

        $companyID = $dataSession["user"]->companyID;
        $branchID  = $dataSession["user"]->branchID;
        $roleID    = $dataSession["role"]->roleID;

        //Solo en la transicion hacia un estado aplicable
        $esAplicable = $this->core_web_workflow->validateWorkflowStage("tb_transaction_master_leave","statusID",$objTM->statusID,COMMAND_APLICABLE,$companyID,$branchID,$roleID);
        $eraAplicable = $oldStatusID ? $this->core_web_workflow->validateWorkflowStage("tb_transaction_master_leave","statusID",$oldStatusID,COMMAND_APLICABLE,$companyID,$branchID,$roleID) : false;
        if (!$esAplicable || $eraAplicable)
            return;

        //Solo los tipos marcados como vacaciones
        $objType = $objTM->areaID ? $this->Catalog_Item_Model->get_rowByCatalogItemID($objTM->areaID) : null;
        if (!$objType || strtoupper(trim((string)$objType->reference1)) !== "VACACIONES")
            return;

        $days = (float)$objTM->amount;
        if ($days <= 0)
            throw new Exception("INDIQUE LOS DIAS DE VACACIONES DEL PERMISO");

        $objEmployee = $this->Employee_Model->get_rowByEntityID($companyID, $objTM->entityID);
        if (!$objEmployee)
            throw new Exception("EL COLABORADOR DEL PERMISO NO EXISTE");

        $balance = (float)$objEmployee->vacationBalanceDay;
        if ($balance < $days)
            throw new Exception("EL COLABORADOR SOLO TIENE ".$balance." DIAS DE VACACIONES Y EL PERMISO ES DE ".$days." DIAS");

        $this->Employee_Model->update_app_posme($companyID, $objEmployee->branchID, $objEmployee->entityID, array("vacationBalanceDay" => $balance - $days));
    }

    function insertElement($dataSession)
    {
        try{
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"add",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"add",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new Exception(NOT_ALL_INSERT);	
			}
			
			$this->core_web_permission->getValueLicense($dataSession["user"]->companyID,get_class($this)."/"."index");
			//Obtener el Componente
            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_leave");
            if(!$objComponent)
            {
                throw new Exception("00409 EL COMPONENTE 'tb_transaction_master_leave' NO EXISTE");
            }

            $companyID                      = $dataSession["user"]->companyID;
            $branchID                       = $dataSession["user"]->branchID;

            //Recoger datos del registro
            $transactionID 					= $this->core_web_transaction->getTransactionID($dataSession["user"]->companyID,"tb_transaction_master_leave",0);
            $objTM["companyID"]             = $dataSession["user"]->companyID;
            $objTM["transactionNumber"]     = $this->core_web_counter->goNextNumber($dataSession["user"]->companyID, $dataSession["user"]->branchID,"tb_transaction_master_leave",0);
            $objTM["transactionID"]         = $transactionID;
            $objTM["branchID"]              = $dataSession["user"]->branchID;
            $objTM["transactionCausalID"]   = $this->core_web_transaction->getDefaultCausalID($objTM["companyID"],$objTM["transactionID"]);;
            $objTM["entityID"]              = $this->request->getPost("txtEmployeeEntityID");
            $objTM["transactionOn"]         = $this->getLeaveDateTime("txtEmployeeLeaveStartDate","txtEmployeeLeaveStartTime");
            $objTM["transactionOn2"]        = $this->getLeaveDateTime("txtEmployeeLeaveEndDate","txtEmployeeLeaveEndTime");
            $objTM["statusIDChangeOn"]      = date("Y-m-d H:m:s");
            $objTM["componentID"]           = $objComponent->componentID;
            $objTM["note"]                  = $this->request->getPost("txtEmployeeLeaveNote");
            $objTM["statusID"]              = $this->request->getPost("txtEmployeeLeaveStatusID");
            $objTM["amount"]                = $this->getLeaveDays($companyID,$objTM["entityID"],$objTM["transactionOn"],$objTM["transactionOn2"]);
            $objTM["nextVisit"]             = $this->request->getPost("txtEmployeeLeaveIntegrationDate");
            $objTM["areaID"]                = $this->request->getPost("txtEmployeeTypeLeave");
            $objTM["isActive"]              = 1;
            $this->core_web_auditoria->setAuditCreated($objTM, $dataSession, $this->request);
			
			$db =db_connect();
			$db->transStart();

			$transactionMasterID            = $this->Transaction_Master_Model->insert_app_posme($objTM);

			//Vacaciones: si se registra directamente aplicado se descuentan los dias del saldo del colaborador
			$objTMSaved = $this->Transaction_Master_Model->get_rowByPK($objTM["companyID"],$transactionID,$transactionMasterID);
			$this->leaveDiscountVacation($dataSession, $objTMSaved, 0);

			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_leave/edit/companyID/'.$dataSession["user"]->companyID.'/transactionID/'.$transactionID.'/transactionMasterID/'.$transactionMasterID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_settlement/add');	
			}
			
			
		}
		catch(Exception $ex){
			//Deshacer lo guardado si fallo dentro de la transaccion (ej. saldo de vacaciones insuficiente)
			if (isset($db)) {
				$db->transRollback();
			}
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}
			
			$data["session"]   = $dataSession;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        = view("core_template/email_error_general",$data);
			
		    echo $resultView;
		}
    }

    function updateElement($dataSession)
    {
        try{
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"edit",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"edit",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new Exception(NOT_ALL_INSERT);	
			}
			
			$this->core_web_permission->getValueLicense($dataSession["user"]->companyID,get_class($this)."/"."index");
			//Obtener el Componente
            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_leave");
            if(!$objComponent)
            {
                throw new Exception("00409 EL COMPONENTE 'tb_transaction_master_leave' NO EXISTE");
            }

            $companyID              = $dataSession["user"]->companyID;
            $branchID               = $dataSession["user"]->branchID;
			$transactionID			= $this->request->getPost("txtTransactionID");
			$transactionMasterID	= $this->request->getPost("txtTransactionMasterID");
			$objTransactionMaster   = $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
            $oldStatusID            = $objTransactionMaster->statusID;

            //Recoger datos del registro
            $objTMNew["entityID"]              = $this->request->getPost("txtEmployeeEntityID");
            $objTMNew["transactionOn"]         = $this->getLeaveDateTime("txtEmployeeLeaveStartDate","txtEmployeeLeaveStartTime");
            $objTMNew["transactionOn2"]        = $this->getLeaveDateTime("txtEmployeeLeaveEndDate","txtEmployeeLeaveEndTime");
            $objTMNew["statusIDChangeOn"]      = date("Y-m-d H:m:s");
            $objTMNew["componentID"]           = $objComponent->componentID;
            $objTMNew["note"]                  = $this->request->getPost("txtEmployeeLeaveNote");
            $objTMNew["statusID"]              = $this->request->getPost("txtEmployeeLeaveStatusID");
            $objTMNew["nextVisit"]             = $this->request->getPost("txtEmployeeLeaveIntegrationDate");
            $objTMNew["areaID"]                = $this->request->getPost("txtEmployeeTypeLeave");
            $objTMNew["isActive"]              = 1;

            //Validar si el estado permite editar
			if(!$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_leave","statusID",$objTransactionMaster->statusID,COMMAND_EDITABLE_TOTAL,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new Exception(NOT_WORKFLOW_EDIT);
			
			$db =db_connect();
			$db->transStart();

			if($this->core_web_workflow->validateWorkflowStage("tb_transaction_master_leave","statusID",$objTransactionMaster->statusID,COMMAND_EDITABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){
				$objTMNew								= array();
				$objTMNew["statusID"] 					= $this->request->getPost("txtEmployeeLeaveStatusID");						
				$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTMNew);
			}
			else{
				$objTMNew["amount"]						= $this->getLeaveDays($companyID,$objTMNew["entityID"],$objTMNew["transactionOn"],$objTMNew["transactionOn2"]);
				$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTMNew);
			}

			//Vacaciones: al pasar a un estado aplicable se descuentan los dias del saldo del colaborador
			$objTMSaved = $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
			$this->leaveDiscountVacation($dataSession, $objTMSaved, $oldStatusID);



			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_leave/edit/companyID/'.$dataSession["user"]->companyID.'/transactionID/'.$transactionID.'/transactionMasterID/'.$transactionMasterID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_settlement/add');	
			}
		}
		catch(Exception $ex){
			//Deshacer lo guardado si fallo dentro de la transaccion (ej. saldo de vacaciones insuficiente)
			if (isset($db)) {
				$db->transRollback();
			}
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}
			
			$data["session"]   = $dataSession;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        = view("core_template/email_error_general",$data);
			
		    echo $resultView;
		}
    }

    function delete(){
		try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this),"delete",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
                if(!$permited)
                throw new Exception(NOT_ACCESS_CONTROL);
						
                $resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"delete",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                if ($resultPermission 	== PERMISSION_NONE)
                throw new Exception(NOT_ALL_DELETE);			
			
			}				
			
			$companyID 				= /*inicio get post*/ $this->request->getPost("companyID");
			$transactionID 			= /*inicio get post*/ $this->request->getPost("transactionID");				
			$transactionMasterID 	= /*inicio get post*/ $this->request->getPost("transactionMasterID");				
			
			
			if((!$companyID && !$transactionID && !$transactionMasterID)){
                throw new Exception(NOT_PARAMETER);								 
			} 
			
			$objTM	 				= $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);			
			if ($resultPermission 	== PERMISSION_ME && ($objTM->createdBy != $dataSession["user"]->userID))
			throw new Exception(NOT_DELETE);
				
			//Si el documento esta aplicado crear el contra documento			
			if( !$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_leave","statusID",$objTM->statusID,COMMAND_ELIMINABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new Exception(NOT_WORKFLOW_DELETE);
			
			//Eliminar el Registro			
			$this->Transaction_Master_Model->delete_app_posme($companyID,$transactionID,$transactionMasterID);
			
			return $this->response->setJSON(array(
				'error'   => false,
				'message' => SUCCESS
			));//--finjson
		}
		catch(Exception $ex){
			
			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine()." ".$ex->getMessage()
			));//--finjson
			$this->core_web_notification->set_message(true,$ex->getLine()." ".$ex->getMessage());
		}		
			
	}

    function searchTransactionMaster(){
		try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();

            //PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
                if(!$permited)
                throw new Exception(NOT_ACCESS_CONTROL);
            
                $resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                if ($resultPermission 	== PERMISSION_NONE)
                throw new Exception(NOT_ACCESS_FUNCTION);			
			
			}	
			  
			$transactionNumber 	= /*inicio get post*/ $this->request->getPost("transactionNumber");
			
			if(!$transactionNumber){
                throw new Exception(NOT_PARAMETER);			
			} 	

			$objTM 	= $this->Transaction_Master_Model->get_rowByTransactionNumber($dataSession["user"]->companyID,$transactionNumber);	
			
			if(!$objTM)
			throw new Exception("NO SE ENCONTRO EL DOCUMENTO");	
			
			
			return $this->response->setJSON(array(
				'error'   				=> false,
				'message' 				=> SUCCESS,
				'companyID' 			=> $objTM->companyID,
				'transactionID'			=> $objTM->transactionID,
				'transactionMasterID'	=> $objTM->transactionMasterID
			));//--finjson
			
		}
		catch(Exception $ex){
			
			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine()." ".$ex->getMessage()
			));//--finjson
		}
	}
}
