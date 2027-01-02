<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;

class Customer_Model extends Model  {
   function __construct(){	
      parent::__construct();
   }
   function update_app_posme($companyID,$branchID,$entityID,$data){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");
		
		$builder->where("companyID",$companyID);
		$builder->where("branchID",$branchID);	
		$builder->where("entityID",$entityID);	
		return $builder->update($data);
		
   }
   function delete_app_posme($companyID,$branchID,$entityID){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");		
  		$data["isActive"] = 0;
		
		$builder->where("companyID",$companyID);
		$builder->where("branchID",$branchID);	
		$builder->where("entityID",$entityID);	
		return $builder->update($data);
		
   } 
   function insert_app_posme($data){
		$db 		= db_connect();
		$builder	= $db->table("tb_customer");
		
		$result = $builder->insert($data);
		return $db->insertID();		
		
   }   
   function get_happyBirthDay($companyID){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");
	    $sql = "";
		$sql = sprintf("select 
			c.customerNumber,n.firstName,n.lastName,c.birthDate,c.balancePoint,
			c.dateContract,c.entityContactID,
			c.reference3,c.reference4,c.reference5,c.reference6 ,c.budget,c.modifiedOn,c.formContactId,
			c.entityReferenceID,
			c.allowWhatsappPromotions,
			c.allowWhatsappCollection,
			c.dateTimeLastMessageReceipt,
			c.dateTimeLastMessageSend,
			c.isMessageNoRead
		");
		$sql = $sql.sprintf(" from tb_customer c");
		$sql = $sql.sprintf(" inner join  tb_naturales n on n.entityID = c.entityID");				
		$sql = $sql.sprintf(" where c.companyID = $companyID");
		$sql = $sql.sprintf(" and c.isActive= 1");
		$sql = $sql.sprintf(" and c.birthDate <= CURDATE()");
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }
   function get_rowByCode($companyID,$customerCode){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");
		
	    $sql = "";
		$sql = sprintf("select 
			companyID, branchID, entityID, customerNumber, 
			identificationType, identification, countryID, 
			stateID, cityID, location, address, currencyID, 
			clasificationID, categoryID, subCategoryID, 
			customerTypeID, birthDate, statusID, typePay,
			payConditionID, sexoID, reference1, reference2, 
			createdIn, createdBy, createdOn, createdAt,
			isActive,typeFirm,i.balancePoint,i.phoneNumber,
			i.dateContract,i.entityContactID,
			i.reference3,i.reference4,i.reference5,i.reference6,i.budget,
			i.modifiedOn,i.formContactID,
			i.entityReferenceID,
			i.allowWhatsappPromotions,
			i.allowWhatsappCollection,
			i.dateTimeLastMessageReceipt,
			i.dateTimeLastMessageSend,
			i.isMessageNoRead
		");
		$sql = $sql.sprintf(" from tb_customer i");		
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.customerNumber = '$customerCode' ");		
		$sql = $sql.sprintf(" and i.isActive= 1");	

		
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   function get_rowByIdentification($companyID,$identification){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");
		
	    $sql = "";
		$sql = sprintf("select 
			companyID, branchID, entityID, customerNumber, identificationType, 
			identification, countryID, stateID, cityID, location, address, 
			currencyID, clasificationID, categoryID, subCategoryID, 
			customerTypeID, birthDate, statusID, typePay, payConditionID, 
			sexoID, reference1, reference2, createdIn, createdBy, 
			createdOn, createdAt, isActive,typeFirm,i.balancePoint,
			i.phoneNumber,i.dateContract,i.entityContactID,
			i.reference3,i.reference4,i.reference5,i.reference6,i.budget,
			i.modifiedOn,i.formContactID,
			i.entityReferenceID,
			i.allowWhatsappPromotions,
			i.allowWhatsappCollection,
			i.dateTimeLastMessageReceipt,
			i.dateTimeLastMessageSend,
			i.isMessageNoRead
		");
		$sql = $sql.sprintf(" from tb_customer i");		
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.identification = '$identification' ");		
		$sql = $sql.sprintf(" and i.isActive= 1 order by i.entityID asc limit 1");



		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }

	/**
	 * Devuelve los clientes activos de la compañía cuya cédula está en la lista.
	 * Usa Query Builder (valores escapados) porque las cédulas vienen de un Excel.
	 * @param int   $companyID
	 * @param array $arrayIdentification Cédulas a buscar
	 * @return array Filas con entityID, customerNumber, identification, reference1
	 */
	function get_rowByIdentificationList($companyID,$arrayIdentification){
		return $this->get_rowByFieldList($companyID,"identification",$arrayIdentification);
	}

	/**
	 * Devuelve los clientes activos de la compañía cuyo reference1 (código externo) está en la lista.
	 * @param int   $companyID
	 * @param array $arrayReference1 Códigos a buscar
	 * @return array Filas con entityID, customerNumber, identification, reference1
	 */
	function get_rowByReference1List($companyID,$arrayReference1){
		return $this->get_rowByFieldList($companyID,"reference1",$arrayReference1);
	}

	/**
	 * Busca clientes activos por un campo de texto contra una lista de valores, en bloques de 1000.
	 * @param int    $companyID
	 * @param string $field Campo de tb_customer (identification o reference1)
	 * @param array  $arrayValue Valores a buscar
	 * @return array
	 */
	private function get_rowByFieldList($companyID,$field,$arrayValue){
		$arrayValue	= array_values(array_unique(array_filter(array_map(function($value){ return trim((string)$value); },(array)$arrayValue),'strlen')));
		//Las columnas de tb_customer son latin1 y la conexion utf8mb4: un valor con caracteres fuera de latin1
		//(guiones Unicode, emojis, letras de otros alfabetos) provoca "Illegal mix of collations for operation ' IN '".
		//Ese valor no puede existir en la columna, asi que se descarta de la busqueda.
		$arrayValue	= array_values(array_filter($arrayValue,function($value){ return @iconv("UTF-8","CP1252",$value) !== false; }));
		$result		= array();
		if(empty($arrayValue))
			return $result;

		$db			= db_connect();
		foreach(array_chunk($arrayValue,1000) as $chunk){
			$rows	= $db->table("tb_customer")
						->select("entityID,customerNumber,identification,reference1")
						->where("companyID",(int)$companyID)
						->where("isActive",1)
						->whereIn($field,$chunk)
						->get()->getResult();
			$result	= array_merge($result,$rows);
		}
		return $result;
	}
   
   function get_rowByCompany_phoneAndEmail($companyID)
   {
		$db 		= db_connect();
		$builder	= $db->table("tb_customer");
			
		$sql = "";
		$sql = sprintf("select 
			i.companyID, i.branchID, i.entityID, i.customerNumber, i.identificationType, i.identification, i.countryID, i.stateID, i.cityID, 
			i.location, i.address, i.currencyID, i.clasificationID, i.categoryID, i.subCategoryID, i.customerTypeID, i.birthDate, i.statusID, i.typePay, 
			i.payConditionID, i.sexoID, i.reference1, i.reference2, i.createdIn, i.createdBy, i.createdOn, i.createdAt, i.isActive,
			nat.firstName,nat.lastName,i.typeFirm,i.balancePoint,i.phoneNumber,i.dateContract,i.entityContactID,
			i.reference3,i.reference4,i.reference5,i.reference6,i.budget,
			i.modifiedOn,i.formContactID,
			i.entityReferenceID,
			i.allowWhatsappPromotions,
			i.allowWhatsappCollection,
			i.dateTimeLastMessageReceipt,
			i.dateTimeLastMessageSend,
			i.isMessageNoRead
		");
		$sql = $sql.sprintf(" from tb_customer i");
		$sql = $sql.sprintf(" inner join  tb_naturales nat on nat.entityID = i.entityID");				
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
   }
   function get_rowByCompany($companyID){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");
			
		$sql = "";
		$sql = sprintf("select 
		i.customerID, i.companyID, i.branchID, i.entityID, i.customerNumber, i.identificationType, i.identification, i.countryID, i.stateID, i.cityID, 
		i.location, i.address, i.currencyID, i.clasificationID, i.categoryID, i.subCategoryID, i.customerTypeID, i.birthDate, i.statusID, i.typePay, 
		i.payConditionID, i.sexoID, i.reference1, i.reference2, i.createdIn, i.createdBy, i.createdOn, i.createdAt, i.isActive,
		nat.firstName,nat.lastName,i.typeFirm,i.balancePoint,i.phoneNumber,i.dateContract,i.entityContactID,
		i.reference3,i.reference4,i.reference5,i.reference6,i.budget,
		i.modifiedOn,i.formContactID,
		i.entityReferenceID,
		i.allowWhatsappPromotions,
		i.allowWhatsappCollection,
		i.dateTimeLastMessageReceipt,
		i.dateTimeLastMessageSend,
		i.isMessageNoRead
		");
		$sql = $sql.sprintf(" from tb_customer i");
		$sql = $sql.sprintf(" inner join  tb_naturales nat on nat.entityID = i.entityID");				
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
	}
   function get_rowByEntity($companyID,$entityID){
		$db 		= db_connect();
		$builder	= $db->table("tb_customer");    
		
		$sql = "";
		$sql = sprintf("select 
			i.companyID, i.branchID, i.entityID, i.customerNumber, 
			i.identificationType, i.identification, i.countryID, 
			i.stateID, i.cityID, i.location, 
			i.address, i.currencyID, i.clasificationID, 
			i.categoryID, i.subCategoryID, i.customerTypeID,
			i.birthDate, i.statusID, i.typePay, i.payConditionID, 
			i.sexoID, i.reference1, i.reference2, i.createdIn, i.createdBy, 
			i.createdOn, i.createdAt, i.isActive, i.typeFirm, 
			n.firstName,n.lastName,i.balancePoint,i.phoneNumber,
			i.dateContract,i.entityContactID,
			i.reference3,i.reference4,i.reference5,i.reference6,i.budget,
			i.modifiedOn,i.formContactID,
			i.entityReferenceID,
			i.allowWhatsappPromotions,
			i.allowWhatsappCollection,
			i.dateTimeLastMessageReceipt,
			i.dateTimeLastMessageSend,
			i.isMessageNoRead
		");
		$sql = $sql.sprintf(" from tb_customer i");	
		$sql = $sql.sprintf(" inner join  tb_naturales n on n.entityID = i.entityID");				
		$sql = $sql.sprintf(" where i.companyID = $companyID ");
		$sql = $sql.sprintf(" and i.entityID = $entityID");
		$sql = $sql.sprintf(" and i.isActive = 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   function get_rowByPK($companyID,$branchID,$entityID){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");    
		$sql = "";
		$sql = sprintf("select 
				companyID, branchID, entityID, customerNumber, identificationType, 
				identification, countryID, stateID, cityID, location, address, 
				currencyID, clasificationID, categoryID, subCategoryID, 
				customerTypeID, birthDate, statusID, typePay, payConditionID, 
				sexoID, reference1, reference2, createdIn, createdBy, 
				createdOn, createdAt, isActive,i.typeFirm,i.balancePoint,
				i.phoneNumber,i.dateContract,i.entityContactID,
				i.reference3,i.reference4,i.reference5,i.reference6,i.budget,
				i.modifiedOn,i.formContactID, i.balanceDol, i.balanceCor,
				i.entityReferenceID,
				i.allowWhatsappPromotions,
				i.allowWhatsappCollection,
				i.dateTimeLastMessageReceipt,
				i.dateTimeLastMessageSend,
				i.isMessageNoRead
			");
		$sql = $sql.sprintf(" from tb_customer i");		
		$sql = $sql.sprintf(" where i.companyID = $companyID");
		$sql = $sql.sprintf(" and i.branchID = $branchID");
		$sql = $sql.sprintf(" and i.entityID = $entityID");
		$sql = $sql.sprintf(" and i.isActive= 1");		
		
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
   }
   function get_rowByCompanyIDToMobile($companyID,$userID){
		$db 	= db_connect();
		$builder	= $db->table("tb_customer");
			
		$sql = "";
		$sql = sprintf("
		select 
			cp.companyID, 
			cp.branchID, 
			cp.entityID, 
			cp.customerNumber, 
			cp.identification, 
			cp.firstName,
			cp.lastName,
			cp.currencyName,
			cp.currencyID,
			cp.customerCreditLineID,
			cp.location,
			cp.phone , 
			cp.me, 
			cp.ordenAbono, 
			cp.isHaveShareNow,
			cp.frecuencyNameIntoShare,
			cp.showFrecuenciInCustomerIntoShare,
			cp.balance 
		from 
			(
			select 
				k.companyID, 
				k.branchID, 
				k.entityID, 
				k.customerNumber, 
				k.identification, 
				k.firstName,
				k.lastName,
				k.currencyName,
				k.currencyID,
				k.customerCreditLineID,
				k.location,
				k.phone , 
				k.me, 
				case 
					when k.ordenAbono = 0 then 
						9999
					else 
						k.ordenAbono
				end as ordenAbono,				
				k.isHaveShareNow,
				k.frecuencyNameIntoShare,
				k.showFrecuenciInCustomerIntoShare ,
				sum(k.balance) as balance 
			from 
				(
					select 
							i.companyID, 
							i.branchID, 
							i.entityID, 
							i.customerNumber, 
							i.identification, 
							nat.firstName,
							nat.lastName,
							cur.simbol as currencyName,
							cl.currencyID as currencyID,
							cl.customerCreditLineID,
							ifnull(i.location,'') as location,
							ifnull((select ep.number from tb_entity_phone ep  where ep.entityID = i.entityID limit 1 ),'') as phone , 
							IFNULL(cdd.balance,0) as balance,
							IFNULL(
								(
									select 
										1 
									from 
										tb_customer custp
										inner join tb_relationship rrp on 
											rrp.customerID = custp.entityID 
										inner join tb_employee empp on 
											empp.entityID = rrp.employeeID 
										inner join tb_user usrp on 
											usrp.employeeID = empp.entityID 
									where 
										custp.entityID = i.entityID and 
										usrp.userID = $userID and 
										rrp.isActive = 1 
									limit 1 
								),
								0 
							) as me ,
							IFNULL(
								(
									select 
										rrp.orderNo
									from 
										tb_customer custp
										inner join tb_relationship rrp on 
											rrp.customerID = custp.entityID 
										inner join tb_employee empp on 
											empp.entityID = rrp.employeeID 
										inner join tb_user usrp on 
											usrp.employeeID = empp.entityID 
									where 
										custp.entityID = i.entityID and 
										usrp.userID = $userID  and 
										rrp.isActive = 1 
									limit 1 
								),
								9999 
							) as ordenAbono ,
							(	
									IF(
												(
												select 
													abono.transactionMasterID
												from 
													tb_transaction_master abono 
												where 
													abono.isActive = 1 and 
													abono.transactionID = 23 /*abonos*/  and 
													abono.entityID = i.entityID and 
													DATE(NOW() - INTERVAL 6 HOUR) = DATE(abono.transactionOn)
												limit 1 
												) is null , 
												0  , 
												1 
									)
							) as isHaveShareNow  /*flag que indica si tiene abonos hoy*/ ,
							(
								select 
									sub_period.name 
								from 
									tb_customer_credit_document sub_d
									inner join tb_catalog_item sub_period on 
										sub_period.catalogItemID = sub_d.periodPay 
								where 
									sub_d.entityID = i.entityID and 
									sub_d.isActive = 1 and 
									sub_d.statusID = 77 /*REGISTRADOS*/
								LIMIT 1 
									
							) as frecuencyNameIntoShare,
							1 as showFrecuenciInCustomerIntoShare 
					from 
							tb_customer i
							inner join  tb_naturales nat on nat.entityID = i.entityID 
							inner join  tb_customer_credit_line cl on cl.entityID = i.entityID 
							inner join tb_currency cur on  cur.currencyID = cl.currencyID 					
							left join  tb_customer_credit_document cdd on cdd.entityID = i.entityID and cdd.balance > 0  and cdd.statusID = 77 /*registrada*/
					where 
							i.companyID = $companyID 
							and i.isActive= 1
								
					
					) k 
			group by 
				k.companyID, 
				k.branchID, 
				k.entityID, 
				k.customerNumber, 
				k.identification, 
				k.firstName,
				k.lastName,
				k.currencyName,
				k.currencyID,
				k.customerCreditLineID,
				k.location,
				k.phone,
				k.me,
				k.isHaveShareNow,
				k.ordenAbono ,
				k.frecuencyNameIntoShare,
				k.showFrecuenciInCustomerIntoShare 
			) cp
		order by  			
			cp.me desc,
			cp.ordenAbono,
			cp.firstName
		");		
		
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
	}
	
	
	function getIdentificationDuplicate($companyID)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_customer");
		
		$sql = "";
		$sql = $sql.sprintf(" select i.identification,count(*) as counter");
		$sql = $sql.sprintf(" from tb_customer i");
		$sql = $sql.sprintf(" where i.isActive = 1");
		$sql = $sql.sprintf(" and i.companyID = $companyID group by  i.identification having count(*) > 1 ");
		
   		return $db->query($sql)->getRow();
    }
	function get_rowByPhoneNumber($phoneNumber){
		$db 	= db_connect();
		$builder	= $db->table("tb_item");    
		$sql = "";
		$sql = sprintf("
			select 
				c.entityID,
				nat.firstName,
				c.phoneNumber,
				c.allowWhatsappPromotions,
				c.allowWhatsappCollection,
				c.dateTimeLastMessageReceipt,
				c.dateTimeLastMessageSend,
				c.isMessageNoRead
			from 
				tb_customer c 
				inner join tb_naturales nat on 
					nat.entityID = c.entityID 
			where 
				c.isActive = 1 and 
				c.phoneNumber = '".$phoneNumber."' 
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
    }
	function get_rowBy_PhoneNumberAnd_Email_phoneFixed($string){
		$db 	= db_connect();
		$builder	= $db->table("tb_item");
		//El telefono puede venir de un webhook externo: se escapa para el SQL y se duplica
		//el "%" porque el texto se concatena dentro del formato de sprintf
		$string = str_replace('%', '%%', $db->escapeString((string)$string));
		$sql = "";
		$sql = sprintf("
			select
				c.entityID,
				c.subCategoryID,
				c.categoryID,
				nat.firstName,
				c.phoneNumber,
				c.allowWhatsappPromotions,
				c.allowWhatsappCollection,
				c.dateTimeLastMessageReceipt,
				c.dateTimeLastMessageSend,
				c.isMessageNoRead
			from 
				tb_customer c 
				inner join tb_naturales nat on 
					nat.entityID = c.entityID 
				left join tb_entity_email ee on 
					ee.entityID = c.entityID 
				left join tb_entity_phone ep on 
					ep.entityID = c.entityID 
			where 
				c.isActive = 1 and
				(
					(
						fn_get_number_phone(2,c.phoneNumber) = fn_get_number_phone(2,'".$string."')

					) or
					(
						ee.entityID is not null and
						(
							fn_get_number_phone(2,ee.email) = fn_get_number_phone(2,'".$string."')
						)

					) or
					(
						ep.entityID is not null and
						(
							fn_get_number_phone(2,ep.number) = fn_get_number_phone(2,'".$string."')
						)

					)
				)
			order by
				c.entityID asc   
			limit 1 
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
    }
	function get_rowByItemReference1($phone,$reference1){
		$db 	= db_connect();
		$builder	= $db->table("tb_item");    
		$sql = "";
		$sql = sprintf("
			select 
				c.entityID,
				nat.firstName,
				c.phoneNumber,
				c.allowWhatsappPromotions,
				c.allowWhatsappCollection,
				c.dateTimeLastMessageReceipt,
				c.dateTimeLastMessageSend,
				c.isMessageNoRead
			from 
				tb_customer c 
				inner join tb_naturales nat on 
					nat.entityID = c.entityID 
			where 
				c.isActive = 1 and 
				c.reference1  = '".$reference1."' and 
				c.phoneNumber = '".$phone."' 
		");	
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
   }

	/**
	 * Bloquea (FOR UPDATE) el cliente para mover su saldo de notas de credito.
	 * Sin branchID: el saldo NC es por cliente. Llamar dentro de una transaccion abierta.
	 * @param int $companyID
	 * @param int $entityID
	 * @return object|null {entityID, branchID, balanceCor, balanceDol}
	 */
	function get_rowByEntityForUpdate($companyID,$entityID){
		$db  = db_connect();
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.sprintf("c.entityID, ");
		$sql = $sql.sprintf("c.branchID, ");
		$sql = $sql.sprintf("IFNULL(c.balanceCor,0) AS balanceCor, ");
		$sql = $sql.sprintf("IFNULL(c.balanceDol,0) AS balanceDol ");
		$sql = $sql.sprintf("FROM tb_customer c ");
		$sql = $sql.sprintf("WHERE c.companyID = %d ", $companyID);
		$sql = $sql.sprintf("AND c.entityID = %d ", $entityID);
		$sql = $sql.sprintf("AND c.isActive = 1 ");
		$sql = $sql.sprintf("FOR UPDATE");
		return $db->query($sql)->getRow();
	}

	/**
	 * Actualiza campos del cliente (p. ej. balanceCor / balanceDol) por companyID + entityID, sin branchID.
	 * @param int   $companyID
	 * @param int   $entityID
	 * @param array $data Campos a actualizar
	 * @return int Filas afectadas
	 */
	function update_balanceByEntity($companyID,$entityID,$data){
		$db      = db_connect();
		$builder = $db->table("tb_customer");
		$builder->where("companyID",$companyID);
		$builder->where("entityID",$entityID);
		$builder->where("isActive",1);
		$builder->update($data);
		return $db->affectedRows();
	}

	/**
	 * Busqueda ligera de clientes activos por nombre, apellido, codigo, cedula o telefono.
	 * @param int    $companyID
	 * @param string $search Texto a buscar (se quitan comodines % y _).
	 * @param int    $limit  Maximo de filas (1..100).
	 * @return array {entityID, branchID, customerNumber, identification, phoneNumber, firstName, lastName}
	 */
	function get_rowBySearchLight($companyID,$search,$limit){
		$db     = db_connect();
		$search = trim(str_replace(array("%","_"),"",(string)$search));
		$limit  = min(max((int)$limit,1),100);
		$like   = $db->escape("%".$search."%");
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.sprintf("c.entityID, ");
		$sql = $sql.sprintf("c.branchID, ");
		$sql = $sql.sprintf("c.customerNumber, ");
		$sql = $sql.sprintf("c.identification, ");
		$sql = $sql.sprintf("c.phoneNumber, ");
		$sql = $sql.sprintf("n.firstName, ");
		$sql = $sql.sprintf("n.lastName ");
		$sql = $sql.sprintf("FROM tb_customer c ");
		$sql = $sql.sprintf("INNER JOIN tb_naturales n ON n.entityID = c.entityID ");
		$sql = $sql.sprintf("WHERE c.companyID = %d ", $companyID);
		$sql = $sql.sprintf("AND c.isActive = 1 ");
		$sql = $sql.sprintf("AND ( ");
		$sql = $sql.sprintf("CONCAT(IFNULL(n.firstName,''),' ',IFNULL(n.lastName,'')) LIKE %s ", $like);
		$sql = $sql.sprintf("OR c.customerNumber LIKE %s ", $like);
		$sql = $sql.sprintf("OR c.identification LIKE %s ", $like);
		$sql = $sql.sprintf("OR c.phoneNumber LIKE %s ", $like);
		$sql = $sql.sprintf(") ");
		$sql = $sql.sprintf("ORDER BY n.firstName, n.lastName ");
		$sql = $sql.sprintf("LIMIT %d", $limit);
		return $db->query($sql)->getResult();
	}



	/**
	 * Clientes activos con la misma cedula, sin importar guiones, espacios ni mayusculas
	 * (001-010190-0001A = 0010101900001a). Se usa para vincular un colaborador con su cliente.
	 * @param int    $companyID
	 * @param string $identification
	 * @return array entityID, branchID, customerNumber, identification, firstName
	 */
	function get_rowByIdentificationNormalized($companyID,$identification){
		$identification	= strtoupper(str_replace(array("-"," "),"",trim((string)$identification)));
		if($identification === "")
			return array();

		$db		= db_connect();
		$sql	= "
			select
				c.entityID,
				c.branchID,
				c.customerNumber,
				c.identification,
				n.firstName
			from
				tb_customer c
				inner join tb_naturales n on
					n.entityID = c.entityID
			where
				c.companyID = ? and
				c.isActive = 1 and
				upper(replace(replace(c.identification,'-',''),' ','')) = ?
			order by
				c.entityID
		";
		return $db->query($sql,array((int)$companyID,$identification))->getResult();
	}
}
?>