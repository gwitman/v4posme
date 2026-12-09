<?php 
//posme:2023-02-27
namespace App\Models;
use CodeIgniter\Model;


class Public_Catalog_Detail_Model extends Model  
{
	
	
    protected $table      = 'tb_public_catalog_detail';
    protected $primaryKey = 'publicCatalogDetailID';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
		'publicCatalogDetailID',
		'publicCatalogID', 'name','display','flavorID','description','sequence','parentCatalogDetailID','ratio',
		'reference1','reference2','reference3','reference4',
		'reference5','reference6','reference7','reference8',
		'reference9','reference10','reference11','reference12',
		'reference13','reference14','reference15','reference16',
		'reference17','reference18','reference19','reference20',
		'reference21','reference22','reference23','reference24',
		'isActive','parentName'
	];

    // Dates
    //protected $useTimestamps = false;
    //protected $dateFormat    = 'datetime';
    //protected $createdField  = 'created_at';
    //protected $updatedField  = 'updated_at';
    //protected $deletedField  = 'deleted_at';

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

    function getView($publicCatalogID)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_public_catalog_detail");		
		$sql 		= 
		'
				select 
					c.publicCatalogDetailID,
					c.publicCatalogID, 
					c.name,display,
					c.flavorID,
					c.description,
					c.sequence,
					c.parentCatalogDetailID,
					c.ratio,
					c.reference1,
					c.reference2,
					c.reference3,
					c.reference4,
					c.parentName,
					c.isActive
				from 
					tb_public_catalog_detail c 
				where 
					c.publicCatalogID = '.$publicCatalogID.' and 
					c.isActive = 1 
			';
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
		
    }
	
	function getRowByCatalogIDAndName($publicCatalogID,$name)
	{
		$db 		= db_connect();
		$builder	= $db->table("tb_public_catalog_detail");		
		$sql 		= 
		"
				select 
					c.publicCatalogDetailID,
					c.publicCatalogID, 
					c.name,display,
					c.flavorID,
					c.description,
					c.sequence,
					c.parentCatalogDetailID,
					c.ratio,
					c.reference1,
					c.reference2,
					c.reference3,
					c.reference4,
					c.parentName,
					c.isActive
				from 
					tb_public_catalog_detail c 
				where 
					c.publicCatalogID = ".$publicCatalogID." and 
					c.isActive = 1 and 
					c.name = '".$name."'
			";
			
		//Ejecutar Consulta
		return $db->query($sql)->getResult();
	}

	function getRowCSV($publicCatalogID)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_public_catalog_detail");		
		$sql 		= 
		'
				select 
					c.publicCatalogDetailID as Id,
					c.name as Indicador,
					c.display as Valores,
					c.reference4 as Consjunto, 
					c.description as Grupo,
					c.reference1 as SubGrupo,
					c.reference3 as Edad,
					c.reference2 as Sexo,
					c.parentName as Parent,
					c.sequence as Sequencia,
					c.ratio as Ratio,
					c.flavorID as Flavor
				from 
					tb_public_catalog_detail c 
				where 
					c.publicCatalogID = '.$publicCatalogID.' and 
					c.isActive = 1 
			';
			
		//Ejecutar Consulta
		return $db->query($sql)->getResultArray();
		
    }

	function get_rowByPk($publicCatalogDetailID)
    {
		$db 		= db_connect();
		$builder	= $db->table("tb_public_catalog_detail");		
		$sql 		= 
		'
				select 
					c.publicCatalogDetailID as Id,					
					c.name as Indicador,
					c.display as Valores,
					c.reference4 as Conjunto, 
					c.description as Grupo,
					c.reference1 as SubGrupo,
					c.reference3 as Edad,
					c.reference2 as Sexo,
					c.parentName as Parent,
					c.sequence as Sequencia,
					c.ratio as Ratio,
					c.flavorID as Flavor
				from 
					tb_public_catalog_detail c 
				where 
					c.publicCatalogDetailID = '.$publicCatalogDetailID.' and 
					c.isActive = 1 
			';
			
		//Ejecutar Consulta
		return $db->query($sql)->getRow();
    }

    function get_rowByDetailID($publicCatalogDetailID)
    {
        return $this->asObject()
            ->where("isActive",1)
            ->find($publicCatalogDetailID);
    }

	/**
	 * Columnas comunes de tb_public_catalog_detail para los metodos del CRON de cobranza.
	 * @return string Lista de columnas con alias c.
	 */
	private function getColumnsCron()
	{
		$sql = "";
		$sql = $sql.sprintf("c.publicCatalogDetailID, ");
		$sql = $sql.sprintf("c.publicCatalogID, ");
		$sql = $sql.sprintf("c.flavorID, ");
		$sql = $sql.sprintf("c.name, ");
		$sql = $sql.sprintf("c.display, ");
		$sql = $sql.sprintf("c.description, ");
		$sql = $sql.sprintf("c.sequence, ");
		$sql = $sql.sprintf("c.ratio, ");
		$sql = $sql.sprintf("c.parentCatalogDetailID, ");
		$sql = $sql.sprintf("c.reference1, ");
		$sql = $sql.sprintf("c.reference2, ");
		$sql = $sql.sprintf("c.reference3, ");
		$sql = $sql.sprintf("c.reference4, ");
		$sql = $sql.sprintf("c.reference5, ");
		$sql = $sql.sprintf("c.reference6, ");
		$sql = $sql.sprintf("c.reference7, ");
		$sql = $sql.sprintf("c.reference8, ");
		$sql = $sql.sprintf("c.reference9, ");
		$sql = $sql.sprintf("c.reference10, ");
		$sql = $sql.sprintf("c.isActive ");
		return $sql;
	}

	/**
	 * Detalles activos (isActive = 1) de un catalogo, padres e hijos, ordenados por sequence.
	 * @param int $publicCatalogID Catalogo publico.
	 * @return array Objetos con publicCatalogDetailID, publicCatalogID, flavorID, name, display, description,
	 *               sequence, ratio, parentCatalogDetailID, reference1..reference10, isActive.
	 */
	function get_rowsByCatalogID($publicCatalogID)
	{
		$db  = db_connect();
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.$this->getColumnsCron();
		$sql = $sql.sprintf("FROM tb_public_catalog_detail c ");
		$sql = $sql.sprintf("WHERE c.publicCatalogID = %d ", $publicCatalogID);
		$sql = $sql.sprintf("AND c.isActive = 1 ");
		$sql = $sql.sprintf("ORDER BY CAST(c.sequence AS SIGNED), c.publicCatalogDetailID");
		return $db->query($sql)->getResult();
	}

	/**
	 * Detalle activo por catalogo y ID (evita leer detalles de otro catalogo).
	 * @param int $publicCatalogID       Catalogo publico.
	 * @param int $publicCatalogDetailID Detalle.
	 * @return object|null Fila con las mismas columnas de get_rowsByCatalogID.
	 */
	function get_rowByCatalogIDAndDetailID($publicCatalogID, $publicCatalogDetailID)
	{
		$db  = db_connect();
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.$this->getColumnsCron();
		$sql = $sql.sprintf("FROM tb_public_catalog_detail c ");
		$sql = $sql.sprintf("WHERE c.publicCatalogID = %d ", $publicCatalogID);
		$sql = $sql.sprintf("AND c.publicCatalogDetailID = %d ", $publicCatalogDetailID);
		$sql = $sql.sprintf("AND c.isActive = 1");
		return $db->query($sql)->getRow();
	}

	/**
	 * Detalle padre activo (parentCatalogDetailID IS NULL) por catalogo y name (nombre de sistema).
	 * @param int    $publicCatalogID Catalogo publico.
	 * @param string $name            Nombre de sistema del detalle.
	 * @return object|null Fila con las mismas columnas de get_rowsByCatalogID.
	 */
	function get_rowByCatalogIDAndNameActive($publicCatalogID, $name)
	{
		$db  = db_connect();
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.$this->getColumnsCron();
		$sql = $sql.sprintf("FROM tb_public_catalog_detail c ");
		$sql = $sql.sprintf("WHERE c.publicCatalogID = %d ", $publicCatalogID);
		$sql = $sql.sprintf("AND c.name = '%s' ", $db->escapeString((string)$name));
		$sql = $sql.sprintf("AND c.parentCatalogDetailID IS NULL ");
		$sql = $sql.sprintf("AND c.isActive = 1 ");
		$sql = $sql.sprintf("ORDER BY c.publicCatalogDetailID ");
		$sql = $sql.sprintf("LIMIT 1");
		return $db->query($sql)->getRow();
	}

	/**
	 * Detalles hijos activos de un detalle padre dentro de un catalogo (plantillas por tipo del job).
	 * @param int $publicCatalogID       Catalogo publico.
	 * @param int $parentCatalogDetailID Detalle padre.
	 * @return array Objetos con las mismas columnas de get_rowsByCatalogID.
	 */
	function get_rowsByParentID($publicCatalogID, $parentCatalogDetailID)
	{
		$db  = db_connect();
		$sql = "";
		$sql = $sql.sprintf("SELECT ");
		$sql = $sql.$this->getColumnsCron();
		$sql = $sql.sprintf("FROM tb_public_catalog_detail c ");
		$sql = $sql.sprintf("WHERE c.publicCatalogID = %d ", $publicCatalogID);
		$sql = $sql.sprintf("AND c.parentCatalogDetailID = %d ", $parentCatalogDetailID);
		$sql = $sql.sprintf("AND c.isActive = 1 ");
		$sql = $sql.sprintf("ORDER BY c.publicCatalogDetailID");
		return $db->query($sql)->getResult();
	}

	/**
	 * Reclamo atomico de reference6 (lastRunKey del CRON): asigna $newValue solo si el valor
	 * actual es distinto de $expected. Para reclamar una ranura se llama con $expected = $newValue;
	 * si otra ejecucion ya la reclamo, no se actualiza nada y devuelve 0.
	 * Para revertir: claimReference6($id, $valorAnterior, $valorAnterior).
	 * @param int    $publicCatalogDetailID Detalle (job).
	 * @param string $expected              Valor que NO debe tener reference6 para poder actualizar.
	 * @param string $newValue              Nuevo valor de reference6.
	 * @return int Filas afectadas (1 = reclamado, 0 = ya tenia ese valor).
	 */
	function claimReference6($publicCatalogDetailID, $expected, $newValue)
	{
		$db  = db_connect();
		$sql = "";
		$sql = $sql.sprintf("UPDATE tb_public_catalog_detail ");
		$sql = $sql.sprintf("SET reference6 = '%s' ", $db->escapeString((string)$newValue));
		$sql = $sql.sprintf("WHERE publicCatalogDetailID = %d ", $publicCatalogDetailID);
		$sql = $sql.sprintf("AND IFNULL(reference6, '') <> '%s'", $db->escapeString((string)$expected));
		$db->query($sql);
		$affectedRows = (int)$db->affectedRows();

		//El UPDATE directo no dispara afterUpdate; vaciar cache de catalogos igual que los callbacks
		if ($affectedRows > 0)
		{
			\App\Libraries\core_web_catalog::clearCache();
		}

		return $affectedRows;
	}
}
?>