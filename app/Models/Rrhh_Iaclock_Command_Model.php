<?php
//posme:2026-12-08
namespace App\Models;
use CodeIgniter\Model;

/**
 * Cola de comandos para los relojes ZKTeco (se entregan en /iclock/getrequest
 * y el reloj responde en /iclock/devicecmd).
 * Tabla: tb_rrhh_iaclock_command.
 * status: 0 pendiente, 1 enviado, 2 ejecutado OK, 3 error.
 */
class Rrhh_Iaclock_Command_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Encola un comando.
     * @param array $data columnas de tb_rrhh_iaclock_command
     * @return int commandID generado
     */
    function insert_app_posme($data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_command");
        $builder->insert($data);
        return $db->insertID();
    }

    /**
     * Obtiene un comando activo por su llave.
     * @param int $companyID
     * @param int $commandID
     * @return object|null
     */
    function get_rowByPK($companyID, $commandID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT c.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_command c ");
        $sql = $sql.sprintf("WHERE c.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND c.commandID = %d ", $commandID);
        $sql = $sql.sprintf("AND c.isActive = 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Comandos pendientes (status 0) de un reloj, en orden de creacion.
     * @param int    $companyID
     * @param string $serialNumber
     * @param int    $limit
     * @return array
     */
    function get_rowByPendingBySerial($companyID, $serialNumber, $limit)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT c.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_command c ");
        $sql = $sql.sprintf("WHERE c.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND c.serialNumber = %s ", $db->escape((string)$serialNumber));
        $sql = $sql.sprintf("AND c.status = 0 ");
        $sql = $sql.sprintf("AND c.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY c.commandID ASC ");
        $sql = $sql.sprintf("LIMIT %d", max(1, (int)$limit));
        return $db->query($sql)->getResult();
    }

    /**
     * Marca como enviados (status 1, sentOn = ahora) los comandos indicados.
     * @param int   $companyID
     * @param array $commandIDs lista de commandID
     * @return bool
     */
    function markSent($companyID, $commandIDs)
    {
        $ids = array();
        foreach ((array)$commandIDs as $id)
        {
            if ((int)$id > 0)
            {
                $ids[] = (int)$id;
            }
        }
        if (count($ids) == 0)
        {
            return true;
        }

        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_command");
        $data    = array(
            "status" => 1,
            "sentOn" => date("Y-m-d H:i:s")
        );
        $builder->where("companyID", $companyID);
        $builder->whereIn("commandID", $ids);
        return $builder->update($data);
    }

    /**
     * Registra la respuesta del reloj a un comando (Return=n).
     * Return >= 0 es exito (status 2); negativo es error (status 3).
     * Se filtra por serialNumber para no tocar comandos de otro reloj.
     * @param int    $companyID
     * @param int    $commandID
     * @param string $serialNumber
     * @param int    $returnCode
     * @param string $message
     * @return int filas afectadas
     */
    function markResult($companyID, $commandID, $serialNumber, $returnCode, $message)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_command");
        $data    = array(
            "status"        => ((int)$returnCode >= 0 ? 2 : 3),
            "returnCode"    => (int)$returnCode,
            "returnMessage" => mb_substr((string)$message, 0, 1000),
            "resultOn"      => date("Y-m-d H:i:s")
        );
        $builder->where("companyID", $companyID);
        $builder->where("commandID", $commandID);
        $builder->where("serialNumber", (string)$serialNumber);
        $builder->where("isActive", 1);
        $builder->update($data);
        return (int)$db->affectedRows();
    }

    /**
     * Lista comandos para monitoreo.
     * @param int        $companyID
     * @param int        $deviceID 0 = todos
     * @param int|string $status   null o '' = todos
     * @param int        $limit
     * @return array con deviceName
     */
    function get_rowByDevice($companyID, $deviceID, $status, $limit)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT ");
        $sql = $sql.sprintf("c.*, ");
        $sql = $sql.sprintf("IFNULL(d.name, c.serialNumber) AS deviceName ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_command c ");
        $sql = $sql.sprintf("LEFT JOIN tb_rrhh_iaclock_device d ON ");
        $sql = $sql.sprintf("d.companyID = c.companyID ");
        $sql = $sql.sprintf("AND d.deviceID = c.deviceID ");
        $sql = $sql.sprintf("WHERE c.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND c.isActive = 1 ");
        if ((int)$deviceID > 0)
        {
            $sql = $sql.sprintf("AND c.deviceID = %d ", $deviceID);
        }
        if ($status !== null && $status !== "")
        {
            $sql = $sql.sprintf("AND c.status = %d ", $status);
        }
        $sql = $sql.sprintf("ORDER BY c.commandID DESC ");
        $sql = $sql.sprintf("LIMIT %d", max(1, (int)$limit));
        return $db->query($sql)->getResult();
    }

    /**
     * Actualiza un comando (reintentar, cancelar con isActive = 0, etc.).
     * @param int   $companyID
     * @param int   $commandID
     * @param array $data
     * @return bool
     */
    function update_app_posme($companyID, $commandID, $data)
    {
        $db      = db_connect();
        $builder = $db->table("tb_rrhh_iaclock_command");
        $builder->where("companyID", $companyID);
        $builder->where("commandID", $commandID);
        return $builder->update($data);
    }
}
