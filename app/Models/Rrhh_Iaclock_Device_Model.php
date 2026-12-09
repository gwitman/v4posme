<?php
//posme:2026-12-08
namespace App\Models;
use CodeIgniter\Model;

/**
 * Relojes biometricos ZKTeco (protocolo ADMS / PUSH) registrados por compania.
 * Tabla: tb_rrhh_iaclock_device.
 */
class Rrhh_Iaclock_Device_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Obtiene un dispositivo activo por su llave.
     * @param int $companyID
     * @param int $deviceID
     * @return object|null
     */
    function get_rowByPK($companyID, $deviceID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT d.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_device d ");
        $sql = $sql.sprintf("WHERE d.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND d.deviceID = %d ", $deviceID);
        $sql = $sql.sprintf("AND d.isActive = 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Obtiene un dispositivo activo por numero de serie (autorizado o no).
     * @param int    $companyID
     * @param string $serialNumber SN que envia el reloj
     * @return object|null
     */
    function get_rowBySerial($companyID, $serialNumber)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT d.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_device d ");
        $sql = $sql.sprintf("WHERE d.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND d.serialNumber = %s ", $db->escape((string)$serialNumber));
        $sql = $sql.sprintf("AND d.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY d.deviceID DESC ");
        $sql = $sql.sprintf("LIMIT 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Lista los dispositivos activos de la compania con nombre de sucursal
     * y conteos (comandos pendientes, plantillas por version, marcas pendientes).
     * @param int $companyID
     * @return array
     */
    function get_rowByCompany($companyID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT ");
        $sql = $sql.sprintf("d.*, ");
        $sql = $sql.sprintf("IFNULL(b.name, 'N/D') AS branchName, ");
        $sql = $sql.sprintf("( ");
        $sql = $sql.sprintf("SELECT COUNT(*) ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_command c ");
        $sql = $sql.sprintf("WHERE c.companyID = d.companyID ");
        $sql = $sql.sprintf("AND c.deviceID = d.deviceID ");
        $sql = $sql.sprintf("AND c.status = 0 ");
        $sql = $sql.sprintf("AND c.isActive = 1 ");
        $sql = $sql.sprintf(") AS pendingCommands, ");
        $sql = $sql.sprintf("( ");
        $sql = $sql.sprintf("SELECT COUNT(*) ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_command c ");
        $sql = $sql.sprintf("WHERE c.companyID = d.companyID ");
        $sql = $sql.sprintf("AND c.deviceID = d.deviceID ");
        $sql = $sql.sprintf("AND c.status = 3 ");
        $sql = $sql.sprintf("AND c.isActive = 1 ");
        $sql = $sql.sprintf(") AS errorCommands, ");
        $sql = $sql.sprintf("( ");
        $sql = $sql.sprintf("SELECT COUNT(*) ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_log l ");
        $sql = $sql.sprintf("WHERE l.companyID = d.companyID ");
        $sql = $sql.sprintf("AND l.deviceID = d.deviceID ");
        $sql = $sql.sprintf("AND l.isActive = 1 ");
        $sql = $sql.sprintf(") AS totalLogs, ");
        $sql = $sql.sprintf("( ");
        $sql = $sql.sprintf("SELECT MAX(l.punchOn) ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_log l ");
        $sql = $sql.sprintf("WHERE l.companyID = d.companyID ");
        $sql = $sql.sprintf("AND l.deviceID = d.deviceID ");
        $sql = $sql.sprintf("AND l.isActive = 1 ");
        $sql = $sql.sprintf(") AS lastPunchOn ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_device d ");
        $sql = $sql.sprintf("LEFT JOIN tb_branch b ON ");
        $sql = $sql.sprintf("b.companyID = d.companyID ");
        $sql = $sql.sprintf("AND b.branchID = d.branchID ");
        $sql = $sql.sprintf("WHERE d.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND d.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY d.isAuthorized DESC, d.name ASC, d.deviceID ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Lista los dispositivos activos y autorizados (destino de replicacion de comandos).
     * @param int $companyID
     * @return array
     */
    function get_rowByCompanyAuthorized($companyID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT d.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_device d ");
        $sql = $sql.sprintf("WHERE d.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND d.isAuthorized = 1 ");
        $sql = $sql.sprintf("AND d.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY d.deviceID ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Registra un dispositivo.
     * @param array $data columnas de tb_rrhh_iaclock_device
     * @return int deviceID generado
     */
    function insert_app_posme($data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_device");
        $builder->insert($data);
        return $db->insertID();
    }

    /**
     * Actualiza un dispositivo.
     * @param int   $companyID
     * @param int   $deviceID
     * @param array $data
     * @return bool
     */
    function update_app_posme($companyID, $deviceID, $data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_device");
        $builder->where("companyID", $companyID);
        $builder->where("deviceID", $deviceID);
        return $builder->update($data);
    }

    /**
     * Borrado logico del dispositivo (isActive = 0).
     * @param int $companyID
     * @param int $deviceID
     * @return bool
     */
    function delete_app_posme($companyID, $deviceID)
    {
        $db               = db_connect();
        $builder          = $db->table("tb_rrhh_iaclock_device");
        $data["isActive"] = 0;
        $builder->where("companyID", $companyID);
        $builder->where("deviceID", $deviceID);
        return $builder->update($data);
    }

    /**
     * Actualiza datos de actividad (lastActivityOn, ipAddress, stamps, conteos...)
     * del dispositivo activo con ese numero de serie.
     * @param int    $companyID
     * @param string $serialNumber
     * @param array  $data
     * @return bool
     */
    function updateActivity($companyID, $serialNumber, $data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_device");
        $builder->where("companyID", $companyID);
        $builder->where("serialNumber", (string)$serialNumber);
        $builder->where("isActive", 1);
        return $builder->update($data);
    }
}
