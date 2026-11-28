<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;


class Public_Catalog_Model extends Model  
{
    protected $table      = 'tb_public_catalog';
    protected $primaryKey = 'publicCatalogID';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = ['publicCatalogID', 'name','systemName','statusID','orden','description','isActive','flavorID'];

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
    protected $afterInsert    = ['clearCatalogCache'];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = ['clearCatalogCache'];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = ['clearCatalogCache'];

    /**
     * Callback: al modificar catalogos publicos se vacia el cache por peticion de core_web_catalog.
     * @param array $data Datos del evento del modelo.
     * @return array Los mismos datos.
     */
    protected function clearCatalogCache(array $data)
    {
        \App\Libraries\core_web_catalog::clearCache();
        return $data;
    }

    function getBySystemNameAndFlavorID($systemName,$flavorID)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_public_catalog");		
		$sql 		= 
			"
				select 
					c.publicCatalogID,c.`name`,
					c.systemName,c.statusID,
					c.orden,c.description,
					c.isActive,c.flavorID 
				from 
					tb_public_catalog c  
				where 
					c.systemName = '".$systemName."' and 
					c.isActive = 1 and 
					c.flavorID = '".$flavorID."';
				
			";
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
    }
}
?>