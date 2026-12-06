/*
================================================================================
MEMBRESIAS GYM - PASO 03: PARAMETROS
Fecha      : 2026-12-06
Ejecucion  : MANUAL, un bloque a la vez, en la BD de la compania (companyID 2).
Patron     : un INSERT en tb_parameter (si no existe por nombre) y un INSERT en
             tb_company_parameter (si la compania no lo tiene). Valores por defecto
             seguros: la asistencia sigue usando la amortizacion de CxC.
Tipos      : bool / combobox (source = opciones separadas por coma) / int / text,
             segun el editor de parametros (app_config_core).
Siguiente  : membresia_gym_04_productos.sql
================================================================================

Parametros:
  BOX_ATTENDANCE_SOURCE              AMORTIZATION | MEMBERSHIP. Origen de la solvencia en la asistencia.
                                     AMORTIZATION = comportamiento actual (credito CxC).
                                     MEMBERSHIP   = membresias GYM (transaccion MEMBRESIA).
  GYM_MEMBERSHIP_ITEM_DIARIO         itemNumber del producto servicio que se factura por periodo DIARIO.
  GYM_MEMBERSHIP_ITEM_SEMANAL        itemNumber ... SEMANAL.
  GYM_MEMBERSHIP_ITEM_QUINCENAL      itemNumber ... QUINCENAL.
  GYM_MEMBERSHIP_ITEM_MENSUAL        itemNumber ... MENSUAL.
  GYM_MEMBERSHIP_ITEM_ANUAL          itemNumber ... ANUAL.
  GYM_MEMBERSHIP_CAUSAL_CREDIT       transactionCausalID de la factura de credito que se genera.
  GYM_MEMBERSHIP_DAYS_GRACE          dias de gracia despues del pagado hasta antes de generar factura (0).
  GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA  true = no permite el ingreso si el pagador tiene mora; false = solo avisa.
*/


/* ---------------------------------------------------------------------------
   1. BOX_ATTENDANCE_SOURCE
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'BOX_ATTENDANCE_SOURCE' as namex,
			'Origen de la solvencia en la asistencia: AMORTIZATION (credito CxC) o MEMBERSHIP (membresias GYM)' as description,
			0 as isRequiered,
			1 as isEdited,
			'combobox' as typex,
			'AMORTIZATION,MEMBERSHIP' as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'BOX_ATTENDANCE_SOURCE',
	'Origen de la solvencia en la asistencia: AMORTIZATION o MEMBERSHIP',
	'AMORTIZATION',
	''
from
	tb_parameter p
where
	p.`name` = 'BOX_ATTENDANCE_SOURCE' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   2. GYM_MEMBERSHIP_ITEM_DIARIO
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_ITEM_DIARIO' as namex,
			'itemNumber del producto servicio que se factura por membresia DIARIA' as description,
			0 as isRequiered,
			1 as isEdited,
			'text' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_ITEM_DIARIO',
	'itemNumber del producto servicio de membresia DIARIA',
	'',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_ITEM_DIARIO' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   3. GYM_MEMBERSHIP_ITEM_SEMANAL
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_ITEM_SEMANAL' as namex,
			'itemNumber del producto servicio que se factura por membresia SEMANAL' as description,
			0 as isRequiered,
			1 as isEdited,
			'text' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_ITEM_SEMANAL',
	'itemNumber del producto servicio de membresia SEMANAL',
	'',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_ITEM_SEMANAL' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   4. GYM_MEMBERSHIP_ITEM_QUINCENAL
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_ITEM_QUINCENAL' as namex,
			'itemNumber del producto servicio que se factura por membresia QUINCENAL' as description,
			0 as isRequiered,
			1 as isEdited,
			'text' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_ITEM_QUINCENAL',
	'itemNumber del producto servicio de membresia QUINCENAL',
	'',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_ITEM_QUINCENAL' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   5. GYM_MEMBERSHIP_ITEM_MENSUAL
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_ITEM_MENSUAL' as namex,
			'itemNumber del producto servicio que se factura por membresia MENSUAL' as description,
			0 as isRequiered,
			1 as isEdited,
			'text' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_ITEM_MENSUAL',
	'itemNumber del producto servicio de membresia MENSUAL',
	'',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_ITEM_MENSUAL' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   6. GYM_MEMBERSHIP_ITEM_ANUAL
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_ITEM_ANUAL' as namex,
			'itemNumber del producto servicio que se factura por membresia ANUAL' as description,
			0 as isRequiered,
			1 as isEdited,
			'text' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_ITEM_ANUAL',
	'itemNumber del producto servicio de membresia ANUAL',
	'',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_ITEM_ANUAL' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   7. GYM_MEMBERSHIP_CAUSAL_CREDIT
   Valor = transactionCausalID de la factura de credito (ver consulta de ayuda al final).
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_CAUSAL_CREDIT' as namex,
			'transactionCausalID de la factura de credito que genera la asistencia por membresia' as description,
			0 as isRequiered,
			1 as isEdited,
			'int' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_CAUSAL_CREDIT',
	'transactionCausalID de la factura de credito de membresias',
	'0',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_CAUSAL_CREDIT' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   8. GYM_MEMBERSHIP_DAYS_GRACE
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_DAYS_GRACE' as namex,
			'Dias de gracia que se suman al vencimiento de la cuota de la factura de membresia' as description,
			0 as isRequiered,
			1 as isEdited,
			'int' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_DAYS_GRACE',
	'Dias de gracia de la membresia GYM',
	'0',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_DAYS_GRACE' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   9. GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA
   --------------------------------------------------------------------------- */
insert into tb_parameter (`name`,description,isRequiered,isEdited,`type`,source)
select
	*
from
	(
		select
			'GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA' as namex,
			'true = no permite el ingreso si el pagador tiene mora; false = permite y solo avisa' as description,
			0 as isRequiered,
			1 as isEdited,
			'bool' as typex,
			null as source
	) t
where
	t.namex not in (select u.`name` from tb_parameter u where u.`name` is not null);

insert into tb_company_parameter (parameterID,companyID,display,description,value,customValue)
select
	p.parameterID,
	2,
	'GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA',
	'Bloquear ingreso al GYM con mora',
	'false',
	''
from
	tb_parameter p
where
	p.`name` = 'GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA' and
	not exists (select * from tb_company_parameter cp where cp.parameterID = p.parameterID and cp.companyID = 2);


/* ---------------------------------------------------------------------------
   10. SOLO PARA NJ GYM (descomentar y ejecutar en su BD)
   ---------------------------------------------------------------------------
UPDATE tb_company_parameter AS cp
	INNER JOIN tb_parameter AS p ON p.parameterID = cp.parameterID
SET cp.value = 'MEMBERSHIP'
WHERE p.name = 'BOX_ATTENDANCE_SOURCE'
	AND cp.companyID = 2;
*/


/* ---------------------------------------------------------------------------
   11. AYUDA: causales de la factura para elegir GYM_MEMBERSHIP_CAUSAL_CREDIT
       (comparar con el parametro INVOICE_BILLING_CREDIT, que lista las causales de credito)
   --------------------------------------------------------------------------- */
select
	tc.transactionCausalID,
	tc.`name`,
	tc.branchID,
	tc.isDefault
from
	tb_transaction_causal tc
	inner join tb_company_component_flavor ccf on
		ccf.flavorID = tc.transactionID
	inner join tb_component co on
		co.componentID = ccf.componentID
where
	co.`name` = 'tb_transaction_master_billing' and
	tc.companyID = 2;

select
	cp.value as INVOICE_BILLING_CREDIT
from
	tb_company_parameter cp
	inner join tb_parameter p on
		p.parameterID = cp.parameterID
where
	p.`name` = 'INVOICE_BILLING_CREDIT' and
	cp.companyID = 2;


/* 12. Verificacion */
select
	p.`name`,
	p.`type`,
	cp.value
from
	tb_parameter p
	inner join tb_company_parameter cp on
		cp.parameterID = p.parameterID and
		cp.companyID   = 2
where
	p.`name` in (
		'BOX_ATTENDANCE_SOURCE',
		'GYM_MEMBERSHIP_ITEM_DIARIO',
		'GYM_MEMBERSHIP_ITEM_SEMANAL',
		'GYM_MEMBERSHIP_ITEM_QUINCENAL',
		'GYM_MEMBERSHIP_ITEM_MENSUAL',
		'GYM_MEMBERSHIP_ITEM_ANUAL',
		'GYM_MEMBERSHIP_CAUSAL_CREDIT',
		'GYM_MEMBERSHIP_DAYS_GRACE',
		'GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA'
	);
