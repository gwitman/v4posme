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


class core_web_currency {
   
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
   function getCurrencyDefault($companyID){
	    $core_web_parameter = new Core_Web_Parameter();
   		$Currency_Model = new Currency_Model();
	    $moneyFuncionalName = $core_web_parameter->getParameter("ACCOUNTING_CURRENCY_NAME_FUNCTION",$companyID);
	    //Obtener Moneda
	    return $Currency_Model->get_rowName($moneyFuncionalName->value);
   }
   function getCurrencyReport($companyID){
	    $core_web_parameter = new core_web_parameter();
   		$Currency_Model = new Currency_Model();
	    $moneyFuncionalName = $core_web_parameter->getParameter("ACCOUNTING_CURRENCY_NAME_REPORT",$companyID);
	    //Obtener Moneda
	    return $Currency_Model->get_rowName($moneyFuncionalName->value);
   }
   function getCurrencyExternal($companyID){
	    $core_web_parameter = new core_web_parameter();
		$Currency_Model = new Currency_Model();
		$moneyFuncionalName = $core_web_parameter->getParameter("ACCOUNTING_CURRENCY_NAME_EXTERNAL",$companyID);
		//Obtener Moneda
		return $Currency_Model->get_rowName($moneyFuncionalName->value);
	}
   function getCurrencyName($name){
   		$Currency_Model = new Currency_Model();
   		
	    //Obtener Moneda
	    return $Currency_Model->get_rowName($name);
   }
   function getTarget($companyID,$currencySourceID){
	   $default = $this->getCurrencyDefault($companyID)->currencyID;
	   $report  = $this->getCurrencyExternal($companyID)->currencyID;
	   
	   
	   $result  = ($currencySourceID == $default) ? $report : $default;
	   return $result;
   }
   //CORRECCION (tasa unica): comentario corregido.
   //Convierte $quantity unidades de $targetCurrencyID a $currencyID; devuelve $quantity * R(currencyID) / R(targetCurrencyID),
   //donde R(x) = ratio de la fila (moneda por defecto -> x) de tb_exchange_rate (R(defecto) = 1).
   //Para convertir montos entre C$ y US$ usar getCordobasPorDolar + convertirMoneda (independientes de la convencion).
   function getRatio($companyID,$dateRatio,$quantity,$currencyID,$targetCurrencyID){   		
   		$ExchangeRate_Model = new ExchangeRate_Model();
		
		//Obtener monedas por defecto
		$exhangeRate			= 1;
		$exhangeRate2			= 1;
   		$objConvertionDefault  	= $this->getCurrencyDefault($companyID);
		if(!$objConvertionDefault)
		throw new \Exception("NO EXISTE LA MONEDA POR DEFECTO");
		
		//Cuentos CORDOBAS son en tantos CORDOBAS
		$objConvertionSource = $ExchangeRate_Model->get_rowByPK($companyID,$dateRatio,$objConvertionDefault->currencyID,$currencyID);
		if($currencyID != $objConvertionDefault->currencyID){
			if(!$objConvertionSource)
				throw new \Exception("NO EXISTE LA TASA DE CAMBIO [012555]:  ".$dateRatio);
			else 
				$exhangeRate			= (float)$objConvertionSource->ratio;
		}
		
		//Cuantos DOLARES son en tantos CORDOBAS
		$objConvertionTarget = $ExchangeRate_Model->get_rowByPK($companyID,$dateRatio,$objConvertionDefault->currencyID,$targetCurrencyID);
		if($targetCurrencyID != $objConvertionDefault->currencyID){
			if(!$objConvertionTarget)
				throw new \Exception("NO EXISTE LA TASA DE CAMBIO [012556]:  ".$dateRatio);
			else 
				$exhangeRate2			= (float)$objConvertionTarget->ratio;
		}
		
		if($targetCurrencyID == $currencyID)
			return $quantity;
		else 
		{
			return ($quantity * $exhangeRate) / $exhangeRate2;
		}

   }

	/**
	 * Normaliza una tasa a "unidades de moneda por defecto por 1 de la moneda externa" (ej. C$ por US$),
	 * sin importar como se guardo: 36.6243 o su inversa 0.0273 devuelven 36.6243.
	 * Supone que la moneda externa vale mas que la moneda por defecto (US$ frente a C$).
	 * @param float $r tasa en cualquiera de las dos convenciones
	 * @return float unidades de moneda por defecto por 1 de la externa
	 */
	function normalizarTasaCordobaPorDolar($r){
		$r = (float)$r;
		if($r <= 0)
			throw new \Exception("LA TASA DE CAMBIO DEBE SER MAYOR A 0: ".$r);

		return $r >= 1 ? $r : 1 / $r;
	}

	/**
	 * Tasa del dia con precision completa (8 decimales de tb_exchange_rate), normalizada
	 * a unidades de moneda por defecto por 1 de la externa. Usa la fila externa->defecto
	 * y, si no existe, la inversa defecto->externa.
	 * @param int    $companyID compania
	 * @param string $fecha     fecha yyyy-mm-dd (se toma solo la parte de fecha)
	 * @return float unidades de moneda por defecto por 1 de la externa (ej. C$ por US$)
	 */
	function getCordobasPorDolar($companyID,$fecha){
		$ExchangeRate_Model 	= new ExchangeRate_Model();
		$objDefault				= $this->getCurrencyDefault($companyID);
		$objExternal			= $this->getCurrencyExternal($companyID);
		if(!$objDefault || !$objExternal)
			throw new \Exception("NO EXISTE LA MONEDA POR DEFECTO O LA MONEDA EXTERNA");

		$fecha					= substr((string)$fecha,0,10);
		$t						= $this->leerCordobasPorDolar($ExchangeRate_Model,$companyID,$fecha,$objDefault->currencyID,$objExternal->currencyID);

		//Si la fecha (ej. factura con fecha pasada) no tiene tasa cargada, se usa la tasa de hoy (decision del usuario)
		date_default_timezone_set(APP_TIMEZONE);
		$hoy					= date("Y-m-d");
		if($t === null && $fecha != $hoy)
			$t					= $this->leerCordobasPorDolar($ExchangeRate_Model,$companyID,$hoy,$objDefault->currencyID,$objExternal->currencyID);

		if($t === null)
			throw new \Exception("NO EXISTE LA TASA DE CAMBIO ENTRE ".$objDefault->name." Y ".$objExternal->name." PARA LA FECHA: ".$fecha);

		return $t;
	}

	/**
	 * Lee T (unidades de moneda por defecto por 1 de la externa) de una fecha.
	 * Manda la fila defecto->externa: es la que lee todo el sistema (getRatio y pr_core_get_exchange_rate)
	 * y la unica que actualizaba la descarga del BCN. Si la fila externa->defecto coincide con ella
	 * (diferencia relativa < 0.0001%), se devuelve esa para no perder precision al invertir 1/T de 8 decimales.
	 * @return float|null T normalizada, o null si la fecha no tiene tasa
	 */
	function leerCordobasPorDolar($ExchangeRate_Model,$companyID,$fecha,$defaultCurrencyID,$externalCurrencyID){
		$objDefExt				= $ExchangeRate_Model->get_rowByPK($companyID,$fecha,$defaultCurrencyID,$externalCurrencyID);
		$objExtDef				= $ExchangeRate_Model->get_rowByPK($companyID,$fecha,$externalCurrencyID,$defaultCurrencyID);
		$tDefExt				= ($objDefExt && (float)$objDefExt->ratio > 0) ? $this->normalizarTasaCordobaPorDolar($objDefExt->ratio) : null;
		$tExtDef				= ($objExtDef && (float)$objExtDef->ratio > 0) ? $this->normalizarTasaCordobaPorDolar($objExtDef->ratio) : null;

		if($tDefExt === null)
			return $tExtDef;
		if($tExtDef !== null && abs($tExtDef - $tDefExt) / $tDefExt < 0.000001)
			return $tExtDef;
		return $tDefExt;
	}

	/**
	 * Convierte un monto entre la moneda por defecto y la externa con una tasa ya normalizada.
	 * Misma moneda: devuelve el monto; defecto->externa: round(monto / T, 2); externa->defecto: round(monto * T, 2).
	 * @param float $amount             monto a convertir
	 * @param int   $fromCurrencyID     moneda del monto
	 * @param int   $toCurrencyID       moneda destino
	 * @param float $cordobasPorDolar   T (se normaliza de nuevo por seguridad)
	 * @param int   $defaultCurrencyID  moneda por defecto (C$)
	 * @param int   $externalCurrencyID moneda externa (US$)
	 * @return float monto convertido
	 */
	function convertirMoneda($amount,$fromCurrencyID,$toCurrencyID,$cordobasPorDolar,$defaultCurrencyID,$externalCurrencyID){
		$amount = (float)$amount;
		if($fromCurrencyID == $toCurrencyID)
			return $amount;

		$t = $this->normalizarTasaCordobaPorDolar($cordobasPorDolar);
		if($fromCurrencyID == $defaultCurrencyID && $toCurrencyID == $externalCurrencyID)
			return round($amount / $t,2);
		if($fromCurrencyID == $externalCurrencyID && $toCurrencyID == $defaultCurrencyID)
			return round($amount * $t,2);

		throw new \Exception("CONVERSION DE MONEDA NO SOPORTADA: ".$fromCurrencyID." -> ".$toCurrencyID);
	}

	/**
	 * Guarda la tasa de cambio de una fecha con la convencion unica del sistema:
	 * (externa -> defecto) = T  y  (defecto -> externa) = 1/T, ambas con 8 decimales.
	 * Acepta el valor en cualquier convencion (36.6243 o 0.0273041) y lo normaliza.
	 * Unico punto de escritura de tb_exchange_rate (rango, CSV y descarga del BCN).
	 * @param int    $companyID compania
	 * @param string $fecha     yyyy-mm-dd
	 * @param float  $valor     tasa en cualquier convencion
	 * @return float T guardada (unidades de moneda por defecto por 1 de la externa)
	 */
	function guardarTasaCambio($companyID,$fecha,$valor){
		$ExchangeRate_Model 	= new ExchangeRate_Model();
		$objDefault				= $this->getCurrencyDefault($companyID);
		$objExternal			= $this->getCurrencyExternal($companyID);
		if(!$objDefault || !$objExternal)
			throw new \Exception("NO EXISTE LA MONEDA POR DEFECTO O LA MONEDA EXTERNA");
		if($objDefault->currencyID == $objExternal->currencyID)
			throw new \Exception("LA MONEDA EXTERNA NO PUEDE SER IGUAL A LA MONEDA POR DEFECTO, REVISE LOS PARAMETROS ACCOUNTING_CURRENCY_NAME_FUNCTION Y ACCOUNTING_CURRENCY_NAME_EXTERNAL");

		$fecha					= substr((string)$fecha,0,10);
		$t						= round($this->normalizarTasaCordobaPorDolar($valor),8);
		$filas					= array(
			array($objExternal->currencyID,	$objDefault->currencyID,	$t),
			array($objDefault->currencyID,	$objExternal->currencyID,	round(1/$t,8))
		);

		foreach($filas as $fila)
		{
			//Arreglo nuevo en cada fila para no arrastrar datos de la iteracion anterior
			$objRow = $ExchangeRate_Model->get_rowByPK($companyID,$fecha,$fila[0],$fila[1]);
			if($objRow)
			{
				$ExchangeRate_Model->update_app_posme($companyID,$fecha,$fila[0],$fila[1],array("ratio" => $fila[2]));
			}
			else
			{
				$ExchangeRate_Model->insert_app_posme(array(
					"companyID"			=> $companyID,
					"date"				=> $fecha,
					"currencyID"		=> $fila[0],
					"targetCurrencyID"	=> $fila[1],
					"ratio"				=> $fila[2]
				));
			}
		}

		return $t;
	}

	/**
	 * Tasa de compra y de venta de una fecha (para mostrar en pantallas de caja, compras, etc.).
	 * tasa = T (C$ por US$); compra = T - ACCOUNTING_EXCHANGE_PURCHASE; venta = T + ACCOUNTING_EXCHANGE_SALE.
	 * @param int    $companyID compania
	 * @param string $fecha     yyyy-mm-dd
	 * @return array ["tasa" => T, "compra" => float, "venta" => float]
	 */
	function getTasaCompraVenta($companyID,$fecha){
		$core_web_parameter		= new core_web_parameter();
		$t						= $this->getCordobasPorDolar($companyID,$fecha);
		$objPurchase			= $core_web_parameter->getParameter("ACCOUNTING_EXCHANGE_PURCHASE",$companyID);
		$objSale				= $core_web_parameter->getParameter("ACCOUNTING_EXCHANGE_SALE",$companyID);
		$compra					= $objPurchase ? (float)$objPurchase->value : 0;
		$venta					= $objSale ? (float)$objSale->value : 0;

		return array(
			"tasa"		=> $t,
			"compra"	=> round($t - $compra,8),
			"venta"		=> round($t + $venta,8)
		);
	}

}
?>