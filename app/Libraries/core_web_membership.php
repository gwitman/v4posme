<?php
//posme:2026-12-06
namespace App\Libraries;

use App\Models\Core\Catalog_Item_Model;
use App\Models\Core\Currency_Model;
use App\Models\Customer_Credit_Amortization_Model;
use App\Models\Customer_Credit_Document_Model;
use App\Models\Customer_Model;
use App\Models\Item_Model;
use App\Models\Price_Model;
use App\Models\Transaction_Master_Model;
use App\Models\Transaction_Master_References_Model;

/**
 * Membresias GYM: transaccion MEMBRESIA (componente tb_transaction_master_membership)
 * y su relacion con la asistencia (tb_transaction_master_attendance) y la factura de credito.
 *
 * Contrato de campos de la membresia (tb_transaction_master):
 * - entityID          = pagador
 * - entityIDSecondary = beneficiario
 * - classID           = clase de membresia (catalogo CLASE DE MEMBRESIA: DEFAULT, GYM, TALLER)
 * - periodPay         = tipo de membresia (catalogItemID, sequence = dias 1/7/15/30/365)
 * - amount/currencyID = monto y moneda de cada periodo
 * - transactionOn     = fecha de inicio
 * - transactionOn2    = pagado hasta (fecha exclusiva: el periodo pagado es [inicio, pagado hasta))
 * - nextVisit         = ultima asistencia
 * - reference1        = transactionMasterID de la ultima factura
 * - reference2        = numero de la ultima factura
 * - reference3        = transactionMasterID de la membresia anterior (cambio de plan)
 * - reference4        = control anti-duplicado de recordatorios de WhatsApp:
 *                       "REM|<pagado hasta>|<enviados en ese periodo>|<fecha ultimo envio>;MORA|<fecha ultimo envio>|<enviados>"
 *
 * Referencias de la asistencia (tb_transaction_master_references):
 * - refernece5 = membresia, reference6 = factura generada (0), reference7 = pagado hasta anterior,
 *   reference8 = pagado hasta nuevo, reference1 / reference2 = factura anterior de la membresia
 *   (TMID / numero) para restaurarla al anular la asistencia.
 *
 * Ninguna funcion abre ni cierra transaccion de BD: el llamador hace transStart / transCommit / transRollback.
 */
class core_web_membership
{
    const COMPONENT_MEMBERSHIP  = "tb_transaction_master_membership";
    const COMPONENT_ATTENDANCE  = "tb_transaction_master_attendance";
    const SOURCE_AMORTIZATION   = "AMORTIZATION";
    const SOURCE_MEMBERSHIP     = "MEMBERSHIP";
    const STATUS_AL_DIA         = "AL_DIA";
    const STATUS_TOCA_PAGO      = "TOCA_PAGO";
    const STATUS_SIN_MEMBRESIA  = "SIN_MEMBRESIA";
    const STAGE_ANULADA         = "ANULADA";
    const MAX_DAYS_NEXT_PAYMENT = 30;
    const MAX_ADVANCE_PERIODS   = 12; //Maximo de periodos en un cobro anticipado

    //Tipos de recordatorio de WhatsApp
    const REMINDER_UPCOMING     = "A"; //Pagado hasta entre hoy y hoy + N dias
    const REMINDER_EXPIRED      = "B"; //Pagado hasta vencido sin asistencia (hasta N dias atras)
    const REMINDER_OVERDUE      = "C"; //Factura de membresia con saldo vencido
    const REMINDER_TO_PAYER       = "PAYER";
    const REMINDER_TO_BENEFICIARY = "BENEFICIARY";
    const REMINDER_TO_BOTH        = "BOTH";

    //Cache de simbolos de moneda por currencyID
    private $currencySymbols = array();

    //Parametro de item a facturar segun el sequence del tipo de membresia
    const ITEM_PARAMETER_BY_SEQUENCE = array(
        1   => "GYM_MEMBERSHIP_ITEM_DIARIO",
        7   => "GYM_MEMBERSHIP_ITEM_SEMANAL",
        15  => "GYM_MEMBERSHIP_ITEM_QUINCENAL",
        30  => "GYM_MEMBERSHIP_ITEM_MENSUAL",
        365 => "GYM_MEMBERSHIP_ITEM_ANUAL"
    );

    public function __construct()
    {
    }

    /*********************************************************************/
    /* Funciones puras (sin BD)                                          */
    /*********************************************************************/

    /**
     * Avanza una fecha segun el tipo de membresia.
     * DIARIO +1 dia, SEMANAL +7, QUINCENAL +15, MENSUAL +1 mes (si el dia no existe en el mes
     * destino se usa el ultimo dia: 31 -> 28/30), ANUAL +1 anio (29-feb -> 28-feb).
     * Otro sequence > 0 se trata como dias.
     * @param string   $fecha     Fecha Y-m-d (o Y-m-d H:i:s).
     * @param int      $sequence  Sequence del catalog_item del tipo.
     * @param int|null $anchorDay Dia teorico del mes para MENSUAL/ANUAL (null = dia de $fecha).
     * @return string Fecha Y-m-d.
     */
    function advanceDate($fecha, $sequence, $anchorDay = null)
    {
        $sequence = (int)$sequence;
        if ($sequence <= 0)
            throw new \Exception("EL TIPO DE MEMBRESIA NO TIENE CONFIGURADO EL SEQUENCE (DIAS)");

        $date = $this->toDate($fecha);
        $y    = (int)$date->format("Y");
        $m    = (int)$date->format("n");
        $d    = $anchorDay === null ? (int)$date->format("j") : (int)$anchorDay;

        if ($sequence == 30) {
            $m = $m + 1;
            if ($m > 12) {
                $m = 1;
                $y = $y + 1;
            }
            return $this->buildDate($y, $m, $d);
        }

        if ($sequence == 365)
            return $this->buildDate($y + 1, $m, $d);

        $date->modify("+" . $sequence . " days");
        return $date->format("Y-m-d");
    }

    /**
     * Indica si toca pagar: hoy >= pagado hasta (o no hay pagado hasta).
     * @param string|null $paidUntil
     * @param string      $hoy
     * @return bool
     */
    function isPaymentDue($paidUntil, $hoy)
    {
        if (empty($paidUntil) || substr((string)$paidUntil, 0, 10) == "0000-00-00")
            return true;

        return $this->toDate($hoy)->format("Y-m-d") >= $this->toDate($paidUntil)->format("Y-m-d");
    }

    /**
     * Periodo que se factura al llegar hoy: [hoy, avanzar(hoy, tipo)).
     * @param string $hoy
     * @param int    $sequence
     * @return array ['start' => Y-m-d, 'end' => Y-m-d]
     */
    function getPeriod($hoy, $sequence)
    {
        $start = $this->toDate($hoy)->format("Y-m-d");
        return array(
            "start" => $start,
            "end"   => $this->advanceDate($start, $sequence)
        );
    }

    /**
     * Calcula los campos reference1..4 de la asistencia con la misma semantica del modo AMORTIZATION.
     * reference1 = solvencia SI/NO, reference2 = proximo pago (pagado hasta), reference3 = vencimiento,
     * reference4 = dias al proximo pago (0..30).
     * @param string|null $paidUntil  Pagado hasta (ya actualizado si se facturo).
     * @param string      $hoy
     * @param string|null $dueDate    Vencimiento de la ultima factura (null = pagado hasta).
     * @param bool        $hasPendingDue El pagador tiene cuotas pendientes con vencimiento <= hoy (amortizacion).
     * @return array ['status','reference1','reference2','reference3','reference4','daysToNextPayment']
     */
    function computeAttendanceStatus($paidUntil, $hoy, $dueDate = null, $hasPendingDue = false)
    {
        $hoyDate = $this->toDate($hoy);
        $isDue   = $this->isPaymentDue($paidUntil, $hoy);
        $status  = $isDue ? self::STATUS_TOCA_PAGO : self::STATUS_AL_DIA;
        $days    = 0;

        if (!$isDue)
            $days = (int)$hoyDate->diff($this->toDate($paidUntil))->format("%a");

        $paidUntilText = empty($paidUntil) ? "" : $this->toDate($paidUntil)->format("Y-m-d");
        $dueDateText   = empty($dueDate) ? $paidUntilText : $this->toDate($dueDate)->format("Y-m-d");
        //Solvencia segun la amortizacion: "pagado hasta" solo indica si toca generar factura,
        //no si la factura se pago. Es solvente si no debe cuotas con vencimiento <= hoy.
        $solvent       = !$hasPendingDue;

        return array(
            "status"            => $status,
            "reference1"        => $solvent ? "SI" : "NO",
            "reference2"        => $paidUntilText,
            "reference3"        => $dueDateText,
            "reference4"        => $solvent ? min($days, self::MAX_DAYS_NEXT_PAYMENT) : 0,
            "daysToNextPayment" => $days
        );
    }

    /*********************************************************************/
    /* Parametros                                                        */
    /*********************************************************************/

    /**
     * Fuente de la asistencia: MEMBERSHIP o AMORTIZATION (default si el parametro no existe).
     * @param int $companyID
     * @return string
     */
    function getAttendanceSource($companyID)
    {
        $value = strtoupper(trim((string)$this->getParameterValueOrDefault("BOX_ATTENDANCE_SOURCE", $companyID, self::SOURCE_AMORTIZATION)));
        return $value == self::SOURCE_MEMBERSHIP ? self::SOURCE_MEMBERSHIP : self::SOURCE_AMORTIZATION;
    }

    /**
     * @param int $companyID
     * @return bool true si la asistencia se calcula con membresias.
     */
    function isMembershipSource($companyID)
    {
        return $this->getAttendanceSource($companyID) == self::SOURCE_MEMBERSHIP;
    }

    /**
     * Valor de un parametro de empresa o el valor por defecto si no existe.
     * @param string $parameterName
     * @param int    $companyID
     * @param mixed  $default
     * @return mixed
     */
    function getParameterValueOrDefault($parameterName, $companyID, $default)
    {
        try {
            $core_web_parameter = new core_web_parameter();
            $objParameter       = $core_web_parameter->getParameter($parameterName, $companyID);
            if (!$objParameter || is_null($objParameter->value))
                return $default;

            return $objParameter->value;
        } catch (\Exception $ex) {
            return $default;
        }
    }

    /*********************************************************************/
    /* Consultas                                                         */
    /*********************************************************************/

    /**
     * transactionID de la transaccion MEMBRESIA de la compania.
     * @param int $companyID
     * @return int
     */
    function getTransactionIDMembership($companyID)
    {
        $core_web_transaction = new core_web_transaction();
        $transactionID        = $core_web_transaction->getTransactionID($companyID, self::COMPONENT_MEMBERSHIP, 0);
        if (!$transactionID)
            throw new \Exception("LA TRANSACCION '" . self::COMPONENT_MEMBERSHIP . "' NO EXISTE...");

        return (int)$transactionID;
    }

    /**
     * Tipos de membresia (catalogo periodPay) con su sequence = dias del periodo.
     * @param int $companyID
     * @return array
     */
    function getMembershipTypes($companyID)
    {
        $core_web_catalog = new core_web_catalog();
        $objList          = $core_web_catalog->getCatalogAllItem(self::COMPONENT_MEMBERSHIP, "periodPay", $companyID);
        return $objList ? $objList : array();
    }

    /**
     * Clases de membresia (catalogo classID: DEFAULT, GYM, TALLER).
     * Si la compania aun no tiene el catalogo configurado devuelve un arreglo vacio (la clase queda opcional).
     * @param int $companyID
     * @return array
     */
    function getMembershipClasses($companyID)
    {
        try {
            $core_web_catalog = new core_web_catalog();
            $objList          = $core_web_catalog->getCatalogAllItem(self::COMPONENT_MEMBERSHIP, "classID", $companyID);
            return $objList ? $objList : array();
        } catch (\Exception $ex) {
            return array();
        }
    }

    /**
     * Nombre de la clase de membresia (vacio si no tiene).
     * @param int $catalogItemID
     * @return string
     */
    function getMembershipClassName($catalogItemID)
    {
        if ((int)$catalogItemID <= 0)
            return "";

        $Catalog_Item_Model = new Catalog_Item_Model();
        $objClass           = $Catalog_Item_Model->get_rowByCatalogItemID((int)$catalogItemID);
        return $objClass ? (string)$objClass->name : "";
    }

    /**
     * Tipo de membresia validado contra el catalogo de la compania.
     * @param int $companyID
     * @param int $catalogItemID
     * @return object
     */
    function getMembershipType($companyID, $catalogItemID)
    {
        foreach ($this->getMembershipTypes($companyID) as $objType) {
            if ($objType && $objType->catalogItemID == $catalogItemID)
                return $objType;
        }

        //Puede ser un tipo inactivado despues de crear la membresia
        $Catalog_Item_Model = new Catalog_Item_Model();
        $objType            = $Catalog_Item_Model->get_rowByCatalogItemID((int)$catalogItemID);
        if (!$objType)
            throw new \Exception("EL TIPO DE MEMBRESIA NO ES VALIDO");

        return $objType;
    }

    /**
     * Nombre legible de un cliente (nombre y apellido).
     * @param int $companyID
     * @param int $entityID
     * @return string
     */
    function getEntityName($companyID, $entityID)
    {
        $Customer_Model = new Customer_Model();
        $objCustomer    = $Customer_Model->get_rowByEntity($companyID, (int)$entityID);
        if (!$objCustomer)
            return "";

        return trim($objCustomer->firstName . " " . $objCustomer->lastName);
    }

    /**
     * Codigo del cliente (customerNumber) de una entidad.
     * @param int $companyID
     * @param int $entityID
     * @return string Codigo o "" si no existe.
     */
    function getEntityNumber($companyID, $entityID)
    {
        $Customer_Model = new Customer_Model();
        $objCustomer    = $Customer_Model->get_rowByEntity($companyID, (int)$entityID);
        return $objCustomer ? (string)$objCustomer->customerNumber : "";
    }

    /**
     * Facturas vencidas del pagador (cuotas pendientes con vencimiento < hoy).
     * @param int $entityID Pagador.
     * @return array ['hasOverdue','count','maxDaysLate','amount','documents']
     */
    function getOverdue($entityID)
    {
        return $this->getPendingShares($entityID, 1);
    }

    /**
     * Cuotas pendientes del pagador con vencimiento <= hoy (incluye las que vencen hoy).
     * Es la base de la solvencia: el cliente es solvente solo si no debe ninguna de estas cuotas.
     * @param int $entityID Pagador.
     * @return array ['hasOverdue','count','maxDaysLate','amount','documents']
     */
    function getPendingDue($entityID)
    {
        return $this->getPendingShares($entityID, 0);
    }

    /**
     * Cuotas pendientes (saldo > 0, documento no cancelado) del pagador segun su amortizacion.
     * @param int $entityID   Pagador.
     * @param int $minDaysLate Dias de mora minimos: 1 = vencidas (< hoy), 0 = vencen hoy o antes.
     * @return array ['hasOverdue','count','maxDaysLate','amount','documents']
     */
    function getPendingShares($entityID, $minDaysLate)
    {
        $Customer_Credit_Amortization_Model = new Customer_Credit_Amortization_Model();
        $objList                            = $Customer_Credit_Amortization_Model->get_rowByCustomerID((int)$entityID);
        $documents                          = array();
        $maxDaysLate                        = 0;
        $amount                             = 0;

        if ($objList) {
            foreach ($objList as $objShare) {
                if ($objShare->stageDocumento === "CANCELADO" || (int)$objShare->Mora < $minDaysLate || (float)$objShare->remaining <= 0)
                    continue;

                $documents[$objShare->documentNumber] = $objShare->documentNumber;
                $maxDaysLate                          = max($maxDaysLate, (int)$objShare->Mora);
                $amount                               = $amount + (float)$objShare->remaining;
            }
        }

        return array(
            "hasOverdue"  => count($documents) > 0,
            "count"       => count($documents),
            "maxDaysLate" => $maxDaysLate,
            "amount"      => round($amount, 2),
            "documents"   => array_values($documents)
        );
    }

    /**
     * Factura pendiente de pago generada por esta misma membresia (mismo transactionMasterID).
     * Si la deuda es de otra membresia no cuenta: la membresia nueva factura normalmente.
     * @param int    $companyID
     * @param object $objMembership
     * @param string $hoy           Y-m-d
     * @return array|null ['transactionID','transactionMasterID','transactionNumber','amount','start','end','coversToday']
     */
    function getPendingInvoice($companyID, $objMembership, $hoy)
    {
        $Transaction_Master_References_Model = new Transaction_Master_References_Model();
        $objInvoice = $Transaction_Master_References_Model->get_rowInvoicePendingByMembership($companyID, (int)$objMembership->transactionMasterID, $hoy);
        if (!$objInvoice)
            return null;

        $start = substr((string)$objInvoice->reference7, 0, 10);
        $end   = substr((string)$objInvoice->reference8, 0, 10);
        return array(
            "transactionID"       => (int)$objInvoice->transactionID,
            "transactionMasterID" => (int)$objInvoice->transactionMasterID,
            "transactionNumber"   => (string)$objInvoice->transactionNumber,
            "amount"              => round((float)$objInvoice->remaining, 2),
            "start"               => $start,
            "end"                 => $end,
            "coversToday"         => $start != "" && $start <= $hoy && $end > $hoy
        );
    }

    /**
     * Membresia vigente (aplicada) del beneficiario.
     * @param int $companyID
     * @param int $entityIDSecondary
     * @return object|null
     */
    function getMembershipVigente($companyID, $entityIDSecondary)
    {
        $Transaction_Master_Model = new Transaction_Master_Model();
        $transactionID            = $this->getTransactionIDMembership($companyID);
        return $Transaction_Master_Model->get_rowLastMembershipAppliedByBeneficiary($companyID, $transactionID, (int)$entityIDSecondary);
    }

    /**
     * Estado de la membresia del beneficiario para la vista o el servidor.
     * @param int    $companyID
     * @param int    $entityIDSecondary Beneficiario.
     * @param string $hoy               Y-m-d
     * @return array
     */
    function getStatus($companyID, $entityIDSecondary, $hoy)
    {
        $objMembership = $this->getMembershipVigente($companyID, $entityIDSecondary);
        $result        = array(
            "hasMembership" => false,
            "status"        => self::STATUS_SIN_MEMBRESIA,
            "message"       => "CLIENTE SIN MEMBRESIA",
            "denyEntry"     => true,
            "membership"    => null,
            "payer"         => null,
            "beneficiary"   => array(
                "entityID"       => (int)$entityIDSecondary,
                "name"           => $this->getEntityName($companyID, $entityIDSecondary),
                "customerNumber" => $this->getEntityNumber($companyID, $entityIDSecondary)
            ),
            "overdue"       => null,
            "pendingDue"    => null,
            "nextPeriod"    => null,
            "pendingInvoice" => null,
            "reference1"    => "NO",
            "reference2"    => "",
            "reference3"    => "",
            "reference4"    => 0
        );

        if (!$objMembership)
            return $result;

        $objType      = $this->getMembershipType($companyID, $objMembership->periodPay);
        $paidUntil    = $this->getPaidUntil($objMembership);
        $overdue      = $this->getOverdue($objMembership->entityID);
        $denyInMora   = strtolower(trim((string)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA", $companyID, "false"))) == "true";
        $pendingDue   = $this->getPendingDue($objMembership->entityID);
        $computed     = $this->computeAttendanceStatus($paidUntil, $hoy, null, $pendingDue["hasOverdue"]);
        $denyEntry    = ($denyInMora && $overdue["hasOverdue"]);
        $message      = $computed["status"] == self::STATUS_TOCA_PAGO ? "TOCA PAGO: SE GENERARA UNA FACTURA AL REGISTRAR LA ASISTENCIA" : "MEMBRESIA AL DIA";

        //Toca pago pero ya debe una factura de esta membresia: la asistencia no generara otra
        $pendingInvoice = $computed["status"] == self::STATUS_TOCA_PAGO ? $this->getPendingInvoice($companyID, $objMembership, $hoy) : null;
        if ($pendingInvoice)
            $message = "TIENE PENDIENTE LA FACTURA " . $pendingInvoice["transactionNumber"] . ", NO SE GENERARA OTRA";

        if ($overdue["hasOverdue"])
            $message = $message . ". EL PAGADOR TIENE " . $overdue["count"] . " FACTURA(S) VENCIDA(S)" . ($denyEntry ? ", NO SE PERMITE EL INGRESO" : "");

        $result["hasMembership"] = true;
        $result["status"]        = $computed["status"];
        $result["message"]       = $message;
        $result["denyEntry"]     = $denyEntry;
        $result["membership"]    = $this->membershipToArray($objMembership, $objType, $paidUntil);
        $result["payer"]         = array(
            "entityID"       => (int)$objMembership->entityID,
            "name"           => $this->getEntityName($companyID, $objMembership->entityID),
            "customerNumber" => $this->getEntityNumber($companyID, $objMembership->entityID)
        );
        $result["overdue"]       = $overdue;
        $result["pendingDue"]    = $pendingDue;
        $result["nextPeriod"]    = $computed["status"] == self::STATUS_TOCA_PAGO && !$pendingInvoice ? $this->getPeriod($hoy, $objType->sequence) : null;
        $result["pendingInvoice"] = $pendingInvoice;
        $result["reference1"]    = $computed["reference1"];
        $result["reference2"]    = $computed["reference2"];
        $result["reference3"]    = $computed["reference3"];
        $result["reference4"]    = $computed["reference4"];
        return $result;
    }

    /*********************************************************************/
    /* Asistencia                                                        */
    /*********************************************************************/

    /**
     * Procesa la llegada del beneficiario: bloquea la membresia y, si toca pago, genera UNA factura
     * de credito de 1 cuota por el periodo [hoy, avanzar(hoy, tipo)) y actualiza pagado hasta.
     * Si esta misma membresia ya tiene una factura pendiente de pago no se genera otra.
     * Debe llamarse dentro de una transaccion abierta por el llamador (todo o nada).
     * @param array  $dataSession
     * @param int    $companyID
     * @param int    $branchID
     * @param int    $entityIDSecondary Beneficiario.
     * @param string $hoy               Y-m-d
     * @return array Datos para guardar la asistencia.
     */
    function processAttendance($dataSession, $companyID, $branchID, $entityIDSecondary, $hoy)
    {
        $Transaction_Master_Model            = new Transaction_Master_Model();
        $Transaction_Master_References_Model = new Transaction_Master_References_Model();
        $hoy                                 = $this->toDate($hoy)->format("Y-m-d");

        $objMembershipView = $this->getMembershipVigente($companyID, $entityIDSecondary);
        if (!$objMembershipView)
            throw new \Exception("CLIENTE SIN MEMBRESIA");

        //Bloquear la membresia para que 2 llegadas simultaneas no facturen 2 veces
        $objMembership = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $objMembershipView->transactionID, $objMembershipView->transactionMasterID);
        if (!$objMembership)
            throw new \Exception("CLIENTE SIN MEMBRESIA");

        $objType          = $this->getMembershipType($companyID, $objMembership->periodPay);
        $overdue          = $this->getOverdue($objMembership->entityID);
        $denyInMora       = strtolower(trim((string)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA", $companyID, "false"))) == "true";
        if ($denyInMora && $overdue["hasOverdue"])
            throw new \Exception("EL PAGADOR TIENE " . $overdue["count"] . " FACTURA(S) VENCIDA(S), NO SE PERMITE EL INGRESO");

        $beneficiaryName  = $this->getEntityName($companyID, $objMembership->entityIDSecondary);
        $payerName        = $this->getEntityName($companyID, $objMembership->entityID);
        $paidUntilOld     = $this->getPaidUntil($objMembership);
        $paidUntilNew     = $paidUntilOld;
        $previousInvoice  = array(
            "transactionMasterID" => (int)$objMembership->reference1,
            "transactionNumber"   => (string)$objMembership->reference2
        );
        $invoice          = null;
        $period           = null;
        $dueDate          = null;
        $objUpdate        = array("nextVisit" => $hoy);
        $isPaymentDue     = $this->isPaymentDue($paidUntilOld, $hoy);
        $pendingInvoice   = $isPaymentDue ? $this->getPendingInvoice($companyID, $objMembership, $hoy) : null;

        if ($pendingInvoice) {
            //Ya debe una factura de esta membresia: no se genera otra. Pagado hasta solo avanza si esa factura
            //cubre hoy; si es de un periodo anterior se deja igual y se factura cuando la pague.
            if ($pendingInvoice["coversToday"]) {
                $paidUntilNew                = $pendingInvoice["end"];
                $objUpdate["transactionOn2"] = $paidUntilNew;
            }
        } else if ($isPaymentDue) {
            //Aunque deba varios periodos, solo se factura uno desde hoy
            $period       = $this->getPeriod($hoy, $objType->sequence);
            $paidUntilNew = $period["end"];
            $graceDays    = (int)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_DAYS_GRACE", $companyID, 0);
            $dueDate      = $this->toDate($hoy)->modify("+" . max($graceDays, 0) . " days")->format("Y-m-d");

            //Anti-duplicado: ya existe una factura activa para este periodo
            $objInvoiceExists = $Transaction_Master_References_Model->get_rowInvoiceActiveByMembershipPeriod($companyID, $objMembership->transactionMasterID, $period["start"]);
            if (!$objInvoiceExists) {
                $invoice = $this->createInvoiceMembership($dataSession, $companyID, $branchID, $objMembership, $objType, $period, $dueDate, $beneficiaryName);
                $invoice["payerName"]    = $payerName;
                $objUpdate["reference1"] = $invoice["transactionMasterID"];
                $objUpdate["reference2"] = $invoice["transactionNumber"];
            }

            $objUpdate["transactionOn2"] = $paidUntilNew;
        }

        $Transaction_Master_Model->update_app_posme($companyID, $objMembership->transactionID, $objMembership->transactionMasterID, $objUpdate);

        //Se consulta despues de facturar (misma transaccion) para incluir la cuota recien generada
        $pendingDue = $this->getPendingDue($objMembership->entityID);
        $computed   = $this->computeAttendanceStatus($paidUntilNew, $hoy, $dueDate, $pendingDue["hasOverdue"]);
        $warning  = $overdue["hasOverdue"] ? "EL PAGADOR TIENE " . $overdue["count"] . " FACTURA(S) VENCIDA(S)" : "";
        if ($pendingInvoice)
            $warning = "TIENE PENDIENTE LA FACTURA " . $pendingInvoice["transactionNumber"] . ", NO SE GENERO OTRA" . ($warning != "" ? ". " . $warning : "");

        return array(
            "membership"      => $this->membershipToArray($objMembership, $objType, $paidUntilNew),
            "payer"           => array("entityID" => (int)$objMembership->entityID, "name" => $payerName),
            "beneficiary"     => array("entityID" => (int)$objMembership->entityIDSecondary, "name" => $beneficiaryName),
            "invoice"         => $invoice,
            "previousInvoice" => $previousInvoice,
            "period"          => $period,
            "paidUntilOld"    => $paidUntilOld,
            "paidUntilNew"    => $paidUntilNew,
            "overdue"         => $overdue,
            "pendingDue"      => $pendingDue,
            "warning"         => $warning,
            "status"          => $computed["status"],
            "reference1"      => $computed["reference1"],
            "reference2"      => $computed["reference2"],
            "reference3"      => $computed["reference3"],
            "reference4"      => $computed["reference4"]
        );
    }

    /**
     * Arma el registro de tb_transaction_master_references de una asistencia en modo MEMBERSHIP.
     * @param int   $attendanceTransactionMasterID
     * @param array $resultProcess Resultado de processAttendance.
     * @return array
     */
    function buildAttendanceReferences($attendanceTransactionMasterID, $resultProcess)
    {
        return array(
            "transactionMasterID" => $attendanceTransactionMasterID,
            "reference1"          => (string)$resultProcess["previousInvoice"]["transactionMasterID"],
            "reference2"          => (string)$resultProcess["previousInvoice"]["transactionNumber"],
            "refernece5"          => (string)$resultProcess["membership"]["transactionMasterID"],
            "reference6"          => (string)($resultProcess["invoice"] ? $resultProcess["invoice"]["transactionMasterID"] : 0),
            "reference7"          => (string)$resultProcess["paidUntilOld"],
            "reference8"          => (string)$resultProcess["paidUntilNew"],
            "createdOn"           => helper_getDateTime(),
            "isActive"            => 1
        );
    }

    /**
     * Revierte una asistencia que genero factura: anula la factura y devuelve la membresia a su
     * pagado hasta anterior. Solo se permite si es la ultima asistencia facturada de la membresia.
     * Debe llamarse dentro de una transaccion abierta por el llamador.
     * @param array       $dataSession
     * @param int         $companyID
     * @param object      $attendanceTM         Asistencia (tb_transaction_master).
     * @param object|null $attendanceReferences tb_transaction_master_references de la asistencia.
     * @return bool true si se anulo una factura; false si la asistencia no genero factura.
     */
    function revertAttendance($dataSession, $companyID, $attendanceTM, $attendanceReferences)
    {
        if (!$attendanceReferences)
            return false;

        $membershipTransactionMasterID = (int)$attendanceReferences->refernece5;
        $invoiceTransactionMasterID    = (int)$attendanceReferences->reference6;
        if ($membershipTransactionMasterID <= 0 || $invoiceTransactionMasterID <= 0)
            return false;

        $Transaction_Master_Model = new Transaction_Master_Model();
        $objMembershipRow         = $Transaction_Master_Model->get_rowByTransactionMasterID($companyID, $membershipTransactionMasterID);
        if (!$objMembershipRow)
            throw new \Exception("NO SE ENCONTRO LA MEMBRESIA DE LA ASISTENCIA");

        $objMembership = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $objMembershipRow->transactionID, $membershipTransactionMasterID);
        if (!$objMembership)
            throw new \Exception("NO SE ENCONTRO LA MEMBRESIA DE LA ASISTENCIA");

        if ((int)$objMembership->reference1 != $invoiceTransactionMasterID)
            throw new \Exception("SOLO SE PUEDE ANULAR LA ULTIMA ASISTENCIA FACTURADA DE LA MEMBRESIA");

        $objInvoice = $Transaction_Master_Model->get_rowByTransactionMasterID($companyID, $invoiceTransactionMasterID);
        if (!$objInvoice)
            throw new \Exception("NO SE ENCONTRO LA FACTURA GENERADA POR LA ASISTENCIA");

        //Si la factura tiene abonos annulInvoice lanza la excepcion y no se anula nada
        $core_web_invoice_credit = new core_web_invoice_credit();
        $core_web_invoice_credit->annulInvoice(
            $dataSession,
            $companyID,
            $objInvoice->transactionID,
            $invoiceTransactionMasterID,
            "ANULADA POR ELIMINACION DE LA ASISTENCIA " . $attendanceTM->transactionNumber
        );

        $objUpdate                   = array();
        $objUpdate["transactionOn2"] = empty($attendanceReferences->reference7) ? $objMembership->transactionOn : $attendanceReferences->reference7;
        $objUpdate["reference1"]     = empty($attendanceReferences->reference1) ? "0" : $attendanceReferences->reference1;
        $objUpdate["reference2"]     = empty($attendanceReferences->reference2) ? "" : $attendanceReferences->reference2;
        $Transaction_Master_Model->update_app_posme($companyID, $objMembership->transactionID, $membershipTransactionMasterID, $objUpdate);
        return true;
    }

    /*********************************************************************/
    /* Cobro anticipado (desde la pantalla de la membresia)              */
    /*********************************************************************/

    /**
     * Periodo de un cobro anticipado de N periodos.
     * Al dia (pagado hasta > hoy): inicia en pagado hasta. Toca pago: inicia hoy (igual que la asistencia).
     * En MENSUAL/ANUAL se conserva el dia de inicio para que no se corra (31 -> 28 -> 31).
     * @param string|null $paidUntil
     * @param string      $hoy       Y-m-d
     * @param int         $sequence  Sequence del tipo de membresia.
     * @param int         $periods   1..MAX_ADVANCE_PERIODS
     * @return array ['start' => Y-m-d, 'end' => Y-m-d]
     */
    function getAdvancePeriod($paidUntil, $hoy, $sequence, $periods)
    {
        $periods = (int)$periods;
        if ($periods < 1 || $periods > self::MAX_ADVANCE_PERIODS)
            throw new \Exception("LA CANTIDAD DE PERIODOS DEBE ESTAR ENTRE 1 Y " . self::MAX_ADVANCE_PERIODS);

        $hoy       = $this->toDate($hoy)->format("Y-m-d");
        $start     = $this->isPaymentDue($paidUntil, $hoy) ? $hoy : $this->toDate($paidUntil)->format("Y-m-d");
        $anchorDay = (int)$this->toDate($start)->format("j");
        $end       = $start;
        for ($i = 0; $i < $periods; $i++)
            $end = $this->advanceDate($end, $sequence, $anchorDay);

        return array("start" => $start, "end" => $end);
    }

    /**
     * Membresia a cobrar por anticipado: debe existir y ser la vigente (aplicada) de su beneficiario.
     * @param int  $companyID
     * @param int  $transactionMasterID
     * @param bool $forUpdate Bloquear la fila (dentro de una transaccion abierta por el llamador).
     * @return object
     */
    function getMembershipForAdvanceCharge($companyID, $transactionMasterID, $forUpdate)
    {
        $Transaction_Master_Model = new Transaction_Master_Model();
        $objRow                   = $Transaction_Master_Model->get_rowByTransactionMasterID($companyID, (int)$transactionMasterID);
        if (!$objRow)
            throw new \Exception("NO SE ENCONTRO LA MEMBRESIA");

        $objVigente = $this->getMembershipVigente($companyID, $objRow->entityIDSecondary);
        if (!$objVigente || (int)$objVigente->transactionMasterID != (int)$transactionMasterID)
            throw new \Exception("SOLO SE PUEDE GENERAR COBRO A LA MEMBRESIA VIGENTE DEL BENEFICIARIO");

        if (!$forUpdate)
            return $objRow;

        //Bloquear la membresia para que 2 cobros simultaneos (o una asistencia) no facturen 2 veces
        $objMembership = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $objRow->transactionID, $objRow->transactionMasterID);
        if (!$objMembership)
            throw new \Exception("NO SE ENCONTRO LA MEMBRESIA");

        return $objMembership;
    }

    /**
     * Resumen del cobro anticipado para la ventana de configuracion (no modifica nada).
     * @param int    $companyID
     * @param int    $transactionMasterID Membresia.
     * @param int    $periods
     * @param string $hoy                 Y-m-d
     * @return array
     */
    function getAdvanceChargePreview($companyID, $transactionMasterID, $periods, $hoy)
    {
        $Transaction_Master_References_Model = new Transaction_Master_References_Model();
        $objMembership = $this->getMembershipForAdvanceCharge($companyID, $transactionMasterID, false);
        return $this->buildAdvanceCharge($companyID, $objMembership, $periods, $hoy, $Transaction_Master_References_Model);
    }

    /**
     * Genera el cobro anticipado: UNA factura de credito de 1 cuota por N periodos (cantidad = N)
     * y adelanta pagado hasta. Debe llamarse dentro de una transaccion abierta por el llamador (todo o nada).
     * @param array  $dataSession
     * @param int    $companyID
     * @param int    $branchID
     * @param int    $transactionMasterID Membresia.
     * @param int    $periods
     * @param string $hoy                 Y-m-d (fecha de la factura)
     * @param string $paidUntilExpected   Pagado hasta que vio el usuario en el resumen ("" = no validar).
     *                                    Evita cobros duplicados por doble clic u otra pestaña.
     * @return array Resumen del cobro + 'invoice' (resultado de createInvoice).
     */
    function processAdvanceCharge($dataSession, $companyID, $branchID, $transactionMasterID, $periods, $hoy, $paidUntilExpected = "")
    {
        $Transaction_Master_Model            = new Transaction_Master_Model();
        $Transaction_Master_References_Model = new Transaction_Master_References_Model();
        $hoy                                 = $this->toDate($hoy)->format("Y-m-d");

        $objMembership = $this->getMembershipForAdvanceCharge($companyID, $transactionMasterID, true);
        $result        = $this->buildAdvanceCharge($companyID, $objMembership, $periods, $hoy, $Transaction_Master_References_Model);

        //Con la fila bloqueada: si pagado hasta cambio desde el resumen, otro cobro ya se aplico
        if (trim((string)$paidUntilExpected) != "" && substr(trim((string)$paidUntilExpected), 0, 10) != $result["paidUntilOld"])
            throw new \Exception("LA MEMBRESIA YA FUE COBRADA O CAMBIO SU FECHA DE PAGO (PAGADO HASTA " . $result["paidUntilOld"] . "), ACTUALICE LA PANTALLA");

        if ($result["alreadyBilled"])
            throw new \Exception("YA EXISTE UNA FACTURA ACTIVA PARA EL PERIODO QUE INICIA EL " . $result["period"]["start"]);

        $objType   = $this->getMembershipType($companyID, $objMembership->periodPay);
        $graceDays = (int)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_DAYS_GRACE", $companyID, 0);
        $dueDate   = $this->toDate($hoy)->modify("+" . max($graceDays, 0) . " days")->format("Y-m-d");
        $invoice   = $this->createInvoiceMembership($dataSession, $companyID, $branchID, $objMembership, $objType, $result["period"], $dueDate, $result["beneficiary"]["name"], $result["periods"], $hoy);

        $Transaction_Master_Model->update_app_posme($companyID, $objMembership->transactionID, $objMembership->transactionMasterID, array(
            "transactionOn2" => $result["paidUntilNew"],
            "reference1"     => $invoice["transactionMasterID"],
            "reference2"     => $invoice["transactionNumber"]
        ));

        $result["invoice"] = $invoice;
        return $result;
    }

    /**
     * Calcula los datos del cobro anticipado de una membresia ya cargada.
     * @param int    $companyID
     * @param object $objMembership
     * @param int    $periods
     * @param string $hoy
     * @param object $Transaction_Master_References_Model
     * @return array
     */
    function buildAdvanceCharge($companyID, $objMembership, $periods, $hoy, $Transaction_Master_References_Model)
    {
        $objType      = $this->getMembershipType($companyID, $objMembership->periodPay);
        $paidUntilOld = $this->getPaidUntil($objMembership);
        $period       = $this->getAdvancePeriod($paidUntilOld, $hoy, $objType->sequence, $periods);
        $amountUnit   = round((float)$objMembership->amount, 2);
        $overdue      = $this->getOverdue($objMembership->entityID);

        //Anti-duplicado: ya existe una factura activa que inicia en el mismo periodo
        $objInvoiceExists = $Transaction_Master_References_Model->get_rowInvoiceActiveByMembershipPeriod($companyID, $objMembership->transactionMasterID, $period["start"]);

        return array(
            "membership"     => $this->membershipToArray($objMembership, $objType, $paidUntilOld),
            "payer"          => array("entityID" => (int)$objMembership->entityID, "name" => $this->getEntityName($companyID, $objMembership->entityID)),
            "beneficiary"    => array("entityID" => (int)$objMembership->entityIDSecondary, "name" => $this->getEntityName($companyID, $objMembership->entityIDSecondary)),
            "periods"        => (int)$periods,
            "period"         => $period,
            "isPaymentDue"   => $this->isPaymentDue($paidUntilOld, $hoy),
            "invoiceDate"    => $this->toDate($hoy)->format("Y-m-d"),
            "amountUnit"     => $amountUnit,
            "amountTotal"    => round($amountUnit * (int)$periods, 2),
            "currencySymbol" => $this->getCurrencySymbol($objMembership->currencyID),
            "paidUntilOld"   => $paidUntilOld,
            "paidUntilNew"   => $period["end"],
            "alreadyBilled"  => $objInvoiceExists ? true : false,
            "overdue"        => $overdue,
            "warning"        => $overdue["hasOverdue"] ? "EL PAGADOR TIENE " . $overdue["count"] . " FACTURA(S) VENCIDA(S)" : ""
        );
    }

    /*********************************************************************/
    /* Alta / aplicacion de membresias                                   */
    /*********************************************************************/

    /**
     * Crea una membresia. Si el estado es aplicable la aplica (cambio de plan automatico).
     * Debe llamarse dentro de una transaccion abierta por el llamador.
     * @param array $dataSession
     * @param array $param ['entityID','entityIDSecondary','classID'(clase),'periodPay'(tipo),'amount','currencyID','transactionOn','paidUntil'(opcional),'note','statusID'(0 = primer estado aplicable)]
     * @return array ['transactionID','transactionMasterID','transactionNumber','paidUntil','previousTransactionMasterID','applied']
     */
    function createMembership($dataSession, $param)
    {
        $Transaction_Master_Model = new Transaction_Master_Model();
        $core_web_tools           = new core_web_tools();
        $core_web_counter         = new core_web_counter();
        $core_web_transaction     = new core_web_transaction();
        $core_web_currency        = new core_web_currency();
        $core_web_workflow        = new core_web_workflow();
        $core_web_auditoria       = new core_web_auditoria();
        $companyID                = $dataSession["user"]->companyID;
        $branchID                 = $dataSession["user"]->branchID;
        $roleID                   = $dataSession["role"]->roleID;

        $param         = $this->validateMembership($companyID, $param);
        $transactionID = $this->getTransactionIDMembership($companyID);
        $objComponent  = $core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_MEMBERSHIP);
        if (!$objComponent)
            throw new \Exception("EL COMPONENTE '" . self::COMPONENT_MEMBERSHIP . "' NO EXISTE...");

        //Estado: el indicado o el primer estado aplicable
        $statusID = (int)(isset($param["statusID"]) ? $param["statusID"] : 0);
        if ($statusID <= 0) {
            $objStageApply = $core_web_workflow->getWorkflowStageApplyFirst(self::COMPONENT_MEMBERSHIP, "statusID", $companyID, $branchID, $roleID);
            if (!$objStageApply)
                throw new \Exception("NO EXISTE EL ESTADO APLICADO PARA LA MEMBRESIA O EL ROL NO TIENE PERMISO");
            $statusID = (int)$objStageApply[0]->workflowStageID;
        }
        $isApplicable = $core_web_workflow->validateWorkflowStage(self::COMPONENT_MEMBERSHIP, "statusID", $statusID, COMMAND_APLICABLE, $companyID, $branchID, $roleID);

        //Se inserta sin aplicar; si el estado es aplicable se aplica despues para heredar del plan anterior
        $objInitStage = $core_web_workflow->getWorkflowInitStage(self::COMPONENT_MEMBERSHIP, "statusID", $companyID, $branchID, $roleID);
        $currencyID2  = $core_web_currency->getCurrencyExternal($companyID)->currencyID;
        $currencyID   = $param["currencyID"];

        $objTM                         = array();
        $objTM["companyID"]            = $companyID;
        $objTM["transactionID"]        = $transactionID;
        $objTM["branchID"]             = $branchID;
        $objTM["transactionNumber"]    = $core_web_counter->goNextNumber($companyID, $branchID, self::COMPONENT_MEMBERSHIP, 0);
        $objTM["transactionCausalID"]  = $core_web_transaction->getDefaultCausalID($companyID, $transactionID);
        $objTM["entityID"]             = $param["entityID"];
        $objTM["entityIDSecondary"]    = $param["entityIDSecondary"];
        $objTM["classID"]              = $param["classID"];
        $objTM["periodPay"]            = $param["periodPay"];
        $objTM["transactionOn"]        = $param["transactionOn"];
        $objTM["transactionOn2"]       = $param["paidUntil"] != "" ? $param["paidUntil"] : $param["transactionOn"];
        $objTM["statusIDChangeOn"]     = date("Y-m-d H:i:s");
        $objTM["componentID"]          = $objComponent->componentID;
        $objTM["note"]                 = $param["note"];
        $objTM["sign"]                 = 0;
        $objTM["currencyID"]           = $currencyID;
        $objTM["currencyID2"]          = $currencyID2;
        $objTM["exchangeRate"]         = $core_web_currency->getRatio($companyID, date("Y-m-d"), 1, $currencyID2, $currencyID);
        $objTM["reference1"]           = "0";
        $objTM["reference2"]           = "";
        $objTM["reference3"]           = "0";
        $objTM["reference4"]           = "";
        $objTM["descriptionReference"] = $this->getDescriptionReference();
        $objTM["statusID"]             = $isApplicable && $objInitStage ? $objInitStage[0]->workflowStageID : $statusID;
        $objTM["amount"]               = $param["amount"];
        $objTM["isApplied"]            = 0;
        $objTM["journalEntryID"]       = 0;
        $objTM["priorityID"]           = null;
        $objTM["areaID"]               = null;
        $objTM["sourceWarehouseID"]    = null;
        $objTM["targetWarehouseID"]    = null;
        $objTM["isActive"]             = 1;
        $core_web_auditoria->setAuditCreated($objTM, $dataSession, \Config\Services::request());

        $transactionMasterID = $Transaction_Master_Model->insert_app_posme($objTM);
        $paidUntil           = $objTM["transactionOn2"];
        $previousID          = 0;

        if ($isApplicable) {
            $resultApply = $this->applyMembership($dataSession, $companyID, $transactionID, $transactionMasterID, $statusID, $param["paidUntil"]);
            $paidUntil   = $resultApply["paidUntil"];
            $previousID  = $resultApply["previousTransactionMasterID"];
        }

        return array(
            "transactionID"               => $transactionID,
            "transactionMasterID"         => (int)$transactionMasterID,
            "transactionNumber"           => $objTM["transactionNumber"],
            "paidUntil"                   => $this->toDate($paidUntil)->format("Y-m-d"),
            "previousTransactionMasterID" => (int)$previousID,
            "applied"                     => $isApplicable
        );
    }

    /**
     * Aplica una membresia registrada. Cambio de plan: si el beneficiario tiene otra membresia
     * aplicada, la nueva hereda su pagado hasta, guarda su TMID en reference3 y la anterior pasa a ANULADA.
     * Ademas pasan a ANULADA todas las membresias no anuladas del mismo beneficiario y pagador.
     * Sin membresia anterior, pagado hasta = fecha de inicio (la primera asistencia factura).
     * Debe llamarse dentro de una transaccion abierta por el llamador.
     * @param array $dataSession
     * @param int   $companyID
     * @param int   $transactionID
     * @param int   $transactionMasterID
     * @param int   $statusIDApplied Estado aplicable destino.
     * @param string $paidUntilManual Y-m-d digitado por el usuario; si viene, reemplaza el pagado hasta heredado.
     * @return array ['paidUntil','previousTransactionMasterID']
     */
    function applyMembership($dataSession, $companyID, $transactionID, $transactionMasterID, $statusIDApplied, $paidUntilManual = "")
    {
        $Transaction_Master_Model = new Transaction_Master_Model();
        $objMembership            = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $transactionID, $transactionMasterID);
        if (!$objMembership)
            throw new \Exception("NO SE ENCONTRO LA MEMBRESIA");

        //La consulta de vigente no devuelve la actual porque aun no esta aplicada
        $objPrevious = $this->getMembershipVigente($companyID, $objMembership->entityIDSecondary);
        if ($objPrevious && (int)$objPrevious->transactionMasterID == (int)$transactionMasterID)
            $objPrevious = null;

        $paidUntil       = $this->toDate($objMembership->transactionOn)->format("Y-m-d");
        $previousID      = 0;
        $objStageAnulada = $this->getStageByName($dataSession, $companyID, self::STAGE_ANULADA);
        $listToAnnul     = array();

        //Plan vigente del beneficiario (cualquier pagador): la nueva hereda su pagado hasta
        if ($objPrevious) {
            $objPreviousLocked = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $objPrevious->transactionID, $objPrevious->transactionMasterID);
            if ($objPreviousLocked) {
                $paidUntil  = $this->getPaidUntil($objPreviousLocked);
                $previousID = (int)$objPreviousLocked->transactionMasterID;
                $listToAnnul[$previousID] = (int)$objPreviousLocked->transactionID;
            }
        }

        //Todas las membresias anteriores del mismo beneficiario y pagador que no esten anuladas
        $objListOld = $Transaction_Master_Model->get_rowMembershipNotAnnulledByBeneficiaryAndPayer(
            $companyID, $transactionID, (int)$objMembership->entityIDSecondary, (int)$objMembership->entityID,
            (int)$transactionMasterID, (int)$objStageAnulada->workflowStageID
        );
        if ($objListOld) {
            foreach ($objListOld as $objOld)
                $listToAnnul[(int)$objOld->transactionMasterID] = (int)$objOld->transactionID;
        }

        foreach ($listToAnnul as $oldTMID => $oldTID) {
            $Transaction_Master_Model->update_app_posme($companyID, $oldTID, $oldTMID, array(
                "statusID"         => $objStageAnulada->workflowStageID,
                "statusIDChangeOn" => date("Y-m-d H:i:s"),
                "isApplied"        => 0
            ));
        }

        //Fecha de pago digitada por el usuario: tiene prioridad sobre la heredada
        if (trim((string)$paidUntilManual) != "")
            $paidUntil = $this->toDate($paidUntilManual)->format("Y-m-d");

        $Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, array(
            "statusID"         => $statusIDApplied,
            "statusIDChangeOn" => date("Y-m-d H:i:s"),
            "isApplied"        => 1,
            "transactionOn2"   => $paidUntil,
            "reference3"       => (string)$previousID
        ));

        return array(
            "paidUntil"                   => $paidUntil,
            "previousTransactionMasterID" => $previousID
        );
    }

    /**
     * Valida y normaliza los datos de una membresia.
     * @param int   $companyID
     * @param array $param
     * @return array
     */
    function validateMembership($companyID, $param)
    {
        $Customer_Model    = new Customer_Model();
        $core_web_currency = new core_web_currency();

        $param["entityID"]          = (int)(isset($param["entityID"]) ? $param["entityID"] : 0);
        $param["entityIDSecondary"] = (int)(isset($param["entityIDSecondary"]) ? $param["entityIDSecondary"] : 0);
        $param["classID"]           = (int)(isset($param["classID"]) ? $param["classID"] : 0);
        $param["periodPay"]         = (int)(isset($param["periodPay"]) ? $param["periodPay"] : 0);
        $param["amount"]            = round((float)(isset($param["amount"]) ? $param["amount"] : 0), 2);
        $param["currencyID"]        = (int)(isset($param["currencyID"]) ? $param["currencyID"] : 0);
        $param["note"]              = isset($param["note"]) && !is_null($param["note"]) ? trim((string)$param["note"]) : "";
        $transactionOn              = isset($param["transactionOn"]) ? trim((string)$param["transactionOn"]) : "";

        if ($param["amount"] <= 0)
            throw new \Exception("EL MONTO DE LA MEMBRESIA DEBE SER MAYOR A 0");

        if ($param["entityIDSecondary"] <= 0 || !$Customer_Model->get_rowByEntity($companyID, $param["entityIDSecondary"]))
            throw new \Exception("EL BENEFICIARIO ES OBLIGATORIO");

        if ($param["entityID"] <= 0 || !$Customer_Model->get_rowByEntity($companyID, $param["entityID"]))
            throw new \Exception("EL PAGADOR ES OBLIGATORIO");

        //Clase (DEFAULT, GYM, TALLER): obligatoria solo si la compania tiene el catalogo configurado
        $objListClass = $this->getMembershipClasses($companyID);
        if (count($objListClass) > 0) {
            $existsClass = false;
            foreach ($objListClass as $objClass) {
                if ($objClass && $objClass->catalogItemID == $param["classID"])
                    $existsClass = true;
            }
            if (!$existsClass)
                throw new \Exception("LA CLASE DE MEMBRESIA ES OBLIGATORIA");
        }

        if ($param["periodPay"] <= 0)
            throw new \Exception("EL TIPO DE MEMBRESIA ES OBLIGATORIO");

        $exists = false;
        foreach ($this->getMembershipTypes($companyID) as $objType) {
            if ($objType && $objType->catalogItemID == $param["periodPay"])
                $exists = ((int)$objType->sequence > 0);
        }
        if (!$exists)
            throw new \Exception("EL TIPO DE MEMBRESIA NO ES VALIDO");

        $dates                  = $this->validateMembershipDates($transactionOn, isset($param["paidUntil"]) ? $param["paidUntil"] : "");
        $param["transactionOn"] = $dates["transactionOn"];
        $param["paidUntil"]     = $dates["paidUntil"];

        if ($param["currencyID"] <= 0)
            $param["currencyID"] = (int)$core_web_currency->getCurrencyDefault($companyID)->currencyID;

        return $param;
    }

    /**
     * Valida la fecha de inicio y la fecha de pago (pagado hasta) de una membresia.
     * La fecha de pago es opcional: vacia = se hereda del plan anterior o se usa la fecha de inicio.
     * @param string $transactionOn Fecha de inicio Y-m-d.
     * @param string $paidUntil     Fecha de pago Y-m-d o vacio.
     * @return array ['transactionOn','paidUntil'] normalizadas (paidUntil puede quedar vacio)
     */
    function validateMembershipDates($transactionOn, $paidUntil)
    {
        $transactionOn = trim((string)$transactionOn);
        $date          = \DateTime::createFromFormat("Y-m-d", substr($transactionOn, 0, 10));
        if (!$date || $date->format("Y-m-d") != substr($transactionOn, 0, 10))
            throw new \Exception("LA FECHA DE INICIO NO ES VALIDA");
        $transactionOn = $date->format("Y-m-d");

        $paidUntil = trim((string)$paidUntil);
        if ($paidUntil != "") {
            $datePaid = \DateTime::createFromFormat("Y-m-d", substr($paidUntil, 0, 10));
            if (!$datePaid || $datePaid->format("Y-m-d") != substr($paidUntil, 0, 10))
                throw new \Exception("LA FECHA DE PAGO NO ES VALIDA");
            $paidUntil = $datePaid->format("Y-m-d");

            //El periodo pagado es [inicio, pagado hasta): no puede terminar antes de empezar
            if ($paidUntil < $transactionOn)
                throw new \Exception("LA FECHA DE PAGO NO PUEDE SER MENOR A LA FECHA DE INICIO");
        }

        return array(
            "transactionOn" => $transactionOn,
            "paidUntil"     => $paidUntil
        );
    }

    /*********************************************************************/
    /* Apoyo                                                             */
    /*********************************************************************/

    /**
     * Genera la factura de credito de 1 cuota del periodo (sin transaccion propia).
     * @param int         $quantity      Periodos cobrados (cobro anticipado de varios periodos = 1 sola factura).
     * @param string|null $transactionOn Fecha de la factura (null = inicio del periodo, como la asistencia).
     * @return array Resultado de core_web_invoice_credit::createInvoice.
     */
    function createInvoiceMembership($dataSession, $companyID, $branchID, $objMembership, $objType, $period, $dueDate, $beneficiaryName, $quantity = 1, $transactionOn = null)
    {
        $causalID = (int)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_CAUSAL_CREDIT", $companyID, 0);
        if ($causalID <= 0)
            throw new \Exception("NO ESTA CONFIGURADO EL PARAMETRO GYM_MEMBERSHIP_CAUSAL_CREDIT, NO SE PUEDE FACTURAR LA MEMBRESIA");

        $quantity   = max((int)$quantity, 1);
        $itemNumber = $this->getItemNumberByType($companyID, $objType);
        $typeName   = strtoupper(trim($objType->name));
        $note       = "Membresía " . $typeName . " de " . $beneficiaryName . " del " . $period["start"] . " al " . $period["end"];
        if ($quantity > 1)
            $note = $note . " (" . $quantity . " periodos)";

        $param = array(
            "companyID"                => $companyID,
            "branchID"                 => $branchID,
            "entityID"                 => (int)$objMembership->entityID,
            "transactionCausalID"      => $causalID,
            "currencyID"               => (int)$objMembership->currencyID,
            "transactionOn"            => $transactionOn === null ? $period["start"] : $transactionOn,
            "note"                     => $note,
            "customerCreditLineID"     => 0,
            "details"                  => array(
                array(
                    "itemNumber" => $itemNumber,
                    "quantity"   => $quantity,
                    "price"      => round((float)$objMembership->amount, 2)
                )
            ),
            "singleShare"              => true,
            "dateFirstShare"           => $dueDate,
            "references"               => array(
                "refernece5" => (string)$objMembership->transactionMasterID,
                "reference6" => (string)$objMembership->entityIDSecondary,
                "reference7" => $period["start"],
                "reference8" => $period["end"]
            ),
            "creditDocumentReference2" => $objMembership->transactionNumber,
            "creditDocumentReference3" => $beneficiaryName . " (" . $objMembership->entityIDSecondary . ")"
        );

        //Periodo de la factura = tipo de membresia (sin equivalente se deja el de la linea de credito)
        $periodPay = $this->getPeriodPayByType($companyID, $objType);
        if ($periodPay > 0)
            $param["periodPay"] = $periodPay;

        $core_web_invoice_credit = new core_web_invoice_credit();
        return $core_web_invoice_credit->createInvoice($dataSession, $param);
    }

    /**
     * itemNumber a facturar segun el tipo: primero GYM_MEMBERSHIP_ITEM_<NAME>, luego por sequence.
     * @param int    $companyID
     * @param object $objType
     * @return string
     */
    function getItemNumberByType($companyID, $objType)
    {
        $name           = strtoupper(trim($this->removeAccents((string)$objType->name)));
        $parameterNames = array("GYM_MEMBERSHIP_ITEM_" . preg_replace("/[^A-Z0-9]+/", "_", $name));
        $bySequence     = self::ITEM_PARAMETER_BY_SEQUENCE;
        if (array_key_exists((int)$objType->sequence, $bySequence))
            $parameterNames[] = $bySequence[(int)$objType->sequence];

        foreach ($parameterNames as $parameterName) {
            $value = trim((string)$this->getParameterValueOrDefault($parameterName, $companyID, ""));
            if ($value != "")
                return $value;
        }

        throw new \Exception("NO ESTA CONFIGURADO EL PRODUCTO A FACTURAR PARA LA MEMBRESIA " . $name . " (" . implode(" / ", array_unique($parameterNames)) . ")");
    }

    /**
     * Frecuencia de pago de la factura segun el tipo de membresia: item del catalogo periodPay
     * de tb_customer_credit_line con el mismo sequence (dias). Asi la factura y su documento de
     * credito quedan con el periodo de la membresia y no con el de la linea de credito (MENSUAL).
     * @param int    $companyID
     * @param object $objType   Tipo de membresia (sequence = dias del periodo).
     * @return int catalogItemID, o 0 si no hay equivalente (se usa el de la linea de credito).
     */
    function getPeriodPayByType($companyID, $objType)
    {
        try {
            $core_web_catalog = new core_web_catalog();
            $objList          = $core_web_catalog->getCatalogAllItem("tb_customer_credit_line", "periodPay", $companyID);
            if (!$objList)
                return 0;

            //Primero por sequence, luego por nombre
            $typeName = strtoupper(trim($this->removeAccents((string)$objType->name)));
            foreach ($objList as $objItem) {
                if ((int)$objItem->sequence == (int)$objType->sequence)
                    return (int)$objItem->catalogItemID;
            }
            foreach ($objList as $objItem) {
                if (strtoupper(trim($this->removeAccents((string)$objItem->name))) == $typeName)
                    return (int)$objItem->catalogItemID;
            }
        } catch (\Exception $ex) {
            log_message("error", "[core_web_membership] getPeriodPayByType: " . $ex->getMessage());
        }
        return 0;
    }

    /**
     * Monto sugerido del tipo: precio del producto configurado en la lista y tipo de precio por defecto.
     * @param int    $companyID
     * @param object $objType
     * @return array ['itemNumber','itemName','suggestedAmount']
     */
    function getSuggestedAmount($companyID, $objType)
    {
        $result = array("itemNumber" => "", "itemName" => "", "suggestedAmount" => 0);
        try {
            $result["itemNumber"] = $this->getItemNumberByType($companyID, $objType);
            $Item_Model           = new Item_Model();
            $objItem              = $Item_Model->get_rowByCode($companyID, $result["itemNumber"]);
            if (!$objItem)
                return $result;

            $result["itemName"] = $objItem->name;
            $listPriceID        = (int)$this->getParameterValueOrDefault("INVOICE_DEFAULT_PRICELIST", $companyID, 0);
            $typePriceID        = (int)$this->getParameterValueOrDefault("INVOICE_DEFAULT_TYPE_PRICE", $companyID, 0);
            if ($listPriceID <= 0 || $typePriceID <= 0)
                return $result;

            $Price_Model = new Price_Model();
            $objPrice    = $Price_Model->get_rowByPK($companyID, $listPriceID, $objItem->itemID, $typePriceID);
            if ($objPrice)
                $result["suggestedAmount"] = round((float)$objPrice->price, 2);
        } catch (\Exception $ex) {
            //Sin producto configurado: no hay monto sugerido
        }
        return $result;
    }

    /**
     * Estado del workflow de membresias por nombre (ej. ANULADA).
     * @param array  $dataSession
     * @param int    $companyID
     * @param string $stageName
     * @return object
     */
    function getStageByName($dataSession, $companyID, $stageName)
    {
        $core_web_workflow = new core_web_workflow();
        $branchID          = $dataSession["user"]->branchID;
        $roles             = array($dataSession["role"]->roleID);
        if (defined("APP_ROL_SUPERADMIN"))
            $roles[] = APP_ROL_SUPERADMIN;

        foreach ($roles as $roleID) {
            $objList = $core_web_workflow->getWorkflowAllStage(self::COMPONENT_MEMBERSHIP, "statusID", $companyID, $branchID, $roleID);
            if (!$objList)
                continue;

            foreach ($objList as $objStage) {
                if ($objStage && strtoupper(trim($objStage->name)) == strtoupper($stageName))
                    return $objStage;
            }
        }

        throw new \Exception("NO EXISTE EL ESTADO '" . $stageName . "' EN EL WORKFLOW DE MEMBRESIAS");
    }

    /**
     * Pagado hasta de una membresia (Y-m-d); si esta vacio se usa la fecha de inicio.
     * @param object $objMembership
     * @return string
     */
    function getPaidUntil($objMembership)
    {
        $value = $objMembership->transactionOn2;
        if (empty($value) || substr((string)$value, 0, 10) == "0000-00-00")
            $value = $objMembership->transactionOn;

        return $this->toDate($value)->format("Y-m-d");
    }

    /**
     * Membresia en formato arreglo para JSON.
     */
    function membershipToArray($objMembership, $objType, $paidUntil)
    {
        return array(
            "transactionID"                  => (int)$objMembership->transactionID,
            "transactionMasterID"            => (int)$objMembership->transactionMasterID,
            "transactionNumber"              => $objMembership->transactionNumber,
            "entityID"                       => (int)$objMembership->entityID,
            "entityIDSecondary"              => (int)$objMembership->entityIDSecondary,
            "classID"                        => (int)$objMembership->classID,
            "className"                      => $this->getMembershipClassName($objMembership->classID),
            "periodPay"                      => (int)$objMembership->periodPay,
            "typeName"                       => $objType ? $objType->name : "",
            "sequence"                       => $objType ? (int)$objType->sequence : 0,
            "amount"                         => round((float)$objMembership->amount, 2),
            "currencyID"                     => (int)$objMembership->currencyID,
            "startOn"                        => empty($objMembership->transactionOn) ? "" : $this->toDate($objMembership->transactionOn)->format("Y-m-d"),
            "paidUntil"                      => $paidUntil,
            "lastVisit"                      => empty($objMembership->nextVisit) ? "" : substr((string)$objMembership->nextVisit, 0, 10),
            "lastInvoiceTransactionMasterID" => (int)$objMembership->reference1,
            "lastInvoiceNumber"              => (string)$objMembership->reference2,
            "previousTransactionMasterID"    => (int)$objMembership->reference3,
            "statusID"                       => (int)$objMembership->statusID
        );
    }

    /**
     * Texto de documentacion de campos que se guarda en descriptionReference.
     * @return string
     */
    function getDescriptionReference()
    {
        return "entityID:pagador;entityIDSecondary:beneficiario;classID:clase;periodPay:tipo;transactionOn:inicio;transactionOn2:pagado hasta;nextVisit:ultima asistencia;reference1:TMID ultima factura;reference2:numero ultima factura;reference3:TMID membresia anterior;reference4:control de recordatorios WhatsApp (REM|pagado hasta|enviados|ultimo envio;MORA|ultimo envio|enviados);";
    }

    /**
     * Convierte texto a DateTime (solo fecha).
     * @param string $fecha
     * @return \DateTime
     */
    function toDate($fecha)
    {
        $text = substr(trim((string)$fecha), 0, 10);
        $date = \DateTime::createFromFormat("!Y-m-d", $text);
        //Rechaza fechas inexistentes (ej. 2026-02-30) que createFromFormat desborda al mes siguiente
        if (!$date || $date->format("Y-m-d") !== $text)
            throw new \Exception("FECHA NO VALIDA: " . $fecha);

        return $date;
    }

    /**
     * Fecha Y-m-d ajustando el dia al ultimo del mes si no existe.
     */
    function buildDate($y, $m, $d)
    {
        $lastDay = (int)date("t", mktime(0, 0, 0, $m, 1, $y));
        return sprintf("%04d-%02d-%02d", $y, $m, min(max($d, 1), $lastDay));
    }

    /**
     * Quita tildes para comparar nombres de catalogo.
     */
    function removeAccents($text)
    {
        return strtr($text, array(
            "á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u",
            "Á" => "A", "É" => "E", "Í" => "I", "Ó" => "O", "Ú" => "U",
            "ñ" => "n", "Ñ" => "N"
        ));
    }

    /*********************************************************************/
    /* Recordatorios de WhatsApp                                         */
    /*********************************************************************/

    /**
     * Configuracion de los recordatorios leida de los parametros de la empresa (con valores por defecto).
     * @param int $companyID
     * @return array
     */
    function getReminderConfig($companyID)
    {
        $to = strtoupper(trim((string)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_REMINDER_TO", $companyID, self::REMINDER_TO_PAYER)));
        if (!in_array($to, array(self::REMINDER_TO_PAYER, self::REMINDER_TO_BENEFICIARY, self::REMINDER_TO_BOTH)))
            $to = self::REMINDER_TO_PAYER;

        return array(
            "enabled"          => $this->isTrueValue($this->getParameterValueOrDefault("GYM_MEMBERSHIP_REMINDER_ENABLED", $companyID, "false")),
            "daysBefore"       => $this->getReminderInt("GYM_MEMBERSHIP_REMINDER_DAYS_BEFORE", $companyID, 1, 0),
            "expiredMaxDays"   => $this->getReminderInt("GYM_MEMBERSHIP_REMINDER_EXPIRED_MAX_DAYS", $companyID, 7, 0),
            "overdueEnabled"   => $this->isTrueValue($this->getParameterValueOrDefault("GYM_MEMBERSHIP_REMINDER_OVERDUE_ENABLED", $companyID, "true")),
            "overdueEveryDays" => $this->getReminderInt("GYM_MEMBERSHIP_REMINDER_OVERDUE_EVERY_DAYS", $companyID, 3, 1),
            "maxPerPeriod"     => $this->getReminderInt("GYM_MEMBERSHIP_REMINDER_MAX_PER_PERIOD", $companyID, 2, 1),
            "maxPerRun"        => $this->getReminderInt("GYM_MEMBERSHIP_REMINDER_MAX_PER_RUN", $companyID, 50, 1),
            "to"               => $to,
            "phoneFields"      => $this->parseReminderPhoneFields($this->getParameterValueOrDefault("GYM_MEMBERSHIP_REMINDER_PHONE_FIELD", $companyID, "phoneNumber")),
            "weekdays"         => $this->parseReminderWeekdays($this->getParameterValueOrDefault("GYM_MEMBERSHIP_REMINDER_WEEKDAYS", $companyID, "1,2,3,4,5,6")),
            "metaTemplate"     => trim((string)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_REMINDER_META_TEMPLATE", $companyID, "")),
            "dryRun"           => $this->isTrueValue($this->getParameterValueOrDefault("GYM_MEMBERSHIP_REMINDER_DRY_RUN", $companyID, "false"))
        );
    }

    /**
     * Parametro entero con valor por defecto si esta vacio o no es numerico, y un minimo.
     * @param string $parameterName
     * @param int    $companyID
     * @param int    $default
     * @param int    $min
     * @return int
     */
    function getReminderInt($parameterName, $companyID, $default, $min)
    {
        $value = trim((string)$this->getParameterValueOrDefault($parameterName, $companyID, $default));
        if ($value === "" || !is_numeric($value))
            $value = $default;

        return max((int)$value, (int)$min);
    }

    /**
     * Interpreta un valor de parametro como booleano (true, 1, si, yes).
     * @param mixed $value
     * @return bool
     */
    function isTrueValue($value)
    {
        return in_array(strtolower(trim((string)$value)), array("true", "1", "si", "yes"), true);
    }

    /**
     * Lista ordenada de campos de telefono del cliente a probar (phoneNumber, identification).
     * @param string $value Ej. "identification,phoneNumber"
     * @return array
     */
    function parseReminderPhoneFields($value)
    {
        $allowed = array("phonenumber" => "phoneNumber", "identification" => "identification");
        $fields  = array();
        foreach (explode(",", (string)$value) as $field) {
            $key = strtolower(trim($field));
            if (array_key_exists($key, $allowed) && !in_array($allowed[$key], $fields))
                $fields[] = $allowed[$key];
        }

        return count($fields) > 0 ? $fields : array("phoneNumber");
    }

    /**
     * Dias de la semana habilitados (ISO: 1 = lunes ... 7 = domingo). Vacio = todos.
     * @param string $value Ej. "1,2,3,4,5,6"
     * @return array
     */
    function parseReminderWeekdays($value)
    {
        $days = array();
        foreach (explode(",", (string)$value) as $day) {
            $day = (int)trim($day);
            if ($day >= 1 && $day <= 7 && !in_array($day, $days))
                $days[] = $day;
        }

        return count($days) > 0 ? $days : array(1, 2, 3, 4, 5, 6, 7);
    }

    /**
     * Indica si hoy es un dia habilitado para enviar recordatorios.
     * @param string $hoy      Y-m-d
     * @param array  $weekdays Dias ISO (1..7)
     * @return bool
     */
    function isReminderWeekday($hoy, $weekdays)
    {
        return in_array((int)$this->toDate($hoy)->format("N"), $weekdays);
    }

    /**
     * Ventana de fechas de pagado hasta a recordar: [hoy - dias vencida, hoy + dias de anticipacion].
     * @param string $hoy            Y-m-d
     * @param int    $daysBefore     Dias de anticipacion (tipo A).
     * @param int    $expiredMaxDays Dias maximos de vencida sin asistencia (tipo B, 0 = no avisar).
     * @return array ['today','from','to']
     */
    function getReminderWindow($hoy, $daysBefore, $expiredMaxDays)
    {
        $today = $this->toDate($hoy)->format("Y-m-d");
        return array(
            "today" => $today,
            "from"  => $this->toDate($today)->modify("-" . max((int)$expiredMaxDays, 0) . " days")->format("Y-m-d"),
            "to"    => $this->toDate($today)->modify("+" . max((int)$daysBefore, 0) . " days")->format("Y-m-d")
        );
    }

    /**
     * Tipo de recordatorio segun el pagado hasta: A (vence hoy o despues) o B (ya vencio).
     * @param string $paidUntil Y-m-d
     * @param string $hoy       Y-m-d
     * @return string
     */
    function getReminderKind($paidUntil, $hoy)
    {
        return $this->toDate($paidUntil)->format("Y-m-d") >= $this->toDate($hoy)->format("Y-m-d") ? self::REMINDER_UPCOMING : self::REMINDER_EXPIRED;
    }

    /**
     * Dias entre dos fechas (negativo si $to es anterior a $from).
     * @param string $from Y-m-d
     * @param string $to   Y-m-d
     * @return int
     */
    function daysBetween($from, $to)
    {
        return (int)$this->toDate($from)->diff($this->toDate($to))->format("%r%a");
    }

    /**
     * Lee el control anti-duplicado guardado en reference4 de la membresia.
     * Formato: "REM|<pagado hasta>|<enviados>|<ultimo envio>;MORA|<ultimo envio>|<enviados>". Lo invalido se ignora.
     * @param string|null $reference4
     * @return array ['paidUntil','count','lastOn','overdueLastOn','overdueCount']
     */
    function parseReminderKey($reference4)
    {
        $state = array("paidUntil" => "", "count" => 0, "lastOn" => "", "overdueLastOn" => "", "overdueCount" => 0);
        foreach (explode(";", (string)$reference4) as $part) {
            $values = explode("|", trim($part));
            if ($values[0] == "REM" && count($values) >= 4 && $this->isDateText($values[1])) {
                $state["paidUntil"] = $values[1];
                $state["count"]     = max((int)$values[2], 0);
                $state["lastOn"]    = $this->isDateText($values[3]) ? $values[3] : "";
            }
            if ($values[0] == "MORA" && count($values) >= 3 && $this->isDateText($values[1])) {
                $state["overdueLastOn"] = $values[1];
                $state["overdueCount"]  = max((int)$values[2], 0);
            }
        }
        return $state;
    }

    /**
     * Arma el texto de reference4 a partir del estado de recordatorios.
     * @param array $state Resultado de parseReminderKey.
     * @return string
     */
    function buildReminderKey($state)
    {
        $parts = array();
        if (!empty($state["paidUntil"]))
            $parts[] = "REM|" . $state["paidUntil"] . "|" . (int)$state["count"] . "|" . (string)$state["lastOn"];
        if (!empty($state["overdueLastOn"]))
            $parts[] = "MORA|" . $state["overdueLastOn"] . "|" . (int)$state["overdueCount"];

        return implode(";", $parts);
    }

    /**
     * Indica si se puede enviar el recordatorio.
     * A/B: maximo $maxPerPeriod envios por pagado hasta y nunca dos el mismo dia (cambia el pagado hasta = periodo nuevo).
     * C: cada $overdueEveryDays dias como minimo.
     * @param string|null $reference4
     * @param string      $kind             A, B o C
     * @param string      $paidUntil        Y-m-d (ignorado en C)
     * @param string      $hoy              Y-m-d
     * @param int         $maxPerPeriod
     * @param int         $overdueEveryDays
     * @return bool
     */
    function canSendReminder($reference4, $kind, $paidUntil, $hoy, $maxPerPeriod, $overdueEveryDays)
    {
        $state = $this->parseReminderKey($reference4);
        $hoy   = $this->toDate($hoy)->format("Y-m-d");

        if ($kind == self::REMINDER_OVERDUE) {
            if ($state["overdueLastOn"] == "")
                return true;

            return $this->daysBetween($state["overdueLastOn"], $hoy) >= max((int)$overdueEveryDays, 1);
        }

        //Periodo distinto (asistio y se facturo, o cambio de plan): el contador empieza de nuevo
        if ($state["paidUntil"] != $this->toDate($paidUntil)->format("Y-m-d"))
            return true;

        if ($state["count"] >= max((int)$maxPerPeriod, 1))
            return false;

        return $state["lastOn"] == "" || $this->daysBetween($state["lastOn"], $hoy) >= 1;
    }

    /**
     * Nuevo valor de reference4 despues de enviar un recordatorio.
     * @param string|null $reference4
     * @param string      $kind      A, B o C
     * @param string      $paidUntil Y-m-d (ignorado en C)
     * @param string      $hoy       Y-m-d
     * @return string
     */
    function markReminderKey($reference4, $kind, $paidUntil, $hoy)
    {
        $state = $this->parseReminderKey($reference4);
        $hoy   = $this->toDate($hoy)->format("Y-m-d");

        if ($kind == self::REMINDER_OVERDUE) {
            $state["overdueLastOn"] = $hoy;
            $state["overdueCount"]  = $state["overdueCount"] + 1;
            return $this->buildReminderKey($state);
        }

        $paidUntil = $this->toDate($paidUntil)->format("Y-m-d");
        if ($state["paidUntil"] != $paidUntil) {
            $state["paidUntil"] = $paidUntil;
            $state["count"]     = 0;
        }
        $state["count"]  = $state["count"] + 1;
        $state["lastOn"] = $hoy;
        return $this->buildReminderKey($state);
    }

    /**
     * Reemplaza los marcadores {clave} de la plantilla.
     * @param string $template
     * @param array  $vars ['nombre' => 'Ana', ...]
     * @return string
     */
    function buildReminderMessage($template, $vars)
    {
        $replace = array();
        foreach ($vars as $key => $value)
            $replace["{" . $key . "}"] = (string)$value;

        return strtr((string)$template, $replace);
    }

    /**
     * Plantilla por defecto de cada tipo de recordatorio.
     * Marcadores: {nombre} {codigo} {empresa} {beneficiarios} {tipo} {fecha} {monto} {moneda} {saldo} {facturas} {detalle}
     * @param string $kind A, B o C
     * @return string
     */
    function getDefaultReminderTemplate($kind)
    {
        if ($kind == self::REMINDER_EXPIRED)
            $lines = array(
                "📌 Hola *{nombre}*",
                "",
                "{empresa} te recuerda que tu periodo de membresía terminó el *{fecha}*.",
                "{detalle}",
                "",
                "¡Te esperamos para seguir entrenando! 💪",
                "",
                "🆔 *Código de cliente:* {codigo}",
                "",
                "⚠️ *No respondas este mensaje*"
            );
        else if ($kind == self::REMINDER_OVERDUE)
            $lines = array(
                "📌 Hola *{nombre}*",
                "",
                "{empresa} te recuerda que tenés un saldo pendiente de *{saldo}* en tu membresía.",
                "{detalle}",
                "",
                "Por favor realizá tu pago a la brevedad. 🙏",
                "",
                "🆔 *Código de cliente:* {codigo}",
                "",
                "⚠️ *No respondas este mensaje*"
            );
        else
            $lines = array(
                "📌 Hola *{nombre}*",
                "",
                "{empresa} te recuerda que tu membresía vence el *{fecha}*.",
                "{detalle}",
                "",
                "¡No te pierdás ni un día de entrenamiento y renová tu acceso! 💪",
                "",
                "🆔 *Código de cliente:* {codigo}",
                "",
                "⚠️ *No respondas este mensaje*"
            );

        return implode("\n", $lines);
    }

    /**
     * Normaliza un telefono (quita simbolos y agrega 505 a 8 digitos). Devuelve "" si no es valido.
     * @param string|null $value
     * @return string
     */
    function normalizeReminderPhone($value)
    {
        $phone = getNumberPhone(clearNumero(trim((string)$value)));
        return (ctype_digit((string)$phone) && strlen($phone) >= 8) ? $phone : "";
    }

    /**
     * Primer telefono valido segun el orden de campos configurado.
     * @param array $values      ['phoneNumber' => ..., 'identification' => ...]
     * @param array $phoneFields
     * @return string
     */
    function getReminderPhone($values, $phoneFields)
    {
        foreach ($phoneFields as $field) {
            $phone = $this->normalizeReminderPhone(isset($values[$field]) ? $values[$field] : "");
            if ($phone != "")
                return $phone;
        }
        return "";
    }

    /**
     * Destinatarios de un recordatorio A/B segun GYM_MEMBERSHIP_REMINDER_TO.
     * PAYER / BENEFICIARY: el indicado y, si no tiene telefono, el otro. BOTH: ambos (sin repetir telefono).
     * @param object $row         Fila de get_rowMembershipReminderCandidates.
     * @param string $to
     * @param array  $phoneFields
     * @return array [['entityID','name','customerNumber','phone']]
     */
    /**
     * Indica si el cliente acepta cobro por WhatsApp (tb_customer.allowWhatsappCollection, bit(1)).
     * El bit puede llegar como 1, "1", "\x01" o true; cualquier otro valor (0, null, "\x00") es NO.
     * @param mixed $value valor de allowWhatsappCollection
     * @return bool
     */
    function isWhatsappCollectionAllowed($value)
    {
        if ($value === true || $value === 1 || $value === "1" || $value === "\x01")
            return true;
        return is_numeric($value) && (int)$value === 1;
    }

    function getReminderRecipients($row, $to, $phoneFields)
    {
        $payer = array(
            "entityID"       => (int)$row->entityID,
            "name"           => trim((string)$row->payerName),
            "customerNumber" => (string)$row->payerCustomerNumber,
            //Sin telefono si no acepta cobro por WhatsApp: asi nunca se elige como destinatario
            "phone"          => $this->isWhatsappCollectionAllowed($row->payerAllowWhatsappCollection ?? 0) ?
                                $this->getReminderPhone(array("phoneNumber" => $row->payerPhone ?? "", "identification" => $row->payerIdentification ?? ""), $phoneFields) : ""
        );
        $beneficiary = array(
            "entityID"       => (int)$row->entityIDSecondary,
            "name"           => trim((string)$row->beneficiaryName),
            "customerNumber" => (string)$row->beneficiaryCustomerNumber,
            "phone"          => $this->isWhatsappCollectionAllowed($row->beneficiaryAllowWhatsappCollection ?? 0) ?
                                $this->getReminderPhone(array("phoneNumber" => $row->beneficiaryPhone ?? "", "identification" => $row->beneficiaryIdentification ?? ""), $phoneFields) : ""
        );

        if ($to == self::REMINDER_TO_BOTH) {
            $list = array();
            foreach (array($payer, $beneficiary) as $recipient) {
                if ($recipient["phone"] != "" && !isset($list[$recipient["phone"]]))
                    $list[$recipient["phone"]] = $recipient;
            }
            return array_values($list);
        }

        $order = $to == self::REMINDER_TO_BENEFICIARY ? array($beneficiary, $payer) : array($payer, $beneficiary);
        foreach ($order as $recipient) {
            if ($recipient["phone"] != "")
                return array($recipient);
        }
        return array();
    }

    /**
     * Candidatos a recordatorio agrupados por telefono y tipo (un mensaje por destinatario y tipo).
     * No bloquea ni marca nada: eso lo hace lockReminderGroup dentro de la transaccion del llamador.
     * @param int    $companyID
     * @param string $hoy    Y-m-d
     * @param array  $config Resultado de getReminderConfig.
     * @return array ['groups' => [...], 'omitted' => [...]]
     */
    function getReminderCandidates($companyID, $hoy, $config)
    {
        $Transaction_Master_Model = new Transaction_Master_Model();
        $hoy                      = $this->toDate($hoy)->format("Y-m-d");
        $transactionID            = $this->getTransactionIDMembership($companyID);
        $window                   = $this->getReminderWindow($hoy, $config["daysBefore"], $config["expiredMaxDays"]);
        $groups                   = array();
        $omitted                  = array();

        //A / B: membresias aplicadas cuyo pagado hasta cae en la ventana
        $objList = $Transaction_Master_Model->get_rowMembershipReminderCandidates($companyID, $transactionID, $window["from"], $window["to"]);
        foreach (($objList ? $objList : array()) as $row) {
            $paidUntil = $this->getPaidUntil($row);
            if ($paidUntil < $window["from"] || $paidUntil > $window["to"])
                continue;

            $kind = $this->getReminderKind($paidUntil, $hoy);
            if (!$this->canSendReminder($row->reference4, $kind, $paidUntil, $hoy, $config["maxPerPeriod"], $config["overdueEveryDays"]))
                continue;

            $recipients = $this->getReminderRecipients($row, $config["to"], $config["phoneFields"]);
            if (count($recipients) <= 0) {
                $omitted[] = array("transactionNumber" => $row->transactionNumber, "kind" => $kind, "motivo" => "SIN TELEFONO VALIDO");
                continue;
            }

            $item = array(
                "kind"                => $kind,
                "transactionID"       => (int)$row->transactionID,
                "transactionMasterID" => (int)$row->transactionMasterID,
                "transactionNumber"   => (string)$row->transactionNumber,
                "paidUntil"           => $paidUntil,
                "beneficiaryName"     => trim((string)$row->beneficiaryName),
                "typeName"            => strtoupper(trim((string)$row->membershipTypeName)),
                "amount"              => round((float)$row->amount, 2),
                "currencySymbol"      => $this->getCurrencySymbol($row->currencyID),
                "balance"             => 0,
                "documents"           => array()
            );
            foreach ($recipients as $recipient)
                $this->addReminderItem($groups, $kind, $recipient, $item);
        }

        //C: facturas de membresia con saldo vencido, siempre al pagador (deudor de la factura)
        if ($config["overdueEnabled"]) {
            $Customer_Credit_Document_Model = new Customer_Credit_Document_Model();
            $Customer_Model                 = new Customer_Model();
            $objList                        = $Customer_Credit_Document_Model->get_rowMembershipPendingByCompany($companyID, $hoy);
            $byMembership                   = array();

            foreach (($objList ? $objList : array()) as $row) {
                //El modelo entrega el ID de la membresia como membershipTransactionMasterID
                $membershipID = (int)($row->membershipTransactionMasterID ?? 0);
                if ($membershipID <= 0)
                    continue;

                if (!isset($byMembership[$membershipID]))
                    $byMembership[$membershipID] = array("entityID" => (int)$row->entityID, "currencyID" => (int)$row->currencyID, "balance" => 0, "documents" => array());

                $byMembership[$membershipID]["balance"]                       += (float)$row->balance;
                $byMembership[$membershipID]["documents"][$row->documentNumber] = $row->documentNumber;
            }

            foreach ($byMembership as $membershipID => $data) {
                $objMembership = $Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $membershipID);
                if (!$objMembership)
                    continue;

                if (!$this->canSendReminder($objMembership->reference4 ?? "", self::REMINDER_OVERDUE, null, $hoy, $config["maxPerPeriod"], $config["overdueEveryDays"]))
                    continue;

                $objPayer = $Customer_Model->get_rowByEntity($companyID, $data["entityID"]);
                //Cliente que no acepta cobro por WhatsApp (allowWhatsappCollection = 0): no se le envia
                if ($objPayer && !$this->isWhatsappCollectionAllowed($objPayer->allowWhatsappCollection ?? 0)) {
                    $omitted[] = array("transactionNumber" => $objMembership->transactionNumber, "kind" => self::REMINDER_OVERDUE, "motivo" => "PAGADOR NO ACEPTA COBRO POR WHATSAPP");
                    continue;
                }
                $phone    = $objPayer ? $this->getReminderPhone(array("phoneNumber" => $objPayer->phoneNumber, "identification" => $objPayer->identification), $config["phoneFields"]) : "";
                if ($phone == "") {
                    $omitted[] = array("transactionNumber" => $objMembership->transactionNumber, "kind" => self::REMINDER_OVERDUE, "motivo" => "PAGADOR SIN TELEFONO VALIDO");
                    continue;
                }

                $recipient = array(
                    "entityID"       => (int)$data["entityID"],
                    "name"           => trim($objPayer->firstName . " " . $objPayer->lastName),
                    "customerNumber" => (string)$objPayer->customerNumber,
                    "phone"          => $phone
                );
                $item = array(
                    "kind"                => self::REMINDER_OVERDUE,
                    "transactionID"       => (int)$transactionID,
                    "transactionMasterID" => (int)$membershipID,
                    "transactionNumber"   => (string)$objMembership->transactionNumber,
                    "paidUntil"           => "",
                    "beneficiaryName"     => $this->getEntityName($companyID, $objMembership->entityIDSecondary),
                    "typeName"            => "",
                    "amount"              => 0,
                    "currencySymbol"      => $this->getCurrencySymbol($data["currencyID"]),
                    "balance"             => round($data["balance"], 2),
                    "documents"           => array_values($data["documents"])
                );
                $this->addReminderItem($groups, self::REMINDER_OVERDUE, $recipient, $item);
            }
        }

        return array(
            "groups"  => array_values($groups),
            "omitted" => $omitted
        );
    }

    /**
     * Agrega una membresia al grupo del destinatario (clave tipo|telefono), sin repetirla.
     * @param array  $groups    Por referencia.
     * @param string $kind
     * @param array  $recipient
     * @param array  $item
     * @return void
     */
    function addReminderItem(&$groups, $kind, $recipient, $item)
    {
        $key = $kind . "|" . $recipient["phone"];
        if (!isset($groups[$key]))
            $groups[$key] = array(
                "kind"           => $kind,
                "phoneNumber"    => $recipient["phone"],
                "entityID"       => $recipient["entityID"],
                "name"           => $recipient["name"],
                "customerNumber" => $recipient["customerNumber"],
                "items"          => array()
            );

        $groups[$key]["items"][$item["transactionMasterID"]] = $item;
    }

    /**
     * Bloquea (FOR UPDATE) cada membresia del grupo, vuelve a validar el anti-duplicado y marca reference4.
     * Las membresias que ya no se pueden enviar se quitan del grupo. Debe llamarse dentro de una transaccion
     * abierta por el llamador; si el encolado falla, el llamador hace rollback y no queda nada marcado.
     * @param int    $companyID
     * @param array  $group
     * @param string $hoy         Y-m-d
     * @param array  $config
     * @param array  $markedInRun Por referencia: membresias ya marcadas en esta ejecucion (BOTH = 2 destinatarios).
     * @return array Grupo con las membresias que si se envian.
     */
    function lockReminderGroup($companyID, $group, $hoy, $config, &$markedInRun)
    {
        $Transaction_Master_Model = new Transaction_Master_Model();
        $items                    = array();

        foreach ($group["items"] as $transactionMasterID => $item) {
            $runKey = $item["kind"] . "|" . $transactionMasterID;
            if (isset($markedInRun[$runKey])) {
                $items[$transactionMasterID] = $item;
                continue;
            }

            $objMembership = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $item["transactionID"], $transactionMasterID);
            if (!$objMembership)
                continue;

            //Asistio entre la consulta y el bloqueo: el pagado hasta cambio y el recordatorio ya no aplica
            if ($item["kind"] != self::REMINDER_OVERDUE && $this->getPaidUntil($objMembership) != $item["paidUntil"])
                continue;

            if (!$this->canSendReminder($objMembership->reference4, $item["kind"], $item["paidUntil"], $hoy, $config["maxPerPeriod"], $config["overdueEveryDays"]))
                continue;

            $Transaction_Master_Model->update_app_posme($companyID, $item["transactionID"], $transactionMasterID, array(
                "reference4" => $this->markReminderKey($objMembership->reference4, $item["kind"], $item["paidUntil"], $hoy)
            ));
            $markedInRun[$runKey]        = true;
            $items[$transactionMasterID] = $item;
        }

        $group["items"] = $items;
        return $group;
    }

    /**
     * Texto final del recordatorio de un grupo.
     * @param array  $group
     * @param string $template    Plantilla del tipo del grupo.
     * @param string $companyName
     * @return string
     */
    function renderReminderGroup($group, $template, $companyName)
    {
        $names     = array();
        $types     = array();
        $documents = array();
        $lines     = array();
        $fecha     = "";
        $amount    = 0;
        $balance   = 0;
        $symbol    = "";

        foreach ($group["items"] as $item) {
            $symbol = $symbol == "" ? $item["currencySymbol"] : $symbol;
            if ($item["beneficiaryName"] != "")
                $names[$item["beneficiaryName"]] = $item["beneficiaryName"];
            if ($item["typeName"] != "")
                $types[$item["typeName"]] = $item["typeName"];
            foreach ($item["documents"] as $document)
                $documents[$document] = $document;

            $amount  = $amount + $item["amount"];
            $balance = $balance + $item["balance"];

            if ($item["kind"] == self::REMINDER_OVERDUE) {
                $lines[] = "• " . $item["beneficiaryName"] . ": " . trim($item["currencySymbol"] . " " . number_format($item["balance"], 2)) . " (" . implode(", ", $item["documents"]) . ")";
                continue;
            }

            if ($fecha == "" || $item["paidUntil"] < $fecha)
                $fecha = $item["paidUntil"];

            $label   = $item["kind"] == self::REMINDER_EXPIRED ? "venció" : "vence";
            $lines[] = "• " . $item["beneficiaryName"] . " - " . $item["typeName"] . " - " . trim($item["currencySymbol"] . " " . number_format($item["amount"], 2)) . " - " . $label . " " . $item["paidUntil"];
        }

        return $this->buildReminderMessage($template, array(
            "nombre"        => $group["name"],
            "codigo"        => $group["customerNumber"],
            "empresa"       => $companyName,
            "beneficiarios" => implode(", ", $names),
            "tipo"          => implode(", ", $types),
            "fecha"         => $fecha,
            "monto"         => trim($symbol . " " . number_format($amount, 2)),
            "moneda"        => $symbol,
            "saldo"         => trim($symbol . " " . number_format($balance, 2)),
            "facturas"      => implode(", ", $documents),
            "detalle"       => implode("\n", $lines)
        ));
    }

    /**
     * Datos para la notificacion MANUAL de cobro de una membresia (boton "Enviar notificacion" del edit y la lista).
     * No valida allowWhatsappCollection (el usuario decide enviar) ni toca reference4 (control del envio automatico).
     * Tipo del mensaje: C si la membresia tiene facturas con cuotas vencidas, si no A (por vencer) o B (vencida).
     * @param int    $companyID
     * @param int    $transactionMasterID Membresia.
     * @param string $template            Plantilla de tb_company_page_setting; vacio = plantilla por defecto del tipo.
     * @param string $companyName
     * @param string $hoy                 Y-m-d
     * @param int    $entityID            Destinatario elegido (pagador o beneficiario); 0 = sugerido.
     * @return array ['transactionNumber','kind','message','to','recipients' => [['entityID','role','name','customerNumber','phone','allowWhatsappCollection']]]
     */
    function getManualNotification($companyID, $transactionMasterID, $template, $companyName, $hoy, $entityID = 0)
    {
        $Transaction_Master_Model       = new Transaction_Master_Model();
        $Customer_Model                 = new Customer_Model();
        $Customer_Credit_Document_Model = new Customer_Credit_Document_Model();
        $hoy                            = $this->toDate($hoy)->format("Y-m-d");
        $transactionID                  = $this->getTransactionIDMembership($companyID);

        $objMembership = $Transaction_Master_Model->get_rowByPK($companyID, $transactionID, (int)$transactionMasterID);
        if (!$objMembership)
            throw new \Exception("LA MEMBRESIA NO EXISTE");

        $paidUntil  = $this->getPaidUntil($objMembership);
        $currencyID = (int)$objMembership->currencyID;

        //Facturas de esta membresia con cuotas vencidas (saldo en mora)
        $balance   = 0;
        $documents = array();
        $objList   = $Customer_Credit_Document_Model->get_rowMembershipPendingByCompany($companyID, $hoy);
        foreach (($objList ? $objList : array()) as $row) {
            if ((int)($row->membershipTransactionMasterID ?? 0) != (int)$transactionMasterID)
                continue;
            $balance                          += (float)$row->balance;
            $currencyID                        = (int)$row->currencyID;
            $documents[$row->documentNumber]   = $row->documentNumber;
        }
        $kind = $balance > 0 ? self::REMINDER_OVERDUE : $this->getReminderKind($paidUntil, $hoy);

        //Destinatarios: pagador y beneficiario (sin repetir), el sugerido segun GYM_MEMBERSHIP_REMINDER_TO
        $config     = $this->getReminderConfig($companyID);
        $recipients = array();
        $roles      = array(
            "PAGADOR"      => (int)$objMembership->entityID,
            "BENEFICIARIO" => (int)$objMembership->entityIDSecondary
        );
        foreach ($roles as $role => $roleEntityID) {
            if ($roleEntityID <= 0 || isset($recipients[$roleEntityID]))
                continue;
            $objCustomer = $Customer_Model->get_rowByEntity($companyID, $roleEntityID);
            if (!$objCustomer)
                continue;
            $recipients[$roleEntityID] = array(
                "entityID"                => $roleEntityID,
                "role"                    => $role,
                "name"                    => trim($objCustomer->firstName . " " . $objCustomer->lastName),
                "customerNumber"          => (string)$objCustomer->customerNumber,
                "phone"                   => $this->getReminderPhone(array("phoneNumber" => $objCustomer->phoneNumber, "identification" => $objCustomer->identification), $config["phoneFields"]),
                "allowWhatsappCollection" => $this->isWhatsappCollectionAllowed($objCustomer->allowWhatsappCollection ?? 0)
            );
        }
        $recipients = array_values($recipients);
        if (count($recipients) <= 0)
            throw new \Exception("LA MEMBRESIA NO TIENE PAGADOR NI BENEFICIARIO");

        //Sugerido: beneficiario si GYM_MEMBERSHIP_REMINDER_TO = BENEFICIARY y no es mora (la mora es del pagador)
        $suggested = $recipients[0];
        if ($kind != self::REMINDER_OVERDUE && $config["to"] == self::REMINDER_TO_BENEFICIARY && count($recipients) > 1)
            $suggested = $recipients[1];
        //Destinatario elegido en pantalla: el mensaje se arma con su nombre y codigo
        foreach ($recipients as $recipient) {
            if ((int)$entityID > 0 && $recipient["entityID"] == (int)$entityID)
                $suggested = $recipient;
        }

        $objType  = null;
        try {
            $objType = $this->getMembershipType($companyID, $objMembership->periodPay);
        } catch (\Exception $ex) {
            $objType = null;
        }

        $item = array(
            "kind"                => $kind,
            "transactionID"       => (int)$transactionID,
            "transactionMasterID" => (int)$transactionMasterID,
            "transactionNumber"   => (string)$objMembership->transactionNumber,
            "paidUntil"           => $kind == self::REMINDER_OVERDUE ? "" : $paidUntil,
            "beneficiaryName"     => $this->getEntityName($companyID, $objMembership->entityIDSecondary),
            "typeName"            => $objType ? strtoupper(trim((string)$objType->name)) : "",
            "amount"              => $kind == self::REMINDER_OVERDUE ? 0 : round((float)$objMembership->amount, 2),
            "currencySymbol"      => $this->getCurrencySymbol($currencyID),
            "balance"             => round($balance, 2),
            "documents"           => array_values($documents)
        );
        $group = array(
            "kind"           => $kind,
            "phoneNumber"    => $suggested["phone"],
            "entityID"       => $suggested["entityID"],
            "name"           => $suggested["name"],
            "customerNumber" => $suggested["customerNumber"],
            "items"          => array($item["transactionMasterID"] => $item)
        );

        $template = trim((string)$template) != "" ? $template : $this->getDefaultReminderTemplate($kind);
        $message  = $this->renderReminderGroup($group, $template, $companyName);
        //Marcador extra de la notificacion manual
        $message  = $this->buildReminderMessage($message, array("membresia" => $item["transactionNumber"]));

        return array(
            "transactionNumber" => $item["transactionNumber"],
            "kind"              => $kind,
            "message"           => $message,
            "to"                => $suggested["entityID"],
            "recipients"        => $recipients
        );
    }

    /**
     * Simbolo de la moneda (cacheado por currencyID).
     * @param int $currencyID
     * @return string
     */
    function getCurrencySymbol($currencyID)
    {
        $currencyID = (int)$currencyID;
        if (!array_key_exists($currencyID, $this->currencySymbols)) {
            $Currency_Model                       = new Currency_Model();
            $objCurrency                          = $currencyID > 0 ? $Currency_Model->get_rowByPK($currencyID) : null;
            $this->currencySymbols[$currencyID]   = $objCurrency ? (string)$objCurrency->simbol : "";
        }
        return $this->currencySymbols[$currencyID];
    }

    /**
     * Indica si el texto es una fecha Y-m-d valida.
     * @param string $text
     * @return bool
     */
    function isDateText($text)
    {
        $text = trim((string)$text);
        $date = \DateTime::createFromFormat("!Y-m-d", $text);
        return $date && $date->format("Y-m-d") === $text;
    }
}
