<?php
//posme:2026-12-06
namespace App\Libraries;

use App\Libraries\financial\financial_amort;
use App\Models\Core\Catalog_Item_Model;
use App\Models\Core\Company_Parameter_Model;
use App\Models\Core\Transaction_Model;
use App\Models\Core\User_Model;
use App\Models\Customer_Credit_Amortization_Model;
use App\Models\Customer_Credit_Document_Endity_Related_Model;
use App\Models\Customer_Credit_Document_Model;
use App\Models\Customer_Credit_Line_Model;
use App\Models\Customer_Credit_Model;
use App\Models\Customer_Model;
use App\Models\Employee_Model;
use App\Models\Item_Model;
use App\Models\Provider_Model;
use App\Models\Transaction_Master_Detail_Credit_Model;
use App\Models\Transaction_Master_Detail_Model;
use App\Models\Transaction_Master_Detail_References_Model;
use App\Models\Transaction_Master_Info_Model;
use App\Models\Transaction_Master_Model;
use App\Models\Transaction_Master_References_Model;
use App\Models\Userwarehouse_Model;

/**
 * Facturas (tb_transaction_master_billing) creadas y anuladas desde codigo.
 *
 * Centraliza la logica que antes vivia en app_invoice_billing::insertElementMobil (crear)
 * y app_invoice_billing::delete (anular), para reutilizarla desde otros modulos
 * (sincronizacion movil, membresias de gimnasio, etc.).
 *
 * Ninguna funcion abre ni cierra transaccion de BD: el llamador hace
 * transStart / transCommit / transRollback. Ante cualquier error se lanza \Exception.
 *
 * $dataSession debe traer: user (companyID, branchID, userID, employeeID), role (roleID)
 * y company (flavorID).
 */
class core_web_invoice_credit
{
    const COMPONENT_BILLING = "tb_transaction_master_billing";

    /**
     * Crea una factura (TM + info + references + detalle + kardex + conceptos) y, si la causal
     * es de credito y el estado es aplicable, su documento de credito con amortizacion,
     * entidad relacionada y rebaja de la linea de credito y del credito general del cliente.
     *
     * Claves de $param (las marcadas * son obligatorias):
     *  - companyID*, entityID* (cliente/pagador), transactionCausalID*, currencyID*, transactionOn* (Y-m-d)
     *  - branchID (def. sesion), note (def. ""), statusID (def. primer estado aplicable del workflow)
     *  - customerCreditLineID: 0/null = primera linea activa del cliente (solo si la causal es de credito)
     *  - details*: [ ['itemID'|'itemNumber'|'itemBarCode', 'quantity', 'price', 'discount', 'referenceProduct'] ]
     *    itemBarCode no encontrado se omite (comportamiento movil); itemID/itemNumber no encontrado lanza Exception.
     *  - singleShare: true = 1 sola cuota (capital = monto, interes 0, dateApply = dateFirstShare) sin financial_amort
     *  - dateFirstShare (Y-m-d), term (plazo), periodPay (catalogItemID), interes
     *  - references: claves de tb_transaction_master_references (reference3, refernece4, refernece5, reference6...)
     *  - creditDocumentReference2, creditDocumentReference3
     *  - Opcionales usados por la sincronizacion movil: transactionNumber, counterComponent, transactionOn2,
     *    nextVisit, reference3, numberPhone, zoneID, mesaID, referenceClientName, referenceClientIdentifier,
     *    infoReference1, infoReference2, headerAmount, headerDiscount, fixedExpenses,
     *    validateCreditLineBalance (def. true)
     *
     * @param array $dataSession Sesion del usuario que crea la factura
     * @param array $param       Datos de la factura (ver arriba)
     * @return array ['transactionMasterID','transactionID','transactionNumber','customerCreditDocumentID','amount']
     */
    function createInvoice($dataSession, $param)
    {
        $core_web_tools                     = new core_web_tools();
        $core_web_transaction               = new core_web_transaction();
        $core_web_currency                  = new core_web_currency();
        $core_web_parameter                 = new core_web_parameter();
        $core_web_workflow                  = new core_web_workflow();
        $core_web_counter                   = new core_web_counter();
        $core_web_auditoria                 = new core_web_auditoria();
        $core_web_transaction_master_detail = new core_web_transaction_master_detail();
        $core_web_inventory                 = new core_web_inventory();
        $core_web_concept                   = new core_web_concept();

        $Company_Parameter_Model                        = new Company_Parameter_Model();
        $Transaction_Model                              = new Transaction_Model();
        $Employee_Model                                 = new Employee_Model();
        $Provider_Model                                 = new Provider_Model();
        $Customer_Model                                 = new Customer_Model();
        $Userwarehouse_Model                            = new Userwarehouse_Model();
        $User_Model                                     = new User_Model();
        $Transaction_Master_Model                       = new Transaction_Master_Model();
        $Transaction_Master_Info_Model                  = new Transaction_Master_Info_Model();
        $Transaction_Master_References_Model            = new Transaction_Master_References_Model();
        $Item_Model                                     = new Item_Model();
        $Transaction_Master_Detail_Model                = new Transaction_Master_Detail_Model();
        $Transaction_Master_Detail_Credit_Model         = new Transaction_Master_Detail_Credit_Model();
        $Transaction_Master_Detail_References_Model     = new Transaction_Master_Detail_References_Model();
        $Customer_Credit_Line_Model                     = new Customer_Credit_Line_Model();
        $request                                        = \Config\Services::request();

        //Validar parametros minimos
        foreach (["companyID", "entityID", "transactionCausalID", "currencyID", "transactionOn"] as $key) {
            if (!isset($param[$key]) || $param[$key] === "" || $param[$key] === null)
                throw new \Exception("FALTA EL PARAMETRO '" . $key . "' PARA CREAR LA FACTURA");
        }
        if (!isset($param["details"]) || !is_array($param["details"]))
            throw new \Exception("FALTA EL DETALLE DE LA FACTURA");

        //Obtener el Componente de Transacciones Facturacion
        $objComponentBilling = $core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_BILLING);
        if (!$objComponentBilling)
            throw new \Exception("EL COMPONENTE 'tb_transaction_master_billing' NO EXISTE...");

        $objComponentItem = $core_web_tools->getComponentIDBy_ComponentName("tb_item");
        if (!$objComponentItem)
            throw new \Exception("EL COMPONENTE 'tb_item' NO EXISTE...");

        $companyID              = $param["companyID"];
        $branchID               = isset($param["branchID"]) && $param["branchID"] ? $param["branchID"] : $dataSession["user"]->branchID;
        $roleID                 = $dataSession["role"]->roleID;
        $objListComanyParameter = $Company_Parameter_Model->get_rowByCompanyID($companyID);
        $transactionID          = $core_web_transaction->getTransactionID($companyID, self::COMPONENT_BILLING, 0);
        $objT                   = $Transaction_Model->getByCompanyAndTransaction($companyID, $transactionID);
        $employee               = $Employee_Model->get_rowByEntityID($companyID, $dataSession["user"]->employeeID);
        $singleShare            = isset($param["singleShare"]) && $param["singleShare"] === true;

        //Valores de tasa de cambio
        date_default_timezone_set(APP_TIMEZONE);
        $objCurrencyDolares     = $core_web_currency->getCurrencyExternal($companyID);
        $objCurrencyCordoba     = $core_web_currency->getCurrencyDefault($companyID);

        $objParameterAmortizationDuranteFactura = $core_web_parameter->getParameterFiltered($objListComanyParameter, "INVOICE_PARAMTER_AMORITZATION_DURAN_INVOICE")->value;
        $objParameterUnitDefault                = $core_web_parameter->getParameterFiltered($objListComanyParameter, "INVENTORY_UNITMEASURE_ID_DEFAULT")->value;
        $objParameterCXC_DAY_EXCLUDED_IN_CREDIT = $core_web_parameter->getParameterFiltered($objListComanyParameter, "CXC_DAY_EXCLUDED_IN_CREDIT")->value;

        //Saber si es al credito
        $parameterCausalTypeCredit  = $core_web_parameter->getParameterFiltered($objListComanyParameter, "INVOICE_BILLING_CREDIT");
        $causalIDTypeCredit         = explode(",", $parameterCausalTypeCredit->value);
        $exisCausalInCredit         = array_search($param["transactionCausalID"], $causalIDTypeCredit);
        $isCredit                   = ($exisCausalInCredit || $exisCausalInCredit === 0);

        $objParameterProviderDefault = $core_web_parameter->getParameter("CXP_PROVIDER_DEFAULT", $companyID)->value;
        $providerDefault             = $Provider_Model->get_rowByProviderNumber($companyID, $objParameterProviderDefault);

        $customer = $Customer_Model->get_rowByEntity($companyID, $param["entityID"]);
        if (!$customer)
            throw new \Exception("EL CLIENTE NO EXISTE. entityID=" . $param["entityID"]);

        //Bodega de despacho del usuario
        $objListWarehouseTipoDespacho = $Userwarehouse_Model->getRowByUserIDAndFacturable($companyID, $dataSession["user"]->userID);
        if (!$objListWarehouseTipoDespacho) {
            log_message("error", "El usuario no tiene una bodega tipo despacho configurada");
            throw new \Exception("El usuario no tiene una bodega tipo despacho configurada");
        }
        $warehouseID = $objListWarehouseTipoDespacho[0]->warehouseID;

        //Estado: el indicado o el primer estado aplicable del workflow
        $statusID = isset($param["statusID"]) && $param["statusID"]
            ? $param["statusID"]
            : $core_web_workflow->getWorkflowStageApplyFirst(self::COMPONENT_BILLING, "statusID", $companyID, $branchID, $roleID)[0]->workflowStageID;
        $isApplicable = $core_web_workflow->validateWorkflowStage(self::COMPONENT_BILLING, "statusID", $statusID, COMMAND_APLICABLE, $companyID, $branchID, $roleID);

        //Linea de credito: se resuelve si la causal es de credito; es obligatoria solo si la factura se aplica
        //(una proforma/registrada al credito no crea documento de credito)
        $customerCreditLineIDParam = isset($param["customerCreditLineID"]) ? $param["customerCreditLineID"] : null;
        $objCustomerCreditLine     = null;
        if ($isCredit) {
            if ($customerCreditLineIDParam) {
                $objCustomerCreditLine = $Customer_Credit_Line_Model->get_rowByPK($customerCreditLineIDParam);
            } else {
                $objListLine = $Customer_Credit_Line_Model->get_rowByEntity($companyID, $customer->branchID, $customer->entityID);
                if ($objListLine && count($objListLine) > 0)
                    $objCustomerCreditLine = $objListLine[0];
            }
            if (!$objCustomerCreditLine && $isApplicable)
                throw new \Exception("EL CLIENTE NO TIENE LINEA DE CREDITO");
        }

        $transactionNumber  = isset($param["transactionNumber"]) ? $param["transactionNumber"] : "";
        $counterComponent   = isset($param["counterComponent"]) && $param["counterComponent"] ? $param["counterComponent"] : self::COMPONENT_BILLING;
        $transactionOn2     = array_key_exists("transactionOn2", $param) ? $param["transactionOn2"] : $param["transactionOn"];
        $nextVisit          = array_key_exists("nextVisit", $param) ? $param["nextVisit"] : $transactionOn2;
        $plazo              = array_key_exists("term", $param) ? $param["term"] : ($singleShare ? "1" : ($objCustomerCreditLine ? $objCustomerCreditLine->term : "0"));
        $periodPayTM        = array_key_exists("periodPay", $param) ? $param["periodPay"] : ($objCustomerCreditLine ? $objCustomerCreditLine->periodPay : null);
        $reference3         = isset($param["reference3"]) && trim($param["reference3"]) !== "" ? trim($param["reference3"]) : $User_Model->get_UserByUserIDAndCompanyID($companyID, $dataSession["user"]->userID)->firstName;
        $fixedExpenses      = isset($param["fixedExpenses"]) ? $param["fixedExpenses"] : (isset($param["interes"]) ? $param["interes"] : 0);

        $objTM                          = array();
        $objTM["companyID"]             = $companyID;
        $objTM["transactionID"]         = $transactionID;
        $objTM["branchID"]              = $branchID;
        $objTM["transactionNumber"]     = $transactionNumber == "" ? $core_web_counter->goNextNumber($companyID, $branchID, $counterComponent, 0) : $transactionNumber;
        $objTM["transactionCausalID"]   = $param["transactionCausalID"];
        $objTM["entityID"]              = $customer->entityID;
        $objTM["transactionOn"]         = $param["transactionOn"];
        $objTM["transactionOn2"]        = $transactionOn2;
        $objTM["statusIDChangeOn"]      = date("Y-m-d H:i:s");
        $objTM["componentID"]           = $objComponentBilling->componentID;
        $objTM["note"]                  = isset($param["note"]) ? $param["note"] : "";
        $objTM["sign"]                  = $objT->signInventory;
        $objTM["currencyID"]            = $param["currencyID"];
        $objTM["currencyID2"]           = $core_web_currency->getTarget($companyID, $objTM["currencyID"]);
        $objTM["exchangeRate"]          = $core_web_currency->getRatio($companyID, date("Y-m-d"), 1, $objTM["currencyID2"], $objTM["currencyID"]);
        $objTM["reference1"]            = $providerDefault->entityID;
        $objTM["descriptionReference"]  = "reference1:entityID del proveedor de credito para las facturas al credito,reference4: customerCreditLineID linea de credito del cliente";
        $objTM["reference2"]            = $plazo;
        $objTM["reference3"]            = $reference3;
        $objTM["reference4"]            = $objCustomerCreditLine ? $objCustomerCreditLine->customerCreditLineID : (is_null($customerCreditLineIDParam) ? "0" : $customerCreditLineIDParam);
        $objTM["statusID"]              = $statusID;
        $objTM["amount"]                = 0;
        $objTM["isApplied"]             = 0;
        $objTM["journalEntryID"]        = 0;
        $objTM["classID"]               = NULL;
        $objTM["areaID"]                = NULL;
        $objTM["sourceWarehouseID"]     = $warehouseID;
        $objTM["targetWarehouseID"]     = NULL;
        $objTM["isActive"]              = 1;
        $objTM["tax2"]                  = 0;
        $objTM["tax4"]                  = 0;
        $objTM["discount"]              = 0;
        $objTM["periodPay"]             = $periodPayTM;
        $objTM["nextVisit"]             = $nextVisit;
        $objTM["numberPhone"]           = isset($param["numberPhone"]) ? trim($param["numberPhone"]) : "";
        $objTM["entityIDSecondary"]     = $employee ? $employee->entityID : NULL;
        $objTM["dayExcluded"]           = $objParameterCXC_DAY_EXCLUDED_IN_CREDIT;
        $core_web_auditoria->setAuditCreated($objTM, $dataSession, $request);

        $transactionMasterID = $Transaction_Master_Model->insert_app_posme($objTM);

        //Crear la Carpeta para almacenar los Archivos del Documento
        $documentoPath = PATH_FILE_OF_APP . "/company_" . $companyID . "/component_" . $objComponentBilling->componentID . "/component_item_" . $transactionMasterID;
        if (!file_exists($documentoPath)) {
            mkdir($documentoPath, 0755, true);
            chmod($documentoPath, 0755);
        }

        //Recibido (solo facturas de contado que traen monto de encabezado, ej. movil)
        $amountDolares  = 0;
        $amountCordobas = 0;
        if (isset($param["headerAmount"])) {
            $headerNeto = $param["headerAmount"] - (isset($param["headerDiscount"]) ? $param["headerDiscount"] : 0);
            if ($objTM["currencyID"] == $objCurrencyCordoba->currencyID)
                $amountCordobas = $headerNeto;
            else if ($objTM["currencyID"] == $objCurrencyDolares->currencyID)
                $amountDolares = $headerNeto;
        }

        //Ingresar Informacion Adicional
        $bankDefault                                    = $core_web_parameter->getParameterFiltered($objListComanyParameter, "INVOICE_BILLING_BANKID_DEFAULT")->value;
        $objTMInfo                                      = array();
        $objTMInfo["companyID"]                         = $companyID;
        $objTMInfo["transactionID"]                     = $transactionID;
        $objTMInfo["transactionMasterID"]               = $transactionMasterID;
        $objTMInfo["zoneID"]                            = (isset($param["zoneID"]) && intval($param["zoneID"]) > 0) ? intval($param["zoneID"]) : $core_web_parameter->getParameterFiltered($objListComanyParameter, "INVOICE_BILLING_ZONEID_DEFAULT")->value;
        $objTMInfo["mesaID"]                            = isset($param["mesaID"]) ? $param["mesaID"] : 0;
        $objTMInfo["routeID"]                           = 0;
        $objTMInfo["referenceClientName"]               = isset($param["referenceClientName"]) ? $param["referenceClientName"] : "";
        $objTMInfo["referenceClientIdentifier"]         = (isset($param["referenceClientIdentifier"]) && trim($param["referenceClientIdentifier"]) !== "") ? trim($param["referenceClientIdentifier"]) : $customer->identification;
        $objTMInfo["receiptAmount"]                     = $isCredit ? 0 : $amountCordobas;
        $objTMInfo["receiptAmountDol"]                  = $isCredit ? 0 : $amountDolares;
        $objTMInfo["receiptAmountPoint"]                = 0;
        $objTMInfo["receiptAmountBank"]                 = 0;
        $objTMInfo["receiptAmountBankDol"]              = 0;
        $objTMInfo["receiptAmountCardDol"]              = 0;
        $objTMInfo["receiptAmountCard"]                 = 0;
        $objTMInfo["changeAmount"]                      = 0;
        $objTMInfo["receiptAmountBankReference"]        = 0;
        $objTMInfo["receiptAmountBankDolReference"]     = 0;
        $objTMInfo["receiptAmountCardBankReference"]    = 0;
        $objTMInfo["receiptAmountCardBankDolReference"] = 0;
        $objTMInfo["receiptAmountBankID"]               = $bankDefault;
        $objTMInfo["receiptAmountBankDolID"]            = $bankDefault;
        $objTMInfo["receiptAmountCardBankID"]           = $bankDefault;
        $objTMInfo["receiptAmountCardBankDolID"]        = $bankDefault;
        $objTMInfo["reference1"]                        = isset($param["infoReference1"]) ? $param["infoReference1"] : "";
        $objTMInfo["reference2"]                        = isset($param["infoReference2"]) ? $param["infoReference2"] : "";
        $Transaction_Master_Info_Model->insert_app_posme($objTMInfo);

        //Ingresar TransactionMaster Reference (reference1 = numero de exoneracion, reference2 = aplica exoneracion)
        $objTMReference                         = array();
        $objTMReference["transactionMasterID"]  = $transactionMasterID;
        $objTMReference["reference1"]           = "";
        $objTMReference["reference2"]           = "0";
        if (isset($param["references"]) && is_array($param["references"])) {
            foreach ($param["references"] as $key => $value)
                $objTMReference[$key] = $value;
        }
        $objTMReference["createdOn"]            = helper_getDateTime();
        $objTMReference["isActive"]             = 1;
        $Transaction_Master_References_Model->insert_app_posme($objTMReference);

        //Detalle
        $tax1Total      = 0;
        $tax2Total      = 0;
        $subAmountTotal = 0;
        $discountTotal  = 0;
        $listPriceID    = $core_web_parameter->getParameterFiltered($objListComanyParameter, "INVOICE_DEFAULT_PRICELIST")->value;

        foreach ($param["details"] as $value) {
            $value = (array)$value;
            if (isset($value["itemBarCode"])) {
                //Comportamiento movil: el codigo de barras no encontrado se omite
                $objItem = $Item_Model->get_rowByCodeBarra($companyID, $value["itemBarCode"]);
                if (!isset($objItem))
                    continue;
            } else if (isset($value["itemID"]) && $value["itemID"]) {
                $objItem = $Item_Model->get_rowByPK($companyID, $value["itemID"]);
                if (!$objItem)
                    throw new \Exception("EL PRODUCTO NO EXISTE. itemID=" . $value["itemID"]);
            } else {
                $itemNumber = isset($value["itemNumber"]) ? $value["itemNumber"] : "";
                $objItem    = $Item_Model->get_rowByCode($companyID, $itemNumber);
                if (!$objItem)
                    throw new \Exception("EL PRODUCTO NO EXISTE. itemNumber=" . $itemNumber);
            }

            $itemID                 = $objItem->itemID;
            $quantity               = $value["quantity"];
            $price                  = $value["price"];
            $discount               = isset($value["discount"]) ? $value["discount"] : 0;
            $comisionPorcentage     = $core_web_transaction_master_detail->getPorcentageComision($companyID, $listPriceID, $itemID, $price, 154 /*publico*/);
            $ivaPercentage          = 0;
            $taxServicesPercentage  = 0;
            $unitaryAmount          = $price * (1 + $ivaPercentage);
            $tax1                   = $price * $ivaPercentage;
            $tax2                   = $price * $taxServicesPercentage;

            //Actualizar uso
            $objItemDataUso                     = array();
            $objItemDataUso["dateLastUse"]      = helper_getDateTime();
            $objItemDataUso["quantityInvoice"]  = $objItem->quantityInvoice + $quantity;
            $Item_Model->update_app_posme($companyID, $itemID, $objItemDataUso);

            $objTMD                                 = array();
            $objTMD["companyID"]                    = $companyID;
            $objTMD["transactionID"]                = $transactionID;
            $objTMD["transactionMasterID"]          = $transactionMasterID;
            $objTMD["componentID"]                  = $objComponentItem->componentID;
            $objTMD["componentItemID"]              = $itemID;
            $objTMD["quantity"]                     = $quantity;
            $objTMD["skuQuantity"]                  = 1;
            $objTMD["skuQuantityBySku"]             = $quantity;
            $objTMD["unitaryCost"]                  = $objItem->cost;
            $objTMD["cost"]                         = $quantity * $objItem->cost;
            $objTMD["unitaryPrice"]                 = $price;
            $objTMD["unitaryAmount"]                = $unitaryAmount;
            $objTMD["amount"]                       = $quantity * $unitaryAmount;
            $objTMD["tax1"]                         = $tax1;
            $objTMD["tax2"]                         = $tax2;
            $objTMD["tax3"]                         = 0;
            $objTMD["discount"]                     = $discount;
            $objTMD["promotionID"]                  = 0;
            $objTMD["reference1"]                   = "";
            $objTMD["reference2"]                   = "";
            $objTMD["reference3"]                   = '0';
            $objTMD["itemNameLog"]                  = $objItem->name;
            $objTMD["itemNameDescriptionLog"]       = $objItem->description;
            $objTMD["catalogStatusID"]              = 0;
            $objTMD["inventoryStatusID"]            = 0;
            $objTMD["isActive"]                     = 1;
            $objTMD["quantityStock"]                = 0;
            $objTMD["quantiryStockInTraffic"]       = 0;
            $objTMD["quantityStockUnaswared"]       = 0;
            $objTMD["remaingStock"]                 = 0;
            $objTMD["expirationDate"]               = NULL;
            $objTMD["inventoryWarehouseSourceID"]   = $objTM["sourceWarehouseID"];
            $objTMD["inventoryWarehouseTargetID"]   = $objTM["targetWarehouseID"];
            $objTMD["skuCatalogItemID"]             = $objParameterUnitDefault;
            $objTMD["skuFormatoDescription"]        = 'UNIDAD';
            $objTMD["amountCommision"]              = $price * $comisionPorcentage * $quantity;
            $objTMD["typePriceID"]                  = 154 /*publico*/;
            $objTMD["tax4"]                         = $discount; //descuento propio de la linea

            //Impuestos del maestro = impuesto unitario por cantidad
            $tax1Total          = $tax1Total + ($tax1 * $quantity);
            $tax2Total          = $tax2Total + ($tax2 * $quantity);
            $subAmountTotal     = $subAmountTotal + ($quantity * $price);
            $discountTotal      = $discountTotal + $discount;
            $transactionMasterDetailID_ = $Transaction_Master_Detail_Model->insert_app_posme($objTMD);

            $objTMDC                                = array();
            $objTMDC["transactionMasterID"]         = $transactionMasterID;
            $objTMDC["transactionMasterDetailID"]   = $transactionMasterDetailID_;
            $objTMDC["reference1"]                  = $fixedExpenses;
            $objTMDC["reference2"]                  = "1";
            $objTMDC["reference3"]                  = "0";
            $objTMDC["reference4"]                  = "";
            $objTMDC["reference5"]                  = "";
            $objTMDC["reference9"]                  = "reference1: Porcentaje de Gastos Fijo para las facturas de credito,reference2: Escritura Publica,reference3: Primer Linea del Protocolo";
            $Transaction_Master_Detail_Credit_Model->insert_app_posme($objTMDC);

            $objTMDR                                = array();
            $objTMDR["transactionMasterDetailID"]   = $transactionMasterDetailID_;
            $objTMDR["componentID"]                 = $objComponentItem->componentID;
            $objTMDR["componentItemID"]             = $objItem->itemID;
            $objTMDR["quantity"]                    = $objTMD["quantity"];
            $objTMDR["createdOn"]                   = date("Y-m-d H:i:s");
            $objTMDR["reference1"]                  = "";
            $objTMDR["reference2"]                  = isset($value["referenceProduct"]) ? $value["referenceProduct"] : "";
            $objTMDR["isActive"]                    = 1;
            $objTMDR["sales"]                       = 0;
            $Transaction_Master_Detail_References_Model->insert_app_posme($objTMDR);
        }

        //Actualizar Transaccion
        $amountTotal        = $subAmountTotal - $discountTotal;
        $tax4               = $subAmountTotal != 0 ? (($discountTotal / $subAmountTotal) * 100) : 0;
        $objTM["amount"]    = $amountTotal;
        $objTM["tax1"]      = $tax1Total;
        $objTM["tax2"]      = $tax2Total;
        $objTM["tax4"]      = $tax4;
        $objTM["subAmount"] = $subAmountTotal;
        $objTM["discount"]  = $discountTotal;
        $Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objTM);

        $customerCreditDocumentID = 0;

        //Aplicar el Documento?
        if ($isApplicable) {

            //Acumular punto del cliente.
            if ($objTMInfo["receiptAmountPoint"] <= 0 && $objTM["currencyID"] == $objCurrencyCordoba->currencyID) {
                $objCustomer                    = $Customer_Model->get_rowByEntity($companyID, $objTM["entityID"]);
                $objCustomerNew                 = array();
                $objCustomerNew["balancePoint"] = $objCustomer->balancePoint + $amountTotal;
                $Customer_Model->update_app_posme($objCustomer->companyID, $objCustomer->branchID, $objCustomer->entityID, $objCustomerNew);
            }

            //Ingresar en Kardex.
            $core_web_inventory->calculateKardexNewOutput($companyID, $transactionID, $transactionMasterID);

            //Crear Conceptos.
            $core_web_concept->billing($companyID, $transactionID, $transactionMasterID);

            //si la factura es de credito
            if ($isCredit) {
                $customerCreditDocumentID = $this->createCreditDocument(
                    $dataSession,
                    $param,
                    $objTM,
                    $objTMInfo,
                    $objCustomerCreditLine,
                    $amountTotal,
                    $singleShare,
                    $objParameterAmortizationDuranteFactura,
                    $objCurrencyCordoba,
                    $objCurrencyDolares,
                    $branchID,
                    $roleID
                );
            }
        }

        return array(
            "transactionMasterID"       => $transactionMasterID,
            "transactionID"             => $transactionID,
            "transactionNumber"         => $objTM["transactionNumber"],
            "customerCreditDocumentID"  => $customerCreditDocumentID,
            "amount"                    => $amountTotal
        );
    }

    /**
     * Crea el documento de credito de una factura aplicada (flujo movil / createInvoice):
     * calcula plazo, interes, monto y montos por moneda y delega la persistencia en saveCreditDocument.
     *
     * @param array  $dataSession                             Sesion del usuario
     * @param array  $param                                   Parametros de createInvoice (interes, periodPay, dateFirstShare, creditDocumentReference2/3, validateCreditLineBalance)
     * @param array  $objTM                                   Maestro de la factura
     * @param array  $objTMInfo                               Informacion adicional (recibidos)
     * @param object $objCustomerCreditLine                   Linea de credito del cliente
     * @param float  $amountTotal                             Total de la factura
     * @param bool   $singleShare                             true = una sola cuota
     * @param string $objParameterAmortizationDuranteFactura  Valor de INVOICE_PARAMTER_AMORITZATION_DURAN_INVOICE
     * @param object $objCurrencyCordoba                      Moneda por defecto
     * @param object $objCurrencyDolares                      Moneda externa
     * @param int    $branchID
     * @param int    $roleID
     * @return int customerCreditDocumentID
     */
    function createCreditDocument($dataSession, $param, $objTM, $objTMInfo, $objCustomerCreditLine, $amountTotal, $singleShare, $objParameterAmortizationDuranteFactura, $objCurrencyCordoba, $objCurrencyDolares, $branchID, $roleID)
    {
        $Catalog_Item_Model = new Catalog_Item_Model();
        $companyID          = $objTM["companyID"];

        //CORRECCION (bug A/B/D): tasa C$ por US$ con 8 decimales de tb_exchange_rate (fecha de la factura),
        //independiente de la convencion de la empresa. $param["cordobasPorDolar"] permite fijarla (pruebas).
        $cordobasPorDolar = isset($param["cordobasPorDolar"]) && $param["cordobasPorDolar"] ? $param["cordobasPorDolar"] : (new core_web_currency())->getCordobasPorDolar($companyID, $objTM["transactionOn"]);

        //CORRECCION (bug G): la fecha del primer pago debe ser un dia cobrable (en una sola cuota no se valida)
        if (!$singleShare)
            $this->validarFechaPrimerPago($companyID, $objTM["transactionOn2"], $objParameterAmortizationDuranteFactura == "true" ? $objTM["dayExcluded"] : $objCustomerCreditLine->dayExcluded);

        //Calculo del documento (funcion pura)
        $calc = $this->calcularDocumentoCredito($objCustomerCreditLine, $objTM, $objTMInfo, $amountTotal, $singleShare, $objParameterAmortizationDuranteFactura, $param, $cordobasPorDolar);

        $objCustomerCreditDocument                          = array();
        $objCustomerCreditDocument["companyID"]             = $companyID;
        $objCustomerCreditDocument["entityID"]              = $objCustomerCreditLine->entityID;
        $objCustomerCreditDocument["customerCreditLineID"]  = $objCustomerCreditLine->customerCreditLineID;
        $objCustomerCreditDocument["documentNumber"]        = $objTM["transactionNumber"];
        $objCustomerCreditDocument["dateOn"]                = $objTM["transactionOn"];
        $objCustomerCreditDocument["exchangeRate"]          = $objTM["exchangeRate"];
        $objCustomerCreditDocument["interes"]               = $calc["interes"];
        $objCustomerCreditDocument["term"]                  = $calc["term"];
        $objCustomerCreditDocument["amount"]                = $calc["amount"];
        $objCustomerCreditDocument["balance"]               = $calc["balance"];
        if (array_key_exists("termDecimal", $calc))
            $objCustomerCreditDocument["termDecimal"]       = $calc["termDecimal"];
        $objCustomerCreditDocument["currencyID"]            = $objTM["currencyID"];
        $objCustomerCreditDocument["reference1"]            = $objTM["note"];
        $objCustomerCreditDocument["reference2"]            = isset($param["creditDocumentReference2"]) ? $param["creditDocumentReference2"] : "";
        $objCustomerCreditDocument["reference3"]            = isset($param["creditDocumentReference3"]) ? $param["creditDocumentReference3"] : "";
        $objCustomerCreditDocument["isActive"]              = 1;
        $objCustomerCreditDocument["providerIDCredit"]      = $objTM["reference1"];
        $objCustomerCreditDocument["periodPay"]             = $calc["periodPay"];
        $objCustomerCreditDocument["typeAmortization"]      = $objCustomerCreditLine->typeAmortization;
        $objCustomerCreditDocument["reportSinRiesgo"]       = 1;

        //Montos del credito en ambas monedas (funcion pura)
        $montos = $this->montosCredito($objCustomerCreditDocument["amount"], $objTM["currencyID"], $cordobasPorDolar, $objCustomerCreditLine->currencyID, $objCurrencyCordoba->currencyID, $objCurrencyDolares->currencyID);

        //Tabla de amortizacion
        if ($singleShare) {
            $amortization = array(
                "mode"           => "single",
                "dateFirstShare" => isset($param["dateFirstShare"]) && $param["dateFirstShare"] ? $param["dateFirstShare"] : $objTM["transactionOn"]
            );
        } else {
            $objCatalogItemDayExclude = $Catalog_Item_Model->get_rowByCatalogItemID($calc["dayExcludedFromTM"] ? $objTM["dayExcluded"] : $objCustomerCreditLine->dayExcluded);
            $periodPay                = $Catalog_Item_Model->get_rowByCatalogItemID($objParameterAmortizationDuranteFactura == "true" ? $objTM["periodPay"] : $objCustomerCreditLine->periodPay);
            $amortization = array(
                "mode"              => "amort",
                "numberPay"         => $calc["plazoAmortizacion"],
                "periodPaySequence" => $periodPay->sequence,
                "firstDate"         => $objTM["transactionOn2"],
                "typeAmortization"  => $objCustomerCreditLine->typeAmortization,
                "dayExcluded"       => $objCatalogItemDayExclude
            );
        }

        //Validar saldo de la linea (la sincronizacion movil lo desactiva para conservar su comportamiento)
        $validateBalance = !isset($param["validateCreditLineBalance"]) || $param["validateCreditLineBalance"] !== false;

        return $this->saveCreditDocument($dataSession, array(
            "companyID"                 => $companyID,
            "branchID"                  => $branchID,
            "roleID"                    => $roleID,
            "customerCreditLine"        => $objCustomerCreditLine,
            "document"                  => $objCustomerCreditDocument,
            "amortization"              => $amortization,
            "createEntityRelated"       => true,
            "discountCustomerCreditDol" => $montos["dolar"],
            "discountCreditLine"        => $montos["linea"],
            "validateLineBalance"       => $validateBalance
        ));
    }

    /**
     * Persistencia comun del documento de credito con valores YA calculados por el llamador:
     * inserta el documento, su tabla de amortizacion, la entidad relacionada (opcional) y
     * rebaja tb_customer_credit.balanceDol y tb_customer_credit_line.balance (opcionales).
     * Orden de escrituras: documento, cuotas, entidad relacionada, credito general, linea.
     * No abre transaccion.
     *
     * Claves de $credit:
     *  - companyID, branchID, roleID
     *  - customerCreditLine: objeto de la linea (entityID, companyID, branchID, balance, customerCreditLineID)
     *  - document: columnas de tb_customer_credit_document (statusID se calcula si no viene)
     *  - amortization: ['mode' => 'amort', 'numberPay', 'periodPaySequence', 'firstDate', 'typeAmortization',
     *                   'dayExcluded' (objeto catalogo o null), 'amount' (def. document.amount), 'interes' (def. document.interes)]
     *                  o ['mode' => 'single', 'dateFirstShare' (Y-m-d)]
     *  - createEntityRelated: bool (def. true)
     *  - discountCustomerCreditDol: monto a rebajar de balanceDol o null para no tocarlo
     *  - discountCreditLine: monto (en moneda de la linea) a rebajar de la linea o null para no tocarla
     *  - validateLineBalance: bool (def. false) valida que la linea cubra discountCreditLine
     *
     * @param array $dataSession Sesion del usuario
     * @param array $credit      Datos del credito (ver arriba)
     * @return int customerCreditDocumentID
     */
    function saveCreditDocument($dataSession, $credit)
    {
        $core_web_workflow                              = new core_web_workflow();
        $core_web_parameter                             = new core_web_parameter();
        $core_web_catalog                               = new core_web_catalog();
        $core_web_auditoria                             = new core_web_auditoria();
        $financial_amort                                = new financial_amort();
        $Customer_Credit_Document_Model                 = new Customer_Credit_Document_Model();
        $Customer_Credit_Amortization_Model             = new Customer_Credit_Amortization_Model();
        $Customer_Credit_Document_Endity_Related_Model  = new Customer_Credit_Document_Endity_Related_Model();
        $Customer_Credit_Model                          = new Customer_Credit_Model();
        $Customer_Credit_Line_Model                     = new Customer_Credit_Line_Model();
        $request                                        = \Config\Services::request();

        $companyID              = $credit["companyID"];
        $branchID               = $credit["branchID"];
        $roleID                 = $credit["roleID"];
        $objCustomerCreditLine  = $credit["customerCreditLine"];
        $objDocument            = $credit["document"];
        $amortization           = $credit["amortization"];
        $createEntityRelated    = !isset($credit["createEntityRelated"]) || $credit["createEntityRelated"] !== false;
        $discountDol            = isset($credit["discountCustomerCreditDol"]) ? $credit["discountCustomerCreditDol"] : null;
        $discountLine           = isset($credit["discountCreditLine"]) ? $credit["discountCreditLine"] : null;
        $validateLineBalance    = isset($credit["validateLineBalance"]) && $credit["validateLineBalance"] === true;

        //Validar saldo de la linea antes de escribir
        if ($validateLineBalance && $discountLine !== null && round((float)$objCustomerCreditLine->balance, 2) < round((float)$discountLine, 2))
            throw new \Exception("LA LINEA DE CREDITO NO TIENE SALDO SUFICIENTE. Saldo: " . number_format((float)$objCustomerCreditLine->balance, 2) . " Monto: " . number_format((float)$discountLine, 2));

        if (!isset($objDocument["statusID"]))
            $objDocument["statusID"] = $core_web_workflow->getWorkflowInitStage("tb_customer_credit_document", "statusID", $companyID, $branchID, $roleID)[0]->workflowStageID;

        $customerCreditDocumentID = $Customer_Credit_Document_Model->insert_app_posme($objDocument);
        $statusAmortizationID     = $core_web_workflow->getWorkflowInitStage("tb_customer_credit_amoritization", "statusID", $companyID, $branchID, $roleID)[0]->workflowStageID;

        //Cuotas
        if ($amortization["mode"] == "single") {
            $rows = array($this->filaCuotaUnica($customerCreditDocumentID, $objDocument["amount"], $amortization["dateFirstShare"], $statusAmortizationID));
        } else {
            $objCatalogItem_DiasNoCobrables = $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES", $companyID);
            $objCatalogItem_DiasFeriados365 = $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_365", $companyID);
            $objCatalogItem_DiasFeriados366 = $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_366", $companyID);

            $financial_amort->amort(
                array_key_exists("amount", $amortization) ? $amortization["amount"] : $objDocument["amount"],      /*monto*/
                array_key_exists("interes", $amortization) ? $amortization["interes"] : $objDocument["interes"],  /*interes anual*/
                $amortization["numberPay"],                                                                        /*numero de pagos*/
                $amortization["periodPaySequence"],                                                                /*frecuencia de pago en dia*/
                $amortization["firstDate"],                                                                        /*fecha del credito*/
                $amortization["typeAmortization"],                                                                 /*tipo de amortizacion*/
                $objCatalogItem_DiasNoCobrables,
                $objCatalogItem_DiasFeriados365,
                $objCatalogItem_DiasFeriados366,
                $amortization["dayExcluded"],
                $dataSession["company"]->flavorID
            );
            $rows = $this->filasAmortizacion($financial_amort->getTable(), $customerCreditDocumentID, $statusAmortizationID);
        }
        foreach ($rows as $row)
            $Customer_Credit_Amortization_Model->insert_app_posme($row);

        //Crear las personas relacionadas a la factura
        if ($createEntityRelated) {
            $objEntityRelated                               = array();
            $objEntityRelated["customerCreditDocumentID"]   = $customerCreditDocumentID;
            $objEntityRelated["entityID"]                   = $objCustomerCreditLine->entityID;
            $objEntityRelated["type"]                       = $core_web_parameter->getParameter("CXC_PROPIETARIO_DEL_CREDITO", $companyID)->value;
            $objEntityRelated["typeCredit"]                 = 401; /*comercial*/
            $objEntityRelated["statusCredit"]               = 429; /*activo*/
            $objEntityRelated["typeGarantia"]               = 444; /*pagare*/
            $objEntityRelated["typeRecuperation"]           = 450; /*recuperacion normal */
            $objEntityRelated["ratioDesembolso"]            = 1;
            $objEntityRelated["ratioBalance"]               = 1;
            $objEntityRelated["ratioBalanceExpired"]        = 1;
            $objEntityRelated["ratioShare"]                 = 1;
            $objEntityRelated["isActive"]                   = 1;
            $core_web_auditoria->setAuditCreated($objEntityRelated, $dataSession, $request);
            $Customer_Credit_Document_Endity_Related_Model->insert_app_posme($objEntityRelated);
        }

        //disminuir el balance de general
        if ($discountDol !== null) {
            $objCustomerCredit                      = $Customer_Credit_Model->get_rowByPK($objCustomerCreditLine->companyID, $objCustomerCreditLine->branchID, $objCustomerCreditLine->entityID);
            $objCustomerCreditNew                   = array();
            $objCustomerCreditNew["balanceDol"]     = $objCustomerCredit->balanceDol - $discountDol;
            $Customer_Credit_Model->update_app_posme($objCustomerCreditLine->companyID, $objCustomerCreditLine->branchID, $objCustomerCreditLine->entityID, $objCustomerCreditNew);
        }

        //disminuir el balance de linea
        if ($discountLine !== null) {
            $objCustomerCreditLineNew               = array();
            $objCustomerCreditLineNew["balance"]    = $objCustomerCreditLine->balance - $discountLine;
            $Customer_Credit_Line_Model->update_app_posme($objCustomerCreditLine->customerCreditLineID, $objCustomerCreditLineNew);
        }

        return $customerCreditDocumentID;
    }

    /**
     * Valida que la fecha del primer pago sea un dia cobrable con las mismas reglas que financial_amort
     * (dias excluidos del catalogo, CXC_NO_COBRABLES y feriados 365/366). No aplica a una sola cuota.
     *
     * @param int    $companyID
     * @param string $fecha                       Fecha del primer pago (yyyy-mm-dd, se ignora la hora)
     * @param int    $dayExcludedCatalogItemID    catalogItemID de los dias excluidos (linea o maestro); vacio = ninguno
     * @return void
     * @throws \Exception si la fecha no es cobrable
     */
    function validarFechaPrimerPago($companyID, $fecha, $dayExcludedCatalogItemID)
    {
        if (!$fecha)
            return;

        $core_web_catalog   = new core_web_catalog();
        $Catalog_Item_Model = new Catalog_Item_Model();
        $financial_amort    = new financial_amort();
        $fechaYmd           = substr((string)$fecha, 0, 10);
        $objDayExcluded     = $dayExcludedCatalogItemID ? $Catalog_Item_Model->get_rowByCatalogItemID($dayExcludedCatalogItemID) : null;

        $esCobrable = $financial_amort->esDiaCobrable(
            $fechaYmd,
            $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES", $companyID),
            $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_365", $companyID),
            $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_366", $companyID),
            $objDayExcluded
        );
        if (!$esCobrable)
            throw new \Exception("LA FECHA DEL PRIMER PAGO (" . $fechaYmd . ") NO ES UN DIA COBRABLE");
    }

    /**
     * Funcion pura: calculo del documento de credito del flujo movil / createInvoice.
     * - singleShare: term 1, interes 0, periodPay del parametro (o de la linea).
     * - INVOICE_PARAMTER_AMORITZATION_DURAN_INVOICE = "true": plazo del maestro (reference2, puede ser decimal),
     *   interes del parametro, monto menos recibidos (primasFinanciadas: todas las primas convertidas a la moneda de la factura),
     *   periodPay y dias excluidos del maestro.
     * - En otro caso: plazo, interes y periodPay de la linea.
     *
     * @param object $objCustomerCreditLine Linea de credito
     * @param array  $objTM                 Maestro (currencyID, exchangeRate, reference2, periodPay)
     * @param array  $objTMInfo             Recibidos
     * @param float  $amountTotal           Total de la factura
     * @param bool   $singleShare
     * @param string $duran                 Valor de INVOICE_PARAMTER_AMORITZATION_DURAN_INVOICE
     * @param array  $param                 interes, periodPay
     * @param float  $cordobasPorDolar      Tasa C$ por US$ (opcional; si es null se normaliza exchangeRate del maestro)
     * @return array ['interes','term','termDecimal' (solo DURAN),'amount','balance','plazoAmortizacion','periodPay','dayExcludedFromTM']
     */
    function calcularDocumentoCredito($objCustomerCreditLine, $objTM, $objTMInfo, $amountTotal, $singleShare, $duran, $param, $cordobasPorDolar = null)
    {
        $interesParam   = isset($param["interes"]) ? $param["interes"] : 0;
        $result         = array(
            "interes"           => $objCustomerCreditLine->interestYear,
            "term"              => $objCustomerCreditLine->term,
            "amount"            => $amountTotal,
            "balance"           => $amountTotal,
            "plazoAmortizacion" => $objCustomerCreditLine->term,
            "periodPay"         => $objCustomerCreditLine->periodPay,
            "dayExcludedFromTM" => false
        );

        if ($singleShare) {
            //Una sola cuota: sin interes y plazo 1
            $result["term"]     = 1;
            $result["interes"]  = 0;
            if (isset($param["periodPay"]) && $param["periodPay"])
                $result["periodPay"] = $param["periodPay"];
            return $result;
        }

        if ($duran == "true" && ($objTM["currencyID"] == 1 /*cordoba*/ || $objTM["currencyID"] == 2 /*dolares*/)) {
            //CORRECCION (bug A/B): antes en cordoba las primas en dolar se multiplicaban por la tasa del maestro,
            //en dolar se dividian y las primas en cordoba se restaban sin convertir. Ahora todas las primas
            //se convierten a la moneda de la factura con la tasa normalizada C$ por US$.
            $tasa                           = $cordobasPorDolar !== null ? $cordobasPorDolar : $objTM["exchangeRate"];
            $result["plazoAmortizacion"]    = $objTM["reference2"];
            $result["term"]                 = (int)ceil((float)helper_StringToNumber($objTM["reference2"]));
            $result["termDecimal"]          = (float)helper_StringToNumber($objTM["reference2"]);
            $result["interes"]              = $interesParam;
            $result["amount"]               = $amountTotal - $this->primasFinanciadas($objTMInfo, $objTM["currencyID"], $tasa, 1 /*cordoba*/, 2 /*dolares*/);
            $result["balance"]              = $result["amount"];
        }

        if ($duran == "true") {
            $result["periodPay"]            = $objTM["periodPay"];
            $result["dayExcludedFromTM"]    = true;
        }

        return $result;
    }

    /**
     * Funcion pura: total de primas recibidas expresado en la moneda de la factura.
     * Primas en cordoba (punto, efectivo, banco, tarjeta) + primas en dolar (banco, tarjeta, efectivo),
     * cada grupo convertido con la tasa normalizada C$ por US$. Los campos vacios cuentan como 0.
     *
     * @param array $objTMInfo           Recibidos (receiptAmountPoint, receiptAmount, receiptAmountBank, receiptAmountCard,
     *                                   receiptAmountBankDol, receiptAmountCardDol, receiptAmountDol)
     * @param int   $currencyID          Moneda de la factura
     * @param float $cordobasPorDolar    Tasa C$ por US$ (acepta 36.6243 o 0.0273)
     * @param int   $cordobaCurrencyID   Moneda por defecto
     * @param int   $dolarCurrencyID     Moneda externa
     * @return float total de primas en la moneda de la factura
     */
    function primasFinanciadas($objTMInfo, $currencyID, $cordobasPorDolar, $cordobaCurrencyID, $dolarCurrencyID)
    {
        $core_web_currency = new core_web_currency();
        $valor = function ($key) use ($objTMInfo) {
            return isset($objTMInfo[$key]) && $objTMInfo[$key] !== "" ? (float)$objTMInfo[$key] : 0;
        };

        $primasCordoba = $valor("receiptAmountPoint") + $valor("receiptAmount") + $valor("receiptAmountBank") + $valor("receiptAmountCard");
        $primasDolar   = $valor("receiptAmountBankDol") + $valor("receiptAmountCardDol") + $valor("receiptAmountDol");

        return round(
            $core_web_currency->convertirMoneda($primasCordoba, $cordobaCurrencyID, $currencyID, $cordobasPorDolar, $cordobaCurrencyID, $dolarCurrencyID) +
            $core_web_currency->convertirMoneda($primasDolar, $dolarCurrencyID, $currencyID, $cordobasPorDolar, $cordobaCurrencyID, $dolarCurrencyID),
            2
        );
    }

    /**
     * Funcion pura: montos del credito en cordoba, en dolar y en la moneda de la linea (flujo movil / createInvoice).
     *
     * @param float $amount             Monto del documento
     * @param int   $currencyID         Moneda de la factura
     * @param float $exchangeRate       Tasa C$ por US$ (se normaliza: acepta 36.6243 o 0.0273)
     * @param int   $lineCurrencyID     Moneda de la linea
     * @param int   $cordobaCurrencyID  Moneda por defecto
     * @param int   $dolarCurrencyID    Moneda externa
     * @return array ['cordoba','dolar','linea']
     */
    function montosCredito($amount, $currencyID, $exchangeRate, $lineCurrencyID, $cordobaCurrencyID, $dolarCurrencyID)
    {
        //CORRECCION (bug C/D): antes cordoba = monto * tasa y dolar = monto / tasa con la tasa del maestro,
        //que solo acierta en una de las dos convenciones (ej. US$300 con linea C$ rebajaba 8.19).
        //Ahora se convierte con la tasa normalizada C$ por US$.
        $core_web_currency = new core_web_currency();
        $cordoba = $core_web_currency->convertirMoneda($amount, $currencyID, $cordobaCurrencyID, $exchangeRate, $cordobaCurrencyID, $dolarCurrencyID);
        $dolar   = $core_web_currency->convertirMoneda($amount, $currencyID, $dolarCurrencyID, $exchangeRate, $cordobaCurrencyID, $dolarCurrencyID);
        return array(
            "cordoba" => $cordoba,
            "dolar"   => $dolar,
            "linea"   => $lineCurrencyID == $cordobaCurrencyID ? $cordoba : $dolar
        );
    }

    /**
     * Funcion pura: filas de tb_customer_credit_amoritization a partir de la tabla de financial_amort.
     *
     * @param array $tabla                     Resultado de financial_amort::getTable()
     * @param int   $customerCreditDocumentID
     * @param int   $statusID                  Estado inicial de la cuota
     * @return array Filas listas para insert_app_posme
     */
    function filasAmortizacion($tabla, $customerCreditDocumentID, $statusID)
    {
        $rows = array();
        if (!$tabla["detail"])
            return $rows;

        $sequence = 0;
        foreach ($tabla["detail"] as $key => $itemAmortization) {
            $sequence   = $sequence + 1;
            $rows[]     = array(
                "customerCreditDocumentID"  => $customerCreditDocumentID,
                "balanceStart"              => $itemAmortization["saldoInicial"],
                "dateApply"                 => $itemAmortization["date"],
                "interest"                  => $itemAmortization["interes"],
                "capital"                   => $itemAmortization["principal"],
                "share"                     => $itemAmortization["cuota"],
                "balanceEnd"                => $itemAmortization["saldo"],
                "remaining"                 => $itemAmortization["cuota"],
                "dayDelay"                  => 0,
                "note"                      => '',
                "statusID"                  => $statusID,
                "isActive"                  => 1,
                "sequence"                  => $sequence
            );
        }
        return $rows;
    }

    /**
     * Funcion pura: fila unica de amortizacion (capital = monto, interes 0, saldo final 0).
     *
     * @param int    $customerCreditDocumentID
     * @param float  $amount
     * @param string $dateApply  Fecha de vencimiento (Y-m-d)
     * @param int    $statusID
     * @return array
     */
    function filaCuotaUnica($customerCreditDocumentID, $amount, $dateApply, $statusID)
    {
        return array(
            "customerCreditDocumentID"  => $customerCreditDocumentID,
            "balanceStart"              => $amount,
            "dateApply"                 => $dateApply,
            "interest"                  => 0,
            "capital"                   => $amount,
            "share"                     => $amount,
            "balanceEnd"                => 0,
            "remaining"                 => $amount,
            "dayDelay"                  => 0,
            "note"                      => '',
            "statusID"                  => $statusID,
            "isActive"                  => 1,
            "sequence"                  => 1
        );
    }

    /**
     * Funcion pura: que hacer al anular una factura.
     *
     * @param bool        $isApplied Estado aplicable (factura aplicada)
     * @param bool        $isCredit  Causal de credito
     * @param object|null $doc       Documento de credito (amount, balance) o null
     * @return string ERROR_ABONOS | ELIMINAR | REVERTIR | REVERTIR_CREDITO
     */
    function decidirAnulacion($isApplied, $isCredit, $doc)
    {
        if ($isApplied && $isCredit && $doc && ($doc->amount != $doc->balance) && ($doc->balance > 1))
            return "ERROR_ABONOS";
        if (!$isApplied)
            return "ELIMINAR";
        return ($isCredit && $doc) ? "REVERTIR_CREDITO" : "REVERTIR";
    }

    /**
     * Anula una factura: si esta aplicada revierte notas de credito, crea el contra documento
     * (INVOICE_TRANSACTION_REVERSION_TO_BILLING) y, si es de credito, anula el documento de credito
     * y devuelve el saldo a la linea y al credito general; si no esta aplicada la elimina (isActive = 0).
     * Los permisos los valida el controlador. No abre transaccion: el llamador hace transStart/transCommit.
     *
     * @param array  $dataSession         Sesion del usuario
     * @param int    $companyID
     * @param int    $transactionID
     * @param int    $transactionMasterID
     * @param string $comments            Comentario que se concatena a la nota de la factura
     * @return void
     */
    function annulInvoice($dataSession, $companyID, $transactionID, $transactionMasterID, $comments)
    {
        $core_web_accounting             = new core_web_accounting();
        $core_web_workflow               = new core_web_workflow();
        $core_web_parameter              = new core_web_parameter();
        $core_web_note_credit            = new core_web_note_credit();
        $core_web_transaction            = new core_web_transaction();
        $core_web_currency               = new core_web_currency();
        $Transaction_Master_Model        = new Transaction_Master_Model();
        $Transaction_Master_Detail_Model = new Transaction_Master_Detail_Model();
        $Customer_Credit_Document_Model  = new Customer_Credit_Document_Model();
        $Customer_Credit_Line_Model      = new Customer_Credit_Line_Model();
        $Customer_Credit_Model           = new Customer_Credit_Model();
        $Customer_Model                  = new Customer_Model();

        $objTM = $Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
        if (!$objTM)
            throw new \Exception("LA FACTURA NO EXISTE. transactionMasterID=" . $transactionMasterID);

        $objCustomerCredotDocument = $Customer_Credit_Document_Model->get_rowByDocument($objTM->companyID, $objTM->entityID, $objTM->transactionNumber);

        if ($core_web_accounting->cycleIsCloseByDate($companyID, $objTM->transactionOn))
            throw new \Exception("EL DOCUMENTO NO PUEDE SE ELIMINADO, EL CICLO CONTABLE ESTA CERRADO");

        //Validar si el estado permite eliminar
        if (!$core_web_workflow->validateWorkflowStage(self::COMPONENT_BILLING, "statusID", $objTM->statusID, COMMAND_ELIMINABLE, $dataSession["user"]->companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID))
            throw new \Exception(NOT_WORKFLOW_DELETE);

        //Validar si la factura es de credito y esta aplicada y tiene abono
        $parameterCausalTypeCredit  = $core_web_parameter->getParameter("INVOICE_BILLING_CREDIT", $companyID);
        $causalIDTypeCredit         = explode(",", $parameterCausalTypeCredit->value);
        $exisCausalInCredit         = array_search($objTM->transactionCausalID, $causalIDTypeCredit);
        $isApplied                  = $core_web_workflow->validateWorkflowStage(self::COMPONENT_BILLING, "statusID", $objTM->statusID, COMMAND_APLICABLE, $dataSession["user"]->companyID, $dataSession["user"]->branchID, $dataSession["role"]->roleID);
        $isCredit                   = ($exisCausalInCredit || $exisCausalInCredit === 0);

        //No todas las facturas tienen documento de credito
        $accion = $this->decidirAnulacion($isApplied, $isCredit, $objCustomerCredotDocument);
        if ($accion == "ERROR_ABONOS")
            throw new \Exception("Factura con abonos y balance mayor que 1");

        //Si el documento no esta aplicado se elimina
        if ($accion == "ELIMINAR") {
            //Actualizar comentario si viene antes de eliminar
            if (!is_null($comments) && $comments !== '') {
                $dataNewTM          = array();
                $dataNewTM["note"]  = trim($objTM->note . ' ' . $comments);
                $Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $dataNewTM);
            }
            $Transaction_Master_Model->delete_app_posme($companyID, $transactionID, $transactionMasterID);
            $Transaction_Master_Detail_Model->deleteWhereTM($companyID, $transactionID, $transactionMasterID);
            return;
        }

        //Devolver a cada nota de credito y al saldo del cliente lo pagado con NC
        $core_web_note_credit->revertirNcDeFactura($dataSession, $companyID, $transactionID, $transactionMasterID);

        //Actualizar fecha en la transacciones original y concatenar comentario si viene
        $dataNewTM                      = array();
        $dataNewTM["statusIDChangeOn"]  = date("Y-m-d H:i:s");
        if (!is_null($comments) && $comments !== '')
            $dataNewTM["note"] = trim($objTM->note . ' ' . $comments);
        $Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $dataNewTM);

        //Contra documento
        $transactionIDRevert = $core_web_parameter->getParameter("INVOICE_TRANSACTION_REVERSION_TO_BILLING", $companyID)->value;
        $core_web_transaction->createInverseDocumentByTransaccion($companyID, $transactionID, $transactionMasterID, $transactionIDRevert, 0);

        //Solo si la factura es de credito y tiene documento de credito
        if ($accion == "REVERTIR_CREDITO") {
            //CORRECCION (bug 1, convencion de tasa): getRatio(1, dolar, cordoba) devuelve 36.x o 0.027x segun
            //como se cargo tb_exchange_rate en cada empresa. Se usa la tasa normalizada C$ por US$ (8 decimales)
            //de la fecha del documento (la misma con que se rebajo); si ese dia no tiene tasa, la de hoy.
            date_default_timezone_set(APP_TIMEZONE);
            $objCurrencyDolares = $core_web_currency->getCurrencyExternal($companyID);
            $objCurrencyCordoba = $core_web_currency->getCurrencyDefault($companyID);
            try {
                $cordobasPorDolar = $core_web_currency->getCordobasPorDolar($companyID, $objCustomerCredotDocument->dateOn);
            } catch (\Exception $exTasa) {
                $cordobasPorDolar = $core_web_currency->getCordobasPorDolar($companyID, date("Y-m-d"));
            }

            //cancelar el documento de credito
            $objCustomerCredotDocumentNew               = array();
            $objCustomerCredotDocumentNew["statusID"]   = $core_web_parameter->getParameter("SHARE_DOCUMENT_ANULADO", $companyID)->value;
            $Customer_Credit_Document_Model->update_app_posme($objCustomerCredotDocument->customerCreditDocumentID, $objCustomerCredotDocumentNew);

            //CORRECCION (bug 1): el saldo se devuelve segun la moneda del documento.
            //Antes se trataba siempre como cordoba: con documento en dolares la linea en cordoba recibia
            //los dolares sin convertir y balanceDol recibia saldo / tasa.
            //Documento en dolares: dolares = saldo, cordobas = saldo * T.
            //Documento en cordobas: dolares = saldo / T, cordobas = saldo (T = C$ por US$ normalizada).
            $amountDol          = $core_web_currency->convertirMoneda($objCustomerCredotDocument->balance, $objCustomerCredotDocument->currencyID, $objCurrencyDolares->currencyID, $cordobasPorDolar, $objCurrencyCordoba->currencyID, $objCurrencyDolares->currencyID);
            $amountCor          = $core_web_currency->convertirMoneda($objCustomerCredotDocument->balance, $objCustomerCredotDocument->currencyID, $objCurrencyCordoba->currencyID, $cordobasPorDolar, $objCurrencyCordoba->currencyID, $objCurrencyDolares->currencyID);

            //aumentar el blance de la linea
            $objCustomerCreditLine                  = $Customer_Credit_Line_Model->get_rowByPK($objCustomerCredotDocument->customerCreditLineID);
            $objCustomerCreditLineNew               = array();
            $objCustomerCreditLineNew["balance"]    = $objCustomerCreditLine->balance + ($objCustomerCreditLine->currencyID == $objCurrencyDolares->currencyID ? $amountDol : $amountCor);
            $Customer_Credit_Line_Model->update_app_posme($objCustomerCredotDocument->customerCreditLineID, $objCustomerCreditLineNew);

            //aumentar el balance de credito
            $objCustomer                            = $Customer_Model->get_rowByEntity($objTM->companyID, $objTM->entityID);
            $objCustomerCredit                      = $Customer_Credit_Model->get_rowByPK($objTM->companyID, $objCustomer->branchID, $objTM->entityID);
            $objCustomerCreditNew                   = array();
            $objCustomerCreditNew["balanceDol"]     = $objCustomerCredit->balanceDol + $amountDol;
            $Customer_Credit_Model->update_app_posme($objTM->companyID, $objCustomer->branchID, $objTM->entityID, $objCustomerCreditNew);
        }
    }
}
