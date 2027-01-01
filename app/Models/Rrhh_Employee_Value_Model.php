<?php
//posme:2027-01-01
namespace App\Models;
use CodeIgniter\Model;

/**
 * Historial (vigencias) de datos del colaborador que intervienen en el calculo de horas.
 * Tabla: tb_rrhh_employee_value. fieldName es la columna de tb_employee: 'departamentID' o 'hourCost'.
 * Clave unica: (companyID, entityID, fieldName, validFrom); borrado logico (isActive = 0).
 * validFrom = 2000-01-01 es el valor base ("desde el inicio"). Sin filas rige el valor de tb_employee.
 * No abre transacciones: las abre y cierra el controlador.
 */
class Rrhh_Employee_Value_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Valores activos de varios colaboradores, en una sola consulta.
     * @param int   $companyID
     * @param array $entityIDs lista de entityID
     * @return array lista de objetos ordenados por entityID, fieldName y validFrom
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
        $sql = $sql.sprintf("SELECT v.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_employee_value v ");
        $sql = $sql.sprintf("WHERE v.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND v.entityID IN (%s) ", implode(",", $idList));
        $sql = $sql.sprintf("AND v.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY v.entityID ASC, v.fieldName ASC, v.validFrom ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Inserta o actualiza el valor de (companyID, entityID, fieldName, validFrom) y lo deja activo.
     * @param int    $companyID
     * @param int    $entityID
     * @param string $fieldName  'departamentID' | 'hourCost'
     * @param string $validFrom  'Y-m-d'
     * @param float  $fieldValue
     * @param int    $userID
     * @return void
     */
    function save_app_posme($companyID, $entityID, $fieldName, $validFrom, $fieldValue, $userID)
    {
        $db  = db_connect();
        $now = $db->escape(date("Y-m-d H:i:s"));
        $sql = "";
        $sql = $sql.sprintf("INSERT INTO tb_rrhh_employee_value ");
        $sql = $sql.sprintf("(companyID, entityID, fieldName, validFrom, fieldValue, createdOn, createdBy, modifiedOn, modifiedBy, isActive) ");
        $sql = $sql.sprintf("VALUES (%d, %d, ", $companyID, $entityID);
        $sql = $sql.$db->escape($fieldName).", ";
        $sql = $sql.$db->escape($validFrom).", ";
        $sql = $sql.number_format((float)$fieldValue, 4, ".", "").", ";
        $sql = $sql.sprintf("%s, %d, %s, %d, 1) ", $now, $userID, $now, $userID);
        $sql = $sql.sprintf("ON DUPLICATE KEY UPDATE ");
        $sql = $sql.sprintf("fieldValue = VALUES(fieldValue), ");
        $sql = $sql.sprintf("modifiedOn = VALUES(modifiedOn), ");
        $sql = $sql.sprintf("modifiedBy = VALUES(modifiedBy), ");
        $sql = $sql.sprintf("isActive = 1");
        $db->query($sql);
    }

    /**
     * Borrado logico de los valores posteriores a una fecha (un cambio con fecha pasada los reemplaza).
     * @param int    $companyID
     * @param int    $entityID
     * @param string $fieldName
     * @param string $date      'Y-m-d' (se conservan los de esa fecha)
     * @param int    $userID
     * @return int filas afectadas
     */
    function deleteAfterDate($companyID, $entityID, $fieldName, $date, $userID)
    {
        $db                 = db_connect();
        $builder            = $db->table("tb_rrhh_employee_value");
        $data["isActive"]   = 0;
        $data["modifiedOn"] = date("Y-m-d H:i:s");
        $data["modifiedBy"] = (int)$userID;
        $builder->where("companyID", (int)$companyID);
        $builder->where("entityID", (int)$entityID);
        $builder->where("fieldName", $fieldName);
        $builder->where("validFrom >", $date);
        $builder->where("isActive", 1);
        $builder->update($data);
        return (int)$db->affectedRows();
    }
}
