<?php
//posme:2023-02-27
namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use CodeIgniter\Database\Exceptions\DatabaseException;

class app_invoice_survery extends _BaseController {


	
	function index(){	
		try{
			
			//Ininicializar Cache
			//$cache 				= Services::cache();
			//$this->cachePage( TIME_CACHE_APP );	
			
			$objComponent		= $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_survery");
			if(!$objComponent)
			throw new \Exception("00409 EL COMPONENTE 'tb_transaction_master_survery' NO EXISTE...");
			
			$key				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"key");//--finuri			
			$dataview["key"]	= $key;
			
			$companyID					= APP_COMPANY;
			$objCompany 				= $this->Company_Model->get_rowByPK(APP_COMPANY);
			if(empty($key) || $key == "" )
			{
				$key 				= $objCompany->type;
				$dataview["key"]	= $key;
			}

			$objListPrice 				= $this->List_Price_Model->getListPriceToApply($companyID);
			$dataview["objListItem"]	= $this->Item_Model->get_rowByItemReference1And_RealStateRoomBatchServices($objListPrice->listPriceID,$key);
			if(!$dataview["objListItem"])
			{
				$dataview["objListItem"]	= $this->Item_Model->get_rowByItemReference1And_RealStateRoomBatchServices($objListPrice->listPriceID,"");
			}
			
			//Buscar el colaborador
			$objColaborador				= $this->Employee_Model->get_rowByItemReference1($key);
			$dataView["objEmployeer"]	= $objColaborador;
			
			//Pasar la compania a la vista masterpage (para el tipo de comprador)
			$dataSession["objCompany"]							= $objCompany;

			//Obtener todos los prodcutos con el key
			$dataSession["head"]								= /*--inicio view*/ view('app_invoice_survery/index_head',$dataview);//--finview
			$dataSession["footer"]								= /*--inicio view*/ view('app_invoice_survery/index_footer',$dataview);//--finview
			$dataSession["body"]								= /*--inicio view*/ view('app_invoice_survery/index_body',$dataview);//--finview
			$dataSession["script"]								= /*--inicio view*/ view('app_invoice_survery/index_script',$dataview);//--finview
			return view("app_invoice_survery/default_masterpage",$dataSession);//--finview-r	
		}
		catch(\Exception $ex)
		{
			
		    $data["session"]   = null;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);    
		    $resultView        = view("core_template/email_error_general",$data);
		    return $resultView;
			
		}
	}	
	
	function insertElement(){
	
		try
		{
			
			//Obtener el key;
			$key					= $this->request->getPost("key");
			
			
			//Obtener datos
			$name						= $this->request->getPost("name");
			$phone						= $this->request->getPost("phone");
			$cedula						= $this->request->getPost("cedula");
			$direccion 					= $this->request->getPost("address");
			$buyerType					= $this->request->getPost("buyer_type"); //wholesale | retail | ""
			$listItem					= $this->request->getPost("itemID");
			$listQuantity				= $this->request->getPost("quantity");
			$listPrice					= $this->request->getPost("price");
			$listComboReference			= $this->request->getPost("combo_reference");
			$listCommentReference		= $this->request->getPost("comment_reference");

			//LOG: Variables de entrada
			log_message('debug', '[app_invoice_survery::insertElement] INICIO - Variables de entrada:');
			log_message('debug', '[app_invoice_survery::insertElement] key: ' . json_encode($key));
			log_message('debug', '[app_invoice_survery::insertElement] name: ' . json_encode($name));
			log_message('debug', '[app_invoice_survery::insertElement] phone: ' . json_encode($phone));
			log_message('debug', '[app_invoice_survery::insertElement] cedula: ' . json_encode($cedula));
			log_message('debug', '[app_invoice_survery::insertElement] address: ' . json_encode($direccion));
			log_message('debug', '[app_invoice_survery::insertElement] itemID (listItem): ' . json_encode($listItem));
			log_message('debug', '[app_invoice_survery::insertElement] quantity (listQuantity): ' . json_encode($listQuantity));
			log_message('debug', '[app_invoice_survery::insertElement] price (listPrice): ' . json_encode($listPrice));
			log_message('debug', '[app_invoice_survery::insertElement] combo_reference (listComboReference): ' . json_encode($listComboReference));
			log_message('debug', '[app_invoice_survery::insertElement] comment_reference (listCommentReference): ' . json_encode($listCommentReference));


			//Validar variables obligatorias del post
			$listRequired 	= array("key" => $key, "name" => $name, "phone" => $phone, "itemID" => $listItem, "quantity" => $listQuantity);
			$listLabel 		= array("key" => "Codigo del negocio", "name" => "Nombre", "phone" => "Telefono", "itemID" => "Productos", "quantity" => "Cantidad");
			$listMissing 	= array();
			$listMissingLbl	= array();
			foreach($listRequired as $fieldName => $fieldValue)
			{
				if(is_array($fieldValue) ? count($fieldValue) == 0 : trim((string)$fieldValue) === "")
				{
					$listMissing[] 		= $fieldName;
					$listMissingLbl[] 	= $listLabel[$fieldName];
				}
			}

			if(count($listMissing) > 0)
			{
				log_message('error', '[app_invoice_survery::insertElement] Datos incompletos, faltan: ' . implode(", ", $listMissing));
				throw new \Exception("LOS DATOS ESTAN INCOMPLETOS: " . implode(", ", $listMissingLbl));
			}


			//Buscar el colaborador
			$objColaborador	= $this->Employee_Model->get_rowByItemReference1($key);
			if(!$objColaborador)
			$objColaborador	= $this->Employee_Model->get_rowByItemReference1("");
			
			//Buscar el cliente
			$objCustomer	= $this->Customer_Model->get_rowByItemReference1($phone,$key);
			
			
			
			//Obtener el login
			$objUser 					= $this->core_web_authentication->get_UserBy_PasswordAndNickname(APP_USERDEFAULT_VALUE, APP_PASSWORDEFAULT_VALUE);
			$objCompany 				= $objUser["company"];
			$dataSession				= null;
			$dataSession["key"]			= $key;
			$dataSession['user'] 		= $objUser["user"];
            $dataSession['company'] 	= $objCompany;
            $dataSession['role'] 		= $objUser["role"];
			$companyID 					= APP_COMPANY;
			$branchID 					= APP_BRANCH;
			$roleID 					= $dataSession['role']->roleID;
			
			//Ingresar al cliente
			if(!$objCustomer)
			{
				$cus					= new \stdClass();
				$cus->companyID 		= APP_COMPANY;
                $cus->branchID 			= APP_BRANCH;
                $cus->entityID 			= 1; 
				$cus->location 			= $direccion;
				$cus->phoneNumber 		= $phone; 
				$cus->phone		 		= $phone; 
				$cus->firstName 		= $name; 
				$cus->lastName 			= $name; 
				$cus->identification 	= $cedula;
				$cus->reference1 		= $key;
				$cus->statusID 			= $this->core_web_workflow->getWorkflowInitStage("tb_customer","statusID",$companyID,$branchID,$roleID)[0]->workflowStageID;				
				$controller 			= new app_cxc_customer();
                $controller->initController($this->request, $this->response, $this->logger);				
				$controller->insertElementMobile($dataSession,$cus);
			}
			
			
			
			//Ingresar el transacion master
			$objComponentShare = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_survery");
            if (! $objComponentShare) {
                throw new \Exception("EL COMPONENTE 'tb_transaction_master_survery' NO EXISTE...");
            }
			
			$objComponentItem = $this->core_web_tools->getComponentIDBy_ComponentName("tb_item");
            if (! $objComponentItem) {
                throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");
            }
			
			
			$objCustomer	= $this->Customer_Model->get_rowByItemReference1($phone,$key);
			$transactionID 	= $this->core_web_transaction->getTransactionID($dataSession["user"]->companyID, "tb_transaction_master_survery", 0);
			$objT          	= $this->Transaction_Model->getByCompanyAndTransaction($dataSession["user"]->companyID, $transactionID);
			
			$objTM["companyID"]           = $companyID;
            $objTM["transactionID"]       = $transactionID;
            $objTM["branchID"]            = $branchID;
            $objTM["transactionNumber"]   = $this->core_web_counter->goNextNumber($dataSession["user"]->companyID, $dataSession["user"]->branchID, "tb_transaction_master_survery", 0);
            $objTM["transactionCausalID"] = $this->core_web_transaction->getDefaultCausalID($dataSession["user"]->companyID, $transactionID);
            $objTM["entityID"] 			  = $objCustomer[0]->entityID;
            $objTM["transactionOn"]     = date("Y-m-d H:m:s");
            $objTM["statusIDChangeOn"]  = date("Y-m-d H:m:s");
            $objTM["componentID"]       = $objComponentShare->componentID;
            $objTM["note"]              = "";
            $objTM["sign"]              = $objT->signInventory;
            $objTM["currencyID"]        = $this->core_web_currency->getCurrencyDefault($companyID)->currencyID;	
            $objTM["currencyID2"]       = $this->core_web_currency->getCurrencyExternal($dataSession["user"]->companyID)->currencyID;
            $objTM["exchangeRate"]      = $this->core_web_currency->getRatio($dataSession["user"]->companyID, date("Y-m-d"), 1, $objTM["currencyID2"], $objTM["currencyID"]);
            $objTM["reference1"]        = ($buyerType === "retail" || $buyerType === "wholesale") ? $buyerType : "";
            $objTM["reference2"]        = "";
            $objTM["reference3"]        = "";
            $objTM["reference4"]        = '';
            $objTM["statusID"]          = $this->core_web_workflow->getWorkflowInitStage("tb_transaction_master_survery", "statusID", $companyID, $branchID, $roleID)[0]->workflowStageID;
            $objTM["amount"]            = 0;
            $objTM["isApplied"]         = 0;
            $objTM["journalEntryID"]    = 0;
            $objTM["classID"]           = 0;
            $objTM["areaID"]            = 0;
            $objTM["priorityID"]        = 0;
            $objTM["sourceWarehouseID"] = null;
            $objTM["targetWarehouseID"] = null;
            $objTM["isActive"]          = 1;
            $this->core_web_auditoria->setAuditCreated($objTM, $dataSession, $this->request);

            //LOG: Antes de insertar el transaction master
            log_message('debug', '[app_invoice_survery::insertElement] objTM a insertar: ' . json_encode($objTM));

            $db = db_connect();
            $db->transException(true)->transStart();
            $transactionMasterID = $this->Transaction_Master_Model->insert_app_posme($objTM);

            //LOG: Resultado del insert master
            log_message('debug', '[app_invoice_survery::insertElement] transactionMasterID generado: ' . json_encode($transactionMasterID));
			
			
			//Crear la Carpeta para almacenar los Archivos del Documento
            $pathDocument = PATH_FILE_OF_APP . "/company_" . $companyID . "/component_" . $objComponentShare->componentID . "/component_item_" . $transactionMasterID;
            if (! file_exists($pathDocument)) {
                mkdir($pathDocument, 0700, true);
            }
			
			
			//Ingresar detalle
			$total 			= 0;
			$listResumen	= array(); //resumen de productos para el mensaje de WhatsApp
			if ($listItem) {

	
				foreach($listItem  as $key => $value)
				{					
					$itemID				 	= $listItem[$key];
					$quantity			 	= $listQuantity[$key];
					$price			 	 	= $listPrice[$key];

					//LOG: Detalle iteracion foreach
					log_message('debug', '[app_invoice_survery::insertElement] --- Detalle iteracion key=' . json_encode($key) . ' ---');
					log_message('debug', '[app_invoice_survery::insertElement] itemID=' . json_encode($itemID) . ' quantity=' . json_encode($quantity) . ' price=' . json_encode($price));

					//Validar existencia de indices para evitar "Undefined array key"
					$combo_reference  		= isset($listCommentReference[$itemID]) ? $listCommentReference[$itemID] : "";
					$coment_reference 		= isset($listComboReference[$itemID]) ? $listComboReference[$itemID] : "";

					if(!isset($listCommentReference[$itemID]))
						log_message('warning', '[app_invoice_survery::insertElement] listCommentReference no tiene el indice itemID=' . json_encode($itemID));
					if(!isset($listComboReference[$itemID]))
						log_message('warning', '[app_invoice_survery::insertElement] listComboReference no tiene el indice itemID=' . json_encode($itemID));

					log_message('debug', '[app_invoice_survery::insertElement] combo_reference=' . json_encode($combo_reference) . ' coment_reference=' . json_encode($coment_reference));

					if($quantity <= 0)
					{
						log_message('debug', '[app_invoice_survery::insertElement] Se omite item itemID=' . json_encode($itemID) . ' por quantity <= 0');
						continue;
					}
					
					$objTMD                        = null;
					$objTMD["companyID"]           = $objTM["companyID"];
					$objTMD["transactionID"]       = $objTM["transactionID"];
					$objTMD["transactionMasterID"] = $transactionMasterID;
					$objTMD["componentID"]         = $objComponentItem->componentID;
					$objTMD["componentItemID"]     = $itemID;
					$objTMD["quantity"]            = $quantity;
					$objTMD["unitaryCost"]         = 0;
					$objTMD["cost"]                = 0;

					$objTMD["unitaryPrice"]  = $price;
					$objTMD["unitaryAmount"] = $price;
					$objTMD["amount"]        = $price * $quantity;
					$objTMD["discount"]      = 0;
					$objTMD["promotionID"]   = 0;

					$objTMD["reference1"]                 = $coment_reference;
					$objTMD["reference2"]                 = $combo_reference;
					$objTMD["reference3"]                 = 0;
					$objTMD["catalogStatusID"]            = 0;
					$objTMD["inventoryStatusID"]          = 0;
					$objTMD["isActive"]                   = 1;
					$objTMD["quantityStock"]              = 0;
					$objTMD["quantiryStockInTraffic"]     = 0;
					$objTMD["quantityStockUnaswared"]     = 0;
					$objTMD["remaingStock"]               = 0;
					$objTMD["expirationDate"]             = null;
					$objTMD["inventoryWarehouseSourceID"] = null;
					$objTMD["inventoryWarehouseTargetID"] = null;
					$total 								  = $total + ($price * $quantity);

					//LOG: Detalle a insertar
					log_message('debug', '[app_invoice_survery::insertElement] objTMD a insertar: ' . json_encode($objTMD));
					$this->Transaction_Master_Detail_Model->insert_app_posme($objTMD);
					log_message('debug', '[app_invoice_survery::insertElement] Detalle insertado. total acumulado=' . json_encode($total));

					//Guardar la linea para el resumen del WhatsApp
					//(los nombres estan cruzados: $coment_reference trae el combo y $combo_reference el comentario)
					$objItemResumen	= $this->Item_Model->get_rowByPK($companyID, (int)$itemID);
					$listResumen[]	= array(
						"name"     => $objItemResumen ? $objItemResumen->name : "Producto " . (int)$itemID,
						"quantity" => $quantity,
						"amount"   => $price * $quantity,
						"combo"    => trim((string)$coment_reference),
						"comment"  => trim((string)$combo_reference)
					);

					
				}
            }
			
			
			$objTMNew["amount"] = $total;
            $this->Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objTMNew);

			
			
			if ($db->transStatus() !== false) {
				
				
				////Mandar mensjes por whatapp al cliente				
				$url				= base_url()."/app_invoice_survery/viewRegisterFormatoPaginaNormal80mmOpcion1/transactionID/".$objTM["transactionID"]."/transactionMasterID/".$transactionMasterID;
				$objCurrencyMsg		= $this->core_web_currency->getCurrencyDefault($companyID);
				$datosMensaje		= array(
					"companyName"       => $objCompany ? $objCompany->name : "",
					"transactionNumber" => $objTM["transactionNumber"],
					"buyerType"         => $buyerType,
					"name"              => $name,
					"phone"             => $phone,
					"cedula"            => $cedula,
					"address"           => $direccion,
					"currency"          => $objCurrencyMsg ? $objCurrencyMsg->simbol : "",
					"total"             => $total,
					"url"               => $url,
					"items"             => $listResumen
				);

				//Al cliente: se envia al telefono escrito en la encuesta (no al del cliente encontrado/generico)
				$this->core_web_whatsap->sendWhatsapp(
						APP_COMPANY,
						getNumberPhone(clearNumero($phone)),
						$this->buildMensajeWhatsappSurvery($datosMensaje, true),
						"evolution"
					);

				//Al colaborador
				$this->core_web_whatsap->sendWhatsapp(
						APP_COMPANY,
						getNumberPhone(clearNumero($objColaborador[0]->phoneNumber)),
						$this->buildMensajeWhatsappSurvery($datosMensaje, false),
						"evolution"
					);
				

				
                $db->transCommit();
				$dataSession["error"] 				= false;
				$dataSession["transactionNumber"] 	= $objTM["transactionNumber"];				
				$dataSession["message"] 			= getBahavioDB($dataSession["key"], 'app_invoice_survery', 'confirmacion', "Su pedido ya esta enproceso, le mantendremos informado.");
				return view("app_invoice_survery/result_body",$dataSession);//--finview-r	
                
            } else {
                $db->transRollback();
				$dataSession["error"] 				= true;		
				$dataSession["transactionNumber"] 	= "404";							
				$dataSession["message"] 			= "No fue posible procesar su orden.";
				return view("app_invoice_survery/result_body",$dataSession);//--finview-r	
            }
			
			
			
			
		}
		catch(\Exception $ex)
		{	
			//LOG: Error capturado con detalle de linea y archivo
			log_message('error', '[app_invoice_survery::insertElement] EXCEPCION: ' . $ex->getMessage() . ' | Linea: ' . $ex->getLine() . ' | Archivo: ' . $ex->getFile());
			log_message('error', '[app_invoice_survery::insertElement] TRACE: ' . $ex->getTraceAsString());

			$data["session"]   = null;
		    $data["exception"] = $ex;
		    $data["urlLogin"]  = base_url();
		    $data["urlIndex"]  = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   = base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        = view("core_template/email_error_general",$data);
			
		    echo $resultView;
		}		
		
	}

	/**
	 * Arma el mensaje de WhatsApp del pedido de la encuesta con formato de WhatsApp
	 * (*negrita*, _cursiva_): datos generales, resumen de productos, cantidad y link.
	 * No usa replaceSimbol porque este agrega <br /> y entidades HTML al texto.
	 * @param array $d          Datos del pedido (companyName, transactionNumber, buyerType, name, phone, cedula, address, currency, total, url, items)
	 * @param bool  $esCliente  true = mensaje al cliente, false = aviso al colaborador
	 * @return string
	 */
	private function buildMensajeWhatsappSurvery($d, $esCliente)
	{
		$linea		= "\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}\u{2501}";
		$moneda		= trim((string)$d["currency"]);
		$moneda		= $moneda == "" ? "" : $moneda . " ";
		$tipo		= $d["buyerType"] === "wholesale" ? "Mayorista" : ($d["buyerType"] === "retail" ? "Detalle" : "");
		$fmtCant	= function($q){ $q = (float)$q; return $q == floor($q) ? number_format($q, 0) : number_format($q, 2); };

		$m   = array();
		if($esCliente)
		{
			$m[] = "\u{1F6D2} *PEDIDO RECIBIDO*";
			$m[] = $linea;
			$m[] = "Hola *" . trim($d["name"]) . "*, gracias por su pedido" . (trim($d["companyName"]) != "" ? " en *" . trim($d["companyName"]) . "*" : "") . ".";
		}
		else
		{
			$m[] = "\u{1F514} *NUEVA ORDEN DE PEDIDO*";
			$m[] = $linea;
			$m[] = "Se registro un nuevo pedido desde la encuesta.";
		}
		$m[] = "";
		$m[] = "\u{1F4C4} *Pedido:* #" . $d["transactionNumber"];
		$m[] = "\u{1F4C5} *Fecha:* " . date("Y-m-d h:i A");
		if($tipo != "")
		$m[] = "\u{1F3F7}\u{FE0F} *Tipo de compra:* " . $tipo;

		//Datos generales
		$m[] = "";
		$m[] = "\u{1F464} *DATOS GENERALES*";
		$m[] = "\u{2022} *Nombre:* " . trim($d["name"]);
		$m[] = "\u{2022} *Tel\u{00E9}fono:* " . trim($d["phone"]);
		if(trim((string)$d["cedula"]) != "")
		$m[] = "\u{2022} *C\u{00E9}dula:* " . trim($d["cedula"]);
		if(trim((string)$d["address"]) != "")
		$m[] = "\u{2022} *Direcci\u{00F3}n:* " . trim($d["address"]);

		//Resumen del pedido
		$unidades = 0;
		$m[] = "";
		$m[] = "\u{1F4E6} *RESUMEN DEL PEDIDO*";
		foreach($d["items"] as $i => $it)
		{
			$unidades += (float)$it["quantity"];
			$m[] = ($i + 1) . ". *" . trim($it["name"]) . "*";
			$m[] = "    " . $fmtCant($it["quantity"]) . " x " . $moneda . number_format((float)$it["amount"] / max((float)$it["quantity"], 0.0001), 2) . " = *" . $moneda . number_format((float)$it["amount"], 2) . "*";
			if($it["combo"] != "")
			$m[] = "    _Opci\u{00F3}n: " . $it["combo"] . "_";
			if($it["comment"] != "")
			$m[] = "    _Nota: " . $it["comment"] . "_";
		}

		//Totales
		$m[] = $linea;
		$m[] = "\u{1F522} *Productos solicitados:* " . count($d["items"]) . " (" . $fmtCant($unidades) . " unidades)";
		$m[] = "\u{1F4B0} *Total:* " . $moneda . number_format((float)$d["total"], 2);
		$m[] = $linea;

		//Link
		$m[] = "";
		$m[] = "\u{1F517} *" . ($esCliente ? "Ver su pedido" : "Ver la orden") . ":*";
		$m[] = $d["url"];
		$m[] = "";
		$m[] = $esCliente
			? "\u{23F3} Su pedido est\u{00E1} siendo procesado, le mantendremos informado. \u{00A1}Gracias por su preferencia!"
			: "\u{26A1} Favor dar seguimiento a esta orden.";

		return implode("\n", $m);
	}

    function viewRegisterFormatoPaginaNormal80mmOpcion1(){
		try{ 
			
			
			$transactionID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"transactionID");//--finuri			
			$transactionMasterID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"transactionMasterID");//--finuri				
			$companyID 					= APP_COMPANY;	
			
			
			
			//Get Component
			$objComponent	        = $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			$objParameter	        = $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO",$companyID);
			$objParameterTelefono	= $this->core_web_parameter->getParameter("CORE_PHONE",$companyID);
			$objParameterRuc	    = $this->core_web_parameter->getParameter("CORE_COMPANY_IDENTIFIER",$companyID);
			$objParameterRuc        = $objParameterRuc->value;
			$objCompany 			= $this->Company_Model->get_rowByPK($companyID);			
			$spacing 				= 0.5;
			
			//Get Documento					
			$datView["objTM"]	 					= $this->Transaction_Master_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);			
			$datView["objTMI"]						= $this->Transaction_Master_Info_Model->get_rowByPK($companyID,$transactionID,$transactionMasterID);
			$datView["objTMD"]						= $this->Transaction_Master_Detail_Model->get_rowByTransaction($companyID,$transactionID,$transactionMasterID);						
			$datView["Identifier"]					= $this->core_web_parameter->getParameter("CORE_COMPANY_IDENTIFIER",$companyID);
			$datView["objBranch"]					= $this->Branch_Model->get_rowByPK($datView["objTM"]->companyID,$datView["objTM"]->branchID);
			$datView["objStage"]					= $this->core_web_workflow->getWorkflowStage("tb_transaction_master_billing","statusID",$datView["objTM"]->statusID,$companyID,$datView["objTM"]->branchID,APP_ROL_SUPERADMIN);			
			$datView["objCustumer"]					= $this->Customer_Model->get_rowByEntity($companyID,$datView["objTM"]->entityID);
			$datView["objCurrency"]					= $this->Currency_Model->get_rowByPK($datView["objTM"]->currencyID);
			$datView["objCustumer"]					= $this->Customer_Model->get_rowByEntity($companyID,$datView["objTM"]->entityID);
			$datView["objNatural"]					= $this->Natural_Model->get_rowByPK($companyID,$datView["objCustumer"]->branchID,$datView["objCustumer"]->entityID);
			$datView["tipoCambio"]					= round($datView["objTM"]->exchangeRate + $this->core_web_parameter->getParameter("ACCOUNTING_EXCHANGE_SALE",$companyID)->value,2);			
			$prefixCurrency 						= $datView["objCurrency"]->simbol." "; 
			
			//Tipo de comprador (guardado en reference1). En modo detalle no se muestran precios.
			$isRetailBuyer							= (isset($datView["objTM"]->reference1) && $datView["objTM"]->reference1 === "retail");
			
		
			//Configurar Detalle Header
			$confiDetalleHeader = array();
			$row = array(
				"style"		=>"text-align:left;width:auto",
				"colspan"	=>'1',
				"prefix"	=>'',
				
				
				"style_row_data"		=>"text-align:left;width:auto",
				"colspan_row_data"		=>'1',
				"prefix_row_data"		=>'',
				"nueva_fila_row_data"	=>1
			);
			array_push($confiDetalleHeader,$row);
			
			$row = array(
				"style"		=>"text-align:left;width:50px",
				"colspan"	=>'1',
				"prefix"	=>'',
				
				"style_row_data"		=>"text-align:right;width:auto",
				"colspan_row_data"		=>'1',
				"prefix_row_data"		=>'',
				"nueva_fila_row_data"	=>0
			);
			array_push($confiDetalleHeader,$row);
			
			
			$row = array(
				"style"		=>"text-align:right;width:90px",
				"colspan"	=>'1',
				"prefix"	=>$datView["objCurrency"]->simbol,
				
				"style_row_data"		=>"text-align:right;width:90px",
				"colspan_row_data"		=>'1',
				"prefix_row_data"		=>"",
				"nueva_fila_row_data"	=>0
			);
			array_push($confiDetalleHeader,$row);
			
			
		    
		    $detalle = array();		    
		    if($isRetailBuyer)
		    {
		    	//Comprador de detalle: solo se muestra la cantidad, sin precios
		    	$row = array("CANT", '', "");
		    }
		    else
		    {
		    	$row = array("CANT", 'PREC', "TOTAL");
		    }
		    array_push($detalle,$row);
		    
		    
			foreach($datView["objTMD"] as $detail_){
				$row = array(
					$detail_->barCode." ".$detail_->itemName." ".$detail_->reference1." ".$detail_->reference2. " ". strtolower($detail_->skuFormatoDescription)."-comand-new-row",  				
					"none",
					"none"
				);
			    array_push($detalle,$row);
				
				if($isRetailBuyer)
				{
					//Solo cantidad, ocultamos precio y total (la informacion se guarda igual en BD)
				    $row = array(					
						sprintf("%01.2f",round($detail_->quantity,2)), 					
						"",
						""					
					);
				}
				else
				{
				    $row = array(					
						sprintf("%01.2f",round($detail_->quantity,2)), 					
						sprintf("%01.2f",round($detail_->unitaryPrice,2)),
						"C$ ".sprintf("%01.2f",round($detail_->amount,2))					
					);
				}
			    array_push($detalle,$row);
			}
			
			
			//Generar Reporte
			$html = helper_reporte80mmTransactionMasterSurvery(
			    "FACTURA",
			    $objCompany,
			    $objParameter,
			    $datView["objTM"],
			    $datView["objNatural"],
			    $datView["objCustumer"],
			    $datView["tipoCambio"],
			    $datView["objCurrency"],
			    $datView["objTMI"],
			    $confiDetalleHeader,
			    $detalle,
			    $objParameterTelefono, /*telefono*/
			    $objParameterRuc, /*ruc*/
			    !$isRetailBuyer /*mostrar total: false para comprador de detalle*/
			);
			
			$this->dompdf->loadHTML($html);
			
			
			//1cm = 29.34666puntos
			//a4: 210 ancho x 297
			//a4: 21cm x 29.7cm
			//a4: 595.28puntos x 841.59puntos
			
			//$this->dompdf->setPaper('A4','portrait');
			//$this->dompdf->setPaper(array(0,0,234.76,6000));
			
			$this->dompdf->render();
			
			$objParameterShowLinkDownload		= $this->core_web_parameter->getParameter("CORE_SHOW_LINK_DOWNOAD",$companyID);
			$objParameterShowLinkDownload		= $objParameterShowLinkDownload->value;
			$objParameterShowDownloadPreview	= $this->core_web_parameter->getParameter("CORE_SHOW_DOWNLOAD_PREVIEW",$companyID);
			$objParameterShowDownloadPreview	= $objParameterShowDownloadPreview->value;
			$objParameterShowDownloadPreview	= $objParameterShowDownloadPreview == "true" ? true : false;
			
			$fileNamePut = "factura_".$transactionMasterID."_".date("dmYhis").".pdf";
			$path        = "./resource/file_company/company_".$companyID."/component_131/component_item_".$transactionMasterID."/".$fileNamePut;
				
				
			//Crear la Carpeta para almacenar los Archivos del Documento
			$documentoPath = PATH_FILE_OF_APP."/company_".$companyID."/component_131/component_item_".$transactionMasterID;						
			if (!file_exists($documentoPath))
			{
				mkdir($documentoPath, 0755, true);
				chmod($documentoPath, 0755);
			}
			
			
			file_put_contents(
				$path,
				$this->dompdf->output()					
			);						
			
			chmod($path, 644);
			
			if($objParameterShowLinkDownload == "true")
			{			
				echo "<a 
					href='".base_url()."/resource/file_company/company_".$companyID."/component_131/component_item_".$transactionMasterID."/".
					$fileNamePut."'>download factura</a>
				"; 				
			
			}
			else{			
				//visualizar		
				$timestamp 	= date("YmdHis") . "0"; // Resultado: 202505261134000
				$filename 	= "posme_" . $timestamp . ".pdf";							
				$this->dompdf->stream($filename, ['Attachment' => $objParameterShowDownloadPreview ]);
			}
			
			
			
			
		}
		catch(\Exception $ex){
		    
		    //$data["session"] = $dataSession;
			$data["session"] 	= null;
		    $data["exception"] 	= $ex;
		    $data["urlLogin"]  	= base_url();
		    $data["urlIndex"]  	= base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/"."index";
		    $data["urlBack"]   	= base_url()."/". str_replace("app\\controllers\\","",strtolower( get_class($this)))."/".helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
		    $resultView        	= view("core_template/email_error_general",$data);
		    
		    log_message("error", "[".get_class($this)."] ".$ex->getLine()." ".$ex->getMessage());
		    
		    
		    return $resultView;
		}
	}
		
	
}
?>