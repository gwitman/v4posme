<?php
//posme:2023-02-27
namespace App\Controllers;
class core_dashboards extends _BaseController {


    //INDEX
    ////////////////////////////
    function index(){
        try{


			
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
			
			//Validar Session, que no este en dos dispositivo			
			$sessionID = $dataSession["sessionID"];						
			if(!$this->core_web_authentication->isSessionActiva($sessionID))
			{
				//return redirect()->to(base_url("core_acount/login?mensaje=Session iniciada en otro dispositivo"));
			}	

            //Validar Parametro de maximo de usuario.
            $objCompany									= $dataSession["company"];
            $companyID 									= $dataSession["company"]->companyID;
            $objParameterMAX_USER 						= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_MAX_USER",$companyID);
            $objParameterMAX_USER 						= $objParameterMAX_USER->value;
            $dataSession["objParameterMAX_USER"] 		= $objParameterMAX_USER;
            $parameterFechaExpiration 					= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_LICENCES_EXPIRED",$companyID);
            $parameterFechaExpiration 					= $parameterFechaExpiration->value;
            $parameterFechaExpiration 					= \DateTime::createFromFormat('Y-m-d',$parameterFechaExpiration)->format("Y-m-d");
            $dataSession["parameterFechaExpiration"] 	= $parameterFechaExpiration;
            $objParameterISleep							= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_SLEEP",$companyID);
            $objParameterISleep							= $objParameterISleep->value;
            $dataSession["objParameterISleep"] 			= $objParameterISleep;
            $objParameterTipoPlan						= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_TIPO_PLAN",$companyID);
            $objParameterTipoPlan						= $objParameterTipoPlan->value;
            $dataSession["objParameterTipoPlan"] 		= $objParameterTipoPlan;
            $objParameterExpiredLicense					= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_LICENCES_EXPIRED",$companyID);
            $objParameterExpiredLicense					= $objParameterExpiredLicense->value;
            $objParameterExpiredLicense 				= \DateTime::createFromFormat('Y-m-d',$objParameterExpiredLicense)->format("Y-m-d");
            $dataSession["objParameterExpiredLicense"] 	= $objParameterExpiredLicense;
            $objParameterCreditos						= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_BALANCE",$companyID);
            $objParameterCreditosID						= $objParameterCreditos->parameterID;
            $objParameterCreditos						= $objParameterCreditos->value;
            $dataSession["objParameterCreditos"] 		= $objParameterCreditos;
            $objParameterVersion						= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_VERSION",$companyID);
            $objParameterVersion						= $objParameterVersion->value;
            $dataSession["objParameterVersion"] 		= $objParameterVersion;
            $objParameterPrice							= $this->core_web_parameter->getParameter("CORE_CUST_PRICE",$companyID);
            $objParameterPrice							= $objParameterPrice->value;
            $dataSession["objParameterPrice"] 			= $objParameterPrice;
            $objParameterPriceByInvoice					= $this->core_web_parameter->getParameter("CORE_CUST_PRICE_BY_INVOICE",$companyID);
            $objParameterPriceByInvoice					= $objParameterPriceByInvoice->value;
            $dataSession["objParameterPriceByInvoice"] 	= $objParameterPriceByInvoice;


            $objCurrency									= $this->core_web_currency->getCurrencyDefault($companyID);
            $targetCurrency									= $this->core_web_currency->getCurrencyExternal($companyID);
            //CORRECCION (tasa unica): los valores estaban invertidos respecto a su nombre (getRatio devuelve R(currencyID)/R(target));
            //DolarACordoba = C$ por 1 US$ (T normalizada) y CordobaDolar = US$ por 1 C$ (1/T)
            $cordobasPorDolarDashboard						= $this->core_web_currency->getCordobasPorDolar($companyID,date("Y-m-d"));
            $dataSession["objExchangeRateDolarACordoba"] 	= $cordobasPorDolarDashboard;
            $dataSession["objExchangeRateCordobaDolar"] 	= 1 / $cordobasPorDolarDashboard;



            $diaDelAnnio 								= date("z");
            $diaDelAnnio 								= rand(1, 360);
            $objVersiculo 								= $this->Biblia_Model->get_rowByDay($companyID, $diaDelAnnio);
            if ($objVersiculo == null) {
                $objVersiculo = $this->Biblia_Model->get_rowByDay($companyID, 1);
            }

            //Renderizar Resultado
            $dataSession["objVersiculo"] 	= $objVersiculo;
            $dataSession["notification"]	= $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]			= "";
            $dataSession["head"]			= "";

            if($objCompany->type == "fn_blandon")
            {
                $dataSession 					= $this->getIndexFunerariaBlandon($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_fun_blandon',$dataSession);//--finview
            }
            else if($objCompany->type == "corea")
            {
                $dataSession					= $this->getIndexCorea($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_corea',$dataSession);//--finview
            }
            else if($objCompany->type == "compu_matt")
            {
                $dataSession					= $this->getIndexCompuMatt($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_compumatt',$dataSession);//--finview
            }
            else if($objCompany->type == "ebenezer")
            {

                $dataSession					= $this->getIndexEbenezer($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_ebenezer',$dataSession);//--finview
            }
            else if($objCompany->type == "khadash")
            {
                $dataSession					= $this->getIndexCorea($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_khadash',$dataSession);//--finview
            }
            else if($objCompany->type == "gym_power_house")
            {
                $dataSession					= $this->getIndexGymPowerHouse($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_gym_power_house',$dataSession);//--finview
            }
            else if($objCompany->type == "colirio")
            {
                $dataSession					= $this->getIndexLirio($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_colirio',$dataSession);//--finview
            }
			else if($objCompany->type == "luciaralstate")
            {
                $dataSession					= $this->getIndexRealState($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_santa_lucia_real_state',$dataSession);//--finview
            }
			else if($objCompany->type == "globalpro")
            {
                $dataSession					= $this->getIndexGlobalPro($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_globalpro',$dataSession);//--finview
            }
			else if($objCompany->type == "pasteleria_balladares")
            {
                $dataSession					= $this->getIndexBalladares($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_balladares',$dataSession);//--finview
            }
			else if($objCompany->type == "farma_ley")
            {
                $dataSession					= $this->getIndexFarmaLey($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_farma_ley',$dataSession);//--finview
            }
			else if($objCompany->type == "creditaguil")
            {
                $dataSession					= $this->getIndexCreditAguil($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_creditaguil',$dataSession);//--finview
            }
			else if($objCompany->type == "emanuel")
            {
                $dataSession 					= $this->getIndexEmanuel($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_emanuel',$dataSession);//--finview
            }
			else if($objCompany->type == "chicextensiones")
            {
                $dataSession					= $this->getIndexChic($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_chic',$dataSession);//--finview
            }
            else if($objCompany->type == "elektro")
            {
                $dataSession					= $this->getIndexElektro($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_elektro',$dataSession);//--finview
            }
			else if($objCompany->type == "agronic")
            {
                $dataSession					= $this->getIndexAgronic($dataSession);
                $dataSession["body"]			= /*--inicio view*/ view('core_dasboard/dashboards_default_agronic',$dataSession);//--finview
            }
            else
            {
                //Panel de inventario y facturacion (vistas ai_v_*). Si la BD de la compania
                //aun no tiene las vistas, se muestra el dashboard anterior.
                try
                {
                    $dataSession 				= $this->getIndexPanel($dataSession);
                    $dataSession["body"]		= /*--inicio view*/ view('core_dasboard/dashboards_default_panel',$dataSession);//--finview
                }
                catch(\Throwable $exPanel)
                {
                    log_message("error", "core_dashboards::getIndexPanel " . $exPanel->getMessage());
                    $dataSession 				= $this->getIndexDefault($dataSession);
                    $dataSession["body"]		= /*--inicio view*/ view('core_dasboard/dashboards_default',$dataSession);//--finview
                }
            }

            $dataSession["script"]			= "";
            $dataSession["footer"]			= "";
            $dataSession["body"]			= $dataSession["body"] . view('core_dasboard/builder_cards', array('dashboardCode' => 'core_dashboards/index'));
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

    function getIndexCorea($dataSession)
    {

        $firstDateYear					= helper_PrimerDiaDelMes();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();

        if(
            $dataSession["role"]->name == "COREA@ADMINISTRADOR" ||
            $dataSession["role"]->name == "SUPE ADMIN"
        )
        {
            $firstDateYear					= helper_PrimerDiaDelYear();
            $lastDateYear					= helper_UltimoDiaDelYear();
        }


        //Obtener Desembolsos Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListDesembolsoMensual = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListDesembolsoMensualTemporal = $this->Transaction_Master_Detail_Model->FinancieraCorea_Desembolsos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListDesembolsoMensualTemporal)
            {
                array_push($objListDesembolsoMensual, $objListDesembolsoMensualTemporal[0]);

            }
            $objFirstYearDate->modify('+1 month');
        }



        //Obtener Pagos Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListPagoMensual = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListPagoMensualTemporal = $this->Transaction_Master_Detail_Model->FinancieraCorea_Pagos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListPagoMensualTemporal)
            {
                array_push($objListPagoMensual, $objListPagoMensualTemporal[0]);

            }
            $objFirstYearDate->modify('+1 month');
        }

        //Obtener Intereses Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListInteresMensual = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListInteresMensualTemporal = $this->Transaction_Master_Detail_Model->FinancieraCorea_Interes_Mensual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListInteresMensualTemporal)
            {
                array_push($objListInteresMensual, $objListInteresMensualTemporal[0]);

            }
            $objFirstYearDate->modify('+1 month');
        }

        //Obtener Capital Mensual
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListCapitalMensual = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListCapitalMensualTemporal = $this->Transaction_Master_Detail_Model->FinancieraCorea_Capital_Mensual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListCapitalMensualTemporal)
            {
                array_push($objListCapitalMensual, $objListCapitalMensualTemporal[0]);

            }
            $objFirstYearDate->modify('+1 month');
        }

        //Renderizar Resultado
        $dataSession["objListCapitalMensual"]		= $objListCapitalMensual;
        $dataSession["objListInteresMensual"]		= $objListInteresMensual;
        $dataSession["objListDesembolsoMensual"]	= $objListDesembolsoMensual;
        $dataSession["objListPagoMensual"]			= $objListPagoMensual;
        return $dataSession;
    }

    function getIndexCompuMatt($dataSession)
    {
        $firstDateYear					= helper_PrimerDiaDelMes();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();

        if(
            $dataSession["role"]->name == "COMPU_MATT@ADMINISTRADOR" ||
            $dataSession["role"]->name == "SUPE ADMIN"
        )
        {
            $firstDateYear					= helper_PrimerDiaDelYear();
            $lastDateYear					= helper_UltimoDiaDelYear();
        }



        $objListEstados					= $this->core_web_catalog->getCatalogAllItem("tb_transaction_master_workshop_taller","areaID",$dataSession["user"]->companyID);
        $objListOrdenesPorEmpleado		= $this->Transaction_Master_Detail_Model->CompuMatt_get_Orders_by_Employee($dataSession["user"]->companyID,$firstDate,$lastDate);
        $objListEstado					= $this->Transaction_Master_Detail_Model->CompuMatt_get_Amount_by_Status($dataSession["user"]->companyID,$firstDate,$lastDate);

        //Obtener las Ventas Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 			= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentaMensual 	= array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');

            $objListVentaMensualTemporal = $this->Transaction_Master_Detail_Model->CompuMatt_get_MonthOnly_Sales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListVentaMensualTemporal)
            {
                array_push($objListVentaMensual, $objListVentaMensualTemporal[0]);

            }
            $objFirstYearDate->modify('+1 month');
        }



        //Obtener las Ventas Diarias
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentaDiaria = array();
        while($objFirstDate <= $objNowDate)
        {
            $objListVentaDiariaTemporal = $this->Transaction_Master_Detail_Model->CompuMatt_get_Day_Sales($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objFirstDate->format("Y-m-d") );
            if($objListVentaDiariaTemporal)
            {
                array_push($objListVentaDiaria, $objListVentaDiariaTemporal[0]);

            }
            $objFirstDate->modify('+1 day');
        }

        //Renderizar Resultado
        $dataSession["objListOrdenesPorEmpleado"]		= $objListOrdenesPorEmpleado;
        $dataSession["objListEstado"]					= $objListEstado;
        $dataSession["objListVentaMensual"]				= $objListVentaMensual;
        $dataSession["objListVentaDiaria"]				= $objListVentaDiaria;
        $dataSession["objListEstados"]					= $objListEstados;
        return $dataSession;
    }

    function getIndexEbenezer($dataSession)
    {
        $firstDateYear					= helper_PrimerDiaDelMes();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();

        if(
            $dataSession["role"]->name == "EBENEZER@ADMINISTRADOR" ||
            $dataSession["role"]->name == "SUPE ADMIN"
        )
        {
            $firstDateYear					= helper_PrimerDiaDelYear();
            $lastDateYear					= helper_UltimoDiaDelYear();
        }

        $objListStudentsByCity			= $this->Transaction_Master_Detail_Model->Ebenezer_Get_Students_By_City();
        $objListStudentsBySex			= $this->Transaction_Master_Detail_Model->Ebenezer_Get_Students_By_Sex();

        //Obtener las Ventas Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListMonthlyCashSales = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');

            $objListIngresosPorVentaContadoTemporal = $this->Transaction_Master_Detail_Model->Ebenezer_Get_MonthOnly_CashSale($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListIngresosPorVentaContadoTemporal)
            {
                array_push($objListMonthlyCashSales, $objListIngresosPorVentaContadoTemporal[0]);

            }
            $objFirstYearDate->modify('+1 month');
        }


        // Obtener las Ventas Diarias
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListInscriptionsEarnings = array();
        while($objFirstDate <= $objLastDate)
        {
            $objListIngresosPorMatriculaTemporal = $this->Transaction_Master_Detail_Model->Ebenezer_Get_MonthOnly_Inscriptions($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objFirstDate->format("Y-m-d") );
            if($objListIngresosPorMatriculaTemporal)
            {
                array_push($objListInscriptionsEarnings, $objListIngresosPorMatriculaTemporal[0]);

            }
            $objFirstDate->modify('+1 day');
        }

        //Renderizar Resultado
        $dataSession["objListStudentsByCity"]		= $objListStudentsByCity;
        $dataSession["objListStudentsBySex"]		= $objListStudentsBySex;
        $dataSession["objListMonthlyCashSales"]		= $objListMonthlyCashSales;
        $dataSession["objListInscriptionsEarnings"]	= $objListInscriptionsEarnings;
        return $dataSession;
    }
	
	function getIndexRealState($dataSession)
    {
        return $dataSession;
    }
	function getIndexGlobalPro($dataSession)
    {
		$firstDateYear					= helper_PrimerDiaDelMes();
		$lastDateYear					= helper_UltimoDiaDelMes();
		
		if(
			$dataSession["role"]->name == "GLOBALPRO@ADMINISTRADOR" ||
			$dataSession["role"]->name == "SUPE ADMIN"
		)
		{
			$firstDateYear					= helper_PrimerDiaDelYear();
			$lastDateYear					= helper_UltimoDiaDelYear();
		}
		
		$firstDate						= helper_PrimerDiaDelMes();
		$lastDate						= helper_UltimoDiaDelMes();			
		$objListVentas					= $this->Transaction_Master_Detail_Model->GlobalPro_get_rowBySalesByEmployeerMonthOnly_Sales($dataSession["user"]->companyID,$firstDate,$lastDate);
		$objListTecnico					= $this->Transaction_Master_Detail_Model->GlobalPro_get_rowBySalesByEmployeerMonthOnly_Tenico($dataSession["user"]->companyID,$firstDate,$lastDate);
		
		//Obtener las Ventas Mensuales
		$objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
		$objFirstYearDate->setTime(0, 0, 0);						
		$objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
		$objFirstDate->setTime(0, 0, 0);		
		$objListVentaMensual = array();
		while($objFirstYearDate <= $objFirstDate)
		{				
			$objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
			$objLastDayMont->modify('+1 month');
			$objLastDayMont->modify('-1 day');
			
			//transactionOn es datetime: el ultimo dia del mes debe cubrirse completo (hasta 23:59:59)
			$objListVentaMensualTemporal = $this->Transaction_Master_Detail_Model->GlobalPro_get_MonthOnly_Sales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d")." 00:00:00",$objLastDayMont->format("Y-m-d")." 23:59:59" );
			if($objListVentaMensualTemporal)
			{
				array_push($objListVentaMensual, $objListVentaMensualTemporal[0]);

			}
			$objFirstYearDate->modify('+1 month');
		}
		
		
		//Obtener las Ventas Mensuales Por Sucursal
		$objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
		$objFirstYearDate->setTime(0, 0, 0);						
		$objFirstDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
		$objFirstDate->setTime(0, 0, 0);		
		$objListVentaMensualPorSucursal = array();
		while($objFirstYearDate <= $objFirstDate)
		{				
			$objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
			$objLastDayMont->modify('+1 month');
			$objLastDayMont->modify('-1 day');
			
			$objListVentaMensualTemporal = $this->Transaction_Master_Detail_Model->GlobalPro_get_MonthOnly_SalesByBranch($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objFirstDate->format("Y-m-d")." 23:59:59" );
			if($objListVentaMensualTemporal)
			{
				array_push($objListVentaMensualPorSucursal, $objListVentaMensualTemporal);

			}
			$objFirstYearDate->modify('+1 month');
		}
		
		
		
		//Obtener las Ventas Diarias
		$objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
		$objFirstDate->setTime(0, 0, 0);						
		$objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
		$objLastDate->setTime(0, 0, 0);
		$objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
		$objNowDate->setTime(0, 0, 0);
		$objListVentaDiaria = array();
		while($objFirstDate <= $objNowDate)
		{				
			//transactionOn es datetime: el rango debe cubrir el dia completo (00:00:00 a 23:59:59)
			$objListVentaDiariaTemporal = $this->Transaction_Master_Detail_Model->GlobalPro_get_Day_Sales($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d")." 00:00:00",$objFirstDate->format("Y-m-d")." 23:59:59" );
			if($objListVentaDiariaTemporal)
			{
				array_push($objListVentaDiaria, $objListVentaDiariaTemporal[0]);

			}
			$objFirstDate->modify('+1 day');
		}
		
		//Renderizar Resultado			
		$dataSession["objListVentas"]					= $objListVentas;
		$dataSession["objListTecnico"]					= $objListTecnico;
		$dataSession["objListVentaMensual"]				= $objListVentaMensual;
		$dataSession["objListVentaMensualPorSucursal"]	= $objListVentaMensualPorSucursal;
		$dataSession["objListVentaDiaria"]				= $objListVentaDiaria;	
        return $dataSession;
    }

	
    function getIndexLirio($dataSession)
    {
        $firstDateYear					= helper_PrimerDiaDelMes();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();

        if(
            $dataSession["role"]->name == "EBENEZER@ADMINISTRADOR" ||
            $dataSession["role"]->name == "SUPE ADMIN"
        )
        {
            $firstDateYear					= helper_PrimerDiaDelYear();
            $lastDateYear					= helper_UltimoDiaDelYear();
        }

        $objListStudentsByCity			= $this->Transaction_Master_Detail_Model->Ebenezer_Get_Students_By_City();
        $objListStudentsBySex			= $this->Transaction_Master_Detail_Model->Ebenezer_Get_Students_By_Sex();

        //Obtener las Ventas Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListMonthlyCashSales = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');

            $objListIngresosPorVentaContadoTemporal = $this->Transaction_Master_Detail_Model->Ebenezer_Get_MonthOnly_CashSale($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListIngresosPorVentaContadoTemporal)
            {
                array_push($objListMonthlyCashSales, $objListIngresosPorVentaContadoTemporal[0]);

            }
            $objFirstYearDate->modify('+1 month');
        }


        // Obtener las Ventas Diarias
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListInscriptionsEarnings = array();
        while($objFirstDate <= $objLastDate)
        {
            $objListIngresosPorMatriculaTemporal = $this->Transaction_Master_Detail_Model->Ebenezer_Get_MonthOnly_Inscriptions($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objFirstDate->format("Y-m-d") );
            if($objListIngresosPorMatriculaTemporal)
            {
                array_push($objListInscriptionsEarnings, $objListIngresosPorMatriculaTemporal[0]);

            }
            $objFirstDate->modify('+1 day');
        }

        //Renderizar Resultado
        $dataSession["objListStudentsByCity"]		= $objListStudentsByCity;
        $dataSession["objListStudentsBySex"]		= $objListStudentsBySex;
        $dataSession["objListMonthlyCashSales"]		= $objListMonthlyCashSales;
        $dataSession["objListInscriptionsEarnings"]	= $objListInscriptionsEarnings;
        return $dataSession;
    }
	
	function getIndexCreditAguil($dataSession)
	{

        $firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();


		$query			= "CALL pr_collection_get_report_summary_credit(?,?,?,?);";
		$objData		= $this->Bd_Model->executeRender(
			$query,
			[$dataSession["user"]->companyID,'',$dataSession["user"]->userID,$lastDate]
		);			
		

		if(isset($objData))
		{
			$objDataResult["objDetail"]					= $objData;
		}
		else
		{
			$objDataResult["objDetail"]					= NULL;
		}
	
	
		$dataSession["objListSummaryCredit"]			= $objDataResult["objDetail"];
        return $dataSession;
		
    }
	function getIndexFarmaLey($dataSession)
    {

        $firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();

		
        //Obtener las Ventas de Contado del Mes Actual
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentasContadoMesActual 						= array();		
        $objListVentasContadoMesActual 						= $this->Transaction_Master_Detail_Model->FarmaLey_Ventas_De_Credito_Mes_Actual($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		$dataSession["objListVentasContadoMesActual"]		= $objListVentasContadoMesActual;

        //Obtener Ventas al Credito Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentasCreditoMensuales 						= array();
		$objListVentasCreditoMensuales 						= $this->Transaction_Master_Detail_Model->FarmaLey_Ventas_De_Contado_Mes_Actual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		$dataSession["objListVentasCreditoMensuales"]		= $objListVentasCreditoMensuales;
		
		
		
		
		$firstDate										= helper_PrimerDiaDelMes();
		$lastDate										= helper_UltimoDiaDelMes();			
		$objListVentas									= $this->Transaction_Master_Detail_Model->FarmaLey_get_rowBySalesByEmployeerMonthOnly_Sales($dataSession["user"]->companyID,$firstDate,$lastDate);
		$dataSession["objListVentas"]					= $objListVentas;
		$objListVentasCredito							= $this->Transaction_Master_Detail_Model->FarmaLey_get_rowBySalesByEmployeerMonthOnly_SalesCredit($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d")  /*$firstDate,$lastDate*/ );
		$dataSession["objListVentasCredito"]			= $objListVentasCredito;
		$objListVentasCredito_MasCotado					= $this->Transaction_Master_Detail_Model->FarmaLey_get_rowBySalesByEmployeerMonthOnly_SalesCredit_MoreCash($dataSession["user"]->companyID,$firstDate,$lastDate);
		$dataSession["objListVentasCredito_MasContado"]	= $objListVentasCredito_MasCotado;
		
		
        return $dataSession;
		
    }
	
	function getIndexEmanuel($dataSession)
    {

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
		
		$authorization					= $resultPermission;
        $firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();


        //Obtener las Ventas de Contado del Mes Actual
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentasContadoMesActual = array();		
        $objListVentasContadoMesActual = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mes_Actual($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Ventas de Contado Mensuales
        $objFirstYearDate 				= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 					= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentaContadoMensuales 	= array();
		$objListVentaContadoMensuales 	= $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mensuales($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		

        //Obtener Ventas al Credito Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 			= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentasCreditoMensuales = array();
		$objListVentasCreditoMensuales = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Credito_Mes_Actual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		
		
       

        //Obtener Capital Mensual
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 			= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objPagosMensuales 		= array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListCapitalMensualTemporal = $this->Transaction_Master_Detail_Model->Default_Pagos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListCapitalMensualTemporal)
            {
                array_push($objPagosMensuales, $objListCapitalMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


		//Obtener los valores del cierre del dia
		$userIDFilter 	= 0;
		$categoryItem	= -1;
		$conceptoFilter	= -1;
		$companyID		= $dataSession["company"]->companyID;
		$userID			= $dataSession["user"]->userID;		
		$tocken			= '';
		$startOn		= date('Y-m-d') . ' 00:00:00';		
		$endOn			= date('Y-m-d') . ' 23:59:59';
		
		
		$query			= "CALL pr_box_get_report_abonos(?,?,?,?,?,?,?,?);";
		$objData		= $this->Bd_Model->executeRender(
			$query,
			[$userID,$tocken,$companyID,$authorization,$startOn,$endOn,$userIDFilter,0]
		);			
		
		
		//Get Datos de Facturacion				
		$query			= "CALL pr_sales_get_report_sales_summary(?,?,?,?,?,?,?,?,?,?,?);";
		$objDataSales	= $this->Bd_Model->executeRender(
			$query,
			[$companyID,$tocken,$userID,$startOn,$endOn,$userIDFilter,$categoryItem,0,0,0,0]
		);	

		$query					= "CALL pr_sales_get_report_sales_summary_credit(?,?,?,?,?,?,?,?);";
		$objDataSalesCredito	= $this->Bd_Model->executeRender(
			$query,
			[$companyID,$tocken,$userID,$startOn,$endOn,$userIDFilter,$categoryItem,0]
		);					
		
		//Get Datos de Entrada de Efectivo y Salida				
		$query			= "CALL pr_box_get_report_input_cash(?,?,?,?,?,?,?,?,?);";
		$objDataCash	= $this->Bd_Model->executeRender(
			$query,
			[$userID,$tocken,$companyID,$authorization,$startOn,$endOn,$userIDFilter,$conceptoFilter,0]
		);			
		
		$query			= "CALL pr_box_get_report_output_cash(?,?,?,?,?,?,?,?,?);";
		$objDataCashOut	= $this->Bd_Model->executeRender(
			$query,
			[$userID,$tocken,$companyID,$authorization,$startOn,$endOn,$userIDFilter,$conceptoFilter,0]
		);			
		
		if(isset($objData))
		$objDataResult["objDetail"]					= $objData;
		else
		$objDataResult["objDetail"]					= NULL;
	
	
		if(isset($objDataSales))
		$objDataResult["objSales"]					= $objDataSales;
		else
		$objDataResult["objSales"]					= NULL;
	
		
		if(isset($objDataSalesCredito))
		$objDataResult["objSalesCredito"]			= $objDataSalesCredito;
		else
		$objDataResult["objSalesCredito"]			= NULL;
	
		if(isset($objDataCash))				
		$objDataResult["objCash"]					= $objDataCash;
		else
		$objDataResult["objCash"]					= NULL;
	
		if(isset($objDataCashOut))				
		$objDataResult["objCashOut"]					= $objDataCashOut;
		else
		$objDataResult["objCashOut"]					= NULL;
	
		
        //Renderizar Resultado
        $dataSession["objPagosMensuales"]					= $objPagosMensuales;
        $dataSession["objListVentasCreditoMensuales"]		= $objListVentasCreditoMensuales;
        $dataSession["objListVentasContadoMesActual"]		= $objListVentasContadoMesActual;
        $dataSession["objListVentaContadoMensuales"]		= $objListVentaContadoMensuales;
		$dataSession["objSales"] 							= $objDataResult["objSales"];
        return $dataSession;
    }
	
    function getIndexElektro($dataSession)
    {
        $firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();


        //Obtener las Ventas de Contado del Mes Actual
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentasContadoMesActual = array();		
        $objListVentasContadoMesActual = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mes_Actual($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Ventas de Contado Mensuales
        $objFirstYearDate 				= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 					= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentaContadoMensuales 	= array();
		$objListVentaContadoMensuales 	= $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mensuales_ElektroClima($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		

        //Obtener Ventas al Credito Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentasCreditoMensuales = array();
		$objListVentasCreditoMensuales = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Credito_Mes_Actual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		
		
       

        //Obtener Capital Mensual
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objPagosMensuales = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListCapitalMensualTemporal = $this->Transaction_Master_Detail_Model->Default_Pagos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListCapitalMensualTemporal)
            {
                array_push($objPagosMensuales, $objListCapitalMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


        //Renderizar Resultado
        $dataSession["objPagosMensuales"]					= $objPagosMensuales;
        $dataSession["objListVentasCreditoMensuales"]		= $objListVentasCreditoMensuales;
        $dataSession["objListVentasContadoMesActual"]		= $objListVentasContadoMesActual;
        $dataSession["objListVentaContadoMensuales"]		= $objListVentaContadoMensuales;
        return $dataSession;
    }
    /**
     * Arma los datos del panel de inventario y facturación (compañías sin dashboard personalizado).
     * Lee de las vistas ai_v_* por medio de Dashboard_Panel_Model y valida por menú
     * los permisos de cada acción rápida antes de mostrarla.
     * @param array $dataSession
     * @return array $dataSession con la llave "panel"
     */
    function getIndexPanel($dataSession)
    {
        $companyID          = $dataSession["user"]->companyID;
        $objCurrency        = $this->core_web_currency->getCurrencyDefault($companyID);
        $currencyDefaultID  = $objCurrency->currencyID;
        $hoy                = new \DateTime(helper_getDate());
        $hoy->setTime(0, 0, 0);

        //Rango de 12 meses moviles: del primer dia de hace 11 meses al ultimo dia del mes actual
        $inicio12           = (clone $hoy)->modify("first day of this month")->modify("-11 months");
        $finMes             = (clone $hoy)->modify("last day of this month");
        $inicioMes          = (clone $hoy)->modify("first day of this month");
        $inicio30           = (clone $hoy)->modify("-29 days");
        $nombresMes         = array("Ene","Feb","Mar","Abr","May","Jun","Jul","Ago","Sep","Oct","Nov","Dic");

        $meses              = array();
        $cursor             = clone $inicio12;
        while($cursor <= $finMes)
        {
            $meses[$cursor->format("Y-m")] = $nombresMes[(int)$cursor->format("n") - 1] . " " . $cursor->format("y");
            $cursor->modify("+1 month");
        }

        //Convierte un monto de otra moneda a la funcional con el tipo de cambio del dia (con cache por moneda)
        $ratios     = array();
        $convertir  = function($monto, $monedaID) use (&$ratios, $companyID, $currencyDefaultID, $hoy)
        {
            $monedaID = (int)$monedaID;
            if($monedaID == 0 || $monedaID == $currencyDefaultID)
                return (float)$monto;
            //CORRECCION (tasa unica): monto en moneda externa (US$) -> funcional con convertirMoneda y la tasa normalizada;
            //antes monto * getRatio(1, US$, funcional) = monto * 0.027x en empresas con esa convencion
            if(!array_key_exists("externa", $ratios))
            {
                $ratios["externa"]  = (int)$this->core_web_currency->getCurrencyExternal($companyID)->currencyID;
                $ratios["T"]        = $this->core_web_currency->getCordobasPorDolar($companyID, $hoy->format("Y-m-d"));
            }
            if($monedaID == $ratios["externa"])
                return $this->core_web_currency->convertirMoneda($monto, $monedaID, $currencyDefaultID, $ratios["T"], $currencyDefaultID, $ratios["externa"]);

            //Otra moneda (ni funcional ni externa): se conserva el calculo anterior
            if(!array_key_exists($monedaID, $ratios))
                $ratios[$monedaID] = (float)$this->core_web_currency->getRatio($companyID, $hoy->format("Y-m-d"), 1, $monedaID, $currencyDefaultID);
            return (float)$monto * $ratios[$monedaID];
        };

        //Series mensuales en cero para todos los meses del rango
        $serieVentas    = array_fill_keys(array_keys($meses), 0);
        $serieFacturas  = array_fill_keys(array_keys($meses), 0);
        $serieCompras   = array_fill_keys(array_keys($meses), 0);
        $serieCreditos  = array_fill_keys(array_keys($meses), 0);

        $desde12 = $inicio12->format("Y-m-d");
        $hasta12 = $finMes->format("Y-m-d");

        foreach($this->Dashboard_Panel_Model->getVentasMensuales($companyID, $currencyDefaultID, $desde12, $hasta12) as $row)
        {
            if(!array_key_exists($row->mes, $serieVentas)) continue;
            $serieVentas[$row->mes]   = round((float)$row->total, 2);
            $serieFacturas[$row->mes] = (int)$row->facturas;
        }
        foreach($this->Dashboard_Panel_Model->getComprasMensuales($companyID, $desde12, $hasta12) as $row)
        {
            if(!array_key_exists($row->mes, $serieCompras)) continue;
            $serieCompras[$row->mes] += $convertir($row->total, $row->moneda_id);
        }
        foreach($this->Dashboard_Panel_Model->getCreditosMensuales($companyID, $desde12, $hasta12) as $row)
        {
            if(!array_key_exists($row->mes, $serieCreditos)) continue;
            $serieCreditos[$row->mes] += $convertir($row->total, $row->moneda_id);
        }

        //Mes actual contra mes anterior (variacion porcentual de ventas y facturas)
        $claves         = array_keys($meses);
        $mesActual      = $claves[count($claves) - 1];
        $mesAnterior    = $claves[count($claves) - 2];
        $variacion      = function($actual, $anterior)
        {
            if($anterior <= 0) return null;
            return round((($actual - $anterior) / $anterior) * 100, 1);
        };

        //Cuentas por cobrar vigentes convertidas a moneda funcional
        $porCobrar      = 0;
        $documentosCxc  = 0;
        foreach($this->Dashboard_Panel_Model->getCuentasPorCobrar($companyID) as $row)
        {
            $porCobrar     += $convertir($row->saldo, $row->moneda_id);
            $documentosCxc += (int)$row->documentos;
        }

        $objInventario  = $this->Dashboard_Panel_Model->getInventarioValor($companyID);
        $objStock       = $this->Dashboard_Panel_Model->getAlertasStockResumen($companyID);

        //Categorias del mes: 4 principales + "Otros"
        $categorias     = array();
        $otros          = 0;
        foreach($this->Dashboard_Panel_Model->getVentasPorCategoria($companyID, $currencyDefaultID, $inicioMes->format("Y-m-d"), $finMes->format("Y-m-d")) as $i => $row)
        {
            if($i < 4)
                $categorias[] = array("nombre" => $row->categoria, "total" => round((float)$row->total, 2));
            else
                $otros += (float)$row->total;
        }
        if($otros > 0)
            $categorias[] = array("nombre" => "Otros", "total" => round($otros, 2));

        $topProductos   = array();
        foreach($this->Dashboard_Panel_Model->getProductosMasVendidos($companyID, $inicio30->format("Y-m-d"), $hoy->format("Y-m-d"), 6) as $row)
            $topProductos[] = array("nombre" => $row->producto, "cantidad" => round((float)$row->cantidad, 2));

        //Acciones rapidas: solo las que el usuario tiene en su menu
        $acciones = array(
            array("clave" => "facturar", "controlador" => "app_invoice_billing",       "metodo" => "add",   "titulo" => "Facturar", "detalle" => "Crear factura"),
            array("clave" => "producto", "controlador" => "app_inventory_item",        "metodo" => "add",   "titulo" => "Producto", "detalle" => "Agregar al catálogo"),
            array("clave" => "compra",   "controlador" => "app_inventory_inputunpost", "metodo" => "add",   "titulo" => "Compra",   "detalle" => "Registrar compra de mercadería"),
            array("clave" => "abono",    "controlador" => "app_box_share",             "metodo" => "add",   "titulo" => "Abono",    "detalle" => "Aplicar abono a crédito"),
            array("clave" => "cliente",  "controlador" => "app_cxc_customer",          "metodo" => "add",   "titulo" => "Cliente",  "detalle" => "Registrar cliente"),
            array("clave" => "reporte",  "controlador" => "app_sales_report",          "metodo" => "index", "titulo" => "Reportes", "detalle" => "Reportes de ventas"),
        );
        $permisos           = array();
        $accionesPermitidas = array();
        foreach($acciones as $accion)
        {
            $permitido = $this->isUrlPermitidaPanel($dataSession, $accion["controlador"], $accion["metodo"]);
            $permisos[$accion["clave"]] = $permitido;
            if($permitido)
            {
                $accion["url"]          = base_url() . "/" . $accion["controlador"] . "/" . $accion["metodo"];
                $accionesPermitidas[]   = $accion;
            }
        }
        //"Facturar" usa la misma url que el boton Nuevo de app_invoice_billing/index (list_script.php)
        foreach($accionesPermitidas as $i => $accion)
        {
            if($accion["clave"] == "facturar")
                $accionesPermitidas[$i]["url"] = $this->getUrlNuevaFacturaPanel($dataSession);
        }

        $permisos["historialFacturas"]  = $this->isUrlPermitidaPanel($dataSession, "app_invoice_billing", "index");
        $permisos["listaProductos"]     = $this->isUrlPermitidaPanel($dataSession, "app_inventory_item", "index");

        //Regla: un rol que no es administrador y cuyo nombre contiene FACTURADOR no ve los indicadores
        //financieros (ventas del mes, facturas emitidas, valor de inventario, por cobrar,
        //ventas vs. compras y ventas por categoria)
        $objRole                = $dataSession["role"];
        $ocultarIndicadores     = empty($objRole->isAdmin) && stripos((string)$objRole->name, "FACTURADOR") !== false;
        if($ocultarIndicadores)
        {
            $serieVentas        = array_fill_keys(array_keys($meses), 0);
            $serieFacturas      = array_fill_keys(array_keys($meses), 0);
            $serieCompras       = array_fill_keys(array_keys($meses), 0);
            $serieCreditos      = array_fill_keys(array_keys($meses), 0);
            $objInventario      = (object)array("valor" => 0, "unidades" => 0);
            $porCobrar          = 0;
            $documentosCxc      = 0;
            $categorias         = array();
        }

        $dataSession["panel"] = array(
            "ocultarIndicadores"=> $ocultarIndicadores,
            "simbolo"           => $objCurrency->simbol,
            "hoy"               => $hoy->format("Y-m-d"),
            "mesNombre"         => $nombresMes[(int)$hoy->format("n") - 1] . " " . $hoy->format("Y"),
            "meses"             => array_values($meses),
            "ventas"            => array_values($serieVentas),
            "facturas"          => array_values($serieFacturas),
            "compras"           => array_map(function($x){ return round($x, 2); }, array_values($serieCompras)),
            "creditos"          => array_map(function($x){ return round($x, 2); }, array_values($serieCreditos)),
            "ventasMes"         => $serieVentas[$mesActual],
            "ventasVariacion"   => $variacion($serieVentas[$mesActual], $serieVentas[$mesAnterior]),
            "facturasMes"       => $serieFacturas[$mesActual],
            "facturasVariacion" => $variacion($serieFacturas[$mesActual], $serieFacturas[$mesAnterior]),
            "inventarioValor"   => round((float)$objInventario->valor, 2),
            "inventarioUnidades"=> round((float)$objInventario->unidades, 2),
            "porCobrar"         => round($porCobrar, 2),
            "documentosCxc"     => $documentosCxc,
            "categorias"        => $categorias,
            "topProductos"      => $topProductos,
            "stock"             => $this->Dashboard_Panel_Model->getAlertasStock($companyID, 5),
            "stockCriticos"     => (int)$objStock->criticos,
            "stockBajoMinimo"   => (int)$objStock->bajo_minimo,
            "facturasRecientes" => $this->Dashboard_Panel_Model->getFacturasRecientes($companyID, 6),
            "acciones"          => $accionesPermitidas,
            "permisos"          => $permisos,
        );
        return $dataSession;
    }

    /**
     * Indica si una url (controlador/metodo) esta en el menu del usuario.
     * Misma regla que usa cada controlador al entrar: urlPermited acepta la url exacta o su index.
     * @param array  $dataSession
     * @param string $controlador ej. app_invoice_billing
     * @param string $metodo      ej. add
     * @return bool
     */
    private function isUrlPermitidaPanel($dataSession, $controlador, $metodo)
    {
        if(APP_NEED_AUTHENTICATION != true)
            return true;

        return $this->core_web_permission->urlPermited(
            $controlador, $metodo, URL_SUFFIX,
            $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"],
            $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]
        );
    }

    /**
     * Url para crear una factura igual que el boton Nuevo de la lista de facturacion.
     * Usa el parametro INVOICE_PANTALLA_FACTURACION y la version de pantalla por tipo de compania.
     * Un mesero (no administrador) va a la lista, porque alli se le pide su clave.
     * @param array $dataSession
     * @return string
     */
    private function getUrlNuevaFacturaPanel($dataSession)
    {
        $companyID  = $dataSession["user"]->companyID;
        $esMesero   = !$dataSession["role"]->isAdmin && $this->isUrlPermitidaPanel($dataSession, "es_mesero", "index");
        if($esMesero)
            return base_url() . "/app_invoice_billing/index";

        $pantalla   = $this->core_web_parameter->getParameter("INVOICE_PANTALLA_FACTURACION", $companyID)->value;
        $settings   = $this->Company_Page_Setting_Model->get_rowByKeyAndController($dataSession["company"]->type, "app_invoice_billing");
        $version    = getBahavioSession($dataSession["company"]->type, "app_invoice_billing", "versionPantallaFacturacion", "", $settings);

        if($pantalla == "-")
            return base_url() . "/app_invoice_billing/add/codigoMesero/none" . $version;

        return base_url() . "/app_invoice_billing/" . $pantalla . "/companyID/0/transactionID/19/transactionMasterID/0/codigoMesero/none" . $version;
    }

    function getIndexDefault($dataSession)
    {

        $firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();


        //Obtener las Ventas de Contado del Mes Actual
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentasContadoMesActual = array();		
        $objListVentasContadoMesActual = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mes_Actual($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Ventas de Contado Mensuales
        $objFirstYearDate 				= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 					= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentaContadoMensuales 	= array();
		$objListVentaContadoMensuales 	= $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mensuales($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		

        //Obtener Ventas al Credito Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentasCreditoMensuales = array();
		$objListVentasCreditoMensuales = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Credito_Mes_Actual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		
		
       

        //Obtener Capital Mensual
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objPagosMensuales = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListCapitalMensualTemporal = $this->Transaction_Master_Detail_Model->Default_Pagos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListCapitalMensualTemporal)
            {
                array_push($objPagosMensuales, $objListCapitalMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


        //Renderizar Resultado
        $dataSession["objPagosMensuales"]					= $objPagosMensuales;
        $dataSession["objListVentasCreditoMensuales"]		= $objListVentasCreditoMensuales;
        $dataSession["objListVentasContadoMesActual"]		= $objListVentasContadoMesActual;
        $dataSession["objListVentaContadoMensuales"]		= $objListVentaContadoMensuales;
        return $dataSession;
    }
	
	function getIndexBalladares($dataSession)
    {

        $firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();


        //Obtener las Ventas de Contado del Mes Actual
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentasContadoMesActual = array();		
        $objListVentasContadoMesActual = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mes_Actual($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Ventas de Contado Mensuales
        $objFirstYearDate 				= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 					= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentaContadoMensuales 	= array();
		$objListVentaContadoMensuales 	= $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mensuales($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		

        //Obtener Ventas al Credito Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentasCreditoMensuales = array();
		$objListVentasCreditoMensuales = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Credito_Mes_Actual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		
		
       

        //Obtener Capital Mensual
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 			= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objPagosMensuales 		= array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListCapitalMensualTemporal = $this->Transaction_Master_Detail_Model->Default_Pagos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListCapitalMensualTemporal)
            {
                array_push($objPagosMensuales, $objListCapitalMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }
		
		
		//Obtener los pedidos entregados / no entregados
		//Semana en curso
		$objListPedidosEntregados 	= $this->Transaction_Master_Detail_Model->Balladares_PedidosEntregados_Semanales($dataSession["user"]->companyID);
		
		
		//Obtener los pedidos cancelados / no cancelados
		//Mes en curso
		$objListPedidosPagados	 	= $this->Transaction_Master_Detail_Model->Balladares_PedidosPagados_Mes($dataSession["user"]->companyID);


        //Renderizar Resultado
		$dataSession["objListPedidosEntregados"]					= $objListPedidosEntregados;
		$dataSession["objListPedidosPagados"]						= $objListPedidosPagados;
        $dataSession["objPagosMensuales"]							= $objPagosMensuales;
        $dataSession["objListVentasCreditoMensuales"]				= $objListVentasCreditoMensuales;
        $dataSession["objListVentasContadoMesActual"]				= $objListVentasContadoMesActual;
        $dataSession["objListVentaContadoMensuales"]				= $objListVentaContadoMensuales;
        return $dataSession;
    }

    function getIndexFunerariaBlandon($dataSession){

        $firstDateYear					= helper_PrimerDiaDelMes();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();

        if(
            $dataSession["role"]->name == "FN_BLANDON@ADMINISTRADOR" ||
            $dataSession["role"]->name == "SUPE ADMIN"
        )
        {
            $firstDateYear					= helper_PrimerDiaDelYear();
            $lastDateYear					= helper_UltimoDiaDelYear();
        }


        //Obtener servicios contratados
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListServiciosContratados = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListServiciosContratadosTemporal = $this->Transaction_Master_Detail_Model->FunerariaBlandon_Servicios_Contratados($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListServiciosContratadosTemporal)
            {
                array_push($objListServiciosContratados, $objListServiciosContratadosTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }

        //Obtener Pagos Mensuales Realizados
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListPagosMensualesRealizados = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListPagoMensualTemporal = $this->Transaction_Master_Detail_Model->FunerariaBlandon_Pagos_Mensuales_Realizados($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListPagoMensualTemporal)
            {
                array_push($objListPagosMensualesRealizados, $objListPagoMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


        //Obtener Cartera de Cobro
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListCarteraDeCobro = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListVentasCarteraDeCobroTemporal = $this->Transaction_Master_Detail_Model->FunerariaBlandon_Cartera_De_Cobros($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListVentasCarteraDeCobroTemporal)
            {
                array_push($objListCarteraDeCobro, $objListVentasCarteraDeCobroTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }

        //Obtener Facturacion Contado
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListFacturacionContado = array();
        $objListFacturacionContado = $this->Transaction_Master_Detail_Model->FunerariaBlandon_Facturacion_Contado($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objNowDate->format("Y-m-d") );


        //Renderizar Resultado
        $dataSession["objListServiciosContratados"]			= $objListServiciosContratados;
        $dataSession["objListPagosMensualesRealizados"]		= $objListPagosMensualesRealizados;
        $dataSession["objListCarteraDeCobro"]				= $objListCarteraDeCobro;
        $dataSession["objListFacturacionContado"]			= $objListFacturacionContado;
        return $dataSession;
    }

    function getIndexGymPowerHouse($dataSession)
    {

        $firstDateYear					= helper_PrimerDiaDelMes();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();

        if(
            $dataSession["role"]->name == "GYM_POWER_HOUSE@ADMINISTRADOR" ||
            $dataSession["role"]->name == "SUPE ADMIN"
        )
        {
            $firstDateYear					= helper_PrimerDiaDelYear();
            $lastDateYear					= helper_UltimoDiaDelYear();
        }

        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);

        //Obtener las Ventas de Contado del Mes Actual
        $objListVentasContadoMesActual 		= $this->Transaction_Master_Detail_Model->PowerHouseGym_Ventas_De_Contado_Mes_Actual($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objNowDate->format("Y-m-d") );

        //Obtener Ingresos por Membresias del Mes Actual
        $objListIngresosPorMembresias		= $this->Transaction_Master_Detail_Model->PowerHouseGym_Ingresos_Por_Membresias($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objNowDate->format("Y-m-d") );


        //Obtener Proyeccion de Membresias
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListProyeccionDeMembresias = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListProyeccionDeMembresiasTemporal = $this->Transaction_Master_Detail_Model->PowerHouseGym_Proyeccion_De_Membresias($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListProyeccionDeMembresiasTemporal)
            {
                array_push($objListProyeccionDeMembresias, $objListProyeccionDeMembresiasTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


        //Obtener Conteo de Membresias
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListConteoDeMembresias = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListVentasCreditoMensualTemporal = $this->Transaction_Master_Detail_Model->PowerHouseGym_Conteo_De_Membresias($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListVentasCreditoMensualTemporal)
            {
                array_push($objListConteoDeMembresias, $objListVentasCreditoMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


        //Renderizar Resultado
        $dataSession["objListVentasContadoMesActual"]		= $objListVentasContadoMesActual;
        $dataSession["objListIngresosPorMembresias"]		= $objListIngresosPorMembresias;
        $dataSession["objListProyeccionDeMembresias"]		= $objListProyeccionDeMembresias;
        $dataSession["objListConteoDeMembresias"]			= $objListConteoDeMembresias;
        return $dataSession;
    }
	function getIndexChic($dataSession)
	{
		$firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();


        //Obtener las Ventas de Contado del Mes Actual
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentasContadoMesActual = array();		
        $objListVentasContadoMesActual = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mes_Actual_Chic($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Ventas de Contado Mensuales
        $objFirstYearDate 				= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 					= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentaContadoMensuales 	= array();
		$objListVentaContadoMensuales 	= $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mensuales_Chic($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		

        //Obtener Ventas al Credito Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentasCreditoMensuales = array();
		$objListVentasCreditoMensuales = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Credito_Mes_Actual_Chic($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );
		
		
       

        //Obtener Capital Mensual
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objPagosMensuales = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListCapitalMensualTemporal = $this->Transaction_Master_Detail_Model->Default_Pagos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListCapitalMensualTemporal)
            {
                array_push($objPagosMensuales, $objListCapitalMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


        //Renderizar Resultado
        $dataSession["objPagosMensuales"]					= $objPagosMensuales;
        $dataSession["objListVentasCreditoMensuales"]		= $objListVentasCreditoMensuales;
        $dataSession["objListVentasContadoMesActual"]		= $objListVentasContadoMesActual;
        $dataSession["objListVentaContadoMensuales"]		= $objListVentaContadoMensuales;
		
		// personalizacion
		$showSales						= false;
		if(
            $dataSession["role"]->name == "CHIC@ADMINISTRADOR" ||
            $dataSession["role"]->name == "SUPE ADMIN"
        )
        {
            $showSales					= true;
        }
		$dataSession["showSales"]		= $showSales;
		return $dataSession;
	}

	function getIndexAgronic($dataSession)
    {
        $firstDateYear					= helper_PrimerDiaDelYear();
        $lastDateYear					= helper_UltimoDiaDelMes();
        $firstDate						= helper_PrimerDiaDelMes();
        $lastDate						= helper_UltimoDiaDelMes();


        //Obtener las Ventas de Contado del Mes Actual
        $objFirstDate 		= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objLastDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', $lastDate);
        $objLastDate->setTime(0, 0, 0);
        $objNowDate 		= \DateTime::createFromFormat('Y-m-d H:i:s', helper_getDate());
        $objNowDate->setTime(0, 0, 0);
        $objListVentasContadoMesActual = array();
        $objListVentasContadoMesActual = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mes_Actual($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Ventas de Contado Mensuales (Año actual)
        $objFirstYearDate 				= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 					= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentaContadoMensuales 	= array();
        $objListVentaContadoMensuales 	= $this->Transaction_Master_Detail_Model->Default_Ventas_De_Contado_Mensuales($dataSession["user"]->companyID, $objFirstDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Ventas al Credito Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 			= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objListVentasCreditoMensuales = array();
        $objListVentasCreditoMensuales = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Credito_Mes_Actual($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDate->format("Y-m-d") );


        //Obtener Pagos Mensuales
        $objFirstYearDate 		= \DateTime::createFromFormat('Y-m-d', $firstDateYear);
        $objFirstYearDate->setTime(0, 0, 0);
        $objFirstDate 			= \DateTime::createFromFormat('Y-m-d', $firstDate);
        $objFirstDate->setTime(0, 0, 0);
        $objPagosMensuales = array();
        while($objFirstYearDate <= $objFirstDate)
        {
            $objLastDayMont =  \DateTime::createFromFormat('Y-m-d', $objFirstYearDate->format("Y-m-d"));
            $objLastDayMont->modify('+1 month');
            $objLastDayMont->modify('-1 day');
            $objListCapitalMensualTemporal = $this->Transaction_Master_Detail_Model->Default_Pagos_Mensuales($dataSession["user"]->companyID, $objFirstYearDate->format("Y-m-d"),$objLastDayMont->format("Y-m-d") );
            if($objListCapitalMensualTemporal)
            {
                array_push($objPagosMensuales, $objListCapitalMensualTemporal[0]);
            }
            $objFirstYearDate->modify('+1 month');
        }


        //Obtener Ventas de Contado del Año Anterior (todo el año pasado)
        $prevYearStart 		= (intval(date('Y')) - 1) . '-01-01';
        $prevYearEnd   		= (intval(date('Y')) - 1) . '-12-31';
        $objListVentaContadoAnnioAnterior = array();
        $objListVentaContadoAnnioAnterior = $this->Transaction_Master_Detail_Model->Default_Ventas_De_Credito_Mes_Actual($dataSession["user"]->companyID, $prevYearStart,$prevYearEnd);


        //Renderizar Resultado
        $dataSession["objPagosMensuales"]					= $objPagosMensuales;
        $dataSession["objListVentasCreditoMensuales"]		= $objListVentasCreditoMensuales;
        $dataSession["objListVentasContadoMesActual"]		= $objListVentasContadoMesActual;
        $dataSession["objListVentaContadoMensuales"]		= $objListVentaContadoMensuales;
        $dataSession["objListVentaContadoAnnioAnterior"]	= $objListVentaContadoAnnioAnterior;
        return $dataSession;
    }
}
?>