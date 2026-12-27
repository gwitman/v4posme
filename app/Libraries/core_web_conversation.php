<?php
//posme:2023-02-27
namespace App\Libraries;

use App\Models\Core\Bd_Model;
use App\Models\Core\Branch_Model;
use App\Models\Core\Catalog_Item_convertion_Model;
use App\Models\Core\Catalog_Item_Model;
use App\Models\Core\Catalog_Model;
use App\Models\Core\Company_Component_flavor_Model;
use App\Models\Core\Company_Component_Model;
use App\Models\Core\Company_Data_View_Model;
use App\Models\Core\Company_Default_Data_View_Model;
use App\Models\Core\Company_Model;
use App\Models\Core\Company_Parameter_Model;
use App\Models\Core\Company_Subelement_audit_Model;
use App\Models\Core\Component_Audit_detail_Model;
use App\Models\Core\Component_Audit_Model;
use App\Models\Core\Component_Autorization_Model;

use App\Models\Core\Component_Model;
use App\Models\Core\Counter_Model;
use App\Models\Core\Currency_Model;
use App\Models\Core\Data_View_Model;
use App\Models\Core\Element_Model;
use App\Models\Core\Exchangerate_Model;
use App\Models\Core\Log_Model;
use App\Models\Core\Membership_Model;
use App\Models\Core\Menu_Element_Model;
use App\Models\Core\Parameter_Model;
use App\Models\Core\Role_Autorization_Model;
use App\Models\Core\Role_Model;
use App\Models\Core\Sub_Element_Model;
use App\Models\Core\Transaction_Concept_Model;
use App\Models\Core\Transaction_Model;
use App\Models\Core\User_Model;
use App\Models\Core\User_Permission_Model;
use App\Models\Core\Workflow_Model;
use App\Models\Core\Workflow_Stage_Model;
use App\Models\Core\Workflow_Stage_Relation_Model;



use App\Models\Accounting_Balance_Model;
use App\Models\Account_Level_Model;
use App\Models\Account_Model;
use App\Models\Account_Type_Model;
use App\Models\Biblia_Model;
use App\Models\Center_Cost_Model;
use App\Models\Company_Component_Concept_Model;
use App\Models\Company_Currency_Model;
use App\Models\Company_Log_Model;
use App\Models\Component_Cycle_Model;
use App\Models\Component_Period_Model;
use App\Models\Credit_Line_Model;
use App\Models\Customer_Consultas_Sin_Riesgo_Model;
use App\Models\Customer_Credit_Amortization_Model;
use App\Models\Customer_Credit_Document_Endity_Related_Model;
use App\Models\Customer_Credit_Document_Model;
use App\Models\Customer_Credit_Line_Model;
use App\Models\Customer_Credit_Model;
use App\Models\Customer_Model;
use App\Models\Employee_Calendar_Pay_detail_Model;
use App\Models\Employee_Calendar_Pay_Model;
use App\Models\Employee_Model;
use App\Models\Entity_Account_Model;
use App\Models\Entity_Email_Model;
use App\Models\Entity_Model;
use App\Models\Entity_Phone_Model;
use App\Models\Error_Model;
use App\Models\Fixed_Assent_Model;
use App\Models\Itemcategory_Model;
use App\Models\Itemwarehouse_Model;
use App\Models\Item_Data_Sheet_Detail_Model;
use App\Models\Item_Data_Sheet_Model;
use App\Models\Item_Model;
use App\Models\Item_Warehouse_Expired_Model;
use App\Models\Journal_Entry_Detail_Model;
use App\Models\Journal_Entry_Model;
use App\Models\Legal_Model;
use App\Models\List_Price_Model;
use App\Models\Natural_Model;
use App\Models\Notification_Model;
use App\Models\Price_Model;
use App\Models\Provideritem_Model;
use App\Models\Provider_Model;
use App\Models\Relationship_Model;
use App\Models\Remember_Model;
use App\Models\Tag_Model;
use App\Models\Transaction_Causal_Model;

use App\Models\Transaction_Master_Concept_Model;
use App\Models\Transaction_Master_Detail_Credit_Model;
use App\Models\Transaction_Master_Detail_Model;
use App\Models\Transaction_Master_Info_Model;
use App\Models\Transaction_Master_Model;

use App\Models\Transaction_Profile_Detail_Model;
use App\Models\Userwarehouse_Model;
use App\Models\User_Tag_Model;
use App\Models\Warehouse_Model;
use App\Models\Customer_Conversation_Model;
use App\Models\Company_Component_Relation_Model;


class core_web_conversation{
   
   /**********************Variables Estaticas********************/
   /*************************************************************/
   /*************************************************************/
   /*************************************************************/
	private $CI; 
	
	
   /**********************Funciones******************************/
   /*************************************************************/
   /*************************************************************/
   /*************************************************************/
   public function __construct(){		
         
   }
   /**
    * Colaboradores a los que se asigna una conversacion segun la regla del tipo de empresa.
    * Nunca incluye al colaborador "Asistente IA" (WHATSAPP_AI_AGENT_EMPLOYEE_ENTITYID).
    * @return array ["employerList" => entityIDs, "typeAsigned" => texto]
    */
   function getAllEmployer(
	$companyID,
	$companyType,
	$phoneNumber,
	$message,
	$conversationIsNew
   )
   {
		$result 			= $this->getAllEmployer_ByCompanyType($companyID,$companyType,$phoneNumber,$message,$conversationIsNew);
		$entityIDEmployerAI = $this->getEntityIDEmployerAI($companyID);
		if($entityIDEmployerAI > 0 && !empty($result["employerList"]))
		{
			$result["employerList"] = array_values(array_filter($result["employerList"], function($entityID) use ($entityIDEmployerAI) {
				return (int)$entityID != $entityIDEmployerAI;
			}));
			if(count($result["employerList"]) == 0)
				$result["typeAsigned"] = "ninguna";
		}
		return $result;
   }

   /**
    * entityID del colaborador "Asistente IA" (parametro WHATSAPP_AI_AGENT_EMPLOYEE_ENTITYID); 0 si no existe.
    * @param int $companyID
    * @return int
    */
   function getEntityIDEmployerAI($companyID)
   {
		try
		{
			$core_web_parameter = new core_web_parameter();
			$objParameter 		= $core_web_parameter->getParameter("WHATSAPP_AI_AGENT_EMPLOYEE_ENTITYID",$companyID);
			return $objParameter ? (int)$objParameter->value : 0;
		}
		catch(\Throwable $ex)
		{
			return 0;
		}
   }

   /**
    * Nombre con el que firma el agente de IA en WhatsApp: el del colaborador del parametro
    * WHATSAPP_AI_AGENT_EMPLOYEE_ENTITYID (firstName, si esta vacio lastName); si no existe, "Asistente IA".
    * @param int $companyID
    * @return string
    */
   function getSignatureNameEmployerAI($companyID)
   {
		$entityID = $this->getEntityIDEmployerAI($companyID);
		if($entityID <= 0)
			return "Asistente IA";

		$Natural_Model 	= new Natural_Model();
		$objNatural 	= $Natural_Model->get_rowByEntityID($companyID,$entityID);
		$nombre 		= $objNatural ? trim((string)$objNatural->firstName) : "";
		if($nombre == "" && $objNatural)
			$nombre 	= trim((string)$objNatural->lastName);

		return $nombre != "" ? $nombre : "Asistente IA";
   }

   function getAllEmployer_ByCompanyType(
	$companyID,
	$companyType,
	$phoneNumber,
	$message,
	$conversationIsNew
   )
   {

	   	$result 				= [];
		$result["employerList"] = [];
		$result["typeAsigned"] 	= "";		
		if(
			$companyType == "comercialLuciana"
		)
		{
			//Esquema de asignacion con balance de carga
			//Se asigna la conversacion al colaborador que:
			//01) Tenga permiso para atender whatsapp (get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM)
			//02) Tenga la menor cantidad de conversaciones activas (abiertas) asignadas
			//Se usa la tabla tb_customer_conversation para contar la carga de cada colaborador
			
			$arrayListEmployer  	= array();
			$arrayListEmployerName	= array();
			
			//Si la conversacion NO es NUEVA regresar la lista vacia
			if($conversationIsNew == false)
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
				return $result;
			}
			
			//Obtener la lista de colaboradores de la empresa
			$objEmployee_Model 				= new Employee_Model();
			$Customer_Conversation_Model 	= new Customer_Conversation_Model();
			$objListEmployer 				= $objEmployee_Model->get_rowByCompanyID($companyID);
			if(!$objListEmployer)
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
				return $result;
			}
			
			//Recorrer los colaboradores y filtrar los que tienen permiso de atender whatsapp
			//Para cada uno, obtener la cantidad de conversaciones activas (carga de trabajo)
			$arrayEmployerWithLoad = array();
			foreach($objListEmployer as $objEmployer)
			{
				//Validar si tiene permiso para atender whatsapp
				$validatePermiso = $objEmployee_Model->get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM($objEmployer->entityID);
				if($validatePermiso)
				{
					//Obtener la cantidad de conversaciones activas asignadas a este colaborador
					$objCount 			= $Customer_Conversation_Model->get_countActiveConversationsByEntityIDEmployer($objEmployer->entityID);
					$totalConversations = ($objCount) ? (int)$objCount->totalConversations : 0;
					
					$arrayEmployerWithLoad[] = array(
						"entityID" 				=> $objEmployer->entityID,
						"firstName" 			=> $objEmployer->firstName,
						"totalConversations" 	=> $totalConversations
					);
				}
			}
			
			//Ordenar por menor carga de trabajo (menor cantidad de conversaciones primero)
			if(count($arrayEmployerWithLoad) > 0)
			{
				usort($arrayEmployerWithLoad, function($a, $b) {
					return $a["totalConversations"] - $b["totalConversations"];
				});
				
				//Asignar al colaborador con menos carga (el primero despues de ordenar)
				$employerMenosCarga 		= $arrayEmployerWithLoad[0];
				$arrayListEmployer[] 		= $employerMenosCarga["entityID"];
				$arrayListEmployerName[] 	= $employerMenosCarga["firstName"];
				$result["typeAsigned"] 		= "balanceCarga";
				
				log_message("error","[comercialLuciana] Balance de carga - colaborador asignado: ".$employerMenosCarga["firstName"]." (entityID:".$employerMenosCarga["entityID"].") con ".$employerMenosCarga["totalConversations"]." conversaciones activas");
			}
			
			if(count($arrayListEmployer) > 0)
			{
				$result["employerList"] = $arrayListEmployer;
			}
			else
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
			}
			return $result;
		}
	    else if(
			$companyType == "luciaralstate" 
		)
		{
			//Se asignas a colaboradores, la conversacion con los siguientes criterios
			//00) Si el colaborador tiene permiso para ver las notificaciones 

			//01) Si el inicio de la conversacion tieen una palabra clave, 
			
			//02) se asigna al colabofador que tenga esa palabra clave
			//Si no hay ningun colaborador que cumpla la palbra clave se asigna la conversacion a los colaboradores que sean del area de CONVERSATION_DEPARTAMENT_EMPLOYER_ASIGNED_NEW_CONVERSATION y tenga permiso para acceder a conversaciones
			
			$Parameter_Model 			= new Parameter_Model();
			$Company_Parameter_Model 	= new Company_Parameter_Model();	
		
			//Asigna los colaboradores en base a un stringa dentro del primer mensaje
			/***********************/
			/***********************/
		
			//Si la conversacion NO es NUEVA regresar la lista vacia			
			$arrayListEmployer  	= array();
			$arrayListEmployerName	= array();
			if($conversationIsNew == false)
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
				return $result;
			}
			
			//Obtener la lista de colaboradores
			$core_web_permission 	= new core_web_permission();
			$objEmployee_Model 		= new Employee_Model();
			$objListEmployer 		= $objEmployee_Model->get_rowByCompanyID($companyID);
			if(!$objListEmployer)
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
				return $result;
			}
			
			//Recorrer los colaboradores
			foreach($objListEmployer as $objEmployer)
			{	
				$reference1_CodeReference = "-".$objEmployer->reference1;
				log_message("error","mensaje:".$message);
				log_message("error","cod referencia:".$reference1_CodeReference);
				
				if($reference1_CodeReference != "-")
				{
					//Validar si el mensaje  que ingreso: contiene en su string el codigo de referencia				
					if (str_contains(strtolower(trim($message)), strtolower(trim($reference1_CodeReference)))) 
					{	
						//Validar si esa persona tiene permiso, para ver 
						//Conversaciones					
						$validatePermiso 	 = $objEmployee_Model->get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM($objEmployer->entityID);
						if($validatePermiso)
						{
							$arrayListEmployerName[] 	= $objEmployer->firstName;
							$arrayListEmployer[] 		= $objEmployer->entityID;
							$result["typeAsigned"] 		= "onlyEmployer";
						}
					}
				}
			}
			
			//Asignar 
			if(count($arrayListEmployer) == 0)
			{
				$objParameterDepartamentEmployerValue 	= $Parameter_Model->get_rowByName("CONVERSATION_DEPARTAMENT_EMPLOYER_ASIGNED_NEW_CONVERSATION");
				$objParameterDepartamentEmployerId		= $objParameterDepartamentEmployerValue->parameterID;
				$objParameterDepartamentEmployerValue	= $Company_Parameter_Model->get_rowByParameterID_CompanyID($companyID,$objParameterDepartamentEmployerId);
				$objParameterDepartamentEmployerValue	= $objParameterDepartamentEmployerValue->value;
		
				log_message("error","asignar a los coordinadores: ");
				$objEmployerRoleList 	= $objEmployee_Model->get_rowByAreaNameID($objParameterDepartamentEmployerValue);
				if($objEmployerRoleList)
				{
					if(count($objEmployerRoleList) > 0 )
					{
						foreach($objEmployerRoleList as $objEmployer)
						{
							$validatePermiso 	 = $objEmployee_Model->get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM($objEmployer->entityID);
							if($validatePermiso)
							{
								$arrayListEmployerName[] 	= $objEmployer->firstName;
								$arrayListEmployer[] 		= $objEmployer->entityID;
								$result["typeAsigned"] 		= "onlyCoordinador";
							}
						}
					}
				}
			}
			
			
			log_message("error","[getAllEmployer] Colaboradores a asignar: " . (count($arrayListEmployerName) > 0 ? implode(", ", $arrayListEmployerName) : "ninguno"));
			
			if(count($arrayListEmployer) > 0)
			{
				$result["employerList"] = $arrayListEmployer;			
			}
			else
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
			}
			return $result;
				
		}		
		else if(
			$companyType == "compu_matt" || 
			$companyType == "tradeHub"  
		)
		{
			/*asignar las conversaciones a los colaboradores que tenga un departamento en especifico CONVERSATION_DEPARTAMENT_EMPLOYER_ASIGNED_NEW_CONVERSATION*/
			/***********************/
			/***********************/
			
			//Si la conversacion NO es NUEVA regresar la lista vacia			
			$arrayListEmployer  	= array();
			$arrayListEmployerName	= array();
			if($conversationIsNew == false)
			{	
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
				return $result;
			}
			//Obtener la lista de colaboradores			
			$core_web_permission 		= new core_web_permission();
			$objEmployee_Model 			= new Employee_Model();
			$Parameter_Model 			= new Parameter_Model();
			$Company_Parameter_Model 	= new Company_Parameter_Model();
			
			
			$objParameterDepartamentEmployerValue 	= $Parameter_Model->get_rowByName("CONVERSATION_DEPARTAMENT_EMPLOYER_ASIGNED_NEW_CONVERSATION");
			$objParameterDepartamentEmployerId		= $objParameterDepartamentEmployerValue->parameterID;
			$objParameterDepartamentEmployerValue	= $Company_Parameter_Model->get_rowByParameterID_CompanyID($companyID,$objParameterDepartamentEmployerId);
			$objParameterDepartamentEmployerValue	= $objParameterDepartamentEmployerValue->value;
		
			
			$objListEmployer 		= $objEmployee_Model->get_rowByBranchIDAndType($companyID,APP_BRANCH,$objParameterDepartamentEmployerValue);
			if(!$objListEmployer)
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
				return $result;
				
			}
			
			
			//Recorrer los colaboradores
			foreach($objListEmployer as $objEmployer)
			{	
				//Validar si esa persona tiene permiso, para ver 
				//Conversaciones					
				$validatePermiso 	 = $objEmployee_Model->get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM($objEmployer->entityID);
				if($validatePermiso)
				{
					$arrayListEmployerName[] 	= $objEmployer->firstName;
					$arrayListEmployer[] 		= $objEmployer->entityID;
					$result["typeAsigned"] 		= "onlyEmployer";
					
				}
			}
			
			log_message("error","[getAllEmployer] Colaboradores a asignar: " . (count($arrayListEmployerName) > 0 ? implode(", ", $arrayListEmployerName) : "ninguno"));
			
			if(count($arrayListEmployer) > 0)
			{
				$result["employerList"] = $arrayListEmployer;			
			}
			else
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
			}
			return $result;
			
			
		}
		else 
		{
			/*asignar las conversaciones a todos los colaboradores*/
			/*sin importar la carga , de tal modo que los colaboradores pueden ver todas la conversaciones a la ves */
			/*este esquema no tiene balance de carga*/
			/***********************/
			/***********************/
			$core_web_permission 	= new core_web_permission();
			$objEmployee_Model 		= new Employee_Model();
			$objListEmployer 		= $objEmployee_Model->get_rowByCompanyID($companyID);
			$arrayListEmployer  	= array();
			$arrayListEmployerName	= array();
			
			//Si la conversacion es antiguoa no enlazar colaboradores
			if($conversationIsNew == false)
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
				return $result;
			}
			
			if($objListEmployer)
			{
				foreach($objListEmployer as $employer)
				{
					$validatePermiso 	 = $objEmployee_Model->get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM($employer->entityID);
					if($validatePermiso)
					{
						$arrayListEmployer[] 		= $employer->entityID;
						$arrayListEmployerName[] 	= $employer->firstName;
						$result["typeAsigned"] 		= "onlyEmployer";
					}
					
				}
			}
			
			if(count($arrayListEmployer) > 0)
			{
				$result["employerList"] = $arrayListEmployer;			
			}
			else
			{
				$result["employerList"] = $arrayListEmployer;
				$result["typeAsigned"] 	= "ninguna";
			}
			return $result;
		}	
   }

	function createCustomer($dataSession,$customerPhoneNumber,$customerFirstName,$request)
	{
		try
		{
			$core_web_tools				= new core_web_tools();
			$core_web_currency			= new core_web_currency();
			$core_web_auditoria			= new core_web_auditoria();
			$core_web_workflow			= new core_web_workflow();
			$Customer_Model				= new Customer_Model();
			$Entity_Account_Model		= new Entity_Account_Model();
			$Customer_Credit_Model		= new Customer_Credit_Model();
			$Customer_Credit_Line_Model	= new Customer_Credit_Line_Model();
			$User_Model					= new User_Model();
			$Relationship_Model			= new Relationship_Model();
			
			//Ingresar al cliente
			$objComponentCustomer		= $core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponentCustomer)
				throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
			
			$objDataSet								= null;
			$companyID 								= $dataSession["user"]->companyID;
			$objEntity["companyID"] 				= $dataSession["user"]->companyID;
			$objEntity["branchID"]					= $dataSession["user"]->branchID;
			$branchID 								= $dataSession["user"]->branchID;
			$roleID 								= $dataSession["role"]->roleID;
			$core_web_auditoria->setAuditCreated($objEntity,$dataSession,$request);
			
			date_default_timezone_set(APP_TIMEZONE);
			$objCurrencyDolares						= $core_web_currency->getCurrencyExternal($companyID);
			$dateOn 								= date("Y-m-d");
			$dateOn 								= date_format(date_create($dateOn),"Y-m-d");
			$exchangeRate 							= 0;
			$exchangeRateTotal 						= 0;
			$exchangeRateAmount 					= 0;
			$db=db_connect();
			$db->transStart();		
			
			$Entity_Model						= new Entity_Model();
			$Company_Parameter_Model			= new Company_Parameter_Model();
			$entityID 							= $Entity_Model->insert_app_posme($objEntity);
			$objDataSet["entityID"] 			= $entityID;
			$objDataSet["customerCreditLineID"]	= 0;
			$objListComanyParameter			 	= $Company_Parameter_Model->get_rowByCompanyID($companyID);

			$core_web_parameter			= new core_web_parameter();
			$Natural_Model				= new Natural_Model();
			$Legal_Model				= new Legal_Model();
			$objNatural["companyID"]	= $objEntity["companyID"];
			$objNatural["branchID"] 	= $objEntity["branchID"];
			$objNatural["entityID"]		= $entityID;
			$objNatural["isActive"]		= true;
			$objNatural["firstName"]	= $customerFirstName;
			$objNatural["lastName"]		= $customerFirstName;
			$objNatural["address"]		= "";
			$objNatural["statusID"]		= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_STATUS_CIVIL_ID_DEFAULT")->value;
			$objNatural["profesionID"]	= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_PROFESION_ID_DEFAULT")->value;
			$result 					= $Natural_Model->insert_app_posme($objNatural);

			$objLegal["companyID"]		= $objEntity["companyID"];
			$objLegal["branchID"]		= $objEntity["branchID"];
			$objLegal["entityID"]		= $entityID;
			$objLegal["isActive"]		= true;
			$objLegal["comercialName"]	= $customerFirstName;
			$objLegal["legalName"]		= $customerFirstName;
			$objLegal["address"]		= "";
			$result 					= $Legal_Model->insert_app_posme($objLegal);
			
			$paisDefault 				= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_PAIS_DEFAULT")->value;
			$departamentoDefault 		= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_DEPARTAMENTO_DEFAULT")->value;
			$municipioDefault 			= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_MUNICIPIO_DEFAULT")->value;
			$plazoDefault 				= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_PLAZO_DEFAULT")->value;
			$typeAmortizationDefault 	= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_TYPE_AMORTIZATION")->value;
			$frecuencyDefault 			= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_FRECUENCIA_PAY_DEFAULT")->value;
			$creditLineDefault 			= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_CREDIT_LINE_DEFAULT")->value;
			$validarCedula 				= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_VALIDAR_CEDULA_REPETIDA")->value;
			$interesDefault				= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_INTERES_DEFAULT")->value;
			$dayExcludedDefault 		= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_DAY_EXCLUDED_IN_CREDIT")->value;

			$paisID 					= $paisDefault;
			$departamentoId				= $departamentoDefault;
			$municipioId				= $municipioDefault;
			$core_web_counter			= new core_web_counter();
			$objCustomer["companyID"]			= $objEntity["companyID"];
			$objCustomer["branchID"]			= $objEntity["branchID"];
			$objCustomer["entityID"]			= $entityID;
			$objCustomer["customerNumber"]		= $core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_customer",0);
			$objDataSet["customerNumber"] 		= $objCustomer["customerNumber"];
			$objCustomer["identificationType"]	= $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_IDENTIFICATION_TYPE_DEFAULT")->value;
			$objCustomer["identification"]		= $customerPhoneNumber;

			//validar que se permita la omision de la cedula
			if(strcmp($validarCedula,"true") == 0)
			{
				//Validar que ya existe el cliente
				$Customer_Model					= new Customer_Model();
				$objCustomerOld					= $Customer_Model->get_rowByIdentification($companyID,$objCustomer["identification"]);
				if($objCustomerOld)
				{
					throw new \Exception("Error identificacion del cliente ya existe.");
				}
			}
			
			$objCustomer["countryID"]			= $paisID;
			$objCustomer["stateID"]				= $departamentoId;
			$objCustomer["cityID"]				= $municipioId;
			$objCustomer["location"]			= "";
			$objCustomer["address"]				= "";
			$objCustomer["currencyID"]			= $core_web_parameter->getParameterFiltered($objListComanyParameter,"INVENTORY_CURRENCY_ID_DEFAULT")->value;
			$objCustomer["clasificationID"]		= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CLASIFICATION_ID_DEFAULT")->value;
			$objCustomer["categoryID"]			= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CATEGORY_ID_DEFAULT")->value;
			$objCustomer["subCategoryID"]		= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_SUBCATEGORY_ID_DEFAULT_POSMECONNECT")->value;
			$objCustomer["customerTypeID"]		= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_TYPE_ID_DEFAULT")->value;
			$objCustomer["birthDate"]			= date("Y-m-d");
			$objCustomer["dateContract"]		= date("Y-m-d");
			$objCustomer["statusID"]			= $core_web_workflow->getWorkflowInitStage("tb_customer","statusID",$companyID,$branchID,$roleID)[0]->workflowStageID;; //lo mismo statusid de producto solo cambiar nombre de la tabla
			$objCustomer["typePay"]				= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_TYPE_PAY_ID_DEFAULT")->value;
			$objCustomer["payConditionID"]		= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_PAY_CONDITION_ID_DEFAULT")->value;
			$objCustomer["sexoID"]				= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_CUSTOMER_SEX_ID_DEFAULT")->value;
			$objCustomer["reference1"]			= "";
			$objCustomer["reference2"]			= "";
			$objCustomer["reference3"]			= "";
			$objCustomer["reference4"]			= "";
			$objCustomer["reference5"]			= "";
			$objCustomer["balancePoint"]		= 0;
			$objCustomer["phoneNumber"]			= $customerPhoneNumber;
			$objCustomer["typeFirm"]			= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_TYPE_FIRM_ID_DEFAULT")->value;
			$objCustomer["budget"]				= 0;
			$objCustomer["isActive"]			= true;
			$objCustomer["entityContactID"]		= 0;
			$objCustomer["formContactID"]		= $core_web_parameter->getParameterFiltered($objListComanyParameter,"CXC_FORM_CONTACT_ID_DEFAULT")->value;
			$objCustomer["allowWhatsappPromotions"]		= 1;
			$objCustomer["allowWhatsappCollection"]		= 0;
			
			$core_web_auditoria->setAuditCreated($objCustomer,$dataSession,$request);
			$result 							= $Customer_Model->insert_app_posme($objCustomer);
			
			//Ingresar registro en el lector biometrico
			$validateBiometric = $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_USE_BIOMETRIC");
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
				$resultUser 							= $Biometric_User_Model->delete_app_posme($dataUser["id"]);
				$resultUser 							= $Biometric_User_Model->insert_app_posme($dataUser);
			}

			//Ingresar Cuenta
			$objEntityAccount["companyID"]			= $objEntity["companyID"];
			$objEntityAccount["componentID"]		= $objComponentCustomer->componentID;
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
			$core_web_auditoria->setAuditCreated($objEntityAccount,$dataSession,$request);
			$Entity_Account_Model->insert_app_posme($objEntityAccount);

			
			//Ingresar Customer Credit
			$objCustomerCredit["companyID"] 		= $objEntity["companyID"];
			$objCustomerCredit["branchID"] 			= $objEntity["branchID"];
			$objCustomerCredit["entityID"] 			= $entityID;
			$objCustomerCredit["limitCreditDol"] 	= 900000;
			$objCustomerCredit["balanceDol"] 		= $objCustomerCredit["limitCreditDol"];
			$objCustomerCredit["incomeDol"] 		= 5000;
			$Customer_Credit_Model->insert_app_posme($objCustomerCredit);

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
				$arrayListCreditCurrencyID[0]		= $core_web_currency->getCurrencyDefault($companyID)->currencyID;
				$arrayListCreditLimit[0]			= 300000;
				$arrayListCreditInterestYear[0]		= $interesDefault;
				$arrayListCreditInterestPay[0]		= 0;
				$arrayListCreditTotalPay[0]			= 0;
				$arrayListCreditTotalDefeated[0]	= 0;
				$arrayListCreditPeriodPay[0]		= $frecuencyDefault;
				$arrayListCreditTerm[0]				= $plazoDefault;
				$arrayListCreditNote[0]				= "-";
				$arrayListTypeAmortization[0]		= $typeAmortizationDefault;
				$arrayListDayExcluded[0]			= $dayExcludedDefault;				
				$arrayListCreditStatusID[0]			= $core_web_workflow->getWorkflowInitStage("tb_customer_credit_line","statusID",$companyID,$branchID,$roleID)[0]->workflowStageID;

			}
			
			

			if(!empty($arrayListCustomerCreditLineID))
			{
				foreach($arrayListCustomerCreditLineID as $key => $value)
				{
					$objCustomerCreditLine["companyID"]		= $objEntity["companyID"];
					$objCustomerCreditLine["branchID"]		= $objEntity["branchID"];
					$objCustomerCreditLine["entityID"]		= $entityID;
					$objCustomerCreditLine["creditLineID"]	= $arrayListCreditLineID[$key];
					$objCustomerCreditLine["accountNumber"]	= $core_web_counter->goNextNumber($dataSession["user"]->companyID,$dataSession["user"]->branchID,"tb_customer_credit_line",0);
					$objCustomerCreditLine["currencyID"]	= $arrayListCreditCurrencyID[$key];
					$objCustomerCreditLine["limitCredit"]	= helper_StringToNumber($arrayListCreditLimit[$key]);
					$objCustomerCreditLine["balance"]		= helper_StringToNumber($arrayListCreditLimit[$key]);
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
					$exchangeRate 								= $objCustomerCreditLine["currencyID"] == $objCurrencyDolares->currencyID ? 1 : $core_web_currency->getCordobasPorDolar($companyID,$dateOn);
					$exchangeRateAmount							= $objCustomerCreditLine["limitCredit"];
					$customerCreditLineID 						= $Customer_Credit_Line_Model->insert_app_posme($objCustomerCreditLine);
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
			if($exchangeRateTotal > $objCustomerCredit["limitCreditDol"])
				throw new \Exception("LINEAS DE CREDITOS MAL CONFIGURADAS LÍMITE EXCEDIDO");
			
			
			//Asociar el cliente al colaborador
			$objUserAdmin					=  $User_Model->get_rowByRoleAdmin($dataSession["user"]->companyID);			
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
					$Relationship_Model->insert_app_posme($dataRelationShip);					
				}
			}
			
			
			//Crear la Carpeta para almacenar los Archivos del Cliente
			$pathfile = PATH_FILE_OF_APP."/company_".$companyID."/component_".$objComponentCustomer->componentID."/component_item_".$entityID;

			if (!file_exists($pathfile))
			{
				mkdir($pathfile, 0700,true);
			}


			
			if($db->transStatus() !== false)
			{
				log_message('error', 'Webhook RAW JSON: Success');
				$db->transCommit();
			}
			else{
				log_message('error', 'Webhook RAW JSON: Error');
				$db->transRollback();
				return [
					'success' => false,
					'message' => "no fue posible crear al cliente",   		// mensaje del error
					'line'    => "0",      	// línea donde ocurrió
					'file'    => ""       	// archivo (opcional pero útil)
				];
				
			}
			
			return $entityID;

		}
		catch(\Exception $ex)
		{
			$objException = [
				'success' => false,
				'message' => $ex->getMessage(),   // mensaje del error
				'line'    => $ex->getLine(),      // línea donde ocurrió
				'file'    => $ex->getFile()       // archivo (opcional pero útil)
			];
			log_message("error",print_r($objException,true));
		}
	}
	
	function createConversation($dataSession,$entityIDCustomer)
	{
		//Ingresar al cliente
		try
		{
			$companyID					= $dataSession["user"]->companyID;
			$branchID					= $dataSession["user"]->branchID;
			$roleID						= $dataSession["role"]->roleID;
			$core_web_tools				= new core_web_tools();
			$core_web_workflow			= new core_web_workflow();			
			$Customer_Conversation_Model= new Customer_Conversation_Model();
			
			$conversationIsNew			= true;
			$objComponentCustomer		= $core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if(!$objComponentCustomer)
				throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
			
			
			$objWorkflowStageInit							= $core_web_workflow->getWorkflowInitStage("tb_customer_conversation","statusID",$companyID,$branchID,$roleID);			
			if(!$objWorkflowStageInit)
				throw new \Exception("EL COMPONENTE 'Rol sin acceso al estado inicial de la conversacion' ...");
			
			
			
			$objCustomerConversation 						= array();			
			$objCustomerConversation["entityIDSource"] 		= $entityIDCustomer;
			$objCustomerConversation["entityIDTarget"] 		= 0;
			$objCustomerConversation["componentIDSource"] 	= $objComponentCustomer->componentID;
			$objCustomerConversation["componentIDTarget"] 	= 0;
			$objCustomerConversation["createdOn"] 			= helper_getDateTime();
			$objCustomerConversation["statusID"] 			= $objWorkflowStageInit[0]->workflowStageID;
			
			$objCustomerConversation["messageCounter"] 		= 1;
			$objCustomerConversation["messageReceiptOn"] 	= helper_getDateTime();
			$objCustomerConversation["messageSendOn"] 		= NULL;
			$objCustomerConversation["messgeConterNotRead"] = 1;
			$objCustomerConversation["reference1"] 			= "";
			$objCustomerConversation["reference2"] 			= "";
			$objCustomerConversation["reference3"] 			= "";
			$objCustomerConversation["isActive"] 			= 1;
			
			$conversationID			= $Customer_Conversation_Model->insert_app_posme($objCustomerConversation);
			return $conversationID;
		}
		catch(\Exception $ex)
		{
			$objException = [
				'success' => false,
				'message' => $ex->getMessage(),   // mensaje del error
				'line'    => $ex->getLine(),      // línea donde ocurrió
				'file'    => $ex->getFile()       // archivo (opcional pero útil)
			];
			log_message("error",print_r($objException,true));
			return 0;
		}
	}

	function createEmployerInConversation($dataSession,$conversationID,$objListEntityIDEmployer,$conversationIsNew)
	{
		//Afiliar la conversacion a un agente	
		try
		{
			$core_web_tools							= new core_web_tools();
			$Company_Component_Relation_Model		= new Company_Component_Relation_Model();	
			$objComponentCustomerConversation		= $core_web_tools->getComponentIDBy_ComponentName("tb_customer_conversation");
			if(!$objComponentCustomerConversation)
				throw new \Exception("EL COMPONENTE 'tb_customer_conversation' NO EXISTE...");
			
			$objComponentEmployee		= $core_web_tools->getComponentIDBy_ComponentName("tb_employee");
			if(!$objComponentEmployee)
				throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");
			
			
			//Si la conversacion es nueva
			if($conversationIsNew == true)
			{
				log_message("error","conversacion es nueva");
				$Company_Component_Relation_Model->delete_app_posme_byComponentIDSource_AndComponentItemSourceID(
					$objComponentCustomerConversation->componentID,
					$conversationID
				);
			}
			
			if($objListEntityIDEmployer)
			{
				if(count($objListEntityIDEmployer)> 0)
				{
					foreach($objListEntityIDEmployer as $entityIDEmployer)
					{
						$objRelation = $Company_Component_Relation_Model->get_ConversationEmployerBy_entityIDEmployerAnd_ConversationID(
							$entityIDEmployer,
							$conversationID
						);
						if(!$objRelation)
						{
							$objCCRelation							= array();
							$objCCRelation["componentIDSource"] 	= $objComponentCustomerConversation->componentID;
							$objCCRelation["componentIDTarget"] 	= $objComponentEmployee->componentID;
							$objCCRelation["componentItemIDSource"] = $conversationID;
							$objCCRelation["componentItemIDTarget"] = $entityIDEmployer;
							$objCCRelation["isActive"] 				= 1;
							$objCCRelation["note"] 					= "source: conversaionID, target: entityIDEmployer:  colaboradores relacionados a las conversaciones";
							$companyComponentRelationID 			= $Company_Component_Relation_Model->insert_app_posme($objCCRelation);
						}
					}
				}
			}
			
			//Obtener los colaboradores de la conversacion
			$objListEmployerInConversation = $Company_Component_Relation_Model->get_ConversationEmployerBy_ConversationID($conversationID);
			//Una sola linea: "Nombre (entityID=N)" separados por coma
			$employerInConversationText = [];
			foreach(($objListEmployerInConversation ?: []) as $rowEmployer)
				$employerInConversationText[] = $rowEmployer->firstName . " (entityID=" . $rowEmployer->entityID . ")";
			log_message("error","[createEmployerInConversation] Colaboradores de la conversacion " . $conversationID . ": cantidad=" . count($employerInConversationText) . " -> " . (count($employerInConversationText) > 0 ? implode(", ", $employerInConversationText) : "ninguno"));
			
		}
		catch(\Exception $ex)
		{
			$objException = [
				'success' => false,
				'message' => $ex->getMessage(),   // mensaje del error
				'line'    => $ex->getLine(),      // línea donde ocurrió
				'file'    => $ex->getFile()       // archivo (opcional pero útil)
			];
			log_message("error","[createEmployerInConversation] EXCEPCION: ".$objException["message"]." (linea ".$objException["line"]." en ".basename($objException["file"]).")");
		}

	}

	function categorizeCustomer($dataSession,$companyType,$conversationID,$entityIDCustomer,$mensaje,$objListEntityIDEmployer,$conversationIsNew,$typeAsigned)
	{
		//Afiliar la conversacion a un agente	
		try
		{
			if($companyType == "luciaralstate")
			{
				//Si la conversacion es vieja
				log_message("error","categorizeCustomer validar si la conversaciones es nueva");
				if($conversationIsNew == false)
					return;
				
				
				//ninguna
				//onlyEmployer
				//onlyCoordinador
				if($typeAsigned == "onlyEmployer")
				{
					//actualizar el cliente
					$Customer_Model				= new Customer_Model();
					$Parameter_Model 			= new Parameter_Model();
					$Company_Parameter_Model 	= new Company_Parameter_Model();
					$companyID 					= $dataSession["user"]->companyID;
					$branchID 					= $dataSession["user"]->branchID;
					
					$objParameterDepartamentEmployerValue 	= $Parameter_Model->get_rowByName("CXC_SUBCATEGORY_ID_DEFAULT");
					$objParameterDepartamentEmployerId		= $objParameterDepartamentEmployerValue->parameterID;
					$objParameterDepartamentEmployerValue	= $Company_Parameter_Model->get_rowByParameterID_CompanyID($companyID,$objParameterDepartamentEmployerId);
					$objParameterDepartamentEmployerValue	= $objParameterDepartamentEmployerValue->value;
					
					log_message("error","categorizeCustomer actualizar la sub categoria ".$objParameterDepartamentEmployerValue);			
					$data 					= array();
					$data["subCategoryID"] 	= $objParameterDepartamentEmployerValue;
					$Customer_Model->update_app_posme($companyID,$branchID,$entityIDCustomer,$data);
				}
			}
			
		}
		catch(\Exception $ex)
		{
			$objException = [
				'success' => false,
				'message' => $ex->getMessage(),   // mensaje del error
				'line'    => $ex->getLine(),      // línea donde ocurrió
				'file'    => $ex->getFile()       // archivo (opcional pero útil)
			];
			log_message("error","[categorizeCustomer] EXCEPCION: ".$objException["message"]." (linea ".$objException["line"]." en ".basename($objException["file"]).")");
		}

	}


	/**
	 * Notifica por WhatsApp al colaborador que atiende la conversacion y, si se indica el cliente,
	 * deja registrado en la conversacion un mensaje de sistema con el nombre y telefono notificado.
	 * @param int    $companyID
	 * @param int    $branchID
	 * @param string $companyType      Tipo de empresa (define el proveedor de WhatsApp)
	 * @param int    $conversationID
	 * @param string $mensaje          Texto a enviar al colaborador
	 * @param int    $entityIDCustomer entityID del cliente de la conversacion (0 = no registrar mensaje de sistema)
	 * @return void
	 */
	function notificationEmployerInConversation($companyID,$branchID,$companyType,$conversationID,$mensaje,$entityIDCustomer = 0)
		{

			//Afiliar la conversacion a un agente	
			try
			{
				log_message("error","[notificationEmployerInConversation] INICIO - companyID: {$companyID}, branchID: {$branchID}, companyType: {$companyType}, conversationID: {$conversationID}");

				$core_web_whatsap						= new core_web_whatsap();
				$core_web_tools							= new core_web_tools();
				$Company_Component_Relation_Model		= new Company_Component_Relation_Model();
				$Entity_Phone_Model						= new Entity_Phone_Model();

				$objComponentCustomerConversation		= $core_web_tools->getComponentIDBy_ComponentName("tb_customer_conversation");
				if(!$objComponentCustomerConversation)
					throw new \Exception("EL COMPONENTE 'tb_customer_conversation' NO EXISTE...");

				log_message("error","[notificationEmployerInConversation] Componente tb_customer_conversation encontrado");

				$objComponentEmployee		= $core_web_tools->getComponentIDBy_ComponentName("tb_employee");
				if(!$objComponentEmployee)
					throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");

				log_message("error","[notificationEmployerInConversation] Componente tb_employee encontrado");

				if($companyType == "luciaralstate")
				{
					log_message("error","[notificationEmployerInConversation] Tipo de empresa: luciaralstate");

					/*se le manda mensaje a la ultima persona que abordo la conversacion */
					//Obtener la lista de colaboradores de la conversacion
					log_message("error","[notificationEmployerInConversation] Obtener colaboradores asignados a la conversacion ID: {$conversationID}");
					$objListEmployerConversation = $Company_Component_Relation_Model->get_ConversationEmployerBy_ConversationID($conversationID);
					if(!$objListEmployerConversation)
					{
						log_message("error","[notificationEmployerInConversation] No se encontraron colaboradores asignados a la conversacion. SALIENDO.");
						return;
					}

					log_message("error","[notificationEmployerInConversation] Colaboradores asignados a la conversacion: ".count($objListEmployerConversation));
					$this->logEmployerList("Asignado", $objListEmployerConversation);

					//De los colaboradores asignados y vigentes, el ultimo que respondio
					$objEmployerToNotify = $this->getEmployerToNotify($Company_Component_Relation_Model, $conversationID);
					if($objEmployerToNotify)
					{
						$this->sendNotificationToEmployer(
							$core_web_whatsap, $Entity_Phone_Model, $companyType, $companyID, $branchID,
							$objEmployerToNotify, $mensaje, "_SECUNDARY", $entityIDCustomer
						);
					}
				}
				else 
				{
					log_message("error","[notificationEmployerInConversation] Tipo de empresa generico: {$companyType}");

					/*se manda mensaje a la ultima persona que abordo la conversacion */				
					//Obtener la lista de colaboradores de la conversacion
					log_message("error","[notificationEmployerInConversation] Obtener colaboradores asignados a la conversacion ID: {$conversationID}");
					$objListEmployerConversation = $Company_Component_Relation_Model->get_ConversationEmployerBy_ConversationID($conversationID);
					if(!$objListEmployerConversation)
					{
						log_message("error","[notificationEmployerInConversation] No se encontraron colaboradores asignados a la conversacion. SALIENDO.");
						return;
					}

					log_message("error","[notificationEmployerInConversation] Colaboradores asignados a la conversacion: ".count($objListEmployerConversation));
					$this->logEmployerList("Asignado", $objListEmployerConversation);

					//De los colaboradores asignados y vigentes, el ultimo que respondio
					$instanciaName 			= "EvolutionApi";
					$objEmployerToNotify 	= $this->getEmployerToNotify($Company_Component_Relation_Model, $conversationID);
					if($objEmployerToNotify)
					{
						$this->sendNotificationToEmployer(
							$core_web_whatsap, $Entity_Phone_Model, $companyType, $companyID, $branchID,
							$objEmployerToNotify, $mensaje, $instanciaName, $entityIDCustomer
						);
					}
				}

				log_message("error","[notificationEmployerInConversation] FIN - Proceso completado correctamente");

			}
			catch(\Exception $ex)
			{
				$objException = [
					'success' => false,
					'message' => $ex->getMessage(),   // mensaje del error
					'line'    => $ex->getLine(),      // línea donde ocurrió
					'file'    => $ex->getFile()       // archivo (opcional pero útil)
				];
				log_message("error","[notificationEmployerInConversation] EXCEPCION: ".$objException["message"]." (linea ".$objException["line"]." en ".basename($objException["file"]).")");
			}

		}

	/**
	 * Elige a que colaborador notificar: de los asignados a la conversacion que siguen vigentes
	 * (relacion activa, no GERENCIA y con permiso "SE LE PERMITE ATENDER WHATSAPP" o rol admin,
	 * el mismo criterio con que la pantalla de conversacion muestra a los asignados), el que
	 * respondio de ultimo. Si ninguno ha respondido aun, se toma el primero asignado.
	 * Un colaborador que ya no esta vigente nunca se notifica aunque haya sido el ultimo en responder.
	 * @param object $Company_Component_Relation_Model Modelo de relaciones conversacion-colaborador
	 * @param int    $conversationID
	 * @return object|null Fila del colaborador (entityID, firstName, lastActivityOn) o null si no hay a quien enviar
	 */
	private function getEmployerToNotify($Company_Component_Relation_Model, $conversationID)
	{
		$Employee_Model = new Employee_Model();

		//Ordenado por ultima actividad desc (los que nunca respondieron, NULL, quedan al final)
		$objListCandidate = $Company_Component_Relation_Model->get_ConversationTopEmployerBy_ConversationID(100, $conversationID);
		if(!$objListCandidate)
		{
			log_message("error","[notificationEmployerInConversation] *** NO SE ENVIARA: la conversacion no tiene colaboradores asignados fuera de GERENCIA ***");
			return null;
		}

		$objListValid 	= [];
		$discardedText 	= [];
		foreach($objListCandidate as $row)
		{
			if($Employee_Model->get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM($row->entityID))
				$objListValid[] = $row;
			else
				$discardedText[] = $row->firstName . " (entityID=" . $row->entityID . ")";
		}

		if(count($discardedText) > 0)
			log_message("error","[notificationEmployerInConversation] Descartados (asignados en BD pero sin permiso de atender WhatsApp o usuario inactivo, no se ven en pantalla): " . implode(", ", $discardedText));

		if(count($objListValid) == 0)
		{
			log_message("error","[notificationEmployerInConversation] *** NO SE ENVIARA: ningun colaborador asignado esta vigente ***");
			return null;
		}

		$validText = [];
		foreach($objListValid as $row)
			$validText[] = $row->firstName . " (entityID=" . $row->entityID . ", ultimaRespuesta=" . ($row->lastActivityOn ?: "nunca") . ")";
		log_message("error","[notificationEmployerInConversation] Colaboradores vigentes ordenados por ultima respuesta: " . implode(", ", $validText));

		$objSelected = $objListValid[0];
		log_message("error","[notificationEmployerInConversation] Criterio: " . ($objSelected->lastActivityOn ? "ultimo colaborador vigente que respondio" : "ningun colaborador vigente ha respondido aun, se toma el primero asignado"));
		return $objSelected;
	}

	/**
	 * Escribe en el log cada colaborador de una lista (entityID, codigo y nombre).
	 * @param string $titulo Etiqueta de la lista (Asignado, Top5)
	 * @param array  $list   Filas con entityID, employeNumber, firstName y opcionalmente lastActivityOn
	 * @return void
	 */
	private function logEmployerList($titulo, $list)
	{
		foreach($list as $i => $row)
		{
			log_message("error","[notificationEmployerInConversation]    {$titulo} #".($i + 1).": ".$row->firstName
				." | entityID=".$row->entityID
				." | codigo=".($row->employeNumber ?? '')
				.(isset($row->lastActivityOn) ? " | ultimaActividad=".$row->lastActivityOn : ""));
		}
	}

	/**
	 * Busca el telefono principal del colaborador y le envia la notificacion por WhatsApp,
	 * dejando en el log a quien, a que numero (original y final) y el resultado del envio.
	 * @param object $core_web_whatsap   Libreria de WhatsApp
	 * @param object $Entity_Phone_Model Modelo de telefonos
	 * @param string $companyType        Tipo de empresa (define el proveedor de WhatsApp)
	 * @param int    $companyID
	 * @param int    $branchID
	 * @param object $employer           Fila del colaborador (entityID, firstName)
	 * @param string $mensaje            Texto a enviar
	 * @param string $instanciaName      Sufijo de instancia ("" o "_SECUNDARY")
	 * @param int    $entityIDCustomer   entityID del cliente (0 = no registrar mensaje de sistema)
	 * @return bool true si se llamo al envio, false si no tenia telefono
	 */
	private function sendNotificationToEmployer($core_web_whatsap, $Entity_Phone_Model, $companyType, $companyID, $branchID, $employer, $mensaje, $instanciaName, $entityIDCustomer = 0)
	{
		log_message("error","[notificationEmployerInConversation] Destinatario seleccionado (ultimo colaborador que atendio): ".$employer->firstName." | entityID=".$employer->entityID);

		$phone = $Entity_Phone_Model->get_rowByPrimaryEntity($companyID, $branchID, $employer->entityID);
		if(!$phone)
		{
			log_message("error","[notificationEmployerInConversation] *** NO SE ENVIARA: el colaborador ".$employer->firstName." (entityID=".$employer->entityID.") no tiene telefono principal registrado (companyID={$companyID}, branchID={$branchID}) ***");
			return false;
		}

		$phoneOriginal 	= $phone[0]->number;
		$phoneClean 	= clearNumero($phoneOriginal);
		$phoneFinal 	= getNumberPhone($phoneClean);
		log_message("error","[notificationEmployerInConversation] *** SE ENVIARA NOTIFICACION A: ".$employer->firstName
			." | entityID=".$employer->entityID
			." | telefonoRegistrado=".$phoneOriginal
			." | telefonoLimpio=".$phoneClean
			." | telefonoEnvio=".$phoneFinal
			." | companyType=".$companyType
			." | instancia=".($instanciaName == "" ? "(principal)" : $instanciaName)." ***");

		//Aviso interno al colaborador: sale por Evolution (salvo override WHATSAPP_PROVIDER de la empresa).
		//$instanciaName ya no decide la instancia: Evolution usa siempre <tb_company.type>_<WHATSAP_URL_REQUEST_SESSION>
		$resultSend = $core_web_whatsap->sendWhatsapp($companyID, $phoneFinal, $mensaje, "evolution");

		//Respuesta del proveedor en una sola linea y recortada para no llenar el log
		$resultText = json_encode([
			"success"   => $resultSend["success"],
			"provider"  => $resultSend["provider"],
			"messageId" => $resultSend["messageId"],
			"error"     => $resultSend["error"]
		], JSON_UNESCAPED_UNICODE);
		$resultText = mb_strlen((string)$resultText) > 200 ? mb_substr($resultText, 0, 200) . '...' : $resultText;
		log_message("error","[notificationEmployerInConversation] Respuesta del proveedor al enviar a ".$phoneFinal.": ".$resultText);

		//Dejar constancia en la conversacion del cliente (mensaje de sistema)
		if(((int)$entityIDCustomer) > 0)
			$this->saveSystemMessageNotification($entityIDCustomer, $employer, $phoneOriginal);

		return true;
	}

	/**
	 * Registra en tb_notification un mensaje de sistema en la conversacion del cliente
	 * indicando a que colaborador y a que telefono se le notifico. Se identifica en la
	 * pantalla app_cxc_conversation por summary = 'mensaje sistema' y no se envia por WhatsApp.
	 * Si falla solo se deja en el log: nunca debe interrumpir el webhook.
	 * @param int    $entityIDCustomer entityID del cliente de la conversacion
	 * @param object $employer         Fila del colaborador notificado (entityID, firstName)
	 * @param string $phoneNumber      Telefono registrado del colaborador
	 * @return int notificationID insertado o 0 si no se pudo registrar
	 */
	private function saveSystemMessageNotification($entityIDCustomer, $employer, $phoneNumber)
	{
		try
		{
			$Notification_Model 	= new Notification_Model();
			$Tag_Model 				= new Tag_Model();
			$objTag 				= $Tag_Model->get_rowByName("MENSAJE DE CONVERSACION");

			$objNotification 							= array();
			$objNotification["errorID"] 				= 0;
			$objNotification["from"] 					= 'Sistema';
			$objNotification["to"] 						= $employer->firstName;
			$objNotification["subject"] 				= 'no use';
			$objNotification["message"] 				= "🔔 Se le ha notificado a: ".$employer->firstName." | Teléfono: ".$phoneNumber;
			$objNotification["summary"] 				= 'mensaje sistema';
			$objNotification["title"] 					= 'text';
			$objNotification["tagID"] 					= $objTag ? $objTag->tagID : 0;
			$objNotification["createdOn"] 				= helper_getDateTime();
			$objNotification["isActive"] 				= 1;
			$objNotification["phoneFrom"] 				= '';
			$objNotification["phoneTo"] 				= $phoneNumber;
			$objNotification["programDate"] 			= helper_getDate();
			$objNotification["programHour"] 			= '00:00';
			$objNotification["sendOn"] 					= NULL;
			$objNotification["sendEmailOn"] 			= NULL;
			$objNotification["sendWhatsappOn"] 			= NULL;
			$objNotification["addedCalendarGoogle"] 	= 0;
			$objNotification["quantityOcupation"] 		= 0;
			$objNotification["quantityDisponible"] 		= 0;
			$objNotification["googleCalendarEventID"] 	= NULL;
			$objNotification["isRead"] 					= 1;
			$objNotification["entityIDSource"] 			= $entityIDCustomer;
			$objNotification["entityIDTarget"] 			= $employer->entityID;
			$notificationID 							= $Notification_Model->insert_app_posme($objNotification);

			log_message("error","[notificationEmployerInConversation] Mensaje de sistema registrado en la conversacion: notificationID=".$notificationID." | cliente entityID=".$entityIDCustomer);
			return $notificationID;
		}
		catch(\Exception $ex)
		{
			log_message("error","[notificationEmployerInConversation] No se pudo registrar el mensaje de sistema: ".$ex->getMessage()." (linea ".$ex->getLine().")");
			return 0;
		}
	}



	function getMessageSignature($companyID,$typeCompany,$firstNameEmployer,$mensaje)
	{	
		// Título en negrita para WhatsApp
		$titulo 		= trim($firstNameEmployer);

		// Mensaje final con salto de línea
		if($typeCompany == "chicextensiones")
		{
			$mensajeFinal 	= trim($mensaje);
		}
		else
			$mensajeFinal 	= trim($mensaje)."\n*Att:".$titulo."*";
		
		return $mensajeFinal;
	}
	
	/**
	 * Agente de IA de WhatsApp: pasa la conversacion a un humano.
	 * Asigna colaboradores con la regla actual (getAllEmployer como conversacion nueva) o con el
	 * colaborador fijo de la skill, deja una nota interna con el resumen y los datos captados,
	 * marca aiStatus = derivada / aiHandoffOn y notifica al colaborador.
	 * @param array  $dataSession     Sesion del usuario por defecto del webhook
	 * @param object $objConversation Conversacion abierta
	 * @param object $objCustomer     Cliente (entityID, firstName, phoneNumber)
	 * @param array  $aiResult        motivo, resumen, intent, aiData (resultado de core_web_ai::askWhatsapp)
	 * @param string $messageForRule  Texto del cliente para la regla de asignacion (palabras clave)
	 * @return array entityIDs asignados
	 */
	function handoffToHuman($dataSession,$objConversation,$objCustomer,$aiResult,$messageForRule)
	{
		$companyID 			= (int)$dataSession["user"]->companyID;
		$companyType 		= $dataSession["company"]->type;
		$conversationID 	= (int)$objConversation->conversationID;
		$intent 			= (string)($aiResult["intent"] ?? "");
		$aiData 			= is_array($aiResult["aiData"] ?? null) ? $aiResult["aiData"] : [];
		$motivo 			= (string)($aiResult["motivo"] ?? "");
		$resumen 			= (string)($aiResult["resumen"] ?? "");
		$employerList 		= [];
		$typeAsigned 		= "ninguna";
		
		//1) Colaborador fijo de la skill o regla actual de asignacion
		if($intent != "")
		{
			$Ai_Skill_Model = new \App\Models\Ai_Skill_Model();
			$objSkill 		= $Ai_Skill_Model->get_rowByCode($companyID,$intent);
			if($objSkill && (int)$objSkill->entityIDEmployerHandoff > 0)
			{
				$employerList 	= [(int)$objSkill->entityIDEmployerHandoff];
				$typeAsigned 	= "onlyEmployer";
			}
		}
		if(count($employerList) == 0)
		{
			$objListEntityIDEmployer 	= $this->getAllEmployer($companyID,$companyType,$objCustomer->phoneNumber,$messageForRule,true);
			$employerList 				= $objListEntityIDEmployer["employerList"];
			$typeAsigned 				= $objListEntityIDEmployer["typeAsigned"];
		}
		log_message("error","[handoffToHuman] conversationID=".$conversationID." intent=".$intent." motivo=".$motivo." colaboradores=[".implode(",",$employerList)."]");
		$this->createEmployerInConversation($dataSession,$conversationID,$employerList,true);
		$this->categorizeCustomer($dataSession,$companyType,$conversationID,$objCustomer->entityID,$messageForRule,$employerList,true,$typeAsigned);
		
		//2) Nota interna con el resumen para el asesor
		$datos 		= isset($aiData["datos"]) && is_array($aiData["datos"]) ? $aiData["datos"] : [];
		$nota 		= "🤖 Resumen de la IA";
		$nota 		.= "\nIntención: ".($intent != "" ? $intent : "sin definir");
		if($motivo != "")
			$nota 	.= "\nMotivo: ".$motivo;
		if($resumen != "")
			$nota 	.= "\nResumen: ".$resumen;
		foreach($datos as $campo => $valor)
			$nota 	.= "\n- ".$campo.": ".$valor;
		if(!empty($aiData["adjuntos"]) && is_array($aiData["adjuntos"]))
			$nota 	.= "\nAdjuntos: ".implode(" ",$aiData["adjuntos"]);
		$this->insertAIMessage($companyID,$objCustomer,$nota,'mensaje interno');
		
		//3) Estado de IA (motivo y resumen quedan en aiData para la tarjeta "Agente IA")
		if($motivo != "")
			$aiData["motivo"] 	= $motivo;
		if($resumen != "")
			$aiData["resumen"] 	= $resumen;
		$Customer_Conversation_Model = new Customer_Conversation_Model();
		$Customer_Conversation_Model->update_aiStatus($conversationID,"derivada",[
			"aiIntent" 		=> $intent != "" ? $intent : NULL,
			"aiData" 		=> json_encode($aiData,JSON_UNESCAPED_UNICODE),
			"aiHandoffOn" 	=> helper_getDateTime()
		]);
		
		//4) Notificar al colaborador asignado
		$urlSend = base_url()."/app_cxc_conversation/edit/entityID/".$objCustomer->entityID;
		$this->notificationEmployerInConversation(
			$companyID,
			$dataSession["user"]->branchID,
			$companyType,
			$conversationID,
			"🤖 *La IA te pasó un caso*\n👤 Cliente: *".$objCustomer->firstName."* ('".$objCustomer->entityID."')\n📌 ".($intent != "" ? $intent : "consulta").($resumen != "" ? "\n📝 _".mb_substr($resumen,0,200)."_" : "")."\n👉 Atiéndelo aquí: 🌐 ".$urlSend,
			$objCustomer->entityID
		);
		return $employerList;
	}
	
	/**
	 * Agente de IA de WhatsApp: la IA resolvio el caso. Pasa la conversacion a la etapa
	 * WHATSAPP_AI_AGENT_STAGE_ATTENDED_ID (isInit = 0) para que el proximo mensaje abra una conversacion nueva.
	 * @param int    $companyID
	 * @param int    $conversationID
	 * @param array  $aiData
	 * @param string $intent
	 * @return bool
	 */
	function markAttendedByAI($companyID,$conversationID,$aiData,$intent)
	{
		$core_web_parameter 			= new core_web_parameter();
		$Customer_Conversation_Model 	= new Customer_Conversation_Model();
		$stageID 						= (int)$core_web_parameter->getParameter("WHATSAPP_AI_AGENT_STAGE_ATTENDED_ID",$companyID)->value;
		$data 							= [
			"aiIntent" 				=> $intent != "" ? $intent : NULL,
			"aiData" 				=> json_encode(is_array($aiData) ? $aiData : [],JSON_UNESCAPED_UNICODE),
			"messgeConterNotRead" 	=> 0
		];
		if($stageID > 0)
			$data["statusID"] 		= $stageID;
		log_message("error","[markAttendedByAI] conversationID=".$conversationID." etapa=".$stageID);
		return $Customer_Conversation_Model->update_aiStatus($conversationID,"atendida",$data);
	}
	
	/**
	 * Guarda en la conversacion un mensaje del agente de IA (lado del colaborador "Asistente IA").
	 * @param int    $companyID
	 * @param object $objCustomer Cliente (entityID, firstName, phoneNumber)
	 * @param string $message     Texto
	 * @param string $summary     'mensaje ia' (enviado al cliente) | 'mensaje interno' (nota para el asesor)
	 * @param object|null $objEmployer Colaborador que escribe (entityID, firstName); null = Asistente IA
	 * @return int notificationID
	 */
	function insertAIMessage($companyID,$objCustomer,$message,$summary,$objEmployer = null)
	{
		$Tag_Model 			= new Tag_Model();
		$Notification_Model = new Notification_Model();
		$objTag 			= $Tag_Model->get_rowByName("MENSAJE DE CONVERSACION");
		if(!$objTag)
			throw new \Exception("EL TAG 'MENSAJE DE CONVERSACION' NO EXISTE...");
		
		$objNotification 							= array();
		$objNotification["errorID"] 				= 0;
		$objNotification["from"] 					= $objEmployer ? $objEmployer->firstName : "Asistente IA";
		$objNotification["to"] 						= $objCustomer->firstName;
		$objNotification["subject"] 				= 'no use';
		$objNotification["message"] 				= $message;
		$objNotification["summary"] 				= $summary;
		$objNotification["title"] 					= 'text';
		$objNotification["tagID"] 					= $objTag->tagID;
		$objNotification["createdOn"] 				= helper_getDateTime();
		$objNotification["isActive"] 				= 1;
		$objNotification["phoneFrom"] 				= '';
		$objNotification["phoneTo"] 				= $objCustomer->phoneNumber;
		$objNotification["programDate"] 			= helper_getDate();
		$objNotification["programHour"] 			= '00:00';
		$objNotification["sendOn"] 					= NULL;
		$objNotification["sendEmailOn"] 			= NULL;
		$objNotification["sendWhatsappOn"] 			= NULL;
		$objNotification["addedCalendarGoogle"] 	= 0;
		$objNotification["quantityOcupation"] 		= 0;
		$objNotification["quantityDisponible"] 		= 0;
		$objNotification["googleCalendarEventID"] 	= NULL;
		$objNotification["isRead"] 					= 1;
		$objNotification["entityIDSource"] 			= $objCustomer->entityID;
		$objNotification["entityIDTarget"] 			= $objEmployer ? $objEmployer->entityID : $this->getEntityIDEmployerAI($companyID);
		return $Notification_Model->insert_app_posme($objNotification);
	}

}
?>