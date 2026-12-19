<?php
//posme:2026-12-08
namespace App\Libraries;

/**
 * Protocolo ADMS (push) de los relojes biometricos ZKTeco.
 *
 * Libreria pura: no accede a la base de datos ni a la sesion. Solo interpreta el texto que
 * envia el reloj (/iclock/cdata, /iclock/getrequest, /iclock/devicecmd) y arma el texto
 * de respuesta y de los comandos. Se puede probar sin CodeIgniter.
 */
class core_web_iclock
{
    const NAME_MAX_LENGTH = 24;

    /**
     * Normaliza el cuerpo recibido: quita BOM, unifica saltos de linea y descarta lineas vacias.
     *
     * @param string $body Cuerpo crudo.
     * @return array Lineas sin CR/LF y sin espacios a la derecha.
     */
    function normalizeLines($body)
    {
        $body = (string)$body;
        if (substr($body, 0, 3) === "\xEF\xBB\xBF") {
            $body = substr($body, 3);
        }
        $body   = str_replace(array("\r\n", "\r"), "\n", $body);
        $result = array();
        foreach (explode("\n", $body) as $line) {
            $line = rtrim($line, " \0\x0B");
            if (trim($line) === "") {
                continue;
            }
            $result[] = $line;
        }
        return $result;
    }

    /**
     * Separa una linea "k=v<TAB>k=v" en un mapa. Cada par se divide por el primer '='.
     * Un token sin '=' se guarda con valor vacio.
     *
     * @param string $line Linea sin el prefijo de tipo (USER, FP, BIODATA...).
     * @return array Mapa clave => valor (claves tal como llegan).
     */
    function parseKeyValueLine($line)
    {
        $result = array();
        foreach (explode("\t", (string)$line) as $token) {
            $token = trim($token);
            if ($token === "") {
                continue;
            }
            $pos = strpos($token, "=");
            if ($pos === false) {
                $result[$token] = "";
                continue;
            }
            $key          = trim(substr($token, 0, $pos));
            $result[$key] = substr($token, $pos + 1);
        }
        return $result;
    }

    /**
     * Interpreta las marcas de la tabla ATTLOG.
     * Formato por linea: PIN<TAB>Y-m-d H:i:s<TAB>Status<TAB>Verify<TAB>WorkCode<TAB>...
     * Descarta fechas invalidas, PIN no numerico y repetidos dentro del mismo lote.
     *
     * @param string $body Cuerpo crudo.
     * @return array ['rows' => [[pin, punchOn, status, verify, workCode, raw]], 'errors' => [texto],
     *               'validCount' => lineas validas incluidos los repetidos del lote]
     */
    function parseAttlog($body)
    {
        $rows       = array();
        $errors     = array();
        $seen       = array();
        $validCount = 0;
        foreach ($this->normalizeLines($body) as $index => $line) {
            $parts = explode("\t", $line);
            if (count($parts) < 2) {
                $errors[] = "Linea " . ($index + 1) . ": formato invalido";
                continue;
            }
            $pin     = trim($parts[0]);
            $punchOn = trim($parts[1]);
            if (!$this->isValidPin($pin)) {
                $errors[] = "Linea " . ($index + 1) . ": PIN invalido";
                continue;
            }
            if (!$this->isValidDateTime($punchOn)) {
                $errors[] = "Linea " . ($index + 1) . ": fecha invalida";
                continue;
            }

            $validCount++;
            $key = $pin . "|" . $punchOn;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $rows[] = array(
                "pin"      => $pin,
                "punchOn"  => $punchOn,
                "status"   => isset($parts[2]) && is_numeric(trim($parts[2])) ? (int)trim($parts[2]) : 0,
                "verify"   => isset($parts[3]) && is_numeric(trim($parts[3])) ? (int)trim($parts[3]) : 0,
                "workCode" => isset($parts[4]) ? $this->sanitize(trim($parts[4]), 50) : "",
                "raw"      => mb_substr($this->sanitizeRaw($line), 0, 500)
            );
        }
        return array("rows" => $rows, "errors" => $errors, "validCount" => $validCount);
    }

    /**
     * Interpreta las tablas OPERLOG y BIODATA.
     * USER PIN=..; FP PIN=..<TAB>FID=..<TAB>Size=..<TAB>Valid=..<TAB>TMP=..;
     * BIODATA Pin=..<TAB>No=..<TAB>Index=..<TAB>Valid=..<TAB>Duress=..<TAB>Type=..<TAB>MajorVer=..<TAB>MinorVer=..<TAB>Format=..<TAB>Tmp=..
     * De BIODATA solo se toma Type=1 (huella). OPLOG se devuelve como lista de campos.
     *
     * @param string $body Cuerpo crudo.
     * @return array ['users' => [...], 'fingers' => [...], 'oplogs' => [...], 'errors' => [...]]
     */
    function parseOperlog($body)
    {
        $users   = array();
        $fingers = array();
        $oplogs  = array();
        $errors  = array();
        foreach ($this->normalizeLines($body) as $index => $line) {
            $line  = ltrim($line);
            $pos   = strcspn($line, " \t");
            $type  = strtoupper(substr($line, 0, $pos));
            $rest  = ltrim(substr($line, $pos));
            $label = "Linea " . ($index + 1) . " (" . $type . ")";

            if ($type === "USER") {
                $kv  = array_change_key_case($this->parseKeyValueLine($rest), CASE_LOWER);
                $pin = isset($kv["pin"]) ? trim($kv["pin"]) : "";
                if (!$this->isValidPin($pin)) {
                    $errors[] = $label . ": PIN invalido";
                    continue;
                }
                $users[] = array(
                    "pin"   => $pin,
                    "name"  => isset($kv["name"]) ? $this->sanitize($kv["name"], self::NAME_MAX_LENGTH) : "",
                    "pri"   => isset($kv["pri"]) ? (int)$kv["pri"] : 0,
                    "card"  => isset($kv["card"]) ? $this->sanitize($kv["card"], 50) : "",
                    "group" => isset($kv["grp"]) ? (int)$kv["grp"] : 0
                );
            } elseif ($type === "FP") {
                $kv  = array_change_key_case($this->parseKeyValueLine($rest), CASE_LOWER);
                $pin = isset($kv["pin"]) ? trim($kv["pin"]) : "";
                $fid = isset($kv["fid"]) ? trim($kv["fid"]) : "";
                $tmp = isset($kv["tmp"]) ? trim($kv["tmp"]) : "";
                if (!$this->isValidPin($pin)) {
                    $errors[] = $label . ": PIN invalido";
                    continue;
                }
                if (!ctype_digit($fid) || (int)$fid > 9) {
                    $errors[] = $label . ": FID invalido";
                    continue;
                }
                if (!$this->isValidBase64($tmp)) {
                    $errors[] = $label . ": plantilla invalida";
                    continue;
                }
                $fingers[] = array(
                    "pin"          => $pin,
                    "fid"          => (int)$fid,
                    "size"         => isset($kv["size"]) && ctype_digit(trim($kv["size"])) ? (int)$kv["size"] : strlen($tmp),
                    "valid"        => isset($kv["valid"]) ? (int)$kv["valid"] : 1,
                    "tmp"          => $tmp,
                    "majorVersion" => "",
                    "source"       => "FP"
                );
            } elseif ($type === "BIODATA") {
                $kv      = array_change_key_case($this->parseKeyValueLine($rest), CASE_LOWER);
                $bioType = isset($kv["type"]) ? trim($kv["type"]) : "";
                if ($bioType !== "1") {
                    //Solo huella (Type=1); rostro, palma, etc. no se guardan
                    continue;
                }
                $pin = isset($kv["pin"]) ? trim($kv["pin"]) : "";
                $no  = isset($kv["no"]) ? trim($kv["no"]) : "";
                $tmp = isset($kv["tmp"]) ? trim($kv["tmp"]) : "";
                if (!$this->isValidPin($pin)) {
                    $errors[] = $label . ": PIN invalido";
                    continue;
                }
                if (!ctype_digit($no) || (int)$no > 9) {
                    $errors[] = $label . ": No (dedo) invalido";
                    continue;
                }
                if (!$this->isValidBase64($tmp)) {
                    $errors[] = $label . ": plantilla invalida";
                    continue;
                }
                $majorVersion = isset($kv["majorver"]) ? preg_replace('/[^0-9A-Za-z\.]/', '', $kv["majorver"]) : "";
                $fingers[]    = array(
                    "pin"          => $pin,
                    "fid"          => (int)$no,
                    "size"         => strlen($tmp),
                    "valid"        => isset($kv["valid"]) ? (int)$kv["valid"] : 1,
                    "tmp"          => $tmp,
                    "majorVersion" => substr((string)$majorVersion, 0, 10),
                    "source"       => "BIODATA"
                );
            } elseif ($type === "OPLOG") {
                $oplogs[] = array_map("trim", explode("\t", $rest));
            } else {
                $errors[] = $label . ": tipo no soportado";
            }
        }
        return array("users" => $users, "fingers" => $fingers, "oplogs" => $oplogs, "errors" => $errors);
    }

    /**
     * Interpreta las respuestas a comandos: una o varias lineas "ID=..&Return=..&CMD=..".
     *
     * @param string $body Cuerpo crudo.
     * @return array [['id' => int, 'returnCode' => int, 'cmd' => string, 'raw' => string]]
     */
    function parseDeviceCmd($body)
    {
        $result = array();
        foreach ($this->normalizeLines($body) as $line) {
            $kv = array();
            foreach (explode("&", $line) as $token) {
                $pos = strpos($token, "=");
                if ($pos === false) {
                    continue;
                }
                $kv[strtolower(trim(substr($token, 0, $pos)))] = trim(substr($token, $pos + 1));
            }
            $id = isset($kv["id"]) ? $kv["id"] : "";
            if (!ctype_digit($id) || (int)$id < 1) {
                continue;
            }
            $return = isset($kv["return"]) ? $kv["return"] : "";
            $result[] = array(
                "id"         => (int)$id,
                "returnCode" => preg_match('/^-?\d+$/', $return) ? (int)$return : -1,
                "cmd"        => isset($kv["cmd"]) ? $this->sanitize($kv["cmd"], 100) : "",
                "raw"        => mb_substr($this->sanitizeRaw($line), 0, 1000)
            );
        }
        return $result;
    }

    /**
     * Interpreta el valor INFO que envia el reloj en getrequest:
     * firmware,usuarios,huellas,marcas,ip,versionHuella,versionRostro,rostrosRequeridos,rostros,funciones.
     *
     * @param string $info Valor del parametro INFO.
     * @return array firmwareVersion, userCount, fpCount, attLogCount, ipAddress, fpVersion, faceVersion, faceCount
     */
    function parseInfo($info)
    {
        $parts = array_map("trim", explode(",", (string)$info));
        $toInt = function ($index) use ($parts) {
            return isset($parts[$index]) && ctype_digit($parts[$index]) ? (int)$parts[$index] : null;
        };
        return array(
            "firmwareVersion" => isset($parts[0]) ? $this->sanitize($parts[0], 100) : "",
            "userCount"       => $toInt(1),
            "fpCount"         => $toInt(2),
            "attLogCount"     => $toInt(3),
            "ipAddress"       => isset($parts[4]) ? $this->sanitize($parts[4], 50) : "",
            "fpVersion"       => isset($parts[5]) ? $this->sanitize($parts[5], 10) : "",
            "faceVersion"     => isset($parts[6]) ? $this->sanitize($parts[6], 10) : "",
            "faceCount"       => $toInt(8)
        );
    }

    /**
     * Texto de configuracion que se entrega al reloj en el GET de /iclock/cdata.
     *
     * @param string       $sn     Serie del reloj.
     * @param array|object $device Dispositivo (attLogStamp, operLogStamp, attPhotoStamp).
     * @param array        $opts   errorDelay, delay, timeZone, transTimes, transInterval.
     * @return string
     */
    function buildHandshake($sn, $device, $opts)
    {
        $device = (array)$device;
        $opts   = (array)$opts;
        $stamp  = function ($key) use ($device) {
            $value = isset($device[$key]) ? trim((string)$device[$key]) : "";
            return $value === "" ? "None" : $value;
        };
        $lines = array(
            "GET OPTION FROM: " . $this->sanitize($sn, 50),
            "ATTLOGStamp=" . $stamp("attLogStamp"),
            "OPERLOGStamp=" . $stamp("operLogStamp"),
            "ATTPHOTOStamp=" . $stamp("attPhotoStamp"),
            "ErrorDelay=" . (int)(isset($opts["errorDelay"]) ? $opts["errorDelay"] : 30),
            "Delay=" . (int)(isset($opts["delay"]) ? $opts["delay"] : 10),
            "TransTimes=" . (isset($opts["transTimes"]) ? $opts["transTimes"] : "00:00;14:05"),
            "TransInterval=" . (int)(isset($opts["transInterval"]) ? $opts["transInterval"] : 1),
            "TransFlag=TransData AttLog\tOpLog\tEnrollUser\tChgUser\tEnrollFP\tChgFP",
            "TimeZone=" . $this->sanitize(isset($opts["timeZone"]) ? $opts["timeZone"] : "-6", 10),
            "Realtime=1",
            "Encrypt=None"
        );
        return implode("\n", $lines);
    }

    /**
     * Comando para crear/actualizar un usuario en el reloj.
     *
     * Pri: 0 = usuario normal, 14 = administrador del reloj (cualquier otro valor se envia como 0).
     * Passwd: solo se envia a los administradores (Pri=14), para que el reloj quede con un
     * administrador que pueda configurarlo; contraseña numerica de 1 a 8 digitos, si no es valida
     * se envia vacia. A los usuarios normales no se les envia el campo Passwd, asi no se borra la
     * contraseña que el administrador les registre fisicamente en el reloj.
     *
     * @param array|object $emp pin, name, pri (opcional) y password (opcional).
     * @return string
     */
    function buildUserInfoCmd($emp)
    {
        $emp      = (array)$emp;
        $pin      = isset($emp["pin"]) ? $this->sanitize(trim((string)$emp["pin"])) : "";
        $name     = isset($emp["name"]) ? $this->sanitize($emp["name"], self::NAME_MAX_LENGTH) : "";
        $pri      = isset($emp["pri"]) && (int)$emp["pri"] === 14 ? 14 : 0;
        $password = isset($emp["password"]) ? trim((string)$emp["password"]) : "";
        $password = $this->isValidPassword($password) ? $password : "";
        $passwd   = $pri === 14 ? "\tPasswd=" . $password : "";
        return "DATA UPDATE USERINFO PIN=" . $pin . "\tName=" . $name . "\tPri=" . $pri . $passwd . "\tCard=\tGrp=1\tTZ=0000000100000000\tVerify=0";
    }

    /**
     * Contraseña valida para el reloj: solo digitos, de 1 a 8.
     *
     * @param string $password Contraseña a validar.
     * @return bool
     */
    function isValidPassword($password)
    {
        return is_string($password) ? (bool)preg_match('/^\d{1,8}$/D', $password) : false;
    }

    /**
     * Comando para cargar una huella en el reloj.
     *
     * @param array|object $fp pin, fid, size (opcional) y tmp (base64).
     * @return string
     */
    function buildFingerCmd($fp)
    {
        $fp   = (array)$fp;
        $pin  = isset($fp["pin"]) ? $this->sanitize(trim((string)$fp["pin"])) : "";
        $fid  = isset($fp["fid"]) ? (int)$fp["fid"] : 0;
        $tmp  = isset($fp["tmp"]) ? preg_replace('/\s+/', '', (string)$fp["tmp"]) : "";
        $size = isset($fp["size"]) && (int)$fp["size"] > 0 ? (int)$fp["size"] : strlen($tmp);
        return "DATA UPDATE FINGERTMP PIN=" . $pin . "\tFID=" . $fid . "\tSize=" . $size . "\tValid=1\tTMP=" . $tmp;
    }

    /**
     * Lista de comandos para la respuesta de getrequest: "C:<id>:<texto>" uno por linea.
     *
     * @param array $cmds Filas con commandID y commandText (objeto o arreglo).
     * @return string Vacio si no hay comandos.
     */
    function buildCommandList($cmds)
    {
        $lines = array();
        foreach ((array)$cmds as $cmd) {
            $cmd  = (array)$cmd;
            $id   = isset($cmd["commandID"]) ? (int)$cmd["commandID"] : 0;
            $text = isset($cmd["commandText"]) ? str_replace(array("\r", "\n"), "", (string)$cmd["commandText"]) : "";
            if ($id < 1 || $text === "") {
                continue;
            }
            $lines[] = "C:" . $id . ":" . $text;
        }
        return implode("\n", $lines);
    }

    /**
     * Codigo de estado de la marca a texto.
     *
     * @param int $status Estado del reloj.
     * @return string ENTRADA, SALIDA, SALIDA_BREAK, ENTRADA_BREAK, ENTRADA_EXTRA, SALIDA_EXTRA o STATUS_n.
     */
    function statusToText($status)
    {
        $map = array(
            0 => "ENTRADA",
            1 => "SALIDA",
            2 => "SALIDA_BREAK",
            3 => "ENTRADA_BREAK",
            4 => "ENTRADA_EXTRA",
            5 => "SALIDA_EXTRA"
        );
        $status = (int)$status;
        return isset($map[$status]) ? $map[$status] : "STATUS_" . $status;
    }

    /**
     * PIN valido: solo digitos, de 1 a 20 caracteres.
     *
     * @param mixed $pin
     * @return bool
     */
    function isValidPin($pin)
    {
        return is_string($pin) || is_int($pin) ? (bool)preg_match('/^\d{1,20}$/D', (string)$pin) : false;
    }

    /**
     * Serie valida: letras, digitos o guion, de 1 a 50 caracteres.
     *
     * @param mixed $sn
     * @return bool
     */
    function isValidSerial($sn)
    {
        return is_string($sn) ? (bool)preg_match('/^[A-Za-z0-9\-]{1,50}$/D', $sn) : false;
    }

    /**
     * Fecha y hora real en formato Y-m-d H:i:s.
     *
     * @param string $value
     * @return bool
     */
    function isValidDateTime($value)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/D', (string)$value, $m)) {
            return false;
        }
        if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return false;
        }
        return (int)$m[4] <= 23 && (int)$m[5] <= 59 && (int)$m[6] <= 59;
    }

    /**
     * Fecha sospechosa: anterior a 2010 o en el futuro mas alla de la tolerancia.
     *
     * @param string      $dt               Fecha Y-m-d H:i:s.
     * @param string|null $now              Fecha actual Y-m-d H:i:s (null = date()).
     * @param int         $toleranceMinutes Minutos permitidos hacia el futuro.
     * @return bool
     */
    function isSuspiciousDate($dt, $now, $toleranceMinutes)
    {
        if (!$this->isValidDateTime($dt)) {
            return true;
        }
        if ((int)substr($dt, 0, 4) < 2010) {
            return true;
        }
        $nowTs = ($now === null || $now === "") ? time() : strtotime((string)$now);
        $dtTs  = strtotime($dt);
        if ($nowTs === false || $dtTs === false) {
            return true;
        }
        return $dtTs > ($nowTs + max(0, (int)$toleranceMinutes) * 60);
    }

    /**
     * Limpia un valor para incrustarlo en un comando: quita TAB/CR/LF, convierte a UTF-8
     * si no lo es y recorta al largo indicado.
     *
     * @param mixed $v         Valor.
     * @param int   $maxLength Largo maximo (0 = sin limite).
     * @return string
     */
    function sanitize($v, $maxLength = 0)
    {
        $v = (string)$v;
        if (!mb_check_encoding($v, "UTF-8")) {
            $v = mb_convert_encoding($v, "UTF-8", "ISO-8859-1");
        }
        $v = trim(str_replace(array("\t", "\r", "\n", "\0"), " ", $v));
        if ((int)$maxLength > 0) {
            $v = mb_substr($v, 0, (int)$maxLength, "UTF-8");
        }
        return $v;
    }

    /**
     * Base64 estricto y no vacio.
     *
     * @param string $value
     * @return bool
     */
    function isValidBase64($value)
    {
        $value = (string)$value;
        if ($value === "" || !preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $value)) {
            return false;
        }
        return base64_decode($value, true) !== false;
    }

    /**
     * Linea cruda en UTF-8 conservando los TAB (para rawLine y returnMessage).
     *
     * @param string $line
     * @return string
     */
    private function sanitizeRaw($line)
    {
        $line = (string)$line;
        if (!mb_check_encoding($line, "UTF-8")) {
            $line = mb_convert_encoding($line, "UTF-8", "ISO-8859-1");
        }
        return str_replace(array("\r", "\n", "\0"), "", $line);
    }
}
