<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;

class Employee_Model extends Model  {
   function __construct(){		
      parent::__construct();
   }
   function update_app_posme($companyID,$branchID,$entityID,$data)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_employee");
		
		$builder->where("companyID",$companyID);
		$builder->where("branchID",$branchID);	
		$builder->where("entityID",$entityID);	
		return $builder->update($data);
		
   }
   
   function delete_app_posme($companyID,$branchID,$entityID)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_employee");		
		
  		$data["isActive"] = 0;
		$builder->where("companyID",$companyID);
		$builder->where("branchID",$branchID);	
		$builder->where("entityID",$entityID);	
		return $builder->update($data);
		
   } 
   
   function insert_app_posme($data){
		$db 	= db_connect();
		$builder	= $db->table("tb_employee");
		
		$result = $builder->insert($data);
		return $db->insertID();		
		
   }   
   
   function get_rowByBranchIDAndType($companyID,$branchID,$typeEmployer)
   {
		$db 		= db_connect();
		$builder	= $db->table("tb_employee");    
		
		$sql = "";
		$sql = sprintf("select i.companyID, i.branchID, i.entityID, i.employeNumber, i.numberIdentification, i.identificationTypeID, i.socialSecurityNumber, i.address, i.countryID, i.stateID, i.cityID, i.departamentID, i.areaID, i.clasificationID, i.categoryID, i.reference1, i.reference2, i.typeEmployeeID, i.hourCost, i.parentEmployeeID, i.startOn, i.endOn,i.statusID, i.createdOn, i.createdIn, i.createdAt, i.createdBy, i.isActive, i.vacationBalanceDay, i.amountSaving, n.firstName,n.lastName ");
		$sql = $sql.sprintf(" from tb_employee i");		
		$sql = $sql.sprintf(" inner join tb_naturales n on  n.entityID = i.entityID ");		
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.branchID = $branchID");
		$sql = $sql.sprintf(" and i.departamentID = $typeEmployer");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function get_rowByBranchID($companyID,$branchID)
   {
		$db 		= db_connect();
		$builder	= $db->table("tb_employee");    
		
		$sql = "";
		$sql = sprintf("select i.companyID, i.branchID, i.entityID, i.employeNumber, i.numberIdentification, i.identificationTypeID, i.socialSecurityNumber, i.address, i.countryID, i.stateID, i.cityID, i.departamentID, i.areaID, i.clasificationID, i.categoryID, i.reference1, i.reference2, i.typeEmployeeID, i.hourCost, i.parentEmployeeID, i.startOn, i.endOn,i.statusID, i.createdOn, i.createdIn, i.createdAt, i.createdBy, i.isActive, i.vacationBalanceDay, i.amountSaving, n.firstName,n.lastName ");
		$sql = $sql.sprintf(" from tb_employee i");		
		$sql = $sql.sprintf(" inner join tb_naturales n on  n.entityID = i.entityID ");		
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.branchID = $branchID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
  
   function get_rowByPK($companyID,$branchID,$entityID)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_employee");

		$sql = "";
		$sql = sprintf("select i.companyID, i.branchID, i.entityID, i.employeNumber, i.numberIdentification, i.identificationTypeID, i.socialSecurityNumber, i.address, i.countryID, i.stateID, i.cityID, i.departamentID, i.areaID, i.clasificationID, i.categoryID, i.reference1, i.reference2, i.typeEmployeeID, i.hourCost, i.parentEmployeeID, i.startOn, i.endOn,i.statusID, i.createdOn, i.createdIn, i.createdAt, i.createdBy, i.isActive, i.vacationBalanceDay, i.amountSaving, i.scheduleStartTime, i.scheduleEndTime, i.scheduleToleranceMinutes, i.scheduleLunchMinutes, i.scheduleWorkDays, i.biometricPassword, i.biometricRole, n.firstName,n.lastName ");
		$sql = $sql.sprintf(" from tb_employee i");		
		$sql = $sql.sprintf(" inner join tb_naturales n on  n.entityID = i.entityID ");		
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.branchID = $branchID");
		$sql = $sql.sprintf(" and i.entityID = $entityID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }

   function get_rowByEmployeeID($companyID,$branchID,$employeId)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_employee te");    
		$query		= $builder->select('te.employeeID,
					te.companyID,
					te.branchID,
					te.entityID,
					te.employeNumber,
					te.numberIdentification,
					te.identificationTypeID,
					te.socialSecurityNumber,
					tn.address,
					countryID,
					stateID,
					cityID,
					departamentID,
					areaID,
					clasificationID,
					categoryID,
					reference1,
					reference2,
					typeEmployeeID,
					hourCost,
					comissionPorcentage,
					parentEmployeeID,
					startOn,
					endOn,
					te.statusID,
					createdOn,
					createdIn,
					createdAt,
					createdBy,
					te.isActive,
					te.vacationBalanceDay,
					te.amountSaving,
					tn.firstName,
					tn.lastName');
		$query		= $query->join('tb_naturales tn','te.entityID=tn.entityID');
		$query		= $query->where(['te.companyID'=>$companyID, 'te.branchID'=>$branchID, 'te.employeeID'=>$employeId,'te.isActive'=>1]);
		
		//Ejecutar Consulta
		return $query->get()->getRowObject();
	}

   function get_rowByCompanyID($companyID)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_employee");

		$sql = "";
		$sql = sprintf("select i.companyID, i.branchID, i.entityID, i.employeNumber, i.numberIdentification, i.identificationTypeID, i.socialSecurityNumber, i.address, i.countryID, i.stateID, i.cityID, i.departamentID, i.areaID, i.clasificationID, i.categoryID, i.reference1, i.reference2, i.typeEmployeeID, i.hourCost, i.parentEmployeeID, i.startOn, i.endOn,i.statusID, i.createdOn, i.createdIn, i.createdAt, i.createdBy, i.isActive, i.vacationBalanceDay, i.amountSaving, i.scheduleStartTime, i.scheduleEndTime, i.scheduleToleranceMinutes, i.scheduleLunchMinutes, i.scheduleWorkDays, i.biometricPassword, i.biometricRole, n.firstName,n.lastName ");
		$sql = $sql.sprintf(" from tb_employee i");		
		$sql = $sql.sprintf(" inner join tb_naturales n on  n.entityID = i.entityID ");		
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.isActive= 1 ");		
		$sql = $sql.sprintf(" order by n.firstName  ");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function get_rowByEntityID($companyID,$entityID)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_employee");

		$sql = "";
		$sql = sprintf("select i.companyID, i.branchID, i.entityID, i.employeNumber, i.numberIdentification, i.identificationTypeID, i.socialSecurityNumber, i.address, i.countryID, i.stateID, i.cityID, i.departamentID, i.areaID, i.clasificationID, i.categoryID, i.reference1, i.reference2, i.typeEmployeeID, i.hourCost, i.parentEmployeeID, i.startOn, i.endOn,i.statusID, i.createdOn, i.createdIn, i.createdAt, i.createdBy, i.isActive, i.vacationBalanceDay, i.amountSaving, i.scheduleStartTime, i.scheduleEndTime, i.scheduleToleranceMinutes, i.scheduleLunchMinutes, i.scheduleWorkDays, i.scheduleSource, i.biometricPassword, i.biometricRole, n.firstName,n.lastName ");
		$sql = $sql.sprintf(" from tb_employee i");
		$sql = $sql.sprintf(" inner join tb_naturales n on  n.entityID = i.entityID ");
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.entityID = $entityID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }

   function get_rowByEmployeeIDList($companyID,$branchID,$employeId)
   {
	$db 	= db_connect();
	$builder	= $db->table("tb_employee te");    
	$query		= $builder->select('te.employeeID,
				te.companyID,
				te.branchID,
				te.entityID,
				te.employeNumber,
				te.numberIdentification,
				te.identificationTypeID,
				te.socialSecurityNumber,
				te.address,
				te.countryID,
				te.stateID,
				te.cityID,
				te.departamentID,
				te.areaID,
				te.clasificationID,
				te.categoryID,
				te.reference1,
				te.reference2,
				te.typeEmployeeID,
				te.hourCost,
				te.comissionPorcentage,
				te.parentEmployeeID,
				te.startOn,
				te.endOn,
				te.statusID,
				te.createdOn,
				te.createdIn,
				te.createdAt,
				te.createdBy,
				te.isActive,
				te.vacationBalanceDay,
				te.amountSaving');
	$query		= $query->where(['te.companyID'=>$companyID, 'te.branchID'=>$branchID,'te.isActive'=>1]);
	$query		= $query->whereIn('te.entityID',$employeId);
	
	//Ejecutar Consulta
	return $query->get()->getResultArray();
	}
	
   function get_rowByItemReference1($reference1)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_item");    
		$sql = "";
		$sql = sprintf("
			select 
				c.entityID,
				nat.firstName , 
				ifnull(
					(
						select k.number from tb_entity_phone k where k.entityID = nat.entityID  limit 1 
					),
					''
				)  as phoneNumber 
			from 
				tb_employee c 
				inner join tb_naturales nat on 
					nat.entityID = c.entityID 
			where 
				c.isActive = 1  and 
				c.reference1  = '".$reference1."'
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function get_rowByAreaNameID($areaID)
   {
		$db 	= db_connect();
		$builder	= $db->table("tb_employee");    
		$sql = "";
		$sql = sprintf("
			select 
				emp.entityID,
				emp.employeeID,
				emp.employeNumber,
				nat.firstName,
				nat.lastName ,
				dep.`name` as departamentName 
			from 
				tb_employee emp 
				inner join tb_naturales nat on 
					nat.entityID = emp.entityID 
				inner join tb_catalog_item dep on 
					dep.catalogItemID = emp.departamentID 
			where 
				emp.isActive = 1 and 
				nat.isActive = 1 and 
				emp.departamentID = ".$areaID." 
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   
   function get_rowByInvoiceItem ($companyID,$transactionMasterID,$itemID)
   {
	   $db 			= db_connect();
		$builder	= $db->table("tb_item");    
		$sql = "";
		$sql = sprintf("
			SELECT 
				emp.employeNumber,
				nat.firstName,
				nat.lastName 
			FROM 
				tb_transaction_master tm 
				inner join tb_transaction_master_detail td  on 
					tm.transactionMasterID = td.transactionMasterID 
				inner join tb_transaction_master_detail_references tdr on 
					tdr.transactionMasterDetailID = td.transactionMasterDetailID 
				inner join tb_naturales nat on 
					nat.entityID = tdr.sales 
				inner join tb_employee emp on 
					emp.entityID = nat.entityID 
			where 
				tm.companyID = $companyID and 
				tm.transactionMasterID = $transactionMasterID and 
				td.componentItemID = $itemID and 
				td.isActive = 1 and 
				tm.isActive = 1  
			limit 1
		");	
		
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   
   function get_rowByPhoneNumber ($companyID,$phoneNumber)
   {
	   $db 			= db_connect();
		$builder	= $db->table("tb_item");    
		$sql = "";
		$sql = sprintf("
			select 
				emp.entityID,
				emp.employeeID,
				emp.employeNumber,
				nat.firstName,
				nat.lastName,
				ep.number as phoneNumber 
			from 
				tb_employee emp 
				inner join tb_naturales nat on 
					nat.entityID = emp.entityID 
				inner join tb_entity_phone ep on 
					ep.entityID = nat.entityID 
			where 
				nat.isActive = 1 and 
				emp.isActive = 1 and 
				ep.isPrimary = 1 and 
				ep.number = '".$phoneNumber."';
				
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   
   function get_rowByItemNumber($companyID,$itemNumber)
   {
	   $db 			= db_connect();
		$builder	= $db->table("tb_item");    
		$sql = "";
		$sql = sprintf("
			 select 
				emp.entityID,
				emp.employeeID,
				emp.employeNumber,
				nat.firstName,
				nat.lastName
			from 
				tb_item c 
				inner join tb_employee emp on 
					c.realStateEmployerAgentID = emp.entityID 
				inner join tb_naturales nat on 
					nat.entityID = e.entityID 
			where 
				c.itemNumber = '".$itemNumber."'; 
				
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   
   function get_rowByCodeReferencia($companyID,$codeReferencia)
   {
	   $db 			= db_connect();
		$builder	= $db->table("tb_item");    
		$sql = "";
		$sql = sprintf("
			 select 
				emp.entityID,
				emp.employeeID,
				emp.employeNumber,
				nat.firstName,
				nat.lastName
			from 
				tb_employee emp 
				inner join tb_naturales nat on 
					nat.entityID = e.entityID 
			where 
				c.reference1 = '".$codeReferencia."'; 
				
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
  
   function get_validatePermissionBy_EmployerID_PuedeAtenderWhatsappInCRM($entityIDEmployer)
   {
	   $db 			= db_connect();
		$builder	= $db->table("tb_user");    
		$sql = "";
		$sql = sprintf("
			select 
				u.userID,
				u.employeeID, 
				u.nickname ,
				mel.elementID,
				mel.menuElementID,
				mel.display,
				mel.description,
				mel.address,
				me.selected 
				
			from 
				tb_user u 
				inner join tb_membership m on 
					m.userID = u.userID 
				inner join tb_user_permission me on 
					m.roleID = me.roleID 
				inner join tb_menu_element mel on 
					mel.elementID = me.elementID 
				
				inner join tb_role r on 
					r.roleID = m.roleID 
			where 
				u.isActive = 1 and 
				me.selected = 0 /*puede observar todo*/ and 
				u.employeeID = $entityIDEmployer and 
				(
					mel.display = 'SE LE PERMITE ATENDER WHATSAPP' or 
					r.isAdmin = 1 
				)
				
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

   /**
    * Empleado activo por employeeID con su nombre (sin filtrar sucursal).
    * @param int $companyID
    * @param int $employeeID
    * @return object|null employeeID, branchID, entityID, employeNumber, firstName, lastName, employeeName
    */
   function get_rowByEmployeeIDActive($companyID,$employeeID)
   {
		$db 	= db_connect();
		$sql 	= "";
		$sql 	= $sql.sprintf("SELECT ");
		$sql 	= $sql.sprintf("e.employeeID, ");
		$sql 	= $sql.sprintf("e.companyID, ");
		$sql 	= $sql.sprintf("e.branchID, ");
		$sql 	= $sql.sprintf("e.entityID, ");
		$sql 	= $sql.sprintf("e.employeNumber, ");
		$sql 	= $sql.sprintf("IFNULL(e.biometricPassword, '') AS biometricPassword, ");
		$sql 	= $sql.sprintf("IFNULL(e.biometricRole, 0) AS biometricRole, ");
		$sql 	= $sql.sprintf("n.firstName, ");
		$sql 	= $sql.sprintf("n.lastName, ");
		$sql 	= $sql.sprintf("TRIM(CONCAT(IFNULL(n.firstName, ''), ' ', IFNULL(n.lastName, ''))) AS employeeName ");
		$sql 	= $sql.sprintf("FROM tb_employee e ");
		$sql 	= $sql.sprintf("INNER JOIN tb_naturales n ON ");
		$sql 	= $sql.sprintf("n.entityID = e.entityID ");
		$sql 	= $sql.sprintf("WHERE e.companyID = %d ", $companyID);
		$sql 	= $sql.sprintf("AND e.employeeID = %d ", $employeeID);
		$sql 	= $sql.sprintf("AND e.isActive = 1 ");
		$sql 	= $sql.sprintf("LIMIT 1");

		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }

   /**
    * Empleados activos de la compania con nombre, para buscadores/selectores.
    * @param int    $companyID
    * @param string $search texto a buscar en codigo o nombre (vacio = todos)
    * @param int    $limit
    * @param bool   $soloEstadoVinculable true = solo los que tienen un estado con vinculable = 1;
    *                                    los que no tienen estado se omiten
    * @return array employeeID, entityID, code (employeNumber), firstName, lastName, employeeName
    */
   function get_rowByCompanyActiveWithName($companyID,$search,$limit,$soloEstadoVinculable = false)
   {
		$db 	= db_connect();
		$search	= trim((string)$search);
		$sql 	= "";
		$sql 	= $sql.sprintf("SELECT ");
		$sql 	= $sql.sprintf("e.employeeID, ");
		$sql 	= $sql.sprintf("e.entityID, ");
		$sql 	= $sql.sprintf("e.branchID, ");
		$sql 	= $sql.sprintf("e.employeNumber AS code, ");
		$sql 	= $sql.sprintf("IFNULL(e.biometricPassword, '') AS biometricPassword, ");
		$sql 	= $sql.sprintf("IFNULL(e.biometricRole, 0) AS biometricRole, ");
		$sql 	= $sql.sprintf("n.firstName, ");
		$sql 	= $sql.sprintf("n.lastName, ");
		$sql 	= $sql.sprintf("TRIM(CONCAT(IFNULL(n.firstName, ''), ' ', IFNULL(n.lastName, ''))) AS employeeName ");
		$sql 	= $sql.sprintf("FROM tb_employee e ");
		$sql 	= $sql.sprintf("INNER JOIN tb_naturales n ON ");
		$sql 	= $sql.sprintf("n.entityID = e.entityID ");
		if($soloEstadoVinculable)
		{
			$sql 	= $sql.sprintf("LEFT JOIN tb_workflow_stage ws ON ");
			$sql 	= $sql.sprintf("ws.workflowStageID = e.statusID ");
		}
		$sql 	= $sql.sprintf("WHERE e.companyID = %d ", $companyID);
		$sql 	= $sql.sprintf("AND e.isActive = 1 ");
		if($soloEstadoVinculable)
		{
			$sql 	= $sql.sprintf("AND ws.vinculable = 1 ");
		}
		if($search != "")
		{
			$like 	= $db->escape("%".$db->escapeLikeString($search)."%");
			$sql 	= $sql.sprintf("AND ( ");
			$sql 	= $sql.sprintf("e.employeNumber LIKE %s ESCAPE '!' ", $like);
			$sql 	= $sql.sprintf("OR CONCAT(IFNULL(n.firstName, ''), ' ', IFNULL(n.lastName, '')) LIKE %s ESCAPE '!' ", $like);
			$sql 	= $sql.sprintf(") ");
		}
		$sql 	= $sql.sprintf("ORDER BY n.firstName ASC, n.lastName ASC ");
		$sql 	= $sql.sprintf("LIMIT %d", max(1, (int)$limit));

		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

   /**
    * Empleados activos con su origen y horario plano, para la pestana "Por colaborador" de horarios RRHH.
    * @param int    $companyID
    * @param string $search texto a buscar en codigo o nombre (vacio = todos)
    * @param int    $limit
    * @return array entityID, branchID, employeNumber, employeeName, departamentID, scheduleSource,
    *               scheduleStartTime, scheduleEndTime, scheduleLunchMinutes, scheduleWorkDays
    */
   function get_rowByCompanyActiveForSchedule($companyID,$search,$limit)
   {
		$db 	= db_connect();
		$search	= trim((string)$search);
		$sql 	= "";
		$sql 	= $sql.sprintf("SELECT ");
		$sql 	= $sql.sprintf("e.entityID, ");
		$sql 	= $sql.sprintf("e.branchID, ");
		$sql 	= $sql.sprintf("e.employeNumber, ");
		$sql 	= $sql.sprintf("TRIM(CONCAT(IFNULL(n.firstName, ''), ' ', IFNULL(n.lastName, ''))) AS employeeName, ");
		$sql 	= $sql.sprintf("IFNULL(e.departamentID, 0) AS departamentID, ");
		$sql 	= $sql.sprintf("IFNULL(e.scheduleSource, 1) AS scheduleSource, ");
		$sql 	= $sql.sprintf("e.scheduleStartTime, ");
		$sql 	= $sql.sprintf("e.scheduleEndTime, ");
		$sql 	= $sql.sprintf("IFNULL(e.scheduleLunchMinutes, 0) AS scheduleLunchMinutes, ");
		$sql 	= $sql.sprintf("IFNULL(e.scheduleWorkDays, '') AS scheduleWorkDays ");
		$sql 	= $sql.sprintf("FROM tb_employee e ");
		$sql 	= $sql.sprintf("INNER JOIN tb_naturales n ON ");
		$sql 	= $sql.sprintf("n.entityID = e.entityID ");
		$sql 	= $sql.sprintf("WHERE e.companyID = %d ", $companyID);
		$sql 	= $sql.sprintf("AND e.isActive = 1 ");
		if($search != "")
		{
			$like 	= $db->escape("%".$db->escapeLikeString($search)."%");
			$sql 	= $sql.sprintf("AND ( ");
			$sql 	= $sql.sprintf("e.employeNumber LIKE %s ESCAPE '!' ", $like);
			$sql 	= $sql.sprintf("OR CONCAT(IFNULL(n.firstName, ''), ' ', IFNULL(n.lastName, '')) LIKE %s ESCAPE '!' ", $like);
			$sql 	= $sql.sprintf(") ");
		}
		$sql 	= $sql.sprintf("ORDER BY n.firstName ASC, n.lastName ASC ");
		$sql 	= $sql.sprintf("LIMIT %d", max(1, (int)$limit));

		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

   /**
    * Cantidad de colaboradores activos por departamento (pantalla de horarios RRHH).
    * @param int $companyID
    * @return array departamentID => cantidad (int)
    */
   function get_countByDepartament($companyID)
   {
		$db 	= db_connect();
		$sql 	= "";
		$sql 	= $sql.sprintf("SELECT ");
		$sql 	= $sql.sprintf("IFNULL(e.departamentID, 0) AS departamentID, ");
		$sql 	= $sql.sprintf("COUNT(*) AS employeeCount ");
		$sql 	= $sql.sprintf("FROM tb_employee e ");
		$sql 	= $sql.sprintf("WHERE e.companyID = %d ", $companyID);
		$sql 	= $sql.sprintf("AND e.isActive = 1 ");
		$sql 	= $sql.sprintf("GROUP BY IFNULL(e.departamentID, 0)");

		$result = array();
		$rows 	= $db->query($sql)->getResult();
		foreach($rows as $row)
		{
			$result[(int)$row->departamentID] = (int)$row->employeeCount;
		}
		return $result;
   }


   /**
    * Saldo de vacaciones del colaborador, bloqueado hasta el fin de la transaccion.
    * @param int $companyID
    * @param int $entityID
    * @return object|null entityID, vacationBalanceDay
    */
   function get_vacationBalanceForUpdate($companyID,$entityID){
		$db 	= db_connect();
		$sql	= "";
		$sql	= $sql.sprintf("select i.entityID, ifnull(i.vacationBalanceDay,0) as vacationBalanceDay ");
		$sql	= $sql.sprintf(" from tb_employee i");
		$sql	= $sql.sprintf(" where i.companyID = %d",$companyID);
		$sql	= $sql.sprintf(" and i.entityID = %d",$entityID);
		$sql	= $sql.sprintf(" and i.isActive = 1 for update");
		return $db->query($sql)->getRow();
   }

   /**
    * Guarda el saldo de vacaciones del colaborador.
    * @param int   $companyID
    * @param int   $entityID
    * @param float $days
    * @return bool
    */
   function update_vacationBalance($companyID,$entityID,$days){
		$db 		= db_connect();
		$builder	= $db->table("tb_employee");
		$builder->where("companyID",(int)$companyID);
		$builder->where("entityID",(int)$entityID);
		return $builder->update(array("vacationBalanceDay" => $days));
   }
}
?>