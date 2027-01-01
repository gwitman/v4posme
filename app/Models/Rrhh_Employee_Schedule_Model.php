<?php
//posme:2027-01-01
namespace App\Models;
use CodeIgniter\Model;

/**
 * Historial (vigencias) del horario de un colaborador: origen, tolerancia y horario propio desde una fecha.
 * Tabla: tb_rrhh_employee_schedule. Clave unica: (companyID, entityID, validFrom); borrado logico (isActive = 0).
 * validFrom = 2000-01-01 es la version base ("desde el inicio"). Los tramos de cada version estan en
 * tb_rrhh_schedule_block con employeeScheduleID. Sin filas para un colaborador rige tb_employee.
 * No abre transacciones: las abre y cierra el controlador.
 */
class Rrhh_Employee_Schedule_Model extends Model
{
    /**
     * Columnas que se pueden guardar desde save_app_posme.
     * @var array
     */
    private $columns = array(
        "companyID", "entityID", "validFrom",
        "scheduleSource", "scheduleStartTime", "scheduleEndTime",
        "scheduleToleranceMinutes", "scheduleLunchMinutes", "scheduleWorkDays",
        "createdOn", "createdBy", "createdIn", "createdAt", "modifiedOn", "modifiedBy"
    );

    /**
     * Columnas que no se tocan cuando el registro ya existe (llave y auditoria de alta).
     * @var array
     */
    private $columnsNoUpdate = array(
        "companyID", "entityID", "validFrom",
        "createdOn", "createdBy", "createdIn", "createdAt"
    );

    function __construct()
    {
        parent::__construct();
    }

    /**
     * Indica si la base de datos ya tiene las tablas de vigencias.
     * @return bool
     */
    function isAvailable()
    {
        $db = db_connect();
        return $db->tableExists("tb_rrhh_employee_schedule") && $db->tableExists("tb_rrhh_employee_value");
    }

    /**
     * Version activa por su llave.
     * @param int $companyID
     * @param int $employeeScheduleID
     * @return object|null
     */
    function get_rowByPK($companyID, $employeeScheduleID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT s.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_employee_schedule s ");
        $sql = $sql.sprintf("WHERE s.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND s.employeeScheduleID = %d ", $employeeScheduleID);
        $sql = $sql.sprintf("AND s.isActive = 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Versiones activas de varios colaboradores, en una sola consulta.
     * @param int   $companyID
     * @param array $entityIDs lista de entityID
     * @return array lista de objetos ordenados por entityID y validFrom
     */
    function get_rowByEntities($companyID, array $entityIDs)
    {
        $idList = array_values(array_unique(array_filter(array_map("intval", $entityIDs))));
        if (count($idList) == 0)
        {
            return array();
        }

        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT s.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_employee_schedule s ");
        $sql = $sql.sprintf("WHERE s.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND s.entityID IN (%s) ", implode(",", $idList));
        $sql = $sql.sprintf("AND s.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY s.entityID ASC, s.validFrom ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Inserta o actualiza la version de (companyID, entityID, validFrom). Si existe (activa o inactiva)
     * actualiza sus valores y la reactiva; no cambia la llave ni la auditoria de alta.
     * @param array $data columnas de tb_rrhh_employee_schedule
     * @return int employeeScheduleID (nuevo o existente)
     */
    function save_app_posme(array $data)
    {
        $db         = db_connect();
        $insertCols = array();
        $insertVals = array();
        $updateSets = array();
        foreach ($this->columns as $column)
        {
            if (!array_key_exists($column, $data))
            {
                continue;
            }
            $insertCols[] = $column;
            $insertVals[] = $db->escape($data[$column]);
            if (!in_array($column, $this->columnsNoUpdate))
            {
                $updateSets[] = $column." = VALUES(".$column.")";
            }
        }
        $insertCols[] = "isActive";
        $insertVals[] = "1";
        $updateSets[] = "isActive = 1";
        // LAST_INSERT_ID(id) hace que insertID() devuelva el ID existente cuando se actualiza.
        $updateSets[] = "employeeScheduleID = LAST_INSERT_ID(employeeScheduleID)";

        $sql = "";
        $sql = $sql."INSERT INTO tb_rrhh_employee_schedule ";
        $sql = $sql."(".implode(", ", $insertCols).") ";
        $sql = $sql."VALUES (".implode(", ", $insertVals).") ";
        $sql = $sql."ON DUPLICATE KEY UPDATE ".implode(", ", $updateSets);
        $db->query($sql);
        return (int)$db->insertID();
    }

    /**
     * Borrado logico de una version y de sus tramos.
     * @param int $companyID
     * @param int $employeeScheduleID
     * @param int $userID usuario que elimina (modifiedBy)
     * @return int filas afectadas
     */
    function delete_app_posme($companyID, $employeeScheduleID, $userID)
    {
        $db                 = db_connect();
        $builder            = $db->table("tb_rrhh_employee_schedule");
        $data["isActive"]   = 0;
        $data["modifiedOn"] = date("Y-m-d H:i:s");
        $data["modifiedBy"] = (int)$userID;
        $builder->where("companyID", (int)$companyID);
        $builder->where("employeeScheduleID", (int)$employeeScheduleID);
        $builder->where("isActive", 1);
        $builder->update($data);
        $affected           = (int)$db->affectedRows();

        $blockModel         = new Rrhh_Schedule_Block_Model();
        $blockModel->deleteByEmployeeSchedule($companyID, $employeeScheduleID, $userID);
        return $affected;
    }
}
