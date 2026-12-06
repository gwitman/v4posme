/*
================================================================================
MEMBRESIAS GYM - PASO 05: MENU "MEMBRESIAS", PERMISOS Y VISTA "LISTA DE MEMBRESIAS"
Fecha      : 2026-12-06
Requiere   : membresia_gym_01_transaccion.sql (componente y transaccion MEMBRESIA)
Ejecucion  : MANUAL, un bloque a la vez, en la BD de la compania (companyID 2).

Menu       : la opcion se ubica junto a ASISTENCIA. Como la ubicacion de ASISTENCIA
             cambia por compania, el script la lee de tb_menu_element
             (address 'app_box_attendance/index...') y copia: padre, componente
             principal, orden, icono, plantilla, nivel, tipo y typeApp.
             Si la compania no tiene la opcion ASISTENCIA, los bloques 2-4 no insertan
             nada (ver consulta del bloque 1).
Permisos   : se copian los permisos que cada rol tiene sobre ASISTENCIA (incluye
             el rol administrador).
Vista      : patron mantenimiento_ingresar_nuevo_vista_principal.sql (callerID 1).
Patron menu: mantenimiento_ingresar_nuevo_menu.sql
================================================================================
*/

set @componentName      := 'tb_transaction_master_membership';
set @transactionName    := 'MEMBRESIA';
set @menuElement        := 'MEMBRESIAS';
set @menuElementAddress := 'app_box_membership/index';


/* 1. Opcion de menu de ASISTENCIA (referencia). Debe devolver una fila. */
select
	me.menuElementID,
	me.elementID,
	me.companyID,
	me.parentMenuElementID,
	me.display,
	me.address,
	me.orden,
	me.icon,
	me.template,
	me.nivel,
	me.typeMenuElementID,
	me.typeApp,
	ce.componentID as componentPrincipalID
from
	tb_menu_element me
	inner join tb_component_element ce on
		ce.elementID = me.elementID
where
	me.address like 'app_box_attendance/index%' and
	me.isActive = 1
order by
	me.menuElementID
limit 1;

set @attendanceMenuElementID := IFNULL((
		select
			me.menuElementID
		from
			tb_menu_element me
		where
			me.address like 'app_box_attendance/index%' and
			me.isActive = 1
		order by
			me.menuElementID
		limit 1
	),0);

set @attendanceElementID := IFNULL((select me.elementID from tb_menu_element me where me.menuElementID = @attendanceMenuElementID),0);

set @menuComponentPrincipalID := IFNULL((
		select
			ce.componentID
		from
			tb_component_element ce
		where
			ce.elementID = @attendanceElementID
		limit 1
	),0);


/* 2. Elemento tipo pagina */
insert into tb_element (elementTypeID,`name`)
select
	temp.elementTypeID2,
	temp.name2
from
	(
		select
			1 /*pagina*/ as elementTypeID2,
			@menuElement as name2
	) as temp
where
	@attendanceMenuElementID > 0 and
	temp.name2 not in (select u.`name` from tb_element u);

set @menuElementID := IFNULL((select u.elementID from tb_element u where u.`name` = @menuElement),0);


/* 3. Asociar el elemento al componente principal del menu de ASISTENCIA */
insert ignore into tb_component_element (componentID,elementID)
select
	@menuComponentPrincipalID,
	@menuElementID
from
	dual
where
	@menuComponentPrincipalID > 0 and
	@menuElementID > 0;


/* 4. Opcion de menu, copiando la ubicacion de ASISTENCIA */
insert into tb_menu_element (
	companyID,
	elementID,parentMenuElementID,
	display,address,orden,icon,
	template,nivel,typeMenuElementID,
	isActive,
	typeApp
)
select
	me.companyID,
	@menuElementID as elementID,
	me.parentMenuElementID,
	@menuElement as display,
	@menuElementAddress as address,
	me.orden,
	me.icon,
	me.template,
	me.nivel,
	me.typeMenuElementID,
	1 as isActive,
	me.typeApp
from
	tb_menu_element me
where
	me.menuElementID = @attendanceMenuElementID and
	@menuElementID > 0 and
	@menuElementID not in (select u.elementID from tb_menu_element u);


/* 5. Permisos: los mismos que cada rol tiene sobre ASISTENCIA */
insert into tb_user_permission (elementID,companyID,branchID,roleID,selected,inserted,deleted,edited)
select
	@menuElementID,
	up.companyID,
	up.branchID,
	up.roleID,
	up.selected,
	up.inserted,
	up.deleted,
	up.edited
from
	tb_user_permission up
where
	up.elementID = @attendanceElementID and
	@menuElementID > 0 and
	not exists (
		select
			*
		from
			tb_user_permission k
		where
			k.companyID = up.companyID and
			k.branchID  = up.branchID and
			k.roleID    = up.roleID and
			k.elementID = @menuElementID
	);


/* 6. Vista principal "LISTA DE MEMBRESIAS" (callerID 1) */
set @viewName      := 'LISTA DE MEMBRESIAS';
set @callerID      := 1; /*1: principal, 2 busqueda*/
set @componentID   := (select u.componentID from tb_component u where u.`name` = @componentName);
set @transactionID := (select u.transactionID from tb_transaction u where u.`name` = @transactionName);

set @viewScript := "
select
	x.companyID,
	x.transactionID,
	x.transactionMasterID,
	x.transactionNumber AS Numero,
	date_format(x.transactionOn,'%Y-%m-%d') AS Fecha,
	substring(trim(concat(ifnull(natPay.firstName,''),' ',ifnull(natPay.lastName,''))),1,30) AS Pagador,
	substring(trim(concat(ifnull(natBen.firstName,''),' ',ifnull(natBen.lastName,''))),1,30) AS Beneficiario,
	ci.name AS Tipo,
	format(x.amount,2) AS Monto,
	date_format(x.transactionOn2,'%Y-%m-%d') AS PagadoHasta,
	date_format(x.nextVisit,'%Y-%m-%d %H:%i') AS UltimaAsistencia,
	ws.name AS Estado
from
	tb_transaction_master x
	inner join tb_workflow_stage ws on
		x.statusID = ws.workflowStageID
	left join tb_naturales natPay on
		x.entityID = natPay.entityID
	left join tb_naturales natBen on
		x.entityIDSecondary = natBen.entityID
	left join tb_catalog_item ci on
		x.classID = ci.catalogItemID
where
	x.isActive = 1 and
	x.transactionID = {transactionIDMembership} and
	x.companyID = {companyID} {filterPermission}
order by
	x.transactionMasterID desc
limit 0,200
";

set @viewScript          := REPLACE(@viewScript,'{transactionIDMembership}',@transactionID);
set @viewColumnVisible   := 'Numero,Fecha,Pagador,Beneficiario,Tipo,Monto,PagadoHasta,UltimaAsistencia,Estado';
set @viewColumnNoVisible := 'companyID,transactionID,transactionMasterID';


/* 6.1 Vista */
insert into tb_dataview (`name`,description,sqlScript,visibleColumns,nonVisibleColumns,isActive,callerID,componentID)
select
	*
from
	(
		select
			@viewName as namex,
			@viewName as desription,
			'' as sq,
			'' as vi,
			'' as nov,
			1 as isActive,
			@callerID as callerID,
			@componentID as componentID
	) t
where
	t.namex not in (select u.`name` from tb_dataview u);

set @viewID := (select u.dataViewID from tb_dataview u where u.`name` = @viewName);


/* 6.2 Vista por defecto */
insert ignore into tb_company_default_dataview (companyID,componentID,dataViewID,callerID,targetComponentID) values
(2,@componentID,@viewID,@callerID,0);


/* 6.3 Asociar vista al componente */
insert ignore into tb_company_component_item_dataview (companyID,componentID,dataViewID,callerID,flavorID) values
(2,@componentID,@viewID,@callerID,0);


/* 6.4 Vista de la compania */
insert into tb_company_dataview (
	companyID,dataViewID,callerID,componentID,
	`name`,description,sqlScript,visibleColumns,nonVisibleColumns,isActive
)
select
	*
from
	(
		select
			2 as companyID,
			@viewID as dataViewID,
			@callerID as callerID,
			@componentID as componentID,
			@viewName as namex,
			@viewName as desription,
			'' as sq,
			'' as vi,
			'' as nov,
			1 as isActive
	) t
where
	t.namex not in (select u.`name` from tb_company_dataview u);


/* 6.5 Script y columnas */
UPDATE tb_company_dataview SET
	sqlScript         = @viewScript,
	visibleColumns    = @viewColumnVisible,
	nonVisibleColumns = @viewColumnNoVisible
WHERE
	dataViewID = @viewID;


/* 7. Verificacion */
select
	me.menuElementID,
	me.elementID,
	me.parentMenuElementID,
	me.display,
	me.address,
	me.orden
from
	tb_menu_element me
where
	me.elementID = @menuElementID;

select
	@attendanceMenuElementID  as attendanceMenuElementID,
	@menuComponentPrincipalID as menuComponentPrincipalID,
	@menuElementID            as menuElementID,
	@componentID              as componentID,
	@transactionID            as transactionID,
	@viewID                   as viewID,
	'success'                 as mensaje;
