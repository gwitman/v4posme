<?php
//posme:2026-12-08
namespace App\Models;
use CodeIgniter\Model;

/**
 * Plantillas biometricas (huella / rostro) por empleado, para replicarlas
 * entre relojes. Tabla: tb_rrhh_iaclock_template.
 * Llave logica: companyID + employeeID + templateType + fingerIndex + majorVersion.
 */
class Rrhh_Iaclock_Template_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Inserta o actualiza la plantilla segun su llave logica.
     * Si ya existe con el mismo templateHash no se modifica (changed = false).
     * Si $data no trae templateHash se calcula con sha1(templateData).
     * @param array $data requiere companyID, employeeID, templateType, fingerIndex,
     *                    majorVersion, templateData
     * @return array ['templateID' => int, 'changed' => bool]
     */
    function upsert_app_posme($data)
    {
        $db = db_connect();

        if (!isset($data["templateHash"]) || $data["templateHash"] == "")
        {
            $data["templateHash"] = sha1((string)(isset($data["templateData"]) ? $data["templateData"] : ""));
        }
        $templateType = isset($data["templateType"]) ? (string)$data["templateType"] : "FP";
        $fingerIndex  = isset($data["fingerIndex"]) ? (int)$data["fingerIndex"] : 0;
        $majorVersion = isset($data["majorVersion"]) ? (string)$data["majorVersion"] : "10";

        $sql = "";
        $sql = $sql.sprintf("SELECT t.templateID, t.templateHash ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_template t ");
        $sql = $sql.sprintf("WHERE t.companyID = %d ", $data["companyID"]);
        $sql = $sql.sprintf("AND t.employeeID = %d ", $data["employeeID"]);
        $sql = $sql.sprintf("AND t.templateType = %s ", $db->escape($templateType));
        $sql = $sql.sprintf("AND t.fingerIndex = %d ", $fingerIndex);
        $sql = $sql.sprintf("AND t.majorVersion = %s ", $db->escape($majorVersion));
        $sql = $sql.sprintf("AND t.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY t.templateID DESC ");
        $sql = $sql.sprintf("LIMIT 1");
        $row = $db->query($sql)->getRow();

        $builder = $db->table("tb_rrhh_iaclock_template");
        if ($row)
        {
            if ((string)$row->templateHash === (string)$data["templateHash"])
            {
                return array("templateID" => (int)$row->templateID, "changed" => false);
            }

            //No se cambian la llave logica ni los datos de creacion.
            unset($data["companyID"], $data["employeeID"], $data["templateType"], $data["fingerIndex"], $data["majorVersion"], $data["createdOn"], $data["createdBy"]);
            $data["modifiedOn"] = date("Y-m-d H:i:s");
            $builder->where("templateID", $row->templateID);
            $builder->update($data);
            return array("templateID" => (int)$row->templateID, "changed" => true);
        }

        $data["templateType"] = $templateType;
        $data["fingerIndex"]  = $fingerIndex;
        $data["majorVersion"] = $majorVersion;
        if (!isset($data["createdOn"]))
        {
            $data["createdOn"] = date("Y-m-d H:i:s");
        }
        if (!isset($data["isActive"]))
        {
            $data["isActive"] = 1;
        }
        $builder->insert($data);
        return array("templateID" => (int)$db->insertID(), "changed" => true);
    }

    /**
     * Plantillas activas de un empleado.
     * @param int $companyID
     * @param int $employeeID
     * @return array
     */
    function get_rowByEmployee($companyID, $employeeID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT t.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_template t ");
        $sql = $sql.sprintf("WHERE t.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND t.employeeID = %d ", $employeeID);
        $sql = $sql.sprintf("AND t.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY t.templateType ASC, t.majorVersion ASC, t.fingerIndex ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Plantillas activas de varios empleados.
     * @param int   $companyID
     * @param array $employeeIDs lista de employeeID
     * @return array
     */
    function get_rowByEmployeeIDs($companyID, $employeeIDs)
    {
        $ids = array();
        foreach ((array)$employeeIDs as $id)
        {
            if ((int)$id > 0)
            {
                $ids[] = (int)$id;
            }
        }
        if (count($ids) == 0)
        {
            return array();
        }

        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT t.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_template t ");
        $sql = $sql.sprintf("WHERE t.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND t.employeeID IN (%s) ", implode(",", $ids));
        $sql = $sql.sprintf("AND t.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY t.employeeID ASC, t.templateType ASC, t.fingerIndex ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Plantillas activas de la compania, opcionalmente de una version de algoritmo.
     * @param int    $companyID
     * @param string $majorVersion vacio = todas las versiones
     * @return array
     */
    function get_rowByCompany($companyID, $majorVersion)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT t.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_template t ");
        $sql = $sql.sprintf("WHERE t.companyID = %d ", $companyID);
        if (trim((string)$majorVersion) != "")
        {
            $sql = $sql.sprintf("AND t.majorVersion = %s ", $db->escape(trim((string)$majorVersion)));
        }
        $sql = $sql.sprintf("AND t.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY t.employeeID ASC, t.templateType ASC, t.fingerIndex ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Cantidad de plantillas activas por empleado.
     * @param int $companyID
     * @return array mapa employeeID => cantidad
     */
    function countByEmployee($companyID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT t.employeeID, COUNT(*) AS quantity ");
        $sql = $sql.sprintf("FROM tb_rrhh_iaclock_template t ");
        $sql = $sql.sprintf("WHERE t.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND t.isActive = 1 ");
        $sql = $sql.sprintf("GROUP BY t.employeeID");
        $rows   = $db->query($sql)->getResult();
        $result = array();
        foreach ($rows as $row)
        {
            $result[(int)$row->employeeID] = (int)$row->quantity;
        }
        return $result;
    }

    /**
     * Borrado logico de una plantilla (isActive = 0).
     * @param int $companyID
     * @param int $templateID
     * @return bool
     */
    function delete_app_posme($companyID, $templateID)
    {
        $db               = db_connect();
        $builder          = $db->table("tb_rrhh_iaclock_template");
        $data["isActive"] = 0;
        $builder->where("companyID", $companyID);
        $builder->where("templateID", $templateID);
        return $builder->update($data);
    }
}
