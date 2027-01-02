<?php
//posme:2023-02-27
namespace App\Controllers;

use App\Libraries\core_web_planilla;

class app_planilla_employee_pay extends _BaseController {
	
    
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
			$objComponentCalendarPay	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee_calendar_pay");
			if(!$objComponentCalendarPay)
			throw new \Exception("EL COMPONENTE 'tb_employee_calendar_pay' NO EXISTE...");
		
			$objComponentEmployee	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			//Redireccionar datos
			
			$calendarID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"calendarID");//--finuri
			$companyID 				= $dataSession["user"]->companyID;
			$branchID 				= $dataSession["user"]->branchID;
			$roleID 				= $dataSession["role"]->roleID;			
			$userID					= $dataSession["user"]->userID;
			
			if((!$calendarID))
			{ 
				$this->response->redirect(base_url()."/".'app_planilla_employee_pay/add');	
			} 		
			
			$dataView["companyID"]				= $dataSession["user"]->companyID;
			$dataView["userID"]					= $dataSession["user"]->userID;
			$dataView["userName"]				= $dataSession["user"]->nickname;
			$dataView["roleID"]					= $dataSession["role"]->roleID;
			$dataView["roleName"]				= $dataSession["role"]->name;
			$dataView["branchID"]				= $dataSession["branch"]->branchID;
			$dataView["branchName"]				= $dataSession["branch"]->name;
			
			
			$dataView["objComponentCalendarPay"]	= $objComponentCalendarPay;
			$dataView["objComponentEmployee"]		= $objComponentEmployee;
			$dataView["objCalendarPay"]				= $this->Employee_Calendar_Pay_Model->get_rowByPK($calendarID);
			$dataView["objCalendarPayDetail"]		= $this->Employee_Calendar_Pay_detail_Model->get_rowByCalendarID($calendarID);
			$dataView["objListCycle"]				= $this->Component_Cycle_Model->get_rowByCycleID($dataView["objCalendarPay"]->accountingCycleID);
			$dataView["objListType"]				= $this->core_web_catalog->getCatalogAllItem("tb_employee_calendar_pay","typeID",$dataView["companyID"]);
			$dataView["objListCurrency"]			= $this->Company_Currency_Model->getByCompany($dataView["companyID"]);
			$dataView["objListWorkflowStage"]		= $this->core_web_workflow->getWorkflowStageByStageInit("tb_employee_calendar_pay","statusID",$dataView["objCalendarPay"]->statusID,$companyID,$branchID,$roleID);
			$dataView["objListCatalogWeeks"]		= $this->core_web_catalog->getCatalogAllItem("tb_employee_calendar_pay","weekID",$dataView["companyID"]);

			//Obtener los ID de los empleados registrados en la planilla
			$objListEmployeeIDs = array_map(function($row)
				{
					return $row->employeeID;
				},$dataView["objCalendarPayDetail"]
			);

			//Verificar que hayan datos para no lanzar excepcion en la consulta
			if($objListEmployeeIDs)
			{
				$dataView["objListEmployee"] 		= $this->Employee_Model->get_rowByEmployeeIDList($companyID, $branchID, $objListEmployeeIDs);
			}
			
			//Vacaciones por colaborador: aplicada = saldo que dejo la planilla; sin aplicar = saldo actual + lo que gana en el periodo
			$objCalendarPay						= $dataView["objCalendarPay"];
			$dataView["isApplied"]				= $this->core_web_workflow->validateWorkflowStage("tb_employee_calendar_pay","statusID",$objCalendarPay->statusID,COMMAND_APLICABLE,$companyID,$branchID,$roleID);
			$dataView["objVacation"]			= $objListEmployeeIDs ? array_column($dataView["objListEmployee"],"vacationBalanceDay","entityID") : array();
			$objListApplyVacation				= $dataView["isApplied"] ? $this->Employee_Calendar_Pay_Apply_Model->get_rowByCalendarID($companyID,$calendarID,0,core_web_planilla::TIPO_VACACION) : array();
			foreach($objListApplyVacation as $objApply)
			$dataView["objVacation"][$objApply->employeeID]	= $objApply->balanceAfter;
			
			if(!$dataView["isApplied"] && $objCalendarPay->startOn && $objCalendarPay->endOn && $objListEmployeeIDs)
			{
				$diasMes = $this->core_web_planilla->getDiasMes($companyID);
				foreach($dataView["objListEmployee"] as $objEmployee)
				$dataView["objVacation"][$objEmployee["entityID"]] = round($objEmployee["vacationBalanceDay"] + $this->core_web_planilla->diasVacaciones($objCalendarPay->startOn,$objCalendarPay->endOn,$objEmployee["startOn"],$objEmployee["endOn"],$diasMes),2);
			}
			
			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataView["useMobile"]			= $dataSession["user"]->useMobile;
			$dataSession["head"]			= /*--inicio view*/ view('app_planilla_employee_pay/edit_head',$dataView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_planilla_employee_pay/edit_body',$dataView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_planilla_employee_pay/edit_script',$dataView);//--finview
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
			if( $this->core_web_workflow->validateWorkflowStage("tb_transaction_master_share","statusID",$objTM->statusID,COMMAND_ELIMINABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_DELETE);
			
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
			
			
						
			
			
			
			
			//Obtener el Componente
			$objComponentCalendarPay			= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee_calendar_pay");
			if(!$objComponentCalendarPay)
			throw new \Exception("EL COMPONENTE 'tb_employee_calendar_pay' NO EXISTE...");
			
			//Obtener el Ciclo
			$objCycle 							= $this->Component_Cycle_Model->get_rowByCycleID(/*inicio get post*/ $this->request->getPost("txtCycleID"));
			
			if($this->core_web_accounting->cycleIsCloseByDate($dataSession["user"]->companyID,$objCycle->startOn))
			throw new \Exception("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO");
			
			$branchID 								= $dataSession["user"]->branchID;
			$roleID 								= $dataSession["role"]->roleID;
			$companyID 								= $dataSession["user"]->companyID;
			$userID 								= $dataSession["user"]->userID;
			
			//Obtener transaccion
			$calendarID								= /*inicio get post*/ $this->request->getPost("txtCalendarPayID");
			$objCalendarPay							= $this->Employee_Calendar_Pay_Model->get_rowByPK($calendarID);
			$objEC["companyID"] 					= $dataSession["user"]->companyID;
			$objEC["accountingCycleID"] 			= /*inicio get post*/ $this->request->getPost("txtCycleID");	
			$objEC["name"] 							= /*inicio get post*/ $this->request->getPost("txtNombre");
			$objEC["typeID"] 						= /*inicio get post*/ $this->request->getPost("txtTypeID");
			$objEC["currencyID"]					= /*inicio get post*/ $this->request->getPost("txtCurrencyID");
			$objEC["statusID"]						= /*inicio get post*/ $this->request->getPost("txtStatusID");
			$objEC["description"] 					= /*inicio get post*/ $this->request->getPost("txtNote");
			$objECFechas							= $this->getFechasFromPost();
			$objECFechas["weekID"]					= /*inicio get post*/ $this->request->getPost("txtWeekID");
			$objEC									= array_merge($objEC,$objECFechas);
			
			//Obtener el Ciclo
			$objCycle 								= $this->Component_Cycle_Model->get_rowByCycleID(/*inicio get post*/ $this->request->getPost("txtCycleID"));			
			
			//Validar Edicion por el Usuario
			if ($resultPermission 	== PERMISSION_ME && ($objCalendarPay->createdBy != $userID))
			throw new \Exception(NOT_EDIT);
			
			//Validar si el estado permite editar
			if(!$this->core_web_workflow->validateWorkflowStage("tb_employee_calendar_pay","statusID",$objCalendarPay->statusID,COMMAND_EDITABLE_TOTAL,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_EDIT);					
			
			if($this->core_web_accounting->cycleIsCloseByDate($companyID,$objCycle->startOn))
			throw new \Exception("EL DOCUMENTO NO PUEDE ACTUALIZARCE, EL CICLO CONTABLE ESTA CERRADO");
			
			
			$db=db_connect();
			$db->transStart();			
			
			//Bloquea la planilla y vuelve a leer su estado: evita aplicarla dos veces si se guarda al mismo tiempo
			$objCalendarPayLock						= $this->Employee_Calendar_Pay_Model->get_rowByPKForUpdate($companyID,$calendarID);
			if(!$objCalendarPayLock || $objCalendarPayLock->statusID != $objCalendarPay->statusID)
			throw new \Exception("LA PLANILLA CAMBIO MIENTRAS LA EDITABA, VUELVA A ABRIRLA");
			
			//El Estado solo permite editar el workflow
			if($this->core_web_workflow->validateWorkflowStage("tb_employee_calendar_pay","statusID",$objCalendarPay->statusID,COMMAND_EDITABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){
				$objEC								= array();
				$objEC["description"] 					= /*inicio get post*/ $this->request->getPost("txtNote");
				$objEC["statusID"] 					= /*inicio get post*/ $this->request->getPost("txtStatusID");						
				$objEC								= array_merge($objEC,$objECFechas);
				$this->Employee_Calendar_Pay_Model->update_app_posme($calendarID,$objEC);
			}
			else{
				$this->Employee_Calendar_Pay_Model->update_app_posme($calendarID,$objEC);
			}
			
			
			//Recorrer la lista del detalle del documento
			$arrayListCalendarDetailID	= /*inicio get post*/ $this->request->getPost("txtCalendarDetailID");
			$arrayListEmployeeID		= /*inicio get post*/ $this->request->getPost("txtEmployeeID");
			$arrayListSalario			= /*inicio get post*/ $this->request->getPost("txtSalario");
			$arrayListComision			= /*inicio get post*/ $this->request->getPost("txtComision");
			$arrayListAdelantos	 		= /*inicio get post*/ $this->request->getPost("txtAdelantos");			
			$arrayListNeto				= /*inicio get post*/ $this->request->getPost("txtNeto");

			$arrayListBono					= /*inicio get post*/ $this->request->getPost("txtBonoQuincenal");
			$arrayListDeduccionPrestamo		= /*inicio get post*/ $this->request->getPost("txtDeduccionesPrestamo");
			$arrayListDeduccionLlegadaTarde	= /*inicio get post*/ $this->request->getPost("txtDeduccionesLlegadaTarde");
			$arrayListINSS					= /*inicio get post*/ $this->request->getPost("txtINSS");
			$arrayListINSSPatronal			= /*inicio get post*/ $this->request->getPost("txtINSSPatronal");
			$arrayListIR					= /*inicio get post*/ $this->request->getPost("txtIR");
			$arrayListAhorro				= /*inicio get post*/ $this->request->getPost("txtAhorro");
			
			//Eliminar Para Crear Nuevamente.
			if(empty($arrayListCalendarDetailID))
			{
				//Por si se eliminan todos los registros de la planilla
				$this->Employee_Calendar_Pay_detail_Model->deleteWhereCalendarID($calendarID);
			}
			else
			{
				$this->Employee_Calendar_Pay_detail_Model->deleteWhereIDNotIn($calendarID,$arrayListCalendarDetailID);
			}
			
			if(!empty($arrayListCalendarDetailID)){
				foreach($arrayListCalendarDetailID as $key => $value){
					//Los montos se guardan sin las comas del formato visual
					$calendarPayDetailID		= $value;
					$EmployeeID					= $arrayListEmployeeID[$key];
					$Salario					= helper_StringToNumber($arrayListSalario[$key]);
					$Comision					= helper_StringToNumber($arrayListComision[$key]);
					$Adelantos					= helper_StringToNumber($arrayListAdelantos[$key]);
					$Neto 						= helper_StringToNumber($arrayListNeto[$key]);
					
					$Bono						= helper_StringToNumber($arrayListBono[$key]);
					$DeduccionPrestamo			= helper_StringToNumber($arrayListDeduccionPrestamo[$key]);
					$DeduccionLlegadaTarde		= helper_StringToNumber($arrayListDeduccionLlegadaTarde[$key]);
					$INSS						= helper_StringToNumber($arrayListINSS[$key]);
					$INSSPatronal 				= helper_StringToNumber($arrayListINSSPatronal[$key]);
					$IR							= helper_StringToNumber($arrayListIR[$key]);
					$Ahorro						= helper_StringToNumber($arrayListAhorro[$key]);
					
					//Nuevo Detalle
					if($calendarPayDetailID == 0){	
						$objECD 									= NULL;
						$objECD["calendarID"] 						= $calendarID;
						$objECD["employeeID"] 						= $EmployeeID;
						$objECD["plus_salary"] 						= $Salario;
						$objECD["plus_commission"]					= $Comision;
						$objECD["plus_bonus"]						= $Bono;
						$objECD["minus_adelantos"]					= $Adelantos;
						$objECD["minus_deduction_for_loans"]		= $DeduccionPrestamo;
						$objECD["minus_deduction_for_late_arrival"]	= $DeduccionLlegadaTarde;
						$objECD["minus_inss"]						= $INSS;
						$objECD["inss_patronal"]					= $INSSPatronal;
						$objECD["minus_ir"]							= $IR;
						$objECD["saving"]							= $Ahorro;
						$objECD["equal_neto"] 						= $Neto;
						$objECD["isActive"]							= 1;
						
						$this->Employee_Calendar_Pay_detail_Model->insert_app_posme($objECD);
					}					
					//Editar Detalle
					else{						
						$objECD 									= NULL;
						$objECD["calendarID"] 						= $calendarID;
						$objECD["employeeID"] 						= $EmployeeID;
						$objECD["plus_salary"] 						= $Salario;
						$objECD["plus_commission"]					= $Comision;
						$objECD["plus_bonus"]						= $Bono;
						$objECD["minus_adelantos"]					= $Adelantos;
						$objECD["minus_deduction_for_loans"]		= $DeduccionPrestamo;
						$objECD["minus_deduction_for_late_arrival"]	= $DeduccionLlegadaTarde;
						$objECD["minus_inss"]						= $INSS;
						$objECD["inss_patronal"]					= $INSSPatronal;
						$objECD["minus_ir"]							= $IR;
						$objECD["saving"]							= $Ahorro;
						$objECD["equal_neto"] 						= $Neto;
						$objECD["isActive"]							= 1;
												
						$this->Employee_Calendar_Pay_detail_Model->update_app_posme($calendarPayDetailID,$objECD);					
					}
					
					
				}
			}			
			
			//Aplicar el Documento?
			if( $this->core_web_workflow->validateWorkflowStage("tb_employee_calendar_pay","statusID",$objEC["statusID"],COMMAND_APLICABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID) &&  $objCalendarPay->statusID != $objEC["statusID"] ){
				
				//Crear Transaccion Nueva
				$query			= "CALL pr_planilla_create_transaction (?,?);";	
				$resultQuery	= $this->Bd_Model->executeRender(
					$query,
					[$companyID,$calendarID]
				);
				
				//Por cada colaborador: rebajar adelantos, abonar prestamos en CxC y sumar vacaciones
				$this->core_web_planilla->aplicar($dataSession,$calendarID);
				if($db->transStatus() === false)
				throw new \Exception("NO FUE POSIBLE APLICAR LA PLANILLA, NO SE GUARDO NINGUN CAMBIO");
			}
			
			
			
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_employee_pay/edit/calendarID/'.$calendarID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_employee_pay/add');	
			}
			
		}
		catch(\Exception $ex){			
			//Si algo falla no queda nada a medias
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
			//Obtener el Componente
			$objComponentCalendarPay			= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee_calendar_pay");
			if(!$objComponentCalendarPay)
			throw new \Exception("EL COMPONENTE 'tb_employee_calendar_pay' NO EXISTE...");
			
			//Obtener el Ciclo
			$objCycle 							= $this->Component_Cycle_Model->get_rowByCycleID(/*inicio get post*/ $this->request->getPost("txtCycleID"));
			
			if($this->core_web_accounting->cycleIsCloseByDate($dataSession["user"]->companyID,$objCycle->startOn))
			throw new \Exception("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO");
			
			//Obtener transaccion
			$objEC["companyID"] 					= $dataSession["user"]->companyID;
			$objEC["accountingCycleID"] 			= /*inicio get post*/ $this->request->getPost("txtCycleID");			
			$objEC["number"]						= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_employee_calendar_pay",0);
			$objEC["name"] 							= /*inicio get post*/ $this->request->getPost("txtNombre");
			$objEC["typeID"] 						= /*inicio get post*/ $this->request->getPost("txtTypeID");
			$objEC["currencyID"]					= /*inicio get post*/ $this->request->getPost("txtCurrencyID");
			$objEC["weekID"]						= /*inicio get post*/ $this->request->getPost("txtWeekID");	
			$objEC["statusID"]						= /*inicio get post*/ $this->request->getPost("txtStatusID");
			$objEC["description"] 					= /*inicio get post*/ $this->request->getPost("txtNote");
			$objEC["isActive"] 						= 1;
			$objEC									= array_merge($objEC,$this->getFechasFromPost());
			$this->core_web_auditoria->setAuditCreated($objEC,$dataSession,$this->request);			
			
			
			$db=db_connect();
			$db->transStart();
			$calendarID = $this->Employee_Calendar_Pay_Model->insert_app_posme($objEC);
			
			//Crear la Carpeta para almacenar los Archivos del Documento
			if(!file_exists(PATH_FILE_OF_APP."/company_".$objEC["companyID"]."/component_".$objComponentCalendarPay->componentID."/component_item_".$calendarID)){
				mkdir(PATH_FILE_OF_APP."/company_".$objEC["companyID"]."/component_".$objComponentCalendarPay->componentID."/component_item_".$calendarID, 0700,true);
			}
			
			//Recorrer la lista del detalle del documento
			$arrayListCalendarDetailID	= /*inicio get post*/ $this->request->getPost("txtCalendarDetailID");
			$arrayListEmployeeID		= /*inicio get post*/ $this->request->getPost("txtEmployeeID");
			$arrayListSalario			= /*inicio get post*/ $this->request->getPost("txtSalario");
			$arrayListComision			= /*inicio get post*/ $this->request->getPost("txtComision");
			$arrayListAdelantos	 		= /*inicio get post*/ $this->request->getPost("txtAdelantos");			
			$arrayListNeto				= /*inicio get post*/ $this->request->getPost("txtNeto");
			
			$arrayListBono					= /*inicio get post*/ $this->request->getPost("txtBonoQuincenal");
			$arrayListDeduccionPrestamo		= /*inicio get post*/ $this->request->getPost("txtDeduccionesPrestamo");
			$arrayListDeduccionLlegadaTarde	= /*inicio get post*/ $this->request->getPost("txtDeduccionesLlegadaTarde");
			$arrayListINSS					= /*inicio get post*/ $this->request->getPost("txtINSS");
			$arrayListINSSPatronal			= /*inicio get post*/ $this->request->getPost("txtINSSPatronal");
			$arrayListIR					= /*inicio get post*/ $this->request->getPost("txtIR");
			$arrayListAhorro				= /*inicio get post*/ $this->request->getPost("txtAhorro");

			if(!empty($arrayListCalendarDetailID)){
				foreach($arrayListCalendarDetailID as $key => $value){
					//Los montos se guardan sin las comas del formato visual
					$calendarPayDetailID		= $value;
					$EmployeeID					= $arrayListEmployeeID[$key];
					$Salario					= helper_StringToNumber($arrayListSalario[$key]);
					$Comision					= helper_StringToNumber($arrayListComision[$key]);
					$Adelantos					= helper_StringToNumber($arrayListAdelantos[$key]);
					$Neto 						= helper_StringToNumber($arrayListNeto[$key]);
					
					$Bono						= helper_StringToNumber($arrayListBono[$key]);
					$DeduccionPrestamo			= helper_StringToNumber($arrayListDeduccionPrestamo[$key]);
					$DeduccionLlegadaTarde		= helper_StringToNumber($arrayListDeduccionLlegadaTarde[$key]);
					$INSS						= helper_StringToNumber($arrayListINSS[$key]);
					$INSSPatronal 				= helper_StringToNumber($arrayListINSSPatronal[$key]);
					$IR							= helper_StringToNumber($arrayListIR[$key]);
					$Ahorro						= helper_StringToNumber($arrayListAhorro[$key]);
					
					$objECD 									= NULL;
					$objECD["calendarID"] 						= $calendarID;
					$objECD["employeeID"] 						= $EmployeeID;
					$objECD["plus_salary"] 						= $Salario;
					$objECD["plus_commission"]					= $Comision;
					$objECD["plus_bonus"]						= $Bono;
					$objECD["minus_adelantos"]					= $Adelantos;
					$objECD["minus_deduction_for_loans"]		= $DeduccionPrestamo;
					$objECD["minus_deduction_for_late_arrival"]	= $DeduccionLlegadaTarde;
					$objECD["minus_inss"]						= $INSS;
					$objECD["inss_patronal"]					= $INSSPatronal;
					$objECD["minus_ir"]							= $IR;
					$objECD["saving"]							= $Ahorro;
					$objECD["equal_neto"] 						= $Neto;
					$objECD["isActive"]							= 1;
					
					$this->Employee_Calendar_Pay_detail_Model->insert_app_posme($objECD);
				}
			}
			
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_planilla_employee_pay/edit/calendarID/'.$calendarID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_planilla_employee_pay/add');	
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
	/**
	 * Fechas de la planilla enviadas por el formulario, ya validadas.
	 * @return array registerOn, startOn, endOn (Y-m-d)
	 */
	private function getFechasFromPost(){
		$fechas					= array();
		$fechas["registerOn"]	= trim((string)/*inicio get post*/ $this->request->getPost("txtRegisterOn"));
		$fechas["startOn"]		= trim((string)/*inicio get post*/ $this->request->getPost("txtStartOn"));
		$fechas["endOn"]		= trim((string)/*inicio get post*/ $this->request->getPost("txtEndOn"));
		
		if(!$this->core_web_planilla->esFecha($fechas["registerOn"]))
		throw new \Exception("INDIQUE LA FECHA DE REGISTRO DE LA PLANILLA");
		
		$this->core_web_planilla->validarPeriodo($fechas["startOn"],$fechas["endOn"]);
		return $fechas;
	}
	
	/**
	 * Valores propuestos (comision, adelantos, prestamos, llegadas tarde y vacaciones) de uno o varios colaboradores.
	 * POST: employeeID[] (entityID), startOn, endOn, currencyID.
	 * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data: {entityID: valores}}
	 */
	function getConceptos(){
		try{
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
			}
			
			$companyID			= $dataSession["user"]->companyID;
			$employeeIDs		= array_filter(array_map("intval",(array)/*inicio get post*/ $this->request->getPost("employeeID")));
			$startOn			= trim((string)/*inicio get post*/ $this->request->getPost("startOn"));
			$endOn				= trim((string)/*inicio get post*/ $this->request->getPost("endOn"));
			$currencyID			= (int)/*inicio get post*/ $this->request->getPost("currencyID");
			if(empty($employeeIDs) || !$currencyID)
			throw new \Exception(NOT_PARAMETER);
			
			$this->core_web_planilla->validarPeriodo($startOn,$endOn);
			
			$data				= array();
			foreach($employeeIDs as $employeeID)
			$data[$employeeID]	= $this->core_web_planilla->getConceptos($companyID,$employeeID,$startOn,$endOn,$currencyID);
			
			return $this->response->setJSON(array(
				'error'   => false,
				'message' => SUCCESS,
				'data'    => $data
			));//--finjson
		}
		catch(\Exception $ex){
			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getMessage()
			));//--finjson
		}
	}
	
	/**
	 * Tabla con las filas que componen un concepto (se abre en otra pestaña desde Editar colaborador).
	 * URL: viewConcepto/concepto/<comision|adelantos|prestamos|tardanzas>/employeeID/<entityID>/startOn/<Y-m-d>/endOn/<Y-m-d>/currencyID/<id>/calendarID/<id o 0>
	 * En una planilla aplicada, adelantos y prestamos muestran lo que la planilla rebajo.
	 * @return string
	 */
	function viewConcepto(){
		try{
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISO SOBRE LA FUNCTION
			if(APP_NEED_AUTHENTICATION == true){
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
			}
			
			$segments			= $this->uri->getSegments();
			$companyID			= $dataSession["user"]->companyID;
			$concepto			= (string)helper_SegmentsValue($segments,"concepto");
			$employeeID			= (int)helper_SegmentsValue($segments,"employeeID");
			$startOn			= (string)helper_SegmentsValue($segments,"startOn");
			$endOn				= (string)helper_SegmentsValue($segments,"endOn");
			$currencyID			= (int)helper_SegmentsValue($segments,"currencyID");
			$calendarID			= (int)helper_SegmentsValue($segments,"calendarID");
			if(!isset(core_web_planilla::CONCEPTOS[$concepto]) || !$employeeID || !$currencyID)
			throw new \Exception(NOT_PARAMETER);
			
			$this->core_web_planilla->validarPeriodo($startOn,$endOn);
			$objEmployee		= $this->Employee_Model->get_rowByEntityID($companyID,$employeeID);
			if(!$objEmployee)
			throw new \Exception("EL COLABORADOR NO EXISTE O ESTA INACTIVO");
			
			//Planilla aplicada: los saldos actuales ya cambiaron, se muestran los movimientos que hizo la planilla
			$tipos				= array("adelantos" => core_web_planilla::TIPO_ADELANTO,"prestamos" => core_web_planilla::TIPO_PRESTAMO);
			$objCalendarPay		= $calendarID ? $this->Employee_Calendar_Pay_Model->get_rowByPK($calendarID) : null;
			$isApplied			= $objCalendarPay && $objCalendarPay->companyID == $companyID && isset($tipos[$concepto])
								&& $this->core_web_workflow->validateWorkflowStage("tb_employee_calendar_pay","statusID",$objCalendarPay->statusID,COMMAND_APLICABLE,$companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID);
			if($isApplied)
			{
				$rows			= $this->Employee_Calendar_Pay_Apply_Model->get_rowByCalendarID($companyID,$calendarID,$employeeID,$tipos[$concepto]);
				$detalle		= array("rows" => $rows,"total" => array_sum(array_map(function($row){ return (float)$row->amount; },$rows)),"warnings" => array());
			}
			else
			$detalle			= $this->core_web_planilla->getDetalle($companyID,$objEmployee,$concepto,$startOn,$endOn,$currencyID);
			
			$objCurrency		= null;
			foreach($this->Company_Currency_Model->getByCompany($companyID) as $item)
			if($item->currencyID == $currencyID)
			$objCurrency		= $item;
			
			$dataView["concepto"]			= $concepto;
			$dataView["title"]				= core_web_planilla::CONCEPTOS[$concepto];
			$dataView["objEmployee"]		= $objEmployee;
			$dataView["detalle"]			= $detalle;
			$dataView["isApplied"]			= $isApplied;
			$dataView["simbol"]				= $objCurrency ? $objCurrency->simbol : "";
			$dataView["startOn"]			= $startOn;
			$dataView["endOn"]				= $endOn;
			$dataView["useMobile"]			= $dataSession["user"]->useMobile;
			
			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_planilla_employee_pay/concepto_head',$dataView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_planilla_employee_pay/concepto_body',$dataView);//--finview
			$dataSession["script"]			= "";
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
		    $data["urlIndex"]  = base_url()."/app_planilla_employee_pay/index";
		    $data["urlBack"]   = base_url()."/app_planilla_employee_pay/index";
		    return view("core_template/email_error_general",$data);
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
			
			 //Validar Formulario
			if(!$this->validation->withRequest($this->request)->run()){
				$stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
				$this->core_web_notification->set_message(true,$stringValidation);
				$this->response->redirect(base_url()."/".'app_planilla_employee_pay/add');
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
				$this->response->redirect(base_url()."/".'app_planilla_employee_pay/add');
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
			$objComponentCalendarPay	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee_calendar_pay");
			if(!$objComponentCalendarPay)
			throw new \Exception("EL COMPONENTE 'tb_employee_calendar_pay' NO EXISTE...");
		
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
			$dataView["objListType"]			= $this->core_web_catalog->getCatalogAllItem("tb_employee_calendar_pay","typeID",$dataView["companyID"]);
			$dataView["objListCurrency"]		= $this->Company_Currency_Model->getByCompany($dataView["companyID"]);
			$dataView["objListWorkflowStage"]	= $this->core_web_workflow->getWorkflowInitStage("tb_employee_calendar_pay","statusID",$dataView["companyID"],$dataView["branchID"],$dataView["roleID"]);
			$dataView["objListCatalogWeeks"]	= $this->core_web_catalog->getCatalogAllItem("tb_employee_calendar_pay","weekID",$dataView["companyID"]);
		
			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataView["useMobile"]			= $dataSession["user"]->useMobile;
			$dataSession["head"]			= /*--inicio view*/ view('app_planilla_employee_pay/news_head',$dataView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_planilla_employee_pay/news_body',$dataView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_planilla_employee_pay/news_script',$dataView);//--finview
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
			$objComponent		= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee_calendar_pay");
			if(!$objComponent)
			throw new \Exception("00409 EL COMPONENTE 'tb_employee_calendar_pay' NO EXISTE...");
			
			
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
			$dataSession["head"]			= /*--inicio view*/ view('app_planilla_employee_pay/list_head');//--finview
			$dataSession["footer"]			= /*--inicio view*/ view('app_planilla_employee_pay/list_footer');//--finview
			$dataSession["body"]			= $dataViewRender; 
			$dataSession["script"]			= /*--inicio view*/ view('app_planilla_employee_pay/list_script');//--finview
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