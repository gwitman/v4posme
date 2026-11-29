<?php
//posme:2026-11-28
namespace App\Controllers;

use App\Libraries\core_web_deploy\core_deploy_rules;
use App\Libraries\core_web_deploy\core_deploy_files;
use App\Libraries\core_web_deploy\core_deploy_package;
use App\Libraries\core_web_deploy\core_deploy_company_files;

/**
 * Pantalla Configuraciones: parametros editables de la compania, datos generales (tb_company),
 * configuracion de pantallas / plantillas (tb_company_page_setting y _large) y editor visual de plantillas.
 * Tambien gestiona localmente los archivos de app/Config (solo isAdmin) y los logos de esta instalacion.
 * Solo para roles isAdmin o isAdminCompany y siempre sobre la compania en sesion.
 */
class app_config_core extends _BaseController
{
    /**
     * Pantalla principal de Configuraciones.
     *
     * @return mixed Vista del masterpage.
     */
    function index()
    {
        try {
            $dataSession = $this->parameterCompany_session("index");
            $companyID   = intval($dataSession["user"]->companyID);

            $dataView["company"]            = $dataSession["company"];
            $dataView["companyPageSetting"] = $dataSession["companyPageSetting"];
            $dataView["title"]              = "Configuraciones";
            $dataView["useMobile"]          = $dataSession["user"]->useMobile;
            $dataView["companyID"]          = $companyID;
            $dataView["canEditParameter"]   = true;
            $dataView["objCompanyEdit"]     = $this->Company_Model->get_rowByPK($companyID);
            $dataView["canEditConfigFiles"] = $this->configFiles_isAdmin($dataSession);
            $dataView["logoFiles"]          = core_deploy_rules::$LOGO_FILES;
            $dataView["logoBaseUrl"]        = base_url() . '/' . core_deploy_rules::LOGO_DIR;
            $dataView["resetFolderName"]    = basename(rtrim((string)realpath(ROOTPATH),"\\/"));
            $dataView["resetAppName"]       = APP_COMERCE_NAME;

            $dataSession["notification"] = $this->core_web_error->get_error($dataSession["user"]->userID);
            $dataSession["message"]      = "";
            $dataSession["head"]         = /*--inicio view*/ view('app_config_core/index_head', $dataView);//--finview
            $dataSession["footer"]       = "";
            $dataSession["script"]       = /*--inicio view*/ view('app_config_core/index_script', $dataView);//--finview
            $dataSession["body"]         = /*--inicio view*/ view('app_config_core/index_body', $dataView);//--finview

            return view("core_masterpage/default_masterpage", $dataSession);//--finview-r
        } catch (\Throwable $ex) {
            $session = $this->session->get();
            if (empty($session["user"])) {
                return redirect()->to(base_url("core_acount/login"));
            }

            $data["session"]   = $session;
            $data["exception"] = $ex;
            $data["urlLogin"]  = base_url();
            $data["urlIndex"]  = base_url() . "/app_config_core/index";
            $data["urlBack"]   = base_url() . "/core_dashboards/index";

            return view("core_template/email_error_general", $data);
        }
    }

    /**
     * Devuelve en JSON los parametros editables (tb_parameter.isEdited = 1) de la compania en sesion.
     * Solo para roles isAdmin o isAdminCompany. Si llega companyID (POST o URI) debe ser el de la sesion.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data:[...]}
     */
    function getParameterCompany(){
        try{
            $dataSession		= $this->parameterCompany_session("edit");
            $companyID			= $dataSession["user"]->companyID;

            //companyID del cliente: solo se compara, nunca se usa para consultar
            $companyIDClient	= /*inicio get post*/ $this->request->getPost("companyID");
            if(!$companyIDClient)
            $companyIDClient	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(),"companyID");//--finuri
            if($companyIDClient && intval($companyIDClient) != intval($companyID))
            throw new \Exception(NOT_ACCESS_CONTROL);

            $objList			= $this->Company_Parameter_Model->get_rowByCompanyIDEditable($companyID);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $objList
            ));//--finjson
        }
        catch(\Exception $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getLine()." ".$ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Recibe JSON crudo {companyID, items:[{companyParameterID, customValue}]} y actualiza solo customValue
     * de los parametros editables de la compania en sesion. Valida todo antes de guardar (todo o nada).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, updated, errors:[...]}
     */
    function saveParameterCompany(){
        try{
            $dataSession		= $this->parameterCompany_session("edit");
            $companyID			= $dataSession["user"]->companyID;
            $body				= $this->request->getJSON(true);

            if(!is_array($body) || !isset($body["items"]) || !is_array($body["items"]))
            throw new \Exception(NOT_PARAMETER);

            if(isset($body["companyID"]) && $body["companyID"] !== "" && intval($body["companyID"]) != intval($companyID))
            throw new \Exception(NOT_ACCESS_CONTROL);

            //Indexar los parametros editables de la compania: solo estos se pueden modificar
            $objListEditable	= $this->Company_Parameter_Model->get_rowByCompanyIDEditable($companyID);
            $mapEditable		= array();
            foreach($objListEditable as $row)
            {
                $mapEditable[intval($row->companyParameterID)] = $row;
            }

            //Validar todo primero; si hay algun error no se guarda nada
            $errors				= array();
            $toSave				= array();
            foreach($body["items"] as $item)
            {
                if(!is_array($item))
                {
                    $errors[] = array("companyParameterID" => 0, "message" => "ELEMENTO INVALIDO");
                    continue;
                }

                $id				= isset($item["companyParameterID"]) ? intval($item["companyParameterID"]) : 0;
                $custom			= isset($item["customValue"]) && !is_array($item["customValue"]) ? trim((string)$item["customValue"]) : "";

                if(!isset($mapEditable[$id]))
                {
                    $errors[] = array("companyParameterID" => $id, "message" => "PARAMETRO NO EDITABLE");
                    continue;
                }

                $msg			= $this->validateParameterCustomValue($mapEditable[$id],$custom);
                if($msg !== "")
                {
                    $errors[] = array("companyParameterID" => $id, "display" => $mapEditable[$id]->display, "message" => $msg);
                    continue;
                }

                if((string)$mapEditable[$id]->customValue !== $custom)
                $toSave[$id] = $custom;
            }

            if(count($errors) > 0)
            {
                return $this->response->setJSON(array(
                    'error'   => true,
                    'message' => "VALORES INVALIDOS",
                    'errors'  => $errors
                ));//--finjson
            }

            $db = db_connect();
            $db->transStart();
            foreach($toSave as $id => $custom)
            {
                $this->Company_Parameter_Model->update_customValue_app_posme($companyID,$id,$custom);
            }
            $db->transComplete();

            if($db->transStatus() === false)
            throw new \Exception("ERROR AL GUARDAR LOS PARAMETROS");

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'updated' => count($toSave),
                'errors'  => array()
            ));//--finjson
        }
        catch(\Exception $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getLine()." ".$ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Recibe JSON crudo {companyID, name, address, abreviature} y actualiza esos tres campos de tb_company
     * de la compania en sesion. Solo roles isAdmin o isAdminCompany. Nunca modifica type ni flavorID.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data:{name, address, abreviature}}
     */
    function saveCompany(){
        try{
            $dataSession		= $this->parameterCompany_session("edit");
            $companyID			= $dataSession["user"]->companyID;
            $body				= $this->request->getJSON(true);

            if(!is_array($body))
            throw new \Exception(NOT_PARAMETER);

            //companyID del cliente: solo se compara, nunca se usa para actualizar
            if(isset($body["companyID"]) && $body["companyID"] !== "" && intval($body["companyID"]) != intval($companyID))
            throw new \Exception(NOT_ACCESS_CONTROL);

            //Campo => [etiqueta, longitud maxima de la columna, obligatorio]
            $fields				= array(
                "name"        => array("NOMBRE",250,true),
                "address"     => array("DIRECCION",550,false),
                "abreviature" => array("ABREVIATURA",255,false)
            );
            $data				= array();
            foreach($fields as $field => $rule)
            {
                $value			= isset($body[$field]) && !is_array($body[$field]) ? trim((string)$body[$field]) : "";
                if($rule[2] && $value === "")
                throw new \Exception("EL CAMPO ".$rule[0]." ES OBLIGATORIO");
                if(!mb_check_encoding($value,"UTF-8") || mb_strlen($value,"UTF-8") > $rule[1])
                throw new \Exception("EL CAMPO ".$rule[0]." ADMITE MAXIMO ".$rule[1]." CARACTERES");
                //Las columnas de tb_company son latin1: no admiten emojis ni caracteres fuera de ese juego
                if($value !== "" && @iconv("UTF-8","ISO-8859-1",$value) === false)
                throw new \Exception("EL CAMPO ".$rule[0]." TIENE CARACTERES NO SOPORTADOS");
                $data[$field]	= $value;
            }

            $objCompany			= $this->Company_Model->get_rowByPK(intval($companyID));
            if(!$objCompany)
            throw new \Exception("LA EMPRESA NO EXISTE");

            $this->Company_Model->update_generalData_app_posme($companyID,$data);

            //Refrescar la compania en sesion para que el cambio se vea sin volver a iniciar sesion
            if(isset($dataSession["company"]) && is_object($dataSession["company"]))
            {
                $objSession					= $dataSession["company"];
                $objSession->name			= $data["name"];
                $objSession->address		= $data["address"];
                $objSession->abreviature	= $data["abreviature"];
                $this->session->set("company",$objSession);
            }

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => $data
            ));//--finjson
        }
        catch(\Exception $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getLine()." ".$ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Devuelve en JSON la configuracion de pantallas (table = "normal": tb_company_page_setting) o las plantillas
     * (table = "large": tb_company_page_setting_large) del tipo de la compania en sesion (keyi = tb_company.type).
     * Con mode = "missing" devuelve los registros 'demo' cuyo controller + method + element no existen en la compania.
     * Solo para roles isAdmin o isAdminCompany.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, companyType, mode, data:[...]}
     */
    function getPageSetting(){
        try{
            $dataSession		= $this->parameterCompany_session("edit");
            $companyID			= $dataSession["user"]->companyID;
            $body				= $this->pageSetting_body();

            //companyID del cliente: solo se compara, nunca se usa para consultar
            if(isset($body["companyID"]) && $body["companyID"] !== "" && intval($body["companyID"]) != intval($companyID))
            throw new \Exception(NOT_ACCESS_CONTROL);

            $table				= isset($body["table"]) ? (string)$body["table"] : "";
            $mode				= isset($body["mode"]) && $body["mode"] === "missing" ? "missing" : "company";
            $model				= $this->pageSetting_model($table);
            $companyType		= $this->pageSetting_companyType($companyID);

            if($mode == "missing")
            $objList			= $companyType == "demo" ? array() : $model->get_rowsEditorMissingFromDemo($companyType);
            else
            $objList			= $model->get_rowsEditorByKey($companyType);

            return $this->pageSetting_json(array(
                'error'       => false,
                'message'     => SUCCESS,
                'companyType' => $companyType,
                'mode'        => $mode,
                'data'        => $objList
            ));
        }
        catch(\Exception $ex){
            return $this->pageSetting_json(array(
                'error'   => true,
                'message' => $ex->getLine()." ".$ex->getMessage()
            ));
        }
    }

    /**
     * Guarda UN registro (una tarjeta) de configuracion de pantallas o de plantillas. Recibe JSON crudo
     * {companyID, table, id, isNew, valuei}. Si isNew = false actualiza solo valuei del registro de la compania;
     * si isNew = true, id es el registro 'demo' de origen: se inserta una copia con keyi = tipo de la compania
     * (o se actualiza si ya existe ese controller + method + element). Nunca modifica registros 'demo'
     * salvo que la compania sea de tipo 'demo'.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, id, keyi, inserted}
     */
    function savePageSetting(){
        try{
            $dataSession		= $this->parameterCompany_session("edit");
            $companyID			= $dataSession["user"]->companyID;
            $body				= $this->request->getJSON(true);

            if(!is_array($body) || !isset($body["id"]) || !array_key_exists("valuei",$body) || is_array($body["valuei"]))
            throw new \Exception(NOT_PARAMETER);

            if(isset($body["companyID"]) && $body["companyID"] !== "" && intval($body["companyID"]) != intval($companyID))
            throw new \Exception(NOT_ACCESS_CONTROL);

            $table				= isset($body["table"]) ? (string)$body["table"] : "";
            $model				= $this->pageSetting_model($table);
            $companyType		= $this->pageSetting_companyType($companyID);
            $id					= intval($body["id"]);
            $isNew				= !empty($body["isNew"]);
            $valuei				= (string)$body["valuei"];	//sin trim: en plantillas los espacios y saltos importan

            $msg				= $this->validatePageSettingValuei($table,$valuei);
            if($msg !== "")
            throw new \Exception($msg);

            $row				= $model->get_rowByPk($id);
            if(!$row)
            throw new \Exception("EL REGISTRO NO EXISTE");

            //Validar pertenencia antes de abrir la transaccion
            //existente: debe ser del tipo de la compania; nuevo: el origen debe ser 'demo'
            if(!$isNew && (string)$row->keyi !== $companyType)
            throw new \Exception(NOT_ACCESS_CONTROL);
            if($isNew && (string)$row->keyi !== "demo")
            throw new \Exception(NOT_ACCESS_CONTROL);

            $inserted			= false;
            $db					= db_connect();
            $db->transStart();
            if(!$isNew)
            {
                $model->updateValueiEditor_app_posme($id,$companyType,$valuei);
                $savedID		= $id;
            }
            else
            {
                //Si ya existe para la compania (doble clic, otra pestana) se actualiza en vez de duplicar
                $exist			= $model->get_rowByKeyControllerMethodElement($companyType,$row->controller,$row->method,$row->element);
                if($exist)
                {
                    $savedID	= intval($exist->{$table == "large" ? "customPageLargeID" : "customPageID"});
                    $model->updateValueiEditor_app_posme($savedID,$companyType,$valuei);
                }
                else
                {
                    $savedID	= $model->insertEditor_app_posme(array(
                        "namei"      => $row->namei,
                        "keyi"       => $companyType,
                        "controller" => $row->controller,
                        "method"     => $row->method,
                        "type"       => $row->type,
                        "flavorID"   => $row->flavorID,
                        "element"    => $row->element,
                        "valuei"     => $valuei,
                        "isActive"   => 1
                    ));
                    $inserted	= true;
                }
            }
            $db->transComplete();

            if($db->transStatus() === false)
            throw new \Exception("ERROR AL GUARDAR EL REGISTRO");

            return $this->pageSetting_json(array(
                'error'    => false,
                'message'  => SUCCESS,
                'id'       => intval($savedID),
                'keyi'     => $companyType,
                'inserted' => $inserted
            ));
        }
        catch(\Exception $ex){
            return $this->pageSetting_json(array(
                'error'   => true,
                'message' => $ex->getLine()." ".$ex->getMessage()
            ));
        }
    }

    /**
     * Pantalla del editor visual de plantillas. Se abre en otra pestana del navegador con el boton Abrir editor
     * visual del tab Plantillas de la pantalla Configuraciones; el codigo se pasa copiando y pegando entre la tarjeta y el editor.
     * No guarda nada: el guardado sigue siendo el boton Guardar de la tarjeta (savePageSetting).
     * Solo para roles isAdmin o isAdminCompany.
     *
     * @return string HTML del editor o el mensaje de error.
     */
    function templateEditor(){
        try{
            $this->parameterCompany_session("edit");

            $config = array(
                'previewUrl' => base_url("app_config_core/templateEditorPreview"),
                'embed'      => true
            );
            return view("app_config_core/template_editor", array("config" => $config));
        }
        catch(\Exception $ex){
            return $this->response->setStatusCode(403)->setBody(htmlentities($ex->getLine()." ".$ex->getMessage(), ENT_QUOTES, "UTF-8"));
        }
    }

    /**
     * Vista previa del editor de plantillas: procesa la plantilla con el Parser de CodeIgniter 4 igual que la
     * impresion (setData + renderString). Recibe JSON crudo {template, data}.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, html}
     */
    function templateEditorPreview(){
        try{
            $this->parameterCompany_session("edit");
            $body		= $this->pageSetting_body();
            $template	= isset($body["template"]) && !is_array($body["template"]) ? (string)$body["template"] : "";
            $data		= isset($body["data"]) && is_array($body["data"]) ? $body["data"] : array();

            //Limite de 2 MB (las plantillas pueden traer logos en base64)
            if(strlen($template) > 2097152)
            throw new \Exception("LA PLANTILLA ES DEMASIADO GRANDE");

            //Instancia no compartida para no mezclar datos con otras plantillas de la peticion
            $html		= \Config\Services::parser(null, null, false)->setData($data, "raw")->renderString($template, null, false);

            return $this->pageSetting_json(array(
                'error'   => false,
                'message' => SUCCESS,
                'html'    => $html
            ));
        }
        catch(\Throwable $ex){
            return $this->pageSetting_json(array(
                'error'   => true,
                'message' => $ex->getLine()." ".$ex->getMessage()
            ));
        }
    }

    /**
     * Lista los .php de primer nivel de app/Config de esta instalacion. Solo rol isAdmin.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data:{critical:[...], files:[{name,size,mtime,sha256,readonly,critical}]}}
     */
    function configList(){
        try{
            $this->configFiles_session("index");
            $dir		= $this->configFiles_configDir();
            $files		= array();
            foreach(scandir($dir) ?: array() as $name)
            {
                $path	= $dir . DIRECTORY_SEPARATOR . $name;
                if(!core_deploy_rules::isConfigName($name) || !is_file($path) || is_link($path))
                continue;

                $real	= realpath($path);
                if($real === false || !core_deploy_company_files::samePath(dirname($real),$dir))
                continue;

                $files[] = array(
                    'name'     => $name,
                    'size'     => filesize($real),
                    'mtime'    => date('Y-m-d H:i:s',filemtime($real)),
                    'sha256'   => hash_file('sha256',$real),
                    'readonly' => core_deploy_rules::isConfigReadonly($name),
                    'critical' => core_deploy_rules::isConfigCritical($name)
                );
            }
            usort($files,function($a,$b){
                return strcasecmp($a['name'],$b['name']);
            });

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array('critical' => core_deploy_rules::$CONFIG_CRITICAL, 'files' => $files)
            ));//--finjson
        }
        catch(\Throwable $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Contenido de un archivo de app/Config para el editor (texto UTF-8 tal cual). Solo rol isAdmin.
     * POST: name.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data:{name, content, sha256, eol, size, readonly, critical}}
     */
    function configRead(){
        try{
            $this->configFiles_session("index");
            $name		= (string)$this->request->getPost("name");
            $path		= $this->configFiles_configPath($name);

            if(filesize($path) > core_deploy_rules::CONFIG_MAX_BYTES)
            throw new \Exception("El archivo supera 512 KB; no se edita desde esta pantalla.");

            $content	= (string)file_get_contents($path);
            if(!core_deploy_company_files::isUtf8($content))
            throw new \Exception("El archivo no esta en UTF-8 valido; no se puede editar desde esta pantalla.");

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => SUCCESS,
                'data'    => array(
                    'name'     => $name,
                    'content'  => $content,
                    'sha256'   => hash('sha256',$content),
                    'eol'      => core_deploy_company_files::detectEol($content),
                    'size'     => strlen($content),
                    'readonly' => core_deploy_rules::isConfigReadonly($name),
                    'critical' => core_deploy_rules::isConfigCritical($name)
                )
            ));//--finjson
        }
        catch(\Throwable $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Guarda un archivo de app/Config de esta instalacion. Solo rol isAdmin.
     * Valida (nombre, solo lectura, vacio, UTF-8, tamano, sintaxis, critico, hash leido), conserva el fin de linea
     * original, respalda, escribe de forma atomica y comprueba que el sistema siga respondiendo; si no, restaura.
     * POST: name, content (sin trim), sha (SHA-256 leido al abrir), confirm ("1" para archivos criticos).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data:{sha256, backup, pingOk, restored}}
     */
    function configSave(){
        try{
            $dataSession	= $this->configFiles_session("edit");
            $name			= (string)$this->request->getPost("name");
            $content		= $this->request->getPost("content");	//sin trim: los espacios y saltos importan
            $sha			= (string)$this->request->getPost("sha");
            $confirm		= (string)$this->request->getPost("confirm");

            if(!core_deploy_rules::isConfigName($name))
            throw new \Exception("Nombre de archivo de configuracion invalido.");
            if(core_deploy_rules::isConfigReadonly($name))
            throw new \Exception("app/Config/" . $name . " es de solo lectura.");

            $path			= $this->configFiles_configPath($name);

            if(!is_string($content) || trim($content) === "")
            throw new \Exception("El contenido esta vacio.");
            if(!core_deploy_company_files::isUtf8($content))
            throw new \Exception("El contenido no es UTF-8 valido.");
            if(strlen($content) > core_deploy_rules::CONFIG_MAX_BYTES)
            throw new \Exception("El contenido supera 512 KB.");

            $lint			= core_deploy_package::lintPhp($content);
            if($lint !== null)
            {
                //Solo la linea: el detalle del parser puede citar valores del archivo
                $line		= preg_match('/l\x{00ED}nea\s+(\d+)/u',$lint,$m) ? $m[1] : "?";
                throw new \Exception("Error de sintaxis: linea " . $line . ".");
            }

            if(core_deploy_rules::isConfigCritical($name) && $confirm !== "1")
            throw new \Exception("app/Config/" . $name . " es critico; marque la confirmacion.");

            $previous		= (string)file_get_contents($path);
            if(!hash_equals(hash('sha256',$previous),$sha))
            throw new \Exception("El archivo cambio; vuelva a abrirlo.");

            //El navegador envia LF: se devuelve al fin de linea que tenia el archivo
            $final			= core_deploy_company_files::applyEol($content,core_deploy_company_files::detectEol($previous));
            $relative		= core_deploy_rules::CONFIG_DIR . $name;
            $backup			= $this->configFiles_newBackup();
            $this->configFiles_backupFile($path,$backup["dir"],$relative);
            $backupPath		= "writable/" . core_deploy_rules::AGENT_DIR . "/" . core_deploy_rules::FILES_BACKUP_DIR . "/" . $backup["id"] . "/" . $relative;

            core_deploy_files::writeAtomic($path,$final);
            $this->configFiles_invalidateOpcache($path);

            $userName		= isset($dataSession["user"]->nickname) ? (string)$dataSession["user"]->nickname : "";
            $pingOk			= $this->configSelfCheck();
            if(!$pingOk)
            {
                $restored	= false;
                try{
                    core_deploy_files::writeAtomic($path,$previous);
                    $this->configFiles_invalidateOpcache($path);
                    $restored = true;
                }
                catch(\Throwable $exRestore){
                    $restored = false;
                }

                $this->configFiles_log("config local | app/Config/" . $name . " | antes " . hash('sha256',$previous) . " | despues " . hash('sha256',$final) . " | pingOk no | restored " . ($restored ? "si" : "no") . " | por " . $userName);

                if(!$restored)
                throw new \Exception("Guardado, pero el sistema dejo de responder y no se pudo restaurar el original: restaurelo manualmente desde " . $backupPath . ".");
                throw new \Exception("Guardado, pero el sistema dejo de responder: se restauro el original.");
            }

            $this->configFiles_log("config local | app/Config/" . $name . " | antes " . hash('sha256',$previous) . " | despues " . hash('sha256',$final) . " | pingOk si | restored no | por " . $userName);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => "Guardado.",
                'data'    => array(
                    'sha256'   => hash('sha256',$final),
                    'backup'   => $backupPath,
                    'pingOk'   => true,
                    'restored' => false
                )
            ));//--finjson
        }
        catch(\Throwable $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Reemplaza los logos de esta instalacion (lista fija core_deploy_rules::$LOGO_FILES en public/resource/img/logos).
     * Multipart: logo_1..logo_4 (posicion en la lista fija); sameForAll = "1" usa un solo archivo para los 4.
     * Cada imagen se re-codifica con GD (prepareLogo); se procesan todos aunque uno falle. Rol isAdmin o isAdminCompany.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data:{files:[{name,ok,size,width,height,message}], warnings:[...]}}
     */
    function logoUpload(){
        try{
            $dataSession	= $this->parameterCompany_session("edit");
            $logoNames		= core_deploy_rules::$LOGO_FILES;
            $maxBytes		= core_deploy_rules::LOGO_MAX_BYTES;
            $sameForAll		= (string)$this->request->getPost("sameForAll") === "1";
            $userName		= isset($dataSession["user"]->nickname) ? (string)$dataSession["user"]->nickname : "";

            //Archivos adjuntos por campo (logo_1..logo_4 = posicion 0..3 de la lista fija)
            $received		= array();
            foreach($logoNames as $index => $logoName)
            {
                $file		= $this->request->getFile("logo_" . ($index + 1));
                if(!$file || $file->getError() === UPLOAD_ERR_NO_FILE)
                continue;

                $item		= array('name' => $logoName, 'binary' => null, 'error' => null);
                if(!$file->isValid())
                $item["error"]	= "No se recibio el archivo: " . $file->getErrorString();
                else if($file->getSize() > $maxBytes)
                $item["error"]	= "La imagen recibida supera 1 MB.";
                else
                $item["binary"]	= (string)file_get_contents($file->getTempName());
                $received[]	= $item;
            }

            $items			= array();
            if($sameForAll)
            {
                if(count($received) !== 1)
                throw new \Exception("Con 'el mismo logo para todos' adjunte exactamente un archivo.");
                foreach($logoNames as $logoName)
                $items[]	= array('name' => $logoName, 'binary' => $received[0]["binary"], 'error' => $received[0]["error"]);
            }
            else
            {
                if(count($received) === 0)
                throw new \Exception("Adjunte al menos un logo.");
                $items		= $received;
            }

            //Sin ensureDir: esa carpeta es publica y no debe recibir el .htaccess de bloqueo
            $dir			= FCPATH . core_deploy_rules::LOGO_DIR;
            if(!is_dir($dir) && !@mkdir($dir,0755,true) && !is_dir($dir))
            throw new \Exception("No se pudo crear la carpeta " . core_deploy_rules::LOGO_DIR . ".");

            $files			= array();
            $warnings		= array();
            $backup			= null;	//una sola carpeta de respaldo por peticion, creada solo si hace falta
            foreach($items as $item)
            {
                $name		= (string)$item["name"];
                $entry		= array('name' => $name, 'ok' => false, 'size' => 0, 'width' => 0, 'height' => 0, 'message' => '');
                try{
                    if(!empty($item["error"]))
                    throw new \Exception($item["error"]);

                    $logo	= core_deploy_company_files::prepareLogo($item["binary"],$name);
                    $target	= $dir . $name;
                    if(is_link($target))
                    throw new \Exception("Ruta no permitida: " . $name . ".");

                    if(is_file($target))
                    {
                        if($backup === null)
                        $backup = $this->configFiles_newBackup();
                        $this->configFiles_backupFile($target,$backup["dir"],"public/" . core_deploy_rules::LOGO_DIR . $name);
                    }
                    core_deploy_files::writeAtomic($target,$logo["binary"]);

                    $entry["ok"]		= true;
                    $entry["size"]		= strlen($logo["binary"]);
                    $entry["width"]		= $logo["width"];
                    $entry["height"]	= $logo["height"];
                    $entry["message"]	= "Actualizado.";
                    $warnings			= array_merge($warnings,$logo["warnings"]);
                    $this->configFiles_log("logo local | " . $name . " | sha " . hash('sha256',$logo["binary"]) . " | " . $logo["width"] . "x" . $logo["height"] . " | por " . $userName);
                }
                catch(\Throwable $exLogo){
                    $entry["message"]	= $exLogo->getMessage();
                    $this->configFiles_log("logo local | " . $name . " | ERROR " . $exLogo->getMessage() . " | por " . $userName);
                }
                $files[]	= $entry;
            }

            //Los tickets leen el logo desde PATH_FILE_OF_APP_ROOT: avisar si no es esta instalacion
            if(defined('PATH_FILE_OF_APP_ROOT') && !core_deploy_company_files::samePath(realpath(constant('PATH_FILE_OF_APP_ROOT')),realpath(FCPATH . 'resource')))
            $warnings[]		= "PATH_FILE_OF_APP_ROOT no apunta a public/resource de esta instalacion: los tickets pueden seguir usando otro logo.";

            $result			= array('files' => $files, 'warnings' => $warnings);
            $okCount		= count(array_filter($files,function($f){ return $f["ok"]; }));
            if($okCount === 0)
            {
                return $this->response->setJSON(array(
                    'error'   => true,
                    'message' => "No se pudo actualizar ningun logo: " . implode(" | ",array_map(function($f){ return $f["name"] . ": " . $f["message"]; },$files)),
                    'data'    => $result
                ));//--finjson
            }

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => $okCount === count($files) ? "Logos actualizados." : "Algunos logos no se actualizaron.",
                'data'    => $result
            ));//--finjson
        }
        catch(\Throwable $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Reset: ejecuta public/resource/file_sql/script_start_clear_base.sql sobre la BD de la conexion actual.
     * Antes saca un respaldo .sql completo de la BD (writable/posme_deploy/reset_backup); si el respaldo falla no
     * se ejecuta nada. Solo rol isAdmin. POST: confirm = "RESET". El navegador cierra la sesion al terminar.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface JSON {error, message, data:{backup, executed, total}}
     */
    function resetDatabase(){
        try{
            $dataSession	= $this->configFiles_session("edit");
            $confirm		= (string)$this->request->getPost("confirm");
            if($confirm !== "RESET")
            throw new \Exception("Escriba RESET para confirmar.");

            $scriptPath		= FCPATH . "resource/file_sql/script_start_clear_base.sql";
            if(!is_file($scriptPath))
            throw new \Exception("No existe el archivo resource/file_sql/script_start_clear_base.sql.");

            $statements		= $this->reset_splitSql((string)file_get_contents($scriptPath));
            if(count($statements) == 0)
            throw new \Exception("El archivo script_start_clear_base.sql no tiene sentencias.");

            //Regla: sin respaldo no se borra nada
            $db				= db_connect();
            $backupPath		= $this->reset_backupDatabase($db);

            $userName		= isset($dataSession["user"]->nickname) ? (string)$dataSession["user"]->nickname : "";
            $executed		= 0;
            foreach($statements as $index => $sql)
            {
                $ok			= false;
                $detail		= "";
                try{
                    $ok		= $db->query($sql) !== false;
                }
                catch(\Throwable $exSql){
                    $detail	= $exSql->getMessage();
                }

                if(!$ok)
                {
                    $this->configFiles_log("reset local | bd " . $db->database . " | fallo sentencia " . ($index + 1) . " de " . count($statements) . " | respaldo " . $backupPath . " | por " . $userName);
                    throw new \Exception("Fallo la sentencia " . ($index + 1) . " de " . count($statements) . " (" . mb_substr(preg_replace('/\s+/',' ',$sql),0,80) . "). " . $detail . " Las anteriores ya se aplicaron; respaldo: " . $backupPath);
                }
                $executed++;
            }

            $this->configFiles_log("reset local | bd " . $db->database . " | " . $executed . " sentencias | respaldo " . $backupPath . " | por " . $userName);

            return $this->response->setJSON(array(
                'error'   => false,
                'message' => "Reset aplicado.",
                'data'    => array(
                    'backup'   => $backupPath,
                    'executed' => $executed,
                    'total'    => count($statements)
                )
            ));//--finjson
        }
        catch(\Throwable $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Renombra la carpeta principal del sistema (la que contiene app/, public/, system/...) y cambia
     * APP_COMERCE_NAME en app/Config/Constants.php al mismo nombre. Solo rol isAdmin. POST: folderName.
     * Valida que la carpeta destino no exista. Respalda Constants.php; si el renombrado falla lo restaura.
     * La sesion se destruye antes de renombrar (el archivo de sesion vive dentro de la carpeta) y, tras
     * renombrar, se responde y termina sin volver a cargar codigo de la ruta vieja.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|void JSON {error, message, data:{folder, newUrl, pathsWarning}}
     */
    function renameFolder(){
        try{
            $dataSession	= $this->configFiles_session("edit");
            $newName		= trim((string)$this->request->getPost("folderName"));
            if(!preg_match('/^[A-Za-z0-9_-]{1,60}$/',$newName))
            throw new \Exception("Nombre de carpeta invalido: solo letras, numeros, guion y guion bajo (maximo 60).");

            $root			= realpath(ROOTPATH);
            if($root === false || !is_dir($root))
            throw new \Exception("No se encontro la carpeta del sistema.");
            $root			= rtrim($root,"\\/");
            $parent			= dirname($root);
            $current		= basename($root);

            if(strcasecmp($newName,$current) === 0)
            throw new \Exception("La carpeta ya se llama " . $current . ".");

            //Regla: la carpeta destino no debe existir (archivo, carpeta o enlace)
            $target			= $parent . DIRECTORY_SEPARATOR . $newName;
            if(file_exists($target) || is_link($target))
            throw new \Exception("Ya existe una carpeta o archivo llamado " . $newName . " en " . $parent . ".");

            //Constants.php: cambiar APP_COMERCE_NAME (debe aparecer una sola vez)
            $constantsPath	= $this->configFiles_configPath("Constants.php");
            $previous		= (string)file_get_contents($constantsPath);
            $pattern		= '/define\(\s*([\'"])APP_COMERCE_NAME\1\s*,\s*([\'"])[^\'"]*\2\s*\)/';
            if(preg_match_all($pattern,$previous) !== 1)
            throw new \Exception("No se encontro una unica definicion de APP_COMERCE_NAME en Constants.php.");
            $final			= preg_replace($pattern,'define(\'APP_COMERCE_NAME\',"' . $newName . '")',$previous,1);

            $lint			= core_deploy_package::lintPhp($final);
            if($lint !== null)
            throw new \Exception("Constants.php quedaria con error de sintaxis; no se aplico.");

            $backup			= $this->configFiles_newBackup();
            $this->configFiles_backupFile($constantsPath,$backup["dir"],core_deploy_rules::CONFIG_DIR . "Constants.php");
            $backupPath		= "writable/" . core_deploy_rules::AGENT_DIR . "/" . core_deploy_rules::FILES_BACKUP_DIR . "/" . $backup["id"] . "/" . core_deploy_rules::CONFIG_DIR . "Constants.php";

            $userName		= isset($dataSession["user"]->nickname) ? (string)$dataSession["user"]->nickname : "";
            $pathsWarning	= $this->rename_pathsWithFolder($current);
            $newUrl			= $this->rename_newUrl($newName);
            $oldName		= APP_COMERCE_NAME;

            core_deploy_files::writeAtomic($constantsPath,$final);
            $this->configFiles_invalidateOpcache($constantsPath);
            $this->configFiles_log("rename local | carpeta " . $current . " -> " . $newName . " | APP_COMERCE_NAME " . $oldName . " -> " . $newName . " | respaldo " . $backupPath . " | por " . $userName);

            //Logout: el archivo de sesion (writable/session) queda abierto y bloquea el renombrado en Windows
            $this->session->destroy();
            //El proceso no debe tener su directorio de trabajo dentro de la carpeta a renombrar
            @chdir($parent);

            $renamed		= @rename($root,$target);
            if(!$renamed)
            {
                $error		= error_get_last();
                try{
                    core_deploy_files::writeAtomic($constantsPath,$previous);
                    $this->configFiles_invalidateOpcache($constantsPath);
                    $restored = true;
                }
                catch(\Throwable $exRestore){
                    $restored = false;
                }
                $this->configFiles_log("rename local | fallo rename " . $current . " -> " . $newName . " | restored " . ($restored ? "si" : "no") . " | por " . $userName);

                throw new \Exception("No se pudo renombrar la carpeta (" . ($error ? $error["message"] : "sin detalle") . "). Cierre los programas que tengan archivos abiertos dentro de ella (editor, consola, git) e intentelo de nuevo. " . ($restored ? "Constants.php se restauro." : "Constants.php NO se pudo restaurar: use el respaldo " . $backupPath . ".") . " La sesion se cerro: vuelva a entrar.");
            }

            //Ya no se puede cargar nada de la ruta vieja: se responde y se termina aqui
            if(function_exists('opcache_reset'))
            @opcache_reset();
            header("Content-Type: application/json; charset=UTF-8");
            echo json_encode(array(
                'error'   => false,
                'message' => "Carpeta renombrada a " . $newName . ".",
                'data'    => array(
                    'folder'       => $newName,
                    'newUrl'       => $newUrl,
                    'pathsWarning' => $pathsWarning
                )
            ));
            exit;
        }
        catch(\Throwable $ex){
            return $this->response->setJSON(array(
                'error'   => true,
                'message' => $ex->getMessage()
            ));//--finjson
        }
    }

    /**
     * Lee el cuerpo de la peticion: JSON crudo o, si no viene JSON, los campos POST.
     *
     * @return array Datos recibidos.
     */
    protected function pageSetting_body(){
        $body = null;
        try{
            $body = $this->request->getJSON(true);
        }
        catch(\Exception $ex){
            $body = null;
        }
        if(!is_array($body))
        $body = (array)$this->request->getPost();
        return $body;
    }

    /**
     * Modelo segun la tabla pedida: "normal" (tb_company_page_setting) o "large" (tb_company_page_setting_large).
     *
     * @param string $table "normal" o "large".
     * @return object Modelo.
     */
    protected function pageSetting_model($table){
        if($table === "normal")
        return $this->Company_Page_Setting_Model;
        if($table === "large")
        return new \App\Models\Company_Page_Setting_Large_Model();
        throw new \Exception(NOT_PARAMETER);
    }

    /**
     * Tipo de la compania (tb_company.type), que es el keyi de las tablas de configuracion.
     *
     * @param int $companyID Compania en sesion.
     * @return string Tipo de la compania.
     */
    protected function pageSetting_companyType($companyID){
        $objCompany		= $this->Company_Model->get_rowByPK(intval($companyID));
        $companyType	= $objCompany ? trim((string)$objCompany->type) : "";
        if($companyType === "")
        throw new \Exception("LA EMPRESA NO TIENE TIPO CONFIGURADO (tb_company.type)");
        return $companyType;
    }

    /**
     * Respuesta JSON tolerante a bytes no UTF-8 (las plantillas blob pueden traerlos y json_encode fallaria).
     *
     * @param array $data Respuesta.
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function pageSetting_json($data){
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if($json === false)
        $json = json_encode(array('error' => true, 'message' => 'ERROR AL CODIFICAR LA RESPUESTA'));
        return $this->response->setContentType('application/json')->setBody($json);
    }

    /**
     * Valida valuei: siempre texto. En "normal" (varchar 4000) maximo 4000 caracteres y sin caracteres de 4 bytes
     * (servidores MariaDB 5.5 en utf8). En "large" (blob) solo se exige UTF-8 valido.
     *
     * @param string $table  "normal" o "large".
     * @param string $valuei Valor propuesto.
     * @return string "" si es valido, o el mensaje de error.
     */
    protected function validatePageSettingValuei($table,$valuei){
        if(!mb_check_encoding($valuei,"UTF-8"))
        return "CARACTERES NO SOPORTADOS";

        if($table === "normal")
        {
            if(mb_strlen($valuei,"UTF-8") > 4000)
            return "MAXIMO 4000 CARACTERES";
            if(preg_match('/[\x{10000}-\x{10FFFF}]/u',$valuei))
            return "CARACTERES NO SOPORTADOS (EMOJIS)";
        }
        return "";
    }

    /**
     * Autentica, valida permisos (urlPermited / urlPermissionCmd) y que el rol en sesion sea isAdmin o isAdminCompany.
     * Se usa en la pantalla Configuraciones y en sus endpoints AJAX.
     *
     * @param string $cmd Comando de permiso a validar ("index" o "edit").
     * @return array Datos de la sesion.
     */
    protected function parameterCompany_session($cmd){
        if(!$this->core_web_authentication->isAuthenticated())
        throw new \Exception(USER_NOT_AUTENTICATED);
        $dataSession		= $this->session->get();

        if(APP_NEED_AUTHENTICATION == true){
            $permited = false;
            $permited = $this->core_web_permission->urlPermited(get_class($this),"index",URL_SUFFIX,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
            if(!$permited)
            throw new \Exception(NOT_ACCESS_CONTROL);

            $resultPermission		= $this->core_web_permission->urlPermissionCmd(get_class($this),$cmd,URL_SUFFIX,$dataSession,$dataSession["menuTop"],$dataSession["menuLeft"],$dataSession["menuBodyReport"],$dataSession["menuBodyTop"],$dataSession["menuHiddenPopup"]);
            if ($resultPermission 	== PERMISSION_NONE)
            throw new \Exception(NOT_ALL_EDIT);
        }

        //Regla de negocio: los parametros afectan a toda la compania, solo administradores
        if(!$this->core_web_report_builder->isAdminCompany($dataSession))
        throw new \Exception(NOT_ACCESS_CONTROL);

        return $dataSession;
    }

    /**
     * Valida el customValue de un parametro segun su tipo (tb_parameter.type): bool, int, decimal, text,
     * datetime o combobox (opciones separadas por coma en tb_parameter.source). Si type esta vacio o no es
     * reconocido, el tipo se detecta a partir de value. Vacio siempre es valido. Maximo 300 caracteres.
     *
     * @param object $row    Fila de get_rowByCompanyIDEditable (type, source, value...).
     * @param string $custom Valor propuesto para customValue (ya con trim).
     * @return string "" si es valido, o el mensaje de error.
     */
    protected function validateParameterCustomValue($row,$custom){
        if($custom === "")
        return "";

        if(mb_strlen($custom,"UTF-8") > 300)
        return "MAXIMO 300 CARACTERES";

        //La columna es utf8 (3 bytes): no admite caracteres de 4 bytes como emojis
        if(preg_match('/[\x{10000}-\x{10FFFF}]/u',$custom) || !mb_check_encoding($custom,"UTF-8"))
        return "CARACTERES NO SOPORTADOS";

        $type			= strtolower(trim((string)(isset($row->type) ? $row->type : "")));
        $typeValid		= array("bool","int","decimal","text","datetime","combobox");

        //Sin tipo configurado: detectar por value
        if(!in_array($type,$typeValid,true))
        {
            $value		= trim((string)$row->value);
            if(in_array(strtolower($value),array("true","false"),true))
            $type		= "bool";
            else if(preg_match('/^-?\d+$/',$value))
            $type		= "int";
            else if(preg_match('/^-?\d+\.\d+$/',$value))
            $type		= "decimal";
            else if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))
            $type		= "datetime";
            else
            $type		= "text";
        }

        switch($type)
        {
            case "bool":
                return in_array(strtolower($custom),array("true","false"),true) ? "" : "DEBE SER true O false";
            case "int":
                return preg_match('/^-?\d+$/',$custom) ? "" : "DEBE SER ENTERO";
            case "decimal":
                return preg_match('/^-?\d+(\.\d+)?$/',$custom) ? "" : "DEBE SER DECIMAL";
            case "datetime":
                $date	= \DateTime::createFromFormat('!Y-m-d',$custom);
                return ($date && $date->format('Y-m-d') === $custom) ? "" : "DEBE SER FECHA yyyy-mm-dd";
            case "combobox":
                $options	= array();
                foreach(explode(",",(string)(isset($row->source) ? $row->source : "")) as $option)
                {
                    $option	= trim($option);
                    if($option !== "")
                    $options[] = $option;
                }
                return in_array($custom,$options,true) ? "" : "DEBE SER UNA DE LAS OPCIONES: ".implode(", ",$options);
            default:
                return "";
        }
    }

    /**
     * Indica si el rol en sesion es isAdmin (unico que puede ver y editar app/Config).
     *
     * @param array $dataSession Datos de la sesion.
     * @return bool
     */
    protected function configFiles_isAdmin($dataSession){
        return isset($dataSession["role"]) && is_object($dataSession["role"]) && isset($dataSession["role"]->isAdmin) && (int)$dataSession["role"]->isAdmin === 1;
    }

    /**
     * Autentica y valida permisos con parameterCompany_session y ademas exige rol isAdmin.
     *
     * @param string $cmd Comando de permiso ("index" para leer, "edit" para guardar).
     * @return array Datos de la sesion.
     */
    protected function configFiles_session($cmd){
        $dataSession = $this->parameterCompany_session($cmd);
        if(!$this->configFiles_isAdmin($dataSession))
        throw new \Exception(NOT_ACCESS_CONTROL);
        return $dataSession;
    }

    /**
     * Carpeta real app/Config de esta instalacion.
     *
     * @return string Ruta absoluta.
     */
    protected function configFiles_configDir(){
        $dir = realpath(ROOTPATH . core_deploy_rules::CONFIG_DIR);
        if($dir === false || !is_dir($dir))
        throw new \Exception("No se encontro la carpeta app/Config.");
        return $dir;
    }

    /**
     * Ruta segura de un archivo de app/Config: nombre valido, existente, sin enlaces simbolicos
     * y resuelto dentro de la propia carpeta.
     *
     * @param string $name Nombre del archivo.
     * @return string Ruta absoluta.
     */
    protected function configFiles_configPath($name){
        if(!core_deploy_rules::isConfigName($name))
        throw new \Exception("Nombre de archivo de configuracion invalido.");

        $dir	= $this->configFiles_configDir();
        $path	= $dir . DIRECTORY_SEPARATOR . $name;
        if(!is_file($path) || is_link($path))
        throw new \Exception("No existe el archivo app/Config/" . $name . ".");

        $real	= realpath($path);
        if($real === false || !core_deploy_company_files::samePath(dirname($real),$dir))
        throw new \Exception("Ruta no permitida: app/Config/" . $name . ".");
        return $real;
    }

    /**
     * Crea una carpeta de respaldo nueva en WRITEPATH/posme_agent/files_backup y conserva solo las mas recientes.
     *
     * @return array ['id', 'dir']
     */
    protected function configFiles_newBackup(){
        $parent	= core_deploy_files::ensureDir(WRITEPATH . core_deploy_rules::AGENT_DIR . "/" . core_deploy_rules::FILES_BACKUP_DIR);
        $id		= core_deploy_company_files::newBackupID();
        $dir	= core_deploy_files::ensureDir($parent . "/" . $id);
        core_deploy_files::pruneDirs($parent,core_deploy_rules::FILES_KEEP_BACKUPS,$id);
        return array('id' => $id, 'dir' => $dir);
    }

    /**
     * Copia un archivo existente a la carpeta de respaldo conservando su ruta relativa.
     *
     * @param string $source    Archivo a respaldar.
     * @param string $backupDir Carpeta de respaldo.
     * @param string $relative  Ruta relativa dentro del respaldo (ej. app/Config/App.php).
     * @return void
     */
    protected function configFiles_backupFile($source,$backupDir,$relative){
        $target = $backupDir . "/" . $relative;
        if(!is_dir(dirname($target)) && !@mkdir(dirname($target),0755,true) && !is_dir(dirname($target)))
        throw new \Exception("No se pudo crear la carpeta de respaldo.");
        if(!@copy($source,$target))
        throw new \Exception("No se pudo respaldar " . $relative . ".");
    }

    /**
     * Invalida la cache de opcode de un archivo recien escrito.
     *
     * @param string $path Ruta del archivo.
     * @return void
     */
    protected function configFiles_invalidateOpcache($path){
        if(function_exists('opcache_invalidate'))
        @opcache_invalidate($path,true);
    }

    /**
     * Agrega una linea al log de configuracion y logos (writable/posme_deploy/files.log).
     * Nunca registra contenido de archivos; si falla no interrumpe la operacion.
     *
     * @param string $message Texto a registrar.
     * @return void
     */
    protected function configFiles_log($message){
        try{
            $dir = core_deploy_files::ensureDir(WRITEPATH . core_deploy_rules::CONSOLE_DIR);
            @file_put_contents($dir . "/files.log","[" . date('Y-m-d H:i:s') . "] " . str_replace(array("\r","\n")," ",(string)$message) . "\n",FILE_APPEND | LOCK_EX);
        }
        catch(\Throwable $ex){
            //el log es opcional
        }
    }

    /**
     * Autocomprobacion tras guardar un archivo de app/Config: GET a core_acount/login sin cookies (timeout 15 s).
     * OK si responde 2xx/3xx, un 2xx trae contenido y no muestra un error fatal de PHP. Protected para simularla en pruebas.
     * Si la extension curl no esta disponible no se puede comprobar y se considera OK.
     *
     * @return bool true si el sistema sigue respondiendo.
     */
    protected function configSelfCheck(){
        if(!function_exists('curl_init'))
        return true;

        $url	= base_url("core_acount/login");
        $ch		= curl_init($url);
        curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
        curl_setopt($ch,CURLOPT_HTTPGET,true);
        curl_setopt($ch,CURLOPT_FOLLOWLOCATION,false);
        curl_setopt($ch,CURLOPT_CONNECTTIMEOUT,15);
        curl_setopt($ch,CURLOPT_TIMEOUT,15);

        //En localhost el certificado suele ser autofirmado
        $host	= strtolower((string)parse_url($url,PHP_URL_HOST));
        if(in_array($host,array("localhost","127.0.0.1","::1","[::1]"),true))
        {
            curl_setopt($ch,CURLOPT_SSL_VERIFYPEER,false);
            curl_setopt($ch,CURLOPT_SSL_VERIFYHOST,0);
        }

        $body	= curl_exec($ch);
        $code	= (int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        curl_close($ch);

        if($body === false || $code < 200 || $code >= 400)
        return false;

        //Con display_errors activo un error fatal puede llegar con codigo 200
        if($code < 300 && (trim((string)$body) === "" || stripos((string)$body,"Fatal error") !== false))
        return false;

        return true;
    }

    /**
     * Separa un script SQL en sentencias: quita comentarios (-- , # y bloques) y corta en cada punto y coma
     * que no este dentro de una cadena entre comillas.
     *
     * @param string $sql Contenido del archivo .sql.
     * @return array Sentencias sin el punto y coma final.
     */
    protected function reset_splitSql($sql){
        $statements	= array();
        $buffer		= "";
        $quote		= "";
        $length		= strlen($sql);
        for($i = 0; $i < $length; $i++)
        {
            $char	= $sql[$i];
            $next	= $i + 1 < $length ? $sql[$i + 1] : "";

            if($quote !== "")
            {
                $buffer .= $char;
                if($char === "\\" && $next !== "")
                {
                    $buffer .= $next;
                    $i++;
                }
                else if($char === $quote)
                $quote = "";
                continue;
            }

            //Comentario de linea: -- (seguido de espacio) o #
            if(($char === "-" && $next === "-" && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) || $char === "#")
            {
                $end	= strpos($sql,"\n",$i);
                $i		= $end === false ? $length : $end;
                $buffer .= "\n";
                continue;
            }
            //Comentario de bloque
            if($char === "/" && $next === "*")
            {
                $end	= strpos($sql,"*/",$i + 2);
                $i		= $end === false ? $length : $end + 1;
                $buffer .= " ";
                continue;
            }

            if($char === "'" || $char === '"' || $char === "`")
            $quote = $char;

            if($char === ";")
            {
                if(trim($buffer) !== "")
                $statements[] = trim($buffer);
                $buffer = "";
                continue;
            }
            $buffer .= $char;
        }
        if(trim($buffer) !== "")
        $statements[] = trim($buffer);
        return $statements;
    }

    /**
     * Respaldo completo (.sql) de la BD de la conexion recibida con core_mysql_dump, en
     * writable/posme_deploy/reset_backup/<bd>_<fecha>.sql. Lanza excepcion si no queda un archivo con contenido.
     *
     * @param \CodeIgniter\Database\BaseConnection $db Conexion actual.
     * @return string Ruta relativa del respaldo.
     */
    protected function reset_backupDatabase($db){
        $dir		= core_deploy_files::ensureDir(WRITEPATH . core_deploy_rules::CONSOLE_DIR . "/reset_backup");
        $database	= (string)$db->database;
        $fileName	= preg_replace('/[^A-Za-z0-9_-]/','_',$database) . "_" . date("Ymd_His") . ".sql";
        $dsn		= "mysql:host=" . $db->hostname . (!empty($db->port) ? ";port=" . $db->port : "") . ";dbname=" . $database;

        try{
            $dump	= new \App\Libraries\core_mysql_dump($dsn,$db->username,$db->password);
            $dump->start($dir . "/" . $fileName);
        }
        catch(\Throwable $ex){
            throw new \Exception("No se pudo respaldar la base de datos; no se ejecuto el reset. " . $ex->getMessage());
        }

        clearstatcache();
        if(!is_file($dir . "/" . $fileName) || filesize($dir . "/" . $fileName) == 0)
        throw new \Exception("El respaldo de la base de datos quedo vacio; no se ejecuto el reset.");

        return "writable/" . core_deploy_rules::CONSOLE_DIR . "/reset_backup/" . $fileName;
    }

    /**
     * Nombres de las constantes de ruta de Constants.php que todavia contienen el nombre de la carpeta actual
     * (no se cambian al renombrar; el usuario las corrige a mano).
     *
     * @param string $folder Nombre actual de la carpeta.
     * @return array Nombres de constantes.
     */
    protected function rename_pathsWithFolder($folder){
        $result	= array();
        foreach(array("PATH_FILE_OF_APP","PATH_FILE_OF_APP_ROOT","PATH_FILE_OF_APP_SYSTEM","PATH_FILE_OF_UPLOAD_WRITE","APP_URL_RESOURCE_CSS_JS") as $name)
        {
            if(!defined($name))
            continue;
            $value = str_replace("\\","/",(string)constant($name));
            if(preg_match('#/' . preg_quote($folder,'#') . '(/|$)#i',$value))
            $result[] = $name;
        }
        return $result;
    }

    /**
     * URL del sistema con el nombre nuevo: reemplaza /APP_COMERCE_NAME/ en la URL base.
     *
     * @param string $newName Nombre nuevo.
     * @return string URL terminada en /.
     */
    protected function rename_newUrl($newName){
        $base	= rtrim(base_url(),"/") . "/";
        $old	= "/" . APP_COMERCE_NAME . "/";
        $pos	= strpos($base,$old);
        if($pos === false)
        return $base;
        return substr($base,0,$pos) . "/" . $newName . "/";
    }
}
