<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;

class Customer_Credit_Amortization_Model extends Model  {
   function __construct(){		
      parent::__construct();
   }
   function update_app_posme($creditAmortizationID,$data){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer_credit_amoritization");
		
		$builder->where("creditAmortizationID",$creditAmortizationID);	
		return $builder->update($data);
		
   }
   function delete_app_posme($creditAmortizationID){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer_credit_amoritization");		
  		$data["isActive"] = 0;
		
		$builder->where("creditAmortizationID",$creditAmortizationID);	
		return $builder->update($data);
		
   } 
   function insert_app_posme($data){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer_credit_amoritization");
		$result = $builder->insert($data);
		return $db->insertID();		
		
   }   
   function get_rowByPK($creditAmortizationID){
		$db 	= db_connect();
		
	    $sql = "";
		$sql = sprintf("select creditAmortizationID, customerCreditDocumentID, balanceStart,dateApply, interest, capital, `share`, balanceEnd, remaining, dayDelay, note, statusID, isActive,shareCapital,sequence");
		$sql = $sql.sprintf(" from tb_customer_credit_amoritization i");		
		$sql = $sql.sprintf(" where i.creditAmortizationID = $creditAmortizationID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   function get_rowByDocument($customerCreditDocumentID){
		$db 	= db_connect();
		    
		$sql = "";
		$sql = sprintf("select creditAmortizationID, customerCreditDocumentID,balanceStart, dateApply, interest, capital, `share`, balanceEnd, remaining, dayDelay, note, statusID, isActive,shareCapital,sequence ");
		$sql = $sql.sprintf(" from tb_customer_credit_amoritization i");		
		$sql = $sql.sprintf(" where i.customerCreditDocumentID = $customerCreditDocumentID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		$sql = $sql.sprintf(" order by i.creditAmortizationID asc"); 
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowByDocumentAndVinculable($customerCreditDocumentID){
		$db 	= db_connect();
		    
		
		$sql = "";
		$sql = sprintf("select i.creditAmortizationID, i.customerCreditDocumentID,i.balanceStart, i.dateApply, i.interest, i.capital, i.`share`, i.balanceEnd, i.remaining, i.dayDelay, i.note, i.statusID, i.isActive,i.shareCapital,i.sequence");
		$sql = $sql.sprintf(" from tb_customer_credit_amoritization i");		
		$sql = $sql.sprintf(" inner join  tb_workflow_stage ws on i.statusID = ws.workflowStageID");		
		$sql = $sql.sprintf(" where i.customerCreditDocumentID = $customerCreditDocumentID");
		$sql = $sql.sprintf(" and i.isActive= 1");
		$sql = $sql.sprintf(" and ws.vinculable= 1");
		$sql = $sql.sprintf(" order by i.dateApply asc"); 

		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowByDocumentAndNonVinculable($customerCreditDocumentID){
		$db 		= db_connect();
		    
		
		$sql = "";
		$sql = sprintf("select i.creditAmortizationID, i.customerCreditDocumentID,i.balanceStart, i.dateApply, i.interest, i.capital, i.`share`, i.balanceEnd, i.remaining, i.dayDelay, i.note, i.statusID, i.isActive,i.shareCapital,i.sequence ");
		$sql = $sql.sprintf(" from tb_customer_credit_amoritization i");		
		$sql = $sql.sprintf(" inner join  tb_workflow_stage ws on i.statusID = ws.workflowStageID");		
		$sql = $sql.sprintf(" where i.customerCreditDocumentID = $customerCreditDocumentID");
		$sql = $sql.sprintf(" and i.isActive= 1");
		$sql = $sql.sprintf(" and ws.vinculable = 1");
		$sql = $sql.sprintf(" order by i.creditAmortizationID asc");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   //Ultima cuota activa del documento (pendiente o no); con plazo decimal es la cuota prorrateada
   function get_rowLastByDocument($customerCreditDocumentID){
		$db 	= db_connect();

		$sql = "";
		$sql = sprintf("select i.creditAmortizationID, i.customerCreditDocumentID,i.balanceStart, i.dateApply, i.interest, i.capital, i.`share`, i.balanceEnd, i.remaining, i.dayDelay, i.note, i.statusID, i.isActive,i.shareCapital,i.sequence");
		$sql = $sql.sprintf(" from tb_customer_credit_amoritization i");
		$sql = $sql.sprintf(" where i.customerCreditDocumentID = %d",$customerCreditDocumentID);
		$sql = $sql.sprintf(" and i.isActive= 1");
		$sql = $sql.sprintf(" order by i.dateApply desc, i.creditAmortizationID desc");
		$sql = $sql.sprintf(" limit 1");

		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   function get_rowByCustomerID($customerID)
   {
	   
	   $db 		= db_connect();

		$sql = "";
		$sql = sprintf("select ");
		    $sql = $sql.sprintf(" cd.customerCreditDocumentID,");		
			$sql = $sql.sprintf(" cd.documentNumber,");		
			$sql = $sql.sprintf(" i.dateApply,");		
			$sql = $sql.sprintf(" i.remaining,");
			$sql = $sql.sprintf(" unix_timestamp(i.dateApply)   as Orden,");
			$sql = $sql.sprintf(" DATEDIFF(cast(now() as date),  i.dateApply) as Mora, ");
			$sql = $sql.sprintf(" ws.name as stageCuota, ");
			$sql = $sql.sprintf(" wsd.name as stageDocumento ");
		$sql = $sql.sprintf(" from ");		
			$sql = $sql.sprintf(" tb_customer_credit_amoritization i");		
			$sql = $sql.sprintf(" inner join tb_workflow_stage ws on ");		
			$sql = $sql.sprintf(" i.statusID = ws.workflowStageID ");		
			$sql = $sql.sprintf(" inner join tb_customer_credit_document cd on ");		
			$sql = $sql.sprintf(" cd.customerCreditDocumentID = i.customerCreditDocumentID ");		
			$sql = $sql.sprintf(" inner join tb_workflow_stage wsd on ");		
			$sql = $sql.sprintf(" cd.statusID = wsd.workflowStageID ");		
		$sql = $sql.sprintf(" where ");		
			$sql = $sql.sprintf(" i.isActive = 1 and ");		
			$sql = $sql.sprintf(" ws.vinculable = 1 and ");		
			$sql = $sql.sprintf(" cd.entityID = $customerID and ");		
			$sql = $sql.sprintf(" cd.statusID not in ( 82 /*cancelado*/, 83 /*anulado*/)");		
			
			
		//echo $sql;
	
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowShareLate($companyID){
		$db 	= db_connect();
		
		
	    $sql = "";
		$sql = sprintf("select c.customerNumber,n.firstName,n.lastName,c.birthDate,ccd.documentNumber,ccd.currencyID,ccd.reportSinRiesgo,cca.dateApply,cca.remaining,cca.shareCapital,cca.sequence ");
		$sql = $sql.sprintf(" from tb_customer c");
		$sql = $sql.sprintf(" inner join  tb_naturales n on n.entityID = c.entityID");		
		$sql = $sql.sprintf(" inner join  tb_customer_credit_document ccd on c.entityID = ccd.entityID");		
		$sql = $sql.sprintf(" inner join  tb_customer_credit_amoritization cca on ccd.customerCreditDocumentID = cca.customerCreditDocumentID");		
		$sql = $sql.sprintf(" inner join  tb_workflow_stage cca_status on cca_status.workflowStageID = cca.statusID");
		$sql = $sql.sprintf(" inner join  tb_workflow_stage ccd_status on ccd_status.workflowStageID = ccd.statusID");
		$sql = $sql.sprintf(" where c.companyID = $companyID");
		$sql = $sql.sprintf(" and ccd_status.vinculable= 1");
		$sql = $sql.sprintf(" and c.isActive= 1");
		$sql = $sql.sprintf(" and cca.remaining > 0");
		$sql = $sql.sprintf(" and cca.dateApply < CURDATE()");
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function get_rowShareLateByCompanyToMobile($companyID,$userID){
		$db 	= db_connect();
		
		
	    $sql = "";
		$sql = sprintf("
				select 
						c.customerNumber,
						n.firstName,
						n.lastName,
						IF(YEAR(c.birthDate) > 0 AND MONTH(c.birthDate) > 0 AND DAY(c.birthDate) > 0, c.birthDate, '1900-01-01') as birthDate,
						ccd.documentNumber,
						ccd.currencyID,
						ccd.reportSinRiesgo,
						cca.creditAmortizationID,
						cca.dateApply,
						cca.remaining as balance,
						cca.remaining,
						cca.sequence 
				from 
					tb_customer c
					inner join  tb_naturales n on n.entityID = c.entityID
					inner join  tb_customer_credit_document ccd on c.entityID = ccd.entityID
					inner join  tb_transaction_master tm on tm.transactionNumber = ccd.documentNumber 
					inner join  tb_customer_credit_amoritization cca on ccd.customerCreditDocumentID = cca.customerCreditDocumentID
					inner join  tb_workflow_stage cca_status on cca_status.workflowStageID = cca.statusID
					inner join  tb_workflow_stage ccd_status on ccd_status.workflowStageID = ccd.statusID 					
					inner join  (
						select 
							distinct 
							usrx.userID,
							usrx.employeeID,
							ccx.entityID,
							ccx.customerID 
						from 
							tb_user usrx 
							inner join tb_relationship rrx on 
								usrx.employeeID = rrx.employeeID 
							inner join tb_customer ccx on 
								rrx.customerID = ccx.entityID 
						where 
							rrx.isActive = 1 
					) as usr  on 
						usr.customerID = c.customerID 
					
				where
					tm.isActive = 1 
					and ccd_status.vinculable= 1
					and c.isActive= 1
					and cca.remaining > 0 
					and cca.statusID = 78 /*registrada*/
					and usr.userID = $userID 
					and c.companyID = $companyID
			");
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function get_rowShareLateByCompanyToMobileTuFuturo($companyID,$userID){
		$db 	= db_connect();
		
		
	    $sql = "";
		$sql = sprintf("
				select 
						c.customerNumber,
						n.firstName,
						n.lastName,
						IF(YEAR(c.birthDate) > 0 AND MONTH(c.birthDate) > 0 AND DAY(c.birthDate) > 0, c.birthDate, '1900-01-01') as birthDate,
						ccd.documentNumber,
						ccd.currencyID,
						ccd.reportSinRiesgo,
						cca.creditAmortizationID,
						cca.dateApply,
						cca.remaining as balance,
						cca.remaining,
						cca.sequence 
				from 
					tb_customer c
					inner join  tb_naturales n on n.entityID = c.entityID
					inner join  tb_customer_credit_document ccd on c.entityID = ccd.entityID
					inner join  tb_transaction_master tm on tm.transactionNumber = ccd.documentNumber 
					inner join  tb_customer_credit_amoritization cca on ccd.customerCreditDocumentID = cca.customerCreditDocumentID
					inner join  tb_workflow_stage cca_status on cca_status.workflowStageID = cca.statusID
					inner join  tb_workflow_stage ccd_status on ccd_status.workflowStageID = ccd.statusID 					
					inner join  (
						select 
							distinct 
							usrx.userID,
							usrx.employeeID,
							ccx.entityID,
							ccx.customerID 
						from 
							tb_user usrx 
							inner join tb_relationship rrx on 
								usrx.employeeID = rrx.employeeID 
							inner join tb_customer ccx on 
								rrx.customerID = ccx.entityID 
						where 
							rrx.isActive = 1 
					) as usr  on 
						usr.customerID = c.customerID 
					
				where
					tm.isActive = 1 
					and ccd_status.vinculable= 1
					and c.isActive= 1
					and cca.remaining > 0 
					and usr.userID = $userID 
					and c.companyID = $companyID
			");
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowShareLateByCompanyToMobilePosMe($companyID,$userID){
		$db 	= db_connect();
		
		
	    $sql = "";
		$sql = sprintf("
				select 
						c.customerNumber,
						n.firstName,
						n.lastName,
						IF(YEAR(c.birthDate) > 0 AND MONTH(c.birthDate) > 0 AND DAY(c.birthDate) > 0, c.birthDate, '1900-01-01') as birthDate,
						ccd.documentNumber,
						ccd.currencyID,
						ccd.reportSinRiesgo,
						cca.creditAmortizationID,
						cca.dateApply,
						cca.remaining as balance,
						cca.remaining,
						cca.sequence 
				from 
					tb_customer c
					inner join  tb_naturales n on n.entityID = c.entityID
					inner join  tb_customer_credit_document ccd on c.entityID = ccd.entityID
					inner join  tb_transaction_master tm on tm.transactionNumber = ccd.documentNumber 
					inner join  tb_customer_credit_amoritization cca on ccd.customerCreditDocumentID = cca.customerCreditDocumentID
					inner join  tb_workflow_stage cca_status on cca_status.workflowStageID = cca.statusID
					inner join  tb_workflow_stage ccd_status on ccd_status.workflowStageID = ccd.statusID 					
				where
					tm.isActive = 1 
					and ccd_status.vinculable= 1
					and c.isActive= 1
					and cca.remaining > 0 
					and c.companyID = $companyID
			");
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   
   function get_rowBySummaryInformationCredit($documentNumber)
   {
	   $db 		= db_connect();

		$sql = "
		select 
			(
					select 
						max(u.dateApply) 
					from 
						tb_customer_credit_amoritization u 
					where 
						u.customerCreditDocumentID = c.customerCreditDocumentID 
			) as fechaVencimiento ,
			(
				select 
					count(u.dateApply) 
				from 
					tb_customer_credit_amoritization u 
				where 
					u.customerCreditDocumentID = c.customerCreditDocumentID and u.remaining > 0 and u.isActive = 1 
			) as numeroCuotasPendiente ,
			(
				select 
					sum(u.remaining) 
				from 
					tb_customer_credit_amoritization u 
				where 
					u.customerCreditDocumentID = c.customerCreditDocumentID and 
					u.remaining > 0  and u.isActive = 1 and 
					u.dateApply < CURRENT_DATE() 
			) as montoEnMora  
		from 
			tb_customer_credit_document c 
		where 
			c.documentNumber = '".$documentNumber."' and 
			c.isActive = 1
		";
				
	
	
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
		
   }
   function get_rowByCreditDocumentAndBalanceMinim($customerCreditDocumentID)
   {
	   
	    $db 		= db_connect();

		$sql = "";
		$sql = sprintf("select ");
			$sql = $sql.sprintf(" i.creditAmortizationID,");		
			$sql = $sql.sprintf(" cd.documentNumber,");		
			$sql = $sql.sprintf(" i.dateApply,");		
			$sql = $sql.sprintf(" i.remaining,");
			$sql = $sql.sprintf(" CAST(i.dateApply AS UNSIGNED)   as Orden,");
			$sql = $sql.sprintf(" DATEDIFF(cast(now() as date),  i.dateApply) as Mora, ");
			$sql = $sql.sprintf(" ws.name as stageCuota, ");
			$sql = $sql.sprintf(" wsd.name as stageDocumento ");
		$sql = $sql.sprintf(" from ");		
			$sql = $sql.sprintf(" tb_customer_credit_amoritization i");		
			$sql = $sql.sprintf(" inner join tb_workflow_stage ws on ");		
			$sql = $sql.sprintf(" i.statusID = ws.workflowStageID ");		
			$sql = $sql.sprintf(" inner join tb_customer_credit_document cd on ");		
			$sql = $sql.sprintf(" cd.customerCreditDocumentID = i.customerCreditDocumentID ");		
			$sql = $sql.sprintf(" inner join tb_workflow_stage wsd on ");		
			$sql = $sql.sprintf(" cd.statusID = wsd.workflowStageID ");		
		$sql = $sql.sprintf(" where ");		
			$sql = $sql.sprintf(" i.isActive = 1 and ");		
			$sql = $sql.sprintf(" ws.vinculable = 1 and ");		
			$sql = $sql.sprintf(" i.remaining between 0 and 0.2 and  ");		
			$sql = $sql.sprintf(" cd.customerCreditDocumentID = $customerCreditDocumentID ");		
	
	
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

   /**
    * Cuotas pendientes agrupadas por cliente y moneda para el CRON de cobranza por WhatsApp.
    * Solo cuotas y documentos en estado vinculable, con saldo (remaining > 0), activos y de
    * clientes que aceptan cobro por WhatsApp (tb_customer.allowWhatsappCollection = 1).
    * El rango de fechas lo arma el llamador segun el modo:
    *  - atrasada : dateFrom = hoy - maxDaysLate, dateTo = hoy - minDaysLate
    *  - porvencer: dateFrom = hoy + 1 (o hoy si daysBeforeDue = 0), dateTo = hoy + daysBeforeDue
    * @param int    $companyID   Compania.
    * @param string $hoy         Fecha de referencia Y-m-d (para diasAtraso y soloMorosos).
    * @param string $dateFrom    Fecha inicial Y-m-d de vencimiento de la cuota (inclusive).
    * @param string $dateTo      Fecha final Y-m-d de vencimiento de la cuota (inclusive).
    * @param bool   $soloMorosos true: solo clientes que ademas tienen alguna cuota vinculable vencida (dateApply < hoy).
    * @return array Objetos: entityID, customerNumber, phoneNumber, firstName, lastName, currencyID, simbol,
    *               cuotas, total, fechaMasAntigua, diasAtraso, documentos. Arreglo vacio si alguna fecha es invalida.
    */
   function get_rowShareForWhatsappCron($companyID, $hoy, $dateFrom, $dateTo, $soloMorosos)
   {
		//Validar fechas antes de concatenarlas en el SQL
		$patternDate = '/^\d{4}-\d{2}-\d{2}$/';
		if (
			!preg_match($patternDate, (string)$hoy) ||
			!preg_match($patternDate, (string)$dateFrom) ||
			!preg_match($patternDate, (string)$dateTo)
		)
		{
			return [];
		}

		$db  = db_connect();
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.sprintf("	c.entityID, ");
		$sql = $sql.sprintf("	c.customerNumber, ");
		$sql = $sql.sprintf("	c.phoneNumber, ");
		$sql = $sql.sprintf("	(SELECT n.firstName FROM tb_naturales n WHERE n.entityID = c.entityID AND n.isActive = 1 ORDER BY n.naturalesID LIMIT 1) AS firstName, ");
		$sql = $sql.sprintf("	(SELECT n.lastName FROM tb_naturales n WHERE n.entityID = c.entityID AND n.isActive = 1 ORDER BY n.naturalesID LIMIT 1) AS lastName, ");
		$sql = $sql.sprintf("	ccd.currencyID, ");
		$sql = $sql.sprintf("	cur.simbol, ");
		$sql = $sql.sprintf("	COUNT(cca.creditAmortizationID) AS cuotas, ");
		$sql = $sql.sprintf("	SUM(cca.remaining) AS total, ");
		$sql = $sql.sprintf("	MIN(cca.dateApply) AS fechaMasAntigua, ");
		$sql = $sql.sprintf("	MAX(DATEDIFF('%s', cca.dateApply)) AS diasAtraso, ", $hoy);
		$sql = $sql.sprintf("	GROUP_CONCAT(DISTINCT ccd.documentNumber ORDER BY ccd.documentNumber SEPARATOR ', ') AS documentos ");
		$sql = $sql.sprintf("FROM ");
		$sql = $sql.sprintf("	tb_customer_credit_amoritization cca ");
		$sql = $sql.sprintf("	INNER JOIN tb_workflow_stage cca_status ON cca_status.workflowStageID = cca.statusID ");
		$sql = $sql.sprintf("	INNER JOIN tb_customer_credit_document ccd ON ccd.customerCreditDocumentID = cca.customerCreditDocumentID ");
		$sql = $sql.sprintf("	INNER JOIN tb_workflow_stage ccd_status ON ccd_status.workflowStageID = ccd.statusID ");
		$sql = $sql.sprintf("	INNER JOIN tb_customer c ON c.entityID = ccd.entityID AND c.companyID = ccd.companyID ");
		$sql = $sql.sprintf("	INNER JOIN tb_currency cur ON cur.currencyID = ccd.currencyID ");
		$sql = $sql.sprintf("WHERE ");
		$sql = $sql.sprintf("	ccd.companyID = %d ", $companyID);
		$sql = $sql.sprintf("	AND ccd.isActive = 1 ");
		$sql = $sql.sprintf("	AND cca.isActive = 1 ");
		$sql = $sql.sprintf("	AND c.isActive = 1 ");
		$sql = $sql.sprintf("	AND c.allowWhatsappCollection = 1 ");
		$sql = $sql.sprintf("	AND cca_status.vinculable = 1 ");
		$sql = $sql.sprintf("	AND ccd_status.vinculable = 1 ");
		$sql = $sql.sprintf("	AND cca.remaining > 0 ");
		$sql = $sql.sprintf("	AND cca.dateApply BETWEEN '%s' AND '%s' ", $dateFrom, $dateTo);

		//Solo clientes con al menos una cuota vinculable vencida (en cualquier documento/moneda)
		if ($soloMorosos)
		{
			$sql = $sql.sprintf("	AND EXISTS ( ");
			$sql = $sql.sprintf("		SELECT 1 ");
			$sql = $sql.sprintf("		FROM ");
			$sql = $sql.sprintf("			tb_customer_credit_amoritization xa ");
			$sql = $sql.sprintf("			INNER JOIN tb_workflow_stage xa_status ON xa_status.workflowStageID = xa.statusID ");
			$sql = $sql.sprintf("			INNER JOIN tb_customer_credit_document xd ON xd.customerCreditDocumentID = xa.customerCreditDocumentID ");
			$sql = $sql.sprintf("			INNER JOIN tb_workflow_stage xd_status ON xd_status.workflowStageID = xd.statusID ");
			$sql = $sql.sprintf("		WHERE ");
			$sql = $sql.sprintf("			xd.companyID = ccd.companyID ");
			$sql = $sql.sprintf("			AND xd.entityID = ccd.entityID ");
			$sql = $sql.sprintf("			AND xd.isActive = 1 ");
			$sql = $sql.sprintf("			AND xa.isActive = 1 ");
			$sql = $sql.sprintf("			AND xa_status.vinculable = 1 ");
			$sql = $sql.sprintf("			AND xd_status.vinculable = 1 ");
			$sql = $sql.sprintf("			AND xa.remaining > 0 ");
			$sql = $sql.sprintf("			AND xa.dateApply < '%s' ", $hoy);
			$sql = $sql.sprintf("	) ");
		}

		$sql = $sql.sprintf("GROUP BY ");
		$sql = $sql.sprintf("	c.entityID, ");
		$sql = $sql.sprintf("	ccd.currencyID, ");
		$sql = $sql.sprintf("	c.customerNumber, ");
		$sql = $sql.sprintf("	c.phoneNumber, ");
		$sql = $sql.sprintf("	cur.simbol ");
		$sql = $sql.sprintf("ORDER BY ");
		$sql = $sql.sprintf("	diasAtraso DESC, ");
		$sql = $sql.sprintf("	c.entityID, ");
		$sql = $sql.sprintf("	ccd.currencyID");

		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }


}
?>