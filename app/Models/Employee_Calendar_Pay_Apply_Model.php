<?php
//posme:2027-01-02
namespace App\Models;
use CodeIgniter\Model;

/**
 * Movimientos que hizo una planilla al aplicarse, por colaborador (tb_employee_calendar_pay_apply):
 * adelantos rebajados, abonos de prestamos creados y dias de vacaciones sumados.
 * Los de una liquidacion se guardan con calendarID = 0 y calendarDetailID = transactionMasterID de la liquidacion.
 */
class Employee_Calendar_Pay_Apply_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Inserta un movimiento.
     * @param array $data
     * @return int calendarApplyID
     */
    function insert_app_posme($data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_employee_calendar_pay_apply");
        $builder->insert($data);
        return $db->insertID();
    }

    /**
     * Movimientos de una planilla, opcionalmente de un colaborador y de un tipo.
     * @param int    $companyID
     * @param int    $calendarID
     * @param int    $employeeID entityID del colaborador (0 = todos)
     * @param string $type       ADELANTO, PRESTAMO, VACACION ('' = todos)
     * @return array
     */
    function get_rowByCalendarID($companyID, $calendarID, $employeeID = 0, $type = "")
    {
        return $this->get_rowMovimientos($companyID, array("a.calendarID" => (int)$calendarID), $employeeID, $type);
    }

    /**
     * Movimientos que hizo una liquidacion al aplicarse.
     * @param int    $companyID
     * @param int    $settlementID transactionMasterID de la liquidacion
     * @param string $type         ADELANTO, PRESTAMO ('' = todos)
     * @return array
     */
    function get_rowBySettlementID($companyID, $settlementID, $type = "")
    {
        return $this->get_rowMovimientos($companyID, array("a.calendarID" => 0, "a.calendarDetailID" => (int)$settlementID), 0, $type);
    }

    private function get_rowMovimientos($companyID, array $where, $employeeID, $type)
    {
        $db      = db_connect();
        $builder = $db->table("tb_employee_calendar_pay_apply a");
        $builder->select("a.calendarApplyID, a.employeeID, a.type, a.transactionMasterID, a.transactionMasterDetailID, a.reference1, a.amount, a.balanceBefore, a.balanceAfter, a.createdOn, tm.transactionNumber, tm.transactionOn, tm.note");
        $builder->join("tb_transaction_master tm", "tm.transactionMasterID = a.transactionMasterID", "left");
        $builder->where("a.companyID", (int)$companyID);
        $builder->where($where);
        $builder->where("a.isActive", 1);
        if ($employeeID)
            $builder->where("a.employeeID", (int)$employeeID);
        if ($type !== "")
            $builder->where("a.type", $type);
        $builder->orderBy("a.calendarApplyID", "asc");
        return $builder->get()->getResult();
    }
}
