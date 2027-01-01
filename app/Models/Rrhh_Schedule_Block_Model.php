<?php
//posme:2026-12-18
namespace App\Models;
use CodeIgniter\Model;

/**
 * Tramos por dia de los horarios RRHH (horario quebrado y turnos que pasan la medianoche).
 * Tabla: tb_rrhh_schedule_block. Cada tramo tiene exactamente un dueño:
 * - scheduleDepartmentID > 0 y entityID = 0: tramo de un horario de departamento/año (o GENERAL).
 * - scheduleDepartmentID = 0 y entityID > 0: tramo del horario propio del colaborador sin historial.
 * - employeeScheduleID > 0 (los otros dos en 0): tramo de una vigencia del colaborador (tb_rrhh_employee_schedule).
 * dayNumber 1 = lunes .. 7 = domingo es el dia en que INICIA el turno; startNextDay / endNextDay = 1
 * indican que la hora cae en el dia siguiente. Borrado logico (isActive = 0).
 * No abre transacciones: las abre y cierra el controlador.
 */
class Rrhh_Schedule_Block_Model extends Model
{
    function __construct()
    {
        parent::__construct();
    }

    /**
     * Tramos activos de varios horarios de departamento, en una sola consulta.
     * @param int   $companyID
     * @param array $scheduleDepartmentIDs lista de scheduleDepartmentID
     * @return array lista de objetos ordenados por scheduleDepartmentID, dayNumber y sequence
     */
    function get_rowBySchedules($companyID, array $scheduleDepartmentIDs)
    {
        $idList = $this->toIntList($scheduleDepartmentIDs);
        if (count($idList) == 0)
        {
            return array();
        }

        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT b.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_block b ");
        $sql = $sql.sprintf("WHERE b.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND b.scheduleDepartmentID IN (%s) ", implode(",", $idList));
        $sql = $sql.sprintf("AND b.entityID = 0 ");
        $sql = $sql.sprintf("AND b.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY b.scheduleDepartmentID ASC, b.dayNumber ASC, b.`sequence` ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Tramos activos del horario propio de un colaborador.
     * @param int $companyID
     * @param int $entityID
     * @return array lista de objetos ordenados por dayNumber y sequence
     */
    function get_rowByEntity($companyID, $entityID)
    {
        return $this->get_rowByEntities($companyID, array($entityID));
    }

    /**
     * Tramos activos del horario propio de varios colaboradores, en una sola consulta.
     * @param int   $companyID
     * @param array $entityIDs lista de entityID
     * @return array lista de objetos ordenados por entityID, dayNumber y sequence
     */
    function get_rowByEntities($companyID, array $entityIDs)
    {
        $idList = $this->toIntList($entityIDs);
        if (count($idList) == 0)
        {
            return array();
        }

        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT b.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_block b ");
        $sql = $sql.sprintf("WHERE b.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND b.entityID IN (%s) ", implode(",", $idList));
        $sql = $sql.sprintf("AND b.scheduleDepartmentID = 0 ");
        $sql = $sql.sprintf("AND b.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY b.entityID ASC, b.dayNumber ASC, b.`sequence` ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Tramos activos de varias vigencias de colaborador, en una sola consulta.
     * @param int   $companyID
     * @param array $employeeScheduleIDs lista de employeeScheduleID
     * @return array lista de objetos ordenados por employeeScheduleID, dayNumber y sequence
     */
    function get_rowByEmployeeSchedules($companyID, array $employeeScheduleIDs)
    {
        $idList = $this->toIntList($employeeScheduleIDs);
        if (count($idList) == 0)
        {
            return array();
        }

        $db  = db_connect();
        $sql = "";
        $sql = $sql.sprintf("SELECT b.* ");
        $sql = $sql.sprintf("FROM tb_rrhh_schedule_block b ");
        $sql = $sql.sprintf("WHERE b.companyID = %d ", $companyID);
        $sql = $sql.sprintf("AND b.employeeScheduleID IN (%s) ", implode(",", $idList));
        $sql = $sql.sprintf("AND b.isActive = 1 ");
        $sql = $sql.sprintf("ORDER BY b.employeeScheduleID ASC, b.dayNumber ASC, b.`sequence` ASC");
        return $db->query($sql)->getResult();
    }

    /**
     * Reemplaza la semana completa de tramos de un dueño: borra (logico) TODOS sus tramos activos
     * y luego inserta los recibidos. sequence = posicion del tramo dentro del dia + 1.
     * Los tramos ya vienen validados por la libreria (horas, orden, solapes).
     * @param int   $companyID
     * @param int   $scheduleDepartmentID dueño horario de departamento (0 si el dueño es el colaborador)
     * @param int   $entityID             dueño colaborador (0 si el dueño es el horario de departamento)
     * @param array $blocksByDay          [dayNumber => [['startTime' => 'HH:MM:SS', 'startNextDay' => 0|1,
     *                                    'endTime' => 'HH:MM:SS', 'endNextDay' => 0|1,
     *                                    'lunchMinutes' => int (solo si el dia tiene un tramo)], ...]]
     * @param int   $userID               usuario que guarda (createdBy / modifiedBy)
     * @param int   $employeeScheduleID   dueño vigencia de colaborador (0 si el dueño es otro)
     * @return int cantidad de tramos insertados
     * @throws \Exception si no hay exactamente un dueño > 0 o un dayNumber esta fuera de 1..7
     */
    function replaceWeek($companyID, $scheduleDepartmentID, $entityID, array $blocksByDay, $userID, $employeeScheduleID = 0)
    {
        $scheduleDepartmentID = (int)$scheduleDepartmentID;
        $entityID             = (int)$entityID;
        $employeeScheduleID   = (int)$employeeScheduleID;
        $this->validateOwner($scheduleDepartmentID, $entityID, $employeeScheduleID);

        $this->deleteByOwner($companyID, $scheduleDepartmentID, $entityID, $userID, $employeeScheduleID);

        $now  = date("Y-m-d H:i:s");
        $rows = array();
        foreach ($blocksByDay as $dayNumber => $blocks)
        {
            $dayNumber = (int)$dayNumber;
            if ($dayNumber < 1 || $dayNumber > 7)
            {
                throw new \Exception("Dia de la semana invalido en los tramos del horario: ".$dayNumber);
            }

            $index = 0;
            foreach ((array)$blocks as $block)
            {
                $index++;
                $fila = array(
                    "companyID"            => (int)$companyID,
                    "scheduleDepartmentID" => $scheduleDepartmentID,
                    "entityID"             => $entityID,
                    "dayNumber"            => $dayNumber,
                    "sequence"             => $index,
                    "startTime"            => $block["startTime"],
                    "startNextDay"         => empty($block["startNextDay"]) ? 0 : 1,
                    "endTime"              => $block["endTime"],
                    "endNextDay"           => empty($block["endNextDay"]) ? 0 : 1,
                    "lunchMinutes"         => isset($block["lunchMinutes"]) ? max(0, (int)$block["lunchMinutes"]) : 0,
                    "createdOn"            => $now,
                    "createdBy"            => (int)$userID,
                    "modifiedOn"           => $now,
                    "modifiedBy"           => (int)$userID,
                    "isActive"             => 1
                );
                if ($employeeScheduleID > 0)
                {
                    $fila["employeeScheduleID"] = $employeeScheduleID;
                }
                $rows[] = $fila;
            }
        }

        if (count($rows) > 0)
        {
            $db      = db_connect();
            $builder = $db->table("tb_rrhh_schedule_block");
            $builder->insertBatch($rows);
        }
        return count($rows);
    }

    /**
     * Borrado logico de todos los tramos activos de un horario de departamento.
     * @param int $companyID
     * @param int $scheduleDepartmentID
     * @param int $userID usuario que elimina (modifiedBy)
     * @return int filas afectadas
     */
    function deleteBySchedule($companyID, $scheduleDepartmentID, $userID)
    {
        if ((int)$scheduleDepartmentID <= 0)
        {
            return 0;
        }
        return $this->deleteByOwner($companyID, (int)$scheduleDepartmentID, 0, $userID);
    }

    /**
     * Borrado logico de todos los tramos activos del horario propio de un colaborador.
     * @param int $companyID
     * @param int $entityID
     * @param int $userID usuario que elimina (modifiedBy)
     * @return int filas afectadas
     */
    function deleteByEntity($companyID, $entityID, $userID)
    {
        if ((int)$entityID <= 0)
        {
            return 0;
        }
        return $this->deleteByOwner($companyID, 0, (int)$entityID, $userID);
    }

    /**
     * Borrado logico de todos los tramos activos de una vigencia de colaborador.
     * @param int $companyID
     * @param int $employeeScheduleID
     * @param int $userID usuario que elimina (modifiedBy)
     * @return int filas afectadas
     */
    function deleteByEmployeeSchedule($companyID, $employeeScheduleID, $userID)
    {
        if ((int)$employeeScheduleID <= 0)
        {
            return 0;
        }
        return $this->deleteByOwner($companyID, 0, 0, $userID, (int)$employeeScheduleID);
    }

    /**
     * Convierte filas de tramos (ordenadas por dia y secuencia) al formato blocksByDay de replaceWeek.
     * @param array $rows
     * @return array [dayNumber => [tramo, ...]]
     */
    function rowsToBlocksByDay(array $rows)
    {
        $blocksByDay = array();
        foreach ($rows as $row)
        {
            $blocksByDay[(int)$row->dayNumber][] = array(
                "startTime"    => $row->startTime,
                "startNextDay" => (int)$row->startNextDay,
                "endTime"      => $row->endTime,
                "endNextDay"   => (int)$row->endNextDay,
                "lunchMinutes" => (int)$row->lunchMinutes
            );
        }
        return $blocksByDay;
    }

    /**
     * Copia los tramos activos de un dueño a otro (reemplaza la semana del destino).
     * Si el origen no tiene tramos, el destino queda sin tramos (usa el formato plano).
     * @param int $companyID
     * @param int $fromScheduleDepartmentID dueño origen: horario de departamento (0 si es colaborador)
     * @param int $fromEntityID             dueño origen: colaborador (0 si es horario de departamento)
     * @param int $toScheduleDepartmentID   dueño destino: horario de departamento (0 si es colaborador)
     * @param int $toEntityID               dueño destino: colaborador (0 si es horario de departamento)
     * @param int $userID                   usuario que copia (createdBy / modifiedBy)
     * @return int cantidad de tramos copiados
     * @throws \Exception si el origen o el destino no tienen exactamente un dueño > 0
     */
    function copyOwner($companyID, $fromScheduleDepartmentID, $fromEntityID, $toScheduleDepartmentID, $toEntityID, $userID)
    {
        $fromScheduleDepartmentID = (int)$fromScheduleDepartmentID;
        $fromEntityID             = (int)$fromEntityID;
        $this->validateOwner($fromScheduleDepartmentID, $fromEntityID);

        if ($fromScheduleDepartmentID > 0)
        {
            $sourceRows = $this->get_rowBySchedules($companyID, array($fromScheduleDepartmentID));
        }
        else
        {
            $sourceRows = $this->get_rowByEntity($companyID, $fromEntityID);
        }

        // Las filas vienen ordenadas por dayNumber y sequence: se conserva el orden de los tramos.
        $blocksByDay = $this->rowsToBlocksByDay($sourceRows);
        return $this->replaceWeek($companyID, $toScheduleDepartmentID, $toEntityID, $blocksByDay, $userID);
    }

    /**
     * Borrado logico de los tramos activos de un dueño (sin validar; uso interno).
     * @param int $companyID
     * @param int $scheduleDepartmentID
     * @param int $entityID
     * @param int $userID
     * @param int $employeeScheduleID vigencia de colaborador (0 si el dueño es otro)
     * @return int filas afectadas
     */
    private function deleteByOwner($companyID, $scheduleDepartmentID, $entityID, $userID, $employeeScheduleID = 0)
    {
        $db                 = db_connect();
        $builder            = $db->table("tb_rrhh_schedule_block");
        $data["isActive"]   = 0;
        $data["modifiedOn"] = date("Y-m-d H:i:s");
        $data["modifiedBy"] = (int)$userID;
        $builder->where("companyID", (int)$companyID);
        $builder->where("scheduleDepartmentID", (int)$scheduleDepartmentID);
        $builder->where("entityID", (int)$entityID);
        if ((int)$employeeScheduleID > 0)
        {
            $builder->where("employeeScheduleID", (int)$employeeScheduleID);
        }
        $builder->where("isActive", 1);
        $builder->update($data);
        return (int)$db->affectedRows();
    }

    /**
     * Exige exactamente un dueño > 0 (horario de departamento, colaborador o vigencia de colaborador).
     * @param int $scheduleDepartmentID
     * @param int $entityID
     * @param int $employeeScheduleID
     * @return void
     * @throws \Exception
     */
    private function validateOwner($scheduleDepartmentID, $entityID, $employeeScheduleID = 0)
    {
        $owners = ((int)$scheduleDepartmentID > 0 ? 1 : 0) + ((int)$entityID > 0 ? 1 : 0) + ((int)$employeeScheduleID > 0 ? 1 : 0);
        if ($owners !== 1)
        {
            throw new \Exception("Los tramos del horario deben pertenecer a un horario de departamento o a un colaborador.");
        }
    }

    /**
     * Convierte una lista de IDs a enteros > 0 sin repetidos.
     * @param array $ids
     * @return array lista de int
     */
    private function toIntList(array $ids)
    {
        $result = array();
        foreach ($ids as $id)
        {
            $id = (int)$id;
            if ($id > 0)
            {
                $result[] = $id;
            }
        }
        return array_values(array_unique($result));
    }
}
