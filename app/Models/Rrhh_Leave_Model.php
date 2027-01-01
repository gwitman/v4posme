<?php
//posme:2026-12-17
namespace App\Models;

use CodeIgniter\Model;

/**
 * Permisos del colaborador (tb_transaction_master con componentID = tb_transaction_master_leave,
 * pantalla app_planilla_leave): transactionOn = inicio, transactionOn2 = fin, areaID = tipo de permiso
 * (catalogo "Clasificacion del Permiso"), amount = dias, statusID = workflow (solo los aplicables cuentan).
 * El tipo define el pago: tb_catalog_item.ratio = fraccion pagada (1 con goce, 0 sin goce) y
 * tb_catalog_item.reference1 = 'VACACIONES' para los que descuentan del saldo de vacaciones.
 */
class Rrhh_Leave_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Permisos APLICADOS (estado de workflow aplicable) de un colaborador que se cruzan con un rango de fechas.
     * @param int    $companyID
     * @param int    $componentID componentID de tb_transaction_master_leave
     * @param int    $entityID    entityID del colaborador
     * @param string $dateStart   'Y-m-d' (inclusive)
     * @param string $dateEnd     'Y-m-d' (inclusive, incluye el dia completo)
     * @return array transactionMasterID, transactionNumber, entityID, leaveStart, leaveEnd, leaveDays,
     *               leaveTypeID, leaveTypeName, paidRatio, leaveKind, note
     */
    function get_rowAppliedByEntityAndRange($companyID, $componentID, $entityID, $dateStart, $dateEnd)
    {
        $db        = db_connect();
        $dateStart = $db->escape(trim((string)$dateStart)." 00:00:00");
        $dateEnd   = $db->escape(trim((string)$dateEnd));
        $sql       = "";
        $sql       = $sql.sprintf("SELECT ");
        $sql       = $sql.sprintf("x.transactionMasterID, ");
        $sql       = $sql.sprintf("x.transactionNumber, ");
        $sql       = $sql.sprintf("x.entityID, ");
        $sql       = $sql.sprintf("x.transactionOn AS leaveStart, ");
        $sql       = $sql.sprintf("x.transactionOn2 AS leaveEnd, ");
        $sql       = $sql.sprintf("x.amount AS leaveDays, ");
        $sql       = $sql.sprintf("x.areaID AS leaveTypeID, ");
        $sql       = $sql.sprintf("IFNULL(ci.name, '') AS leaveTypeName, ");
        $sql       = $sql.sprintf("IFNULL(ci.ratio, 1) AS paidRatio, ");
        $sql       = $sql.sprintf("UPPER(TRIM(IFNULL(ci.reference1, ''))) AS leaveKind, ");
        $sql       = $sql.sprintf("x.note ");
        $sql       = $sql.sprintf("FROM tb_transaction_master x ");
        $sql       = $sql.sprintf("INNER JOIN tb_workflow_stage ws ON ");
        $sql       = $sql.sprintf("ws.workflowStageID = x.statusID ");
        $sql       = $sql.sprintf("AND ws.aplicable = 1 ");
        $sql       = $sql.sprintf("LEFT JOIN tb_catalog_item ci ON ");
        $sql       = $sql.sprintf("ci.catalogItemID = x.areaID ");
        $sql       = $sql.sprintf("WHERE x.companyID = %d ", $companyID);
        $sql       = $sql.sprintf("AND x.componentID = %d ", $componentID);
        $sql       = $sql.sprintf("AND x.entityID = %d ", $entityID);
        $sql       = $sql.sprintf("AND x.isActive = 1 ");
        $sql       = $sql.sprintf("AND x.transactionOn IS NOT NULL ");
        $sql       = $sql.sprintf("AND x.transactionOn < DATE_ADD(%s, INTERVAL 1 DAY) ", $dateEnd);
        $sql       = $sql.sprintf("AND IFNULL(x.transactionOn2, x.transactionOn) >= %s ", $dateStart);
        $sql       = $sql.sprintf("ORDER BY x.transactionOn ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Permisos de toda la compania (todos los estados) para el dashboard de Planilla: los que se cruzan
     * con el rango [dateStart, dateEnd] o los que se registraron (createdOn) dentro del rango.
     * Solo colaboradores activos (solo los que tienen un estado con vinculable = 1).
     * @param int    $companyID
     * @param int    $componentID componentID de tb_transaction_master_leave
     * @param string $dateStart   'Y-m-d' (inclusive)
     * @param string $dateEnd     'Y-m-d' (inclusive, incluye el dia completo)
     * @return array transactionMasterID, transactionNumber, entityID, leaveStart, leaveEnd, leaveDays,
     *               leaveTypeID, leaveTypeName, leaveKind, statusID, statusName, aplicable, note, createdOn
     */
    function get_rowByCompanyAndRange($companyID, $componentID, $dateStart, $dateEnd)
    {
        $db        = db_connect();
        $dateStart = $db->escape(trim((string)$dateStart)." 00:00:00");
        $dateEnd   = $db->escape(trim((string)$dateEnd));
        $sql       = "";
        $sql       = $sql.sprintf("SELECT ");
        $sql       = $sql.sprintf("x.transactionMasterID, ");
        $sql       = $sql.sprintf("x.transactionNumber, ");
        $sql       = $sql.sprintf("x.entityID, ");
        $sql       = $sql.sprintf("x.transactionOn AS leaveStart, ");
        $sql       = $sql.sprintf("IFNULL(x.transactionOn2, x.transactionOn) AS leaveEnd, ");
        $sql       = $sql.sprintf("x.amount AS leaveDays, ");
        $sql       = $sql.sprintf("x.areaID AS leaveTypeID, ");
        $sql       = $sql.sprintf("IFNULL(ci.name, '') AS leaveTypeName, ");
        $sql       = $sql.sprintf("UPPER(TRIM(IFNULL(ci.reference1, ''))) AS leaveKind, ");
        $sql       = $sql.sprintf("x.statusID, ");
        $sql       = $sql.sprintf("IFNULL(ws.name, '') AS statusName, ");
        $sql       = $sql.sprintf("IFNULL(ws.aplicable, 0) AS aplicable, ");
        $sql       = $sql.sprintf("x.note, ");
        $sql       = $sql.sprintf("x.createdOn ");
        $sql       = $sql.sprintf("FROM tb_transaction_master x ");
        $sql       = $sql.sprintf("INNER JOIN tb_employee e ON ");
        $sql       = $sql.sprintf("e.companyID = x.companyID ");
        $sql       = $sql.sprintf("AND e.entityID = x.entityID ");
        $sql       = $sql.sprintf("AND e.isActive = 1 ");
        $sql       = $sql.sprintf("LEFT JOIN tb_workflow_stage ws ON ");
        $sql       = $sql.sprintf("ws.workflowStageID = x.statusID ");
        //Estado del colaborador (ws es el estado del permiso)
        $sql       = $sql.sprintf("LEFT JOIN tb_workflow_stage wse ON ");
        $sql       = $sql.sprintf("wse.workflowStageID = e.statusID ");
        $sql       = $sql.sprintf("LEFT JOIN tb_catalog_item ci ON ");
        $sql       = $sql.sprintf("ci.catalogItemID = x.areaID ");
        $sql       = $sql.sprintf("WHERE x.companyID = %d ", $companyID);
        $sql       = $sql.sprintf("AND x.componentID = %d ", $componentID);
        $sql       = $sql.sprintf("AND x.isActive = 1 ");
        $sql       = $sql.sprintf("AND wse.vinculable = 1 ");
        $sql       = $sql.sprintf("AND ( ");
        //Permiso que se cruza con el rango (inicio antes del fin del rango y fin despues del inicio del rango)
        $sql       = $sql.sprintf("( ");
        $sql       = $sql.sprintf("x.transactionOn IS NOT NULL ");
        $sql       = $sql.sprintf("AND x.transactionOn < DATE_ADD(%s, INTERVAL 1 DAY) ", $dateEnd);
        $sql       = $sql.sprintf("AND IFNULL(x.transactionOn2, x.transactionOn) >= %s ", $dateStart);
        $sql       = $sql.sprintf(") ");
        //O permiso registrado (solicitado) dentro del rango
        $sql       = $sql.sprintf("OR ( ");
        $sql       = $sql.sprintf("x.createdOn >= %s ", $dateStart);
        $sql       = $sql.sprintf("AND x.createdOn < DATE_ADD(%s, INTERVAL 1 DAY) ", $dateEnd);
        $sql       = $sql.sprintf(") ");
        $sql       = $sql.sprintf(") ");
        $sql       = $sql.sprintf("ORDER BY x.transactionOn ASC");
        return $db->query($sql)->getResult();
    }
}
