/*******************************************************************
 * Instalacion del modulo app_rrhh_iaclock (relojes ZKTeco ADMS / PUSH)
 * Fecha: 2026-12-08
 *
 * Ejecutar A MANO, UN PASO A LA VEZ, en la BD de la compania.
 * - No contiene DROP ni DELETE.
 * - Compatible con MariaDB 5.5 (utf8 / utf8_general_ci, indices <= 767 bytes).
 * - Donde aparece companyID = 2 cambiarlo si la compania es otra.
 * - Sin CASE multilinea (Navicat).
 *******************************************************************/


-- PASO 0: verificar que exista el componente de asistencia (debe devolver 1 fila).
--         Si no devuelve filas, el modulo no puede crear tb_transaction_master_rrhh_asistencia.
SELECT
    c.componentID,
    c.name
FROM
    tb_component c
WHERE
    c.name = 'tb_transaction_master_rrhh_asistencia';


-- PASO 1: tabla de dispositivos (relojes).
CREATE TABLE IF NOT EXISTS `tb_rrhh_iaclock_device` (
    `deviceID`        int NOT NULL AUTO_INCREMENT,
    `companyID`       int NOT NULL DEFAULT 0,
    `branchID`        int NOT NULL DEFAULT 0,
    `serialNumber`    varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
    `name`            varchar(250) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `model`           varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `firmwareVersion` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `pushVersion`     varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `ipAddress`       varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `timeZone`        varchar(10) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `isAuthorized`    tinyint(1) NOT NULL DEFAULT 0,
    `attLogStamp`     varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '0',
    `operLogStamp`    varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '0',
    `attPhotoStamp`   varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '0',
    `fpVersion`       varchar(10) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `faceVersion`     varchar(10) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `userCount`       int NOT NULL DEFAULT 0,
    `fpCount`         int NOT NULL DEFAULT 0,
    `faceCount`       int NOT NULL DEFAULT 0,
    `attLogCount`     int NOT NULL DEFAULT 0,
    `deviceInfo`      varchar(1000) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `lastActivityOn`  datetime NULL DEFAULT NULL,
    `createdOn`       datetime NULL DEFAULT NULL,
    `createdBy`       int NULL DEFAULT NULL,
    `createdIn`       varchar(250) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `createdAt`       int NULL DEFAULT NULL,
    `isActive`        tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`deviceID`),
    INDEX `IDX_RRHH_IACLOCK_DEVICE_001` (
        `companyID`,
        `serialNumber`,
        `isActive`
    ),
    INDEX `IDX_RRHH_IACLOCK_DEVICE_002` (
        `companyID`,
        `branchID`,
        `isActive`
    )
) ENGINE = InnoDB CHARACTER SET = utf8 COLLATE = utf8_general_ci COMMENT = 'Relojes biometricos ZKTeco ADMS';


-- PASO 2: tabla de marcas (ATTLOG). Clave unica para no duplicar reenvios del reloj.
CREATE TABLE IF NOT EXISTS `tb_rrhh_iaclock_log` (
    `logID`               int NOT NULL AUTO_INCREMENT,
    `companyID`           int NOT NULL DEFAULT 0,
    `branchID`            int NOT NULL DEFAULT 0,
    `deviceID`            int NOT NULL DEFAULT 0,
    `serialNumber`        varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
    `pin`                 varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
    `punchOn`             datetime NOT NULL,
    `punchStatus`         int NOT NULL DEFAULT 0,
    `verifyType`          int NOT NULL DEFAULT 0,
    `workCode`            varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `rawLine`             varchar(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `employeeID`          int NULL DEFAULT NULL,
    `entityID`            int NULL DEFAULT NULL,
    `transactionMasterID` int NULL DEFAULT NULL,
    `processStatus`       tinyint NOT NULL DEFAULT 0 COMMENT '0 pendiente, 1 procesada, 2 duplicada, 3 sin empleado, 4 error',
    `processMessage`      varchar(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `processedOn`         datetime NULL DEFAULT NULL,
    `createdOn`           datetime NULL DEFAULT NULL,
    `isActive`            tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`logID`),
    UNIQUE INDEX `UQ_RRHH_IACLOCK_LOG_001` (
        `companyID`,
        `serialNumber`,
        `pin`,
        `punchOn`
    ),
    INDEX `IDX_RRHH_IACLOCK_LOG_002` (
        `companyID`,
        `processStatus`,
        `isActive`
    ),
    INDEX `IDX_RRHH_IACLOCK_LOG_003` (
        `companyID`,
        `pin`,
        `punchOn`
    ),
    INDEX `IDX_RRHH_IACLOCK_LOG_004` (
        `companyID`,
        `deviceID`,
        `punchOn`
    ),
    INDEX `IDX_RRHH_IACLOCK_LOG_005` (
        `companyID`,
        `punchOn`
    )
) ENGINE = InnoDB CHARACTER SET = utf8 COLLATE = utf8_general_ci COMMENT = 'Marcas recibidas de relojes ZKTeco ADMS';


-- PASO 3: cola de comandos hacia los relojes.
CREATE TABLE IF NOT EXISTS `tb_rrhh_iaclock_command` (
    `commandID`     int NOT NULL AUTO_INCREMENT,
    `companyID`     int NOT NULL DEFAULT 0,
    `deviceID`      int NOT NULL DEFAULT 0,
    `serialNumber`  varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
    `commandType`   varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL COMMENT 'DATA_USER, DATA_FP, DATA_DELETE, REBOOT, INFO, CHECK...',
    `commandText`   text CHARACTER SET utf8 COLLATE utf8_general_ci NULL COMMENT 'Texto del comando sin el prefijo C:<commandID>:',
    `employeeID`    int NULL DEFAULT NULL,
    `status`        tinyint NOT NULL DEFAULT 0 COMMENT '0 pendiente, 1 enviado, 2 ok, 3 error',
    `returnCode`    int NULL DEFAULT NULL,
    `returnMessage` varchar(1000) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `sentOn`        datetime NULL DEFAULT NULL,
    `resultOn`      datetime NULL DEFAULT NULL,
    `createdOn`     datetime NULL DEFAULT NULL,
    `createdBy`     int NULL DEFAULT NULL,
    `isActive`      tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`commandID`),
    INDEX `IDX_RRHH_IACLOCK_COMMAND_001` (
        `companyID`,
        `serialNumber`,
        `status`,
        `isActive`
    ),
    INDEX `IDX_RRHH_IACLOCK_COMMAND_002` (
        `companyID`,
        `deviceID`,
        `status`,
        `isActive`
    ),
    INDEX `IDX_RRHH_IACLOCK_COMMAND_003` (
        `companyID`,
        `employeeID`
    )
) ENGINE = InnoDB CHARACTER SET = utf8 COLLATE = utf8_general_ci COMMENT = 'Cola de comandos para relojes ZKTeco ADMS';


-- PASO 4: plantillas biometricas por empleado (replicacion entre relojes).
CREATE TABLE IF NOT EXISTS `tb_rrhh_iaclock_template` (
    `templateID`         int NOT NULL AUTO_INCREMENT,
    `companyID`          int NOT NULL DEFAULT 0,
    `employeeID`         int NOT NULL DEFAULT 0,
    `pin`                varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `templateType`       varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT 'FP' COMMENT 'FP huella, FACE rostro, BIODATA',
    `fingerIndex`        int NOT NULL DEFAULT 0,
    `majorVersion`       varchar(10) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '10' COMMENT 'Version del algoritmo (huella 10, 12...)',
    `templateSize`       int NOT NULL DEFAULT 0,
    `templateData`       mediumtext CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `templateHash`       varchar(64) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `sourceDeviceID`     int NULL DEFAULT NULL,
    `sourceSerialNumber` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL,
    `createdOn`          datetime NULL DEFAULT NULL,
    `modifiedOn`         datetime NULL DEFAULT NULL,
    `createdBy`          int NULL DEFAULT NULL,
    `isActive`           tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`templateID`),
    INDEX `IDX_RRHH_IACLOCK_TEMPLATE_001` (
        `companyID`,
        `employeeID`,
        `templateType`,
        `fingerIndex`,
        `majorVersion`,
        `isActive`
    ),
    INDEX `IDX_RRHH_IACLOCK_TEMPLATE_002` (
        `companyID`,
        `majorVersion`,
        `isActive`
    )
) ENGINE = InnoDB CHARACTER SET = utf8 COLLATE = utf8_general_ci COMMENT = 'Plantillas biometricas por empleado para replicar entre relojes';


/*******************************************************************
 * PASOS 5 a 28: parametros.
 * Cada parametro son 2 INSERT: tb_parameter (definicion, una sola vez)
 * y tb_company_parameter (valor de la compania).
 * Los INSERT no duplican si se ejecutan dos veces (WHERE NOT EXISTS).
 * CAMBIAR el 2 de companyID si la compania es otra.
 *******************************************************************/

-- PASO 5: RRHH_IACLOCK_ENABLED (activa la recepcion de los relojes).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_ENABLED', 'Relojes ZKTeco: true habilita la recepcion de marcas y comandos', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_ENABLED');

-- PASO 6
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, 'false', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_ENABLED'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 7: RRHH_IACLOCK_AUTO_REGISTER (un reloj desconocido se registra solo, sin autorizar).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_AUTO_REGISTER', 'Relojes ZKTeco: true registra automaticamente (sin autorizar) un reloj nuevo que se conecte', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_AUTO_REGISTER');

-- PASO 8
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, 'true', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_AUTO_REGISTER'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 9: RRHH_IACLOCK_CREATE_ASISTENCIA (cada marca valida crea una transaccion de asistencia).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_CREATE_ASISTENCIA', 'Relojes ZKTeco: true crea la transaccion de asistencia por cada marca valida', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_CREATE_ASISTENCIA');

-- PASO 10
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, 'true', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_CREATE_ASISTENCIA'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 11: RRHH_IACLOCK_USER_ID (usuario con el que se registran las asistencias).
--          Valor '2' = userID del administrador. VERIFICAR con:
--          SELECT u.userID, u.nickname FROM tb_user u WHERE u.companyID = 2 AND u.isActive = 1;
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_USER_ID', 'Relojes ZKTeco: userID con el que se registran las asistencias', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_USER_ID');

-- PASO 12
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '2', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_USER_ID'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 13: RRHH_IACLOCK_ROLE_ID (rol con el que se valida el workflow de la asistencia).
--          Poner el roleID del usuario anterior. VERIFICAR con:
--          SELECT m.userID, m.roleID, r.name FROM tb_membership m INNER JOIN tb_role r ON r.roleID = m.roleID WHERE m.userID = 2;
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_ROLE_ID', 'Relojes ZKTeco: roleID con el que se valida el workflow de la asistencia', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_ROLE_ID');

-- PASO 14 (CAMBIAR '0' por el roleID real)
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '0', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_ROLE_ID'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 15: RRHH_IACLOCK_STATUS_ID (estado del workflow de la asistencia creada; vacio = estado inicial).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_STATUS_ID', 'Relojes ZKTeco: statusID (workflow) de la asistencia creada; vacio = estado inicial', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_STATUS_ID');

-- PASO 16
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_STATUS_ID'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 17: RRHH_IACLOCK_TIMEZONE (zona horaria que se envia al reloj, horas respecto a UTC).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_TIMEZONE', 'Relojes ZKTeco: zona horaria enviada al reloj (horas respecto a UTC)', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_TIMEZONE');

-- PASO 18
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '-6', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_TIMEZONE'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 19: RRHH_IACLOCK_DELAY (segundos entre consultas del reloj al servidor).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_DELAY', 'Relojes ZKTeco: segundos entre consultas del reloj (Delay)', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_DELAY');

-- PASO 20
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '10', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_DELAY'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 21: RRHH_IACLOCK_ERROR_DELAY (segundos de reintento del reloj tras un error).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_ERROR_DELAY', 'Relojes ZKTeco: segundos de reintento del reloj tras un error (ErrorDelay)', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_ERROR_DELAY');

-- PASO 22
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '30', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_ERROR_DELAY'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 23: RRHH_IACLOCK_DUPLICATE_SECONDS (ventana anti doble marca del mismo empleado).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_DUPLICATE_SECONDS', 'Relojes ZKTeco: segundos en los que una segunda marca del mismo empleado se ignora', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_DUPLICATE_SECONDS');

-- PASO 24
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '60', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_DUPLICATE_SECONDS'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 25: RRHH_IACLOCK_MAX_COMMANDS (maximo de comandos entregados por consulta del reloj).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_MAX_COMMANDS', 'Relojes ZKTeco: maximo de comandos entregados por cada consulta del reloj', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_MAX_COMMANDS');

-- PASO 26
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '20', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_MAX_COMMANDS'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);

-- PASO 27: RRHH_IACLOCK_REPLICATE_FP (replicar huellas/rostros nuevos a los demas relojes autorizados).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_REPLICATE_FP', 'Relojes ZKTeco: true replica huellas y rostros nuevos a los demas relojes autorizados', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_REPLICATE_FP');

-- PASO 28
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, 'true', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_REPLICATE_FP'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);


/*******************************************************************
 * PASOS 29 a 35: menu 'RELOJES BIOMETRICOS' (app_rrhh_iaclock/index)
 * Basado en mantenimiento_ingresar_nuevo_menu.sql.
 * Se copian componente, padre, plantilla, tipo, nivel, icono y typeApp
 * de la opcion hermana app_rrhh_asistencia; solo se completa el orden.
 * Los SET y los INSERT deben ejecutarse en la MISMA sesion (misma
 * pestana de Navicat), porque usan variables @.
 *******************************************************************/

-- PASO 29: ver la opcion hermana (asistencia) y las demas opciones del mismo padre,
--          para elegir el orden de la nueva opcion.
SELECT
    co.name AS componentName,
    parente.display AS parentMenuName,
    me.menuElementID,
    me.elementID,
    me.parentMenuElementID,
    me.display AS menuDisplay,
    me.address,
    me.orden,
    me.icon,
    me.template,
    me.typeMenuElementID,
    me.nivel,
    me.typeApp
FROM
    tb_menu_element me
    INNER JOIN tb_component_element ce ON
        ce.elementID = me.elementID
    INNER JOIN tb_component co ON
        co.componentID = ce.componentID
    LEFT JOIN tb_menu_element parente ON
        parente.menuElementID = me.parentMenuElementID
WHERE
    me.parentMenuElementID = (
        SELECT
            h.parentMenuElementID
        FROM
            tb_menu_element h
        WHERE
            h.address LIKE 'app_rrhh_asistencia/index%'
        ORDER BY
            h.menuElementID
        LIMIT 1
    )
ORDER BY
    me.orden;


-- PASO 30: variables. COMPLETAR @menuElementOrden (orden siguiente al de asistencia);
--          el resto se copia de la hermana y solo se cambia si se desea otro valor.
SET @menuElement        := 'RELOJES BIOMETRICOS';
SET @menuElementAddress := 'app_rrhh_iaclock/index';
SET @menuElementOrden   := '0000.0000.0000.0000.0000';
SET @menuCompanyID      := 2;

SET @menuSiblingElementID     := IFNULL((SELECT h.elementID FROM tb_menu_element h WHERE h.address LIKE 'app_rrhh_asistencia/index%' ORDER BY h.menuElementID LIMIT 1), 0);
SET @menuElementIDParent      := IFNULL((SELECT h.parentMenuElementID FROM tb_menu_element h WHERE h.elementID = @menuSiblingElementID ORDER BY h.menuElementID LIMIT 1), 0);
SET @menuIcono                := IFNULL((SELECT h.icon FROM tb_menu_element h WHERE h.elementID = @menuSiblingElementID ORDER BY h.menuElementID LIMIT 1), '0');
SET @menuThemplate            := IFNULL((SELECT h.template FROM tb_menu_element h WHERE h.elementID = @menuSiblingElementID ORDER BY h.menuElementID LIMIT 1), '0');
SET @menuType                 := IFNULL((SELECT h.typeMenuElementID FROM tb_menu_element h WHERE h.elementID = @menuSiblingElementID ORDER BY h.menuElementID LIMIT 1), 0);
SET @menuNivel                := IFNULL((SELECT h.nivel FROM tb_menu_element h WHERE h.elementID = @menuSiblingElementID ORDER BY h.menuElementID LIMIT 1), 0);
SET @typeApp                  := IFNULL((SELECT h.typeApp FROM tb_menu_element h WHERE h.elementID = @menuSiblingElementID ORDER BY h.menuElementID LIMIT 1), 'default');
SET @menuComponentPrincipalID := IFNULL((SELECT ce.componentID FROM tb_component_element ce WHERE ce.elementID = @menuSiblingElementID LIMIT 1), 0);

-- Revisar que ninguna variable quede en 0 antes de seguir.
SELECT
    @menuSiblingElementID AS siblingElementID,
    @menuElementIDParent AS parentMenuElementID,
    @menuComponentPrincipalID AS componentID,
    @menuThemplate AS template,
    @menuType AS typeMenuElementID,
    @menuNivel AS nivel,
    @menuIcono AS icon,
    @typeApp AS typeApp,
    @menuElementOrden AS orden;


-- PASO 31: crear el elemento (pagina).
INSERT INTO tb_element (elementTypeID, `name`)
SELECT 1, @menuElement
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_element u WHERE u.`name` = @menuElement);


-- PASO 32: asociar el elemento al componente de la hermana.
SET @menuElementID := IFNULL((SELECT u.elementID FROM tb_element u WHERE u.`name` = @menuElement ORDER BY u.elementID LIMIT 1), 0);

INSERT IGNORE INTO tb_component_element (componentID, elementID)
VALUES (@menuComponentPrincipalID, @menuElementID);


-- PASO 33: crear la opcion de menu.
INSERT INTO tb_menu_element (
    companyID,
    elementID,
    parentMenuElementID,
    display,
    address,
    orden,
    icon,
    template,
    nivel,
    typeMenuElementID,
    isActive,
    typeApp
)
SELECT
    @menuCompanyID,
    @menuElementID,
    @menuElementIDParent,
    @menuElement,
    @menuElementAddress,
    @menuElementOrden,
    @menuIcono,
    @menuThemplate,
    @menuNivel,
    @menuType,
    1,
    @typeApp
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_menu_element u WHERE u.elementID = @menuElementID);


-- PASO 34: permisos. Se copian los permisos que cada rol tiene sobre la opcion
--          de asistencia (mismos roles, sucursales y banderas) hacia la nueva opcion.
INSERT INTO tb_user_permission (elementID, companyID, branchID, roleID, selected, inserted, deleted, edited)
SELECT
    @menuElementID,
    up.companyID,
    up.branchID,
    up.roleID,
    up.selected,
    up.inserted,
    up.deleted,
    up.edited
FROM
    tb_user_permission up
WHERE
    up.elementID = @menuSiblingElementID
    AND NOT EXISTS (
        SELECT 1
        FROM tb_user_permission x
        WHERE
            x.elementID = @menuElementID
            AND x.companyID = up.companyID
            AND x.branchID = up.branchID
            AND x.roleID = up.roleID
    );

-- PASO 34 (alternativa, solo si se quiere dar permiso a UN rol concreto):
--          cambiar 0 por el roleID y 0 por el branchID.
-- INSERT INTO tb_user_permission (elementID, companyID, branchID, roleID, selected, inserted, deleted, edited)
-- VALUES (@menuElementID, 2, 0, 0, 0, 0, 0, 0);


-- PASO 35: verificar resultado.
SELECT
    me.menuElementID,
    me.elementID,
    me.parentMenuElementID,
    me.display,
    me.address,
    me.orden,
    (SELECT COUNT(*) FROM tb_user_permission up WHERE up.elementID = me.elementID) AS permisos
FROM
    tb_menu_element me
WHERE
    me.address = 'app_rrhh_iaclock/index';

SELECT 'success' AS mensaje;

/*******************************************************************
 * PASOS 36 y 37 (agregados 2026-12-08): validacion de fecha de marca.
 * Si ya ejecuto los pasos 0 a 35, ejecute SOLO estos dos.
 *******************************************************************/

-- PASO 36: RRHH_IACLOCK_FUTURE_MINUTES (minutos que una marca puede venir adelantada; las anteriores a 2010 siempre quedan en Error).
INSERT INTO tb_parameter (name, description, isRequiered, isEdited, type, source)
SELECT 'RRHH_IACLOCK_FUTURE_MINUTES', 'Relojes ZKTeco: minutos tolerados de marcas con fecha futura; las anteriores a 2010 o mas adelantadas quedan en Error', 0, 1, 'string', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM tb_parameter p WHERE p.name = 'RRHH_IACLOCK_FUTURE_MINUTES');

-- PASO 37 (cambie 2 por el companyID si corresponde)
INSERT INTO tb_company_parameter (parameterID, companyID, display, description, value, customValue)
SELECT p.parameterID, 2, p.name, p.description, '10', NULL
FROM tb_parameter p
WHERE p.name = 'RRHH_IACLOCK_FUTURE_MINUTES'
AND NOT EXISTS (SELECT 1 FROM tb_company_parameter cp WHERE cp.parameterID = p.parameterID AND cp.companyID = 2);
