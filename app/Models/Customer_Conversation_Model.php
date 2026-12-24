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
	 * Busca clientes por telefono, nombre, apellido, codigo o identificacion (pestaña Iniciar de la bandeja).
	 * Cada palabra escrita debe aparecer en alguno de los campos, asi "Juan Perez" encuentra "Juan Carlos Perez".
	 * @param int    $companyID compañia
	 * @param string $texto     texto escrito por el usuario
	 * @param int    $top       cantidad maxima de resultados
	 * @return array filas (arreglos) con las mismas columnas de la dataview de clientes; vacio si no hay texto
	 */
	function get_rowCustomerBySearch($companyID,$texto,$top = 10)
	{
		$texto = trim((string)$texto);
		if($texto === "")
			return array();

		//Telefono escrito con espacios, guiones, + o codigo de pais: se busca solo por sus digitos
		if(preg_match('/^[\d\s()+\-]+$/',$texto) && preg_match('/\d/',$texto))
			$palabras = array(preg_replace('/^505(\d{8})$/','$1',preg_replace('/\D/','',$texto)));
		else
			$palabras = array_slice(preg_split('/\s+/',$texto),0,6);

		//El texto viaja como parametro (?), nunca concatenado; ! es el caracter de escape de LIKE
		$fnLike = function($valor){ return str_replace(array("!","%","_"),array("!!","!%","!_"),$valor); };
		$binds 	= array((int)$companyID);

		$sql 	= "";
		$sql 	= $sql."select ";
		$sql 	= $sql."	0 as userID, ";
		$sql 	= $sql."	'' as nickname, ";
		$sql 	= $sql."	cus.entityID, ";
		$sql 	= $sql."	cus.customerNumber, ";
		$sql 	= $sql."	nat.firstName, ";
		$sql 	= $sql."	nat.lastName, ";
		$sql 	= $sql."	cus.phoneNumber, ";
		$sql 	= $sql."	cus.identification, ";
		$sql 	= $sql."	0 as conversationID, ";
		$sql 	= $sql."	'1900-01-01' as createdOn, ";
		$sql 	= $sql."	0 as messgeConterNotRead, ";
		$sql 	= $sql."	0 as entityIDEmployer, ";
		$sql 	= $sql."	'' as employeNumber ";
		$sql 	= $sql."from ";
		$sql 	= $sql."	tb_customer cus ";
		$sql 	= $sql."	inner join tb_naturales nat on ";
		$sql 	= $sql."		nat.entityID = cus.entityID ";
		$sql 	= $sql."where ";
		$sql 	= $sql."	cus.companyID = ? and ";
		$sql 	= $sql."	cus.isActive = 1 ";
		foreach($palabras as $palabra)
		{
			$sql 	= $sql."	and ( ";
			$sql 	= $sql."		nat.firstName like ? escape '!' or ";
			$sql 	= $sql."		nat.lastName like ? escape '!' or ";
			$sql 	= $sql."		cus.customerNumber like ? escape '!' or ";
			$sql 	= $sql."		cus.identification like ? escape '!' or ";
			$sql 	= $sql."		replace(replace(cus.phoneNumber,' ',''),'-','') like ? escape '!' ";
			$sql 	= $sql."	) ";
			$binds 	= array_merge($binds,array_fill(0,5,"%".$fnLike($palabra)."%"));
		}
		//Primero los que empiezan con lo escrito
		$sql 	= $sql."order by ";
		$sql 	= $sql."	case when nat.firstName like ? escape '!' or cus.phoneNumber like ? escape '!' then 0 else 1 end, ";
		$sql 	= $sql."	nat.firstName, ";
		$sql 	= $sql."	cus.entityID ";
		$sql 	= $sql."limit ".(int)$top;
		$binds 	= array_merge($binds,array_fill(0,2,$fnLike($palabras[0])."%"));

		$db 	= db_connect();
		$db->query("SET NAMES utf8mb4");
		return $db->query($sql,$binds)->getResult("array");
	}

	/**
	 * Nombres de los estados que tienen los clientes activos, ordenados por sequence.
	 * El mismo nombre puede existir en varios workflowStageID, por eso se agrupa por nombre.
	 * @param int $companyID compañia
	 * @return array lista de objetos (estado)
	 */
	function get_rowCustomerStatusNames($companyID)
	{
		$db 	= db_connect();
		$sql 	= "";
		$sql 	= $sql.sprintf("select ");
		$sql 	= $sql.sprintf("	trim(ws.name) as estado ");
		$sql 	= $sql.sprintf("from ");
		$sql 	= $sql.sprintf("	tb_customer cus ");
		$sql 	= $sql.sprintf("	inner join tb_workflow_stage ws on ");
		$sql 	= $sql.sprintf("		ws.workflowStageID = cus.statusID ");
		$sql 	= $sql.sprintf("where ");
		$sql 	= $sql.sprintf("	cus.companyID = %d and ", $companyID);
		$sql 	= $sql.sprintf("	cus.isActive = 1 ");
		$sql 	= $sql.sprintf("group by ");
		$sql 	= $sql.sprintf("	trim(ws.name) ");
		$sql 	= $sql.sprintf("order by ");
		$sql 	= $sql.sprintf("	min(ws.sequence), ");
		$sql 	= $sql.sprintf("	trim(ws.name) ");

		return $db->query($sql)->getResult();
	}

	/**
	 * Conversaciones abiertas (etapa isInit = 1) que cumplen TODOS los criterios de cierre a la vez.
	 * "todas" no limita: combinada con otros criterios, mandan los otros.
	 * @param array $criterios todas (bool), entityIDEmployer (int, 0 = no aplica),
	 *                         estado (nombre del estado del cliente, '' = no aplica),
	 *                         sinActividadDesde (Y-m-d H:i:s, '' = no aplica)
	 * @return array lista de objetos (conversationID, statusID); vacio si no hay criterios
	 */
	function get_rowOpenByCloseCriteria($criterios)
	{
		$condiciones 	= array();
		$binds 			= array();
		if(!empty($criterios["todas"]))
			$condiciones[] 	= "1 = 1";
		if(!empty($criterios["entityIDEmployer"]))
		{
			$condiciones[] 	= "exists (select 1 from tb_company_component_relation ccr where ccr.componentItemIDSource = c.conversationID and ccr.componentItemIDTarget = ? and ccr.isActive = 1)";
			$binds[] 		= (int)$criterios["entityIDEmployer"];
		}
		if(($criterios["estado"] ?? "") !== "")
		{
			$condiciones[] 	= "exists (select 1 from tb_customer cus inner join tb_workflow_stage wsc on wsc.workflowStageID = cus.statusID where cus.entityID = c.entityIDSource and cus.isActive = 1 and trim(wsc.name) = ?)";
			$binds[] 		= (string)$criterios["estado"];
		}
		if(($criterios["sinActividadDesde"] ?? "") !== "")
		{
			$condiciones[] 	= "coalesce(c.lastActivityOn,c.createdOn) < ?";
			$binds[] 		= (string)$criterios["sinActividadDesde"];
		}
		if(empty($condiciones))
			return array();

		$sql 	= "";
		$sql 	= $sql."select ";
		$sql 	= $sql."	c.conversationID, ";
		$sql 	= $sql."	c.statusID ";
		$sql 	= $sql."from ";
		$sql 	= $sql."	tb_customer_conversation c ";
		$sql 	= $sql."	inner join tb_workflow_stage ws on ";
		$sql 	= $sql."		ws.workflowStageID = c.statusID ";
		$sql 	= $sql."where ";
		$sql 	= $sql."	c.isActive = 1 and ";
		$sql 	= $sql."	ws.isInit = 1 and ";
		$sql 	= $sql."	(".implode(" and ",$condiciones).") ";

		$db 	= db_connect();
		return $db->query($sql,$binds)->getResult();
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