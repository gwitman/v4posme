<?php
//posme:2023-02-27
namespace App\Controllers;

use Exception;
class app_cxc_report extends _BaseController {
	
   
	function index($dataViewID = null)
	{	
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			
				$parentMenuElementID 	= $this->core_web_permission->getElementID(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
			}	
			
			
			//Obtener la Lista de Reportes
			$dataMenu["menuRenderBodyReport"] 	
									= $this->core_web_menu->render_menu_body_report($dataSession["company"],$dataSession["menuBodyReport"],$parentMenuElementID);
									
			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_cxc_report/view_head');//--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_cxc_report/view_body',$dataMenu);//--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_cxc_report/view_script');//--finview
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
	function document_contract(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$documentNumber		= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
				
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$documentNumber		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"documentNumber");//--finuri	
			$view_name 			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewname");//--finuri	
			$view_name			= $view_name === "" ?  false : $view_name;	
		
				
			if(!($viewReport && $documentNumber)){
				//Renderizar Resultado 
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/document_contract/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/document_contract/view_body');//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/document_contract/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter			= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				$objPropietaryID		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_ID",$companyID);
				$objPropietaryName		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_NAME",$companyID);
				$objPropietaryAddress	= $this->core_web_parameter->getParameter("CORE_PROPIETARY_ADDRESS",$companyID);
				$objPropietaryTitle		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_TITLE",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_document_contract(?,?,?,?);";
				$objData		= $this->Bd_Model->executeRender(
					$query,
					[$companyID,$tocken,$userID,$documentNumber]
				);			
				
				if(isset($objData)){
					$objDataResult["objFirstDetail"]			= $objData[0];
				}
				else{
					$objDataResult["objFirstDetail"]			= NULL;
				}
				
				//Montos del pagare en la moneda que indica el parametro CXC_PAGARE_CURRENCY
				if($objDataResult["objFirstDetail"] != NULL)
				$objDataResult["objPagare"]					= $this->getPagareCurrency($companyID,$objDataResult["objFirstDetail"]);
				
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objPropietaryID"]			= $objPropietaryID;
				$objDataResult["objPropietaryName"]			= $objPropietaryName;
				$objDataResult["objPropietaryAddress"]		= $objPropietaryAddress;
				$objDataResult["objPropietaryTitle"] 		= $objPropietaryTitle;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_document_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				
				
				if($objDataResult["objFirstDetail"] != NULL)
				{
					if($objCompany->type == "fn_blandon")
						return view("app_cxc_report/document_contract/view_a_disemp_fnblandon",$objDataResult);//--finview-r
					if($view_name == "view_a_disemp_provider")
						return view("app_cxc_report/document_contract/view_a_disemp_provider",$objDataResult);//--finview-r
					else if($view_name == "view_a_disemp_protocolo")
						return view("app_cxc_report/document_contract/view_a_disemp_protocolo",$objDataResult);//--finview-r
					else if($view_name == "view_a_disemp_testimonio")
						return view("app_cxc_report/document_contract/view_a_disemp_testimonio",$objDataResult);//--finview-r
					else if($view_name == "view_a_disemp_producto")
						return view("app_cxc_report/document_contract/view_a_disemp_producto",$objDataResult);//--finview-r
					else if ($objCompany->flavorID == 380 /*cliente: gbt*/ )
						return view("app_cxc_report/document_contract/view_a_disemp_gbt",$objDataResult);//--finview-r
					else if ($objCompany->type == "loza" /*cliente: loza*/ )
						return view("app_cxc_report/document_contract/view_a_disemp_loza",$objDataResult);//--finview-r
					else
						return view("app_cxc_report/document_contract/view_a_disemp",$objDataResult);//--finview-r
				}
				else{
					show_error("NO ACCESO..." ,500 ); 
				}
				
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
		    
		    log_message("error", "[".get_class($this)."] ".$ex->getLine()." ".$ex->getMessage());
		    
		    
		    return $resultView;
		}
	}
	/**
	 * Calcula los montos del pagare en la moneda configurada en CXC_PAGARE_CURRENCY:
	 * LOCAL = moneda local, DOLARIZAR = moneda externa, RESPETAR = moneda de la factura.
	 * Sin el parametro se presenta en dolares, como ha funcionado siempre.
	 * @param int   $companyID
	 * @param array $objDetail fila de pr_cxc_get_report_document_contract (cuota y montoCuotaLocal van en la moneda de la factura)
	 * @return array isLocal, simbol, monto, montoCuota, tipoCambio
	 */
	private function getPagareCurrency($companyID,$objDetail){
		$objCurrencyLocal		= $this->core_web_currency->getCurrencyDefault($companyID);
		$objCurrencyExternal	= $this->core_web_currency->getCurrencyExternal($companyID);
		$objCurrencyDocument	= $this->core_web_currency->getCurrencyName($objDetail["currencyName"]);
		
		$objParameter			= $this->core_web_parameter->getParameterCached("CXC_PAGARE_CURRENCY",$companyID);
		$type					= $objParameter ? strtoupper(trim($objParameter->value)) : "DOLARIZAR";
		
		if($type == "LOCAL")
			$objCurrency		= $objCurrencyLocal;
		else if($type == "RESPETAR")
			$objCurrency		= $objCurrencyDocument;
		else
			$objCurrency		= $objCurrencyExternal;
		
		//Tasa con que se emitio la factura; si no la tiene, la del dia del documento
		$objDocument			= $this->Customer_Credit_Document_Model->get_rowByDocumentNumber($companyID,$objDetail["documentNumber"]);
		if($objDocument && (float)$objDocument->exchangeRate > 0 && (float)$objDocument->exchangeRate != 1)
			$tipoCambio			= $this->core_web_currency->normalizarTasaCordobaPorDolar($objDocument->exchangeRate);
		else
			$tipoCambio			= $this->core_web_currency->getCordobasPorDolar($companyID,$objDocument ? $objDocument->dateOn : $objDetail["createdOn"]);
		
		$isLocal				= $objCurrency->currencyID == $objCurrencyLocal->currencyID;
		$result					= array(
			"isLocal"		=> $isLocal,
			"simbol"		=> $isLocal ? $objCurrencyLocal->simbol : "US$",
			"tipoCambio"	=> $tipoCambio
		);
		foreach(array("monto" => "cuota","montoCuota" => "montoCuotaLocal") as $key => $field)
			$result[$key]		= $this->core_web_currency->convertirMoneda($objDetail[$field],$objCurrencyDocument->currencyID,$objCurrency->currencyID,$tipoCambio,$objCurrencyLocal->currencyID,$objCurrencyExternal->currencyID);
		
		return $result;
	}
	function document_credit(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$documentNumber		= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$documentNumber		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"documentNumber");//--finuri	
			$view_name			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewname");//--finuri	
			$view_name			= $view_name === "" ?  false : true;	
			 
			
				
			if(!($viewReport && $documentNumber)){
				//Renderizar Resultado 
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/document_credit/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/document_credit/view_body');//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/document_credit/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter			= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				$objParameterBank		= $this->core_web_parameter->getParameter("CXC_ACCOUNT_BANK",$companyID);
				$objPropietaryName		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_NAME",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Monedas
				$objListCurrency	= $this->Currency_Model->getList();
				//Get Datos
				$query			= "CALL pr_cxc_get_report_document_credit(?,?,?,?);";
				
				
				$objData		= $this->Bd_Model->executeRender(
					$query,
					[$companyID,$tocken,$userID,$documentNumber]
				);
				
				if(isset($objData)){
					
					$objDataResult["objDetail"]					= $objData;
					$objDataResult["objFirstDetail"]			= $objData[0];
					$objDataResult["objFirstDetail"]["TotalPrincipal"]			= array_sum(array_column($objDataResult["objDetail"], 'capital'));   
					$objDataResult["objFirstDetail"]["TotalInteres"]			= array_sum(array_column($objDataResult["objDetail"], 'interest'));   
					$objDataResult["objFirstDetail"]["Total"]					= $objDataResult["objFirstDetail"]["TotalPrincipal"] + $objDataResult["objFirstDetail"]["TotalInteres"];
				}
				else{
					$objDataResult["objDetail"]					= NULL;
					$objDataResult["objFirstDetail"]			= NULL;
				}
				
				//Simbolo de la moneda de la factura
				$objDataResult["objCurrencySimbol"]			= "";
				foreach($objListCurrency as $objCurrency){
					if(isset($objDataResult["objFirstDetail"]["currencyName"]) && $objCurrency->name == $objDataResult["objFirstDetail"]["currencyName"])
						$objDataResult["objCurrencySimbol"]	= $objCurrency->simbol;
				}
				
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objParameterBank"] 			= $objParameterBank;				
				$objDataResult["objPropietaryName"] 		= $objPropietaryName;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_document_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				if($objCompany->type == "fn_blandon")
					return view("app_cxc_report/document_credit/view_a_disemp_fnblandon",$objDataResult);//--finview-r
				if($objCompany->type == "corea")
					return view("app_cxc_report/document_credit/view_a_disemp_corea",$objDataResult);//--finview-r
				else if($view_name)
					return view("app_cxc_report/document_credit/view_a_disemp_fidlocal",$objDataResult);//--finview-r
				else
					return view("app_cxc_report/document_credit/view_a_disemp",$objDataResult);//--finview-r
				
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
		    
		    log_message("error", "[".get_class($this)."] ".$ex->getLine()." ".$ex->getMessage());
		    
		    
		    return $resultView;
		    
		}
	}
	function customer_detail_invoice_printer()
	{
		try{ 
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
			
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
			$customerNumber				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"customerNumber");//--finuri
			//El modelo recibe el codigo dentro de la consulta: se quitan comillas y barras
			$customerNumber				= str_replace(array("'",'"',"\\"),"",urldecode((string)$customerNumber));
			$companyID 					= $dataSession["user"]->companyID;		
			$branchID 					= $dataSession["user"]->branchID;		
			$roleID 					= $dataSession["role"]->roleID;		
			
			
			//Get Component
			$objComponent	        = $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			$objParameter	        = $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			$objParameterTelefono	= $this->core_web_parameter->getParameter("CORE_PHONE",$companyID);
			$objCompany 			= $this->Company_Model->get_rowByPK($companyID);			
			
			
			//Get Documento					
			$datView["objDetail"]					= $this->Transaction_Master_Detail_Model->get_rowByEntityIDAndCreditPending($companyID,$customerNumber);
			$datView["Identifier"]					= $this->core_web_parameter->getParameter("CORE_COMPANY_IDENTIFIER",$companyID);
			
			
			//Generar Reporte
			$html = helper_reporte80mmTransactionMasterViewDetailCredit(
			    "Detalle de créditos pendientes",
			    $objCompany,
			    $objParameter,
			    $datView["objDetail"],
			    $objParameterTelefono
			);
			$this->dompdf->loadHTML($html);
			
			//1cm = 29.34666puntos
			//a4: 210 ancho x 297
			//a4: 21cm x 29.7cm
			//a4: 595.28puntos x 841.59puntos
			
			//$this->dompdf->setPaper('A4','portrait');
			//$this->dompdf->setPaper(array(0,0,234.76,6000));
			
			$this->dompdf->render();
			
			$objParameterShowLinkDownload	= $this->core_web_parameter->getParameter("CORE_SHOW_LINK_DOWNOAD",$companyID);
			$objParameterShowLinkDownload	= $objParameterShowLinkDownload->value;
			
			
			//visualizar
			$this->dompdf->stream("file.pdf", ['Attachment' => !$objParameterShowLinkDownload ]);
			exit;
			
			//descargar
			//$this->dompdf->stream();
			
			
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
	/**
	 * Arma el estado de cuenta por credito: situacion (al dia / atrasado), cuotas vencidas,
	 * monto para ponerse al dia, tiempo de atraso, proximas cuotas y ultimos pagos.
	 * Una cuota esta atrasada desde el dia siguiente a su vencimiento; la que vence hoy no lo esta.
	 * @param array  $listDocument     facturas de pr_cxc_get_report_customer_status
	 * @param array  $listAmortization cuotas de pr_cxc_get_report_customer_status
	 * @param array  $listPay          abonos de pr_cxc_get_report_customer_pay
	 * @param array  $listSimbol       simbolo por nombre de moneda
	 * @param string $today            fecha de corte yyyy-MM-dd
	 * @return array credits (con saldo), canceled (sin saldo) y totals (por moneda)
	 */
	private function getCustomerStatusSummary($listDocument,$listAmortization,$listPay,$listSimbol,$today){
		$result			= array("credits" => array(),"canceled" => array(),"totals" => array());
		$cuotasByDoc	= array();
		$paysByDoc		= array();
		foreach($listAmortization as $row)
			$cuotasByDoc[$row["documentNumber"]][]	= $row;
		foreach($listPay as $row)
			$paysByDoc[$row["reference1"]][]		= $row;
		
		$processed		= array();
		foreach($listDocument as $document){
			//El procedimiento repite la factura por cada linea de credito del cliente
			$documentNumber	= $document["documentNumber"];
			if(isset($processed[$documentNumber]))
				continue;
			$processed[$documentNumber]	= true;
			
			$cuotas			= isset($cuotasByDoc[$documentNumber]) ? $cuotasByDoc[$documentNumber] : array();
			usort($cuotas,function($a,$b){ return strcmp($a["dateApplyAmori"],$b["dateApplyAmori"]); });
			
			$credit			= array(
				"documentNumber"	=> $documentNumber,
				"documentOn"		=> $document["documentOn"],
				"note"				=> trim((string)$document["nota"]),
				"periodPay"			=> $document["periodPayDocument"],
				"currency"			=> (string)$document["moneda"],
				"simbol"			=> isset($listSimbol[$document["moneda"]]) ? $listSimbol[$document["moneda"]] : "",
				"amount"			=> (float)$document["amountDocument"],
				"total"				=> 0,
				"balance"			=> 0,
				"paid"				=> 0,
				"percent"			=> 0,
				"countTotal"		=> count($cuotas),
				"countPaid"			=> 0,
				"overdue"			=> array(),
				"overdueAmount"		=> 0,
				"overdueDays"		=> 0,
				"overdueMonths"		=> 0,
				"next"				=> array(),
				"lastDate"			=> $document["vencimientoUltimaCuota"],
				"pays"				=> isset($paysByDoc[$documentNumber]) ? $paysByDoc[$documentNumber] : array()
			);
			
			foreach($cuotas as $index => $row){
				$remaining			= round((float)$row["remainingAmori"],2);
				$share				= round((float)$row["shareAmori"],2);
				$credit["total"]	+= $share;
				if($remaining <= 0){
					$credit["countPaid"]++;
					continue;
				}
				
				$date				= substr($row["dateApplyAmori"],0,10);
				$cuota				= array(
					"number"		=> $index + 1,
					"date"			=> $date,
					"share"			=> $share,
					"paid"			=> max(0,$share - $remaining),
					"remaining"		=> $remaining,
					"days"			=> (int)date_diff(date_create($date),date_create($today))->format("%r%a")
				);
				$credit["balance"]	+= $remaining;
				if($cuota["days"] > 0){
					$credit["overdue"][]		= $cuota;
					$credit["overdueAmount"]	+= $remaining;
				}
				else
					$credit["next"][]			= $cuota;
			}
			
			//El atraso se mide desde la cuota vencida mas antigua
			if(count($credit["overdue"]) > 0){
				$interval					= date_diff(date_create($credit["overdue"][0]["date"]),date_create($today));
				$credit["overdueDays"]		= (int)$interval->days;
				$credit["overdueMonths"]	= $interval->y * 12 + $interval->m;
			}
			$credit["paid"]		= max(0,$credit["total"] - $credit["balance"]);
			$credit["percent"]	= $credit["total"] > 0 ? min(100,floor($credit["paid"] / $credit["total"] * 100)) : 0;
			
			//Un credito cancelado puede conservar centavos en sus cuotas: no es deuda
			if($document["statusDocument"] == "CANCELADO" || round($credit["balance"],2) <= 0){
				$result["canceled"][]	= $credit;
				continue;
			}
			$result["credits"][]		= $credit;
			
			$currency	= $credit["currency"];
			if(!isset($result["totals"][$currency]))
				$result["totals"][$currency]	= array("simbol" => $credit["simbol"],"balance" => 0,"overdueAmount" => 0,"overdueCount" => 0);
			$result["totals"][$currency]["balance"]			+= $credit["balance"];
			$result["totals"][$currency]["overdueAmount"]	+= $credit["overdueAmount"];
			$result["totals"][$currency]["overdueCount"]	+= count($credit["overdue"]);
		}
		return $result;
	}
	function customer_status(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$customerNumber		= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$customerNumber		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"customerNumber");//--finuri		
			$format				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"format");//--finuri
			
			//El procedimiento recibe los parametros concatenados: se quitan comillas y barras
			$customerNumber		= str_replace(array("'",'"',"\\"),"",urldecode((string)$customerNumber));
			
			//Sin rango de fechas: con inicio y fin iguales el procedimiento devuelve todos los creditos
			$startOn			= date("Y-m-d");
			$endOn				= $startOn;
				
				
			if(!($viewReport && $customerNumber)){
				
				//Renderizar Resultado 
				$objComponentItem			= $this->core_web_tools->getComponentIDBy_ComponentName("tb_item");
				if(!$objComponentItem)
				throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");
				
				$data["objComponentItem"]				= $objComponentItem;
				$data["objParameterCantidadItemPoup"]	= $this->core_web_parameter->getParameterValue("INVOICE_CANTIDAD_ITEM",$companyID);
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/customer_status/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/customer_status/view_body',$data);//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/customer_status/view_script',$data);//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 					= $dataSession["user"]->companyID;
				//Get Component
				$objComponent				= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter				= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Url de impresion
				$objParameterUrlImpresion				= $this->core_web_parameter->getParameter("CXC_URL_PRINT_BALANCE_CUSTOMER",$companyID);
				$objParameterUrlImpresionViewDetalle	= $this->core_web_parameter->getParameter("CXC_URL_PRINT_CUSTOMER_DETAIL",$companyID);
				
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_customer_status(?,?,?,?,?,?);";
				$objData		= $this->Bd_Model->executeRenderMultipleNative(
					$query,
					[$companyID,$tocken,$userID,$customerNumber,$startOn,$endOn]
				);			
				
				
				if(isset($objData[0])){
					$objDataResult["objClient"]				= $objData[0][0];
					$objDataResult["objLine"]				= $objData[1];
					$objDataResult["objDocument"]			= $objData[2];
					$objDataResult["objAmortization"]		= $objData[3];
				}
				else{
					$objDataResult["objClient"]				= NULL;
					$objDataResult["objLine"]				= NULL;
					$objDataResult["objDocument"]			= NULL;
					$objDataResult["objAmortization"]		= NULL;
				}
				
				$objDataResult["objParameterUrlImpresion"] 				= $objParameterUrlImpresion;
				$objDataResult["objParameterUrlImpresionViewDetalle"] 	= $objParameterUrlImpresionViewDetalle;
				$objDataResult["customerNumber"]						= $customerNumber;
				$objDataResult["objCompany"] 							= $objCompany;
				$objDataResult["objLogo"] 								= $objParameter;
				$objDataResult["objFirma"] 								= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_status" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 					= md5 ($objDataResult["objFirma"]);
				
				
				if(
					$objCompany->type=="agro_el_labrador" ||
					$objCompany->type=="agro_q_estacion" ||
					$objCompany->type=="agroQuimicoLaceiba"
				)
				{
					return view("app_cxc_report/customer_status/view_a_disemp_agro_el_labrador",$objDataResult);//--finview-r
				}
				
				//Pagos del cliente: si fallan, el estado de cuenta sale sin esa seccion
				$listPay		= array();
				try{
					$listPay	= $this->Bd_Model->executeRender(
						"CALL pr_cxc_get_report_customer_pay(?,?,?,?,?);",
						[$companyID,$tocken,$userID,$customerNumber,'0']
					);
				}
				catch(\Throwable $exPay){
					log_message("error","customer_status, pagos del cliente: ".$exPay->getMessage());
				}
				
				$listSimbol		= array();
				foreach($this->Currency_Model->getList() as $objCurrency)
					$listSimbol[$objCurrency->name]	= $objCurrency->simbol;
				
				//Logo en base64: sirve igual en pantalla y en el PDF
				$logoBase64		= "";
				$pathLogo		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameter->value;
				if($objParameter->value != "" && is_file($pathLogo)){
					$typeLogo	= strtolower(pathinfo($pathLogo, PATHINFO_EXTENSION));
					$logoBase64	= 'data:image/'.($typeLogo == "svg" ? "svg+xml" : $typeLogo).';base64,'.base64_encode(file_get_contents($pathLogo));
				}
				
				$objParameterPhone						= $this->core_web_parameter->getParameterCached("CORE_PHONE",$companyID);
				$objParameterIdentifier					= $this->core_web_parameter->getParameterCached("CORE_COMPANY_IDENTIFIER",$companyID);
				$objDataResult["companyPhone"]			= $objParameterPhone ? $objParameterPhone->value : "";
				$objDataResult["companyIdentifier"]		= $objParameterIdentifier ? $objParameterIdentifier->value : "";
				$objDataResult["logoBase64"]			= $logoBase64;
				$objDataResult["isPdf"]					= $format == "pdf";
				$objDataResult["objSummary"]			= $this->getCustomerStatusSummary(
					$objDataResult["objDocument"] ?: array(),
					$objDataResult["objAmortization"] ?: array(),
					$listPay ?: array(),
					$listSimbol,
					$startOn
				);
				
				//Producto de cada credito (ej. el lote), para que el cliente lo reconozca
				$objDataResult["listItemName"]			= array();
				foreach($this->Customer_Credit_Document_Model->get_rowItemNameByCustomerNumber($companyID,$customerNumber) as $objItem)
					$objDataResult["listItemName"][$objItem->documentNumber][]	= $objItem->itemName;
				
				$html	= view("app_cxc_report/customer_status/view_a_disemp",$objDataResult);
				if($format != "pdf")
					return $html;
				
				//PDF tamano A4 para enviarlo al cliente
				$this->dompdf->loadHTML($html);
				$this->dompdf->setPaper('A4','portrait');
				$this->dompdf->render();
				$this->dompdf->getCanvas()->page_text(500,812,"Página {PAGE_NUM} de {PAGE_COUNT}",$this->dompdf->getFontMetrics()->getFont("Helvetica"),8,array(0.42,0.45,0.5));
				$this->dompdf->stream("Estado_de_cuenta_".preg_replace('/[^A-Za-z0-9_-]/','',$customerNumber)."_".$startOn.".pdf",['Attachment' => true]);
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
	function movement_customer(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$customerNumber		= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$customerNumber		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"customerNumber");//--finuri		
				
				
			if(!($viewReport && $customerNumber )){
				
				//Renderizar Resultado 
				$data["objListCustomer"]	= $this->Customer_Model->get_rowByCompany($companyID);
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/movement_customer/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/movement_customer/view_body',$data);//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/movement_customer/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_movement_customer(?,?,?,?);";
				$objData		= $this->Bd_Model->executeRenderMultipleNative(
					$query,
					[$companyID,$tocken,$userID,$customerNumber]
				);			
				
				
				if(isset($objData))
				{					
					if(count($objData) >= 1 )
					$objDataResult["objClient"]				= $objData[0];				
					else 
					$objDataResult["objClient"]				= NULL;
				}
				else{					
					$objDataResult["objClient"]				= NULL;
				}
				
				
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_status" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
			
				
				if( ! is_null( $objDataResult["objClient"] ) )
					return view("app_cxc_report/movement_customer/view_a_disemp",$objDataResult);//--finview-r
				else 
					return "no hay datos...";
				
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
	function customer_credit(){
		try{ 
		
			$generateJson		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"generateJson");//--finuri			
			if($generateJson)
			{
				//MODO JSON: Sin autenticación, sin permisos, sin sesión
				$companyID		= APP_COMPANY;
				$branchID		= APP_BRANCH;
				$userID			= APP_USERADMIN;
			}
			else
			{
				//AUTENTICADO
				if(!$this->core_web_authentication->isAuthenticated())
				throw new \Exception(USER_NOT_AUTENTICATED);
				$dataSession		= $this->session->get();
			
				//PERMISOS SOBRE LAS FUNCIONES
				if(APP_NEED_AUTHENTICATION == true){				
					
					$permited = false;
					$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
					
					if(!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);
					
					$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
					if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ACCESS_FUNCTION);			
				}	
				
				$companyID		= $dataSession["user"]->companyID;
				$branchID		= $dataSession["user"]->branchID;
				$userID			= $dataSession["user"]->userID;
			}
								
			$viewReport			= false;
			$tocken				= '';
			 
			
			//Get Component
			$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			//Get Logo
			$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			//Get Company
			$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
			//Get Datos
			$query			= "CALL pr_cxc_get_report_customer_credit(?,?,?);";
			$objData		= $this->Bd_Model->executeRender(
				$query,
				[$userID,$tocken,$companyID]
			);			
			
			
			if(isset($objData))
			{	
				$objDataResult["objDetail"]					= $objData;
			}
			else{				
				$objDataResult["objDetail"]					= NULL;
			}
			
			$objDataResult["objCompany"] 				= $objCompany;
			$objDataResult["objLogo"] 					= $objParameter;
			
			
			
			$objDataResult["objFirma"] 					= "{companyID:}";
			$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
			
			
			//MODO JSON: Retornar solo datos en JSON
			if($generateJson){
				return $this->response->setJSON(array(
					'error' 	=> false,
					'message' 	=> SUCCESS,
					'data'		=> $objDataResult
				));
			}
			
			if($objCompany->type == "globalpro")
			return view("app_cxc_report/customer_credit/view_a_disemp_globalpro",$objDataResult);//--finview-r
			else
			return view("app_cxc_report/customer_credit/view_a_disemp",$objDataResult);//--finview-r
			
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
	function consulta_sin_riesgo_list(){
	    try{ 
		
		    
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
		    
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
			
				
								
			$viewReport			= false;
			$startOn			= false;
			$endOn				= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$startOn			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"startOn");//--finuri
			$endOn				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"endOn");//--finuri	
			
			if(!($viewReport && $startOn && $endOn )){
				
				//Renderizar Resultado 
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/consulta_sin_riesgo_list/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/consulta_sin_riesgo_list/view_body');//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/consulta_sin_riesgo_list/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{						
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_customer_sr_list(?,?,?,?,?);";
				$objData		= $this->Bd_Model->executeRender(
					$query,
					[$userID,$tocken,$companyID,$startOn,$endOn]
				);			
				
				if(isset($objData))
				$objDataResult["objDetail"]					= $objData;
				else
				$objDataResult["objDetail"]					= NULL;
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["startOn"] 					= $startOn;
				$objDataResult["endOn"] 					= $endOn;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				return view("app_cxc_report/consulta_sin_riesgo_list/view_a_disemp",$objDataResult);//--finview-r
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
	function LeerDatos($file){
		$fp 	= fopen($file, "rb");
		$datos 	= fread($fp, filesize($file));
		fclose($fp);
		return $datos;
	}
	function FillDatos($resultado){
		$datView		= null;
		$resultado 		= json_decode($resultado);
		$resultado		= $resultado->ObtenerRecordCrediticioResult;
		
		//Obtener Datos Generales
		$datView["Persona"] = $resultado->Persona;
		/*
		$resultado->Persona->NumeroDocumentoIdentidad;
		$resultado->Persona->NombreRazonSocial;
		*/
		
		if (!empty((array)$resultado->DatosContacto)) {
			$empty = "";
			
			
			//Obtener Datos de Direcciones
			if(!empty((array)$resultado->DatosContacto->DireccionesContacto))
			if(!empty((array)$resultado->DatosContacto->DireccionesContacto->DireccionContacto))
			{
			    $datView["Direcciones"]	= $resultado->DatosContacto->DireccionesContacto->DireccionContacto;
			    $datView["Direcciones"] = is_array($datView["Direcciones"]) ? $datView["Direcciones"] : array($datView["Direcciones"]);
			}
			
			/*
			$resultado->DatosContacto->DireccionesContacto->DireccionContacto[0]->Direccion;
			$resultado->DatosContacto->DireccionesContacto->DireccionContacto[0]->Departamento;
			$resultado->DatosContacto->DireccionesContacto->DireccionContacto[0]->Municipio;
			$resultado->DatosContacto->DireccionesContacto->DireccionContacto[0]->Referencia;
			*/
			
			//Obtener Datos de Telefonos
			if(!empty((array)$resultado->DatosContacto->TelefonosContacto))
			if(!empty((array)$resultado->DatosContacto->TelefonosContacto->TelefonoContacto)){
			    $datView["Telefonos"]	= $resultado->DatosContacto->TelefonosContacto->TelefonoContacto;
			    $datView["Telefonos"] = is_array($datView["Telefonos"]) ? $datView["Telefonos"] : array($datView["Telefonos"]);
			}
			/*
			$resultado->DatosContacto->TelefonosContacto->TelefonoContacto[0]->Telefono;
			$resultado->DatosContacto->TelefonosContacto->TelefonoContacto[0]->Referencia;
			*/
		}
		
		//Datos de Creditos Vigente
		if(isset($resultado->CreditosVigentes))
		if (!empty((array)$resultado->CreditosVigentes)) 
		if (!empty((array)$resultado->CreditosVigentes->OperacionDeCredito)) {
		    $datView["CreditosVigentes"]	= $resultado->CreditosVigentes->OperacionDeCredito;		
		    $datView["CreditosVigentes"]    = is_array($datView["CreditosVigentes"]) ? $datView["CreditosVigentes"] : array($datView["CreditosVigentes"]);
		}
		/*
		$resultado->CreditosVigentes->OperacionDeCredito[0]->NumeroCredito;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->Cuota;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->FechaReporte;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->Departamento;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->TipoCredito;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->FechaDesembolso;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->MontoAutorizado;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->PlazoMeses;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->FormaDePago;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->SaldoDeuda;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->EstadoOP;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->TipoObligacion;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->MontoVencido;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->AntiguedadMoraEnDias;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->TipoGarantia;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->FormaRecuperacion;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->Entidad;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->HistorialMora->HistoriaMora[0]->FechaReporte;
		$resultado->CreditosVigentes->OperacionDeCredito[0]->HistorialMora->HistoriaMora[0]->AntiguedadMoraEnDias;
		*/
		
		//Datos de Creditos Cancelados	
		if(isset($resultado->CreditosCancelados))
		if (!empty((array)$resultado->CreditosCancelados)) 
		if (!empty((array)$resultado->CreditosCancelados->OperacionDeCredito)) {
		    $datView["CreditosCancelados"]	= $resultado->CreditosCancelados->OperacionDeCredito;
		    $datView["CreditosCancelados"]  = is_array($datView["CreditosCancelados"]) ? $datView["CreditosCancelados"] : array($datView["CreditosCancelados"]);
		}
		/*
		$resultado->CreditosCancelados->OperacionDeCredito[0]->NumeroCredito;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->Cuota;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->FechaReporte;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->Departamento;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->TipoCredito;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->FechaDesembolso;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->MontoAutorizado;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->PlazoMeses;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->FormaDePago; 
		$resultado->CreditosCancelados->OperacionDeCredito[0]->SaldoDeuda;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->EstadoOP;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->TipoObligacion;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->MontoVencido;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->AntiguedadMoraEnDias;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->TipoGarantia;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->FormaRecuperacion;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->Entidad;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->HistorialMora->HistoriaMora[0]->FechaReporte;
		$resultado->CreditosCancelados->OperacionDeCredito[0]->HistorialMora->HistoriaMora[0]->AntiguedadMoraEnDias;
		*/
		
		//Tarjetas de Credito
		if(isset($resultado->TarjetasDeCredito))
		if(isset($resultado->TarjetasDeCredito))
		if (!empty((array)$resultado->TarjetasDeCredito->TarjetaDeCredito)) {
		    $datView["TarjetasDeCredito"]	= $resultado->TarjetasDeCredito->TarjetaDeCredito;
		    $datView["TarjetasDeCredito"]  = is_array($datView["TarjetasDeCredito"]) ? $datView["TarjetasDeCredito"] : array($datView["TarjetasDeCredito"]);
		}
		/*
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->NumeroTarjeta;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->Entidad;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->FechaReporte;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->FechaEmision;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->LimiteCredito;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->SaldoDeuda;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->CreditoDisponible;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->TipoTarjeta;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->TipoObligacion;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->MontoVencido;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->MoraEnDias;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->FormaRecuperacion;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->FechaDesembolso;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->MontoAutorizado;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->PlazoMeses;
		$resultado->TarjetasDeCredito->TarjetaDeCredito[0]->SaldoDeudaExtraFinanciamiento;
		*/
		
		//Historia de Consulta
		if (!empty((array)$resultado->Consultas)) 
		if (!empty((array)$resultado->Consultas->HistoriaConsulta)){ 
		    $datView["Consultas"]	= $resultado->Consultas->HistoriaConsulta;
		    $datView["Consultas"]   = is_array($datView["Consultas"]) ? $datView["Consultas"] : array($datView["Consultas"]);
		}
	
	
		/*
		$resultado->Consultas->HistoriaConsulta[0]->Entidad;
		$resultado->Consultas->HistoriaConsulta[0]->FechaConsulta;
		$resultado->Consultas->HistoriaConsulta[0]->Cantidad;
		*/	
		return $datView;
	}
	function consulta_sin_riesgo(){
	    try{ 
		
		    
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
		    
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
			
				
								
			$viewReport			= false;
			$fileName			= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$fileName			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"fileName");//--finuri			
			 
			$objComponentConsulta	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer_consultas_sin_riesgo");
			if(!$objComponentConsulta)
			throw new \Exception("00409 EL COMPONENTE 'tb_customer_consultas_sin_riesgo' NO EXISTE...");
			
			//Cargar Libreria
				
			
				
			
			if(!($viewReport && $fileName )){
				
				//Renderizar Resultado 
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/consulta_sin_riesgo/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/consulta_sin_riesgo/view_body');//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/consulta_sin_riesgo/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{						
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Leer Datos del Archivo
				$fileName                                       = PATH_FILE_OF_APP."/company_".$companyID."/component_".$objComponentConsulta->componentID."/".$fileName;
				$datos 											= $this->LeerDatos($fileName);	
				$datView										= $this->FillDatos($datos);
				$objDataResult["objDetail"]					    = $datView;
				$objDataResult["objCompany"] 				    = $objCompany;
				$objDataResult["objLogo"] 					    = $objParameter;
				$objDataResult["fileName"] 					    = $fileName;
				$objDataResult["objFirma"] 					    = "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		    = md5 ($objDataResult["objFirma"]);
				
				return view("app_cxc_report/consulta_sin_riesgo/view_a_disemp",$objDataResult);//--finview-r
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
	function customer_list(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			 
			
			//Cargar Libreria
				
			
				
				
			//Obtener el tipo de Comprobante
			$companyID 		= $dataSession["user"]->companyID;
			//Get Component
			$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			//Get Logo
			$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			//Get Company
			$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
			//Get Datos
			$query			= "CALL pr_cxc_get_report_customer_list(?,?,?);";
			$objData		= $this->Bd_Model->executeRender(
				$query,
				[$userID,$tocken,$companyID]
			);			
			
			if(isset($objData))
			$objDataResult["objDetail"]					= $objData;
			else
			$objDataResult["objDetail"]					= NULL;
		
			if(count($objDataResult["objDetail"]) <= 1500 )
			{			
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				
				if($objDataResult["objCompany"]->flavorID == 918 /*marcela*/)
				return view("app_cxc_report/customer_list/view_a_disemp_marcela",$objDataResult);//--finview-r
				else
				return view("app_cxc_report/customer_list/view_a_disemp",$objDataResult);//--finview-r
			}
			else 
			{
				$objParameterDeliminterCsv	 = $this->core_web_parameter->getParameter("CORE_CSV_SPLIT",$companyID);
				$objParameterDeliminterCsv	 = $objParameterDeliminterCsv->value;
				
				//Descargar Datos
				//file name 
				$filename = 'user_'.date('Ymd').'.csv'; 
				header("Content-Description: File Transfer"); 
				header("Content-Disposition: attachment; filename=$filename"); 
				header("Content-Type: application/csv; ");
				
	   
				// file creation 
				$file 	= fopen('php://output', 'w');
				$header = array(
					"Codigo"			,
					"Nombre"			,
					"Identificacion"	,
					"Telefono"			,
					"Email"				,
					"Moneda"			,
					"Balance"			,
					"Capital"			,
					"Interes"
				); 
				
				//Agregar cabecera
				fputcsv($file, $header,$objParameterDeliminterCsv);
				
				//Agregar fila
				foreach ($objDataResult["objDetail"] as $key=>$line){ 
						fputcsv($file,$line,$objParameterDeliminterCsv); 
				}
				
				//retonar
				fclose($file); 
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
	
	function interes_periodo(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
				
								
			$viewReport			= false;
			$startOn			= false;
			$endOn				= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$startOn			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"startOn");//--finuri
			$endOn				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"endOn");//--finuri	
				
			
			if(!($viewReport && $startOn && $endOn )){
				
				//Renderizar Resultado 
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/interes_periodo/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/interes_periodo/view_body');//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/interes_periodo/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{						
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_interes_periodo(?,?,?,?,?);";
				$objData		= $this->Bd_Model->executeRender(
					$query,
					[$userID,$tocken,$companyID,$startOn,$endOn]
				);			
				
				if(isset($objData))
				$objDataResult["objDetail"]					= $objData;
				else
				$objDataResult["objDetail"]					= NULL;
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["startOn"] 					= $startOn;
				$objDataResult["endOn"] 					= $endOn;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				return view("app_cxc_report/interes_periodo/view_a_disemp",$objDataResult);//--finview-r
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
	function proyection(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
				
								
			$viewReport			= false;
			$startOn			= false;
			$endOn				= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri
				
									
			//Obtener el tipo de Comprobante
			$companyID 		= $dataSession["user"]->companyID;
			//Get Component
			$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			//Get Logo
			$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			//Get Company
			$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
			//Get Datos
			$query			= "CALL pr_cxc_get_report_info_proyect(?,?,?);";
			
			$objData		= $this->Bd_Model->executeRender(
				$query,
				[$userID,$tocken,$companyID]
			);			
			
			if(isset($objData))
			$objDataResult["objDetail"]					= $objData;
			else
			$objDataResult["objDetail"]					= NULL;
			$objDataResult["objCompany"] 				= $objCompany;
			$objDataResult["objLogo"] 					= $objParameter;
			$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
			$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
			
			return view("app_cxc_report/proyection/view_a_disemp",$objDataResult);//--finview-r
		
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
	function pay(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$customerNumber		= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			$reference          = '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$customerNumber		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"customerNumber");//--finuri	
			$reference	        = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"reference");//--finuri	
				
			if(!($viewReport && $customerNumber )){
				
				//Renderizar Resultado 
				$data["objListCustomer"]	= $this->Customer_Model->get_rowByCompany($companyID);
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/pay/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/pay/view_body',$data);//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/pay/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_customer_status(?,?,?,?,?,?);";
				$objData01		= $this->Bd_Model->executeRenderMultipleNative(
					$query,
					[$companyID,$tocken,$userID,$customerNumber,'1900-01-01 00:00:00',helper_getDateTime()]
				);			
								
				$query			= "CALL pr_cxc_get_report_customer_pay(?,?,?,?,?);";
				$objData02		= $this->Bd_Model->executeRender(
					$query,
					[$companyID,$tocken,$userID,$customerNumber,$reference]
				);			
				
				if(isset($objData01[0])){
					$objDataResult["objClient"]				= $objData01[0][0];
					$objDataResult["objLine"]				= $objData01[1];
					$objDataResult["objDocument"]			= $objData01[2];
					$objDataResult["objAmortization"]		= $objData01[3];
					
					if(isset($objData02)){
					$objDataResult["objPayList"]			= $objData02;
					}
					else
					$objDataResult["objPayList"]			= NULL;
				}
				else{
					$objDataResult["objClient"]				= NULL;
					$objDataResult["objLine"]				= NULL;
					$objDataResult["objDocument"]			= NULL;
					$objDataResult["objAmortization"]		= NULL;
					$objDataResult["objPayList"]			= NULL;
				}
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_status" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				return view("app_cxc_report/pay/view_a_disemp",$objDataResult);//--finview-r
				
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
	function pay_by_invoice(){
		try{ 
								
			
			$invoiceNumber		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"invoiceNumber");//--finuri	
			$tocken				= "";
			
			//Obtener el tipo de Comprobante
			$companyID 		= APP_COMPANY;
			$userID			= APP_USERADMIN;
			$customerNumber	= "";
			
			//Get Component
			$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			//Get Logo
			$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			//Get Company
			$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
			
			
			$query			= "CALL pr_cxc_get_report_customer_pay_by_invoice(?,?,?,?,?);";
			$objData02		= $this->Bd_Model->executeRenderMultipleNative(
				$query,
				[$companyID,$tocken,$userID,$customerNumber,$invoiceNumber]
			);			
			
			if(isset($objData02[0])){
				
				$objDataResult["objClient"]				= $objData02[0][0];
				$objDataResult["objPayList"]			= $objData02[1];
				
			}
			else{
				$objDataResult["objClient"]				= NULL;
				$objDataResult["objLine"]				= NULL;
				$objDataResult["objDocument"]			= NULL;
				$objDataResult["objAmortization"]		= NULL;
				$objDataResult["objPayList"]			= NULL;
				
			}
			
			$objDataResult["objCompany"] 				= $objCompany;
			$objDataResult["objLogo"] 					= $objParameter;
			$objDataResult["objFirma"] 					= "{companyID:"  . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_status}";
			$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
			
			return view("app_cxc_report/pay_by_invoice/view_a_disemp",$objDataResult);//--finview-r
			
		
		}
		catch(\Exception $ex){
			echo print_r($ex->getMessage(),true);
			echo "</br>";
			echo print_r($ex->getLine(),true);
			//--if (empty($dataSession)) {
			//--	return redirect()->to(base_url("core_acount/login"));
			//--}
			//--
			//--$data["session"]   = $dataSession;
		    //--$data["exception"] = $ex;
		    //--$data["urlLogin"]  = base_url();
		    //--$data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    //--$data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    //--$resultView        = view("core_template/email_error_general",$data);
			//--
		    //--return $resultView;
		}
	}
	function collection_manager()
	{
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$employeeNumber		= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$urilEmployeeNumber = /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"employeeNumber");//--finuri					
			$employeeNumber		= $this->core_web_counter->getFillNumber($companyID,$branchID,"tb_employee",0,$urilEmployeeNumber);
			$startOn			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"startOn");//--finuri		
			$endOn				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"endOn");//--finuri		
				
			if(!($viewReport && $employeeNumber)){
				//Renderizar Resultado 
				$dataView["objListEmployer"]	= $this->Employee_Model->get_rowByCompanyID($companyID);
				$dataSession["message"]			= $this->core_web_notification->get_message();				
				$dataSession["head"]			= /*--inicio view*/ view('app_cxc_report/collection_manager/view_head',$dataView);//--finview
				$dataSession["body"]			= /*--inicio view*/ view('app_cxc_report/collection_manager/view_body',$dataView);//--finview
				$dataSession["script"]			= /*--inicio view*/ view('app_cxc_report/collection_manager/view_script',$dataView);//--finview
				$dataSession["footer"]			= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter			= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				$objPropietaryName		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_NAME",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_collection_manager(?,?,?,?,?,?);";
				log_message("error",print_r($employeeNumber,true));
				log_message("error",print_r($startOn,true));
				log_message("error",print_r($endOn,true));
				
				
				$objData		= $this->Bd_Model->executeRender(
					$query,
					[$userID,$tocken,$companyID,$employeeNumber,$startOn,$endOn]
				);			
				
				if(isset($objData)){
					$objDataResult["objDetail"]					= $objData;
					$objDataResult["objFirstDetail"]			= $objData[0];
				}
				else{
					$objDataResult["objDetail"]					= NULL;
					$objDataResult["objFirstDetail"]			= NULL;
				}
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objPropietaryName"] 		= $objPropietaryName;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_document_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				return view("app_cxc_report/collection_manager/view_a_disemp",$objDataResult);//--finview-r
				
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
	function exchange_rate(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			 
			
			//Cargar Libreria
				
			
				
				
			//Obtener el tipo de Comprobante
			$companyID 		= $dataSession["user"]->companyID;
			//Get Component
			$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			//Get Logo
			$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			//Get Company
			$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
			//Get Datos
			$query			= "CALL pr_cxc_get_report_exchange_rate(?,?,?);";
			$objData		= $this->Bd_Model->executeRender(
				$query,
				[$userID,$tocken,$companyID]
			);			
			
			if(isset($objData))
			$objDataResult["objDetail"]					= $objData;
			else
			$objDataResult["objDetail"]					= NULL;
			$objDataResult["objCompany"] 				= $objCompany;
			$objDataResult["objLogo"] 					= $objParameter;
			$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
			$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
			
			return view("app_cxc_report/exchange_rate/view_a_disemp",$objDataResult);//--finview-r
			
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
	function summary_credit(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			 
			
			//Cargar Libreria
				
			
				
				
			//Obtener el tipo de Comprobante
			$companyID 		= $dataSession["user"]->companyID;
			//Get Component
			$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			//Get Logo
			$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			//Get Company
			$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
			//Get Datos
			$query			= "CALL pr_cxc_get_report_summary_credit(?,?,?);";
			$objData		= $this->Bd_Model->executeRender(
				$query,
				[$userID,$tocken,$companyID]
			);			
			
			if(isset($objData))
			$objDataResult["objDetail"]					= $objData;
			else
			$objDataResult["objDetail"]					= NULL;
			$objDataResult["objCompany"] 				= $objCompany;
			$objDataResult["objLogo"] 					= $objParameter;
			$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
			$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
			
			return view("app_cxc_report/summary_credit/view_a_disemp",$objDataResult);//--finview-r
			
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
	
	function customer_list_real_estate(){
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$startOn			= false;
			$endOn				= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			
			$viewReport				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri
			$startOn				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"startOn");//--finuri
			$endOn					= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"endOn");//--finuri
			$showActivos			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"showActivos");//--finuri
			$warehouseID			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"warehouseID");//--finuri
			$subCategoryID			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"subCategoryID");//--finuri
			
			if(!($viewReport && $startOn && $endOn  )){
				
				//Renderizar Resultado 
				$dataSession["objListCategoryItem"]		= $this->Itemcategory_Model->getByCompany($companyID);
				$dataSession["objListWarehouse"]		= $this->Userwarehouse_Model->getRowByUserID($companyID,$userID);
				$dataSession["objListSubCategory"]		= $this->core_web_catalog->getCatalogAllItem("tb_customer","subCategoryID",$companyID);
				$dataSession["message"]					= $this->core_web_notification->get_message();
				$dataSession["head"]					= /*--inicio view*/ view('app_cxc_report/customer_list_real_estate/view_head');//--finview
				$dataSession["body"]					= /*--inicio view*/ view('app_cxc_report/customer_list_real_estate/view_body',$dataSession);//--finview
				$dataSession["script"]					= /*--inicio view*/ view('app_cxc_report/customer_list_real_estate/view_script');//--finview
				$dataSession["footer"]					= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			} 
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= 
								"
									SELECT 
										u.`Codigo`,
										u.`Contacto`,
										u.`Modificacion`,
										u.`Cliente`,
										u.`Sexo`,
										u.`Estado`,
										u.`Clasificacion`  ,
										u.`Categoria` ,
										u.`Presupuesto` ,
										u.`Telefono`,
										u.`Ubicacion Interes`,
										u.`Agente`,
										u.`Encuentra 24`,
										u.`Mensaje`,
										u.`Comentario 1`,
										u.`Comentario 2`,
										u.`Ubicacion`,
										u.`Forma de contacto`,
										u.`Email`,
										u.`Sub Categoria` 
									FROM 
										vw_cxc_customer_list_real_estate u 
									WHERE 
										u.Contacto between ? and ? and 
										u.subCategoryID = ? 
								";				
				$objData		= $this->Bd_Model->executeRender(
					$query,
					[$startOn,$endOn,$subCategoryID]
				);
				
				
				
				
				if(isset($objData)){
					$objDataResult["objDetail"]				= $objData;
				}
				else{
					$objDataResult["objDetail"]				= $objData;
				}
				
				
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objStartOn"] 				= $startOn;
				$objDataResult["objEndOn"] 					= $endOn;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_sales_get_report_sales_detail" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				return view("app_cxc_report/customer_list_real_estate/view_a_disemp",$objDataResult);//--finview-r
				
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
	
	
	function history_purchase_by_customer()
	{
		try{ 
		
			//AUTENTICADO
			if(!$this->core_web_authentication->isAuthenticated())
			throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();
		
			//PERMISOS SOBRE LAS FUNCIONES
			if(APP_NEED_AUTHENTICATION == true){				
				
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				
				if(!$permited)
				throw new \Exception(NOT_ACCESS_CONTROL);
				
				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),"index",URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
				throw new \Exception(NOT_ACCESS_FUNCTION);			
			}	
			
								
			$viewReport			= false;
			$customerNumber		= false;
			$companyID			= $dataSession["user"]->companyID;
			$branchID			= $dataSession["user"]->branchID;
			$userID				= $dataSession["user"]->userID;
			$tocken				= '';
			$reference          = '';
			
			$viewReport				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"viewReport");//--finuri	
			$customerNumber			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"customerNumber");//--finuri			
			$startOn				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"startOn");//--finuri
			$endOn					= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"endOn");//--finuri
			$transactionCausalName	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"transactionCausalName");//--finuri
			
			if(!($viewReport && $customerNumber &&  $startOn && $endOn )){
				
				//Renderizar Resultado 
				$data["objListCustomer"]	= $this->Customer_Model->get_rowByCompany($companyID);
				$dataSession["message"]		= $this->core_web_notification->get_message();
				$dataSession["head"]		= /*--inicio view*/ view('app_cxc_report/history_purchase_by_customer/view_head');//--finview
				$dataSession["body"]		= /*--inicio view*/ view('app_cxc_report/history_purchase_by_customer/view_body',$data);//--finview
				$dataSession["script"]		= /*--inicio view*/ view('app_cxc_report/history_purchase_by_customer/view_script');//--finview
				$dataSession["footer"]		= "";			
				return view("core_masterpage/default_report",$dataSession);//--finview-r	
			}
			else{				
				
				//Obtener el tipo de Comprobante
				$companyID 		= $dataSession["user"]->companyID;
				//Get Component
				$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
				//Get Logo
				$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
				//Get Company
				$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
				//Get Datos
				$query			= "CALL pr_cxc_get_report_customer_status(?,?,?,?,?,?);";
				$objData01		= $this->Bd_Model->executeRenderMultipleNative(
					$query,
					[$companyID,$tocken,$userID,$customerNumber,'1900-01-01 00:00:00',helper_getDateTime()]
				);			
												
				$query			= "CALL pr_cxc_get_report_sales_customer(?,?,?,?,?,?,?);";
				//$objData02	= $this->Bd_Model->executeRender();
				$objData02		= $this->Bd_Model->executeRenderMultipleNative(
					$query,
					[$companyID,$tocken,$userID,$customerNumber,$startOn,$endOn,$transactionCausalName]
				);			
				
				if(isset($objData01[0])){
					$objDataResult["objClient"]				= $objData01[0][0];
					$objDataResult["objLine"]				= $objData01[1];
					$objDataResult["objDocument"]			= $objData01[2];
					$objDataResult["objAmortization"]		= $objData01[3];
					
					if(isset($objData02))
					{
						if(count($objData02) > 0 )
						{
							$objDataResult["objPayList"]			= $objData02[0];
							$objDataResult["objPayListSummary"]		= $objData02[1];
						}
						else 
						{
							$objDataResult["objPayList"]			= NULL;
							$objDataResult["objPayListSummary"]		= NULL;
						}
					}
					else
					{
						$objDataResult["objPayList"]			= NULL;
						$objDataResult["objPayListSummary"]		= NULL;
					}
				}
				else{
					$objDataResult["objClient"]				= NULL;
					$objDataResult["objLine"]				= NULL;
					$objDataResult["objDocument"]			= NULL;
					$objDataResult["objAmortization"]		= NULL;
					$objDataResult["objPayList"]			= NULL;
					$objDataResult["objPayListSummary"]		= NULL;
				}
				$objDataResult["objCompany"] 				= $objCompany;
				$objDataResult["objLogo"] 					= $objParameter;
				$objDataResult["objFirma"] 					= "{companyID:" . $dataSession["user"]->companyID . ",branchID:" . $dataSession["user"]->branchID . ",userID:" . $dataSession["user"]->userID . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_status" . ",ip:". $this->request->getIPAddress() . ",sessionID:" . session_id() .",agenteID:". $this->request->getUserAgent()->getAgentString() .",lastActivity:".  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}"  ;
				$objDataResult["objFirmaEncription"] 		= md5 ($objDataResult["objFirma"]);
				
				return view("app_cxc_report/history_purchase_by_customer/view_a_disemp",$objDataResult);//--finview-r
				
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
	
	
	
}
?>