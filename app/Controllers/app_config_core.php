<?php
//posme:2026-11-28
namespace App\Controllers;

/**
 * Pantalla Configuraciones: parametros editables de la compania, datos generales (tb_company),
 * configuracion de pantallas / plantillas (tb_company_page_setting y _large) y editor visual de plantillas.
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
}
