<?php
//posme:2026-12-06
namespace App\Libraries;

use App\Models\Core\Catalog_Item_Model;
use App\Models\Customer_Credit_Amortization_Model;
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
 * - classID/periodPay = tipo de membresia (catalogItemID, sequence = dias 1/7/15/30/365)
 * - amount/currencyID = monto y moneda de cada periodo
 * - transactionOn     = fecha de inicio
 * - transactionOn2    = pagado hasta (fecha exclusiva: el periodo pagado es [inicio, pagado hasta))
 * - nextVisit         = ultima asistencia
 * - reference1        = transactionMasterID de la ultima factura
 * - reference2        = numero de la ultima factura
 * - reference3        = transactionMasterID de la membresia anterior (cambio de plan)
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
     * @param bool        $hasOverdue El pagador tiene facturas vencidas.
     * @return array ['status','reference1','reference2','reference3','reference4','daysToNextPayment']
     */
    function computeAttendanceStatus($paidUntil, $hoy, $dueDate = null, $hasOverdue = false)
    {
        $hoyDate = $this->toDate($hoy);
        $isDue   = $this->isPaymentDue($paidUntil, $hoy);
        $status  = $isDue ? self::STATUS_TOCA_PAGO : self::STATUS_AL_DIA;
        $days    = 0;

        if (!$isDue)
            $days = (int)$hoyDate->diff($this->toDate($paidUntil))->format("%a");

        $paidUntilText = empty($paidUntil) ? "" : $this->toDate($paidUntil)->format("Y-m-d");
        $dueDateText   = empty($dueDate) ? $paidUntilText : $this->toDate($dueDate)->format("Y-m-d");
        $solvent       = (!$isDue && !$hasOverdue);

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
     * Tipos de membresia (catalogo classID) con su sequence.
     * @param int $companyID
     * @return array
     */
    function getMembershipTypes($companyID)
    {
        $core_web_catalog = new core_web_catalog();
        $objList          = $core_web_catalog->getCatalogAllItem(self::COMPONENT_MEMBERSHIP, "classID", $companyID);
        return $objList ? $objList : array();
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
     * Facturas vencidas del pagador (cuotas pendientes con vencimiento < hoy).
     * @param int $entityID Pagador.
     * @return array ['hasOverdue','count','maxDaysLate','amount','documents']
     */
    function getOverdue($entityID)
    {
        $Customer_Credit_Amortization_Model = new Customer_Credit_Amortization_Model();
        $objList                            = $Customer_Credit_Amortization_Model->get_rowByCustomerID((int)$entityID);
        $documents                          = array();
        $maxDaysLate                        = 0;
        $amount                             = 0;

        if ($objList) {
            foreach ($objList as $objShare) {
                if ($objShare->stageDocumento === "CANCELADO" || (int)$objShare->Mora <= 0 || (float)$objShare->remaining <= 0)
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
                "entityID" => (int)$entityIDSecondary,
                "name"     => $this->getEntityName($companyID, $entityIDSecondary)
            ),
            "overdue"       => null,
            "nextPeriod"    => null,
            "reference1"    => "NO",
            "reference2"    => "",
            "reference3"    => "",
            "reference4"    => 0
        );

        if (!$objMembership)
            return $result;

        $objType      = $this->getMembershipType($companyID, $objMembership->classID);
        $paidUntil    = $this->getPaidUntil($objMembership);
        $overdue      = $this->getOverdue($objMembership->entityID);
        $denyInMora   = strtolower(trim((string)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA", $companyID, "false"))) == "true";
        $computed     = $this->computeAttendanceStatus($paidUntil, $hoy, null, $overdue["hasOverdue"]);
        $denyEntry    = ($denyInMora && $overdue["hasOverdue"]);
        $message      = $computed["status"] == self::STATUS_TOCA_PAGO ? "TOCA PAGO: SE GENERARA UNA FACTURA AL REGISTRAR LA ASISTENCIA" : "MEMBRESIA AL DIA";

        if ($overdue["hasOverdue"])
            $message = $message . ". EL PAGADOR TIENE " . $overdue["count"] . " FACTURA(S) VENCIDA(S)" . ($denyEntry ? ", NO SE PERMITE EL INGRESO" : "");

        $result["hasMembership"] = true;
        $result["status"]        = $computed["status"];
        $result["message"]       = $message;
        $result["denyEntry"]     = $denyEntry;
        $result["membership"]    = $this->membershipToArray($objMembership, $objType, $paidUntil);
        $result["payer"]         = array(
            "entityID" => (int)$objMembership->entityID,
            "name"     => $this->getEntityName($companyID, $objMembership->entityID)
        );
        $result["overdue"]       = $overdue;
        $result["nextPeriod"]    = $computed["status"] == self::STATUS_TOCA_PAGO ? $this->getPeriod($hoy, $objType->sequence) : null;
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

        $objType          = $this->getMembershipType($companyID, $objMembership->classID);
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

        if ($this->isPaymentDue($paidUntilOld, $hoy)) {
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

        $computed = $this->computeAttendanceStatus($paidUntilNew, $hoy, $dueDate, $overdue["hasOverdue"]);
        $warning  = $overdue["hasOverdue"] ? "EL PAGADOR TIENE " . $overdue["count"] . " FACTURA(S) VENCIDA(S)" : "";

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
    /* Alta / aplicacion de membresias                                   */
    /*********************************************************************/

    /**
     * Crea una membresia. Si el estado es aplicable la aplica (cambio de plan automatico).
     * Debe llamarse dentro de una transaccion abierta por el llamador.
     * @param array $dataSession
     * @param array $param ['entityID','entityIDSecondary','classID','amount','currencyID','transactionOn','note','statusID'(0 = primer estado aplicable)]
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
        $objTM["periodPay"]            = $param["classID"];
        $objTM["transactionOn"]        = $param["transactionOn"];
        $objTM["transactionOn2"]       = $param["transactionOn"];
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
        $paidUntil           = $param["transactionOn"];
        $previousID          = 0;

        if ($isApplicable) {
            $resultApply = $this->applyMembership($dataSession, $companyID, $transactionID, $transactionMasterID, $statusID);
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
     * Sin membresia anterior, pagado hasta = fecha de inicio (la primera asistencia factura).
     * Debe llamarse dentro de una transaccion abierta por el llamador.
     * @param array $dataSession
     * @param int   $companyID
     * @param int   $transactionID
     * @param int   $transactionMasterID
     * @param int   $statusIDApplied Estado aplicable destino.
     * @return array ['paidUntil','previousTransactionMasterID']
     */
    function applyMembership($dataSession, $companyID, $transactionID, $transactionMasterID, $statusIDApplied)
    {
        $Transaction_Master_Model = new Transaction_Master_Model();
        $objMembership            = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $transactionID, $transactionMasterID);
        if (!$objMembership)
            throw new \Exception("NO SE ENCONTRO LA MEMBRESIA");

        //La consulta de vigente no devuelve la actual porque aun no esta aplicada
        $objPrevious = $this->getMembershipVigente($companyID, $objMembership->entityIDSecondary);
        if ($objPrevious && (int)$objPrevious->transactionMasterID == (int)$transactionMasterID)
            $objPrevious = null;

        $paidUntil  = $this->toDate($objMembership->transactionOn)->format("Y-m-d");
        $previousID = 0;

        if ($objPrevious) {
            $objPreviousLocked = $Transaction_Master_Model->get_rowByPKForUpdate($companyID, $objPrevious->transactionID, $objPrevious->transactionMasterID);
            if ($objPreviousLocked) {
                $paidUntil  = $this->getPaidUntil($objPreviousLocked);
                $previousID = (int)$objPreviousLocked->transactionMasterID;

                $objStageAnulada = $this->getStageByName($dataSession, $companyID, self::STAGE_ANULADA);
                $Transaction_Master_Model->update_app_posme($companyID, $objPreviousLocked->transactionID, $previousID, array(
                    "statusID"         => $objStageAnulada->workflowStageID,
                    "statusIDChangeOn" => date("Y-m-d H:i:s"),
                    "isApplied"        => 0
                ));
            }
        }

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

        if ($param["classID"] <= 0)
            throw new \Exception("EL TIPO DE MEMBRESIA ES OBLIGATORIO");

        $exists = false;
        foreach ($this->getMembershipTypes($companyID) as $objType) {
            if ($objType && $objType->catalogItemID == $param["classID"])
                $exists = ((int)$objType->sequence > 0);
        }
        if (!$exists)
            throw new \Exception("EL TIPO DE MEMBRESIA NO ES VALIDO");

        $date = \DateTime::createFromFormat("Y-m-d", substr($transactionOn, 0, 10));
        if (!$date || $date->format("Y-m-d") != substr($transactionOn, 0, 10))
            throw new \Exception("LA FECHA DE INICIO NO ES VALIDA");
        $param["transactionOn"] = $date->format("Y-m-d");

        if ($param["currencyID"] <= 0)
            $param["currencyID"] = (int)$core_web_currency->getCurrencyDefault($companyID)->currencyID;

        return $param;
    }

    /*********************************************************************/
    /* Apoyo                                                             */
    /*********************************************************************/

    /**
     * Genera la factura de credito de 1 cuota del periodo (sin transaccion propia).
     * @return array Resultado de core_web_invoice_credit::createInvoice.
     */
    function createInvoiceMembership($dataSession, $companyID, $branchID, $objMembership, $objType, $period, $dueDate, $beneficiaryName)
    {
        $causalID = (int)$this->getParameterValueOrDefault("GYM_MEMBERSHIP_CAUSAL_CREDIT", $companyID, 0);
        if ($causalID <= 0)
            throw new \Exception("NO ESTA CONFIGURADO EL PARAMETRO GYM_MEMBERSHIP_CAUSAL_CREDIT, NO SE PUEDE FACTURAR LA MEMBRESIA");

        $itemNumber = $this->getItemNumberByType($companyID, $objType);
        $typeName   = strtoupper(trim($objType->name));
        $note       = "Membresía " . $typeName . " de " . $beneficiaryName . " del " . $period["start"] . " al " . $period["end"];

        $param = array(
            "companyID"                => $companyID,
            "branchID"                 => $branchID,
            "entityID"                 => (int)$objMembership->entityID,
            "transactionCausalID"      => $causalID,
            "currencyID"               => (int)$objMembership->currencyID,
            "transactionOn"            => $period["start"],
            "note"                     => $note,
            "customerCreditLineID"     => 0,
            "details"                  => array(
                array(
                    "itemNumber" => $itemNumber,
                    "quantity"   => 1,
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
        return "entityID:pagador;entityIDSecondary:beneficiario;classID:tipo;periodPay:tipo;transactionOn:inicio;transactionOn2:pagado hasta;nextVisit:ultima asistencia;reference1:TMID ultima factura;reference2:numero ultima factura;reference3:TMID membresia anterior;";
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
}
