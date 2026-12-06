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
use App\Models\Transaction_Master_Detail_References_Model;

use App\Models\Transaction_Profile_Detail_Model;
use App\Models\Userwarehouse_Model;
use App\Models\User_Tag_Model;
use App\Models\Warehouse_Model;


use App\Libraries\financial\financial_amort;
use App\Libraries\core_web_catalog;

class core_web_amortization {
   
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
   function cancelDocument($companyID,$customerCreditDocumentID,$amount){
	    $core_web_parameter = new core_web_parameter();
		$Customer_Credit_Document_Model = new Customer_Credit_Document_Model();
		$Customer_Credit_Amortization_Model = new Customer_Credit_Amortization_Model();
		date_default_timezone_set(APP_TIMEZONE);
		 
		$documentCancel 							= $core_web_parameter->getParameter("SHARE_DOCUMENT_CANCEL",$companyID)->value;
		$amortizationCancel 						= $core_web_parameter->getParameter("SHARE_CANCEL",$companyID)->value;
		$objCustomerCreditDocument					= $Customer_Credit_Document_Model->get_rowByPK($customerCreditDocumentID);
		
		
		//Cancel Document
		//Tolerancia de medio centavo por saldos con mas de 2 decimales
		if((float)$amount >= (float)$objCustomerCreditDocument->balance - 0.005){
			$objCustomerCreditDocumentNew["balance"]	= 0;
			$objCustomerCreditDocumentNew["statusID"]	= $documentCancel;
			$Customer_Credit_Document_Model->update_app_posme($objCustomerCreditDocument->customerCreditDocumentID,$objCustomerCreditDocumentNew);
		}
		else
			throw new \Exception("EL IMPORTE NO ES SUFICIENTE PARA CANCELAR EL DOCUMENTO");
		
		//Cancelar Amortizacion
		$objListCustomerCreditDocumentAmortization 	= $Customer_Credit_Amortization_Model->get_rowByDocumentAndVinculable($customerCreditDocumentID);
		if($objListCustomerCreditDocumentAmortization)
		foreach($objListCustomerCreditDocumentAmortization as $key => $itemAmortization){
			$itemAmortizationNew["remaining"]				= 0;
			$Customer_Credit_Amortization_Model->update_app_posme($itemAmortization->creditAmortizationID,$itemAmortizationNew);		
		}
		
		
   }
   function shareCapital($companyID,$customerCreditDocumentID,$amount){
		$Customer_Credit_Document_Model = new Customer_Credit_Document_Model();
		$Customer_Credit_Amortization_Model = new Customer_Credit_Amortization_Model();
		$Customer_Credit_Line_Model = new Customer_Credit_Line_Model();		
		$Catalog_Item_Model		= new Catalog_Item_Model();
		$core_web_catalog 	= new core_web_catalog();

		date_default_timezone_set(APP_TIMEZONE);


		$objCustomerCreditDocument					= $Customer_Credit_Document_Model->get_rowByPK($customerCreditDocumentID);
		$objListCustomerCreditDocumentAmortization 	= $Customer_Credit_Amortization_Model->get_rowByDocumentAndVinculable($customerCreditDocumentID);
		$objCustomerCreditLine						= $Customer_Credit_Line_Model->get_rowByPK($objCustomerCreditDocument->customerCreditLineID);
		//TODO: usa periodPay y typeAmortization de la linea de credito y no los del documento (comportamiento existente)
		$periodPay 									= $Catalog_Item_Model->get_rowByCatalogItemID($objCustomerCreditLine->periodPay);
		$numCuotas									= count($objListCustomerCreditDocumentAmortization);
		$totalCapital								= $objCustomerCreditDocument->balance - $amount;
		//obtener el primer registro
		//$creditAmortizationIDMin					= array_reduce($objListCustomerCreditDocumentAmortization,function($v,$w){if (!$v)$v = $w->creditAmortizationID;if ($v > $w->creditAmortizationID){ $v = $w->creditAmortizationID;} return $v;});
		$dateApplyFirst 							= $objListCustomerCreditDocumentAmortization[0]->dateApply;

		//Plazo decimal del documento (0 = sin fraccion) y si la ultima cuota del documento sigue pendiente
		$termDecimal								= isset($objCustomerCreditDocument->termDecimal) ? (float)$objCustomerCreditDocument->termDecimal : 0;
		$ultimaCuotaPendiente						= false;
		if($termDecimal > 0)
		{
			$objUltimaCuota							= $Customer_Credit_Amortization_Model->get_rowLastByDocument($customerCreditDocumentID);
			if(is_array($objUltimaCuota))
				$objUltimaCuota						= $objUltimaCuota ? $objUltimaCuota[0] : null;

			if($objUltimaCuota && $objListCustomerCreditDocumentAmortization)
			foreach($objListCustomerCreditDocumentAmortization as $itemPendiente){
				if($itemPendiente->creditAmortizationID == $objUltimaCuota->creditAmortizationID)
					$ultimaCuotaPendiente			= true;
			}
		}

		$objCatalogItem_DiasNoCobrables 		= $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES",$companyID);
		$objCatalogItem_DiasFeriados365 		= $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_365",$companyID);
		$objCatalogItem_DiasFeriados366 		= $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_366",$companyID);

		//Recalcular Tabla de Amortizacion
		$resultAbono		= $this->calcularTablaAbonoCapital(
								$objCustomerCreditDocument->balance,
								$amount,
								$objCustomerCreditDocument->interes,
								$numCuotas,
								$termDecimal,
								$ultimaCuotaPendiente,
								$periodPay->sequence,
								$objCustomerCreditDocument->dateOn,
								$objCustomerCreditLine->typeAmortization,
								$objCatalogItem_DiasNoCobrables,
								$objCatalogItem_DiasFeriados365,
								$objCatalogItem_DiasFeriados366
							);
		$tableAmortization 	= $resultAbono["table"];

		//TODO: en Aleman (195) la fila 0 de la tabla no se mapea (se usa detail[$key+1]) (comportamiento existente)
		if($objListCustomerCreditDocumentAmortization)
		foreach($objListCustomerCreditDocumentAmortization as $key => $itemAmortization){

			$itemAmortizationNew	= null;
			//si es el primer registro , registrar que realizo un abono al capital
			if($dateApplyFirst == $itemAmortization->dateApply){
					$itemAmortizationNew["shareCapital"]	= $amount;
			}

			//La tabla recalculada tiene menos filas que cuotas pendientes (ej. la cuota fraccionaria quedo < 0.01): cuota en 0
			if(!isset($tableAmortization["detail"][$key+1]))
			{
				$itemAmortizationNew["balanceEnd"]			= 0;
				$itemAmortizationNew["capital"]				= 0;
				$itemAmortizationNew["interest"]			= 0;
				$itemAmortizationNew["share"]				= 0;
				$itemAmortizationNew["remaining"]			= 0;
				$Customer_Credit_Amortization_Model->update_app_posme($itemAmortization->creditAmortizationID,$itemAmortizationNew);
				continue;
			}

			$itemAmortizationNew["balanceStart"]			= $tableAmortization["detail"][$key+1]["saldoInicial"];
			$itemAmortizationNew["balanceEnd"]				= $tableAmortization["detail"][$key+1]["saldo"];
			$itemAmortizationNew["capital"]					= $tableAmortization["detail"][$key+1]["principal"];
			$itemAmortizationNew["interest"]				= $tableAmortization["detail"][$key+1]["interes"];
			$itemAmortizationNew["share"]					= $itemAmortizationNew["interest"] + $itemAmortizationNew["capital"];
			//TODO: remaining = share sobrescribe pagos parciales de la cuota (comportamiento existente)
			$itemAmortizationNew["remaining"]				= $itemAmortizationNew["share"];
			$Customer_Credit_Amortization_Model->update_app_posme($itemAmortization->creditAmortizationID,$itemAmortizationNew);		
		}
		
		//Actualizar Balance del Documento
		$objCustomerCreditDocumentNew				= null;
		$objCustomerCreditDocumentNew["balance"]	= $totalCapital;
		$Customer_Credit_Document_Model->update_app_posme($objCustomerCreditDocument->customerCreditDocumentID,$objCustomerCreditDocumentNew);

   }
   /**
    * Calcula (sin base de datos) la tabla de amortizacion recalculada para un abono a capital.
    * Plazo = numero de cuotas pendientes; si el documento tiene plazo decimal (termDecimal > 0 con fraccion)
    * y su ultima cuota sigue pendiente, la ultima cuota conserva el prorrateo: plazo = (pendientes - 1) + fraccion.
    *
    * @return array ["plazo" => plazo usado, "totalCapital" => capital recalculado, "table" => resultado de getTable()]
    */
   function calcularTablaAbonoCapital($balance,$amount,$interes,$numCuotasPendientes,$termDecimal,$ultimaCuotaPendiente,$periodPaySequence,$dateOn,$typeAmortization,$objCatalogItem_DiasNoCobrables,$objCatalogItem_DiasFeriados365,$objCatalogItem_DiasFeriados366){
		//Un abono a capital mayor al saldo del documento se rechaza (igual al saldo si se permite)
		if((float)$amount > (float)$balance + 0.005)
			throw new \Exception(sprintf("EL ABONO A CAPITAL (%s) ES MAYOR AL SALDO DEL DOCUMENTO (%s)",number_format((float)$amount,2,'.',','),number_format((float)$balance,2,'.',',')));

		$financial_amort 	= new financial_amort();
		$totalCapital		= $balance - $amount;
		$plazo				= $numCuotasPendientes;
		$fraccion			= $financial_amort->getFraccionPlazo((float)$termDecimal);

		if((float)$termDecimal > 0 && $fraccion > 0 && $ultimaCuotaPendiente && $numCuotasPendientes >= 1)
			$plazo			= ($numCuotasPendientes - 1) + $fraccion;

		$financial_amort->amort(
						$totalCapital, 											/*monto*/
						$interes,												/*interes anual*/
						$plazo,													/*numero de pagos*/
						$periodPaySequence,										/*frecuencia de pago en dia*/
						$dateOn,												/*fecha del credito*/
						$typeAmortization 										/*tipo de amortizacion*/,
						$objCatalogItem_DiasNoCobrables,
						$objCatalogItem_DiasFeriados365,
						$objCatalogItem_DiasFeriados366
					);

		return array(
			"plazo"			=> $plazo,
			"totalCapital"	=> $totalCapital,
			"table"			=> $financial_amort->getTable()
		);
   }
   function changeStatus($companyID,$customerCreditDocumentID){
	    $core_web_parameter = new core_web_parameter();
	    $Customer_Credit_Document_Model = new Customer_Credit_Document_Model();
		$Customer_Credit_Amortization_Model = new Customer_Credit_Amortization_Model();
		date_default_timezone_set(APP_TIMEZONE);
		 
		$documentProvisioned						= $core_web_parameter->getParameter("CREDIT_DOCUMENT_PROVISIONED",$companyID)->value;
		$amortizationProvisioned					= $core_web_parameter->getParameter("CREDIT_AMORTIZATION_PROVISIONED",$companyID)->value;
		$objCustomerCreditDocument					= $Customer_Credit_Document_Model->get_rowByPK($customerCreditDocumentID);
		$objListCustomerCreditDocumentAmortization 	= $Customer_Credit_Amortization_Model->get_rowByDocumentAndVinculable($customerCreditDocumentID);
		
		//Provisionar Documento
		if($objCustomerCreditDocument->balanceProvicioned >=  $objCustomerCreditDocument->balance){
			$objCustomerCreditDocumentNew				= null;
			$objCustomerCreditDocumentNew["statusID"]	= $documentProvisioned;
			$Customer_Credit_Document_Model->update_app_posme($objCustomerCreditDocument->customerCreditDocumentID,$objCustomerCreditDocumentNew);
		}
	   
   }
   /**
    * Reestructura las fechas de pago (dateApply) de las cuotas pendientes de un documento de crédito.
    * Solo modifica cuotas con isActive=1 y remaining > 0.
    * Los días a sumar se obtienen del campo sequence del catalog_item asociado al periodPay del documento.
    *
    * @param int    $customerCreditDocumentID  ID del documento de crédito
    * @param string $dateApply                 Fecha base desde la cual se recalculan las cuotas (Y-m-d)
    * @return array ["success" => bool, "message" => string]
    */
   function restructureAmortization($customerCreditDocumentID, $dateApply){
		$Customer_Credit_Document_Model    	= new Customer_Credit_Document_Model();
		$Customer_Credit_Amortization_Model = new Customer_Credit_Amortization_Model();
		$Catalog_Item_Model                	= new Catalog_Item_Model();
		$log                               	= new \CodeIgniter\Log\Logger(new \Config\Logger());

		try {

			// PASO 1: Obtener el documento de crédito
			log_message('info', "[restructureAmortization] PASO 1 - Buscando documento customerCreditDocumentID={$customerCreditDocumentID}");
			$objDocument = $Customer_Credit_Document_Model->get_rowByPK($customerCreditDocumentID);
			if(!$objDocument)
				throw new \Exception("Documento de crédito no encontrado. customerCreditDocumentID={$customerCreditDocumentID}");

			// PASO 1.1: Los documentos generados por membresias (reference2 = numero de la membresia) no se reestructuran:
			// son de 1 sola cuota y su vencimiento lo define el periodo de la membresia.
			if(trim((string)$objDocument->reference2) != "")
			{
				$Transaction_Master_Model	= new Transaction_Master_Model();
				$core_web_tools				= new core_web_tools();
				$objComponentMembership		= $core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_membership");
				$objTMMembership			= $Transaction_Master_Model->get_rowByTransactionNumber($objDocument->companyID,$objDocument->reference2);
				if($objComponentMembership && $objTMMembership && $objTMMembership->componentID == $objComponentMembership->componentID)
				{
					log_message('info', "[restructureAmortization] OMITIDO - customerCreditDocumentID={$customerCreditDocumentID} proviene de la membresia {$objDocument->reference2}");
					return ["success" => true, "message" => "El documento proviene de una membresia, no se reestructura"];
				}
			}

			// PASO 2: Obtener el catalog_item del periodPay para leer sequence (días entre cuotas)
			log_message('info', "[restructureAmortization] PASO 2 - Obteniendo periodPay={$objDocument->periodPay} del catálogo");
			$objPeriodPay = $Catalog_Item_Model->get_rowByCatalogItemID($objDocument->periodPay);
			if(!$objPeriodPay)
				throw new \Exception("No se encontró el catalog_item para periodPay={$objDocument->periodPay}");

			$diasEntreCuotas = (int)$objPeriodPay->sequence;
			log_message('info', "[restructureAmortization] PASO 2 - diasEntreCuotas={$diasEntreCuotas}");

			// PASO 3: Obtener todas las cuotas activas con remanente pendiente
			log_message('info', "[restructureAmortization] PASO 3 - Obteniendo cuotas activas con remaining > 0");
			$objListAmortization = $Customer_Credit_Amortization_Model->get_rowByDocument($customerCreditDocumentID);
			if(!$objListAmortization || count($objListAmortization) == 0)
				throw new \Exception("No se encontraron cuotas para customerCreditDocumentID={$customerCreditDocumentID}");

			// PASO 4: Filtrar solo las cuotas con isActive=1 y remaining > 0, y actualizar dateApply
			log_message('info', "[restructureAmortization] PASO 4 - Procesando cuotas");
			$fechaBase    = new \DateTime($dateApply);
			$actualizadas = 0;

			foreach($objListAmortization as $cuota){

				// Solo procesar cuotas activas con remanente
				if((int)$cuota->isActive !== 1 || (float)$cuota->remaining <= 0)
					continue;

				// Calcular nueva fecha: si sequence=30 sumar 1 mes, sino sumar n días
				$nuevaFecha = clone $fechaBase;
				if($diasEntreCuotas === 30)
					$nuevaFecha->modify("+1 month");
				else
					$nuevaFecha->modify("+{$diasEntreCuotas} days");
				$fechaBase  = clone $nuevaFecha;

				$nuevaFechaStr = $nuevaFecha->format("Y-m-d");
				log_message('info', "[restructureAmortization] PASO 4 - Actualizando creditAmortizationID={$cuota->creditAmortizationID} dateApply={$nuevaFechaStr}");

				$dataUpdate["dateApply"] = $nuevaFechaStr;
				$Customer_Credit_Amortization_Model->update_app_posme($cuota->creditAmortizationID, $dataUpdate);
				$actualizadas++;
			}

			log_message('info', "[restructureAmortization] COMPLETADO - {$actualizadas} cuotas actualizadas para customerCreditDocumentID={$customerCreditDocumentID}");
			return ["success" => true, "message" => "Reestructuración completada. Cuotas actualizadas: {$actualizadas}"];

		} catch(\Exception $ex){
			log_message('error', "[restructureAmortization] ERROR - Línea {$ex->getLine()}: {$ex->getMessage()}");
			return ["success" => false, "message" => $ex->getLine()." ".$ex->getMessage()];
		}
   }

   /**
    * Aplica un abono a las cuotas de un documento de crédito.
    *
    * Parámetros de compañía:
    *  - SHARE_PRIORITY_INTERES : "interest" | "true" | "interes" | "intere"  => dentro de cada cuota se paga primero el interés y luego el capital.
    *                             Cualquier otro valor (o si no existe)       => se paga primero el capital y luego el interés.
    *  - SHARE_APPLY_ORDEN_DESC : "true" => el remanente (luego de pagar las cuotas vencidas o de hoy) se aplica desde la última cuota hacia arriba.
    *                             Cualquier otro valor (o si no existe) => el remanente se aplica de arriba hacia abajo (orden normal).
    *
    * Orden de aplicación:
    *  1) Cuotas con fecha de vencimiento <= hoy, de la más antigua a la más reciente.
    *  2) Si sobra dinero, cuotas futuras según SHARE_APPLY_ORDEN_DESC.
    *
    * @return float Monto sobrante que no se pudo aplicar (0 si se consumió todo).
    */
   function applyCuote($companyID,$customerCreditDocumentID,$amount,$amoritizationID,$transactionMasterDetailID){
	    $core_web_parameter 						= new core_web_parameter();
		$Customer_Credit_Document_Model 			= new Customer_Credit_Document_Model();
		$Customer_Credit_Amortization_Model 		= new Customer_Credit_Amortization_Model();
		$Transaction_Master_Detail_References_Model = new Transaction_Master_Detail_References_Model();	
		$core_web_tools								= new core_web_tools();
		date_default_timezone_set(APP_TIMEZONE);
		
		$epsilon 									= 0.000001;
		$amount										= (float)$amount;
		 
		$objComponentAmortization			= $core_web_tools->getComponentIDBy_ComponentName("tb_customer_credit_amoritization");
		if(!$objComponentAmortization)
		throw new \Exception("EL COMPONENTE 'tb_customer_credit_amoritization' NO EXISTE...");		
	
		$documentCancel 							= $core_web_parameter->getParameter("SHARE_DOCUMENT_CANCEL",$companyID)->value;
		$amortizationCancel 						= $core_web_parameter->getParameter("SHARE_CANCEL",$companyID)->value;
		
		//Parametro: prioridad interes / capital
		$priorityValue								= strtolower(trim((string)$this->getParameterValueOrDefault($core_web_parameter,"SHARE_PRIORITY_INTERES",$companyID,"false")));
		$priorityInterest							= in_array($priorityValue, array("interest","true","interes","intere"), true);
		
		//Parametro: orden del remanente
		$ordenDescValue								= strtolower(trim((string)$this->getParameterValueOrDefault($core_web_parameter,"SHARE_APPLY_ORDEN_DESC",$companyID,"false")));
		$ordenDesc									= ($ordenDescValue === "true");
		
		//Parametro: dias limite para pagar primero la cuota mas proxima (por defecto 30)
		$shareDayAfterValue							= trim((string)$this->getParameterValueOrDefault($core_web_parameter,"SHARE_DAY_AFTER",$companyID,"30"));
		$shareDayAfter								= is_numeric($shareDayAfterValue) ? (int)$shareDayAfterValue : 30;
		
		$objCustomerCreditDocument					= $Customer_Credit_Document_Model->get_rowByPK($customerCreditDocumentID);
		$objListCustomerCreditDocumentAmortization 	= $Customer_Credit_Amortization_Model->get_rowByDocumentAndVinculable($customerCreditDocumentID);
		$objConceptos 				= array();
		$objConceptos["capital"] 	= 0;
		$objConceptos["interes"] 	= 0;
		
		//Separar cuotas vencidas/hoy y cuotas futuras
		$today						= date("Y-m-d");
		$listVencidas				= array();
		$listFuturas				= array();
		if($objListCustomerCreditDocumentAmortization)
		foreach($objListCustomerCreditDocumentAmortization as $itemAmortization){
			if((float)$itemAmortization->remaining <= $epsilon)
				continue;
			
			if(date("Y-m-d",strtotime($itemAmortization->dateApply)) <= $today)
				$listVencidas[]	= $itemAmortization;
			else
				$listFuturas[]	= $itemAmortization;
		}
		
		//Las cuotas futuras del final hacia arriba
		//Si la primera cuota futura (la mas antigua) vence en SHARE_DAY_AFTER dias o menos (por defecto 30),
		//se paga primero esa cuota y el restante se aplica del final hacia arriba.
		//Si faltan mas de SHARE_DAY_AFTER dias, todo se aplica del final hacia arriba.
		if($ordenDesc && count($listFuturas) > 0){
			$firstFutura		= $listFuturas[0];
			$diasParaVencer		= (int)date_diff(date_create($today),date_create(date("Y-m-d",strtotime($firstFutura->dateApply))))->format('%r%a');

			if($diasParaVencer <= $shareDayAfter){
				$restoFuturas	= array_reverse(array_slice($listFuturas,1));
				$listFuturas	= array_merge(array($firstFutura),$restoFuturas);
			}
			else{
				$listFuturas	= array_reverse($listFuturas);
			}
		}
		
		$listToApply = array_merge($listVencidas,$listFuturas);
		
		//Aplicar abono
		foreach($listToApply as $itemAmortization){
			if($amount <= $epsilon)
				break;
			
			$remaining		= (float)$itemAmortization->remaining;
			$share			= (float)$itemAmortization->share;
			$capital		= (float)$itemAmortization->capital;
			$interest		= (float)$itemAmortization->interest;
			$paidBefore		= max(0, $share - $remaining);
			
			//Calcular lo pendiente de interes y capital de la cuota segun la prioridad
			if($priorityInterest){
				$pendingInterest	= max(0, $interest - min($interest,$paidBefore));
				$pendingInterest	= min($pendingInterest,$remaining);
				$pendingCapital		= max(0, $remaining - $pendingInterest);
				$pendingFirst		= $pendingInterest;
			}
			else{
				$pendingCapital		= max(0, $capital - min($capital,$paidBefore));
				$pendingCapital		= min($pendingCapital,$remaining);
				$pendingInterest	= max(0, $remaining - $pendingCapital);
				$pendingFirst		= $pendingCapital;
			}
			
			$pay			= min($amount,$remaining);
			$payFirst		= min($pay,$pendingFirst);
			$paySecond		= $pay - $payFirst;
			
			if($priorityInterest){
				$objConceptos["interes"] 	= $objConceptos["interes"] + $payFirst;
				$objConceptos["capital"] 	= $objConceptos["capital"] + $paySecond;
			}
			else{
				$objConceptos["capital"] 	= $objConceptos["capital"] + $payFirst;
				$objConceptos["interes"] 	= $objConceptos["interes"] + $paySecond;
			}
			
			$interval								= date_diff(date_create($itemAmortization->dateApply),date_create());
			$newRemaining							= $remaining - $pay;
			$itemAmortizationNew					= NULL;
			$itemAmortizationNew["dayDelay"]		= $interval->format('%r%a');
			if($newRemaining <= $epsilon){
				$itemAmortizationNew["remaining"]	= 0;
				$itemAmortizationNew["statusID"]	= $amortizationCancel;
			}
			else{
				$itemAmortizationNew["remaining"]	= $newRemaining;
			}
			$Customer_Credit_Amortization_Model->update_app_posme($itemAmortization->creditAmortizationID,$itemAmortizationNew);
			
			$dataTMDR								= NULL;
			$dataTMDR["transactionMasterDetailID"]	= $transactionMasterDetailID;
			$dataTMDR["componentID"]				= $objComponentAmortization->componentID;
			$dataTMDR["componentItemID"]			= $itemAmortization->creditAmortizationID;
			$dataTMDR["quantity"]					= $pay;
			$dataTMDR["isActive"]					= 1;
			$dataTMDR["createdOn"]					= helper_getDateTime();	
			$Transaction_Master_Detail_References_Model->insert_app_posme($dataTMDR);
			
			$amount									= $amount - $pay;
		}
		
		//Actualizar Balance del Documento
		$objCustomerCreditDocumentNew				= null;
		$objCustomerCreditDocumentNew["balance"]	= $objCustomerCreditDocument->balance - $objConceptos["capital"];
		$Customer_Credit_Document_Model->update_app_posme($objCustomerCreditDocument->customerCreditDocumentID,$objCustomerCreditDocumentNew);
		
		//Cancel Document
		$objListCustomerCreditDocumentAmortization 	= $Customer_Credit_Amortization_Model->get_rowByDocumentAndVinculable($customerCreditDocumentID);
		$pendientes = 0;
		if($objListCustomerCreditDocumentAmortization)
		foreach($objListCustomerCreditDocumentAmortization as $itemAmortization){
			if((float)$itemAmortization->remaining > $epsilon)
				$pendientes++;
		}
		if($pendientes == 0){
			$objCustomerCreditDocumentNew				= null;
			$objCustomerCreditDocumentNew["statusID"]	= $documentCancel;
			$Customer_Credit_Document_Model->update_app_posme($objCustomerCreditDocument->customerCreditDocumentID,$objCustomerCreditDocumentNew);
		}
		
		//Retornar el restante no aplicado
		return ($amount > $epsilon) ? $amount : 0;
   }
   
   /**
    * Obtiene el valor de un parametro de compañia; si no existe retorna el valor por defecto.
    */
   private function getParameterValueOrDefault($core_web_parameter,$parameterName,$companyID,$default){
		try{
			$obj = $core_web_parameter->getParameter($parameterName,$companyID);
			return $obj ? $obj->value : $default;
		}
		catch(\Exception $ex){
			return $default;
		}
   }
  
}
?>
