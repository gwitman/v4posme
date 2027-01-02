<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;

class Employee_Calendar_Pay_Model extends Model  {
   function __construct(){	
      parent::__construct();
   }
   function update_app_posme($calendarID,$data){
		$db 	= db_connect();
		$builder	= $db->table("tb_employee_calendar_pay");
		
		$builder->where("calendarID",$calendarID);
		return $builder->update($data);
		
   }
   function delete_app_posme($calendarID){
		$db 	= db_connect();
		$builder	= $db->table("tb_employee_calendar_pay");		  		
		$data["isActive"]	= 0;
		
		$builder->where("calendarID",$calendarID);
		return $builder->update($data);
		
   } 
   function insert_app_posme($data){
		$db 			= db_connect();
		$builder		= $db->table("tb_employee_calendar_pay");
		
		$result			= $builder->insert($data);
		$autoIncrement	= $db->insertID(); 		
		return $autoIncrement;
		
   }
   function get_rowByPK($calendarID){
		$db 	= db_connect();
		$builder	= $db->table("tb_employee_calendar_pay");    
		
		$sql = "";
		$sql = sprintf("select i.calendarID,i.companyID,i.accountingCycleID,i.name,i.number,i.typeID,i.currencyID,i.statusID,i.description,i.createdBy,i.createdAt,i.createdOn,i.createdIn,i.weekID,i.registerOn,i.startOn,i.endOn,i.isActive");
		$sql = $sql.sprintf(" from tb_employee_calendar_pay i");		
		$sql = $sql.sprintf(" where i.calendarID = $calendarID");
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   
   /**
    * Cabecera de la planilla bloqueada hasta el fin de la transaccion (evita aplicarla dos veces).
    * @param int $companyID
    * @param int $calendarID
    * @return object|null
    */
   function get_rowByPKForUpdate($companyID,$calendarID){
		$db 	= db_connect();
		$sql	= "";
		$sql	= $sql.sprintf("select i.calendarID,i.companyID,i.number,i.currencyID,i.statusID,i.startOn,i.endOn ");
		$sql	= $sql.sprintf(" from tb_employee_calendar_pay i");
		$sql	= $sql.sprintf(" where i.companyID = %d",$companyID);
		$sql	= $sql.sprintf(" and i.calendarID = %d",$calendarID);
		$sql	= $sql.sprintf(" and i.isActive = 1 for update");
		return $db->query($sql)->getRow();
   }

   /**
    * Otras planillas ya aplicadas que pagaron a los mismos colaboradores en fechas que se cruzan.
    * @param int    $companyID
    * @param int    $calendarID Planilla que se esta aplicando (se excluye)
    * @param string $startOn    Y-m-d
    * @param string $endOn      Y-m-d
    * @return array number, startOn, endOn, employeeID, firstName
    */
   function get_rowAppliedOverlap($companyID,$calendarID,$startOn,$endOn){
		$db 	= db_connect();
		$sql	= "
			select distinct
				p.number,
				p.startOn,
				p.endOn,
				d.employeeID,
				n.firstName
			from
				tb_employee_calendar_pay p
				inner join tb_workflow_stage ws on
					ws.workflowStageID = p.statusID
				inner join tb_employee_calendar_pay_detail d on
					d.calendarID = p.calendarID
				inner join tb_employee_calendar_pay_detail x on
					x.employeeID = d.employeeID
				inner join tb_naturales n on
					n.entityID = d.employeeID
			where
				p.companyID = ? and
				p.calendarID <> ? and
				p.isActive = 1 and
				ws.aplicable = 1 and
				d.isActive = 1 and
				x.calendarID = ? and
				x.isActive = 1 and
				p.startOn <= ? and
				p.endOn >= ?
		";
		return $db->query($sql,array((int)$companyID,(int)$calendarID,(int)$calendarID,$endOn,$startOn))->getResult();
   }

   /**
    * Ultimo dia que ya le pago al colaborador una planilla aplicada.
    * @param int $companyID
    * @param int $employeeID entityID del colaborador
    * @return string|null Y-m-d
    */
   function get_lastPaidOn($companyID,$employeeID){
		$db 	= db_connect();
		$sql	= "
			select
				max(p.endOn) as lastPaidOn
			from
				tb_employee_calendar_pay p
				inner join tb_workflow_stage ws on
					ws.workflowStageID = p.statusID
				inner join tb_employee_calendar_pay_detail d on
					d.calendarID = p.calendarID
			where
				p.companyID = ? and
				p.isActive = 1 and
				ws.aplicable = 1 and
				d.isActive = 1 and
				d.employeeID = ?
		";
		return $db->query($sql,array((int)$companyID,(int)$employeeID))->getRow()->lastPaidOn;
   }
}
?>