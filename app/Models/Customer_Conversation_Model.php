<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;


class Customer_Conversation_Model extends Model  
{
	 
	 
    protected $table      = 'tb_customer_conversation';
    protected $primaryKey = 'conversationID';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['conversationID','entityIDSource', 'entityIDTarget','componentIDSource','componentIDTarget','createdOn','statusID','messageCounter','messageReceiptOn','messageSendOn','messgeConterNotRead', 'reference1','reference2', 'reference3','lastActivityOn','lastMessage','isActive','aiStatus','aiIntent','aiData','aiHandoffOn'];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];
	
	function insert_app_posme($data){
		$db 		= db_connect();
		$db->query("SET NAMES utf8mb4");
		$builder	= $db->table("tb_customer_conversation");
		$result		= $builder->insert($data);
		return $db->insertID();		
    }
    function update_app_posme($conversationID,$data){
		$db 		= db_connect();
		$db->query("SET NAMES utf8mb4");
		$builder	= $db->table("tb_customer_conversation");				
		
		$builder->where("conversationID",$conversationID);	
		return $builder->update($data);
		
    }
	function update_app_posme_ByConversationIDs($conversationIDs,$data){
		$db 		= db_connect();
		$db->query("SET NAMES utf8mb4");
		$builder	= $db->table("tb_customer_conversation");				
		
		$builder->whereIn("conversationID",$conversationIDs);	
		return $builder->update($data);
		
    }
	function update_app_posme_ByCustomer($entityIDCustomer,$data){
		$db 		= db_connect();
		$db->query("SET NAMES utf8mb4");
		$builder	= $db->table("tb_customer_conversation");				
		
		$builder->where("entityIDSource",$entityIDCustomer);	
		return $builder->update($data);
		
    }
	//Obtener todas las conversaciones de un cliente
    function getByEntityIDCustomer_StatusNameRegister($entityIDCustomer)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_customer_conversation");		
		$sql 		= 
			"
				SELECT 
					c.conversationID,
					c.entityIDSource,
					c.entityIDTarget,
					c.componentIDSource,
					c.componentIDTarget,
					c.createdOn,
					c.statusID,
					c.messageCounter,
					c.messageReceiptOn,
					c.messageSendOn,
					c.messgeConterNotRead,
					c.reference1,
					c.reference2,
					c.reference3,
					c.isActive,
					c.lastActivityOn,
					c.lastMessage,
					c.aiStatus,
					c.aiIntent,
					c.aiData,
					c.aiHandoffOn
				FROM
					tb_customer_conversation c
					inner join tb_workflow_stage ws on
						ws.workflowStageID = c.statusID
				where
					c.entityIDSource = $entityIDCustomer and
					c.isActive = 1 and
					ws.isInit = 1
				
			";
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
    }
	
	function getByEntityIDCustomer_All($entityIDCustomer)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_customer_conversation");		
		$sql 		= 
			"
				SELECT 
					c.conversationID,
					c.entityIDSource,
					c.entityIDTarget,
					c.componentIDSource,
					c.componentIDTarget,
					c.createdOn,
					c.statusID,
					c.messageCounter,
					c.messageReceiptOn,
					c.messageSendOn,
					c.messgeConterNotRead,
					c.reference1,
					c.reference2,
					c.reference3,
					c.isActive,
					c.lastActivityOn,
					c.lastMessage 
				FROM 
					tb_customer_conversation c 
					inner join tb_workflow_stage ws on 
						ws.workflowStageID = c.statusID 
				where 
					c.entityIDSource = $entityIDCustomer and 
					c.isActive = 1 
				
			";
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
    }
	
	//Obtener todas las conversaciones por id
    function getByConversationID($conversationID)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_customer_conversation");		
		$sql 		= 
			"
				SELECT 
					c.conversationID,
					c.entityIDSource,
					c.entityIDTarget,
					c.componentIDSource,
					c.componentIDTarget,
					c.createdOn,
					c.statusID,
					c.messageCounter,
					c.messageReceiptOn,
					c.messageSendOn,
					c.messgeConterNotRead,
					c.reference1,
					c.reference2,
					c.reference3,
					c.isActive,
					c.lastActivityOn,
					c.lastMessage,
					c.aiStatus,
					c.aiIntent,
					c.aiData,
					c.aiHandoffOn
				FROM
					tb_customer_conversation c
					inner join tb_workflow_stage ws on
						ws.workflowStageID = c.statusID
				where
					c.conversationID = $conversationID and
					c.isActive = 1 
				
			";
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
    }

	//Obtener todas las conversaciones de un agente
	function getByEntityEntityIDEmployer_StatusNameRegister($entityIDEmployer)
	{
		$db 		= db_connect();
		$builder	= $db->table("tb_customer_conversation");		
		$sql 		= 
			"
				SELECT 
					c.conversationID,
					c.entityIDSource,
					c.entityIDTarget,
					c.componentIDSource,
					c.componentIDTarget,
					c.createdOn,
					c.statusID,
					c.messageCounter,
					c.messageReceiptOn,
					c.messageSendOn,
					c.messgeConterNotRead,
					c.reference1,
					c.reference2,
					c.reference3,
					c.isActive,
					c.lastActivityOn,
					c.lastMessage 
				FROM 
					tb_customer_conversation c 
					inner join tb_workflow_stage ws on 
						ws.workflowStageID = c.statusID 
					inner join tb_company_component_relation ccr on 
						ccr.componentItemIDSource =  c.conversationID 
				where 
					ccr.componentItemIDTarget = $entityIDEmployer and 
					c.isActive = 1 and 
					ws.isInit = 1 
				
			";
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
    }
	function getByAll_StatusNameRegister()
	{
		$db 		= db_connect();
		$builder	= $db->table("tb_customer_conversation");		
		$sql 		= 
			"
				SELECT 
					c.conversationID,
					c.entityIDSource,
					c.entityIDTarget,
					c.componentIDSource,
					c.componentIDTarget,
					c.createdOn,
					c.statusID,
					c.messageCounter,
					c.messageReceiptOn,
					c.messageSendOn,
					c.messgeConterNotRead,
					c.reference1,
					c.reference2,
					c.reference3,
					c.isActive,
					c.lastActivityOn,
					c.lastMessage 
				FROM 
					tb_customer_conversation c 
					inner join tb_workflow_stage ws on 
						ws.workflowStageID = c.statusID 
				where 
					c.isActive = 1 and 
					ws.isInit = 1 
				
			";
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
    }
	//Obtener la cantidad de conversaciones activas (abiertas) asignadas a un colaborador
	//Se usa para balance de carga en la asignacion de nuevas conversaciones
	function get_countActiveConversationsByEntityIDEmployer($entityIDEmployer)
	{
		$db 		= db_connect();
		$sql 		= "";
		$sql 		= $sql.sprintf("SELECT ");
		$sql 		= $sql.sprintf("	COUNT(c.conversationID) as totalConversations ");
		$sql 		= $sql.sprintf("FROM ");
		$sql 		= $sql.sprintf("	tb_customer_conversation c ");
		$sql 		= $sql.sprintf("	INNER JOIN tb_workflow_stage ws ON ");
		$sql 		= $sql.sprintf("		ws.workflowStageID = c.statusID ");
		$sql 		= $sql.sprintf("	INNER JOIN tb_company_component_relation ccr ON ");
		$sql 		= $sql.sprintf("		ccr.componentItemIDSource = c.conversationID ");
		$sql 		= $sql.sprintf("WHERE ");
		$sql 		= $sql.sprintf("	ccr.componentItemIDTarget = %d ", $entityIDEmployer);
		$sql 		= $sql.sprintf("	AND c.isActive = 1 ");
		$sql 		= $sql.sprintf("	AND ws.isInit = 1 ");

		//Ejecutar Consulta
		return $db->query($sql)->getRow();
	}

	function getBy_StartOn_EndOn_EmployerID_InboxID_StatusID(
			$startOn,$endOn,$entityIDEmployer,$statusIDConversation,$statusIDCustomer,$subCategoryID,
			$txtStatusResponseID,
			$txtStatusReadID
	)
	{
		$db 		= db_connect();
		$builder	= $db->table("tb_customer_conversation");		
		$sql 		= 
			"
				SELECT 
				    cus.customerID,
					cus.entityID,
					cus.phoneNumber,
					cus.customerNumber,
					nat.firstName , 
					cus.identification,
					emp.employeNumber,
					emp.entityID as entityIDEmployer,
					natp.firstName as firstNameEmployer,
					c.conversationID,
					c.entityIDSource,
					c.entityIDTarget,
					c.componentIDSource,
					c.componentIDTarget,
					c.createdOn,
					c.statusID,					
					c.messageCounter,
					c.messageReceiptOn,
					c.messageSendOn,					
					DATE_FORMAT(c.messageReceiptOn, '%Y-%m-%d %h:%i %p') AS messageReceiptOnStr,
					DATE_FORMAT(c.messageSendOn,    '%Y-%m-%d %h:%i %p') AS messageSendOnStr,  
					CASE
						/*no determinada*/
						WHEN c.messageReceiptOn IS NULL and c.messageSendOn IS NULL THEN  
							0
						/*no contestada*/
						WHEN c.messageReceiptOn IS NOT NULL and  c.messageSendOn IS NOT NULL and c.messageReceiptOn > c.messageSendOn  THEN  
							TIMESTAMPDIFF(SECOND, c.messageReceiptOn,c.messageSendOn)
						WHEN c.messageReceiptOn IS NOT NULL and  c.messageSendOn IS NULL   THEN  
							TIMESTAMPDIFF(SECOND, NOW(), c.messageReceiptOn)
						/*contestada*/
						WHEN c.messageReceiptOn IS NOT NULL and  c.messageSendOn IS NOT NULL and c.messageReceiptOn < c.messageSendOn  THEN  
							TIMESTAMPDIFF(SECOND, c.messageReceiptOn,c.messageSendOn) 
						/*no deterinada*/
						ELSE 
							0 
					END AS dayNotContacted,
					c.messgeConterNotRead,
					c.reference1,
					c.reference2,
					c.reference3,
					c.isActive,
					c.lastActivityOn,
					c.lastMessage 
				FROM 
					tb_customer_conversation c 
					inner join tb_workflow_stage ws on 
						ws.workflowStageID = c.statusID 
					inner join tb_customer cus on 
						cus.entityID = c.entityIDSource 
					inner join tb_naturales nat on 
						nat.entityID = cus.entityID 
					inner join tb_company_component_relation ccr on 
						ccr.componentItemIDSource = c.conversationID 
					inner join tb_employee emp on 
						ccr.componentItemIDTarget = emp.entityID 
					inner join tb_naturales natp on 
						natp.entityID = emp.entityID 
					inner join tb_catalog_item subCategory on 
						subCategory.catalogItemID = cus.subCategoryID 
				where 
					c.isActive = 1 and  
					( 
						($entityIDEmployer  = 0 ) or 
						(emp.entityID = $entityIDEmployer and $entityIDEmployer  != 0) 
					) and 
					(
						/*esado del cliente */
						($statusIDCustomer  = 0 ) or 
						(cus.statusID = $statusIDCustomer and $statusIDCustomer != 0 )
					) and 
					(
					  	(cus.subCategoryID  = $subCategoryID and $subCategoryID != 0 ) or 
						($subCategoryID = 0) 

					) and 
					(
					  /*status de conversacion*/
					  (	$statusIDConversation = 0 /*todas*/) or 
					  (
						$statusIDConversation = 205 /*abiertas*/ and 
						c.createdOn between '$startOn' and '$endOn 23:59:59' 						
					  ) or 
					  (
						$statusIDConversation = 206 /*cerradas*/ and 
						c.lastActivityOn between '$startOn' and '$endOn 23:59:59' 
					  )
					) and 
					(
						/*todas*/
						($txtStatusReadID = 0 ) or 
						/*leidas*/
						($txtStatusReadID  = 1 and c.messgeConterNotRead = 0 ) or 
						/*no leidas*/
						($txtStatusReadID  = -1 and c.messgeConterNotRead > 0 )
					) and 
					(
						/*todas*/
						($txtStatusResponseID = 0 ) or 
						/*respondidas*/
						($txtStatusResponseID = 1 and c.messageSendOn > c.messageReceiptOn  ) or 
						/*no respondidas*/
						($txtStatusResponseID = -1 and c.messageSendOn < c.messageReceiptOn ) or 
						(
							$txtStatusResponseID = -1 and 
							c.messageReceiptOn is not null and 
							c.messageSendOn is null  
						)
					)
				order by 
					cus.entityID 
					
				
			";
			
		
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
	}
	
	/**
	 * Estado del agente de IA de la conversacion abierta (etapa isInit = 1) de varios clientes, en una sola consulta.
	 * Lo usa la bandeja de conversaciones para pintar el badge sin tocar la dataview.
	 * @param array $entityIDs entityID de los clientes
	 * @return array lista de objetos (entityIDSource, aiStatus, aiIntent)
	 */
	function get_rowAIStatusByEntityIDs($entityIDs)
	{
		$entityIDs = array_values(array_filter(array_map('intval', (array)$entityIDs)));
		if(empty($entityIDs))
			return array();
		
		$db 	= db_connect();
		$sql 	= "";
		$sql 	= $sql.sprintf("select ");
		$sql 	= $sql.sprintf("	c.entityIDSource, ");
		$sql 	= $sql.sprintf("	c.aiStatus, ");
		$sql 	= $sql.sprintf("	c.aiIntent ");
		$sql 	= $sql.sprintf("from ");
		$sql 	= $sql.sprintf("	tb_customer_conversation c ");
		$sql 	= $sql.sprintf("	inner join tb_workflow_stage ws on ");
		$sql 	= $sql.sprintf("		ws.workflowStageID = c.statusID ");
		$sql 	= $sql.sprintf("where ");
		$sql 	= $sql.sprintf("	c.isActive = 1 and ");
		$sql 	= $sql.sprintf("	ws.isInit = 1 and ");
		$sql 	= $sql.sprintf("	c.aiStatus is not null and ");
		$sql 	= $sql.sprintf("	c.entityIDSource in (%s) ", implode(",", $entityIDs));
		
		return $db->query($sql)->getResult();
	}

	/**
	 * Clientes cuya conversacion abierta (etapa isInit = 1) esta sin contestar, en una sola consulta.
	 * Sin contestar = el ultimo mensaje recibido es posterior al ultimo enviado, o nunca se ha enviado
	 * (mismo criterio que el reporte de conversaciones).
	 * @param array $entityIDs entityID de los clientes
	 * @return array lista de objetos (entityIDSource)
	 */
	function get_rowNotAnsweredByEntityIDs($entityIDs)
	{
		$entityIDs = array_values(array_filter(array_map('intval', (array)$entityIDs)));
		if(empty($entityIDs))
			return array();

		$db 	= db_connect();
		$sql 	= "";
		$sql 	= $sql.sprintf("select distinct ");
		$sql 	= $sql.sprintf("	c.entityIDSource ");
		$sql 	= $sql.sprintf("from ");
		$sql 	= $sql.sprintf("	tb_customer_conversation c ");
		$sql 	= $sql.sprintf("	inner join tb_workflow_stage ws on ");
		$sql 	= $sql.sprintf("		ws.workflowStageID = c.statusID ");
		$sql 	= $sql.sprintf("where ");
		$sql 	= $sql.sprintf("	c.isActive = 1 and ");
		$sql 	= $sql.sprintf("	ws.isInit = 1 and ");
		$sql 	= $sql.sprintf("	c.messageReceiptOn is not null and ");
		$sql 	= $sql.sprintf("	(c.messageSendOn is null or c.messageSendOn < c.messageReceiptOn) and ");
		$sql 	= $sql.sprintf("	c.entityIDSource in (%s) ", implode(",", $entityIDs));

		return $db->query($sql)->getResult();
	}

	/**
	 * Estado, categoria y subcategoria de varios clientes, en una sola consulta.
	 * Lo usa la bandeja de conversaciones para filtrar sin tocar la dataview.
	 * @param array $entityIDs entityID de los clientes
	 * @return array lista de objetos (entityID, estadoID, estado, categoria, subCategoria)
	 */
	function get_rowCustomerClassificationByEntityIDs($entityIDs)
	{
		$entityIDs = array_values(array_filter(array_map('intval', (array)$entityIDs)));
		if(empty($entityIDs))
			return array();

		$db 	= db_connect();
		$sql 	= "";
		$sql 	= $sql.sprintf("select ");
		$sql 	= $sql.sprintf("	cus.entityID, ");
		$sql 	= $sql.sprintf("	cus.statusID as estadoID, ");
		$sql 	= $sql.sprintf("	ws.name as estado, ");
		$sql 	= $sql.sprintf("	cat.name as categoria, ");
		$sql 	= $sql.sprintf("	sub.name as subCategoria ");
		$sql 	= $sql.sprintf("from ");
		$sql 	= $sql.sprintf("	tb_customer cus ");
		$sql 	= $sql.sprintf("	left join tb_workflow_stage ws on ");
		$sql 	= $sql.sprintf("		ws.workflowStageID = cus.statusID ");
		$sql 	= $sql.sprintf("	left join tb_catalog_item cat on ");
		$sql 	= $sql.sprintf("		cat.catalogItemID = cus.categoryID ");
		$sql 	= $sql.sprintf("	left join tb_catalog_item sub on ");
		$sql 	= $sql.sprintf("		sub.catalogItemID = cus.subCategoryID ");
		$sql 	= $sql.sprintf("where ");
		$sql 	= $sql.sprintf("	cus.isActive = 1 and ");
		$sql 	= $sql.sprintf("	cus.entityID in (%s) ", implode(",", $entityIDs));

		return $db->query($sql)->getResult();
	}

	/**
	 * Cambia el estado del agente de IA de una conversacion.
	 * @param int    $conversationID conversacion
	 * @param string $aiStatus       activa | derivada | humano | atendida
	 * @param array  $extra          campos adicionales (aiIntent, aiData, aiHandoffOn)
	 * @return bool
	 */
	function update_aiStatus($conversationID, $aiStatus, $extra = array())
	{
		$data 				= $extra;
		$data["aiStatus"] 	= $aiStatus;
		return $this->update_app_posme($conversationID, $data);
	}

}
?>