<?php
//posme:2026-12-07
namespace App\Libraries;

use App\Models\Core\Catalog_Item_Model;
use App\Models\Entity_Model;
use App\Models\Fixed_Assent_Model;
use App\Models\Item_Model;
use App\Models\Legal_Model;
use App\Models\Natural_Model;
use App\Models\Transaction_Master_Detail_Model;
use App\Models\Transaction_Master_Info_Model;
use App\Models\Transaction_Master_Model;

/**
 * Cronograma / Expediente: transaccion CRONOGRAMA (componente tb_transaction_master_schedule).
 * Uso generico: cronograma de visitas, expediente clinico, mantenimiento de vehiculo, etc.
 *
 * Contrato de la cabecera (tb_transaction_master):
 * - transactionNumber = codigo (contador CRO), statusID = workflow (DETENIDO, EN PROGRESO, FINALIZADO)
 * - transactionOn = fecha de registro, reference1 = titulo, reference2 = objetivo, reference3 = proceso
 * - reference4 = tipo de entidad (CLIENTE|EMPLEADO|PROVEEDOR|ACTIVO)
 * - entityID = cliente/empleado/proveedor (0 si ACTIVO), entityIDSecondary = fixedAssentID (solo ACTIVO)
 * - descriptionReference = descripcion, note = comentario, areaID = tipo, classID = clasificacion,
 *   priorityID = prioridad, isTemplate = plantilla 0/1, nextVisit = fecha de la proxima linea PENDIENTE
 * - tb_transaction_master_info.referenceClientName = nombre de la entidad
 *
 * Detalle (tb_transaction_master_detail), 2 tipos de fila distinguidos por reference3:
 * - AGENDA:   componentID = tb_transaction_master_schedule_detail, expirationDate = fecha+hora,
 *             reference1 = objetivo, itemNameDescriptionLog = tareas, descriptionReference = comentarios,
 *             reference5 = resultado, catalogStatusID = estado de la linea, reference6 = uid de la linea
 * - PRODUCTO: componentID = tb_item, componentItemID = itemID, quantity, itemNameLog = nombre,
 *             reference6 = uid de la linea AGENDA padre
 *
 * No mueve inventario ni kardex. Ninguna funcion abre ni cierra transaccion de BD:
 * el llamador hace transBegin / transCommit / transRollback.
 */
class core_web_schedule
{
    const COMPONENT_SCHEDULE        = "tb_transaction_master_schedule";
    const COMPONENT_SCHEDULE_DETAIL = "tb_transaction_master_schedule_detail";
    const COMPONENT_ITEM            = "tb_item";
    const TRANSACTION_NAME          = "CRONOGRAMA";
    const ROW_AGENDA                = "AGENDA";
    const ROW_PRODUCT               = "PRODUCTO";
    const LINE_PENDIENTE            = "PENDIENTE";
    const LINE_ENTREGADO            = "ENTREGADO";
    const LINE_VENCIDO              = "VENCIDO";
    const STAGE_EN_PROGRESO         = "EN PROGRESO";
    const STAGE_FINALIZADO          = "FINALIZADO";
    const ENTITY_CLIENTE            = "CLIENTE";
    const ENTITY_EMPLEADO           = "EMPLEADO";
    const ENTITY_PROVEEDOR          = "PROVEEDOR";
    const ENTITY_ACTIVO             = "ACTIVO";
    const ENTITY_TYPES              = array("CLIENTE", "EMPLEADO", "PROVEEDOR", "ACTIVO");

    //Largos maximos (columnas de BD)
    const MAX_HEADER_TITLE       = 250;
    const MAX_HEADER_OBJECTIVE   = 1000;
    const MAX_HEADER_PROCESS     = 1000;
    const MAX_HEADER_DESCRIPTION = 4000;
    const MAX_HEADER_COMMENT     = 3500;
    const MAX_LINE_OBJECTIVE     = 250;
    const MAX_LINE_TASKS         = 500;
    const MAX_LINE_COMMENT       = 800;
    const MAX_LINE_RESULT        = 250;
    const MAX_LINE_UID           = 60;
    const MAX_ITEM_NAME          = 255;

    //Cache de catalogos por compania
    private $catalogCache = array();

    public function __construct()
    {
    }

    /*********************************************************************/
    /* Funciones puras (sin BD)                                          */
    /*********************************************************************/

    /**
     * Estado visual de una linea de agenda: si el estado guardado es PENDIENTE y la fecha/hora
     * ya paso respecto a "ahora" se muestra VENCIDO; en otro caso el estado guardado.
     * El JS de las vistas replica esta misma regla.
     * @param string      $savedStatusName Nombre del estado guardado (PENDIENTE, ENTREGADO, VENCIDO).
     * @param string|null $expirationDate  Fecha y hora de la linea (Y-m-d H:i[:s]).
     * @param string      $now             Fecha y hora actual (Y-m-d H:i[:s]) en America/Managua.
     * @return string PENDIENTE | ENTREGADO | VENCIDO
     */
    function computeLineStatus($savedStatusName, $expirationDate, $now)
    {
        $status = strtoupper(trim((string)$savedStatusName));
        if ($status == "")
            $status = self::LINE_PENDIENTE;

        if ($status != self::LINE_PENDIENTE)
            return $status;

        $lineTime = $this->toTimestamp($expirationDate);
        $nowTime  = $this->toTimestamp($now);
        if ($lineTime !== null && $nowTime !== null && $lineTime < $nowTime)
            return self::LINE_VENCIDO;

        return self::LINE_PENDIENTE;
    }

    /**
     * Proxima visita: la fecha/hora mas temprana de las lineas con estado PENDIENTE
     * (incluye las vencidas que siguen pendientes, porque aun deben atenderse).
     * @param array $lines           Lineas normalizadas con 'expirationDate' y 'statusID'.
     * @param int   $pendingStatusID catalogItemID del estado PENDIENTE.
     * @return string|null Y-m-d H:i:s o null si no hay pendientes.
     */
    function calcNextVisit($lines, $pendingStatusID)
    {
        $next = null;
        foreach ((array)$lines as $line) {
            $line = (array)$line;
            if ((int)$line["statusID"] != (int)$pendingStatusID)
                continue;

            $time = $this->toTimestamp($line["expirationDate"]);
            if ($time === null)
                continue;

            if ($next === null || $time < $next)
                $next = $time;
        }

        return $next === null ? null : date("Y-m-d H:i:s", $next);
    }

    /**
     * Agrupa las filas del detalle (AGENDA y PRODUCTO) en lineas de agenda con sus productos.
     * @param array  $rows     Filas de Transaction_Master_Detail_Model::get_rowScheduleByTransaction(List).
     * @param string $now      Y-m-d H:i:s para el estado visual.
     * @param bool   $asCopy   true = plantilla: uids nuevos, estado PENDIENTE y resultado vacio.
     * @param int    $pendingStatusID catalogItemID de PENDIENTE (solo para $asCopy).
     * @return array Lineas en el formato de detailJson (+ statusName, statusVisual, transactionMasterID).
     */
    function buildTree($rows, $now, $asCopy = false, $pendingStatusID = 0)
    {
        $lines    = array();
        $products = array();

        foreach ((array)$rows as $row) {
            $row = (object)$row;
            if ($row->reference3 == self::ROW_PRODUCT) {
                $key = $row->transactionMasterID . "|" . $row->reference6;
                if (!isset($products[$key]))
                    $products[$key] = array();

                $products[$key][] = array(
                    "itemID"          => (int)$row->componentItemID,
                    "itemNumber"      => (string)$row->itemNumber,
                    "itemName"        => (string)($row->itemNameLog != "" ? $row->itemNameLog : $row->itemName),
                    "unitMeasureName" => (string)$row->unitMeasureName,
                    "quantity"        => number_format((float)$row->quantity, 2, ".", "")
                );
                continue;
            }

            if ($row->reference3 != self::ROW_AGENDA)
                continue;

            $uid        = trim((string)$row->reference6) != "" ? (string)$row->reference6 : "d" . $row->transactionMasterDetailID;
            $dateTime   = empty($row->expirationDate) ? "" : (string)$row->expirationDate;
            $statusName = strtoupper(trim((string)$row->statusName));

            $lines[] = array(
                "uid"                 => $uid,
                "transactionMasterID" => (int)$row->transactionMasterID,
                "date"                => $dateTime == "" ? "" : substr($dateTime, 0, 10),
                "time"                => $dateTime == "" ? "" : substr($dateTime, 11, 5),
                "objective"           => (string)$row->reference1,
                "tasks"               => (string)$row->itemNameDescriptionLog,
                "comment"             => (string)$row->descriptionReference,
                "result"              => (string)$row->reference5,
                "statusID"            => (int)$row->catalogStatusID,
                "statusName"          => $statusName,
                "statusVisual"        => $this->computeLineStatus($statusName, $dateTime, $now),
                "products"            => array()
            );
        }

        foreach ($lines as $index => $line) {
            $key = $line["transactionMasterID"] . "|" . $line["uid"];
            if (isset($products[$key]))
                $lines[$index]["products"] = $products[$key];

            if ($asCopy) {
                $lines[$index]["uid"]                 = $this->newUid($index);
                $lines[$index]["transactionMasterID"] = 0;
                $lines[$index]["statusID"]            = (int)$pendingStatusID;
                $lines[$index]["statusName"]          = self::LINE_PENDIENTE;
                $lines[$index]["statusVisual"]        = self::LINE_PENDIENTE;
                $lines[$index]["result"]              = "";
            }
        }

        return $lines;
    }

    /*********************************************************************/
    /* Catalogos y consultas                                             */
    /*********************************************************************/

    /**
     * transactionID de la transaccion CRONOGRAMA de la compania (por nombre).
     * @param int $companyID
     * @return int
     */
    function getTransactionIDSchedule($companyID)
    {
        $core_web_transaction = new core_web_transaction();
        $objTransaction       = $core_web_transaction->getTransaction($companyID, self::TRANSACTION_NAME);
        if (!$objTransaction)
            throw new \Exception("LA TRANSACCION '" . self::TRANSACTION_NAME . "' NO EXISTE...");

        return (int)$objTransaction->transactionID;
    }

    /**
     * Catalogos del cronograma: tipo (areaID), clasificacion (classID), prioridad (priorityID)
     * y estado de linea (catalogStatusID del detalle).
     * @param int $companyID
     * @return array ['types','classifications','priorities','lineStatuses'] cada uno [{catalogItemID,name}]
     */
    function getCatalogs($companyID)
    {
        if (isset($this->catalogCache[$companyID]))
            return $this->catalogCache[$companyID];

        $result = array(
            "types"           => $this->getCatalogList(self::COMPONENT_SCHEDULE, "areaID", $companyID),
            "classifications" => $this->getCatalogList(self::COMPONENT_SCHEDULE, "classID", $companyID),
            "priorities"      => $this->getCatalogList(self::COMPONENT_SCHEDULE, "priorityID", $companyID),
            "lineStatuses"    => $this->getCatalogList(self::COMPONENT_SCHEDULE_DETAIL, "catalogStatusID", $companyID)
        );

        $this->catalogCache[$companyID] = $result;
        return $result;
    }

    /**
     * Items de un catalogo en formato [{catalogItemID,name}] (vacio si no esta configurado).
     * @param string $table
     * @param string $field
     * @param int    $companyID
     * @return array
     */
    function getCatalogList($table, $field, $companyID)
    {
        $result = array();
        try {
            $core_web_catalog = new core_web_catalog();
            $objList          = $core_web_catalog->getCatalogAllItem($table, $field, $companyID);
            if ($objList) {
                foreach ($objList as $objItem) {
                    if ($objItem)
                        $result[] = array("catalogItemID" => (int)$objItem->catalogItemID, "name" => (string)$objItem->name);
                }
            }
        } catch (\Exception $ex) {
            //Catalogo no configurado: lista vacia
        }
        return $result;
    }

    /**
     * catalogItemID de un estado de linea por nombre (PENDIENTE, ENTREGADO, VENCIDO).
     * @param int    $companyID
     * @param string $name
     * @return int 0 si no existe
     */
    function getLineStatusIDByName($companyID, $name)
    {
        $catalogs = $this->getCatalogs($companyID);
        foreach ($catalogs["lineStatuses"] as $item) {
            if (strtoupper(trim($item["name"])) == strtoupper($name))
                return (int)$item["catalogItemID"];
        }
        return 0;
    }

    /**
     * Nombre de un item de catalogo.
     * @param int $catalogItemID
     * @return string
     */
    function getCatalogItemName($catalogItemID)
    {
        if ((int)$catalogItemID <= 0)
            return "";

        $Catalog_Item_Model = new Catalog_Item_Model();
        $objItem            = $Catalog_Item_Model->get_rowByCatalogItemID((int)$catalogItemID);
        return $objItem ? (string)$objItem->name : "";
    }

    /**
     * Nombre legible de la entidad del cronograma.
     * CLIENTE / EMPLEADO / PROVEEDOR: tb_naturales (nombre y apellido) o tb_legal (nombre comercial).
     * ACTIVO: tb_fixed_assent (codigo - nombre).
     * @param int    $companyID
     * @param string $type CLIENTE|EMPLEADO|PROVEEDOR|ACTIVO
     * @param int    $id   entityID o fixedAssentID
     * @return string vacio si no existe
     */
    function getEntityName($companyID, $type, $id)
    {
        $type = strtoupper(trim((string)$type));
        $id   = (int)$id;
        if ($id <= 0)
            return "";

        if ($type == self::ENTITY_ACTIVO) {
            $Fixed_Assent_Model = new Fixed_Assent_Model();
            $objAssent          = $Fixed_Assent_Model->get_rowByPK($companyID, 0, $id);
            if (!$objAssent)
                return "";

            return trim(trim((string)$objAssent->fixedAssentCode) . " - " . trim((string)$objAssent->name), " -");
        }

        $Natural_Model = new Natural_Model();
        $objNatural    = $Natural_Model->get_rowByEntityID($companyID, $id);
        if ($objNatural)
            return trim($objNatural->firstName . " " . $objNatural->lastName);

        $Entity_Model = new Entity_Model();
        $objEntity    = $Entity_Model->get_rowByEntity($companyID, $id);
        if (!$objEntity)
            return "";

        $Legal_Model = new Legal_Model();
        $objLegal    = $Legal_Model->get_rowByPK($companyID, $objEntity->branchID, $id);
        if (!$objLegal)
            return "";

        return trim((string)($objLegal->comercialName != "" ? $objLegal->comercialName : $objLegal->legalName));
    }

    /**
     * Cabecera del cronograma con nombres (estado, tipo, clasificacion, prioridad y entidad).
     * @param int $companyID
     * @param int $transactionID
     * @param int $transactionMasterID
     * @return array
     */
    function getScheduleHeader($companyID, $transactionID, $transactionMasterID)
    {
        $Transaction_Master_Model      = new Transaction_Master_Model();
        $Transaction_Master_Info_Model = new Transaction_Master_Info_Model();

        $objTM = $Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
        if (!$objTM)
            throw new \Exception("NO SE ENCONTRO EL CRONOGRAMA");

        $objInfo    = $Transaction_Master_Info_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
        $entityType = strtoupper(trim((string)$objTM->reference4));
        $entityID   = $entityType == self::ENTITY_ACTIVO ? (int)$objTM->entityIDSecondary : (int)$objTM->entityID;
        $entityName = $objInfo && trim((string)$objInfo->referenceClientName) != "" ? (string)$objInfo->referenceClientName : $this->getEntityName($companyID, $entityType, $entityID);

        return array(
            "companyID"           => (int)$objTM->companyID,
            "transactionID"       => (int)$objTM->transactionID,
            "transactionMasterID" => (int)$objTM->transactionMasterID,
            "transactionNumber"   => (string)$objTM->transactionNumber,
            "statusID"            => (int)$objTM->statusID,
            "statusName"          => (string)$objTM->workflowStageName,
            "transactionOn"       => empty($objTM->transactionOn) ? "" : substr((string)$objTM->transactionOn, 0, 10),
            "title"               => (string)$objTM->reference1,
            "objective"           => (string)$objTM->reference2,
            "process"             => (string)$objTM->reference3,
            "entityType"          => $entityType,
            "entityID"            => $entityID,
            "entityName"          => $entityName,
            "description"         => (string)$objTM->descriptionReference,
            "comment"             => (string)$objTM->note,
            "areaID"              => (int)$objTM->areaID,
            "classID"             => (int)$objTM->classID,
            "priorityID"          => (int)$objTM->priorityID,
            "typeName"            => $this->getCatalogItemName($objTM->areaID),
            "classificationName"  => $this->getCatalogItemName($objTM->classID),
            "priorityName"        => $this->getCatalogItemName($objTM->priorityID),
            "isTemplate"          => (int)$objTM->isTemplate,
            "nextVisit"           => empty($objTM->nextVisit) ? "" : substr((string)$objTM->nextVisit, 0, 16),
            "createdBy"           => (int)$objTM->createdBy
        );
    }

    /**
     * Detalle del cronograma agrupado (lineas AGENDA con sus productos).
     * @param int  $companyID
     * @param int  $transactionID
     * @param int  $transactionMasterID
     * @param bool $asCopy true = para copiar desde plantilla (uids nuevos, sin estado ni resultado).
     * @return array
     */
    function getScheduleTree($companyID, $transactionID, $transactionMasterID, $asCopy = false)
    {
        $Transaction_Master_Detail_Model = new Transaction_Master_Detail_Model();
        $rows                            = $Transaction_Master_Detail_Model->get_rowScheduleByTransaction($companyID, $transactionID, $transactionMasterID);
        $pendingID                       = $asCopy ? $this->getLineStatusIDByName($companyID, self::LINE_PENDIENTE) : 0;
        return $this->buildTree($rows ? $rows : array(), date("Y-m-d H:i:00"), $asCopy, $pendingID);
    }

    /*********************************************************************/
    /* Alta / edicion                                                    */
    /*********************************************************************/

    /**
     * Valida y normaliza los datos de la cabecera y del detalle.
     * @param int   $companyID
     * @param array $param Ver saveJson (title, objective, process, entityType, entityID, description,
     *                     comment, areaID, classID, priorityID, isTemplate, transactionOn, detailJson)
     * @return array $param normalizado con 'entityName' calculado y 'lines' (detalle parseado).
     */
    function validateSchedule($companyID, $param)
    {
        $catalogs = $this->getCatalogs($companyID);

        $param["title"]         = $this->text($param, "title");
        $param["objective"]     = $this->text($param, "objective");
        $param["process"]       = $this->text($param, "process");
        $param["description"]   = $this->text($param, "description");
        $param["comment"]       = $this->text($param, "comment");
        $param["entityType"]    = strtoupper($this->text($param, "entityType"));
        $param["entityID"]      = (int)(isset($param["entityID"]) ? $param["entityID"] : 0);
        $param["areaID"]        = (int)(isset($param["areaID"]) ? $param["areaID"] : 0);
        $param["classID"]       = (int)(isset($param["classID"]) ? $param["classID"] : 0);
        $param["priorityID"]    = (int)(isset($param["priorityID"]) ? $param["priorityID"] : 0);
        $param["isTemplate"]    = !empty($param["isTemplate"]) && $param["isTemplate"] !== "false" && $param["isTemplate"] !== "0" ? 1 : 0;
        $transactionOn          = $this->text($param, "transactionOn");

        if ($param["title"] == "")
            throw new \Exception("EL TITULO ES OBLIGATORIO");
        $this->validateLength($param["title"], self::MAX_HEADER_TITLE, "EL TITULO");
        $this->validateLength($param["objective"], self::MAX_HEADER_OBJECTIVE, "EL OBJETIVO");
        $this->validateLength($param["process"], self::MAX_HEADER_PROCESS, "EL PROCESO");
        $this->validateLength($param["description"], self::MAX_HEADER_DESCRIPTION, "LA DESCRIPCION");
        $this->validateLength($param["comment"], self::MAX_HEADER_COMMENT, "EL COMENTARIO");

        if (!in_array($param["entityType"], self::ENTITY_TYPES))
            throw new \Exception("EL TIPO DE ENTIDAD NO ES VALIDO");

        if ($param["entityID"] <= 0)
            throw new \Exception("LA ENTIDAD ES OBLIGATORIA");

        $param["entityName"] = $this->getEntityName($companyID, $param["entityType"], $param["entityID"]);
        if ($param["entityName"] == "")
            throw new \Exception("LA ENTIDAD SELECCIONADA NO EXISTE");

        if (!$this->existsInCatalog($catalogs["types"], $param["areaID"]))
            throw new \Exception("EL TIPO ES OBLIGATORIO");

        if ($param["classID"] > 0 && !$this->existsInCatalog($catalogs["classifications"], $param["classID"]))
            throw new \Exception("LA CLASIFICACION NO ES VALIDA");

        if ($param["priorityID"] > 0 && !$this->existsInCatalog($catalogs["priorities"], $param["priorityID"]))
            throw new \Exception("LA PRIORIDAD NO ES VALIDA");

        $date = \DateTime::createFromFormat("!Y-m-d", substr($transactionOn, 0, 10));
        if ($transactionOn == "")
            $param["transactionOn"] = date("Y-m-d");
        else if (!$date || $date->format("Y-m-d") != substr($transactionOn, 0, 10))
            throw new \Exception("LA FECHA DE REGISTRO NO ES VALIDA");
        else
            $param["transactionOn"] = $date->format("Y-m-d");

        $param["lines"] = $this->parseDetail($companyID, isset($param["detailJson"]) ? $param["detailJson"] : "[]");
        return $param;
    }

    /**
     * Parsea y valida el detailJson (lineas de agenda con productos).
     * @param int          $companyID
     * @param string|array $detailJson
     * @return array Lineas normalizadas: uid, expirationDate, objective, tasks, comment, result, statusID, products[]
     */
    function parseDetail($companyID, $detailJson)
    {
        $list = is_array($detailJson) ? $detailJson : json_decode((string)$detailJson, true);
        if ($list === null && trim((string)$detailJson) != "")
            throw new \Exception("EL DETALLE DE LA AGENDA NO ES UN JSON VALIDO");

        $catalogs   = $this->getCatalogs($companyID);
        $pendingID  = $this->getLineStatusIDByName($companyID, self::LINE_PENDIENTE);
        $Item_Model = new Item_Model();
        $lines      = array();
        $uids       = array();

        foreach ((array)$list as $index => $line) {
            $line   = (array)$line;
            $number = $index + 1;
            $uid    = $this->text($line, "uid");
            if ($uid == "" || isset($uids[$uid]))
                $uid = $this->newUid($index);
            $this->validateLength($uid, self::MAX_LINE_UID, "EL IDENTIFICADOR DE LA LINEA " . $number);
            $uids[$uid] = true;

            $dateText = substr($this->text($line, "date"), 0, 10);
            $timeText = substr($this->text($line, "time"), 0, 5);
            if ($timeText == "")
                $timeText = "00:00";

            $dateTime = \DateTime::createFromFormat("!Y-m-d H:i", $dateText . " " . $timeText);
            if (!$dateTime || $dateTime->format("Y-m-d H:i") != $dateText . " " . $timeText)
                throw new \Exception("LA FECHA U HORA DE LA LINEA " . $number . " NO ES VALIDA");

            $objective = $this->text($line, "objective");
            $tasks     = $this->text($line, "tasks");
            $comment   = $this->text($line, "comment");
            $result    = $this->text($line, "result");
            $this->validateLength($objective, self::MAX_LINE_OBJECTIVE, "EL OBJETIVO DE LA LINEA " . $number);
            $this->validateLength($tasks, self::MAX_LINE_TASKS, "LAS TAREAS DE LA LINEA " . $number);
            $this->validateLength($comment, self::MAX_LINE_COMMENT, "EL COMENTARIO DE LA LINEA " . $number);
            $this->validateLength($result, self::MAX_LINE_RESULT, "EL RESULTADO DE LA LINEA " . $number);

            $statusID = (int)(isset($line["statusID"]) ? $line["statusID"] : 0);
            if ($statusID <= 0)
                $statusID = $pendingID;
            if (count($catalogs["lineStatuses"]) > 0 && !$this->existsInCatalog($catalogs["lineStatuses"], $statusID))
                throw new \Exception("EL ESTADO DE LA LINEA " . $number . " NO ES VALIDO");

            $products = array();
            foreach ((array)(isset($line["products"]) ? $line["products"] : array()) as $product) {
                $product  = (array)$product;
                $itemID   = (int)(isset($product["itemID"]) ? $product["itemID"] : 0);
                $quantity = round((float)(isset($product["quantity"]) ? $product["quantity"] : 0), 4);
                if ($itemID <= 0)
                    throw new \Exception("HAY UN PRODUCTO SIN SELECCIONAR EN LA LINEA " . $number);
                if ($quantity <= 0)
                    throw new \Exception("LA CANTIDAD DE LOS PRODUCTOS DE LA LINEA " . $number . " DEBE SER MAYOR A 0");

                $objItem = $Item_Model->get_rowByPK($companyID, $itemID);
                if (!$objItem)
                    throw new \Exception("EL PRODUCTO " . $itemID . " DE LA LINEA " . $number . " NO EXISTE");

                $products[] = array(
                    "itemID"   => $itemID,
                    "itemName" => mb_substr((string)$objItem->name, 0, self::MAX_ITEM_NAME),
                    "quantity" => $quantity
                );
            }

            $lines[] = array(
                "uid"            => $uid,
                "expirationDate" => $dateTime->format("Y-m-d H:i:00"),
                "objective"      => $objective,
                "tasks"          => $tasks,
                "comment"        => $comment,
                "result"         => $result,
                "statusID"       => $statusID,
                "products"       => $products
            );
        }

        return $lines;
    }

    /**
     * Crea un cronograma (cabecera, info y detalle). Debe llamarse dentro de una transaccion abierta.
     * @param array $dataSession
     * @param array $param Ver validateSchedule (+ statusID: 0 = primer estado inicial).
     * @return array ['transactionID','transactionMasterID','transactionNumber']
     */
    function createSchedule($dataSession, $param)
    {
        $Transaction_Master_Model      = new Transaction_Master_Model();
        $Transaction_Master_Info_Model = new Transaction_Master_Info_Model();
        $core_web_tools                = new core_web_tools();
        $core_web_counter              = new core_web_counter();
        $core_web_transaction          = new core_web_transaction();
        $core_web_currency             = new core_web_currency();
        $core_web_workflow             = new core_web_workflow();
        $core_web_auditoria            = new core_web_auditoria();
        $companyID                     = $dataSession["user"]->companyID;
        $branchID                      = $dataSession["user"]->branchID;
        $roleID                        = $dataSession["role"]->roleID;

        $param         = $this->validateSchedule($companyID, $param);
        $transactionID = $this->getTransactionIDSchedule($companyID);
        $objComponent  = $core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_SCHEDULE);
        if (!$objComponent)
            throw new \Exception("EL COMPONENTE '" . self::COMPONENT_SCHEDULE . "' NO EXISTE...");

        //Estado: debe ser uno de los estados iniciales del workflow (DETENIDO)
        $objListInit = $core_web_workflow->getWorkflowInitStage(self::COMPONENT_SCHEDULE, "statusID", $companyID, $branchID, $roleID);
        $statusID    = (int)(isset($param["statusID"]) ? $param["statusID"] : 0);
        $statusValid = 0;
        if ($objListInit) {
            foreach ($objListInit as $objStage) {
                if (!$objStage)
                    continue;
                if ($statusValid == 0)
                    $statusValid = (int)$objStage->workflowStageID;
                if ((int)$objStage->workflowStageID == $statusID)
                    $statusValid = $statusID;
            }
        }
        if ($statusValid <= 0)
            throw new \Exception("NO EXISTE EL ESTADO INICIAL DEL CRONOGRAMA O EL ROL NO TIENE PERMISO");

        $objCurrency  = $core_web_currency->getCurrencyDefault($companyID);
        $objCurrency2 = $core_web_currency->getCurrencyExternal($companyID);
        $isActivo     = $param["entityType"] == self::ENTITY_ACTIVO;
        $pendingID    = $this->getLineStatusIDByName($companyID, self::LINE_PENDIENTE);

        $objTM                         = array();
        $objTM["companyID"]            = $companyID;
        $objTM["transactionID"]        = $transactionID;
        $objTM["branchID"]             = $branchID;
        $objTM["transactionNumber"]    = $core_web_counter->goNextNumber($companyID, $branchID, self::COMPONENT_SCHEDULE, 0);
        $objTM["transactionCausalID"]  = $core_web_transaction->getDefaultCausalID($companyID, $transactionID);
        $objTM["entityID"]             = $isActivo ? 0 : $param["entityID"];
        $objTM["entityIDSecondary"]    = $isActivo ? $param["entityID"] : 0;
        $objTM["transactionOn"]        = $param["transactionOn"];
        $objTM["statusIDChangeOn"]     = date("Y-m-d H:i:s");
        $objTM["componentID"]          = $objComponent->componentID;
        $objTM["note"]                 = $param["comment"];
        $objTM["sign"]                 = 0;
        $objTM["currencyID"]           = $objCurrency ? $objCurrency->currencyID : null;
        $objTM["currencyID2"]          = $objCurrency2 ? $objCurrency2->currencyID : null;
        $objTM["exchangeRate"]         = 1;
        $objTM["reference1"]           = $param["title"];
        $objTM["reference2"]           = $param["objective"];
        $objTM["reference3"]           = $param["process"];
        $objTM["reference4"]           = $param["entityType"];
        $objTM["descriptionReference"] = $param["description"];
        $objTM["statusID"]             = $statusValid;
        $objTM["amount"]               = 0;
        $objTM["tax1"]                 = 0;
        $objTM["tax2"]                 = 0;
        $objTM["tax3"]                 = 0;
        $objTM["tax4"]                 = 0;
        $objTM["discount"]             = 0;
        $objTM["subAmount"]            = 0;
        $objTM["isApplied"]            = 0;
        $objTM["journalEntryID"]       = 0;
        $objTM["areaID"]               = $param["areaID"];
        $objTM["classID"]              = $param["classID"] > 0 ? $param["classID"] : null;
        $objTM["priorityID"]           = $param["priorityID"] > 0 ? $param["priorityID"] : null;
        $objTM["sourceWarehouseID"]    = null;
        $objTM["targetWarehouseID"]    = null;
        $objTM["isTemplate"]           = $param["isTemplate"];
        $objTM["nextVisit"]            = $this->calcNextVisit($param["lines"], $pendingID);
        $objTM["isActive"]             = 1;
        $core_web_auditoria->setAuditCreated($objTM, $dataSession, \Config\Services::request());

        $transactionMasterID = $Transaction_Master_Model->insert_app_posme($objTM);

        $objInfo                              = array();
        $objInfo["companyID"]                 = $companyID;
        $objInfo["transactionID"]             = $transactionID;
        $objInfo["transactionMasterID"]       = $transactionMasterID;
        $objInfo["zoneID"]                    = 0;
        $objInfo["mesaID"]                    = 0;
        $objInfo["routeID"]                   = 0;
        $objInfo["referenceClientName"]       = mb_substr($param["entityName"], 0, 250);
        $objInfo["referenceClientIdentifier"] = "";
        $Transaction_Master_Info_Model->insert_app_posme($objInfo);

        $this->saveAgenda($companyID, $transactionID, $transactionMasterID, $param["lines"]);

        return array(
            "transactionID"       => (int)$transactionID,
            "transactionMasterID" => (int)$transactionMasterID,
            "transactionNumber"   => $objTM["transactionNumber"]
        );
    }

    /**
     * Actualiza un cronograma. Solo si el estado actual es editable (total o parcial);
     * el nuevo estado debe ser el actual o uno de sus destinos. Debe llamarse dentro de una transaccion abierta.
     * @param array $dataSession
     * @param int   $transactionID
     * @param int   $transactionMasterID
     * @param array $param Ver validateSchedule (+ statusID).
     * @return array ['transactionID','transactionMasterID','transactionNumber']
     */
    function updateSchedule($dataSession, $transactionID, $transactionMasterID, $param)
    {
        $Transaction_Master_Model      = new Transaction_Master_Model();
        $Transaction_Master_Info_Model = new Transaction_Master_Info_Model();
        $core_web_workflow             = new core_web_workflow();
        $core_web_auditoria            = new core_web_auditoria();
        $companyID                     = $dataSession["user"]->companyID;
        $branchID                      = $dataSession["user"]->branchID;
        $roleID                        = $dataSession["role"]->roleID;

        $objTM = $Transaction_Master_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
        if (!$objTM)
            throw new \Exception("NO SE ENCONTRO EL CRONOGRAMA");

        $editable = $core_web_workflow->validateWorkflowStage(self::COMPONENT_SCHEDULE, "statusID", $objTM->statusID, COMMAND_EDITABLE_TOTAL, $companyID, $branchID, $roleID)
            || $core_web_workflow->validateWorkflowStage(self::COMPONENT_SCHEDULE, "statusID", $objTM->statusID, COMMAND_EDITABLE, $companyID, $branchID, $roleID);
        if (!$editable)
            throw new \Exception(NOT_WORKFLOW_EDIT);

        //Nuevo estado: el actual o uno de los destinos permitidos para el rol
        $newStatusID = (int)(isset($param["statusID"]) ? $param["statusID"] : 0);
        if ($newStatusID <= 0)
            $newStatusID = (int)$objTM->statusID;

        $validStatus = false;
        $objList     = $core_web_workflow->getWorkflowStageByStageInitIncludeCurrent(self::COMPONENT_SCHEDULE, "statusID", $objTM->statusID, $companyID, $branchID, $roleID);
        foreach ((array)$objList as $objStage) {
            if ($objStage && (int)$objStage->workflowStageID == $newStatusID)
                $validStatus = true;
        }
        if (!$validStatus)
            throw new \Exception("EL ESTADO SELECCIONADO NO ES VALIDO PARA EL CRONOGRAMA");

        $param     = $this->validateSchedule($companyID, $param);
        $isActivo  = $param["entityType"] == self::ENTITY_ACTIVO;
        $pendingID = $this->getLineStatusIDByName($companyID, self::LINE_PENDIENTE);

        $objUpdate                         = array();
        $objUpdate["entityID"]             = $isActivo ? 0 : $param["entityID"];
        $objUpdate["entityIDSecondary"]    = $isActivo ? $param["entityID"] : 0;
        $objUpdate["transactionOn"]        = $param["transactionOn"];
        $objUpdate["note"]                 = $param["comment"];
        $objUpdate["reference1"]           = $param["title"];
        $objUpdate["reference2"]           = $param["objective"];
        $objUpdate["reference3"]           = $param["process"];
        $objUpdate["reference4"]           = $param["entityType"];
        $objUpdate["descriptionReference"] = $param["description"];
        $objUpdate["areaID"]               = $param["areaID"];
        $objUpdate["classID"]              = $param["classID"] > 0 ? $param["classID"] : null;
        $objUpdate["priorityID"]           = $param["priorityID"] > 0 ? $param["priorityID"] : null;
        $objUpdate["isTemplate"]           = $param["isTemplate"];
        $objUpdate["nextVisit"]            = $this->calcNextVisit($param["lines"], $pendingID);
        if ($newStatusID != (int)$objTM->statusID) {
            $objUpdate["statusID"]         = $newStatusID;
            $objUpdate["statusIDChangeOn"] = date("Y-m-d H:i:s");
        }
        $Transaction_Master_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, $objUpdate);

        $objInfo = $Transaction_Master_Info_Model->get_rowByPK($companyID, $transactionID, $transactionMasterID);
        if ($objInfo) {
            $Transaction_Master_Info_Model->update_app_posme($companyID, $transactionID, $transactionMasterID, array(
                "referenceClientName" => mb_substr($param["entityName"], 0, 250)
            ));
        } else {
            $Transaction_Master_Info_Model->insert_app_posme(array(
                "companyID"                 => $companyID,
                "transactionID"             => $transactionID,
                "transactionMasterID"       => $transactionMasterID,
                "zoneID"                    => 0,
                "mesaID"                    => 0,
                "routeID"                   => 0,
                "referenceClientName"       => mb_substr($param["entityName"], 0, 250),
                "referenceClientIdentifier" => ""
            ));
        }

        $this->saveAgenda($companyID, $transactionID, $transactionMasterID, $param["lines"]);

        return array(
            "transactionID"       => (int)$transactionID,
            "transactionMasterID" => (int)$transactionMasterID,
            "transactionNumber"   => (string)$objTM->transactionNumber
        );
    }

    /**
     * Guarda el detalle: inactiva todo el detalle del cronograma y reinserta las filas AGENDA y PRODUCTO.
     * Debe llamarse dentro de una transaccion abierta.
     * @param int   $companyID
     * @param int   $transactionID
     * @param int   $transactionMasterID
     * @param array $lines Lineas normalizadas por parseDetail.
     * @return int Cantidad de filas insertadas.
     */
    function saveAgenda($companyID, $transactionID, $transactionMasterID, $lines)
    {
        $Transaction_Master_Detail_Model = new Transaction_Master_Detail_Model();
        $core_web_tools                  = new core_web_tools();

        $objComponentDetail = $core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_SCHEDULE_DETAIL);
        if (!$objComponentDetail)
            throw new \Exception("EL COMPONENTE '" . self::COMPONENT_SCHEDULE_DETAIL . "' NO EXISTE...");

        $objComponentItem = $core_web_tools->getComponentIDBy_ComponentName(self::COMPONENT_ITEM);
        if (!$objComponentItem)
            throw new \Exception("EL COMPONENTE '" . self::COMPONENT_ITEM . "' NO EXISTE...");

        $Transaction_Master_Detail_Model->deleteWhereTM($companyID, $transactionID, $transactionMasterID);

        $count = 0;
        foreach ((array)$lines as $line) {
            $objTMD                           = $this->emptyDetailRow($companyID, $transactionID, $transactionMasterID);
            $objTMD["componentID"]            = $objComponentDetail->componentID;
            $objTMD["componentItemID"]        = 0;
            $objTMD["reference3"]             = self::ROW_AGENDA;
            $objTMD["expirationDate"]         = $line["expirationDate"];
            $objTMD["reference1"]             = $line["objective"];
            $objTMD["itemNameDescriptionLog"] = $line["tasks"];
            $objTMD["descriptionReference"]   = $line["comment"];
            $objTMD["reference5"]             = $line["result"];
            $objTMD["catalogStatusID"]        = $line["statusID"];
            $objTMD["reference6"]             = $line["uid"];
            $objTMD["quantity"]               = 0;
            $Transaction_Master_Detail_Model->insert_app_posme($objTMD);
            $count++;

            foreach ($line["products"] as $product) {
                $objTMD                    = $this->emptyDetailRow($companyID, $transactionID, $transactionMasterID);
                $objTMD["componentID"]     = $objComponentItem->componentID;
                $objTMD["componentItemID"] = $product["itemID"];
                $objTMD["reference3"]      = self::ROW_PRODUCT;
                $objTMD["quantity"]        = $product["quantity"];
                $objTMD["skuQuantityBySku"] = $product["quantity"];
                $objTMD["itemNameLog"]     = $product["itemName"];
                $objTMD["reference6"]      = $line["uid"];
                $Transaction_Master_Detail_Model->insert_app_posme($objTMD);
                $count++;
            }
        }

        return $count;
    }

    /*********************************************************************/
    /* Expediente                                                        */
    /*********************************************************************/

    /**
     * Expediente de una entidad: resumen, linea de tiempo, resultados y productos suministrados.
     * @param int    $companyID
     * @param string $entityType CLIENTE|EMPLEADO|PROVEEDOR|ACTIVO
     * @param int    $entityID
     * @param string $dateStart  Y-m-d (vacio = hoy - 12 meses)
     * @param string $dateEnd    Y-m-d (vacio = hoy)
     * @return array ['entity','summary','timeline','results','products','dateStart','dateEnd']
     */
    function getRecordByEntity($companyID, $entityType, $entityID, $dateStart, $dateEnd)
    {
        $Transaction_Master_Model        = new Transaction_Master_Model();
        $Transaction_Master_Detail_Model = new Transaction_Master_Detail_Model();

        $entityType = strtoupper(trim((string)$entityType));
        $entityID   = (int)$entityID;
        if (!in_array($entityType, self::ENTITY_TYPES))
            throw new \Exception("EL TIPO DE ENTIDAD NO ES VALIDO");
        if ($entityID <= 0)
            throw new \Exception("LA ENTIDAD ES OBLIGATORIA");

        $dateEnd   = $this->normalizeDate($dateEnd, date("Y-m-d"));
        $dateStart = $this->normalizeDate($dateStart, date("Y-m-d", strtotime("-12 months", strtotime($dateEnd))));
        if ($dateStart > $dateEnd)
            throw new \Exception("LA FECHA INICIAL NO PUEDE SER MAYOR A LA FINAL");

        $transactionID = $this->getTransactionIDSchedule($companyID);
        $now           = date("Y-m-d H:i:00");
        $objHeaders    = $Transaction_Master_Model->get_rowScheduleByEntity($companyID, $transactionID, $entityType, $entityID, $dateStart, $dateEnd);
        $objHeaders    = $objHeaders ? $objHeaders : array();

        $headersByID = array();
        $summary     = array(
            "schedules"  => count($objHeaders),
            "inProgress" => 0,
            "finished"   => 0,
            "delivered"  => 0,
            "pending"    => 0,
            "expired"    => 0,
            "lastDate"   => "",
            "nextDate"   => ""
        );
        foreach ($objHeaders as $objHeader) {
            $headersByID[(int)$objHeader->transactionMasterID] = $objHeader;
            $stage = strtoupper(trim((string)$objHeader->statusName));
            if ($stage == self::STAGE_EN_PROGRESO)
                $summary["inProgress"]++;
            if ($stage == self::STAGE_FINALIZADO)
                $summary["finished"]++;
        }

        $rows     = $Transaction_Master_Detail_Model->get_rowScheduleByTransactionList($companyID, $transactionID, array_keys($headersByID));
        $lines    = $this->buildTree($rows ? $rows : array(), $now);
        $timeline = array();
        $results  = array();
        $products = array();

        foreach ($lines as $line) {
            $objHeader = $headersByID[$line["transactionMasterID"]];
            $dateTime  = $line["date"] == "" ? "" : $line["date"] . " " . $line["time"];

            if ($line["statusVisual"] == self::LINE_ENTREGADO)
                $summary["delivered"]++;
            else if ($line["statusVisual"] == self::LINE_VENCIDO)
                $summary["expired"]++;
            else if ($line["statusVisual"] == self::LINE_PENDIENTE)
                $summary["pending"]++;

            //Ultima fecha atendida/pasada y proxima fecha pendiente
            if ($dateTime != "" && $dateTime . ":00" <= $now && $dateTime > $summary["lastDate"])
                $summary["lastDate"] = $dateTime;
            if ($dateTime != "" && $line["statusVisual"] == self::LINE_PENDIENTE && ($summary["nextDate"] == "" || $dateTime < $summary["nextDate"]))
                $summary["nextDate"] = $dateTime;

            $item = array(
                "date"                => $line["date"],
                "time"                => $line["time"],
                "transactionMasterID" => $line["transactionMasterID"],
                "transactionID"       => (int)$objHeader->transactionID,
                "transactionNumber"   => (string)$objHeader->transactionNumber,
                "title"               => (string)$objHeader->reference1,
                "typeName"            => (string)$objHeader->typeName,
                "areaID"              => (int)$objHeader->areaID,
                "objective"           => $line["objective"],
                "tasks"               => $line["tasks"],
                "comment"             => $line["comment"],
                "result"              => $line["result"],
                "statusName"          => $line["statusName"],
                "statusVisual"        => $line["statusVisual"],
                "products"            => array()
            );

            foreach ($line["products"] as $product) {
                $item["products"][] = array("itemID" => $product["itemID"], "itemName" => $product["itemName"], "quantity" => $product["quantity"]);

                $key = $product["itemID"];
                if (!isset($products[$key]))
                    $products[$key] = array("itemID" => $product["itemID"], "itemName" => $product["itemName"], "quantity" => 0);
                $products[$key]["quantity"] = $products[$key]["quantity"] + (float)$product["quantity"];
            }

            $timeline[] = $item;
            if (trim($line["result"]) != "")
                $results[] = $item;
        }

        //Linea de tiempo descendente (lo mas reciente primero)
        usort($timeline, function ($a, $b) {
            return strcmp($b["date"] . " " . $b["time"], $a["date"] . " " . $a["time"]);
        });
        usort($results, function ($a, $b) {
            return strcmp($b["date"] . " " . $b["time"], $a["date"] . " " . $a["time"]);
        });

        foreach ($products as $key => $product)
            $products[$key]["quantity"] = number_format($product["quantity"], 2, ".", "");

        return array(
            "entity"    => array(
                "type" => $entityType,
                "id"   => $entityID,
                "name" => $this->getEntityName($companyID, $entityType, $entityID)
            ),
            "summary"   => $summary,
            "timeline"  => $timeline,
            "results"   => $results,
            "products"  => array_values($products),
            "dateStart" => $dateStart,
            "dateEnd"   => $dateEnd
        );
    }

    /*********************************************************************/
    /* Etiquetas                                                         */
    /*********************************************************************/

    /**
     * Textos visibles personalizables por tipo de compania (getBehavio).
     * @param string $companyType $objCompany->type
     * @return array clave => texto
     */
    function getLabels($companyType)
    {
        $defaults = array(
            "scheduleTitle"       => "Cronograma",
            "scheduleTitlePlural" => "Cronogramas",
            "recordTitle"         => "Expediente",
            "labelTitle"          => "Título",
            "labelObjective"      => "Objetivo",
            "labelProcess"        => "Proceso",
            "labelDescription"    => "Descripción",
            "labelComment"        => "Comentario",
            "labelTasks"          => "Tareas",
            "labelResult"         => "Resultado / Diagnóstico",
            "labelProducts"       => "Productos a suministrar",
            "labelEntity"         => "Entidad",
            "labelType"           => "Tipo",
            "labelClassification" => "Clasificación",
            "labelPriority"       => "Prioridad"
        );

        $labels = array();
        foreach ($defaults as $key => $default)
            $labels[$key] = getBehavio($companyType, "app_sales_schedule", $key, $default);

        return $labels;
    }

    /*********************************************************************/
    /* Apoyo                                                             */
    /*********************************************************************/

    /**
     * Fila base de tb_transaction_master_detail sin montos ni inventario.
     */
    function emptyDetailRow($companyID, $transactionID, $transactionMasterID)
    {
        return array(
            "companyID"                  => $companyID,
            "transactionID"              => $transactionID,
            "transactionMasterID"        => $transactionMasterID,
            "componentID"                => 0,
            "componentItemID"            => 0,
            "promotionID"                => 0,
            "amount"                     => 0,
            "cost"                       => 0,
            "quantity"                   => 0,
            "discount"                   => 0,
            "unitaryAmount"              => 0,
            "tax1"                       => 0,
            "tax2"                       => 0,
            "tax3"                       => 0,
            "tax4"                       => 0,
            "unitaryCost"                => 0,
            "unitaryPrice"               => 0,
            "reference1"                 => "",
            "reference2"                 => "",
            "reference3"                 => "",
            "reference4"                 => "",
            "reference5"                 => "",
            "reference6"                 => "",
            "descriptionReference"       => "",
            "catalogStatusID"            => 0,
            "inventoryStatusID"          => 0,
            "isActive"                   => 1,
            "quantityStock"              => 0,
            "quantiryStockInTraffic"     => 0,
            "quantityStockUnaswared"     => 0,
            "remaingStock"               => 0,
            "expirationDate"             => null,
            "inventoryWarehouseSourceID" => null,
            "inventoryWarehouseTargetID" => null,
            "typePriceID"                => 0,
            "skuCatalogItemID"           => 0,
            "skuQuantity"                => 0,
            "skuQuantityBySku"           => 0,
            "skuFormatoDescription"      => "",
            "itemNameLog"                => "",
            "amountCommision"            => 0,
            "itemNameDescriptionLog"     => ""
        );
    }

    /**
     * Uid nuevo de linea (mismo formato que genera el cliente: letra + numeros).
     * @param int $index
     * @return string
     */
    function newUid($index = 0)
    {
        return "a" . str_replace(".", "", sprintf("%.4F", microtime(true))) . (int)$index . mt_rand(10, 99);
    }

    /**
     * Texto recortado de un arreglo de parametros ("" si no existe o es null).
     */
    function text($param, $key)
    {
        return isset($param[$key]) && !is_null($param[$key]) && !is_array($param[$key]) ? trim((string)$param[$key]) : "";
    }

    /**
     * Lanza excepcion si el texto supera el largo maximo.
     */
    function validateLength($text, $max, $fieldName)
    {
        if (mb_strlen((string)$text) > $max)
            throw new \Exception($fieldName . " NO PUEDE TENER MAS DE " . $max . " CARACTERES");
    }

    /**
     * Indica si un catalogItemID esta en la lista [{catalogItemID,name}].
     */
    function existsInCatalog($list, $catalogItemID)
    {
        foreach ((array)$list as $item) {
            if ((int)$item["catalogItemID"] == (int)$catalogItemID && (int)$catalogItemID > 0)
                return true;
        }
        return false;
    }

    /**
     * Fecha Y-m-d valida o el valor por defecto.
     */
    function normalizeDate($value, $default)
    {
        $text = substr(trim((string)$value), 0, 10);
        $date = \DateTime::createFromFormat("!Y-m-d", $text);
        if (!$date || $date->format("Y-m-d") !== $text)
            return $default;

        return $text;
    }

    /**
     * Convierte Y-m-d[ H:i[:s]] a timestamp; null si esta vacio o no es valido.
     */
    function toTimestamp($value)
    {
        $text = trim((string)$value);
        if ($text == "" || substr($text, 0, 10) == "0000-00-00")
            return null;

        $time = strtotime($text);
        return $time === false ? null : $time;
    }
}
