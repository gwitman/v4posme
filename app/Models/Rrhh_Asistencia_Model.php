<?php
//posme:2026-12-09
namespace App\Models;
use CodeIgniter\Model;

/**
 * Marcas de asistencia (tb_transaction_master con componentID = tb_transaction_master_rrhh_asistencia).
 * Una fila por marca: reference1 = origen (MANUAL | IACLOCK), reference2 = tipo de marca
 * (ENTRADA, SALIDA, *_BREAK, *_EXTRA), transactionOn = fecha/hora de la marca.
 */
class Rrhh_Asistencia_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Marcas activas de asistencia en un rango de fechas (dias completos),
     * opcionalmente filtradas por colaborador, ordenadas por colaborador y hora.
     * @param int    $companyID
     * @param int    $componentID componentID de tb_transaction_master_rrhh_asistencia
     * @param int    $entityID    entityID del colaborador (0 = todos)
     * @param string $dateStart   'Y-m-d' (inclusive)
     * @param string $dateEnd     'Y-m-d' (inclusive, incluye el dia completo)
     * @return array transactionMasterID, transactionNumber, entityID, employeeID, employeNumber,
     *               employeeName, markOn, markDate, markTime, markType, statusID
     */
    function get_rowByEntityAndRange($companyID, $componentID, $entityID, $dateStart, $dateEnd)
    {
        $db        = db_connect();
        $dateStart = $db->escape(trim((string)$dateStart)." 00:00:00");
        $dateEnd   = $db->escape(trim((string)$dateEnd));
        $sql       = "";
        $sql       = $sql.sprintf("SELECT ");
        $sql       = $sql.sprintf("x.transactionMasterID, ");
        $sql       = $sql.sprintf("x.transactionNumber, ");
        $sql       = $sql.sprintf("x.entityID, ");
        $sql       = $sql.sprintf("e.employeeID, ");
        $sql       = $sql.sprintf("e.employeNumber, ");
        $sql       = $sql.sprintf("TRIM(CONCAT(IFNULL(n.firstName, ''), ' ', IFNULL(n.lastName, ''))) AS employeeName, ");
        $sql       = $sql.sprintf("x.transactionOn AS markOn, ");
        $sql       = $sql.sprintf("DATE(x.transactionOn) AS markDate, ");
        $sql       = $sql.sprintf("TIME(x.transactionOn) AS markTime, ");
        $sql       = $sql.sprintf("x.reference2 AS markType, ");
        $sql       = $sql.sprintf("x.statusID ");
        $sql       = $sql.sprintf("FROM tb_transaction_master x ");
        $sql       = $sql.sprintf("INNER JOIN tb_naturales n ON ");
        $sql       = $sql.sprintf("n.entityID = x.entityID ");
        $sql       = $sql.sprintf("LEFT JOIN tb_employee e ON ");
        $sql       = $sql.sprintf("e.entityID = x.entityID ");
        $sql       = $sql.sprintf("AND e.companyID = x.companyID ");
        $sql       = $sql.sprintf("AND e.isActive = 1 ");
        $sql       = $sql.sprintf("WHERE x.companyID = %d ", $companyID);
        $sql       = $sql.sprintf("AND x.componentID = %d ", $componentID);
        $sql       = $sql.sprintf("AND x.isActive = 1 ");
        if ((int)$entityID > 0)
        {
            $sql   = $sql.sprintf("AND x.entityID = %d ", $entityID);
        }
        $sql       = $sql.sprintf("AND x.transactionOn >= %s ", $dateStart);
        $sql       = $sql.sprintf("AND x.transactionOn < DATE_ADD(%s, INTERVAL 1 DAY) ", $dateEnd);
        $sql       = $sql.sprintf("ORDER BY x.entityID ASC, x.transactionOn ASC");
        return $db->query($sql)->getResult();
    }
}
