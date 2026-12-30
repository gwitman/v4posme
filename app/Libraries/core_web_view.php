<?php
//posme:2023-02-27
namespace App\Libraries;

use App\Models\Core\Bd_Model;
use App\Models\Core\Branch_Model;
use App\Models\Core\Catalog_Item_convertion_Model;
use App\Models\Core\Catalog_Item_Model;
use App\Models\Core\Catalog_Model;
use App\Models\Core\Company_Component_flavor_Model;
use App\Models\Core\Company_Component_Model;
use App\Models\Core\Company_Data_View_Model;
use App\Models\Core\Company_Default_Data_View_Model;
use App\Models\Core\Company_Model;
use App\Models\Core\Company_Parameter_Model;
use App\Models\Core\Company_Subelement_audit_Model;
use App\Models\Core\Component_Audit_detail_Model;
use App\Models\Core\Component_Audit_Model;
use App\Models\Core\Component_Autorization_Model;
use App\Models\Core\Component_Model;
use App\Models\Core\Counter_Model;
use App\Models\Core\Currency_Model;
use App\Models\Core\Data_View_Model;
use App\Models\Core\Element_Model;
use App\Models\Core\Exchangerate_Model;
use App\Models\Core\Log_Model;
use App\Models\Core\Membership_Model;
use App\Models\Core\Menu_Element_Model;
use App\Models\Core\Parameter_Model;
use App\Models\Core\Role_Autorization_Model;
use App\Models\Core\Role_Model;
use App\Models\Core\Sub_Element_Model;
use App\Models\Core\Transaction_Concept_Model;
use App\Models\Core\Transaction_Model;
use App\Models\Core\User_Model;
use App\Models\Core\User_Permission_Model;
use App\Models\Core\Workflow_Model;
use App\Models\Core\Workflow_Stage_Model;
use App\Models\Core\Workflow_Stage_Relation_Model;



use App\Models\Accounting_Balance_Model;
use App\Models\Account_Level_Model;
use App\Models\Account_Model;
use App\Models\Account_Type_Model;
use App\Models\Biblia_Model;
use App\Models\Center_Cost_Model;
use App\Models\Company_Component_Concept_Model;
use App\Models\Company_Currency_Model;
use App\Models\Company_Log_Model;
use App\Models\Component_Cycle_Model;
use App\Models\Component_Period_Model;
use App\Models\Credit_Line_Model;
use App\Models\Customer_Consultas_Sin_Riesgo_Model;
use App\Models\Customer_Credit_Amortization_Model;
use App\Models\Customer_Credit_Document_Endity_Related_Model;
use App\Models\Customer_Credit_Document_Model;
use App\Models\Customer_Credit_Line_Model;
use App\Models\Customer_Credit_Model;
use App\Models\Customer_Model;
use App\Models\Employee_Calendar_Pay_detail_Model;
use App\Models\Employee_Calendar_Pay_Model;
use App\Models\Employee_Model;
use App\Models\Entity_Account_Model;
use App\Models\Entity_Email_Model;
use App\Models\Entity_Model;
use App\Models\Entity_Phone_Model;
use App\Models\Error_Model;
use App\Models\Fixed_Assent_Model;
use App\Models\Itemcategory_Model;
use App\Models\Itemwarehouse_Model;
use App\Models\Item_Data_Sheet_Detail_Model;
use App\Models\Item_Data_Sheet_Model;
use App\Models\Item_Model;
use App\Models\Item_Warehouse_Expired_Model;
use App\Models\Journal_Entry_Detail_Model;
use App\Models\Journal_Entry_Model;
use App\Models\Legal_Model;
use App\Models\List_Price_Model;
use App\Models\Natural_Model;
use App\Models\Notification_Model;
use App\Models\Price_Model;
use App\Models\Provideritem_Model;
use App\Models\Provider_Model;
use App\Models\Relationship_Model;
use App\Models\Remember_Model;
use App\Models\Tag_Model;
use App\Models\Transaction_Causal_Model;

use App\Models\Transaction_Master_Concept_Model;
use App\Models\Transaction_Master_Detail_Credit_Model;
use App\Models\Transaction_Master_Detail_Model;
use App\Models\Transaction_Master_Info_Model;
use App\Models\Transaction_Master_Model;

use App\Models\Transaction_Profile_Detail_Model;
use App\Models\Userwarehouse_Model;
use App\Models\User_Tag_Model;
use App\Models\Warehouse_Model;


class core_web_view {
   
   /**********************Variables Estaticas********************/
   /*************************************************************/
   /*************************************************************/
   /*************************************************************/
	private $CI; 
	
	
   /**********************Funciones******************************/
   /*************************************************************/
   /*************************************************************/
   /*************************************************************/
   public function __construct(){		
         
   }
   
   function getViewConfigurationByName($user,$componentID,$name,$callerID,$permission=null,$parameter=null)
   {
	    $Data_View_Model = new Data_View_Model();
		$Company_Data_View_Model = new Company_Data_View_Model();
		$Company_Model = new Company_Model();
		$Bd_Model = new Bd_Model();  
		
		//Obtener la vista generica
		$companyDataView			= $Data_View_Model->getViewByName($componentID,$name,$callerID);
		if(!$companyDataView) {
            return null;
        }
		
		//Obtener la compania
		$objCompany = $Company_Model->get_rowByPK($user->companyID);
		
		//Obtener la vista por el flavor		
		$dataviewID 				= $companyDataView->dataViewID;
		$companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewIDAndFlavor($user->companyID,$dataviewID,$callerID,$componentID,$objCompany->flavorID);
		if(!$companyDataView)
		{
			//Obtener la vista unica
			$dataviewID 				= $dataviewID;
			$companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewID($user->companyID,$dataviewID,$callerID,$componentID);
			if(!$companyDataView)
			return null;
		}
		
		
		//
		$dataRecordSet				= "no executed";
		$dataResult["view_config"]	= $companyDataView;
		$dataResult["view_data"]	= $dataRecordSet;
		return $dataResult;
   }
   
   function getViewByName($user,$componentID,$name,$callerID,$permission=null,$parameter=null){
		$Data_View_Model = new Data_View_Model();
		$Company_Data_View_Model = new Company_Data_View_Model();
		$Company_Model = new Company_Model();
		$Bd_Model = new Bd_Model();  
		
		//Obtener la vista generica
		$companyDataView			= $Data_View_Model->getViewByName($componentID,$name,$callerID);
		if(!$companyDataView) {
            return null;
        }
		
		//Obtener la compania
		$objCompany = $Company_Model->get_rowByPK($user->companyID);
		
		//Obtener la vista por el flavor		
		$dataviewID 				= $companyDataView->dataViewID;
		$companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewIDAndFlavor($user->companyID,$dataviewID,$callerID,$componentID,$objCompany->flavorID);
		if(!$companyDataView)
		{
			//Obtener la vista unica
			$dataviewID 				= $dataviewID;
			$companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewID($user->companyID,$dataviewID,$callerID,$componentID);
			if(!$companyDataView)
			return null;
		}
		
		
		
		
		//EXECUTE 
		$queryFill					= str_replace(array_keys($parameter), array_values ($parameter), $companyDataView->sqlScript);
		
		//Aplicar Filtros y Asignar Variables
		if($permission			== PERMISSION_ALL)	
			$filterPermission	= "";
		else if($permission		== PERMISSION_NONE){
			$filterPermission	= " AND 1 != 1 ";
		}
		else if ($permission	== PERMISSION_BRANCH){
			$filterPermission	= " AND x.createdAt = ".$user->branchID;
		}
		else if ($permission	== PERMISSION_ME){
			$filterPermission	= " AND x.createdBy = ".$user->userID; 
		}
		else{
			$filterPermission	= "";
		}		
		
		$queryFill					= str_replace("{filterPermission}", $filterPermission, $queryFill);
		
		
		//
		$dataRecordSet				= $Bd_Model->executeRender($queryFill,null);
		$dataResult["view_config"]	= $companyDataView;
		$dataResult["view_data"]	= $dataRecordSet;
		return $dataResult;
   }
   function getViewBy_DataViewID($user,$componentID,$dataviewID,$callerID,$permission=null,$parameter=null, $targetComponentID = 0,$filterValues = null){
		$Data_View_Model = new Data_View_Model();
		$Company_Data_View_Model = new Company_Data_View_Model();
		$Bd_Model = new Bd_Model();  

       //Obtener la vista por el flavor
       $companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewIDAndFlavor($user->companyID,$dataviewID,$callerID,$componentID,$targetComponentID);
       if(!$companyDataView)
       {
           //Obtener la vista unica
           $companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewID($user->companyID,$dataviewID,$callerID,$componentID);
           if(!$companyDataView)
               return null;
       }

		//EXECUTE 
		$queryFill					= str_replace(array_keys($parameter), array_values ($parameter), $companyDataView->sqlScript);
		
		//Aplicar Filtros y Asignar Variables
		if($permission			== PERMISSION_ALL)	
			$filterPermission	= "";
		else if($permission		== PERMISSION_NONE){
			$filterPermission	= " AND 1 != 1 ";
		}
		else if ($permission	== PERMISSION_BRANCH){
			$filterPermission	= " AND x.createdAt = ".$user->branchID;
		}
		else if ($permission	== PERMISSION_ME){
			$filterPermission	= " AND x.createdBy = ".$user->userID; 
		}
		else{
			$filterPermission	= "";
		}		
		
		$queryFill					= str_replace("{filterPermission}", $filterPermission, $queryFill);
		//Filtros por columna (solo si la pantalla los envia y la vista los tiene configurados)
		$viewFilter					= $this->getViewFilter($queryFill,$companyDataView,$filterValues);
		if($viewFilter)
		$queryFill					= $viewFilter["query"];
	
		$dataRecordSet				= $Bd_Model->executeRender($queryFill,null);
		$dataResult["view_config"]	= $companyDataView;
		$dataResult["view_data"]	= $dataRecordSet;
		$dataResult["view_filter"]	= $viewFilter;
		return $dataResult;
   }
   function getView($user,$componentID = null,$callerID = null,$permission=null,$parameter=null){
		$Data_View_Model = new Data_View_Model();
		$Company_Data_View_Model = new Company_Data_View_Model();
		$Bd_Model = new Bd_Model();  
		
		//Obtener la vista		
		$objListView				= $Data_View_Model->getListBy_CompanyComponentCaller($componentID,$callerID);				
		if(!$objListView)
		return null; 
	
		
		
		//Obtener la vista por company
		$companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewID($user->companyID,$objListView->dataViewID,$callerID,$componentID);
		if(!$companyDataView)
		return null;
	
		
		//EXECUTE 
		$queryFill					= str_replace(array_keys($parameter), array_values ($parameter), $companyDataView->sqlScript);
		
		//Aplicar Filtros y Asignar Variables
		if($permission			== PERMISSION_ALL)	
			$filterPermission	= "";
		else if($permission		== PERMISSION_NONE){
			$filterPermission	= " AND 1 != 1 ";
		}
		else if ($permission	== PERMISSION_BRANCH){
			$filterPermission	= " AND x.createdAt = ".$user->branchID;
		}
		else if ($permission	== PERMISSION_ME){
			$filterPermission	= " AND x.createdBy = ".$user->userID; 
		}
		else{
			$filterPermission	= "";
		}		
		
		$queryFill					= str_replace("{filterPermission}", $filterPermission, $queryFill);		
		$dataRecordSet				= $Bd_Model->executeRender($queryFill,null);
		$dataResult["view_config"]	= $companyDataView;
		$dataResult["view_data"]	= $dataRecordSet;
		return $dataResult;		 
   }   
   function getViewDefault($user,$componentID = null,$callerID = null,$targetComponentID = null,$permission = null,$parameter = null,$filterValues = null){
		$Company_Default_Data_View_Model = new Company_Default_Data_View_Model();
		$Company_Data_View_Model = new Company_Data_View_Model();
		$Bd_Model = new Bd_Model();		
		
		log_message('info', '[getViewDefault] Inicio - companyID: {companyID}, componentID: {componentID}, callerID: {callerID}, targetComponentID: {targetComponentID}, permission: {permission}', [
			'companyID' => $user->companyID,
			'componentID' => $componentID,
			'callerID' => $callerID,
			'targetComponentID' => $targetComponentID,
			'permission' => $permission
		]);
		
		//Obtener la vista por defecto
		$objCompanyDefaultDataView	= $Company_Default_Data_View_Model->get_rowBy_CCCT($user->companyID,$componentID,$callerID,$targetComponentID);
		if(!$objCompanyDefaultDataView){
			log_message('warning', '[getViewDefault] No se encontro vista por defecto para companyID: {companyID}, componentID: {componentID}, callerID: {callerID}, targetComponentID: {targetComponentID}', [
				'companyID' => $user->companyID,
				'componentID' => $componentID,
				'callerID' => $callerID,
				'targetComponentID' => $targetComponentID
			]);
			return null;
		}
		
		log_message('info', '[getViewDefault] Vista por defecto encontrada - dataViewID: {dataViewID}', [
			'dataViewID' => $objCompanyDefaultDataView->dataViewID
		]);
		
		//Obtener la vista por company segun el flavor
		$companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewIDAndFlavor($user->companyID,$objCompanyDefaultDataView->dataViewID,$callerID,$componentID, $targetComponentID );				
		if(!$companyDataView)
		{
			log_message('info', '[getViewDefault] No se encontro vista por flavor, buscando vista general - dataViewID: {dataViewID}', [
				'dataViewID' => $objCompanyDefaultDataView->dataViewID
			]);
			//Obtener la vista por company genral
			$companyDataView			= $Company_Data_View_Model->get_rowBy_companyIDDataViewID($user->companyID,$objCompanyDefaultDataView->dataViewID,$callerID,$componentID);
			if(!$companyDataView){
				log_message('warning', '[getViewDefault] No se encontro vista general para companyID: {companyID}, dataViewID: {dataViewID}', [
					'companyID' => $user->companyID,
					'dataViewID' => $objCompanyDefaultDataView->dataViewID
				]);
				return null;
			}
		}
		
		log_message('info', '[getViewDefault] Vista obtenida correctamente - companyDataViewID: {companyDataViewID}', [
			'companyDataViewID' => $companyDataView->companyDataViewID ?? 'N/A'
		]);
		
		//EXECUTE 
		$queryFill					= str_replace(array_keys($parameter), array_values ($parameter), $companyDataView->sqlScript);
		
		 
		//Aplicar Filtros y Asignar Variables
		if($permission			== PERMISSION_ALL)	
			$filterPermission	= "";
		else if($permission		== PERMISSION_NONE){
			$filterPermission	= " AND 1 != 1 ";
		}
		else if ($permission	== PERMISSION_BRANCH){
			$filterPermission	= " AND x.createdAt = ".$user->branchID;
		}
		else if ($permission	== PERMISSION_ME){
			$filterPermission	= " AND x.createdBy = ".$user->userID;
		}
		else{
			$filterPermission	= "";
		}		
		
		log_message('info', '[getViewDefault] Filtro de permiso aplicado: {filterPermission}', [
			'filterPermission' => $filterPermission ?: '(sin filtro)'
		]);
		
		//Ejecutar Vista.		
		$queryFill	= str_replace("{filterPermission}", $filterPermission, $queryFill);
		
		//Filtros por columna (solo si la pantalla los envia y la vista los tiene configurados)
		$viewFilter					= $this->getViewFilter($queryFill,$companyDataView,$filterValues);
		if($viewFilter)
		$queryFill					= $viewFilter["query"];
	
		$dataRecordSet				= $Bd_Model->executeRender($queryFill,null);

		log_message('info', '[getViewDefault] Consulta ejecutada - registros obtenidos: {count}', [
			'count' => is_array($dataRecordSet) ? count($dataRecordSet) : 0
		]);
		
		$dataResult["view_config"]	= $companyDataView;
		$dataResult["view_data"]	= $dataRecordSet;
		$dataResult["view_filter"]	= $viewFilter;
		return $dataResult;
		
		
   }
   /**
    * Prepara los filtros por columna de una vista. Se configuran en tb_company_dataview.jsonConfiguration:
    *   {"filterLimit":500,"filterColumns":[{"name":"Fecha","type":"date"},{"name":"Tipo","type":"select"}]}
    *   name = columna de la vista; type = text (contiene) | date (un dia, la columna inicia con yyyy-MM-dd) | select (valor exacto)
    *   label = etiqueta (opcional)
    * El filtro se aplica en la base de datos sobre toda la consulta, sin el "limit" final del sqlScript,
    * para encontrar tambien los registros que no aparecen en la lista inicial.
    * @param string $queryFill consulta de la vista con sus parametros y permisos ya aplicados
    * @param object $companyDataView configuracion de la vista
    * @param array|null $filterValues valores digitados [columna => valor]; null = la pantalla no usa filtros
    * @return array|null query, columns, limit y applied; null si no hay filtros configurados
    */
   function getViewFilter($queryFill,$companyDataView,$filterValues){
		if(!is_array($filterValues))
		return null;
		
		//En otras vistas jsonConfiguration no es un JSON de filtros: se ignora
		$config			= json_decode($companyDataView->jsonConfiguration ?? "",true);
		if(!is_array($config) || !is_array($config["filterColumns"] ?? null))
		return null;
		
		$db				= db_connect();
		$Bd_Model		= new Bd_Model();
		$columnsView	= explode(",",($companyDataView->nonVisibleColumns ?? "").",".($companyDataView->visibleColumns ?? ""));
		$columnsView	= array_filter(array_map("trim",$columnsView),"strlen");
		$limit			= max(1,intval($config["filterLimit"] ?? 500));
		
		//Quitar el limit final; el limit maximo conserva el order by dentro de la subconsulta
		$queryBase		= preg_replace('/\blimit\s+\d+(\s*(,|offset)\s*\d+)?\s*;?\s*$/i','',rtrim($queryFill));
		$queryBase		= "(".rtrim($queryBase,"; \t\r\n")."\nlimit 18446744073709551615\n) pmf";
		
		$columns		= [];
		$where			= [];
		foreach($config["filterColumns"] as $column){
			$name		= is_array($column) ? ($column["name"] ?? "") : $column;
			
			//Solo columnas que existen en la vista
			if(!is_string($name) || !in_array($name,$columnsView,true))
			continue;
			
			$type		= is_array($column) ? ($column["type"] ?? "text") : "text";
			$field		= "pmf.`".str_replace("`","",$name)."`";
			$value		= $filterValues[$name] ?? "";
			$value		= is_string($value) ? $value : "";
			$options	= [];
			
			if($type == "select"){
				$options	= $Bd_Model->executeRender("select distinct ".$field." as valor from ".$queryBase." where ".$field." <> '' order by 1",null);
				$options	= array_column($options,"valor");
				if($value !== "")
				$where[]	= $field." = ".$db->escape($value);
			}
			else if($type == "date"){
				$value		= preg_match('/^\d{4}-\d{2}-\d{2}$/',$value) ? $value : "";
				if($value !== "")
				$where[]	= $field." like '".$value."%'";
			}
			else{
				$value		= trim($value);
				if($value !== "")
				$where[]	= $field." like '%".$db->escapeLikeString($value)."%' escape '!'";
			}
			
			$columns[]	= [
				"name"		=> $name,
				"label"		=> is_array($column) ? ($column["label"] ?? $name) : $name,
				"type"		=> $type,
				"value"		=> $value,
				"options"	=> $options
			];
		}
		if(!$columns)
		return null;
		
		//Sin valores digitados se ejecuta la consulta original de la vista
		$query			= $where ? "select pmf.* from ".$queryBase." where ".implode(" and ",$where)." limit ".$limit : $queryFill;
		return ["query" => $query,"columns" => $columns,"limit" => $limit,"applied" => count($where) > 0];
   }
   /**
    * Filtros de la grilla, segun las columnas configuradas en la vista (ver getViewFilter):
    * boton "Filtros" con los filtros aplicados al lado y la modal con los campos.
    * Incluye el boton "Excel", que exporta lo que muestra la grilla (posme-grid.js); sale aunque la vista no tenga filtros.
    * Envia los valores por GET (filtro[columna]) a la misma pantalla.
    * @param array|null $data resultado de getViewDefault o getViewBy_DataViewID
    * @param string $idTable id de la grilla a exportar
    * @return string html
    */
   function renderFilterBar($data,$idTable = "ListView"){
		$excel		= "<button type='button' class='btn btn-default pm-grid-excel' data-table='".$idTable."' data-file=\"".esc($data["view_config"]->name ?? "Lista","attr")."\">";
		$excel		.= "<i class='icon16 i-file-excel'></i> Excel</button>";
		
		$filter		= $data["view_filter"] ?? null;
		if(!$filter)
		return "<div class='pv2 pm-grid-filterbar'><div class='pm-grid-filterbar-actions'>".$excel."</div></div>";
		
		$fields		= "";
		$chips		= "";
		$values		= array_filter(array_column($filter["columns"],"value","name"),"strlen");
		foreach($filter["columns"] as $index => $column){
			$id		= "pmGridFilter".$index;
			$name	= "filtro[".$column["name"]."]";
			$fields	.= "<div class='pm-grid-filter".($column["value"] !== "" ? " is-active" : "")."'>";
			$fields	.= "<label class='pv2-label' for='".$id."'>".esc($column["label"])."</label>";
			if($column["type"] == "select"){
				$fields	.= "<select class='form-control' id='".$id."' name=\"".esc($name,"attr")."\">";
				$fields	.= "<option value=''>Todos</option>";
				//Conservar el valor filtrado aunque ya no este en los datos
				$options	= $column["options"];
				if($column["value"] !== "" && !in_array($column["value"],$options))
				$options[]	= $column["value"];
				foreach($options as $option){
					$selected	= (string)$option === $column["value"] ? " selected" : "";
					$fields		.= "<option value=\"".esc($option,"attr")."\"".$selected.">".esc($option)."</option>";
				}
				$fields	.= "</select>";
			}
			else{
				$type	= $column["type"] == "date" ? "date" : "text";
				$fields	.= "<input type='".$type."' class='form-control' id='".$id."' name=\"".esc($name,"attr")."\" value=\"".esc($column["value"],"attr")."\">";
			}
			$fields	.= "</div>";
			
			//Filtro aplicado: al tocarlo se quita solo ese
			if(isset($values[$column["name"]])){
				$url	= "?".http_build_query(["filtro" => array_diff_key($values,[$column["name"] => ""])]);
				$chips	.= "<a class='pm-grid-filter-chip' href=\"".esc($url)."\" title='Quitar este filtro'>";
				$chips	.= "<span>".esc($column["label"]).": <b>".esc($column["value"])."</b></span><i>&times;</i></a>";
			}
		}
		
		$count		= count($values);
		$html		= "<div class='pv2 pm-grid-filterbar'><div class='pm-grid-filterbar-actions'>";
		$html		.= "<button type='button' class='btn ".($count ? "btn-primary" : "btn-default")."' data-toggle='modal' data-target='#pmGridFilterModal'>";
		$html		.= "<i class='icon16 i-filter'></i> Filtros".($count ? " (".$count.")" : "")."</button>".$excel."</div>";
		$html		.= $chips;
		if($count)
		$html		.= "<a class='pm-grid-filter-clear' href='?'>Limpiar</a>";
		if($count && count($data["view_data"]) >= $filter["limit"])
		$html		.= "<p class='pv2-help'>Se muestran los primeros ".$filter["limit"]." registros. Agregue otro filtro para ver menos.</p>";
		$html		.= "</div>";
		
		$html		.= "<div class='modal fade pm-grid-filter-modal' id='pmGridFilterModal' tabindex='-1' role='dialog' aria-labelledby='pmGridFilterTitle' aria-hidden='true'>";
		$html		.= "<div class='modal-dialog'><form method='get' class='modal-content pv2' autocomplete='off'>";
		$html		.= "<div class='modal-header'><span class='pm-grid-filter-icon'><i class='icon20 i-filter'></i></span>";
		$html		.= "<div class='pm-grid-filter-heading'><h4 class='modal-title' id='pmGridFilterTitle'>Filtrar la lista</h4><p>Llene uno o varios campos</p></div>";
		$html		.= "<button type='button' class='close' data-dismiss='modal' aria-label='Cerrar'>&times;</button></div>";
		$html		.= "<div class='modal-body'>".$fields."</div>";
		$html		.= "<div class='modal-footer'>";
		$html		.= $count ? "<a href='?' class='btn btn-default'>Limpiar</a>" : "<button type='button' class='btn btn-default' data-dismiss='modal'>Cancelar</button>";
		$html		.= "<button type='submit' class='btn btn-primary'><i class='icon16 i-search-2'></i> Filtrar</button>";
		$html		.= "</div></form></div></div>";
		return $html;
   }
   //Estilo moderno y responsive de las grillas (table.pm-grid): CSS y JS compartidos.
   //Rendimiento: en las grillas concatenar con ".=" ($x = $x."..." copia todo el HTML en cada celda: 2500 filas = 5 s)
   //Va con cada grilla (el navegador los cachea y posme-grid.js se inicializa una sola vez)
   function renderGreedAssets(){
		return "<link href='".APP_URL_RESOURCE_CSS_JS."/resource/css/posme-grid.css?v=5' rel='stylesheet' />".
			   "<script src='".APP_URL_RESOURCE_CSS_JS."/resource/js/posme-grid.js?v=5'></script>";
   }
   function renderGreed($data,$idTable = null,$functionSelected = NULL,$displayLength = 350,$formatAjax = false,$parameterAjax=null){
		
		$table = "";
		$table .= "<table  id='".$idTable."' cellpadding='0' cellspacing='0' border='0' class='table table-striped table-bordered table-hover pm-grid' style='display:none' >";
			//crear el encabezado
			$table .= "<thead>";
			$table .= "<tr>";
			$summaryColumns	= explode(",",$data["view_config"]->summaryColumns ?? "");
			$formatColumns	= explode(",",$data["view_config"]->formatColumns ?? "");
			
			$cabezera1	= explode(",",$data["view_config"]->nonVisibleColumns ?? "");
			$cabezera2	= explode(",",$data["view_config"]->visibleColumns ?? "");
			$cabezera3	= array_merge($cabezera1 , $cabezera2);	
			
			
			$agregarLineaSuma 		= false;
			$agregarLineaSumaRow	= $summaryColumns;			
			foreach($agregarLineaSumaRow as $key => $value){
				
				if($value == "true")
				{
					$agregarLineaSumaRow[$key] = 0;					
				}
				else if ($key == 0)
				{
					$agregarLineaSumaRow[$key] = "-TOTAL-";
				}
				else
				{
					$agregarLineaSumaRow[$key] = "-TOTAL-";				
				}
			}
			
			foreach($cabezera3 AS $fieldDisplay){			
				$table .= "<th>";
				$table .= $fieldDisplay;
				$table .= "</th>";
				
			}
			$table .= "</tr>";
			$table .= "</thead>";
			
			
			//crear cuerpo
			$table = $table;
			$body  = "";
			foreach($data["view_data"] AS $row_)
			{		

				$body .= "<tr>";
				foreach($cabezera3 AS $key => $fieldDisplay)
				{	
					
					$sumaryColumn = "";
					$formatColumn = "";
					
					
					if( count( $summaryColumns ) > 1)
					{
						$sumaryColumn = $summaryColumns[$key];
						if($sumaryColumn == "true")
						{
							$agregarLineaSuma = true;
						}
					}
				
					if( count ($formatColumns ) > 1 )
					{
						$formatColumn = $formatColumns[$key];
					}
					
					
					if($formatColumn != "")
					{
						$body 						.= "<td style='".$formatColumn."'>";
						$body 						.= ($row_[$fieldDisplay]);
						$body 						.= "</td>";
						
						if( $agregarLineaSuma == true && $sumaryColumn == "true")
						$agregarLineaSumaRow[$key] 	= $agregarLineaSumaRow[$key] + $row_[$fieldDisplay];
					}
					else
					{
						$body 						.= "<td>";
						$body 						.= ($row_[$fieldDisplay]);
						$body 						.= "</td>";
						
						
						
						if( $agregarLineaSuma == true && $sumaryColumn == "true")
						$agregarLineaSumaRow[$key] 	= $agregarLineaSumaRow[$key] + $row_[$fieldDisplay];
					}
					
					
					
				}
				$body .= "</tr>";
			}
			
			//agregar el totale
			$rowSummary = "<tr class='pm-grid-total'>";
			if($agregarLineaSuma == true)
			{
				foreach($cabezera3 AS $key => $fieldDisplay)
				{	
					
					
					$formatColumn = "";
					if( count ($formatColumns ) > 1 )
					$formatColumn = $formatColumns[$key];					
					
					
					if($formatColumn != "")
					{
						$rowSummary 						= $rowSummary."<td style='".$formatColumn."'>";
						$rowSummary 						= $rowSummary.($agregarLineaSumaRow[$key]);
						$rowSummary 						= $rowSummary."</td>";
						
						
					}
					else
					{
						$rowSummary 						= $rowSummary."<td>";
						$rowSummary 						= $rowSummary.($agregarLineaSumaRow[$key]);
						$rowSummary 						= $rowSummary."</td>";						
						
					}
					
					
					
				}
			}
			$rowSummary = $rowSummary."</tr>";
			if($rowSummary == "<tr class='pm-grid-total'></tr>")
			$rowSummary  = "";
		
			$table .= "<tbody>".$rowSummary.$body."</tbody>";
		
		$table .= "</table>";
		
		 
		//Render JS
		$js					= "
		<script>
			var objTable".$idTable.";
			var objRowTable".$idTable.";	
					
			$(document).ready(function() {
						$('#".$idTable."').dataTable({
							'Dom'				: \"<'row'<'col-lg-6'l><'col-lg-6'f>r>t<'row'<'col-lg-6'i><'col-lg-6'p>>\",
							
							/*
							'sScrollY'			: '200px',
							'bPaginate'			: false,
							'bAutoWidth'		: false,
							*/
							
							'sPaginationType'	: 'bootstrap',							
							'bJQueryUI'			: false,
							'bAutoWidth'		: false,							
							'iDisplayLength'	: ".$displayLength.",							
							'oLanguage'	: {
								'sSearch'		: '<span>Filtro:</span> _INPUT_',
								'sLengthMenu'	: '<span>_MENU_ elementos</span>',
								//'sLengthMenu'	: '',
								'oPaginate'		: { 'sFirst': 'First', 'sLast': 'Last' }
							}
						});
						
						
						objTable".$idTable." = $('#".$idTable."').dataTable( ); 
		
						//Combo de registros por pagina nativo, sin uniform (estilo en posme-select-native.css)
						$('.dataTables_paginate > ul').addClass('pagination');		
						$($('#".$idTable."_filter').find('input')[0]).val('');						
						$($('#".$idTable."_filter').find('input')[0]).attr('autocomplete', 'off');
						
						
						";
						
						foreach($cabezera1 AS $field ){
							$i		= array_search($field, $cabezera3);
							$temp	= "objTable".$idTable.".fnSetColumnVis(".$i.",false); ";
							$js		= $js.$temp; 
							
						}
						
						$js	= $js."	 					
						$(document).on('click','#".$idTable." tr',function(event){ objRowTable".$idTable." = this; ".$functionSelected."(this,event);});  
						$('#".$idTable."').css('display','table');
						";
						
						if($parameterAjax)
						{
							if(array_key_exists('{fnCallback}', $parameterAjax))
							{
								$js	= $js."	
								//dos clic
								$(document).on('dblclick','#".$idTable." tr',function(){								
									var data		    = [];	
									let findQuantity    = $(this).find('.quantity_inline');
									//obtener valores de cantidad si existe input o select
									if (findQuantity.length > 0) 
									{
										//Combo nativo o input: el control real es el primer select/input con la clase
										let findControl     = findQuantity.filter('select,input').first();
										let index           = findControl.data('index');
										let cantidad        = parseFloat(findControl.is('select') ? findControl.find('option:selected').text() : findControl.val());

										if(index > 0 )
										{
											if (cantidad !== null && cantidad !== undefined && cantidad !== '') {
												objTable".$idTable.".fnUpdate(cantidad, objRowTable".$idTable.", index);
											} 
										}
									}
									var idata		= objTable".$idTable.".fnGetData(this);						    	
									data.push(idata);
									window.opener.".$parameterAjax["{fnCallback}"]."(data); 
								});
								";
							}
						}
						
						if($parameterAjax)
						{
							if(array_key_exists('{fnCallback}', $parameterAjax))
							{
								$js	= $js."	
								$(document).on('dblclick','.td_interno ',function(){						
									var data		    = [];
									var firstTableRow   = $(this).closest('table').parent().parent();
									let findQuantity    = firstTableRow.find('.quantity_inline');
									//obtener valores de cantidad si existe input o select
									if (findQuantity.length > 0) {
										//Combo nativo o input: el control real es el primer select/input con la clase
										let findControl     = findQuantity.filter('select,input').first();
										let index           = findControl.data('index');
										let cantidad        = parseFloat(findControl.is('select') ? findControl.find('option:selected').text() : findControl.val());

										if(index > 0 )
										{
											if (cantidad !== null && cantidad !== undefined && cantidad !== '') {
												objTable".$idTable.".fnUpdate(cantidad, firstTableRow[0], index);
											}
										}								
									}                           
									var idata		    = objTableListView.fnGetData(firstTableRow[0]);
									data.push(idata);
									window.opener.".$parameterAjax["{fnCallback}"]."(data); 
								});
								";
							}
						}
						
						$js	= $js."	
			});							
		</script>";
		
		//Resultado
		$resultGreed		=	$this->renderGreedAssets().$table;
		$resultGreedMoreJS	=   $resultGreed.$js;
		return $resultGreedMoreJS;
		
   }

    function renderGreedJson($data, $idTable = null, $functionSelected = NULL, $displayLength = 350)
    {
        // Crear el HTML para la tabla
        $table = "<table id='" . $idTable . "' class='table table-striped table-bordered table-hover pm-grid'>";

        // Crear el encabezado
        $table .= "<thead><tr>";
        $summaryColumns = explode(",", $data["view_config"]->summaryColumns ?? "");
        $formatColumns = explode(",", $data["view_config"]->formatColumns ?? "");
        $cabezera1 = explode(",", $data["view_config"]->nonVisibleColumns ?? "");
        $cabezera2 = explode(",", $data["view_config"]->visibleColumns ?? "");
        $cabezera3 = array_merge($cabezera1, $cabezera2);

        foreach ($cabezera3 as $fieldDisplay) {
            $table .= "<th>" . $fieldDisplay . "</th>";
        }

        $table .= "</tr></thead>";
        // Cuerpo de la tabla vacío inicialmente (DataTables se encargará de llenarlo con AJAX)
        $table .= "<tbody></tbody>";
        $table .= "</table>";

        // Script JS para inicializar DataTable con AJAX
        $js = "
        <script>
        $(document).ready(function() {
            var table = new DataTable('#" . $idTable . "', {
                'data': " . json_encode($data["view_data"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ",
                'columns': [
                    " . implode(",", array_map(function ($field) {
                return "{ 'data': '$field' }";
            }, $cabezera3)) . "
                ],
            });
            objTable" . $idTable . " = table;
            // DataTables 2.x: el evento draw puede no burbujear al document, se refresca el estilo pm-grid aqui
            table.on('draw', function(){ if(window.pmGrid && window.pmGrid.refrescar){ window.pmGrid.refrescar(); } });
            // Configuración para manejar los eventos de clic
            $('#" . $idTable . "').on('click', 'tr', function(event) {
                " . $functionSelected . "(this, event);
            });";

        foreach ($cabezera1 as $field) {
            $i = array_search($field, $cabezera3);
            $temp = "table.column($i).visible(false, false);";
            $js = $js . $temp;

        }

        $js .= "table.columns.adjust().draw(false);";
        $js .= "
                $(document).on('click','#" . $idTable . " tr',function(event){ objRowTable" . $idTable . " = this; " . $functionSelected . "(this,event);});  
                $('#" . $idTable . "').css('display','table');
            });
        </script>";

        // Devuelve el HTML y JS generados (con los assets de pm-grid, igual que renderGreed)
        return $this->renderGreedAssets() . $table . $js;
    }
   function renderGreedMobile($data,$idTable = null,$functionSelected = NULL,$displayLength = 350){
		
		$table = "";
		$table .= "<table  id='".$idTable."' cellpadding='0' cellspacing='0' border='0' class='table table-striped table-bordered table-hover pm-grid' style='display:none' >";
			//crear el encabezado
			$table .= "<thead>";
			$table .= "<tr>";
			$summaryColumns	= explode(",",$data["view_config"]->summaryColumns ?? "");
			$formatColumns	= explode(",",$data["view_config"]->formatColumns ?? "");
			
			$cabezera1	= explode(",",$data["view_config"]->nonVisibleColumns ?? "");
			$cabezera2	= explode(",",$data["view_config"]->visibleColumns ?? "");
			$cabezera3	= array_merge($cabezera1 , $cabezera2);	
			
			
			$agregarLineaSuma 		= false;
			$agregarLineaSumaRow	= $summaryColumns;			
			foreach($agregarLineaSumaRow as $key => $value){
				
				if($value == "true")
				{
					$agregarLineaSumaRow[$key] = 0;					
				}
				else if ($key == 0)
				{
					$agregarLineaSumaRow[$key] = "-TOTAL-";
				}
				else
				{
					$agregarLineaSumaRow[$key] = "-TOTAL-";				
				}
			}
			
			foreach($cabezera3 AS $fieldDisplay){			
				$table .= "<th>";
				$table .= $fieldDisplay;
				$table .= "</th>";
				
			}
			$table .= "</tr>";
			$table .= "</thead>";
			
			
			//crear cuerpo
			$table = $table;
			$body  = "";
			foreach($data["view_data"] AS $row_)
			{		

				$body .= "<tr>";
				foreach($cabezera3 AS $key => $fieldDisplay)
				{	
					
					$sumaryColumn = "";
					$formatColumn = "";
					
					
					if( count( $summaryColumns ) > 1)
					{
						$sumaryColumn = $summaryColumns[$key];
						if($sumaryColumn == "true")
						{
							$agregarLineaSuma = true;
						}
					}
				
					if( count ($formatColumns ) > 1 )
					{
						$formatColumn = $formatColumns[$key];
					}
					
					
					if($formatColumn != "")
					{
						$body 						.= "<td style='".$formatColumn."'>";
						$body 						.= ($row_[$fieldDisplay]);
						$body 						.= "</td>";
						
						if( $agregarLineaSuma == true && $sumaryColumn == "true")
						$agregarLineaSumaRow[$key] 	= $agregarLineaSumaRow[$key] + $row_[$fieldDisplay];
					}
					else
					{
						$body 						.= "<td>";
						$body 						.= ($row_[$fieldDisplay]);
						$body 						.= "</td>";
						
						
						
						if( $agregarLineaSuma == true && $sumaryColumn == "true")
						$agregarLineaSumaRow[$key] 	= $agregarLineaSumaRow[$key] + $row_[$fieldDisplay];
					}
					
					
					
				}
				$body .= "</tr>";
			}
			
			//agregar el totale
			$rowSummary = "<tr class='pm-grid-total'>";
			if($agregarLineaSuma == true)
			{
				foreach($cabezera3 AS $key => $fieldDisplay)
				{	
					
					
					$formatColumn = "";
					if( count ($formatColumns ) > 1 )
					$formatColumn = $formatColumns[$key];					
					
					
					if($formatColumn != "")
					{
						$rowSummary 						= $rowSummary."<td style='".$formatColumn."'>";
						$rowSummary 						= $rowSummary.($agregarLineaSumaRow[$key]);
						$rowSummary 						= $rowSummary."</td>";
						
						
					}
					else
					{
						$rowSummary 						= $rowSummary."<td>";
						$rowSummary 						= $rowSummary.($agregarLineaSumaRow[$key]);
						$rowSummary 						= $rowSummary."</td>";						
						
					}
					
					
					
				}
			}
			$rowSummary = $rowSummary."</tr>";
			if($rowSummary == "<tr class='pm-grid-total'></tr>")
			$rowSummary  = "";
		
			$table .= "<tbody>".$rowSummary.$body."</tbody>";
		
		$table .= "</table>";
		
		 
		//Render JS
		$js					= "
		<script>
			var objTable".$idTable.";
			var objRowTable".$idTable.";	
					
			$(document).ready(function() {
						$('#".$idTable."').dataTable({
							'Dom'				: \"<'row'<'col-lg-6'l><'col-lg-6'f>r>t<'row'<'col-lg-6'i><'col-lg-6'p>>\",
							'sPaginationType'	: 'bootstrap',
							'bJQueryUI'			: false,
							'bAutoWidth'		: false,							
							'iDisplayLength'	: ".$displayLength.",							
							'oLanguage'	: {
								'sSearch'		: '<span>Filtro:</span> _INPUT_',
								'sLengthMenu'	: '<span>_MENU_ elementos</span>',
								'oPaginate'		: { 'sFirst': 'First', 'sLast': 'Last' }
							}
						});
						
						objTable".$idTable." = $('#".$idTable."').dataTable( ); 
		
						//Combo de registros por pagina nativo, sin uniform (estilo en posme-select-native.css)
						$('.dataTables_paginate > ul').addClass('pagination');						
						";
						
						foreach($cabezera1 AS $field ){
							$i		= array_search($field, $cabezera3);
							$temp	= "objTable".$idTable.".fnSetColumnVis(".$i.",false); ";
							$js		= $js.$temp; 
							
						}
						
						$js	= $js."	 					
						$(document).on('click','#".$idTable." tr',function(event){ objRowTable".$idTable." = this; ".$functionSelected."(this,event);});  
						$('#".$idTable."').css('display','table');
			});							
		</script>";
		
		//Resultado
		$resultGreed		=	$this->renderGreedAssets().$table;
		$resultGreedMoreJS	=   $resultGreed.$js;
		return $resultGreedMoreJS;
		
   }
   
   function renderGreedWithHtmlInFild($data,$idTable = null,$functionSelected = NULL,$displayLength = 350){
		$table = "";
		$table .= "<table  id='".$idTable."' cellpadding='0' cellspacing='0' border='0' class='table table-striped table-bordered table-hover pm-grid' style='display:none' >";
			//crear el encabezado
			$table .= "<thead>";
			$table .= "<tr>";
			$cabezera1	= explode(",",$data["view_config"]->nonVisibleColumns ?? "");
			$cabezera2	= explode(",",$data["view_config"]->visibleColumns ?? "");
			$cabezera3	= array_merge($cabezera1 , $cabezera2);				
			
			
			foreach($cabezera3 AS $fieldDisplay){			
				$table .= "<th>";
				$table .= $fieldDisplay;
				$table .= "</th>";
				
			}
			$table .= "</tr>";
			$table .= "</thead>";
			
			
			//crear cuerpo
			$table .= "<tbody>";
			foreach($data["view_data"] AS $row_){		
			
				$table .= "<tr>";
				foreach($cabezera3 AS $fieldDisplay){

					
					$table .= "<td>";
					$table .= ($row_[$fieldDisplay]);
					$table .= "</td>";
					
				}
				$table .= "</tr>";
			}
			$table .= "</tbody>";
		
		$table .= "</table>";
		
	 
	
		//Render JS
		$js					= "
		<script>
			var objTable".$idTable.";
			var objRowTable".$idTable.";	
					
			$(document).ready(function() {
						$('#".$idTable."').dataTable({
							'Dom'				: \"<'row'<'col-lg-6'l><'col-lg-6'f>r>t<'row'<'col-lg-6'i><'col-lg-6'p>>\",
							'sPaginationType'	: 'bootstrap',
							'bJQueryUI'			: false,
							'bAutoWidth'		: false,							
							'iDisplayLength'	: ".$displayLength.",							
							'oLanguage'	: {
								'sSearch'		: '<span>Filtro:</span> _INPUT_',
								'sLengthMenu'	: '<span>_MENU_ elementos</span>',
								'oPaginate'		: { 'sFirst': 'First', 'sLast': 'Last' }
							}
						});
						
						objTable".$idTable." = $('#".$idTable."').dataTable( ); 
		
						//Combo de registros por pagina nativo, sin uniform (estilo en posme-select-native.css)
						$('.dataTables_paginate > ul').addClass('pagination');	
						$($('#".$idTable."_filter').find('input')[0]).val('');
						$($('#".$idTable."_filter').find('input')[0]).attr('autocomplete', 'off');
						
						";
						
						foreach($cabezera1 AS $field ){
							$i		= array_search($field, $cabezera3);
							$temp	= "objTable".$idTable.".fnSetColumnVis(".$i.",false); ";
							$js		= $js.$temp; 
							
						}
						
						$js	= $js."	 					
						$(document).on('click','#".$idTable." tr',function(event){ objRowTable".$idTable." = this; ".$functionSelected."(this,event);});  
						$('#".$idTable."').css('display','table');
			});							
		</script>";
		
		
		 
		
		
		$resultGreed		=	$this->renderGreedAssets().$table;
		$resultGreedMoreJS	=   $resultGreed.$js;
		return $resultGreedMoreJS;
	
	}
	function renderGreedWithHtmlInFildMobile($data,$idTable = null,$functionSelected = NULL,$displayLength = 350){
		
		$table = "";
		$table .= "<table  id='".$idTable."'    cellpadding='0' cellspacing='0' border='0' class='table table-striped table-bordered table-hover pm-grid' style='display:none' >";
			//crear el encabezado
			$table .= "<thead>";
			$table .= "<tr>";
			$cabezera1	= explode(",",$data["view_config"]->nonVisibleColumns ?? "");
			$cabezera2	= explode(",",$data["view_config"]->visibleColumns ?? "");
			$cabezera3	= array_merge($cabezera1 , $cabezera2);				
			
			
			foreach($cabezera3 AS $fieldDisplay){			
				$table .= "<th>";
				$table .= $fieldDisplay;
				$table .= "</th>";
				
			}
			$table .= "</tr>";
			$table .= "</thead>";
			
			
			//crear cuerpo
			$table .= "<tbody>";
			foreach($data["view_data"] AS $row_){		
			
				$table .= "<tr>";
				foreach($cabezera3 AS $fieldDisplay){

					
					$table .= "<td>";
					$table .= ($row_[$fieldDisplay]);
					$table .= "</td>";
					
				}
				$table .= "</tr>";
			}
			$table .= "</tbody>";
		
		$table .= "</table>";
		
	 
	
		//Render JS
		$js					= "
		<script>
			var objTable".$idTable.";
			var objRowTable".$idTable.";	
					
			$(document).ready(function() {
						$('#".$idTable."').dataTable({
							'Dom'				: '',
							'sPaginationType'	: 'bootstrap',
							'bJQueryUI'			: false,
							'bAutoWidth'		: true,							
							'iDisplayLength'	: ".$displayLength.",							
							'oLanguage'	: {
								'sSearch'		: '<span>Filtro:</span> _INPUT_',
								'sLengthMenu'	: '<span>_MENU_ elementos</span>',
								'oPaginate'		: { 'sFirst': 'First', 'sLast': 'Last' }
							}
						});
						
						objTable".$idTable." = $('#".$idTable."').dataTable( ); 
		
						//Combo de registros por pagina nativo, sin uniform (estilo en posme-select-native.css)
						$('.dataTables_paginate > ul').addClass('pagination');						
						";
						
						foreach($cabezera1 AS $field ){
							$i		= array_search($field, $cabezera3);
							$temp	= "objTable".$idTable.".fnSetColumnVis(".$i.",false); ";
							$js		= $js.$temp; 
							
						}
						
						$js	= $js."	 					
						$(document).on('click','#".$idTable." tr',function(event){ objRowTable".$idTable." = this; ".$functionSelected."(this,event);});  
						$('#".$idTable."').css('display','table');
						$('#".$idTable."').css('display','table');
						$('#".$idTable."').css('width','100%');
			});							
		</script>";
		
		
		 
		
		
		$resultGreed		=	$this->renderGreedAssets().$table;
		$resultGreedMoreJS	=   $resultGreed.$js;
		return $resultGreedMoreJS;
	
	}
	function renderGreedPaginate($data,$idTable = null,$functionSelected = NULL,$displayLength = 350,$formatAjax = false,$parameterAjax=null)
	{
	
		///////////////////
		///////////////////
		//CREAR TABLA
		////////////////////////////////////////////////////////////////////////////
		////////////////////////////////////////////////////////////////////////////		
		////////////////////////////////////////////////////////////////////////////
		
		$table = "";
		$table .= "<table  id='".$idTable."' cellpadding='0' cellspacing='0' border='0' class='table table-striped table-bordered table-hover' style='display:none' >";
			//crear el encabezado
			$table .= "<thead>";
			$table .= "<tr>";
			$summaryColumns			= explode(",",$data["view_config"]->summaryColumns ?? "");
			$formatColumns			= explode(",",$data["view_config"]->formatColumns ?? "");
			$formatColumnsHeader	= explode(",",$data["view_config"]->formatColumnsHeader ?? "");
			
			$cabezera1	= explode(",",$data["view_config"]->nonVisibleColumns ?? "");
			$cabezera2	= explode(",",$data["view_config"]->visibleColumns ?? "");
			$cabezera3	= array_merge($cabezera1 , $cabezera2);	
			
			
			$agregarLineaSuma 		= false;
			$agregarLineaSumaRow	= $summaryColumns;			
			foreach($agregarLineaSumaRow as $key => $value){
				
				if($value == "true")
				{
					$agregarLineaSumaRow[$key] = 0;					
				}
				else if ($key == 0)
				{
					$agregarLineaSumaRow[$key] = "-TOTAL-";
				}
				else
				{
					$agregarLineaSumaRow[$key] = "-TOTAL-";				
				}
			}
			
			$counterColumnHeader = 0;
			foreach($cabezera3 AS $fieldDisplay){	

				$formatColumn = "";
				if( count ($formatColumnsHeader ) > 1 )
				$formatColumn = $formatColumnsHeader[$counterColumnHeader];		
				
				$table .= "<th style='".$formatColumn."'>";
				$table .= $fieldDisplay;
				$table .= "</th>";
				$counterColumnHeader++;
				
			}
			$table .= "</tr>";
			$table .= "</thead>";
			
			
			//crear cuerpo
			$table = $table;
			$body  = "";
			foreach($data["view_data"] AS $row_)
			{		

				$body .= "<tr>";
				foreach($cabezera3 AS $key => $fieldDisplay)
				{	
					
					$sumaryColumn = "";
					$formatColumn = "";
					
					
					if( count( $summaryColumns ) > 1)
					{
						$sumaryColumn = $summaryColumns[$key];
						if($sumaryColumn == "true")
						{
							$agregarLineaSuma = true;
						}
					}
				
					if( count ($formatColumns ) > 1 )
					{
						$formatColumn = $formatColumns[$key];
					}
					
					
					if($formatColumn != "")
					{
						$body 						.= "<td style='".$formatColumn."'>";
						$body 						.= ($row_[$fieldDisplay]);
						$body 						.= "</td>";
						
						if( $agregarLineaSuma == true && $sumaryColumn == "true")
						$agregarLineaSumaRow[$key] 	= $agregarLineaSumaRow[$key] + $row_[$fieldDisplay];
					}
					else
					{
						$body 						.= "<td>";
						$body 						.= ($row_[$fieldDisplay]);
						$body 						.= "</td>";
						
						
						
						if( $agregarLineaSuma == true && $sumaryColumn == "true")
						$agregarLineaSumaRow[$key] 	= $agregarLineaSumaRow[$key] + $row_[$fieldDisplay];
					}
					
					
					
				}
				$body .= "</tr>";
			}
			
			//agregar el totale
			$rowSummary = "<tr>";
			if($agregarLineaSuma == true)
			{
				foreach($cabezera3 AS $key => $fieldDisplay)
				{	
					
					
					$formatColumn = "";
					if( count ($formatColumns ) > 1 )
					$formatColumn = $formatColumns[$key];					
					
					
					if($formatColumn != "")
					{
						$rowSummary 						= $rowSummary."<td style='".$formatColumn."'>";
						$rowSummary 						= $rowSummary.($agregarLineaSumaRow[$key]);
						$rowSummary 						= $rowSummary."</td>";
						
						
					}
					else
					{
						$rowSummary 						= $rowSummary."<td>";
						$rowSummary 						= $rowSummary.($agregarLineaSumaRow[$key]);
						$rowSummary 						= $rowSummary."</td>";						
						
					}
					
					
					
				}
			}
			$rowSummary = $rowSummary."</tr>";
			if($rowSummary == "<tr></tr>")
			$rowSummary  = "";
		
			$table .= "<tbody>".$rowSummary.$body."</tbody>";
		
		$table .= "</table>";
		
		
		
		///////////////////
		///////////////////
		//CREAR SCRIPT JS DE TABLA
		////////////////////////////////////////////////////////////////////////////
		////////////////////////////////////////////////////////////////////////////		
		////////////////////////////////////////////////////////////////////////////
		 
		//Render JS
		$js					= "
		<script>
			var objTable".$idTable.";
			var objRowTable".$idTable.";	
			var objUseMobile = '".$parameterAjax["{useMobile}"]."';
					
			$(document).ready(function() {
						$('#".$idTable."').dataTable({
							
								
							//'bPaginate'		: varParameterScrollDelModalDeSeleccionProducto == 'false' ? true : false,
							//'bFilter'			: false,
							//'bSort'			: false,
							//'bInfo'			: false,
							//'iDisplayLength'	: varParameterCantidadItemPoup, //esta linea proboca que el boton siguiente no funcione...			
							//'aaData'			: dataSourceProductos,
							//'bProcessing'		: true,					
							//'bServerSide'		: true,
							//'sAjaxSource'		:'',
							//'fnServerParams': function ( aoData ) {
							//				aoData.push( 
							//					{ 'name': 'warehouseID', 'value': $('#txtWarehouseID').val() }, 
							//					{ 'name': 'typePriceID', 'value': $('#txtTypePriceID').val() },
							//					{ 'name': 'currencyID', 'value': $('#txtCurrencyID').val() },
							//				);
							//},
							//
							//
							//'fnDrawCallback': function( oSettings ) {
							//		$(document).on('click','#table_list_productos tr',function(event){ 			
							//			objRowTableProductosSearch = this; 
							//			fnTableSelectedRow(this,event);
							//		});  
							//		
							//		if(varUseMobile != '1')
							//		{
							//			$($('#table_list_productos_filter').find('input')[0]).focus(); 
							//		}	
							//		
							//},
							
							//'aoColumnDefs': [ 
							//		{
							//		'aTargets'		: [ 7 ],//Descripcion
							//		'bVisible'		: (varUseMobile == '1' ? false : true),
							//		'mData':		'Descripcion',
							//		'mRender'		: function ( data, type, full ) {
							//			if(varParameterMostrarImagenEnSeleccion == 'true')
							//			{
							//				var src = varBaseUrl+'/resource/file_company/company_2/component_33/component_item_'+full[0]+'/preventa.jpg';
							//				return ''+
							//					' <button type='button' class='btn btn-primary img_row' data-src=''+src+''>Ver imagen</button><br>'+
							//					'<img class='img-thumbnail ' style='width:225px;height:120px' src=''+src+'' />'+
							//					'';
							//			}
							//			else
							//			{
							//				return ''+data;
							//			}
							//		}
							//	},
							//]
								
							
							
							'Dom'				: \"<'row'<'col-lg-6'l><'col-lg-6'f>r>t<'row'<'col-lg-6'i><'col-lg-6'p>>\",
							'sPaginationType'	: 'bootstrap',							
							'bJQueryUI'			: false,
							'bAutoWidth'		: false,
							'iDisplayLength'	: ".$displayLength.",
							'aaSorting'			: [], //Respetar el ORDER BY de la consulta (sin esto DataTables ordena asc por la columna 0)
							'oLanguage'	: {
								'sSearch'		: '<span>Filtro:</span> _INPUT_   ',
								//'sLengthMenu'	: '<span>_MENU_ elementos</span>',
								'sLengthMenu'	: '',
								//'oPaginate'	: { 'sFirst': 'First', 'sLast': 'Last' }
								'oPaginate' 	: ''
								//'sInfo'		: '_START_ de _END_ total _TOTAL_'
							}
							
						});
						
						
						objTable".$idTable." = $('#".$idTable."').dataTable( ); 
		
						//Combo de registros por pagina nativo, sin uniform (estilo en posme-select-native.css)
						$('.dataTables_paginate > ul').addClass('pagination');		
						$('.dataTables_paginate > ul').addClass('hidden');	
						$('.dataTables_info').remove();				
						debugger;			
						$('.dataTables_filter').find('input').val('".$parameterAjax["{sSearchDB}"]."'.replaceAll('%', ' ' ) );
						 
						";
						
						foreach($cabezera1 AS $field ){
							$i		= array_search($field, $cabezera3);
							$temp	= "objTable".$idTable.".fnSetColumnVis(".$i.",false); ";
							$js		= $js.$temp; 
							
						}
						
						$js	= $js."	 	
						//un clic
						$(document).on('click','#".$idTable." tr',function(event){ 
							objRowTable".$idTable." = this; 
							".$functionSelected."(this,event);
						});  
						
						//dos clic
						$(document).on('dblclick','#".$idTable." tr',function(){								
							var data		    = [];	
							let findQuantity    = $(this).find('.quantity_inline');
							//obtener valores de cantidad si existe input o select
							if (findQuantity.length > 0) 
							{
                                //Combo nativo o input: el control real es el primer select/input con la clase
                                let findControl     = findQuantity.filter('select,input').first();
                                let index           = findControl.data('index');
                                let cantidad        = parseFloat(findControl.is('select') ? findControl.find('option:selected').text() : findControl.val());

								if(index > 0 )
								{
									if (cantidad !== null && cantidad !== undefined && cantidad !== '') {
										objTable".$idTable.".fnUpdate(cantidad, objRowTable".$idTable.", index);
									} 
								}
							}
							var idata		= objTable".$idTable.".fnGetData(this);						    	
							data.push(idata);
							window.opener.".$parameterAjax["{fnCallback}"]."(data); 
						});
						
						$(document).on('dblclick','.td_interno ',function(){						
							var data		    = [];
							var firstTableRow   = $(this).closest('table').parent().parent();
							let findQuantity    = firstTableRow.find('.quantity_inline');
							//obtener valores de cantidad si existe input o select
							if (findQuantity.length > 0) {
                                //Combo nativo o input: el control real es el primer select/input con la clase
                                let findControl     = findQuantity.filter('select,input').first();
                                let index           = findControl.data('index');
                                let cantidad        = parseFloat(findControl.is('select') ? findControl.find('option:selected').text() : findControl.val());

								if(index > 0 )
								{
									if (cantidad !== null && cantidad !== undefined && cantidad !== '') {
										objTable".$idTable.".fnUpdate(cantidad, firstTableRow[0], index);
									}
								}								
							}                           
                            var idata		    = objTableListView.fnGetData(firstTableRow[0]);
                            data.push(idata);
							window.opener.".$parameterAjax["{fnCallback}"]."(data); 
						});
						
						//desplazarse
						$(document).on('keydown','#".$idTable."_filter > label > input[type=\"text\"]', function(e) {	
							 
							 var element 		= $('#".$idTable."');			 
							 var code 			= e.keyCode || e.which;
							 var selecte 		= element.find('tr.row-selected').length;
							 var rowselected 	= element.find('tr.row-selected')[0];
							 var firstrow		= element.children('tr:first');
							 var lastrow		= element.children('tr:last');
							 
							 
							 if(selecte == 0){
								 firstrow.addClass('row-selected');
								 return;
							 }
							 
							 //hacia abajo
							 if(code == 40) { 
								$(rowselected).removeClass('row-selected');
								$(rowselected).next().addClass('row-selected');
								 return;
							 }	
							 
							 //hacia arriba
							 if(code == 38) { 
								$(rowselected).removeClass('row-selected');
								$(rowselected).prev().addClass('row-selected');
								return;
							 }	
							 
							 //Obtener el registro seleccionado
							 var rowselected 	= element.find('tr.row-selected')[0];
							 
							 
						});
							 
						$(document).on('keypress','#".$idTable."_filter > label > input[type=\"text\"]', function(e) {	
		 					 
							
							 //buscar el primer rgistro que se encuetre
							 var element 		= $('#".$idTable."_filter > label > input[type=\'text\']').val();		
							 
							 var code = e.keyCode || e.which;
							 
							 //si la tecla precionada no es +, agregar los caracteres al control
							 if(code != 43) { 
								$('#".$idTable."_detail tr.row-selected').removeClass('row-selected');
								 return;
							 }	
							 
							 //Obtener el primer reigstro y agregar
							 var elementoTr 	= $('#".$idTable." tr.row-selected')[0];
							 objRowTableProductosSearch = elementoTr; 
							 
							 var data 			= [];
							 var idata		 	= objTableListView.fnGetData(objRowTableProductosSearch);	
							 data.push(idata); 
							 window.opener.".$parameterAjax["{fnCallback}"]."(data); 
							 
							 $(this).focus();
							 $(this).val('');
							 e.preventDefault();
							 
							 
						});
							 
					
					
						
						$('#".$idTable."').css('display','table');						
						if(objUseMobile == '1')
						{
						   //empty
						}
					
			});							
		</script>";
		
		
		
		///////////////////
		///////////////////
		//CREAR PAGINACION
		////////////////////////////////////////////////////////////////////////////
		////////////////////////////////////////////////////////////////////////////		
		////////////////////////////////////////////////////////////////////////////
		
		$tabletPagination 	= "";
		
		//Calcular la cantidad de páginas
		$pagina_actual  = $parameterAjax["{iDisplayStart}"];
		$total_paginas 	= ceil($parameterAjax["{dataViewDataDiplay}"] / $parameterAjax["{iDisplayLength}"]);
		
		
		//calcular primer pagina
		$inteaccion = 3;
		$i 			= 0;
		for($i = $pagina_actual ; $i > 1 ; $i--)
		{
			$inteaccion--;
			if($inteaccion == 0)
				break;
			
		}
		$indice_inicio 	= $i;
		
		//calcular ultim apagina
		$inteaccion = 3;
		$i 			= 0;
		for($i = $pagina_actual ; $i < $total_paginas ; $i++)
		{
			$inteaccion--;
			if($inteaccion == 0)
				break;
			
		}
		$indice_fin 	= $i;
		
		
		// Generar enlaces de paginación
		$tabletPagination = '
			<br/>
			<div class="row">
				
	
				<div class="col col-lg-12">
					<ul class="pagination" >
		';
		for ($i = $indice_inicio; $i <= $indice_fin; $i++) 
		{
			if ($i == $pagina_actual ) 
			{
				$tabletPagination .= '<li class="active"><a class="btnPaginateServer" style="padding:10px 20px;font-size:14px;" data-paginate="'.$i.'" href="#" >' . $i . '</a></li>';
			} else 
			{
				$tabletPagination .= '<li class="" ><a class="btn btn-warning btnPaginateServer " style="padding:10px 20px;font-size:14px;" data-paginate="'.$i.'"   href="#" >' . $i . '</a></li>';
			}
			
		}
		$tabletPagination = $tabletPagination."
					</ul>
				</div>
			</div>
			<script>
				$(document).ready(function() {
						$(document).on('click','.btnSearchServer',function(e)
						{
							
							var SearchValue 	= $('.dataTables_filter').find('input').val();
							debugger;
							SearchValue 		= SearchValue.replace(/ /g, 'cmd_widget_space');
							var SeachPaginate 	= 1;
							
							
							var url_request = '".base_url()."/core_view/showviewbynamepaginate/".$parameterAjax["{componentid}"]."/".$parameterAjax["{fnCallback}"]."/".$parameterAjax["{viewname}"]."/".$parameterAjax["{autoclose}"]."/".$parameterAjax["{filter}"]."/".$parameterAjax["{multiselect}"]."/".$parameterAjax["{urlRedictWhenEmpty}"]."/".$parameterAjax["{sEcho}"]."/'+SeachPaginate+'/".$parameterAjax["{iDisplayLength}"]."/'+encodeURIComponent(SearchValue)+'/';
							//window.open(url_request,'MsgWindow','width=900,height=450');							
							window.location.href = url_request;							 
							window.".$parameterAjax["{fnCallback}"]." = ".$parameterAjax["{fnCallback}"]."; 
							
							
						});
						$(document).on('click','.btnPaginateServer',function(e){
							var SearchValue 	= $('.dataTables_filter').find('input').val();
							var SeachPaginate 	= $(this).data('paginate');
							
							var url_request = '".base_url()."/core_view/showviewbynamepaginate/".$parameterAjax["{componentid}"]."/".$parameterAjax["{fnCallback}"]."/".$parameterAjax["{viewname}"]."/".$parameterAjax["{autoclose}"]."/".$parameterAjax["{filter}"]."/".$parameterAjax["{multiselect}"]."/".$parameterAjax["{urlRedictWhenEmpty}"]."/".$parameterAjax["{sEcho}"]."/'+SeachPaginate+'/".$parameterAjax["{iDisplayLength}"]."/'+encodeURIComponent(SearchValue)+'/';
							//window.open(url_request,'MsgWindow','width=900,height=450');							
							window.location.href = url_request;							 
							window.".$parameterAjax["{fnCallback}"]." = ".$parameterAjax["{fnCallback}"]."; 
						});
				});
			</script>
		";


		
		//Resultado
		$resultGreed		=	$table.$tabletPagination;
		$resultGreedMoreJS	=   $resultGreed.$js;
		return $resultGreedMoreJS;
		
   }
}
?>