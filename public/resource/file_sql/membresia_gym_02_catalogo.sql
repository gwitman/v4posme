/*
================================================================================
MEMBRESIAS GYM - PASO 02: CATALOGO "TIPO DE MEMBRESIA"
Fecha      : 2026-12-06
Requiere   : membresia_gym_01_transaccion.sql
Ejecucion  : MANUAL, un bloque a la vez, en la BD de la compania (companyID 2).
Regla      : tipo de membresia = frecuencia de pago. Un solo catalogo; sequence = dias
             del periodo (DIARIO 1, SEMANAL 7, QUINCENAL 15, MENSUAL 30, ANUAL 365).
             En tb_transaction_master (MEMBRESIA) classID y periodPay guardan el mismo
             catalogItemID. No se reutiliza el catalogo de frecuencias de CxC
             (tb_customer_credit_line.periodPay) porque no tiene ANUAL y su sequence
             alimenta la amortizacion.
Siguiente  : membresia_gym_03_parametros.sql
================================================================================
*/

set @componentName  := 'tb_transaction_master_membership';
set @catalogName    := 'TIPO DE MEMBRESIA';


/* 1. Catalogo */
insert into tb_catalog (name,description,orden,isActive)
select
	*
from
	(
		select
			@catalogName as name,
			@catalogName as description,
			1 as orden,
			1 as isActive
	) t
where
	t.`name` not in (select u.`name` from tb_catalog u);

set @catalogID := (select u.catalogID from tb_catalog u where u.`name` = @catalogName);


/* 2. Sabor del catalogo (componentID 3 = tb_catalog) */
insert ignore into tb_company_component_flavor (companyID,componentID,componentItemID,flavorID) values
(2,3,@catalogID,0);


/* 3. Item DIARIO (1 dia) */
insert into tb_catalog_item (catalogID,`name`,display,description,flavorID,sequence,parentCatalogID,parentCatalogItemID,ratio,isActive)
select
	*
from
	(
		select
			@catalogID as catalogID,
			'DIARIO' as namex,
			'DIARIO' as display,
			'Membresia diaria' as description,
			0 as flavorID,
			1 as sequence,
			0 as parentCatalogID,
			0 as parentCatalogItemID,
			1 as ratio,
			1 as isActive
	) t
where
	not exists (select * from tb_catalog_item u where u.catalogID = @catalogID and u.`name` = 'DIARIO');


/* 4. Item SEMANAL (7 dias) */
insert into tb_catalog_item (catalogID,`name`,display,description,flavorID,sequence,parentCatalogID,parentCatalogItemID,ratio,isActive)
select
	*
from
	(
		select
			@catalogID as catalogID,
			'SEMANAL' as namex,
			'SEMANAL' as display,
			'Membresia semanal' as description,
			0 as flavorID,
			7 as sequence,
			0 as parentCatalogID,
			0 as parentCatalogItemID,
			1 as ratio,
			1 as isActive
	) t
where
	not exists (select * from tb_catalog_item u where u.catalogID = @catalogID and u.`name` = 'SEMANAL');


/* 5. Item QUINCENAL (15 dias) */
insert into tb_catalog_item (catalogID,`name`,display,description,flavorID,sequence,parentCatalogID,parentCatalogItemID,ratio,isActive)
select
	*
from
	(
		select
			@catalogID as catalogID,
			'QUINCENAL' as namex,
			'QUINCENAL' as display,
			'Membresia quincenal' as description,
			0 as flavorID,
			15 as sequence,
			0 as parentCatalogID,
			0 as parentCatalogItemID,
			1 as ratio,
			1 as isActive
	) t
where
	not exists (select * from tb_catalog_item u where u.catalogID = @catalogID and u.`name` = 'QUINCENAL');


/* 6. Item MENSUAL (30 dias) */
insert into tb_catalog_item (catalogID,`name`,display,description,flavorID,sequence,parentCatalogID,parentCatalogItemID,ratio,isActive)
select
	*
from
	(
		select
			@catalogID as catalogID,
			'MENSUAL' as namex,
			'MENSUAL' as display,
			'Membresia mensual' as description,
			0 as flavorID,
			30 as sequence,
			0 as parentCatalogID,
			0 as parentCatalogItemID,
			1 as ratio,
			1 as isActive
	) t
where
	not exists (select * from tb_catalog_item u where u.catalogID = @catalogID and u.`name` = 'MENSUAL');


/* 7. Item ANUAL (365 dias) */
insert into tb_catalog_item (catalogID,`name`,display,description,flavorID,sequence,parentCatalogID,parentCatalogItemID,ratio,isActive)
select
	*
from
	(
		select
			@catalogID as catalogID,
			'ANUAL' as namex,
			'ANUAL' as display,
			'Membresia anual' as description,
			0 as flavorID,
			365 as sequence,
			0 as parentCatalogID,
			0 as parentCatalogItemID,
			1 as ratio,
			1 as isActive
	) t
where
	not exists (select * from tb_catalog_item u where u.catalogID = @catalogID and u.`name` = 'ANUAL');


/* 8. Subelemento classID -> catalogo (tipo de membresia) */
set @elementID := (select u.elementID from tb_element u where u.`name` = @componentName and u.elementTypeID = 2);

insert into tb_subelement (elementID,`name`,workflowID,catalogID)
select
	*
from
	(
		select
			@elementID as elementID,
			'classID' as namex,
			0 as workflowID,
			@catalogID as catalogID
	) as tx
where
	not exists (select * from tb_subelement u where u.elementID = @elementID and u.`name` = 'classID');


/* 9. Subelemento periodPay -> mismo catalogo (frecuencia de pago = tipo) */
insert into tb_subelement (elementID,`name`,workflowID,catalogID)
select
	*
from
	(
		select
			@elementID as elementID,
			'periodPay' as namex,
			0 as workflowID,
			@catalogID as catalogID
	) as tx
where
	not exists (select * from tb_subelement u where u.elementID = @elementID and u.`name` = 'periodPay');


/* 10. Verificacion */
select
	x.catalogItemID,
	x.`name`,
	x.sequence,
	x.flavorID,
	x.isActive
from
	tb_catalog_item x
where
	x.catalogID = @catalogID
order by
	x.sequence;

select
	@catalogID as catalogID,
	@elementID as elementID,
	'success'  as mensaje;
