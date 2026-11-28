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
use App\Models\Public_Catalog_Model;
use App\Models\Public_Catalog_Detail_Model;



class core_web_catalog {
   
   /**********************Variables Estaticas********************/
   /*************************************************************/
   /*************************************************************/
   /*************************************************************/
	private $CI;

	/**
	 * Cache por peticion: resultados de los metodos publicos y de las busquedas intermedias
	 * (compania, element, subelement, componente, catalogo, flavor, items).
	 * Clave con la BD actual (una BD por compania). Vive solo durante la peticion PHP.
	 */
	private static $cache = array();


   /**********************Funciones******************************/
   /*************************************************************/
   /*************************************************************/
   /*************************************************************/
   public function __construct(){

   }

   /**
    * Vacia el cache por peticion de catalogos (se llama al modificar catalogos publicos).
    * @return void
    */
   static function clearCache()
   {
		self::$cache = array();
   }

   /**
    * Devuelve el valor cacheado para la clave o lo calcula con $fn y lo guarda.
    * Las excepciones de $fn no se cachean (se propagan igual que antes).
    * @param array    $keyParts Partes de la clave (nombre de la busqueda + argumentos).
    * @param callable $fn       Funcion que consulta la BD.
    * @return mixed Copia del valor (los objetos se clonan para no alterar el cache).
    */
   function remember($keyParts, $fn)
   {
		$key = db_connect()->getDatabase()."|".json_encode($keyParts);
		if(!array_key_exists($key, self::$cache))
		self::$cache[$key] = $fn();

		return $this->cloneResult(self::$cache[$key]);
   }

   /**
    * Copia un resultado: clona el objeto o cada objeto del arreglo (un nivel, filas planas).
    * @param mixed $result
    * @return mixed
    */
   function cloneResult($result)
   {
		if(is_object($result))
		return clone $result;

		if(is_array($result))
		{
			foreach($result as $i => $item)
			{
				if(is_object($item))
				$result[$i] = clone $item;
			}
		}
		return $result;
   }

   /*********************Busquedas intermedias cacheadas*********/
   function getCompanyCached($companyID)
   {
		return $this->remember(array("company",$companyID), function() use ($companyID){
			$Company_Model = new Company_Model();
			return $Company_Model->get_rowByPK($companyID);
		});
   }
   function getElementCached($table)
   {
		return $this->remember(array("element",$table), function() use ($table){
			$Element_Model = new Element_Model();
			return $Element_Model->get_rowByName($table,ELEMENT_TYPE_TABLE);
		});
   }
   function getSubElementCached($elementID,$field)
   {
		return $this->remember(array("subelement",$elementID,$field), function() use ($elementID,$field){
			$Sub_Element_Model = new Sub_Element_Model();
			return $Sub_Element_Model->get_rowByNameAndElementID($elementID,$field);
		});
   }
   function getComponentCatalogCached()
   {
		return $this->remember(array("component","tb_catalog"), function(){
			$Component_Model = new Component_Model();
			return $Component_Model->get_rowByName("tb_catalog");
		});
   }
   function getCatalogCached($catalogID)
   {
		return $this->remember(array("catalog",$catalogID), function() use ($catalogID){
			$Catalog_Model = new Catalog_Model();
			return $Catalog_Model->get_rowByCatalogID($catalogID);
		});
   }
   function getFlavorCached($companyID,$componentID,$catalogID)
   {
		return $this->remember(array("flavor",$companyID,$componentID,$catalogID), function() use ($companyID,$componentID,$catalogID){
			$Company_Component_Flavor_Model = new Company_Component_Flavor_Model();
			return $Company_Component_Flavor_Model->get_rowByCompanyAndComponentAndComponentItemID($companyID,$componentID,$catalogID);
		});
   }
   function getCatalogItemListCached($catalogID,$flavorID)
   {
		return $this->remember(array("items",$catalogID,$flavorID), function() use ($catalogID,$flavorID){
			$Catalog_Item_Model = new Catalog_Item_Model();
			return $Catalog_Item_Model->get_rowByCatalogIDAndFlavorID($catalogID,$flavorID);
		});
   }

   /*********************Metodos publicos (con cache)************/
   function getCatalogAllItem($table,$field,$companyID){
		return $this->remember(array("getCatalogAllItem",$table,$field,$companyID), function() use ($table,$field,$companyID){
			return $this->getCatalogAllItemSinCache($table,$field,$companyID);
		});
   }
   function getCatalogAllItemIncludeId($table,$field,$companyID,$catalogItemID){
		return $this->remember(array("getCatalogAllItemIncludeId",$table,$field,$companyID,$catalogItemID), function() use ($table,$field,$companyID,$catalogItemID){
			return $this->getCatalogAllItemIncludeIdSinCache($table,$field,$companyID,$catalogItemID);
		});
   }
   function getCatalogAllItemByNameCatalogo($name,$companyID){
		return $this->remember(array("getCatalogAllItemByNameCatalogo",$name,$companyID), function() use ($name,$companyID){
			return $this->getCatalogAllItemByNameCatalogoSinCache($name,$companyID);
		});
   }
   function getCatalogAllItem_Parent($table,$field,$companyID,$parentCatalogItemID){
		return $this->remember(array("getCatalogAllItem_Parent",$table,$field,$companyID,$parentCatalogItemID), function() use ($table,$field,$companyID,$parentCatalogItemID){
			return $this->getCatalogAllItem_ParentSinCache($table,$field,$companyID,$parentCatalogItemID);
		});
   }
   function getCatalogItem($table,$field,$companyID,$catalogItemID){
		return $this->remember(array("getCatalogItem",$table,$field,$companyID,$catalogItemID), function() use ($table,$field,$companyID,$catalogItemID){
			return $this->getCatalogItemSinCache($table,$field,$companyID,$catalogItemID);
		});
   }

   /*********************Implementacion original (consulta BD)***/
   function getCatalogAllItemSinCache($table,$field,$companyID){
		$Company_Model = new Company_Model();
		$Component_Model = new Component_Model();
		$Element_Model = new Element_Model();
		$Sub_Element_Model = new Sub_Element_Model();
		$Company_Component_Flavor_Model = new Company_Component_Flavor_Model();
		$Catalog_Model = new Catalog_Model();  
		$Catalog_Item_Model = new Catalog_Item_Model();  
		$Public_Catalog_Model = new Public_Catalog_Model();
		$Public_Catalog_Detail_Model = new Public_Catalog_Detail_Model();
		
		//Obtener compania
		$objCompanyModel = $this->getCompanyCached($companyID);
		
		//obtener elemento 
		$objElement 	= $this->getElementCached($table);
		if(!$objElement)
		throw new \Exception("NO EXISTE LA TABLA '".$table."' DENTRO DE LOS REGISTROS DE ELEMENT ");
		
		//obtener subelement
		$objSubElement 	= $this->getSubElementCached($objElement->elementID,$field);
		if(!$objSubElement)
		throw new \Exception("NO EXISTE EL CAMPO '".$field."' DENTRO DE LOS REGISTROS DE SUBELEMENT PARA EL ELEMENTO '".$table."' ");
		
		//obtener componente catalogo
		$objComponent = $this->getComponentCatalogCached();
		if(!$objComponent)
		throw new \Exception("NO EXISTE EL COMPONENTE 'tb_catalog' DENTROS DE LOS REGISTROS DE 'Component' ");
		
		
		//obtener el catalogo
		if(!$objSubElement->catalogID)
		throw new \Exception("EN LA TABLA SUBELEMENT PARA '".$field."' NO EXISTE EL CATALOGO CONFIGURADO");
		
		$objCatalog = $this->getCatalogCached($objSubElement->catalogID);
		if(!$objCatalog)
		throw new \Exception("NO EXISTE EL CATALOGO ");
				
		//obtener flavor
		$objCompanyComponentFlavor = $this->getFlavorCached($companyID,$objComponent->componentID,$objCatalog->catalogID);
		if(!$objCompanyComponentFlavor)
		throw new \Exception("NO EXISTE EL FLAVOR PARA EL COMPONENTE DE CATALOGO ");
		
		//obtener la lista de catalogItem	
		$objCatalogItem = $this->getCatalogItemListCached($objCatalog->catalogID,$objCompanyModel->flavorID);
		if(!$objCatalogItem)
		$objCatalogItem = $this->getCatalogItemListCached($objCatalog->catalogID,$objCompanyComponentFlavor->flavorID);
	
	
		//Obtener si el catalog, usa un catalogo personalizable
		if ( is_null( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
		
		if ( empty( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
		
		
		$objPublicCatalog 		= $Public_Catalog_Model->getBySystemNameAndFlavorID($objCatalog->publicCatalogSystemName,$objCompanyModel->flavorID);
		if(!$objPublicCatalog)
			return $objCatalogItem;		
			
		
		$objPublicCatalogItem 	= $Public_Catalog_Detail_Model->getView($objPublicCatalog[0]->publicCatalogID);
		if(!$objPublicCatalogItem)
			return $objCatalogItem;		
			
		
		//Usar public catalog item
		foreach($objPublicCatalogItem as $objItem)
		{
			array_push(
				$objCatalogItem,
				(object)[
					"catalogItemID" 	=> $objItem->publicCatalogDetailID,
					"name" 				=> $objItem->name,
					"display" 			=> $objItem->display,
					"description" 		=> $objItem->description,
					"sequence" 			=> $objItem->sequence
				]
			);
		}

		return $objCatalogItem;
		
   }
   function getCatalogAllItemIncludeIdSinCache($table,$field,$companyID,$catalogItemID){
		$Company_Model = new Company_Model();
		$Component_Model = new Component_Model();
		$Element_Model = new Element_Model();
		$Sub_Element_Model = new Sub_Element_Model();
		$Company_Component_Flavor_Model = new Company_Component_Flavor_Model();
		$Catalog_Model = new Catalog_Model();  
		$Catalog_Item_Model = new Catalog_Item_Model();  
		$Public_Catalog_Model = new Public_Catalog_Model();
		$Public_Catalog_Detail_Model = new Public_Catalog_Detail_Model();
		
		//Obtener compania
		$objCompanyModel = $this->getCompanyCached($companyID);
		
		//obtener elemento 
		$objElement 	= $this->getElementCached($table);
		if(!$objElement)
		throw new \Exception("NO EXISTE LA TABLA '".$table."' DENTRO DE LOS REGISTROS DE ELEMENT ");
		
		//obtener subelement
		$objSubElement 	= $this->getSubElementCached($objElement->elementID,$field);
		if(!$objSubElement)
		throw new \Exception("NO EXISTE EL CAMPO '".$field."' DENTRO DE LOS REGISTROS DE SUBELEMENT PARA EL ELEMENTO '".$table."' ");
		
		//obtener componente catalogo
		$objComponent = $this->getComponentCatalogCached();
		if(!$objComponent)
		throw new \Exception("NO EXISTE EL COMPONENTE 'tb_catalog' DENTROS DE LOS REGISTROS DE 'Component' ");
		
		
		//obtener el catalogo
		if(!$objSubElement->catalogID)
		throw new \Exception("EN LA TABLA SUBELEMENT PARA '".$field."' NO EXISTE EL CATALOGO CONFIGURADO");
		
		$objCatalog = $this->getCatalogCached($objSubElement->catalogID);
		if(!$objCatalog)
		throw new \Exception("NO EXISTE EL CATALOGO ");
				
		//obtener flavor
		$objCompanyComponentFlavor = $this->getFlavorCached($companyID,$objComponent->componentID,$objCatalog->catalogID);
		if(!$objCompanyComponentFlavor)
		throw new \Exception("NO EXISTE EL FLAVOR PARA EL COMPONENTE DE CATALOGO ");
		
		//obtener el catalogItem que biene seteado
		$objCatalogItemInclude = null;
		if($catalogItemID)
		{
			$objCatalogItemInclude = $Catalog_Item_Model->get_rowByCatalogItemID($catalogItemID);
		}		
		
		//obtener la lista de catalogItem	
		$objCatalogItem = $this->getCatalogItemListCached($objCatalog->catalogID,$objCompanyModel->flavorID);
		if(!$objCatalogItem)
		$objCatalogItem = $this->getCatalogItemListCached($objCatalog->catalogID,$objCompanyComponentFlavor->flavorID);
	
	
		//agregar el catalogitem seteado al array de resultados		
		if($objCatalogItemInclude)
		{
			array_push(
				$objCatalogItem,
				$objCatalogItemInclude
			);
		}
	
		//Obtener si el catalog, usa un catalogo personalizable
		if ( is_null( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
		
		if ( empty( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
		
		
		$objPublicCatalog 		= $Public_Catalog_Model->getBySystemNameAndFlavorID($objCatalog->publicCatalogSystemName,$objCompanyModel->flavorID);
		if(!$objPublicCatalog)
			return $objCatalogItem;		
			
		//getBySystemNameAndFlavorID devuelve un arreglo (getResult): se usa el primer registro
		$objPublicCatalogItem 	= $Public_Catalog_Detail_Model->getView($objPublicCatalog[0]->publicCatalogID);
		if(!$objPublicCatalogItem)
			return $objCatalogItem;


		//Usar public catalog item
		foreach($objPublicCatalogItem as $objItem)
		{
			array_push(
				$objCatalogItem,
				(object)[
					"catalogItemID" 	=> $objItem->publicCatalogDetailID,
					"name" 				=> $objItem->name,
					"display" 			=> $objItem->display,
					"description" 		=> $objItem->description,
					"sequence" 			=> $objItem->sequence
				]
			);
		}



		return $objCatalogItem;
		
   }
   function getCatalogAllItemByNameCatalogoSinCache($name,$companyID){

		$Company_Model = new Company_Model();
		$Component_Model = new Component_Model();
		$Element_Model = new Element_Model();
		$Sub_Element_Model = new Sub_Element_Model();
		$Company_Component_Flavor_Model = new Company_Component_Flavor_Model();
		$Catalog_Model = new Catalog_Model();
		$Catalog_Item_Model = new Catalog_Item_Model();
		$Public_Catalog_Model = new Public_Catalog_Model();
		$Public_Catalog_Detail_Model = new Public_Catalog_Detail_Model();

		//Obtener compania
		$objCompanyModel = $this->getCompanyCached($companyID);



		//obtener componente catalogo
		$objComponent = $this->getComponentCatalogCached();
		if(!$objComponent)
		throw new \Exception("NO EXISTE EL COMPONENTE 'tb_catalog' DENTROS DE LOS REGISTROS DE 'Component' ");
		
		
		$objCatalog = $Catalog_Model->get_rowByName($name);
		if(!$objCatalog)
		throw new \Exception("NO EXISTE EL CATALOGO ");
				
		//obtener flavor
		$objCompanyComponentFlavor = $this->getFlavorCached($companyID,$objComponent->componentID,$objCatalog->catalogID);
		if(!$objCompanyComponentFlavor)
		throw new \Exception("NO EXISTE EL FLAVOR PARA EL COMPONENTE DE CATALOGO ");
		
		//obtener la lista de catalogItem		
		 
		
		$objCatalogItem = $this->getCatalogItemListCached($objCatalog->catalogID,$objCompanyModel->flavorID);
		if(!$objCatalogItem)
		$objCatalogItem = $this->getCatalogItemListCached($objCatalog->catalogID,$objCompanyComponentFlavor->flavorID);
	
		
		
		//Obtener si el catalog, usa un catalogo personalizable
		if ( is_null( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
		
		if ( empty( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
		
		
		$objPublicCatalog 		= $Public_Catalog_Model->getBySystemNameAndFlavorID($objCatalog->publicCatalogSystemName,$objCompanyModel->flavorID);
		if(!$objPublicCatalog)
			return $objCatalogItem;		
			
		//getBySystemNameAndFlavorID devuelve un arreglo (getResult): se usa el primer registro
		$objPublicCatalogItem 	= $Public_Catalog_Detail_Model->getView($objPublicCatalog[0]->publicCatalogID);
		if(!$objPublicCatalogItem)
			return $objCatalogItem;


		//Usar public catalog item
		foreach($objPublicCatalogItem as $objItem)
		{
			array_push(
				$objCatalogItem,
				(object)[
					"catalogItemID" 	=> $objItem->publicCatalogDetailID,
					"name" 				=> $objItem->name,
					"display" 			=> $objItem->display,
					"description" 		=> $objItem->description,
					"sequence" 			=> $objItem->sequence
				]
			);
		}


		return $objCatalogItem;

   }

   function getCatalogAllItem_ParentSinCache($table,$field,$companyID,$parentCatalogItemID){
		$Component_Model = new Component_Model();
		$Element_Model = new Element_Model();
		$Sub_Element_Model = new Sub_Element_Model();
		$Company_Component_Flavor_Model = new Company_Component_Flavor_Model();
		$Catalog_Model = new Catalog_Model();  
		$Catalog_Item_Model = new Catalog_Item_Model();  
		$Company_Model	= new Company_Model();
		
		//obtener la compania
		$objCompany		= $this->getCompanyCached($companyID);
		
		//obtener elemento 
		$objElement 	= $this->getElementCached($table);
		if(!$objElement)
		throw new \Exception("NO EXISTE LA TABLA '".$table."' DENTRO DE LOS REGISTROS DE ELEMENT ");
		
		//obtener subelement
		$objSubElement 	= $this->getSubElementCached($objElement->elementID,$field);
		if(!$objSubElement)
		throw new \Exception("NO EXISTE EL CAMPO '".$field."' DENTRO DE LOS REGISTROS DE SUBELEMENT PARA EL ELEMENTO '".$table."' ");
		
		//obtener componente catalogo
		$objComponent = $this->getComponentCatalogCached();
		if(!$objComponent)
		throw new \Exception("NO EXISTE EL COMPONENTE 'tb_catalog' DENTROS DE LOS REGISTROS DE 'Component' ");
		
		
		//obtener el catalogo
		if(!$objSubElement->catalogID)
		throw new \Exception("EN LA TABLA SUBELEMENT PARA '".$field."' NO EXISTE EL CATALOGO CONFIGURADO");
		
		$objCatalog = $this->getCatalogCached($objSubElement->catalogID);
		if(!$objCatalog)
		throw new \Exception("NO EXISTE EL CATALOGO ");
				
		//obtener flavor
		$objCompanyComponentFlavor = $this->getFlavorCached($companyID,$objComponent->componentID,$objCatalog->catalogID);
		if(!$objCompanyComponentFlavor)
		throw new \Exception("NO EXISTE EL FLAVOR PARA EL COMPONENTE DE CATALOGO ");
	
		
		
		//obtener la lista de catalogItem
		$flavorID 		= $objCompanyComponentFlavor->flavorID;
		$flavorID		= $objCompany->flavorID;
		$objCatalogItem = $Catalog_Item_Model->get_rowByCatalogIDAndFlavorID_Parent($objCatalog->catalogID,$flavorID,$parentCatalogItemID);
		
		//Buscar catalogo sin flavor
		if(!$objCatalogItem)
		{
			$objCatalogItem = $Catalog_Item_Model->get_rowByCatalogIDAndFlavorID_Parent($objCatalog->catalogID,0,$parentCatalogItemID);	
		}
		
		return $objCatalogItem;
		
   }
   function getCatalogItemSinCache($table,$field,$companyID,$catalogItemID){
		$Component_Model = new Component_Model();
		$Element_Model = new Element_Model();
		$Sub_Element_Model = new Sub_Element_Model();
		$Company_Component_Flavor_Model = new Company_Component_Flavor_Model();
		$Catalog_Model = new Catalog_Model();
		$Catalog_Item_Model = new Catalog_Item_Model();
		$Public_Catalog_Model = new Public_Catalog_Model();
		$Public_Catalog_Detail_Model = new Public_Catalog_Detail_Model();

		//Obtener compania (su flavor se usa para buscar el catalogo publico)
		$objCompanyModel = $this->getCompanyCached($companyID);

		//obtener elemento
		$objElement 	= $this->getElementCached($table);
		if(!$objElement)
		throw new \Exception("NO EXISTE LA TABLA '".$table."' DENTRO DE LOS REGISTROS DE ELEMENT ");
		
		//obtener subelement
		$objSubElement 	= $this->getSubElementCached($objElement->elementID,$field);
		if(!$objSubElement)
		throw new \Exception("NO EXISTE EL CAMPO '".$field."' DENTRO DE LOS REGISTROS DE SUBELEMENT PARA EL ELEMENTO '".$table."' ");
		
		//obtener componente catalogo
		$objComponent = $this->getComponentCatalogCached();
		if(!$objComponent)
		throw new \Exception("NO EXISTE EL COMPONENTE 'tb_catalog' DENTROS DE LOS REGISTROS DE 'Component' ");
		
		
		//obtener el catalogo
		if(!$objSubElement->catalogID)
		throw new \Exception("EN LA TABLA SUBELEMENT PARA '".$field."' NO EXISTE EL CATALOGO CONFIGURADO");
		
		$objCatalog = $this->getCatalogCached($objSubElement->catalogID);
		if(!$objCatalog)
		throw new \Exception("NO EXISTE EL CATALOGO ");
				
		//obtener flavor
		$objCompanyComponentFlavor = $this->getFlavorCached($companyID,$objComponent->componentID,$objCatalog->catalogID);
		if(!$objCompanyComponentFlavor)
		throw new \Exception("NO EXISTE EL FLAVOR PARA EL COMPONENTE DE CATALOGO ");
		
		//obtener la lista de catalogItem
		$objCatalogItem = $Catalog_Item_Model->get_rowByCatalogItemID($catalogItemID);
		
		
		//Obtener si el catalog, usa un catalogo personalizable
		if ( is_null( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
		
		if ( empty( $objCatalog->publicCatalogSystemName ) ) 
			return $objCatalogItem;
			
		
		
		
		$objPublicCatalog 		= $Public_Catalog_Model->getBySystemNameAndFlavorID($objCatalog->publicCatalogSystemName,$objCompanyModel->flavorID);
		if(!$objPublicCatalog)
			return $objCatalogItem;		
			
		//El item existe en tb_catalog_item y pertenece a este catalogo: se devuelve tal cual
		if($objCatalogItem && $objCatalogItem->catalogID == $objCatalog->catalogID)
			return $objCatalogItem;

		//getBySystemNameAndFlavorID devuelve un arreglo (getResult): se usa el primer registro
		$objPublicCatalogItem 	= $Public_Catalog_Detail_Model->getView($objPublicCatalog[0]->publicCatalogID);
		if(!$objPublicCatalogItem)
			return $objCatalogItem;



		//Filtrar los registros
		$objPublicCatalogItem 	= array_filter($objPublicCatalogItem, function($i) use ($catalogItemID) {
				return $i->publicCatalogDetailID == $catalogItemID;
		});
		if(!$objPublicCatalogItem)
			return $objCatalogItem;


		//Usar public catalog item: get_rowByCatalogItemID devuelve un solo objeto, asi que se devuelve
		//el detalle publico con la misma forma (objeto), no un arreglo
		$objItem = reset($objPublicCatalogItem);
		return (object)[
			"catalogID" 		=> $objCatalog->catalogID,
			"catalogItemID" 	=> $objItem->publicCatalogDetailID,
			"name" 				=> $objItem->name,
			"display" 			=> $objItem->display,
			"description" 		=> $objItem->description,
			"sequence" 			=> $objItem->sequence
		];
		
   }
}
?>