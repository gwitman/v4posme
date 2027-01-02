<?php
//posme:2023-02-27
namespace App\Controllers;

use Exception;
class app_planilla_adelantos extends _BaseController {
	
	/**
	 * Arma el saldo y el indicador de pagado de un colaborador del adelanto.
	 * No se digitan en esta pantalla: se conserva lo ya abonado si cambia el monto.
	 * @param mixed       $monto      monto del adelanto
	 * @param object|null $objDetalle detalle guardado; null si es nuevo
	 * @return array columnas de tb_transaction_master_detail
	 */
	private function getSaldoAdelanto($monto,$objDetalle = null){
		$abonado	= 0;
		//reference2 vacio: adelanto anterior a este control, sin abonos registrados
		if($objDetalle && $objDetalle->reference2 !== null && $objDetalle->reference2 !== "")
		$abonado	= $objDetalle->amount - $objDetalle->unitaryAmount;
		
		$saldo		= max(0,round(floatval($monto) - $abonado,2));
		return array(
			"reference2"			=> $saldo == 0 ? "1" : "0",
			"unitaryAmount"			=> $saldo,
			"descriptionReference"	=> "reference2:Adelanto pagado (1 Si / 0 No),unitaryAmount:Saldo pendiente de pago"
		);
	}
    
    
	function searchTransactionMaster(){
		try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
						$permited = false;
						$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						
						if(!$permited)
						throw new \Exception(NOT_ACCESS_CONTROL);
						
						$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						if ($resultPermission 	== PERMISSION_NONE)
						throw new \Exception(NOT_ACCESS_FUNCTION);			
			
			}	
			
			//Load Modelos
			//
			////////////////////////////////////////
			////////////////////////////////////////
			////////////////////////////////////////
			  
			$transactionNumber 	= /*inicio get post*/ $this->request->getPost("transactionNumber");
			
			
			if(!$transactionNumber){
					throw new \Exception(NOT_PARAMETER);			
			} 			
			$objTM 	= $this->Transaction_Master_Model->get_rowByTransactionNumber($dataSession["user"]->companyID,$transactionNumber);	
			
			if(!$objTM)
			throw new \Exception("NO SE ENCONTRO EL DOCUMENTO");	
			
			
			
			return $this->response->setJSON(array(
				'error'   				=> false,
				'message' 				=> SUCCESS,
				'companyID' 			=> $objTM->companyID,
				'transactionID'			=> $objTM->transactionID,
				'transactionMasterID'	=> $objTM->transactionMasterID
			));//--finjson
			
		}
		catch(\Exception $ex){
			
			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine()." ".$ex->getMessage()
			));//--finjson
		}
	}
    function edit(){ 
		 try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
						$permited = false;
						$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						
						if(!$permited)
						throw new \Exception(NOT_ACCESS_CONTROL);
						
						$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"edit",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						if ($resultPermission 	== PERMISSION_NONE)
						throw new \Exception(NOT_ALL_EDIT);			
			
			}	
			
			//Cargar Librerias
			
			
			
			
			 			
			
			
			
			
			//Obtener el componente de Item
			$objComponentCalendarPay	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_rrhh_adelantos");
			if(!$objComponentCalendarPay)
			throw new \Exception("EL COMPONENTE 'tb_transaction_master_rrhh_adelantos' NO EXISTE...");
		
			$objComponentEmployee	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			//Redireccionar datos
			
			$companyID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"companyID");//--finuri
			$transactionID			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"transactionID");//--finuri
			$transactionMasterID	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"transactionMasterID");//--finuri
			$companyID 				= $dataSession["user"]->companyID;
			$branchID 				= $dataSession["user"]->branchID;
			$roleID 				= $dataSession["role"]->roleID;			
			$userID					= $dataSession["user"]->userID;
			
			if((!$companyID) || (!$transactionID) || (!$transactionMasterID)  )
			{ 
				$this->response->redirect(base_url()."/".'app_planilla_adelantos/add');	
			} 		
			
			$dataView["companyID"]				= $dataSession["user"]->companyID;
			$dataView["userID"]					= $dataSession["user"]->userID;
			$dataView["userName"]				= $dataSession["user"]->nickname;
			$dataView["roleID"]					= $dataSession["role"]->roleID;
			$dataView["roleName"]				= $dataSession["role"]->name;
			$dataView["branchID"]				= $dataSession["branch"]->branchID;
			$dataView["branchName"]				= $dataSession["branch"]->name;
			
			
			
			$dataView["objComponentCalendarPay"]= $objComponentCalendarPay;
			
			$dataView["objComponentEmployee"]	= $objComponentEmployee;
			$dataView["objTM"]					= $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
			$dataView["objTMD"]					= $this->Transaction_Master_Detail_Model->get_rowByTransactionToAdvanceOfPayroll($companyID,$transactionID,$transactionMasterID);
			$dataView["objTMDNatural"]			= NULL;
			$dataView["objTMDEmployee"]			= NULL;
			$dataView["objListCycle"]			= $this->Component_Cycle_Model->get_rowByCycleID($dataView["objTM"]->reference2);
			
			$dataView["objListType"]			= $this->core_web_catalog->getCatalogAllItem("tb_transaction_master_rrhh_adelantos","typeID",$dataView["companyID"]);
			$dataView["objListCurrency"]		= $this->Company_Currency_Model->getByCompany($dataView["companyID"]);
			$dataView["objListWorkflowStage"]	= $this->core_web_workflow->getWorkflowStageByStageInit("tb_transaction_master_rrhh_adelantos","statusID",$dataView["objTM"]->statusID,$companyID,$branchID,$roleID);
			
			
			//Adelanto aplicado: no se puede editar ningun dato
			$dataView["soloLectura"]			= !$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_rrhh_adelantos","statusID",$dataView["objTM"]->statusID,COMMAND_EDITABLE_TOTAL,$companyID,$branchID,$roleID);
			
			$objTMDEmployee	= NULL;
			$objTMDNatural 	= NULL;
			//Obtener Lista de Colaboradores
			if($dataView["objTMD"])
			foreach($dataView["objTMD"] as $key => $value ){
				
				$objTMDEmployee[$key]		= $this->Employee_Model->get_rowByPK($companyID,$branchID,$dataView["objTMD"][$key]->componentItemID);
				
				$objTMDNatural[$key] 		= $this->Natural_Model->get_rowByPK($companyID,$branchID,$dataView["objTMD"][$key]->componentItemID);
				
			}
			
			$dataView["objTMDNatural"]			= $objTMDNatural;
			$dataView["objTMDEmployee"]			= $objTMDEmployee;
			
			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataView["useMobile"]			= $dataSession["user"]->useMobile;
			$dataSession["head"]			= /*--inicio view*/ view('app_planilla_adelantos/edit_head',$dataView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_planilla_adelantos/edit_body',$dataView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_planilla_adelantos/edit_script',$dataView);//--finview
			$dataSession["footer"]			= "";
			return view("core_masterpage/default_masterpage",$dataSession);//--finview-r
			
		}
		catch(\Exception $ex){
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
	function delete(){
		try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
						$permited = false;
						$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						
						if(!$permited)
						throw new \Exception(NOT_ACCESS_CONTROL);
						
						$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"delete",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						if ($resultPermission 	== PERMISSION_NONE)
						throw new \Exception(NOT_ALL_DELETE);			
			
			}	
			
			//Load Modelos
			//
			////////////////////////////////////////
			////////////////////////////////////////
			////////////////////////////////////////
			
				
			
			
			//Nuevo Registro
			$companyID 				= /*inicio get post*/ $this->request->getPost("companyID");
			$transactionID 			= /*inicio get post*/ $this->request->getPost("transactionID");				
			$transactionMasterID 	= /*inicio get post*/ $this->request->getPost("transactionMasterID");				
			
			
			if((!$companyID && !$transactionID && !$transactionMasterID)){
					throw new \Exception(NOT_PARAMETER);								 
			} 
			
			$objTM	 				= $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);			
			if ($resultPermission 	== PERMISSION_ME && ($objTM->createdBy != $dataSession["user"]->userID))
			throw new \Exception(NOT_DELETE);
			
			if($this->core_web_accounting->cycleIsCloseByDate($companyID,$objTM->transactionOn))
			throw new \Exception("EL DOCUMENTO NO PUEDE ELIMINARSE, EL CICLO CONTABLE ESTA CERRADO");
				
			//Si el documento esta aplicado crear el contra documento			
			if( !$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_rrhh_adelantos","statusID",$objTM->statusID,COMMAND_ELIMINABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_DELETE);
			
			
			//Actualizar Planilla.
			if($this->core_web_workflow->validateWorkflowStage("tb_transaction_master_rrhh_adelantos","statusID",$objTM->statusID,COMMAND_APLICABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){
				$query			= "CALL pr_planilla_remove_adelanto (?,?,?);";			
				$resultQuery	= $this->Bd_Model->executeRender(
					$query,
					[$objTM->companyID,$objTM->transactionID,$objTM->transactionMasterID]
				);	
			}
			
			//Eliminar el Registro			
			$this->Transaction_Master_Model->delete_app_posme($companyID,$transactionID,$transactionMasterID);
			$this->Transaction_Master_Detail_Model->deleteWhereTM($companyID,$transactionID,$transactionMasterID);			
			
			return $this->response->setJSON(array(
				'error'   => false,
				'message' => SUCCESS
			));//--finjson
			
			
			
		}
		catch(\Exception $ex){
			
			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine()." ".$ex->getMessage()
			));//--finjson
			$this->core_web_notification->set_message(true,$ex->getLine()." ".$ex->getMessage());
		}		
			
	}
	function updateElement($dataSession){
		try{
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"edit",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ALL_EDIT);	
			}
			
			
						
			
			
			
			
				
			
				
				
			
			//Obtener el Componente de Transacciones Other Input to Inventory
			$objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_rrhh_adelantos");
			if(!$objComponent)
			throw new \Exception("EL COMPONENTE 'tb_transaction_master_rrhh_adelantos' NO EXISTE...");
		
			$objComponentEmployee							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			//Obtener el Ciclo
			
			$objCycle 							= $this->Component_Cycle_Model->get_rowByCycleID(/*inicio get post*/ $this->request->getPost("txtCycleID"));
			
			if($this->core_web_accounting->cycleIsCloseByDate($dataSession["user"]->companyID,$objCycle->startOn))
			throw new \Exception("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO");
			
			
			//Obtener transaccion
			$transactionMasterID					= /*inicio get post*/ $this->request->getPost("txtTransactionMasterID");			
			$transactionID 							= $this->core_web_transaction->getTransactionID($dataSession["user"]->companyID,"tb_transaction_master_rrhh_adelantos",0);
			$companyID 								= $dataSession["user"]->companyID;
			$objT 									= $this->Transaction_Model->getByCompanyAndTransaction($dataSession["user"]->companyID,$transactionID);
			$objTransactionMaster					= $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
			
			
			$branchID 								= $dataSession["user"]->branchID;
			$roleID 								= $dataSession["role"]->roleID;
			$companyID 								= $dataSession["user"]->companyID;
			$userID 								= $dataSession["user"]->userID;
			
			$objTM["companyID"]						= $companyID;
			$objTM["transactionID"]					= $transactionID;
			$objTM["statusIDChangeOn"]				= date("Y-m-d H:m:s");			
			$objTM["note"] 							= /*inicio get post*/ $this->request->getPost("txtNote");//--fin peticion get o post
			$objTM["currencyID"]					= /*inicio get post*/ $this->request->getPost("txtCurrencyID");//--fin peticion get o post
			$objTM["currencyID2"]					= $this->core_web_currency->getTarget($companyID,$objTM["currencyID"]);
			$objTM["exchangeRate"]					= $this->core_web_currency->getRatio($dataSession["user"]->companyID,date("Y-m-d"),1,$objTM["currencyID2"],$objTM["currencyID"]); //CORRECCION (tasa unica): argumentos invertidos; misma convencion que la factura
			$objTM["transactionOn2"]				= /*inicio get post*/ $this->request->getPost("txtDateAdelanto"); //Fecha en que se entrego el adelanto
			$objTM["reference1"] 					= /*inicio get post*/ $this->request->getPost("txtTypeID");
			$objTM["reference2"] 					= /*inicio get post*/ $this->request->getPost("txtCycleID");
			$objTM["descriptionReference"] 			= "reference1:Tipo de Adelanto,reference2: Ciclo contable del adelanto,transactionOn2: Fecha del adelanto";
			$objTM["statusID"] 						= /*inicio get post*/ $this->request->getPost("txtStatusID");
			
			
			//Validar Edicion por el Usuario
			if ($resultPermission 	== PERMISSION_ME && ($objTransactionMaster->createdBy != $userID))
			throw new \Exception(NOT_EDIT);
			
			//Validar si el estado permite editar
			if(!$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_rrhh_adelantos","statusID",$objTransactionMaster->statusID,COMMAND_EDITABLE_TOTAL,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_EDIT);					
			
			if($this->core_web_accounting->cycleIsCloseByDate($companyID,$objCycle->startOn))
			throw new \Exception("EL DOCUMENTO NO PUEDE ACTUALIZARCE, EL CICLO CONTABLE ESTA CERRADO");
			
			
			$db=db_connect();
			$db->transStart();			
			//El Estado solo permite editar el workflow
			if($this->core_web_workflow->validateWorkflowStage("tb_transaction_master_rrhh_adelantos","statusID",$objTransactionMaster->statusID,COMMAND_EDITABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){
				$objTMNew								= array();
				$objTMNew["statusID"] 					= /*inicio get post*/ $this->request->getPost("txtStatusID");
				$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTMNew);
			}
			else{
				$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTM);
			}
			
			
			//Recorrer la lista del detalle del documento
			$arrayListTransactionMasterDetailID	= /*inicio get post*/ $this->request->getPost("txtTransactionMasterDetailID");
			$arrayListEmployeeID				= /*inicio get post*/ $this->request->getPost("txtEmployeeID");
			$arrayListNeto						= /*inicio get post*/ $this->request->getPost("txtNeto");
			
			//Eliminar Para Crear Nuevamente.
			$this->Transaction_Master_Detail_Model->deleteWhereIDNotIn($companyID,$transactionID,$transactionMasterID,$arrayListTransactionMasterDetailID);
			$Total		= 0;
			
			if(!empty($arrayListTransactionMasterDetailID)){
				foreach($arrayListTransactionMasterDetailID as $key => $value){
					$transactionMasterDetailID	= $value;
					$EmployeeID					= $arrayListEmployeeID[$key];
					$Neto 						= helper_StringToNumber($arrayListNeto[$key]);
					
					//Nuevo Detalle
					if($transactionMasterDetailID == 0){	
						$objTMD["companyID"] 					= $objTM["companyID"];
						$objTMD["transactionID"] 				= $objTM["transactionID"];
						$objTMD["transactionMasterID"] 			= $transactionMasterID;
						$objTMD["componentID"]					= $objComponentEmployee->componentID;
						$objTMD["componentItemID"] 				= $EmployeeID;
						$objTMD["quantity"] 					= 1;
						$objTMD["unitaryCost"]					= 1;
						$objTMD["cost"] 						= 1;
						
						$objTMD["unitaryAmount"]				= 0;
						$objTMD["amount"] 						= $Neto;									
						$objTMD["discount"]						= 0;
						$objTMD["unitaryPrice"]					= 0;
						$objTMD["promotionID"] 					= 0;
						
						$objTMD["reference1"]					= '';
						$objTMD["reference2"]					= '';
						$objTMD["reference3"]					= '';
						$objTMD["catalogStatusID"]				= 0;
						$objTMD["inventoryStatusID"]			= 0;
						$objTMD["isActive"]						= 1;
						$objTMD["quantityStock"]				= 0;
						$objTMD["quantiryStockInTraffic"]		= 0;
						$objTMD["quantityStockUnaswared"]		= 0;
						$objTMD["remaingStock"]					= 0;
						$objTMD["expirationDate"]				= NULL;
						$objTMD["inventoryWarehouseSourceID"]	= NULL;
						$objTMD["inventoryWarehouseTargetID"]	= NULL;
						$Total 									= $Total + $objTMD["amount"];
						$EntityID								= $EmployeeID;
						$this->Transaction_Master_Detail_Model->insert_app_posme(array_merge($objTMD,$this->getSaldoAdelanto($Neto)));
					}					
					//Editar Detalle
					else{						
						$objTMDActual					= $this->Transaction_Master_Detail_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID,intval($transactionMasterDetailID),$objComponentEmployee->componentID);
						$objTMDNew["amount"]			= $Neto;
						$objTMDNew["componentItemID"] 	= $EmployeeID;
						
						$Total 							= $Total + $objTMDNew["amount"];
						$EntityID						= $EmployeeID;
						$this->Transaction_Master_Detail_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$transactionMasterDetailID,array_merge($objTMDNew,$this->getSaldoAdelanto($Neto,$objTMDActual)));						
					}
					
					
				}
			}			
			
			//Actualizar Transaccion
			$objTM["amount"] 	= $Total;
			$objTM["entityID"] 	= $EntityID;
			$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTM);
			
			
			//Aplicar el Documento?
			if( $this->core_web_workflow->validateWorkflowStage("tb_transaction_master_rrhh_adelantos","statusID",$objTM["statusID"],COMMAND_APLICABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID) &&  $objTransactionMaster->statusID != $objTM["statusID"] ){
				
				//Actualizar Planilla.
				$query			= "CALL pr_planilla_update_adelanto (?,?,?);";			
				$resultQuery	= $this->Bd_Model->executeRender(
					$query,
					[$companyID,$transactionID,$transactionMasterID]
				);	
				
				//Crear Conceptos
				$this->core_web_concept->salaryAdvance($companyID,$transactionID,$transactionMasterID);
			
			}
			
			
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_adelantos/edit/companyID/'.$companyID.'/transactionID/'.$transactionID.'/transactionMasterID/'.$transactionMasterID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_adelantos/add');	
			}
			
		}
		catch(\Exception $ex){			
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
	function insertElement($dataSession){
		try{
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"add",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ALL_INSERT);	
			}
			
			
			
						
			
			
			
			
				
			
				
				
			
			$this->core_web_permission->getValueLicense($dataSession["user"]->companyID,get_class($this)."/"."index");
			//Obtener el Componente de Transacciones Other Input to Inventory
			$objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_rrhh_adelantos");
			if(!$objComponent)
			throw new \Exception("EL COMPONENTE 'tb_transaction_master_rrhh_adelantos' NO EXISTE...");
		
			$objComponentEmployee							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			//Obtener el Ciclo
			$objCycle 							= $this->Component_Cycle_Model->get_rowByCycleID(/*inicio get post*/ $this->request->getPost("txtCycleID"));
			
			if($this->core_web_accounting->cycleIsCloseByDate($dataSession["user"]->companyID,$objCycle->startOn))
			throw new \Exception("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO");
			
			
			//Obtener transaccion
			$transactionID 							= $this->core_web_transaction->getTransactionID($dataSession["user"]->companyID,"tb_transaction_master_rrhh_adelantos",0);
			$companyID 								= $dataSession["user"]->companyID;
			$objT 									= $this->Transaction_Model->getByCompanyAndTransaction($dataSession["user"]->companyID,$transactionID);
			
			$objTM["companyID"] 					= $dataSession["user"]->companyID;
			$objTM["transactionID"] 				= $transactionID;			
			$objTM["branchID"]						= $dataSession["user"]->branchID;
			$objTM["transactionNumber"]				= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_transaction_master_rrhh_adelantos",0);
			$objTM["transactionCausalID"] 			= $this->core_web_transaction->getDefaultCausalID($objTM["companyID"],$objTM["transactionID"]);
			$objTM["transactionOn"]					= date("Y-m-d H:m:s");
			$objTM["statusIDChangeOn"]				= date("Y-m-d H:m:s");
			$objTM["componentID"] 					= $objComponent->componentID;
			$objTM["note"] 							= /*inicio get post*/ $this->request->getPost("txtNote");//--fin peticion get o post
			$objTM["sign"] 							= $objT->signInventory;
			$objTM["currencyID"]					= /*inicio get post*/ $this->request->getPost("txtCurrencyID");//--fin peticion get o post
			$objTM["currencyID2"]					= $this->core_web_currency->getTarget($companyID,$objTM["currencyID"]);
			$objTM["exchangeRate"]					= $this->core_web_currency->getRatio($dataSession["user"]->companyID,date("Y-m-d"),1,$objTM["currencyID2"],$objTM["currencyID"]); //CORRECCION (tasa unica): argumentos invertidos; misma convencion que la factura
			$objTM["transactionOn2"]				= /*inicio get post*/ $this->request->getPost("txtDateAdelanto"); //Fecha en que se entrego el adelanto
			$objTM["reference1"] 					= /*inicio get post*/ $this->request->getPost("txtTypeID");
			$objTM["reference2"] 					= /*inicio get post*/ $this->request->getPost("txtCycleID");
			$objTM["reference3"] 					= "";
			$objTM["reference4"] 					= "";
			$objTM["descriptionReference"] 			= "reference1:Tipo de Adelanto,reference2: Ciclo contable del adelanto,transactionOn2: Fecha del adelanto";
			$objTM["statusID"] 						= /*inicio get post*/ $this->request->getPost("txtStatusID");
			$objTM["amount"] 						= 0;
			$objTM["isApplied"] 					= 0;
			$objTM["journalEntryID"] 				= 0;
			$objTM["entityID"] 						= 0;
			$objTM["classID"] 						= NULL;
			$objTM["areaID"] 						= NULL;
			$objTM["sourceWarehouseID"]				= NULL;
			$objTM["targetWarehouseID"]				= NULL;
			$objTM["isActive"]						= 1;
			$this->core_web_auditoria->setAuditCreated($objTM,$dataSession,$this->request);			
			
			
			$db=db_connect();
			$db->transStart();
			$transactionMasterID = $this->Transaction_Master_Model->insert_app_posme($objTM);
			
			//Crear la Carpeta para almacenar los Archivos del Documento
			mkdir(PATH_FILE_OF_APP."/company_".$objTM["companyID"]."/component_".$objComponent->componentID."/component_item_".$transactionMasterID, 0700,true);
			
			//Recorrer la lista del detalle del documento
			$arrayListTransactionMasterDetailID	= /*inicio get post*/ $this->request->getPost("txtTransactionMasterDetailID");
			$arrayListEmployeeID				= /*inicio get post*/ $this->request->getPost("txtEmployeeID");			
			$arrayListNeto						= /*inicio get post*/ $this->request->getPost("txtNeto");
			$Total								= 0;
			$EntityID							= 0;
			if(!empty($arrayListTransactionMasterDetailID)){
				foreach($arrayListTransactionMasterDetailID as $key => $value){
					$transactionMasterDetailID	= $value;
					$EmployeeID					= $arrayListEmployeeID[$key];
					$Neto 						= helper_StringToNumber($arrayListNeto[$key]); //Sin comas antes de sumar, igual que el update
					
					$objTMD["companyID"] 					= $objTM["companyID"];
					$objTMD["transactionID"] 				= $objTM["transactionID"];
					$objTMD["transactionMasterID"] 			= $transactionMasterID;
					$objTMD["componentID"]					= $objComponentEmployee->componentID;
					$objTMD["componentItemID"] 				= $EmployeeID;
					$objTMD["quantity"] 					= 1;
					$objTMD["unitaryCost"]					= 1;
					$objTMD["cost"] 						= 1;
					
					$objTMD["unitaryAmount"]				= 0;
					$objTMD["amount"] 						= $Neto;									
					$objTMD["discount"]						= 0;
					$objTMD["unitaryPrice"]					= 0;
					$objTMD["promotionID"] 					= 0;
					
					$objTMD["reference1"]					= '';
					$objTMD["reference2"]					= '';
					$objTMD["reference3"]					= '';
					$objTMD["catalogStatusID"]				= 0;
					$objTMD["inventoryStatusID"]			= 0;
					$objTMD["isActive"]						= 1;
					$objTMD["quantityStock"]				= 0;
					$objTMD["quantiryStockInTraffic"]		= 0;
					$objTMD["quantityStockUnaswared"]		= 0;
					$objTMD["remaingStock"]					= 0;
					$objTMD["expirationDate"]				= NULL;
					$objTMD["inventoryWarehouseSourceID"]	= NULL;
					$objTMD["inventoryWarehouseTargetID"]	= NULL;
					$Total 									= $Total + $objTMD["amount"];
					$EntityID								= $EmployeeID;
					$this->Transaction_Master_Detail_Model->insert_app_posme(array_merge($objTMD,$this->getSaldoAdelanto($Neto)));
				}
			}
			
			//Actualizar Transaccion
			$objTM["amount"] 	= $Total;
			$objTM["entityID"] 	= $EntityID;
			$this->Transaction_Master_Model->update_app_posme($companyID,$transactionID,$transactionMasterID,$objTM);
			
			
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_adelantos/edit/companyID/'.$companyID.'/transactionID/'.$transactionID.'/transactionMasterID/'.$transactionMasterID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_adelantos/add');	
			}
			
			
		}
		catch(\Exception $ex){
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
	function save($mode=""){
		 $mode = helper_SegmentsByIndex($this->uri->getSegments(),1,$mode);	
		 try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//Validar Formulario						
			$this->validation->setRule("txtCycleID","Ciclo","required");
			$this->validation->setRule("txtDateAdelanto","Fecha del adelanto","required|valid_date[Y-m-d]");
			
			 //Validar Formulario
			if(!$this->validation->withRequest($this->request)->run()){
				$stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
				$this->core_web_notification->set_message(true,$stringValidation);
				$this->response->redirect(base_url()."/".'app_planilla_adelantos/add');
				exit;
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
				$this->response->redirect(base_url()."/".'app_planilla_adelantos/add');
				exit;
			}
			
			
		}
		catch(\Exception $ex){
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
	
	function add(){ 
	
		try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
						$permited = false;
						$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						
						if(!$permited)
						throw new \Exception(NOT_ACCESS_CONTROL);
						
						$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"add",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						if ($resultPermission 	== PERMISSION_NONE)
						throw new \Exception(NOT_ALL_INSERT);			
			
			}				 
			
			//Cargar Librerias
			
			
			
			//Obtener el componente de Item
			$objComponentCalendarPay	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_rrhh_adelantos");
			if(!$objComponentCalendarPay)
			throw new \Exception("EL COMPONENTE 'tb_transaction_master_rrhh_adelantos' NO EXISTE...");
		
			$objComponentEmployee	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			$dataView["companyID"]				= $dataSession["user"]->companyID;
			$dataView["userID"]					= $dataSession["user"]->userID;
			$dataView["userName"]				= $dataSession["user"]->nickname;
			$dataView["roleID"]					= $dataSession["role"]->roleID;
			$dataView["roleName"]				= $dataSession["role"]->name;
			$dataView["branchID"]				= $dataSession["branch"]->branchID;
			$dataView["branchName"]				= $dataSession["branch"]->name;
			
			
			$dataView["objComponentCalendarPay"]= $objComponentCalendarPay;
			$dataView["objComponentEmployee"]	= $objComponentEmployee;
			//$dataView["objListCycle"]			= $this->Component_Cycle_Model->get_rowByCompanyIDFecha($dataView["companyID"],date("Y-m-d"));
			//Obtener el Parametro Estado Cerrado de los Ciclos Contables.
			$objCompanyParameter 				= $this->core_web_parameter->getParameter("ACCOUNTING_CYCLE_WORKFLOWSTAGECLOSED",$dataSession["user"]->companyID);
			
			$dataView["objListCycle"]			= $this->Component_Cycle_Model->get_rowByCompanyID_TopCycleOpenAscAndOpen($dataView["companyID"],100,$objCompanyParameter->value);
			
			$dataView["objListType"]			= $this->core_web_catalog->getCatalogAllItem("tb_transaction_master_rrhh_adelantos","typeID",$dataView["companyID"]);
			$dataView["objListCurrency"]		= $this->Company_Currency_Model->getByCompany($dataView["companyID"]);
			$dataView["objListWorkflowStage"]	= $this->core_web_workflow->getWorkflowInitStage("tb_transaction_master_rrhh_adelantos","statusID",$dataView["companyID"],$dataView["branchID"],$dataView["roleID"]);
			
			
			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataView["useMobile"]			= $dataSession["user"]->useMobile;
			$dataSession["head"]			= /*--inicio view*/ view('app_planilla_adelantos/news_head',$dataView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_planilla_adelantos/news_body',$dataView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_planilla_adelantos/news_script',$dataView);//--finview
			$dataSession["footer"]			= "";
			return view("core_masterpage/default_masterpage",$dataSession);//--finview-r
			
		}
		catch(\Exception $ex){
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
	function index($dataViewID = null){	
		try{ 
		
			//Librerias
			
			
			
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){				
				
						$permited = false;
						$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						
						if(!$permited)
						throw new \Exception(NOT_ACCESS_CONTROL);
						
						$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
						if ($resultPermission 	== PERMISSION_NONE)
						throw new \Exception(NOT_ACCESS_FUNCTION);			
			
			}	
			//Obtener el componente Para mostrar la lista de AccountType
			$objComponent		= $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_rrhh_adelantos");
			if(!$objComponent)
			throw new \Exception("00409 EL COMPONENTE 'tb_transaction_master_rrhh_adelantos' NO EXISTE...");
			
			
			$esMovil = $dataSession["user"]->useMobile == 1 || $this->request->getUserAgent()->isMobile();

			//Vista por defecto PC
			if($dataViewID == null and  !$this->request->getUserAgent()->isMobile() ){				
				$targetComponentID			= 0;	
				$parameter["{companyID}"]	= $this->session->get('user')->companyID;
				$dataViewData				= $this->core_web_view->getViewDefault($this->session->get('user'),$objComponent->componentID,CALLERID_LIST,$targetComponentID,$resultPermission,$parameter);			
				$dataViewRender				= $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData,'ListView',"fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData,'ListView',"fnTableSelectedRow");
			}		
			//Vista por defecto MOBILE
			else if( $this->request->getUserAgent()->isMobile() ){
				$parameter["{companyID}"]	= $this->session->get('user')->companyID;
				$targetComponentID			= 0;
				$dataViewData				= $this->core_web_view->getViewDefault($this->session->get('user'),$objComponent->componentID,CALLERID_LIST,$targetComponentID,$resultPermission,$parameter);
				$dataViewRender				= $this->core_web_view->renderGreedMobile($dataViewData,'ListView',"fnTableSelectedRow");
			} 
			//Vista Por Id
			else 
			{
				$parameter["{companyID}"]	= $this->session->get('user')->companyID;
				$dataViewData				= $this->core_web_view->getViewBy_DataViewID($this->session->get('user'),$objComponent->componentID,$dataViewID,CALLERID_LIST,$resultPermission,$parameter); 			
				$dataViewRender				= $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData,'ListView',"fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData,'ListView',"fnTableSelectedRow");
			}
			 
			//Renderizar Resultado
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_planilla_adelantos/list_head');//--finview
			$dataSession["footer"]			= /*--inicio view*/ view('app_planilla_adelantos/list_footer');//--finview
			$dataSession["body"]			= $dataViewRender; 
			$dataSession["script"]			= /*--inicio view*/ view('app_planilla_adelantos/list_script');//--finview
			$dataSession["script"]			= $dataSession["script"].$this->core_web_javascript->createVar("componentID",$objComponent->componentID);   
			return view("core_masterpage/default_masterpage",$dataSession);//--finview-r	
		}
		catch(\Exception $ex){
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
	
}
?>