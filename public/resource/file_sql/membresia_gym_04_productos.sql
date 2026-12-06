/*
================================================================================
MEMBRESIAS GYM - PASO 04: PRODUCTOS SERVICIO A FACTURAR
Fecha      : 2026-12-06
Requiere   : membresia_gym_03_parametros.sql
Ejecucion  : MANUAL, en la BD de la compania (companyID 2).

Por que no se crean por SQL:
  Un producto en posMe no es solo tb_item: tambien lleva bodegas (tb_item_warehouse),
  precios por lista (tb_price), unidad de medida, categoria, estado del flujo y
  carpeta de archivos. Crearlo a mano por SQL deja productos incompletos.

Procedimiento:
  1. Crear desde la pantalla de productos (INVENTARIO > PRODUCTOS) los 5 productos
     como SERVICIO (marcar "Es servicio" / isServices = 1, sin control de existencias):
         MEMBRESIA DIARIA, MEMBRESIA SEMANAL, MEMBRESIA QUINCENAL,
         MEMBRESIA MENSUAL, MEMBRESIA ANUAL
     El precio del producto es referencial: la factura usa el monto de la membresia.
  2. Ejecutar la consulta del bloque A para ver su itemNumber.
  3. Reemplazar los placeholders ITEM_xxx del bloque B por el itemNumber real y
     ejecutar cada UPDATE por separado.
  4. Ejecutar la verificacion del bloque C.
================================================================================
*/


/* A. Identificar los productos servicio de membresia */
select
	i.itemID,
	i.itemNumber,
	i.`name`,
	i.isServices,
	i.isInvoice,
	i.isActive
from
	tb_item i
where
	i.companyID = 2 and
	i.isActive  = 1 and
	i.`name` like '%MEMBRESIA%'
order by
	i.`name`;


/* B. Asignar itemNumber a los parametros (reemplazar ITEM_xxx) */
UPDATE tb_company_parameter AS cp
	INNER JOIN tb_parameter AS p ON p.parameterID = cp.parameterID
SET cp.value = 'ITEM_DIARIO'
WHERE p.name = 'GYM_MEMBERSHIP_ITEM_DIARIO'
	AND cp.companyID = 2;

UPDATE tb_company_parameter AS cp
	INNER JOIN tb_parameter AS p ON p.parameterID = cp.parameterID
SET cp.value = 'ITEM_SEMANAL'
WHERE p.name = 'GYM_MEMBERSHIP_ITEM_SEMANAL'
	AND cp.companyID = 2;

UPDATE tb_company_parameter AS cp
	INNER JOIN tb_parameter AS p ON p.parameterID = cp.parameterID
SET cp.value = 'ITEM_QUINCENAL'
WHERE p.name = 'GYM_MEMBERSHIP_ITEM_QUINCENAL'
	AND cp.companyID = 2;

UPDATE tb_company_parameter AS cp
	INNER JOIN tb_parameter AS p ON p.parameterID = cp.parameterID
SET cp.value = 'ITEM_MENSUAL'
WHERE p.name = 'GYM_MEMBERSHIP_ITEM_MENSUAL'
	AND cp.companyID = 2;

UPDATE tb_company_parameter AS cp
	INNER JOIN tb_parameter AS p ON p.parameterID = cp.parameterID
SET cp.value = 'ITEM_ANUAL'
WHERE p.name = 'GYM_MEMBERSHIP_ITEM_ANUAL'
	AND cp.companyID = 2;


/* C. Verificacion: cada parametro debe resolver a un producto servicio activo */
select
	p.`name` as parametro,
	cp.value as itemNumber,
	i.itemID,
	i.`name` as producto,
	i.isServices,
	i.isActive
from
	tb_parameter p
	inner join tb_company_parameter cp on
		cp.parameterID = p.parameterID and
		cp.companyID   = 2
	left join tb_item i on
		i.companyID  = cp.companyID and
		i.itemNumber = cp.value and
		i.isActive   = 1
where
	p.`name` like 'GYM_MEMBERSHIP_ITEM_%'
order by
	p.`name`;
