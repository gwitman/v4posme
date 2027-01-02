<?php
//posme:2027-01-02
namespace App\Libraries;

use App\Models\Core\Transaction_Model;
use App\Models\Customer_Credit_Amortization_Model;
use App\Models\Customer_Credit_Document_Model;
use App\Models\Customer_Credit_Line_Model;
use App\Models\Customer_Credit_Model;
use App\Models\Customer_Model;
use App\Models\Transaction_Causal_Model;
use App\Models\Transaction_Master_Detail_Credit_Model;
use App\Models\Transaction_Master_Detail_Model;
use App\Models\Transaction_Master_Info_Model;
use App\Models\Transaction_Master_Model;

/**
 * Abonos de CxC creados por otro proceso (planilla), ya aplicados: mismo documento y mismos saldos que
 * CxC > Abonos (app_box_share), sin depender de la pantalla.
 *
 * Ninguna funcion abre ni cierra transaccion de BD: el llamador hace transStart / transCommit / transRollback.
 */
class core_web_share
{
    const COMPONENT_SHARE = "tb_transaction_master_share";
    //Nombre fijo: los reportes de caja excluyen los abonos con este causal
    const CAUSAL_PAYROLL  = "ABONO POR PLANILLA";

    /**
     * transactionCausalID del causal de abono por planilla.
     * @param int $companyID
     * @param int $transactionID Transaccion de abonos
     * @return int 0 si no existe
     */
    function getCausalPayrollID($companyID, $transactionID)
    {
        $Transaction_Causal_Model = new Transaction_Causal_Model();
        foreach ((array)$Transaction_Causal_Model->getByCompanyAndTransaction((int)$companyID, (int)$transactionID) as $objCausal) {
            if (strtoupper(trim((string)$objCausal->name)) === self::CAUSAL_PAYROLL)
                return (int)$objCausal->transactionCausalID;
        }
        return 0;
    }

    /**
     * Indica si un abono fue creado por la planilla (segun su causal).
     * @param int $companyID
     * @param int $transactionID
     * @param int $transactionCausalID
     * @return bool
     */
    function isPayrollShare($companyID, $transactionID, $transactionCausalID)
    {
        $causalID = $this->getCausalPayrollID($companyID, $transactionID);
        return $causalID > 0 && $causalID === (int)$transactionCausalID;
    }

    /**
     * Reparte un monto entre los creditos del cliente: primero lo vencido de cada credito y
     * lo que sobre al resto del saldo, siempre en el orden recibido.
     * @param float $amount
     * @param array $pending [customerCreditDocumentID => saldo total pendiente]
     * @param array $due     [customerCreditDocumentID => saldo de las cuotas ya vencidas]
     * @return array [customerCreditDocumentID => monto], solo montos mayores a 0
     */
    function repartir($amount, array $pending, array $due)
    {
        $rest   = round((float)$amount, 2);
        $result = array();
        foreach (array(true, false) as $soloVencido) {
            foreach ($pending as $documentID => $total) {
                $total  = round((float)$total, 2);
                $tope   = $soloVencido ? min($total, round(isset($due[$documentID]) ? (float)$due[$documentID] : 0, 2)) : $total;
                $actual = isset($result[$documentID]) ? $result[$documentID] : 0;
                $pago   = round(min($rest, max(0, $tope - $actual)), 2);
                if ($pago <= 0)
                    continue;
                $result[$documentID] = round($actual + $pago, 2);
                $rest                = round($rest - $pago, 2);
            }
        }
        if ($rest > 0)
            throw new \Exception("EL MONTO " . number_format((float)$amount, 2) . " SUPERA EL SALDO PENDIENTE DEL CLIENTE (" . number_format(array_sum($pending), 2) . ")");

        return $result;
    }

    /**
     * Crea un abono aplicado a los creditos pendientes del cliente, sin dinero en caja (receiptAmount = 0)
     * y con el causal de planilla.
     * @param array  $dataSession
     * @param int    $entityID   Cliente
     * @param int    $currencyID Moneda del abono y de los creditos a pagar
     * @param float  $amount
     * @param string $endOn      Y-m-d: las cuotas que vencen hasta esta fecha se pagan primero
     * @param string $note
     * @param string $reference1
     * @param string $reference2
     * @return array Un elemento por credito pagado: transactionMasterID, transactionMasterDetailID, transactionNumber,
     *               documentNumber, amount, balanceBefore, balanceAfter
     */
    function crearAbonoPlanilla($dataSession, $entityID, $currencyID, $amount, $endOn, $note, $reference1, $reference2)
    {
        $Customer_Model                         = new Customer_Model();
        $Customer_Credit_Model                  = new Customer_Credit_Model();
        $Customer_Credit_Line_Model             = new Customer_Credit_Line_Model();
        $Customer_Credit_Document_Model         = new Customer_Credit_Document_Model();
        $Customer_Credit_Amortization_Model     = new Customer_Credit_Amortization_Model();
        $Transaction_Model                      = new Transaction_Model();
        $Transaction_Master_Model               = new Transaction_Master_Model();
        $Transaction_Master_Info_Model          = new Transaction_Master_Info_Model();
        $Transaction_Master_Detail_Model        = new Transaction_Master_Detail_Model();
        $Transaction_Master_Detail_Credit_Model = new Transaction_Master_Detail_Credit_Model();
        $core_web_tools                         = new core_web_tools();
        $core_web_counter                       = new core_web_counter();
        $core_web_currency                      = new core_web_currency();
        $core_web_concept                       = new core_web_concept();
        $core_web_workflow                      = new core_web_workflow();
        $core_web_parameter                     = new core_web_parameter();
        $core_web_auditoria                     = new core_web_auditoria();
        $core_web_transaction                   = new core_web_transaction();
        $core_web_amortization                  = new core_web_amortization();

        $companyID = $dataSession["user"]->companyID;
        $branchID  = $dataSession["user"]->branchID;
        $roleID    = $dataSession["role"]->roleID;
        $amount    = round((float)$amount, 2);
        if ($amount <= 0)
            throw new \Exception("EL MONTO DEL ABONO DEBE SER MAYOR QUE 0");

        $objComponent = $core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_SHARE);
        if (!$objComponent)
            throw new \Exception("EL COMPONENTE '" . self::COMPONENT_SHARE . "' NO EXISTE...");

        $transactionID = $core_web_transaction->getTransactionID($companyID, self::COMPONENT_SHARE, 0);
        $causalID      = $this->getCausalPayrollID($companyID, $transactionID);
        if (!$causalID)
            throw new \Exception("NO EXISTE EL CAUSAL '" . self::CAUSAL_PAYROLL . "' EN LA TRANSACCION DE ABONOS");

        $objStage = $core_web_workflow->getWorkflowStageApplyFirst(self::COMPONENT_SHARE, "statusID", $companyID, $branchID, $roleID);
        if (empty($objStage))
            throw new \Exception("NO EXISTE UN ESTADO APLICABLE PARA EL ABONO O EL ROL NO TIENE PERMISO SOBRE EL");

        //Bloquea el cliente: dos procesos no pueden repartir sobre el mismo saldo
        if (!$Customer_Model->get_rowByEntityForUpdate($companyID, $entityID))
            throw new \Exception("EL CLIENTE DEL ABONO NO EXISTE O ESTA INACTIVO");
        $objCustomer = $Customer_Model->get_rowByEntity($companyID, $entityID);

        //Repartir el monto entre los creditos pendientes
        $documents = array();
        $pending   = array();
        $due       = array();
        foreach ($Customer_Credit_Document_Model->get_rowByBalancePending($companyID, $entityID, 0, $currencyID) as $row) {
            $documents[$row->customerCreditDocumentID] = $row;
            $pending[$row->customerCreditDocumentID]   = (float)$row->remaingin;
        }
        foreach ($Customer_Credit_Document_Model->get_rowShareDueByEntity($companyID, $entityID, $endOn) as $row) {
            if ((int)$row->currencyID === (int)$currencyID)
                $due[$row->customerCreditDocumentID] = (isset($due[$row->customerCreditDocumentID]) ? $due[$row->customerCreditDocumentID] : 0) + (float)$row->remaining;
        }
        $pagos = $this->repartir($amount, $pending, $due);

        //Maestro
        $objT                          = $Transaction_Model->getByCompanyAndTransaction($companyID, $transactionID);
        $hoy                           = date("Y-m-d");
        $firstDocument                 = $documents[array_key_first($pagos)];
        $objTM                         = array();
        $objTM["companyID"]            = $companyID;
        $objTM["transactionID"]        = $transactionID;
        $objTM["branchID"]             = $branchID;
        $objTM["transactionNumber"]    = $core_web_counter->goNextNumber($companyID, $branchID, self::COMPONENT_SHARE, 0);
        $objTM["transactionCausalID"]  = $causalID;
        $objTM["entityID"]             = $entityID;
        $objTM["transactionOn"]        = helper_getDateTime();
        $objTM["statusIDChangeOn"]     = helper_getDateTime();
        $objTM["componentID"]          = $objComponent->componentID;
        $objTM["note"]                 = $note;
        $objTM["sign"]                 = $objT->signInventory;
        $objTM["currencyID"]           = $currencyID;
        $objTM["currencyID2"]          = $core_web_currency->getTarget($companyID, $currencyID);
        $objTM["exchangeRate"]         = $core_web_currency->getRatio($companyID, $hoy, 1, $objTM["currencyID2"], $currencyID);
        $objTM["reference1"]           = $reference1;
        $objTM["reference2"]           = $reference2;
        $objTM["reference3"]           = $dataSession["user"]->employeeID;
        $objTM["reference4"]           = $firstDocument->customerCreditLineID;
        $objTM["descriptionReference"] = "reference1:Planilla,reference2:Detalle de la planilla,reference3:Gestor de Cobro,reference4:Linea de credito del Cliente";
        $objTM["statusID"]             = $objStage[0]->workflowStageID;
        $objTM["amount"]               = $amount;
        $objTM["isApplied"]            = 0;
        $objTM["journalEntryID"]       = 0;
        $objTM["isActive"]             = 1;
        $core_web_auditoria->setAuditCreated($objTM, $dataSession, \Config\Services::request());
        $transactionMasterID = $Transaction_Master_Model->insert_app_posme($objTM);
        if (!$transactionMasterID)
            throw new \Exception("NO FUE POSIBLE REGISTRAR EL ABONO POR PLANILLA");

        //Info: receiptAmount en 0 porque no entra dinero a la caja
        $objInfo                              = array();
        $objInfo["companyID"]                 = $companyID;
        $objInfo["transactionID"]             = $transactionID;
        $objInfo["transactionMasterID"]       = $transactionMasterID;
        $objInfo["zoneID"]                    = 0;
        $objInfo["routeID"]                   = 0;
        $objInfo["referenceClientName"]       = $objCustomer->firstName;
        $objInfo["referenceClientIdentifier"] = $objCustomer->identification;
        $objInfo["receiptAmount"]             = 0;
        $objInfo["changeAmount"]              = 0;
        $Transaction_Master_Info_Model->insert_app_posme($objInfo);

        $americanoID    = $core_web_parameter->getParameter("CXC_AMERICANO", $companyID)->value;
        $objCordoba     = $core_web_currency->getCurrencyDefault($companyID);
        $objDolar       = $core_web_currency->getCurrencyExternal($companyID);
        $tasa           = $core_web_currency->getCordobasPorDolar($companyID, $hoy);
        $result         = array();

        foreach ($pagos as $documentID => $pago) {
            $objDocument     = $Customer_Credit_Document_Model->get_rowByPK($documentID);
            $objLine         = $Customer_Credit_Line_Model->get_rowByPK($objDocument->customerCreditLineID);
            if (!$objLine)
                throw new \Exception("LA LINEA DE CREDITO DEL DOCUMENTO " . $objDocument->documentNumber . " NO EXISTE O ESTA INACTIVA");
            $objAmortization = $Customer_Credit_Amortization_Model->get_rowByPK($documents[$documentID]->creditAmortizationID);
            $esAmericano     = $americanoID == $objLine->typeAmortization;
            $balanceBefore   = (float)($esAmericano ? $objDocument->balance : $objDocument->balanceNew);

            //Detalle
            $objTMD                               = array();
            $objTMD["companyID"]                  = $companyID;
            $objTMD["transactionID"]              = $transactionID;
            $objTMD["transactionMasterID"]        = $transactionMasterID;
            $objTMD["componentID"]                = $objComponent->componentID;
            $objTMD["componentItemID"]            = $documentID;
            $objTMD["quantity"]                   = 0;
            $objTMD["unitaryCost"]                = 0;
            $objTMD["cost"]                       = 0;
            $objTMD["unitaryPrice"]               = 0;
            $objTMD["unitaryAmount"]              = 0;
            $objTMD["amount"]                     = $pago;
            $objTMD["discount"]                   = 0;
            $objTMD["promotionID"]                = 0;
            $objTMD["reference1"]                 = $objDocument->documentNumber;
            $objTMD["reference2"]                 = $balanceBefore;
            $objTMD["reference3"]                 = $objAmortization->creditAmortizationID;
            $objTMD["reference4"]                 = 0;
            $objTMD["reference5"]                 = $objDocument->dateOn;
            $objTMD["reference6"]                 = $objDocument->dateFinish;
            $objTMD["reference7"]                 = $objAmortization->dateApply;
            $objTMD["catalogStatusID"]            = 0;
            $objTMD["inventoryStatusID"]          = 0;
            $objTMD["isActive"]                   = 1;
            $objTMD["quantityStock"]              = 0;
            $objTMD["quantiryStockInTraffic"]     = 0;
            $objTMD["quantityStockUnaswared"]     = 0;
            $objTMD["remaingStock"]               = 0;
            $objTMD["lote"]                       = date_diff(date_create($hoy), date_create(substr((string)$objAmortization->dateApply, 0, 10)))->days;
            $objTMD["exchangeRateReference"]      = $objDocument->exchangeRate;
            $objTMD["descriptionReference"]       = '{componentID:"Componente de transacciones de cuotas",componentItemID:"Id del documento de credito",reference1:"Numero del desembolso",refernece2:"balance anterior",refernece3:"Id de la amortizacion",reference4:"balance nuevo",exchangeRateReference:"Tasa de cambio del desembolso",referece5:"Fecha Inical de la deuda",reference6:"Fecha Final de la deuda",reference7:"dia que tocaba la cuota",lote:"Dias de atraso de la cuota"}';
            $transactionMasterDetailID = $Transaction_Master_Detail_Model->insert_app_posme($objTMD);

            //Aplicar a las cuotas
            $core_web_amortization->applyCuote($companyID, $documentID, $pago, $objAmortization->creditAmortizationID, $transactionMasterDetailID);
            $objDocumentNew = $Customer_Credit_Document_Model->get_rowByPK($documentID);
            $capital        = (float)$objDocument->balance - (float)$objDocumentNew->balance;
            $balanceAfter   = (float)($esAmericano ? $objDocumentNew->balance : $objDocumentNew->balanceNew);

            //Capital e interes del abono
            $objTMDC                              = array();
            $objTMDC["transactionMasterID"]       = $transactionMasterID;
            $objTMDC["transactionMasterDetailID"] = $transactionMasterDetailID;
            $objTMDC["capital"]                   = $capital;
            $objTMDC["interest"]                  = $pago - $capital;
            $objTMDC["dayDalay"]                  = 0;
            $objTMDC["interestMora"]              = 0;
            $objTMDC["currencyID"]                = $currencyID;
            $objTMDC["exchangeRate"]              = $objTM["exchangeRate"];
            $Transaction_Master_Detail_Credit_Model->insert_app_posme($objTMDC);

            //El capital pagado vuelve al disponible general del cliente (US$) y al de su linea
            $objCredit = $Customer_Credit_Model->get_rowByPK($companyID, $objCustomer->branchID, $entityID);
            if (!$objCredit)
                throw new \Exception("EL CLIENTE " . $objCustomer->customerNumber . " NO TIENE CONFIGURADO SU CREDITO");
            $capitalDolar = $core_web_currency->convertirMoneda($capital, $currencyID, $objDolar->currencyID, $tasa, $objCordoba->currencyID, $objDolar->currencyID);
            $capitalLinea = $core_web_currency->convertirMoneda($capital, $currencyID, $objLine->currencyID, $tasa, $objCordoba->currencyID, $objDolar->currencyID);
            $Customer_Credit_Model->update_app_posme($companyID, $objCustomer->branchID, $entityID, array("balanceDol" => $objCredit->balanceDol + $capitalDolar));
            $Customer_Credit_Line_Model->update_app_posme($objLine->customerCreditLineID, array("balance" => $objLine->balance + $capitalLinea));

            //Saldo nuevo en el recibo
            $Transaction_Master_Detail_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $transactionMasterDetailID, array("reference4" => $balanceAfter));

            $result[] = array(
                "transactionMasterID"       => $transactionMasterID,
                "transactionMasterDetailID" => $transactionMasterDetailID,
                "transactionNumber"         => $objTM["transactionNumber"],
                "documentNumber"            => $objDocument->documentNumber,
                "amount"                    => $pago,
                "balanceBefore"             => $balanceBefore,
                "balanceAfter"              => $balanceAfter
            );
        }

        $core_web_concept->share($companyID, $transactionID, $transactionMasterID);
        return $result;
    }
}
