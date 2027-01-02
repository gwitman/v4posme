<?php
//posme:2027-01-02
namespace App\Libraries;

use App\Models\Customer_Credit_Document_Model;
use App\Models\Customer_Model;
use App\Models\Employee_Calendar_Pay_Apply_Model;
use App\Models\Employee_Calendar_Pay_detail_Model;
use App\Models\Employee_Calendar_Pay_Model;
use App\Models\Employee_Model;
use App\Models\Transaction_Master_Detail_Model;

/**
 * Conceptos de la planilla de pago: valor propuesto y detalle de comisiones, adelantos, prestamos y llegadas
 * tarde de un colaborador, dias de vacaciones del periodo y lo que pasa al aplicar la planilla.
 *
 * Ninguna funcion abre ni cierra transaccion de BD: el llamador de aplicar() hace transStart / transCommit / transRollback.
 */
class core_web_planilla
{
    const TIPO_ADELANTO = "ADELANTO";
    const TIPO_PRESTAMO = "PRESTAMO";
    const TIPO_VACACION = "VACACION";

    const DIAS_MES_DEFAULT = 2.5;
    const MAX_DIAS_PERIODO = 93;

    /** Conceptos con detalle => titulo de la pantalla. */
    const CONCEPTOS = array(
        "comision"  => "Comisiones",
        "adelantos" => "Adelantos",
        "prestamos" => "Deducción por préstamos",
        "tardanzas" => "Deducción por llegada tarde"
    );

    /* ============================================================ calculos puros */

    /**
     * Valida las fechas del periodo.
     * @param string $startOn Y-m-d
     * @param string $endOn   Y-m-d
     * @return void
     * @throws \Exception
     */
    function validarPeriodo($startOn, $endOn)
    {
        if (!$this->esFecha($startOn) || !$this->esFecha($endOn))
            throw new \Exception("INDIQUE LA FECHA DE INICIO Y LA FECHA DE FIN DE LA PLANILLA");
        if ($startOn > $endOn)
            throw new \Exception("LA FECHA DE INICIO NO PUEDE SER MAYOR QUE LA FECHA DE FIN");
        if (date_diff(date_create($startOn), date_create($endOn))->days >= self::MAX_DIAS_PERIODO)
            throw new \Exception("EL PERIODO DE LA PLANILLA NO PUEDE PASAR DE " . self::MAX_DIAS_PERIODO . " DIAS");
    }

    /**
     * Indica si el texto es una fecha Y-m-d real (0000-00-00 no lo es).
     * @param string|null $fecha
     * @return bool
     */
    function esFecha($fecha)
    {
        $partes = explode("-", (string)$fecha);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$fecha) === 1 && (int)$partes[0] > 0 && checkdate((int)$partes[1], (int)$partes[2], (int)$partes[0]);
    }

    /**
     * Dias de vacaciones ganados en el periodo, con meses de 30 dias (quincena = 15, mes = 30).
     * Solo cuenta desde el ingreso y hasta la baja del colaborador.
     * @param string      $startOn      Y-m-d
     * @param string      $endOn        Y-m-d
     * @param string|null $employeeFrom Fecha de ingreso (vacia o 0000-00-00 = sin fecha)
     * @param string|null $employeeTo   Fecha de baja (vacia o 0000-00-00 = sigue activo)
     * @param float       $diasMes      Dias que se ganan por mes
     * @return float
     */
    function diasVacaciones($startOn, $endOn, $employeeFrom, $employeeTo, $diasMes)
    {
        $employeeFrom = substr((string)$employeeFrom, 0, 10);
        $employeeTo   = substr((string)$employeeTo, 0, 10);
        $desde        = $this->esFecha($employeeFrom) ? max($startOn, $employeeFrom) : $startOn;
        $hasta        = $this->esFecha($employeeTo) ? min($endOn, $employeeTo) : $endOn;
        if ($desde > $hasta)
            return 0.0;

        list($y1, $m1, $d1) = $this->fecha30($desde);
        list($y2, $m2, $d2) = $this->fecha30($hasta);
        $dias               = ($y2 - $y1) * 360 + ($m2 - $m1) * 30 + ($d2 - $d1) + 1;
        return round((float)$diasMes * max(0, $dias) / 30, 2);
    }

    /**
     * Anio, mes y dia en base 30: el 31 y el ultimo dia de febrero cuentan como 30.
     * @param string $fecha Y-m-d
     * @return array
     */
    private function fecha30($fecha)
    {
        list($y, $m, $d) = array_map("intval", explode("-", $fecha));
        $ultimo          = (int)date("t", strtotime($fecha));
        return array($y, $m, $d === $ultimo ? 30 : $d);
    }

    /**
     * Reparte la deduccion entre los adelantos pendientes, del primero al ultimo de la lista.
     * @param float $amount
     * @param array $adelantos Filas con transactionMasterDetailID y balance
     * @return array Filas row, amount, balanceBefore, balanceAfter
     * @throws \Exception Si el monto supera lo pendiente
     */
    function repartirAdelantos($amount, array $adelantos)
    {
        $rest   = round((float)$amount, 2);
        $result = array();
        foreach ($adelantos as $row) {
            if ($rest <= 0)
                break;
            $saldo    = round((float)$row->balance, 2);
            $rebaja   = round(min($rest, $saldo), 2);
            if ($rebaja <= 0)
                continue;
            $result[] = array("row" => $row, "amount" => $rebaja, "balanceBefore" => $saldo, "balanceAfter" => round($saldo - $rebaja, 2));
            $rest     = round($rest - $rebaja, 2);
        }
        if ($rest > 0)
            throw new \Exception("LA DEDUCCION DE ADELANTOS " . number_format((float)$amount, 2) . " SUPERA EL SALDO PENDIENTE (" . number_format((float)$amount - $rest, 2) . ")");

        return $result;
    }

    /* ============================================================ valores propuestos y detalle */

    /**
     * Dias de vacaciones que se ganan por mes (parametro RRHH_VACACIONES_DIAS_MES).
     * @param int $companyID
     * @return float
     */
    function getDiasMes($companyID)
    {
        try {
            $core_web_parameter = new core_web_parameter();
            $value              = $core_web_parameter->getParameter("RRHH_VACACIONES_DIAS_MES", $companyID)->value;
            return is_numeric($value) ? (float)$value : self::DIAS_MES_DEFAULT;
        } catch (\Exception $ex) {
            return self::DIAS_MES_DEFAULT;
        }
    }

    /**
     * Cliente vinculado al colaborador: el que tiene su misma cedula.
     * @param int    $companyID
     * @param object $objEmployee
     * @return object|null
     * @throws \Exception Si hay mas de un cliente con esa cedula
     */
    function getCliente($companyID, $objEmployee)
    {
        $Customer_Model = new Customer_Model();
        $rows           = $Customer_Model->get_rowByIdentificationNormalized($companyID, $objEmployee->numberIdentification);
        if (count($rows) > 1)
            throw new \Exception("Hay " . count($rows) . " clientes con la cédula " . $objEmployee->numberIdentification . "; deje solo uno activo para cobrar el préstamo");

        return count($rows) === 1 ? $rows[0] : null;
    }

    /**
     * Valores propuestos para un colaborador en el periodo.
     * @param int    $companyID
     * @param int    $entityID   Colaborador
     * @param string $startOn    Y-m-d
     * @param string $endOn      Y-m-d
     * @param int    $currencyID Moneda de la planilla
     * @return array comision, adelantos, prestamos, tardanzas, vacationDays, vacationBalance, warnings
     */
    function getConceptos($companyID, $entityID, $startOn, $endOn, $currencyID)
    {
        $Employee_Model = new Employee_Model();
        $objEmployee    = $Employee_Model->get_rowByEntityID($companyID, $entityID);
        if (!$objEmployee)
            throw new \Exception("EL COLABORADOR NO EXISTE O ESTA INACTIVO");

        $result = array("warnings" => array());
        foreach (array_keys(self::CONCEPTOS) as $concepto) {
            $detalle            = $this->getDetalle($companyID, $objEmployee, $concepto, $startOn, $endOn, $currencyID);
            $result[$concepto]  = $detalle["total"];
            $result["warnings"] = array_merge($result["warnings"], $detalle["warnings"]);
        }
        $result["vacationDays"]    = $this->diasVacaciones($startOn, $endOn, $objEmployee->startOn, $objEmployee->endOn, $this->getDiasMes($companyID));
        $result["vacationBalance"] = round((float)$objEmployee->vacationBalanceDay, 2);
        return $result;
    }

    /**
     * Filas que componen un concepto y su total en la moneda de la planilla. Un error al leer el concepto
     * (sin tasa de cambio, modulo no instalado) no detiene la planilla: queda en 0 con un aviso.
     * @param int    $companyID
     * @param object $objEmployee Fila de Employee_Model::get_rowByEntityID
     * @param string $concepto    Clave de CONCEPTOS
     * @param string $startOn     Y-m-d
     * @param string $endOn       Y-m-d
     * @param int    $currencyID
     * @return array rows, total, warnings
     */
    function getDetalle($companyID, $objEmployee, $concepto, $startOn, $endOn, $currencyID)
    {
        try {
            switch ($concepto) {
                case "comision":
                    return $this->detalleComision($companyID, $objEmployee, $startOn, $endOn, $currencyID);
                case "adelantos":
                    return $this->detalleAdelantos($companyID, $objEmployee, $endOn, $currencyID);
                case "prestamos":
                    return $this->detallePrestamos($companyID, $objEmployee, $endOn, $currencyID);
                case "tardanzas":
                    return $this->detalleTardanzas($companyID, $objEmployee, $startOn, $endOn);
            }
        } catch (\Exception $ex) {
            log_message("error", "core_web_planilla::getDetalle " . $concepto . " colaborador " . (int)$objEmployee->entityID . ": " . $ex->getMessage());
            return array("rows" => array(), "total" => 0.0, "warnings" => array(self::CONCEPTOS[$concepto] . ": " . $ex->getMessage()));
        }
        throw new \Exception("EL CONCEPTO '" . $concepto . "' NO EXISTE");
    }

    /**
     * Comision de las lineas de factura canceladas del periodo, convertida a la moneda de la planilla.
     */
    private function detalleComision($companyID, $objEmployee, $startOn, $endOn, $currencyID)
    {
        $core_web_parameter              = new core_web_parameter();
        $core_web_transaction            = new core_web_transaction();
        $Transaction_Master_Detail_Model = new Transaction_Master_Detail_Model();

        $transactionID = $core_web_transaction->getTransactionID($companyID, "tb_transaction_master_billing", 0);
        $statusID      = $core_web_parameter->getParameterValue("INVOICE_BILLING_CANCEL", $companyID);
        $byDetail      = strtolower(trim((string)$core_web_parameter->getParameterValue("INVOICE_REPORT_COMMISSION_BY_DETAIL", $companyID))) === "true";
        $rows          = $Transaction_Master_Detail_Model->get_rowCommissionByEmployee($companyID, $objEmployee->entityID, $startOn, $endOn, $transactionID, $statusID, $byDetail);
        $total         = 0.0;
        $tasas         = array();
        foreach ($rows as $row) {
            $row->commission = round((float)$row->amountCommision, 2);
            if ((int)$row->currencyID !== (int)$currencyID) {
                $fecha = substr((string)$row->transactionOn, 0, 10);
                if (!isset($tasas[$fecha])) {
                    $core_web_currency = new core_web_currency();
                    $tasas[$fecha]     = $core_web_currency->getCordobasPorDolar($companyID, $fecha);
                    $cordobaID         = $core_web_currency->getCurrencyDefault($companyID)->currencyID;
                    $dolarID           = $core_web_currency->getCurrencyExternal($companyID)->currencyID;
                }
                $row->commission = $core_web_currency->convertirMoneda($row->amountCommision, $row->currencyID, $currencyID, $tasas[$fecha], $cordobaID, $dolarID);
            }
            $total += $row->commission;
        }
        return array("rows" => $rows, "total" => round($total, 2), "warnings" => array());
    }

    /**
     * Adelantos aplicados con saldo, hasta el fin del periodo y en la moneda de la planilla.
     */
    private function detalleAdelantos($companyID, $objEmployee, $endOn, $currencyID, $forUpdate = false)
    {
        $core_web_tools                  = new core_web_tools();
        $core_web_transaction            = new core_web_transaction();
        $Transaction_Master_Detail_Model = new Transaction_Master_Detail_Model();

        $objComponent = $core_web_tools->getComponentIDBy_ComponentName("tb_employee");
        if (!$objComponent)
            throw new \Exception("EL COMPONENTE 'tb_employee' NO EXISTE...");

        $transactionID = $core_web_transaction->getTransactionID($companyID, "tb_transaction_master_rrhh_adelantos", 0);
        $rows          = $Transaction_Master_Detail_Model->get_rowAdvancePendingByEmployee($companyID, $transactionID, $objComponent->componentID, $objEmployee->entityID, $endOn, $forUpdate);
        return $this->separarMoneda($rows, $currencyID, "balance", "Adelantos");
    }

    /**
     * Cuotas pendientes de los creditos del cliente vinculado que vencen hasta el fin del periodo.
     */
    private function detallePrestamos($companyID, $objEmployee, $endOn, $currencyID)
    {
        $objCustomer = $this->getCliente($companyID, $objEmployee);
        if (!$objCustomer)
            return array("rows" => array(), "total" => 0.0, "warnings" => array());

        $Customer_Credit_Document_Model = new Customer_Credit_Document_Model();
        $rows                           = $Customer_Credit_Document_Model->get_rowShareDueByEntity($companyID, $objCustomer->entityID, $endOn);
        return $this->separarMoneda($rows, $currencyID, "remaining", "Préstamos");
    }

    /**
     * Dias con llegada tarde del periodo. El costo por hora es el vigente cada dia.
     */
    private function detalleTardanzas($companyID, $objEmployee, $startOn, $endOn)
    {
        $core_web_rrhh_horas_datos = new core_web_rrhh_horas_datos();
        $resultado                 = $core_web_rrhh_horas_datos->calcularColaborador($companyID, $core_web_rrhh_horas_datos->componentIDAsistencia($companyID), 0, $objEmployee->entityID, $startOn, $endOn);
        if (!$resultado)
            return array("rows" => array(), "total" => 0.0, "warnings" => array());

        $rows = array();
        foreach ($resultado["days"] as $day) {
            if ($day["minutesLate"] > 0)
                $rows[] = (object)$day;
        }
        return array("rows" => $rows, "total" => round((float)$resultado["summary"]["amountLate"], 2), "warnings" => array());
    }

    /**
     * Deja solo las filas en la moneda de la planilla y avisa de las que quedaron fuera.
     */
    private function separarMoneda(array $rows, $currencyID, $campo, $nombre)
    {
        $result   = array();
        $otras    = array();
        $total    = 0.0;
        $warnings = array();
        foreach ($rows as $row) {
            if ((int)$row->currencyID === (int)$currencyID) {
                $result[] = $row;
                $total   += (float)$row->$campo;
                continue;
            }
            $simbolo         = (string)$row->currencySimbol;
            $otras[$simbolo] = (isset($otras[$simbolo]) ? $otras[$simbolo] : 0) + (float)$row->$campo;
        }
        foreach ($otras as $simbolo => $monto)
            $warnings[] = $nombre . ": hay " . $simbolo . " " . number_format($monto, 2) . " pendientes en otra moneda que no se incluyen en esta planilla";

        return array("rows" => $result, "total" => round($total, 2), "warnings" => $warnings);
    }

    /* ============================================================ aplicar la planilla */

    /**
     * Efectos de aplicar la planilla por cada colaborador: rebaja los adelantos, abona los prestamos en CxC y
     * suma las vacaciones del periodo. Cada movimiento queda en tb_employee_calendar_pay_apply.
     * Cualquier problema lanza \Exception y el llamador debe revertir todo.
     * @param array $dataSession
     * @param int   $calendarID
     * @return void
     */
    function aplicar($dataSession, $calendarID)
    {
        $Employee_Model                     = new Employee_Model();
        $Employee_Calendar_Pay_Model        = new Employee_Calendar_Pay_Model();
        $Employee_Calendar_Pay_detail_Model = new Employee_Calendar_Pay_detail_Model();

        $companyID = $dataSession["user"]->companyID;
        $objPay    = $Employee_Calendar_Pay_Model->get_rowByPK($calendarID);
        if (!$objPay || (int)$objPay->companyID !== (int)$companyID)
            throw new \Exception("LA PLANILLA NO EXISTE");

        $this->validarPeriodo((string)$objPay->startOn, (string)$objPay->endOn);
        $cruces = $Employee_Calendar_Pay_Model->get_rowAppliedOverlap($companyID, $calendarID, $objPay->startOn, $objPay->endOn);
        if (!empty($cruces))
            throw new \Exception($cruces[0]->firstName . " YA FUE PAGADO EN LA PLANILLA " . $cruces[0]->number . " DEL " . $cruces[0]->startOn . " AL " . $cruces[0]->endOn);

        $diasMes  = $this->getDiasMes($companyID);
        $pagados  = array();
        foreach ($Employee_Calendar_Pay_detail_Model->get_rowByCalendarID($calendarID) as $objDetail) {
            $objEmployee = $Employee_Model->get_rowByEntityID($companyID, $objDetail->employeeID);
            if (!$objEmployee)
                throw new \Exception("EL COLABORADOR " . $objDetail->firstName . " ESTA INACTIVO, QUITELO DE LA PLANILLA");
            if (isset($pagados[$objDetail->employeeID]))
                throw new \Exception("EL COLABORADOR " . $objDetail->firstName . " ESTA REPETIDO EN LA PLANILLA");
            $pagados[$objDetail->employeeID] = true;

            try {
                $this->aplicarAdelantos($dataSession, $objPay, $objDetail, $objEmployee);
                $this->aplicarPrestamos($dataSession, $objPay, $objDetail, $objEmployee);
                $this->aplicarVacaciones($dataSession, $objPay, $objDetail, $objEmployee, $diasMes);
            } catch (\Exception $ex) {
                throw new \Exception($objDetail->employeNumber . " " . $objDetail->firstName . ": " . $ex->getMessage(), 0, $ex);
            }
        }
    }

    /**
     * Rebaja la deduccion de los adelantos pendientes (del mas viejo al mas nuevo) y marca pagado el que queda en 0.
     */
    private function aplicarAdelantos($dataSession, $objPay, $objDetail, $objEmployee)
    {
        $amount = round((float)$objDetail->minus_adelantos, 2);
        if ($amount == 0)
            return;
        if ($amount < 0)
            throw new \Exception("LA DEDUCCION DE ADELANTOS NO PUEDE SER NEGATIVA");

        $Transaction_Master_Detail_Model = new Transaction_Master_Detail_Model();
        $companyID                       = $objPay->companyID;
        $detalle                         = $this->detalleAdelantos($companyID, $objEmployee, $objPay->endOn, $objPay->currencyID, true);
        foreach ($this->repartirAdelantos($amount, $detalle["rows"]) as $pago) {
            $row = $pago["row"];
            $Transaction_Master_Detail_Model->update_app_posme($companyID, $row->transactionID, $row->transactionMasterID, $row->transactionMasterDetailID, array(
                "unitaryAmount" => $pago["balanceAfter"],
                "reference2"    => $pago["balanceAfter"] <= 0 ? "1" : "0"
            ));
            $this->registrar($dataSession, $objDetail, self::TIPO_ADELANTO, $row->transactionMasterID, $row->transactionMasterDetailID, $row->transactionNumber, $pago["amount"], $pago["balanceBefore"], $pago["balanceAfter"]);
        }
    }

    /**
     * Crea en CxC el abono por la deduccion de prestamos.
     */
    private function aplicarPrestamos($dataSession, $objPay, $objDetail, $objEmployee)
    {
        $amount = round((float)$objDetail->minus_deduction_for_loans, 2);
        if ($amount == 0)
            return;
        if ($amount < 0)
            throw new \Exception("LA DEDUCCION POR PRESTAMOS NO PUEDE SER NEGATIVA");

        $objCustomer = $this->getCliente($objPay->companyID, $objEmployee);
        if (!$objCustomer)
            throw new \Exception("TIENE DEDUCCION POR PRESTAMOS DE " . number_format($amount, 2) . " PERO NO HAY UN CLIENTE CON SU CEDULA (" . $objEmployee->numberIdentification . ")");

        $core_web_share = new core_web_share();
        $abonos         = $core_web_share->crearAbonoPlanilla($dataSession, $objCustomer->entityID, $objPay->currencyID, $amount, $objPay->endOn, "ABONO POR PLANILLA " . $objPay->number, $objPay->calendarID, $objDetail->calendarDetailID);
        foreach ($abonos as $abono)
            $this->registrar($dataSession, $objDetail, self::TIPO_PRESTAMO, $abono["transactionMasterID"], $abono["transactionMasterDetailID"], $abono["documentNumber"], $abono["amount"], $abono["balanceBefore"], $abono["balanceAfter"]);
    }

    /**
     * Suma al saldo de vacaciones los dias ganados en el periodo.
     */
    private function aplicarVacaciones($dataSession, $objPay, $objDetail, $objEmployee, $diasMes)
    {
        $days = $this->diasVacaciones($objPay->startOn, $objPay->endOn, $objEmployee->startOn, $objEmployee->endOn, $diasMes);
        if ($days <= 0)
            return;

        $Employee_Model = new Employee_Model();
        $objBalance     = $Employee_Model->get_vacationBalanceForUpdate($objPay->companyID, $objEmployee->entityID);
        $before         = round((float)$objBalance->vacationBalanceDay, 2);
        $after          = round($before + $days, 2);
        $Employee_Model->update_vacationBalance($objPay->companyID, $objEmployee->entityID, $after);
        $this->registrar($dataSession, $objDetail, self::TIPO_VACACION, 0, 0, null, $days, $before, $after);
    }

    /**
     * Guarda el movimiento en tb_employee_calendar_pay_apply.
     */
    private function registrar($dataSession, $objDetail, $type, $transactionMasterID, $transactionMasterDetailID, $reference1, $amount, $before, $after)
    {
        $Employee_Calendar_Pay_Apply_Model = new Employee_Calendar_Pay_Apply_Model();
        $Employee_Calendar_Pay_Apply_Model->insert_app_posme(array(
            "companyID"                 => $dataSession["user"]->companyID,
            "calendarID"                => $objDetail->calendarID,
            "calendarDetailID"          => $objDetail->calendarDetailID,
            "employeeID"                => $objDetail->employeeID,
            "type"                      => $type,
            "transactionMasterID"       => $transactionMasterID,
            "transactionMasterDetailID" => $transactionMasterDetailID,
            "reference1"                => $reference1,
            "amount"                    => $amount,
            "balanceBefore"             => $before,
            "balanceAfter"              => $after,
            "createdOn"                 => helper_getDateTime(),
            "createdBy"                 => $dataSession["user"]->userID,
            "isActive"                  => 1
        ));
    }
}
