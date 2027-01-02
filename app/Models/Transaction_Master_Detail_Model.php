<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;

class Transaction_Master_Detail_Model extends Model  {
   function __construct(){		
      parent::__construct();
   }

   /**
    * Obtiene los comentarios (problemas y su situacion/solucion) de una orden de taller.
    * reference1 = descripcion del problema, catalogStatusID = situacion (catalogo tb_comments).
    * Resuelve el nombre de la situacion desde tb_catalog_item.
    */
   function getCommentsWithStatusByTransaction($companyID,$transactionID,$transactionMasterID,$componentID){
		$db 		= db_connect();
		$companyID			= (int)$companyID;
		$transactionID		= (int)$transactionID;
		$transactionMasterID= (int)$transactionMasterID;
		$componentID		= (int)$componentID;
		$sql = "";
		$sql = $sql.sprintf("select ");
		$sql = $sql.sprintf("	td.transactionMasterDetailID, ");
		$sql = $sql.sprintf("	td.expirationDate, ");
		$sql = $sql.sprintf("	td.reference1, ");
		$sql = $sql.sprintf("	td.catalogStatusID, ");
		$sql = $sql.sprintf("	ci.name as situacionName ");
		$sql = $sql.sprintf(" from tb_transaction_master_detail td ");
		$sql = $sql.sprintf(" left join tb_catalog_item ci on td.catalogStatusID = ci.catalogItemID ");
		$sql = $sql.sprintf(" where td.companyID = %d ", $companyID);
		$sql = $sql.sprintf(" and td.transactionID = %d ", $transactionID);
		$sql = $sql.sprintf(" and td.transactionMasterID = %d ", $transactionMasterID);
		$sql = $sql.sprintf(" and td.componentID = %d ", $componentID);
		$sql = $sql.sprintf(" and td.isActive = 1 ");
		$sql = $sql.sprintf(" order by td.transactionMasterDetailID asc ");
		return $db->query($sql)->getResult();
   }

   function insert_app_posme($data){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
		
		$result 	= $builder->insert($data);
		return $db->insertID();		
		
   }
   function update_app_posme($companyID,$transactionID,$transactionMasterID,$transactionMasterDetailID,$data){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
		
		$builder->where("companyID",$companyID);
		$builder->where("transactionID",$transactionID);	
		$builder->where("transactionMasterID",$transactionMasterID);	
		$builder->where("transactionMasterDetailID",$transactionMasterDetailID);	
		return $builder->update($data);
		
   }
   
   function get_rowByTransactionMasterDetailID($transactionMasterDetailID)
   {
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");    
		
		$sql = "";
		$sql = sprintf("
				select 
					td.companyID, td.transactionID, td.transactionMasterID, 
					td.transactionMasterDetailID, td.componentID, td.componentItemID, 
					td.promotionID, td.amount, td.cost, td.quantity, td.discount, 
					td.unitaryAmount, td.unitaryCost, td.unitaryPrice, 
					td.reference1, td.reference2, td.reference3,td.reference4,
					td.reference5,td.reference6,td.reference7, td.catalogStatusID, 
					td.inventoryStatusID, td.isActive, td.quantityStock, 
					td.quantiryStockInTraffic, td.quantityStockUnaswared, 
					td.remaingStock, td.expirationDate, td.inventoryWarehouseSourceID, 
					td.inventoryWarehouseTargetID,
					td.descriptionReference,td.exchangeRateReference,td.lote , 
					td.typePriceID,td.skuCatalogItemID,td.skuQuantity,td.skuQuantityBySku,
					td.skuFormatoDescription,td.itemNameLog,td.amountCommision, 
					td.itemNameDescriptionLog 
					");
		$sql = $sql.sprintf(" from tb_transaction_master_detail td " );		
		$sql = $sql.sprintf(" where ");		
		$sql = $sql.sprintf(" td.transactionMasterDetailID = $transactionMasterDetailID");		
		$sql = $sql.sprintf(" and td.isActive= 1");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   
   }
   function get_rowByPK($companyID,$transactionID,$transactionMasterID,$transactionMasterDetailID,$componentID=33){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");    
   
		if($componentID == 33 /*33 component:tb_item*/){
	
			$sql = "";
			$sql = sprintf("select td.companyID, td.transactionID, td.transactionMasterID, td.transactionMasterDetailID, td.componentID, td.componentItemID, td.promotionID, td.amount, td.cost, td.quantity, td.discount, td.unitaryAmount, td.unitaryCost, td.unitaryPrice, td.reference1, td.reference2, td.reference3,td.reference4,td.reference5,td.reference6,td.reference7, td.catalogStatusID, td.inventoryStatusID, td.isActive, td.quantityStock, td.quantiryStockInTraffic, td.quantityStockUnaswared, td.remaingStock, td.expirationDate, td.inventoryWarehouseSourceID, td.inventoryWarehouseTargetID,i.itemNumber,i.name as itemName,ci.name as unitMeasureName,td.descriptionReference,td.exchangeRateReference,td.lote , td.typePriceID,td.skuCatalogItemID,td.skuQuantity,td.skuQuantityBySku,td.skuFormatoDescription,td.itemNameLog,td.amountCommision, td.itemNameDescriptionLog ");
			$sql = $sql.sprintf(" from tb_transaction_master_detail td");
			$sql = $sql.sprintf(" inner join  tb_item i on td.companyID = i.companyID and td.componentItemID = i.itemID");
			$sql = $sql.sprintf(" inner join  tb_catalog_item ci on i.unitMeasureID = ci.catalogItemID");
			$sql = $sql.sprintf(" where td.companyID = $companyID");
			$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
			$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
			$sql = $sql.sprintf(" and td.transactionMasterDetailID = $transactionMasterDetailID");		
			$sql = $sql.sprintf(" and td.isActive= 1");	
		}
		else if($componentID == 64 /*64 component:tb_transaction_master_share*/){
	
			$sql = "";
			$sql = sprintf("select td.companyID, td.transactionID, td.transactionMasterID, td.transactionMasterDetailID, td.componentID, td.componentItemID, td.promotionID, td.amount, td.cost, td.quantity, td.discount, td.unitaryAmount, td.unitaryCost, td.unitaryPrice, td.reference1, td.reference2, td.reference3,td.reference4,td.reference5,td.reference6,td.reference7, td.catalogStatusID, td.inventoryStatusID, td.isActive, td.quantityStock, td.quantiryStockInTraffic, td.quantityStockUnaswared, td.remaingStock, td.expirationDate, td.inventoryWarehouseSourceID, td.inventoryWarehouseTargetID,td.descriptionReference,td.exchangeRateReference,td.lote,td.skuFormatoDescription,td.itemNameLog,td.amountCommision, td.itemNameDescriptionLog ");
			$sql = $sql.sprintf(" from tb_transaction_master_detail td");
			$sql = $sql.sprintf(" inner join  tb_customer_credit_document i on td.companyID = i.companyID and td.componentItemID = i.customerCreditDocumentID");
			$sql = $sql.sprintf(" where td.companyID = $companyID");
			$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
			$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
			$sql = $sql.sprintf(" and td.transactionMasterDetailID = $transactionMasterDetailID");		
			$sql = $sql.sprintf(" and td.isActive= 1");			
		}	
		else {
			$sql = "";
			$sql = sprintf("select td.companyID, td.transactionID, td.transactionMasterID, td.transactionMasterDetailID, td.componentID, td.componentItemID, td.promotionID, td.amount, td.cost, td.quantity, td.discount, td.unitaryAmount, td.unitaryCost, td.unitaryPrice, td.reference1, td.reference2, td.reference3,td.reference4,td.reference5,td.reference6,td.reference7, td.catalogStatusID, td.inventoryStatusID, td.isActive, td.quantityStock, td.quantiryStockInTraffic, td.quantityStockUnaswared, td.remaingStock, td.expirationDate, td.inventoryWarehouseSourceID, td.inventoryWarehouseTargetID,td.descriptionReference,td.exchangeRateReference,td.lote,td.skuFormatoDescription,td.itemNameLog,td.amountCommision, td.itemNameDescriptionLog ");
			$sql = $sql.sprintf(" from tb_transaction_master_detail td");		
			$sql = $sql.sprintf(" where td.companyID = $companyID");
			$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
			$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
			$sql = $sql.sprintf(" and td.transactionMasterDetailID = $transactionMasterDetailID");		
			$sql = $sql.sprintf(" and td.isActive= 1");	
		}
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   function get_rowByTransactionAndItems($companyID,$transactionID,$transactionMasterID,$listTMD_ID){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");    
   
		
	
		$sql = "";
		$sql = sprintf("select td.companyID, td.transactionID, td.transactionMasterID, td.transactionMasterDetailID, td.componentID, td.componentItemID, td.promotionID, td.amount, td.cost, td.quantity, td.discount, td.unitaryAmount, td.unitaryCost, td.unitaryPrice, td.reference1, td.reference2, td.reference3,td.reference4,td.reference5,td.reference6,td.reference7, td.catalogStatusID, td.inventoryStatusID, td.isActive, td.quantityStock, td.quantiryStockInTraffic, td.quantityStockUnaswared, td.remaingStock, td.expirationDate, td.inventoryWarehouseSourceID, td.inventoryWarehouseTargetID,i.itemNumber,i.barCode,i.name as itemName,ci.name as unitMeasureName,td.descriptionReference,td.exchangeRateReference,td.lote,td.typePriceID,td.skuCatalogItemID,td.skuQuantity,td.skuQuantityBySku,td.skuFormatoDescription,td.itemNameLog,td.amountCommision,  td.itemNameDescriptionLog ");
		$sql = $sql.sprintf(" from tb_transaction_master_detail td");
		$sql = $sql.sprintf(" inner join  tb_item i on td.companyID = i.companyID and td.componentItemID = i.itemID");
		$sql = $sql.sprintf(" inner join  tb_catalog_item ci on i.unitMeasureID = ci.catalogItemID");
		$sql = $sql.sprintf(" where td.companyID = $companyID");
		$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
		$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");				
		$sql = $sql.sprintf(" and td.isActive= 1");	
		$sql = $sql.sprintf(" and i.itemID in (".$listTMD_ID.") ");	
	
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   
   function get_rowByTransactionAndWarehouse($companyID,$transactionID,$transactionMasterID){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	    $sql = "";
		$sql = sprintf("select 
					w.companyID,w.branchID,w.warehouseID,w.itemID,w.quantity,w.cost,w.quantityMax,
					w.quantityMin,td.descriptionReference,td.exchangeRateReference,td.expirationDate,td.lote ,
					td.typePriceID,td.skuCatalogItemID,td.skuQuantity,td.skuQuantityBySku,
					td.skuFormatoDescription,
					REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(replace(td.itemNameLog,'\"',''), '\r\n', ''), '\n\r', ''),'\n', ''),'\t','') , '?', '')  as itemNameLog,
					td.amountCommision,
					REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(replace(td.itemNameDescriptionLog,'\"',''), '\r\n', ''), '\n\r', ''),'\n', ''),'\t','') , '?', '')   as itemNameDescriptionLog
						
				");
	    $sql = $sql.sprintf(" from tb_transaction_master tm");
		$sql = $sql.sprintf(" inner join  tb_transaction_master_detail td on tm.companyID = td.companyID and tm.transactionID = td.transactionID and tm.transactionMasterID = td.transactionMasterID");
		$sql = $sql.sprintf(" inner join  tb_item i on td.companyID = i.companyID and td.componentItemID = i.itemID");		
		$sql = $sql.sprintf(" inner join  tb_item_warehouse w on w.warehouseID = tm.sourceWarehouseID and w.itemID = i.itemID");
		$sql = $sql.sprintf(" where td.companyID = $companyID");
		$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
		$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
		$sql = $sql.sprintf(" and td.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowByTransactionAndComponent($companyID,$transactionID,$transactionMasterID,$componentID){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	    $sql = "";
		
		if($componentID == 3 /*catalogo*/)
		{
			$sql = sprintf("select 
								tm.companyID,
								tm.transactionID,
								tm.transactionMasterID,
								td.transactionMasterDetailID,
								td.componentID,
								td.componentItemID,								
								td.reference3,
								i.name,
								i.description,
								i.display,
								i.reference1,
								td.skuFormatoDescription,
								td.itemNameLog,
								td.amountCommision,
								td.itemNameDescriptionLog
							");
			$sql = $sql.sprintf(" from tb_transaction_master tm");
			$sql = $sql.sprintf(" inner join  tb_transaction_master_detail td on tm.companyID = td.companyID and tm.transactionID = td.transactionID and tm.transactionMasterID = td.transactionMasterID");
			$sql = $sql.sprintf(" inner join  tb_catalog_item i on  td.componentItemID = i.catalogItemID");					
			$sql = $sql.sprintf(" where td.companyID = $companyID");
			$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
			$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
			$sql = $sql.sprintf(" and td.isActive= 1");		
			
			
		}
		if($componentID == 92 /*public catalogo*/)
		{
			$sql = sprintf("select 
								tm.companyID,
								tm.transactionID,
								tm.transactionMasterID,
								td.transactionMasterDetailID,
								td.componentID,
								td.componentItemID,								
								td.reference3,
								
								i.name,
								i.description,
								i.display,
								i.reference1,
								i.reference2,								
								i.reference4,
								
								td.skuFormatoDescription,
								td.itemNameLog,
								td.amountCommision,
								td.itemNameDescriptionLog
							");
			$sql = $sql.sprintf(" from tb_transaction_master tm");
			$sql = $sql.sprintf(" inner join  tb_transaction_master_detail td on tm.companyID = td.companyID and tm.transactionID = td.transactionID and tm.transactionMasterID = td.transactionMasterID");
			$sql = $sql.sprintf(" inner join  tb_public_catalog_detail i on  td.componentItemID = i.publicCatalogDetailID");					
			$sql = $sql.sprintf(" where td.companyID = $companyID");
			$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
			$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
			$sql = $sql.sprintf(" and td.isActive= 1");		
			
			
		}
		
		if($componentID == 100 /*tb_file*/)
		{
			$sql = sprintf("select 
								tm.companyID,
								tm.transactionID,
								tm.transactionMasterID,
								
								td.transactionMasterDetailID,
								td.componentID,
								td.componentItemID,								
								td.reference1,
								td.reference2,
								td.reference3,
								
								tcom.name as tipoFile
								
							");
			$sql = $sql.sprintf(" from tb_transaction_master tm");
			$sql = $sql.sprintf(" inner join  tb_transaction_master_detail td on tm.companyID = td.companyID and tm.transactionID = td.transactionID and tm.transactionMasterID = td.transactionMasterID");
			$sql = $sql.sprintf(" inner join  tb_catalog_item tcom on tcom.catalogItemID = td.componentItemID ");
			$sql = $sql.sprintf(" where td.companyID = $companyID");
			$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
			$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
			$sql = $sql.sprintf(" and td.isActive= 1");		
			
			
		}

		if($componentID == 104 /*tb_comments*/)
		{
			$sql = sprintf("select 
								td.companyID,
								td.transactionID,
								td.transactionMasterID,
								td.transactionMasterDetailID,
								td.componentID,
								td.expirationDate,
								td.reference1,
								td.catalogStatusID
							");
			$sql = $sql.sprintf(" from tb_transaction_master_detail td");
			$sql = $sql.sprintf(" where td.companyID = $companyID");
			$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
			$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");
			$sql = $sql.sprintf(" and td.componentID = $componentID");
			$sql = $sql.sprintf(" and td.isActive= 1");		
			$sql = $sql.sprintf(" order by td.transactionMasterDetailID desc");			
		}

		if($componentID == 88 /* Consulta Medica*/)
		{
			$sql      = sprintf("select 
									td.transactionMasterDetailID,
									td.itemNameLog,
                                    td.skuQuantity,
                                    td.skuQuantityBySku,
                                    td.typePriceID,
									td.amount");
			$sql = $sql.sprintf(" from tb_transaction_master_detail td");
			$sql = $sql.sprintf(" where td.transactionMasterID = $transactionMasterID");
		}
		
		if($componentID == 98 /* Orden de taller : tb_transaction_master_workshop_taller*/)
		{
			$sql      = sprintf("select 
									td.reference1,
									ci.name									
								");
			$sql = $sql.sprintf(" from tb_transaction_master_detail td");
			$sql = $sql.sprintf(" inner join tb_catalog_item ci on ci.catalogItemID = td.catalogStatusID ");			
			$sql = $sql.sprintf(" where td.transactionMasterID = $transactionMasterID and td.isActive = 1 ");
		}

		if($componentID == 136 /* Orden de taller zona de cliente : tb_transaction_master_taller_zone_customer*/)
		{
			$sql      = sprintf("select 
									td.reference1,
									ci.name									
								");
			$sql = $sql.sprintf(" from tb_transaction_master_detail td");
			$sql = $sql.sprintf(" inner join tb_catalog_item ci on ci.catalogItemID = td.catalogStatusID ");			
			$sql = $sql.sprintf(" where td.transactionMasterID = $transactionMasterID and td.isActive = 1 ");
		}

		if($componentID == 119 || $componentID == 121)
		{
			/*Entrada de Activo Fijo: tb_transaction_master_fixedassent_input - 119*/
			/*Salida de Activo Fijo:  tb_transaction_master_fixedassent_output- 121*/
			$sql = sprintf("SELECT 
									tmd.transactionMasterDetailID as tmdID,
									fa.fixedAssentID AS fixedAssetID,
									fa.fixedAssentCode AS fixedAssetCode,
									fa.`name` AS fixedAssetName,
									tmd.amount AS fixedAssetDuration,
									tmd.componentItemID");
			$sql = $sql.sprintf(" FROM tb_transaction_master_detail tmd");
			$sql = $sql.sprintf(" INNER JOIN tb_fixed_assent fa ON tmd.componentItemID = fa.fixedAssentID");
			$sql = $sql.sprintf(" WHERE tmd.companyID = $companyID");
			$sql = $sql.sprintf(" AND tmd.transactionID = $transactionID");
			$sql = $sql.sprintf(" AND tmd.transactionMasterID = $transactionMasterID");
			$sql = $sql.sprintf(" AND tmd.componentID = $componentID");
			$sql = $sql.sprintf(" AND tmd.isActive =  1");
		}

		if($componentID == 122 || $componentID == 123)
		{
			//Depreciacion de Activo Fijo: 	tb_transaction_master_fixed_assent_depreciated 	- 122
			//Valoracion de Activo Fijo: 	tb_transaction_master_fixed_assent_valorated 	- 123
			$sql = sprintf("SELECT 
									tmd.transactionMasterDetailID as tmdID,
									fa.fixedAssentID AS fixedAssetID,
									fa.fixedAssentCode AS fixedAssetCode,
									fa.`name` AS fixedAssetName,
									fa.ratio AS fixedAssetRatio,
        							fa.currentAmount,
									fa.settlementAmount,
									tmd.amount AS amountRatio,
									tmd.componentItemID,
									tmd.tax1 as newCurrentAmount");
			$sql = $sql.sprintf(" FROM tb_transaction_master_detail tmd");
			$sql = $sql.sprintf(" INNER JOIN tb_fixed_assent fa ON tmd.componentItemID = fa.fixedAssentID");
			$sql = $sql.sprintf(" WHERE tmd.companyID = $companyID");
			$sql = $sql.sprintf(" AND tmd.transactionID = $transactionID");
			$sql = $sql.sprintf(" AND tmd.transactionMasterID = $transactionMasterID");
			$sql = $sql.sprintf(" AND tmd.componentID = $componentID");
			$sql = $sql.sprintf(" AND tmd.isActive =  1");
		}

		if($componentID == 112 /*Orden de Produccion: tb_transaction_master_production_orden*/)
		{
			$sql = sprintf("SELECT 
					tmd.companyID,
					tmd.transactionID,
					tmd.transactionMasterID,
					tmd.transactionMasterDetailID,
					tmd.componentID,
					i1.itemID		AS itemID, 
					i1.itemNumber 	AS itemNumber, 
					i1.`name`		AS itemName,
					tmd.quantity	AS itemQuantity,
					tmd.unitaryCost	AS itemUnitaryCost,
					tmd.amount 		AS itemTotalCost,
					w1.warehouseID 	AS itemWarehouseSourceID,
					w1.`name`		AS itemWarehouseSource,
					i2.itemID		AS itemDestinationID, 
					i2.itemNumber 	AS itemDestinationNumber, 
					i2.`name`		AS itemDestinationName,
					w2.warehouseID 	AS itemWarehouseTargetID,
					w2.`name`		AS itemWarehouseTarget");
			$sql = $sql.sprintf(" FROM tb_transaction_master_detail tmd");
			$sql = $sql.sprintf(" LEFT JOIN tb_item i1 ON tmd.componentItemID = i1.itemID");
			$sql = $sql.sprintf(" LEFT JOIN tb_item i2 ON tmd.skuCatalogItemID = i2.itemID");
			$sql = $sql.sprintf(" LEFT JOIN tb_warehouse w1 ON tmd.inventoryWarehouseSourceID = w1.warehouseID");
			$sql = $sql.sprintf(" LEFT JOIN tb_warehouse w2 ON w2.warehouseID = tmd.inventoryWarehouseTargetID");
			$sql = $sql.sprintf(" WHERE tmd.transactionID = $transactionID"); 
			$sql = $sql.sprintf(" AND tmd.transactionMasterID = $transactionMasterID");
			$sql = $sql.sprintf(" AND tmd.isActive = 1 ");
			$sql = $sql.sprintf(" AND tmd.componentID = $componentID");
			$sql = $sql.sprintf(" ORDER BY itemDestinationName ASC, itemName ASC");

		}
		if($componentID == 137 /*Transferencia de piezas entre activos*/)
		{
			$sql = sprintf("
			select 
				c.transactionID,
				c.transactionMasterID,
				c.transactionMasterDetailID,
				c.quantity,
				sta.`name` as typeMovementName,
				c.reference1 as typeMovementID,
				pub.`name` as piezaName,
				c.reference2 as piezaID,
				c.reference3 as comentMovement
			from 
				tb_transaction_master_detail c 
				inner join tb_catalog_item sta on 
					c.reference1 = sta.catalogItemID 
				inner join tb_public_catalog_detail pub on 
					c.reference2 = pub.publicCatalogDetailID 
			where 
				c.transactionMasterID = $transactionMasterID and 
				c.isActive = 1 ; 
			");
		}


		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowByTransaction($companyID,$transactionID,$transactionMasterID){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("select 
							td.companyID, 
							td.transactionID, 
							td.transactionMasterID, 
							td.transactionMasterDetailID, 
							td.componentID, 
							td.componentItemID,
							td.promotionID, 
							td.amount, 
							td.cost, 
							td.quantity, 
							td.discount,
							td.unitaryAmount, 
							td.unitaryCost, 
							td.unitaryPrice,
							td.tax1,
							td.tax2,
							td.tax3,
							td.tax4,
							td.reference1, 
							td.reference2, 
							td.reference3,
							td.reference4,
							td.reference5,
							td.reference6,
							td.reference7,
							td.catalogStatusID, 
							td.inventoryStatusID, 
							td.isActive,
							td.quantityStock, 
							td.quantiryStockInTraffic, 
							td.quantityStockUnaswared, 
							td.remaingStock, 
							td.expirationDate, 
							td.inventoryWarehouseSourceID, 
							td.inventoryWarehouseTargetID,
							i.itemNumber,
							case 
								when LOCATE(',',i.barCode) > 1 then 
									CONCAT(SUBSTRING(i.barCode,1,LOCATE(',',i.barCode)+1),'...') 
								else 
									i.barCode 
							end  as barCode,
							i.name as itemName,
							ci.name as unitMeasureName,
							td.descriptionReference,
							td.exchangeRateReference,
							td.lote,
							td.typePriceID,
							td.skuCatalogItemID,
							td.skuQuantity,
							td.skuQuantityBySku,
							td.skuFormatoDescription,
							ic.name as categoryName,
							i.reference3 as itemReference3,
							REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(replace(td.itemNameLog,'\"',''), '\r\n', ''), '\n\r', ''),'\n', ''),'\t','') , '?', '')  
								as itemNameLog,
							td.amountCommision,
							REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(replace(td.itemNameDescriptionLog,'\"',''), '\r\n', ''), '\n\r', ''),'\n', ''),'\t','') , '?', '')   
								as itemNameDescriptionLog
							
						");
		$sql = $sql.sprintf(" from tb_transaction_master_detail td");
		$sql = $sql.sprintf(" inner join  tb_item i on td.companyID = i.companyID and td.componentItemID = i.itemID");
		$sql = $sql.sprintf(" inner join  tb_catalog_item ci on i.unitMeasureID = ci.catalogItemID");
		$sql = $sql.sprintf(" inner join  tb_item_category ic on i.inventoryCategoryID = ic.inventoryCategoryID");
		$sql = $sql.sprintf(" where td.companyID = $companyID");
		$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
		$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
		$sql = $sql.sprintf(" and td.isActive= 1 ");		
		$sql = $sql.sprintf(" order by td.transactionMasterDetailID asc  ");		
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
  
   
   function get_rowByTransactionToShare($companyID,$transactionID,$transactionMasterID){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
		$sql = "";
		$sql = sprintf("select td.companyID, td.transactionID, td.transactionMasterID, td.transactionMasterDetailID, td.componentID, td.componentItemID, td.promotionID, td.amount, td.cost, td.quantity, td.discount, td.unitaryAmount, td.unitaryCost, td.unitaryPrice, td.reference1, td.reference2, td.reference3,td.reference4,td.reference5,td.reference6,td.reference7, td.catalogStatusID, td.inventoryStatusID, td.isActive, td.quantityStock, td.quantiryStockInTraffic, td.quantityStockUnaswared, td.remaingStock, td.expirationDate, td.inventoryWarehouseSourceID, td.inventoryWarehouseTargetID,td.descriptionReference,td.exchangeRateReference,td.lote,td.skuFormatoDescription,td.itemNameLog,td.amountCommision,td.itemNameDescriptionLog ");
		$sql = $sql.sprintf(" from tb_transaction_master_detail td");
		$sql = $sql.sprintf(" where td.companyID = $companyID");
		$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
		$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
		$sql = $sql.sprintf(" and td.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowByTransactionTo_TransactionNumberAnd_WarehouseSourceAnd_WarehuseTareget($companyID,$transactionNumber,$warehouseSourceID,$warehouseTargetID)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
		$sql = "";
		$sql = sprintf("
			select 
				td.companyID, 
				td.componentItemID as itemID ,
				td.quantity,
				i.cost 
			from 
				tb_transaction_master tm 
				inner join tb_transaction_master_detail td on 
					tm.transactionMasterID = td.transactionMasterID 
				inner join tb_item i on 
					td.componentItemID = i.itemID 
			where 
				tm.isActive = 1 and 
				td.isActive = 1 and 
				td.quantity > 0 and 
				tm.companyID = $companyID and 
				tm.transactionNumber = '$transactionNumber' and 
				i.itemID in (select k.itemID  from tb_item_warehouse k where k.warehouseID = $warehouseSourceID ) and 
				i.itemID in (select k.itemID  from tb_item_warehouse k where k.warehouseID = $warehouseTargetID )
		");
		
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }


   function get_rowByTransactionToAdvanceOfPayroll($companyID,$transactionID,$transactionMasterID){
	$db 	= db_connect();
	$builder	= $db->table("tb_transaction_master_detail");
	$sql = "";
	$sql = sprintf("select td.companyID, td.transactionID, td.transactionMasterID, td.transactionMasterDetailID, td.componentID, td.componentItemID, td.promotionID, td.amount, td.cost, td.quantity, td.discount, td.unitaryAmount, td.unitaryCost, td.unitaryPrice, td.reference1, td.reference2, td.reference3,td.reference4,td.reference5,td.reference6,td.reference7, td.catalogStatusID, td.inventoryStatusID, td.isActive, td.quantityStock, td.quantiryStockInTraffic, td.quantityStockUnaswared, td.remaingStock, td.expirationDate, td.inventoryWarehouseSourceID, td.inventoryWarehouseTargetID,td.descriptionReference,td.exchangeRateReference,td.lote,td.skuFormatoDescription,td.itemNameLog,td.amountCommision,td.itemNameDescriptionLog ");
	$sql = $sql.sprintf(" from tb_transaction_master_detail td");
	$sql = $sql.sprintf(" where td.companyID = $companyID");
	$sql = $sql.sprintf(" and td.transactionID = $transactionID");		
	$sql = $sql.sprintf(" and td.transactionMasterID = $transactionMasterID");		
	$sql = $sql.sprintf(" and td.isActive= 1");		
	
	//Ejecutar Consulta
	return $db->query($sql)->getResult();
}
   function deleteWhereTM($companyID,$transactionID,$transactionMasterID){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
		
		$data["isActive"] = 0;
		
		$builder->where("companyID",$companyID);
		$builder->where("transactionID",$transactionID);	
		$builder->where("transactionMasterID",$transactionMasterID);
		return $builder->update($data);
		
   }
   function deleteWhereIDNotIn($companyID,$transactionID,$transactionMasterID,$listTMD_ID){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
		$data["isActive"] = 0;
		
		
		$builder->where("companyID",$companyID);
		$builder->where("transactionID",$transactionID);	
		$builder->where("transactionMasterID",$transactionMasterID);			
		$builder->whereNotIn("transactionMasterDetailID",$listTMD_ID);	
		return $builder->update($data);
		
   }

   function deleteWhereIDNotInComponent($companyID,$transactionID,$transactionMasterID,$componentID,$listTMD_ID){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
		$data["isActive"] = 0;


		$builder->where("companyID",$companyID);
		$builder->where("transactionID",$transactionID);	
		$builder->where("transactionMasterID",$transactionMasterID);
		$builder->where("componentID",$componentID);
		$builder->whereNotIn("transactionMasterDetailID",$listTMD_ID);
		return $builder->update($data);
	}

	/**
	 * Suma las cantidades ya sustituidas de una factura, por línea de factura y producto.
	 * Considera las sustituciones activas en cualquier estado (registradas y aplicadas).
	 * Mapeo: tm.reference1 = transactionMasterID de la factura; td.reference1 = transactionMasterDetailID de la línea de factura.
	 * @param int $companyID
	 * @param int $transactionIDReplacement   transactionID de SUSTITUCION DE PRODUCTO
	 * @param int $invoiceTransactionMasterID transactionMasterID de la factura
	 * @param int $excludeTransactionMasterID sustitución a excluir (la que se edita); 0 en nuevo
	 * @return array filas {invoiceTransactionMasterDetailID, componentItemID, quantityReplaced}
	 */
	function get_sumQuantityReplacedByInvoice($companyID,$transactionIDReplacement,$invoiceTransactionMasterID,$excludeTransactionMasterID)
	{
		$db 	= db_connect();
		$sql 	= "";
		$sql 	= $sql.sprintf("select ");
		$sql 	= $sql.sprintf("	CAST(td.reference1 AS UNSIGNED) as invoiceTransactionMasterDetailID, ");
		$sql 	= $sql.sprintf("	td.componentItemID, ");
		$sql 	= $sql.sprintf("	SUM(td.quantity) as quantityReplaced ");
		$sql 	= $sql.sprintf("from tb_transaction_master tm ");
		$sql 	= $sql.sprintf("inner join tb_transaction_master_detail td on ");
		$sql 	= $sql.sprintf("	tm.companyID = td.companyID and ");
		$sql 	= $sql.sprintf("	tm.transactionID = td.transactionID and ");
		$sql 	= $sql.sprintf("	tm.transactionMasterID = td.transactionMasterID ");
		$sql 	= $sql.sprintf("where tm.companyID = %d ", $companyID);
		$sql 	= $sql.sprintf("and tm.transactionID = %d ", $transactionIDReplacement);
		$sql 	= $sql.sprintf("and tm.reference1 = '%d' ", $invoiceTransactionMasterID);
		$sql 	= $sql.sprintf("and tm.transactionMasterID <> %d ", $excludeTransactionMasterID);
		$sql 	= $sql.sprintf("and tm.isActive = 1 ");
		$sql 	= $sql.sprintf("and td.isActive = 1 ");
		$sql 	= $sql.sprintf("group by ");
		$sql 	= $sql.sprintf("	td.reference1, ");
		$sql 	= $sql.sprintf("	td.componentItemID ");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();
	}

	function get_rowByEntityIDAndCreditPending($companyID,$customerNumber)
	{
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
				select 
					c.customerNumber,
					n.firstName,
					n.lastName,
					ccd.documentNumber,
					cur.simbol,
					tm.createdOn,
					i.`name` as itemName,
					tmd.quantity ,
					tmd.unitaryPrice ,
					ifnull(tmd.tax1,0) as tax1,
					ifnull(tmd.tax2,0) as tax2,
					tmd.amount 
				from 
					tb_customer c 
					inner join tb_naturales n on 
						c.entityID = n.entityID 
					inner join tb_customer_credit_document ccd on 
						ccd.entityID = c.entityID 
					inner join tb_transaction_master tm on 
						tm.transactionNumber = ccd.documentNumber 
					inner join tb_transaction_master_detail tmd on 
						tmd.transactionMasterID = tm.transactionMasterID 
					inner join tb_item i on 
						i.itemID = tmd.componentItemID 
					left join tb_currency cur on 
						cur.currencyID = tm.currencyID 
				where 
					c.customerNumber = '$customerNumber' and 
					tm.isActive = 1 and 
					tmd.isActive = 1 and 
					ccd.isActive = 1 and 
					ccd.statusID in (77 /*registrado*/) and 
					c.companyID = $companyID 
				order by 
					tm.createdOn,
					tm.transactionMasterID,
					tmd.transactionMasterDetailID 
						");
	
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   
   function get_rowByShareID($companyID,$transactionMasterID)
	{
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
				select 
					tm.transactionNumber,
					cus.customerNumber,
					nat.firstName,		
					fac.transactionNumber as FacturaCancelada,
					fac.createdOn,
					i.`name` as itemName,
					ul.quantity ,
					ul.unitaryPrice ,
					ifnull(ul.tax1,0) as tax1,
					ifnull(ul.tax2,0) as tax2,
					ul.amount 
				from 
					tb_transaction_master tm 
					inner join tb_workflow_stage ws on 
						ws.workflowStageID = tm.statusID 
					inner join tb_transaction_master_detail tmd on 
						tmd.transactionMasterID = tm.transactionMasterID 
					inner join tb_customer_credit_document ccd on 
						ccd.documentNumber = tmd.reference1 
					inner join tb_workflow_stage wss on 
						wss.workflowStageID = ccd.statusID 
					inner join tb_transaction_master fac on 
						fac.transactionNumber = ccd.documentNumber 
					inner join tb_transaction_master_detail ul on 
						ul.transactionMasterID = fac.transactionMasterID 
					inner join tb_item i on 
						i.itemID = ul.componentItemID 
					inner join tb_naturales nat on 
						nat.entityID = ccd.entityID 
					inner join tb_customer cus on 	
						nat.entityID = cus.entityID 
				where 
					tm.isActive = 1 and 
					tm.transactionID = 23 and 
					tm.statusID in ( 80 /*aplicado*/ )  and 
					ccd.statusID in ( 82 /*cancelado*/ )   and 
					tm.transactionMasterID = $transactionMasterID 	 ;  
				");
	
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function FarmaLey_Ventas_De_Credito_Mes_Actual($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				DAY(c.transactionOn) as Dia,
				SUM(c.amount) as Venta 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND  
				c.transactionOn between '$dateFirst' and '$dateLast' and 
				c.transactionMasterID not in (
					select 
						su.transactionMasterID
					from 
						tb_transaction_master su 
						inner join tb_transaction_master_detail td on
							su.transactionMasterID = td.transactionMasterID
						inner join tb_item ii on 
							ii.itemID = td.componentItemID
					where 
						su.transactionID = 19 /*FACTURA*/ and 
						ii.inventoryCategoryID IN (60 /*Jersey Shop*/) and 
						su.isActive = 1
				)
			group by 
				1
			
		");

		return $db->query($sql)->getResult();
	}
	
	
   function FarmaLey_Ventas_De_Contado_Mes_Actual($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				MONTH(c.transactionOn) as Dia,
				SUM(c.amount) as Venta 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in ( 21, 23  ) /*solo contado*/
				/*c.transactionCausalID in ( 22 ,24 )*/ /*solo credito*/
				/*c.transactionCausalID in ( 21, 23 , 22 ,24 )*/ /*contado + credito */
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND 
				c.transactionOn between '$dateFirst' and '$dateLast' and 
				c.transactionMasterID not in (
					select 
						su.transactionMasterID
					from 
						tb_transaction_master su 
						inner join tb_transaction_master_detail td on
							su.transactionMasterID = td.transactionMasterID
						inner join tb_item ii on 
							ii.itemID = td.componentItemID
					where 
						su.transactionID = 19 /*FACTURA*/ and 
						ii.inventoryCategoryID in (60 /*Jersey Shop*/) and 
						su.isActive = 1
				)
			group by 
				1
			
		");

		return $db->query($sql)->getResult();
	}
	
   
   function FarmaLey_get_rowBySalesByEmployeerMonthOnly_Sales($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select	
				ifnull(nat.firstName,'ND') as firtsName,
				sum(
					case 
						when t.transactionID = 19 then 
							td.unitaryPrice * td.quantity	
						else 
							td.unitaryPrice * td.quantity	 * -1
					end 
				) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on 
					nat.entityID = t.entityIDSecondary 
				inner join tb_transaction_master_detail td on 
					td.transactionMasterID = t.transactionMasterID
				inner join tb_item i on 
					i.itemID = td.componentItemID
			where 
				t.transactionID in (19 /*FACTURA*/ ) and   
				t.isActive = 1  and 
				t.companyID = 2  and 
				td.isActive = 1 and 
				t.transactionOn between '$dateFirst' and '$dateLast' and 
				(
					(
						t.transactionID = 19 and 
						t.statusID in ( 67 /*aplicada*/  )
					)				
					
				) and 
				i.inventoryCategoryID NOT IN (60 /*Categoria de Jersey Shop*/ ) 
				and t.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
			group by  
				nat.firstName
			
		");
	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   
   function FarmaLey_get_rowBySalesByEmployeerMonthOnly_SalesCredit($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select	
				/*ifnull(nat.firstName,'ND') as firtsName,*/  
				MONTH(t.transactionOn)  as firtsName,
				sum(
					case 
						when t.transactionID = 19 then 
							td.unitaryPrice * td.quantity	
						else 
							td.unitaryPrice * td.quantity	 * -1
					end 
				) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on 
					nat.entityID = t.entityIDSecondary 
				inner join tb_transaction_master_detail td on 
					td.transactionMasterID = t.transactionMasterID
				inner join tb_item i on 
					i.itemID = td.componentItemID
			where 
				t.transactionID in (19,20) and   
				t.isActive = 1  and 
				t.companyID = 2  and 
				td.isActive = 1 and 
				t.transactionOn between '$dateFirst' and '$dateLast' and 
				(
					(
						t.transactionID = 19 and 
						t.statusID in ( 67 /*aplicada*/,68 /*anulada*/  )
					)
					or 
					(
						t.transactionID = 20 
					)				
				) and 
				i.inventoryCategoryID NOT IN (60 /*Categoria de Jersey Shop*/ ) 
				and t.transactionCausalID in (22 /*Credito*/,24 /*Credito*/) 
			group by  
				/*nat.firstName */
				1 
			
		");
	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function FarmaLey_get_rowBySalesByEmployeerMonthOnly_SalesCredit_MoreCash($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select	
				ifnull(nat.firstName,'ND') as firtsName,
				sum(
					case 
						when t.transactionID = 19 then 
							td.unitaryPrice * td.quantity	
						else 
							td.unitaryPrice * td.quantity	 * -1
					end 
				) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on 
					nat.entityID = t.entityIDSecondary 
				inner join tb_transaction_master_detail td on 
					td.transactionMasterID = t.transactionMasterID
				inner join tb_item i on 
					i.itemID = td.componentItemID
			where 
				t.transactionID in (19,20) and   
				t.isActive = 1  and 
				t.companyID = 2  and 
				td.isActive = 1 and 
				t.transactionOn between '$dateFirst' and '$dateLast' and 
				(
					(
						t.transactionID = 19 and 
						t.statusID in ( 67 /*aplicada*/,68 /*anulada*/  )
					)
					or 
					(
						t.transactionID = 20 
					)				
				) and 
				i.inventoryCategoryID NOT IN (60 /*Categoria de Jersey Shop*/ ) 
				and t.transactionCausalID in (22 /*Credito*/,24 /*Credito*/, 21 /*Contado*/,23 /*Contado*/ ) 
			group by  
				nat.firstName
			
		");
	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function GlobalPro_get_rowBySalesByEmployeerMonthOnly_Sales($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select	
				ifnull(nat.firstName,'ND') as firtsName,
				sum(
					case 
						when t.transactionID = 19 then 
							td.unitaryPrice * td.quantity	
						else 
							td.unitaryPrice * td.quantity	 * -1
					end 
				) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on 
					nat.entityID = t.entityIDSecondary 
				inner join tb_transaction_master_detail td on 
					td.transactionMasterID = t.transactionMasterID
				inner join tb_item i on 
					i.itemID = td.componentItemID
			where 
				t.transactionID in (19,20) and   
				t.isActive = 1  and 
				t.companyID = 2  and 
				td.isActive = 1 and 
				t.transactionOn between '$dateFirst' and '$dateLast' and 
				i.name NOT LIKE '%s' and 
				(
					(
						t.transactionID = 19 and 
						t.statusID in ( 67 /*aplicada*/  ,68  /*anulada*/  )
					)
					or 
					(
						t.transactionID = 20 /*anulacion: transactionID = 20*/  
					)				
				)
			group by  
				nat.firstName
		","%repara%");
	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   
   
   function GlobalPro_get_rowBySalesByEmployeerMonthOnly_Tenico($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select	
				REPLACE(ifnull(i.name,'ND'),'Reparacion de Laptop','') as firtsName,
				sum(
					case 
						when t.transactionID = 19 then 
							td.unitaryPrice * td.quantity	
						else
							td.unitaryPrice * td.quantity * -1 
					end 
				) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on 
					nat.entityID = t.entityIDSecondary 
				inner join tb_transaction_master_detail td on 
					td.transactionMasterID = t.transactionMasterID
				inner join tb_item i on 
					i.itemID = td.componentItemID
			where 
				t.transactionID in (19,20) and   
				t.isActive = 1  and 
				t.companyID = 2  and 
				t.transactionOn between '$dateFirst' and '$dateLast' and 
				i.name LIKE  '%s' and 
				(
					(
						t.transactionID = 19 and 
						t.statusID in ( 67 /*aplicada*/,68 /*anulada*/  )
					)
					or 
					(
						t.transactionID = 20 
					)				
				)
			group by  
				i.name
		","%repara%");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   
   
   function GlobalPro_get_MonthOnly_Sales($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
		 select	
				month(t.transactionOn) as firtsName,
				sum(
					case 
						when t.transactionID = 19 then 
							t.subAmount
						else 
							(t.subAmount * -1)
					end 
				) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on 
					nat.entityID = t.entityIDSecondary 
			where 
				t.transactionID in (19,20) and   
				t.isActive = 1   
				and 
				(
					(
						t.transactionID = 19 and 
						t.statusID in ( 67 /*aplicada*/,68 /*anulada*/  )
					)
					or 
					(
						t.transactionID = 20 
					)
				) and 
				t.companyID = 2  and 
				t.transactionOn between '$dateFirst' and '$dateLast' 
			group by  
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   
   function GlobalPro_get_MonthOnly_SalesByBranch($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
		 select	
				b.name as firtsName,
				sum(
					case 
						when t.transactionID = 19 then 
							t.subAmount
						else 
							(t.subAmount * -1)
					end 
				) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on 
					nat.entityID = t.entityIDSecondary 
				inner join tb_user us on 
					us.userID = t.createdBy 
				inner join tb_branch b on 
					b.branchID = us.locationID 
			where 
				t.transactionID in (19,20) and   
				t.isActive = 1   
				and 
				(
					(
						t.transactionID = 19 and 
						t.statusID in ( 67 /*aplicada*/,68 /*anulada*/  )
					)
					or 
					(
						t.transactionID = 20 
					)
				) and 
				t.companyID = 2  and 
				t.transactionOn between '$dateFirst' and '$dateLast' 
			group by  
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   
   function GlobalPro_get_Day_Sales($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select	
				day(t.transactionOn) as firtsName,
				/*Por dia solo se suman facturas aplicadas: no se restan anulaciones (transactionID 20) para evitar dias negativos*/
				sum(t.subAmount) as monto
			from
				tb_transaction_master t
				inner join tb_workflow_stage ws on
					t.statusID = ws.workflowStageID
				left join tb_naturales nat on
					nat.entityID = t.entityIDSecondary
			where
				t.transactionID = 19 /*factura*/ and
				t.statusID = 67 /*aplicada*/ and
				t.isActive = 1  and
				t.companyID = 2  and
				t.transactionOn between '$dateFirst' and '$dateLast'
			group by
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   
   function GlobalPro_get_Notification_Compra_1HoraDespues()
   {
	   $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = "
			select				
				tx.phoneNumber as Destino,				
				CONCAT(
				tx.transactionNumber,
				'-',
				tx.transactionMasterDetailID,
				'-sendWhatsappGlobalProCompraFrecuency1HorasDespues'
				) as CodigoMensaje,			
				CONCAT(
					'¡Hola, ', 
					tx.firstName, 
					'! [simbol-mano-saludo][simbol-computadora][simbol-enter][simbol-enter]',

					'Ya ha pasado aproximadamente un mes desde que compraste tu computadora con nosotros y nos gustaría conocer *cómo ha sido tu experiencia con tu equipo y con nuestro servicio*. [simbol-carita-feliz][simbol-enter][simbol-enter]',

					'Tu opinión es muy importante para nosotros y nos ayuda a seguir mejorando cada día.[simbol-enter][simbol-enter]',

					'[simbol-mano-derecha] Te invitamos a responder una breve encuesta. *Solo te tomará 1 minuto:*[simbol-enter]',

					'https://docs.google.com/forms/d/e/1FAIpQLSclIpC7y-ZV9bxOXOGGizxT3UBOxXzKVdiioxCNGZckp-m1PQ/viewform?usp=header[simbol-enter][simbol-enter]',

					'¡Muchas gracias por tu tiempo y por confiar en *Global Pro*! [simbol-corazon][simbol-corazon]'
				) AS Mensaje 
			from 
					(
						select 
							tmd.transactionMasterDetailID,
							tm.transactionNumber,
							nat.firstName,
							REPLACE(cus.identification, '[^a-zA-Z0-9]', '') as identification,
							REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '') as phoneNumber,
							tm.createdOn,
							tmd.itemNameLog,
							tmd.itemNameDescriptionLog
						from 
							tb_transaction_master tm 
							inner join tb_transaction_master_detail tmd on 
								tm.transactionMasterID = tmd.transactionMasterID 
							inner join tb_item i on 
								tmd.componentItemID = i.itemID 
							inner join tb_item_category cat on 
								i.inventoryCategoryID = cat.inventoryCategoryID 
							inner join tb_naturales nat on 
								nat.entityID = tm.entityID 
							inner join tb_customer cus on 
								nat.entityID = cus.entityID 
						where 
							tm.transactionID = 19 and 
							tm.isActive = 1 and 
							tmd.isActive = 1 and
							LENGTH(REPLACE(cus.identification, '[^a-zA-Z0-9]', '')) = 14 and 
							LENGTH(REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '')) = 8 and  
							tm.createdOn >= DATE_SUB(NOW(), INTERVAL 1 HOUR) and 
							tm.createdOn <= NOW() 
							
					) tx 
			";
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

   function GlobalPro_get_Notification_Compra_1Meses()
   {
	   $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = "
			select				
				tx.phoneNumber as Destino,				
				CONCAT(
				tx.transactionNumber,
				'-',
				tx.transactionMasterDetailID,
				'-sendWhatsappGlobalProCompraFrecuency1Meses'
				) as CodigoMensaje,			
				CONCAT(
				'¡Hola ', tx.firstName  ,'  te saludamos de Global Pro! [simbol-enter] Hace unos meses adquiriste un equipo con nosotros, quisiéramos saber tu opinión de tu experiencia en nuestra tienda y a cambio recibirás una regalía de nuestra parte.[simbol-enter] Ingresa al link y complétalo, tomará 1 minuto máximo [simbol-enter] https://docs.google.com/forms/d/e/1FAIpQLSclIpC7y-ZV9bxOXOGGizxT3UBOxXzKVdiioxCNGZckp-m1PQ/viewform?usp=header [simbol-enter] Muchas gracias por tu compra!'
				) as Mensaje 

			from 
					(
						select 
							tmd.transactionMasterDetailID,
							tm.transactionNumber,
							nat.firstName,
							REPLACE(cus.identification, '[^a-zA-Z0-9]', '') as identification,
							REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '') as phoneNumber,
							tm.createdOn,
							tmd.itemNameLog,
							tmd.itemNameDescriptionLog
						from 
							tb_transaction_master tm 
							inner join tb_transaction_master_detail tmd on 
								tm.transactionMasterID = tmd.transactionMasterID 
							inner join tb_item i on 
								tmd.componentItemID = i.itemID 
							inner join tb_item_category cat on 
								i.inventoryCategoryID = cat.inventoryCategoryID 
							inner join tb_naturales nat on 
								nat.entityID = tm.entityID 
							inner join tb_customer cus on 
								nat.entityID = cus.entityID 
						where 
							tm.transactionID = 19 and 
							tm.isActive = 1 and 
							tmd.isActive = 1 and
							LENGTH(REPLACE(cus.identification, '[^a-zA-Z0-9]', '')) = 14 and 
							LENGTH(REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '')) = 8 and 
							DATE_ADD(tm.createdOn, INTERVAL 30 DAY) = CURDATE()
							
					) tx
			";
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

   function GlobalPro_get_Notification_LaptopMenorA14400_7Meses()
   {
	   $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = "select   
				
				tx.phoneNumber as Destino,
				
				CONCAT(
				tx.transactionNumber,
				'-',
				tx.transactionMasterDetailID,
				'-sendWhatsappGlobalProLaptopMenorA14400Frecuency7Meses'
				) as CodigoMensaje,

			
				CONCAT(
				'¡Hola ', tx.firstName  ,' [simbol-cono] [simbol-enter][simbol-enter] !Esperamos que hayas disfrutado de tu laptop! [simbol-carita-estrellada]   Queremos recordarte que la garantía de 7 meses está por terminar, es por eso que te ofrecemos un 50% de DESCUENTO en mantenimiento. Para que tu equipo siga funcionando de maravilla,  ¡Aprovecha esta oferta y asegura un rendimiento óptimo!  Saludos,SERVICIO TECNICO GLOBAL PRO!'
				) as Mensaje 

			from 
					(
						select 
							tmd.transactionMasterDetailID,
							tm.transactionNumber,
							nat.firstName,
							REPLACE(cus.identification, '[^a-zA-Z0-9]', '') as identification,
							REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '') as phoneNumber,
							tm.createdOn,
							tmd.itemNameLog,
							tmd.itemNameDescriptionLog
						from 
							tb_transaction_master tm 
							inner join tb_transaction_master_detail tmd on 
								tm.transactionMasterID = tmd.transactionMasterID 
							inner join tb_item i on 
								tmd.componentItemID = i.itemID 
							inner join tb_item_category cat on 
								i.inventoryCategoryID = cat.inventoryCategoryID 
							inner join tb_naturales nat on 
								nat.entityID = tm.entityID 
							inner join tb_customer cus on 
								nat.entityID = cus.entityID 
						where 
							tm.transactionID = 19 and 
							tm.isActive = 1 and 
							tmd.isActive = 1 and 
							cat.`name` = 'Laptops' and 
							tmd.unitaryAmount <= 14400  and 
							LENGTH(REPLACE(cus.identification, '[^a-zA-Z0-9]', '')) = 14 and 
							LENGTH(REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '')) = 8 and 
							tm.createdOn <= DATE_SUB(CURDATE(), INTERVAL 210 DAY) and 
							tm.createdOn >= DATE_SUB(CURDATE(), INTERVAL 209 DAY) 
							
					) tx
			";
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function GlobalPro_get_Notification_LaptopMayoresA14400_11Meses()
   {
	   $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = "select   
				
				tx.phoneNumber as Destino,
				
				CONCAT(
				tx.transactionNumber,
				'-',
				tx.transactionMasterDetailID,
				'-sendWhatsappGlobalProLaptopMayoresA14400Frecuency11Meses'
				) as CodigoMensaje,

			
				CONCAT(
				'¡Hola ', tx.firstName  ,' [simbol-cono] [simbol-enter][simbol-enter] !Esperamos que hayas disfrutado de tu laptop! [simbol-carita-estrellada]   Queremos recordarte que la garantía de 12 meses está por terminar, es por eso que te ofrecemos un 50% de DESCUENTO en mantenimiento. Para que tu equipo siga funcionando de maravilla,  ¡Aprovecha esta oferta y asegura un rendimiento óptimo!  Saludos,SERVICIO TECNICO GLOBAL PRO!'
				) as Mensaje 

			from 
					(
						select 
							tmd.transactionMasterDetailID,
							tm.transactionNumber,
							nat.firstName,
							REPLACE(cus.identification, '[^a-zA-Z0-9]', '') as identification,
							REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '') as phoneNumber,
							tm.createdOn,
							tmd.itemNameLog ,
							tmd.itemNameDescriptionLog
						from 
							tb_transaction_master tm 
							inner join tb_transaction_master_detail tmd on 
								tm.transactionMasterID = tmd.transactionMasterID 
							inner join tb_item i on 
								tmd.componentItemID = i.itemID 
							inner join tb_item_category cat on 
								i.inventoryCategoryID = cat.inventoryCategoryID 
							inner join tb_naturales nat on 
								nat.entityID = tm.entityID 
							inner join tb_customer cus on 
								nat.entityID = cus.entityID 
						where 
							tm.transactionID = 19 and 
							tm.isActive = 1 and 
							tmd.isActive = 1 and 
							cat.`name` = 'Laptops' and 
							tmd.unitaryAmount > 14400  and 
							LENGTH(REPLACE(cus.identification, '[^a-zA-Z0-9]', '')) = 14 and 
							LENGTH(REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '')) = 8 and 
							tm.createdOn <= DATE_SUB(CURDATE(), INTERVAL 229 DAY) and 
							tm.createdOn >= DATE_SUB(CURDATE(), INTERVAL 228 DAY) 
							
					) tx
			limit 1 
			";
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   

   function GlobalPro_get_Notification_CumpleAnnos()
   {
	   $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = "
			select  
				tx.phoneNumber as Destino,
				'sendWhatsappGlobalProCumpleAnnos' as CodigoMensaje,
				tx.Comparacion , 
				
				CONCAT(
				'¡Felicidades ', tx.firstName  ,'![simbol-carita-estrellada][simbol-cono][simbol-enter]Espero tengas un excelente dia!.[simbol-enter][simbol-enter]-Equipo Global Pro [simbol-enter]Las mejores computadoras del pais!' 
				) as Mensaje  
				
			from 
					(
						select 							
							nat.firstName,
							REPLACE(cus.identification, '[^a-zA-Z0-9]', '') as identification,
							REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '') as phoneNumber 		,
							
							
							
							DATE(DATE_ADD(NOW(), INTERVAL -6 HOUR)) AS Fecha,							
							STR_TO_DATE(
									CONCAT(
											SUBSTRING(cus.identification, 4, 2), 
											'-', 
											SUBSTRING(cus.identification, 6, 2), 
											'-', 
											SUBSTRING(cus.identification, 8, 2) + 1900
									),
									'%d-%m-%Y'
							) AS FechaCus,
							-- Comparación de días y meses
							CASE 
									WHEN MONTH(DATE(DATE_ADD(NOW(), INTERVAL -6 HOUR))) = MONTH(
											STR_TO_DATE(
													CONCAT(
															SUBSTRING(cus.identification, 4, 2), 
															'-', 
															SUBSTRING(cus.identification, 6, 2), 
															'-', 
															SUBSTRING(cus.identification, 8, 2) + 1900
													),
													'%d-%m-%Y'
											)
									) 
									AND DAY(DATE(DATE_ADD(NOW(), INTERVAL -6 HOUR))) = DAY(
											STR_TO_DATE(
													CONCAT(
															SUBSTRING(cus.identification, 4, 2), 
															'-', 
															SUBSTRING(cus.identification, 6, 2), 
															'-', 
															SUBSTRING(cus.identification, 8, 2) + 1900
													),
													'%d-%m-%Y'
											)
									)
									THEN 'Iguales'
									ELSE 'Diferentes'
							END AS Comparacion 
						from 
							tb_naturales nat 
							inner join tb_customer cus on 
								nat.entityID = cus.entityID 
						where 											
							LENGTH(REPLACE(cus.identification, '[^a-zA-Z0-9]', '')) = 14 and 
							LENGTH(REPLACE(cus.phoneNumber, '[^a-zA-Z0-9]', '')) = 8  
					) tx
			where 
				tx.Comparacion = 'Iguales'
			";
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   
   function RealState_get_ClienteFuenteDeContacto($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			SELECT 
				u.`name` as Indicador,
				count(*) as Cantidad
			from 
				tb_customer c 
				left join tb_catalog_item u on 
					c.formContactID = u.catalogItemID 
			where 
				c.isActive =  1 and 
				c.modifiedOn  between '$dateFirst' and '$dateLast'  				
			group by 
				u.name 
			order by 
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_ClientesInteres($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				ci.`name` as Indicador,
				count(*) as Cantidad
			from 
				tb_customer  x 
				inner join tb_catalog_item ci on 
					x.categoryID = ci.catalogItemID 
			where 
				x.modifiedOn between '$dateFirst' and '$dateLast'  
			group by  
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_ClientesTipoPropiedad($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				ci.`name` as Indicador,
				count(*) as Cantidad
			from 
				tb_customer  x 
				inner join tb_catalog_item ci on 
					x.clasificationID = ci.catalogItemID 
			where 
				x.modifiedOn between '$dateFirst' and '$dateLast'  
			group by  
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_ClientesPorAgentes($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select 
				u.firstName as Indicador,
				count(*) as Cantidad
			from 
				tb_customer  x 
				inner join tb_naturales  u on 
					x.entityContactID = u.entityID  
			where 
				x.modifiedOn between '$dateFirst' and '$dateLast'  
			group by  
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_ClientesClasificacionPorAgentes($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				ws.`name` as Indicador,
				nat.firstName as Agente,
				count(*) as Cantidad
			from 
				tb_customer  x 
				inner join tb_workflow_stage ws on 
					ws.workflowStageID = x.statusID 
				inner join tb_naturales nat on 
					nat.entityID = x.entityContactID 
			where 
				x.modifiedOn between '$dateFirst' and '$dateLast'  
			group by  
				1,2
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_ClientesCerrados($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select 
				ws.`name` as Indicador,
				count(*) as Cantidad
			from 
				tb_customer  x 
				inner join tb_workflow_stage ws on 
					ws.workflowStageID = x.statusID 
			where 
				x.modifiedOn between '$dateFirst' and '$dateLast'  
			group by  
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_AgenteEfectividad($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				u.firstName as Indicador,
				count(*) as Cantidad
			from 
				tb_customer  x 
				inner join tb_naturales  u on 
					x.entityContactID = u.entityID  
			where 
				x.createdOn between '$dateFirst' and '$dateLast'  
			group by  
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_PropiedadesPorAgentes($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			 select 
				nat.firstName as Indicador,
				count(*) as Cantidad 
			from 
				tb_item  i 
				inner join tb_naturales nat on 
					nat.entityID = i.realStateEmployerAgentID 
			where 
				i.createdOn between '$dateFirst' and '$dateLast'  
			group by 
				nat.firstName 
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_PropiedadesPorAgentesMetas($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				ifnull(nat.firstName,'ND') as Indicador,
				count(*) as Cantidad 
			from 
				tb_item i 
				left join tb_naturales nat on 
					nat.entityID = i.realStateEmployerAgentID 	
			where 	
				i.isActive = 1 and 
				i.createdOn between '$dateFirst' and '$dateLast' 
			group by 
				nat.firstName 
			order by 
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_PropiedadesRendimientoAnualVentas($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				ifnull(nat.firstName,'ND') as Indicador,
				count(*) as Cantidad 
			from 
				tb_item i 
				left join tb_naturales nat on 
					nat.entityID = i.realStateEmployerAgentID 	
			where 	
				i.isActive = 1 and 
				i.createdOn between '$dateFirst' and '$dateLast' 
			group by 
				nat.firstName 
			order by 
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function RealState_get_PropiedadesRendimientoAnualEnlistamiento($companyID,$dateFirst,$dateLast)
   {
	   
	    $db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				ifnull(nat.firstName,'ND') as Indicador,
				count(*) as Cantidad 
			from 
				tb_item i 
				left join tb_naturales nat on 
					nat.entityID = i.realStateEmployerAgentID 	
			where 	
				i.isActive = 1 and 
				i.createdOn between '$dateFirst' and '$dateLast' 
			group by 
				nat.firstName 
			order by 
				1
		");
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }
   function GlamCust_get_Citas($companyID)
   {
	   
	    $db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				tat.firstName,
				tat.transactionNumber,
				tat.SiguienteVisita,
				tat.note
			from 
				(
					select 
						case 
							when ci.referenceClientName != '' then 
								ci.referenceClientName
							else 
								nat.firstName
						end  as firstName ,
						c.transactionNumber ,
						c.note,
						DATE_ADD(c.nextVisit , INTERVAL zone.`sequence`  MINUTE) as SiguienteVisita 
					from 
						tb_transaction_master c 
						inner join tb_transaction_master_info ci on 
							c.transactionMasterID = ci.transactionMasterID 
						inner join tb_catalog_item zone on 
							zone.catalogItemID = ci.zoneID 
						inner join tb_workflow_stage ws on 
							c.statusID = ws.workflowStageID 
						inner join tb_naturales nat on 
							c.entityID = nat.entityID 
					where 
						c.isActive = 1 and 
						c.companyID = 2 and 
						c.transactionID = 19  and 
						ws.isInit = 1 and 
						CAST(zone.`name`  AS UNSIGNED ) > 1   and 
						c.nextVisit is not null 
				)  tat 
			where 
				tat.SiguienteVisita < DATE_ADD( 
					DATE_ADD(
						NOW() , 
						INTERVAL ".APP_HOUR_DIFERENCE_MYSQL_EMBEDDED."
					), 
					INTERVAL 2 HOUR
				) AND 
				tat.SiguienteVisita > DATE_ADD(
						NOW() , 
						INTERVAL ".APP_HOUR_DIFERENCE_MYSQL_EMBEDDED."
				)
				ORDER BY tat.SiguienteVisita ASC
		");
	
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   } 

    function Default_Ventas_De_Credito_Mes_Actual_Chic($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				MONTH(c.createdOn) as Mes,
				SUM(
					CASE
						when c.currencyID = 2 then 
							c.amount
						else 
							c.amount * c.exchangeRate 
					END 
				) as Venta 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND  
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}

   function Default_Ventas_De_Contado_Mes_Actual_Chic($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				DAY(c.createdOn) as Dia,
				SUM(
					CASE
						when c.currencyID = 2 then 
							c.amount
						else 
							c.amount * c.exchangeRate 
					END 
				) as Venta 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND 
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}

   function Default_Ventas_De_Contado_Mensuales_Chic($companyID,$dateFirst,$dateLast)
   {
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				u.nickname as Mes,
				SUM(
					CASE
						when c.currencyID = 2 then 
							c.amount
						else 
							c.amount * c.exchangeRate 
					END 
				) as Venta 
			FROM 
				tb_transaction_master c 
				inner join tb_user u on 
					c.createdBy = u.userID 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND  
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
   }

   function ChicExtensiones_get_Citas($companyID)
   {
	   
	    $db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				tat.firstName,
				tat.transactionNumber,
				tat.SiguienteVisita,
				tat.phoneCustomer,
				tat.note,
				tat.phoneEmployer
			from 
				(
					select 
						case 
							when ci.referenceClientName != '' then 
								ci.referenceClientName
							else 
								nat.firstName
						end  as firstName ,
						c.transactionNumber ,
						c.note,
						c.nextVisit as SiguienteVisita ,
						c.numberPhone phoneCustomer,
						ep.number as phoneEmployer
					from 
						tb_transaction_master c 
						inner join tb_transaction_master_info ci on 
							c.transactionMasterID = ci.transactionMasterID 
						inner join tb_catalog_item zone on 
							zone.catalogItemID = ci.zoneID 
						inner join tb_workflow_stage ws on 
							c.statusID = ws.workflowStageID 
						inner join tb_naturales nat on 
							c.entityID = nat.entityID 
						inner join tb_user usr on 
							usr.userID = c.createdBy 
						inner join tb_entity_phone ep on 
							ep.entityID = usr.employeeID 
					where 
						c.isActive = 1 and 						
						c.companyID = 2 and 
						c.transactionID = 19  and 
						ws.isInit = 1 and 
						ep.isPrimary = 1 and 
						c.nextVisit is not null  	and 
						c.nextVisit > '1900-01-01 00:00:00'					
				)  tat  
			where 
				tat.SiguienteVisita =  CURDATE() 
			ORDER BY 
				tat.SiguienteVisita ASC ;
		");
	
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   } 
   
   function GlamCust_get_CitasByTecnico($companyID,$entityID)
   {
	   
	    $db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				tat.firstName,
				tat.transactionNumber,
				tat.SiguienteVisita,
				concat('nota:',tat.note,' </br></br></br> servicios: ', tat.servicios) as  note 
			from 
				(
					select 
						case 
							when ci.referenceClientName != '' then 
								ci.referenceClientName
							else 
								nat.firstName
						end  as firstName ,
						c.transactionNumber ,
						c.note,
						IFNULL(
							(
								select 
									GROUP_CONCAT(iii.`name`,'</br>')
								from 
									tb_transaction_master_detail ttd 
									inner join tb_item iii on 
										iii.itemID = ttd.componentItemID
									inner join tb_transaction_master_detail_references ttdr on 
										ttdr.transactionMasterDetailID = ttd.transactionMasterDetailID 
								where 
									ttd.transactionMasterID = c.transactionMasterID and 
									ttd.isActive = 1 and 
									ttdr.sales = $entityID   
							)
							,
							'ND'
						) as servicios,
						DATE_ADD(c.nextVisit , INTERVAL zone.`sequence`  MINUTE) as SiguienteVisita 
					from 
						tb_transaction_master c 
						inner join tb_transaction_master_info ci on 
							c.transactionMasterID = ci.transactionMasterID 
						inner join tb_catalog_item zone on 
							zone.catalogItemID = ci.zoneID 
						inner join tb_workflow_stage ws on 
							c.statusID = ws.workflowStageID 
						
						inner join tb_naturales nat on 
							c.entityID = nat.entityID 
					where 
						c.isActive = 1 and 
						c.companyID = 2 and 
						c.transactionID = 19  and 
						ws.isInit = 1 and 
						CAST(zone.`name`  AS UNSIGNED ) > 1   and 
						c.nextVisit is not null 
				)  tat 
			where 
				tat.servicios != 'ND'  and 
				tat.SiguienteVisita < DATE_ADD( 
					DATE_ADD(
						NOW() , 
						INTERVAL ".APP_HOUR_DIFERENCE_MYSQL_EMBEDDED."
					), 
					INTERVAL 2 HOUR
				) AND 
				tat.SiguienteVisita > DATE_ADD(
						NOW() , 
						INTERVAL ".APP_HOUR_DIFERENCE_MYSQL_EMBEDDED."
				)
				
			ORDER BY tat.SiguienteVisita ASC
		");
	
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   } 
   
   function GlamCust_get_Citas_2DayBefore($companyID)
   {
	   
	    $db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				tat.firstName,
				tat.transactionNumber,
				tat.SiguienteVisita,
				tat.HoraLabel
			from 
				(
					select 
						case 
							when ci.referenceClientName != '' then 
								ci.referenceClientName
							else 
								nat.firstName
						end  as firstName ,
						c.transactionNumber ,
						DATE_ADD(c.nextVisit , INTERVAL zone.`sequence`  MINUTE) as SiguienteVisita ,
						zone.display as HoraLabel
					from 
						tb_transaction_master c 
						inner join tb_transaction_master_info ci on 
							c.transactionMasterID = ci.transactionMasterID 
						inner join tb_catalog_item zone on 
							zone.catalogItemID = ci.zoneID 
						inner join tb_workflow_stage ws on 
							c.statusID = ws.workflowStageID 
						inner join tb_naturales nat on 
							c.entityID = nat.entityID 
					where 
						c.isActive = 1 and 
						c.companyID = 2 and 
						c.transactionID = 19  and 
						ws.isInit = 1 and 
						CAST(zone.`name`  AS UNSIGNED ) > 1   and 
						c.nextVisit is not null 
				)  tat 
			where 
				tat.SiguienteVisita < DATE_ADD( 
					DATE_ADD(
						NOW() , 
						INTERVAL 0 HOUR
					), 
					INTERVAL 48 HOUR
				) AND 
				tat.SiguienteVisita > DATE_ADD(
						NOW() , 
						INTERVAL 0 HOUR
				)
						
		");
	
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   }

	
   function AudioElPipe_get_Citas($companyID)
   {
	   
	    $db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");
	   		
		$sql = "";
		$sql = sprintf("
			select 
				tat.firstName,
				tat.transactionNumber,
				tat.SiguienteVisita,
				tat.Notas,
				tat.transactionMasterID
			from 
				(
					

					select 
						case 
							when ci.referenceClientName != '' then 
								ci.referenceClientName
							else 
								nat.firstName
						end  as firstName ,
						c.transactionNumber ,
						c.nextVisit as SiguienteVisita,
						c.note as Notas,
						c.transactionMasterID
					from 
						tb_transaction_master c 
						inner join tb_transaction_master_info ci on 
							c.transactionMasterID = ci.transactionMasterID 
						inner join tb_catalog_item zone on 
							zone.catalogItemID = ci.zoneID 
						inner join tb_workflow_stage ws on 
							c.statusID = ws.workflowStageID 
						inner join tb_naturales nat on 
							c.entityID = nat.entityID 
					where 
						c.isActive = 1 and 
						c.companyID = 2 and 
						c.transactionID = 19  and   
						ws.isInit = 1 and    					
						c.nextVisit is not null 
						
	
				)  tat 
			where
				tat.SiguienteVisita BETWEEN  
				/*utc zona 0 a las media noche */
				/*utc zona 0 a las media noche */
				/*
				'2025-01-24 22:00:00' and 
				'2025-01-25 02:00:00' ;
				*/
				
				/*utc zona 0 a las media noche */
				/*utc zona 0 a las media noche */
				
				DATE_ADD( 
					DATE_ADD(
						NOW() , 
						INTERVAL -6 hour 
					), 
					INTERVAL -2 HOUR
				) 
				AND 				
				DATE_ADD( 
					DATE_ADD(
						NOW() , 
						INTERVAL -6 hour 
					), 
					INTERVAL 2 HOUR
				) 
				 
						
		");
	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
			
   } 

   function CompuMatt_get_MonthOnly_Sales($companyID,$dateFirst,$dateLast)
   {

	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");

		$sql = "";
		$sql = sprintf("
		 select	
				month(t.transactionOn) as firtsName,
				sum(t.amount) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID 
			where 
				t.transactionID = 40 /*Ordenes de Taller*/ and   
				t.isActive = 1 and 
				t.companyID = 2  
				and t.transactionOn between '$dateFirst' and '$dateLast' 
			group by  
				1
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }

   function CompuMatt_get_Day_Sales($companyID,$dateFirst,$dateLast)
   {

	    $db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");

		$sql = "";
		$sql = sprintf("
			 select	
				day(t.transactionOn) as firtsName,
				sum(t.amount) as monto 
			from 
				tb_transaction_master t 
				inner join tb_workflow_stage ws on 
					t.statusID = ws.workflowStageID
			where 
				t.transactionID = 40 /*Ordenes de Taller*/ and   
				t.isActive = 1  and 				
				t.companyID = 2  and 
				t.transactionOn between '$dateFirst' and '$dateLast' 
			group by  
				1
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }

   function CompuMatt_get_Amount_by_Status($companyID,$dateFirst,$dateLast)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");

		$sql = "";
		$sql = sprintf("
			 SELECT 
					c.name AS firstName,
					COUNT(t.areaID) AS amount
				FROM 
					tb_transaction_master t
				INNER JOIN 
					tb_workflow_stage ws ON t.statusID = ws.workflowStageID
				INNER JOIN 
					tb_catalog_item c ON t.areaID = c.catalogItemID
				WHERE 
					t.transactionID = 40 /*Ordenes de Taller*/ AND 
					t.isActive = 1 
					AND t.companyID = 2
				GROUP BY 
					c.name
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }

   function CompuMatt_get_Orders_by_Employee($companyID,$dateFirst,$dateLast)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail");

		$sql = "";
		$sql = sprintf("
				SELECT 
					nat.firstName AS employee,	
					c.name AS firstName, 
					COUNT(t.areaID) AS amount
				FROM 
					tb_transaction_master t
					INNER JOIN 
						tb_workflow_stage ws ON t.statusID = ws.workflowStageID
					INNER JOIN 
						tb_catalog_item c ON t.areaID = c.catalogItemID
					INNER JOIN tb_naturales nat on
						nat.entityID = t.entityIDSecondary
				WHERE 
					t.transactionID = 40 /*Ordenes de Taller*/ AND 
					t.isActive = 1 AND t.companyID = 2 AND
					t.transactionOn between '$dateFirst' and '$dateLast'
				GROUP BY 
					nat.firstName,c.name  
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }

  




   function Ebenezer_Get_MonthOnly_CashSale($companyID,$dateFirst,$dateLast)
   {

	    $db 	= db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
		  		MONTH(tm.transactionOn) AS mes, 
				SUM(tm.amount) AS monto
			FROM 
				tb_transaction_master tm 
				INNER JOIN tb_transaction_causal tc ON 
					tm.transactionID = tc.transactionID
			WHERE 
				tc.transactionID = 19
				AND 
				tc.name = 'CONTADO'
				AND 
				tm.isActive = 1
				AND
				tm.transactionOn between '$dateFirst' and '$dateLast'
			GROUP BY 
				mes
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }

   function Ebenezer_Get_MonthOnly_Inscriptions($companyID,$dateFirst,$dateLast)
   {

	    $db 	= db_connect();

		$sql = "";
		$sql = sprintf("
		 	SELECT 
		 		DAY(tm.transactionOn) AS dia,
				SUM(tm.amount) AS ingreso 
			FROM 
				tb_transaction_master tm
			WHERE 
				tm.transactionID = 23
				AND 
				tm.transactionOn between '$dateFirst' and '$dateLast'
				AND
				tm.isActive = 1
			GROUP BY 
				dia;
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }

   function Ebenezer_Get_Students_By_City()
   {
		$db 	= db_connect();

		$sql = "";
		$sql = sprintf("
				SELECT 
					ci.name AS municipio, 
					COUNT(c.cityID) AS cantidad 
				FROM 
					tb_customer c
					INNER JOIN tb_catalog_item ci ON 
						c.cityID = ci.catalogItemID
				WHERE 
					c.isActive = 1
				GROUP BY
					ci.name
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }

   function Ebenezer_Get_Students_By_Sex()
   {
		$db 	= db_connect();

		$sql = "";
		$sql = sprintf("
				SELECT 
					ci.name AS sexo, 
					COUNT(c.sexoID) AS cantidad 
				FROM 
					tb_customer c 
					INNER JOIN tb_catalog_item ci ON 
						c.sexoID = ci.catalogItemID
				WHERE
					c.isActive = 1
				GROUP BY
					ci.name
		");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();	
   }
   





   function FinancieraCorea_Desembolsos_Mensuales($companyID,$dateFirst,$dateLast)
   {
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				MONTH(c.createdOn) as Mes,
				SUM(c.amount) as Desembolso 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (22 /*credito*/,24 /*credito*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND  
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
   }

   function FinancieraCorea_Pagos_Mensuales($companyID,$dateFirst,$dateLast)
   {
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				MONTH(c.createdOn) AS Mes, 
				SUM(c.amount) AS Pagos
			FROM 
				tb_transaction_master c
			WHERE 
				c.transactionID = 23 /*abonos*/ 
				AND 
				c.isActive = 1 
				AND 
				c.statusID = 80 /*aplicadao*/ 
				AND 
				c.createdOn BETWEEN '$dateFirst' AND '$dateLast'
			GROUP BY 
				1 ;
		");

		return $db->query($sql)->getResult();
   }

   function FinancieraCorea_Interes_Mensual($companyID,$dateFirst,$dateLast)
   {
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				MONTH(c.createdOn) AS Mes,
				SUM(tdc.interest) as Interes 
			FROM 
				tb_transaction_master c 
				INNER JOIN tb_transaction_master_detail td ON 
					td.transactionMasterID = c.transactionMasterID 
				INNER JOIN tb_transaction_master_detail_credit tdc ON 
					tdc.transactionMasterDetailID = td.transactionMasterDetailID 
			WHERE 
				c.transactionID = 23 /*abonos*/ 
				AND 
				c.isActive = 1 
				AND 
				td.isActive = 1 
				AND 
				c.statusID = 80 /*aplicadao*/ 
				AND 
				c.createdOn between '$dateFirst' and '$dateLast'  
			GROUP BY 
				1 ;
		");

		return $db->query($sql)->getResult();
	}

	function FinancieraCorea_Capital_Mensual($companyID,$dateFirst,$dateLast)
   {
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				MONTH(c.createdOn) AS Mes,
				SUM(tdc.capital) as Capital 
			FROM 
				tb_transaction_master c 
				INNER JOIN tb_transaction_master_detail td ON 
					td.transactionMasterID = c.transactionMasterID 
				INNER JOIN tb_transaction_master_detail_credit tdc ON 
					tdc.transactionMasterDetailID = td.transactionMasterDetailID 
			WHERE 
				c.transactionID = 23 /*abonos*/ 
				AND 
				c.isActive = 1 
				AND 
				td.isActive = 1 
				AND 
				c.statusID = 80 /*aplicadao*/ 
				AND 
				c.createdOn between '$dateFirst' and '$dateLast'  
			GROUP BY 
				1 ;
		");

		return $db->query($sql)->getResult();
   	}





	function Default_Ventas_De_Contado_Mes_Actual($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				DAY(c.createdOn) as Dia,
				SUM(c.amount) as Venta 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND 
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}

	function Default_Ventas_De_Contado_Mensuales($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				u.nickname as Mes,
				SUM(c.amount) as Venta 
			FROM 
				tb_transaction_master c 
				inner join tb_user u on 
					c.createdBy = u.userID 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND  
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}

	

	function Default_Ventas_De_Credito_Mes_Actual($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				MONTH(c.createdOn) as Mes,
				SUM(c.amount) as Venta 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND  
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}

	function Default_Pagos_Mensuales($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				MONTH(c.createdOn) AS Mes, 
				SUM(c.amount) AS Pagos
			FROM 
				tb_transaction_master c
			WHERE 
				c.transactionID = 23 /*abonos*/ 
				AND 
				c.isActive = 1 
				AND 
				c.statusID = 80 /*aplicadao*/ 
				AND 
				c.createdOn BETWEEN '$dateFirst' AND '$dateLast'
			GROUP BY 
				1 ;
		");

		return $db->query($sql)->getResult();
	}





	function FunerariaBlandon_Servicios_Contratados($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT
				MONTH(c.createdOn ) AS Mes,
				SUM(c.amount) AS Total
			FROM 
				tb_transaction_master c 
			WHERE 
				c.isActive = 1 
				AND 
				c.transactionID = 19 /*abonos*/ 
				AND 
				c.statusID IN (67 /*aplicada*/ )  
				AND 
				c.transactionCausalID IN (22 /*credito*/ , 24 /*credito*/ ) 
				AND 
				c.createdOn BETWEEN '$dateFirst' AND '$dateLast'
			GROUP BY 
				1;
		");

		return $db->query($sql)->getResult();
	}

	function FunerariaBlandon_Pagos_Mensuales_Realizados($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				MONTH(c.createdOn ) AS Mes,
				SUM(c.amount) AS Total
			FROM 
				tb_transaction_master c 
			WHERE 
				c.isActive = 1 
				AND 
				c.transactionID = 23 /*abonos*/ 
				AND 
				c.statusID IN (80 /*aplicada*/ )  
				AND 
				c.createdOn BETWEEN '$dateFirst' AND '$dateLast'
			GROUP BY 
				1;
		");

		return $db->query($sql)->getResult();
	}

	function FunerariaBlandon_Cartera_De_Cobros($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				MONTH(u.dateApply) AS Mes,
				SUM(u.remaining ) AS Total 
			FROM 
				tb_customer_credit_document  c
				INNER JOIN tb_customer_credit_amoritization u ON 
					c.customerCreditDocumentID = u.customerCreditDocumentID 
			WHERE 
				c.isActive = 1 
				AND 	
				c.statusID IN (77 /*registrado*/ ) 
				AND 
				u.dateApply BETWEEN '$dateFirst' AND '$dateLast' 
			GROUP BY 
			1;
		");

		return $db->query($sql)->getResult();
	}

	function FunerariaBlandon_Facturacion_Contado($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				DAY(c.createdOn ) AS Dia,
				SUM(c.amount) AS Total
			FROM 
				tb_transaction_master c 
			WHERE 
				c.isActive = 1 
				AND 
				c.transactionID = 19 /*facturacion*/ 
				AND 
				c.statusID IN (67 /*aplicada*/ )  
				AND
				c.transactionCausalID IN (21 /*contado*/ , 23 /*contado*/ ) 
				AND 
				c.createdOn BETWEEN '$dateFirst' AND '$dateLast'
			GROUP BY 
				1;
		");

		return $db->query($sql)->getResult();
	}
	




	function PowerHouseGym_Ventas_De_Contado_Mes_Actual($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				DAY(c.createdOn) as Dia,
				SUM(c.amount) as Total 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND 
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}

	function PowerHouseGym_Ingresos_Por_Membresias($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT
				DAY(c.createdOn ) AS Dia,
				SUM(c.amount) AS Total
			FROM 
				tb_transaction_master c 
			WHERE 
				c.isActive = 1 
				AND 
				c.transactionID = 19 /*abonos*/ 
				AND 
				c.statusID IN (67 /*aplicada*/ )  
				AND 
				c.transactionCausalID IN (22 /*credito*/ , 24 /*credito*/ ) 
				AND 
				c.createdOn BETWEEN '$dateFirst' AND '$dateLast'
			GROUP BY 
				1;
		");

		return $db->query($sql)->getResult();
	}

	function PowerHouseGym_Proyeccion_De_Membresias($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				MONTH(u.dateApply) AS Mes,
				SUM(u.remaining ) AS Total 
			FROM 
				tb_customer_credit_document  c
				INNER JOIN tb_customer_credit_amoritization u ON 
					c.customerCreditDocumentID = u.customerCreditDocumentID 
			WHERE 
				c.isActive = 1 
				AND 	
				c.statusID IN (77 /*registrado*/ ) 
				AND 
				u.dateApply BETWEEN '$dateFirst' AND '$dateLast' 
			GROUP BY 
			1;
		");

		return $db->query($sql)->getResult();
	}

	function PowerHouseGym_Conteo_De_Membresias($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			SELECT 
				MONTH(c.createdOn) as Mes,
				COUNT(c.transactionMasterID) as Total 
			FROM 
				tb_transaction_master c 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (22 /*credito*/,24 /*credito*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND 
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}
	
	
	function Balladares_PedidosEntregados_Semanales($companyID)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
			select 
				c.reference3 as Entidad,
				count(*) as Valor 
			from 
				tb_transaction_master c
				inner join tb_workflow_stage ws on 
					ws.workflowStageID = c.statusID 
			where 
				c.isActive = 1 and 
				c.transactionID = 19 and 
				ws.aplicable = 1  and 
				c.transactionOn BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND CURDATE() and 
				
				c.nextVisit is not null and  
				c.nextVisit > '2025-01-01'
	
			group by 
				c.reference3 
		");

		return $db->query($sql)->getResult();
	}
	
	function Balladares_PedidosPagados_Mes($companyID)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
				select 
					IF(
						d.balance <= 0 ,
						'PAGADO',
						'PENDIENTE'
					) AS Entidad,
					COUNT(*) as Valor 
				from 
					tb_transaction_master c
					inner join tb_workflow_stage ws on 
						ws.workflowStageID = c.statusID 
					inner join tb_customer_credit_document d on 
						d.documentNumber = c.transactionNumber 
				where 
					c.isActive = 1 and 
					c.transactionID = 19 and 
					ws.aplicable = 1  and 
					YEAR(c.transactionOn) = YEAR(CURDATE()) AND 
					MONTH(c.transactionOn) = MONTH(CURDATE()) 
				group by 
					1 
		");

		return $db->query($sql)->getResult();
	}
	
	function get_rowByUserToMobile($companyID,$userID)
	{
		$db  = db_connect();

		$sql = "";
		$sql = sprintf("
				select 
					/*si la factura fue creada desde la web el transactionMasterMobile = transactionMasterID*/
					CASE 
						WHEN tmi.reference1 IS NULL OR tmi.reference1 = '' THEN 
							tmi.transactionMasterID
						ELSE 
							tmi.reference1
					END AS tm_transactionMasterMobileID,
					tmi.reference2 as tm_transactionMasterMobileNumber,
					c.transactionID as tm_transactionID,
					c.transactionMasterID as tm_transactionMasterID,
					c.transactionNumber AS tm_transactionNumber,
					c.entityID AS tm_entityID,
					c.entityIDSecondary as tm_entityIDSecondary,
					c.transactionOn as tm_transactionOn,
					c.transactionOn2 as tm_transactionOn2,
					case 
						when c.nextVisit is null  then 
							cast('1900-01-01' as datetime)	
						 WHEN c.nextVisit <= '0001-01-01' THEN 
						  cast('1900-01-01' as datetime)	
						else 
							cast(c.nextVisit as datetime)	
					end as  tm_nextVisit,
					c.statusID as tm_statusID,
					ifnull(tmi.mesaID,0) as tm_mesaID,
					ifnull(mesa.name,'No seleccionada') as tm_mesaName,
					tmi.referenceClientIdentifier as tm_referenceClientIdentifier,
					tmi.referenceClientName as tm_referenceClientName,
					ifnull(c.reference2,0) as tm_plazo,
					c.reference1 as tm_reference1,	
					c.reference3 as tm_reference3,
					c.note AS tm_note,
					c.currencyID as tm_currencyID,
					c.exchangeRate as tm_exchangeRate,
					c.transactionCausalID as tm_transactionCausalID ,
					c.amount as tm_Amount,
					c.subAmount as tm_subAmount,
					c.tax1 as tm_tax1,
					c.discount as tm_discount,
					IFNULL(c.reference4,0) as tm_customerCreditLineID,
					c.periodPay as tm_periodPay,
					ifnull(ccc.interes ,0) as tm_fixedExpenses,
					
					tmd.transactionMasterDetailID as tmd_transactionMasterDetailID, 
					tmd.componentID as componentID,
					tmd.componentItemID as tmd_componentItemID,
					tmd.quantity as tmd_quantity,
					tmd.unitaryCost as tmd_unitaryCost,
					tmd.unitaryPrice as tmd_unitaryPrice,
					tmd.amount as tmd_SubAmount,
					tmd.amount as tmd_Amount,
					tmd.discount as tmd_Discount,
					tmd.tax1 as tmd_tax1,	
					i.itemNumber as tmd_itemNumber,
					i.`name` as tmd_itemName,
					i.barCode as tmd_barCode,
					'' as tmd_reference1,
					'' as tmd_reference2
				from 
					tb_transaction_master c 
					inner join tb_transaction_master_detail tmd on 
						tmd.transactionMasterID = c.transactionMasterID 
					inner join tb_transaction_master_info tmi on 
						tmi.transactionMasterID = c.transactionMasterID 
					inner join tb_item i on 
						i.itemID = tmd.componentItemID 
					left join tb_catalog_item mesa on 
						mesa.catalogItemID = tmi.mesaID 
					left join tb_customer_credit_document ccc on 
						ccc.documentNumber = c.transactionNumber 
					
				where 
					c.isActive = 1 and 
					c.companyID = $companyID and 
					c.createdBy = $userID and 
					c.transactionID in ( 19 /*factura*/) and 
					c.statusID in (66 /*facturas registradas*/) and 
					tmd.isActive = 1 and 
					c.createdOn >= DATE_SUB(NOW(), INTERVAL 2 DAY) 
					
		");

		return $db->query($sql)->getResult();
	}
	
	function Default_Ventas_De_Contado_Mensuales_ElektroClima($companyID,$dateFirst,$dateLast)
	{
		$db = db_connect();

		$sql = "";
		$sql = sprintf("
		  	SELECT 
				nat.firstName as Mes,
				SUM(c.amount) as Venta 
			FROM 
				tb_transaction_master c 
				inner join tb_user u on 
					c.createdBy = u.userID 
				inner join tb_naturales nat on 
					c.entityIDSecondary = nat.entityID 
			WHERE 
				c.transactionID = 19 /*factura*/ 
				AND 
				c.isActive = 1 
				AND 
				c.transactionCausalID in (21 /*Contado*/,23 /*Contado*/) 
				AND 
				c.statusID in (67 /*aplicada*/) 
				AND  
				c.createdOn between '$dateFirst' and '$dateLast'
			group by 
				1
		");

		return $db->query($sql)->getResult();
	}

	/**
	 * Arma el SELECT comun del detalle de cronograma (filas AGENDA y PRODUCTO, se distinguen por reference3).
	 * AGENDA: expirationDate = fecha/hora, reference1 = objetivo, itemNameDescriptionLog = tareas,
	 * descriptionReference = comentarios, reference5 = resultado, catalogStatusID = estado, reference6 = uid.
	 * PRODUCTO: componentItemID = itemID, quantity, itemNameLog = nombre, reference6 = uid de la AGENDA padre.
	 * @param int $companyID
	 * @param int $transactionID
	 * @return string SQL sin filtro de transactionMasterID ni ORDER BY
	 */
	function getSqlScheduleDetail($companyID,$transactionID)
	{
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.sprintf("	td.companyID, td.transactionID, td.transactionMasterID, td.transactionMasterDetailID, ");
		$sql = $sql.sprintf("	td.componentID, td.componentItemID, td.quantity, ");
		$sql = $sql.sprintf("	td.reference1, td.reference3, td.reference5, td.reference6, ");
		$sql = $sql.sprintf("	td.expirationDate, td.descriptionReference, td.catalogStatusID, ");
		$sql = $sql.sprintf("	td.itemNameLog, td.itemNameDescriptionLog, ");
		$sql = $sql.sprintf("	IFNULL(i.itemNumber,'') AS itemNumber, ");
		$sql = $sql.sprintf("	IFNULL(i.name,'') AS itemName, ");
		$sql = $sql.sprintf("	IFNULL(ciUnit.name,'') AS unitMeasureName, ");
		$sql = $sql.sprintf("	IFNULL(ciStatus.name,'') AS statusName ");
		$sql = $sql.sprintf("FROM tb_transaction_master_detail td ");
		//Las filas AGENDA no tienen producto: LEFT JOIN y solo cuando la fila es PRODUCTO
		$sql = $sql.sprintf("LEFT JOIN tb_item i ON i.companyID = td.companyID AND i.itemID = td.componentItemID AND td.reference3 = 'PRODUCTO' ");
		$sql = $sql.sprintf("LEFT JOIN tb_catalog_item ciUnit ON ciUnit.catalogItemID = i.unitMeasureID ");
		$sql = $sql.sprintf("LEFT JOIN tb_catalog_item ciStatus ON ciStatus.catalogItemID = td.catalogStatusID ");
		$sql = $sql.sprintf("WHERE td.companyID = %d ", $companyID);
		$sql = $sql.sprintf("AND td.transactionID = %d ", $transactionID);
		$sql = $sql.sprintf("AND td.isActive = 1 ");
		return $sql;
	}

	/**
	 * Devuelve todas las filas activas (AGENDA y PRODUCTO) de un cronograma.
	 * @param int $companyID
	 * @param int $transactionID       transaccion CRONOGRAMA
	 * @param int $transactionMasterID
	 * @return array ver getSqlScheduleDetail
	 */
	function get_rowScheduleByTransaction($companyID,$transactionID,$transactionMasterID)
	{
		$db  = db_connect();
		$sql = $this->getSqlScheduleDetail($companyID,$transactionID);
		$sql = $sql.sprintf("AND td.transactionMasterID = %d ", $transactionMasterID);
		$sql = $sql.sprintf("ORDER BY td.expirationDate, td.transactionMasterDetailID");
		return $db->query($sql)->getResult();
	}

	/**
	 * Devuelve las filas activas (AGENDA y PRODUCTO) de varios cronogramas (Expediente).
	 * @param int   $companyID
	 * @param int   $transactionID             transaccion CRONOGRAMA
	 * @param array $listTransactionMasterID   ids de cabecera; si queda vacia devuelve []
	 * @return array ver getSqlScheduleDetail
	 */
	function get_rowScheduleByTransactionList($companyID,$transactionID,$listTransactionMasterID)
	{
		$listID = array();
		if(is_array($listTransactionMasterID))
		{
			foreach($listTransactionMasterID as $id)
			{
				$id = intval($id);
				if($id > 0)
				$listID[$id] = $id;
			}
		}
		if(count($listID) == 0)
		return array();

		$db  = db_connect();
		$sql = $this->getSqlScheduleDetail($companyID,$transactionID);
		$sql = $sql."AND td.transactionMasterID IN (".implode(",",$listID).") ";
		$sql = $sql.sprintf("ORDER BY td.expirationDate, td.transactionMasterDetailID");
		return $db->query($sql)->getResult();
	}



   /**
    * Lineas de factura con comision de un colaborador en un rango de fechas.
    * @param int    $companyID
    * @param int    $entityID      Colaborador (vendedor)
    * @param string $startOn       Y-m-d
    * @param string $endOn         Y-m-d
    * @param int    $transactionID Transaccion de facturacion
    * @param int    $statusID      Estado de la factura que genera comision (INVOICE_BILLING_CANCEL)
    * @param bool   $byDetail      true: vendedor de la linea y, si no tiene, el de la factura (INVOICE_REPORT_COMMISSION_BY_DETAIL)
    * @return array
    */
   function get_rowCommissionByEmployee($companyID,$entityID,$startOn,$endOn,$transactionID,$statusID,$byDetail){
		$db		= db_connect();
		$seller	= "tm.entityIDSecondary";
		if($byDetail)
		{
			$seller	= "
				coalesce(
					nullif(
						cast(
							(
								select r.sales
								from tb_transaction_master_detail_references r
								where r.transactionMasterDetailID = td.transactionMasterDetailID
								and r.isActive = 1
								order by r.transactionMasterDetailRefereceID desc
								limit 1
							) as unsigned
						),
						0
					),
					tm.entityIDSecondary
				)
			";
		}

		$sql	= "
			select
				tm.transactionMasterID,
				tm.transactionNumber,
				tm.transactionOn,
				tm.currencyID,
				cur.simbol as currencySimbol,
				nat.firstName as customerName,
				td.itemNameLog,
				td.quantity,
				td.unitaryAmount,
				td.amount,
				td.amountCommision
			from
				tb_transaction_master tm
				inner join tb_transaction_master_detail td on
					td.transactionMasterID = tm.transactionMasterID
				inner join tb_currency cur on
					cur.currencyID = tm.currencyID
				left join tb_naturales nat on
					nat.entityID = tm.entityID
			where
				tm.companyID = ? and
				tm.transactionID = ? and
				tm.statusID = ? and
				tm.isActive = 1 and
				td.isActive = 1 and
				td.amountCommision <> 0 and
				tm.transactionOn between ? and ? and
				".$seller." = ?
			order by
				tm.transactionOn,
				tm.transactionMasterID,
				td.transactionMasterDetailID
		";
		return $db->query($sql,array((int)$companyID,(int)$transactionID,(int)$statusID,$startOn." 00:00:00",$endOn." 23:59:59",(int)$entityID))->getResult();
   }

   /**
    * Adelantos aplicados del colaborador que todavia tienen saldo, del mas viejo al mas nuevo.
    * Saldo = unitaryAmount; en los adelantos antiguos (reference2 vacio) el saldo es el monto completo.
    * @param int    $companyID
    * @param int    $transactionID Transaccion de adelantos
    * @param int    $componentID   Componente tb_employee
    * @param int    $entityID      Colaborador
    * @param string $endOn         Y-m-d, fecha maxima del adelanto
    * @param bool   $forUpdate     true: bloquea las filas hasta el fin de la transaccion
    * @return array
    */
   function get_rowAdvancePendingByEmployee($companyID,$transactionID,$componentID,$entityID,$endOn,$forUpdate = false){
		$db		= db_connect();
		$sql	= "
			select
				tm.transactionMasterID,
				tm.transactionID,
				tm.transactionNumber,
				ifnull(tm.transactionOn2,tm.transactionOn) as dateOn,
				tm.note,
				tm.currencyID,
				cur.simbol as currencySimbol,
				td.transactionMasterDetailID,
				td.amount,
				if(ifnull(td.reference2,'') = '',td.amount,td.unitaryAmount) as balance
			from
				tb_transaction_master tm
				inner join tb_transaction_master_detail td on
					td.transactionMasterID = tm.transactionMasterID
				inner join tb_workflow_stage ws on
					ws.workflowStageID = tm.statusID
				inner join tb_currency cur on
					cur.currencyID = tm.currencyID
			where
				tm.companyID = ? and
				tm.transactionID = ? and
				tm.isActive = 1 and
				ws.aplicable = 1 and
				td.isActive = 1 and
				td.componentID = ? and
				td.componentItemID = ? and
				if(ifnull(td.reference2,'') = '',td.amount,td.unitaryAmount) > 0 and
				ifnull(tm.transactionOn2,tm.transactionOn) <= ?
			order by
				ifnull(tm.transactionOn2,tm.transactionOn),
				tm.transactionMasterID,
				td.transactionMasterDetailID
		".($forUpdate ? " for update" : "");
		return $db->query($sql,array((int)$companyID,(int)$transactionID,(int)$componentID,(int)$entityID,$endOn." 23:59:59"))->getResult();
   }
}
?>