<?php
//posme:2026-12-08
namespace App\Models;
use CodeIgniter\Model;

/**
 * Marcas (ATTLOG) recibidas de los relojes ZKTeco.
 * Tabla: tb_rrhh_iaclock_log.
 * processStatus: 0 pendiente, 1 procesada, 2 duplicada (ventana anti doble marca),
 * 3 sin empleado, 4 error.
 */
class Rrhh_Iaclock_Log_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Inserta una marca con INSERT IGNORE: si ya existe la clave unica
     * (companyID, serialNumber, pin, punchOn) no inserta nada.
     * @param array $data columnas de tb_rrhh_iaclock_log
     * @return array ['affected' => filas insertadas (0 o 1), 'logID' => id generado o 0]
     */
    function insertIgnore_app_posme($data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_log");
        $builder->ignore(true)->insert($data);
        $affected = (int)$db->affectedRows();
        $logID    = $affected > 0 ? (int)$db->insertID() : 0;
        return array("affected" => $affected, "logID" => $logID);
    }

    /**
     * Obtiene una marca por su clave unica.
     * @param int    $companyID
     * @param string $serialNumber
     * @param string $pin
     * @param string $punchOn 'Y-m-d H:i:s'
     * @return object|null
     */
    function get_rowByUnique($companyID, $serialNumber, $pin, $punchOn)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT l.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_log l ");
        $sql = $sql.sprintf("WHERE l.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND l.serialNumber = %s ", $db->escape((string)$serialNumber));
        $sql = $sql.sprintf("AND l.pin = %s ", $db->escape((string)$pin));
        $sql = $sql.sprintf("AND l.punchOn = %s ", $db->escape((string)$punchOn));
        $sql = $sql.sprintf("AND l.isActive = 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Actualiza una marca (estado de proceso, empleado, transaccion...).
     * @param int   $companyID
     * @param int   $logID
     * @param array $data
     * @return bool
     */
    function update_app_posme($companyID, $logID, $data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_log");
        $builder->where("companyID", $companyID);
        $builder->where("logID", $logID);
        return $builder->update($data);
    }

    /**
     * Marcas pendientes de procesar (processStatus = 0), de la mas antigua a la mas reciente.
     * @param int $companyID
     * @param int $limit
     * @return array
     */
    function get_rowByPending($companyID, $limit)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT l.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_log l ");
        $sql = $sql.sprintf("WHERE l.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND l.processStatus = 0 ");
        $sql = $sql.sprintf("AND l.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY l.punchOn ASC, l.logID ASC ");
        $sql = $sql.sprintf("LIMIT %d", max(1, (int)$limit));
        return $db->query($sql)->getResult();
    }

    /**
     * Ultima marca PROCESADA (processStatus = 1) del mismo PIN dentro de los
     * N segundos anteriores (o iguales) a $punchOn, en cualquier reloj.
     * Sirve para la ventana anti doble marca. La marca que se esta evaluando
     * sigue en estado 0, por eso no se encuentra a si misma.
     * @param int    $companyID
     * @param string $pin
     * @param string $punchOn 'Y-m-d H:i:s'
     * @param int    $seconds
     * @return object|null
     */
    function get_rowByLastPunch($companyID, $pin, $punchOn, $seconds)
    {
        $db      = db_connect();
        $punchOn = $db->escape((string)$punchOn);
        $sql     = "";
        $sql     = $sql.sprintf("SELECT l.* ");
        $sql     = $sql.sprintf("FROM tb_rrhh_iaclock_log l ");
        $sql     = $sql.sprintf("WHERE l.companyID = %d ", $companyID);
        $sql     = $sql.sprintf("AND l.pin = %s ", $db->escape((string)$pin));
        $sql     = $sql.sprintf("AND l.punchOn >= DATE_SUB(%s, INTERVAL %d SECOND) ", $punchOn, max(0, (int)$seconds));
        $sql     = $sql.sprintf("AND l.punchOn <= %s ", $punchOn);
        $sql     = $sql.sprintf("AND l.processStatus = 1 ");
        $sql     = $sql.sprintf("AND l.isActive = 1 ");
        $sql     = $sql.sprintf("ORDER BY l.punchOn DESC, l.logID DESC ");
        $sql     = $sql.sprintf("LIMIT 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Ultimas marcas para la pantalla de monitoreo.
     * @param int    $companyID
     * @param int    $deviceID 0 = todos los dispositivos
     * @param string $dateFrom 'Y-m-d' (vacio = sin limite inferior)
     * @param string $dateTo   'Y-m-d' (vacio = sin limite superior, incluye el dia completo)
     * @param int    $limit
     * @return array con employeeName, employeNumber, transactionNumber, transactionID, deviceName
     */
    function get_rowByLast($companyID, $deviceID, $dateFrom, $dateTo, $limit)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT ");
        $sql = $sql.sprintf("l.*, ");
        $sql = $sql.sprintf("e.employeNumber, ");
        $sql = $sql.sprintf("TRIM(CONCAT(IFNULL(n.firstName, ''), ' ', IFNULL(n.lastName, ''))) AS employeeName, ");
        $sql = $sql.sprintf("tm.transactionNumber, ");
        $sql = $sql.sprintf("tm.transactionID, ");
        $sql = $sql.sprintf("IFNULL(d.name, l.serialNumber) AS deviceName ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_log l ");
        $sql = $sql.sprintf("LEFT JOIN tb_employee e ON ");
        $sql = $sql.sprintf("e.companyID = l.companyID ");
        $sql = $sql.sprintf("AND e.employeeID = l.employeeID ");
        $sql = $sql.sprintf("LEFT JOIN tb_naturales n ON ");
        $sql = $sql.sprintf("n.entityID = e.entityID ");
        $sql = $sql.sprintf("LEFT JOIN tb_transaction_master tm ON ");
        $sql = $sql.sprintf("tm.companyID = l.companyID ");
        $sql = $sql.sprintf("AND tm.transactionMasterID = l.transactionMasterID ");
        $sql = $sql.sprintf("LEFT JOIN tb_rrhh_iaclock_device d ON ");
        $sql = $sql.sprintf("d.companyID = l.companyID ");
        $sql = $sql.sprintf("AND d.deviceID = l.deviceID ");
        $sql = $sql.sprintf("WHERE l.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND l.isActive = 1 ");
        if ((int)$deviceID > 0)
        {
            $sql = $sql.sprintf("AND l.deviceID = %d ", $deviceID);
        }
        if (trim((string)$dateFrom) != "")
        {
            $sql = $sql.sprintf("AND l.punchOn >= %s ", $db->escape(trim((string)$dateFrom)." 00:00:00"));
        }
        if (trim((string)$dateTo) != "")
        {
            $sql = $sql.sprintf("AND l.punchOn <= %s ", $db->escape(trim((string)$dateTo)." 23:59:59"));
        }
        $sql = $sql.sprintf("ORDER BY l.punchOn DESC, l.logID DESC ");
        $sql = $sql.sprintf("LIMIT %d", max(1, (int)$limit));
        return $db->query($sql)->getResult();
    }
}
