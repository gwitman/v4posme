<?php
//posme:2023-02-27
namespace App\Libraries\core_web_csv;

/**
* CSVReader Class
*
* $Id: csvreader.php 147 2007-07-09 23:12:45Z Pierre-Jean $
*
* @example		
*/
class csvreader {
    
    var $fields;        		/** columns names retrieved after parsing */
    var $separator 		= ',';    	/** separator used to explode each line */
	var $separatorLine 	= '\n';    	/** separator used to explode each line */
    
  
	function write_file($p_Filepath,$data){
		
		if($data){
			//Obtener Titulo
			$row1 = $data[0];
			$row1_=[];
			foreach ($row1 as $key => $val) {
				array_push($row1_, $key);
			};
			array_push($row1_,"CANTIDAD");
			
			//Crear Archivo
			$fp = fopen($p_Filepath, 'w');
			
			//Escribir el Titulo
			fputcsv($fp,$row1_);	
			
			//Escribir la Informacion
			foreach ($data as $row) {
				//Obtener Fila
				$row1	= $row;
				$row1_	= [];
				foreach ($row1 as $key => $val) {
					array_push($row1_, $val);
				};
				
				//Escribir Fila
				array_push($row1_,0);
				fputcsv($fp,$row1_);
			}
			
			//Cerrar archivo
			fclose($fp);
		}
	}
    /**
     * Parse a file containing CSV formatted data.
     *
     * @access    public
     * @param     string
     * @return    array
     */
    function parse_file($p_Filepath) {
		$content 		= FALSE;
		//Abrir el Archivo
		if (($gestor = $this->open_utf8($p_Filepath)) !== FALSE) {


			//Recorrer las lineas del Archivo (longitud 0 = sin limite, antes 1000 cortaba lineas largas)
			while (($datos = fgetcsv($gestor, 0,$this->separator)) !== FALSE) {
			
				
				if( !is_array($content) ) 
				{ 
                    $this->fields 	= ($datos);
                    $content 		= array();
                } 
				else 
				{
                    $item = array();
                    foreach( $this->fields as $id => $field ) {
                        if( isset($datos[$id]) ) {
							
							$field 			= str_replace("\xEF\xBB\xBF", '', $field);							
                            $item[$field] 	= $datos[$id];
                        }
                    }
                    $content[] = $item;
                }
			}
		}
		fclose($gestor);
		return $content;
    }

	/**
	 * Abre el archivo CSV como flujo en UTF-8.
	 * Excel guarda "CSV (delimitado por comas)" en ANSI (Windows-1252): la ñ y las tildes
	 * no son UTF-8 valido y MySQL corta el texto en la primera letra especial.
	 * Si el contenido no es UTF-8 valido se convierte desde Windows-1252; tambien se quita el BOM.
	 *
	 * @param  string $p_Filepath ruta del archivo
	 * @return resource|false flujo en memoria listo para fgetcsv
	 */
	function open_utf8($p_Filepath) {
		$texto = @file_get_contents($p_Filepath);
		if ($texto === FALSE)
			return FALSE;

		//Quitar BOM UTF-8
		if (substr($texto, 0, 3) == "\xEF\xBB\xBF")
			$texto = substr($texto, 3);

		//Convertir de ANSI (Windows-1252) a UTF-8 cuando el archivo no viene en UTF-8
		if (!mb_check_encoding($texto, 'UTF-8'))
			$texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');

		$gestor = fopen('php://temp', 'r+');
		fwrite($gestor, $texto);
		rewind($gestor);
		return $gestor;
	}
}