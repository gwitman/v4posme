<?php 
//posme:2024-08-30
namespace App\Models;
use CodeIgniter\Model;

class Transaction_Master_References_Model extends Model  {

    function __construct(){	
        parent::__construct();
     }

     function delete_app_posme($transactionMasterReferenceID){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_references");
		$data["isActive"] = 0;
	
		$builder->where("transactionMasterReferenceID",$transactionMasterReferenceID);
		
		return $builder->update($data);
   }
   
   function insert_app_posme($data){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_references");
		
		$result = $builder->insert($data);
		return $db->insertID();		
		
   }
   
   function update_app_posme($transactionMasterReferenceID,$data){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_references");
        $builder->where("transactionMasterReferenceID",$transactionMasterReferenceID);
		return $builder->update($data);
   }
   
   function update_app_posme_by_transactionMasterID($transactionMasterID,$data){
		$db 		= db_connect();
		$builder	= $db->table("tb_transaction_master_references");
        $builder->where("transactionMasterID",$transactionMasterID);
		$result 	=  $builder->update($data);		
		return  $result;
   }
   
   function get_rowByPK($transactionMasterReferenceID){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_references ttmr");
		$builder 	= $builder->select('ttmr.transactionMasterReferenceID,
										ttmr.transactionMasterID,
										ttmr.transactionReferenceNumber,
										ttmr.createdOn,
										ttmr.isActive,
										ttmr.reference1,
										ttmr.reference2,
										ttmr.reference3,
										ttmr.refernece4,
										ttmr.refernece5,
										ttmr.reference6,
										ttmr.reference7,  
										ttmr.reference8,
										ttmr.referecne9,
										ttmr.reference10,
										ttmr.reference11,
										ttmr.reference12,
										ttmr.reference13,
										ttmr.reference14,
										ttmr.reference15,
										ttmr.reference16,
										ttmr.reference17,
										ttmr.reference18,
										ttmr.reference19,
										ttmr.reference20,
										ttmr.reference21,
										ttmr.reference22'
		);
		//Ejecutar Consulta
        $builder = $builder->where("transactionMasterReferenceID",$transactionMasterReferenceID);
		return $builder->get()->getRowObject();
   }
   function get_rowByTransactionMaster($transactionMasterID){
		$db 	= db_connect();
		$builder	= $db->table("tb_transaction_master_references ttmr");
		$builder 	= $builder->select('ttmr.transactionMasterReferenceID,
										ttmr.transactionMasterID,
										ttmr.transactionReferenceNumber,
										ttmr.createdOn,
										ttmr.isActive,
										ttmr.reference1,
										ttmr.reference2,
										ttmr.reference3,
										ttmr.refernece4,
										ttmr.refernece5,
										ttmr.reference6,
										ttmr.reference7,  
										ttmr.reference8,
										ttmr.referecne9,
										ttmr.reference10,
										ttmr.reference11,
										ttmr.reference12,
										ttmr.reference13,
										ttmr.reference14,
										ttmr.reference15,
										ttmr.reference16,
										ttmr.reference17,
										ttmr.reference18,
										ttmr.reference19,
										ttmr.reference20,
										ttmr.reference21,
										ttmr.reference22'
		);
		//Ejecutar Consulta
        $builder = $builder->where("transactionMasterID",$transactionMasterID);
		return $builder->get()->getRowObject();
   }

	/**
	 * Busca la factura de membresia GYM ya generada para un periodo (evita facturar dos veces el mismo periodo).
	 * Contrato: refernece5 = transactionMasterID de la membresia, reference7 = inicio del periodo (Y-m-d).
	 * La referencia se une a la factura por transactionMasterID; la factura debe estar activa y en estado aplicable
	 * (una factura anulada no cuenta y el periodo puede volver a facturarse).
	 * @param int    $companyID
	 * @param int    $membershipTransactionMasterID transactionMasterID de la membresia
	 * @param string $periodStart                   inicio del periodo Y-m-d
	 * @return object|null referencia + datos basicos de la factura
	 */
	function get_rowInvoiceActiveByMembershipPeriod($companyID,$membershipTransactionMasterID,$periodStart)
	{
		$db          = db_connect();
		$periodStart = $db->escapeString(date("Y-m-d",strtotime($periodStart)));
		$sql         = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.sprintf("	ttmr.transactionMasterReferenceID, ttmr.transactionMasterID, ");
		$sql = $sql.sprintf("	ttmr.refernece5, ttmr.reference6, ttmr.reference7, ttmr.reference8, ");
		$sql = $sql.sprintf("	tm.companyID, tm.transactionID, tm.transactionNumber, tm.entityID, ");
		$sql = $sql.sprintf("	tm.amount, tm.statusID, tm.transactionOn, ");
		$sql = $sql.sprintf("	ws.name AS statusName ");
		$sql = $sql.sprintf("FROM tb_transaction_master_references ttmr ");
		$sql = $sql.sprintf("INNER JOIN tb_transaction_master tm ON tm.transactionMasterID = ttmr.transactionMasterID ");
		$sql = $sql.sprintf("INNER JOIN tb_workflow_stage ws ON ws.workflowStageID = tm.statusID ");
		$sql = $sql.sprintf("WHERE tm.companyID = %d ", $companyID);
		$sql = $sql.sprintf("AND ttmr.refernece5 = '%d' ", $membershipTransactionMasterID);
		$sql = $sql.sprintf("AND ttmr.reference7 = '%s' ", $periodStart);
		$sql = $sql.sprintf("AND ttmr.isActive = 1 ");
		$sql = $sql.sprintf("AND tm.isActive = 1 ");
		$sql = $sql.sprintf("AND ws.aplicable = 1 ");
		$sql = $sql.sprintf("ORDER BY ttmr.transactionMasterReferenceID DESC ");
		$sql = $sql.sprintf("LIMIT 1");
		return $db->query($sql)->getRow();
	}
}