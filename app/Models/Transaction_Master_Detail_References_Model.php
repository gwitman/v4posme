<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;

class Transaction_Master_Detail_References_Model extends Model  {
   function __construct(){		
      parent::__construct();
   }
   
   function delete_app_posme($transactionMasterDetailRefereceID){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail_references");		
  		$data["isActive"] = 0;		
		
		$builder->where("transactionMasterDetailRefereceID",$transactionMasterDetailRefereceID);	
		return $builder->update($data);
		
   } 
   /**
	* Condicion SQL que excluye las filas de vencimientos consumidos (componente tb_transaction_master_expireddate).
	* Esas filas las maneja pr_inventory_expired_apply_output (una por fecha consumida en cada linea) y no se
	* deben mostrar, copiar ni modificar desde la factura.
	* @param string $alias Alias de la tabla con punto (p.ej. "tdr.") o "" sin alias
	* @return string
	*/
   private function getConditionNotExpired($alias = ""){
		return " IFNULL(".$alias."componentID,0) <> IFNULL((select cx.componentID from tb_component cx where cx.name = 'tb_transaction_master_expireddate' limit 1),-1) ";
   }

   /**
	* Desactiva las referencias de las lineas de UNA factura que ya no estan en la lista.
	* Antes no filtraba por factura y desactivaba las referencias de todas las demas facturas.
	* @param array $listTMD_ID           IDs de detalle (transactionMasterDetailID) que se conservan
	* @param int   $transactionMasterID  Factura a la que pertenecen las lineas
	* @return bool
	*/
   function deleteWhereIDNotIn($listTMD_ID,$transactionMasterID){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail_references");
		$data["isActive"] = 0;

		$builder->where("transactionMasterDetailID IN (select tdx.transactionMasterDetailID from tb_transaction_master_detail tdx where tdx.transactionMasterID = ".intval($transactionMasterID).")", null, false);
		$builder->where($this->getConditionNotExpired(), null, false);
		if(!empty($listTMD_ID))
		$builder->whereNotIn("transactionMasterDetailID",$listTMD_ID);
		return $builder->update($data);

   }
   function insert_app_posme($data){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail_references");
		
		$result 	= $builder->insert($data);
		return $db->insertID();		
		
   }
   function update_app_posme($transactionMasterDetailRefereceID,$data){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_detail_references");
		
			
		$builder->where("transactionMasterDetailRefereceID",$transactionMasterDetailRefereceID);	
		return $builder->update($data);
		
   }

    function update_byTransactionMasterDetailID_app_posme($transactionMasterDetailID,$data){
        $db 	= db_connect();
        $builder	= $db->table("tb_transaction_master_detail_references");


        $builder->where("transactionMasterDetailID",$transactionMasterDetailID);
        $builder->where($this->getConditionNotExpired(), null, false);
        return $builder->update($data);

    }

   function get_rowByPK($transactionMasterDetailRefereceID)
   {
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail_references");    
   
		
	
			$sql = "";
			$sql = sprintf("	select 
									td.transactionMasterDetailRefereceID,
									td.transactionMasterDetailID,
									td.componentID,
									td.componentItemID,
									td.isActive,
									td.quantity ,
									td.createdOn,
									tdr.sales,
									tdr.reference1,
									tdr.reference2,
									tdr.precio1,
									tdr.precio2,
									tdr.precio3
				");
			$sql = $sql.sprintf("from tb_transaction_master_detail_references td");			
			$sql = $sql.sprintf("where ");
			$sql = $sql.sprintf(" 	td.transactionMasterDetailRefereceID = $transactionMasterDetailRefereceID ");		
			$sql = $sql.sprintf(" 	and td.isActive= 1");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   function get_rowByTransactionMasterIDAndComponentID($transactionMasterID,$componentID)
   {
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail_references");    
   
		
		if($componentID == 33 /*33 component:tb_item*/)
		{
			$sql = "";
			$sql = sprintf("	select 
									tdr.transactionMasterDetailRefereceID,
									tdr.transactionMasterDetailID,
									tdr.componentID,
									tdr.componentItemID,
									tdr.isActive,
									tdr.quantity ,
									tdr.createdOn,
									i.name as itemName,
									td.unitaryPrice,
									td.unitaryPrice as amount,
									td.tax1,
									tdr.sales,
									tdr.reference1,
									tdr.reference2,
									tdr.precio1,
									tdr.precio2,
									tdr.precio3
				");
			$sql = $sql.sprintf("from tb_transaction_master_detail_references tdr ");			
			$sql = $sql.sprintf("inner join tb_transaction_master_detail td on td.transactionMasterDetailID = tdr.transactionMasterDetailID ");			
			$sql = $sql.sprintf("inner join tb_transaction_master tm on tm.transactionMasterID = td.transactionMasterID ");			
			$sql = $sql.sprintf("inner join tb_item i on tdr.componentItemID = i.itemID ");			
			$sql = $sql.sprintf("where ");
			$sql = $sql.sprintf(" 	tm.transactionMasterID = $transactionMasterID ");		
			$sql = $sql.sprintf(" 	and tdr.componentID = $componentID ");		
			$sql = $sql.sprintf(" 	and tdr.isActive= 1");	
		}
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function get_rowByTransactionMasterID($transactionMasterID)
   {
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_detail_references");    
   
		
	
		$sql = "";
		$sql = sprintf("	select 
								tdr.transactionMasterDetailRefereceID,
								tdr.transactionMasterDetailID,
								tdr.componentID,
								tdr.componentItemID,
								tdr.isActive,
								tdr.quantity ,
								tdr.createdOn,
								tdr.sales,
								tdr.reference1,
								tdr.reference2,
								tdr.precio1,
                                tdr.precio2,
                                tdr.precio3
			");
		$sql = $sql.sprintf("from tb_transaction_master_detail_references tdr ");			
		$sql = $sql.sprintf("inner join tb_transaction_master_detail td on td.transactionMasterDetailID = tdr.transactionMasterDetailID ");			
		$sql = $sql.sprintf("where ");
		$sql = $sql.sprintf(" 	td.transactionMasterID = $transactionMasterID ");
		$sql = $sql.sprintf(" 	and tdr.isActive= 1 ");
		$sql = $sql.sprintf(" 	and td.isActive= 1 ");
		$sql = $sql." 	and ".$this->getConditionNotExpired("tdr.");
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

    function get_rowByTransactionMasterDetailID($transactionMasterDetailID)
    {
        $db 		= db_connect();
        $builder	= $db->table("tb_transaction_master_detail_references");



        $sql = "";
        $sql = sprintf("	select 
								tdr.transactionMasterDetailRefereceID,
								tdr.transactionMasterDetailID,
								tdr.componentID,
								tdr.componentItemID,
								tdr.isActive,
								tdr.quantity ,
								tdr.createdOn,
								tdr.sales,
								tdr.reference1,
								tdr.reference2,
								tdr.precio1,
								tdr.precio2,
								tdr.precio3
			");
        $sql = $sql.sprintf("from tb_transaction_master_detail_references tdr ");
        $sql = $sql.sprintf("inner join tb_transaction_master_detail td on td.transactionMasterDetailID = tdr.transactionMasterDetailID ");
        $sql = $sql.sprintf("where ");
        $sql = $sql.sprintf(" 	td.transactionMasterDetailID = $transactionMasterDetailID ");
        $sql = $sql.sprintf(" 	and tdr.isActive= 1 ");
        $sql = $sql.sprintf(" 	and td.isActive= 1 ");
        $sql = $sql." 	and ".$this->getConditionNotExpired("tdr.");

        //Ejecutar Consulta
        return $db->query($sql)->getResult();
    }
   
   
}
?>