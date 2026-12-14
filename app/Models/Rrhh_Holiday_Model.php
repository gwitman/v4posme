<?php
//posme:2026-12-14
namespace App\Models;
use CodeIgniter\Model;

/**
 * Feriados por compania (configuracion de horarios RRHH).
 * Tabla: tb_rrhh_holiday. stateID = 0 es feriado NACIONAL (aplica a todos); stateID <> 0 es un
 * feriado local del DEPARTAMENTO DEL PAIS (catalogo tb_employee.stateID), no del departamento de la empresa.
 * Clave unica: (companyID, stateID, holidayDate); el borrado es logico (isActive = 0).
 */
class Rrhh_Holiday_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Obtiene un feriado activo por su llave.
     * @param int $companyID
     * @param int $holidayID
     * @return object|null
     */
    function get_rowByPK($companyID, $holidayID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT h.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_holiday h ");
        $sql = $sql.sprintf("WHERE h.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND h.holidayID = %d ", $holidayID);
        $sql = $sql.sprintf("AND h.isActive = 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Feriados activos de un año, ordenados por fecha, con el nombre del departamento del pais
     * ('NACIONAL' si stateID = 0).
     * @param int $companyID
     * @param int $holidayYear
     * @return array lista de objetos (h.* + stateName)
     */
    function get_rowByYear($companyID, $holidayYear)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT ");
        $sql = $sql.sprintf("h.*, ");
        $sql = $sql.sprintf("IF(h.stateID = 0, 'NACIONAL', IFNULL(ci.name, 'N/D')) AS stateName ");
        $sql = $sql.sprintf("FROM tb_rrhh_holiday h ");
        $sql = $sql.sprintf("LEFT JOIN tb_catalog_item ci ON ");
        $sql = $sql.sprintf("ci.catalogItemID = h.stateID ");
        $sql = $sql.sprintf("WHERE h.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND h.holidayYear = %d ", $holidayYear);
        $sql = $sql.sprintf("AND h.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY h.holidayDate ASC, h.stateID ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Feriados activos en un rango de fechas que aplican a un departamento del pais:
     * los nacionales (0) y los locales del stateID indicado.
     * Puede devolver la misma fecha dos veces (nacional y local); el llamador deduplica
     * (el orden stateID DESC deja primero el local).
     * @param int    $companyID
     * @param int    $stateID  departamento del pais del colaborador (0 = solo nacionales)
     * @param string $startOn 'Y-m-d' (inclusive)
     * @param string $endOn   'Y-m-d' (inclusive)
     * @return array lista de objetos ordenados por fecha
     */
    function get_rowByRange($companyID, $stateID, $startOn, $endOn)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT h.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_holiday h ");
        $sql = $sql.sprintf("WHERE h.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND h.stateID IN (0, %d) ", $stateID);
        $sql = $sql.sprintf("AND h.holidayDate >= %s ", $db->escape(trim((string)$startOn)));
        $sql = $sql.sprintf("AND h.holidayDate <= %s ", $db->escape(trim((string)$endOn)));
        $sql = $sql.sprintf("AND h.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY h.holidayDate ASC, h.stateID DESC");
        return $db->query($sql)->getResult();
    }

    /**
     * Feriado activo de una fecha para un departamento del pais exacto (0 = nacional).
     * Sirve para validar duplicados antes de guardar.
     * @param int    $companyID
     * @param string $holidayDate 'Y-m-d'
     * @param int    $stateID
     * @return object|null
     */
    function get_rowByDateState($companyID, $holidayDate, $stateID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT h.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_holiday h ");
        $sql = $sql.sprintf("WHERE h.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND h.stateID = %d ", $stateID);
        $sql = $sql.sprintf("AND h.holidayDate = %s ", $db->escape(trim((string)$holidayDate)));
        $sql = $sql.sprintf("AND h.isActive = 1 ");
        $sql = $sql.sprintf("LIMIT 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Inserta o reactiva el feriado de (companyID, stateID, holidayDate).
     * holidayYear se calcula con YEAR(holidayDate). Si ya existe (activo o inactivo)
     * actualiza name, isFixedDate, isPaid y lo reactiva; no cambia la auditoria de alta.
     * @param array $data companyID, stateID, holidayDate ('Y-m-d') y name obligatorios;
     *                    opcionales isFixedDate, isPaid, createdOn, createdBy, createdIn, createdAt
     * @return int holidayID (nuevo o existente)
     */
    function save_app_posme(array $data)
    {
        $db          = db_connect();
        $holidayDate = $db->escape(trim((string)$data["holidayDate"]));
        $isFixedDate = array_key_exists("isFixedDate", $data) ? (int)$data["isFixedDate"] : 1;
        $isPaid      = array_key_exists("isPaid", $data) ? (int)$data["isPaid"] : 1;
        $createdOn   = array_key_exists("createdOn", $data) ? $data["createdOn"] : date("Y-m-d H:i:s");
        $createdBy   = array_key_exists("createdBy", $data) ? $data["createdBy"] : null;
        $createdIn   = array_key_exists("createdIn", $data) ? $data["createdIn"] : null;
        $createdAt   = array_key_exists("createdAt", $data) ? $data["createdAt"] : null;

        $sql = "";
        $sql = $sql.sprintf("INSERT INTO tb_rrhh_holiday ");
        $sql = $sql.sprintf("(companyID, stateID, holidayDate, holidayYear, name, isFixedDate, isPaid, ");
        $sql = $sql.sprintf("createdOn, createdBy, createdIn, createdAt, isActive) ");
        $sql = $sql.sprintf("VALUES (");
        $sql = $sql.sprintf("%d, ", $data["companyID"]);
        $sql = $sql.sprintf("%d, ", $data["stateID"]);
        $sql = $sql.sprintf("%s, ", $holidayDate);
        $sql = $sql.sprintf("YEAR(%s), ", $holidayDate);
        $sql = $sql.sprintf("%s, ", $db->escape((string)$data["name"]));
        $sql = $sql.sprintf("%d, ", $isFixedDate);
        $sql = $sql.sprintf("%d, ", $isPaid);
        $sql = $sql.sprintf("%s, ", $db->escape($createdOn));
        $sql = $sql.sprintf("%s, ", $db->escape($createdBy));
        $sql = $sql.sprintf("%s, ", $db->escape($createdIn));
        $sql = $sql.sprintf("%s, ", $db->escape($createdAt));
        $sql = $sql.sprintf("1) ");
        $sql = $sql.sprintf("ON DUPLICATE KEY UPDATE ");
        $sql = $sql.sprintf("holidayYear = VALUES(holidayYear), ");
        $sql = $sql.sprintf("name = VALUES(name), ");
        $sql = $sql.sprintf("isFixedDate = VALUES(isFixedDate), ");
        $sql = $sql.sprintf("isPaid = VALUES(isPaid), ");
        $sql = $sql.sprintf("isActive = 1, ");
        // LAST_INSERT_ID(id) hace que insertID() devuelva el ID existente cuando se actualiza.
        $sql = $sql.sprintf("holidayID = LAST_INSERT_ID(holidayID)");
        $db->query($sql);
        return (int)$db->insertID();
    }

    /**
     * Actualiza un feriado. Si cambia holidayDate, recalcula holidayYear.
     * Ojo: si la nueva fecha/departamento del pais coincide con otro registro (aunque este inactivo)
     * la clave unica lo rechaza; el controlador valida antes los duplicados activos.
     * @param int   $companyID
     * @param int   $holidayID
     * @param array $data columnas de tb_rrhh_holiday (stateID, holidayDate, name, isFixedDate, isPaid...)
     * @return int filas afectadas
     */
    function update_app_posme($companyID, $holidayID, array $data)
    {
        unset($data["companyID"], $data["holidayID"]);
        if (array_key_exists("holidayDate", $data))
        {
            $data["holidayDate"] = trim((string)$data["holidayDate"]);
            $data["holidayYear"] = (int)substr($data["holidayDate"], 0, 4);
        }
        if (count($data) == 0)
        {
            return 0;
        }

        $db      = db_connect();
        $builder = $db->table("tb_rrhh_holiday");
        $builder->where("companyID", $companyID);
        $builder->where("holidayID", $holidayID);
        $builder->update($data);
        return (int)$db->affectedRows();
    }

    /**
     * Borrado logico del feriado (isActive = 0).
     * @param int $companyID
     * @param int $holidayID
     * @return int filas afectadas
     */
    function delete_app_posme($companyID, $holidayID)
    {
        $db               = db_connect();
        $builder          = $db->table("tb_rrhh_holiday");
        $data["isActive"] = 0;
        $builder->where("companyID", $companyID);
        $builder->where("holidayID", $holidayID);
        $builder->where("isActive", 1);
        $builder->update($data);
        return (int)$db->affectedRows();
    }

    /**
     * Cantidad de feriados activos de un año.
     * @param int $companyID
     * @param int $holidayYear
     * @return int
     */
    function countByYear($companyID, $holidayYear)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT COUNT(*) AS total ");
        $sql = $sql.sprintf("FROM tb_rrhh_holiday h ");
        $sql = $sql.sprintf("WHERE h.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND h.holidayYear = %d ", $holidayYear);
        $sql = $sql.sprintf("AND h.isActive = 1");
        $row = $db->query($sql)->getRow();
        return $row ? (int)$row->total : 0;
    }

    /**
     * Copia los feriados activos de un año a otro, al mismo mes y dia del año destino.
     * - El 29 de febrero hacia un año no bisiesto no se copia: va a 'omitted'.
     * - Los feriados de fecha movil (isFixedDate = 0) se copian igual y se cuentan en 'movable'
     *   (el usuario debe revisar su fecha en el año destino).
     * - Sin overwrite: omite (skipped) los que ya existen activos con la misma fecha y departamento del pais.
     * - Con overwrite: primero da de baja (isActive = 0) todos los feriados activos del año destino.
     * No abre transaccion: la abre y la cierra el controlador (transStart/transComplete).
     * @param int  $companyID
     * @param int  $fromYear
     * @param int  $toYear
     * @param int  $userID    usuario que replica (createdBy)
     * @param bool $overwrite
     * @return array ['copied' => int, 'skipped' => int, 'omitted' => [['date', 'name', 'reason']], 'movable' => int]
     */
    function replicateYear($companyID, $fromYear, $toYear, $userID, $overwrite)
    {
        $result = array("copied" => 0, "skipped" => 0, "omitted" => array(), "movable" => 0);
        $toYear = (int)$toYear;
        if ((int)$fromYear == $toYear)
        {
            return $result;
        }

        $sourceRows = $this->get_rowByYear($companyID, $fromYear);

        if ($overwrite)
        {
            $db               = db_connect();
            $builder          = $db->table("tb_rrhh_holiday");
            $data["isActive"] = 0;
            $builder->where("companyID", $companyID);
            $builder->where("holidayYear", $toYear);
            $builder->where("isActive", 1);
            $builder->update($data);
        }

        $isLeapTarget = checkdate(2, 29, $toYear);
        $now          = date("Y-m-d H:i:s");
        foreach ($sourceRows as $row)
        {
            $monthDay = substr((string)$row->holidayDate, 5, 5);
            if ($monthDay == "02-29" && !$isLeapTarget)
            {
                $result["omitted"][] = array(
                    "date"   => $row->holidayDate,
                    "name"   => $row->name,
                    "reason" => "El 29 de febrero no existe en ".$toYear
                );
                continue;
            }

            $newDate = sprintf("%04d-%s", $toYear, $monthDay);
            $stateID = (int)$row->stateID;
            if (!$overwrite && $this->get_rowByDateState($companyID, $newDate, $stateID))
            {
                $result["skipped"]++;
                continue;
            }

            $this->save_app_posme(array(
                "companyID"   => (int)$companyID,
                "stateID"     => $stateID,
                "holidayDate" => $newDate,
                "name"        => $row->name,
                "isFixedDate" => (int)$row->isFixedDate,
                "isPaid"      => (int)$row->isPaid,
                "createdOn"   => $now,
                "createdBy"   => (int)$userID,
                "createdIn"   => $row->createdIn,
                "createdAt"   => $row->createdAt
            ));
            $result["copied"]++;
            if ((int)$row->isFixedDate == 0)
            {
                $result["movable"]++;
            }
        }
        return $result;
    }
}
