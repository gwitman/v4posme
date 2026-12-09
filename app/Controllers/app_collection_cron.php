<?php
//posme:2026-12-08
namespace App\Controllers;

/**
 * CRON jobs de cobranza por WhatsApp (cuotas de credito, membresias).
 *
 * Cada job se configura en esta pantalla (catalogo tb_cxc_cron.job, ver core_web_cron_job) y se activa en
 * cron-job.org (parametro CXC_ADVERTISING_CRONJOB_API_KEY), que invoca app_notification::ejecutarJobCron
 * con /job/<systemName>/typeJob/<tipos>/token/<hex>. Los mensajes se encolan en la cola de notificaciones
 * de WhatsApp; los envia app_notification::procesarColaWhatsappMasivo (cron de app_cxc_advertising).
 */
class app_collection_cron extends _BaseController
{
    /**
     * Pantalla principal de jobs.
     * @return mixed Vista del masterpage
     */
    function index()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;
            $cronJob     = $this->core_web_cron_job;

            $objConfig = [
                "apiKeyConfigured" => $cronJob->isApiKeyConfigured($companyID),
                "queueCronActive"  => $cronJob->isQueueCronActive($companyID),
                "cronBaseUrl"      => base_url() . \App\Libraries\core_web_cron_job::EXECUTOR_PATH,
                "minMinutes"       => \App\Libraries\core_web_cron_job::MIN_MINUTES,
                "maxJobs"          => \App\Libraries\core_web_cron_job::MAX_JOBS,
                "types"            => $cronJob->getTypeDefinitions()
            ];

            //Si la lectura de jobs falla la pantalla abre igual
            $objJobs = [];
            try {
                $objJobs = $cronJob->getJobs($companyID);
            } catch (\Throwable $exJobs) {
                log_message("error", "[app_collection_cron::index] jobs: " . $exJobs->getMessage());
            }

            $dataView["company"]            = $dataSession["company"];
            $dataView["companyPageSetting"] = $dataSession["companyPageSetting"] ?? null;
            $dataView["title"]              = "CRON de cobranza";
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataView["objConfig"]          = $this->encodeForScript($objConfig);
            $dataView["objJobs"]            = $this->encodeForScript($objJobs);

            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = $this->core_web_notification->get_message();
            $dataSession["head"]         = /*--inicio view*/ view('app_collection_cron/index_head', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_collection_cron/index_body', $dataView);//--finview
            $dataSession["script"]       = /*--inicio view*/ view('app_collection_cron/index_script', $dataView);//--finview
            $dataSession["footer"]       = /*--inicio view*/ view('app_collection_cron/index_footer', $dataView);//--finview
            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Throwable $ex) {
            $session = $this->session->get();
            if (empty($session["user"])) {
                return redirect()->to(base_url("core_acount/login"));
            }

            log_message("error", "[app_collection_cron::index] " . $ex->getLine() . " " . $ex->getMessage());
            $data["session"]   = $session;
            $data["exception"] = new \Exception($ex->getMessage());
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url() . "/app_collection_cron/index";
            $data["urlBack"]   = base_url() . "/app_collection_cron/index";
            return view("core_template/email_error_general", $data);
        }
    }

    /**
     * Jobs configurados de la empresa.
     * @return mixed JSON {error, message, jobs}
     */
    function getJobs()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;

            return $this->response->setJSON([
                "error"   => false,
                "message" => SUCCESS,
                "jobs"    => $this->core_web_cron_job->getJobs($companyID)
            ]);
        } catch (\Throwable $ex) {
            return $this->responseError($ex);
        }
    }

    /**
     * Crea o actualiza un job. Entrada {job}; jobID 0 = nuevo.
     * @return mixed JSON {error, message, job}
     */
    function save()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;
            $userID      = $dataSession["user"]->userID;
            $input       = $this->getInput();
            if (!isset($input["job"]) || !is_array($input["job"])) {
                throw new \Exception("La petición no contiene el job.");
            }

            $job = $this->core_web_cron_job->saveJob($companyID, $userID, $input["job"]);
            log_message("info", "[app_collection_cron::save] companyID: " . $companyID . " | userID: " . $userID . " | jobID: " . $job["jobID"] . " | systemName: " . $job["systemName"]);

            return $this->response->setJSON([
                "error"   => false,
                "message" => "Job guardado.",
                "job"     => $job
            ]);
        } catch (\Throwable $ex) {
            return $this->responseError($ex);
        }
    }

    /**
     * Elimina un job (si esta ACTIVO primero lo borra de cron-job.org). Entrada {jobID}.
     * @return mixed JSON {error, message}
     */
    function delete()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;
            $jobID       = $this->getJobIDInput();

            $this->core_web_cron_job->deleteJobConfig($companyID, $jobID);
            log_message("info", "[app_collection_cron::delete] companyID: " . $companyID . " | userID: " . $dataSession["user"]->userID . " | jobID: " . $jobID);

            return $this->response->setJSON([
                "error"   => false,
                "message" => "Job eliminado."
            ]);
        } catch (\Throwable $ex) {
            return $this->responseError($ex);
        }
    }

    /**
     * Activa el job en cron-job.org con su horario y lo marca ACTIVO. Entrada {jobID}.
     * GET_LOCK por job para que dos solicitudes simultaneas no creen dos jobs remotos; si la BD falla
     * se elimina el job remoto para no dejarlo huerfano.
     * @return mixed JSON {error, message, created, job}
     */
    function cronJobCreate()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;
            $userID      = $dataSession["user"]->userID;
            $jobID       = $this->getJobIDInput();
            $cronJob     = $this->core_web_cron_job;
            $lockName    = "posme_cronjob_job_" . $jobID;
            $db          = db_connect();

            $lock = $db->query("SELECT GET_LOCK(?, 10) AS lockResult", [$lockName])->getRow();
            if (!$lock || (int) $lock->lockResult !== 1) {
                throw new \Exception("Otra solicitud está activando el job, intente de nuevo.");
            }

            try {
                //Se relee dentro del lock: otra solicitud pudo haberlo activado
                $row = $cronJob->getJobRow($companyID, $jobID)["row"];
                if (trim((string) $row->reference2) == \App\Libraries\core_web_cron_job::STATUS_ACTIVE) {
                    return $this->response->setJSON([
                        "error"   => false,
                        "message" => "El job ya está activo (Job " . $row->reference3 . ").",
                        "created" => false,
                        "job"     => $cronJob->getJob($companyID, $jobID)
                    ]);
                }

                $job         = $cronJob->getJob($companyID, $jobID, false);
                $apiKey      = $cronJob->getApiKey($companyID);
                $token       = bin2hex(random_bytes(16));
                $url         = $cronJob->buildUrl($job["systemName"], $job["types"], $token);
                $remoteJobId = $this->core_web_cronjob->createJob(
                    $apiKey,
                    $url,
                    \App\Libraries\core_web_cron_job::TIMEZONE,
                    $cronJob->buildSchedule($job["schedule"]),
                    $cronJob->buildTitle($job["systemName"], $job["name"])
                );

                try {
                    $updated = $this->Public_Catalog_Detail_Model->update($jobID, [
                        "reference1" => $url,
                        "reference2" => \App\Libraries\core_web_cron_job::STATUS_ACTIVE,
                        "reference3" => (string) $remoteJobId,
                        "reference8" => $token
                    ]);
                    if (!$updated) {
                        throw new \Exception("No se pudo registrar el job " . $remoteJobId . " en la base de datos.");
                    }
                } catch (\Throwable $exUpdate) {
                    //Compensacion: si no quedo registrado se elimina el job remoto para no dejarlo huerfano
                    try {
                        $this->core_web_cronjob->deleteJob($apiKey, $remoteJobId);
                    } catch (\Throwable $exDelete) {
                        log_message("error", "[app_collection_cron::cronJobCreate] Job " . $remoteJobId . " quedo huerfano en cron-job.org: " . $exDelete->getMessage());
                    }
                    throw $exUpdate;
                }
            } finally {
                $db->query("SELECT RELEASE_LOCK(?) AS lockResult", [$lockName]);
            }

            log_message("info", "[app_collection_cron::cronJobCreate] companyID: " . $companyID . " | userID: " . $userID . " | jobID: " . $jobID . " | cronJobId: " . $remoteJobId . " | url: " . $cronJob->maskUrl($url));

            return $this->response->setJSON([
                "error"   => false,
                "message" => "Job activo en cron-job.org (Job " . $remoteJobId . ").",
                "created" => true,
                "job"     => $cronJob->getJob($companyID, $jobID)
            ]);
        } catch (\Throwable $ex) {
            return $this->responseError($ex);
        }
    }

    /**
     * Da de baja el job en cron-job.org (404 = ya no existia) y lo marca BAJA; la configuracion se conserva.
     * Si la API falla no se toca la BD. Entrada {jobID}.
     * @return mixed JSON {error, message, job}
     */
    function cronJobDelete()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;
            $jobID       = $this->getJobIDInput();
            $row         = $this->core_web_cron_job->getJobRow($companyID, $jobID)["row"];
            if (trim((string) $row->reference2) != \App\Libraries\core_web_cron_job::STATUS_ACTIVE) {
                throw new \Exception("El job no está activo.");
            }

            $apiKey      = $this->core_web_cron_job->getApiKey($companyID);
            $remoteJobId = (string) $row->reference3;
            $this->core_web_cronjob->deleteJob($apiKey, (int) $remoteJobId);

            //Sin token la URL anterior deja de ser valida aunque alguien la invoque
            $this->Public_Catalog_Detail_Model->update($jobID, [
                "reference2" => \App\Libraries\core_web_cron_job::STATUS_DOWN,
                "reference8" => ""
            ]);
            log_message("info", "[app_collection_cron::cronJobDelete] companyID: " . $companyID . " | userID: " . $dataSession["user"]->userID . " | jobID: " . $jobID . " | cronJobId: " . $remoteJobId);

            return $this->response->setJSON([
                "error"   => false,
                "message" => "Job dado de baja en cron-job.org (Job " . $remoteJobId . ").",
                "job"     => $this->core_web_cron_job->getJob($companyID, $jobID)
            ]);
        } catch (\Throwable $ex) {
            return $this->responseError($ex);
        }
    }

    /**
     * Estado de los jobs (solo BD) y del cron de la cola de WhatsApp.
     * @return mixed JSON {error, message, jobs, queueCronActive}
     */
    function cronJobStatus()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;

            return $this->response->setJSON([
                "error"           => false,
                "message"         => SUCCESS,
                "jobs"            => $this->core_web_cron_job->getJobs($companyID),
                "queueCronActive" => $this->core_web_cron_job->isQueueCronActive($companyID)
            ]);
        } catch (\Throwable $ex) {
            return $this->responseError($ex);
        }
    }

    /**
     * Simulacion del job: no marca ni encola, no exige ACTIVO ni token. Entrada {jobID}.
     * @return mixed JSON {error, message, summary, preview}
     */
    function testRun()
    {
        try {
            $dataSession = $this->authorizeAccess();
            $companyID   = $dataSession["user"]->companyID;
            $jobID       = $this->getJobIDInput();
            $result      = $this->core_web_cron_job->testRun($companyID, $jobID);

            return $this->response->setJSON([
                "error"   => false,
                "message" => "Simulación: " . $result["summary"]["queued"] . " mensaje(s).",
                "summary" => $result["summary"],
                "preview" => $result["preview"]
            ]);
        } catch (\Throwable $ex) {
            return $this->responseError($ex);
        }
    }

    /**
     * Autenticacion y permiso sobre index (todas las acciones usan el permiso de la pantalla).
     * @return array Sesion del usuario
     */
    private function authorizeAccess()
    {
        if (!$this->core_web_authentication->isAuthenticated()) {
            throw new \Exception(USER_NOT_AUTENTICATED);
        }
        $dataSession = $this->session->get();

        if (APP_NEED_AUTHENTICATION == true) {
            $permited = $this->core_web_permission->urlPermited(get_class($this), "index", URL_SUFFIX, $dataSession["menuTop"], $dataSession["menuLeft"], $dataSession["menuBodyReport"], $dataSession["menuBodyTop"], $dataSession["menuHiddenPopup"]);
            if (!$permited) {
                throw new \Exception(NOT_ACCESS_CONTROL);
            }
        }
        return $dataSession;
    }

    /**
     * Cuerpo JSON de la peticion.
     * @return array
     */
    private function getInput()
    {
        try {
            $input = $this->request->getJSON(true);
        } catch (\Throwable $ex) {
            $input = null;
        }
        if (!is_array($input)) {
            throw new \Exception("La petición no contiene datos válidos.");
        }
        return $input;
    }

    /**
     * jobID del cuerpo JSON.
     * @return int
     */
    private function getJobIDInput()
    {
        $input = $this->getInput();
        $jobID = (int) (isset($input["jobID"]) ? $input["jobID"] : 0);
        if ($jobID <= 0) {
            throw new \Exception("Indique el job.");
        }
        return $jobID;
    }

    /**
     * Respuesta JSON de error.
     * @param \Throwable $ex
     * @return mixed
     */
    private function responseError($ex)
    {
        log_message("error", "[app_collection_cron] " . $ex->getLine() . " " . $ex->getMessage());
        return $this->response->setJSON([
            "error"   => true,
            "message" => $ex->getLine() . " " . $ex->getMessage()
        ]);
    }

    /**
     * JSON seguro para incrustar en un script (escapa < > & ' ").
     * @param mixed $data
     * @return string
     */
    private function encodeForScript($data)
    {
        $json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json === false) {
            throw new \RuntimeException("No se pudo codificar la información de la pantalla: " . json_last_error_msg());
        }
        return $json;
    }
}
