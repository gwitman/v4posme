<?php
//posme:2026-12-08
namespace App\Libraries;

use App\Models\Core\Company_Model;
use App\Models\Customer_Credit_Amortization_Model;
use App\Models\Public_Catalog_Detail_Model;
use App\Models\Public_Catalog_Model;

/**
 * CRON jobs de cobranza por WhatsApp (pantalla app_collection_cron, ejecutor app_notification::ejecutarJobCron).
 *
 * Almacenamiento (sin tablas nuevas): catalogo tb_public_catalog systemName CATALOG_SYSTEM_NAME (uno por flavor).
 * Detalle del job (parentCatalogDetailID NULL):
 *  name = nombre de sistema, display = nombre visible, sequence = orden, ratio = version del JSON,
 *  description = {"schedule":{...},"params":{tipo:{...}}},
 *  reference1 = URL registrada (con token), reference2 = CONFIGURADO | ACTIVO | BAJA, reference3 = jobId de cron-job.org,
 *  reference4 = "userID|Y-m-d H:i:s", reference5 = tipos csv, reference6 = lastRunKey (anti-duplicado por ranura),
 *  reference7 = resumen de la ultima ejecucion, reference8 = token (32 hex).
 * Plantillas: detalle hijo por tipo (parentCatalogDetailID = jobID, name = tipo, display = PLANTILLA,
 *  description = json_encode(texto) para que los emojis de 4 bytes queden como \uXXXX en columnas utf8).
 *
 * Tipos: registro HANDLERS (tipo => metodo). Para agregar un tipo nuevo se agrega su definicion en
 * getTypeDefinitions y su metodo handler; un tipo sin handler se registra en el log y se omite.
 * La API key de cron-job.org es CXC_ADVERTISING_CRONJOB_API_KEY y nunca se escribe en el log.
 */
class core_web_cron_job
{
    const CATALOG_SYSTEM_NAME       = 'tb_cxc_cron.job';
    const CATALOG_NAME              = 'CRON JOBS COBRANZA';
    const QUEUE_CATALOG_SYSTEM_NAME = 'tb_transaction_master_advertising.cron_job';
    const STATUS_CONFIGURED         = "CONFIGURADO";
    const STATUS_ACTIVE             = "ACTIVO";
    const STATUS_DOWN               = "BAJA";
    const JSON_VERSION              = "1";
    const TEMPLATE_DISPLAY          = "PLANTILLA";
    const EXECUTOR_PATH             = "/app_notification/ejecutarJobCron/job/";
    const TIMEZONE                  = "America/Managua";
    const MAX_JOBS                  = 20;
    const MIN_MINUTES               = 5;
    const MAX_DESCRIPTION           = 2000;
    const MAX_TEMPLATE              = 1000;
    const MAX_PREVIEW               = 20;
    const MAX_REFERENCE             = 255;
    const MINUTE_STEPS              = [5, 10, 15, 20, 30];
    const SCHEDULE_MODES            = ["daily", "hours", "minutes", "weekdays"];
    const TYPE_CUOTA                = "cuotaamortizacion";
    const TYPE_MEMBRESIA            = "membresia";

    //Registro tipo => metodo que arma los mensajes (extensible: fase 2 calendario, tareas, tallervisita)
    const HANDLERS = [
        "cuotaamortizacion" => "handlerCuotaAmortizacion",
        "membresia"         => "handlerMembresia"
    ];

    private $publicCatalogModel       = null;
    private $publicCatalogDetailModel = null;
    private $companyModel             = null;
    private $membership               = null;
    private $cronjobApi               = null;

    /*********************************************************************/
    /* Definiciones                                                      */
    /*********************************************************************/

    /**
     * Definicion de los tipos de job (parametros, variables de plantilla y plantilla por defecto).
     * @return array Lista [{code,label,params:[{key,label,type,min,max,default,options}],variables,defaultTemplate}]
     */
    function getTypeDefinitions()
    {
        return [
            [
                "code"            => self::TYPE_CUOTA,
                "label"           => "Cobranza: cuotas de crédito",
                "params"          => [
                    ["key" => "mode", "label" => "Cuotas a notificar", "type" => "select", "min" => null, "max" => null, "default" => "atrasada", "options" => ["atrasada", "porvencer"]],
                    ["key" => "minDaysLate", "label" => "Días de atraso mínimo", "type" => "int", "min" => 0, "max" => 3650, "default" => 1, "options" => []],
                    ["key" => "maxDaysLate", "label" => "Días de atraso máximo", "type" => "int", "min" => 0, "max" => 3650, "default" => 30, "options" => []],
                    ["key" => "onlyLate", "label" => "Solo clientes con cuotas vencidas", "type" => "bool", "min" => null, "max" => null, "default" => true, "options" => []],
                    ["key" => "daysBeforeDue", "label" => "Días antes del vencimiento", "type" => "int", "min" => 0, "max" => 60, "default" => 3, "options" => []],
                    ["key" => "everyDays", "label" => "Repetir cada N días de atraso", "type" => "int", "min" => 1, "max" => 365, "default" => 1, "options" => []],
                    ["key" => "maxPerRun", "label" => "Máximo de mensajes por ejecución", "type" => "int", "min" => 1, "max" => 1000, "default" => 200, "options" => []]
                ],
                "variables"       => ["cliente", "monto", "moneda", "fecha", "dias", "documentos", "codigo", "empresa"],
                "defaultTemplate" => implode("\n", [
                    "📌 Hola *{cliente}*",
                    "",
                    "{empresa} te recuerda que tenés cuotas pendientes por *{moneda} {monto}*.",
                    "📅 Fecha de la cuota: {fecha} ({dias} días)",
                    "📄 Documentos: {documentos}",
                    "",
                    "🆔 *Código de cliente:* {codigo}",
                    "",
                    "⚠️ *No respondas este mensaje*"
                ])
            ],
            [
                "code"            => self::TYPE_MEMBRESIA,
                "label"           => "Membresías por vencer / vencidas",
                "params"          => [
                    ["key" => "daysBefore", "label" => "Días antes del vencimiento", "type" => "int", "min" => 0, "max" => 60, "default" => 3, "options" => []],
                    ["key" => "expiredMaxDays", "label" => "Días máximos de vencida", "type" => "int", "min" => 0, "max" => 365, "default" => 0, "options" => []],
                    ["key" => "overdueEveryDays", "label" => "Repetir saldo vencido cada N días", "type" => "int", "min" => 1, "max" => 365, "default" => 3, "options" => []],
                    ["key" => "maxPerRun", "label" => "Máximo de mensajes por ejecución", "type" => "int", "min" => 1, "max" => 1000, "default" => 200, "options" => []]
                ],
                "variables"       => ["cliente", "fecha", "dias", "codigo", "empresa", "plan"],
                "defaultTemplate" => implode("\n", [
                    "📌 Hola *{cliente}*",
                    "",
                    "{empresa} te recuerda que tu membresía *{plan}* tiene fecha de pago el *{fecha}*.",
                    "",
                    "¡Te esperamos para seguir entrenando! 💪",
                    "",
                    "🆔 *Código de cliente:* {codigo}",
                    "",
                    "⚠️ *No respondas este mensaje*"
                ])
            ]
        ];
    }

    /**
     * Definicion de un tipo registrado.
     * @param string $code
     * @return array|null
     */
    function getTypeDefinition($code)
    {
        foreach ($this->getTypeDefinitions() as $definition) {
            if ($definition["code"] == $code) {
                return $definition;
            }
        }
        return null;
    }

    /*********************************************************************/
    /* Catalogo y lectura                                                */
    /*********************************************************************/

    /**
     * Catalogo de jobs (CATALOG_SYSTEM_NAME) del flavor de la empresa.
     * @param int  $companyID
     * @param bool $create true = lo crea si no existe
     * @return object|null {publicCatalogID, flavorID}
     */
    function getCatalog($companyID, $create)
    {
        $flavorID = $this->getCompanyFlavorID($companyID);
        $list     = $this->getPublicCatalogModel()->getBySystemNameAndFlavorID(self::CATALOG_SYSTEM_NAME, $flavorID);
        if ($list) {
            return (object) [
                "publicCatalogID" => (int) $list[0]->publicCatalogID,
                "flavorID"        => (int) $list[0]->flavorID
            ];
        }
        if (!$create) {
            return null;
        }

        $publicCatalogID = $this->getPublicCatalogModel()->insert([
            "name"        => self::CATALOG_NAME,
            "systemName"  => self::CATALOG_SYSTEM_NAME,
            "statusID"    => 0,
            "orden"       => 1,
            "description" => "Jobs de cron-job.org de app_collection_cron",
            "isActive"    => 1,
            "flavorID"    => $flavorID
        ]);
        if (!$publicCatalogID) {
            throw new \Exception("No se pudo crear el catálogo de CRON jobs de cobranza.");
        }
        return (object) [
            "publicCatalogID" => (int) $publicCatalogID,
            "flavorID"        => $flavorID
        ];
    }

    /**
     * Jobs configurados de la empresa (sin token visible), ordenados por sequence.
     * @param int $companyID
     * @return array Lista de Job
     */
    function getJobs($companyID)
    {
        $catalog = $this->getCatalog($companyID, false);
        if (!$catalog) {
            return [];
        }

        $parents  = [];
        $children = [];
        $rows     = $this->getPublicCatalogDetailModel()->get_rowsByCatalogID($catalog->publicCatalogID);
        foreach (($rows ? $rows : []) as $row) {
            $row = (object) $row;
            if ((string) $row->isActive !== "1" && (int) $row->isActive !== 1) {
                continue;
            }
            if (empty($row->parentCatalogDetailID)) {
                $parents[] = $row;
            } else {
                $children[(int) $row->parentCatalogDetailID][] = $row;
            }
        }

        usort($parents, function ($a, $b) {
            $order = (int) $a->sequence - (int) $b->sequence;
            return $order != 0 ? $order : (int) $a->publicCatalogDetailID - (int) $b->publicCatalogDetailID;
        });

        $jobs = [];
        foreach ($parents as $row) {
            $id     = (int) $row->publicCatalogDetailID;
            $jobs[] = $this->rowToJob($row, isset($children[$id]) ? $children[$id] : [], true);
        }
        return $jobs;
    }

    /**
     * Un job de la empresa.
     * @param int  $companyID
     * @param int  $jobID     publicCatalogDetailID
     * @param bool $maskToken true = URL con el token enmascarado
     * @return array Job
     */
    function getJob($companyID, $jobID, $maskToken = true)
    {
        $data = $this->getJobRow($companyID, $jobID);
        return $this->rowToJob($data["row"], $this->getTemplateRows($data["catalog"]->publicCatalogID, $jobID), $maskToken);
    }

    /**
     * Fila del job (detalle padre activo) y su catalogo; lanza excepcion si no existe.
     * @param int $companyID
     * @param int $jobID
     * @return array ['catalog' => object, 'row' => object]
     */
    function getJobRow($companyID, $jobID)
    {
        $jobID   = (int) $jobID;
        $catalog = $this->getCatalog($companyID, false);
        if (!$catalog || $jobID <= 0) {
            throw new \Exception("El job " . $jobID . " no existe.");
        }

        $row = $this->getPublicCatalogDetailModel()->get_rowByCatalogIDAndDetailID($catalog->publicCatalogID, $jobID);
        $row = $row ? (object) $row : null;
        if (!$row || (int) $row->isActive !== 1 || !empty($row->parentCatalogDetailID)) {
            throw new \Exception("El job " . $jobID . " no existe.");
        }
        return ["catalog" => $catalog, "row" => $row];
    }

    /*********************************************************************/
    /* Guardar / eliminar configuracion                                  */
    /*********************************************************************/

    /**
     * Crea o actualiza la configuracion de un job (jobID 0 = nuevo) y sus plantillas.
     * Al editar no cambia el nombre de sistema. Si el job esta ACTIVO y cambia el horario, los tipos
     * o el nombre, primero se actualiza en cron-job.org (si la API falla no se guarda nada).
     * @param int   $companyID
     * @param int   $userID
     * @param array $input Job sin status
     * @return array Job guardado
     */
    function saveJob($companyID, $userID, $input)
    {
        if (!is_array($input)) {
            throw new \Exception("Los datos del job no son válidos.");
        }

        $catalog = $this->getCatalog($companyID, true);
        $jobID   = (int) (isset($input["jobID"]) ? $input["jobID"] : 0);
        $model   = $this->getPublicCatalogDetailModel();
        $row     = null;

        if ($jobID > 0) {
            $row                 = $this->getJobRow($companyID, $jobID)["row"];
            $input["systemName"] = (string) $row->name;
        }

        $config      = $this->validateConfig($input);
        $description = json_encode(["schedule" => $config["schedule"], "params" => $config["params"]]);
        if ($description === false || strlen($description) > self::MAX_DESCRIPTION) {
            throw new \Exception("La configuración del job excede el tamaño permitido (" . self::MAX_DESCRIPTION . " caracteres).");
        }

        $templates = [];
        foreach ($config["types"] as $type) {
            $encoded = json_encode($config["templates"][$type]);
            if ($encoded === false || strlen($encoded) > self::MAX_DESCRIPTION) {
                throw new \Exception("La plantilla del tipo " . $type . " es demasiado larga.");
            }
            $templates[$type] = $encoded;
        }

        $data = [
            "display"     => $config["name"],
            "sequence"    => (string) $config["sequence"],
            "ratio"       => self::JSON_VERSION,
            "description" => $description,
            "reference5"  => implode(",", $config["types"])
        ];

        if ($row) {
            //Job activo: sincronizar cron-job.org antes de tocar la BD
            if (trim((string) $row->reference2) == self::STATUS_ACTIVE) {
                $previous = $this->rowToJob($row, [], false);
                $patch    = [];
                if ($this->buildSchedule($previous["schedule"]) != $this->buildSchedule($config["schedule"])) {
                    $patch["schedule"] = array_merge(["timezone" => self::TIMEZONE, "expiresAt" => 0], $this->buildSchedule($config["schedule"]));
                }
                if (!$this->sameTypeSet($previous["types"], $config["types"])) {
                    $url                = $this->buildUrl($row->name, $config["types"], (string) $row->reference8);
                    $patch["url"]       = $url;
                    $data["reference1"] = $url;
                }
                if ($previous["name"] != $config["name"]) {
                    $patch["title"] = $this->buildTitle($row->name, $config["name"]);
                }
                if (count($patch) > 0) {
                    $this->getCronjobApi()->updateJob($this->getApiKey($companyID), (int) $row->reference3, $patch);
                }
            }
        } else {
            if ($model->get_rowByCatalogIDAndNameActive($catalog->publicCatalogID, $config["systemName"])) {
                throw new \Exception("Ya existe un job con el nombre de sistema " . $config["systemName"] . ".");
            }
            if (count($this->getJobs($companyID)) >= self::MAX_JOBS) {
                throw new \Exception("Se alcanzó el máximo de " . self::MAX_JOBS . " jobs.");
            }
        }

        $db = db_connect();
        $db->transBegin();
        try {
            if ($row) {
                $model->update($jobID, $data);
            } else {
                $jobID = (int) $model->insert(array_merge($data, [
                    "publicCatalogID"       => $catalog->publicCatalogID,
                    "flavorID"              => $catalog->flavorID,
                    "name"                  => $config["systemName"],
                    "reference2"            => self::STATUS_CONFIGURED,
                    "reference4"            => (int) $userID . "|" . helper_getDateTime(),
                    "reference6"            => "",
                    "isActive"              => "1",
                    "parentCatalogDetailID" => null
                ]));
                if ($jobID <= 0) {
                    throw new \Exception("No se pudo registrar el job en la base de datos.");
                }
            }
            $this->saveTemplates($catalog, $jobID, $templates);
            $db->transCommit();
        } catch (\Throwable $ex) {
            $db->transRollback();
            throw $ex;
        }

        return $this->getJob($companyID, $jobID);
    }

    /**
     * Elimina (isActive = 0) un job y sus plantillas. Si esta ACTIVO primero lo borra de cron-job.org
     * (404 = ya no existia); si la API falla no se toca la BD.
     * @param int $companyID
     * @param int $jobID
     * @return bool
     */
    function deleteJobConfig($companyID, $jobID)
    {
        $data  = $this->getJobRow($companyID, $jobID);
        $row   = $data["row"];
        $model = $this->getPublicCatalogDetailModel();

        if (trim((string) $row->reference2) == self::STATUS_ACTIVE) {
            $this->getCronjobApi()->deleteJob($this->getApiKey($companyID), (int) $row->reference3);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $model->update((int) $row->publicCatalogDetailID, [
                "isActive"   => "0",
                "reference2" => self::STATUS_DOWN,
                "reference8" => ""
            ]);
            foreach ($this->getTemplateRows($data["catalog"]->publicCatalogID, $row->publicCatalogDetailID) as $child) {
                $model->update((int) $child->publicCatalogDetailID, ["isActive" => "0"]);
            }
            $db->transCommit();
        } catch (\Throwable $ex) {
            $db->transRollback();
            throw $ex;
        }
        return true;
    }

    /**
     * Valida y normaliza la configuracion recibida de la pantalla.
     * @param array $input {name, systemName, sequence, types, schedule, params, templates}
     * @return array {name, systemName, sequence, types, schedule, params, templates}
     */
    function validateConfig($input)
    {
        $name = trim((string) (isset($input["name"]) ? $input["name"] : ""));
        if (mb_strlen($name, "UTF-8") < 3 || mb_strlen($name, "UTF-8") > 100) {
            throw new \Exception("El nombre del job debe tener entre 3 y 100 caracteres.");
        }
        if (preg_match('/[\x{10000}-\x{10FFFF}]/u', $name)) {
            throw new \Exception("El nombre del job no puede contener emojis.");
        }

        $systemName = strtolower(trim((string) (isset($input["systemName"]) ? $input["systemName"] : "")));
        if (!preg_match('/^[a-z0-9_]{3,50}$/', $systemName)) {
            throw new \Exception("El nombre de sistema debe tener de 3 a 50 caracteres: letras minúsculas, números o guion bajo.");
        }
        //Son claves de los segmentos de la URL del ejecutor (helper_SegmentsValue)
        if (in_array($systemName, ["job", "token", "typejob", "dryrun"])) {
            throw new \Exception("El nombre de sistema " . $systemName . " está reservado.");
        }

        $types = $this->csvToTypes(isset($input["types"]) ? $input["types"] : []);
        if (count($types) <= 0) {
            throw new \Exception("Seleccione al menos un tipo de job.");
        }
        foreach ($types as $type) {
            if (!array_key_exists($type, self::HANDLERS) || !$this->getTypeDefinition($type)) {
                throw new \Exception("El tipo de job " . $type . " no está disponible.");
            }
        }

        $schedule  = $this->validateSchedule(isset($input["schedule"]) && is_array($input["schedule"]) ? $input["schedule"] : []);
        $params    = [];
        $templates = [];
        foreach ($types as $type) {
            $definition      = $this->getTypeDefinition($type);
            $inputParams     = isset($input["params"][$type]) && is_array($input["params"][$type]) ? $input["params"][$type] : [];
            $params[$type]   = $this->validateParams($definition, $inputParams);
            $template        = isset($input["templates"][$type]) ? trim((string) $input["templates"][$type]) : "";
            $template        = $template != "" ? $template : $definition["defaultTemplate"];
            if (mb_strlen($template, "UTF-8") > self::MAX_TEMPLATE) {
                throw new \Exception("La plantilla de " . $definition["label"] . " supera los " . self::MAX_TEMPLATE . " caracteres.");
            }
            $templates[$type] = $template;
        }

        return [
            "name"       => $name,
            "systemName" => $systemName,
            "sequence"   => max(0, (int) (isset($input["sequence"]) ? $input["sequence"] : 0)),
            "types"      => $types,
            "schedule"   => $schedule,
            "params"     => $params,
            "templates"  => $templates
        ];
    }

    /*********************************************************************/
    /* Horario, URL y plantillas                                         */
    /*********************************************************************/

    /**
     * Convierte el horario de la pantalla al formato de cron-job.org (sin timezone).
     * daily: [H]/[m]; hours: H, H+N... (<24)/[m]; minutes: [-1]/0,N... (<60); weekdays: wdays + [H]/[m].
     * @param array $schedule {mode, time, every, weekdays}
     * @return array {hours, minutes, wdays, mdays, months}
     */
    function buildSchedule($schedule)
    {
        $mode   = isset($schedule["mode"]) ? (string) $schedule["mode"] : "daily";
        $time   = isset($schedule["time"]) ? (string) $schedule["time"] : "08:00";
        $parts  = explode(":", $time);
        $hour   = max(0, min(23, (int) $parts[0]));
        $minute = max(0, min(59, (int) (isset($parts[1]) ? $parts[1] : 0)));
        $every  = (int) (isset($schedule["every"]) ? $schedule["every"] : 0);
        $result = [
            "hours"   => [$hour],
            "minutes" => [$minute],
            "wdays"   => [-1],
            "mdays"   => [-1],
            "months"  => [-1]
        ];

        if ($mode == "hours") {
            $every           = max(1, $every);
            $result["hours"] = [];
            for ($h = $hour; $h < 24; $h += $every) {
                $result["hours"][] = $h;
            }
        } else if ($mode == "minutes") {
            $every             = in_array($every, self::MINUTE_STEPS) ? $every : self::MIN_MINUTES;
            $result["hours"]   = [-1];
            $result["minutes"] = range(0, 59, $every);
        } else if ($mode == "weekdays") {
            $days = isset($schedule["weekdays"]) && is_array($schedule["weekdays"]) ? $schedule["weekdays"] : [];
            $days = array_values(array_unique(array_map("intval", $days)));
            sort($days);
            $result["wdays"] = count($days) > 0 ? $days : [-1];
        }
        return $result;
    }

    /**
     * Clave de la ranura de ejecucion (anti-duplicado en reference6).
     * daily/weekdays "Y-m-d"; hours "Y-m-d H"; minutes "Y-m-d H:i" redondeado hacia abajo a N minutos.
     * @param array  $schedule
     * @param string $now Y-m-d H:i:s
     * @return string
     */
    function buildLastRunKey($schedule, $now)
    {
        $date = new \DateTime($now);
        $mode = isset($schedule["mode"]) ? (string) $schedule["mode"] : "daily";
        if ($mode == "hours") {
            return $date->format("Y-m-d H");
        }
        if ($mode == "minutes") {
            $every  = (int) (isset($schedule["every"]) ? $schedule["every"] : self::MIN_MINUTES);
            $every  = in_array($every, self::MINUTE_STEPS) ? $every : self::MIN_MINUTES;
            $minute = (int) floor((int) $date->format("i") / $every) * $every;
            return $date->format("Y-m-d H") . ":" . sprintf("%02d", $minute);
        }
        return $date->format("Y-m-d");
    }

    /**
     * Reemplaza {variable} en la plantilla; las variables desconocidas quedan literales.
     * @param string $template
     * @param array  $vars ['cliente' => 'Ana', ...]
     * @return string
     */
    function renderTemplate($template, $vars)
    {
        $replace = [];
        foreach ($vars as $key => $value) {
            $replace["{" . $key . "}"] = (string) $value;
        }
        return strtr((string) $template, $replace);
    }

    /**
     * URL publica que invocara cron-job.org; se rechaza si el host no es accesible desde Internet.
     * @param string       $systemName
     * @param array|string $types Tipos (array o csv)
     * @param string       $token 32 hex
     * @return string
     */
    function buildUrl($systemName, $types, $token)
    {
        $types = $this->csvToTypes($types);
        $url   = base_url() . self::EXECUTOR_PATH . $systemName . "/typeJob/" . implode(",", $types) . "/token/" . $token;
        $host  = strtolower(trim((string) parse_url($url, PHP_URL_HOST), "[]"));

        $isLocal = $host == ""
            || $host == "localhost"
            || substr($host, -10) == ".localhost"
            || strpos($host, "127.") === 0
            || $host == "::1";
        if (!$isLocal && filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $isLocal = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }
        if ($isLocal) {
            throw new \Exception("La URL del sistema (" . base_url() . ") no es accesible desde Internet; cron-job.org no podrá invocarla.");
        }
        if (strlen($url) > self::MAX_REFERENCE) {
            throw new \Exception("La URL del job supera los " . self::MAX_REFERENCE . " caracteres; acorte el nombre de sistema.");
        }
        return $url;
    }

    /**
     * Titulo del job en cron-job.org.
     * @param string $systemName
     * @param string $name
     * @return string
     */
    function buildTitle($systemName, $name)
    {
        return "posMe cobranza " . $systemName . " - " . $name;
    }

    /**
     * URL con el token enmascarado (para mostrar en pantalla).
     * @param string $url
     * @return string
     */
    function maskUrl($url)
    {
        return preg_replace('#/token/[^/]+#', '/token/****', (string) $url);
    }

    /*********************************************************************/
    /* Parametros de la empresa                                          */
    /*********************************************************************/

    /**
     * API key de cron-job.org de la empresa (nunca se escribe en el log).
     * @param int $companyID
     * @return string
     */
    function getApiKey($companyID)
    {
        $apiKey = "";
        try {
            $core_web_parameter = new core_web_parameter();
            $objParameter       = $core_web_parameter->getParameter("CXC_ADVERTISING_CRONJOB_API_KEY", $companyID);
            $apiKey             = $objParameter ? trim((string) $objParameter->value) : "";
        } catch (\Throwable $ex) {
            $apiKey = "";
        }
        if ($apiKey == "") {
            throw new \Exception("Configure el parámetro CXC_ADVERTISING_CRONJOB_API_KEY.");
        }
        return $apiKey;
    }

    /**
     * @param int $companyID
     * @return bool true si la API key de cron-job.org esta configurada.
     */
    function isApiKeyConfigured($companyID)
    {
        try {
            return $this->getApiKey($companyID) != "";
        } catch (\Throwable $ex) {
            return false;
        }
    }

    /**
     * Indica si el cron job que procesa la cola de WhatsApp (app_cxc_advertising) esta ACTIVO.
     * Sin el, los mensajes encolados por estos jobs no se envian.
     * @param int $companyID
     * @return bool
     */
    function isQueueCronActive($companyID)
    {
        try {
            $flavorID = $this->getCompanyFlavorID($companyID);
            $list     = $this->getPublicCatalogModel()->getBySystemNameAndFlavorID(self::QUEUE_CATALOG_SYSTEM_NAME, $flavorID);
            if (!$list) {
                return false;
            }
            $listDetail = $this->getPublicCatalogDetailModel()->getView((int) $list[0]->publicCatalogID);
            foreach (($listDetail ? $listDetail : []) as $detail) {
                if (trim((string) $detail->reference2) == self::STATUS_ACTIVE) {
                    return true;
                }
            }
        } catch (\Throwable $ex) {
            log_message("error", "[core_web_cron_job::isQueueCronActive] " . $ex->getMessage());
        }
        return false;
    }

    /*********************************************************************/
    /* Ejecucion                                                         */
    /*********************************************************************/

    /**
     * Ejecuta un job invocado por cron-job.org. Valida job ACTIVO, token y tipos; toma GET_LOCK y reclama
     * la ranura (reference6). No encola: devuelve los mensajes para que el llamador los encole dentro de su
     * transaccion (abierta ANTES de llamar a run, para que las marcas de membresia se reviertan si falla).
     * Si devuelve lockName el llamador debe llamar releaseRunLock al terminar; si el encolado falla debe
     * llamar revertRunKey(jobID, previousRunKey).
     * @param int         $companyID
     * @param string      $systemName
     * @param string      $typeJobCsv
     * @param string      $token
     * @param bool        $dryRun true = no bloquea, no marca ni reclama la ranura
     * @param string|null $now    Y-m-d H:i:s (null = ahora en America/Managua)
     * @return array {error, message, executed, jobID, systemName, runKey, previousRunKey, lockName, chatSend, preview, summary}
     */
    function run($companyID, $systemName, $typeJobCsv, $token, $dryRun, $now = null)
    {
        $now    = $now ? (string) $now : helper_getDateTime();
        $result = $this->emptyRunResult();
        $model  = $this->getPublicCatalogDetailModel();

        $systemName = strtolower(trim((string) $systemName));
        $catalog    = $this->getCatalog($companyID, false);
        $row        = ($catalog && $systemName != "") ? $model->get_rowByCatalogIDAndNameActive($catalog->publicCatalogID, $systemName) : null;
        $row        = $row ? (object) $row : null;
        if (!$row) {
            $result["error"]   = true;
            $result["message"] = "El job " . $systemName . " no existe.";
            return $result;
        }

        $result["jobID"]      = (int) $row->publicCatalogDetailID;
        $result["systemName"] = $systemName;

        if (trim((string) $row->reference2) != self::STATUS_ACTIVE) {
            $result["error"]   = true;
            $result["message"] = "El job " . $systemName . " no está activo.";
            return $result;
        }
        $expected = (string) $row->reference8;
        if ($expected == "" || !hash_equals($expected, (string) $token)) {
            $result["error"]   = true;
            $result["message"] = "Token inválido.";
            return $result;
        }
        if (!$this->sameTypeSet($this->csvToTypes($typeJobCsv), $this->csvToTypes((string) $row->reference5))) {
            $result["error"]   = true;
            $result["message"] = "Los tipos de la URL no coinciden con la configuración del job.";
            return $result;
        }

        $job = $this->rowToJob($row, $this->getTemplateRows($catalog->publicCatalogID, $row->publicCatalogDetailID), false);

        $result["runKey"]         = $this->buildLastRunKey($job["schedule"], $now);
        $result["previousRunKey"] = (string) $row->reference6;

        if (!$dryRun) {
            $lockName = "posme_cronjob_run_" . $result["jobID"];
            $lock     = db_connect()->query("SELECT GET_LOCK(?, 0) AS lockResult", [$lockName])->getRow();
            if (!$lock || (int) $lock->lockResult !== 1) {
                $result["message"] = "El job " . $systemName . " está en ejecución.";
                return $result;
            }
            $result["lockName"] = $lockName;

            //Reclamo atomico de la ranura: si otra ejecucion ya la marco, no se repite
            if ((int) $model->claimReference6($result["jobID"], $result["runKey"], $result["runKey"]) <= 0) {
                $this->releaseRunLock($lockName);
                $result["lockName"] = "";
                $result["message"]  = "El job " . $systemName . " ya se ejecutó en la ranura " . $result["runKey"] . ".";
                return $result;
            }
        }

        try {
            $execution = $this->executeJob($companyID, $job, $now, $dryRun, $result["previousRunKey"]);
        } catch (\Throwable $ex) {
            if (!$dryRun) {
                $this->revertRunKey($result["jobID"], $result["previousRunKey"]);
                $this->releaseRunLock($result["lockName"]);
            }
            throw $ex;
        }

        $result["executed"] = true;
        $result["chatSend"] = $execution["chatSend"];
        $result["preview"]  = $execution["preview"];
        $result["summary"]  = $execution["summary"];
        $result["message"]  = "Job " . $systemName . " ejecutado.";
        return $result;
    }

    /**
     * Simulacion de un job desde la pantalla: no exige ACTIVO ni token, no marca ni encola.
     * @param int         $companyID
     * @param int         $jobID
     * @param string|null $now Y-m-d H:i:s
     * @return array {summary:{candidates,queued,skipped}, preview:[{type,phoneNumber,mensaje}]}
     */
    function testRun($companyID, $jobID, $now = null)
    {
        $now       = $now ? (string) $now : helper_getDateTime();
        $job       = $this->getJob($companyID, $jobID, false);
        $execution = $this->executeJob($companyID, $job, $now, true, "");
        return [
            "summary" => $execution["summary"],
            "preview" => array_slice($execution["preview"], 0, self::MAX_PREVIEW)
        ];
    }

    /**
     * Libera el GET_LOCK de la ejecucion.
     * @param string $lockName
     * @return void
     */
    function releaseRunLock($lockName)
    {
        if (trim((string) $lockName) == "") {
            return;
        }
        try {
            db_connect()->query("SELECT RELEASE_LOCK(?) AS lockResult", [$lockName]);
        } catch (\Throwable $ex) {
            log_message("error", "[core_web_cron_job::releaseRunLock] " . $ex->getMessage());
        }
    }

    /**
     * Restaura la ranura anterior (reference6) cuando el encolado falla.
     * @param int    $jobID
     * @param string $previousRunKey
     * @return void
     */
    function revertRunKey($jobID, $previousRunKey)
    {
        try {
            $this->getPublicCatalogDetailModel()->update((int) $jobID, ["reference6" => (string) $previousRunKey]);
        } catch (\Throwable $ex) {
            log_message("error", "[core_web_cron_job::revertRunKey] Job " . (int) $jobID . ": " . $ex->getMessage());
        }
    }

    /**
     * Guarda el resumen de la ultima ejecucion en reference7.
     * @param int    $jobID
     * @param array  $summary {candidates, queued, skipped}
     * @param string $now     Y-m-d H:i:s
     * @param string $note    Texto adicional (ej. error)
     * @return void
     */
    function saveRunSummary($jobID, $summary, $now, $note = "")
    {
        $text = (string) $now . "|candidatos=" . (int) $summary["candidates"] . ";encolados=" . (int) $summary["queued"] . ";omitidos=" . (int) $summary["skipped"];
        if (trim((string) $note) != "") {
            $text .= ";" . trim((string) $note);
        }
        try {
            $this->getPublicCatalogDetailModel()->update((int) $jobID, ["reference7" => mb_substr($text, 0, self::MAX_REFERENCE, "UTF-8")]);
        } catch (\Throwable $ex) {
            log_message("error", "[core_web_cron_job::saveRunSummary] Job " . (int) $jobID . ": " . $ex->getMessage());
        }
    }

    /**
     * Arma los mensajes de todos los tipos del job. Deduplica por tipo + telefono (+ moneda en cuotas) en la corrida.
     * @param int    $companyID
     * @param array  $job            Job (rowToJob sin enmascarar)
     * @param string $now            Y-m-d H:i:s
     * @param bool   $dryRun
     * @param string $previousRunKey Ranura de la ejecucion anterior
     * @return array {chatSend, preview, summary}
     */
    private function executeJob($companyID, $job, $now, $dryRun, $previousRunKey)
    {
        $hoy        = substr($now, 0, 10);
        $objCompany = $this->getCompanyModel()->get_rowByPK($companyID);
        $context    = [
            "companyName"    => $objCompany ? (string) $objCompany->name : "",
            "previousRunKey" => (string) $previousRunKey,
            "now"            => $now
        ];
        $seenKeys   = [];
        $chatSend   = [];
        $preview    = [];
        $summary    = ["candidates" => 0, "queued" => 0, "skipped" => 0];

        foreach ($job["types"] as $type) {
            if (!array_key_exists($type, self::HANDLERS)) {
                log_message("error", "[core_web_cron_job::executeJob] Job " . $job["systemName"] . ": tipo desconocido " . $type . ", se omite.");
                continue;
            }
            $method = self::HANDLERS[$type];
            if (!method_exists($this, $method)) {
                log_message("error", "[core_web_cron_job::executeJob] Job " . $job["systemName"] . ": tipo " . $type . " sin handler, se omite.");
                continue;
            }

            $handled                = $this->{$method}($companyID, $job, $type, $hoy, $dryRun, $context, $seenKeys);
            $summary["candidates"] += (int) $handled["candidates"];
            $summary["skipped"]    += (int) $handled["skipped"];

            foreach ($handled["messages"] as $message) {
                $chatSend[] = [
                    "phoneNumber" => $message["phoneNumber"],
                    "mensaje"     => $message["mensaje"],
                    "urlImage"    => "",
                    "provider"    => "evolution",
                    "origen"      => "cron_" . $job["systemName"]
                ];
                $preview[] = [
                    "type"        => $type,
                    "phoneNumber" => $message["phoneNumber"],
                    "mensaje"     => $message["mensaje"]
                ];
            }
        }

        $summary["queued"] = count($chatSend);
        return ["chatSend" => $chatSend, "preview" => $preview, "summary" => $summary];
    }

    /*********************************************************************/
    /* Handlers por tipo                                                 */
    /*********************************************************************/

    /**
     * Cuotas de credito: un mensaje por cliente + moneda.
     * atrasada: dateApply entre hoy - maxDaysLate y hoy - minDaysLate, enviando si (diasAtraso - min) % everyDays == 0.
     * porvencer: dateApply entre hoy + 1 (hoy si daysBeforeDue = 0) y hoy + daysBeforeDue; onlyLate = solo morosos.
     * Con horario por horas/minutos se ejecuta una sola vez al dia (si la ranura anterior ya es de hoy se omite).
     * @param int    $companyID
     * @param array  $job
     * @param string $type
     * @param string $hoy      Y-m-d
     * @param bool   $dryRun
     * @param array  $context  {companyName, previousRunKey, now}
     * @param array  $seenKeys Por referencia: claves ya enviadas en la corrida
     * @return array {candidates, skipped, messages:[{phoneNumber, mensaje}]}
     */
    private function handlerCuotaAmortizacion($companyID, $job, $type, $hoy, $dryRun, $context, &$seenKeys)
    {
        $result = ["candidates" => 0, "skipped" => 0, "messages" => []];
        $params = $job["params"][$type];
        $mode   = isset($job["schedule"]["mode"]) ? $job["schedule"]["mode"] : "daily";

        //Dedupe diario de cuotas cuando el job corre varias veces al dia
        if (!$dryRun && in_array($mode, ["hours", "minutes"]) && substr($context["previousRunKey"], 0, 10) == $hoy) {
            log_message("info", "[core_web_cron_job::handlerCuotaAmortizacion] Job " . $job["systemName"] . ": las cuotas ya se procesaron hoy, se omite.");
            return $result;
        }

        $today = new \DateTime($hoy);
        if ($params["mode"] == "porvencer") {
            $daysBefore  = (int) $params["daysBeforeDue"];
            $dateFrom    = (clone $today)->modify("+" . ($daysBefore == 0 ? 0 : 1) . " days")->format("Y-m-d");
            $dateTo      = (clone $today)->modify("+" . $daysBefore . " days")->format("Y-m-d");
            $soloMorosos = (bool) $params["onlyLate"];
        } else {
            $dateFrom    = (clone $today)->modify("-" . (int) $params["maxDaysLate"] . " days")->format("Y-m-d");
            $dateTo      = (clone $today)->modify("-" . (int) $params["minDaysLate"] . " days")->format("Y-m-d");
            $soloMorosos = false;
        }

        $amortizationModel    = new Customer_Credit_Amortization_Model();
        $rows                 = $amortizationModel->get_rowShareForWhatsappCron($companyID, $hoy, $dateFrom, $dateTo, $soloMorosos);
        $rows                 = $rows ? $rows : [];
        $result["candidates"] = count($rows);
        $template             = $job["templates"][$type];
        $maxPerRun            = (int) $params["maxPerRun"];
        $everyDays            = max(1, (int) $params["everyDays"]);
        $minDaysLate          = (int) $params["minDaysLate"];

        foreach ($rows as $row) {
            $row   = (object) $row;
            $fecha = substr((string) ($row->fechaMasAntigua ?? ""), 0, 10);

            if ($params["mode"] == "porvencer") {
                $dias = $fecha != "" ? abs((int) $today->diff(new \DateTime($fecha))->format("%r%a")) : 0;
            } else {
                $dias = (int) ($row->diasAtraso ?? 0);
                if (max(0, $dias - $minDaysLate) % $everyDays != 0) {
                    $result["skipped"]++;
                    continue;
                }
            }

            $phone = $this->getMembership()->normalizeReminderPhone($row->phoneNumber ?? "");
            $key   = $type . "|" . $phone . "|" . (int) ($row->currencyID ?? 0);
            if ($phone == "" || isset($seenKeys[$key]) || count($result["messages"]) >= $maxPerRun) {
                $result["skipped"]++;
                continue;
            }

            $seenKeys[$key]       = true;
            $result["messages"][] = [
                "phoneNumber" => $phone,
                "mensaje"     => $this->renderTemplate($template, [
                    "cliente"    => trim((string) ($row->firstName ?? "") . " " . (string) ($row->lastName ?? "")),
                    "monto"      => number_format(round((float) ($row->total ?? 0), 2), 2, ".", ","),
                    "moneda"     => (string) ($row->simbol ?? ""),
                    "fecha"      => $fecha,
                    "dias"       => $dias,
                    "documentos" => (string) ($row->documentos ?? ""),
                    "codigo"     => (string) ($row->customerNumber ?? ""),
                    "empresa"    => $context["companyName"]
                ])
            ];
        }
        return $result;
    }

    /**
     * Membresias por vencer / vencidas / con saldo vencido. Reutiliza los recordatorios de core_web_membership
     * con los parametros del job (no exige GYM_MEMBERSHIP_REMINDER_ENABLED ni sus dias de la semana).
     * Fuera de dryRun marca reference4 de cada membresia (FOR UPDATE): requiere la transaccion del llamador.
     * Variables propias: {cliente} = {nombre}, {plan} = {tipo}, {dias}; ademas siguen disponibles las de membresia.
     * @param int    $companyID
     * @param array  $job
     * @param string $type
     * @param string $hoy      Y-m-d
     * @param bool   $dryRun
     * @param array  $context
     * @param array  $seenKeys Por referencia
     * @return array {candidates, skipped, messages}
     */
    private function handlerMembresia($companyID, $job, $type, $hoy, $dryRun, $context, &$seenKeys)
    {
        $result     = ["candidates" => 0, "skipped" => 0, "messages" => []];
        $membership = $this->getMembership();
        if (!$membership->isMembershipSource($companyID)) {
            log_message("info", "[core_web_cron_job::handlerMembresia] Job " . $job["systemName"] . ": la asistencia no está en modo MEMBERSHIP, se omite.");
            return $result;
        }

        $params                     = $job["params"][$type];
        $config                     = $membership->getReminderConfig($companyID);
        $config["enabled"]          = true;
        $config["dryRun"]           = false;
        $config["overdueEnabled"]   = true;
        $config["daysBefore"]       = (int) $params["daysBefore"];
        $config["expiredMaxDays"]   = (int) $params["expiredMaxDays"];
        $config["overdueEveryDays"] = (int) $params["overdueEveryDays"];
        $config["maxPerRun"]        = (int) $params["maxPerRun"];

        $candidates           = $membership->getReminderCandidates($companyID, $hoy, $config);
        $result["candidates"] = count($candidates["groups"]);
        $result["skipped"]    = count($candidates["omitted"]);
        $markedInRun          = [];

        foreach ($candidates["groups"] as $group) {
            $key = $type . "|" . $group["phoneNumber"];
            if (isset($seenKeys[$key]) || count($result["messages"]) >= $config["maxPerRun"]) {
                $result["skipped"]++;
                continue;
            }
            if (!$dryRun) {
                $group = $membership->lockReminderGroup($companyID, $group, $hoy, $config, $markedInRun);
                if (count($group["items"]) <= 0) {
                    $result["skipped"]++;
                    continue;
                }
            }

            //Dias a la fecha mas cercana de pagado hasta (0 si solo hay saldo vencido)
            $fecha = "";
            foreach ($group["items"] as $item) {
                if ($item["paidUntil"] != "" && ($fecha == "" || $item["paidUntil"] < $fecha)) {
                    $fecha = $item["paidUntil"];
                }
            }
            $dias     = $fecha != "" ? abs($membership->daysBetween($hoy, $fecha)) : 0;
            $template = strtr($job["templates"][$type], [
                "{cliente}" => "{nombre}",
                "{plan}"    => "{tipo}",
                "{dias}"    => (string) $dias
            ]);

            $seenKeys[$key]       = true;
            $result["messages"][] = [
                "phoneNumber" => $group["phoneNumber"],
                "mensaje"     => $membership->renderReminderGroup($group, $template, $context["companyName"])
            ];
        }
        return $result;
    }

    /*********************************************************************/
    /* Auxiliares                                                        */
    /*********************************************************************/

    /**
     * Convierte la fila del catalogo en el Job que consume la vista.
     * @param object $row       Detalle padre
     * @param array  $children  Detalles hijos (plantillas)
     * @param bool   $maskToken
     * @return array Job
     */
    private function rowToJob($row, $children, $maskToken)
    {
        $description = json_decode((string) $row->description, true);
        $description = is_array($description) ? $description : [];
        $types       = $this->csvToTypes((string) $row->reference5);
        $schedule    = isset($description["schedule"]) && is_array($description["schedule"]) ? $description["schedule"] : [];
        $schedule    = array_merge(["mode" => "daily", "time" => "08:00", "every" => 0, "weekdays" => []], $schedule);
        $params      = isset($description["params"]) && is_array($description["params"]) ? $description["params"] : [];
        $templates   = [];

        foreach ($children as $child) {
            $child = (object) $child;
            if ((int) $child->isActive !== 1) {
                continue;
            }
            $text                             = json_decode((string) $child->description, true);
            $templates[(string) $child->name] = is_string($text) ? $text : (string) $child->description;
        }

        foreach ($types as $type) {
            $definition = $this->getTypeDefinition($type);
            if (!$definition) {
                continue;
            }
            $params[$type] = $this->validateParams($definition, isset($params[$type]) && is_array($params[$type]) ? $params[$type] : [], false);
            if (!isset($templates[$type]) || trim($templates[$type]) == "") {
                $templates[$type] = $definition["defaultTemplate"];
            }
        }

        $state   = trim((string) $row->reference2) != "" ? trim((string) $row->reference2) : self::STATUS_CONFIGURED;
        $created = explode("|", (string) $row->reference4, 2);
        $lastRun = explode("|", (string) ($row->reference7 ?? ""), 2);
        $url     = (string) $row->reference1;

        return [
            "jobID"      => (int) $row->publicCatalogDetailID,
            "name"       => (string) $row->display,
            "systemName" => (string) $row->name,
            "sequence"   => (int) $row->sequence,
            "types"      => $types,
            "schedule"   => $schedule,
            "params"     => $params,
            "templates"  => $templates,
            "status"     => [
                "state"       => $state,
                "active"      => $state == self::STATUS_ACTIVE,
                "cronJobId"   => (string) $row->reference3,
                "url"         => $maskToken ? $this->maskUrl($url) : $url,
                "createdOn"   => isset($created[1]) ? $created[1] : "",
                "lastRun"     => isset($lastRun[1]) ? $lastRun[0] : "",
                "lastSummary" => isset($lastRun[1]) ? $lastRun[1] : ""
            ]
        ];
    }

    /**
     * Valida el horario de la pantalla.
     * @param array $schedule
     * @return array {mode, time, every, weekdays}
     */
    private function validateSchedule($schedule)
    {
        $mode = isset($schedule["mode"]) ? (string) $schedule["mode"] : "";
        if (!in_array($mode, self::SCHEDULE_MODES)) {
            throw new \Exception("Seleccione la frecuencia del job.");
        }
        $time = isset($schedule["time"]) ? trim((string) $schedule["time"]) : "";
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new \Exception("La hora del job debe tener el formato HH:mm.");
        }

        $every    = (int) (isset($schedule["every"]) ? $schedule["every"] : 0);
        $weekdays = [];
        if ($mode == "hours") {
            if ($every < 1 || $every > 23) {
                throw new \Exception("Cada cuántas horas debe estar entre 1 y 23.");
            }
        } else if ($mode == "minutes") {
            if (!in_array($every, self::MINUTE_STEPS)) {
                throw new \Exception("Cada cuántos minutos debe ser 5, 10, 15, 20 o 30.");
            }
        } else {
            $every = 0;
        }

        if ($mode == "weekdays") {
            $list = isset($schedule["weekdays"]) && is_array($schedule["weekdays"]) ? $schedule["weekdays"] : [];
            foreach ($list as $day) {
                if (!is_numeric($day) || (int) $day < 0 || (int) $day > 6) {
                    throw new \Exception("Día de la semana inválido.");
                }
                $weekdays[(int) $day] = (int) $day;
            }
            if (count($weekdays) <= 0) {
                throw new \Exception("Seleccione al menos un día de la semana.");
            }
            ksort($weekdays);
            $weekdays = array_values($weekdays);
        }

        return ["mode" => $mode, "time" => $time, "every" => $every, "weekdays" => $weekdays];
    }

    /**
     * Valida y normaliza los parametros de un tipo segun su definicion.
     * @param array $definition
     * @param array $input
     * @param bool  $strict true = valor fuera de rango lanza excepcion; false = usa el valor por defecto
     * @return array
     */
    private function validateParams($definition, $input, $strict = true)
    {
        $params = [];
        foreach ($definition["params"] as $param) {
            $key   = $param["key"];
            $value = array_key_exists($key, $input) ? $input[$key] : $param["default"];

            if ($param["type"] == "int") {
                $valid = is_numeric($value) && (int) $value >= $param["min"] && (int) $value <= $param["max"];
                if (!$valid && $strict) {
                    throw new \Exception($definition["label"] . ": " . $param["label"] . " debe estar entre " . $param["min"] . " y " . $param["max"] . ".");
                }
                $params[$key] = $valid ? (int) $value : (int) $param["default"];
            } else if ($param["type"] == "bool") {
                $params[$key] = $value === true || in_array(strtolower(trim((string) $value)), ["true", "1", "si", "yes"], true);
            } else {
                $valid = in_array((string) $value, $param["options"], true);
                if (!$valid && $strict) {
                    throw new \Exception($definition["label"] . ": valor inválido en " . $param["label"] . ".");
                }
                $params[$key] = $valid ? (string) $value : $param["default"];
            }
        }

        if ($definition["code"] == self::TYPE_CUOTA && $params["minDaysLate"] > $params["maxDaysLate"]) {
            if ($strict) {
                throw new \Exception($definition["label"] . ": los días de atraso mínimo no pueden ser mayores que el máximo.");
            }
            $params["maxDaysLate"] = $params["minDaysLate"];
        }
        return $params;
    }

    /**
     * Crea/actualiza las plantillas (detalle hijo por tipo) y desactiva las de tipos que ya no estan.
     * @param object $catalog
     * @param int    $jobID
     * @param array  $templates tipo => json_encode(texto)
     * @return void
     */
    private function saveTemplates($catalog, $jobID, $templates)
    {
        $model    = $this->getPublicCatalogDetailModel();
        $existing = [];
        foreach ($this->getTemplateRows($catalog->publicCatalogID, $jobID) as $child) {
            $existing[(string) $child->name] = $child;
        }

        foreach ($templates as $type => $encoded) {
            if (isset($existing[$type])) {
                $model->update((int) $existing[$type]->publicCatalogDetailID, ["description" => $encoded, "isActive" => "1"]);
                unset($existing[$type]);
                continue;
            }
            $model->insert([
                "publicCatalogID"       => $catalog->publicCatalogID,
                "flavorID"              => $catalog->flavorID,
                "name"                  => $type,
                "display"               => self::TEMPLATE_DISPLAY,
                "description"           => $encoded,
                "parentCatalogDetailID" => (int) $jobID,
                "isActive"              => "1"
            ]);
        }

        foreach ($existing as $child) {
            $model->update((int) $child->publicCatalogDetailID, ["isActive" => "0"]);
        }
    }

    /**
     * Plantillas (detalles hijos activos) de un job.
     * @param int $publicCatalogID
     * @param int $jobID
     * @return array
     */
    private function getTemplateRows($publicCatalogID, $jobID)
    {
        $rows   = $this->getPublicCatalogDetailModel()->get_rowsByParentID((int) $publicCatalogID, (int) $jobID);
        $result = [];
        foreach (($rows ? $rows : []) as $row) {
            $row = (object) $row;
            if ((int) $row->isActive === 1) {
                $result[] = $row;
            }
        }
        return $result;
    }

    /**
     * Lista de tipos normalizada (minusculas, sin vacios ni repetidos) desde csv o array.
     * @param array|string $types
     * @return array
     */
    private function csvToTypes($types)
    {
        $list   = is_array($types) ? $types : explode(",", (string) $types);
        $result = [];
        foreach ($list as $type) {
            $type = strtolower(trim((string) $type));
            if ($type != "" && !in_array($type, $result)) {
                $result[] = $type;
            }
        }
        return $result;
    }

    /**
     * @param array $a
     * @param array $b
     * @return bool true si ambos tienen los mismos tipos (sin importar el orden).
     */
    private function sameTypeSet($a, $b)
    {
        sort($a);
        sort($b);
        return $a == $b;
    }

    /**
     * Resultado vacio de run().
     * @return array
     */
    private function emptyRunResult()
    {
        return [
            "error"          => false,
            "message"        => "",
            "executed"       => false,
            "jobID"          => 0,
            "systemName"     => "",
            "runKey"         => "",
            "previousRunKey" => "",
            "lockName"       => "",
            "chatSend"       => [],
            "preview"        => [],
            "summary"        => ["candidates" => 0, "queued" => 0, "skipped" => 0]
        ];
    }

    /**
     * flavorID de la empresa (el catalogo se guarda por flavor).
     * @param int $companyID
     * @return int
     */
    private function getCompanyFlavorID($companyID)
    {
        $objCompany = $this->getCompanyModel()->get_rowByPK($companyID);
        if (!$objCompany) {
            throw new \Exception("No existe la empresa " . $companyID . ".");
        }
        return (int) $objCompany->flavorID;
    }

    private function getPublicCatalogModel()
    {
        if ($this->publicCatalogModel === null) {
            $this->publicCatalogModel = new Public_Catalog_Model();
        }
        return $this->publicCatalogModel;
    }

    private function getPublicCatalogDetailModel()
    {
        if ($this->publicCatalogDetailModel === null) {
            $this->publicCatalogDetailModel = new Public_Catalog_Detail_Model();
        }
        return $this->publicCatalogDetailModel;
    }

    private function getCompanyModel()
    {
        if ($this->companyModel === null) {
            $this->companyModel = new Company_Model();
        }
        return $this->companyModel;
    }

    private function getMembership()
    {
        if ($this->membership === null) {
            $this->membership = new core_web_membership();
        }
        return $this->membership;
    }

    private function getCronjobApi()
    {
        if ($this->cronjobApi === null) {
            $this->cronjobApi = new core_web_cronjob();
        }
        return $this->cronjobApi;
    }
}
