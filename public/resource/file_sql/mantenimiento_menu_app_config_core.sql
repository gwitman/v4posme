/*
 * Menu SEGURIDAD > CONFIGURACIONES (app_config_core/index)
 * Pantalla que reune Compania, Parametros, Configuracion pantallas y Plantillas
 * (antes eran pestanas de SEGURIDAD > USUARIOS > editar usuario).
 *
 * Ejecutar a mano, UN PASO A LA VEZ, en la BD de cada compania.
 * Despues del paso 3 los usuarios deben cerrar sesion y volver a entrar
 * (los menus se cargan al iniciar sesion).
 */


/* =====================================================================
 * PASO 0: verificar (solo lectura)
 * - Que exista el padre SEGURIDAD del componente 0-SEGURIDAD.
 * - Que NO exista ya el elemento CONFIGURACIONES (si existe, el paso 1
 *   lo reutiliza y no inserta el menu).
 * ===================================================================== */
select
    m.menuElementID,
    m.display,
    m.address,
    m.orden
from
    tb_menu_element m
    inner join tb_component_element ce on
        ce.elementID = m.elementID
    inner join tb_component co on
        co.componentID = ce.componentID
where
    co.name   = '0-SEGURIDAD' and
    m.display = 'SEGURIDAD';

select
    u.elementID,
    u.name
from
    tb_element u
where
    u.name = 'CONFIGURACIONES';


/* =====================================================================
 * PASO 1: crear el elemento y el menu
 * ===================================================================== */
set @menuComponentPrincipal     := '0-SEGURIDAD';
set @menuElementParent          := 'SEGURIDAD';

set @menuElement                := 'CONFIGURACIONES';
set @menuElementAddress         := 'app_config_core/index.aspx';
set @menuElementOrden           := '0002.0002.0010.0000.0000';
set @menuIcono                  := 'i-cogs';
set @menuThemplate              := 'menu_nivel_role_1';
set @menuType                   := '4';
set @menuNivel                  := '1';
set @typeApp                    := 'default';

set @menuComponentPrincipalID   := IFNULL((select u.componentID from tb_component u where u.name = @menuComponentPrincipal),0);
set @menuElementIDParent        := IFNULL((
    select
        m.menuElementID
    from
        tb_element u
        inner join tb_menu_element m on
            u.elementID = m.elementID
        inner join tb_component_element ce on
            ce.elementID = u.elementID
        inner join tb_component co on
            co.componentID = ce.componentID
    where
        m.display = @menuElementParent and
        co.name   = @menuComponentPrincipal
),0);

/*ingresar elemento*/
insert into tb_element (elementTypeID,`name`)
select
    temp.elementTypeID2,
    temp.name2
from
    (select 1 /*pagina*/ as elementTypeID2, @menuElement as name2) as temp
where
    temp.name2 not in (select u.`name` from tb_element u);

/*asociar elemento al componente*/
set @menuElementID              := IFNULL((select u.elementID from tb_element u where u.name = @menuElement),0);
insert ignore into tb_component_element (componentID,elementID)
values (@menuComponentPrincipalID,@menuElementID);

/*insertar elemento del menu*/
insert into tb_menu_element (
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
select
    *
from
    (
        select
            2                       as companyID,
            @menuElementID          as elementID,
            @menuElementIDParent    as parentMenuElementID,
            @menuElement            as display,
            @menuElementAddress     as address,
            @menuElementOrden       as orden,
            @menuIcono              as icon,
            @menuThemplate          as template,
            @menuNivel              as nivel,
            @menuType               as typeMenuElementID,
            1                       as active,
            @typeApp                as typeApp
    ) as tempx
where
    tempx.elementID not in (select u.elementID from tb_menu_element u);

/*verificar*/
select
    m.menuElementID,
    m.elementID,
    m.parentMenuElementID,
    m.display,
    m.address,
    m.icon
from
    tb_menu_element m
where
    m.address = 'app_config_core/index.aspx';


/* =====================================================================
 * PASO 2: ver a que roles se les dara el permiso (solo lectura)
 * Solo roles administradores activos (isAdmin = 1 o isAdminCompany = 1).
 * La pantalla ademas valida isAdmin / isAdminCompany en el servidor.
 * ===================================================================== */
select
    r.roleID,
    r.companyID,
    r.branchID,
    r.name,
    r.isAdmin,
    r.isAdminCompany
from
    tb_role r
where
    r.isActive = 1 and
    (
        r.isAdmin        = 1 or
        r.isAdminCompany = 1
    );


/* =====================================================================
 * PASO 3: dar permiso al elemento nuevo
 * 0 = PERMISSION_ALL (ver, insertar, eliminar y editar).
 * Si prefiere hacerlo rol por rol, cambie el where por r.roleID = <id>.
 * No duplica: omite los roles que ya tienen el permiso.
 * ===================================================================== */
set @menuElementID              := IFNULL((select u.elementID from tb_element u where u.name = 'CONFIGURACIONES'),0);

insert into tb_user_permission (
    elementID,
    companyID,
    branchID,
    roleID,
    selected,
    inserted,
    deleted,
    edited
)
select
    @menuElementID,
    r.companyID,
    r.branchID,
    r.roleID,
    0,
    0,
    0,
    0
from
    tb_role r
where
    @menuElementID <> 0 and
    r.isActive     = 1 and
    (
        r.isAdmin        = 1 or
        r.isAdminCompany = 1
    ) and
    not exists (
        select
            1
        from
            tb_user_permission p
        where
            p.elementID = @menuElementID and
            p.roleID    = r.roleID
    );

/*verificar*/
select
    p.userPermissionID,
    p.roleID,
    p.elementID,
    p.selected,
    p.edited
from
    tb_user_permission p
where
    p.elementID = @menuElementID;


/* =====================================================================
 * REVERTIR (solo si hace falta; ejecutar en este orden)
 * ===================================================================== */
-- set @menuElementID := (select u.elementID from tb_element u where u.name = 'CONFIGURACIONES');
-- delete from tb_user_permission   where elementID = @menuElementID;
-- delete from tb_menu_element      where elementID = @menuElementID;
-- delete from tb_component_element where elementID = @menuElementID;
-- delete from tb_element           where elementID = @menuElementID;
