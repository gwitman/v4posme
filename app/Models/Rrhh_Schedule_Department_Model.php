<?php
//posme:2026-12-14
namespace App\Models;
use CodeIgniter\Model;

/**
 * Horario laboral por departamento y año (configuracion de horarios RRHH).
 * Tabla: tb_rrhh_schedule_department. departamentID = 0 es el horario GENERAL de la empresa.
 * Clave unica: (companyID, departamentID, scheduleYear, validFrom); el borrado es logico (isActive = 0).
 * Puede haber varias vigencias por departamento y año: cada dia rige la de mayor validFrom <= fecha.
 * validFrom = 2000-01-01 (BASE_DATE) es la version base y rige desde el 1 de enero de scheduleYear.
 * isVoid = 1: desde validFrom el departamento deja de tener horario propio y usa el GENERAL.
 */
class Rrhh_Schedule_Department_Model extends Model
{
    const BASE_DATE = "2000-01-01";

    /**
     * Columnas que se pueden guardar desde save_app_posme.
     * @var array
     */
    private $columns = array(
        "companyID", "departamentID", "scheduleYear", "validFrom", "isVoid",
        "startTime", "endTime", "toleranceInMinutes", "toleranceOutMinutes", "lunchMinutes",
        "weeklyHours", "hoursMon", "hoursTue", "hoursWed", "hoursThu", "hoursFri", "hoursSat", "hoursSun",
        "maxExtraHoursWeek", "extraHourCost", "extraHourFactor", "note",
        "createdOn", "createdBy", "createdIn", "createdAt", "modifiedOn", "modifiedBy"
    );

    /**
     * Columnas que no se tocan cuando el registro ya existe (llave y auditoria de alta).
     * @var array
     */
    private $columnsNoUpdate = array(
        "companyID", "departamentID", "scheduleYear", "validFrom",
        "createdOn", "createdBy", "createdIn", "createdAt"
    );

    function __construct()
    {
        parent::__construct();
    }

    /**
     * Fecha desde la que rige una fila: validFrom, o el 1 de enero de scheduleYear si es la version base
     * (tambien si la base de datos aun no tiene la columna validFrom).
     * @param object $row
     * @return string 'Y-m-d'
     */
    static function dateFrom($row)
    {
        $enero = sprintf("%04d-01-01", (int)$row->scheduleYear);
        $fecha = isset($row->validFrom) ? substr((string)$row->validFrom, 0, 10) : self::BASE_DATE;
        return $fecha > $enero ? $fecha : $enero;
    }

    /**
     * Vigencia que rige en una fecha por departamento (incluye las filas isVoid). Sin consultas.
     * @param array  $rows filas de tb_rrhh_schedule_department
     * @param string $date 'Y-m-d'; solo cuentan las filas de ese año
     * @return array departamentID => fila
     */
    static function pickByDate(array $rows, $date)
    {
        $result = array();
        foreach ($rows as $row)
        {
            $departamentID = (int)$row->departamentID;
            if ((int)$row->scheduleYear !== (int)substr($date, 0, 4) || self::dateFrom($row) > $date)
            {
                continue;
            }
            if (!isset($result[$departamentID]) || self::dateFrom($row) >= self::dateFrom($result[$departamentID]))
            {
                $result[$departamentID] = $row;
            }
        }
        return $result;
    }

    /**
     * Obtiene un horario activo por su llave.
     * @param int $companyID
     * @param int $scheduleDepartmentID
     * @return object|null
     */
    function get_rowByPK($companyID, $scheduleDepartmentID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT s.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_department s ");
        $sql = $sql.sprintf("WHERE s.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND s.scheduleDepartmentID = %d ", $scheduleDepartmentID);
        $sql = $sql.sprintf("AND s.isActive = 1");
        return $db->query($sql)->getRow();
    }

    /**
     * Horarios activos de un año (todas las vigencias) con el nombre del departamento ('GENERAL' si departamentID = 0).
     * @param int $companyID
     * @param int $scheduleYear
     * @return array lista de objetos (s.* + departamentName)
     */
    function get_rowByYear($companyID, $scheduleYear)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT ");
        $sql = $sql.sprintf("s.*, ");
        $sql = $sql.sprintf("IF(s.departamentID = 0, 'GENERAL', IFNULL(ci.name, 'N/D')) AS departamentName ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_department s ");
        $sql = $sql.sprintf("LEFT JOIN tb_catalog_item ci ON ");
        $sql = $sql.sprintf("ci.catalogItemID = s.departamentID ");
        $sql = $sql.sprintf("WHERE s.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND s.scheduleYear = %d ", $scheduleYear);
        $sql = $sql.sprintf("AND s.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY s.departamentID = 0 DESC, departamentName ASC, s.departamentID ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Horarios activos del departamento indicado y del GENERAL (0) para los años pedidos.
     * Lo usa el calculo de horas para resolver el horario por fecha.
     * @param int   $companyID
     * @param int   $departamentID
     * @param array $years lista de años (int)
     * @return array lista de objetos ordenados por año y departamentID
     */
    function get_rowByDepartmentAndYears($companyID, $departamentID, array $years)
    {
        $yearList = array();
        foreach ($years as $year)
        {
            $yearList[] = (int)$year;
        }
        $yearList = array_values(array_unique($yearList));
        if (count($yearList) == 0)
        {
            return array();
        }

        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT s.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_department s ");
        $sql = $sql.sprintf("WHERE s.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND s.departamentID IN (0, %d) ", $departamentID);
        $sql = $sql.sprintf("AND s.scheduleYear IN (%s) ", implode(",", $yearList));
        $sql = $sql.sprintf("AND s.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY s.scheduleYear ASC, s.departamentID ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Años distintos que tienen horarios o feriados activos, de menor a mayor.
     * @param int $companyID
     * @return array lista de int
     */
    function get_yearList($companyID)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT t.yearValue ");
        $sql = $sql.sprintf("FROM ( ");
        $sql = $sql.sprintf("SELECT s.scheduleYear AS yearValue ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_department s ");
        $sql = $sql.sprintf("WHERE s.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND s.isActive = 1 ");
        $sql = $sql.sprintf("UNION ");
        $sql = $sql.sprintf("SELECT h.holidayYear AS yearValue ");
        $sql = $sql.sprintf("FROM tb_rrhh_holiday h ");
        $sql = $sql.sprintf("WHERE h.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND h.isActive = 1 ");
        $sql = $sql.sprintf(") t ");
        $sql = $sql.sprintf("ORDER BY t.yearValue ASC");

        $result = array();
        $rows   = $db->query($sql)->getResult();
        foreach ($rows as $row)
        {
            $result[] = (int)$row->yearValue;
        }
        return $result;
    }

    /**
     * Inserta o actualiza el horario de (companyID, departamentID, scheduleYear, validFrom).
     * validFrom igual al 1 de enero de scheduleYear se guarda como version base (BASE_DATE).
     * Si ya existe (activo o inactivo) actualiza sus valores y lo reactiva (isActive = 1);
     * no cambia la llave ni la auditoria de alta (created*).
     * @param array $data columnas de tb_rrhh_schedule_department; companyID, departamentID y scheduleYear obligatorios
     * @return int scheduleDepartmentID (nuevo o existente)
     */
    function save_app_posme(array $data)
    {
        $db         = db_connect();
        $insertCols = array();
        $insertVals = array();
        $updateSets = array();

        if (isset($data["validFrom"]) && $data["validFrom"] <= sprintf("%04d-01-01", (int)$data["scheduleYear"]))
        {
            $data["validFrom"] = self::BASE_DATE;
        }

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
        $updateSets[] = "scheduleDepartmentID = LAST_INSERT_ID(scheduleDepartmentID)";

        $sql = "";
        $sql = $sql.sprintf("INSERT INTO tb_rrhh_schedule_department ");
        $sql = $sql.sprintf("(%s) ", implode(", ", $insertCols));
        $sql = $sql.sprintf("VALUES (%s) ", implode(", ", $insertVals));
        $sql = $sql.sprintf("ON DUPLICATE KEY UPDATE %s", implode(", ", $updateSets));
        $db->query($sql);
        return (int)$db->insertID();
    }

    /**
     * Borrado logico del horario (isActive = 0) y de sus tramos por dia (tb_rrhh_schedule_block).
     * @param int $companyID
     * @param int $scheduleDepartmentID
     * @param int $userID usuario que elimina (modifiedBy de los tramos); 0 si no se conoce
     * @return int filas afectadas del horario
     */
    function delete_app_posme($companyID, $scheduleDepartmentID, $userID = 0)
    {
        $db               = db_connect();
        $builder          = $db->table("tb_rrhh_schedule_department");
        $data["isActive"] = 0;
        $builder->where("companyID", $companyID);
        $builder->where("scheduleDepartmentID", $scheduleDepartmentID);
        $builder->where("isActive", 1);
        $builder->update($data);
        $affected         = (int)$db->affectedRows();

        $blockModel       = new Rrhh_Schedule_Block_Model();
        $blockModel->deleteBySchedule($companyID, $scheduleDepartmentID, $userID);
        return $affected;
    }

    /**
     * Cantidad de departamentos (incluye GENERAL) con horario activo en un año.
     * @param int $companyID
     * @param int $scheduleYear
     * @return int
     */
    function countByYear($companyID, $scheduleYear)
    {
        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT COUNT(DISTINCT s.departamentID) AS total ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_department s ");
        $sql = $sql.sprintf("WHERE s.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND s.scheduleYear = %d ", $scheduleYear);
        $sql = $sql.sprintf("AND s.isActive = 1");
        $row = $db->query($sql)->getRow();
        return $row ? (int)$row->total : 0;
    }

    /**
     * Copia los horarios activos de un año a otro, departamento por departamento.
     * - Sin overwrite: omite (skipped) los departamentos que ya tienen horario activo en el destino;
     *   las filas inactivas del destino se reactivan con los valores del origen.
     * - De cada departamento se copia solo la vigencia que rige el 31 de diciembre del origen, como version base
     *   (1 de enero) del destino. Si ese dia usa el GENERAL (isVoid) no se copia nada.
     * - Con overwrite: reemplaza TODAS las vigencias de los departamentos del origen en el destino.
     *   Los horarios del destino cuyo departamento no existe en el origen no se tocan.
     * - Los tramos por dia (tb_rrhh_schedule_block) de cada horario copiado reemplazan a los del destino;
     *   los tramos de los horarios omitidos no se tocan.
     * No abre transaccion: la abre y la cierra el controlador (transStart/transComplete),
     * para que la replica de horarios y feriados sea atomica.
     * @param int  $companyID
     * @param int  $fromYear
     * @param int  $toYear
     * @param int  $userID     usuario que replica (createdBy / modifiedBy)
     * @param bool $overwrite
     * @return array ['copied' => int, 'skipped' => int]
     */
    function replicateYear($companyID, $fromYear, $toYear, $userID, $overwrite)
    {
        $result = array("copied" => 0, "skipped" => 0);
        if ((int)$fromYear == (int)$toYear)
        {
            return $result;
        }

        $sourceRows = self::pickByDate($this->get_rowByYear($companyID, $fromYear), sprintf("%04d-12-31", (int)$fromYear));
        $targetRows = $this->get_rowByYear($companyID, $toYear);

        $targetByDepartment = array();
        foreach ($targetRows as $row)
        {
            $targetByDepartment[(int)$row->departamentID][] = $row;
        }

        $now        = date("Y-m-d H:i:s");
        $blockModel = new Rrhh_Schedule_Block_Model();
        foreach ($sourceRows as $row)
        {
            $departamentID = (int)$row->departamentID;
            if (!empty($row->isVoid))
            {
                // Con overwrite el destino tambien queda usando el GENERAL
                foreach ($overwrite && isset($targetByDepartment[$departamentID]) ? $targetByDepartment[$departamentID] : array() as $targetRow)
                {
                    $this->delete_app_posme($companyID, (int)$targetRow->scheduleDepartmentID, $userID);
                }
                continue;
            }
            if (!$overwrite && isset($targetByDepartment[$departamentID]))
            {
                $result["skipped"]++;
                continue;
            }

            $data = array(
                "companyID"           => (int)$companyID,
                "departamentID"       => $departamentID,
                "scheduleYear"        => (int)$toYear,
                "startTime"           => $row->startTime,
                "endTime"             => $row->endTime,
                "toleranceInMinutes"  => $row->toleranceInMinutes,
                "toleranceOutMinutes" => $row->toleranceOutMinutes,
                "lunchMinutes"        => $row->lunchMinutes,
                "weeklyHours"         => $row->weeklyHours,
                "hoursMon"            => $row->hoursMon,
                "hoursTue"            => $row->hoursTue,
                "hoursWed"            => $row->hoursWed,
                "hoursThu"            => $row->hoursThu,
                "hoursFri"            => $row->hoursFri,
                "hoursSat"            => $row->hoursSat,
                "hoursSun"            => $row->hoursSun,
                "maxExtraHoursWeek"   => $row->maxExtraHoursWeek,
                "extraHourCost"       => $row->extraHourCost,
                "extraHourFactor"     => $row->extraHourFactor,
                "note"                => $row->note,
                "createdOn"           => $now,
                "createdBy"           => (int)$userID,
                "modifiedOn"          => $now,
                "modifiedBy"          => (int)$userID
            );
            // Sin las columnas de vigencia en la base de datos se conserva el guardado por año.
            if (isset($row->validFrom))
            {
                $data["validFrom"] = self::BASE_DATE;
                $data["isVoid"]    = 0;
            }
            $toScheduleDepartmentID = $this->save_app_posme($data);
            foreach (isset($targetByDepartment[$departamentID]) ? $targetByDepartment[$departamentID] : array() as $targetRow)
            {
                if ((int)$targetRow->scheduleDepartmentID !== $toScheduleDepartmentID)
                {
                    $this->delete_app_posme($companyID, (int)$targetRow->scheduleDepartmentID, $userID);
                }
            }
            // Los tramos por dia del destino se reemplazan por los del origen (sin tramos en el origen = formato plano).
            $blockModel->copyOwner($companyID, (int)$row->scheduleDepartmentID, 0, $toScheduleDepartmentID, 0, $userID);
            $result["copied"]++;
        }
        return $result;
    }
}
