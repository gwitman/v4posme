<?php

namespace App\Controllers;

class app_cxp_notecredit extends _BaseController
{

	function index($dataViewID = null)
	{
		try {
			//AUTENTICADO
			if (!$this->core_web_authentication->isAuthenticated())
				throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession        = $this->session->get();

			//PERMISO SOBRE LA FUNCTION
			if (APP_NEED_AUTHENTICATION == true) {

				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);

				$resultPermission        = $this->core_web_permission->urlPermissionCmd(get_class($this), "index", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission     == PERMISSION_NONE)
					throw new \Exception(NOT_ACCESS_FUNCTION);
			}

			//Obtener el componente Para mostrar la lista de AccountType
			$objComponent        = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_cxp_notacredito");
			if (!$objComponent)
				throw new \Exception("00409 EL COMPONENTE 'tb_transaction_master_cxp_notacredito' NO EXISTE...");


			$esMovil = $dataSession["user"]->useMobile == 1 || $this->request->getUserAgent()->isMobile();

			//Vista por defecto PC
			if ($dataViewID == null and  !$this->request->getUserAgent()->isMobile()) {
				$targetComponentID              = 0;
				$parameter["{companyID}"]       = $this->session->get('user')->companyID;
				$dataViewData                   = $this->core_web_view->getViewDefault($this->session->get('user'), $objComponent->componentID, CALLERID_LIST, $targetComponentID, $resultPermission, $parameter);
				$dataViewRender                 = $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData, 'ListView', "fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
			}
			//Vista por defecto MOBILE
			else if ($this->request->getUserAgent()->isMobile()) {
				$parameter["{companyID}"]       = $this->session->get('user')->companyID;
				$dataViewData                   = $this->core_web_view->getViewByName($this->session->get('user'), $objComponent->componentID, "LISTA DE NOTAS DE CREDITOS DE PROVEEDORES", CALLERID_LIST, $resultPermission, $parameter);
				$dataViewRender                 = $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData, 'ListView', "fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
			}
			//Vista Por Id
			else {
				$parameter["{companyID}"]       = $this->session->get('user')->companyID;
				$dataViewData                   = $this->core_web_view->getViewBy_DataViewID($this->session->get('user'), $objComponent->componentID, $dataViewID, CALLERID_LIST, $resultPermission, $parameter);
				$dataViewRender                 = $esMovil ? $this->core_web_view->renderGreedMobile($dataViewData, 'ListView', "fnTableSelectedRow") : $this->core_web_view->renderGreed($dataViewData, 'ListView', "fnTableSelectedRow");
			}
			
			//Renderizar Resultado
			$dataSession["notification"]        = $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]             = $this->core_web_notification->get_message();
			$dataSession["head"]                = /*--inicio view*/ view('app_cxp_notecredit/list_head'); //--finview
			$dataSession["footer"]              = /*--inicio view*/ view('app_cxp_notecredit/list_footer'); //--finview
			$dataSession["body"]                = $dataViewRender;
			$dataSession["script"]              = /*--inicio view*/ view('app_cxp_notecredit/list_script'); //--finview
			$dataSession["script"]              = $dataSession["script"] . $this->core_web_javascript->createVar("componentID", $objComponent->componentID);
			return view("core_masterpage/default_masterpage", $dataSession); //--finview-r	
		} catch (\Exception $ex) {
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}

			$data["session"]   = $dataSession;
			$data["exception"] = $ex;
			$data["urlLogin"]  = base_url();
			$data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
			$data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
			$resultView        = view("core_template/email_error_general", $data);

			echo $resultView;
		}
	}

	function add()
	{

		try {
			//AUTENTICADO
			if (!$this->core_web_authentication->isAuthenticated())
				throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();

			//PERMISO SOBRE LA FUNCTION
			if (APP_NEED_AUTHENTICATION == true) {
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);

				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this), "add", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ALL_INSERT);
			}



			$companyID 							= $dataSession["user"]->companyID;
			$branchID 							= $dataSession["user"]->branchID;
			$roleID 							= $dataSession["role"]->roleID;
			$userID								= $dataSession["user"]->userID;

			$objComponentProvider				= $this->core_web_tools->getComponentIDBy_ComponentName("tb_provider");
			if (!$objComponentProvider)
			throw new \Exception("EL COMPONENTE 'tb_provider' NO EXISTE...");

			$objComponentItem					= $this->core_web_tools->getComponentIDBy_ComponentName("tb_item");
			if(!$objComponentItem)
			throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");

			//Obtener Tasa de Cambio			
			$companyID 							= $dataSession["user"]->companyID;
			$branchID 							= $dataSession["user"]->branchID;
			$roleID 							= $dataSession["role"]->roleID;
			$customerEntityID 					= /*inicio get get*/ $this->request->getGet("entityID"); //--fin peticion get o post
			$objCustomer						= null;
			$objNatural							= null;

			if (isset($customerEntityID)) {
				$objCustomer						= $this->Customer_Model->get_rowByEntity($companyID, $customerEntityID);
				$objNatural							= $this->Natural_Model->get_rowByPK($companyID, $objCustomer->branchID, $customerEntityID);
			}

			$transactionID 						= $this->core_web_transaction->getTransactionID($dataSession["user"]->companyID, "tb_transaction_master_share", 0);
			$objCurrency						= $this->core_web_currency->getCurrencyDefault($companyID);
			$targetCurrency						= $this->core_web_currency->getCurrencyExternal($companyID);

			//Tipo de Factura			
			$dataView["companyID"]				= $dataSession["user"]->companyID;
			$dataView["userID"]					= $dataSession["user"]->userID;
			$dataView["userName"]				= $dataSession["user"]->nickname;
			$dataView["roleID"]					= $dataSession["role"]->roleID;
			$dataView["roleName"]				= $dataSession["role"]->name;
			$dataView["branchID"]				= $dataSession["branch"]->branchID;
			$dataView["branchName"]				= $dataSession["branch"]->name;
			$dataView["useMobile"]				= $dataSession["user"]->useMobile;
			$dataView["exchangeRate"]			= $this->core_web_currency->getRatio($companyID, date("Y-m-d"), 1, $targetCurrency->currencyID, $objCurrency->currencyID);
			$dataView["objComponentItem"]		= $objComponentItem;

			$objParameterExchangePurchase		= $this->core_web_parameter->getParameter("ACCOUNTING_EXCHANGE_PURCHASE", $companyID);
			$dataView["exchangeRatePurchase"]	= $this->core_web_currency->getTasaCompraVenta($companyID, date("Y-m-d"))["compra"]; //CORRECCION (tasa unica): antes getRatio - parametro (dependia de la convencion)
			$objParameterExchangeSales			= $this->core_web_parameter->getParameter("ACCOUNTING_EXCHANGE_SALE", $companyID);
			$dataView["exchangeRateSale"]		= $this->core_web_currency->getTasaCompraVenta($companyID, date("Y-m-d"))["venta"]; //CORRECCION (tasa unica): antes getRatio + parametro (dependia de la convencion)

			$objListComanyParameter							= $this->Company_Parameter_Model->get_rowByCompanyID($companyID);
			$objParameterCantidadItemPoup					= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"INVOICE_CANTIDAD_ITEM");
			$dataView["objParameterCantidadItemPoup"]		= $objParameterCantidadItemPoup->value;

			$dataView["company"]							= $dataSession["company"];
			$dataView["objComponentProvider"]				= $objComponentProvider;
			$dataView["objCaudal"]							= $this->Transaction_Causal_Model->getCausalByBranch($companyID, $transactionID, $branchID);
			$dataView["objListWorkflowStage"]				= $this->core_web_workflow->getWorkflowInitStage("tb_transaction_master_cxp_notacredito", "statusID", $companyID, $branchID, $roleID);
			$dataView["objListCustomer"]					= $this->Customer_Model->get_rowByCompany($companyID);
			$dataView["objListCurrency"]					= $this->Company_Currency_Model->getByCompany($companyID);
			$dataView["objListCurrencyDefault"]				= $this->core_web_currency->getCurrencyDefault($companyID);
			$dataView["customerEntityID"]					= $customerEntityID;
			$dataView["objCustomer"]						= $objCustomer;
			$dataView["objNatural"]							= $objNatural;

			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_cxp_notecredit/news_head', $dataView); //--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_cxp_notecredit/news_body', $dataView); //--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_cxp_notecredit/news_script', $dataView); //--finview
			$dataSession["footer"]			= "";
			return view("core_masterpage/default_masterpage", $dataSession); //--finview-r

		} catch (\Exception $ex) {
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}

			$data["session"]   = $dataSession;
			$data["exception"] = $ex;
			$data["urlLogin"]  = base_url();
			$data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
			$data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
			$resultView        = view("core_template/email_error_general", $data);

			echo $resultView;
		}
	}

	function save($mode = "")
	{
		$mode = helper_SegmentsByIndex($this->uri->getSegments(), 1, $mode);

		try {
			//AUTENTICADO
			if (!$this->core_web_authentication->isAuthenticated())
				throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();

			//Validar Formulario						
			$this->validation->setRule("txtCustomerID", "Proveedor", "required");
			$this->validation->setRule("txtAmount", "Monto", "required");
			$this->validation->setRule("txtDate", "Fecha", "required");

			//Validar Formulario
			if (!$this->validation->withRequest($this->request)->run()) {
				$stringValidation = $this->core_web_tools->formatMessageError($this->validation->getErrors());
				$this->core_web_notification->set_message(true, $stringValidation);
				$this->response->redirect(base_url() . "/" . 'app_cxp_notecredit/add');
				exit;
			}

			//Guardar o Editar Registro						
			if ($mode == "new") {
				return $this->insertElement($dataSession); //Se devuelve para mostrar la pantalla de error, no una pagina en blanco
			} else if ($mode == "edit") {
				return $this->updateElement($dataSession); //Se devuelve para mostrar la pantalla de error, no una pagina en blanco
			} else {
				$stringValidation = "El modo de operacion no es correcto (new|edit)";
				$this->core_web_notification->set_message(true, $stringValidation);
				$this->response->redirect(base_url() . "/" . 'app_cxc_notecredit/add');
				exit;
			}
		} catch (\Exception $ex) {
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}

			$data["session"]   = $dataSession;
			$data["exception"] = $ex;
			$data["urlLogin"]  = base_url();
			$data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
			$data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
			$resultView        = view("core_template/email_error_general", $data);

			echo $resultView;
		}
	}

	function edit()
	{
		try {
			if (!$this->core_web_authentication->isAuthenticated()) {
				throw new \Exception(USER_NOT_AUTENTICATED);
			}

			$dataSession    = $this->session->get();

			if (APP_NEED_AUTHENTICATION == true) {
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);

				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this), "edit", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ALL_INSERT);
			}

			$companyID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "companyID"); //--finuri
			$transactionID			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionID"); //--finuri
			$transactionMasterID	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionMasterID"); //--finuri
			$branchID 				= $dataSession["user"]->branchID;
			$companyID 				= $dataSession["user"]->companyID;
			$branchID 				= $dataSession["user"]->branchID;
			$roleID 				= $dataSession["role"]->roleID;

			$objComponentNoteCredit	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_cxp_notacredito");
			if (!$objComponentNoteCredit)
				throw new \Exception("00409 EL COMPONENTE 'tb_transaction_master_cxp_notacredito' NO EXISTE...");


			$objComponentCustomer	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if (!$objComponentCustomer)
				throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");

			$objComponentProvider	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_provider");
			if (!$objComponentProvider)
			throw new \Exception("EL COMPONENTE 'tb_provider' NO EXISTE...");

			$objComponentItem		= $this->core_web_tools->getComponentIDBy_ComponentName("tb_item");
			if(!$objComponentItem)
			throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");

			if ((!$companyID) || (!$transactionID) || (!$transactionMasterID)) {
				$this->response->redirect(base_url() . "/" . 'app_cxp_notecredit/add');
			}

			$customerEntityID 					= /*inicio get get*/ $this->request->getGet("entityID"); //--fin peticion get o post
			$objCustomer						= null;
			$objNatural							= null;


			$dataView["company"]							= $dataSession["company"];
			$dataView["useMobile"]							= $dataSession["user"]->useMobile;
			$dataView["objTM"]                  			= $this->Transaction_Master_Model->get_rowByPk($companyID, $transactionID, $transactionMasterID);
			$dataView["objCustomer"]            			= $this->Provider_Model->get_rowByPK($companyID, $branchID, $dataView["objTM"]->entityID);
			$dataView["objListLegal"]						= $this->Legal_Model->get_rowByPk($companyID, $branchID, $dataView["objTM"]->entityID);
			$dataView["objComponentProvider"]				= $objComponentProvider;
			$dataView["objCaudal"]							= $this->Transaction_Causal_Model->getCausalByBranch($companyID, $transactionID, $branchID);
			$dataView["objListWorkflowStage"]				= $this->core_web_workflow->getWorkflowInitStage("tb_transaction_master_cxp_notacredito", "statusID", $companyID, $branchID, $roleID);
			$dataView["objListCustomer"]					= $this->Customer_Model->get_rowByCompany($companyID);
			$dataView["objListCurrency"]					= $this->Company_Currency_Model->getByCompany($companyID);
			$dataView["objListCurrencyDefault"]				= $this->core_web_currency->getCurrencyDefault($companyID);
			$dataView["customerEntityID"]					= $customerEntityID;
			$dataView["objNatural"]							= $objNatural;
			$dataView["objComponentCustomer"]   			= $objComponentCustomer;
			$dataView["objComponentNoteCredit"]				= $objComponentNoteCredit;
			$dataView["objListCurrency"]        			= $this->Company_Currency_Model->getByCompany($companyID);
			$dataView["objListWorkflowStage"]   			= $this->core_web_workflow->getWorkflowAllStage("tb_transaction_master_cxp_notacredito", "statusID", $dataSession["user"]->companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID);
			$dataView["objComponentItem"]					= $objComponentItem;

			$objListComanyParameter							= $this->Company_Parameter_Model->get_rowByCompanyID($companyID);
			$objParameterCantidadItemPoup					= $this->core_web_parameter->getParameterFiltered($objListComanyParameter,"INVOICE_CANTIDAD_ITEM");
			$dataView["objParameterCantidadItemPoup"]		= $objParameterCantidadItemPoup->value;

			//Renderizar Resultado 
			$dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
			$dataSession["message"]			= $this->core_web_notification->get_message();
			$dataSession["head"]			= /*--inicio view*/ view('app_cxp_notecredit/edit_head', $dataView); //--finview
			$dataSession["body"]			= /*--inicio view*/ view('app_cxp_notecredit/edit_body', $dataView); //--finview
			$dataSession["script"]			= /*--inicio view*/ view('app_cxp_notecredit/edit_script', $dataView); //--finview
			$dataSession["footer"]			= "";
			return view("core_masterpage/default_masterpage", $dataSession); //--finview-r
		} catch (\Exception $ex) {

			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}

			$data["session"]   = $dataSession;
			$data["exception"] = $ex;
			$data["urlLogin"]  = base_url();
			$data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
			$data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
			$resultView        = view("core_template/email_error_general", $data);

			echo $resultView;
		}
	}

	function insertElement($dataSession)
	{
		try {
			//PERMISO SOBRE LA FUNCTION
			if (APP_NEED_AUTHENTICATION == true) {
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);

				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this), "add", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ALL_INSERT);
			}



			$objComponentNoteCredit        = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_cxp_notacredito");
			if (!$objComponentNoteCredit)
				throw new \Exception("00409 EL COMPONENTE 'tb_transaction_master_cxp_notacredito' NO EXISTE...");


			//Obtener el componente de Item
			$objComponentCustomer    = $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if (!$objComponentCustomer) {
				throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
			}

			$companyID                              = $dataSession["user"]->companyID;
			$branchID                               = $dataSession["user"]->branchID;

			$entityID                               = $this->request->getPost("txtCustomerID");
			$currencyID                             = $this->request->getPost("txtCurrencyID");
			$monto                                  = helper_StringToNumber($this->request->getPost("txtAmount")); //Sin comas: este valor afecta el saldo del proveedor

			//Un monto negativo invertiria el efecto de la nota sobre el saldo
			if ($monto < 0)
				throw new \Exception("El monto no puede ser negativo");

			//La pantalla ya lo rechaza; esta validacion cubre lo que llegue sin pasar por ella
			if (!is_numeric($monto) || $monto == 0)
				throw new \Exception("El monto no puede ser 0");


			//Valores de tasa de cambio
			date_default_timezone_set(APP_TIMEZONE);
			$objCurrencyDolares						= $this->core_web_currency->getCurrencyExternal($companyID);
			$objCurrencyCordoba						= $this->core_web_currency->getCurrencyDefault($companyID);
			$dateOn 								= date("Y-m-d");
			$dateOn 								= date_format(date_create($dateOn), "Y-m-d");
			$exchangeRate 							= $this->core_web_currency->getRatio($companyID, $dateOn, 1, $this->core_web_currency->getTarget($companyID, $this->request->getPost("txtCurrencyID")), $this->request->getPost("txtCurrencyID")); //CORRECCION (tasa unica): convencion del maestro segun la moneda real del documento (antes siempre getRatio(US$, C$))

			$objTM["companyID"]                     = $companyID;
			$objTM["transactionNumber"]             = $this->core_web_counter->goNextNumber($companyID, $branchID, "tb_transaction_master_cxp_notacredito", 0);
			$objTM["transactionID"]                 = $this->core_web_transaction->getTransactionID($companyID, "tb_transaction_master_cxp_notacredito", 0);
			$objTM["branchID"]                      = $branchID;
			$objTM["transactionCausalID"]           = $this->core_web_transaction->getDefaultCausalID($companyID, $objTM["transactionID"]);
			$objTM["entityID"]                      = $entityID;
			$objTM["transactionOn"]                 = /*inicio get post*/ $this->request->getPost("txtDate");
			$objTM["componentID"]                   = $objComponentNoteCredit->componentID;
			$objTM["note"]                          = /*inicio get post*/ $this->request->getPost("txtComment");
			$objTM["currencyID"]                    = $currencyID;
			$objTM["exchangeRate"]                  = $exchangeRate;
			$objTM["reference1"]                    = /*inicio get post*/ $this->request->getPost("txtRef1");
			$objTM["reference2"]                    = /*inicio get post*/ $this->request->getPost("txtRef2");
			$objTM["reference3"]                    = /*inicio get post*/ $this->request->getPost("txtRef3");
			$objTM["statusID"]                      = /*inicio get post*/ $this->request->getPost("txtStatusID");
			$objTM["amount"]                        = $monto;
			$objTM["discount"]						= 0;
			$objTM["subAmount"]						= 0;
			$objTM["isActive"]                      = 1;

			$this->core_web_auditoria->setAuditCreated($objTM, $dataSession, $this->request);

			$db = db_connect();
			$db->transStart();
			$transactionMasterID                    = $this->Transaction_Master_Model->insert_app_posme($objTM);

			//Crear la Carpeta para almacenar los Archivos del Cliente			
			if (!file_exists(PATH_FILE_OF_APP . "/company_" . $companyID . "/component_" . $objComponentNoteCredit->componentID . "/component_item_" . $transactionMasterID)) {
				mkdir(PATH_FILE_OF_APP . "/company_" . $companyID . "/component_" . $objComponentNoteCredit->componentID . "/component_item_" . $transactionMasterID, 0700, true);
			}

			if ($db->transStatus() !== false) {
				$db->transCommit();
				$this->core_web_notification->set_message(false, SUCCESS);
				$this->response->redirect(base_url() . "/" . 'app_cxp_notecredit/edit/companyID/' . $companyID . "/transactionID/" . $objTM["transactionID"] . "/transactionMasterID/" . $transactionMasterID);
			} else {
				$db->transRollback();
				$this->core_web_notification->set_message(true, $this->$db->_error_message());
				$this->response->redirect(base_url() . "/" . 'app_cxp_notecredit/add');
			}
		} catch (\Exception $ex) {
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}

			$data["session"]   = $dataSession;
			$data["exception"] = $ex;
			$data["urlLogin"]  = base_url();
			$data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
			$data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
			$resultView        = view("core_template/email_error_general", $data);

			echo $resultView;
		}
	}

	function updateElement($dataSession)
	{
		try {
			//PERMISO SOBRE LA FUNCTION
			if (APP_NEED_AUTHENTICATION == true) {
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);

				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this), "add", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ALL_INSERT);
			}

			$objComponentNoteCredit        = $this->core_web_tools->getComponentIDBy_ComponentName("tb_transaction_master_cxp_notacredito");
			if (!$objComponentNoteCredit)
				throw new \Exception("00409 EL COMPONENTE 'tb_transaction_master_cxp_notacredito' NO EXISTE...");


			//Obtener el componente de Item
			$objComponentCustomer    = $this->core_web_tools->getComponentIDBy_ComponentName("tb_customer");
			if (!$objComponentCustomer) {
				throw new \Exception("EL COMPONENTE 'tb_customer' NO EXISTE...");
			}

			$companyID                              = $dataSession["user"]->companyID;
			$branchID                               = $dataSession["user"]->branchID;
			$roleID                                 = $dataSession["role"]->roleID;

			$entityID                               = $this->request->getPost("txtCustomerID");
			$currencyID                             = $this->request->getPost("txtCurrencyID");
			$monto                                  = helper_StringToNumber($this->request->getPost("txtAmount")); //Sin comas: este valor afecta el saldo del proveedor

			//Un monto negativo invertiria el efecto de la nota sobre el saldo
			if ($monto < 0)
				throw new \Exception("El monto no puede ser negativo");

			//La pantalla ya lo rechaza; esta validacion cubre lo que llegue sin pasar por ella
			if (!is_numeric($monto) || $monto == 0)
				throw new \Exception("El monto no puede ser 0");

			$transactionID                          = $this->request->getPost("txtTransactionID");
			$transactionMasterID                    = $this->request->getPost("txtTransactionMasterID");

			$objTM                                  = $this->Transaction_Master_Model->get_rowByPk($companyID, $transactionID, $transactionMasterID);
			$objC								   	= $this->Provider_Model->get_rowByPK($companyID, $branchID, $entityID);

			//Valores de tasa de cambio
			date_default_timezone_set(APP_TIMEZONE);
			$objCurrencyDolares						= $this->core_web_currency->getCurrencyExternal($companyID);
			$objCurrencyCordoba						= $this->core_web_currency->getCurrencyDefault($companyID);
			$dateOn 								= date("Y-m-d");
			$dateOn 								= date_format(date_create($dateOn), "Y-m-d");
			$exchangeRate 							= $this->core_web_currency->getRatio($companyID, $dateOn, 1, $this->core_web_currency->getTarget($companyID, $this->request->getPost("txtCurrencyID")), $this->request->getPost("txtCurrencyID")); //CORRECCION (tasa unica): convencion del maestro segun la moneda real del documento (antes siempre getRatio(US$, C$))

			$objTMNew["entityID"]                   = $entityID;
			$objTMNew["transactionOn"]              = /*inicio get post*/ $this->request->getPost("txtDate");
			$objTMNew["note"]                       = /*inicio get post*/ $this->request->getPost("txtComment");
			$objTMNew["currencyID"]                 = $currencyID;
			$objTMNew["exchangeRate"]               = $exchangeRate;
			$objTMNew["reference1"]                 = /*inicio get post*/ $this->request->getPost("txtRef1");
			$objTMNew["reference2"]                 = /*inicio get post*/ $this->request->getPost("txtRef2");
			$objTMNew["reference3"]                 = /*inicio get post*/ $this->request->getPost("txtRef3");
			$objTMNew["statusID"]                   = /*inicio get post*/ $this->request->getPost("txtStatusID");
			$objTMNew["amount"]                     = $monto;
			$objTMNew["discount"]					= 0;
			$objTMNew["subAmount"]					= 0;
			$objTMNew["isActive"]                   = 1;

			//Validar si el estado permite editar
			if (!$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_cxp_notacredito", "statusID", $objTM->statusID, COMMAND_EDITABLE_TOTAL, $dataSession["user"]->companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID))
				throw new \Exception(NOT_WORKFLOW_EDIT);

			$db = db_connect();
			$db->transStart();

			if ($this->core_web_workflow->validateWorkflowStage("tb_transaction_master_cxp_notacredito", "statusID", $objTM->statusID, COMMAND_EDITABLE, $dataSession["user"]->companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID)) {
				$objTMNew								= array();
				$objTMNew["statusID"] 					= $this->request->getPost("txtStatusID");
				$this->Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objTMNew);
			} else {
				$this->Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objTMNew);
			}

			if ($this->core_web_workflow->validateWorkflowStage("tb_transaction_master_cxp_notacredito", "statusID", $objTMNew["statusID"], COMMAND_APLICABLE, $companyID, $branchID, $roleID)) {

				if ($objTMNew["currencyID"] == 1/*CORDOBA*/) {
					$objTMNew["discount"]			= $objC->balanceCor;
					$objTMNew["subAmount"]			= $monto + $objC->balanceCor;
					$objCNew["balanceCor"]          = $objTMNew["subAmount"];
				} else /*DOLAR*/ {
					$objTMNew["discount"]			= $objC->balanceDol;
					$objTMNew["subAmount"]			= $monto + $objC->balanceDol;
					$objCNew["balanceDol"]			= $objTMNew["subAmount"];
				}

				$this->Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objTMNew);
				$this->Provider_Model->update_app_posme($companyID, $branchID, $entityID, $objCNew);
			}

			if ($db->transStatus() !== false) {
				$db->transCommit();
				$this->core_web_notification->set_message(false, SUCCESS);
				$this->response->redirect(base_url() . "/" . 'app_cxp_notecredit/edit/companyID/' . $companyID . "/transactionID/" . $transactionID . "/transactionMasterID/" . $transactionMasterID);
			} else {
				$db->transRollback();
				$this->core_web_notification->set_message(true, $this->$db->_error_message());
				$this->response->redirect(base_url() . "/" . 'app_cxp_notecredit/add');
			}
		} catch (\Exception $ex) {
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}

			$data["session"]   = $dataSession;
			$data["exception"] = $ex;
			$data["urlLogin"]  = base_url();
			$data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
			$data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
			$resultView        = view("core_template/email_error_general", $data);

			echo $resultView;
		}
	}

	function delete()
	{
		try {
			//AUTENTICADO
			if (!$this->core_web_authentication->isAuthenticated())
				throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();

			//PERMISO SOBRE LA FUNCTION
			if (APP_NEED_AUTHENTICATION == true) {
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);

				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this), "delete", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ALL_DELETE);
			}

			$companyID 				= /*inicio get post*/ $this->request->getPost("companyID");
			$transactionID 			= /*inicio get post*/ $this->request->getPost("transactionID");
			$transactionMasterID 	= /*inicio get post*/ $this->request->getPost("transactionMasterID");


			if ((!$companyID && !$transactionID && !$transactionMasterID)) {
				throw new \Exception(NOT_PARAMETER);
			}

			$objTM	 				= $this->Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
			if ($resultPermission 	== PERMISSION_ME && ($objTM->createdBy != $dataSession["user"]->userID))
				throw new \Exception(NOT_DELETE);

			//Si el documento esta aplicado crear el contra documento			
			if (!$this->core_web_workflow->validateWorkflowStage("tb_transaction_master_cxp_notacredito", "statusID", $objTM->statusID, COMMAND_ELIMINABLE, $dataSession["user"]->companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID))
				throw new \Exception(NOT_WORKFLOW_DELETE);

			//Eliminar el Registro			
			$this->Transaction_Master_Model->delete_app_posme($companyID, $transactionID, $transactionMasterID);

			return $this->response->setJSON(array(
				'error'   => false,
				'message' => SUCCESS
			)); //--finjson
		} catch (\Exception $ex) {

			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine() . " " . $ex->getMessage()
			)); //--finjson
			$this->core_web_notification->set_message(true, $ex->getLine() . " " . $ex->getMessage());
		}
	}

	function searchTransactionMaster()
	{
		try {
			//AUTENTICADO
			if (!$this->core_web_authentication->isAuthenticated())
				throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();

			//PERMISO SOBRE LA FUNCTION
			if (APP_NEED_AUTHENTICATION == true) {
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);

				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this), "index", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ACCESS_FUNCTION);
			}

			$transactionNumber 	= /*inicio get post*/ $this->request->getPost("transactionNumber");

			if (!$transactionNumber) {
				throw new \Exception(NOT_PARAMETER);
			}

			$objTM 	= $this->Transaction_Master_Model->get_rowByTransactionNumber($dataSession["user"]->companyID, $transactionNumber);

			if (!$objTM)
				throw new \Exception("NO SE ENCONTRO EL DOCUMENTO");

			return $this->response->setJSON(array(
				'error'   				=> false,
				'message' 				=> SUCCESS,
				'companyID' 			=> $objTM->companyID,
				'transactionID'			=> $objTM->transactionID,
				'transactionMasterID'	=> $objTM->transactionMasterID
			)); //--finjson

		} catch (\Exception $ex) {

			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine() . " " . $ex->getMessage()
			)); //--finjson
		}
	}

	function viewPrinterFormatoA4()
	{
		try {
			//AUTENTICADO
			if (!$this->core_web_authentication->isAuthenticated())
				throw new \Exception(USER_NOT_AUTENTICATED);
			$dataSession		= $this->session->get();

			//PERMISO SOBRE LA FUNCION
			if (APP_NEED_AUTHENTICATION == true) {
				$permited = false;
				$permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);

				if (!$permited)
					throw new \Exception(NOT_ACCESS_CONTROL);


				$resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this), "edit", URL_SUFFIX, $dataSession, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
				if ($resultPermission 	== PERMISSION_NONE)
					throw new \Exception(NOT_ALL_EDIT);
			}


			$transactionID				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionID"); //--finuri			
			$transactionMasterID		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "transactionMasterID"); //--finuri				
			$companyID 					= $dataSession["user"]->companyID;
			$branchID 					= $dataSession["user"]->branchID;
			$roleID						= $dataSession["role"]->roleID;

			$objCompany 			    = $this->Company_Model->get_rowByPK($companyID);
			$objParameterTelefono	    = $this->core_web_parameter->getParameter("CORE_PHONE", $companyID);
			$objParameterLogo	        = $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);

			$objTM						= $this->Transaction_Master_Model->get_rowByPk($companyID, $transactionID, $transactionMasterID);
			$objCustomer                = $this->Provider_Model->get_rowByPK($companyID, $branchID, $objTM->entityID);
			$objCustomerNatural         = $this->Natural_Model->get_rowByPk($companyID, $branchID, $objTM->entityID);

			$objCurrency				= $this->Currency_Model->get_rowByPK($objTM->currencyID);
			$objParameterRuc 			= $this->core_web_parameter->getParameter("CORE_COMPANY_IDENTIFIER", $companyID)->value;
			$objTM->transactionOn		= date_format(date_create($objTM->transactionOn), "Y-m-d");
			$objUser					= $this->User_Model->get_rowByPK($companyID, $branchID, $dataSession["user"]->userID);

			$objNote["type"]			= "CREDITO";
			$objNote["status"]			= $this->Workflow_Stage_Model->get_rowByWorkflowStageIDOnly($objTM->statusID)[0]->name;
			$objNote["montoInicial"]	= $objTM->discount;
			$objNote["montoFinal"]		= $objTM->subAmount;

			$objNoteEntity["type"]		= "Proveedor";
			$objNoteEntity["name"]		= $objCustomerNatural->firstName . " " . $objCustomerNatural->lastName;
			$objNoteEntity["number"]	= $objCustomer->providerNumber;

			//Generar Reporte
			$html = helper_reporteA4CreditAndDebitNote(
				$objNote,
				$objCompany,
				$objParameterLogo,
				$objTM,
				$objNoteEntity,
				$objCurrency,
				$objParameterTelefono,
				$objUser,
				$objParameterRuc,
			);

			$this->dompdf->loadHTML($html);

			$this->dompdf->render();

			$objParameterShowLinkDownload	= $this->core_web_parameter->getParameter("CORE_SHOW_LINK_DOWNOAD", $companyID);
			$objParameterShowLinkDownload	= $objParameterShowLinkDownload->value;

			if ($objParameterShowLinkDownload == "true") {
				$fileNamePut = "factura_" . $transactionMasterID . "_" . date("dmYhis") . ".pdf";
				$path        = "./resource/file_company/company_" . $companyID . "/component_113/component_item_" . $transactionMasterID . "/" . $fileNamePut;

				file_put_contents(
					$path,
					$this->dompdf->output()
				);

				chmod($path, 644);

				echo "<a 
					href='" . base_url() . "/resource/file_company/company_" . $companyID . "/component_113/component_item_" . $transactionMasterID . "/" .
					$fileNamePut . "'>download compra</a>
				";
			} else {
				//visualizar
				$this->dompdf->stream("file.pdf ", ['Attachment' =>  true]);
			}
		} catch (\Exception $ex) {
			if (empty($dataSession)) {
				return redirect()->to(base_url("core_acount/login"));
			}

			$data["session"]   = $dataSession;
			$data["exception"] = $ex;
			$data["urlLogin"]  = base_url();
			$data["urlIndex"]  = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . "index";
			$data["urlBack"]   = base_url() . "/" . str_replace("app\\controllers\\", "", strtolower(get_class($this))) . "/" . helper_SegmentsByIndex($this->uri->getSegments(), 0, null);
			$resultView        = view("core_template/email_error_general", $data);

			return $resultView;
		}
	}
}
