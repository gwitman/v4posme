<?php 
//posme:2025-01-06
namespace App\Controllers;

use App\Libraries\core_web_planilla;
use Exception;
class app_planilla_settlement extends _BaseController
{
    function index($dataViewID = null)
    {
        try
        {
            //AUTENTICADO
            if(!$this->core_web_authentication->isAuthenticated())
            {   
                throw new Exception(USER_NOT_AUTENTICATED);
            }
            
            $dataSession = $this->session->get();

            //PERSMISO SOBRE LA FUNCION
            if(APP_NEED_AUTHENTICATION == true)
            {
                $permited = false;
                $permited = $this->core_web_permission->urlPermited(get_class($this), "index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
                if(!$permited)
                {
                    throw new Exception(NOT_ACCESS_CONTROL);
                }

                $resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                if($resultPermission == PERMISSION_NONE)
                {
                    throw new Exception(NOT_ACCESS_FUNCTION);
                }
            }

            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_settlement");
            if(!$objComponent)
            {
                throw new Exception("00409 EL COMPONENTE 'tb_transaction_master_settlement' NO EXISTE");
            }

           //Vista por defecto 
           if ($dataViewID == null || $dataViewID == "null") {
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
            else {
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
            $dataSession["head"]            = view("app_planilla_settlement/list_head");
            $dataSession["footer"]          = view("app_planilla_settlement/list_footer");
            $dataSession["body"]            = $dataViewRender;
            $dataSession["script"]          = view("app_planilla_settlement/list_script");
            $dataSession["script"]          = $dataSession["script"].$this->core_web_javascript->createVar("componentID",$objComponent->componentID);
            return view("core_masterpage/default_masterpage", $dataSession);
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
			$this->validation->setRule("txtEmployeeSettlementStatusID","Estado","required");
			
			//Validar Formulario
			if(!$this->validation->withRequest($this->request)->run()){
				$stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
				$this->core_web_notification->set_message(true,$stringValidation);
				$this->response->redirect(base_url()."/".'app_planilla_settlement/add');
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
				$this->response->redirect(base_url()."/".'app_planilla_settlement/add');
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
                $permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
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

            $dataView["objComponentEmployee"]       = $objComponentEmployee;
			$dataView["objListWorkflowStage"]	    = $this->getEstados($dataSession);

            //RENDERIZAR RESULTADO
            $dataSession["notification"]    = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]         = $this->core_web_notification->get_message();
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataSession["head"]            = view('app_planilla_settlement/news_head',$dataView);
            $dataSession["body"]            = view('app_planilla_settlement/news_body',$dataView);
            $dataSession["script"]          = view('app_planilla_settlement/news_script', $dataView);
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
                $permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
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
				$this->response->redirect(base_url()."/".'app_planilla_settlement/add');	
			} 	

            $dataView["objTM"]                  = $this->Transaction_Master_Model->get_rowByPk($companyID,$transactionID,$transactionMasterID);
			$dataView["objTMI"]					= $this->Transaction_Master_Info_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
            $dataView["objEmployee"]            = $this->Employee_Model->get_rowByPK($companyID, $branchID, $dataView["objTM"]->entityID);
            $dataView["objListNaturales"]       = $this->Natural_Model->get_rowByPk($companyID, $branchID, $dataView["objTM"]->entityID);
            $dataView["objCatalogItem"]         = $this->Catalog_Item_Model->get_rowByCatalogItemID($dataView["objEmployee"]->areaID);
            $dataView["objComponentEmployee"]   = $objComponentEmployee;
            $dataView["isApplied"]              = $this->esAplicable($dataView["objTM"]->statusID,$dataSession);
			$dataView["objListWorkflowStage"]   = $this->getEstados($dataSession);

            //RENDERIZAR RESULTADO
            $dataSession["notification"]    = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]         = $this->core_web_notification->get_message();
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataSession["head"]            = view('app_planilla_settlement/edit_head',$dataView);
            $dataSession["body"]            = view('app_planilla_settlement/edit_body',$dataView);
            $dataSession["script"]          = view('app_planilla_settlement/edit_script', $dataView);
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
     * Estados de la liquidacion, primero los que no aplican (REGISTRADO), que son el valor por defecto.
     * @param array $dataSession
     * @return array
     */
    private function getEstados($dataSession)
    {
        $objListStage = $this->core_web_workflow->getWorkflowAllStage("tb_transaction_master_settlement","statusID",$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID);
        $objListStage = $objListStage ? $objListStage : array();
        usort($objListStage,function($a,$b){ return array((int)$a->aplicable,(int)$a->workflowStageID) <=> array((int)$b->aplicable,(int)$b->workflowStageID); });
        return $objListStage;
    }

    /**
     * Indica si el estado aplica la liquidacion.
     * @param int   $statusID
     * @param array $dataSession
     * @return bool
     */
    private function esAplicable($statusID,$dataSession)
    {
        return (bool)$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_settlement","statusID",$statusID,COMMAND_APLICABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID);
    }

    /**
     * Aplica la liquidacion ya guardada: fecha de baja del colaborador, rebaja de adelantos,
     * abono en CxC y vacaciones acumuladas en 0.
     * Se llama dentro de la transaccion de BD; cualquier problema lanza Exception y se revierte todo.
     * @param array $dataSession
     * @param int   $transactionID
     * @param int   $transactionMasterID
     * @return void
     */
    private function aplicar($dataSession,$transactionID,$transactionMasterID)
    {
        $companyID = $dataSession["user"]->companyID;
        $objTM     = $this->Transaction_Master_Model->get_rowByPKForUpdate($companyID,$transactionID,$transactionMasterID);
        $objTMI    = $this->Transaction_Master_Info_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
        $endOn     = substr((string)$objTM->nextVisit,0,10);

        $this->core_web_planilla->aplicarLiquidacion($dataSession,$transactionMasterID,$objTM->transactionNumber,$objTM->entityID,$endOn,$objTM->currencyID,$objTMI->reference2,$objTMI->receiptAmountDol,$objTM->tax2,$objTM->amount);
        $objEmployee = $this->Employee_Model->get_rowByEntityID($companyID,$objTM->entityID);
        $this->Employee_Model->update_app_posme($companyID,$objEmployee->branchID,$objTM->entityID,array("endOn" => $endOn));
    }

    function insertElement($dataSession)
    {
        try{
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"add",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new Exception(NOT_ALL_INSERT);	
			}
			
			$this->core_web_permission->getValueLicense($dataSession["user"]->companyID,get_class($this)."/"."index");
			//Obtener el Componente
            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_settlement");
            if(!$objComponent)
            {
                throw new Exception("00409 EL COMPONENTE 'tb_transaction_master_settlement' NO EXISTE");
            }

            $companyID                      = $dataSession["user"]->companyID;
            $branchID                       = $dataSession["user"]->branchID;

            //Recoger datos del registro
            $transactionID 					= $this->core_web_transaction->getTransactionID($dataSession["user"]->companyID,"tb_transaction_master_settlement",0);
            $objTM["companyID"]             = $dataSession["user"]->companyID;
            $objTM["transactionNumber"]     = $this->core_web_counter->goNextNumber($dataSession["user"]->companyID, $dataSession["user"]->branchID,"tb_transaction_master_settlement",0);
            $objTM["transactionID"]         = $transactionID;
            $objTM["branchID"]              = $dataSession["user"]->branchID;
            $objTM["transactionCausalID"]   = $this->core_web_transaction->getDefaultCausalID($objTM["companyID"],$objTM["transactionID"]);;
            $objTM["entityID"]              = $this->request->getPost("txtEmployeeEntityID");
            $objTM["transactionOn"]         = $this->request->getPost("txtTransactionOn");
            $objTM["transactionOn2"]        = $this->request->getPost("txtEmployeeBeginDate");
            $objTM["statusIDChangeOn"]      = date("Y-m-d H:m:s");
            $objTM["componentID"]           = $objComponent->componentID;
            $objTM["reference1"]            = $this->request->getPost("txtEmployeeWorkYears");
            //Los montos se guardan sin las comas del formato visual
            $objTM["tax1"]                  = helper_StringToNumber($this->request->getPost("txtEmployeeSalary"));
            $objTM["tax2"]                  = helper_StringToNumber($this->request->getPost("txtEmployeeAccumulatedVacations"));
            $objTM["tax3"]                  = helper_StringToNumber($this->request->getPost("txtEmployeeProporcionalSalary"));
            $objTM["discount"]              = helper_StringToNumber($this->request->getPost("txtEmployeeAmountSaving"));
            $objTM["reference2"]            = helper_StringToNumber($this->request->getPost("txtEmployeeComission"));
            $objTM["statusID"]              = $this->request->getPost("txtEmployeeSettlementStatusID");
            $objTM["amount"]                = helper_StringToNumber($this->request->getPost("txtEmployeeSettlement"));
            $objTM["nextVisit"]             = $this->request->getPost("txtEmployeeEndDate");
            $objTM["reference3"]            = $this->request->getPost("txtEmployeePayFrom");
            $objTM["currencyID"]            = $this->core_web_currency->getCurrencyDefault($companyID)->currencyID;
            $this->core_web_planilla->validarLiquidacion((string)$objTM["reference3"],(string)$objTM["nextVisit"]);
            $objTM["isActive"]              = 1;
            $this->core_web_auditoria->setAuditCreated($objTM, $dataSession, $this->request);

			$db =db_connect();
			$db->transStart();

			$transactionMasterID            = $this->Transaction_Master_Model->insert_app_posme($objTM);
            
            //
            $objTMI["companyID"]            = $dataSession["user"]->companyID;
            $objTMI["transactionID"]        = $transactionID;
            $objTMI["transactionMasterID"]  = $transactionMasterID;
            $objTMI["changeAmount"]         = helper_StringToNumber($this->request->getPost("txtEmployeeBonus"));
            $objTMI["receiptAmount"]        = helper_StringToNumber($this->request->getPost("txtEmployeeAccumulatedVacationsPayment"));
            $objTMI["receiptAmountPoint"]   = helper_StringToNumber($this->request->getPost("txtEmployeePaymentMonthThirteen"));
            $objTMI["reference1"]           = helper_StringToNumber($this->request->getPost("txtEmployeeSeniorityPayment"));
            $objTMI["receiptAmountBank"]    = helper_StringToNumber($this->request->getPost("txtEmployeeINSS"));
            $objTMI["receiptAmountCard"]    = helper_StringToNumber($this->request->getPost("txtEmployeeIR"));
            $objTMI["receiptAmountCardDol"] = helper_StringToNumber($this->request->getPost("txtEmployeeIRVacation"));
            $objTMI["receiptAmountDol"]     = helper_StringToNumber($this->request->getPost("txtEmployeeLoans"));
            $objTMI["receiptAmountBankDol"] = helper_StringToNumber($this->request->getPost("txtEmployeeLateArrival"));
            $objTMI["reference2"]           = helper_StringToNumber($this->request->getPost("txtEmployeeAdvancedPayment"));

            $this->Transaction_Master_Info_Model->insert_app_posme($objTMI);

            if($this->esAplicable($objTM["statusID"],$dataSession))
            $this->aplicar($dataSession,$transactionID,$transactionMasterID);

			
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_settlement/edit/companyID/'.$dataSession["user"]->companyID.'/transactionID/'.$transactionID.'/transactionMasterID/'.$transactionMasterID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_settlement/add');	
			}
			
			
		}
		catch(Exception $ex){
			if(isset($db))
			$db->transRollback();
			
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
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"edit",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new Exception(NOT_ALL_INSERT);	
			}
			
			$this->core_web_permission->getValueLicense($dataSession["user"]->companyID,get_class($this)."/"."index");
			//Obtener el Componente
            $objComponent = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_settlement");
            if(!$objComponent)
            {
                throw new Exception("00409 EL COMPONENTE 'tb_transaction_master_settlement' NO EXISTE");
            }

            $companyID              = $dataSession["user"]->companyID;
            $branchID               = $dataSession["user"]->branchID;
			$transactionID			= $this->request->getPost("txtTransactionID");
			$transactionMasterID	= $this->request->getPost("txtTransactionMasterID");
			$objTransactionMaster   = $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
            $oldStatusID            = $objTransactionMaster->statusID;

            $objTMNew["entityID"]               = $this->request->getPost("txtEmployeeEntityID");
            $objTMNew["transactionOn"]          = $this->request->getPost("txtTransactionOn");
            $objTMNew["transactionOn2"]         = $this->request->getPost("txtEmployeeBeginDate");
            $objTMNew["statusIDChangeOn"]       = date("Y-m-d H:m:s");
            $objTMNew["reference1"]             = $this->request->getPost("txtEmployeeWorkYears");
            //Los montos se guardan sin las comas del formato visual
            $objTMNew["tax1"]                   = helper_StringToNumber($this->request->getPost("txtEmployeeSalary"));
            $objTMNew["tax2"]                   = helper_StringToNumber($this->request->getPost("txtEmployeeAccumulatedVacations"));
            $objTMNew["tax3"]                   = helper_StringToNumber($this->request->getPost("txtEmployeeProporcionalSalary"));
            $objTMNew["discount"]               = helper_StringToNumber($this->request->getPost("txtEmployeeAmountSaving"));
            $objTMNew["reference2"]             = helper_StringToNumber($this->request->getPost("txtEmployeeComission"));
            $objTMNew["statusID"]               = $this->request->getPost("txtEmployeeSettlementStatusID");
            $objTMNew["amount"]                 = helper_StringToNumber($this->request->getPost("txtEmployeeSettlement"));
            $objTMNew["nextVisit"]              = $this->request->getPost("txtEmployeeEndDate");
            $objTMNew["reference3"]             = $this->request->getPost("txtEmployeePayFrom");
            $objTMNew["currencyID"]             = $this->core_web_currency->getCurrencyDefault($companyID)->currencyID;

            $objTMI["changeAmount"]             = helper_StringToNumber($this->request->getPost("txtEmployeeBonus"));
            $objTMI["receiptAmount"]            = helper_StringToNumber($this->request->getPost("txtEmployeeAccumulatedVacationsPayment"));
            $objTMI["receiptAmountPoint"]       = helper_StringToNumber($this->request->getPost("txtEmployeePaymentMonthThirteen"));
            $objTMI["reference1"]               = helper_StringToNumber($this->request->getPost("txtEmployeeSeniorityPayment"));
            $objTMI["receiptAmountBank"]        = helper_StringToNumber($this->request->getPost("txtEmployeeINSS"));
            $objTMI["receiptAmountCard"]        = helper_StringToNumber($this->request->getPost("txtEmployeeIR"));
            $objTMI["receiptAmountCardDol"]     = helper_StringToNumber($this->request->getPost("txtEmployeeIRVacation"));
            $objTMI["receiptAmountDol"]         = helper_StringToNumber($this->request->getPost("txtEmployeeLoans"));
            $objTMI["receiptAmountBankDol"]     = helper_StringToNumber($this->request->getPost("txtEmployeeLateArrival"));
            $objTMI["reference2"]               = helper_StringToNumber($this->request->getPost("txtEmployeeAdvancedPayment"));

            //Una liquidacion aplicada ya no se edita
			if($this->esAplicable($oldStatusID,$dataSession))
			throw new Exception(NOT_WORKFLOW_EDIT);

            //Validar si el estado permite editar
			if(!$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_settlement","statusID",$objTransactionMaster->statusID,COMMAND_EDITABLE_TOTAL,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new Exception(NOT_WORKFLOW_EDIT);	

            $this->core_web_planilla->validarLiquidacion((string)$objTMNew["reference3"],(string)$objTMNew["nextVisit"]);

            $db =db_connect();
			$db->transStart();
            
			//Bloquea la liquidacion y vuelve a leer su estado: evita aplicarla dos veces si se guarda al mismo tiempo
			$objTMLock = $this->Transaction_Master_Model->get_rowByPKForUpdate($companyID,$transactionID,$transactionMasterID);
			if(!$objTMLock || $objTMLock->statusID != $oldStatusID)
			throw new Exception("LA LIQUIDACION CAMBIO MIENTRAS LA EDITABA, VUELVA A ABRIRLA");
            
			if($this->core_web_workflow->validateWorkflowStage("tb_transaction_master_settlement","statusID",$objTransactionMaster->statusID,COMMAND_EDITABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){
				$objTMNew								= array();
				$objTMNew["statusID"] 					= $this->request->getPost("txtEmployeeSettlementStatusID");						
				$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTMNew);
			}
			else{
				$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTMNew);	
                $this->Transaction_Master_Info_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTMI);
			}
                        
            if($this->esAplicable($objTMNew["statusID"],$dataSession))
            $this->aplicar($dataSession,$transactionID,$transactionMasterID);

			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_settlement/edit/companyID/'.$dataSession["user"]->companyID.'/transactionID/'.$transactionID.'/transactionMasterID/'.$transactionMasterID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_settlement/add');	
			}
			
			
		}
		catch(Exception $ex){
			if(isset($db))
			$db->transRollback();
			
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

    /**
     * Valores propuestos para liquidar a un colaborador.
     * POST: employeeID, endOn (Y-m-d) y startOn (Y-m-d, vacio = lo propone el sistema).
     * @return \CodeIgniter\HTTP\ResponseInterface JSON error, message, data
     */
    function getConceptos()
    {
        try
        {
            $dataSession = $this->validarAcceso();
            $companyID   = $dataSession["user"]->companyID;
            $employeeID  = (int)$this->request->getPost("employeeID");
            if(!$employeeID)
            throw new Exception(NOT_PARAMETER);

            $currencyID  = $this->core_web_currency->getCurrencyDefault($companyID)->currencyID;
            $data        = $this->core_web_planilla->getConceptosLiquidacion($companyID,$employeeID,trim((string)$this->request->getPost("startOn")),trim((string)$this->request->getPost("endOn")),$currencyID);
            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $data
            ));
        }
        catch(Exception $ex)
        {
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getMessage()
            ));
        }
    }

    /**
     * Tabla con las filas que componen un concepto (se abre en otra pestana).
     * URL: viewConcepto/concepto/<comision|adelantos|prestamos|tardanzas>/employeeID/<entityID>/startOn/<Y-m-d>/endOn/<Y-m-d>/transactionMasterID/<id o 0>
     * En una liquidacion aplicada, adelantos y prestamos muestran lo que la liquidacion rebajo.
     * @return string
     */
    function viewConcepto()
    {
        try
        {
            $dataSession         = $this->validarAcceso();
            $segments            = $this->uri->getSegments();
            $companyID           = $dataSession["user"]->companyID;
            $concepto            = (string)helper_SegmentsValue($segments,"concepto");
            $employeeID          = (int)helper_SegmentsValue($segments,"employeeID");
            $startOn             = (string)helper_SegmentsValue($segments,"startOn");
            $endOn               = (string)helper_SegmentsValue($segments,"endOn");
            $transactionMasterID = (int)helper_SegmentsValue($segments,"transactionMasterID");
            if(!isset(core_web_planilla::CONCEPTOS[$concepto]) || !$employeeID)
            throw new Exception(NOT_PARAMETER);

            $this->core_web_planilla->validarLiquidacion($startOn,$endOn);
            $objEmployee         = $this->Employee_Model->get_rowByEntityID($companyID,$employeeID);
            if(!$objEmployee)
            throw new Exception("EL COLABORADOR NO EXISTE O ESTA INACTIVO");

            //Liquidacion aplicada: los saldos actuales ya cambiaron, se muestran los movimientos que hizo
            $objCurrency         = $this->core_web_currency->getCurrencyDefault($companyID);
            $tipos               = array("adelantos" => core_web_planilla::TIPO_ADELANTO,"prestamos" => core_web_planilla::TIPO_PRESTAMO);
            $transactionID       = $this->core_web_transaction->getTransactionID($companyID,"tb_transaction_master_settlement",0);
            $objTM               = $transactionMasterID ? $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID) : null;
            $isApplied           = $objTM && isset($tipos[$concepto]) && $this->esAplicable($objTM->statusID,$dataSession);
            if($isApplied)
            {
                $rows            = $this->Employee_Calendar_Pay_Apply_Model->get_rowBySettlementID($companyID,$transactionMasterID,$tipos[$concepto]);
                $detalle         = array("rows" => $rows,"total" => array_sum(array_map(function($row){ return (float)$row->amount; },$rows)),"warnings" => array());
            }
            else
            $detalle             = $this->core_web_planilla->getDetalle($companyID,$objEmployee,$concepto,$startOn,$endOn,$objCurrency->currencyID,core_web_planilla::SIN_VENCIMIENTO);

            $dataView["concepto"]        = $concepto;
            $dataView["title"]           = core_web_planilla::CONCEPTOS[$concepto];
            $dataView["objEmployee"]     = $objEmployee;
            $dataView["detalle"]         = $detalle;
            $dataView["isApplied"]       = $isApplied;
            $dataView["documento"]       = "liquidaci&oacute;n";
            $dataView["simbol"]          = $objCurrency->simbol;
            $dataView["startOn"]         = $startOn;
            $dataView["endOn"]           = $endOn;
            $dataView["useMobile"]       = $dataSession["user"]->useMobile;

            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = view('app_planilla_employee_pay/concepto_head',$dataView);
            $dataSession["body"]         = view('app_planilla_employee_pay/concepto_body',$dataView);
            $dataSession["script"]       = "";
            $dataSession["footer"]       = "";
            return view('core_masterpage/default_masterpage',$dataSession);
        }
        catch(Exception $ex)
        {
            if (empty($dataSession)) {
                return redirect()->to(base_url("core_acount/login"));
            }

            $data["session"]   = $dataSession;
            $data["exception"] = $ex;
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url()."/app_planilla_settlement/index";
            $data["urlBack"]   = base_url()."/app_planilla_settlement/index";
            return view("core_template/email_error_general",$data);
        }
    }

    /**
     * Autenticacion y permiso sobre la pantalla.
     * @return array Datos de la sesion
     * @throws Exception
     */
    private function validarAcceso()
    {
        if(!$this->core_web_authentication->isAuthenticated())
        throw new Exception(USER_NOT_AUTENTICATED);
        $dataSession = $this->session->get();

        if(APP_NEED_AUTHENTICATION == true)
        {
            $permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
            if(!$permited)
            throw new Exception(NOT_ACCESS_CONTROL);
        }
        return $dataSession;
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
                $permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
                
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
			if( !$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_settlement","statusID",$objTM->statusID,COMMAND_ELIMINABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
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
?>