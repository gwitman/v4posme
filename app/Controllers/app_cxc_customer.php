<?php
//posme:2023-02-27
namespace App\Controllers;
use Config\Services;

class app_cxc_customer extends _BaseController {
	
       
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
			
		
			//Redireccionar datos
									
			$companyID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"companyID");//--finuri
			$branchID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"branchID");//--finuri	
			$entityID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"entityID");//--finuri	
			$callback		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"callback");//--finuri	
			
			$branchIDUser	= $dataSession["user"]->branchID;
			$roleID 		= $dataSession["role"]->roleID;		
			$callback		= $callback === "" ?  "false" : $callback ;
			
			if((!$companyID || !$branchID || !$entityID))
			{ 
				$this->response->redirect(base_url()."/".'app_cxc_customer/add');	
			} 		
			
			
			//Obtener el Registro			
			$datView["objEntity"]	 			= $this->Entity_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objNatural"]	 			= $this->Natural_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objLegal"]	 			= $this->Legal_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objCustomer"]	 			= $this->Customer_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objEntityListEmail"]		= $this->Entity_Email_Model->get_rowByEntity($companyID,$branchID,$entityID);
			$datView["objEntityListPhone"]		= $this->Entity_Phone_Model->get_rowByEntity($companyID,$branchID,$entityID);
			$datView["objCustomerCredit"]		= $this->Customer_Credit_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objCustomerCreditLine"]	= $this->Customer_Credit_Line_Model->get_rowByEntity($companyID,$branchID,$entityID);
			$datView["objCustomerSinRiesgo"]	= $this->Customer_Consultas_Sin_Riesgo_Model->get_rowByCedula_FileName($companyID,str_replace("-","",$datView["objCustomer"]->identification));
			$datView["objPaymentMethod"]        = $this->Customer_Payment_Method_Model->get_rowByEntityID($entityID);
			$datView["callback"]				= $callback;
			$objComponent						= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponent)
			throw new \Exception("00409 EL COMPONENTE 'tb_customer' NO EXISTE...");
			
			$objComponentAccount				= $this->core_web_tools->getComponentIDBy_ComponentName("tb_account");
			if(!$objComponentAccount)
			throw new \Exception("EL COMPONENTE 'tb_account' NO EXISTE...");
			
			$objComponentEmployer	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployer)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			$objListEntityAccount 						= $this->Entity_Account_Model->get_rowByEntity($companyID,$objComponent->componentID,$entityID);
			$objFirstEntityAccount						= $objListEntityAccount[0];
			$objAccount 								= $this->Account_Model->get_rowByPK($companyID,$objFirstEntityAccount->accountID);
			
			//Obtener Informacion
			$datView["objComponentEmployer"]			= $objComponentEmployer;
			$datView["objListWorkflowStage"]			= $this->core_web_workflow->getWorkflowStageByStageInit("tb_customer","statusID",$datView["objCustomer"]->statusID,$companyID,$branchIDUser,$roleID);
			$datView["objListCurrency"]					= $this->Company_Currency_Model->getByCompany($companyID);			
			$datView["objComponent"] 					= $objComponent;
			$datView["objCurrency"]						= $this->core_web_currency->getCurrencyDefault($companyID);
			$datView["objListIdentificationType"]		= $this->core_web_catalog->getCatalogAllItem("tb_customer","identificationType",$companyID);
			$datView["objListCountry"]					= $this->core_web_catalog->getCatalogAllItem("tb_customer","countryID",$companyID);
			$datView["objListState"]					= $this->core_web_catalog->getCatalogAllItem_Parent("tb_customer","stateID",$companyID,$datView["objCustomer"]->countryID);
			$datView["objListCity"]						= $this->core_web_catalog->getCatalogAllItem_Parent("tb_customer","cityID",$companyID,$datView["objCustomer"]->stateID);
			$datView["objListClasificationID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","clasificationID",$companyID);
			$datView["objListCustomerTypeID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","customerTypeID",$companyID);
			$datView["objListCategoryID"]				= $this->core_web_catalog->getCatalogAllItem("tb_customer","categoryID",$companyID);
			$datView["objListSubCategoryID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","subCategoryID",$companyID);
			$datView["objListTypePay"]					= $this->core_web_catalog->getCatalogAllItem("tb_customer","typePay",$companyID);
			$datView["objListFormContactID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","formContactID",$companyID);
			$datView["objListPayConditionID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","payConditionID",$companyID);
			$datView["objListSexoID"]					= $this->core_web_catalog->getCatalogAllItem("tb_customer","sexoID",$companyID);
			$datView["objListTypeID"]			        = $this->core_web_catalog->getCatalogAllItem("tb_customer_payment_method","typeID",$companyID);
			$datView["objListEstadoCivilID"]			= $this->core_web_catalog->getCatalogAllItem("tb_naturales","statusID",$companyID);
			
			$datView["objListProfesionID"] 				= $this->core_web_catalog->getCatalogAllItem("tb_naturales","profesionID",$companyID);
			
			$datView["objListTypeFirmID"] 				= $this->core_web_catalog->getCatalogAllItem("tb_customer","typeFirm",$companyID);
			$datView["objComponentAccount"] 			= $objComponentAccount;
			$datView["objEntityAccount"] 				= $objFirstEntityAccount;
			$datView["objAccount"] 						= $objAccount;
			$datView["useMobile"]						= $dataSession["user"]->useMobile;			
			$datView["company"]							= $dataSession["company"];
			
			//Obtener colaborador
			$datView["objEmployer"]					= $this->Employee_Model->get_rowByEntityID($companyID,$datView["objCustomer"]->entityContactID);
			$entityEmployeerID						= helper_RequestGetValueObjet($datView["objEmployer"],"entityID",0);
			$datView["objEmployerNatural"]			= $this->Natural_Model->get_rowByPK($datView["objCustomer"]->companyID,$datView["objCustomer"]->branchID,$entityEmployeerID);
			$datView["objEmployerLegal"]			= $this->Legal_Model->get_rowByPK($datView["objCustomer"]->companyID,$datView["objCustomer"]->branchID,$entityEmployeerID);
			
			//Obtener Cliente que referencia
			$datView["objCustomerReferente"]				= null;
			$datView["objCustomerReferenteNatural"]			= null;
			$datView["objCustomerReferenteLegal"]			= null;
			$entityIDCustomerReference 						= $datView["objCustomer"]->entityReferenceID;
			if(!is_null($entityIDCustomerReference) && is_numeric($entityIDCustomerReference) && floatval($entityIDCustomerReference) > 0 )
			{
				
				$datView["objCustomerReferente"]			= $this->Customer_Model->get_rowByEntity($companyID,$datView["objCustomer"]->entityReferenceID);			
				$datView["objCustomerReferenteNatural"]		= $this->Natural_Model->get_rowByPK($datView["objCustomer"]->companyID,$datView["objCustomer"]->branchID,$datView["objCustomerReferente"]->entityID);
				$datView["objCustomerReferenteLegal"]		= $this->Legal_Model->get_rowByPK($datView["objCustomer"]->companyID,$datView["objCustomer"]->branchID,$datView["objCustomerReferente"]->entityID);
			}
			
			
			$datView["objListSituationID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer_frecuency_actuations","situationID",$companyID);
			$datView["objListFrecuencyContactID"]	= $this->core_web_catalog->getCatalogAllItem("tb_customer_frecuency_actuations","frecuencyContactID",$companyID);
			$datView['objCustomerFrecuency']		= $this->Customer_Frecuency_Actuations_Model->get_rowByEntityID($entityID);
			$datView["title"]						= getBehavio($dataSession["company"]->type,"app_cxc_customer","labelTitlePageEdit","CLIENTE");
			$datView["objListCompanyPageSetting"]	= $this->Company_Page_Setting_Model->get_rowByKeyAndController($dataSession["company"]->type,"app_cxc_customer");
			//Obtener catalogos de tipos de leads
			$objPCatalogTypeLeads 	= $this->Public_Catalog_Model->asObject()->
										where("systemName","tb_customer.typeLeads")->
										where("flavorID",$dataSession["company"]->flavorID)->
										where("isActive",1)->
										first();
			$objPCItemTypeLeads		= $this->Public_Catalog_Detail_Model->asObject()->
										where("publicCatalogID",helper_RequestGetValueObjet($objPCatalogTypeLeads,"publicCatalogID",0))->
										where( "isActive",1)->
										findAll();
			$datView["objPCItemTypeLeads"]	
										= $objPCItemTypeLeads;
										
			//Obtener catalogos de sub tipos de leads
			$objPCatalogSubTypeLeads 	= $this->Public_Catalog_Model->asObject()->
										where("systemName","tb_customer.subTypeLeads")->
										where("flavorID",$dataSession["company"]->flavorID)->
										where("isActive",1)->
										first();
			$objPCItemSubTypeLeads		= $this->Public_Catalog_Detail_Model->asObject()->
										where("publicCatalogID",helper_RequestGetValueObjet($objPCatalogSubTypeLeads,"publicCatalogID",0))->
										where( "isActive",1)->
										findAll();
			$datView["objPCItemSubTypeLeads"]	
										= $objPCItemSubTypeLeads;
										
			//Obtener catalogos de categoria de leads
			$objPCatalogCategoryLeads 	= $this->Public_Catalog_Model->asObject()->
										where("systemName","tb_customer.categoryLeads")->
										where("flavorID",$dataSession["company"]->flavorID)->
										where("isActive",1)->
										first();
			$objPCItemCategoryLeads		= $this->Public_Catalog_Detail_Model->asObject()->
										where("publicCatalogID",helper_RequestGetValueObjet($objPCatalogCategoryLeads,"publicCatalogID",0))->
										where( "isActive",1)->
										findAll();
			$datView["objPCItemCategoryLeads"]	= $objPCItemCategoryLeads;
		
			$objParameterCantidadItemPoup				= $this->core_web_parameter->getParameter("INVOICE_CANTIDAD_ITEM",$companyID);			
			$objParameterCantidadItemPoup 				= $objParameterCantidadItemPoup->value;
			$datView["objParameterCantidadItemPoup"] 	= $objParameterCantidadItemPoup;
			
			
			//Obtener el componente de Item
            $objComponentItem	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_item");
            if(!$objComponentItem)
                throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");
			$datView["objComponentItem"] = $objComponentItem;
			
			//Obtener historial de leads del cliente
			$datView["objListTrackingLead"]	= $this->Transaction_Master_Model->getRowAll_Lead_ByEntityID($entityID);

			//Renderizar Resultado
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			=  $this->core_web_notification->get_message();
			
			$dataSession["head"]			= /*--inicio view*/ view('app_cxc_customer/edit_head',$datView);//--finview			
			$dataSession["body"]			= /*--inicio view*/ view('app_cxc_customer/edit_body',$datView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_cxc_customer/edit_script',$datView);//--finview
			$dataSession["footer"]			= "";				
			
			
			if($callback == "false")
			{
				
				return view("core_masterpage/default_masterpage",$dataSession);//--finview-r
			}
			else
			{
				
				return view("core_masterpage/default_popup",$dataSession);//--finview-r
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
			$companyID 			= /*inicio get post*/ $this->request->getPost("companyID");
			$branchID 			= /*inicio get post*/ $this->request->getPost("branchID");				
			$entityID 			= /*inicio get post*/ $this->request->getPost("entityID");				
			
			if((!$companyID && !$branchID && !$entityID)){
					throw new \Exception(NOT_PARAMETER);			
					 
			} 
			
			
			if ($entityID == APP_CUSTOMER01)
			{
				throw new \Exception("No es posible eliminar el cliente, edite el nombre");
			}
			
			
			if ($entityID == APP_CUSTOMER02)
			{
				throw new \Exception("No es posible eliminar el cliente, edite el nombre");
			}
			
			
			
			//OBTENER EL CLIENTE
			$objCustomer 		= $this->Customer_Model->get_rowByPK($companyID,$branchID,$entityID);	
			
			
			//PERMISO SOBRE EL REGISTRO
			if ($resultPermission 	== PERMISSION_ME && ($objCustomer->createdBy != $dataSession["user"]->userID))
			throw new \Exception(NOT_DELETE);
			
			
			//PERMISO PUEDE ELIMINAR EL REGISTRO SEGUN EL WORKFLOW
			if(!$this->core_web_workflow->validateWorkflowStage("tb_customer","statusID",$objCustomer->statusID,COMMAND_ELIMINABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_DELETE);
			
			//Eliminar el Registro
			$this->Customer_Model->delete_app_posme($companyID,$branchID,$entityID);
					
			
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
			$objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponent)
			throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
			
			
			$branchID 								= $dataSession["user"]->branchID;
			$roleID 								= $dataSession["role"]->roleID;
			$companyID 								= $dataSession["user"]->companyID;
			
			//Moneda Dolares
			date_default_timezone_set(APP_TIMEZONE); 
			$objCurrencyDolares						= $this->core_web_currency->getCurrencyExternal($companyID);
			$dateOn 								= date("Y-m-d");
			$dateOn 								= date_format(date_create($dateOn),"Y-m-d");
			$exchangeRate 							= 0;
			$exchangeRateTotal 						= 0;
			$exchangeRateAmount 					= 0;
			
			$companyID_ 							= /*inicio get post*/ $this->request->getPost("txtCompanyID");
			$branchID_								= /*inicio get post*/ $this->request->getPost("txtBranchID");
			$entityID_								= /*inicio get post*/ $this->request->getPost("txtEntityID");
			$callback  								= /*inicio get post*/ $this->request->getPost("txtCallback"); 									
			$objCustomer							= $this->Customer_Model->get_rowByPK($companyID_,$branchID_,$entityID_);
			$oldStatusID 							= $objCustomer->statusID;
			
			//Validar Edicion por el Usuario
			if ($resultPermission 	== PERMISSION_ME && ($objCustomer->createdBy != $dataSession["user"]->userID))
			throw new \Exception(NOT_EDIT);
			
			//Validar si el estado permite editar
			if(!$this->core_web_workflow->validateWorkflowStage("tb_customer","statusID",$objCustomer->statusID,COMMAND_EDITABLE_TOTAL,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_EDIT);					
			
			
			
			$db=db_connect();
			$db->transStart();			
			//El Estado solo permite editar el workflow
			if($this->core_web_workflow->validateWorkflowStage("tb_customer","statusID",$oldStatusID,COMMAND_EDITABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){				
				//Solo se envia el estado: los saldos de notas de credito (balanceCor / balanceDol) no se tocan desde esta pantalla
				$objCustomerStatus 				= array();
				$objCustomerStatus["statusID"] 	= /*inicio get post*/ $this->request->getPost('txtStatusID');//--fin peticion get o post
				$this->Customer_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objCustomerStatus);
			}
			else{
				$objNatural["isActive"]		= true;
				$objNatural["firstName"]	= /*inicio get post*/ $this->request->getPost("txtFirstName");//--fin peticion get o post
				$objNatural["lastName"]		= /*inicio get post*/ $this->request->getPost("txtLastName");//--fin peticion get o post
				$objNatural["address"]		= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
				
				$objNatural["statusID"]		= /*inicio get post*/ $this->request->getPost("txtCivilStatusID");//--fin peticion get o post
				
				$objNatural["profesionID"]	= /*inicio get post*/ $this->request->getPost("txtProfesionID");//--fin peticion get o post
				$this->Natural_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objNatural);
				$objLegal["isActive"]		= true;
				$objLegal["comercialName"]	= /*inicio get post*/ $this->request->getPost("txtCommercialName");//--fin peticion get o post
				$objLegal["legalName"]		= /*inicio get post*/ $this->request->getPost("txtLegalName");//--fin peticion get o post
				$objLegal["address"]		= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
				$this->Legal_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objLegal);
				
				$findPaymentMethod            = $this->Customer_Payment_Method_Model->get_rowByEntityID($entityID_);
				$objPaymentMethod['name']     = /*inicio get post*/ $this->request->getPost("txtNombreTarjeta");//--fin peticion get o post;
				$objPaymentMethod['number']   = /*inicio get post*/ $this->request->getPost("txtNumeroTarjeta");//--fin peticion get o post;
				$objPaymentMethod['email']    = /*inicio get post*/ $this->request->getPost("txtEmailTarjeta");//--fin peticion get o post;
				$objPaymentMethod['expirationDate']=/*inicio get post*/ $this->request->getPost("txtVencimientoTarjeta");//--fin peticion get o post;
				$objPaymentMethod['cvc']      = /*inicio get post*/ $this->request->getPost("txtCodigoCvc");//--fin peticion get o post;
				$objPaymentMethod['typeID']   = /*inicio get post*/ $this->request->getPost("txtTipoTarjeta");//--fin peticion get o post;
				if(is_null($findPaymentMethod)){
					$objPaymentMethod['entityID']=$entityID_;
					$objPaymentMethod['statusID']=1;
					$objPaymentMethod['isActive']=true;
					$this->Customer_Payment_Method_Model->insert_app_posme($objPaymentMethod);
				}else{
					$this->Customer_Payment_Method_Model->update_app_posme($entityID_,$objPaymentMethod);
				}

				$objCustomer 						= NULL;
				$objCustomer["identificationType"]	= /*inicio get post*/ $this->request->getPost('txtIdentificationTypeID');//--fin peticion get o post
				$objCustomer["identification"]		= /*inicio get post*/ $this->request->getPost('txtIdentification');//--fin peticion get o post
				
				$validarCedula 				= $this->core_web_parameter->getParameterValue("CXC_VALIDAR_CEDULA_REPETIDA",$companyID);
				
				//validar que se permita la omision de la cedula
				if(strcmp($validarCedula,"true") == 0){
					//Validar que ya existe el cliente
					$objCustomerOld						= $this->Customer_Model->get_rowByIdentification($companyID,$objCustomer["identification"]);
					if($objCustomerOld)
					{
						if($objCustomerOld->entityID != $entityID_ )
						{
							throw new \Exception("Error identificacion del cliente ya existe.");
						}
					}
				}
				
				
				$customerFrecuencyActuations =/*inicio get post*/ $this->request->getPost("customerFrecuencyActuations");//--fin peticion get o post
				if(!is_null($customerFrecuencyActuations)){
					$this->Customer_Frecuency_Actuations_Model->deleteWhereIDNotIn($entityID_,$customerFrecuencyActuations);
					$nombreRecordatorios = /*inicio get post*/ $this->request->getPost("txtNombreRecordatorioArray");//--fin peticion get o post
					$situationes         = /*inicio get post*/ $this->request->getPost("txtSituationIDArray");//--fin peticion get o post
					$frecuenias 		 = /*inicio get post*/ $this->request->getPost("txtFrecuencyContactIDArray");//--fin peticion get o post
					$cant = count($customerFrecuencyActuations)-1;
					for($i=$cant; $i>=0;$i--){
						$objFrecuencyActuations['entityID'] = $entityID_;						
						$objFrecuencyActuations['name'] = $nombreRecordatorios[$i];
						$objFrecuencyActuations['situationID'] = $situationes[$i];
						$objFrecuencyActuations['frecuencyContactID'] = $frecuenias[$i];
						$objFrecuencyActuations['isActive'] = 1;
						$idFrecuencia = $customerFrecuencyActuations[$i];
						if($idFrecuencia==0){
							$objFrecuencyActuations['createdOn'] = date('Y-m-d H:i:s');
							$objFrecuencyActuations['isApply'] = 0;
							$this->Customer_Frecuency_Actuations_Model->insert_app_posme($objFrecuencyActuations);
						}else{
							$this->Customer_Frecuency_Actuations_Model->update_app_posme($entityID_,$idFrecuencia,$objFrecuencyActuations);
						}	
					}
				}

				$objCustomer["countryID"]			= /*inicio get post*/ $this->request->getPost('txtCountryID');//--fin peticion get o post
				$objCustomer["stateID"]				= /*inicio get post*/ $this->request->getPost('txtStateID');//--fin peticion get o post
				$objCustomer["cityID"]				= /*inicio get post*/ $this->request->getPost("txtCityID");//--fin peticion get o post
				$objCustomer["location"]			= /*inicio get post*/ $this->request->getPost("txtLocation");//--fin peticion get o post
				$objCustomer["address"]				= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
				$objCustomer["currencyID"]			= /*inicio get post*/ $this->request->getPost("txtCurrencyID");//--fin peticion get o post
				$objCustomer["clasificationID"]		= /*inicio get post*/ $this->request->getPost('txtClasificationID');//--fin peticion get o post
				$objCustomer["categoryID"]			= /*inicio get post*/ $this->request->getPost('txtCategoryID');//--fin peticion get o post
				$objCustomer["subCategoryID"]		= /*inicio get post*/ $this->request->getPost('txtSubCategoryID');//--fin peticion get o post
				$objCustomer["customerTypeID"]		= /*inicio get post*/ $this->request->getPost("txtCustomerTypeID");//--fin peticion get o post
				$objCustomer["birthDate"]			= /*inicio get post*/ $this->request->getPost("txtBirthDate");//--fin peticion get o post
				$objCustomer["dateContract"]		= /*inicio get post*/ $this->request->getPost("txtDateContract");//--fin peticion get o post
				$objCustomer["statusID"]			= /*inicio get post*/ $this->request->getPost('txtStatusID');//--fin peticion get o post
				$objCustomer["typePay"]				= /*inicio get post*/ $this->request->getPost('txtTypePayID');//--fin peticion get o post
				$objCustomer["payConditionID"]		= /*inicio get post*/ $this->request->getPost('txtPayConditionID');//--fin peticion get o post
				$objCustomer["sexoID"]				= /*inicio get post*/ $this->request->getPost('txtSexoID');//--fin peticion get o post
				$objCustomer["reference1"]			= /*inicio get post*/ $this->request->getPost("txtReference1");//--fin peticion get o post
				$objCustomer["reference2"]			= /*inicio get post*/ $this->request->getPost("txtReference2");//--fin peticion get o post
				$objCustomer["reference3"]			= /*inicio get post*/ $this->request->getPost("txtReference3");//--fin peticion get o post
				$objCustomer["reference4"]			= /*inicio get post*/ $this->request->getPost("txtReference4");//--fin peticion get o post
				$objCustomer["reference5"]			= /*inicio get post*/ $this->request->getPost("txtReference5");//--fin peticion get o post
				$objCustomer["balancePoint"]		= /*inicio get post*/ $this->request->getPost("txtBalancePoint");//--fin peticion get o post
				$objCustomer["phoneNumber"]			= /*inicio get post*/ $this->request->getPost("txtPhoneNumber");//--fin peticion get o post
				$objCustomer["typeFirm"]			= /*inicio get post*/ $this->request->getPost("txtTypeFirmID");//--fin peticion get o post
				$objCustomer["budget"]				= /*inicio get post*/ $this->request->getPost("txtBudget");//--fin peticion get o post
				$objCustomer["isActive"]			= true;
				$objCustomer["entityContactID"]		= /*inicio get post*/ $this->request->getPost("txtEmployerID");
				$objCustomer["entityReferenceID"]	= /*inicio get post*/ $this->request->getPost("txtCustomerIDReference");
				$objCustomer["modifiedOn"]			= helper_getDateTime();
				$objCustomer["formContactID"]		= /*inicio get post*/ $this->request->getPost("txtFormContactID");//--fin peticion get o post				
				if(isset($_POST['txtAllowWhatsappPromotions']))
					$objCustomer["allowWhatsappPromotions"]	 	= $this->request->getPost("txtAllowWhatsappPromotions");
				else 
					$objCustomer["allowWhatsappPromotions"]		= 0 ;
						
				if(isset($_POST['txtAllowWhatsappCollection']))
					$objCustomer["allowWhatsappCollection"]	 	= $this->request->getPost("txtAllowWhatsappCollection");
				else 
					$objCustomer["allowWhatsappCollection"]		= 0 ;
				
				//Guardar la foto
				$file = $this->request->getFile('txtPhoto');
				if( $file && $file->isValid() && !$file->hasMoved())
				{
					
					// Validar tipo y tamaño
					$validationRule = [
						'txtPhoto' => [
							'label' => 'Foto',
							'rules' => 'uploaded[txtPhoto]'
								. '|is_image[txtPhoto]'							
								. '|max_size[txtPhoto,20480]', // 20MB
						],
					];

					if (!$this->validate($validationRule)) {					
						log_message("error",print_r($this->validator->getErrors(),true));
					}

					//wg-if (!$this->validate($validationRule)) {
					//wg-	return redirect()->back()
					//wg-		->withInput()
					//wg-		->with('errors', $this->validator->getErrors());
					//wg-}

					
					
					// Generar nombre único
					$newName 		= 'foto.'.$file->getExtension();
					$urlPath 		= "/company_".$companyID."/component_".$objComponent->componentID."/component_item_".$entityID_;
					$documentoPath 	= PATH_FILE_OF_APP.$urlPath;

					if (!file_exists($documentoPath))
					{
						mkdir($documentoPath, 0755,true);
						chmod($documentoPath, 0755);
					}
					
					
					
					// Mover archivo
					$file->move($documentoPath, $newName, true);
					$objCustomer["reference6"]			= APP_URL_RESOURCE_CSS_JS.'/resource/file_company'.$urlPath.'/'.$newName;
				}			
				$this->Customer_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objCustomer);
				
				//Actualizar Customer Credit
				$objCustomerCredit 							= $this->Customer_Credit_Model->get_rowByPK($companyID_,$branchID_,$entityID_);
				$objCustomerCreditNew["limitCreditDol"] 	= helper_StringToNumber(/*inicio get post*/ $this->request->getPost("txtLimitCreditDol"));				
				$objCustomerCreditNew["balanceDol"] 		= helper_StringToNumber(/*inicio get post*/ $this->request->getPost("txtLimitBalanceDol"));
				$objCustomerCreditNew["incomeDol"] 			= helper_StringToNumber(/*inicio get post*/ $this->request->getPost("txtIncomeDol"));				
				$this->Customer_Credit_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objCustomerCreditNew);
				
				//actualizar cuenta
				$objListEntityAccount 					= $this->Entity_Account_Model->get_rowByEntity($companyID_,$objComponent->componentID,$entityID_);
				$objFirstEntityAccount					= $objListEntityAccount[0];
				
				$objEntityAccount["accountID"]			= empty(/*inicio get post*/ $this->request->getPost("txtAccountID")) ? 0 : /*inicio get post*/ $this->request->getPost("txtAccountID");
				$this->Entity_Account_Model->update_app_posme($objFirstEntityAccount->entityAccountID,$objEntityAccount);
			
			}
			
			
			//Email
			$this->Entity_Email_Model->deleteByEntity($companyID_,$branchID_,$entityID_);
			$arrayListEntityEmail 				= /*inicio get post*/ $this->request->getPost("txtEntityEmail");
			$arrayListEntityEmailIsPrimary		= /*inicio get post*/ $this->request->getPost("txtEmailIsPrimary");			
			if(!empty($arrayListEntityEmail))
			foreach($arrayListEntityEmail as $key => $value){
				$objEntityEmail["companyID"]	= $companyID_;
				$objEntityEmail["branchID"]		= $branchID_;
				$objEntityEmail["entityID"]		= $entityID_;
				$objEntityEmail["email"]		= $value;
				$objEntityEmail["isPrimary"]	= $arrayListEntityEmailIsPrimary[$key] == 1 ? true : false;
				$this->Entity_Email_Model->insert_app_posme($objEntityEmail);
			}
			
			//Phone
			$this->Entity_Phone_Model->deleteByEntity($companyID_,$branchID_,$entityID_);
			$arrayListEntityPhoneTypeID			= /*inicio get post*/ $this->request->getPost("txtEntityPhoneTypeID");
			$arrayListEntityPhoneNumber 		= /*inicio get post*/ $this->request->getPost("txtEntityPhoneNumber");
			$arrayListEntityPhoneIsPrimary 		= /*inicio get post*/ $this->request->getPost("txtEntityPhoneIsPrimary");			
			if(!empty($arrayListEntityPhoneTypeID))
			foreach($arrayListEntityPhoneTypeID as $key => $value){
				$objEntityPhone["companyID"]	= $companyID_;
				$objEntityPhone["branchID"]		= $branchID_;
				$objEntityPhone["entityID"]		= $entityID_;
				$objEntityPhone["typeID"]		= $value;
				$objEntityPhone["number"]		= $arrayListEntityPhoneNumber[$key];
				$objEntityPhone["isPrimary"]	= $arrayListEntityPhoneIsPrimary[$key];
				$this->Entity_Phone_Model->insert_app_posme($objEntityPhone);
			}	
			
			//Lineas de Creditos
			$arrayListCustomerCreditLineID	= /*inicio get post*/ $this->request->getPost("txtCustomerCreditLineID");
			$arrayListCreditLineID			= /*inicio get post*/ $this->request->getPost("txtCreditLineID");
			$arrayListCreditCurrencyID		= /*inicio get post*/ $this->request->getPost("txtCreditCurrencyID");
			$arrayListCreditStatusID		= /*inicio get post*/ $this->request->getPost("txtCreditStatusID");
			$arrayListCreditInterestYear	= /*inicio get post*/ $this->request->getPost("txtCreditInterestYear");
			$arrayListCreditInterestPay		= /*inicio get post*/ $this->request->getPost("txtCreditInterestPay");
			$arrayListCreditTotalPay		= /*inicio get post*/ $this->request->getPost("txtCreditTotalPay");
			$arrayListCreditTotalDefeated	= /*inicio get post*/ $this->request->getPost("txtCreditTotalDefeated");
			$arrayListCreditDateOpen		= /*inicio get post*/ $this->request->getPost("txtCreditDateOpen");
			$arrayListCreditPeriodPay		= /*inicio get post*/ $this->request->getPost("txtCreditPeriodPay");
			$arrayListCreditDateLastPay		= /*inicio get post*/ $this->request->getPost("txtCreditDateLastPay");
			$arrayListCreditTerm			= /*inicio get post*/ $this->request->getPost("txtCreditTerm");
			$arrayListCreditNote			= /*inicio get post*/ $this->request->getPost("txtCreditNote");
			$arrayListCreditLine			= /*inicio get post*/ $this->request->getPost("txtLine");
			$arrayListCreditNumber			= /*inicio get post*/ $this->request->getPost("txtLineNumber");
			$arrayListCreditLimit			= /*inicio get post*/ $this->request->getPost("txtLineLimit");
			$arrayListCreditBalance			= /*inicio get post*/ $this->request->getPost("txtLineBalance");
			$arrayListCreditStatus			= /*inicio get post*/ $this->request->getPost("txtLineStatus");
			$arrayListTypeAmortization		= /*inicio get post*/ $this->request->getPost("txtTypeAmortization");
			$arrayListDayExcluded			= /*inicio get post*/ $this->request->getPost("txtDayExcluded");
			
			$limitCreditLine 				= 0;
			//Limpiar Lineas de Creditos
			$this->Customer_Credit_Line_Model->deleteWhereIDNotIn($companyID_,$branchID_,$entityID_,$arrayListCustomerCreditLineID);
			
			if(!empty($arrayListCustomerCreditLineID))
			foreach($arrayListCustomerCreditLineID as $key => $value){
			
				$customerCreditLineID 						= $value;
				if($customerCreditLineID == 0 ){
					$objCustomerCreditLine					= NULL;
					$objCustomerCreditLine["companyID"]		= $companyID_;
					$objCustomerCreditLine["branchID"]		= $branchID_;
					$objCustomerCreditLine["entityID"]		= $entityID_;
					$objCustomerCreditLine["creditLineID"]	= $arrayListCreditLineID[$key];
					$objCustomerCreditLine["accountNumber"]	= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_customer_credit_line",0);
					$objCustomerCreditLine["currencyID"]	= $arrayListCreditCurrencyID[$key];
					$objCustomerCreditLine["limitCredit"]	= helper_StringToNumber($arrayListCreditLimit[$key]);
					$objCustomerCreditLine["balance"]		= helper_StringToNumber($arrayListCreditBalance[$key]);
					$objCustomerCreditLine["interestYear"]	= helper_StringToNumber($arrayListCreditInterestYear[$key]);
					$objCustomerCreditLine["interestPay"]	= $arrayListCreditInterestPay[$key];
					$objCustomerCreditLine["totalPay"]		= $arrayListCreditTotalPay[$key];
					$objCustomerCreditLine["totalDefeated"]	= $arrayListCreditTotalDefeated[$key];
					$objCustomerCreditLine["dateOpen"]		= date("Y-m-d");
					$objCustomerCreditLine["periodPay"]		= $arrayListCreditPeriodPay[$key];
					$objCustomerCreditLine["dateLastPay"]	= date("Y-m-d");
					$objCustomerCreditLine["term"]			= helper_StringToNumber($arrayListCreditTerm[$key]);
					$objCustomerCreditLine["note"]			= $arrayListCreditNote[$key];
					$objCustomerCreditLine["statusID"]		= $arrayListCreditStatusID[$key];
					$objCustomerCreditLine["isActive"]		= 1;
					$objCustomerCreditLine["typeAmortization"]		= $arrayListTypeAmortization[$key];
					$objCustomerCreditLine["dayExcluded"]			= $arrayListDayExcluded[$key];					
					$limitCreditLine 								= $limitCreditLine + $objCustomerCreditLine["limitCredit"];
					//CORRECCION (tasa unica): unidades de la moneda de la linea por 1 US$ (1 si la linea es en dolares, T normalizada si es en cordoba)
					$exchangeRate 									= $objCustomerCreditLine["currencyID"] == $objCurrencyDolares->currencyID ? 1 : $this->core_web_currency->getCordobasPorDolar($companyID,$dateOn);
					$exchangeRateAmount								= $objCustomerCreditLine["limitCredit"];

					//Si el balance es mayor que el limite igual el balance al limite
					if($objCustomerCreditLine["balance"] > $objCustomerCreditLine["limitCredit"])
					$objCustomerCreditLine["balance"] = $objCustomerCreditLine["limitCredit"];

					$this->Customer_Credit_Line_Model->insert_app_posme($objCustomerCreditLine);
				}
				else{					
					$objCustomerCreditLine 							= $this->Customer_Credit_Line_Model->get_rowByPK($customerCreditLineID);
					$objCustomerCreditLineNew						= NULL;
					$objCustomerCreditLineNew["creditLineID"]		= $arrayListCreditLineID[$key];
					$objCustomerCreditLineNew["limitCredit"]		= helper_StringToNumber($arrayListCreditLimit[$key]);
					$objCustomerCreditLineNew["interestYear"]		= helper_StringToNumber($arrayListCreditInterestYear[$key]);
					$objCustomerCreditLineNew["balance"] 			= helper_StringToNumber($arrayListCreditBalance[$key]);
					$objCustomerCreditLineNew["periodPay"]			= $arrayListCreditPeriodPay[$key];
					$objCustomerCreditLineNew["term"]				= helper_StringToNumber($arrayListCreditTerm[$key]);
					$objCustomerCreditLineNew["note"]				= $arrayListCreditNote[$key];
					$objCustomerCreditLineNew["statusID"]			= $arrayListCreditStatusID[$key];
					$objCustomerCreditLineNew["typeAmortization"]		= $arrayListTypeAmortization[$key];
					$objCustomerCreditLineNew["dayExcluded"]			= $arrayListDayExcluded[$key];
					$limitCreditLine 									= $limitCreditLine + $objCustomerCreditLineNew["limitCredit"];
					//CORRECCION (tasa unica): unidades de la moneda de la linea por 1 US$ (1 si la linea es en dolares, T normalizada si es en cordoba)
					$exchangeRate 										= $objCustomerCreditLine->currencyID == $objCurrencyDolares->currencyID ? 1 : $this->core_web_currency->getCordobasPorDolar($companyID,$dateOn);
					$exchangeRateAmount									= $objCustomerCreditLineNew["limitCredit"];
					
					//Si el balance es mayor que el limite igual el balance al limite
					if($objCustomerCreditLineNew["balance"] > $objCustomerCreditLineNew["limitCredit"])
					$objCustomerCreditLineNew["balance"] = $objCustomerCreditLineNew["limitCredit"];

					//actualizar
					$this->Customer_Credit_Line_Model->update_app_posme($customerCreditLineID,$objCustomerCreditLineNew);
					
			
				}
				
				
				
				
				//sumar los limites en dolares
				if($exchangeRate == 1)
					$exchangeRateTotal = $exchangeRateTotal + $exchangeRateAmount;
				//sumar los limite en cordoba
				else
					$exchangeRateTotal = $exchangeRateTotal + ($exchangeRateAmount / $exchangeRate);
					
				
			}
			
			
			//Validar Limite de Credito
			//if($exchangeRateTotal > $objCustomerCreditNew["limitCreditDol"])
			//throw new \Exception("LINEAS DE CREDITOS MAL CONFIGURADAS LÍMITE EXCEDIDO");
			
			//Confirmar Entidad
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_cxc_customer/edit/companyID/'.$companyID_."/branchID/".$branchID_."/entityID/".$entityID_."/callback/".$callback);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_cxc_customer/add');	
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

	public function updateElementMobile($dataSession, $customer){
		try{
					
			//Obtener el Componente de Transacciones Other Input to Inventory
			$objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponent)	throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
			
			
			$branchID 								= $customer->branchID;
			$entityID 								= $customer->entityID;
			$companyID								= $customer->companyID;
			
			//Moneda Dolares
			date_default_timezone_set(APP_TIMEZONE); 
			
			$dateOn 								= date("Y-m-d");
			$dateOn 								= date_format(date_create($dateOn),"Y-m-d");
										
			$objCustomer							= $this->Customer_Model->get_rowByPK($companyID,$branchID,$entityID);
			$oldStatusID 							= $objCustomer->statusID;
			
			//Validar si el estado permite editar
			if(!$this->core_web_workflow->validateWorkflowStage("tb_customer","statusID",$objCustomer->statusID,COMMAND_EDITABLE_TOTAL,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_EDIT);					
			
			
			
			$db=db_connect();
			$db->transStart();			
			//El Estado solo permite editar el workflow
			if($this->core_web_workflow->validateWorkflowStage("tb_customer","statusID",$oldStatusID,COMMAND_EDITABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){				
				$objCustomerNew 				= null;
				$objCustomerNew["statusID"]		=$customer->statusID;				
				$this->Customer_Model->update_app_posme($companyID,$branchID,$entityID,$objCustomerNew);
			}
			else{
				$objCustomerNew 						= null;
				$objCustomerNew["phoneNumber"] 			=$customer->phoneNumber;
				$objCustomerNew["location"] 			=$customer->location;
				$this->Customer_Model->update_app_posme($companyID,$branchID,$entityID,$objCustomerNew);
				
				
				$objNatural["isActive"]		= true;
				$objNatural["firstName"]	= $customer->firstName;
				$objNatural["lastName"]		= $customer->lastName;						
				$this->Natural_Model->update_app_posme($companyID,$branchID,$entityID,$objNatural);

				$objLegal["isActive"]		= true;
				$objLegal["comercialName"]	= $customer->firstName;
				$objLegal["legalName"]		= $customer->lastName;
				$this->Legal_Model->update_app_posme($companyID,$branchID,$entityID,$objLegal);		
			}
			
			
			//Confirmar Entidad
			if($db->transStatus() !== false){
				$db->transCommit();
			}
			else{
				$db->transRollback();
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
	
	function insertElement($dataSession){
		try{
			log_message("info","[insertElement] Inicio de inserción de cliente");
			
			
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
			
			//Obtener el Componente de Transacciones Other Input to Inventory
			$objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponent)
			throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
			
			//Obtener transaccion
			$companyID 								= $dataSession["user"]->companyID;			
			$objEntity["companyID"] 				= $dataSession["user"]->companyID;			
			$objEntity["branchID"]					= $dataSession["user"]->branchID;	
			$branchID 								= $dataSession["user"]->branchID;
			$roleID 								= $dataSession["role"]->roleID;
			$this->core_web_auditoria->setAuditCreated($objEntity,$dataSession,$this->request);
			
			//Moneda Dolares
			date_default_timezone_set(APP_TIMEZONE); 
			$objCurrencyDolares						= $this->core_web_currency->getCurrencyExternal($companyID);
			$dateOn 								= date("Y-m-d");
			$dateOn 								= date_format(date_create($dateOn),"Y-m-d");
			$exchangeRate 							= 0;
			$exchangeRateTotal 						= 0;
			$exchangeRateAmount 					= 0;
			
			
			
			$this->core_web_permission->getValueLicense($dataSession["user"]->companyID,get_class($this)."/"."index");
			$db=db_connect();
			$db->transStart();
			
			
			$entityID = $this->Entity_Model->insert_app_posme($objEntity);
			log_message("info","[insertElement] Entidad creada con entityID: ".$entityID);
			$callback  					= /*inicio get post*/ $this->request->getPost("txtCallback"); 
			$objNatural["companyID"]	= $objEntity["companyID"];
			$objNatural["branchID"] 	= $objEntity["branchID"];
			$objNatural["entityID"]		= $entityID;
			$objNatural["isActive"]		= true;
			$objNatural["firstName"]	= /*inicio get post*/ $this->request->getPost("txtFirstName");//--fin peticion get o post
			$objNatural["lastName"]		= /*inicio get post*/ $this->request->getPost("txtLastName");//--fin peticion get o post
			$objNatural["address"]		= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
			$objNatural["statusID"]		= /*inicio get post*/ $this->request->getPost("txtCivilStatusID");//--fin peticion get o post
			$objNatural["profesionID"]	= /*inicio get post*/ $this->request->getPost("txtProfesionID");//--fin peticion get o post
			$result 					= $this->Natural_Model->insert_app_posme($objNatural);
			
			$objLegal["companyID"]		= $objEntity["companyID"];
			$objLegal["branchID"]		= $objEntity["branchID"];
			$objLegal["entityID"]		= $entityID;
			$objLegal["isActive"]		= true;
			$objLegal["comercialName"]	= /*inicio get post*/ $this->request->getPost("txtCommercialName");//--fin peticion get o post
			$objLegal["legalName"]		= /*inicio get post*/ $this->request->getPost("txtLegalName");//--fin peticion get o post
			$objLegal["address"]		= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
			$result 					= $this->Legal_Model->insert_app_posme($objLegal);

			$objPaymentMethod['entityID'] = $entityID;
			$objPaymentMethod['statusID'] = 1;
			$objPaymentMethod['isActive'] = true;
			$objPaymentMethod['name']     = /*inicio get post*/ $this->request->getPost("txtNombreTarjeta");//--fin peticion get o post;
			$objPaymentMethod['number']   = /*inicio get post*/ $this->request->getPost("txtNumeroTarjeta");//--fin peticion get o post;
			$objPaymentMethod['email']    = /*inicio get post*/ $this->request->getPost("txtEmailTarjeta");//--fin peticion get o post;
			$objPaymentMethod['expirationDate']=/*inicio get post*/ $this->request->getPost("txtVencimientoTarjeta");//--fin peticion get o post;
			$objPaymentMethod['cvc']      = /*inicio get post*/ $this->request->getPost("txtCodigoCvc");//--fin peticion get o post;
			$objPaymentMethod['typeID']   = /*inicio get post*/ $this->request->getPost("txtTipoTarjeta");//--fin peticion get o post;
			$result 					  = $this->Customer_Payment_Method_Model->insert_app_posme($objPaymentMethod);
			
			$nombreRecordatorios = /*inicio get post*/ $this->request->getPost("txtNombreRecordatorioArray");//--fin peticion get o post;
			$situationes         = /*inicio get post*/ $this->request->getPost("txtSituationIDArray");//--fin peticion get o post;
			$frecuenias 		 = /*inicio get post*/ $this->request->getPost("txtFrecuencyContactIDArray");//--fin peticion get o post;
			if(!is_null($nombreRecordatorios)){
				$cant = count($nombreRecordatorios)-1;
				for($i=$cant; $i>=0;$i--){
					$objFrecuencyActuations['entityID'] = $entityID;
					$objFrecuencyActuations['createdOn'] = date('Y-m-d H:i:s');
					$objFrecuencyActuations['name'] = $nombreRecordatorios[$i];
					$objFrecuencyActuations['situationID'] = $situationes[$i];
					$objFrecuencyActuations['frecuencyContactID'] = $frecuenias[$i];
					$objFrecuencyActuations['isActive'] = 1;
					$objFrecuencyActuations['isApply'] = 0;
					$this->Customer_Frecuency_Actuations_Model->insert_app_posme($objFrecuencyActuations);
				}
			}

			$paisDefault 				= $this->core_web_parameter->getParameterValue("CXC_PAIS_DEFAULT",$companyID);
			$departamentoDefault 		= $this->core_web_parameter->getParameterValue("CXC_DEPARTAMENTO_DEFAULT",$companyID);
			$municipioDefault 			= $this->core_web_parameter->getParameterValue("CXC_MUNICIPIO_DEFAULT",$companyID);
			$plazoDefault 				= $this->core_web_parameter->getParameterValue("CXC_PLAZO_DEFAULT",$companyID);
			$typeAmortizationDefault 	= $this->core_web_parameter->getParameterValue("CXC_TYPE_AMORTIZATION",$companyID);
			$dayExcludedDefault 		= $this->core_web_parameter->getParameterValue("CXC_DAY_EXCLUDED_IN_CREDIT",$companyID);			
			$frecuencyDefault 			= $this->core_web_parameter->getParameterValue("CXC_FRECUENCIA_PAY_DEFAULT",$companyID);
			$creditLineDefault 			= $this->core_web_parameter->getParameterValue("CXC_CREDIT_LINE_DEFAULT",$companyID);
			$validarCedula 				= $this->core_web_parameter->getParameterValue("CXC_VALIDAR_CEDULA_REPETIDA",$companyID);
			$interesDefault				= $this->core_web_parameter->getParameterValue("CXC_INTERES_DEFAULT",$companyID);
			
			
			$paisID = empty (/*inicio get post*/ $this->request->getPost('txtCountryID') /*//--fin peticion get o post*/ ) ?  $paisDefault : /*inicio get post*/ $this->request->getPost('txtCountryID');  /*//--fin peticion get o post*/
			$departamentoId= empty (/*inicio get post*/ $this->request->getPost('txtStateID') /*//--fin peticion get o post*/ ) ?  $departamentoDefault : /*inicio get post*/ $this->request->getPost('txtStateID');  /*//--fin peticion get o post*/
			$municipioId= empty (/*inicio get post*/ $this->request->getPost('txtCityID') /*//--fin peticion get o post*/ ) ?  $municipioDefault : /*inicio get post*/ $this->request->getPost('txtCityID');  /*//--fin peticion get o post*/
			
			
			$objCustomer["companyID"]			= $objEntity["companyID"];
			$objCustomer["branchID"]			= $objEntity["branchID"];
			$objCustomer["entityID"]			= $entityID;
			$objCustomer["customerNumber"]		= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_customer",0);
			$objCustomer["identificationType"]	= /*inicio get post*/ $this->request->getPost('txtIdentificationTypeID');//--fin peticion get o post
			$objCustomer["identification"]		= /*inicio get post*/ $this->request->getPost('txtIdentification');//--fin peticion get o post
			

			//validar que se permita la omision de la cedula
			if(strcmp($validarCedula,"true") == 0)
			{
				//Validar que ya existe el cliente
				$objCustomerOld					= $this->Customer_Model->get_rowByIdentification($companyID,$objCustomer["identification"]);
				if($objCustomerOld)
				{
					log_message("error","[insertElement] Identificación duplicada: ".$objCustomer["identification"]);
					throw new \Exception("Error identificacion del cliente ya existe.");
				}
			} 
				
			
			$objCustomer["countryID"]			= $paisID;
			$objCustomer["stateID"]				= $departamentoId;
			$objCustomer["cityID"]				= $municipioId;
			$objCustomer["location"]			= /*inicio get post*/ $this->request->getPost("txtLocation");//--fin peticion get o post
			$objCustomer["address"]				= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
			$objCustomer["currencyID"]			= /*inicio get post*/ $this->request->getPost("txtCurrencyID");//--fin peticion get o post
			$objCustomer["clasificationID"]		= /*inicio get post*/ $this->request->getPost('txtClasificationID');//--fin peticion get o post
			$objCustomer["categoryID"]			= /*inicio get post*/ $this->request->getPost('txtCategoryID');//--fin peticion get o post
			$objCustomer["subCategoryID"]		= /*inicio get post*/ $this->request->getPost('txtSubCategoryID');//--fin peticion get o post
			$objCustomer["customerTypeID"]		= /*inicio get post*/ $this->request->getPost("txtCustomerTypeID");//--fin peticion get o post
			$objCustomer["birthDate"]			= /*inicio get post*/ $this->request->getPost("txtBirthDate");//--fin peticion get o post
			$objCustomer["dateContract"]		= /*inicio get post*/ $this->request->getPost("txtDateContract");//--fin peticion get o post
			$objCustomer["statusID"]			= /*inicio get post*/ $this->request->getPost('txtStatusID');//--fin peticion get o post
			$objCustomer["typePay"]				= /*inicio get post*/ $this->request->getPost('txtTypePayID');//--fin peticion get o post
			$objCustomer["payConditionID"]		= /*inicio get post*/ $this->request->getPost('txtPayConditionID');//--fin peticion get o post
			$objCustomer["sexoID"]				= /*inicio get post*/ $this->request->getPost('txtSexoID');//--fin peticion get o post
			$objCustomer["reference1"]			= /*inicio get post*/ $this->request->getPost("txtReference1");//--fin peticion get o post
			$objCustomer["reference2"]			= /*inicio get post*/ $this->request->getPost("txtReference2");//--fin peticion get o post
			$objCustomer["reference3"]			= /*inicio get post*/ $this->request->getPost("txtReference3");//--fin peticion get o post
			$objCustomer["reference4"]			= /*inicio get post*/ $this->request->getPost("txtReference4");//--fin peticion get o post
			$objCustomer["reference5"]			= /*inicio get post*/ $this->request->getPost("txtReference5");//--fin peticion get o post
			$objCustomer["balancePoint"]		= /*inicio get post*/ $this->request->getPost("txtBalancePoint");//--fin peticion get o post
			$objCustomer["phoneNumber"]			= /*inicio get post*/ $this->request->getPost("txtPhoneNumber");//--fin peticion get o post
			$objCustomer["typeFirm"]			= /*inicio get post*/ $this->request->getPost("txtTypeFirmID");//--fin peticion get o post
			$objCustomer["budget"]				= /*inicio get post*/ $this->request->getPost("txtBudget");//--fin peticion get o post
			$objCustomer["isActive"]			= true;
			$objCustomer["entityContactID"]		= /*inicio get post*/ $this->request->getPost("txtEmployerID");
			$objCustomer["entityReferenceID"]	= /*inicio get post*/ $this->request->getPost("txtCustomerIDReference");
			if(isset($_POST['txtAllowWhatsappPromotions']))
				$objCustomer["allowWhatsappPromotions"]	 	= $this->request->getPost("txtAllowWhatsappPromotions");
			else 
				$objCustomer["allowWhatsappPromotions"]		= 0 ;
					
			if(isset($_POST['txtAllowWhatsappCollection']))
				$objCustomer["allowWhatsappCollection"]	 	= $this->request->getPost("txtAllowWhatsappCollection");
			else 
				$objCustomer["allowWhatsappCollection"]		= 0 ;
			
			$objCustomer["formContactID"]		= /*inicio get post*/ $this->request->getPost("txtFormContactID");//--fin peticion get o post
			$this->core_web_auditoria->setAuditCreated($objCustomer,$dataSession,$this->request);
			$result 							= $this->Customer_Model->insert_app_posme($objCustomer);
			
			$validateBiometric = $this->core_web_parameter->getParameterFiltered($dataSession["companyParameter"], "CXC_USE_BIOMETRIC");
			if(strcmp(strtolower($validateBiometric->value), "true") == 0)
			{	
				//Ingresar registro en el lector biometrico				
				$dataUser["id"]							= $entityID;	
				$dataUser["name"]						= "buscar en otra base";
				$dataUser["email"]						= "buscar en otra base";
				$dataUser["email_verified_at"]			= "0000-00-00 00:00:00";
				$dataUser["password"]					= "buscar en otra base";
				$dataUser["remember_token"]				= "buscar en otra base";
				$dataUser["created_at"]					= "0000-00-00 00:00:00";
				$dataUser["updated_at"]					= "0000-00-00 00:00:00";
				$dataUser["image"]						= "";
				$resultUser 							= $this->Biometric_User_Model->delete_app_posme($dataUser["id"]);
				$resultUser 							= $this->Biometric_User_Model->insert_app_posme($dataUser);
			}
			
			
			
			//Ingresar Cuenta
			$objEntityAccount["companyID"]			= $objEntity["companyID"];
			$objEntityAccount["componentID"]		= $objComponent->componentID;
			$objEntityAccount["componentItemID"]	= $entityID;
			$objEntityAccount["name"]				= "";
			$objEntityAccount["description"]		= "";
			$objEntityAccount["accountTypeID"]		= "0";
			$objEntityAccount["currencyID"]			= "0";
			$objEntityAccount["classID"]			= "0";
			$objEntityAccount["balance"]			= "0";
			$objEntityAccount["creditLimit"]		= "0";
			$objEntityAccount["maxCredit"]			= "0";
			$objEntityAccount["debitLimit"]			= "0";
			$objEntityAccount["maxDebit"]			= "0";
			$objEntityAccount["statusID"]			= "0";
			
			$objEntityAccount["accountID"]			= empty(/*inicio get post*/ $this->request->getPost("txtAccountID")) ? '0': /*inicio get post*/ $this->request->getPost("txtAccountID");
			$objEntityAccount["statusID"]			= "0";
			$objEntityAccount["isActive"]			= 1;
			$this->core_web_auditoria->setAuditCreated($objEntityAccount,$dataSession,$this->request);
			$this->Entity_Account_Model->insert_app_posme($objEntityAccount);
			
			
			//Asociar el cliente al colaborador
			$objListEmployerID 				= array();
			$objUserAdmin					=  $this->User_Model->get_rowByRoleAdmin($dataSession["user"]->companyID);			
			if($objUserAdmin)
			{
				$objListEmployerID 		= array_map(function($i) { return $i->employeeID; }, $objUserAdmin);
				$objListEmployerID[] 	= $dataSession["user"]->employeeID;
				$objListEmployerID 		= array_unique($objListEmployerID);
				
				foreach ($objListEmployerID as $employerIDT)
				{
					$dataRelationShip				= NULL;
					$dataRelationShip["employeeID"]	= $employerIDT;
					$dataRelationShip["customerID"]	= $entityID;
					$dataRelationShip["isActive"]	= 1;
					$dataRelationShip["startOn"]	= date("Y-m-d");
					$dataRelationShip["endOn"]		= date("Y-m-d");
					$this->Relationship_Model->insert_app_posme($dataRelationShip);					
				}
			}
			
			//Asociar el cliente a todos los colaboradores (no admin) si el parametro esta activo
			$associateEmployer				= $this->core_web_parameter->getParameterValue("CUSTOMER_ASSOCIATE_EMPLOYER",$companyID);
			if(strcmp($associateEmployer,"true") == 0)
			{
				$objListUserNotAdmin		= $this->User_Model->get_rowByRoleNotAdmin($dataSession["user"]->companyID);
				if($objListUserNotAdmin)
				{
					foreach ($objListUserNotAdmin as $objUserNotAdmin)
					{
						//Excluir los colaboradores admin que ya se agregaron al inicio
						if(in_array($objUserNotAdmin->employeeID,$objListEmployerID))
							continue;
						
						$objListEmployerID[]			= $objUserNotAdmin->employeeID;
						$dataRelationShip				= NULL;
						$dataRelationShip["employeeID"]	= $objUserNotAdmin->employeeID;
						$dataRelationShip["customerID"]	= $entityID;
						$dataRelationShip["isActive"]	= 1;
						$dataRelationShip["startOn"]	= date("Y-m-d");
						$dataRelationShip["endOn"]		= date("Y-m-d");
						$this->Relationship_Model->insert_app_posme($dataRelationShip);
					}
				}
			}
			
			//Ingresar Customer Credit
			$objCustomerCredit["companyID"] 		= $objEntity["companyID"];
			$objCustomerCredit["branchID"] 			= $objEntity["branchID"];
			$objCustomerCredit["entityID"] 			= $entityID;
			$objCustomerCredit["limitCreditDol"] 	= helper_StringToNumber(/*inicio get post*/ $this->request->getPost("txtLimitCreditDol"));
			$objCustomerCredit["balanceDol"] 		= helper_StringToNumber(/*inicio get post*/ $this->request->getPost("txtLimitBalanceDol"));
			$objCustomerCredit["incomeDol"] 		= helper_StringToNumber(/*inicio get post*/ $this->request->getPost("txtIncomeDol"));
			$this->Customer_Credit_Model->insert_app_posme($objCustomerCredit);
			
			//Email
			$arrayListEntityEmail 				= /*inicio get post*/ $this->request->getPost("txtEntityEmail");
			$arrayListEntityEmailIsPrimary		= /*inicio get post*/ $this->request->getPost("txtEmailIsPrimary");			
			if(!empty($arrayListEntityEmail))
			foreach($arrayListEntityEmail as $key => $value){
				$objEntityEmail["companyID"]	= $objEntity["companyID"];
				$objEntityEmail["branchID"]		= $objEntity["branchID"];
				$objEntityEmail["entityID"]		= $entityID;
				$objEntityEmail["email"]		= $value;
				$objEntityEmail["isPrimary"]	= $arrayListEntityEmailIsPrimary[$key];
				$this->Entity_Email_Model->insert_app_posme($objEntityEmail);
			}
			
			//Phone
			$arrayListEntityPhoneTypeID			= /*inicio get post*/ $this->request->getPost("txtEntityPhoneTypeID");
			$arrayListEntityPhoneNumber 		= /*inicio get post*/ $this->request->getPost("txtEntityPhoneNumber");
			$arrayListEntityPhoneIsPrimary 		= /*inicio get post*/ $this->request->getPost("txtEntityPhoneIsPrimary");			
			if(!empty($arrayListEntityPhoneTypeID))
			foreach($arrayListEntityPhoneTypeID as $key => $value){
				$objEntityPhone["companyID"]	= $objEntity["companyID"];
				$objEntityPhone["branchID"]		= $objEntity["branchID"];
				$objEntityPhone["entityID"]		= $entityID;
				$objEntityPhone["typeID"]		= $value;
				$objEntityPhone["number"]		= $arrayListEntityPhoneNumber[$key];
				$objEntityPhone["isPrimary"]	= $arrayListEntityPhoneIsPrimary[$key];
				$this->Entity_Phone_Model->insert_app_posme($objEntityPhone);
			}
			
			//Lineas de Creditos
			$arrayListCustomerCreditLineID	= /*inicio get post*/ $this->request->getPost("txtCustomerCreditLineID");
			$arrayListCreditLineID			= /*inicio get post*/ $this->request->getPost("txtCreditLineID");
			$arrayListCreditCurrencyID		= /*inicio get post*/ $this->request->getPost("txtCreditCurrencyID");
			$arrayListCreditStatusID		= /*inicio get post*/ $this->request->getPost("txtCreditStatusID");
			$arrayListCreditInterestYear	= /*inicio get post*/ $this->request->getPost("txtCreditInterestYear");
			$arrayListCreditInterestPay		= /*inicio get post*/ $this->request->getPost("txtCreditInterestPay");
			$arrayListCreditTotalPay		= /*inicio get post*/ $this->request->getPost("txtCreditTotalPay");
			$arrayListCreditTotalDefeated	= /*inicio get post*/ $this->request->getPost("txtCreditTotalDefeated");
			$arrayListCreditDateOpen		= /*inicio get post*/ $this->request->getPost("txtCreditDateOpen");
			$arrayListCreditPeriodPay		= /*inicio get post*/ $this->request->getPost("txtCreditPeriodPay");
			$arrayListCreditDateLastPay		= /*inicio get post*/ $this->request->getPost("txtCreditDateLastPay");
			$arrayListCreditTerm			= /*inicio get post*/ $this->request->getPost("txtCreditTerm");
			$arrayListCreditNote			= /*inicio get post*/ $this->request->getPost("txtCreditNote");
			$arrayListCreditLine			= /*inicio get post*/ $this->request->getPost("txtLine");
			$arrayListCreditNumber			= /*inicio get post*/ $this->request->getPost("txtLineNumber");
			$arrayListCreditLimit			= /*inicio get post*/ $this->request->getPost("txtLineLimit");
			$arrayListCreditBalance			= /*inicio get post*/ $this->request->getPost("txtLineBalance");
			$arrayListCreditStatus			= /*inicio get post*/ $this->request->getPost("txtLineStatus");
			$arrayListTypeAmortization		= /*inicio get post*/ $this->request->getPost("txtTypeAmortization");			
			$arrayListDayExcluded			= /*inicio get post*/ $this->request->getPost("txtDayExcluded");			
			$limitCreditLine 				= 0;
			
			
			
			
			if(empty($arrayListCustomerCreditLineID))
			{
				 $arrayListCustomerCreditLineID[0]	= 1;
				 $arrayListCreditLineID[0] 			= $creditLineDefault;
				 $arrayListCreditCurrencyID[0]		= $this->core_web_currency->getCurrencyDefault($companyID)->currencyID;
				 $arrayListCreditLimit[0]			= 300000;
				 $arrayListCreditBalance[0]			= 300000;
				 $arrayListCreditInterestYear[0]	= $interesDefault;
				 $arrayListCreditInterestPay[0]		= 0;
				 $arrayListCreditTotalPay[0]		= 0;
				 $arrayListCreditTotalDefeated[0]	= 0;
				 $arrayListCreditPeriodPay[0]		= $frecuencyDefault;
				 $arrayListCreditTerm[0]			= $plazoDefault;
				 $arrayListCreditNote[0]			= "-";
				 $arrayListTypeAmortization[0]		= $typeAmortizationDefault;
				 $arrayListDayExcluded[0]			= $dayExcludedDefault;
				 $arrayListCreditStatusID[0]		= $this->core_web_workflow->getWorkflowInitStage("tb_customer_credit_line","statusID",$companyID,$branchID,$roleID)[0]->workflowStageID;
				 
			}
			
			if(!empty($arrayListCustomerCreditLineID))
			{
				foreach($arrayListCustomerCreditLineID as $key => $value)
				{
					$objCustomerCreditLine["companyID"]		= $objEntity["companyID"];
					$objCustomerCreditLine["branchID"]		= $objEntity["branchID"];
					$objCustomerCreditLine["entityID"]		= $entityID;
					$objCustomerCreditLine["creditLineID"]	= $arrayListCreditLineID[$key];
					$objCustomerCreditLine["accountNumber"]	= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_customer_credit_line",0);
					$objCustomerCreditLine["currencyID"]	= $arrayListCreditCurrencyID[$key];
					$objCustomerCreditLine["limitCredit"]	= helper_StringToNumber($arrayListCreditLimit[$key]);
					$objCustomerCreditLine["balance"]		= helper_StringToNumber($arrayListCreditBalance[$key]);
					$objCustomerCreditLine["interestYear"]	= helper_StringToNumber($arrayListCreditInterestYear[$key]);
					$objCustomerCreditLine["interestPay"]	= $arrayListCreditInterestPay[$key];
					$objCustomerCreditLine["totalPay"]		= $arrayListCreditTotalPay[$key];
					$objCustomerCreditLine["totalDefeated"]	= $arrayListCreditTotalDefeated[$key];
					$objCustomerCreditLine["dateOpen"]		= date("Y-m-d");
					$objCustomerCreditLine["periodPay"]		= $arrayListCreditPeriodPay[$key];
					$objCustomerCreditLine["dateLastPay"]	= date("Y-m-d");
					$objCustomerCreditLine["term"]			= helper_StringToNumber($arrayListCreditTerm[$key]);
					$objCustomerCreditLine["note"]			= $arrayListCreditNote[$key];
					$objCustomerCreditLine["statusID"]		= $arrayListCreditStatusID[$key];
					$objCustomerCreditLine["isActive"]		= 1;
					$objCustomerCreditLine["typeAmortization"]	= $arrayListTypeAmortization[$key];
					$objCustomerCreditLine["dayExcluded"]		= $arrayListDayExcluded[$key];
					$limitCreditLine 							= $limitCreditLine + $objCustomerCreditLine["limitCredit"];
					//CORRECCION (tasa unica): unidades de la moneda de la linea por 1 US$ (1 si la linea es en dolares, T normalizada si es en cordoba)
					$exchangeRate 								= $objCustomerCreditLine["currencyID"] == $objCurrencyDolares->currencyID ? 1 : $this->core_web_currency->getCordobasPorDolar($companyID,$dateOn);
					$exchangeRateAmount							= $objCustomerCreditLine["limitCredit"];
					$this->Customer_Credit_Line_Model->insert_app_posme($objCustomerCreditLine);
					
					
					
					
					//sumar los limites en dolares
					if($exchangeRate == 1)
						$exchangeRateTotal = $exchangeRateTotal + $exchangeRateAmount;
					//sumar los limite en cordoba
					else
						$exchangeRateTotal = $exchangeRateTotal + ($exchangeRateAmount / $exchangeRate);
					
					
					
				}
			}
			
			
			//Validar Limite de Credito
			//if($exchangeRateTotal > $objCustomerCredit["limitCreditDol"])
			//throw new \Exception("LINEAS DE CREDITOS MAL CONFIGURADAS LÍMITE EXCEDIDO");
			
			//Crear la Carpeta para almacenar los Archivos del Cliente
			$pathfile = PATH_FILE_OF_APP."/company_".$companyID."/component_".$objComponent->componentID."/component_item_".$entityID;			
			
			if (!file_exists($pathfile))
			{
				mkdir($pathfile, 0700,true);
			}
			
		
			
			if($db->transStatus() !== false){
				$db->transCommit();
				log_message("info","[insertElement] Cliente insertado correctamente. entityID: ".$entityID." companyID: ".$companyID);
				$this->core_web_notification->set_message(false,SUCCESS);
				
				if($dataSession["company"]->type=="luciaralstate")
					$this->response->redirect(base_url()."/".'app_cxc_customer/index');			
				else 
					$this->response->redirect(base_url()."/".'app_cxc_customer/edit/companyID/'.$companyID."/branchID/".$objEntity["branchID"]."/entityID/".$entityID."/callback/".$callback);
			}
			else{
				$db->transRollback();
				log_message("error","[insertElement] Error en transacción, se realizó rollback. companyID: ".$companyID);
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_cxc_customer/add');	
			}
			
		}
		catch(\Exception $ex)
		{
			log_message("error","[insertElement] Excepción en línea ".$ex->getLine().": ".$ex->getMessage());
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
	public function insertElementMobile($dataSession,$customer)
    {
        try{

            //Obtener el Componente de Transacciones Other Input to Inventory
            $objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
            if(!$objComponent)
                throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");

            //Obtener transaccion
			$objDataSet								= null;
            $companyID 								= $dataSession["user"]->companyID;
            $objEntity["companyID"] 				= $dataSession["user"]->companyID;
            $objEntity["branchID"]					= $dataSession["user"]->branchID;
            $branchID 								= $dataSession["user"]->branchID;
            $roleID 								= $dataSession["role"]->roleID;
            $this->core_web_auditoria->setAuditCreated($objEntity,$dataSession,$this->request);

            //Moneda Dolares
            date_default_timezone_set(APP_TIMEZONE);
            $objCurrencyDolares						= $this->core_web_currency->getCurrencyExternal($companyID);
            $dateOn 								= date("Y-m-d");
            $dateOn 								= date_format(date_create($dateOn),"Y-m-d");
            $exchangeRate 							= 0;
            $exchangeRateTotal 						= 0;
            $exchangeRateAmount 					= 0;

            $db=db_connect();
            $db->transStart();


            $entityID 							= $this->Entity_Model->insert_app_posme($objEntity);
			$objDataSet["entityID"] 			= $entityID;
			$objDataSet["customerCreditLineID"]	= 0;
			$objListComanyParameter			 	= $this->Company_Parameter_Model->get_rowByCompanyID($companyID);

            $objNatural["companyID"]	= $objEntity["companyID"];
            $objNatural["branchID"] 	= $objEntity["branchID"];
            $objNatural["entityID"]		= $entityID;
            $objNatural["isActive"]		= true;
            $objNatural["firstName"]	= $customer->firstName;
            $objNatural["lastName"]		= $customer->lastName;
            $objNatural["address"]		= "";
            $objNatural["statusID"]		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_STATUS_CIVIL_ID_DEFAULT")->value;
            $objNatural["profesionID"]	= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_PROFESION_ID_DEFAULT")->value;
            $result 					= $this->Natural_Model->insert_app_posme($objNatural);

            $objLegal["companyID"]		= $objEntity["companyID"];
            $objLegal["branchID"]		= $objEntity["branchID"];
            $objLegal["entityID"]		= $entityID;
            $objLegal["isActive"]		= true;
            $objLegal["comercialName"]	= $customer->firstName;
            $objLegal["legalName"]		= $customer->lastName;
            $objLegal["address"]		= "";
            $result 					= $this->Legal_Model->insert_app_posme($objLegal);

            $paisDefault 				= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_PAIS_DEFAULT")->value;
            $departamentoDefault 		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_DEPARTAMENTO_DEFAULT")->value;
            $municipioDefault 			= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_MUNICIPIO_DEFAULT")->value;
            $plazoDefault 				= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_PLAZO_DEFAULT")->value;
            $typeAmortizationDefault 	= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_TYPE_AMORTIZATION")->value;
            $frecuencyDefault 			= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_FRECUENCIA_PAY_DEFAULT")->value;
            $creditLineDefault 			= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_CREDIT_LINE_DEFAULT")->value;
            $validarCedula 				= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_VALIDAR_CEDULA_REPETIDA")->value;
            $interesDefault				= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_INTERES_DEFAULT")->value;
			$dayExcludedDefault 		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_DAY_EXCLUDED_IN_CREDIT")->value;

            $paisID = $paisDefault;
            $departamentoId= $departamentoDefault;
            $municipioId= $municipioDefault;


            $objCustomer["companyID"]			= $objEntity["companyID"];
            $objCustomer["branchID"]			= $objEntity["branchID"];
            $objCustomer["entityID"]			= $entityID;
            $objCustomer["customerNumber"]		= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_customer",0);
			$objDataSet["customerNumber"] 		= $objCustomer["customerNumber"];
            $objCustomer["identificationType"]	= $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_IDENTIFICATION_TYPE_DEFAULT")->value;
            $objCustomer["identification"]		= $customer->identification;


            //validar que se permita la omision de la cedula
            if(strcmp($validarCedula,"true") == 0)
            {
                //Validar que ya existe el cliente
                $objCustomerOld					= $this->Customer_Model->get_rowByIdentification($companyID,$objCustomer["identification"]);
                if($objCustomerOld)
                {
                    throw new \Exception("Error identificacion del cliente ya existe.");
                }
            }


            $objCustomer["countryID"]			= $paisID;
            $objCustomer["stateID"]				= $departamentoId;
            $objCustomer["cityID"]				= $municipioId;
            $objCustomer["location"]			= $customer->location;
            $objCustomer["address"]				= "";
            $objCustomer["currencyID"]			= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"INVENTORY_CURRENCY_ID_DEFAULT")->value;
            $objCustomer["clasificationID"]		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CLASIFICATION_ID_DEFAULT")->value;
            $objCustomer["categoryID"]			= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CATEGORY_ID_DEFAULT")->value;
            $objCustomer["subCategoryID"]		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_SUBCATEGORY_ID_DEFAULT")->value;
            $objCustomer["customerTypeID"]		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_TYPE_ID_DEFAULT")->value;
            $objCustomer["birthDate"]			= date("Y-m-d");
            $objCustomer["dateContract"]		= date("Y-m-d");
            $objCustomer["statusID"]			= $this->core_web_workflow->getWorkflowInitStage("tb_customer","statusID",$companyID,$branchID,$roleID)[0]->workflowStageID;; //lo mismo statusid de producto solo cambiar nombre de la tabla
            $objCustomer["typePay"]				= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_TYPE_PAY_ID_DEFAULT")->value;
            $objCustomer["payConditionID"]		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_PAY_CONDITION_ID_DEFAULT")->value;
            $objCustomer["sexoID"]				= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_SEX_ID_DEFAULT")->value;
            $objCustomer["reference1"]			= property_exists($customer, 'reference1') ?  $customer->reference1 : "";
            $objCustomer["reference2"]			= "";
            $objCustomer["reference3"]			= "";
            $objCustomer["reference4"]			= "";
            $objCustomer["reference5"]			= "";
            $objCustomer["balancePoint"]		= 0;
            $objCustomer["phoneNumber"]			= $customer->phone;
            $objCustomer["typeFirm"]			= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_TYPE_FIRM_ID_DEFAULT")->value;
            $objCustomer["budget"]				= 0;
            $objCustomer["isActive"]			= true;
            $objCustomer["entityContactID"]		= 0;
            $objCustomer["formContactID"]		= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_FORM_CONTACT_ID_DEFAULT")->value;
			$objCustomer["allowWhatsappPromotions"]		= 0;
			$objCustomer["allowWhatsappCollection"]		= 0;
			
            $this->core_web_auditoria->setAuditCreated($objCustomer,$dataSession,$this->request);
            $result 							= $this->Customer_Model->insert_app_posme($objCustomer);

            //Ingresar registro en el lector biometrico
			$validateBiometric = $this->core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_USE_BIOMETRIC");
			if(strcmp(strtolower($validateBiometric->value), "true") == 0)
			{	
				$dataUser["id"]							= $entityID;
				$dataUser["name"]						= "buscar en otra base";
				$dataUser["email"]						= "buscar en otra base";
				$dataUser["email_verified_at"]			= "0000-00-00 00:00:00";
				$dataUser["password"]					= "buscar en otra base";
				$dataUser["remember_token"]				= "buscar en otra base";
				$dataUser["created_at"]					= "0000-00-00 00:00:00";
				$dataUser["updated_at"]					= "0000-00-00 00:00:00";
				$dataUser["image"]						= "";
				$resultUser 							= $this->Biometric_User_Model->delete_app_posme($dataUser["id"]);
				$resultUser 							= $this->Biometric_User_Model->insert_app_posme($dataUser);
			}



            //Ingresar Cuenta
            $objEntityAccount["companyID"]			= $objEntity["companyID"];
            $objEntityAccount["componentID"]		= $objComponent->componentID;
            $objEntityAccount["componentItemID"]	= $entityID;
            $objEntityAccount["name"]				= "";
            $objEntityAccount["description"]		= "";
            $objEntityAccount["accountTypeID"]		= "0";
            $objEntityAccount["currencyID"]			= "0";
            $objEntityAccount["classID"]			= "0";
            $objEntityAccount["balance"]			= "0";
            $objEntityAccount["creditLimit"]		= "0";
            $objEntityAccount["maxCredit"]			= "0";
            $objEntityAccount["debitLimit"]			= "0";
            $objEntityAccount["maxDebit"]			= "0";
            $objEntityAccount["statusID"]			= "0";

            $objEntityAccount["accountID"]			= "0";
            $objEntityAccount["statusID"]			= "0";
            $objEntityAccount["isActive"]			= 1;
            $this->core_web_auditoria->setAuditCreated($objEntityAccount,$dataSession,$this->request);
            $this->Entity_Account_Model->insert_app_posme($objEntityAccount);

            //Ingresar Customer Credit
            $objCustomerCredit["companyID"] 		= $objEntity["companyID"];
            $objCustomerCredit["branchID"] 			= $objEntity["branchID"];
            $objCustomerCredit["entityID"] 			= $entityID;
            $objCustomerCredit["limitCreditDol"] 	= 900000;
            $objCustomerCredit["balanceDol"] 		= 900000;
            $objCustomerCredit["incomeDol"] 		= 5000;
            $this->Customer_Credit_Model->insert_app_posme($objCustomerCredit);

            //Lineas de Creditos
            $arrayListCustomerCreditLineID	= array();
            $arrayListCreditLineID			= array();
            $arrayListCreditCurrencyID		= array();
            $arrayListCreditStatusID		= array();
            $arrayListCreditInterestYear	= array();
            $arrayListCreditInterestPay		= array();
            $arrayListCreditTotalPay		= array();
            $arrayListCreditTotalDefeated	= array();
            $arrayListCreditDateOpen		= array();
            $arrayListCreditPeriodPay		= array();
            $arrayListCreditDateLastPay		= array();
            $arrayListCreditTerm			= array();
            $arrayListCreditNote			= array();
            $arrayListCreditLine			= array();
            $arrayListCreditNumber			= array();
            $arrayListCreditLimit			= array();
            $arrayListCreditBalance			= array();
            $arrayListCreditStatus			= array();
            $arrayListTypeAmortization		= array();
			$arrayListDayExcluded			= array();
            $limitCreditLine 				= 0;




            if(empty($arrayListCustomerCreditLineID))
            {
                $arrayListCustomerCreditLineID[0]	= 1;
                $arrayListCreditLineID[0] 			= $creditLineDefault;
                $arrayListCreditCurrencyID[0]		= $this->core_web_currency->getCurrencyDefault($companyID)->currencyID;
                $arrayListCreditLimit[0]			= 300000;
				$arrayListCreditBalance[0]			= 300000;
                $arrayListCreditInterestYear[0]		= $interesDefault;
                $arrayListCreditInterestPay[0]		= 0;
                $arrayListCreditTotalPay[0]			= 0;
                $arrayListCreditTotalDefeated[0]	= 0;
                $arrayListCreditPeriodPay[0]		= $frecuencyDefault;
                $arrayListCreditTerm[0]				= $plazoDefault;
                $arrayListCreditNote[0]				= "-";
                $arrayListTypeAmortization[0]		= $typeAmortizationDefault;
				$arrayListDayExcluded[0]			= $dayExcludedDefault;				
                $arrayListCreditStatusID[0]			= $this->core_web_workflow->getWorkflowInitStage("tb_customer_credit_line","statusID",$companyID,$branchID,$roleID)[0]->workflowStageID;

            }

            if(!empty($arrayListCustomerCreditLineID))
            {
                foreach($arrayListCustomerCreditLineID as $key => $value)
                {
                    $objCustomerCreditLine["companyID"]		= $objEntity["companyID"];
                    $objCustomerCreditLine["branchID"]		= $objEntity["branchID"];
                    $objCustomerCreditLine["entityID"]		= $entityID;
                    $objCustomerCreditLine["creditLineID"]	= $arrayListCreditLineID[$key];
                    $objCustomerCreditLine["accountNumber"]	= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_customer_credit_line",0);
                    $objCustomerCreditLine["currencyID"]	= $arrayListCreditCurrencyID[$key];
                    $objCustomerCreditLine["limitCredit"]	= helper_StringToNumber($arrayListCreditLimit[$key]);
                    $objCustomerCreditLine["balance"]		= helper_StringToNumber($arrayListCreditBalance[$key]);
                    $objCustomerCreditLine["interestYear"]	= helper_StringToNumber($arrayListCreditInterestYear[$key]);
                    $objCustomerCreditLine["interestPay"]	= $arrayListCreditInterestPay[$key];
                    $objCustomerCreditLine["totalPay"]		= $arrayListCreditTotalPay[$key];
                    $objCustomerCreditLine["totalDefeated"]	= $arrayListCreditTotalDefeated[$key];
                    $objCustomerCreditLine["dateOpen"]		= date("Y-m-d");
                    $objCustomerCreditLine["periodPay"]		= $arrayListCreditPeriodPay[$key];
                    $objCustomerCreditLine["dateLastPay"]	= date("Y-m-d");
                    $objCustomerCreditLine["term"]			= helper_StringToNumber($arrayListCreditTerm[$key]);
                    $objCustomerCreditLine["note"]			= $arrayListCreditNote[$key];
                    $objCustomerCreditLine["statusID"]		= $arrayListCreditStatusID[$key];
                    $objCustomerCreditLine["isActive"]		= 1;
                    $objCustomerCreditLine["typeAmortization"]	= $arrayListTypeAmortization[$key];
					$objCustomerCreditLine["dayExcluded"]		= $arrayListDayExcluded[$key];
                    $limitCreditLine 							= $limitCreditLine + $objCustomerCreditLine["limitCredit"];
                    //CORRECCION (tasa unica): unidades de la moneda de la linea por 1 US$ (1 si la linea es en dolares, T normalizada si es en cordoba)
                    $exchangeRate 								= $objCustomerCreditLine["currencyID"] == $objCurrencyDolares->currencyID ? 1 : $this->core_web_currency->getCordobasPorDolar($companyID,$dateOn);
                    $exchangeRateAmount							= $objCustomerCreditLine["limitCredit"];
                    $customerCreditLineID 						= $this->Customer_Credit_Line_Model->insert_app_posme($objCustomerCreditLine);
					$objDataSet["customerCreditLineID"]			= $customerCreditLineID;




                    //sumar los limites en dolares
                    if($exchangeRate == 1)
                        $exchangeRateTotal = $exchangeRateTotal + $exchangeRateAmount;
                    //sumar los limite en cordoba
                    else
                        $exchangeRateTotal = $exchangeRateTotal + ($exchangeRateAmount / $exchangeRate);



                }
            }


            //Validar Limite de Credito
            //if($exchangeRateTotal > $objCustomerCredit["limitCreditDol"])
            //    throw new \Exception("LINEAS DE CREDITOS MAL CONFIGURADAS LÍMITE EXCEDIDO");
			
			
			//Asociar el cliente al colaborador
			$objListEmployerID 				= array();
			$objUserAdmin					=  $this->User_Model->get_rowByRoleAdmin($dataSession["user"]->companyID);			
			if($objUserAdmin)
			{
				$objListEmployerID 		= array_map(function($i) { return $i->employeeID; }, $objUserAdmin);
				$objListEmployerID[] 	= $dataSession["user"]->employeeID;
				$objListEmployerID 		= array_unique($objListEmployerID);
				
				foreach ($objListEmployerID as $employerIDT)
				{
					$dataRelationShip				= NULL;
					$dataRelationShip["employeeID"]	= $employerIDT;
					$dataRelationShip["customerID"]	= $entityID;
					$dataRelationShip["isActive"]	= 1;
					$dataRelationShip["startOn"]	= date("Y-m-d");
					$dataRelationShip["endOn"]		= date("Y-m-d");
					$this->Relationship_Model->insert_app_posme($dataRelationShip);					
				}
			}
			
			//Asociar el cliente a todos los colaboradores (no admin) si el parametro esta activo
			$associateEmployer				= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"CUSTOMER_ASSOCIATE_EMPLOYER");
			if($associateEmployer && strcmp($associateEmployer->value,"true") == 0)
			{
				$objListUserNotAdmin		= $this->User_Model->get_rowByRoleNotAdmin($dataSession["user"]->companyID);
				if($objListUserNotAdmin)
				{
					foreach ($objListUserNotAdmin as $objUserNotAdmin)
					{
						//Excluir los colaboradores admin que ya se agregaron al inicio
						if(in_array($objUserNotAdmin->employeeID,$objListEmployerID))
							continue;
						
						$objListEmployerID[]			= $objUserNotAdmin->employeeID;
						$dataRelationShip				= NULL;
						$dataRelationShip["employeeID"]	= $objUserNotAdmin->employeeID;
						$dataRelationShip["customerID"]	= $entityID;
						$dataRelationShip["isActive"]	= 1;
						$dataRelationShip["startOn"]	= date("Y-m-d");
						$dataRelationShip["endOn"]		= date("Y-m-d");
						$this->Relationship_Model->insert_app_posme($dataRelationShip);
					}
				}
			}
			

            //Crear la Carpeta para almacenar los Archivos del Cliente
            $pathfile = PATH_FILE_OF_APP."/company_".$companyID."/component_".$objComponent->componentID."/component_item_".$entityID;

            if (!file_exists($pathfile))
            {
                mkdir($pathfile, 0700,true);
            }



            if($db->transStatus() !== false)
			{
                $db->transCommit();
				return $objDataSet;
            }
            else{
                $db->transRollback();
				return $objDataSet;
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
	
	

	function save($mode="",$dataSession=null){
			$mode = helper_SegmentsByIndex($this->uri->getSegments(),1,$mode);	
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//Validar Formulario						
			//$this->validation->setRule("txtCountryID","Pais","required");
			//$this->validation->setRule("txtStateID","Departamento","required");
			//$this->validation->setRule("txtCityID","Municipio","required");
			$this->validation->setRule("txtIdentification","Identificacion","required");
				
			
			//Validar Formulario
			if(!$this->validation->withRequest($this->request)->run()){
				$stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
				$this->core_web_notification->set_message(true,$stringValidation);
				$this->response->redirect(base_url()."/".'app_cxc_customer/add');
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
				$this->response->redirect(base_url()."/".'app_cxc_customer/add');
				exit;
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
			 
						
			$dataView							= null;
			
			//Obtener Tasa de Cambio			
			
			$companyID 							= $dataSession["user"]->companyID;
			$branchID 							= $dataSession["user"]->branchID;
			$roleID 							= $dataSession["role"]->roleID;
			$callback 							= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"callback");//--finuri
			$callback							= $callback === "" ?  "false" : $callback;
			$comando							= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"comando");//--finuri
			$comando							= $comando === "" ? "false" : $comando;
			
			$objComponentAccount				= $this->core_web_tools->getComponentIDBy_ComponentName("tb_account");
			if(!$objComponentAccount)
			throw new \Exception("EL COMPONENTE 'tb_account' NO EXISTE...");
		
			$objComponentEmployer	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployer)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
		
			
			$objParameterPais	= $this->core_web_parameter->getParameter("CXC_PAIS_DEFAULT",$companyID);			
			$objParameterPais 	= $objParameterPais->value;
			$dataView["objParameterPais"] = $objParameterPais;
			
			$objParameterDepartamento	= $this->core_web_parameter->getParameter("CXC_DEPARTAMENTO_DEFAULT",$companyID);			
			$objParameterDepartamento 	= $objParameterDepartamento->value;
			$dataView["objParameterDepartamento"] = $objParameterDepartamento;
			
			$objParameterMunicipio	= $this->core_web_parameter->getParameter("CXC_MUNICIPIO_DEFAULT",$companyID);			
			$objParameterMunicipio 	= $objParameterMunicipio->value;
			$dataView["objParameterMunicipio"] 			= $objParameterMunicipio;		
			$dataView["objComponentEmployer"]			= $objComponentEmployer;
			$dataView["objListWorkflowStage"]			= $this->core_web_workflow->getWorkflowInitStage("tb_customer","statusID",$companyID,$branchID,$roleID);
			$dataView["objListIdentificationType"]		= $this->core_web_catalog->getCatalogAllItem("tb_customer","identificationType",$companyID);
			$dataView["objListCountry"]					= $this->core_web_catalog->getCatalogAllItem("tb_customer","countryID",$companyID);
			$dataView["objListClasificationID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","clasificationID",$companyID);
			$dataView["objListCustomerTypeID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","customerTypeID",$companyID);
			$dataView["objListCategoryID"]				= $this->core_web_catalog->getCatalogAllItem("tb_customer","categoryID",$companyID);
			$dataView["objListSubCategoryID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","subCategoryID",$companyID);
			$dataView["objListTypePay"]					= $this->core_web_catalog->getCatalogAllItem("tb_customer","typePay",$companyID);
			$dataView["objListPayConditionID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","payConditionID",$companyID);
			$dataView["objListSexoID"]					= $this->core_web_catalog->getCatalogAllItem("tb_customer","sexoID",$companyID);
			$dataView["objListFormContactID"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer","formContactID",$companyID);
			$dataView["objListEstadoCivilID"]			= $this->core_web_catalog->getCatalogAllItem("tb_naturales","statusID",$companyID);
			
			$dataView["objListProfesionID"] 			= $this->core_web_catalog->getCatalogAllItem("tb_naturales","profesionID",$companyID);
			
			$dataView["objListTypeFirmID"] 				= $this->core_web_catalog->getCatalogAllItem("tb_customer","typeFirm",$companyID);
			$dataView["objListCurrency"]				= $this->Company_Currency_Model->getByCompany($companyID);
			$objCurrency								= $this->core_web_currency->getCurrencyDefault($companyID);			
			$dataView["objCurrency"]					= $objCurrency;
			$dataView["objComponentAccount"]			= $objComponentAccount;
			$dataView["callback"]						= $callback;
			$dataView["comando"]						= $comando;
			$dataView["useMobile"]						= $dataSession["user"]->useMobile;		
			$dataView["company"]						= $dataSession["company"];
			$dataView["title"]							= getBehavio($dataSession["company"]->type,"app_cxc_customer","labelTitlePageNew","CLIENTE");
			$dataView["objListCompanyPageSetting"]		= $this->Company_Page_Setting_Model->get_rowByKeyAndController($dataSession["company"]->type,"app_cxc_customer");
			
			
			$dataView["objListTypeID"]			        = $this->core_web_catalog->getCatalogAllItem("tb_customer_payment_method","typeID",$companyID);
			$dataView["objListSituationID"]			    = $this->core_web_catalog->getCatalogAllItem("tb_customer_frecuency_actuations","situationID",$companyID);
			$dataView["objListFrecuencyContactID"]	    = $this->core_web_catalog->getCatalogAllItem("tb_customer_frecuency_actuations","frecuencyContactID",$companyID);
			//Obtener catalogos de tipos de leads
			$objPCatalogTypeLeads 	= $this->Public_Catalog_Model->asObject()->
										where("systemName","tb_customer.typeLeads")->
										where("flavorID",$dataSession["company"]->flavorID)->
										where("isActive",1)->
										first();
			$objPCItemTypeLeads		= $this->Public_Catalog_Detail_Model->asObject()->
										where("publicCatalogID",helper_RequestGetValueObjet($objPCatalogTypeLeads,"publicCatalogID",0))->
										where( "isActive",1)->
										findAll();
			$dataView["objPCItemTypeLeads"]	
										= $objPCItemTypeLeads;
										
			//Obtener catalogos de sub tipos de leads
			$objPCatalogSubTypeLeads 	= $this->Public_Catalog_Model->asObject()->
										where("systemName","tb_customer.subTypeLeads")->
										where("flavorID",$dataSession["company"]->flavorID)->
										where("isActive",1)->
										first();
			$objPCItemSubTypeLeads		= $this->Public_Catalog_Detail_Model->asObject()->
										where("publicCatalogID",helper_RequestGetValueObjet($objPCatalogSubTypeLeads,"publicCatalogID",0))->
										where( "isActive",1)->
										findAll();
			$dataView["objPCItemSubTypeLeads"]	
										= $objPCItemSubTypeLeads;
										
			//Obtener catalogos de categoria de leads
			$objPCatalogCategoryLeads 	= $this->Public_Catalog_Model->asObject()->
										where("systemName","tb_customer.categoryLeads")->
										where("flavorID",$dataSession["company"]->flavorID)->
										where("isActive",1)->
										first();
			$objPCItemCategoryLeads		= $this->Public_Catalog_Detail_Model->asObject()->
										where("publicCatalogID",helper_RequestGetValueObjet($objPCatalogCategoryLeads,"publicCatalogID",0))->
										where( "isActive",1)->
										findAll();
			$dataView["objPCItemCategoryLeads"]	
										= $objPCItemCategoryLeads;
										
			
			$objParameterCantidadItemPoup				= $this->core_web_parameter->getParameter("INVOICE_CANTIDAD_ITEM",$companyID);			
			$objParameterCantidadItemPoup 				= $objParameterCantidadItemPoup->value;
			$dataView["objParameterCantidadItemPoup"] 	= $objParameterCantidadItemPoup;
			
			//Obtener el componente de Item
            $objComponentItem	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_item");
            if(!$objComponentItem)
                throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");
			$dataView["objComponentItem"] = $objComponentItem;
			
			//Renderizar Resultado
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);			
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_cxc_customer/news_head',$dataView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_cxc_customer/news_body',$dataView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_cxc_customer/news_script',$dataView);//--finview
			$dataSession["footer"]			= "";
			
			
			if($callback == "false")
				return view("core_masterpage/default_masterpage",$dataSession);//--finview-r
			else
				return view("core_masterpage/default_popup",$dataSession);//--finview-r
			
		}
		catch(\Exception $ex){
			exit($ex->getMessage());
		}	
			
    }
	function index($dataViewID = null){	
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
			//Obtener el componente Para mostrar la lista de AccountType
			$cache 				= Services::cache();
			$dataViewID 		= filter_var(helper_SegmentsByIndex($this->uri->getSegments(), 1, $dataViewID), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE); // Entero o null: el valor llega a SQL en Company_Data_View_Model
			$objComponent		= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponent)
			throw new \Exception("00409 EL COMPONENTE 'tb_customer' NO EXISTE...");
			
			
			$dataViewIDCache			= $cache->get('app_cxc_customer_dataviewid_index');
			if($dataViewIDCache && $dataViewID == null )
				$dataViewID = filter_var($dataViewIDCache, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE); // La cache pudo guardar un valor sin validar antes de esta correccion
			
			
			$esMovil = $dataSession["user"]->useMobile == 1 || $this->request->getUserAgent()->isMobile();

			//Vista por defecto
			$targetComponentID			= $this->session->get('company')->flavorID;
			if($dataViewID == null){
				$parameter["{companyID}"]	= $this->session->get('user')->companyID;				
				$dataViewData				= $this->core_web_view->getViewDefault($this->session->get('user'),$objComponent->componentID,CALLERID_LIST,$targetComponentID,$resultPermission,$parameter);			
				
				
				if(!$dataViewData){
					$targetComponentID			= 0;	
					$parameter["{companyID}"]	= $this->session->get('user')->companyID;					
					$dataViewData				= $this->core_web_view->getViewDefault($this->session->get('user'),$objComponent->componentID,CALLERID_LIST,$targetComponentID,$resultPermission,$parameter);				
				}
				
				
				$cache->save('app_cxc_customer_dataviewid_index', $dataViewData["view_config"]->dataViewID, TIME_CACHE_APP);
				if(  $esMovil  )
				{					
					//$dataViewRender			= $this->core_web_view->renderGreedMobile($dataViewData,'ListView',"fnTableSelectedRow");
					$dataViewRender				= $this->core_web_view->renderGreedWithHtmlInFildMobile($dataViewData,'ListView',"fnTableSelectedRow");
					
				}
				else
				{
					//$dataViewRender			= $this->core_web_view->renderGreed($dataViewData,'ListView',"fnTableSelectedRow");
					$dataViewRender				= $this->core_web_view->renderGreed($dataViewData,'ListView',"fnTableSelectedRow");
				}
								
			}
			//Otra vista
			else{				
				$cache->save('app_cxc_customer_dataviewid_index', $dataViewID, TIME_CACHE_APP);
				$parameter["{companyID}"]	= $this->session->get('user')->companyID;
				$dataViewData				= $this->core_web_view->getViewBy_DataViewID($this->session->get('user'),$objComponent->componentID,$dataViewID,CALLERID_LIST,$resultPermission,$parameter,$targetComponentID);
				$dataViewRender				= $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData,'ListView',"fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData,'ListView',"fnTableSelectedRow");
			} 
			 
			//Renderizar Resultado
			$dataView["company"]					= $dataSession["company"];
			$dataView["companyPageSetting"]			= $dataSession["companyPageSetting"];
			$dataView["objParameterCORE_VIEW_CUSTOM_SCROLL_IN_LIST_CUSTOMER"]	
											= $this->core_web_parameter->getParameterValue("CORE_VIEW_CUSTOM_SCROLL_IN_LIST_CUSTOMER",$this->session->get('user')->companyID);
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_cxc_customer/list_head',$dataView);//--finview
			$dataSession["footer"]			= /*--inicio view*/ view('app_cxc_customer/list_footer',$dataView);//--finview
			$dataSession["body"]			= $dataViewRender; 
			$dataSession["script"]			= /*--inicio view*/ view('app_cxc_customer/list_script',$dataView);//--finview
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
	
	function edit_credit_line(){
			
			//AUTENTICACION
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}
			
			
			
			
			
			
			
			$customerCreditLineID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"customerCreditLineID");//--finuri
			$companyID 							= $dataSession["user"]->companyID;
			$branchID 							= $dataSession["user"]->branchID;
			$roleID 							= $dataSession["role"]->roleID;
			
			
			$dataView["objListLine"]			= $this->Credit_Line_Model->get_rowByCompany($companyID);
			$dataView["objCurrencyList"]		= $this->Company_Currency_Model->getByCompany($companyID);
			$dataView["objListWorkflowStage"]	= $this->core_web_workflow->getWorkflowInitStage("tb_customer_credit_line","statusID",$companyID,$branchID,$roleID);
			$dataView["objListPay"]				= $this->core_web_catalog->getCatalogAllItem("tb_customer_credit_line","periodPay",$companyID);
			$dataView["objCustomerCreditLine"] 	= $this->Customer_Credit_Line_Model->get_rowByPK($customerCreditLineID);
			$dataView["objListTypeAmortization"]= $this->core_web_catalog->getCatalogAllItem("tb_customer_credit_line","typeAmortization",$companyID);
			$dataView["objListDayExcluded"]		= $this->core_web_catalog->getCatalogAllItem("tb_customer_credit_line","dayExcluded",$companyID);
			
			//Renderizar Resultado
			$dataSession["message"]		= "";
			$dataSession["head"]		= /*--inicio view*/ view('app_cxc_customer/popup_editcreditline_head',$dataView);//--finview
			$dataSession["body"]		= /*--inicio view*/ view('app_cxc_customer/popup_editcreditline_body',$dataView);//--finview
			$dataSession["script"]		= /*--inicio view*/ view('app_cxc_customer/popup_editcreditline_script',$dataView);//--finview
			return view("core_masterpage/default_popup",$dataSession);//--finview-r
	}
	function add_credit_line(){
			
			//AUTENTICACION
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}
			
			
			
			
			$companyID 								= $dataSession["user"]->companyID;
			$branchID 								= $dataSession["user"]->branchID;
			$roleID 								= $dataSession["role"]->roleID;
			$dataView["objListLine"]				= $this->Credit_Line_Model->get_rowByCompany($companyID);
			$dataView["objCurrencyList"]			= $this->Company_Currency_Model->getByCompany($companyID);
			$dataView["objListWorkflowStage"]		= $this->core_web_workflow->getWorkflowInitStage("tb_customer_credit_line","statusID",$companyID,$branchID,$roleID);
			$dataView["objListPay"]					= $this->core_web_catalog->getCatalogAllItem("tb_customer_credit_line","periodPay",$companyID);
			$dataView["objListTypeAmortization"]	= $this->core_web_catalog->getCatalogAllItem("tb_customer_credit_line","typeAmortization",$companyID);
			$dataView["objListDayExcluded"]			= $this->core_web_catalog->getCatalogAllItem("tb_customer_credit_line","dayExcluded",$companyID);
			
			$objParameterCurrenyDefault	= $this->core_web_parameter->getParameter("ACCOUNTING_CURRENCY_NAME_FUNCTION",$companyID);			
			$objParameterCurrenyDefault 	= $objParameterCurrenyDefault->value;
			$dataView["objParameterCurrenyDefault"] = $objParameterCurrenyDefault;
			
			
			$objParameterCXC_DAY_EXCLUDED_IN_CREDIT				= $this->core_web_parameter->getParameter("CXC_DAY_EXCLUDED_IN_CREDIT",$companyID);			
			$objParameterCXC_DAY_EXCLUDED_IN_CREDIT 			= $objParameterCXC_DAY_EXCLUDED_IN_CREDIT->value;
			$dataView["objParameterCXC_DAY_EXCLUDED_IN_CREDIT"] = $objParameterCXC_DAY_EXCLUDED_IN_CREDIT;
			
			
			$objParameterAmortizationDefault	= $this->core_web_parameter->getParameter("CXC_TYPE_AMORTIZATION",$companyID);			
			$objParameterAmortizationDefault 	= $objParameterAmortizationDefault->value;
			$dataView["objParameterAmortizationDefault"] = $objParameterAmortizationDefault;
			
			
			$objParameterInteresDefault						= $this->core_web_parameter->getParameter("CXC_INTERES_DEFAULT",$companyID);			
			$objParameterInteresDefault 					= $objParameterInteresDefault->value;
			$dataView["objParameterInteresDefault"] 		= $objParameterInteresDefault;
			
			$objParameterPayDefault						= $this->core_web_parameter->getParameter("CXC_FRECUENCIA_PAY_DEFAULT",$companyID);			
			$objParameterPayDefault 					= $objParameterPayDefault->value;
			$dataView["objParameterPayDefault"] 		= $objParameterPayDefault;
			$dataView["objParameterCXC_PLAZO_DEFAULT"]	= $this->core_web_parameter->getParameterValue("CXC_PLAZO_DEFAULT",$companyID);			
			
			//Renderizar Resultado
			$dataSession["message"]		= "";
			$dataSession["head"]		= /*--inicio view*/ view('app_cxc_customer/popup_addcreditline_head',$dataView);//--finview
			$dataSession["body"]		= /*--inicio view*/ view('app_cxc_customer/popup_addcreditline_body',$dataView);//--finview
			$dataSession["script"]		= /*--inicio view*/ view('app_cxc_customer/popup_addcreditline_script',$dataView);//--finview
			return view("core_masterpage/default_popup",$dataSession);//--finview-r
	}
	function add_email(){
			
			//AUTENTICACION
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}
			
			
			//Renderizar Resultado
			$dataSession["message"]		= "";
			$dataSession["head"]		= /*--inicio view*/ view('app_cxc_customer/popup_addemail_head');//--finview
			$dataSession["body"]		= /*--inicio view*/ view('app_cxc_customer/popup_addemail_body');//--finview
			$dataSession["script"]		= /*--inicio view*/ view('app_cxc_customer/popup_addemail_script');//--finview
			return view("core_masterpage/default_popup",$dataSession);//--finview-r
	}
	function add_phone(){
			
			//AUTENTICACION
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}
			
			$companyID 						= $dataSession["user"]->companyID;
			$data["objListPhoneTypeID"]		= $this->core_web_catalog->getCatalogAllItem("tb_entity_phone","typeID",$companyID);
			
			//Renderizar Resultado
			$dataSession["message"]		= "";
			$dataSession["head"]		= /*--inicio view*/ view('app_cxc_customer/popup_addphone_head');//--finview
			$dataSession["body"]		= /*--inicio view*/ view('app_cxc_customer/popup_addphone_body',$data);//--finview
			$dataSession["script"]		= /*--inicio view*/ view('app_cxc_customer/popup_addphone_script');//--finview
			return view("core_masterpage/default_popup",$dataSession);//--finview-r
	}	
	function viewPrinterCarnet()
	{
		try
		{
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
			
			
			$entityID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"entityID");//--finuri									
			$companyID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"companyID");//--finuri									
			$branchID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"branchID");//--finuri									
			$objCompany 			= $this->Company_Model->get_rowByPK($companyID);			
			$objComponentShare		= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponentShare)
			throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
		
			$datView["objEntity"]	 			= $this->Entity_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objNatural"]	 			= $this->Natural_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objLegal"]	 			= $this->Legal_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objCustomer"]	 			= $this->Customer_Model->get_rowByPK($companyID,$branchID,$entityID);
			$dataViewParse["customerFirstName"]	= $datView["objNatural"]->firstName;
			$dataViewParse["customerLastName"]	= $datView["objNatural"]->lastName;
			$dataViewParse["customerNumber"]	= $datView["objCustomer"]->customerNumber;
			$dataViewParse["identification"]	= $datView["objCustomer"]->identification;
			$dataViewParse["companyName"]		= $objCompany->name;
			$dataViewParse["companyAddress"]	= $objCompany->address;
			$dataViewParse["phone"]				= $this->core_web_parameter->getParameter("CORE_PROPIETARY_PHONE",$companyID)->value;

			//Datos completos del perfil del cliente (para plantillas tipo ficha A4)
			$objCustomer						= $datView["objCustomer"];
			$objNatural							= $datView["objNatural"];
			$objLegal							= $datView["objLegal"];
			$typeCompany						= $objCompany->type;

			//Obtener el nombre de un item de catalogo por su id
			$fnCatalogName = function($catalogItemID){
				if(is_null($catalogItemID) || !is_numeric($catalogItemID) || floatval($catalogItemID) <= 0)
					return "";
				$objCatalogItem = $this->Catalog_Item_Model->get_rowByCatalogItemID($catalogItemID);
				return $objCatalogItem ? ($objCatalogItem->name) : "";
			};
			//Formatear fechas, ignorando las fechas vacias del sistema (1980-01-01 / 0000-00-00)
			$fnDate = function($date){
				if(is_null($date) || $date == "" || substr($date,0,4) == "0000" || substr($date,0,10) == "1980-01-01")
					return "";
				return date("d/m/Y",strtotime($date));
			};

			$objCurrencyCustomer				= $this->Currency_Model->get_rowByPK( helper_RequestGetValueObjet($objCustomer,"currencyID",0) );
			$objStageCustomer					= $this->Workflow_Stage_Model->get_rowByWorkflowStageIDOnly( helper_RequestGetValueObjet($objCustomer,"statusID",0) );
			$objCustomerCredit					= $this->Customer_Credit_Model->get_rowByPK($companyID,$branchID,$entityID);

			$dataViewParse["dateNow"]					= date("d/m/Y h:i A");
			$dataViewParse["userName"]					= helper_RequestGetValueObjet($dataSession["user"],"nickname","");
			$dataViewParse["customerFullName"]			= (trim(helper_RequestGetValueObjet($objNatural,"firstName","")." ".helper_RequestGetValueObjet($objNatural,"lastName","")));
			$dataViewParse["legalName"]					= (helper_RequestGetValueObjet($objLegal,"legalName",""));
			$dataViewParse["commercialName"]			= (helper_RequestGetValueObjet($objLegal,"comercialName",""));
			$dataViewParse["identificationType"]		= $fnCatalogName($objCustomer->identificationType);
			$dataViewParse["birthDate"]					= $fnDate($objCustomer->birthDate);
			$dataViewParse["dateContract"]				= $fnDate($objCustomer->dateContract);
			$dataViewParse["createdOn"]					= $fnDate($objCustomer->createdOn);
			$dataViewParse["sexo"]						= $fnCatalogName($objCustomer->sexoID);
			$dataViewParse["civilStatus"]				= $fnCatalogName(helper_RequestGetValueObjet($objNatural,"statusID",0));
			$dataViewParse["profesion"]					= $fnCatalogName(helper_RequestGetValueObjet($objNatural,"profesionID",0));
			$dataViewParse["phoneNumber"]				= ($objCustomer->phoneNumber);
			$dataViewParse["status"]					= $objStageCustomer ? ($objStageCustomer[0]->name) : "";
			$dataViewParse["clasification"]				= $fnCatalogName($objCustomer->clasificationID);
			$dataViewParse["customerType"]				= $fnCatalogName($objCustomer->customerTypeID);
			$dataViewParse["category"]					= $fnCatalogName($objCustomer->categoryID);
			$dataViewParse["subCategory"]				= $fnCatalogName($objCustomer->subCategoryID);
			$dataViewParse["formContact"]				= $fnCatalogName($objCustomer->formContactID);
			$dataViewParse["typeFirm"]					= $fnCatalogName($objCustomer->typeFirm);
			$dataViewParse["country"]					= $fnCatalogName($objCustomer->countryID);
			$dataViewParse["state"]						= $fnCatalogName($objCustomer->stateID);
			$dataViewParse["city"]						= $fnCatalogName($objCustomer->cityID);
			$dataViewParse["location"]					= ($objCustomer->location);
			$dataViewParse["address"]					= $objCustomer->address;
			$dataViewParse["currency"]					= $objCurrencyCustomer ? ($objCurrencyCustomer->name) : "";
			$dataViewParse["typePay"]					= $fnCatalogName($objCustomer->typePay);
			$dataViewParse["payCondition"]				= $fnCatalogName($objCustomer->payConditionID);
			$dataViewParse["budget"]					= number_format(floatval($objCustomer->budget),2);
			$dataViewParse["balancePoint"]				= number_format(floatval($objCustomer->balancePoint),2);
			$dataViewParse["balanceCor"]				= number_format(floatval($objCustomer->balanceCor),2);
			$dataViewParse["balanceDol"]				= number_format(floatval($objCustomer->balanceDol),2);
			$dataViewParse["incomeDol"]					= number_format(floatval(helper_RequestGetValueObjet($objCustomerCredit,"incomeDol",0)),2);
			$dataViewParse["limitCreditDol"]			= number_format(floatval(helper_RequestGetValueObjet($objCustomerCredit,"limitCreditDol",0)),2);
			$dataViewParse["creditBalanceDol"]			= number_format(floatval(helper_RequestGetValueObjet($objCustomerCredit,"balanceDol",0)),2);
			$dataViewParse["allowWhatsappPromotions"]	= ($objCustomer->allowWhatsappPromotions == 1) ? "SI" : "NO";
			$dataViewParse["allowWhatsappCollection"]	= ($objCustomer->allowWhatsappCollection == 1) ? "SI" : "NO";

			//Referencias con sus etiquetas configuradas por tipo de compania
			for($i = 1; $i <= 5; $i++)
			{
				$dataViewParse["labelReference".$i]		= (getBehavio($typeCompany,"app_cxc_customer","Referencia".$i,"Referencia ".$i));
				$dataViewParse["reference".$i]			= (helper_RequestGetValueObjet($objCustomer,"reference".$i,""));
			}
			$dataViewParse["labelClasification"]		= (getBehavio($typeCompany,"app_cxc_customer","Clasificacion","Clasificación"));
			$dataViewParse["labelCategory"]				= (getBehavio($typeCompany,"app_cxc_customer","Categoria","Categoría"));
			$dataViewParse["labelLocation"]				= (getBehavio($typeCompany,"app_cxc_customer","txtDomicilio","Domicilio"));
			$dataViewParse["labelIdentification"]		= (str_replace("*","",getBehavio($typeCompany,"app_cxc_customer","lblTxtIdentification","Identificación")));

			//Foto del cliente (reference6 guarda la imagen en base64)
			$photoCustomer								= helper_RequestGetValueObjet($objCustomer,"reference6","");
			$dataViewParse["customerPhoto"]				= (strpos((string)$photoCustomer,"data:image") === 0) ? $photoCustomer : "";
			$dataViewParse["customerPhotoClass"]		= $dataViewParse["customerPhoto"] == "" ? "hidden" : "";
			$dataViewParse["customerPhotoEmptyClass"]	= $dataViewParse["customerPhoto"] == "" ? "" : "hidden";

			//Cuenta contable
			$objListEntityAccount						= $this->Entity_Account_Model->get_rowByEntity($companyID,$objComponentShare->componentID,$entityID);
			$objAccount									= $objListEntityAccount ? $this->Account_Model->get_rowByPK($companyID,$objListEntityAccount[0]->accountID) : null;
			$dataViewParse["account"]					= $objAccount ? ($objAccount->accountNumber." ".$objAccount->name) : "";

			//Agente / colaborador asignado
			$objEmployer								= $this->Employee_Model->get_rowByEntityID($companyID,$objCustomer->entityContactID);
			$objEmployerNatural							= $objEmployer ? $this->Natural_Model->get_rowByPK($objCustomer->companyID,$objCustomer->branchID,$objEmployer->entityID) : null;
			$dataViewParse["labelAgent"]				= (getBehavio($typeCompany,"app_cxc_customer","labelAgente","Agente"));
			$dataViewParse["agent"]						= $objEmployerNatural ? (strtoupper($objEmployer->employeNumber." ".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName)) : "";

			//Cliente que lo refiere
			$dataViewParse["labelCustomerReference"]	= (getBehavio($typeCompany,"app_cxc_customer","labelClienteReferencia","Cliente Referente"));
			$dataViewParse["customerReference"]			= "";
			if(!is_null($objCustomer->entityReferenceID) && is_numeric($objCustomer->entityReferenceID) && floatval($objCustomer->entityReferenceID) > 0)
			{
				$objCustomerReferente					= $this->Customer_Model->get_rowByEntity($companyID,$objCustomer->entityReferenceID);
				$objCustomerReferenteNatural			= $objCustomerReferente ? $this->Natural_Model->get_rowByPK($objCustomer->companyID,$objCustomer->branchID,$objCustomerReferente->entityID) : null;
				if($objCustomerReferenteNatural)
					$dataViewParse["customerReference"]	= (strtoupper($objCustomerReferente->customerNumber." ".$objCustomerReferenteNatural->firstName." ".$objCustomerReferenteNatural->lastName));
			}

			//Telefonos
			$dataViewParse["listPhone"]					= array();
			foreach($this->Entity_Phone_Model->get_rowByEntity($companyID,$branchID,$entityID) as $objPhone)
			{
				$dataViewParse["listPhone"][] = array(
					"phoneType"		=> ($objPhone->typeIDDescription),
					"phoneValue"	=> ($objPhone->number),
					"phonePrimary"	=> ($objPhone->isPrimary == 1) ? "SI" : "NO"
				);
			}
			$dataViewParse["listPhoneEmptyClass"]		= count($dataViewParse["listPhone"]) > 0 ? "hidden" : "";

			//Correos
			$dataViewParse["listEmail"]					= array();
			foreach($this->Entity_Email_Model->get_rowByEntity($companyID,$branchID,$entityID) as $objEmail)
			{
				$dataViewParse["listEmail"][] = array(
					"emailAddress"	=> ($objEmail->email),
					"emailPrimary"	=> ($objEmail->isPrimary == 1) ? "SI" : "NO"
				);
			}
			$dataViewParse["listEmailEmptyClass"]		= count($dataViewParse["listEmail"]) > 0 ? "hidden" : "";

			//Lineas de credito
			$dataViewParse["listCreditLine"]			= array();
			foreach($this->Customer_Credit_Line_Model->get_rowByEntity($companyID,$branchID,$entityID) as $objLine)
			{
				$dataViewParse["listCreditLine"][] = array(
					"lineName"				=> ($objLine->line),
					"lineAccountNumber"		=> ($objLine->accountNumber),
					"lineCurrency"			=> ($objLine->currencyName),
					"lineLimitCredit"		=> number_format(floatval($objLine->limitCredit),2),
					"lineBalance"			=> number_format(floatval($objLine->balance),2),
					"lineInterestYear"		=> number_format(floatval($objLine->interestYear),2),
					"lineTerm"				=> ($objLine->term),
					"linePeriodPay"			=> ($objLine->periodPayLabel),
					"lineTypeAmortization"	=> ($objLine->typeAmortizationLabel),
					"lineDateOpen"			=> $fnDate($objLine->dateOpen),
					"lineStatus"			=> ($objLine->statusName)
				);
			}
			$dataViewParse["listCreditLineEmptyClass"]	= count($dataViewParse["listCreditLine"]) > 0 ? "hidden" : "";

			$documentoPath = PATH_FILE_OF_APP."/company_".APP_COMPANY."/component_".$objComponentShare->componentID."/component_item_".$entityID."";
            if (!file_exists($documentoPath)) {
                mkdir($documentoPath, 0777, true);
            }
			
            $url 					= base_url()."/app_box_attendance/viewRegisterFormatoQR/entityIDCustomer/".$datView["objCustomer"]->entityID."/typeResult/html";
            $this->core_web_qr->generate($url,$documentoPath."/qrcode.png","M","10");
            $qrImage 				= $documentoPath."/qrcode.png";			
            $dataFoto    			= file_get_contents($qrImage);
            $typeFoto    			= pathinfo($qrImage, PATHINFO_EXTENSION);
            $base64Foto  			= 'data:image/' . $typeFoto . ';base64,' . base64_encode($dataFoto);
            $dataViewParse["foto"]	= $base64Foto;
			
			
			
			//Obtener imagen de logo			
			$objComponent	        = $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			$objParameterLogo       = $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			$path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;    
			$type    = pathinfo($path, PATHINFO_EXTENSION);
			$data    = file_get_contents($path);
			$base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
			$dataViewParse["imageBase64"]			= $base64;		
			
			
			$htmlTemplateCompany					= getBahavioLargeDB($objCompany->type,"app_cxc_customer","templateCarnet","");
			$htmlTemplateDemo 						= getBahavioLargeDB("demo","app_cxc_customer","templateCarnet","");
			if($htmlTemplateCompany == "")
				$htmlTemplateCompany = $htmlTemplateDemo;
		
			$parser = \Config\Services::parser();			
			$html 	= $parser->setData($dataViewParse)->renderString($htmlTemplateCompany);
			
			$this->dompdf->loadHTML($html);
			$this->dompdf->render();
			
			$objParameterShowLinkDownload	= $this->core_web_parameter->getParameter("CORE_SHOW_LINK_DOWNOAD",$companyID);
			$objParameterShowLinkDownload	= $objParameterShowLinkDownload->value;
			
			
			$fileNamePut 			= "customer_carnet_".$entityID."_".date("dmYhis").".pdf";
			if (!file_exists(PATH_FILE_OF_APP."/company_".$companyID."/component_".$objComponentShare->componentID."/component_item_".$entityID))
			mkdir(PATH_FILE_OF_APP."/company_".$companyID."/component_".$objComponentShare->componentID."/component_item_".$entityID, 0777,true);						
			$path        			= "./resource/file_company/company_".$companyID."/component_".$objComponentShare->componentID."/component_item_".$entityID."/".$fileNamePut;
			
			file_put_contents(
				$path,
				$this->dompdf->output()
			);
			chmod($path, 644);
			
			//Enviar mensaje de whatapp			
			$urlPublic								= base_url()."/resource/file_company/company_".$companyID."/component_".$objComponentShare->componentID."/component_item_".$entityID."/".$fileNamePut;
			$objParameterCXC_SEND_CARNET_WHATSAPP 	=  $this->core_web_parameter->getParameter("CXC_SEND_CARNET_WHATSAPP",$companyID)->value;			
			if($objParameterCXC_SEND_CARNET_WHATSAPP == "true")
			{
				$phoneNumber = $datView["objCustomer"]->phoneNumber;
				$phoneNumber = $datView["objCustomer"]->identification;
				log_message("error","viewPrinterCarnet >> enviar mensaje de pdf ".$urlPublic);	
				log_message("error","viewPrinterCarnet >> enviar mensaje de pdf a ".$phoneNumber);	
				
				$pdfString 	= $this->dompdf->output();	
				$pdfString 	= base64_encode($pdfString);				
				$result 	= $this->core_web_whatsap->sendWhatsapp(
					$companyID,
					getNumberPhone(clearNumero($phoneNumber)),
					"👉 NJ GYM Carnet de Membresia 👍",
					"evolution",
					['type' => 'document', 'url' => $pdfString, 'fileName' => "NJ GYM Membresia.pdf", 'fileExt' => 'pdf']
				);
			}
					
			//visualizar 
			$this->dompdf->stream("file.pdf ", ['Attachment' => !$objParameterShowLinkDownload ]);
			exit;
		}
		catch(\Exception $ex)
		{
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}
			$data 			   = array();
			$data["session"]   = $dataSession;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        = view("core_template/email_error_general",$data);
			
		    return $resultView;
		}	
		
	}
	function viewPrinterDirectBalance58mm(){
		try{
			
			//Librerias		
			//
			////////////////////////////////////////
			////////////////////////////////////////
			////////////////////////////////////////
			
			//Obtener el componente de Item
			$objComponentItem	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_item");
			if(!$objComponentItem)
			throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");
			$dataSession		= $this->session->get();
							

			$companyID					= $dataSession["user"]->companyID;
			$customerNumber				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"customerNumber");//--finuri
			$dataView["objComponentCompany"]			= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			$dataView["objParameterLogo"]				= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			$dataView["objParameterPhoneProperty"]		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_PHONE",$companyID);
			$dataView["objCompany"] 					= $this->Company_Model->get_rowByPK($companyID);						
			$dataView["Identifier"]						= $this->core_web_parameter->getParameter("CORE_COMPANY_IDENTIFIER",$companyID);
			$dataView["objCustumer"]					= $this->Customer_Model->get_rowByCode($companyID,$customerNumber);
			$dataView["objNatural"]						= $this->Natural_Model->get_rowByPK($dataView["objCustumer"]->companyID,$dataView["objCustumer"]->branchID,$dataView["objCustumer"]->entityID);
			
			$objCurrency								= $this->core_web_currency->getCurrencyDefault($companyID);
			$targetCurrency								= $this->core_web_currency->getCurrencyExternal($companyID);	
			
			$dataView["objBalanceNacional"]				= $this->Customer_Credit_Document_Model->get_rowByEntityApplied($companyID,$dataView["objCustumer"]->entityID,$objCurrency->currencyID);
			$dataView["objBalanceExtranjero"]			= $this->Customer_Credit_Document_Model->get_rowByEntityApplied($companyID,$dataView["objCustumer"]->entityID,$targetCurrency->currencyID);

			
			//obtener nombre de impresora por defecto
			$objParameterPrinterName = $this->core_web_parameter->getParameter("INVOICE_BILLING_PRINTER_DIRECT_NAME_DEFAULT",$companyID);
			$objParameterPrinterName = $objParameterPrinterName->value;
								
			
			$this->core_web_printer_direct->configurationPrinter($objParameterPrinterName);
			$this->core_web_printer_direct->executePrinter58mmBalanceCustomer($dataView);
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
		    
		    log_message("error", "[".get_class($this)."] ".$ex->getLine()." ".$ex->getMessage());
		    
		    
		    return $resultView;
		}	
	}
	

}
?>