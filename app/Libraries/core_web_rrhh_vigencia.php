<?php
//posme:2027-01-01
namespace App\Libraries;

use App\Models\Employee_Model;
use App\Models\Rrhh_Employee_Schedule_Model;
use App\Models\Rrhh_Employee_Value_Model;
use App\Models\Rrhh_Schedule_Block_Model;

/**
 * Vigencias ("vigente desde") de los datos del colaborador que intervienen en el calculo de horas:
 * - horario: origen, tolerancia y horario propio con sus tramos (tb_rrhh_employee_schedule);
 * - departamento de la empresa y costo por hora (tb_rrhh_employee_value).
 * Cada dato tiene su propia linea de tiempo y cada dia rige el de mayor fecha <= ese dia.
 *
 * El historial se crea en el primer cambio: antes se guarda la version base ("desde el inicio") con los valores
 * anteriores. Un colaborador sin historial usa tb_employee. tb_employee conserva siempre lo que rige hoy.
 * Los metodos que guardan no abren transaccion: la abre y la cierra el controlador.
 */
class core_web_rrhh_vigencia
{
    /** Fecha de la version base ("desde el inicio"). */
    const BASE_DATE = '2000-01-01';

    const MESSAGE_SCRIPT = 'Falta actualizar la base de datos (script rrhh_vigencia_horarios.sql). Contacte al administrador.';

    /** @var array Columnas del horario en tb_rrhh_employee_schedule y tb_employee (mismos nombres). */
    private static $scheduleFields = array(
        'scheduleSource', 'scheduleStartTime', 'scheduleEndTime',
        'scheduleToleranceMinutes', 'scheduleLunchMinutes', 'scheduleWorkDays'
    );

    /** @var array Modelos creados bajo demanda, por nombre corto. */
    private $instancias = array();
    /** @var bool|null Las tablas de vigencias existen. */
    private $disponible = null;
    /** @var array "companyID|entityID" => historial. */
    private $cache      = array();

    /**
     * Reemplaza una dependencia por nombre corto (pruebas unitarias con modelos falsos).
     * Dependencias: Employee_Model, Rrhh_Employee_Schedule_Model, Rrhh_Employee_Value_Model, Rrhh_Schedule_Block_Model.
     *
     * @param string $nombre
     * @param object $objeto
     * @return void
     */
    function setDependencia($nombre, $objeto)
    {
        $this->instancias[(string)$nombre] = $objeto;
    }

    /**
     * Indica si la base de datos tiene las tablas de vigencias.
     *
     * @return bool
     */
    function isAvailable()
    {
        if ($this->disponible === null) {
            $this->disponible = (bool)$this->obtener(Rrhh_Employee_Schedule_Model::class)->isAvailable();
        }
        return $this->disponible;
    }

    /**
     * Carga en pocas consultas el historial de varios colaboradores (pantallas que recorren toda la compania).
     *
     * @param int   $companyID
     * @param array $entityIDs
     * @return void
     */
    function precargar($companyID, array $entityIDs)
    {
        $entityIDs = array_values(array_unique(array_filter(array_map('intval', $entityIDs))));
        $result    = array();
        foreach ($entityIDs as $entityID) {
            $result[$entityID] = array('schedules' => array(), 'departamentID' => array(), 'hourCost' => array());
        }
        if (!empty($entityIDs) && $this->isAvailable()) {
            $schedules = (array)$this->obtener(Rrhh_Employee_Schedule_Model::class)->get_rowByEntities($companyID, $entityIDs);
            $bloques   = array();
            if (!empty($schedules)) {
                $ids = array();
                foreach ($schedules as $row) {
                    $ids[] = (int)$row->employeeScheduleID;
                }
                foreach ((array)$this->obtener(Rrhh_Schedule_Block_Model::class)->get_rowByEmployeeSchedules($companyID, $ids) as $row) {
                    $bloques[(int)$row->employeeScheduleID][] = $row;
                }
            }
            foreach ($schedules as $row) {
                $id             = (int)$row->employeeScheduleID;
                $row->validFrom = substr((string)$row->validFrom, 0, 10);
                $row->blockRows = isset($bloques[$id]) ? $bloques[$id] : array();
                $result[(int)$row->entityID]['schedules'][] = $row;
            }
            foreach ((array)$this->obtener(Rrhh_Employee_Value_Model::class)->get_rowByEntities($companyID, $entityIDs) as $row) {
                if ($row->fieldName === 'departamentID' || $row->fieldName === 'hourCost') {
                    $row->validFrom = substr((string)$row->validFrom, 0, 10);
                    $result[(int)$row->entityID][$row->fieldName][] = $row;
                }
            }
        }
        foreach ($result as $entityID => $historial) {
            $this->cache[(int)$companyID . '|' . $entityID] = $historial;
        }
    }

    /**
     * Historial de un colaborador.
     *
     * @param int $companyID
     * @param int $entityID
     * @return array {schedules, departamentID, hourCost}: filas en orden ascendente de validFrom; vacias sin historial.
     *               Las filas de schedules traen blockRows (tramos).
     */
    function historial($companyID, $entityID)
    {
        $clave = (int)$companyID . '|' . (int)$entityID;
        if (!isset($this->cache[$clave])) {
            if ((int)$entityID <= 0) {
                return array('schedules' => array(), 'departamentID' => array(), 'hourCost' => array());
            }
            $this->precargar($companyID, array($entityID));
        }
        return $this->cache[$clave];
    }

    /**
     * Fila que rige en una fecha.
     *
     * @param array  $rows  Filas con validFrom en orden ascendente.
     * @param string $fecha 'Y-m-d'.
     * @return object|null
     */
    function vigente(array $rows, $fecha)
    {
        $result = null;
        foreach ($rows as $row) {
            if ($row->validFrom <= $fecha) {
                $result = $row;
            }
        }
        return $result;
    }

    /**
     * Copia del colaborador con el horario, departamento y costo por hora que tenia en una fecha.
     * Con historial de horario agrega scheduleBlockRows (tramos de esa version).
     *
     * @param int    $companyID
     * @param object $objEmployee Fila de tb_employee con entityID.
     * @param string $fecha       'Y-m-d'.
     * @return object
     */
    function colaboradorEnFecha($companyID, $objEmployee, $fecha)
    {
        $result    = clone $objEmployee;
        $historial = $this->historial($companyID, isset($objEmployee->entityID) ? (int)$objEmployee->entityID : 0);
        $row       = $this->vigente($historial['schedules'], $fecha);
        if ($row !== null) {
            foreach (self::$scheduleFields as $campo) {
                $result->$campo = $row->$campo;
            }
            $result->scheduleBlockRows = $row->blockRows;
        }
        $row = $this->vigente($historial['departamentID'], $fecha);
        if ($row !== null) {
            $result->departamentID = (int)$row->fieldValue;
        }
        $row = $this->vigente($historial['hourCost'], $fecha);
        if ($row !== null) {
            $result->hourCost = (float)$row->fieldValue;
        }
        return $result;
    }

    /**
     * Costo por hora del colaborador para core_web_rrhh_horas::calcular.
     *
     * @param int    $companyID
     * @param object $objEmployee
     * @return float|array Costo unico, o [['from' => 'Y-m-d', 'cost' => float], ...] si tiene historial.
     */
    function costos($companyID, $objEmployee)
    {
        $historial = $this->historial($companyID, isset($objEmployee->entityID) ? (int)$objEmployee->entityID : 0);
        if (empty($historial['hourCost'])) {
            return (float)$objEmployee->hourCost;
        }
        $result = array();
        foreach ($historial['hourCost'] as $row) {
            $result[] = array('from' => $row->validFrom, 'cost' => (float)$row->fieldValue);
        }
        return $result;
    }

    /**
     * Registra un cambio de departamento o de costo por hora desde una fecha (no futura). Los registros posteriores
     * se reemplazan: el valor nuevo rige desde esa fecha hasta hoy. No actualiza tb_employee (lo hace quien llama).
     *
     * @param int    $companyID
     * @param object $objEmployee Fila de tb_employee ANTES del cambio.
     * @param string $campo       'departamentID' | 'hourCost'.
     * @param float  $valor       Valor nuevo.
     * @param string $validFrom   'Y-m-d'.
     * @param int    $userID
     * @return bool false si la base de datos aun no tiene las tablas.
     * @throws \Exception Si la fecha no es valida o es futura.
     */
    function registrarValor($companyID, $objEmployee, $campo, $valor, $validFrom, $userID)
    {
        if (!$this->isAvailable()) {
            return false;
        }
        $this->validarFecha($validFrom);
        if ($validFrom > date('Y-m-d')) {
            throw new \Exception('La fecha "Vigente desde" del departamento o del costo por hora no puede ser futura.');
        }
        $entityID = (int)$objEmployee->entityID;
        $model    = $this->obtener(Rrhh_Employee_Value_Model::class);
        $this->olvidar($companyID, $entityID);
        $historial = $this->historial($companyID, $entityID);
        if (empty($historial[$campo])) {
            $model->save_app_posme($companyID, $entityID, $campo, self::BASE_DATE, (float)$objEmployee->$campo, $userID);
        }
        $model->deleteAfterDate($companyID, $entityID, $campo, $validFrom, $userID);
        $model->save_app_posme($companyID, $entityID, $campo, $validFrom, (float)$valor, $userID);
        $this->olvidar($companyID, $entityID);
        return true;
    }

    /**
     * Guarda una vigencia del horario del colaborador y deja en tb_employee el horario que rige hoy.
     * - NEW: crea una vigencia desde validFrom; la anterior se conserva.
     * - FIX: corrige la vigencia indicada (0 = la base de un colaborador sin historial) y puede moverla de fecha.
     *
     * @param int         $companyID
     * @param object      $objEmployee        Fila de Employee_Model::get_rowByEntityID.
     * @param string      $mode               'NEW' | 'FIX'.
     * @param int         $employeeScheduleID Solo FIX.
     * @param string|null $validFrom          'Y-m-d'; se ignora al corregir la base.
     * @param array       $datos              Columnas schedule* que cambian (las demas se copian de la version de origen).
     * @param array|null  $blocksByDay        Tramos (normalizarTramos); null = conservar los de la version de origen.
     * @param int         $userID
     * @return object Version guardada (employeeScheduleID, validFrom...).
     * @throws \Exception
     */
    function guardarHorario($companyID, $objEmployee, $mode, $employeeScheduleID, $validFrom, array $datos, $blocksByDay, $userID)
    {
        if (!$this->isAvailable()) {
            throw new \Exception(self::MESSAGE_SCRIPT);
        }
        $entityID  = (int)$objEmployee->entityID;
        $this->asegurarBase($companyID, $objEmployee, $userID);
        $versiones = $this->historial($companyID, $entityID)['schedules'];

        $origen = null;
        if ($mode === 'FIX') {
            foreach ($versiones as $row) {
                if ((int)$row->employeeScheduleID === (int)$employeeScheduleID || ((int)$employeeScheduleID === 0 && $row->validFrom === self::BASE_DATE)) {
                    $origen = $row;
                }
            }
            if ($origen === null) {
                throw new \Exception('El horario a corregir no existe o ya fue eliminado.');
            }
            if ($origen->validFrom === self::BASE_DATE) {
                $validFrom = self::BASE_DATE;
            }
        }
        if ($validFrom !== self::BASE_DATE || $mode !== 'FIX') {
            $this->validarFecha($validFrom);
        }
        foreach ($versiones as $row) {
            if ($row->validFrom === $validFrom && ($origen === null || $row !== $origen)) {
                throw new \Exception('Ya hay un horario que inicia el ' . $validFrom . '. Use Corregir.');
            }
        }
        if ($origen === null) {
            $origen = $this->vigente($versiones, $validFrom);
        }

        $data = array('companyID' => (int)$companyID, 'entityID' => $entityID, 'validFrom' => $validFrom);
        foreach (self::$scheduleFields as $campo) {
            $data[$campo] = array_key_exists($campo, $datos) ? $datos[$campo] : $origen->$campo;
        }
        $nuevoID = $this->insertarVersion($data, $userID);
        $model   = $this->obtener(Rrhh_Schedule_Block_Model::class);
        if ($blocksByDay === null) {
            $blocksByDay = $model->rowsToBlocksByDay($origen->blockRows);
        }
        $model->replaceWeek($companyID, 0, 0, $blocksByDay, $userID, $nuevoID);
        if ($mode === 'FIX' && $nuevoID !== (int)$origen->employeeScheduleID) {
            $this->obtener(Rrhh_Employee_Schedule_Model::class)->delete_app_posme($companyID, (int)$origen->employeeScheduleID, $userID);
        }

        $this->olvidar($companyID, $entityID);
        $this->actualizarColaborador($companyID, $objEmployee);
        return (object)array('employeeScheduleID' => $nuevoID, 'validFrom' => $validFrom);
    }

    /**
     * Elimina una vigencia del horario del colaborador; la anterior se extiende. La base no se elimina.
     *
     * @param int    $companyID
     * @param object $objEmployee
     * @param int    $employeeScheduleID
     * @param int    $userID
     * @return void
     * @throws \Exception
     */
    function eliminarHorario($companyID, $objEmployee, $employeeScheduleID, $userID)
    {
        if (!$this->isAvailable()) {
            throw new \Exception(self::MESSAGE_SCRIPT);
        }
        $entityID = (int)$objEmployee->entityID;
        $row      = null;
        foreach ($this->historial($companyID, $entityID)['schedules'] as $item) {
            if ((int)$item->employeeScheduleID === (int)$employeeScheduleID) {
                $row = $item;
            }
        }
        if ($row === null) {
            throw new \Exception('El horario no existe o ya fue eliminado.');
        }
        if ($row->validFrom === self::BASE_DATE) {
            throw new \Exception('El primer horario del colaborador no se puede eliminar. Use Corregir.');
        }
        $this->obtener(Rrhh_Employee_Schedule_Model::class)->delete_app_posme($companyID, $employeeScheduleID, $userID);
        $this->olvidar($companyID, $entityID);
        $this->actualizarColaborador($companyID, $objEmployee);
    }

    /**
     * Aviso si el ultimo turno del horario anterior termina despues de que empieza el primero del horario nuevo.
     *
     * @param array  $daysAntes Tramos por dia (formato "days") que regian el dia anterior.
     * @param array  $daysNuevo Tramos por dia que rigen desde validFrom.
     * @param string $validFrom 'Y-m-d'.
     * @return string|null
     */
    function avisoCruce(array $daysAntes, array $daysNuevo, $validFrom)
    {
        $dia     = (int)date('N', strtotime($validFrom));
        $ayer    = $dia === 1 ? 7 : $dia - 1;
        $antes   = isset($daysAntes[$ayer]) ? array_values((array)$daysAntes[$ayer]) : array();
        $nuevo   = isset($daysNuevo[$dia]) ? array_values((array)$daysNuevo[$dia]) : array();
        if (empty($antes) || empty($nuevo)) {
            return null;
        }
        $ultimo  = (array)$antes[count($antes) - 1];
        $primero = (array)$nuevo[0];
        $minutos = function ($hora, $siguiente) {
            return (int)substr($hora, 0, 2) * 60 + (int)substr($hora, 3, 2) + (!empty($siguiente) ? 1440 : 0);
        };
        $fin     = $minutos($ultimo['end'], isset($ultimo['endNextDay']) ? $ultimo['endNextDay'] : 0) - 1440;
        $inicio  = $minutos($primero['start'], isset($primero['startNextDay']) ? $primero['startNextDay'] : 0);
        if ($fin <= $inicio) {
            return null;
        }
        return 'El turno del dia anterior (horario viejo) termina a las ' . $ultimo['end'] . ' del ' . $validFrom . ' y el nuevo empieza a las '
            . $primero['start'] . ': los turnos se cruzan y las marcas de ese dia pueden asignarse mal. Reviselas.';
    }

    /* =================================================================================
       AUXILIARES
    ================================================================================= */

    /**
     * Crea la version base con el horario actual de tb_employee si el colaborador no tiene historial.
     *
     * @param int    $companyID
     * @param object $objEmployee
     * @param int    $userID
     * @return void
     */
    private function asegurarBase($companyID, $objEmployee, $userID)
    {
        $entityID = (int)$objEmployee->entityID;
        $this->olvidar($companyID, $entityID);
        if (!empty($this->historial($companyID, $entityID)['schedules'])) {
            return;
        }
        $data = array('companyID' => (int)$companyID, 'entityID' => $entityID, 'validFrom' => self::BASE_DATE);
        foreach (self::$scheduleFields as $campo) {
            $data[$campo] = isset($objEmployee->$campo) ? $objEmployee->$campo : null;
        }
        $data['scheduleSource']           = (int)$data['scheduleSource'] === 2 ? 2 : 1;
        $data['scheduleToleranceMinutes'] = (int)$data['scheduleToleranceMinutes'];
        $data['scheduleLunchMinutes']     = (int)$data['scheduleLunchMinutes'];
        $baseID = $this->insertarVersion($data, $userID);
        $model  = $this->obtener(Rrhh_Schedule_Block_Model::class);
        $model->replaceWeek($companyID, 0, 0, $model->rowsToBlocksByDay((array)$model->get_rowByEntity($companyID, $entityID)), $userID, $baseID);
        $this->olvidar($companyID, $entityID);
    }

    /**
     * Guarda una fila de tb_rrhh_employee_schedule con su auditoria.
     *
     * @param array $data
     * @param int   $userID
     * @return int employeeScheduleID
     * @throws \Exception
     */
    private function insertarVersion(array $data, $userID)
    {
        $data['createdOn']  = date('Y-m-d H:i:s');
        $data['createdBy']  = (int)$userID;
        $data['modifiedOn'] = $data['createdOn'];
        $data['modifiedBy'] = (int)$userID;
        $id = (int)$this->obtener(Rrhh_Employee_Schedule_Model::class)->save_app_posme($data);
        if ($id <= 0) {
            throw new \Exception('No se pudo guardar el horario del colaborador.');
        }
        return $id;
    }

    /**
     * Deja en tb_employee el horario que rige hoy.
     *
     * @param int    $companyID
     * @param object $objEmployee
     * @return void
     */
    private function actualizarColaborador($companyID, $objEmployee)
    {
        $row = $this->vigente($this->historial($companyID, (int)$objEmployee->entityID)['schedules'], date('Y-m-d'));
        if ($row === null) {
            return;
        }
        $data = array();
        foreach (self::$scheduleFields as $campo) {
            $data[$campo] = $row->$campo;
        }
        $this->obtener(Employee_Model::class)->update_app_posme((int)$companyID, (int)$objEmployee->branchID, (int)$objEmployee->entityID, $data);
    }

    /**
     * Fecha real yyyy-MM-dd posterior a la base.
     *
     * @param mixed $fecha
     * @return void
     * @throws \Exception
     */
    private function validarFecha($fecha)
    {
        if (!is_string($fecha) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $fecha, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || $fecha <= self::BASE_DATE || (int)$m[1] > 2100) {
            throw new \Exception('Indique una fecha "Vigente desde" valida (yyyy-MM-dd).');
        }
    }

    /**
     * Descarta el historial en memoria de un colaborador.
     *
     * @param int $companyID
     * @param int $entityID
     * @return void
     */
    private function olvidar($companyID, $entityID)
    {
        unset($this->cache[(int)$companyID . '|' . (int)$entityID]);
    }

    /**
     * Instancia unica (por objeto) de un modelo, identificada por su nombre corto.
     *
     * @param string $clase Nombre de clase completo.
     * @return object
     */
    private function obtener($clase)
    {
        $nombre = substr($clase, strrpos($clase, "\\") + 1);
        if (!isset($this->instancias[$nombre])) {
            $this->instancias[$nombre] = new $clase();
        }
        return $this->instancias[$nombre];
    }
}
