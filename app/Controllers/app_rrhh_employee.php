<?php
//posme:2023-02-27
namespace App\Controllers;
class app_rrhh_employee extends _BaseController {
	
    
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
			$objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponent)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			$branchID 								= $dataSession["user"]->branchID;
			$roleID 								= $dataSession["role"]->roleID;
			$companyID 								= $dataSession["user"]->companyID;
			
			$companyID_ 							= /*inicio get post*/ $this->request->getPost("txtCompanyID");
			$branchID_								= /*inicio get post*/ $this->request->getPost("txtBranchID");
			$entityID_								= /*inicio get post*/ $this->request->getPost("txtEntityID");
			
			$objEmployee							= $this->Employee_Model->get_rowByPK($companyID_,$branchID_,$entityID_);
			$oldStatusID 							= $objEmployee->statusID;
			
			//Validar Edicion por el Usuario
			if ($resultPermission 	== PERMISSION_ME && ($objEmployee->createdBy != $dataSession["user"]->userID))
			throw new \Exception(NOT_EDIT);
			
			//Validar si el estado permite editar
			if(!$this->core_web_workflow->validateWorkflowStage("tb_employee","statusID",$objEmployee->statusID,COMMAND_EDITABLE_TOTAL,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_EDIT);					
			
			
			
			$db=db_connect();
			$db->transStart();			
			//El Estado solo permite editar el workflow
			if($this->core_web_workflow->validateWorkflowStage("tb_employee","statusID",$oldStatusID,COMMAND_EDITABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID)){				
				$objEmployee					= array();
				$objEmployee["statusID"] 		= /*inicio get post*/ $this->request->getPost('txtStatusID');//--fin peticion get o post
				$this->Employee_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objEmployee);
			}
			else{
				$objNatural["isActive"]		= true;
				$objNatural["firstName"]	= /*inicio get post*/ $this->request->getPost("txtFirstName");//--fin peticion get o post
				$objNatural["lastName"]		= /*inicio get post*/ $this->request->getPost("txtLastName");//--fin peticion get o post
				$objNatural["address"]		= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
				$this->Natural_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objNatural);
				$objEmployee 							= NULL;				
				$objEmployee["numberIdentification"]	= /*inicio get post*/ $this->request->getPost('txtIdentification');//--fin peticion get o post
				$objEmployee["identificationTypeID"]	= /*inicio get post*/ $this->request->getPost('txtIdentificationTypeID');//--fin peticion get o post
				$objEmployee["typeEmployeeID"]			= /*inicio get post*/ $this->request->getPost('txtTypeEmployeeID');//--fin peticion get o post
				$objEmployee["categoryID"]				= /*inicio get post*/ $this->request->getPost('txtCategoryID');//--fin peticion get o post
				$objEmployee["clasificationID"]			= /*inicio get post*/ $this->request->getPost("txtClasificationID");//--fin peticion get o post
				$objEmployee["reference1"]				= /*inicio get post*/ $this->request->getPost("txtReference1");//--fin peticion get o post
				$objEmployee["reference2"]				= /*inicio get post*/ $this->request->getPost("txtReference2");//--fin peticion get o post
				$objEmployee["socialSecurityNumber"]	= /*inicio get post*/ $this->request->getPost("txtSocialSecurityNumber");//--fin peticion get o post
				$objEmployee["hourCost"]				= /*inicio get post*/ helper_StringToNumber($this->request->getPost('txtHourCost'));//--fin peticion get o post
				$objEmployee["countryID"]				= /*inicio get post*/ $this->request->getPost('txtCountryID');//--fin peticion get o post
				$objEmployee["stateID"]					= /*inicio get post*/ $this->request->getPost('txtStateID');//--fin peticion get o post
				$objEmployee["cityID"]					= /*inicio get post*/ $this->request->getPost("txtCityID");//--fin peticion get o post
				$objEmployee["address"]					= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post			
				$objEmployee["statusID"]				= /*inicio get post*/ $this->request->getPost('txtStatusID');//--fin peticion get o post
				$objEmployee["departamentID"]			= /*inicio get post*/ $this->request->getPost('txtDepartamentID');//--fin peticion get o post
				$objEmployee["areaID"]					= /*inicio get post*/ $this->request->getPost('txtAreaID');//--fin peticion get o post
				$objEmployee["parentEmployeeID"]		= /*inicio get post*/ $this->request->getPost("txtParentEmployeeID");//--fin peticion get o post
				$objEmployee["startOn"]					= /*inicio get post*/ $this->request->getPost("txtStartOn");//--fin peticion get o post
				$objEmployee["endOn"]					= /*inicio get post*/ $this->request->getPost("txtEndOn");//--fin peticion get o post
				$objEmployee["vacationBalanceDay"]		= /*inicio get post*/ $this->request->getPost("txtVacationBalanceDay");//--fin peticion get o post
				$objEmployee["isActive"]				= true;
				$objEmployee							= array_merge($objEmployee,$this->getScheduleFromPost());
				$objEmployee							= array_merge($objEmployee,$this->getScheduleModeFromPost());
				$objEmployee							= array_merge($objEmployee,$this->getBiometricFromPost());
				$this->saveValueHistory($companyID_,$entityID_,$objEmployee,$dataSession["user"]->userID);
				$this->Employee_Model->update_app_posme($companyID_,$branchID_,$entityID_,$objEmployee);
			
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
				$objEntityEmail["isPrimary"]	= $arrayListEntityEmailIsPrimary[$key];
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
			
			//Confirmar Entidad
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_rrhh_employee/edit/companyID/'.$companyID_."/branchID/".$branchID_."/entityID/".$entityID_);
			}
			else{
				$db->transRollback();	
				$errorCode 		= $db->error()["code"];
				$errorMessage 	= $db->error()["message"];				
				$this->core_web_notification->set_message(true,$errorCode." ".$errorMessage);
				$this->response->redirect(base_url()."/".'app_rrhh_employee/edit/companyID/'.$companyID_."/branchID/".$branchID_."/entityID/".$entityID_);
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
	 * Lee del formulario el horario laboral del colaborador y lo normaliza para tb_employee.
	 * Horas 'HH:MM' -> 'HH:MM:00' (vacias o invalidas -> null); tolerancia y almuerzo enteros >= 0;
	 * dias laborables 1..7 (1=lunes) unicos y ordenados separados por coma ('' si ninguno).
	 * El horario se edita en app_rrhh_horario: si la ficha no envia ningun campo de horario se devuelve
	 * un arreglo vacio para NO modificar las columnas de horario existentes.
	 * @return array Claves scheduleStartTime, scheduleEndTime, scheduleToleranceMinutes, scheduleLunchMinutes, scheduleWorkDays (o vacio)
	 */
	private function getScheduleFromPost(){
		$enviado = false;
		foreach(array("txtScheduleStart","txtScheduleEnd","txtScheduleTolerance","txtScheduleLunch","txtScheduleDays") as $campo){
			if($this->request->getPost($campo) !== null)
				$enviado = true;
		}
		if(!$enviado)
			return array();

		$normalizarHora = function($valor){
			$valor = trim((string)$valor);
			if(!preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/',$valor,$partes))
				return null;
			$hora		= (int)$partes[1];
			$minuto		= (int)$partes[2];
			if($hora > 23 || $minuto > 59)
				return null;
			return sprintf("%02d:%02d:00",$hora,$minuto);
		};

		$tolerancia		= (int)$this->request->getPost("txtScheduleTolerance");
		$almuerzo		= (int)$this->request->getPost("txtScheduleLunch");
		$dias			= $this->request->getPost("txtScheduleDays");

		return array(
			"scheduleStartTime"			=> $normalizarHora($this->request->getPost("txtScheduleStart")),
			"scheduleEndTime"			=> $normalizarHora($this->request->getPost("txtScheduleEnd")),
			"scheduleToleranceMinutes"	=> $tolerancia < 0 ? 0 : $tolerancia,
			"scheduleLunchMinutes"		=> $almuerzo < 0 ? 0 : $almuerzo,
			"scheduleWorkDays"			=> implode(",",$this->core_web_rrhh_horas->parseWorkDays($dias))
		);
	}

	/**
	 * Lee del formulario el origen del horario del colaborador (tb_employee.scheduleSource).
	 * 1 = horario del departamento; 2 = horario propio. Cualquier otro valor se guarda como 1.
	 * Si el campo no viene: en el alta se usa 1 (departamento); en la edicion no se modifica.
	 * @param bool $esNuevo true en el alta del colaborador.
	 * @return array Clave scheduleSource (int) o vacio
	 */
	private function getScheduleModeFromPost($esNuevo = false){
		if($this->request->getPost("txtScheduleSource") === null)
			return $esNuevo ? array("scheduleSource" => 1) : array();

		$valor		= trim((string)$this->request->getPost("txtScheduleSource"));
		return array(
			"scheduleSource"			=> $valor === "2" ? 2 : 1
		);
	}

	/**
	 * Lee del formulario los datos del colaborador para el reloj biometrico (tb_employee.biometricPassword y biometricRole).
	 * Contraseña: solo digitos, de 1 a 8 (vacia = sin contraseña). Rol: 14 = administrador del reloj; cualquier otro valor = 0 (normal).
	 * Si los campos no vienen: en el alta se usa contraseña vacia y rol normal; en la edicion no se modifican.
	 * @param bool $esNuevo true en el alta del colaborador.
	 * @return array Claves biometricPassword y biometricRole (o vacio)
	 */
	private function getBiometricFromPost($esNuevo = false){
		if($this->request->getPost("txtBiometricPassword") === null && $this->request->getPost("txtBiometricRole") === null)
			return $esNuevo ? array("biometricPassword" => "", "biometricRole" => 0) : array();

		$password		= trim((string)$this->request->getPost("txtBiometricPassword"));
		if($password !== "" && !preg_match('/^\d{1,8}$/D', $password))
			throw new \Exception("La contraseña del reloj biometrico debe tener solo numeros (maximo 8 digitos).");

		return array(
			"biometricPassword"			=> $password,
			"biometricRole"				=> trim((string)$this->request->getPost("txtBiometricRole")) === "14" ? 14 : 0
		);
	}

	/**
	 * Registra desde que fecha rigen el departamento y el costo por hora si cambiaron, para no alterar las horas y
	 * montos de los dias anteriores. Se llama ANTES de actualizar tb_employee, dentro de la misma transaccion.
	 * Sin fecha en el formulario se usa hoy.
	 * @param int   $companyID
	 * @param int   $entityID
	 * @param array $objEmployeeNew Columnas que se van a guardar en tb_employee.
	 * @param int   $userID
	 * @return void
	 * @throws \Exception Si la fecha no es valida o es futura.
	 */
	private function saveValueHistory($companyID,$entityID,$objEmployeeNew,$userID){
		date_default_timezone_set(APP_TIMEZONE);
		$objEmployeeOld	= $this->Employee_Model->get_rowByEntityID($companyID,$entityID);
		if(!$objEmployeeOld)
			return;
		$campos			= array("departamentID" => "txtDepartamentValidFrom","hourCost" => "txtHourCostValidFrom");
		foreach($campos as $campo => $txtFecha){
			$anterior	= round((float)$objEmployeeOld->$campo,4);
			$nuevo		= round((float)$objEmployeeNew[$campo],4);
			if($anterior === $nuevo)
				continue;
			$validFrom	= trim((string)$this->request->getPost($txtFecha));
			$this->core_web_rrhh_vigencia->registrarValor($companyID,$objEmployeeOld,$campo,$nuevo,$validFrom === "" ? date("Y-m-d") : $validFrom,$userID);
		}
	}

	/**
	 * Historial del departamento y del costo por hora para mostrarlo en la ficha.
	 * Si falla no impide abrir la ficha: se registra en el log y devuelve listas vacias.
	 * @param int   $companyID
	 * @param int   $entityID
	 * @param array $listDepartament Catalogo de departamentos de la empresa.
	 * @return array departamentID y hourCost => lista de {validFrom (null = desde el inicio), value, label}
	 */
	private function getValueHistory($companyID,$entityID,$listDepartament){
		$result = array("departamentID" => array(),"hourCost" => array());
		try{
			$nombres	= array();
			foreach((array)$listDepartament as $item)
				$nombres[(int)$item->catalogItemID] = (string)$item->name;
			$historial	= $this->core_web_rrhh_vigencia->historial($companyID,$entityID);
			foreach($result as $campo => $lista){
				foreach($historial[$campo] as $row){
					$valor		= (float)$row->fieldValue;
					$etiqueta	= $campo === "hourCost" ? number_format($valor,2,".",",") : (isset($nombres[(int)$valor]) ? $nombres[(int)$valor] : "Sin departamento");
					$result[$campo][] = array(
						"validFrom"	=> $row->validFrom === $this->core_web_rrhh_vigencia::BASE_DATE ? null : $row->validFrom,
						"value"		=> $valor,
						"label"		=> $etiqueta
					);
				}
			}
		}
		catch(\Throwable $ex){
			log_message("error","app_rrhh_employee::getValueHistory ".$ex->getLine()." ".$ex->getMessage());
		}
		return $result;
	}

	/**
	 * Resumen de solo lectura del horario que aplica al colaborador (ficha del colaborador).
	 * Si falla no impide abrir la ficha: se registra en el log y devuelve null.
	 * @param int         $companyID
	 * @param object|null $objEmployee Fila de Employee_Model::get_rowByEntityID.
	 * @param int         $year        Anio del horario de departamento.
	 * @return array|null scheduleSource (1|2), appliedSource ('EMPLOYEE'|'DEPARTMENT'|'GENERAL'|null), legacy,
	 *                    days (formato tramos), weeklyHours, hoursByDay [1..7], lunchMinutes, toleranceMinutes,
	 *                    lines [{dayNumber, dayName, text, hours}] solo de los dias con tramos
	 */
	private function getScheduleSummary($companyID,$objEmployee,$year){
		if(!$objEmployee)
			return null;
		try{
			$resumen	= $this->core_web_rrhh_horario->resumenColaborador($companyID,$objEmployee,$year);
			$lineas		= array();
			for($d = 1; $d <= 7; $d++){
				$tramos = isset($resumen["days"][$d]) ? $resumen["days"][$d] : array();
				if(count($tramos) == 0)
					continue;
				$textos = array();
				foreach($tramos as $tramo){
					//Horas en formato de 12 horas (am/pm), solo para mostrar. Almuerzo por dia: solo viene > 0 cuando el dia tiene un tramo
					$textos[] = date("h:i a",strtotime($tramo["start"]))." - ".date("h:i a",strtotime($tramo["end"])).(!empty($tramo["endNextDay"]) ? " (+1)" : "").(!empty($tramo["lunch"]) ? " almuerzo ".(int)$tramo["lunch"]." min" : "");
				}
				$lineas[] = array(
					"dayNumber"	=> $d,
					"dayName"	=> $this->core_web_rrhh_horario->nombreDia($d),
					"text"		=> implode(", ",$textos),
					"hours"		=> isset($resumen["hoursByDay"][$d]) ? $resumen["hoursByDay"][$d] : 0
				);
			}
			return array(
				"scheduleSource"	=> $resumen["scheduleSource"],
				"appliedSource"		=> $resumen["appliedSource"],
				"legacy"			=> $resumen["legacy"],
				"days"				=> $resumen["days"],
				"weeklyHours"		=> $resumen["weeklyHours"],
				"hoursByDay"		=> $resumen["hoursByDay"],
				"lunchMinutes"		=> $resumen["scheduleSource"] == 2 ? $resumen["lunchMinutes"] : ($resumen["department"]["row"] ? (int)$resumen["department"]["row"]->lunchMinutes : 0),
				"toleranceMinutes"	=> $resumen["scheduleSource"] == 2 ? $resumen["toleranceMinutes"] : ($resumen["department"]["row"] ? (int)$resumen["department"]["row"]->toleranceInMinutes : 0),
				"lines"				=> $lineas
			);
		}
		catch(\Throwable $ex){
			log_message("error","app_rrhh_employee::getScheduleSummary ".$ex->getLine()." ".$ex->getMessage());
			return null;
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
			
			//Librerias		
			//
			////////////////////////////////////////
			 			
			
						
			
			
			
			
			//Redireccionar datos
			
						
			$companyID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"companyID");//--finuri
			$branchID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"branchID");//--finuri	
			$entityID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"entityID");//--finuri	
			$branchIDUser	= $dataSession["user"]->branchID;
			$roleID 		= $dataSession["role"]->roleID;			
			if((!$companyID || !$branchID || !$entityID))
			{ 
				$this->response->redirect(base_url()."/".'app_rrhh_employee/add');	
			} 		
			
			
			//Obtener el Registro			
			$datView["objEntity"]	 			= $this->Entity_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objNatural"]	 			= $this->Natural_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objEmployee"]	 			= $this->Employee_Model->get_rowByPK($companyID,$branchID,$entityID);
			$datView["objParentEmployee"] 		= $this->Employee_Model->get_rowByEntityID($companyID,$datView["objEmployee"]->parentEmployeeID); 
			$datView["objParentNatural"]		= $datView["objParentEmployee"] == null ? $datView["objParentEmployee"] : $this->Natural_Model->get_rowByPK($companyID,$datView["objParentEmployee"]->branchID,$datView["objParentEmployee"]->entityID);
			$datView["objEntityListEmail"]		= $this->Entity_Email_Model->get_rowByEntity($companyID,$branchID,$entityID);
			$datView["objEntityListPhone"]		= $this->Entity_Phone_Model->get_rowByEntity($companyID,$branchID,$entityID);
			$datView["useMobile"]				= $dataSession["user"]->useMobile;
			$datView["company"]					= $dataSession["company"];

			$objComponent						= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponent)
			throw new \Exception("00409 EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			//Obtener Informacion
			$datView["objListWorkflowStage"]			= $this->core_web_workflow->getWorkflowStageByStageInit("tb_employee","statusID",$datView["objEmployee"]->statusID,$companyID,$branchIDUser,$roleID);
			$datView["objComponent"] 					= $objComponent;
			$datView["objListCountry"]					= $this->core_web_catalog->getCatalogAllItem("tb_employee","countryID",$companyID);
			$datView["objListState"]					= $this->core_web_catalog->getCatalogAllItem_Parent("tb_employee","stateID",$companyID,$datView["objEmployee"]->countryID);
			$datView["objListCity"]						= $this->core_web_catalog->getCatalogAllItem_Parent("tb_employee","cityID",$companyID,$datView["objEmployee"]->stateID);			
			$datView["objListIdentificationType"]		= $this->core_web_catalog->getCatalogAllItem("tb_employee","identificationTypeID",$companyID);	
			
			
			$datView["objListDepartamentID"]			= $this->core_web_catalog->getCatalogAllItem("tb_employee","departamentID",$companyID);					
			$datView["objListAreaID"]					= $this->core_web_catalog->getCatalogAllItem("tb_employee","areaID",$companyID);			
			$datView["objListClasificationID"]			= $this->core_web_catalog->getCatalogAllItem("tb_employee","clasificationID",$companyID);			
			$datView["objListCategoryID"]				= $this->core_web_catalog->getCatalogAllItem("tb_employee","categoryID",$companyID);
			$datView["objListTypeEmployeeID"]			= $this->core_web_catalog->getCatalogAllItem("tb_employee","typeEmployeeID",$companyID);
			$datView["objListCompanyPageSetting"]		= $this->Company_Page_Setting_Model->get_rowByKeyAndController($dataSession["company"]->type,"app_rrhh_employee");
			date_default_timezone_set(APP_TIMEZONE);
			$datView["scheduleYear"]					= (int)date("Y");
			$datView["urlDepartmentSchedule"]			= base_url()."/app_rrhh_horario/getDepartmentSchedule";
			//Origen del horario (1 = departamento, 2 = propio); get_rowByPK no trae scheduleSource
			$objEmployeeSchedule						= $this->Employee_Model->get_rowByEntityID($companyID,$entityID);
			$datView["scheduleSource"]					= ($objEmployeeSchedule && isset($objEmployeeSchedule->scheduleSource) && (int)$objEmployeeSchedule->scheduleSource === 2) ? 2 : 1;
			//Resumen de solo lectura: el horario se edita en app_rrhh_horario
			$datView["scheduleSummary"]					= $this->getScheduleSummary($companyID,$objEmployeeSchedule,$datView["scheduleYear"]);
			//Vigencias del departamento y del costo por hora
			$datView["todayDate"]						= date("Y-m-d");
			$datView["valueHistory"]					= $this->getValueHistory($companyID,$entityID,$datView["objListDepartamentID"]);
			$datView["urlScheduleScreen"]				= base_url()."/app_rrhh_horario/index";

			
			////Renderizar Resultado
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_rrhh_employee/edit_head',$datView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_rrhh_employee/edit_body',$datView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_rrhh_employee/edit_script',$datView);//--finview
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
			$objComponent							= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponent)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			//Obtener transaccion
			$companyID 								= $dataSession["user"]->companyID;			
			$objEntity["companyID"] 				= $dataSession["user"]->companyID;			
			$objEntity["branchID"]					= $dataSession["user"]->branchID;			
			$this->core_web_auditoria->setAuditCreated($objEntity,$dataSession,$this->request);
			
			$db=db_connect();
			$db->transStart();
			$entityID = $this->Entity_Model->insert_app_posme($objEntity);
			
			$objNatural["companyID"]	= $objEntity["companyID"];
			$objNatural["branchID"] 	= $objEntity["branchID"];
			$objNatural["entityID"]		= $entityID;
			$objNatural["isActive"]		= true;
			$objNatural["firstName"]	= /*inicio get post*/ $this->request->getPost("txtFirstName");//--fin peticion get o post
			$objNatural["lastName"]		= /*inicio get post*/ $this->request->getPost("txtLastName");//--fin peticion get o post
			$objNatural["address"]		= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post
			$result 					= $this->Natural_Model->insert_app_posme($objNatural);
			
			$objEmployee["companyID"]				= $objEntity["companyID"];
			$objEmployee["branchID"]				= $objEntity["branchID"];
			$objEmployee["entityID"]				= $entityID;
			$objEmployee["employeNumber"]			= $this->core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_employee",0);
			$objEmployee["numberIdentification"]	= /*inicio get post*/ $this->request->getPost('txtIdentification');//--fin peticion get o post
			$objEmployee["identificationTypeID"]	= /*inicio get post*/ $this->request->getPost('txtIdentificationTypeID');//--fin peticion get o post
			$objEmployee["typeEmployeeID"]			= /*inicio get post*/ $this->request->getPost('txtTypeEmployeeID');//--fin peticion get o post
			$objEmployee["categoryID"]				= /*inicio get post*/ $this->request->getPost('txtCategoryID');//--fin peticion get o post
			$objEmployee["clasificationID"]			= /*inicio get post*/ $this->request->getPost("txtClasificationID");//--fin peticion get o post
			$objEmployee["reference1"]				= /*inicio get post*/ $this->request->getPost("txtReference1");//--fin peticion get o post
			$objEmployee["reference2"]				= /*inicio get post*/ $this->request->getPost("txtReference2");//--fin peticion get o post
			$objEmployee["socialSecurityNumber"]	= /*inicio get post*/ $this->request->getPost("txtSocialSecurityNumber");//--fin peticion get o post
			$objEmployee["hourCost"]				= /*inicio get post*/ helper_StringToNumber($this->request->getPost('txtHourCost'));//--fin peticion get o post
			$objEmployee["countryID"]				= /*inicio get post*/ $this->request->getPost('txtCountryID');//--fin peticion get o post
			$objEmployee["stateID"]					= /*inicio get post*/ $this->request->getPost('txtStateID');//--fin peticion get o post
			$objEmployee["cityID"]					= /*inicio get post*/ $this->request->getPost("txtCityID");//--fin peticion get o post
			$objEmployee["address"]					= /*inicio get post*/ $this->request->getPost("txtAddress");//--fin peticion get o post			
			$objEmployee["statusID"]				= /*inicio get post*/ $this->request->getPost('txtStatusID');//--fin peticion get o post
			$objEmployee["departamentID"]			= /*inicio get post*/ $this->request->getPost('txtDepartamentID');//--fin peticion get o post
			$objEmployee["areaID"]					= /*inicio get post*/ $this->request->getPost('txtAreaID');//--fin peticion get o post
			$objEmployee["parentEmployeeID"]		= /*inicio get post*/ $this->request->getPost("txtParentEmployeeID");//--fin peticion get o post
			$objEmployee["startOn"]					= /*inicio get post*/ $this->request->getPost("txtStartOn");//--fin peticion get o post
			$objEmployee["endOn"]					= /*inicio get post*/ $this->request->getPost("txtEndOn");//--fin peticion get o post
			$objEmployee["vacationBalanceDay"]		= /*inicio get post*/ $this->request->getPost("txtVacationBalanceDay");//--fin peticion get o post			
			$objEmployee["isActive"]				= true;
			$objEmployee							= array_merge($objEmployee,$this->getScheduleFromPost());
			$objEmployee							= array_merge($objEmployee,$this->getScheduleModeFromPost(true));
			$objEmployee							= array_merge($objEmployee,$this->getBiometricFromPost(true));
			$this->core_web_auditoria->setAuditCreated($objEmployee,$dataSession,$this->request);
			$result 							= $this->Employee_Model->insert_app_posme($objEmployee);
			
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
			
			
			//Crear la Carpeta para almacenar los Archivos del Cliente
			mkdir(PATH_FILE_OF_APP."/company_".$companyID."/component_".$objComponent->componentID."/component_item_".$entityID, 0700,true);
			
			if($db->transStatus() !== false){
				$db->transCommit();						
				$this->core_web_notification->set_message(false,SUCCESS);
				$this->response->redirect(base_url()."/".'app_rrhh_employee/edit/companyID/'.$companyID."/branchID/".$objEntity["branchID"]."/entityID/".$entityID);
			}
			else{
				$db->transRollback();						
				$this->core_web_notification->set_message(true,$this->db->_error_message());
				$this->response->redirect(base_url()."/".'app_rrhh_employee/add');	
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
			
			//OBTENER EL EMPLEADO
			$objEmployee 		= $this->Employee_Model->get_rowByPK($companyID,$branchID,$entityID);	
			
			if ($entityID == APP_EMPLOYEE)
			{
				throw new \Exception("No es posible eliminar el colaborador, edite el nombre");
			}
			
			
			//PERMISO SOBRE EL REGISTRO
			if ($resultPermission 	== PERMISSION_ME && ($objEmployee->createdBy != $dataSession["user"]->userID))
			throw new \Exception(NOT_DELETE);
			
			
			//PERMISO PUEDE ELIMINAR EL REGISTRO SEGUN EL WORKFLOW
			if(!$this->core_web_workflow->validateWorkflowStage("tb_employee","statusID",$objEmployee->statusID,COMMAND_ELIMINABLE,$dataSession["user"]->companyID,$dataSession["user"]->branchID,$dataSession["role"]->roleID))
			throw new \Exception(NOT_WORKFLOW_DELETE);
			
			//Eliminar el Registro
			$this->Employee_Model->delete_app_posme($companyID,$branchID,$entityID);
					
			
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
	
	function save($mode=""){
			$mode = helper_SegmentsByIndex($this->uri->getSegments(),1,$mode);	
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//Validar Formulario						
			$this->validation->setRule("txtCountryID","Pais","required");
			$this->validation->setRule("txtStateID","Departamento","required");
			$this->validation->setRule("txtCityID","Municipio","required");
			$this->validation->setRule("txtIdentification","Identificacion","required");
				
				
			//Validar Formulario
			if(!$this->validation->withRequest($this->request)->run()){
				$stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
				$this->core_web_notification->set_message(true,$stringValidation);
				$this->response->redirect(base_url()."/".'app_rrhh_employee/add');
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
				$this->response->redirect(base_url()."/".'app_rrhh_employee/add');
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
			$companyID 							= $dataSession["user"]->companyID;
			$branchID 							= $dataSession["user"]->branchID;
			$roleID 							= $dataSession["role"]->roleID;			
			$objComponent						= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			
			if(!$objComponent)
			throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			$dataView["componentEmployeeID"] 			= $objComponent->componentID;			
			$dataView["objListWorkflowStage"]			= $this->core_web_workflow->getWorkflowInitStage("tb_employee","statusID",$companyID,$branchID,$roleID);
			$dataView["objListIdentificationType"]		= $this->core_web_catalog->getCatalogAllItem("tb_employee","identificationTypeID",$companyID);			
			$dataView["objListCountry"]					= $this->core_web_catalog->getCatalogAllItem("tb_employee","countryID",$companyID);						
			$dataView["objListDepartamentID"]			= $this->core_web_catalog->getCatalogAllItem("tb_employee","departamentID",$companyID);					
			$dataView["objListAreaID"]					= $this->core_web_catalog->getCatalogAllItem("tb_employee","areaID",$companyID);			
			$dataView["objListClasificationID"]			= $this->core_web_catalog->getCatalogAllItem("tb_employee","clasificationID",$companyID);			
			$dataView["objListCategoryID"]				= $this->core_web_catalog->getCatalogAllItem("tb_employee","categoryID",$companyID);
			$dataView["objListTypeEmployeeID"]			= $this->core_web_catalog->getCatalogAllItem("tb_employee","typeEmployeeID",$companyID);
			$dataView["useMobile"]						= $dataSession["user"]->useMobile;
			$dataView["objListCompanyPageSetting"]		= $this->Company_Page_Setting_Model->get_rowByKeyAndController($dataSession["company"]->type,"app_rrhh_employee");
			$dataView["company"]						= $dataSession["company"];
			date_default_timezone_set(APP_TIMEZONE);
			$dataView["scheduleYear"]					= (int)date("Y");
			$dataView["urlDepartmentSchedule"]			= base_url()."/app_rrhh_horario/getDepartmentSchedule";
			$dataView["scheduleSource"]					= 1;
			//En el alta no hay resumen: el horario se asigna despues en app_rrhh_horario
			$dataView["scheduleSummary"]				= null;
			$dataView["urlScheduleScreen"]				= base_url()."/app_rrhh_horario/index";

			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_rrhh_employee/news_head',$dataView);//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_rrhh_employee/news_body',$dataView);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_rrhh_employee/news_script',$dataView);//--finview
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
			$objComponent		= $this->core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponent)
			throw new \Exception("00409 EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			$esMovil = $dataSession["user"]->useMobile == 1 || $this->request->getUserAgent()->isMobile();

			//Vista por defecto
			if($dataViewID == null){				
				$targetComponentID			= 0;	
				$parameter["{companyID}"]	= $this->session->get('user')->companyID;
				$dataViewData				= $this->core_web_view->getViewDefault($this->session->get('user'),$objComponent->componentID,CALLERID_LIST,$targetComponentID,$resultPermission,$parameter);			
				$dataViewRender				= $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData,'ListView',"fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData,'ListView',"fnTableSelectedRow");
			}
			//Otra vista
			else{									
				$parameter["{companyID}"]	= $this->session->get('user')->companyID;
				$dataViewData				= $this->core_web_view->getViewBy_DataViewID($this->session->get('user'),$objComponent->componentID,$dataViewID,CALLERID_LIST,$resultPermission,$parameter); 			
				$dataViewRender				= $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData,'ListView',"fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData,'ListView',"fnTableSelectedRow");
			} 
			 
			//Renderizar Resultado
			$dataView["company"]			= $dataSession["company"];
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_rrhh_employee/list_head',$dataView);//--finview
			$dataSession["footer"]			= /*--inicio view*/ view('app_rrhh_employee/list_footer',$dataView);//--finview
			$dataSession["body"]			= $dataViewRender; 
			$dataSession["script"]			= /*--inicio view*/ view('app_rrhh_employee/list_script',$dataView);//--finview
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
			$dataSession["head"]		= /*--inicio view*/ view('app_rrhh_employee/popup_addemail_head');//--finview
			$dataSession["body"]		= /*--inicio view*/ view('app_rrhh_employee/popup_addemail_body');//--finview
			$dataSession["script"]		= /*--inicio view*/ view('app_rrhh_employee/popup_addemail_script');//--finview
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
			$dataSession["head"]		= /*--inicio view*/ view('app_rrhh_employee/popup_addphone_head');//--finview
			$dataSession["body"]		= /*--inicio view*/ view('app_rrhh_employee/popup_addphone_body',$data);//--finview
			$dataSession["script"]		= /*--inicio view*/ view('app_rrhh_employee/popup_addphone_script');//--finview
			return view("core_masterpage/default_popup",$dataSession);//--finview-r
	}
	
}
?>