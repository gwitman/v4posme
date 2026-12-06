/*
================================================================================
MEMBRESIAS GYM - PASO 01: TRANSACCION "MEMBRESIA"
Fecha      : 2026-12-06
Ejecucion  : MANUAL, un bloque a la vez, en la BD de la compania (companyID 2, branchID 2).
Crea       : componente tb_transaction_master_membership, flujo 'ESTADO DE MEMBRESIAS'
             (REGISTRADA inicial, APLICADA aplicable, ANULADA), contador serie MEM,
             subelemento statusID, transaccion MEMBRESIA, causal por defecto y
             autorizacion del super administrador (componentAutorizationID 4) solo
             para los estados de este flujo.
Idempotente: cada INSERT valida existencia; se puede volver a ejecutar.
Siguiente  : membresia_gym_02_catalogo.sql
================================================================================
*/

set @componentName    := 'tb_transaction_master_membership';
set @workflowName     := 'ESTADO DE MEMBRESIAS';
set @transactionName  := 'MEMBRESIA';
set @serieName        := 'MEM';


/* 1. Componente */
insert into tb_component (`name`)
select
	tempx.nam
from
	(
		select @componentName as nam
	) as tempx
where
	tempx.nam not in (select u.`name` from tb_component u);

set @componentID := (select u.componentID from tb_component u where u.`name` = @componentName);


/* 2. Asociar componente a la compania */
insert ignore into tb_company_component (companyID,componentID) values
(2,@componentID);


/* 3. Elemento tipo tabla */
insert into tb_element (elementTypeID,`name`)
select
	temp.elementTypeID2,
	temp.name2
from
	(
		select
			2 /*tabla*/ as elementTypeID2,
			@componentName as name2
	) as temp
where
	temp.name2 not in (select u.`name` from tb_element u);

set @elementID := (select u.elementID from tb_element u where u.`name` = @componentName);


/* 4. Asociar elemento al componente */
insert ignore into tb_component_element (componentID,elementID) values
(@componentID,@elementID);


/* 5. Flujo */
insert into tb_workflow (componentID,`name`,description,isActive)
select
	*
from
	(
		select
			@componentID as componentID,
			@workflowName as namex,
			'Estados de las membresias GYM' as description,
			1 as isActive
	) as temp
where
	temp.namex not in (select u.`name` from tb_workflow u);

set @workflowID := (select u.workflowID from tb_workflow u where u.`name` = @workflowName);


/* 6. Estado REGISTRADA (inicial, editable y eliminable, no aplicable) */
insert into tb_workflow_stage (
	componentID,workflowID,`name`,
	description,display,flavorID,
	editableParcial,editableTotal,eliminable,
	aplicable,vinculable,isActive,
	isInit
)
select
	*
from
	(
		select
			@componentID as componentID,
			@workflowID as workflowID,
			'REGISTRADA' as `name`,
			'REGISTRADA' as description,
			'REGISTRADA' as display,
			0 as flavorID,
			0 as editableParcial,
			1 as editableTotal,
			1 as eliminable,
			0 as aplicable,
			0 as vinculable,
			1 as isActive,
			1 as isInit
	) as tempx
where
	not exists (
		select
			*
		from
			tb_workflow_stage k
		where
			k.componentID = @componentID and
			k.workflowID  = @workflowID and
			k.`name`      = 'REGISTRADA'
	);

set @stageRegistrada := (
	select
		k.workflowStageID
	from
		tb_workflow_stage k
	where
		k.componentID = @componentID and
		k.workflowID  = @workflowID and
		k.`name`      = 'REGISTRADA'
);


/* 7. Estado APLICADA (vigente; editable parcial para actualizar pagado hasta / ultima asistencia) */
insert into tb_workflow_stage (
	componentID,workflowID,`name`,
	description,display,flavorID,
	editableParcial,editableTotal,eliminable,
	aplicable,vinculable,isActive,
	isInit
)
select
	*
from
	(
		select
			@componentID as componentID,
			@workflowID as workflowID,
			'APLICADA' as `name`,
			'APLICADA' as description,
			'APLICADA' as display,
			0 as flavorID,
			1 as editableParcial,
			0 as editableTotal,
			0 as eliminable,
			1 as aplicable,
			0 as vinculable,
			1 as isActive,
			0 as isInit
	) as tempx
where
	not exists (
		select
			*
		from
			tb_workflow_stage k
		where
			k.componentID = @componentID and
			k.workflowID  = @workflowID and
			k.`name`      = 'APLICADA'
	);

set @stageAplicada := (
	select
		k.workflowStageID
	from
		tb_workflow_stage k
	where
		k.componentID = @componentID and
		k.workflowID  = @workflowID and
		k.`name`      = 'APLICADA'
);


/* 8. Estado ANULADA (no aplicable: deja de ser la membresia vigente; cambio de plan) */
insert into tb_workflow_stage (
	componentID,workflowID,`name`,
	description,display,flavorID,
	editableParcial,editableTotal,eliminable,
	aplicable,vinculable,isActive,
	isInit
)
select
	*
from
	(
		select
			@componentID as componentID,
			@workflowID as workflowID,
			'ANULADA' as `name`,
			'ANULADA' as description,
			'ANULADA' as display,
			0 as flavorID,
			0 as editableParcial,
			0 as editableTotal,
			0 as eliminable,
			0 as aplicable,
			0 as vinculable,
			1 as isActive,
			0 as isInit
	) as tempx
where
	not exists (
		select
			*
		from
			tb_workflow_stage k
		where
			k.componentID = @componentID and
			k.workflowID  = @workflowID and
			k.`name`      = 'ANULADA'
	);

set @stageAnulada := (
	select
		k.workflowStageID
	from
		tb_workflow_stage k
	where
		k.componentID = @componentID and
		k.workflowID  = @workflowID and
		k.`name`      = 'ANULADA'
);


/* 9. Relaciones entre estados: REGISTRADA->REGISTRADA, REGISTRADA->APLICADA, APLICADA->APLICADA, APLICADA->ANULADA, ANULADA->ANULADA */
insert ignore into tb_workflow_stage_relation (
	componentID,workflowID,workflowStageID,
	workflowStageTargetID,necesitaAuth,AuthRolID) values
(@componentID,@workflowID,@stageRegistrada,@stageRegistrada,0,0);

insert ignore into tb_workflow_stage_relation (
	componentID,workflowID,workflowStageID,
	workflowStageTargetID,necesitaAuth,AuthRolID) values
(@componentID,@workflowID,@stageRegistrada,@stageAplicada,0,0);

insert ignore into tb_workflow_stage_relation (
	componentID,workflowID,workflowStageID,
	workflowStageTargetID,necesitaAuth,AuthRolID) values
(@componentID,@workflowID,@stageAplicada,@stageAplicada,0,0);

insert ignore into tb_workflow_stage_relation (
	componentID,workflowID,workflowStageID,
	workflowStageTargetID,necesitaAuth,AuthRolID) values
(@componentID,@workflowID,@stageAplicada,@stageAnulada,0,0);

insert ignore into tb_workflow_stage_relation (
	componentID,workflowID,workflowStageID,
	workflowStageTargetID,necesitaAuth,AuthRolID) values
(@componentID,@workflowID,@stageAnulada,@stageAnulada,0,0);


/* 10. Sabor del flujo (componentID 2 = tb_workflow) */
insert ignore into tb_company_component_flavor (companyID,componentID,componentItemID,flavorID) values
(2,2,@workflowID,0);


/* 11. Contador (serie MEM, por sucursal 2) */
insert ignore into tb_counter(
	companyID,
	componentID,branchID,componentItemID,
	initialValue,currentValue,seed,
	serie,length
)
select
	*
from
	(
		select
			2 as companyID,
			@componentID as componentID,
			2 as branchID,
			0 as componentItemID,
			0 as initialValue,
			0 as currentValue,
			1 as seed,
			@serieName as siere,
			8 as length
	) as tep
where
	tep.siere not in (select u.serie from tb_counter u);


/* 12. Subelemento statusID -> flujo */
insert into tb_subelement (elementID,`name`,workflowID,catalogID)
select
	*
from
	(
		select
			@elementID as elementID,
			'statusID' as namex,
			@workflowID as workflowID,
			0 as catalogID
	) as tx
where
	not exists (select * from tb_subelement u where u.elementID = @elementID and u.`name` = 'statusID');


/* 13. Transaccion MEMBRESIA */
insert into tb_transaction(
	companyID,name,description,
	workflowID,isCountable,reference1,
	reference2,reference3,
	generateTransactionNumber,decimalPlaces,
	journalTypeID,signInventory,isRevert,isActive
)
select
	*
from
	(
		select
			2 as companyID,
			@transactionName as name,
			@transactionName as description,
			@workflowID as workflowID,
			0 as isCountable,
			'EMPTY' as reference1,
			'EMPTY' as reference2,
			'EMPTY' as reference3,
			1 as generateTransactionNumber,
			8 as decimalPlaces,
			0 as journalTypeID,
			0 as signInventory,
			0 as isRevert,
			1 as isActive
	) as t
where
	t.`name` not in (select u.`name` from tb_transaction u);

set @transactionID := (select u.transactionID from tb_transaction u where u.`name` = @transactionName);


/* 14. Sabor de la transaccion (core_web_transaction->getTransactionID lee flavorID) */
insert ignore into tb_company_component_flavor(companyID,componentID,componentItemID,flavorID) values
(2,@componentID,0,@transactionID);


/* 15. Causal por defecto */
insert into tb_transaction_causal (companyID,transactionID,branchID,name,warehouseSourceID,warehouseTargetID,isDefault,isActive)
select
	*
from
	(
		select
			2 as companyID,
			@transactionID as transactionID,
			2 as branchID,
			'default' as name,
			0 as warehouseSource,
			0 as warehouseTareget,
			1 as isDefault,
			1 as isActive
	) as t
where
	t.transactionID not in (select u.transactionID from tb_transaction_causal u);


/* 16. Autorizacion del super administrador (solo estados de este flujo) */
insert into tb_component_autorization_detail (companyID,componentAutorizationID,componentID,workflowID,workflowStageID)
select
	2,
	4,
	x.componentID,
	x.workflowID,
	x.workflowStageID
from
	tb_workflow_stage x
where
	x.workflowID = @workflowID and
	not exists (
		select
			*
		from
			tb_component_autorization_detail u
		where
			u.companyID               = 2 and
			u.componentAutorizationID = 4 and
			u.componentID             = x.componentID and
			u.workflowID              = x.workflowID and
			u.workflowStageID         = x.workflowStageID
	);


/* 17. Verificacion */
select
	@componentID     as componentID,
	@elementID       as elementID,
	@workflowID      as workflowID,
	@stageRegistrada as stageRegistrada,
	@stageAplicada   as stageAplicada,
	@stageAnulada    as stageAnulada,
	@transactionID   as transactionID,
	'success'        as mensaje;
