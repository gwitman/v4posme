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
     * Crea el documento de credito de una factura aplicada: documento, amortizacion,
     * entidad relacionada y rebaja de la linea y del credito general del cliente.
     * Uso interno de createInvoice.
     *
     * @return int customerCreditDocumentID
     */
    function createCreditDocument($dataSession, $param, $objTM, $objTMInfo, $objCustomerCreditLine, $amountTotal, $singleShare, $objParameterAmortizationDuranteFactura, $objCurrencyCordoba, $objCurrencyDolares, $branchID, $roleID)
    {
        $core_web_workflow                              = new core_web_workflow();
        $core_web_parameter                             = new core_web_parameter();
        $core_web_catalog                               = new core_web_catalog();
        $core_web_auditoria                             = new core_web_auditoria();
        $financial_amort                                = new financial_amort();
        $Catalog_Item_Model                             = new Catalog_Item_Model();
        $Customer_Credit_Document_Model                 = new Customer_Credit_Document_Model();
        $Customer_Credit_Amortization_Model             = new Customer_Credit_Amortization_Model();
        $Customer_Credit_Document_Endity_Related_Model  = new Customer_Credit_Document_Endity_Related_Model();
        $Customer_Credit_Model                          = new Customer_Credit_Model();
        $Customer_Credit_Line_Model                     = new Customer_Credit_Line_Model();
        $request                                        = \Config\Services::request();
        $companyID                                      = $objTM["companyID"];

        $objCustomerCreditDocument                          = array();
        $objCustomerCreditDocument["companyID"]             = $companyID;
        $objCustomerCreditDocument["entityID"]              = $objCustomerCreditLine->entityID;
        $objCustomerCreditDocument["customerCreditLineID"]  = $objCustomerCreditLine->customerCreditLineID;
        $objCustomerCreditDocument["documentNumber"]        = $objTM["transactionNumber"];
        $objCustomerCreditDocument["dateOn"]                = $objTM["transactionOn"];
        $objCustomerCreditDocument["exchangeRate"]          = $objTM["exchangeRate"];
        $objCustomerCreditDocument["interes"]               = $objCustomerCreditLine->interestYear;
        $objCustomerCreditDocument["term"]                  = $objCustomerCreditLine->term;
        $objCustomerCreditDocument["amount"]                = $amountTotal;
        $objCustomerCreditDocument["balance"]               = $amountTotal;
        $objCatalogItemDayExclude                           = $Catalog_Item_Model->get_rowByCatalogItemID($objCustomerCreditLine->dayExcluded);

        //Plazo para la tabla de amortizacion (puede llevar decimales); el documento guarda el entero hacia arriba
        $plazoAmortizacion = $objCustomerCreditDocument["term"];
        $interesParam      = isset($param["interes"]) ? $param["interes"] : 0;

        if ($singleShare) {
            //Una sola cuota: sin interes y plazo 1
            $objCustomerCreditDocument["term"]      = 1;
            $objCustomerCreditDocument["interes"]   = 0;
        } else if ($objParameterAmortizationDuranteFactura == "true" && $objTM["currencyID"] == 1 /*cordoba*/) {
            $plazoAmortizacion                          = $objTM["reference2"];
            $objCustomerCreditDocument["term"]          = (int)ceil((float)helper_StringToNumber($objTM["reference2"]));
            $objCustomerCreditDocument["termDecimal"]   = (float)helper_StringToNumber($objTM["reference2"]);
            $objCustomerCreditDocument["interes"]       = $interesParam;
            $objCustomerCreditDocument["amount"]        =   $amountTotal -
                                                            $objTMInfo["receiptAmountPoint"] -
                                                            $objTMInfo["receiptAmount"] -
                                                            $objTMInfo["receiptAmountBank"] -
                                                            $objTMInfo["receiptAmountCard"] -
                                                            round(($objTMInfo["receiptAmountBankDol"] * $objTM["exchangeRate"]), 2) -
                                                            round(($objTMInfo["receiptAmountCardDol"] * $objTM["exchangeRate"]), 2) -
                                                            round(($objTMInfo["receiptAmountDol"] * $objTM["exchangeRate"]), 2);
            $objCustomerCreditDocument["balance"]       = $objCustomerCreditDocument["amount"];
        } else if ($objParameterAmortizationDuranteFactura == "true" && $objTM["currencyID"] == 2 /*dolares*/) {
            $plazoAmortizacion                          = $objTM["reference2"];
            $objCustomerCreditDocument["term"]          = (int)ceil((float)helper_StringToNumber($objTM["reference2"]));
            $objCustomerCreditDocument["termDecimal"]   = (float)helper_StringToNumber($objTM["reference2"]);
            $objCustomerCreditDocument["interes"]       = $interesParam;
            $objCustomerCreditDocument["amount"]        =   $amountTotal -
                                                            $objTMInfo["receiptAmountPoint"] -
                                                            $objTMInfo["receiptAmount"] -
                                                            $objTMInfo["receiptAmountBank"] -
                                                            $objTMInfo["receiptAmountCard"] -
                                                            round(($objTMInfo["receiptAmountBankDol"] / $objTM["exchangeRate"]), 2) -
                                                            round(($objTMInfo["receiptAmountCardDol"] / $objTM["exchangeRate"]), 2) -
                                                            round(($objTMInfo["receiptAmountDol"] / $objTM["exchangeRate"]), 2);
            $objCustomerCreditDocument["balance"]       = $objCustomerCreditDocument["amount"];
        }

        $objCustomerCreditDocument["currencyID"]    = $objTM["currencyID"];
        $objCustomerCreditDocument["statusID"]      = $core_web_workflow->getWorkflowInitStage("tb_customer_credit_document", "statusID", $companyID, $branchID, $roleID)[0]->workflowStageID;
        $objCustomerCreditDocument["reference1"]    = $objTM["note"];
        $objCustomerCreditDocument["reference2"]    = isset($param["creditDocumentReference2"]) ? $param["creditDocumentReference2"] : "";
        $objCustomerCreditDocument["reference3"]    = isset($param["creditDocumentReference3"]) ? $param["creditDocumentReference3"] : "";
        $objCustomerCreditDocument["isActive"]      = 1;
        $objCustomerCreditDocument["providerIDCredit"] = $objTM["reference1"];
        $objCustomerCreditDocument["periodPay"]     = $objCustomerCreditLine->periodPay;

        if ($singleShare) {
            if (isset($param["periodPay"]) && $param["periodPay"])
                $objCustomerCreditDocument["periodPay"] = $param["periodPay"];
        } else if ($objParameterAmortizationDuranteFactura == "true") {
            $objCustomerCreditDocument["periodPay"] = $objTM["periodPay"];
            $objCatalogItemDayExclude               = $Catalog_Item_Model->get_rowByCatalogItemID($objTM["dayExcluded"]);
        }

        $objCustomerCreditDocument["typeAmortization"]  = $objCustomerCreditLine->typeAmortization;
        $objCustomerCreditDocument["reportSinRiesgo"]   = 1;

        //Montos del credito en ambas monedas
        $montoTotalCordobaCredit = $objTM["currencyID"] == $objCurrencyCordoba->currencyID ? $objCustomerCreditDocument["amount"] : round(($objCustomerCreditDocument["amount"] * $objTM["exchangeRate"]), 2);
        $montoTotalDolaresCredit = $objTM["currencyID"] == $objCurrencyDolares->currencyID ? $objCustomerCreditDocument["amount"] : round(($objCustomerCreditDocument["amount"] / $objTM["exchangeRate"]), 2);
        $montoEnMonedaLinea      = $objCustomerCreditLine->currencyID == $objCurrencyCordoba->currencyID ? $montoTotalCordobaCredit : $montoTotalDolaresCredit;

        //Validar saldo de la linea (la sincronizacion movil lo desactiva para conservar su comportamiento)
        $validateBalance = !isset($param["validateCreditLineBalance"]) || $param["validateCreditLineBalance"] !== false;
        if ($validateBalance && round((float)$objCustomerCreditLine->balance, 2) < round((float)$montoEnMonedaLinea, 2))
            throw new \Exception("LA LINEA DE CREDITO NO TIENE SALDO SUFICIENTE. Saldo: " . number_format((float)$objCustomerCreditLine->balance, 2) . " Monto: " . number_format((float)$montoEnMonedaLinea, 2));

        $customerCreditDocumentID = $Customer_Credit_Document_Model->insert_app_posme($objCustomerCreditDocument);
        $statusAmortizationID     = $core_web_workflow->getWorkflowInitStage("tb_customer_credit_amoritization", "statusID", $companyID, $branchID, $roleID)[0]->workflowStageID;

        if ($singleShare) {
            //Una sola cuota: capital = monto, interes 0, vence en dateFirstShare
            $dateFirstShare = isset($param["dateFirstShare"]) && $param["dateFirstShare"] ? $param["dateFirstShare"] : $objTM["transactionOn"];
            $objCustomerAmoritizacion                               = array();
            $objCustomerAmoritizacion["customerCreditDocumentID"]   = $customerCreditDocumentID;
            $objCustomerAmoritizacion["balanceStart"]               = $objCustomerCreditDocument["amount"];
            $objCustomerAmoritizacion["dateApply"]                  = $dateFirstShare;
            $objCustomerAmoritizacion["interest"]                   = 0;
            $objCustomerAmoritizacion["capital"]                    = $objCustomerCreditDocument["amount"];
            $objCustomerAmoritizacion["share"]                      = $objCustomerCreditDocument["amount"];
            $objCustomerAmoritizacion["balanceEnd"]                 = 0;
            $objCustomerAmoritizacion["remaining"]                  = $objCustomerCreditDocument["amount"];
            $objCustomerAmoritizacion["dayDelay"]                   = 0;
            $objCustomerAmoritizacion["note"]                       = '';
            $objCustomerAmoritizacion["statusID"]                   = $statusAmortizationID;
            $objCustomerAmoritizacion["isActive"]                   = 1;
            $objCustomerAmoritizacion["sequence"]                   = 1;
            $Customer_Credit_Amortization_Model->insert_app_posme($objCustomerAmoritizacion);
        } else {
            $periodPay = $Catalog_Item_Model->get_rowByCatalogItemID($objCustomerCreditLine->periodPay);
            if ($objParameterAmortizationDuranteFactura == "true")
                $periodPay = $Catalog_Item_Model->get_rowByCatalogItemID($objTM["periodPay"]);

            $objCatalogItem_DiasNoCobrables = $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES", $companyID);
            $objCatalogItem_DiasFeriados365 = $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_365", $companyID);
            $objCatalogItem_DiasFeriados366 = $core_web_catalog->getCatalogAllItemByNameCatalogo("CXC_NO_COBRABLES_FERIADOS_366", $companyID);

            //Crear tabla de amortizacion
            $financial_amort->amort(
                $objCustomerCreditDocument["amount"],       /*monto*/
                $objCustomerCreditDocument["interes"],      /*interes anual*/
                $plazoAmortizacion,                         /*numero de pagos*/
                $periodPay->sequence,                       /*frecuencia de pago en dia*/
                $objTM["transactionOn2"],                   /*fecha del credito*/
                $objCustomerCreditLine->typeAmortization,   /*tipo de amortizacion*/
                $objCatalogItem_DiasNoCobrables,
                $objCatalogItem_DiasFeriados365,
                $objCatalogItem_DiasFeriados366,
                $objCatalogItemDayExclude,
                $dataSession["company"]->flavorID
            );

            $tableAmortization = $financial_amort->getTable();
            if ($tableAmortization["detail"]) {
                $sequence = 0;
                foreach ($tableAmortization["detail"] as $key => $itemAmortization) {
                    $sequence                                               = $sequence + 1;
                    $objCustomerAmoritizacion                               = array();
                    $objCustomerAmoritizacion["customerCreditDocumentID"]   = $customerCreditDocumentID;
                    $objCustomerAmoritizacion["balanceStart"]               = $itemAmortization["saldoInicial"];
                    $objCustomerAmoritizacion["dateApply"]                  = $itemAmortization["date"];
                    $objCustomerAmoritizacion["interest"]                   = $itemAmortization["interes"];
                    $objCustomerAmoritizacion["capital"]                    = $itemAmortization["principal"];
                    $objCustomerAmoritizacion["share"]                      = $itemAmortization["cuota"];
                    $objCustomerAmoritizacion["balanceEnd"]                 = $itemAmortization["saldo"];
                    $objCustomerAmoritizacion["remaining"]                  = $itemAmortization["cuota"];
                    $objCustomerAmoritizacion["dayDelay"]                   = 0;
                    $objCustomerAmoritizacion["note"]                       = '';
                    $objCustomerAmoritizacion["statusID"]                   = $statusAmortizationID;
                    $objCustomerAmoritizacion["isActive"]                   = 1;
                    $objCustomerAmoritizacion["sequence"]                   = $sequence;
                    $Customer_Credit_Amortization_Model->insert_app_posme($objCustomerAmoritizacion);
                }
            }
        }

        //Crear las personas relacionadas a la factura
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

        //disminuir el balance de general
        $objCustomerCredit                      = $Customer_Credit_Model->get_rowByPK($objCustomerCreditLine->companyID, $objCustomerCreditLine->branchID, $objCustomerCreditLine->entityID);
        $objCustomerCreditNew                   = array();
        $objCustomerCreditNew["balanceDol"]     = $objCustomerCredit->balanceDol - $montoTotalDolaresCredit;
        $Customer_Credit_Model->update_app_posme($objCustomerCreditLine->companyID, $objCustomerCreditLine->branchID, $objCustomerCreditLine->entityID, $objCustomerCreditNew);

        //disminuir el balance de linea
        $objCustomerCreditLineNew               = array();
        $objCustomerCreditLineNew["balance"]    = $objCustomerCreditLine->balance - $montoEnMonedaLinea;
        $Customer_Credit_Line_Model->update_app_posme($objCustomerCreditLine->customerCreditLineID, $objCustomerCreditLineNew);

        return $customerCreditDocumentID;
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
        if (
            $isApplied
            and ($exisCausalInCredit || $exisCausalInCredit === 0)
            and $objCustomerCredotDocument //No todas las facturas tienen documento de credito
            and ($objCustomerCredotDocument->amount != $objCustomerCredotDocument->balance)
            and ($objCustomerCredotDocument->balance > 1)
        ) {
            throw new \Exception("Factura con abonos y balance mayor que 1");
        }

        //Si el documento no esta aplicado se elimina
        if (!$isApplied) {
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
        if (($exisCausalInCredit || $exisCausalInCredit === 0) && $objCustomerCredotDocument) {
            //Valores de tasa de cambio
            date_default_timezone_set(APP_TIMEZONE);
            $objCurrencyDolares = $core_web_currency->getCurrencyExternal($companyID);
            $objCurrencyCordoba = $core_web_currency->getCurrencyDefault($companyID);
            $dateOn             = date_format(date_create(date("Y-m-d")), "Y-m-d");
            $exchangeRate       = $core_web_currency->getRatio($companyID, $dateOn, 1, $objCurrencyDolares->currencyID, $objCurrencyCordoba->currencyID);

            //cancelar el documento de credito
            $objCustomerCredotDocumentNew               = array();
            $objCustomerCredotDocumentNew["statusID"]   = $core_web_parameter->getParameter("SHARE_DOCUMENT_ANULADO", $companyID)->value;
            $Customer_Credit_Document_Model->update_app_posme($objCustomerCredotDocument->customerCreditDocumentID, $objCustomerCredotDocumentNew);

            $amountDol = $objCustomerCredotDocument->balance / $exchangeRate;
            $amountCor = $objCustomerCredotDocument->balance;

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
