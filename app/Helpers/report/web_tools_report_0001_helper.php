<?php
//posme:2023-02-27
/**
 * CORRECCION (tasa unica): convierte un monto entre la moneda del documento, la moneda por defecto (C$)
 * y la externa (US$) usando el exchangeRate del maestro normalizado (acepta 36.x o 0.027x).
 * @param float  $monto  monto a convertir
 * @param object $objTM  maestro (companyID, currencyID, exchangeRate)
 * @param string $desde  "doc", "default" o "external"
 * @param string $hacia  "doc", "default" o "external"
 * @return float monto convertido (2 decimales si hubo conversion)
 */
function helper_reporteConvertirMonedaDocumento($monto,$objTM,$desde,$hacia){
	$core_web_currency	= new \App\Libraries\core_web_currency();
	$defaultID			= $core_web_currency->getCurrencyDefault($objTM->companyID)->currencyID;
	$externalID			= $core_web_currency->getCurrencyExternal($objTM->companyID)->currencyID;
	$ids				= array("doc" => $objTM->currencyID, "default" => $defaultID, "external" => $externalID);
	return $core_web_currency->convertirMoneda($monto,$ids[$desde],$ids[$hacia],$objTM->exchangeRate,$defaultID,$externalID);
}
/**
 * Estilo estandar de los reportes (public/resource/css/posme-report.css) mas el script
 * que oculta las filas vacias del encabezado de las vistas escritas a mano.
 * @param string $modo 'link' (pantalla): etiqueta <link> al archivo css;
 *                     'inline' (vistas *_email.php): el contenido del css dentro de <style>.
 * @return string HTML del estilo y el script
 */
function helper_reporteGeneralCreateStyle($modo = 'link'){

		//Los correos no cargan hojas de estilo externas: en modo inline se incrusta el archivo
		if($modo == 'inline'){
			$rutaCss	= FCPATH.'resource/css/posme-report.css';
			$contenido	= is_file($rutaCss) ? file_get_contents($rutaCss) : '';
			$estilo		= '<style>'.$contenido.'</style>';
			//El correo tampoco ejecuta JavaScript: sin fila de filtros ni pestana de acciones
			helper_reporteGeneralModoPdf(true);
		}
		else{
			$estilo		= '<link rel="stylesheet" href="'.APP_URL_RESOURCE_CSS_JS.'/resource/css/posme-report.css?v=3">';
		}
	
		$result =  
		'
		<script>
			// Vistas escritas a mano: oculta las filas vacias (solo &nbsp;) del encabezado
			// para que el recuadro no quede alto. Las filas con texto (fechas, bodega) se mantienen.
			// Se ejecuta en cuanto el encabezado termina de leerse (sin esperar scripts externos
			// como jQuery del CDN) y de nuevo en DOMContentLoaded como respaldo.
			(function () {
				var procesado = false;

				function ocultarFilasVacias(tabla) {
					tabla.querySelectorAll("tr").forEach(function (fila) {
						var texto = fila.textContent.replace(/[\s\u00a0]/g, "");
						if (texto === "" && !fila.querySelector("img")) {
							fila.style.display = "none";
						}
					});
				}

				// Devuelve true cuando encontro el encabezado completo (ya existe un elemento despues de el)
				function revisarEncabezado(final) {
					if (procesado || !document.body) {
						return procesado;
					}
					var tablas = document.querySelectorAll("body > table:not(.pr-head)");
					for (var i = 0; i < tablas.length; i++) {
						if (!tablas[i].querySelector("th[rowspan=\'5\'] img")) {
							continue;
						}
						if (final || tablas[i].nextElementSibling) {
							ocultarFilasVacias(tablas[i]);
							procesado = true;
						}
						break;
					}
					return procesado;
				}

				var observador = null;
				if (window.MutationObserver) {
					observador = new MutationObserver(function () {
						if (revisarEncabezado(false)) {
							observador.disconnect();
						}
					});
					observador.observe(document.documentElement, { childList: true, subtree: true });
				}
				document.addEventListener("DOMContentLoaded", function () {
					if (observador) {
						observador.disconnect();
					}
					revisarEncabezado(true);
				});
			})();
		</script>
		';

		return $estilo.$result;
}

/**
 * Pasa a MAYUSCULAS (UTF-8: tildes y enes incluidas) solo el texto visible de un titulo.
 * Las etiquetas HTML (<br/>, <span style=...>) y las entidades (&nbsp;) se conservan intactas.
 * @param string $texto titulo, puede traer HTML
 * @return string titulo en mayusculas
 */
function helper_reporteGeneralTituloMayuscula($texto){
	if($texto === null)
		return "";

	$texto 	= (string)$texto;
	if($texto === "")
		return $texto;

	//Con un solo grupo de captura las posiciones impares son etiquetas/entidades y las pares texto
	$partes = preg_split('/(<[^>]*>|&#?[a-zA-Z0-9]+;)/u', $texto, -1, PREG_SPLIT_DELIM_CAPTURE);
	if($partes === false)
		return mb_strtoupper($texto, 'UTF-8');

	foreach($partes as $indice => $parte){
		if($indice % 2 == 0 && $parte !== "")
			$partes[$indice] = mb_strtoupper($parte, 'UTF-8');
	}

	return implode("", $partes);
}


function helper_reporteGeneralCreateEncabezado($titulo,$company,$countColumn,$titulo2,$titulo3,$titulo4,$width,$imagenOtherLine = NULL){
	
		$imagenOtherLine = $imagenOtherLine == NULL? false: $imagenOtherLine;
		$numerLine		 = $imagenOtherLine ? 0 : 3;
		//Con pocas columnas (o sin datos) el colspan del titulo nunca baja de 1
		$colspanTitulo	 = max(1, (int)$countColumn - $numerLine);

		//Estandar de reportes: titulos y empresa en mayusculas (sin alterar el HTML que traigan)
		$titulo			 = helper_reporteGeneralTituloMayuscula($titulo);
		$company		 = helper_reporteGeneralTituloMayuscula($company);
		$titulo2		 = helper_reporteGeneralTituloMayuscula($titulo2);
		$titulo3		 = helper_reporteGeneralTituloMayuscula($titulo3);
		$titulo4		 = helper_reporteGeneralTituloMayuscula($titulo4);

		$resultado = "";

		if($imagenOtherLine == true){
			$resultado = $resultado.
					'
					<table class="pr-head" style="	width:'.$width.';border-spacing: 10px;"	>
						<tr>
							<th class="pr-logo" colspan="'.$countColumn.'" rowspan="1" style="text-align:center;width:130px">
								<img width="220" height="110" 						
									style="
										width: 220px;
										height: 110px;
									"
									
									src="'.base_url().'/resource/img/logos/logo-micro-finanza.jpg" 
								/>
							</th>
						</tr>
					</table>
					';			
		}
		
		
		//Solo se generan las filas de subtitulo con texto; el logo abarca exactamente
		//las filas visibles (titulo + empresa + subtitulos) para que el encabezado no quede alto.
		$subtitulos 	 = array_values(array_filter(array($titulo2,$titulo3,$titulo4), function($t){ return $t != ""; }));
		$filasEncabezado = 2 + count($subtitulos);

		$resultado = $resultado.
		'
		<table class="pr-head" style="width:'.$width.';" >
			<thead>
				<tr>
					';


		if($imagenOtherLine == false){

			//Logo con ancho fijo (180px); el CSS lo limita a 180x70 conservando la proporcion
			$resultado = $resultado.
					'<th class="pr-logo" colspan="3" rowspan="'.$filasEncabezado.'" style="text-align:center;width:180px">
						<img width="120" height="110" 						
							style="
								width: 120px;
								height: 110px;
							"
							
							src="'.base_url().'/resource/img/logos/logo-micro-finanza.jpg" 
						/>
					</th>';					
		}
		
		
					
		$resultado = $resultado.'
					<th class="pr-title" colspan="'.$colspanTitulo.'" style="
						text-align:Left;background-color:#68c778;color:black;
						width:100%
					">'.$titulo.'</th>
				</tr>

				<tr>
					<th class="pr-company" colspan="'.$colspanTitulo.'" style="
						text-align:Left;background-color:#00628e;color:white;
					">'.$company.'</th>
				</tr>';

				foreach($subtitulos as $subtitulo){
					$resultado = $resultado.'
				<tr>
					<th class="pr-sub" colspan="'.$colspanTitulo.'" style="text-align:Left;background-color:#00628e;color:white;">'.$subtitulo.'</th>
				</tr>';
				}

				$resultado = $resultado.'
			</thead>
		</table>
		';
		
		return $resultado;
}



/**
 * Genera la barra de acciones del reporte (Exportar a Excel e Imprimir) y carga posme-report.js.
 * La barra lleva la clase pr-noexport para que no se incluya en el archivo exportado.
 *
 * @param string $elementId Identificador del contenedor del reporte; se usa como sufijo del id del boton de exportar.
 * @return string HTML de la barra de acciones mas la etiqueta <script> de posme-report.js.
 */
/**
 * Activa o consulta el modo PDF de los reportes. Las vistas que se convierten a PDF con dompdf
 * (sin JavaScript) no deben llevar la fila de filtros ni la pestana Exportar/Imprimir.
 * @param bool|null $activar true/false para cambiar el modo; null solo consulta
 * @return bool modo vigente
 */
function helper_reporteGeneralModoPdf($activar = null){
	static $modoPdf = false;
	if($activar !== null)
		$modoPdf = (bool)$activar;
	return $modoPdf;
}

function helper_reporteGeneralCreateAcciones($elementId = 'myReport'){

	//En modo PDF no hay JavaScript: no se genera la pestana de acciones
	if(helper_reporteGeneralModoPdf())
		return "";

	$result =
	'<div class="pr-toolbar pr-noexport" id="prToolbar">
		<div class="pr-toolbar-cuerpo" id="prToolbarCuerpo">
			<div class="pr-toolbar-titulo">ACCIONES DEL REPORTE</div>
			<button type="button" id="btnExportToExcel'.$elementId.'" class="pr-btn pr-btn-excel">EXPORTAR A EXCEL</button>
			<button type="button" class="pr-btn pr-btn-print">IMPRIMIR</button>
		</div>
		<button type="button" class="pr-toolbar-asa" id="prToolbarAsa" aria-controls="prToolbarCuerpo" aria-expanded="false" title="Exportar e imprimir">
			<span class="pr-toolbar-asa-texto">EXPORTAR / IMPRIMIR</span>
		</button>
	</div>
	<script src="'.APP_URL_RESOURCE_CSS_JS.'/resource/js/posme-report.js?v=5"></script>
	';

	return $result;
}

/**
 * Imprime (echo) la firma del reporte y la barra de acciones (exportar / imprimir).
 * Los filtros de los titulos y el pie con calculo los maneja posme-report.js.
 * @param string $firma     texto de la firma
 * @param int    $column    cantidad de columnas (colspan)
 * @param string $width     ancho de la tabla
 * @param string $elementId sufijo del id del boton de exportar
 * @return void
 */
function helper_reporteGeneralCreateFirma($firma,$column,$width, $elementId = 'myReport'){

		$result =
		'
		<table class="pr-firma" style="width:'.$width.'">
			<thead>
				<tr>
					<th colspan="'.$column.'" >'.helper_getDateTime().' '.$firma.' posMe</th>
				</tr>
			</thead>
		</table>
		'.helper_reporteGeneralCreateAcciones($elementId).'
		';
		
		echo $result;
}

/**
 * Imprime (echo) la firma con el enlace "export to excel" que atiende el script propio de la vista.
 * Los filtros y el pie los maneja posme-report.js; no agrega la pestana de acciones.
 * @param string $firma  texto de la firma
 * @param int    $column cantidad de columnas (colspan)
 * @param string $width  ancho de la tabla
 * @return void
 */
function helper_reporteGeneralCreateFirmaNotEjecuteExport($firma,$column,$width){

		$result =
		'
		<table class="pr-firma" style="width:'.$width.'">
			<thead>
				<tr>
					<th colspan="'.$column.'" >'.helper_getDateTime().' '.$firma.' posMe</th>
				</tr>
				<tr>
					<th colspan="'.$column.'" ><a id="btnExportToExcel" href="#" >export to excel</a></th>
				</tr>
			</thead>
		</table>

		<!-- jQuery se conserva: el export propio de la vista (#btnExportToExcel) lo usa -->
		<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
		<!-- Filtros de los titulos y pie con calculo: posme-report.js (sin la pestana de acciones) -->
		<script src="'.APP_URL_RESOURCE_CSS_JS.'/resource/js/posme-report.js?v=5"></script>
		';
		
		echo $result;
}



//$resultado["columnas"] 	= 0;
//$resultado["width"] 		= 0;
//$resultado["table"] 		= "";
function helper_reporteGeneralCreateTable($objDetail,$configColumn,$widht,$titulo = NULL,$backgournd = NULL,$color = NULL){
	
	
	
	
	//iniciarlizar columnas
	$cantidadColumnas 		= 0;
	$resultado["columnas"] 	= 0;
	$resultado["width"] 	= 0;
	$resultado["table"] 	= "";
	$backgournd 			= $backgournd == NULL ? "00628e": $backgournd;
	$color 					= $color == NULL ? "white": $color;
	$idTable				= "MyTable";
	$filtrarRegistroOnLine	= !helper_reporteGeneralModoPdf();	//filtros por defecto, salvo en PDF
	$primeraColumna			= is_array($configColumn) ? reset($configColumn) : false;
	$estiloFila				= (is_array($primeraColumna) && array_key_exists("EstiloFila",$primeraColumna)) ? (string)$primeraColumna["EstiloFila"] : "";	//Estilo de cada <tr> del tbody (ej. alto de fila)
	$atributoFila			= $estiloFila != "" ? " style='".htmlspecialchars($estiloFila, ENT_QUOTES)."'" : "";
	$ultimoRegistro			= NULL;

	
	
	foreach($configColumn as $key => $value){
		$cantidadColumnas = $cantidadColumnas + 1;
		$configColumn[$key]["Titulo"] 					= helper_reporteGeneralTituloMayuscula(array_key_exists("Titulo",$value) ? $value["Titulo"] : "") ;
		$configColumn[$key]["TituloFoot"] 				= helper_reporteGeneralTituloMayuscula(array_key_exists("TituloFoot",$value) ? $value["TituloFoot"] : "") ;
		$configColumn[$key]["FiledSouce"] 				= array_key_exists("FiledSouce",$value) ? $value["FiledSouce"] : "" ;
		$configColumn[$key]["Colspan"] 					= array_key_exists("Colspan",$value) ? $value["Colspan"] : "1" ;
		$configColumn[$key]["Style"] 					= array_key_exists("Style",$value) ? $value["Style"] : "" ;		
		$configColumn[$key]["Formato"] 					= array_key_exists("Formato",$value) ? $value["Formato"] : "" ;
		$configColumn[$key]["Total"] 					= array_key_exists("Total",$value) ? $value["Total"] : False ;		
		$configColumn[$key]["Alineacion"] 				= array_key_exists("Alineacion",$value) ? $value["Alineacion"] : ($configColumn[$key]["Formato"] == "Number" ? "Right" : "Left") ;	//Explicita gana; si no: Number a la derecha
		$configColumn[$key]["NoExportar"] 				= array_key_exists("NoExportar",$value) ? (bool)$value["NoExportar"] : False ;	//true: clase pr-noexport (no se imprime ni exporta)
		$configColumn[$key]["TotalValor"] 				= array_key_exists("TotalValor",$value) ? $value["TotalValor"] : 0 ;
		$configColumn[$key]["CantidadRegistro"]			= array_key_exists("CantidadRegistro",$value) ? $value["CantidadRegistro"] : 0 ;
		$configColumn[$key]["FiledSoucePrefix"] 		= array_key_exists("FiledSoucePrefix",$value) ? $value["FiledSoucePrefix"] : "" ;
		$configColumn[$key]["Width"] 					= array_key_exists("Width",$value) ? $value["Width"] : "auto" ;
		$configColumn[$key]["AutoIncrement"] 			= array_key_exists("AutoIncrement",$value) ? $value["AutoIncrement"] : False ;
		$configColumn[$key]["IsUrl"] 					= array_key_exists("IsUrl",$value) ? $value["IsUrl"] : False ;
		$configColumn[$key]["FiledSouceUrl"] 			= array_key_exists("FiledSouceUrl",$value) ? $value["FiledSouceUrl"] : "" ;
		$configColumn[$key]["Url"] 						= array_key_exists("Url",$value) ? $value["Url"] : "" ;
		$configColumn[$key]["FiledSoucePrefixCustom"] 	= array_key_exists("FiledSoucePrefixCustom",$value) ? $value["FiledSoucePrefixCustom"] : "" ;
		$configColumn[$key]["FiledSouceSufixCustom"] 	= array_key_exists("FiledSouceSufixCustom",$value) ? $value["FiledSouceSufixCustom"] : "" ;	//Texto fijo al final del valor (ej. %)
		$configColumn[$key]["Promedio"] 				= array_key_exists("Promedio",$value) ? $value["Promedio"] : False ;
		$idTable										= array_key_exists("IdTable",$value) ? $value["IdTable"] : $idTable ;
		//Filtro en linea activo por defecto: solo se apaga si alguna columna trae FiltrarRegistroOnLine = false
		$filtrarRegistroOnLine							= (array_key_exists("FiltrarRegistroOnLine",$value) && $value["FiltrarRegistroOnLine"] == false) ? false : $filtrarRegistroOnLine;
	}
	
	
	$widthTemporal = 0;
	$table  = "";
	$table2 = "";
	$table3 = "";
	
	//Armar encabezado
	foreach($configColumn as $key => $value ){
		$widthTemporal 	= $widthTemporal + (float)str_replace("px","",$value['Width']);	//"auto" u otro valor no numerico suma 0
		
		if($value['Colspan'] != "0" )
		$table2 		= $table2.'<th nowrap style="text-overflow:ellipsis;overflow:hidden;white-space:nowrap;text-align:left;width:'.$value['Width'].'" colspan="'.$value['Colspan'].'" class="border'.($value['NoExportar'] ? ' pr-noexport' : '').'"  >'.$value['Titulo'].'</th>';
	
	}
	$widthTemporal = $widthTemporal > 0 ? $widthTemporal."px" : "100%";	//todas las columnas sin ancho en px: la tabla ocupa el ancho disponible
	
	
	
	//data-index = posicion de la celda <td> que se dibuja en cada fila del tbody
	//(las columnas con Colspan 0 no se dibujan y una columna con Colspan > 1 es un solo td)
	$couterIndexColumn = 0;
	foreach($configColumn as $key => $value ){
		if($value['Colspan'] != "0" )
		{
			$table3 =
			$table3.
			'<th nowrap style="text-overflow:ellipsis;overflow:hidden;white-space:nowrap;text-align:left;width:'.$value['Width'].'" colspan="'.$value['Colspan'].'" class="border'.($value['NoExportar'] ? ' pr-noexport' : '').'"  >
				<input class="pr-filter" autocomplete="off" style="width:80px;height: 10px;margin-top: 5px;margin-bottom: 5px;"  type="text" placeholder="Filtrar" data-index="'.$couterIndexColumn.'" />
			</th>';
			$couterIndexColumn++;
		}
	}
	
	if(is_null($widht) || $widht == "" || $widht == "0" || $widht == "0px" )
	{
		$widthTemporal = $widthTemporal;
	}
	else
	{
		$widthTemporal = $widht;
	}
    
	//Armar titulo
	$table1 =  
	'<table id="'.$idTable.'" class="pr-table" style="
			width:'.$widthTemporal.';order-spacing: 10px; table-layout: fixed;
		" >
			<thead>
				';
					
				if($titulo != "" && $titulo != NULL){
					$table1 = $table1."
						<tr style='background-color:#".$backgournd.";color:".$color.";'>
							<th colspan='".$cantidadColumnas."' >".helper_reporteGeneralTituloMayuscula($titulo)."</th>
						</tr>
					";
				};
				
	//Unir Titulo y encabezado de la tabla
	$table =  	$table.
				$table1.
				'<tr class="pr-thead-row" style="background-color:#'.$backgournd.';color:'.$color.';">'.
				$table2.
				'</tr>'.
				
				(
					$filtrarRegistroOnLine == true ? 
					(
					'<tr class="pr-filter-row pr-noexport" style="background-color:#'.$backgournd.';color:'.$color.';">'.
					$table3.
					'</tr>'
					)
					: 
					""
				)
				
				;
		
	//Fin de encabezado
	$table =  $table.'
			</tr>				
		</thead>				
		<tbody>
		';
		
	
		
	//Si no hay datos	
	if(!$objDetail){
		//Resultado;
		$resultado["columnas"] 	= $cantidadColumnas;
		$resultado["width"] 	= $widthTemporal;
		$resultado["table"] 	= 0;
		
		return $resultado;
	}
	
	
	//Armar cuerpo
	$autoIncrementValue 	= 0;
	$counterRow				= 0;
	if($objDetail)
	foreach($objDetail as $i){
		$autoIncrementValue++;
		$counterRow++;
		$ultimoRegistro = $i;
		$table = $table. "<tr".$atributoFila.">";
		
		
		foreach($configColumn as $key => $value ){
			
			
			if($value['Colspan'] != "0")
			{
				//Celda numerica: clase pr-num y data-num con el valor puro (sin comas ni prefijos) para exportar a Excel
				$tdClass 	= "border";
				$tdDataNum 	= "";
				if($value["Formato"] == "Number"){
					$valorPuro 	= $value["FiledSouce"] == "" ? "" : $i[$value["FiledSouce"]];
					$tdClass 	= "border pr-num";
					$tdDataNum 	= " data-num='".number_format((float)$valorPuro,2,'.','')."'";
				}
				$table = $table. "<td nowrap style='text-overflow:ellipsis;overflow:hidden;white-space:nowrap;text-align:".$value["Alineacion"].";".$value["Style"]." ' colspan='".$value['Colspan']."'  class='".$tdClass.($value["NoExportar"] ? " pr-noexport" : "")."'".$tdDataNum.">";
					
					
					$valueField 			= $value["FiledSouce"] == "" ? "" : ($i[$value["FiledSouce"] ] );
					$tipoData				= array_key_exists("Formato",$value) ? $value["Formato"] : "" ;
					$sumaryzar				= array_key_exists("Total",$value) ? $value["Total"] : False ; 
					$prefix					= array_key_exists("FiledSoucePrefix",$value) ? $value["FiledSoucePrefix"] : "" ;
					$FiledSoucePrefixCustom	= array_key_exists("FiledSoucePrefixCustom",$value) ? $value["FiledSoucePrefixCustom"] : "" ;
					
					
					$autoIncrement			= array_key_exists("AutoIncrement",$value) ? $value["AutoIncrement"] : False ;
					$Promedio				= array_key_exists("Promedio",$value) ? $value["Promedio"] : False ;
					
					$IsUrl					= array_key_exists("IsUrl",$value) ? $value["IsUrl"] : False ;					
					$Url					= array_key_exists("Url",$value) ? $value["Url"] : "" ;	
					$FiledSouceUrl			= array_key_exists("FiledSouceUrl",$value) ? $value["FiledSouceUrl"] : "" ;	
					
					
					$valueFieldPrefixValue 	= "";
					$valueFieldUrlValue 	= "";
					
					if($prefix != "")
					$valueFieldPrefixValue 	= ($i[$value["FiledSoucePrefix"] ]);
				
					if($FiledSouceUrl != "")
					$valueFieldUrlValue 	= ($i[$value["FiledSouceUrl"] ]);
					
					
					//Formato al valor
					if($tipoData == "Number"){																
						$valueField = number_format((float)$valueField,2,'.',',');					
					}
					else if($tipoData == "Date"){
						$valueField = (date_format(date_create($valueField),"Y-m-d"));
						$valueField = str_replace("-0001-11-30","0001-11-30",$valueField);
					}
					else if($tipoData == "DateTime"){
						$valueField = (date_format(date_create($valueField),"Y-m-d H:i A"));
						$valueField = str_replace("-0001-11-30","0001-11-30",$valueField);
					}
					
					//Sumaryzar datos
					if($sumaryzar){
						$configColumn[$key]["TotalValor"] 		= $value["TotalValor"] + str_replace(",","",$valueField);
						$configColumn[$key]["CantidadRegistro"] = $counterRow;
						
					}
					if($Promedio){
						$configColumn[$key]["TotalValor"] = $value["TotalValor"] + str_replace(",","",$valueField);
						$configColumn[$key]["CantidadRegistro"] = $counterRow;
					}
					
					//Prefix					
					if($prefix != ""){						
						$valueField 			= $valueFieldPrefixValue." ".$valueField;
					}
					
					if($FiledSoucePrefixCustom != ""){
						$valueField 			= $FiledSoucePrefixCustom." ".$valueField;
					}
					
					if($value["FiledSouceSufixCustom"] != ""){
						$valueField 			= $valueField." ".$value["FiledSouceSufixCustom"];
					}

					if($autoIncrement){
						$valueField = $autoIncrementValue;
					}
					
					if($IsUrl){
						$valueField = "<a href='".$Url.$valueFieldUrlValue."' >".$valueField."</a>";
					}
					
					
					
					$table		= $table. $valueField;
				$table = $table. "</td>";											
			}
			
		}
		$table = $table. "</tr>";			
	}
		
	//Armar Pie de Tabla
	$table = $table.'</tbody>';
	
	$table = $table.'<tfoot class="pr-tfoot"><tr>';
			
				foreach($configColumn as $key => $value ){
					
					if($value['Colspan'] != "0" )
					{
						//Prefijo del pie tomado del ultimo registro dibujado (sin depender de la variable del foreach)
						$prefix		= $value["FiledSoucePrefix"] ;
						$prefijoPie	= ($prefix != "" && is_array($ultimoRegistro) && array_key_exists($prefix,$ultimoRegistro)) ? $ultimoRegistro[$prefix] : "";

						//data-pr-*: posme-report.js convierte el pie en un combo (Suma, Promedio, Minimo, Maximo...) que recalcula con las filas filtradas
						$table = $table.'<th nowrap style="text-align:'.$value['Alineacion'].'" colspan="'.$value['Colspan'].'" class="border'.($value['NoExportar'] ? ' pr-noexport' : '').'" '.helper_reporteGeneralCreatePieAtributos($value,$prefijoPie).' >';
							$table = $table.helper_reporteGeneralCreatePieCelda($value,$counterRow,$prefijoPie);
						$table = $table.'</th>';
					}
				}

	$table = $table.'</tr></tfoot>';
	$table = $table.'</table>';


	//Resultado;
	$resultado["columnas"] 		= $cantidadColumnas;
	$resultado["width"] 		= $widthTemporal;
	$resultado["table"] 		= $table;
	$resultado["configColumn"] 	= $configColumn;

	return $resultado;
}

/**
 * Arma la configuracion de una columna para helper_reporteGeneralCreateTable.
 * @param string $titulo  titulo de la columna
 * @param string $campo   campo del registro (FiledSouce)
 * @param string $formato "", "Number", "Date" o "DateTime"
 * @param bool   $total   true: suma en el pie
 * @param string $width   ancho (ej. "120px" o "auto")
 * @param array  $extra   claves adicionales (Alineacion, NoExportar, Permiso, EstiloFila, Colspan...); ganan sobre las anteriores
 * @return array configuracion de la columna
 */
function helper_reporteColumna($titulo, $campo, $formato = "", $total = false, $width = "auto", $extra = array()){
	$columna = array(
		"Titulo"		=> $titulo,
		"FiledSouce"	=> $campo,
		"Formato"		=> $formato,
		"Total"			=> $total,
		"Width"			=> $width
	);

	return array_merge($columna, is_array($extra) ? $extra : array());
}

/**
 * Arma el configColumn completo (indices 0..n-1) a partir de columnas de helper_reporteColumna.
 * IdTable y FiltrarRegistroOnLine se fijan en todas las columnas (son datos de la tabla).
 * @param array  $columnas      lista de columnas
 * @param string $idTable       id de la tabla html
 * @param bool   $filtrarOnLine true: fila de filtros en los titulos
 * @return array configColumn
 */
function helper_reporteColumnas($columnas, $idTable = "myReport", $filtrarOnLine = true){
	$configColumn = array();
	if(!is_array($columnas))
		return $configColumn;

	foreach(array_values($columnas) as $indice => $columna){
		$columna							= is_array($columna) ? $columna : array();
		$columna["IdTable"]					= $idTable;
		$columna["FiltrarRegistroOnLine"]	= $filtrarOnLine;
		$configColumn[(string)$indice]		= $columna;
	}

	return $configColumn;
}

/**
 * Texto de los filtros aplicados para el encabezado: pares "clave: valor" separados
 * por "  |  " y un <br> cada dos pares.
 * @param array $filtros arreglo clave => valor
 * @return string texto html
 */
function helper_reporteFiltrosTexto($filtros){
	$encabezados	= '';
	$contador		= 0;
	if(!is_array($filtros))
		return $encabezados;

	$total			= count($filtros);
	foreach ($filtros as $key => $value) {
		$encabezados .= "$key: $value";
		$contador++;

		//Si no es multiplo de 2 y no es el ultimo
		if ($contador % 2 !== 0 && $contador !== $total) {
			$encabezados .= "  |  ";
		}

		//Cada dos pares, salto de linea
		if ($contador % 2 === 0) {
			$encabezados .= "<br>";
		}
	}

	return $encabezados;
}

/**
 * Quita del configColumn las columnas con Permiso = 'COSTO' cuando el usuario no puede ver costos.
 * Reindexa y conserva en la nueva primera columna los datos de tabla (IdTable,
 * FiltrarRegistroOnLine y EstiloFila) aunque vinieran en una columna eliminada.
 * @param array  $configColumn                  configuracion de columnas
 * @param string $objPermissionNotMostrarCosto  "true": ocultar costos
 * @return array configColumn filtrado
 */
function helper_reporteGeneralAplicarPermisoColumnas($configColumn, $objPermissionNotMostrarCosto){
	if(!is_array($configColumn) || $objPermissionNotMostrarCosto != "true")
		return $configColumn;

	$datosTabla		= array();
	$primera		= true;
	$resultado		= array();

	foreach($configColumn as $columna){
		if(!is_array($columna))
			continue;

		//Datos de tabla: IdTable el ultimo (igual que CreateTable), filtro apagado si alguno es false, EstiloFila de la primera
		if(array_key_exists("IdTable",$columna))
			$datosTabla["IdTable"] = $columna["IdTable"];
		if(array_key_exists("FiltrarRegistroOnLine",$columna) && (!array_key_exists("FiltrarRegistroOnLine",$datosTabla) || $datosTabla["FiltrarRegistroOnLine"] != false))
			$datosTabla["FiltrarRegistroOnLine"] = $columna["FiltrarRegistroOnLine"];
		if($primera && array_key_exists("EstiloFila",$columna))
			$datosTabla["EstiloFila"] = $columna["EstiloFila"];
		$primera = false;

		$permiso = array_key_exists("Permiso",$columna) ? strtoupper(trim((string)$columna["Permiso"])) : "";
		if($permiso == "COSTO")
			continue;

		$resultado[] = $columna;
	}

	if(count($resultado) > 0)
		$resultado[0] = array_merge($resultado[0], $datosTabla);

	return $resultado;
}

/**
 * Imprime (echo) la firma y la barra de acciones para una pagina con varias tablas de reporte.
 * posme-report.js filtra y recalcula el pie de cada tabla por separado.
 * @param string $firma    texto de la firma
 * @param int    $column   cantidad de columnas (colspan)
 * @param string $width    ancho de la tabla
 * @param array  $idTablas ids de las tablas del reporte; el primero da el sufijo del boton de exportar
 * @return void
 */
function helper_reporteGeneralCreateFirmaMulti($firma, $column, $width, $idTablas = array('myReport')){
	$idTablas	= (is_array($idTablas) && count($idTablas) > 0) ? array_values($idTablas) : array('myReport');

	$result		=
	'
	<table class="pr-firma" style="width:'.$width.'" data-pr-tablas="'.htmlspecialchars(implode(",", $idTablas), ENT_QUOTES).'">
		<thead>
			<tr>
				<th colspan="'.$column.'" >'.helper_getDateTime().' '.$firma.' posMe</th>
			</tr>
		</thead>
	</table>
	'.helper_reporteGeneralCreateAcciones($idTablas[0]).'
	';

	echo $result;
}

/**
 * Pivotea un detalle: una fila por $campoClave y una columna por cada valor de $campoColumna
 * con la suma de $campoValor. Cada fila conserva los campos de su primera aparicion.
 * @param array  $objDetail     registros
 * @param string $campoClave    campo que agrupa (una fila por valor)
 * @param string $campoColumna  campo cuyo valor se vuelve columna
 * @param string $campoValor    campo numerico que se suma
 * @param array  $listaColumnas valores de columna que deben existir siempre (0 si no hay datos)
 * @param string $prefijo       prefijo del nombre de la columna nueva
 * @return array registros pivoteados (indices 0..n-1)
 */
function helper_reporteGeneralPivotear($objDetail, $campoClave, $campoColumna, $campoValor, $listaColumnas, $prefijo = "col_"){
	$resultado		= array();
	$sumas			= array();
	$columnas		= array();
	$listaColumnas	= is_array($listaColumnas) ? $listaColumnas : array();

	foreach($listaColumnas as $valorColumna)
		$columnas[$prefijo.$valorColumna] = true;

	if(!$objDetail)
		return array();

	foreach($objDetail as $fila){
		$fila		= (array)$fila;
		$clave		= array_key_exists($campoClave,$fila) ? (string)$fila[$campoClave] : "";
		$campo		= $prefijo.(array_key_exists($campoColumna,$fila) ? (string)$fila[$campoColumna] : "");
		$valor		= array_key_exists($campoValor,$fila) ? (float)$fila[$campoValor] : 0;

		//Primera aparicion de la clave: se conservan sus campos
		if(!array_key_exists($clave,$resultado)){
			$resultado[$clave]	= $fila;
			$sumas[$clave]		= array();
		}

		$columnas[$campo]		= true;
		$sumas[$clave][$campo]	= (array_key_exists($campo,$sumas[$clave]) ? $sumas[$clave][$campo] : 0) + $valor;
	}

	//Todas las filas con todas las columnas (0 si la clave no tuvo datos en esa columna)
	foreach($resultado as $clave => $fila){
		foreach($columnas as $campo => $existe)
			$fila[$campo] = array_key_exists($campo,$sumas[$clave]) ? $sumas[$clave][$campo] : 0;
		$resultado[$clave] = $fila;
	}

	return array_values($resultado);
}

/**
 * Tamano de hoja A4 para imprimir el reporte. Se coloca en la vista despues de
 * helper_reporteGeneralCreateStyle() para reemplazar el @page por defecto de posme-report.css.
 * @param string $orientacion 'portrait' (vertical) o 'landscape' (horizontal); otro valor => portrait
 * @param string $margen      margen de la hoja (ej. '12mm', '10mm 8mm'); valor invalido => 12mm
 * @return string etiqueta <style> con la regla @page
 */
function helper_reporteGeneralPaginaA4($orientacion = 'portrait', $margen = '12mm'){
	$orientacion	= ($orientacion === 'landscape') ? 'landscape' : 'portrait';
	$margen			= trim((string)$margen);

	//Solo medidas CSS (1 a 4 valores): evita inyectar texto en la etiqueta style
	if(!preg_match('/^([0-9]+(\.[0-9]+)?(mm|cm|in|pt|px)\s*){1,4}$/', $margen))
		$margen		= '12mm';

	return '<style>@page { size: A4 '.$orientacion.'; margin: '.$margen.'; }</style>';
}

/**
 * Indica si la columna de un estado contable es numerica (monto o numero).
 * @param array $columna configuracion de la columna
 * @return bool
 */
function helper_reporteContableEsNumerica($columna){
	$tipo = array_key_exists('tipo',$columna) ? $columna['tipo'] : 'texto';
	return ($tipo === 'monto' || $tipo === 'numero');
}

/**
 * Celda numerica de un estado contable: alineada a la derecha, clase pr-num y data-num
 * con el valor puro (punto decimal, sin comas ni moneda) para que Excel lo tome como numero.
 * @param mixed  $valor   valor de la celda; null o "" => celda vacia
 * @param string $prefijo moneda antepuesta ("" si no aplica)
 * @param string $etiqueta 'td' o 'th'
 * @param string $sufijo  texto despues del valor (p.ej. "%"); "" si no aplica
 * @return string HTML de la celda
 */
function helper_reporteContableCeldaNumero($valor, $prefijo = '', $etiqueta = 'td', $sufijo = ''){
	if($valor === null || $valor === '')
		return '<'.$etiqueta.' class="pr-num"></'.$etiqueta.'>';

	$numero		= is_numeric($valor) ? (float)$valor : (float)str_replace(',', '', (string)$valor);
	$prefijo	= $prefijo !== '' ? htmlspecialchars($prefijo, ENT_QUOTES, 'UTF-8').' ' : '';
	$sufijo		= $sufijo !== '' ? ' '.htmlspecialchars($sufijo, ENT_QUOTES, 'UTF-8') : '';

	return '<'.$etiqueta.' class="pr-num" data-num="'.number_format($numero,2,'.','').'">'.$prefijo.number_format($numero,2,'.',',').$sufijo.'</'.$etiqueta.'>';
}

/**
 * Fila de totales de un estado contable: la etiqueta ocupa las columnas anteriores a la
 * primera columna numerica y cada valor se coloca en la columna de su campo.
 * @param array  $columnas configuracion de columnas
 * @param string $etiqueta texto de la etiqueta (se escapa y pasa a mayusculas)
 * @param array  $valores  campo => valor
 * @param string $prefijo  moneda de las columnas tipo monto
 * @param string $claseTr  clase de la fila
 * @return string HTML de la fila
 */
function helper_reporteContableFilaTotal($columnas, $etiqueta, $valores, $prefijo, $claseTr = ''){
	$totalColumnas	= count($columnas);
	$primeraNum		= -1;
	$valores		= is_array($valores) ? $valores : (array)$valores;

	foreach($columnas as $indice => $columna){
		if(helper_reporteContableEsNumerica($columna)){
			$primeraNum = $indice;
			break;
		}
	}

	//Sin columnas numericas la etiqueta ocupa todo el ancho; si la primera columna es numerica la etiqueta toma esa celda
	$colspan		= $primeraNum < 0 ? $totalColumnas : max(1, $primeraNum);
	$html			= '<tr'.($claseTr !== '' ? ' class="'.$claseTr.'"' : '').'>';
	$html			.= '<th colspan="'.$colspan.'" class="pr-contable-total-etiqueta">'.helper_reporteGeneralTituloMayuscula(htmlspecialchars((string)$etiqueta, ENT_QUOTES, 'UTF-8')).'</th>';

	for($indice = $colspan; $indice < $totalColumnas; $indice++){
		$columna	= $columnas[$indice];
		$campo		= array_key_exists('campo',$columna) ? $columna['campo'] : '';
		$tipo		= array_key_exists('tipo',$columna) ? $columna['tipo'] : 'texto';

		if(helper_reporteContableEsNumerica($columna) && $campo !== '' && array_key_exists($campo,$valores))
			$html	.= helper_reporteContableCeldaNumero($valores[$campo], ($tipo === 'monto' ? $prefijo : ''), 'td');
		else
			$html	.= '<td></td>';
	}

	return $html.'</tr>';
}

/**
 * Estado financiero por secciones (balance general, estado de resultados, balanza...).
 * Cada seccion es una table.pr-table.pr-contable con titulo, titulos de columna y totales;
 * sin fila de filtros ni combos de pie (data-pr-agg). Los textos de las filas se escapan.
 * @param array $secciones    lista de ['titulo','filas','totales'=>['etiqueta','valores'],'id','subtitulo'];
 *                            cada fila (array u objeto) acepta _nivel, _grupo y _subtitulo
 * @param array $columnas     lista de ['titulo','campo','tipo'=>texto|cuenta|monto|numero|html,'ancho']
 * @param array $opciones     prefijo, ocultarCeros, mensajeVacio, totalesGenerales, cuadre
 * @param array $idsGenerados (referencia) ids de las tablas generadas, para helper_reporteGeneralCreateFirmaMulti
 * @return string HTML del estado financiero
 */
function helper_reporteContableSecciones($secciones, $columnas, $opciones = array(), &$idsGenerados = null){
	static $consecutivo = 0;

	$idsGenerados		= array();
	$columnas			= is_array($columnas) ? array_values($columnas) : array();
	$secciones			= is_array($secciones) ? $secciones : array();
	$opciones			= is_array($opciones) ? $opciones : array();
	$prefijo			= array_key_exists('prefijo',$opciones) ? (string)$opciones['prefijo'] : '';
	$ocultarCeros		= array_key_exists('ocultarCeros',$opciones) ? (bool)$opciones['ocultarCeros'] : false;
	$mensajeVacio		= array_key_exists('mensajeVacio',$opciones) ? (string)$opciones['mensajeVacio'] : 'SIN MOVIMIENTOS';
	$totalesGenerales	= array_key_exists('totalesGenerales',$opciones) && is_array($opciones['totalesGenerales']) ? $opciones['totalesGenerales'] : array();
	$cuadre				= array_key_exists('cuadre',$opciones) && is_array($opciones['cuadre']) ? $opciones['cuadre'] : null;
	$totalColumnas		= max(1, count($columnas));
	$html				= '';

	//colgroup comun: todas las tablas (secciones y totales generales) quedan alineadas
	$colgroup			= '<colgroup>';
	foreach($columnas as $columna){
		$ancho			= array_key_exists('ancho',$columna) ? trim((string)$columna['ancho']) : '';
		$colgroup		.= $ancho !== '' ? '<col style="width:'.htmlspecialchars($ancho, ENT_QUOTES, 'UTF-8').'">' : '<col>';
	}
	$colgroup			.= '</colgroup>';

	foreach($secciones as $seccion){
		$seccion		= (array)$seccion;
		$consecutivo++;
		$idTabla		= array_key_exists('id',$seccion) && trim((string)$seccion['id']) !== '' ? trim((string)$seccion['id']) : 'prContable'.$consecutivo;
		$idsGenerados[]	= $idTabla;
		$titulo			= array_key_exists('titulo',$seccion) ? (string)$seccion['titulo'] : '';
		$subtitulo		= array_key_exists('subtitulo',$seccion) ? (string)$seccion['subtitulo'] : '';
		$filas			= array_key_exists('filas',$seccion) && $seccion['filas'] ? $seccion['filas'] : array();
		$totales		= array_key_exists('totales',$seccion) && $seccion['totales'] ? (array)$seccion['totales'] : null;

		$html			.= '<table class="pr-table pr-contable" id="'.htmlspecialchars($idTabla, ENT_QUOTES, 'UTF-8').'">'.$colgroup.'<thead>';

		//Fila de titulo de la seccion (con subtitulo opcional en una segunda linea)
		$html			.= '<tr class="pr-contable-seccion"><th colspan="'.$totalColumnas.'">'.helper_reporteGeneralTituloMayuscula(htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'));
		if($subtitulo !== '')
			$html		.= '<div class="pr-contable-seccion-sub">'.helper_reporteGeneralTituloMayuscula(htmlspecialchars($subtitulo, ENT_QUOTES, 'UTF-8')).'</div>';
		$html			.= '</th></tr>';

		//Titulos de columna (aceptan HTML, ej. <br/>)
		$html			.= '<tr class="pr-thead-row">';
		foreach($columnas as $columna){
			$tituloCol	= array_key_exists('titulo',$columna) ? (string)$columna['titulo'] : '';
			$alinear	= helper_reporteContableEsNumerica($columna) ? ' style="text-align:right"' : ' style="text-align:left"';
			$html		.= '<th'.$alinear.'>'.helper_reporteGeneralTituloMayuscula($tituloCol).'</th>';
		}
		$html			.= '</tr></thead><tbody>';

		$filasMostradas	= 0;
		foreach($filas as $fila){
			$fila		= (array)$fila;

			//Subtitulo de grupo: ocupa todo el ancho e ignora las columnas
			if(array_key_exists('_subtitulo',$fila) && (string)$fila['_subtitulo'] !== ''){
				$html	.= '<tr class="pr-contable-subtitulo"><td colspan="'.$totalColumnas.'">'.htmlspecialchars((string)$fila['_subtitulo'], ENT_QUOTES, 'UTF-8').'</td></tr>';
				$filasMostradas++;
				continue;
			}

			//Ocultar ceros: se omite la fila cuando todas sus columnas numericas valen cero
			if($ocultarCeros){
				$todoCero	= true;
				$hayNumero	= false;
				foreach($columnas as $columna){
					if(!helper_reporteContableEsNumerica($columna))
						continue;
					$hayNumero	= true;
					$campo		= array_key_exists('campo',$columna) ? $columna['campo'] : '';
					$valor		= ($campo !== '' && array_key_exists($campo,$fila)) ? $fila[$campo] : 0;
					$valor		= is_numeric($valor) ? (float)$valor : (float)str_replace(',', '', (string)$valor);
					if(abs($valor) >= 0.005){
						$todoCero = false;
						break;
					}
				}
				if($hayNumero && $todoCero)
					continue;
			}

			$nivel		= array_key_exists('_nivel',$fila) ? max(1, (int)$fila['_nivel']) : 1;
			$esGrupo	= array_key_exists('_grupo',$fila) ? (bool)$fila['_grupo'] : false;
			$html		.= '<tr'.($esGrupo ? ' class="pr-contable-grupo"' : '').'>';

			foreach($columnas as $columna){
				$campo	= array_key_exists('campo',$columna) ? $columna['campo'] : '';
				$tipo	= array_key_exists('tipo',$columna) ? $columna['tipo'] : 'texto';
				$valor	= ($campo !== '' && array_key_exists($campo,$fila)) ? $fila[$campo] : '';

				if($tipo === 'monto')
					$html .= helper_reporteContableCeldaNumero($valor, $prefijo, 'td', (array_key_exists('sufijo',$columna) ? $columna['sufijo'] : ''));
				else if($tipo === 'numero')
					$html .= helper_reporteContableCeldaNumero($valor, '', 'td', (array_key_exists('sufijo',$columna) ? $columna['sufijo'] : ''));
				else if($tipo === 'html')
					$html .= '<td>'.(string)$valor.'</td>';
				else if($tipo === 'cuenta'){
					//Sangria de 14px por cada nivel adicional (span: el padding de la celda no la anula al imprimir)
					$sangria	= ($nivel - 1) * 14;
					$html		.= '<td class="pr-contable-cuenta"><span class="pr-contable-sangria" style="padding-left:'.$sangria.'px">'.htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8').'</span></td>';
				}
				else
					$html .= '<td>'.htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8').'</td>';
			}

			$html		.= '</tr>';
			$filasMostradas++;
		}

		if($filasMostradas == 0)
			$html		.= '<tr class="pr-contable-vacio"><td colspan="'.$totalColumnas.'">'.helper_reporteGeneralTituloMayuscula(htmlspecialchars($mensajeVacio, ENT_QUOTES, 'UTF-8')).'</td></tr>';

		$html			.= '</tbody>';

		if($totales !== null){
			$etiqueta	= array_key_exists('etiqueta',$totales) ? $totales['etiqueta'] : '';
			$valores	= array_key_exists('valores',$totales) ? $totales['valores'] : array();
			$html		.= '<tfoot class="pr-contable-total">'.helper_reporteContableFilaTotal($columnas, $etiqueta, $valores, $prefijo).'</tfoot>';
		}

		$html			.= '</table>';
	}

	//Totales generales (ej. TOTAL PASIVO + CAPITAL) en una tabla de cierre
	if(count($totalesGenerales) > 0){
		$consecutivo++;
		$idTabla		= 'prContableTotales'.$consecutivo;
		$idsGenerados[]	= $idTabla;
		$html			.= '<table class="pr-table pr-contable pr-contable-generales" id="'.$idTabla.'">'.$colgroup.'<tbody>';
		foreach($totalesGenerales as $total){
			$total		= (array)$total;
			$etiqueta	= array_key_exists('etiqueta',$total) ? $total['etiqueta'] : '';
			$valores	= array_key_exists('valores',$total) ? $total['valores'] : array();
			$destacado	= array_key_exists('destacado',$total) ? (bool)$total['destacado'] : false;
			$html		.= helper_reporteContableFilaTotal($columnas, $etiqueta, $valores, $prefijo, 'pr-contable-total-general'.($destacado ? ' pr-contable-destacado' : ''));
		}
		$html			.= '</tbody></table>';
	}

	//Cuadre (ej. ACTIVO contra PASIVO + CAPITAL): diferencia de medio centavo o mas => no cuadra
	if($cuadre !== null){
		$etiquetaA		= array_key_exists('etiquetaA',$cuadre) ? (string)$cuadre['etiquetaA'] : '';
		$etiquetaB		= array_key_exists('etiquetaB',$cuadre) ? (string)$cuadre['etiquetaB'] : '';
		$valorA			= array_key_exists('valorA',$cuadre) ? (float)$cuadre['valorA'] : 0;
		$valorB			= array_key_exists('valorB',$cuadre) ? (float)$cuadre['valorB'] : 0;
		//Se redondea a centavos para evitar errores de punto flotante (100.005 - 100 = 0.00499...)
		$diferencia		= round($valorA - $valorB, 2);
		$moneda			= $prefijo !== '' ? htmlspecialchars($prefijo, ENT_QUOTES, 'UTF-8').' ' : '';
		$detalle		= helper_reporteGeneralTituloMayuscula(htmlspecialchars($etiquetaA, ENT_QUOTES, 'UTF-8')).': '.$moneda.number_format($valorA,2,'.',',').
						  ' &nbsp;|&nbsp; '.
						  helper_reporteGeneralTituloMayuscula(htmlspecialchars($etiquetaB, ENT_QUOTES, 'UTF-8')).': '.$moneda.number_format($valorB,2,'.',',');

		if(abs($diferencia) >= 0.005)
			$html		.= '<div class="pr-cuadre-error"><strong>NO CUADRA: DIFERENCIA '.$moneda.number_format($diferencia,2,'.',',').'</strong><div class="pr-cuadre-detalle">'.$detalle.'</div></div>';
		else
			$html		.= '<div class="pr-cuadre-ok"><strong>CUADRADO</strong><div class="pr-cuadre-detalle">'.$detalle.'</div></div>';
	}

	return $html;
}

/**
 * Bloque de firmas de un estado financiero: una linea para firmar y la etiqueta debajo
 * por cada elemento, en columnas iguales. Se imprime y no se parte entre paginas.
 * @param array $etiquetas textos de las firmas (se escapan y pasan a mayusculas)
 * @return string HTML del bloque
 */
function helper_reporteContableFirmas($etiquetas = array('ELABORADO POR','REVISADO POR','AUTORIZADO POR')){
	$etiquetas	= is_array($etiquetas) ? $etiquetas : array($etiquetas);
	if(count($etiquetas) == 0)
		return '';

	$html		= '<div class="pr-firmas-contables">';
	foreach($etiquetas as $etiqueta){
		$html	.= '<div class="pr-firma-contable"><div class="pr-firma-linea"></div><div class="pr-firma-etiqueta">'.helper_reporteGeneralTituloMayuscula(htmlspecialchars((string)$etiqueta, ENT_QUOTES, 'UTF-8')).'</div></div>';
	}

	return $html.'</div>';
}

/**
 * Arma el contenido de una celda del pie de tabla de los reportes: cada etiqueta
 * (título del pie, SUMA, PROMEDIO) va en una línea y su valor en la línea de abajo,
 * para que los montos grandes no se solapen con los totales de las celdas vecinas.
 * @param array  $value      configuración de la columna (Total, Promedio, TotalValor, TituloFoot...)
 * @param int    $counterRow cantidad de registros mostrados (divisor del promedio)
 * @param string $prefijo    texto antepuesto al valor (ej. moneda), "" si no aplica
 * @return string HTML de la celda
 */
function helper_reporteGeneralCreatePieCelda($value,$counterRow,$prefijo = ""){
	$tituloFoot	= array_key_exists("TituloFoot",$value) ? $value["TituloFoot"] : "";
	$sumaryzar	= array_key_exists("Total",$value) ? $value["Total"] : False;
	$promedio	= array_key_exists("Promedio",$value) ? $value["Promedio"] : False;
	$totalValor	= array_key_exists("TotalValor",$value) ? (float)$value["TotalValor"] : 0;
	$sufijo		= array_key_exists("FiledSouceSufixCustom",$value) ? $value["FiledSouceSufixCustom"] : "";
	$prefijo	= $prefijo != "" ? $prefijo." " : "";
	$items		= array();

	if($sumaryzar)
		$items[] = array("SUMA", $prefijo.number_format($totalValor,2,'.',','));

	if($promedio){
		$valorPromedio	= $counterRow > 0 ? $totalValor / $counterRow : 0;
		$items[]		= array("PROMEDIO", $prefijo.number_format($valorPromedio,2,'.',',').($sufijo != "" ? " ".$sufijo : ""));
	}

	if($tituloFoot == "" && count($items) == 0)
		return "&nbsp;";

	$html = "";
	if($tituloFoot != "")
		$html = $html."<div class='pr-tfoot-label'>".$tituloFoot."</div>";

	foreach($items as $item){
		$html = $html."<div class='pr-tfoot-label'>".$item[0]."</div>";
		$html = $html."<div class='pr-tfoot-valor' title='".$item[1]."'>".$item[1]."</div>";
	}

	return $html;
}

/**
 * Atributos data-pr-* de una celda del pie de tabla. posme-report.js los usa para mostrar
 * un combo (Suma, Promedio, Minimo, Maximo, Conteo) en las columnas numericas y recalcular
 * el valor solo con las filas que quedan visibles al filtrar. El calculo inicial sale de la
 * configuracion de la columna: Total => suma, Promedio => promedio, ninguno => sin calculo.
 * @param array  $value   configuracion de la columna (Total, Promedio, TituloFoot, prefijos...)
 * @param string $prefijo prefijo tomado del registro (FiledSoucePrefix), "" si no aplica
 * @return string atributos HTML listos para insertar en el <th>
 */
function helper_reporteGeneralCreatePieAtributos($value,$prefijo = ""){
	$sumaryzar		= array_key_exists("Total",$value) ? $value["Total"] : False;
	$promedio		= array_key_exists("Promedio",$value) ? $value["Promedio"] : False;
	$prefijoCustom	= array_key_exists("FiledSoucePrefixCustom",$value) ? $value["FiledSoucePrefixCustom"] : "";
	$sufijo			= array_key_exists("FiledSouceSufixCustom",$value) ? $value["FiledSouceSufixCustom"] : "";
	$tituloFoot		= array_key_exists("TituloFoot",$value) ? $value["TituloFoot"] : "";
	$agregado		= $sumaryzar ? "suma" : ($promedio ? "promedio" : "ninguno");
	$prefijo		= $prefijoCustom != "" ? $prefijoCustom : $prefijo;

	return
		' data-pr-agg="'.$agregado.'"'.
		' data-pr-prefijo="'.htmlspecialchars((string)$prefijo, ENT_QUOTES).'"'.
		' data-pr-sufijo="'.htmlspecialchars((string)$sufijo, ENT_QUOTES).'"'.
		' data-pr-titulo="'.htmlspecialchars((string)$tituloFoot, ENT_QUOTES).'"';
}

function helper_reporteGeneralCreateTableVertical($objDetail,$configColumn,$maxColmun,$widht){
	
	
	
    $widht         = str_replace("px","", $widht);
	$table         =  
	'<table class="pr-table pr-vertical" style="
			width:'.$widht.';order-spacing: 10px;
		" >
			<tbody>
			';
			
		
	
			
			foreach($configColumn as $key => $value ){
				
				$valueField 			= ( $objDetail[ $value["FiledSouce"] ] );
				$tipoData				= $value["Formato"] ;
				$sumaryzar				= $value["Total"] ;
				$titulo					= helper_reporteGeneralTituloMayuscula($value["Titulo"]) ;				
				$prefix					= $value["FiledSoucePrefix"] ;
				$width					= $value["Width"] ;
				$width                  = str_replace("px","", $width);
			
				
				
				//Formato al valor
				if($tipoData == "Number"){
					$valueField = number_format($valueField,2,'.',',');						
				}
				else if($tipoData == "Date"){
					$valueField = (date_format(date_create($valueField),"Y-m-d"));
					$valueField = str_replace("-0001-11-30","0001-11-30",$valueField);
				}
			
				
				//Sumaryzar datos
				if($sumaryzar){
					$configColumn[$key]["TotalValor"] = $value["TotalValor"] + $valueField;
				}
				
				//Prefix					
				if($prefix != ""){
					$valueFieldPrefixValue 	= ( $i[ $value["FiledSoucePrefix"] ] );
					$valueField 			= $valueFieldPrefixValue." ".$valueField;
				}
			
				
				
				
				$table = $table. "<tr>";
				
					$table = $table. "<td nowrap class='pr-vlabel' style='text-align:".";width:167px;background-color:#00628e;color:white;' colspan='2'   >";
						$table		= $table.$titulo;
					$table = $table. "</td>";
					
				
				
					if($tipoData == "Number"){
					 
						$table = $table. "<td nowrap style='text-align:".$value["Alineacion"].";width:180px' >";
							$table		= $table. $valueField;
						$table = $table. "</td>";
						
						
						$table = $table. "<td nowrap style='text-align:".$value["Alineacion"].";width:".($widht-180-167)."px' colspan='".($value['Colspan']-2)."'  >";
							$table		= $table."	&nbsp;";
						$table = $table. "</td>";
					
						
					}
					else{
					 
						$table = $table. "<td nowrap style='text-align:".$value["Alineacion"].";width:auto' colspan='".($value['Colspan']-1)."'  >";
						
							$table		= $table. $valueField;
						$table = $table. "</td>";
						
					}
					
				
					
					
					
				$table = $table. "</tr>";	
				
			}
			
				
		$table = $table.'
			</tbody>
		</table>
		';
		
	return $table;
}

function helper_generateTableParaPdf($confiDetalle,$arrayDetalle){
	$cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
	
	return $cuerpo;
}

function helper_reporteA4TransactionMasterInvoiceGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ ,
	$dataSet = "" 
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   str_replace("PRF","PROFORMA No. ",strtoupper($objTransactionMastser->transactionNumber)) : str_replace("FAC","FACTURA No. ",strtoupper($objTransactionMastser->transactionNumber)) ;
	$tipoDocumento  = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   "PROFORMA": "FACTURA";
	$clientName		= ($objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName) ;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											".$dataSet["objBranch"]->address."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceRuc","Edificio Delta RUC: 888-080396-0001K")."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoicePhone","Teléfono: 2223-2314.")."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->identification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$total 		= 0;
	$subtotal 	= 0;
	$iva 		= 0;
	$descuento 	= 0;
	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$total 		= $total + $objDetail[$i]->amount ;
			$iva 		= $iva + ($objDetail[$i]->tax1 * $objDetail[$i]->quantity);
			$subtotal 	= $subtotal + ($objDetail[$i]->unitaryPrice * $objDetail[$i]->quantity);
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemNameLog."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." 0.00</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Subtotal</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>Descuentos</td>
										<td style='text-align:right'>".$objCurrency->simbol." 0.00</td>
									</tr>
									<tr>
										<td>Subtotal</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>IVA</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($iva,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>TOTAL:</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($objTransactionMastser->amount,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'>*=".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceOpcion1","Equipo seminuevo")." </td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceOpcion2","Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!")."
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia."<div style='page-break-before:always;' ></div>".$f_html_credito;
		else 
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	

  
	//wgonzalez	
	//wgonzalez $html	= $html."<tr>
    //wgonzalez                 <td colspan='1'>
    //wgonzalez                   Estado
    //wgonzalez                 </td>
	//wgonzalez				  <td colspan='2'>
    //wgonzalez                   ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
   
	//wgonzalez	
    //wgonzalez               <tr>
    //wgonzalez                 <td colspan='3'>
    //wgonzalez                   Tipo de Cambio: ".$tipoCambio."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
	//wgonzalez                    
       
    
    return $html;
}

function helper_reporteA4TransactionMasterInvoiceEbenezer(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
		
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
	$type    		= pathinfo($path, PATHINFO_EXTENSION);
	$data    		= file_get_contents($path);
	$base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
	$numberDocument = str_replace("FAC","SERIE \"A\" RECIBO No ",$objTransactionMastser->transactionNumber);
	$tipoDocumento  = "ABONO";
	$clientName		= $objEntidadNatural->firstName;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
	$html    = "";
	$html    = "
					<!--
					Online HTML, CSS and JavaScript editor to run code online.
					https://www.programiz.com/html/online-compiler/
					-->
					<!DOCTYPE html>
					<html lang='en'>
		
					<head>
					  <meta charset='UTF-8' />
					  <meta name='viewport' content='width=device-width, initial-scale=1.0' />
					  <style>
						
						@page {       
						  size: A4;   
						
						  
						  margin-top:25px;
						  margin-left:25px;
						  margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
						}
						table{
						  font-size: xx-small;
						  font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
						}
						td{
						  font-size: xx-small;
						  font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
						}
					  </style>
					</head>
		
					<body>
					";
		
		$f_html = 	  "
					  <table style='width:98%'>
						<tr>
						  <td  style='text-align:center;width:20%;text-align:left'>
							
						  </td>
						  <td  style='text-align:center;width:60%'>
								<h2 style='margin:0px' >CENTRO ESCOLAR PRIVADO ADVENTISTA EBEN-EZER MALPASILLO</h2>
								<h2 style='margin:0px' >CEPAEM</h2>
								<h2 style='margin:0px' >Antigua petronic 5c. al sur - Malpaisillo, León </h2>
						  </td>
						  <td style='width:20%;text-align: right;vertical-align: top;' >
							<img  src='".$base64."' width='70'  >
						  </td>
						</tr>
					</table>
					</br>
						";
		   
	$f_html = $f_html."
				
			";
			
			
	$f_html = $f_html."
			
				
				<table style='width:98%' >
					<tr>
						<td style='text-align:left;width:33%;vertical-align:bottom ' >
							<h2 style='margin:0px;color:blue' >RUC : ". $rucCompany ."</h2>
							<table style='width:100px ;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom." '>
								<tr>
									<td style='width:50px'> <h2 style='margin:0px;color:black' >Día</h2>
									</td>
									<td style='width:50px'> <h2 style='margin:0px;color:black' >Mes</h2>
									</td>
									<td style='width:50px'> <h2 style='margin:0px;color:black' >Año</h2>
									</td>
									<td style=''>.
									</td>
								</tr>
								<tr>
									<td>
										".(new \DateTime($objTransactionMastser->transactionOn))->format("d")."
									</td>
									<td>
										".(new \DateTime($objTransactionMastser->transactionOn))->format("m")."
									</td>
									<td>
										".(new \DateTime($objTransactionMastser->transactionOn))->format("Y")."
									</td>
									<td> 
									</td>
								</tr>
							</table>
						</td>
						<td style='text-align:center;width:33%; vertical-align:top' >
							<h1 style='margin:0px;color:black' >RECIBO DE INGRESO</h1>
						</td>
						<td style='text-align:right;width:33%; vertical-align:bottom' >
							<h2 style='margin:0px;' >[[TIPO_DOCUMENTO]]</h2>
							<h2 style='margin:0px;color:red' >". $numberDocument ."</h2>
							<h2 style='margin:0px' >POR C$: ".number_format($objTransactionMastser->amount,2,'.',',')."</h2>
						</td>
					</tr>
				</table>
				
				</br>
			";
			
		   

		   
	$f_html = $f_html."
				
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								Recibimos de:
							</td>
							<td style='width:500px;vertical-align:top;padding:5px;".$border_bottom."' >
								".$objEntidadNatural->firstName."
							</td>
							<td style='width:50px'>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								La cantidad de:
							</td>
							<td style='width:auto;vertical-align:top;padding:5px;".$border_bottom."' >
								".helper_GetLetras($objTransactionMastser->amount,"CORDOBAS CON ","")."
							</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								En concepto de:
							</td>
							<td style='width:auto;vertical-align:top;padding:5px;".$border_bottom."' >
								".$objTransactionMastser->note."
							</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
				   </table>
				   ";
				   
				   
	
		   
	$f_html = $f_html."
				
			";
				
	$f_html = $f_html."
				</br>
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' >
							<h1 style='margin:0px' >\"Educamos Para Redimir\"</h1>
							<h2 style='margin:0px' >No se aceptan devoluciones</h2>
						</td>
					</tr>	
				</table>
			";
			
		   

	
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>						
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>				
				</table>
			";
				

	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' >________________________</td>
						<td style='text-align:center' >________________________</td>						
					</tr>							
					<tr>
						<td style='text-align:center' >Entregue conforme</td>
						<td style='text-align:center' >Recibí conforme</td>						
					</tr>							
				</table>
			";
			
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		{
			$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia."<div style='page-break-before:always;' ></div>".$f_html_credito;
		}
		else 
		{
			//$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
			$f_html				= $f_html_original."</br></br></br></br></br>".$f_html_copia;
		}
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	
	return $html;
}

function helper_reporteA4TransactionMasterInvoiceA4Opcion1(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "", /*ruc*/
	$objListComanyParameter = "" /*parametros*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   str_replace("PRF","PROFORMA No. ",strtoupper($objTransactionMastser->transactionNumber)) : str_replace("FAC","FACTURA No. ",strtoupper($objTransactionMastser->transactionNumber)) ;
	$tipoDocumento  = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   "PROFORMA": "FACTURA";
	$clientName		= ($objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName) ;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: A4;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='150'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											".helper_getParameterFiltered($objListComanyParameter,"CORE_PROPIETARY_ADDRESS")->value."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											RUC: ".helper_getParameterFiltered($objListComanyParameter,"CORE_COMPANY_IDENTIFIER")->value."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Teléfono: ".helper_getParameterFiltered($objListComanyParameter,"WHATSAP_CURRENT_PROPIETARY_COMMERSE")->value."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											".getBehavio($objCompany->type,"web_tools_report_helper","reporteA4TransactionMasterInvoiceA4Opcion1AutorizationDgi","AUT.DGI. No. ASFC 02/0009/02/2023/2")."
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->identification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$total 		= 0;
	$subtotal 	= 0;
	$iva 		= 0;
	$descuento 	= 0;
	
	for($i = 0 ; $i < 150 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$total 		= $total + $objDetail[$i]->amount ;
			$iva 		= $iva + ($objDetail[$i]->tax1 * $objDetail[$i]->quantity);
			$subtotal 	= $subtotal + ($objDetail[$i]->unitaryPrice * $objDetail[$i]->quantity);
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemNameLog."</td>
					<td style='text-align:right;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2),2,".",",")."</td>
					<td style='text-align:right;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:right;width:70px' >".$objCurrency->simbol." 0.00</td>
					<td style='text-align:right;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		//-wgonzalez-else
		//-wgonzalez-{
		//-wgonzalez-	$f_html = $f_html."			
		//-wgonzalez-		<tr>
		//-wgonzalez-			<td style='text-align:center;width:70px' >&nbsp;</td>
		//-wgonzalez-			<td style='text-align:center;' >&nbsp;</td>
		//-wgonzalez-			<td style='text-align:center;width:70px' >&nbsp;</td>
		//-wgonzalez-			<td style='text-align:center;width:70px' >&nbsp;</td>
		//-wgonzalez-			<td style='text-align:center;width:70px' >&nbsp;</td>
		//-wgonzalez-			<td style='text-align:center;width:70px' >&nbsp;</td>
		//-wgonzalez-		<tr>
		//-wgonzalez-	";
		//-wgonzalez-}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Subtotal</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>Descuentos</td>
										<td style='text-align:right'>".$objCurrency->simbol." 0.00</td>
									</tr>
									<tr>
										<td>Subtotal</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>IVA</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($iva,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>TOTAL:</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($objTransactionMastser->amount,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'><!--*=Equipo seminuevo--></td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								<!--Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!-->
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia."<div style='page-break-before:always;' ></div>".$f_html_credito;
		else 
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	
       
    
    return $html;
}

function helper_reporteA4TransactionMasterInvoiceTitan(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   str_replace("PRF","PROFORMA No. ",strtoupper($objTransactionMastser->transactionNumber)) : str_replace("FAC","FACTURA No. ",strtoupper($objTransactionMastser->transactionNumber)) ;
	$tipoDocumento  = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   "PROFORMA": "FACTURA";
	$clientName		= ($objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName) ;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Plaza 101
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											RUC: 000000000
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Teléfono: 2223-2314
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->identification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$total 		= 0;
	$subtotal 	= 0;
	$iva 		= 0;
	$descuento 	= 0;
	
	for($i = 0 ; $i < 45 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$total 		= $total + $objDetail[$i]->amount ;
			$iva 		= $iva + ($objDetail[$i]->tax1 * $objDetail[$i]->quantity);
			$subtotal 	= $subtotal + ($objDetail[$i]->unitaryPrice * $objDetail[$i]->quantity);
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemNameLog."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." 0.00</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Subtotal</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>Descuentos</td>
										<td style='text-align:right'>".$objCurrency->simbol." 0.00</td>
									</tr>
									<tr>
										<td>Subtotal</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>IVA</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($iva,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>TOTAL:</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($objTransactionMastser->amount,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'>*=</td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								Gracias por su compra
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia."<div style='page-break-before:always;' ></div>".$f_html_credito;
		else 
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	

  
	//wgonzalez	
	//wgonzalez $html	= $html."<tr>
    //wgonzalez                 <td colspan='1'>
    //wgonzalez                   Estado
    //wgonzalez                 </td>
	//wgonzalez				  <td colspan='2'>
    //wgonzalez                   ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
   
	//wgonzalez	
    //wgonzalez               <tr>
    //wgonzalez                 <td colspan='3'>
    //wgonzalez                   Tipo de Cambio: ".$tipoCambio."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
	//wgonzalez                    
       
    
    return $html;
}


function helper_reporteA4TransactionMasterInvoiceLaptopStore(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   str_replace("PRF","PROFORMA No. ",strtoupper($objTransactionMastser->transactionNumber)) : str_replace("FAC","FACTURA No. ",strtoupper($objTransactionMastser->transactionNumber)) ;
	$tipoDocumento  = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   "PROFORMA": "FACTURA";
	$clientName		= ($objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName) ;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Barrio Riguera Talleres Modernos 4C.S, 1/2A 20V al Sur
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											RUC: 0012910650018M
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Teléfono: 8894-3974
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											<!--AUT.DGI. No. ASFC 02/0009/02/2023/2-->
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->identification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$total 		= 0;
	$subtotal 	= 0;
	$iva 		= 0;
	$descuento 	= 0;
	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$total 		= $total + $objDetail[$i]->amount ;
			$iva 		= $iva + ($objDetail[$i]->tax1 * $objDetail[$i]->quantity);
			$subtotal 	= $subtotal + ($objDetail[$i]->unitaryPrice * $objDetail[$i]->quantity);
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemNameLog."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." 0.00</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Subtotal</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>Descuentos</td>
										<td style='text-align:right'>".$objCurrency->simbol." 0.00</td>
									</tr>
									<tr>
										<td>Subtotal</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>IVA</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($iva,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>TOTAL:</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($objTransactionMastser->amount,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'>*=</td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								Laptop Nic Store
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia."<div style='page-break-before:always;' ></div>".$f_html_credito;
		else 
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	

  
	//wgonzalez	
	//wgonzalez $html	= $html."<tr>
    //wgonzalez                 <td colspan='1'>
    //wgonzalez                   Estado
    //wgonzalez                 </td>
	//wgonzalez				  <td colspan='2'>
    //wgonzalez                   ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
   
	//wgonzalez	
    //wgonzalez               <tr>
    //wgonzalez                 <td colspan='3'>
    //wgonzalez                   Tipo de Cambio: ".$tipoCambio."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
	//wgonzalez                    
       
    
    return $html;
}


function helper_reporteA4TransactionMasterInvoiceBpn(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   str_replace("PRF","PROFORMA No. ",strtoupper($objTransactionMastser->transactionNumber)) : str_replace("FAC","FACTURA No. ",strtoupper($objTransactionMastser->transactionNumber)) ;
	$tipoDocumento  = strpos($objTransactionMastser->transactionNumber ,"FAC") === false ?   "PROFORMA": "FACTURA";
	$clientName		= ($objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName) ;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='60'  height='80px'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Jinotega, Frente a casa materna
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 0010908920046P
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											<!--AUT.DGI. No. ASFC 02/0009/02/2023/2-->
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->identification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$total 		= 0;
	$subtotal 	= 0;
	$iva 		= 0;
	$descuento 	= 0;
	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$total 		= $total + $objDetail[$i]->amount ;
			$iva 		= $iva + ($objDetail[$i]->tax1 * $objDetail[$i]->quantity);
			$subtotal 	= $subtotal + ($objDetail[$i]->unitaryPrice * $objDetail[$i]->quantity);
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemNameLog."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." 0.00</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryPrice,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Subtotal</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>Descuentos</td>
										<td style='text-align:right'>".$objCurrency->simbol." 0.00</td>
									</tr>
									<tr>
										<td>Subtotal</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>IVA</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($iva,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>TOTAL:</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($objTransactionMastser->amount,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'><!-- *=Equipo seminuevo --> </td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								<!--Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!-->
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;//."<div style='page-break-before:always;' ></div>".$f_html_credito;
		else 
		$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	

  
	//wgonzalez	
	//wgonzalez $html	= $html."<tr>
    //wgonzalez                 <td colspan='1'>
    //wgonzalez                   Estado
    //wgonzalez                 </td>
	//wgonzalez				  <td colspan='2'>
    //wgonzalez                   ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
   
	//wgonzalez	
    //wgonzalez               <tr>
    //wgonzalez                 <td colspan='3'>
    //wgonzalez                   Tipo de Cambio: ".$tipoCambio."
    //wgonzalez                 </td>
    //wgonzalez               </tr>
	//wgonzalez                    
       
    
    return $html;
}



function helper_reporteA4TransactionMasterTransferOutputGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
	$statusName,
	$objDetail,	
    $objNaturalSource,
    $objNaturalTarget,
	$objWarehouse,
	$objWarehouseTarget
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("TSS","Transferencia Salida No: ",strtoupper($objTransactionMastser->transactionNumber)) ;
	$tipoDocumento  = "TRANSFERENCIA SALIDA";
	
	
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Carretera Masaya, Frente al colegio Teresiano 
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:120px'>".$statusName."</td>
						<td style='text-align:center;width:120px; font-weight: bold;'><!--Telefono--></td>
						<td style='text-align:center; font-weight: bold;'>".  "<!--LXYZLXYZ-->"  ."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Bodega Destino:</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>". $objWarehouseTarget->name ."</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Fecha</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objTransactionMastser->createdOn."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:120px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Bodega Origen:</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>" . $objWarehouse->name  ."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Orden / Cliente</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >". $objTransactionMastser->reference4 ."</td> 
					</tr>
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$cantidad 		= 0;	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$cantidad++;
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemName."</td>
					<td style='text-align:center;width:70px' >".number_format(round(0,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >"." 0.00</td>
					<td style='text-align:center;width:70px' >".number_format(round(0,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;height:20px' >
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								
							</td>
						</tr>
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								________________________________
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								________________________________
							</td>
						</tr>
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								". ($objNaturalSource ? ($objNaturalSource->firstName." ".$objNaturalSource->lastName) : "N/D") . "
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								".( $objNaturalTarget ? ( $objNaturalTarget->firstName." ".$objNaturalTarget->lastName) : "N/D" ) ." 
							</td>
						</tr>
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								Envia:
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								Recibe:
							</td>
						</tr>
				   </table>";
				   
				
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	
	
	$f_html_original 	= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	
	$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	$html 				= $html.$f_html."</body></html>";	
	
    
    return $html;
}


function helper_reporteA4TransactionMasterOutherOutputGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
	$statusName,
	$objDetail,
	$objWarehouse
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument =  str_replace("OSS", "Ajuste de Salida ", strtoupper($objTransactionMastser->transactionNumber) ); ;
	$tipoDocumento  = "SALIDA DE INVENTARIO";
	
	
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'> 											
											".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceAddress","Carretera Masaya, Frente al colegio Teresiano")."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$statusName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'><!--Telefono--></td>
						<td style='text-align:center; font-weight: bold;'>".  "<!--LXYZLXYZ-->"  ."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Bodega:</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>". $objWarehouse->name  ."</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Fecha</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objTransactionMastser->createdOn."</td>
					</tr>
					
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Envia:--></td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".   "  <!--N/D-->" ."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Cedula--></td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >". "<!--LXYZLXYZ-->"  ."</td> 
					</tr>
					
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$cantidad 		= 0;	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$cantidad++;
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemName."</td>
					<td style='text-align:center;width:70px' >".number_format(round(0,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >"." 0.00</td>
					<td style='text-align:center;width:70px' >".number_format(round(0,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'><!--No se aceptan devoluciones.--></td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Cantidad</td>
										<td style='text-align:right;width:70px'>".number_format ( round($cantidad,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td><!--Descuentos--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--Subtotal--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--IVA--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'><!--TOTAL:--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'><!--*=Equipo seminuevo--></td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	
	
	$f_html_original 	= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	
	$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	$html 				= $html.$f_html."</body></html>";	
	
    
    return $html;
}

function helper_reporteA4TransactionMasterOutherOutputA4Generic(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
	$statusName,
	$objDetail,
	$objWarehouse,
	$companyParameter
)
{
	 // En lugar de $this->core_web_parameter->..., instancias la librería directamente:
    $core_web_parameter = new \App\Libraries\core_web_parameter();    
    $path    			= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    $address			= $core_web_parameter->getParameterFiltered($companyParameter,"CORE_PROPIETARY_ADDRESS")->value;
	$ruc				= $core_web_parameter->getParameterFiltered($companyParameter,"CORE_COMPANY_IDENTIFIER")->value;
	$font_size1   		= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument =  str_replace("OSS", "Ajuste de Salida ", strtoupper($objTransactionMastser->transactionNumber) ); ;
	$tipoDocumento  = "SALIDA DE INVENTARIO";
	
	
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'> 											
											".$address."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: ".$ruc."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$statusName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'><!--Telefono--></td>
						<td style='text-align:center; font-weight: bold;'>".  "<!--LXYZLXYZ-->"  ."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Bodega:</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>". $objWarehouse->name  ."</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Fecha</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objTransactionMastser->createdOn."</td>
					</tr>
					
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Envia:--></td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".   "  <!--N/D-->" ."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Cedula--></td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >". "<!--LXYZLXYZ-->"  ."</td> 
					</tr>
					
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$cantidad 		= 0;	
	$subTotal		= 0;
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$cantidad++;
			$subTotal		= $subTotal + ($objDetail[$i]->unitaryCost  * $objDetail[$i]->quantity);
			$f_html 		= $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemName."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->unitaryCost,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >"." 0.00</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->unitaryCost,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'><!--No se aceptan devoluciones.--></td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>TOTAL</td>
										<td style='text-align:right;width:70px'>".number_format ( round($subTotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td><!--Descuentos--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--Subtotal--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--IVA--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'><!--TOTAL:--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'><!--*=Equipo seminuevo--></td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								".getBehavio($objCompany->type,"app_inventory_otheroutput","lblRptOutherOutputPhraseDocument","Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!")."
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	
	
	$f_html_original 	= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	
	$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	$html 				= $html.$f_html."</body></html>";	
	
    
    return $html;
}

function helper_reporteA4TransactionMasterOutherOutputGeneric(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
	$statusName,
	$objDetail,
	$objWarehouse
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument =  str_replace("OSS", "Ajuste de Salida ", strtoupper($objTransactionMastser->transactionNumber) ); ;
	$tipoDocumento  = "SALIDA DE INVENTARIO";
	$currencyName	= $objTransactionMastser->currencyID == 1 ? "C$" : "$";
	
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Carretera Masaya, Frente al colegio Teresiano 
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$statusName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'><!--Telefono--></td>
						<td style='text-align:center; font-weight: bold;'>".  "<!--LXYZLXYZ-->"  ."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Bodega:</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>". $objWarehouse->name  ."</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Fecha</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objTransactionMastser->createdOn."</td>
					</tr>
					
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Envia:--></td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".   "  <!--N/D-->" ."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Cedula--></td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >". "<!--LXYZLXYZ-->"  ."</td> 
					</tr>
					
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cost. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$cantidad 		= 0;	
	$subTotal		= 0;
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count 		= count($objDetail);
		if($i < $count)
		{
			$cantidad++;
			$subTotal	= $subTotal + (round($objDetail[$i]->unitaryCost,2)  * round($objDetail[$i]->quantity,2));
			$f_html 	= $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemName."</td>
					<td style='text-align:center;width:70px' >".$currencyName." ".number_format(round($objDetail[$i]->unitaryCost,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".$currencyName." 0.00</td>
					<td style='text-align:center;width:70px' >".$currencyName." ".number_format(round($objDetail[$i]->unitaryCost,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'><!--No se aceptan devoluciones.--></td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Cantidad</td>
										<td style='text-align:right;width:70px'>".$currencyName." ".number_format ( round($subTotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td><!--Descuentos--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--Subtotal--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--IVA--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'><!--TOTAL:--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'><!--*=Equipo seminuevo--></td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								-
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	
	
	$f_html_original 	= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	
	$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	$html 				= $html.$f_html."</body></html>";	
	
    
    return $html;
}


function helper_reporteA4TransactionMasterOutherInputGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
	$statusName,
	$objDetail,
	$objWarehouse
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = strtoupper($objTransactionMastser->transactionNumber) ;
	$tipoDocumento  = "SALIDA DE INVENTARIO";
	
	
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceAddress","Carretera Masaya, Frente al colegio Teresiano")."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceRuc","Edificio Delta RUC: 888-080396-0001K")."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$statusName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'><!--Telefono--></td>
						<td style='text-align:center; font-weight: bold;'>".  "<!--LXYZLXYZ-->"  ."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Bodega:</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>". $objWarehouse->name  ."</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Fecha</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objTransactionMastser->createdOn."</td>
					</tr>
					
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Envia:--></td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".   "  <!--N/D-->" ."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' ><!--Cedula--></td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >". "<!--LXYZLXYZ-->"  ."</td> 
					</tr>
					
				</table>
			";
			
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$cantidad 		= 0;	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$cantidad++;
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemName."</td>
					<td style='text-align:center;width:70px' >".number_format(round(0,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >"." 0.00</td>
					<td style='text-align:center;width:70px' >".number_format(round(0,2)  * round($objDetail[$i]->quantity,2)   ,2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'><!--No se aceptan devoluciones.--></td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Cantidad</td>
										<td style='text-align:right;width:70px'>".number_format ( round($cantidad,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td><!--Descuentos--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--Subtotal--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td><!--IVA--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'><!--TOTAL:--></td>
										<td style='text-align:right'><!--0.00--></td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'><!--*=Equipo seminuevo--></td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceOpcion2","Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!")."
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	
	
	$f_html_original 	= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	
	$f_html				= $f_html_original."<div style='page-break-before:always;' ></div>".$f_html_copia;
	$html 				= $html.$f_html."</body></html>";	
	
    
    return $html;
}



function helper_reporteA4mmTransactionMasterInputUnpostGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("ESP","COMPRA No ", $objTransactionMastser->transactionNumber);
	$tipoDocumento  = "COMPRA";
	$clientName		= $objEntidadNatural->firstName;
	$telefono  		= "";
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>											
											".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceAddress","Carretera Masaya, Frente al colegio Teresiano")."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>											
											".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceRuc","Edificio Delta RUC: 888-080396-0001K")."
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
	/*
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->numberIdentification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
	*/
	
	
	/*
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
	*/ 	
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$total 		= 0;
	$subtotal 	= 0;
	$iva 		= 0;
	$descuento 	= 0;
	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$total 		= $total + $objDetail[$i]->cost;
			$iva 		= $iva + $objDetail[$i]->tax1;
			$subtotal 	= $subtotal + $objDetail[$i]->cost;
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemName."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->unitaryCost,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." 0.00</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round($objDetail[$i]->cost,2),2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->reference1,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Subtotal</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>Descuentos</td>
										<td style='text-align:right'>".$objCurrency->simbol." 0.00</td>
									</tr>
									<tr>
										<td>Subtotal</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>IVA</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($iva,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>TOTAL:</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($objTransactionMastser->amount,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'>*=".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceOpcion1","Equipo seminuevo")."</td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								".getBehavio($objCompany->type,"app_invoice_billing","lblRptInvoiceOpcion2","Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!")."
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original;
		else 
		$f_html				= $f_html_original;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	

              
       
    
    return $html;
}

function helper_reporteA4mmTransactionMasterTallerGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $objData,
  $statusName = "", /*estado*/
  $causalName = "",
  $datView = ""
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "TALLER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: Legal;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
                      <tr>
						<td  style='vertical-align:top;text-align:center;width:33%;text-align:left'>
                          <img  src='".$base64."' width='200px' height='100px'  >
                        </td>
						<td style='vertical-align:middle;text-align:center;width:33%;text-align:center; font-weight: bold;font-size:".$font_size1."'>
							HOJA DE INGRESO
						</td>
                        <td  style='vertical-align:top;text-align:center;width:33%'>
							<table style='width:100%'>
							  <tr>
								<td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
								". $numberDocument ."
								</td>
							  </tr>
							  
							  <tr>
								<td style='text-align:center'>
								  ". $datView["objBranch"]->address."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptPhone","Servicio Tecnico: 5863-7406") ."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								&nbsp;
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptRed","Siguenos! Global Pro Nicaragua") ."
								</td>
							  </tr>
							</table>
                        </td>
                      </tr>
        </table>
        
          ";
		   
	$f_html = $f_html."
		  <table style='width:98%' >
			<tr>
			  <td>&nbsp;</td>
			</tr>			
		  </table>	
		";
		
      

$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='width:20px;text-align:left;vertical-align:top;' >
				Nombre:
            </td>
            <td style='width:180px;vertical-align:top;' >	
				".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='width:20px;vertical-align:top;' >									              
				Marca:
            </td>
			<td style='width:120px;vertical-align:top;' >	
				".$objData["objItemMarca"]->name."
            </td>
			<td style='width:60px;vertical-align:top;' >									              
				No. Orden:
            </td>
            <td  style='width:120px;text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionNumber."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Teléfono:
            </td>
            <td style='vertical-align:top;' >									              
				".$objData["objCustomer"]->phoneNumber."
            </td>
			<td style='vertical-align:top;' >									              
				Modelo:
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMasterInfo"]->reference2."
            </td>
			<td style='vertical-align:top;' >									              
				Fecha:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionOn."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Articulo
            </td>
            <td style='vertical-align:top;' >				
				".$objData["objItemArticulo"]->name."
            </td>
			<td style='vertical-align:top;' >									              
				Serie
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMaster"]->reference4."
            </td>
			<td style='vertical-align:top;' >									              
				Técnico:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objEmployerNatural"]->firstName."
            </td>            
          </tr>
         </table>";
         
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:center;vertical-align:top;widht:auto;font-weight: bold;' >              
				Problema reportado
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;widht:auto;' >              
				".$objData["objTransactionMaster"]->reference2."
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:center;vertical-align:top;width:auto;font-weight: bold;' >              
				Nota
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;width:auto;' >              
				<table style='width:100%'>
					<tr>
						<td colspan='3'>
							".$objData["objTransactionMaster"]->reference1."
						</td>
					</tr>
					<tr>
						<td style='width:150px'>
							Deja cargador o Accesorios:
						</td>
						<td style='text-align:left'>
							".$objData["objItemAccesorios"]->name."
						</td>
						<td>
							EXPERTOS EN REPARACION Y MANTENIMIENTO
						</td>
					</tr>
				</table>
            </td>                 
          </tr>
         </table>";
		 
		 
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    
    
$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion1","GLOBAL PRO NO se hace reponsable de pérdidas de informacion, por lo cual solicitamos antes
			  hacer un respaldo a Nuestros clientes.") ."
            </td>
          </tr>
		  <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>			  
			  ".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion2","El Costo del diagnóstico es de C$ 450.00 si decide realizar la reparacion, NO pagara diagnostico.
			  Despues de 30 dias de notificar que el equipo está listo para ser retirado, se cobrara $1 diario por 
			  concepto de Almacenamiento, despues de 6 meses se procedera a liquidar el equipo.
			  Toda reparación de GLOBAL PRO, cuenta con 3 meses de garantia") ."
            </td>
          </tr>
        </table>";
		
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";

$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    

$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ---------------------------------
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold;'>              
			  
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomer"]->identification."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  
        </table>";


  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}

function helper_reporteA4mmTransactionMasterTallerFrioTec(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,
  $objParameterTelefono, /*telefono*/
  $objData,
  $statusName = "", /*estado*/
  $causalName = "",
  $datView = ""
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;

	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";

	$type    		= pathinfo($path, PATHINFO_EXTENSION);
	$data    		= file_get_contents($path);
	$base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
	$numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);

	//Datos del cliente
	$customerName			= helper_RequestGetValueObjet($objData["objCustomerNatural"],"firstName","");
	$customerLastName		= helper_RequestGetValueObjet($objData["objCustomerNatural"],"lastName","");
	$customerFullName		= trim($customerName." ".$customerLastName);
	$customerIdentification	= helper_RequestGetValueObjet($objData["objCustomer"],"identification","");
	$customerPhone			= helper_RequestGetValueObjet($objData["objCustomer"],"phoneNumber","");
	$customerAddressDetail	= helper_RequestGetValueObjet($objData["objCustomer"],"address","");
	$customerLocation		= helper_RequestGetValueObjet($objData["objCustomer"],"location","");

	//Ubicacion del cliente (pais / departamento / municipio) resueltos a nombre
	$customerCountryName	= isset($objData["objCustomerCountry"]) ? helper_RequestGetValueObjet($objData["objCustomerCountry"],"name","") : "";
	$customerStateName		= isset($objData["objCustomerState"])   ? helper_RequestGetValueObjet($objData["objCustomerState"],"name","")   : "";
	$customerCityName		= isset($objData["objCustomerCity"])    ? helper_RequestGetValueObjet($objData["objCustomerCity"],"name","")    : "";

	//Direccion completa del cliente: pais, departamento, municipio, location y address
	$customerAddressParts	= array_filter(array(
								$customerCountryName,
								$customerStateName,
								$customerCityName,
								$customerLocation,
								$customerAddressDetail
							), function($v){ return trim($v) !== ""; });
	$customerAddress		= implode(", ", $customerAddressParts);

	//Datos del activo fijo
	$objFixedAsset			= isset($objData["objFixedAsset"]) ? $objData["objFixedAsset"] : false;
	$faCode					= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"fixedAssentCode","") : "";
	$faName					= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"name","") : "";
	$faDescription			= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"description","") : "";
	$faModelNumber			= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"modelNumber","") : "";
	$faMarca				= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"marca","") : "";
	$faChasisNumber			= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"chasisNumber","") : "";
	$faYear					= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"year","") : "";

	//Campos adicionales del activo fijo
	$faTipoAire				= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"reference1","") : "";
	$faReferencia			= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"reference2","") : "";
	$faVoltaje				= isset($objData["objFixedAssetVoltaje"])    ? helper_RequestGetValueObjet($objData["objFixedAssetVoltaje"],"description","")  : "";
	$faEficiencia			= isset($objData["objFixedAssetEficiencia"]) ? helper_RequestGetValueObjet($objData["objFixedAssetEficiencia"],"name","")     : "";
	$faCategoria			= isset($objData["objFixedAssetCategoria"])  ? helper_RequestGetValueObjet($objData["objFixedAssetCategoria"],"name","")      : "";

	//Ubicacion del activo fijo (pais / ciudad / municipio) resueltos a nombre
	$faCountryName			= isset($objData["objFixedAssetCountry"])      ? helper_RequestGetValueObjet($objData["objFixedAssetCountry"],"name","")      : "";
	$faCityName				= isset($objData["objFixedAssetCity"])         ? helper_RequestGetValueObjet($objData["objFixedAssetCity"],"name","")         : "";
	$faMunicipalityName		= isset($objData["objFixedAssetMunicipality"]) ? helper_RequestGetValueObjet($objData["objFixedAssetMunicipality"],"name","") : "";
	$faAddressDetail		= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"address","") : "";

	//Direccion completa del activo fijo: pais, ciudad, municipio y address
	$faAddressParts			= array_filter(array(
								$faCountryName,
								$faCityName,
								$faMunicipalityName,
								$faAddressDetail
							), function($v){ return trim($v) !== ""; });
	$faAddress				= implode(", ", $faAddressParts);

	//Datos del taller
	$tallerMarca			= helper_RequestGetValueObjet($objData["objItemMarca"],"name","");
	$tallerArticulo			= helper_RequestGetValueObjet($objData["objItemArticulo"],"name","");
	$tallerAccesorios		= helper_RequestGetValueObjet($objData["objItemAccesorios"],"name","");
	$tallerModelo			= helper_RequestGetValueObjet($objData["objTransactionMasterInfo"],"reference2","");
	$tallerSerie			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"reference4","");
	//Nombre completo del tecnico (nombre y apellido)
	$tallerTecnico			= trim(helper_RequestGetValueObjet($objData["objEmployerNatural"],"firstName","")." ".helper_RequestGetValueObjet($objData["objEmployerNatural"],"lastName",""));
	$tallerFecha			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"transactionOn","");
	//Fecha de servicio con hora en formato 12 horas (AM / PM)
	$tallerFecha			= $tallerFecha != "" ? date("Y-m-d h:i A", strtotime($tallerFecha)) : "";
	$tallerFechaDocumento	= helper_RequestGetValueObjet($objData["objTransactionMaster"],"createdOn","");
	//Fecha de documento con hora en formato 12 horas (AM / PM)
	$tallerFechaDocumento	= $tallerFechaDocumento != "" ? date("Y-m-d h:i A", strtotime($tallerFechaDocumento)) : "";
	//Detalle del tipo de servicio (campo txtReferenceClientName de la pantalla)
	$tallerDetalleServicio	= trim((string)helper_RequestGetValueObjet($objData["objTransactionMasterInfo"],"referenceClientName",""));
	$tallerNumero			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"transactionNumber","");
	$tallerProblema			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"reference2","");
	$tallerNota				= helper_RequestGetValueObjet($objData["objTransactionMaster"],"reference1","");
	$tallerSolucion			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"reference3","");
	$tallerEstadoEquipo		= isset($objData["objItemEstadoEquipo"]) ? helper_RequestGetValueObjet($objData["objItemEstadoEquipo"],"name","") : "";

	//Si problema / nota estan vacios se deja un espacio en blanco para escribir a mano sobre la hoja
	$styleProblema			= trim($tallerProblema) === "" ? "height:70px;" : "";
	$styleNota				= trim($tallerNota)     === "" ? "height:70px;" : "";
	$tallerProblema			= trim($tallerProblema) === "" ? "&nbsp;" : $tallerProblema;
	$tallerNota				= trim($tallerNota)     === "" ? "&nbsp;" : $tallerNota;
	$tallerVisitaTecnica	= helper_RequestGetValueObjet($objData["objTransactionMaster"],"nextVisit","");
	$tallerVisitaTecnica	= ($tallerVisitaTecnica && strtotime($tallerVisitaTecnica)) ? date("Y-m-d h:i A", strtotime($tallerVisitaTecnica)) : $tallerVisitaTecnica;

	$html    = "
                  <!DOCTYPE html>
                  <html lang='en'>
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
                      @page {
                        size: Legal;
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						border-collapse: collapse;
                      }
                    </style>
                  </head>
                  <body>
        ";

	//Encabezado con logo
	$f_html = "
                    <table style='width:98%'>
                      <tr>
						<td  style='vertical-align:top;text-align:center;width:33%;text-align:left'>
                          <img  src='".$base64."' width='200px' height='100px'  >
                        </td>
						<td style='vertical-align:middle;text-align:center;width:33%;text-align:center; font-weight: bold;font-size:".$font_size1."'>
							HOJA DE INGRESO - TALLER
						</td>
                        <td  style='vertical-align:top;text-align:center;width:33%'>
							<table style='width:100%'>
							  <tr>
								<td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
								". $numberDocument ."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								  ". $datView["objBranch"]->address."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptPhone","Servicio Tecnico") ."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								  ".$objCompany->address."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								  Tel: ".$objParameterTelefono->value."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>&nbsp;</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptRed","") ."
								</td>
							  </tr>
							</table>
                        </td>
                      </tr>
        </table>
          ";

	$f_html = $f_html."
		  <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
		";

	//Datos del Cliente (completos)
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td colspan='4' style='text-align:center;vertical-align:top;font-weight: bold;' >
				DATOS DEL CLIENTE
            </td>
          </tr>
          <tr>
            <td  style='width:80px;text-align:left;vertical-align:top;font-weight: bold;' >Nombre:</td>
            <td style='width:250px;vertical-align:top;' >".$customerFullName."</td>
			<td style='width:80px;vertical-align:top;font-weight: bold;' >Identificación:</td>
			<td style='width:200px;vertical-align:top;' >".$customerIdentification."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Teléfono:</td>
            <td style='vertical-align:top;' >".$customerPhone."</td>
			<td style='vertical-align:top;font-weight: bold;' >Dirección:</td>
			<td style='vertical-align:top;' >".$customerAddress."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Datos del Activo Fijo (completos)
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td colspan='4' style='text-align:center;vertical-align:top;font-weight: bold;' >
				DATOS DEL ACTIVO FIJO
            </td>
          </tr>
          <tr>
            <td  style='width:80px;text-align:left;vertical-align:top;font-weight: bold;' >Código:</td>
            <td style='width:250px;vertical-align:top;' >".$faCode."</td>
			<td style='width:80px;vertical-align:top;font-weight: bold;' >Nombre:</td>
			<td style='width:200px;vertical-align:top;' >".$faName."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Marca:</td>
            <td style='vertical-align:top;' >".$faMarca."</td>
			<td style='vertical-align:top;font-weight: bold;' >Modelo:</td>
			<td style='vertical-align:top;' >".$faModelNumber."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >BTU:</td>
            <td colspan='3' style='vertical-align:top;' >".$faChasisNumber."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Tipo de Aire:</td>
            <td style='vertical-align:top;' >".$faTipoAire."</td>
			<td style='vertical-align:top;font-weight: bold;' >Referencia:</td>
			<td style='vertical-align:top;' >".$faReferencia."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Voltaje:</td>
            <td style='vertical-align:top;' >".$faVoltaje."</td>
			<td style='vertical-align:top;font-weight: bold;' >Eficiencia:</td>
			<td style='vertical-align:top;' >".$faEficiencia."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Categoría:</td>
            <td colspan='3' style='vertical-align:top;' >".$faCategoria."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Dirección:</td>
            <td colspan='3' style='vertical-align:top;' >".$faAddress."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Descripción:</td>
            <td colspan='3' style='vertical-align:top;' >".$faDescription."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Datos del Taller (completos)
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td colspan='4' style='text-align:center;vertical-align:top;font-weight: bold;' >
				DATOS DEL TALLER
            </td>
          </tr>
          <tr>
            <td  style='width:80px;text-align:left;vertical-align:top;font-weight: bold;' >No. Orden:</td>
            <td style='width:250px;vertical-align:top;' >".$tallerNumero."</td>
			<td style='width:80px;vertical-align:top;font-weight: bold;' >Fecha de servicio:</td>
			<td style='width:200px;vertical-align:top;' >".$tallerFecha."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Tipo de servicio:</td>
            <td style='vertical-align:top;' >".$tallerArticulo."</td>
			<td style='vertical-align:top;font-weight: bold;white-space:nowrap;' >Fecha de documento:</td>
			<td style='vertical-align:top;' >".$tallerFechaDocumento."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;white-space:nowrap;' >Detalle del servicio:</td>
            <td colspan='3' style='vertical-align:top;' >".($tallerDetalleServicio != "" ? htmlspecialchars($tallerDetalleServicio) : "&nbsp;")."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Técnico:</td>
            <td style='vertical-align:top;' >".$tallerTecnico."</td>
			<td style='vertical-align:top;font-weight: bold;' >Estado del equipo:</td>
			<td style='vertical-align:top;' >".$tallerEstadoEquipo."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Estado:</td>
            <td colspan='3' style='vertical-align:top;' >".$statusName."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Seguimiento:</td>
            <td colspan='3' style='vertical-align:top;' >".$tallerVisitaTecnica."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Accesorios:</td>
            <td colspan='3' style='vertical-align:top;' >".$tallerAccesorios."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Problema reportado y nota
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:center;vertical-align:top;font-weight: bold;' >Problema reportado</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;".$styleProblema."' >".$tallerProblema."</td>
          </tr>

		  <tr>
            <td  style='text-align:center;vertical-align:top;font-weight: bold;' >Nota</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;".$styleNota."' >".$tallerNota."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Condiciones
	$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion1","FrioTec no se hace responsable de pérdidas de información.") ."
            </td>
          </tr>
		  <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			  ".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion2","Toda reparación cuenta con garantía según condiciones del taller.") ."
            </td>
          </tr>
        </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Firma del cliente y del tecnico
	$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;font-weight: bold'>---------------------------------</td>
			<td style='text-align:center;font-weight: bold'>&nbsp;</td>
			<td style='text-align:center;font-weight: bold'>---------------------------------</td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold'>".$customerFullName."</td>
			<td style='text-align:center;font-weight: bold'>&nbsp;</td>
			<td style='text-align:center;font-weight: bold'>".$tallerTecnico."</td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold;'>Firma del cliente</td>
			<td style='text-align:center;font-weight: bold'>&nbsp;</td>
			<td style='text-align:center;font-weight: bold'>Firma del técnico</td>
          </tr>
        </table>";

	$html 				= $html.$f_html."</body></html>";
	return $html;
}

function helper_reporteA4mmTransactionMasterTallerOutputFrioTec(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,
  $objParameterTelefono, /*telefono*/
  $objData,
  $statusName = "", /*estado*/
  $causalName = "",
  $datView = ""
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;

	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";

	$type    		= pathinfo($path, PATHINFO_EXTENSION);
	$data    		= file_get_contents($path);
	$base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
	$numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);

	//Datos del cliente
	$customerName			= helper_RequestGetValueObjet($objData["objCustomerNatural"],"firstName","");
	$customerLastName		= helper_RequestGetValueObjet($objData["objCustomerNatural"],"lastName","");
	$customerFullName		= trim($customerName." ".$customerLastName);
	$customerIdentification	= helper_RequestGetValueObjet($objData["objCustomer"],"identification","");
	$customerPhone			= helper_RequestGetValueObjet($objData["objCustomer"],"phoneNumber","");
	$customerAddressDetail	= helper_RequestGetValueObjet($objData["objCustomer"],"address","");
	$customerLocation		= helper_RequestGetValueObjet($objData["objCustomer"],"location","");

	//Ubicacion del cliente (pais / departamento / municipio) resueltos a nombre
	$customerCountryName	= isset($objData["objCustomerCountry"]) ? helper_RequestGetValueObjet($objData["objCustomerCountry"],"name","") : "";
	$customerStateName		= isset($objData["objCustomerState"])   ? helper_RequestGetValueObjet($objData["objCustomerState"],"name","")   : "";
	$customerCityName		= isset($objData["objCustomerCity"])    ? helper_RequestGetValueObjet($objData["objCustomerCity"],"name","")    : "";

	//Direccion completa del cliente: pais, departamento, municipio, location y address
	$customerAddressParts	= array_filter(array(
								$customerCountryName,
								$customerStateName,
								$customerCityName,
								$customerLocation,
								$customerAddressDetail
							), function($v){ return trim($v) !== ""; });
	$customerAddress		= implode(", ", $customerAddressParts);

	//Datos del activo fijo
	$objFixedAsset			= isset($objData["objFixedAsset"]) ? $objData["objFixedAsset"] : false;
	$faCode					= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"fixedAssentCode","") : "";
	$faName					= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"name","") : "";
	$faDescription			= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"description","") : "";
	$faMarca				= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"marca","") : "";
	$faChasisNumber			= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"chasisNumber","") : "";
	$faAddressDetail		= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"address","") : "";

	//Campos adicionales del activo fijo
	$faTipoAire				= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"reference1","") : "";
	$faReferencia			= $objFixedAsset ? helper_RequestGetValueObjet($objFixedAsset,"reference2","") : "";
	$faVoltaje				= isset($objData["objFixedAssetVoltaje"])    ? helper_RequestGetValueObjet($objData["objFixedAssetVoltaje"],"description","")  : "";
	$faEficiencia			= isset($objData["objFixedAssetEficiencia"]) ? helper_RequestGetValueObjet($objData["objFixedAssetEficiencia"],"name","")     : "";
	$faCategoria			= isset($objData["objFixedAssetCategoria"])  ? helper_RequestGetValueObjet($objData["objFixedAssetCategoria"],"name","")      : "";

	//Ubicacion del activo fijo (pais / ciudad / municipio) resueltos a nombre
	$faCountryName			= isset($objData["objFixedAssetCountry"])      ? helper_RequestGetValueObjet($objData["objFixedAssetCountry"],"name","")      : "";
	$faCityName				= isset($objData["objFixedAssetCity"])         ? helper_RequestGetValueObjet($objData["objFixedAssetCity"],"name","")         : "";
	$faMunicipalityName		= isset($objData["objFixedAssetMunicipality"]) ? helper_RequestGetValueObjet($objData["objFixedAssetMunicipality"],"name","") : "";

	//Direccion completa del activo fijo: pais, ciudad, municipio y address
	$faAddressParts			= array_filter(array(
								$faCountryName,
								$faCityName,
								$faMunicipalityName,
								$faAddressDetail
							), function($v){ return trim($v) !== ""; });
	$faAddress				= implode(", ", $faAddressParts);

	//Datos del taller
	$tallerArticulo			= helper_RequestGetValueObjet($objData["objItemArticulo"],"name","");
	$tallerAccesorios		= helper_RequestGetValueObjet($objData["objItemAccesorios"],"name","");
	//Nombre completo del tecnico (nombre y apellido)
	$tallerTecnico			= trim(helper_RequestGetValueObjet($objData["objEmployerNatural"],"firstName","")." ".helper_RequestGetValueObjet($objData["objEmployerNatural"],"lastName",""));
	$tallerFecha			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"transactionOn","");
	//Fecha de servicio con hora en formato 12 horas (AM / PM)
	$tallerFecha			= $tallerFecha != "" ? date("Y-m-d h:i A", strtotime($tallerFecha)) : "";
	$tallerFechaDocumento	= helper_RequestGetValueObjet($objData["objTransactionMaster"],"createdOn","");
	//Fecha de documento con hora en formato 12 horas (AM / PM)
	$tallerFechaDocumento	= $tallerFechaDocumento != "" ? date("Y-m-d h:i A", strtotime($tallerFechaDocumento)) : "";
	//Detalle del tipo de servicio (campo txtReferenceClientName de la pantalla)
	$tallerDetalleServicio	= trim((string)helper_RequestGetValueObjet($objData["objTransactionMasterInfo"],"referenceClientName",""));
	$tallerNumero			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"transactionNumber","");
	$tallerProblema			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"reference2","");
	$tallerNota				= helper_RequestGetValueObjet($objData["objTransactionMaster"],"reference1","");
	$tallerSolucion			= helper_RequestGetValueObjet($objData["objTransactionMaster"],"reference3","");
	$tallerEstadoEquipo		= isset($objData["objItemEstadoEquipo"]) ? helper_RequestGetValueObjet($objData["objItemEstadoEquipo"],"name","") : "";
	$tallerVisitaTecnica	= helper_RequestGetValueObjet($objData["objTransactionMaster"],"nextVisit","");

	//Si problema / nota / solucion estan vacios se deja un espacio en blanco para escribir a mano sobre la hoja
	$styleProblema			= trim($tallerProblema) === "" ? "height:70px;" : "";
	$styleNota				= trim($tallerNota)     === "" ? "height:70px;" : "";
	$styleSolucion			= trim($tallerSolucion) === "" ? "height:70px;" : "";
	$tallerProblema			= trim($tallerProblema) === "" ? "&nbsp;" : $tallerProblema;
	$tallerNota				= trim($tallerNota)     === "" ? "&nbsp;" : $tallerNota;
	$tallerSolucion			= trim($tallerSolucion) === "" ? "&nbsp;" : $tallerSolucion;

	//Monto de la salida
	$simbolMoneda			= isset($objCurrency->simbol) ? $objCurrency->simbol : "";
	$montoSalida			= $simbolMoneda." ".number_format(round($objTransactionMastser->amount,2),2,".",",");

	$html    = "
                  <!DOCTYPE html>
                  <html lang='en'>
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
                      @page {
                        size: Legal;
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						border-collapse: collapse;
                      }
                    </style>
                  </head>
                  <body>
        ";

	//Encabezado con logo
	$f_html = "
                    <table style='width:98%'>
                      <tr>
						<td  style='vertical-align:top;text-align:center;width:33%;text-align:left'>
                          <img  src='".$base64."' width='200px' height='100px'  >
                        </td>
						<td style='vertical-align:middle;text-align:center;width:33%;text-align:center; font-weight: bold;font-size:".$font_size1."'>
							HOJA DE SALIDA - TALLER
						</td>
                        <td  style='vertical-align:top;text-align:center;width:33%'>
							<table style='width:100%'>
							  <tr>
								<td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
								". $numberDocument ."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptPhone","Servicio Tecnico") ."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								  ".$objCompany->address."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								  Tel: ".$objParameterTelefono->value."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>&nbsp;</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptRed","") ."
								</td>
							  </tr>
							</table>
                        </td>
                      </tr>
        </table>
          ";

	$f_html = $f_html."
		  <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
		";

	//Datos del Cliente
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td colspan='4' style='text-align:center;vertical-align:top;font-weight: bold;' >
				DATOS DEL CLIENTE
            </td>
          </tr>
          <tr>
            <td  style='width:80px;text-align:left;vertical-align:top;font-weight: bold;' >Nombre:</td>
            <td style='width:250px;vertical-align:top;' >".$customerFullName."</td>
			<td style='width:80px;vertical-align:top;font-weight: bold;' >Identificación:</td>
			<td style='width:200px;vertical-align:top;' >".$customerIdentification."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Teléfono:</td>
            <td style='vertical-align:top;' >".$customerPhone."</td>
			<td style='vertical-align:top;font-weight: bold;' >Dirección:</td>
			<td style='vertical-align:top;' >".$customerAddress."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Datos del Activo Fijo
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td colspan='4' style='text-align:center;vertical-align:top;font-weight: bold;' >
				DATOS DEL ACTIVO FIJO
            </td>
          </tr>
          <tr>
            <td  style='width:80px;text-align:left;vertical-align:top;font-weight: bold;' >Código:</td>
            <td style='width:250px;vertical-align:top;' >".$faCode."</td>
			<td style='width:80px;vertical-align:top;font-weight: bold;' >Nombre:</td>
			<td style='width:200px;vertical-align:top;' >".$faName."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Marca:</td>
            <td style='vertical-align:top;' >".$faMarca."</td>
			<td style='vertical-align:top;font-weight: bold;' >BTU:</td>
			<td style='vertical-align:top;' >".$faChasisNumber."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Tipo de Aire:</td>
            <td style='vertical-align:top;' >".$faTipoAire."</td>
			<td style='vertical-align:top;font-weight: bold;' >Referencia:</td>
			<td style='vertical-align:top;' >".$faReferencia."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Voltaje:</td>
            <td style='vertical-align:top;' >".$faVoltaje."</td>
			<td style='vertical-align:top;font-weight: bold;' >Eficiencia:</td>
			<td style='vertical-align:top;' >".$faEficiencia."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Categoría:</td>
            <td colspan='3' style='vertical-align:top;' >".$faCategoria."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Dirección:</td>
            <td colspan='3' style='vertical-align:top;' >".$faAddress."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Descripción:</td>
            <td colspan='3' style='vertical-align:top;' >".$faDescription."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Datos del Taller
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td colspan='4' style='text-align:center;vertical-align:top;font-weight: bold;' >
				DATOS DEL TALLER
            </td>
          </tr>
          <tr>
            <td  style='width:80px;text-align:left;vertical-align:top;font-weight: bold;' >No. Orden:</td>
            <td style='width:250px;vertical-align:top;' >".$tallerNumero."</td>
			<td style='width:80px;vertical-align:top;font-weight: bold;white-space:nowrap;' >Fecha de servicio:</td>
			<td style='width:200px;vertical-align:top;' >".$tallerFecha."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Tipo de servicio:</td>
            <td style='vertical-align:top;' >".$tallerArticulo."</td>
			<td style='vertical-align:top;font-weight: bold;white-space:nowrap;' >Fecha de documento:</td>
			<td style='vertical-align:top;' >".$tallerFechaDocumento."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;white-space:nowrap;' >Detalle del servicio:</td>
            <td colspan='3' style='vertical-align:top;' >".($tallerDetalleServicio != "" ? htmlspecialchars($tallerDetalleServicio) : "&nbsp;")."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Técnico:</td>
            <td style='vertical-align:top;' >".$tallerTecnico."</td>
			<td style='vertical-align:top;font-weight: bold;' >Estado del equipo:</td>
			<td style='vertical-align:top;' >".$tallerEstadoEquipo."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Estado:</td>
            <td colspan='3' style='vertical-align:top;' >".$statusName."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Visita técnica:</td>
            <td style='vertical-align:top;' >".$tallerVisitaTecnica."</td>
			<td style='vertical-align:top;font-weight: bold;' >Monto:</td>
			<td style='vertical-align:top;' >".$montoSalida."</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;' >Accesorios:</td>
            <td colspan='3' style='vertical-align:top;' >".$tallerAccesorios."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Problema reportado, nota y solucion
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:center;vertical-align:top;font-weight: bold;' >Problema reportado</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;".$styleProblema."' >".$tallerProblema."</td>
          </tr>
		  <tr>
            <td  style='text-align:center;vertical-align:top;font-weight: bold;' >Nota</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;".$styleNota."' >".$tallerNota."</td>
          </tr>
		  <tr>
            <td  style='text-align:center;vertical-align:top;font-weight: bold;' >Solución</td>
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;".$styleSolucion."' >".$tallerSolucion."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Monto total de la salida
	$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:left;vertical-align:top;font-weight: bold;font-size:14px' >TOTAL A PAGAR:</td>
            <td  style='text-align:right;vertical-align:top;font-weight: bold;font-size:14px' >".$montoSalida."</td>
          </tr>
         </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Condiciones
	$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			".getBehavio($objCompany->type,"app_purchase_taller","lblReportSalidaRptCondicion1","FrioTec entrega el equipo reparado segun lo descrito en la solucion.") ."
            </td>
          </tr>
		  <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			  ".getBehavio($objCompany->type,"app_purchase_taller","lblReportSalidaRptCondicion2","Toda reparación cuenta con garantía según condiciones del taller.") ."
            </td>
          </tr>
        </table>";

	$f_html = $f_html."
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
      <table style='width:98%' ><tr><td>&nbsp;</td></tr></table>
    ";

	//Firma del cliente y del tecnico
	$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;font-weight: bold'>---------------------------------</td>
			<td style='text-align:center;font-weight: bold'>&nbsp;</td>
			<td style='text-align:center;font-weight: bold'>---------------------------------</td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold'>".$customerFullName."</td>
			<td style='text-align:center;font-weight: bold'>&nbsp;</td>
			<td style='text-align:center;font-weight: bold'>".$tallerTecnico."</td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold;'>Firma del cliente</td>
			<td style='text-align:center;font-weight: bold'>&nbsp;</td>
			<td style='text-align:center;font-weight: bold'>Firma del técnico</td>
          </tr>
        </table>";

	$html 				= $html.$f_html."</body></html>";
	return $html;
}

function helper_reporteA4mmTransactionMasterTallerCompuMatt(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $objData,
  $statusName = "", /*estado*/
  $causalName = ""
  
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "TALLER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: Legal;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
                      <tr>
						<td  style='vertical-align:top;text-align:center;width:33%;text-align:left'>
                          <img  src='".$base64."' width='200px' height='100px'  >
                        </td>
						<td style='vertical-align:middle;text-align:center;width:33%;text-align:center; font-weight: bold;font-size:".$font_size1."'>
							HOJA DE INGRESO
						</td>
                        <td  style='vertical-align:top;text-align:center;width:33%'>
							<table style='width:100%'>
							  <tr>
								<td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
								". $numberDocument ."
								</td>
							  </tr>
							  
							  <tr>
								<td style='text-align:center'>
								  ".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptDireccion","Carretera Masaya, Frente al colegio Teresiano") ."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptPhone","Servicio Tecnico: 5863-7406") ."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								&nbsp;
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptRed","Siguenos! Global Pro Nicaragua") ."
								</td>
							  </tr>
							</table>
                        </td>
                      </tr>
        </table>
        
          ";
		   
	$f_html = $f_html."
		  <table style='width:98%' >
			<tr>
			  <td>&nbsp;</td>
			</tr>			
		  </table>	
		";
		
      

$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='width:20px;text-align:left;vertical-align:top;' >
				Nombre:
            </td>
            <td style='width:180px;vertical-align:top;' >	
				".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='width:20px;vertical-align:top;' >									              
				Marca:
            </td>
			<td style='width:120px;vertical-align:top;' >	
				".$objData["objItemMarca"]->name."
            </td>
			<td style='width:60px;vertical-align:top;' >									              
				No. Orden:
            </td>
            <td  style='width:120px;text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionNumber."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Teléfono:
            </td>
            <td style='vertical-align:top;' >									              
				".$objData["objCustomer"]->phoneNumber."
            </td>
			<td style='vertical-align:top;' >									              
				Modelo:
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMasterInfo"]->reference2."
            </td>
			<td style='vertical-align:top;' >									              
				Fecha:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionOn."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Articulo
            </td>
            <td style='vertical-align:top;' >				
				".$objData["objItemArticulo"]->name."
            </td>
			<td style='vertical-align:top;' >									              
				Serie
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMaster"]->reference4."
            </td>
			<td style='vertical-align:top;' >									              
				Técnico:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objEmployerNatural"]->firstName."
            </td>            
          </tr>
         </table>";
         
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	

if($objData["objTMD"])
{
$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >";
		
		  foreach($objData["objTMD"] as $itemTMD)
		  {
				$f_html = $f_html."<tr>
					<td  style='width:20px;text-align:left;vertical-align:top;' >
						Caracteristicas adicionales:
					</td>
					<td style='width:180px;vertical-align:top;' >	
						".$itemTMD->reference1."
					</td>  
				  </tr>";		  
		  }
		  
$f_html = $f_html."
		</table>";
         
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
}
	
$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:center;vertical-align:top;widht:auto;font-weight: bold;' >              
				Problema reportado
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;widht:auto;' >              
				".$objData["objTransactionMaster"]->reference2."
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:center;vertical-align:top;width:auto;font-weight: bold;' >              
				Nota
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;width:auto;' >              
				<table style='width:100%'>
					<tr>
						<td colspan='3'>
							".$objData["objTransactionMaster"]->reference1."
						</td>
					</tr>
					<tr>
						<td style='width:150px'>
							Deja cargador o Accesorios:
						</td>
						<td style='text-align:left'>
							".$objData["objItemAccesorios"]->name."
						</td>
						<td>
							EXPERTOS EN REPARACION Y MANTENIMIENTO
						</td>
					</tr>
				</table>
            </td>                 
          </tr>
         </table>";
		 
		 
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    
    
$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion1","GLOBAL PRO NO se hace reponsable de pérdidas de informacion, por lo cual solicitamos antes
			  hacer un respaldo a Nuestros clientes.") ."
            </td>
          </tr>
		  <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>			  
			  ".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion2","El Costo del diagnóstico es de C$ 450.00 si decide realizar la reparacion, NO pagara diagnostico.
			  Despues de 30 dias de notificar que el equipo está listo para ser retirado, se cobrara $1 diario por 
			  concepto de Almacenamiento, despues de 6 meses se procedera a liquidar el equipo.
			  Toda reparación de GLOBAL PRO, cuenta con 3 meses de garantia") ."
            </td>
          </tr>
        </table>";
		
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";

$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    

$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ---------------------------------
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold;'>              
			  
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomer"]->identification."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  
        </table>";


  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}


function helper_reporteA4mmTransactionMasterTallerOutputGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $objData,
  $statusName = "", /*estado*/
  $causalName = "",
  $datView=""
  
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "TALLER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: Legal;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
                      <tr>
						<td  style='vertical-align:top;text-align:center;width:33%;text-align:left'>
                          <img  src='".$base64."' width='200px' height='120px'  >
                        </td>
						<td style='vertical-align:top;text-align:center;width:33%;text-align:center; font-weight: bold;font-size:".$font_size1."'>
							HOJA DE SALIDA
						</td>
                        <td  style='vertical-align:top;text-align:center;width:33%'>
							<table style='width:100%'>
							  <tr>
								<td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
								". $numberDocument ."
								</td>
							  </tr>
							  
							  <tr>
								<td style='text-align:center'>
								".$datView["objBranch"]->address."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptPhone","Servicio Tecnico: 5863-7406")."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								&nbsp;
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptRed","Siguenos! Global Pro Nicaragua")."
								</td>
							  </tr>
							</table>
                        </td>
                      </tr>
        </table>
        
          ";
		   
	$f_html = $f_html."
		  <table style='width:98%' >
			<tr>
			  <td>&nbsp;</td>
			</tr>			
		  </table>	
		";
		
      

$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='width:20px;text-align:left;vertical-align:top;' >
				Nombre:
            </td>
            <td style='width:180px;vertical-align:top;' >	
				".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='width:20px;vertical-align:top;' >									              
				Marca:
            </td>
			<td style='width:120px;vertical-align:top;' >	
				".$objData["objItemMarca"]->name."
            </td>
			<td style='width:60px;vertical-align:top;' >									              
				No. Orden:
            </td>
            <td  style='width:120px;text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionNumber."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Teléfono:
            </td>
            <td style='vertical-align:top;' >									              
				".$objData["objCustomer"]->phoneNumber."
            </td>
			<td style='vertical-align:top;' >									              
				Modelo:
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMasterInfo"]->reference2."
            </td>
			<td style='vertical-align:top;' >									              
				Fecha:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionOn."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Articulo
            </td>
            <td style='vertical-align:top;' >				
				".$objData["objItemArticulo"]->name."
            </td>
			<td style='vertical-align:top;' >									              
				Serie
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMaster"]->reference4."
            </td>
			<td style='vertical-align:top;' >									              
				Técnico:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objEmployerNatural"]->firstName."
            </td>            
          </tr>
         </table>";
         
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:center;vertical-align:top;widht:auto;font-weight: bold;' >              
				Trabajo efectuado
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;widht:auto;' >              
				".$objData["objTransactionMaster"]->reference3."
            </td>                 
          </tr>		 
         </table>";
		 
		 
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    
    
$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion1","GLOBAL PRO NO se hace reponsable de pérdidas de informacion, por lo cual solicitamos antes
			  hacer un respaldo a Nuestros clientes.")."		  
            </td>
          </tr>
		  <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
			".getBehavio($objCompany->type,"app_purchase_taller","lblReportEntradaRptCondicion2","El Costo del diagnóstico es de C$ 450.00 si decide realizar la reparacion, NO pagara diagnostico.
			  Despues de 30 dias de notificar que el equipo está listo para ser retirado, se cobrara $1 diario por 
			  concepto de Almacenamiento, despues de 6 meses se procedera a liquidar el equipo.
			  Toda reparación de GLOBAL PRO, cuenta con 3 meses de garantia")."
            </td>
          </tr>
        </table>";
		
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
			
$f_html = $f_html."
        <table>
			<tr>
				<td width='550px'>
				</td>
				<td>
					<table style='width:200px;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
					<tr>
					<td  style='text-align:left;vertical-align:top;widht:auto;font-weight: bold;' >              
						Monto a cancelar: ".$objCurrency->simbol." ".number_format($objTransactionMastser->amount,2,".",",")."
					</td>                 
					</tr>		  
					</table>
				</td>
			</tr>
		</table>";
		 
		 
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";

$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    

$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ---------------------------------
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold;'>              
			  
            </td>
			<td style='text-align:center;font-weight: bold'>
              Recibo conforme
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  
        </table>";


  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}

function helper_reporteA4mmTransactionMasterTallerOutputGarantiaGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $objData,
  $statusName = "", /*estado*/
  $causalName = ""
  
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "TALLER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: Legal;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
                      <tr>
						<td  style='vertical-align:top;text-align:center;width:33%;text-align:left'>
                          <img  src='".$base64."' width='200px' height='120px'  >
                        </td>
						<td style='vertical-align:top;text-align:center;width:33%;text-align:center; font-weight: bold;font-size:".$font_size1."'>
							HOJA DE SALIDA
						</td>
                        <td  style='vertical-align:top;text-align:center;width:33%'>
							<table style='width:100%'>
							  <tr>
								<td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
								". $numberDocument ."
								</td>
							  </tr>
							  
							  <tr>
								<td style='text-align:center'>
								Carretera Masaya, Frente al colegio Teresiano 
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								Servicio Tecnico: 5863-7406
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								". (new DateTime($objTransactionMastser->statusIDChangeOn))->format('Y-m-d h:i:s A')."
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								Siguenos! Global Pro Nicaragua
								</td>
							  </tr>
							</table>
                        </td>
                      </tr>
        </table>
        
          ";
		   
	$f_html = $f_html."
		  <table style='width:98%' >
			<tr>
			  <td>&nbsp;</td>
			</tr>			
		  </table>	
		";
		
      

$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='width:20px;text-align:left;vertical-align:top;' >
				Nombre:
            </td>
            <td style='width:180px;vertical-align:top;' >	
				".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='width:20px;vertical-align:top;' >									              
				Sello:
            </td>
			<td style='width:120px;vertical-align:top;' >	
				".$objData["objItemMarca"]->name."
            </td>
			<td style='width:60px;vertical-align:top;' >									              
				No. Orden:
            </td>
            <td  style='width:120px;text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionNumber."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Teléfono:
            </td>
            <td style='vertical-align:top;' >									              
				".$objData["objCustomer"]->phoneNumber."
            </td>
			<td style='vertical-align:top;' >									              
				Modelo:
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMaster"]->reference1."
            </td>
			<td style='vertical-align:top;' >									              
				Fecha:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->transactionOn."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Articulo
            </td>
            <td style='vertical-align:top;' >				
				".$objData["objItemArticulo"]->name."
            </td>
			<td style='vertical-align:top;' >									              
				Serie
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMaster"]->reference2."
            </td>
			<td style='vertical-align:top;' >									              
				Técnico:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objEmployerNatural"]->firstName."
            </td>            
          </tr>
         </table>";
         
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:center;vertical-align:top;widht:auto;font-weight: bold;' >              
				Trabajo efectuado
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;widht:auto;' >              
				".$objData["objTransactionMaster"]->reference3."
            </td>                 
          </tr>		 
         </table>";
		 
		 
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    
    
$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
              GLOBAL PRO NO se hace reponsable de pérdidas de informacion, por lo cual solicitamos antes
			  hacer un respaldo a Nuestros clientes.			
            </td>
          </tr>
		  <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
              El Costo del diagnóstico es de C$ 450.00 si decide realizar la reparacion, NO pagara diagnostico.
			  Despues de 30 dias de notificar que el equipo está listo para ser retirado, se cobrara $1 diario por 
			  concepto de Almacenamiento, despues de 6 meses se procedera a liquidar el equipo.
			  Toda reparación de GLOBAL PRO, cuenta con 3 meses de garantia
            </td>
          </tr>
        </table>";
		
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
			
$f_html = $f_html."
        <table>
			<tr>
				<td width='550px'>
				</td>
				<td>
					<table style='width:200px;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
					<tr>
					<td  style='text-align:left;vertical-align:top;widht:auto;font-weight: bold;' >              
						Monto a cancelar: ".$objCurrency->simbol." ".number_format($objTransactionMastser->amount,2,".",",")."
					</td>                 
					</tr>		  
					</table>
				</td>
			</tr>
		</table>";
		 
		 
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";

$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    

$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ---------------------------------
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold;'>              
			  
            </td>
			<td style='text-align:center;font-weight: bold'>
              Recibo conforme
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  
        </table>";


  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}



function helper_reporteA4mmTransactionMasterTallerStickerGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $objData,
  $statusName = "", /*estado*/
  $causalName = ""
  
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "TALLER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: 6cm 3.4cm;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
						  <tr>
							<td style='text-align:center;font-weight: bold;'>
								".$objCompany->name."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								Orden: ". $numberDocument ."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								Cliente: ".$objData["objCustomerNatural"]->firstName."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								Técnico: ".$objData["objEmployerNatural"]->firstName."
							</td>
						  </tr>
					</table>
        
          ";
		   

  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}


function helper_reporteItemStickerSinPrecio(
  $titulo,
  $objCompany,
  $dataView
)
{
	
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";


    $html    = "";
    $html    = "
				  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: 6cm 3.4cm;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
						  <tr>
							<td style='text-align:center;font-weight: bold;'>
								".$objCompany->name."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								[[NOMBRE]]
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								".$dataView["objListaItem"][0]->name."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
							</td>
						  </tr>
					</table>
        
          ";
		   

  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}

function helper_reporteItemStickerConPrecio(
  $titulo,
  $objCompany,
  $dataView
)
{
	
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";


    $html    = "";
    $html    = "
				  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: 6cm 3.4cm;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
						  <tr>
							<td style='text-align:center;font-weight: bold;'>
								".$objCompany->name."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								[[NOMBRE]]
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								".$dataView["objListaItem"][0]->name."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								".round($dataView["objListaItem"][0]->itemPrice,2)."
							</td>
						  </tr>
					</table>
        
          ";
		   

  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}


function helper_reporteA4mmTransactionMasterInventoryOtherOutputStickerGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $objWorkflowStatusName,
  $objTransactionMasterDetail,    	
  $objWarehouse
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "STICKER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: 6cm 3.4cm;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table {
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
					  td {
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
						  <tr>
							<td style='text-align:center;font-weight: bold;'>
								GLOBAL PRO	
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								". $numberDocument ."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								".$objWarehouse->name."
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								".substr($objTransactionMastser->note,0,40)."
							</td>
						  </tr>
					</table>
        
          ";
		   

  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}


function helper_reporteA4mmTransactionMasterPedidoStickerGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $objData,
  $statusName = "", /*estado*/
  $causalName = ""
  
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "TALLER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: 6cm 3.4cm;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
						  <tr>
							<td style='text-align:center;font-weight: bold;'>
								".$objCompany->name." 
							</td>
						  </tr>						  
						  <tr>
							<td style='text-align:center'>
								<b>".strtoupper($objData["objCustomerNatural"]->firstName)."</b>
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								<span style='font-size: 12px;' >". $objData["objPieza"]->name." ".$objData["objTransactionMaster"]->reference2." ".$objData["objTransactionMaster"]->reference4. "</span>
							</td>
						  </tr>						  
						  <tr>
							<td style='text-align:center'>
								<span style='font-size: 12px;' >".$objData["objEmployerNatural"]->firstName."</span>
							</td>
						  </tr>
						  <tr>
							<td style='text-align:center'>
								<span style='font-size: 12px;' >".$objData["objTransactionMasterInfo"]->reference1."</span>
							</td>
						  </tr>
					</table>
        
          ";
		   

  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}



function helper_reporteA4mmTransactionMasterGastosGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $statusName = "", /*estado*/
  $causalName = ""
)
{
  $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
$font_size1   	= "18px";
$border_left 	= "border-left: 1px solid black;";
$border_right 	= "border-right: 1px solid black;";
$border_top 	= "border-top: 1px solid black;";
$border_bottom 	= "border-bottom: 1px solid black;";
$border_radius	= "border-radius: 10px;";
$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("ESP","PEDIDO No ", $objTransactionMastser->transactionNumber);
$tipoDocumento  = "PEDIDO";

$telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: Legal;   
          
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
            margin-bottom: 25px;
            
            
            padding-top: 0px;
            padding-right: 0px;
            padding-bottom: 0px;
            padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
            border-collapse: collapse;
                      }
          td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
            /*border: 1px solid black;*/
            border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
                      <tr>
            <td  style='text-align:center;width:500px;text-align:left'>
                          <img  src='".$base64."' width='300'  >
                        </td>
                        <td  style='text-align:center;'>
                <table style='width:100%'>
                  <tr>
                    <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
                    ". $numberDocument ."
                    </td>
                  </tr>
                  
                  <tr>
                    <td style='text-align:center'>
                    Carretera Masaya, Frente al colegio Teresiano 
                    </td>
                  </tr>
                  <tr>
                    <td style='text-align:center'>
                    Edificio Delta RUC: 888-080396-0001K
                    </td>
                  </tr>
                  <tr>
                    <td style='text-align:center'>
                    &nbsp;
                    </td>
                  </tr>
                  <tr>
                    <td style='text-align:center'>
                    AUT.DGI. No. ASFC 02/0009/02/2023/2
                    </td>
                  </tr>
                </table>
                        </td>
                      </tr>
        </table>
        
          ";
       
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    
/*
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
          <td style='text-align:center;width:70px'>".$causalName."</td>
          <td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
          <td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
        </tr>
        <tr>
          <td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
          <td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
          <td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
          <td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->numberIdentification."</td>
        </tr>
        <tr>
          <td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
          <td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
          <td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
          <td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
        </tr>
      </table>
    ";
*/


/*
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
*/ 	
    
$f_html = $f_html."
    <table style='width:98%' > 
      <tr style='background-color: #ccc;'>
        <td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
        <td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
        <td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
        <td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
        <td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
        <td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
      <tr>
    ";
  


$f_html = $f_html."
    </table>
    ";
     
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
      

$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:left;vertical-align:top;widht:auto;' >
              <table style='width:100%;'>
                <tr>
                  <td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
                </tr>
                <tr>
                  <td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
                </tr>
              </table>
            </td>
            <td style='width:200px;vertical-align:top;' >									
              <table style='width:100%;'>
                <tr>										
                  <td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
                </tr>
                <tr>
                  <td>&nbsp;</td>										
                </tr>
                <tr>
                  <td>&nbsp;</td>										
                </tr>
                <tr>
                  <td>&nbsp;</td>										
                </tr>																
                <tr>										
                  <td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
                </tr>						
              </table>
              
            </td>
            <td  style='text-align:left;vertical-align:top;widht:100px;' >
              
            </td>
            
          </tr>
          
          
         </table>";
         
         
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    
    
$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
              Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!
            </td>
          </tr>
         </table>";


$f_html_copia 		= $f_html;
$f_html_original 	= $f_html;
$f_html_credito		= $f_html;

$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);

if($tipoDocumento == "PROFORMA")
{
  $f_html				= $f_html_original;
}
else 
{
  if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
  $f_html				= $f_html_original;
  else 
  $f_html				= $f_html_original;

}
$html 				= $html.$f_html."</body></html>";	



            
     
  
  return $html;
}


function helper_reporteA4mmTransactionMasterGarantiasGlobalPro(
  $titulo,
  $objCompany,
  $objParameterLogo,
  $objTransactionMastser,
  $tipoCambio,
  $objCurrency,
  $objTransactionMasterInfo,    	
  $objParameterTelefono, /*telefono*/	
  $objData,
  $statusName = "", /*estado*/
  $causalName = ""
  
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
  
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";



  $type    		= pathinfo($path, PATHINFO_EXTENSION);
  $data    		= file_get_contents($path);
  $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
  $numberDocument = str_replace("IAT"," No ", $objTransactionMastser->transactionNumber);
  $tipoDocumento  = "TALLER";

  $telefono  		= "";

  $html    = "";
  $html    = "
                  <!--
                  Online HTML, CSS and JavaScript editor to run code online.
                  https://www.programiz.com/html/online-compiler/
                  -->
                  <!DOCTYPE html>
                  <html lang='en'>
      
                  <head>
                    <meta charset='UTF-8' />
                    <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                    <style>
          
                      @page {       
                        size: Legal;             
            
                        margin-top:25px;
                        margin-left:25px;
                        margin-right:20px;
						margin-bottom: 25px;
						
						
						padding-top: 0px;
						padding-right: 0px;
						padding-bottom: 0px;
						padding-left: 0px;
            
                      }
                      table{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;						 
						border-collapse: collapse;
                      }
						td{
                        font-size: xx-small;
                        font-family: sans-serif, monaco, monospace;
						/*border: 1px solid black;*/
						border-collapse: collapse;
                      }
                    </style>
                  </head>
      
                  <body>
        ";
      
  $f_html = 	  "
                    <table style='width:98%'>
                      <tr>
						<td  style='vertical-align:top;text-align:center;width:33%;text-align:left'>
                          <img  src='".$base64."' width='200px' height='100px'  >
                        </td>
						<td style='vertical-align:middle;text-align:center;width:33%;text-align:center; font-weight: bold;font-size:".$font_size1."'>
							HOJA DE INGRESO
						</td>
                        <td  style='vertical-align:top;text-align:center;width:33%'>
							<table style='width:100%'>
							  <tr>
								<td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
								<!--". $numberDocument ."-->
								</td>
							  </tr>
							  
							  <tr>
								<td style='text-align:center'>
								Carretera Masaya, Frente al colegio Teresiano 
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								Servicio Tecnico: 5863-7406
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								&nbsp;
								</td>
							  </tr>
							  <tr>
								<td style='text-align:center'>
								Siguenos! Global Pro Nicaragua
								</td>
							  </tr>
							</table>
                        </td>
                      </tr>
        </table>
        
          ";
		   
	$f_html = $f_html."
		  <table style='width:98%' >
			<tr>
			  <td>&nbsp;</td>
			</tr>			
		  </table>	
		";
		
      

$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='width:20px;text-align:left;vertical-align:top;' >
				Nombre:
            </td>
            <td style='width:180px;vertical-align:top;' >	
				".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='width:20px;vertical-align:top;' >									              
				Fecha:
            </td>
			<td style='width:120px;vertical-align:top;' >					
				".$objData["objTransactionMaster"]->transactionOn."
            </td>
			<td style='width:60px;vertical-align:top;' >									              
				Técnico:
            </td>
            <td  style='width:120px;text-align:left;vertical-align:top;' >              				
				".$objData["objEmployerNatural"]->firstName."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Teléfono:
            </td>
            <td style='vertical-align:top;' >									              
				".$objData["objCustomer"]->phoneNumber."
            </td>
			<td style='vertical-align:top;' >									              
				Modelo:
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMaster"]->reference1."
            </td>
			<td style='vertical-align:top;' >									              
				Factura:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMaster"]->note."
            </td>            
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;' >              
				Articulo
            </td>
            <td style='vertical-align:top;' >				
				".$objData["objItemArticulo"]->name."
            </td>
			<td style='vertical-align:top;' >									              
				Serie
            </td>
			<td style='vertical-align:top;' >									              
				".$objData["objTransactionMaster"]->reference2."
            </td>
			<td style='vertical-align:top;' >									              
				Fecha de compra:
            </td>
            <td  style='text-align:left;vertical-align:top;' >              
				".$objData["objTransactionMasterInvoice"]->transactionOn."
            </td>            
          </tr>
         </table>";
         
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
        <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
          <tr>
            <td  style='text-align:center;vertical-align:top;widht:auto;font-weight: bold;' >              
				Problema reportado
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;widht:auto;' >              
				".$objData["objTransactionMaster"]->reference3."
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:center;vertical-align:top;width:auto;font-weight: bold;' >              
				Nota
            </td>                 
          </tr>
		  <tr>
            <td  style='text-align:left;vertical-align:top;width:auto;' >              
				<table style='width:100%'>
					<tr>
						<td colspan='4'>
							".$objData["objTransactionMaster"]->reference4."
						</td>
					</tr>
					<tr>
						<td style='width:150px'>
							Deja cargador o Accesorios:
						</td>
						<td style='text-align:left'>
							".$objData["objItemEstadosEquipo"]->name."
						</td>
						<td>
							Sello de garantia:
						</td>
						<td>
							".$objData["objItemMarca"]->name."
						</td>
					</tr>
				</table>
            </td>                 
          </tr>
         </table>";
		 
		 
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    
    
$f_html = $f_html."
        <table style='width:98%' >
          <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:justify;font-weight: bold;font-size:12px'>
				-GLOBAL PRO no se hace responsable de pérdidas de información, por lo cual solicitamos hacer un respaldo previamente.</br>
				-Para hacer efectiva la garantía es necesario presentar la factura y la hoja de garantía.</br>
				-La garantía no aplica al sistema operativo y problemas de carga (alto voltaje), en batería, cargador o chip de carga.</br>
				-No se cubrirá la garantía si presenta mal manejo del operador como golpes, líquido en su interior, uso excesivo sin previo mantenimiento, equipos abiertos, entre otras malas acciones que hayan sido la causa para la falla del equipo.</br>
				-Todo equipo que cumpla con los requisitos de garantía y tenga falla de fábrica, será revisado por nuestros técnicos, y se cambiarán las piezas que sean necesarias para su perfecto funcionamiento.</br>
			 </td>
          </tr>
        </table>";
		
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
	
$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";

$f_html = $f_html."
      <table style='width:98%' >
        <tr>
          <td>&nbsp;</td>
        </tr>
      </table>
    ";
    

$f_html = $f_html."
		<!--
        <table style='width:98%' >
          <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ---------------------------------
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold'>
              
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomerNatural"]->firstName."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  <tr>
            <td style='text-align:center;font-weight: bold;'>              
			  
            </td>
			<td style='text-align:center;font-weight: bold'>
              ".$objData["objCustomer"]->identification."
            </td>
			<td style='text-align:center;font-weight: bold'>
              
            </td>
          </tr>
		  
        </table>
		-->
		";


  $html 				= $html.$f_html."</body></html>";	  
  return $html;
}


function helper_reporteA4mmTransactionMasterPedidosGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    	
    $objParameterTelefono, /*telefono*/	
    $statusName = "", /*estado*/
    $causalName = ""
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("ESP","PEDIDO No ", $objTransactionMastser->transactionNumber);
	$tipoDocumento  = "PEDIDO";
	
	$telefono  		= "";
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Carretera Masaya, Frente al colegio Teresiano 
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
	/*
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->numberIdentification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
	*/
	
	
	/*
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
	*/ 	
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	
	
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original;
		else 
		$f_html				= $f_html_original;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	
	
              
       
    
    return $html;
}


function helper_reporteA4mmTransactionMasterShareGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "", /*ruc*/
	$saldoInicial = 0,
	$saldoFinal = 0,
	$objDetalleAbonos = '',
	$objPropertyAbonosTotal = ''
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("SHR","RECIBO No ",$objTransactionMastser->transactionNumber);
	$tipoDocumento  = "ABONO";
	$clientName		= $objEntidadNatural->firstName;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Carretera Masaya, Frente al colegio Teresiano 
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Teléfono: 2223-2314
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>				
				</table>
			";
			
			
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center;".$border_bottom.";width:160px' >
							".$objDetail[0]->reference1."
						</td>
						<td style='text-align:center;".$border_bottom.";width:160px' >
							C$ ".number_format($objTransactionMastser->amount,2,'.',',')."
						</td>
						<td style='text-align:center;".$border_bottom.";width:160px' >
							".$objTransactionMastser->transactionOn."
						</td>
					</tr>
					<tr>
						<td style='text-align:center;width:160px'>
							FACTURA
						</td>
						<td style='text-align:center;width:160px' >
							MONTO
						</td>
						<td style='text-align:center;width:160px'>
							FECHA
						</td>
					</tr>
				</table>
			";
			
		   

		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>				
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								Recibimos de:
							</td>
							<td style='width:500px;vertical-align:top;padding:5px;".$border_bottom."' >
								".$objEntidadNatural->firstName."
							</td>
							<td style='width:50px'>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								La cantidad de:
							</td>
							<td style='width:auto;vertical-align:top;padding:5px;".$border_bottom."' >
								".helper_GetLetras($objTransactionMastser->amount,"CORDOBAS CON ","")."
							</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								En concepto de:
							</td>
							<td style='width:auto;vertical-align:top;padding:5px;".$border_bottom."' >
								".$objTransactionMastser->note."
							</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
				   </table>";
				   
				   
	
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>				
				</table>
			";
				
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' >SALDO INICIAL:</td>
						<td style='text-align:left;".$border_bottom."' >C$ ".number_format($saldoInicial,2,'.',',')."</td>
						<td style='text-align:center' >ABONO:</td>
						<td style='text-align:left;".$border_bottom."' >C$ ".number_format($objTransactionMastser->amount,2,'.',',')."</td>
						<td style='text-align:center' >SALDO FINAL:</td>
						<td style='text-align:left;".$border_bottom."' >C$ ".number_format($saldoFinal,2,'.',',')."</td>
					</tr>							
				</table>
			";
			
		   

	
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>						
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>				
				</table>
			";
				

	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' >_____________________</td>
						<td style='text-align:center' >_____________________</td>						
					</tr>							
					<tr>
						<td style='text-align:center' >".$objTransactionMastser->reference1."</td>
						<td style='text-align:center' >".$objEntidadNatural->firstName."</td>						
					</tr>							
				</table>
			";
			
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original;
		else 
		$f_html				= $f_html_original;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	
    return $html;
}
 
 


function helper_reporteA4mmTransactionMasterInputUnpostGlobalProOnlyQuantity(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	  $objDetail,
    $objParameterTelefono, /*telefono*/
	  $objEmployerNatural , /*venedor*/
	  $objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	  $userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("ESP","COMPRA No ", $objTransactionMastser->transactionNumber);
	$tipoDocumento  = "COMPRA";
	$clientName		= $objEntidadNatural->firstName;
	$telefono  		= "";
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Carretera Masaya, Frente al colegio Teresiano 
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
	/*
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' colspan='3'>[[TIPO_DOCUMENTO]]</td>
						<td style='text-align:center;width:70px'>".$causalName."</td>
						<td style='text-align:center;width:70px; font-weight: bold;'>Vendedor</td>
						<td style='text-align:center; font-weight: bold;'>".$objEmployerNatural->firstName." ".$objEmployerNatural->lastName."</td>
					</tr>
					<tr>
						<td style='text-align:center; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."'>Cliente</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$clientName."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>Cedula</td>
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."'>".$objEntidadCustomer->numberIdentification."</td>
					</tr>
					<tr>
						<td style='text-align:center;width:70px; font-weight: bold;".$border_left.$border_right.$border_top.$border_bottom."' >Telefono</td>
						<td style='text-align:left;".$border_left.$border_right.$border_top.$border_bottom."' colspan='3'>".$telefono."</td>						
						<td style='text-align:center;".$border_left.$border_right.$border_top.$border_bottom."' >Fecha</td>
						<td style='text-align:center;width:250px;".$border_left.$border_right.$border_top.$border_bottom."' >".$objTransactionMastser->createdOn."</td>
					</tr>
				</table>
			";
	*/
	
	
	/*
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
	*/ 	
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >ARTICULO</td>
					<td style='text-align:center; font-weight: bold;"."' >DESCRIPCION</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Pre. Unit.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cant.</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Descuento</td>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >TOTAL</td>
				<tr>
			";
		
	$total 		= 0;
	$subtotal 	= 0;
	$iva 		= 0;
	$descuento 	= 0;
	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$total 		= 0; //$total + $objDetail[$i]->cost;
			$iva 		= 0; //$iva + $objDetail[$i]->tax1;
			$subtotal 	= 0; //$subtotal + $objDetail[$i]->cost;
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->itemNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->itemName."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round( 0 /*$objDetail[$i]->unitaryCost*/ ,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".number_format(round($objDetail[$i]->quantity,2),2,".",",")."</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." 0.00</td>
					<td style='text-align:center;width:70px' >".$objCurrency->simbol." ".number_format(round(0  /*$objDetail[$i]->cost */ ,2),2,".",",")."</td>
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;width:70px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota al cliente:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->reference1,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'>No se aceptan devoluciones.</td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>Subtotal</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>Descuentos</td>
										<td style='text-align:right'>".$objCurrency->simbol." 0.00</td>
									</tr>
									<tr>
										<td>Subtotal</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($subtotal,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td>IVA</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round($iva,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>TOTAL:</td>
										<td style='text-align:right'>".$objCurrency->simbol." ".number_format ( round( 0 /*$objTransactionMastser->amount*/ ,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'>*=Equipo seminuevo</td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								Al comprar tu equipo en GLOBAL PRO,puedes cambiarlo por uno superior cuando gustes!
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original;
		else 
		$f_html				= $f_html_original;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	

              
       
    
    return $html;
}

function helper_reporteA4mmJournalEntry(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objViewState,
    $objParameterTelefono
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("ESP","COMPROBANTE No ", $objViewState["objJournalEntry"]->journalNumber);
	$tipoDocumento  = "COMPROBANTE";
	$telefono  		= "";
	$currencyName	= $objViewState["objJournalEntry"]->currencySimbol;
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											COMPROBANTE NO ". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Carretera Masaya, Frente al colegio Teresiano 
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
		
			
	$f_html = $f_html."
			<table style='width:98%' > 
				<tr style='background-color: #ccc;'>
					<td style='text-align:center;width:70px; font-weight: bold;"."' >Cuenta</td>
					<td style='text-align:center; font-weight: bold;"."' >Descripcion</td>
					<td style='text-align:right;width:120px; font-weight: bold;"."' >Credito</td>
					<td style='text-align:right;width:120px; font-weight: bold;"."' >Debito</td>
				<tr>
			";
		
	$credit 	= 0;
	$debit 		= 0;
	$objDetail	= $objViewState["objJournalEntryDetail"];
	
	for($i = 0 ; $i < 22 ; $i++)
	{
		$count = count($objDetail);
		if($i < $count)
		{
			$credit 	+= $objDetail[$i]->credit; 
			$debit 		+= $objDetail[$i]->debit; 
			
			$f_html = $f_html."			
				<tr>
					<td style='text-align:left;width:70px' >".$objDetail[$i]->accountNumber."</td>
					<td style='text-align:left;' >".$objDetail[$i]->accountName."</td>
					<td style='text-align:right;width:120px' >".$currencyName." ".number_format(round($objDetail[$i]->credit,2),2,".",",")."</td>
					<td style='text-align:right;width:120px' >".$currencyName." ".number_format(round($objDetail[$i]->debit,2),2,".",",")."</td>
					
				<tr>
			";
		}
		else
		{
			$f_html = $f_html."			
				<tr>
					<td style='text-align:center;width:70px' >&nbsp;</td>
					<td style='text-align:center;' >&nbsp;</td>
					<td style='text-align:right;width:120px' >&nbsp;</td>
					<td style='text-align:right;width:120px' >&nbsp;</td>
				<tr>
			";
		}
	}
				
	$f_html = $f_html."
			</table>
			";
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Nota:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". "<!--nota del comprobante-->" ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
									<tr>										
										<td style='text-align:right;padding-top:5px;'><!--No se aceptan devoluciones.--></td>										
									</tr>						
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>
										<td style=' font-weight: bold;'>CREDITO:</td>
										<td style='text-align:right'>".$currencyName." ".number_format ( round($credit ,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>
										<td style=' font-weight: bold;'>DEBITO:</td>
										<td style='text-align:right'>".$currencyName." ".number_format ( round($debit ,2) , 2 , ".","," ) ."</td>
									</tr>
									<tr>										
										<td></td>
										<td></td>
									</tr>	
									<tr>
										<td colspan='2'>***********</td>
									</tr>									
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			
	$f_html = $f_html."
				  <table style='width:98%' >
						<tr>
							<td style='text-align:center;text-decoration:underline;font-weight: bold;font-size:14px'>
								Soporte fisico contable GLOBAL PRO
							</td>
						</tr>
				   </table>";
	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 	= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 	= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	
	$html 				= $html.$f_html."</body></html>";	
	
	

              
       
    
    return $html;
}


function helper_reporteA4mmTransactionMasterOutputCashGlobalPro(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,    
	$objDetail,
    $objParameterTelefono, /*telefono*/
	$objEmployerNatural , /*venedor*/
	$objTelefonoEmployer , /*telefono cliente*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("ENC","SALIDA DE CAJA ", $objTransactionMastser->transactionNumber);
	$tipoDocumento  = "SALIDA DE CAJA";
	$clientName		= $userNickName;
	$telefono  		= "";
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
						
                        @page {       
                          size: Legal;   
						
						  
                          margin-top:25px;
                          margin-left:25px;
                          margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
                        }
                        table{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
                        }
						td{
                          font-size: xx-small;
                          font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
                        }
                      </style>
                    </head>
        
                    <body>
					";
        
		$f_html = 	  "
                      <table style='width:98%'>
                        <tr>
						  <td  style='text-align:center;width:500px;text-align:left'>
                            <img  src='".$base64."' width='300'  >
                          </td>
                          <td  style='text-align:center;'>
									<table style='width:100%'>
										<tr>
										  <td  style='text-align:center;font-size:".$font_size1."; font-weight: bold;'>
											". $numberDocument ."
										  </td>
										</tr>
										
										<tr>
										  <td style='text-align:center'>
											Carretera Masaya, Frente al colegio Teresiano 
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											Edificio Delta RUC: 888-080396-0001K
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											&nbsp;
										  </td>
										</tr>
										<tr>
										  <td style='text-align:center'>
											AUT.DGI. No. ASFC 02/0009/02/2023/2
										  </td>
										</tr>
									</table>
                          </td>
                        </tr>
					</table>
					
						";
    	   
	
		   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td  style='text-align:left;vertical-align:top;widht:auto;' >
								<table style='width:100%;'>
									<tr>
										<td style='font-size:".$font_size1.";font-weight:bold;' >Comentario:</td>
									</tr>
									<tr>
										<td style='height:60px;text-justify: auto;  '>". substr($objTransactionMastser->note,0,450) ."</td>
									</tr>
								</table>
							</td>
							<td style='width:200px;vertical-align:top;' >									
								<table style='width:100%;'>
									<tr>										
										<td style='text-align:right;vertical-align: top;font-size:".$font_size1."; font-weight: bold;'>Totales:</td>								
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>
									<tr>
										<td>&nbsp;</td>										
									</tr>																
														
								</table>
								
							</td>
							<td  style='text-align:left;vertical-align:top;widht:100px;' >
								<table style='width:100%;'>
									<tr>										
										<td style='width:70px'>----</td>
										<td style='text-align:right;width:70px'>".$objCurrency->simbol." ".number_format ( round($objTransactionMastser->amount,2) , 2 , ".","," ) ."</td>
									</tr>							
								</table>
							</td>
							
						</tr>
						
						
				   </table>";
				   
				   
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>
					</tr>
				</table>
			";
			
			

	
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	
	$html 				= $html.$f_html."</body></html>";	    
    return $html;
}





function helper_reporte80mmTransactionMaster(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ ,
	$datView = array()
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    //Filas del resumen que la compania puede ocultar ($datView[...Hide*] = "true")
    $rowIva       = ($datView["reporte80mmTransactionMaster_HideIva"] ?? "") == "true" ? "" : "
                        <tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr>";
    $rowServicio  = ($datView["reporte80mmTransactionMaster_HideServicio"] ?? "") == "true" ? "" : "
                        <tr>
                          <td colspan='2'>
                            % SERVICIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax2)."
                          </td>
                        </tr>";
    $rowDescuento = ($datView["reporte80mmTransactionMaster_HideDescuento"] ?? "") == "true" ? "" : "
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>";
    $rowCambio    = ($datView["reporte80mmTransactionMaster_HideCambio"] ?? "") == "true" ? "" : "
                        <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",($objTransactionMasterInfo->changeAmount))."
                          </td>
                        </tr>";

    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 11in;                  
                          margin-top:0px;
                          margin-left:10px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
						".($datView["reporte80mmTransactionMaster_Style"] ?? "")."
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->statusIDChangeOn."
                          </td>
                        </tr>
                                
						".($datView["viewRegisterFormatoPaginaNormal80mmOpcion1_LabelAfterDateTime"] ?? "")." 

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						".$rowIva.$rowServicio.$rowDescuento."                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMastser->tax2)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount + $objTransactionMastser->tax2 )."
                          </td>
                        </tr>
                         ".$rowCambio."

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						".($datView["reporte80mmTransactionMaster_Footer"] ?? "")."
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						$texto 		= $key;
						if($rowin > 0 && $colun == 0 && !is_numeric($texto) )
						{
							$cuerpo 	= $cuerpo."<tr >";															
							$cuerpo = $cuerpo."<td colspan='3' >";
							$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$texto;
							$cuerpo = $cuerpo."</td>";								
							$cuerpo = $cuerpo."</tr >";
						}
						else 
						{
							if($colun == 0)
							{
								$cuerpo = $cuerpo."<tr >";		
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:left'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";								
							}
							
							if($colun == 1)
							{
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:right' >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
							}
							
							if($colun == 2)
							{
								$cuerpo		= $cuerpo."<td colspan='1' style='text-align:right'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
								$cuerpo 	= $cuerpo."</tr ></br>";
							}
						
							
						}
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}
/**
 * Factura en 80mm para restaurantes y bares. Se activa por tipo de compania en tb_company_page_setting:
 * elemento viewRegisterFormatoPaginaNormal80mmOpcion1_Formato = restaurante.
 * El servicio se imprime con su porcentaje y, si no todos los productos lo pagan, con el monto sobre el que se cobra.
 *
 * @param string $titulo                   Titulo del documento
 * @param object $objCompany               Compania
 * @param object $objParameterLogo         Parametro CORE_COMPANY_LOGO
 * @param object $objParameterTelefono     Parametro CORE_PHONE
 * @param string $rucCompany               RUC de la compania
 * @param object $objTransactionMastser    Factura (tb_transaction_master)
 * @param object $objTransactionMasterInfo Informacion adicional de la factura
 * @param array  $objTransactionDetail     Productos de la factura
 * @param object $objEntidadNatural        Persona natural del cliente
 * @param object $objCurrency              Moneda de la factura
 * @param string $statusName               Estado
 * @param string $causalName               Tipo (contado o credito)
 * @param string $userNickName             Usuario que atendio
 * @param string $mesaName                 Mesa; vacio = no se imprime
 * @param string $style                    CSS extra por tipo de compania
 * @return string HTML para dompdf
 */
function helper_reporte80mmTransactionMasterRestaurante(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objParameterTelefono,
    $rucCompany,
    $objTransactionMastser,
    $objTransactionMasterInfo,
    $objTransactionDetail,
    $objEntidadNatural,
    $objCurrency,
    $statusName,
    $causalName,
    $userNickName,
    $mesaName = "",
    $style = ""
)
{
    $fnText   = function($value){ return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8'); };
    $fnNumero = function($value){ return number_format(round((float)$value,2),2,".",","); };
    $fnMonto  = function($value) use ($objCurrency, $fnText, $fnNumero){ return $fnText($objCurrency->simbol)." ".$fnNumero($value); };
    $fnCorto  = function($value){ return rtrim(rtrim(number_format((float)$value,2,".",""),"0"),"."); };
    $fnFila   = function($etiqueta, $valor){ return "<tr><td>".$etiqueta."</td><td class='monto'>".$valor."</td></tr>"; };
    $fnDato   = function($etiqueta, $valor) use ($fnText){
        return trim((string)$valor) == "" ? "" : "<tr><td class='etiqueta'>".$etiqueta."</td><td class='valor'>".$fnText($valor)."</td></tr>";
    };

    //Logo
    $path     = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;
    $logo     = "";
    if(is_file($path))
    {
        $type = pathinfo($path, PATHINFO_EXTENSION);
        $logo = "<img src='data:image/".$type.";base64,".base64_encode(file_get_contents($path))."' width='120' >";
    }

    $cliente  = trim((string)$objTransactionMasterInfo->referenceClientName);
    $cliente  = $cliente == "" ? trim($objEntidadNatural->firstName." ".$objEntidadNatural->lastName) : $cliente;
    $usuario  = explode("@",(string)$userNickName)[0];
    $estado   = $statusName == "CANCELADA" ? "APLICADA" : $statusName;
    $nota     = trim((string)$objTransactionMastser->note);
    $nota     = in_array(strtolower(rtrim($nota,".")),array("","sin comentario","sin comentarios")) ? "" : "<div class='nota'>".nl2br($fnText($nota))."</div>";

    //Servicio agrupado por porcentaje: tax2 es el servicio de UNA unidad
    $servicios    = array();
    $sinServicio  = false;
    foreach($objTransactionDetail as $detail_)
    {
        if((float)$detail_->tax2 <= 0 || (float)$detail_->unitaryPrice <= 0)
        {
            $sinServicio = true;
            continue;
        }

        $porcentaje = $fnCorto(round($detail_->tax2 / $detail_->unitaryPrice * 100,1));
        if(!isset($servicios[$porcentaje]))
        $servicios[$porcentaje] = array("base" => 0, "monto" => 0);

        $servicios[$porcentaje]["base"]  += $detail_->quantity * $detail_->unitaryPrice;
        $servicios[$porcentaje]["monto"] += $detail_->quantity * $detail_->tax2;
    }
    $descuento    = (float)$objTransactionMastser->discount;
    $esParcial    = count($servicios) > 0 && ($sinServicio || count($servicios) > 1);

    //Productos: el total de la linea va sin servicio para que la suma coincida con el sub-total
    $filas        = "";
    foreach($objTransactionDetail as $detail_)
    {
        $unidad   = strtolower(trim((string)$detail_->skuFormatoDescription));
        $nombre   = $fnText($detail_->itemName.($unidad == "" || $unidad == "unidad" ? "" : " ".$unidad));
        $marca    = $esParcial && (float)$detail_->tax2 > 0 ? " *" : "";
        $filas   .= "
            <tr><td colspan='3' class='producto'>".$nombre.$marca."</td></tr>
            <tr class='linea'>
              <td>".$fnCorto($detail_->quantity)."</td>
              <td class='monto'>".$fnNumero($detail_->unitaryPrice)."</td>
              <td class='monto'>".$fnNumero($detail_->quantity * $detail_->unitaryPrice)."</td>
            </tr>";
    }

    //Resumen
    $resumen      = $fnFila("Sub-total",$fnMonto($objTransactionMastser->subAmount));
    if((float)$objTransactionMastser->tax1 > 0)
    $resumen     .= $fnFila("IVA",$fnMonto($objTransactionMastser->tax1));

    //Con descuento el porcentaje por producto deja de ser exacto: se imprime solo el monto
    if($descuento > 0 || count($servicios) == 0)
    {
        $resumen .= $fnFila("Servicio",$fnMonto($objTransactionMastser->tax2));
    }
    else
    {
        foreach($servicios as $porcentaje => $servicio)
        $resumen .= $fnFila(
            "Servicio ".$porcentaje."%".($esParcial ? " *<br><span class='base'>sobre ".$fnMonto($servicio["base"])."</span>" : ""),
            $fnMonto($servicio["monto"])
        );
    }
    if($descuento > 0)
    $resumen     .= $fnFila("Descuento","- ".$fnMonto($descuento));

    //amount ya incluye IVA y servicio: no se vuelven a sumar
    $total        = $objTransactionMastser->amount - $descuento;
    $cambio       = (float)$objTransactionMasterInfo->changeAmount;

    //El alto crece con la cantidad de productos para no partir el ticket
    $alto         = max(11, 7 + count($objTransactionDetail) * 0.45);

    $html    = "<!DOCTYPE html>
        <html lang='es'>
        <head>
          <meta charset='UTF-8' />
          <style>
            @page        { size: 2.7in ".number_format($alto,2,".","")."in; margin: 10px 10px; }
            body         { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #000; }
            table        { width: 100%; border-collapse: collapse; }
            td           { padding: 2px 0; vertical-align: top; }
            .centro      { text-align: center; }
            .empresa     { font-size: 15px; font-weight: bold; margin-top: 4px; }
            .contacto    { font-size: 10px; margin-top: 1px; }
            .titulo      { border-top: 2px solid #000; border-bottom: 2px solid #000; text-align: center; font-size: 13px; font-weight: bold; padding: 4px 0; margin: 8px 0 5px 0; }
            .etiqueta    { width: 30%; }
            .valor       { text-align: right; font-weight: bold; }
            .monto       { text-align: right; white-space: nowrap; }
            .detalle     { margin-top: 7px; }
            .cabecera td { border-top: 1px solid #000; border-bottom: 1px solid #000; font-size: 10px; font-weight: bold; padding: 3px 0; }
            .producto    { font-weight: bold; padding: 5px 0 0 0; }
            .linea td    { border-bottom: 1px dashed #000; padding: 1px 0 4px 0; }
            .resumen     { margin-top: 7px; }
            .base        { font-size: 9px; }
            .total       { border-top: 2px solid #000; border-bottom: 2px solid #000; margin: 5px 0; }
            .total td    { font-size: 16px; font-weight: bold; padding: 5px 0; }
            .aclaracion  { font-size: 9px; margin-top: 6px; }
            .nota        { border-left: 3px solid #000; padding-left: 6px; margin-top: 7px; }
            .pie         { text-align: center; font-size: 10px; border-top: 1px dashed #000; padding-top: 7px; margin-top: 10px; }
            .gracias     { font-size: 12px; font-weight: bold; }
            .marca       { font-size: 8px; margin-top: 6px; }
            ".$style."
          </style>
        </head>
        <body>
          <div class='centro'>".$logo."</div>
          <div class='centro empresa'>".$fnText(mb_strtoupper((string)$objCompany->name,'UTF-8'))."</div>
          <div class='centro contacto'>RUC: ".$fnText($rucCompany)."</div>
          <div class='centro contacto'>".$fnText($objCompany->address)."</div>
          <div class='centro contacto'>".$fnText($objParameterTelefono->value)."</div>

          <div class='titulo'>".$fnText(mb_strtoupper((string)$titulo,'UTF-8'))."<br>".$fnText($objTransactionMastser->transactionNumber)."</div>

          <table>
            ".$fnDato("Fecha",$objTransactionMastser->statusIDChangeOn)."
            ".$fnDato("Mesa",$mesaName)."
            ".$fnDato("Atendi&oacute;",$usuario)."
            ".$fnDato("Cliente",$cliente)."
            ".$fnDato("Tipo",$causalName)."
            ".$fnDato("Estado",$estado)."
          </table>
          ".$nota."

          <table class='detalle'>
            <tr class='cabecera'>
              <td style='width:22%'>CANT</td>
              <td class='monto' style='width:36%'>PRECIO</td>
              <td class='monto'>TOTAL</td>
            </tr>
            ".$filas."
          </table>

          <table class='resumen'>".$resumen."</table>
          <table class='total'>".$fnFila("TOTAL",$fnMonto($total))."</table>
          <table>
            ".$fnFila("Recibido",$fnMonto($total + $cambio))."
            ".$fnFila("Cambio",$fnMonto($cambio))."
          </table>
          ".($esParcial ? "<div class='aclaracion'>* Productos que pagan servicio.</div>" : "")."

          <div class='pie'>
            <div class='gracias'>&iexcl;Gracias por su visita!</div>
            <div class='marca'>posMe PRO Premium 3.1</div>
          </div>
        </body>
        </html>";

    return $html;
}

/**
 * Recibo de abono en 80mm (formato general de abonos): encabezado, datos del cliente y estado de saldos.
 * No incluye la seccion de resumen (sub-total, servicio, descuento, total, recibido, cambio).
 *
 * @param object $objCompany               Compania
 * @param object $objParameterLogo         Parametro CORE_COMPANY_LOGO
 * @param object $objParameterTelefono     Parametro CORE_PHONE
 * @param object $objTransactionMastser    Abono (tb_transaction_master)
 * @param object $objTransactionMasterInfo Informacion adicional del abono
 * @param array  $objTransactionDetail     Documentos abonados (reference1: documento, amount: abono)
 * @param object $objEntidadNatural        Persona natural del cliente
 * @param object $objEntidadCustomer       Cliente
 * @param object $objCurrency              Moneda del abono
 * @param float  $saldoInicial             Saldo antes del abono
 * @param float  $saldoAbonado             Total abonado
 * @param float  $saldoFinal               Saldo despues del abono
 * @param string $tipoImpresion            Tipo de impresion usado: General, Individual o Comprobante (sin saldos, solo monto y concepto)
 * @param string $estado                   Estado del abono; vacio = no se imprime
 * @param string $titulo                   Titulo del recibo
 * @return string HTML para dompdf
 */
function helper_reporte80mmTransactionMasterShareModerno(
    $objCompany,
    $objParameterLogo,
    $objParameterTelefono,
    $objTransactionMastser,
    $objTransactionMasterInfo,
    $objTransactionDetail,
    $objEntidadNatural,
    $objEntidadCustomer,
    $objCurrency,
    $saldoInicial,
    $saldoAbonado,
    $saldoFinal,
    $tipoImpresion,
    $estado = "",
    $titulo = "RECIBO DE ABONO"
)
{
    $fnText  = function($value){ return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8'); };
    $fnMonto = function($value) use ($objCurrency, $fnText){ return $fnText($objCurrency->simbol)." ".number_format(round((float)$value,2),2,".",","); };

    //Logo
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;
    $logo    = "";
    if(is_file($path))
    {
        $type = pathinfo($path, PATHINFO_EXTENSION);
        $logo = "<img src='data:image/".$type.";base64,".base64_encode(file_get_contents($path))."' width='110' >";
    }

    //Cliente: si el abono trae un nombre de referencia, tiene prioridad
    $cliente = trim((string)$objTransactionMasterInfo->referenceClientName);
    if($cliente == "")
    {
        //Hay clientes con el nombre completo guardado en ambos campos: se imprime una sola vez
        $nombre   = trim((string)$objEntidadNatural->firstName);
        $apellido = trim((string)$objEntidadNatural->lastName);
        $cliente  = $nombre == $apellido ? $nombre : $nombre." ".$apellido;
    }

    //Una fila por documento abonado
    $filas   = "";
    foreach($objTransactionDetail as $detail_)
    {
        $documento  = $fnText($detail_->reference1);
        $filas     .= "
            <tr>
              <td>Abono".($documento == "" ? "" : "<br><span class='doc'>Doc. ".$documento."</span>")."</td>
              <td class='monto'>".$fnMonto($detail_->amount)."</td>
            </tr>";
    }

    $nota    = trim((string)$objTransactionMastser->note);
    $nota    = $nota == "" ? "" : "<div class='nota'><b>Nota:</b> ".nl2br($fnText($nota))."</div>";

    //Cuerpo del recibo: Comprobante solo muestra el concepto; General e Individual muestran los saldos
    if($tipoImpresion == "Comprobante")
    {
        //El concepto es la nota del abono; si no tiene, se indican los documentos abonados
        $concepto = trim((string)$objTransactionMastser->note);
        if($concepto == "")
        $concepto = "Abono a ".implode(", ",array_unique(array_filter(array_column($objTransactionDetail,"reference1"))));

        $cuerpo   = "
          <div class='seccion'>CONCEPTO</div>
          <div class='concepto'>".nl2br($fnText($concepto))."</div>";
    }
    else
    {
        $cuerpo   = "
          <div class='seccion'>DETALLE DEL ABONO</div>
          <table>
            <tr>
              <td>Saldo inicial</td>
              <td class='monto'>".$fnMonto($saldoInicial)."</td>
            </tr>
            ".$filas."
          </table>
          <div class='saldo'>
            <table>
              <tr>
                <td>SALDO FINAL</td>
                <td class='monto'>".$fnMonto($saldoFinal)."</td>
              </tr>
            </table>
          </div>

          ".$nota."";
    }

    $html    = "<!DOCTYPE html>
        <html lang='es'>
        <head>
          <meta charset='UTF-8' />
          <style>
            @page       { size: 2.7in 11in; margin: 10px 10px; }
            body        { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #000; }
            table       { width: 100%; border-collapse: collapse; }
            td          { padding: 4px 0; vertical-align: top; }
            .centro     { text-align: center; }
            .empresa    { font-size: 14px; font-weight: bold; margin-top: 5px; }
            .contacto   { font-size: 9px; margin-top: 2px; }
            .titulo     { background-color: #000; color: #fff; border-radius: 6px; text-align: center; font-size: 12px; font-weight: bold; letter-spacing: 1px; padding: 7px 4px; margin-top: 10px; }
            .monto-caja { border: 1px solid #000; border-radius: 6px; text-align: center; padding: 9px 4px 10px 4px; margin-top: 6px; }
            .monto-nom  { font-size: 8px; letter-spacing: 1px; }
            .monto-val  { font-size: 23px; font-weight: bold; margin: 3px 0 7px 0; }
            .tipo       { border: 1px solid #000; border-radius: 8px; font-size: 8px; font-weight: bold; padding: 2px 9px; }
            .datos      { margin-top: 8px; }
            .datos td   { border-bottom: 1px solid #bbb; }
            .etiqueta   { width: 30%; font-size: 9px; }
            .valor      { text-align: right; font-weight: bold; }
            .seccion    { font-size: 9px; font-weight: bold; letter-spacing: 1px; margin: 12px 0 3px 0; }
            .monto      { text-align: right; white-space: nowrap; }
            .doc        { font-size: 8px; }
            .saldo      { background-color: #000; color: #fff; border-radius: 6px; padding: 5px 8px; margin-top: 6px; }
            .saldo td   { font-size: 12px; font-weight: bold; color: #fff; vertical-align: middle; }
            .nota       { border-left: 3px solid #000; padding: 2px 0 2px 6px; margin-top: 10px; }
            .concepto   { border: 1px solid #000; border-radius: 6px; font-size: 11px; line-height: 1.3; padding: 8px; margin-top: 5px; }
            .pie        { text-align: center; font-size: 9px; border-top: 1px dashed #000; padding-top: 8px; margin-top: 14px; }
            .gracias    { font-size: 11px; font-weight: bold; margin-bottom: 2px; }
            .marca      { font-size: 8px; margin-top: 8px; }
          </style>
        </head>
        <body>
          <div class='centro'>".$logo."</div>
          <div class='centro empresa'>".$fnText(mb_strtoupper((string)$objCompany->name,'UTF-8'))."</div>
          <div class='centro contacto'>".$fnText($objCompany->address)."</div>
          <div class='centro contacto'>".(trim((string)$objParameterTelefono->value) == "" ? "" : "Tel. ".$fnText($objParameterTelefono->value))."</div>

          <div class='titulo'>".$fnText(mb_strtoupper((string)$titulo,'UTF-8'))."</div>
          <div class='monto-caja'>
            <div class='monto-nom'>MONTO ABONADO</div>
            <div class='monto-val'>".$fnMonto($saldoAbonado)."</div>
            <span class='tipo'>Impresi&oacute;n ".$fnText($tipoImpresion)."</span>
          </div>

          <table class='datos'>
            <tr><td class='etiqueta'>Recibo No.</td><td class='valor'>".$fnText($objTransactionMastser->transactionNumber)."</td></tr>
            <tr><td class='etiqueta'>Fecha</td><td class='valor'>".$fnText($objTransactionMastser->statusIDChangeOn)."</td></tr>
            ".(trim((string)$estado) == "" ? "" : "<tr><td class='etiqueta'>Estado</td><td class='valor'>".$fnText($estado)."</td></tr>")."
            <tr><td class='etiqueta'>C&oacute;digo</td><td class='valor'>".$fnText($objEntidadCustomer->customerNumber)."</td></tr>
            <tr><td class='etiqueta'>Cliente</td><td class='valor'>".$fnText($cliente)."</td></tr>
          </table>

          ".$cuerpo."

          <table>".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."</table>

          <div class='pie'>
            <div class='gracias'>&iexcl;Gracias por su pago!</div>
            Conserve este recibo como comprobante.
            <div class='marca'>posMe PRO Premium 3.1</div>
          </div>
        </body>
        </html>";

    return $html;
}
function helper_reporte80mmTransactionMasterMiniShalom(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ ,
	$datView = array()
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);

    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>

                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {
                          size: 2.7in 30in;
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:5px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>

                    <body>

                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";

          //Telefono(s) de la empresa, parametro CORE_PHONE
          if($objParameterTelefono != null && trim($objParameterTelefono->value) != "")
          {
            $html	= $html."<tr>
    						  <td colspan='3' style='text-align:center'>
                                TEL: ".  $objParameterTelefono->value ."
                              </td>
                            </tr>";
          }

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->statusIDChangeOn."
                          </td>
                        </tr>
                                
						".$datView["viewRegisterFormatoPaginaNormal80mmOpcion1_LabelAfterDateTime"]." 

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
		  $html	= $html."<!--
		  				<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
						-->";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>
						

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						<!--
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                        -->    
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
						<tr>
                          <td colspan='2'>
                            % SERVICIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax2)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMastser->tax2)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount + $objTransactionMastser->tax2 )."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                       
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						$texto 		= $key;
						if($rowin > 0 && $colun == 0 && !is_numeric($texto) )
						{
							$cuerpo 	= $cuerpo."<tr style='margin:0;padding:0;' >";															
							$cuerpo = $cuerpo."<td colspan='3' style='margin:0;padding:0;' >";
							$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$texto;
							$cuerpo = $cuerpo."</td>";								
							$cuerpo = $cuerpo."</tr >";
						}
						else 
						{
							if($colun == 0)
							{
								$cuerpo = $cuerpo."<tr style='margin:0;padding:0;' >";		
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:left;margin:0;padding:0;'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";								
							}
							
							if($colun == 1)
							{
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:right;margin:0;padding:0;' >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
							}
							
							if($colun == 2)
							{
								$cuerpo		= $cuerpo."<td colspan='1' style='text-align:right;margin:0;padding:0;'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
								$cuerpo 	= $cuerpo."</tr ></br>";
							}
						
							
						}
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}
function helper_reporte80mmTransactionMasterBranch(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ ,
	$branchName = "" /* sucursal nombre */,
	$datView = array()
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 11in;                  
                          margin-top:0px;
                          margin-left:10px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($branchName)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->statusIDChangeOn."
                          </td>
                        </tr>
                              
						

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						$texto 		= $key;
						if($rowin > 0 && $colun == 0 && !is_numeric($texto) )
						{
							$cuerpo 	= $cuerpo."<tr >";															
							$cuerpo = $cuerpo."<td colspan='3' >";
							$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$texto;
							$cuerpo = $cuerpo."</td>";								
							$cuerpo = $cuerpo."</tr >";
						}
						else 
						{
							if($colun == 0)
							{
								$cuerpo = $cuerpo."<tr >";		
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:left'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";								
							}
							
							if($colun == 1)
							{
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:right' >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
							}
							
							if($colun == 2)
							{
								$cuerpo		= $cuerpo."<td colspan='1' style='text-align:right'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
								$cuerpo 	= $cuerpo."</tr ></br>";
							}
						
							
						}
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterSurvery(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $rucCompany = "", /*ruc*/
    $showAmount = true /*mostrar total: false para comprador de detalle*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 11in;                  
                          margin-top:0px;
                          margin-left:10px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

         
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
        
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
						<tr>
                          <td colspan=''>
                            Cedula:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->identification."
                          </td>
                        </tr>
						";
			
			
		 
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            EN PROCESO
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						 <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ".   $objEntidadNatural->firstName ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3'>
                            Direccion:".$objEntidadCustomer->location."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>                                                     
                        [[TOTAL]]
   
                       

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						$texto 		= $key;
						if($rowin > 0 && $colun == 0 && !is_numeric($texto) )
						{
							$cuerpo 	= $cuerpo."<tr >";															
							$cuerpo = $cuerpo."<td colspan='3' >";
							$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$texto;
							$cuerpo = $cuerpo."</td>";								
							$cuerpo = $cuerpo."</tr >";
						}
						else 
						{
							if($colun == 0)
							{
								$cuerpo = $cuerpo."<tr >";		
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:left'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";								
							}
							
							if($colun == 1)
							{
								$cuerpo = $cuerpo."<td colspan='1' style='text-align:right' >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
							}
							
							if($colun == 2)
							{
								$cuerpo		= $cuerpo."<td colspan='1' style='text-align:right'  >".$confiDetalle[$colun]["prefix_row_data"]." ".$texto."</td>";		
								$cuerpo 	= $cuerpo."</tr ></br>";
							}
						
							
						}
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    //Bloque TOTAL: se oculta para el comprador de detalle
    $totalHtml = "";
    if($showAmount)
    {
        $totalHtml = "<tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>";
    }

    $html = str_replace("[[TOTAL]]", $totalHtml, $html);
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterLaCeiba(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:10px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            Christopher Rodríguez
							<!--
                            ".(strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
							-->
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterPasteleriaLizzette(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
	$objOrderDeliveryTime,
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName 	= "", /*estado*/
    $causalName 	= "", /*causal*/
	$userNickName 	= "", /*vendedor*/
    $rucCompany 	= "" /*ruc*/
)
{
	
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $htmlPdf = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:10px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
					";
					
					
	$html 	= "
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) ).
							" | ".$objTransactionMastser->numberPhone.
							"
                          </td>
                        </tr>";
		  }

			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='1'>
                            Formato:
                          </td>
						  <td colspan='2'>
                            [[FORMATO_DOCUMENTO]]
                          </td>
                        </tr>
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>
						 <tr>
                            <td colspan='1'>
								Entrega:
							</td>
                            <td colspan='2'>". explode(" ", $objTransactionMastser->nextVisit)[0] ."</td>
                        </tr>
						";
						
		  if($titulo != "ABONO")
		  {
			$fechaNextVisit = $objTransactionMastser->nextVisit;
			$fechaNextVisit = new DateTime($fechaNextVisit);
			$horaNextVisit 	= $fechaNextVisit->format('h:i A');
		    $html	= $html."
						<tr>
							<td colspan='1'>
								Hora Entrega:
							</td>
							<td colspan='2'>". $horaNextVisit ."</td>
						</tr>";
		  }
			
		
						
          $html	= $html."
						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

						<tr>
                          <td colspan='3' style='text-align:center'>DATOS DEL CLIENTE</td>
                        </tr>
						
						<tr>
							<td colspan='1' style='text-align:left'>Codigo: </td>
                          	<td colspan='2' style='text-align:left'>".( $objTransactionMasterInfo->referenceClientName == "" ? $objEntidadCustomer->customerNumber  :  $objTransactionMasterInfo->referenceClientName)."</td>
                        </tr>

						<tr>
							<td colspan='1' style='text-align:left'>Nombre: </td>
                          	<td colspan='2' style='text-align:left'>".( $objTransactionMasterInfo->referenceClientName == "" ? $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)."</td>
                        </tr>

						<tr>
							<td colspan='1' style='text-align:left'>Telefono: </td>
                          	<td colspan='2' style='text-align:left'>".( $objEntidadCustomer->phoneNumber)."</td>
                        </tr>

						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>DESCRIPCION</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>COMENTARIO</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMasterInfo->reference1."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<!--
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='2'>
                            RECIBIDO DOL
                          </td>
                          <td style='text-align:right'>
                            $ ".sprintf("%.2f",$objTransactionMasterInfo->receiptAmountDol)."
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".
							$objCurrency->simbol.
							" ".
							sprintf(
								"%.2f",
								$objTransactionMasterInfo->receiptAmount
							).
							"
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='2'>
                            TAR NAC.
                          </td>
                          <td style='text-align:right'>
                            ".
							$objCurrency->simbol.
							" ".
							sprintf(
								"%.2f",
								$objTransactionMasterInfo->receiptAmountCard
							).
							"
                          </td>
                        </tr>
						
						";
						
			if($objTransactionMasterInfo->changeAmount >= 0)
			{
				$html	= $html."
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>";
			}
			else 
			{
				$html	= $html."
                         <tr>
                          <td colspan='2'>
                            SALDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount * -1)  )."
                          </td>
                        </tr>";
			}
			
		    $html	= $html."
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>	
					";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html 		= str_replace("[[DETALLE]]", $cuerpo, $html);
	$htmlcopy 	= $html;
	$html       = str_replace("[[FORMATO_DOCUMENTO]]","ORIGINAL",$html);
	$htmlcopy 	= str_replace("[[FORMATO_DOCUMENTO]]","COPIA",$htmlcopy);	
	$htmlPdf	= $htmlPdf.$html."<div style='page-break-before:always;' ></div>".$htmlcopy."</body></html>";
	
    return $htmlPdf;
}

function helper_reporte80mmTransactionMasterBoxShareRepuestoCristoRey(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
    $userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);

    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:10px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='140' height='130'   alt='Logotipo' />
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";


    if($userNickName != "")
    {
        $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
    }

    $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".date("d/m/Y h:i:s", strtotime($objTransactionMastser->createdOn)) ."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";

    if($userNickName != "")
    {
        $html	= $html."<tr>
                          <td colspan=''>
                            VENDEDOR:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
    }

    $html	= $html."<tr>
                          <td colspan=''>
                            CÓDIGO:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";


    if($causalName != ""){
        $html	= $html."<tr>
							<td colspan='1'>
								TIPO:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
    }


    $html	= $html."<tr>
                          <td colspan='1'>
                            ESTADO
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            MONEDA:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";



    $html	= $html."
						<tr>
						  <td colspan='1'>
							CLIENTE:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". strtoupper( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".strtoupper($objTransactionMastser->note)."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";

    $cuerpo = "";
    $colun  = 0;
    $rowin  = 0;
    foreach($arrayDetalle as $row){

        $colun  		= 0;
        $colunCantidad 	= count($row);
        $nuevaFila		= 0;
        foreach ($row as $col => $key){

            //encabezado
            if($rowin == 0){

                //Mostrar los productos en una sola fila
                if($colun == 0){
                    $cuerpo 		= $cuerpo."<tr >";
                }

                $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
                $cuerpo = $cuerpo." ".$key;
                $cuerpo = $cuerpo."</td>";

                if($colun == $colunCantidad ){
                    $cuerpo 	   = $cuerpo."</tr >";
                }

            }
            //datos
            else{

                if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
                {
                    $cuerpo 		= $cuerpo."<tr >";

                    $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
                    $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
                    $cuerpo = $cuerpo."</td>";

                    $cuerpo 		= $cuerpo."</tr >";
                    break;

                }
                else
                {

                    if($rowin > 0 && $colun == 0)
                        $cuerpo 	= $cuerpo."<tr >";

                    $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                    $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                    $cuerpo = $cuerpo."</td>";

                    if($colun == $colunCantidad)
                        $cuerpo 	= $cuerpo."</tr >";

                }


            }



            $colun++;
        }

        $rowin++;

    }



    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterRepuestoCristoRey(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 11in;                  
                          margin-top:0px;
                          margin-left:10px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='140' height='130'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."
		  
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>							
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            COMPROBANTE NO:
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ". date("d/m/Y h:i:s", strtotime($objTransactionMastser->createdOn)) ."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
							________________________________
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            VENDEDOR:
                          </td>
						  <td colspan='2'>
                            ". strtoupper((strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) ))   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            CODIGO:
                          </td>
						  <td colspan='2'>
                            ".strtoupper($objEntidadCustomer->customerNumber)."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								TIPO:
							</td>
							<td colspan='2'>
								".strtoupper($causalName)."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            ESTADO
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            MONEDA:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>
						<tr>
                          <td colspan='1'>
                            T/C:
                          </td>
						  <td colspan='2'>
                            ".round((new \App\Libraries\core_web_currency())->normalizarTasaCordobaPorDolar($objTransactionMastser->exchangeRate),2)./*CORRECCION (tasa unica): antes 1/exchangeRate*/"
                          </td>
                        </tr>
						";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							CLIENTE:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
						<tr>
                          <td colspan='3' style='text-align:left'>".strtoupper($objTransactionMastser->note)."</td>
                        </tr>
						-->
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
						    ________________________________
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
							________________________________
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>
						".( $objTransactionMastser->discount > 0 ? "
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr> " : "" )."
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount - $objTransactionMastser->discount)."
                          </td>
                        </tr>
						 <tr>
                          <td colspan='2'>
                            TOTAL DOL
                          </td>
                          <td style='text-align:right'>
                            "."$ "." ".sprintf("%.2f",helper_reporteConvertirMonedaDocumento($objTransactionMastser->amount - $objTransactionMastser->discount,$objTransactionMastser,"doc","external"))./*CORRECCION (tasa unica): antes (monto)*exchangeRate*/"
                          </td>
                        </tr>
   
						<!--
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						 <tr>
                          <td colspan='3' style='text-align:center' >
                            _________________
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='3' style='text-align:center' >
                            RECIBIDO CONFORME 
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
                         <tr>
                          <td colspan='3' style='text-align:center' >
                            COD NO:  _________________
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center' >
                            REVISE SU MERCADERIA ANTES DE SALIR. NO ACEPTAMOS DEVOLUCIONES
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center' >
                            GRACIAS POR SU COMPRA!
                          </td>
                        </tr>
						
						
						
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                       
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            POSME PRO PREMIUM 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterEmanuel(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ ,
	$dataView = "" 
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-logo-micro-finanzaV2.jpg';
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:25px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."
		  
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."
						<!--
						<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>
						-->";
		  }
						
          $html	= $html."
						<!--
						<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
						-->
						";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<!--
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
							-->
							
							<td colspan='1'>
								Pago:
							</td>
							<td colspan='2'>
								". ($objTransactionMasterInfo->receiptAmountCard > 0 ? "TARJETA" : "EFECTIVO" ) ."
							</td>
							
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "APLICADA" ? "CANCELADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							RUC:
                          <td colspan='2'>
							". ( $objTransactionMasterInfo->referenceClientIdentifier == "" ?   "" :  $objTransactionMasterInfo->referenceClientIdentifier )  ." 
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
							". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ." 
                          </td>
                        </tr>
						
						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<!--
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
						-->
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            Gracias por su compra!!
                          </td>
                        </tr>

						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterRegistrada(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
    $userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ , 
	$dataView = "" 
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);

    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 7in;                  
                          margin-top:0px;
                          margin-left:25px;
                          margin-right:0px;
                        }
                        table{
                          font-size: medium; /*x-small; small; medium ;  large ; x-large; xx-large; */
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                       
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";

    $html = $html."                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
						 </tr>
						 <tr>
						  <td colspan='3' style='text-align:center'>
                            MESA: ". ($dataView["objMesa"] ? $dataView["objMesa"]->name : "N/D") ."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                            
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center' >
                            Esto no es una factura, solicite su factura al cancelar
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>						
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";

    $cuerpo = "";
    $colun  = 0;
    $rowin  = 0;
    foreach($arrayDetalle as $row){

        $colun  		= 0;
        $colunCantidad 	= count($row);
        $nuevaFila		= 0;
        foreach ($row as $col => $key){

            //encabezado
            if($rowin == 0){

                //Mostrar los productos en una sola fila
                if($colun == 0){
                    $cuerpo 		= $cuerpo."<tr >";
                }

                $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
                $cuerpo = $cuerpo." ".$key;
                $cuerpo = $cuerpo."</td>";

                if($colun == $colunCantidad ){
                    $cuerpo 	   = $cuerpo."</tr >";
                }

            }
            //datos
            else{

                if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
                {
                    $cuerpo 		= $cuerpo."<tr><td>&nbsp;</td></tr><tr >";

                    $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
                    $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
                    $cuerpo = $cuerpo."</td>";

                    $cuerpo 		= $cuerpo."</tr >";
                    break;

                }
                else
                {

                    if($rowin > 0 && $colun == 0)
                        $cuerpo 	= $cuerpo."<tr >";

                    $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                    $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                    $cuerpo = $cuerpo."</td>";

                    if($colun == $colunCantidad)
                        $cuerpo 	= $cuerpo."</tr >";

                }


            }



            $colun++;
        }

        $rowin++;

    }



    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmEventosCalendario(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $evento,
    $objEntidadNatural,
    $objEntidadCustomer,
    $objParameterTelefono, /*telefono*/
    $rucCompany = "" /*ruc*/ ,
): string
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    // Crear un objeto DateTime a partir de la cadena
    $createdOn = new DateTime($evento->createdOn);
    $fecha 	= $createdOn->format('Y-m-d');
    $hora 	= $createdOn->format('H:i A');
	
    $html    = "";
    $html    = "
                    <!DOCTYPE html>
                    <html lang='en'>
                    <title>$titulo</title>
                    <head>
                        <meta charset='UTF-8' />
                        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                        <style>
                        @page {       
                            size: 3.15in 15in;                  
                            margin-top:0px;
                            margin-left:5px;
                            margin-right:5px;
                        }
                        table{
                            font-size: small; /*x-small; small; medium ;  large ; x-large; xx-large; */
                            font-weight: bold;
                            font-family: Consolas, monaco, monospace;
                        }
                        th, td {
                            text-align: left;
                        }
                        th {
                            background-color: #f2f2f2;
                        }
                        .firma {
                            text-align: center;
                            padding-top: 20px;
                        }
                        </style>
                    </head>
                    
                    <body>
                    
                        <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                            </td>
                        </tr>    
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->address)."
                            </td>
                        </tr>  
                        <tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>                
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            # ".strtoupper($evento->rememberID)."
                            </td>
                        </tr>
                                
						
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						<tr style='text-align:center'>
                            <td>RECP</td>
                            <td>".explode(" ",$evento->createdOn2)[0] ."</td>
                        </tr>
						
                        <tr style='text-align:center'>
                            <td>ENTREGA</td>
                            <td>".$fecha."</td>
                        </tr>
                        <tr style='text-align:center'>
                            <td>H. ENTREGA</td>
                            <td>".$hora."</td>
                        </tr>
						 <tr style='text-align:center'>
                            <td>TELEFONO</td>
                            <td>".$evento->telefono."</td>
                        </tr>
                        <tr style='text-align:center'>
                            <td>ENTREGADO</td>
                            <td>".$evento->entregado."</td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						<tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>ENTIDAD</td>
                        </tr>
						
						<tr style='text-align:center'>
                            <td colspan='3' style='text-align: left'>
								".$evento->entidad." ".$evento->nombre."
							</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						<!--
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>TITULO</td>
                        </tr>
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: left'>$evento->title</td>
                        </tr>
						--> 
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>DESCRIPCION</td>
                        </tr>
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: left'>$evento->description</td>
                        </tr>
						
						
						
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <div class='firma'>
                                    <p>________________________</p>
                                    <p>FIRMA</p>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                            </td>
                        </tr>
                        </table>
                    </body>
                                
                    </html>
            ";


    return $html;
}

function helper_reporte80mmTransactionMasterEmanuelPizza(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ ,
	$dataView = "" 
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:25px;
                          margin-right:0px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."
		  
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."
						<!--
						<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>
						-->";
		  }
						
          $html	= $html."
						<!--
						<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
						-->
						";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<!--
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
							-->
							
							<td colspan='1'>
								Pago:
							</td>
							<td colspan='2'>
								". ($objTransactionMasterInfo->receiptAmountCard > 0 ? "TARJETA" : "EFECTIVO" ) ."
							</td>
							
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "APLICADA" ? "CANCELADA" : $statusName ) ."
                          </td>
                        </tr>
						
						
                        <tr>
                          <td colspan='1'>
                            Mesa:
                          </td>
						  <td colspan='2'>
                            ".$dataView["objMesa"]->name."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
							". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ." 
                          </td>
                        </tr>
						
						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<!--
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
						-->
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

						<!--
						<tr>
                          <td colspan='3' style='text-align:center'>
                            Dirección de cliente: ".$dataView["objLegal"]->legalName." Telefono de cliente: ".$objEntidadCustomer->phoneNumber."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            Dirección de cliente: ".$objTransactionMasterInfo->referenceClientIdentifier." Telefono de cliente: ".$objTransactionMastser->numberPhone."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            Gracias por su compra!!
                          </td>
                        </tr>

						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>					  
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterTenampa(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-logo-micro-finanza.jpg';
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            cantina - bar - restaurante
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
						
						".getBehavio($objCompany->type,"web_tools_report_helper","reporte80mmTransactionMaster_Devolucion","")."

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterColirio(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $objParameterEmail, /*email*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
    $userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);

    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <div style='font-size:12pt'>".strtoupper($objCompany->namePublic)."</div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <div style='font-size:9pt'>".strtoupper($objCompany->name)."</div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <div style='font-size:7pt'>PARA GENTE IMPORTANTE, PARA GENTE COMO USTED</div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  alt='Logo'/>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            Dirección: ".$objCompany->address."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            EMAIL: ".$objParameterEmail->value."
                          </td>
                        </tr>
                        <tr>                              
                          <td colspan='3' style='text-align:center'>
                            No RUC: ".  $rucCompany ."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            Teléfono: ".$objParameterTelefono->value."
                          </td>
                        </tr>";


    if($userNickName != "")
    {
        $html	= $html."";
    }

    $html = $html."
                        <tr><td>&nbsp;</td></tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width:100%;' />
                            </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>                           
                            <div style='display:flex; justify-content: space-between;width: 100%; font-size: 8pt'>
                                <span style='text-align: left;'>FECHA: ".date('d/m/Y', strtotime($objTransactionMastser->createdOn))."</span>
                                <span style='text-align: right;'>HORA: ".date('h:i:s A', strtotime($objTransactionMastser->createdOn))."</span>
                            </div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                           Comp. # <span style='font-size:9pt'>".strtoupper($objTransactionMastser->transactionNumber)."</span>
                          </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width:100%;' />
                            </td>
                        </tr>
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";


    $html	= $html."<tr>
                          <td colspan='1'>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
                        <tr>
						  <td colspan='1'>
							Cliente:
                          </td>
						  <td colspan='2'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>";


    $html	= $html."<tr>
                          <td colspan='1'>
                            Cedula
                          </td>
						  <td colspan='2'>
                            ". $objEntidadCustomer->identification ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";



    $html	= $html."
						

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						--> 
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>

                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width:100%;' />
                            </td>
                        </tr>
                       <tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                        <tr><td>&nbsp;</td></tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width: 75%'>
                                <span>Entregue Conforme<br>". $objEntidadCustomer->identification ."</span>
                                <hr style='width: 75%'>
                                <span>Número de Cedula</span>
                                <br>
                                <span>".(strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )."</span>
                                <hr style='width: 75%'>
                                <span>Responsable de Caja</span>
                            </td>
                        </tr>                                
                      </table>
                    </body>
                                
                    </html>
            ";

    return $html;
}

function helper_reporte80mmTransactionMasterInputOutPutCashColirio(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $objParameterEmail, /*email*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
    $userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
): string
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);

    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <div style='font-size:12pt'>".strtoupper($objCompany->namePublic)."</div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <div style='font-size:9pt'>".strtoupper($objCompany->name)."</div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <div style='font-size:7pt'>PARA GENTE IMPORTANTE, PARA GENTE COMO USTED</div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  alt='Logo'/>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            Dirección: ".$objCompany->address."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            EMAIL: ".$objParameterEmail->value."
                          </td>
                        </tr>
                        <tr>                              
                          <td colspan='3' style='text-align:center'>
                            No RUC: ".  $rucCompany ."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            Teléfono: ".$objParameterTelefono->value."
                          </td>
                        </tr>";


    $html = $html."
                        <tr><td>&nbsp;</td></tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width:100%;' />
                            </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>                           
                            <div style='display:flex; justify-content: space-between;width: 100%; font-size: 8pt'>
                                <span style='text-align: left;'>FECHA: ".date('d/m/Y', strtotime($objTransactionMastser->createdOn))."</span>
                                <span style='text-align: right;'>HORA: ".date('h:i:s A', strtotime($objTransactionMastser->createdOn))."</span>
                            </div>
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                           Comp. # <span style='font-size:9pt'>".strtoupper($objTransactionMastser->transactionNumber)."</span>
                          </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width:100%;' />
                            </td>
                        </tr>
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";



    $html	= $html."                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";



    $html	= $html."
						

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						--> 
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>

                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width:100%;' />
                            </td>
                        </tr>
                       <tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                        <tr><td>&nbsp;</td></tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <hr style='width: 75%'>
                                <span>Entregue Conforme<br></span>
                                <hr style='width: 75%'>
                                <span>Número de Cedula</span>
                                <br>
                                <span>".(strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )."</span>
                                <hr style='width: 75%'>
                                <span>Responsable de Caja</span>
                            </td>
                        </tr>                                
                      </table>
                    </body>
                                
                    </html>
            ";

    return $html;
}

/**
 * Ticket de 80mm con los productos de los creditos pendientes del cliente, agrupados por factura.
 * Solo usa negro y lineas: las impresoras termicas no reproducen bien los grises.
 * @param string $titulo
 * @param object $objCompany
 * @param object $objParameterLogo
 * @param array  $detalle filas de get_rowByEntityIDAndCreditPending (puede venir vacio)
 * @param object $objParameterTelefono
 * @return string HTML para dompdf
 */
function helper_reporte80mmTransactionMasterViewDetailCredit(
    $titulo,
    $objCompany,
    $objParameterLogo,    
    $detalle, /**/
    $objParameterTelefono
)
{
    $fnText  = function($value){
        return htmlspecialchars(trim((string)$value), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    };
    $fnMoney = function($value, $simbol) use ($fnText){
        return $fnText($simbol." ".number_format((float)$value, 2));
    };
    
    //Logo en base64; si el archivo no existe el ticket sale sin logo
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    $logo    = "";
    if($objParameterLogo->value != "" && is_file($path)){
        $type   = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type   = $type == "svg" ? "svg+xml" : $type;
        $logo   = "<img src='data:image/".$type.";base64,".base64_encode(file_get_contents($path))."' width='110'>";
    }
    
    //Agrupar los productos por factura y sumar el total de cada moneda
    $facturas = array();
    $totales  = array();
    foreach($detalle as $row){
        $facturas[$row->documentNumber][]   = $row;
        $simbol                             = (string)$row->simbol;
        $totales[$simbol]                   = (isset($totales[$simbol]) ? $totales[$simbol] : 0) + ($row->quantity * $row->unitaryPrice);
    }
    
    $cuerpo = "";
    if(count($facturas) == 0){
        $cuerpo = "<div class='empty'>El cliente no tiene cr&eacute;ditos pendientes.</div>";
    }
    else {
        $cuerpo = "
                      <table class='client'>
                        <tr><td class='label'>C&oacute;digo</td><td>".$fnText($detalle[0]->customerNumber)."</td></tr>
                        <tr><td class='label'>Cliente</td><td>".$fnText(trim($detalle[0]->firstName)." ".trim($detalle[0]->lastName))."</td></tr>
                        <tr><td class='label'>Impreso</td><td>".date("d/m/Y h:i a")."</td></tr>
                      </table>";
        
        foreach($facturas as $documentNumber => $filas){
            $cuerpo = $cuerpo."
                      <table class='invoice'>
                        <tr class='invoice-head'>
                          <td>".$fnText($documentNumber)."</td>
                          <td class='right'>".date_format(date_create($filas[0]->createdOn), "d/m/Y")."</td>
                        </tr>";
            foreach($filas as $row){
                //La cantidad solo lleva decimales cuando los tiene
                $cantidad = rtrim(rtrim(number_format((float)$row->quantity, 2), "0"), ".");
                $cuerpo   = $cuerpo."
                        <tr><td colspan='2' class='item'>".$fnText($row->itemName)."</td></tr>
                        <tr>
                          <td class='price'>".$cantidad." x ".$fnMoney($row->unitaryPrice, $row->simbol)."</td>
                          <td class='price right amount'>".$fnMoney($row->amount, $row->simbol)."</td>
                        </tr>";
            }
            $cuerpo = $cuerpo."
                      </table>";
        }
        
        $cuerpo = $cuerpo."
                      <table class='total'>";
        foreach($totales as $simbol => $total){
            $cuerpo = $cuerpo."
                        <tr><td>TOTAL FACTURADO</td><td class='right'>".$fnMoney($total, $simbol)."</td></tr>";
        }
        $cuerpo = $cuerpo."
                      </table>";
    }
    
    //El tamano de pagina y los margenes son los del rollo de 80mm: no modificar
    return "<!DOCTYPE html>
                    <html lang='es'>
                    <head>
                      <meta charset='UTF-8' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        body          { padding-left: 4px; font-family: Helvetica, Arial, sans-serif; font-size: 11px; line-height: 1.25; color: #000; }
                        table         { width: 100%; border-collapse: collapse; }
                        td            { padding: 1px 0; vertical-align: top; }
                        .right        { text-align: right; }
                        .center       { text-align: center; }
                        .company      { margin-top: 4px; font-size: 14px; font-weight: bold; text-align: center; }
                        .title        { margin: 7px 0; padding: 4px 0; border-top: 2px solid #000; border-bottom: 2px solid #000; font-size: 12px; font-weight: bold; text-align: center; }
                        .client       { margin-bottom: 8px; }
                        .label        { width: 48px; font-weight: bold; }
                        .invoice      { border-top: 1px dashed #000; margin-bottom: 6px; }
                        .invoice-head td { padding: 5px 0 2px; font-weight: bold; }
                        .price        { padding-bottom: 5px; white-space: nowrap; }
                        .amount       { font-weight: bold; }
                        .total        { border-top: 2px solid #000; border-bottom: 2px solid #000; }
                        .total td     { padding: 5px 0; font-size: 12px; font-weight: bold; white-space: nowrap; }
                        .empty        { margin: 12px 0; text-align: center; }
                        .footer       { margin-top: 12px; font-size: 10px; text-align: center; }
                      </style>
                    </head>
                    <body>
                      <div class='center'>".$logo."</div>
                      <div class='company'>".$fnText(mb_strtoupper((string)$objCompany->name, "UTF-8"))."</div>
                      <div class='title'>".$fnText(mb_strtoupper($titulo, "UTF-8"))."</div>
                      ".$cuerpo."
                      <div class='footer'>
                        ".$fnText($objCompany->address)."<br>
                        ".$fnText($objParameterTelefono->value)."<br>
                        posMe +(505) 8712-5827
                      </div>
                    </body>
                    </html>";
}


function helper_reporte80mmTransactionMasterCancelWithShare(
    $titulo,
    $objCompany,
    $objParameterLogo,    
    $detalle, /**/
    $objParameterTelefono
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
	
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

         
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                     
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
        
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$detalle[0]->customerNumber."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". $detalle[0]->firstName  ."
                          </td>
                        </tr>

					
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            [[TOTAL]]
                          </td>
                        </tr>  


                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            posMe +(505) 8712-5827
                          </td>
                        </tr>
						
						
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
	$total  = 0;
    foreach($detalle as $row){
		
          
			$cuerpo = $cuerpo."<tr>";	
			$cuerpo = $cuerpo."<td colspan='3'>";
			$cuerpo = $cuerpo.$row->createdOn; 
			$cuerpo = $cuerpo."</td>";		
			$cuerpo = $cuerpo."</tr>";
			
			$cuerpo = $cuerpo."<tr>";	
			$cuerpo = $cuerpo."<td colspan='3'>";
			$cuerpo = $cuerpo.$row->itemName; 
			$cuerpo = $cuerpo."</td>";		
			$cuerpo = $cuerpo."</tr>";
			
			
			
			$cuerpo = $cuerpo."<tr>";								 
									
			
			$cuerpo = $cuerpo."<td>";
			$cuerpo = $cuerpo.$row->quantity; 
			$cuerpo = $cuerpo."</td>";	

			$cuerpo = $cuerpo."<td>";
			$cuerpo = $cuerpo.$row->unitaryPrice; 
			$cuerpo = $cuerpo."</td>";			


			$cuerpo = $cuerpo."<td>";
			$cuerpo = $cuerpo.$row->amount; 
			$cuerpo = $cuerpo."</td>";				
						
			
			$cuerpo = $cuerpo."</tr>";			
			$total  = $total + ($row->quantity * $row->unitaryPrice);
		
            $cuerpo = $cuerpo."<tr>";	
			$cuerpo = $cuerpo."<td colspan='3'>";
			$cuerpo = $cuerpo.".............";
			$cuerpo = $cuerpo."</td>";		
			$cuerpo = $cuerpo."</tr>";
			
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
	$html = str_replace("[[TOTAL]]", $total, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterLM(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 10in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>                              
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterFarmaGael(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='80'  >
                          </td>
                        </tr>
						
                        <!--   
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>
						-->
						";
    

          if($userNickName != "")
          {
            $html	= $html."
							<!--
							<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>
							-->
							";
          }
    
          $html = $html."
						<!--
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
						-->
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            Jennydier" /*(strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) ) */  ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."
						<!--
						<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
						-->";
			
			
		  if($causalName != ""){
			$html	= $html."
						<!--
						<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>
						-->
						";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                         
						<!--
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>
						-->
						";
			
		
						
          $html	= $html."
						<!--
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>
						-->
						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<!--
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                         -->
						 
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<!--
                        <tr>
                          <td colspan='2'>
                            SUB-TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>  
						<tr>
                          <td colspan='2'>
                            IVA
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->tax1)."
                          </td>
                        </tr> 
                        <tr>
                          <td colspan='2'>
                            DESC
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>   
						-->
						
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>

						<!--

                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        -->

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterCharLot(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterFarmaJireth(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
						
						<!--
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
						-->
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterBivalyStore(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                        <!--    
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>
						-->
						";
    

          if($userNickName != "")
          {
            $html	= $html."
							<!--
							<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>
							-->
							";
          }
    
          $html = $html."
						<!--
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                        -->
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>

						<tr>
                          <td colspan='2'>
                            DESCUENTO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterMiranda(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."
							<!--
							<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>
							-->
							";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            CODIGO
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".str_replace("FAC","# VAUCHER ",strtoupper($objTransactionMastser->transactionNumber))."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>Gracias por su compra <!--".$objTransactionMastser->note."--> </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                        
						<tr>
                          <td colspan='2'>
                            SUB TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->subAmount)."
                          </td>
                        </tr>
						<tr>
                          <td colspan='2'>
                            DESCUENTO 
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>						
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterBillingChic(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
	
	
	// Inicializar
	$transactionType = "EFECTIVO";
	$transactionMax  = 0;

	// Mapeo de campos a etiquetas
	$map = [
		'receiptAmount'       		=> 'EFECTIVO',
		'receiptAmountDol'    		=> 'EFECTIVO DOL',
		'receiptAmountCard'   		=> 'TARJETA',
		'receiptAmountCardDol'		=> 'TARJETA DOL',
		'receiptAmountBank'   		=> 'TRANS',
		'receiptAmountBankDol'		=> 'TRANS DOL',
		'receiptAmountPoint'  		=> 'PUNTOS',
	];

	// Buscar el campo con el monto más alto
	foreach ($map as $field => $label) {
		$amount						= $objTransactionMasterInfo->$field ?? 0;
		if ($amount > $transactionMax) {
			$transactionMax  		= $amount;
			$transactionType 		= $label;
		}
	}

	// Mapeo de transacción a campo de banco
	$bankFieldMap = [
		'TRANS'       				=> 'receiptAmountBankID',
		'TRANS DOL'   				=> 'receiptAmountBankDolID',
		'TARJETA'     				=> 'receiptAmountCardBankID',
		'TARJETA DOL' 				=> 'receiptAmountCardBankDolID',
	];

	// Obtener banco si aplica
	$transactionBank = "";
	if (isset($bankFieldMap[$transactionType])) {
		$bankID 					= $objTransactionMasterInfo->{$bankFieldMap[$transactionType]} ?? null;
		if ($bankID) {
			$bank 					= $this->Bank_Model->get_rowByPK($objCompany->companyID, $bankID);
			$transactionBank 		= $bank->name ?? "";
		}
	}
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
					  
                        <tr>
                          <td colspan='3' style='text-align:center'>
							<!--
                            <img  src='".$base64."' width='110'  >
							--> 
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <!--".strtoupper($objCompany->name)."-->
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            PAGO
                          </td>
                          <td style='text-align:right'>
                            ".$transactionType."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            BANCO
                          </td>
                          <td style='text-align:right'>
                            ".$transactionBank."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".htmlspecialchars($objCompany->address, ENT_QUOTES, 'UTF-8')."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterFunBlandon(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                            

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterFunBlandonReciboOficialCaja(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,     
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
					  <title>Recibo Oficial de Caja</title>
                      <style>
                        @page {       
                          size: A4;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
						
						body {
							font-family: Arial, sans-serif;
							margin: 20px;
						}		

					
						
                      </style>
                    </head>
        
                    <body>
						<p style='position:absolute;top:162px;left:125px' >".$objEntidadNatural->firstName." ".$objEntidadNatural->lastName."</p>
						
						<p style='position:absolute;top:190px;left:140px' >".helper_GetLetras($objTransactionMastser->amount,$objCurrency->simbol,"centavos")."</p>
						<!--<p style='position:absolute;top:218px;left:25px' >".helper_GetLetras($objTransactionMastser->amount,$objCurrency->simbol,"centavos")."</p>-->
						
						<p style='position:absolute;top:246px;left:140px' >".$objTransactionMastser->note."</p>
						<!--<p style='position:absolute;top:271px;left:25px' >".helper_GetLetras($objTransactionMastser->amount,$objCurrency->simbol,"centavos")."</p>-->
						
						<table style='width:100%'>
							<tbody>
								<tr>
									<td style='width:33%'>
										<img src='data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAA9AGcDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD+/J/vH8P5Cm05/vH8P5Cm0AFFFYutHXPIhTRLLTb5priOC+TUdZvtCNvp8uUubqyvLDR9alkvYEO+3tWhs1nfA/tOyKiQtK7S283p+dhN2Tdm7dEm2zaorxvW7lfhFpXi/wCIvjP4o+Mtb8K6Zb3OpnQdcs/AY0/SYX+zwWWkaHLoXgzQvEWoXNxe+XZ6VFq+uavqF7qGpLbS3VxutUh/P3VP2jP2o/i3DqmsfDGzi8BafpV5EYPCk+knSta1LSpN6uE8Z+NPCOueGde1o/Z5WtodAh0jQEmuLW1v/FFvZFNcuvz7xB8T+DPDPD4bEcT5rTw8sZOMMLh6fJGtVcm4Kc5YqphsNhqCqL2TxOLxFDDqp7vtbJtfXcM8GZxxNhcVmMHhcqyvBTdGvmWZ1KywzxPIqv1TC0sDh8bjcbilRkq8qGEwtaVKk4zq+z9pSU/1m/8A10gIJx749jxnr079emcjqDX5RaV8a/2q/CUGp6lquo2fi6PTvs6an4U8X2nheOa3S4toNQa0s/EPgFNLu9M1r7BMge5vI9csrM3sNxbW2pIqGvu74b+JtL+JPw5g8e/DvUdfSfW4neOx8Q63fedYazodxNZ3nhrUv7ZtfF1tosa6hazadqd/pWl3rzWjnUdNmvopLC6kx4C8VeDPEaeOw/D+Y3zDLYUKuLy7EPDuvDD4mFKrQxVOthMTisHicJWp1qU6eIweJxFNwq05ScI1KblrxJwNnHDmX4TOva4HN8jxlZ4Wnm2VTxfsaOMUZzjgsXhcwweAx+DxNSFKs6cMVhKMKvsayo1KkqVWMPcKK4rTdE8VDUotW1PxfqKwSxie48JQ2/hy90azu54lW4srXXF8K6Prt9plk4zp0062eoSSmSe/lngkisLXpdOk1WSO4OrWdhZyrdzJapp+o3GpRzWK7fs9xcSXGl6U1tdy5fzrOOO7hgwgS+uNzFf0iUUrWnGd4pvl5k4t7xanGLbj1cOaG3vao+KhNy3hOGrtzcr5kvtLklKyd1ZT5J94p3RoUUUVJYUUUUAOf7x/D+QptZHiLxFoHhTSdR8Q+J9b0nw7oOlWz3mqa3ruo2ek6Tp1rEu6S4vtR1Ca3s7SBFBLSzzRxrg5YV+Ivxm/4Lh/C7wT4h8S6N8LPhbe/FTSNGuLnTNJ8aXHj3R/C+heJtXinsgkmj2dto/ijVp/DX2Vdbkk1+4t7NY7y10K2ezjs/EY1TS+XE43DYOMZYirGkpX5b8zb5d7KEZS7K9t2l1Pz/jzxT4B8MsNhsTxtxHg8kjjZyhg6E6eJxeMxLhBzm6WCwFDE4p04qylWdFUYzlCEqinUhGX7o5or84P2N/+CkPw4/aovV8EeIPC+q/Bn4xw22qXl14A8UXyzWN5BYajBbLD4Y8Q6lYeGbrxHqa2d9YXep6bD4ctLnS5JLuIi6tILfUb36w/aG1bxDoXwr8Sax4d1u50O7s0sI2uLKOH7XLDqWpWelyxw3civJYkQ30kqXVmIb6KaOGS1urdkLN89xZxbg+FOEOIeMamGxOZ4LhzJsxzvFYTAujDF18PleGni8TSpLF1cNRjVjRpzbjVqwldcsIzm4wl7nB/F/DXHuUYXPuE84wuc5Vi5ckMTh3OMqVVKLnh8Vh6sYYnCYqkpL2uFxNKlXpt2nBHiX7afivw7qPw1vfh/Za3aTeL5td8KaquixSGYLaaLr+l6zdR6vJCJEsBJaQNNYwzgy3d6tkyxC3W4urX5J1PUrLxN4Mh0rR/i34x+DfiRIBbf8JB4V03S9cliidBFPC+i+I9B8RaFMWVm239vaWuq2xw9lqNs6rIvjnjPxp4Z+HvgfUfiD4x0zxL4iVvGfhrwtHZ6Hq+nabdPd+I9F8Za1LqN5earpurCfavhPyvLWOOaWa7eeSViCG3tSjsA+nXWlreR6frHh3wr4jtIdQkhnvLWHxP4Z0nxElpcXFvDbwXEloNT+zmeK3gSURBxEhJFf5E+N/iB448U8PcG/SPzPg/hnIfDbibMcfwrwJOdbLeIamKeWYnNHjcHnOV46eIjipOtl+NlWrYvJ8NhnKlSlhIwfs6j/V8l8RsPRweYeGuHr4TF18qxK4gxeGdLG0cZgqmbYfC0IVo42hKhRnSq0sLS5KUalWpFubbipcq3fh94hTwH4BvPDV0jeJfFGv+JPFXifxR4h+2a0tlqOreJdWuNQlvLYeINS1vVljSOSGBLAzadYWkUS22mWlhZRw28bfB3jzxj4A0LxD4b8IeItQ0LTPE/iK88U6stgYILx9VvbDSNLlktNSSBdSsIVs9FsY1js7uElzNJK8jTGuTrkvij468R/Db4SeIvFvhKTRrXX08W+CdHjvtY8K+FfFqRafqNp4tnvYILLxbouuafbtcS6faM9zFaR3OIURZgjOrfkHhRifFTx38acu4M4b41fBXEfilmWJy6rmGX18wyfK6KWCrYz6nUjlEnjaeWKlgIYelhKU506VKnRpcvsqaUeLibjrF8PcHZpPMK+LqcO5XQWZYvLcJToSlXlg3zU6lqkqPtq0HOU4+1rq8pSlzJuz+3fhV+1V4o8JvBpPjg3fjDQgdiX0k4bxJp+9lLMLudgusQqgkxBqMsd1udNmppDClsf0M8H+OPC3j3Sl1jwprFrq1kSEm8lmS5s5iMm2v7OVY7myuQMMIbmKNniZJo98Mkcjfgn8JPH/ib4m/B3S/FfjCXRbvX4/iV4/8PfbtG8JeEfCIk0fTfC/ws1GwtLq08H6FoNleG1vda1WaG4u7ea6T7bLH55hEccf67fso6DoUXww0fxBHo2lR6/c3Gu2lzrUen2qatPaprN0I7efUViF3LAixRKsMkzRoI0CqAigf6B+B2e+NPhn9IDir6LfHnFWT8eYPgbJ6eOqZ5XlmMsbhqMsDkWMpYbKsyr0vreOo06ed4eDoZvSlKP1ecMPisPSVOD+QybOsu4o4eyzibLqOJw+EzWh9YoUsVCnTrxp+0nT/AH1OnVrU4yvB606s1Zpt3ul9RZor85/2xP8AgpH8If2Vfsfh/S4dL+L/AMTru4v4rnwD4c8c+GdJl8LW2mW01xd6l451GZ9Uu/DNnEYZF2toV9dYgu5pIIorZi/xh8N/+C5XgnxP47urDxr8CvFXhL4WT3t5ZaT8QdI8Rw+JNRtbiO3ju7SHxZ4buvD/AIdsNFVbNLq48Q3ln4p1S10CVrZIm1jSGfX1/u6pmeBpVfYVcRGNZWvBKc1G6vecowcIJW96TlaLaUuW6v8AkvEH0gPCDhfiP/VTO+NsuwmdqvRw9fDxo4/E4fBVay5orH5hhsJWy7BKCt7d18VD6s5Q+s+x5kfvPRWPoHiHQ/FOkWHiDw1q+na9oeq20d5pmr6ReW+oabqFrKCY7iyvbSSW2uYXAO2WGV0ODzwaK71qk1qnqmtU/R9T9gpVadanTrUakKtKrCNSlVpyU6dSnOKlCpTnFuM4Ti1KMotqUWmm0z8kv+C0nhHx9r/7N3hzxD4Z+Ivhrwj4V8FfEHQ7/wAZ+F/EM8ulN44fxBNb+FPDq6friXMUcEnhm91q71a70+5+wwmzll8Ux6/o+o+DdOW//mbtRoFl4S0XVfByzWHi43l1FF4nvLGxit47weIPhxa6LocxvVtdA1G+Gj6vH4nuNG8PW3irVPCsyy3V3pqw/b9X0f8Auc+KvwY+FPxs0rTdC+LXgTw54+0XRNb0/wAS6ZpviXTotStLLWdJcT2l5FDLwc7TBeW5zbajZST6ffw3NjcT28n5I/tIeNP2db3wn8HdH+Bn7L/x606fwp+0j8DfGGv2fhb/AIJu/tc+DrfTfAHhr4l6d4t8c3KPJ+zbodvdWHlWst/eaLYvdXetXD7rfTb65JA+ezLKqmJr1cXCrGH7mCSUJ1ardPV+z5pctF6JKUE3f3vdaP4j8fvo353x9xfnXiDgMzw9HDU+HcDhIZZSoZrm+d4zF4JxT/s6jFww+V80Y0qVOOD9upv6xiHSjicTUlL+fPXdHXw5438B6/41+IF34X03SL/SZIfih8GfEHgz4l3/AIa8cf2pqep2mrr4Is/Ffw60/Rr/AFa/0NdfvLiLxKoskt7XWrTUdcS6tbOv7H/2gtas9K/ZvvJNX1PxX4qe70bwgh1vwl8NPH3xO1/X5o73Rrt9bj8EfA7wV448QzjVFt3upn8P+F59HspbmPdJZ2G2ZPKPB+rfsQ2/gv4p/Eez+CmsfD/wV8KNDufiH8Q9T+Kv7IPxx+EFtY6ZY+HvGH9reKNE0f4vfB/wldeMLuz8L/8ACVQeKbzwPpuvapZaTfwWXiPy7bWNGhuZ/FX7S/7FHiv4W/CfVNW8QXtt8M/iY3wE0X4IeIrT4UfFnRNI125/aTa60n4C6d8P7+LwHbWkjeLm0qO2h0q0VrTw/DJoKeMLDSbPWtCS98TibhapmXCXF+R08Hh86/1iybG5XPLcVmeIyKnjaOOwdXBYrDVc3wuCzKpgXWw9apCliqOW1alKbXNdWqQ/UPo+eB+aeDNTiZ47O8Bmq4hqZbVg8JTzL2uFqYBYmH+0PE4mngsX7SFeLp1aWW4PE0lGdKrXxNN01S/EX4uf8FNPDX7NvgjxBd65/wAEx/2x/jh4bm8VeH1utf8A2l/2dL/9n74MaVLptprlpDrugeLPF2gfFfVJtTvE1m4tdNtde8C+Dr+a0kuVla0d5LVvk4/8F2/hj481KfUD+w5rXhxZYdPtLSw0D9qDTLXStKsdO06202wsdM07/hmcW1lZWVlZW8FvaqrRQogSNY4lSMfrP+2D8O/g/wDCu11jxX/w0xY/Cuy0P4u+GPgzq/iT4meEfib4W8IeBvHXjDRPC+uaBbeLvi74Z8Kat4c8KaTf2HjTwrcQ+NvENvoHgGF9etLS98V2t9utq/Mn4wfsXfEfxL8TPAPg/wASfEz9kv4j/EH40+K/jOPAuhfFfwf+0nqnjH4pa7+zQ+oaJ8YdFj+J3gT4Bad8aY9G+H961w+paRo/xI8P6NrtzDBe6ZHrsJDSfD+G3DPhziOEuHvCXxZ+jFiaXBPDOLrYnJsCuMavGuV4HGYqriquJzDD1K+IwdWOIxFTH42pKrOvCqo4mUYUaUFGC/WOI6vEmDxOIxuRUqssVXjCnVxeFy3BVKtanT5fZU6tSa9s6cLK0JSnGOtkr2PpT4e/t9/si/FG5jhtfGXir4QXEtrbO1j8ZvDkp0438sdusthpXi/4c/8ACZWF5bQztMX1rxXo3w+tFgETvCjvKsX1n40+C/jP49/BDxBp/wADr3wB8XjN458JXMV98P8A4q/DPxDpLR6FZ+KItWRtWtfFn9nw3Ni+r6aJbO4uIbvF2jJAwWTZ+Z83/BPz9ifwd8I49Y+Nn7V13+z/APFbQ/hD8M/jr8T/AOxfAvxY+IvwV8H/AAy+M/jHUPB3wt8aW/8AwnXwo+FHj7w3oHiDVrSbRdR0zx1rba94S1yy1e28U3FhBpc80fu9z/wQ18C6d8UvDnwYuf26NIi+KfirwL4s+J3h/wAHJ8BrptWv/AXgbX/BvhjxN4m3Q/GCS0tLLT9d8f8AhTTokvLq3udUm1K5OkW9/Do+uS6b+ncJ/Q8+h5wP4m8MeMXhvxJxf4f8S8MZjUzbB8OY/D5lxBwy8TVwdfBzpSwc8NPHwo+zxM+WFDPeSE1BRtCPIfL5njPEvOsjzHh/PeGcNmuWZxgp4OeLy/McHlWYQo14q7f1l16MK0f72CUY7OMtD69+HHwG+IPwM+BENp8a38EfCdLL4m+M9du9R8d/E74c6JoltpWv+G/hfpGjXUutyeKZNKQ3+paFqtpFbm7+1CW2XzIUW5tWm/T39nR49c/Z7Nv8PvG3h3ULqeLxdZeHvH2gRt4t8GDVbuS8ksNc0a+ik07SPHOj6TeXcAubjw/q8+jXl9Y6losWsx3tlei1/Fr9lD9jX/glF4d+JPg3Q/EHxe8Q/tG/FrxB8QPi98MPCPhbx74O8a+FfBGt/Fr9m5YtW+MfhjSPBa+E7K31/wAQeB7SxvG1bwl4q8U+LdH1jSVvvseka0LSWeD9lvh9+2j+yV43/Z8+HX7Q3gf4reGj+z98RfGPhn4T/DTxlPoviXwrofiHxX4k+IsPwZ8OeF9C0jxDoGjavifx+3/CNCT+yIdK02Gz1HVL+6s9B0jUtStMs/8AB7wzw3jfxX46ZJnPEuecc8YYSGX5xiMRQw+TcL0cJTwWT4JU8pyaaxma+0nTyXCTlicbmUeWbrqFCUakXS+v4Py3Ncp4ZwXDuJwVHLsty7BSweEpPMZ4/NJxnKpJzxOPwtDA4ai06klB4WlOaaupxlFOX8efizwpb+G/ib4/8N/Frxnp3xd8XeGtR8d2fiHVvBd2PEdl4u1jw/Hr6Jqdrrs1qdWv/E15q0HirxF4g1PxDpfhyS1g0238QXWoa7qnjSaR3nQ/Fuu+FvFS3fiPwn4n05dU1/R/DuhxePfDnh3xrfx6V4w0CHxRZ6Zc2sXiEeJhr0Wo3MkT3Otalp97Bbarr+kapqEVpqmm6h/WZ4q+GX7E37L1xYsf2YpmvPGFz4l1GK++FH7H3xb/AGgLqAy6xp2s6pZaxqnwh+EvxLuPB+mPqs+n3GgaFrd3ommFLAxeFbD7LoE0enfJP7PPj39nmHw9rVx8Zv2cP2lF8bWvx9+N3jPwbqmpf8E9v2zr/XNN8JeJfjt4t+JPgZ7TX9B/Z8vmsNOubXW0vbzRZNVjQWuoapo2uWTWd9qthNcMgnzqEsRywkq8n7OEnyuTp2VSpVk/auUaknBSjFJwbtJ3Z/AFb6FvEizWngZcSYCnDOln+YSrYLB5xiMHlihiMuVLCZnm+J9tXzCtWo42o8IsTRoOvUy+pUi41alWtTX/AIIfz6G/7O3j2Dwx8SvG3inRbT4hJEfh54y0HwzpC/C3WrnQdP1PXLPw5f6R4g8Q6v4j0PXbm/i2a5q6+ErTUrzRrrUbD4f+FtSvfEDaoV+vnhL4f+BfANq1j4G8HeGPB1i9tYWbWnhfQdK0G2e10yOSHToHh0u1to3js4ZXitUYMsEbMkQRWbJXv4Oh9VwtDDXjL2NNQ5oxai7dUpSm16OT+Sdj+8vDbhLF8DcDcNcJYrGYfG18hy+OAnisFTxVPC1owrVJ03RpZhjMdiaMIUpQpqlLEzp01DkoRpYdU6MOvl5JHH47gDhc4O3BIwOmQD34zX5FeEPgt8LPiMlldeAPip+xR46s9Tj+JM9jqnhD9l/xR4m0u6/4VF4r0jwR8Sok1jRP2n7zTTe+EvFmu6VoeqWJulvTe3bG2t54re5lg/Xd/vH8P5CuS1bwR4W1zWdF8Q6lpEE2t+HoNVs9J1OGS5sry20/Xb7RdT1zSnmsp7drvR9a1Lw34ev9Y0e9+0aXql3omlT39pcSWNuY+k++UnF3XofmdougfAjVf2a/2hfCz/GH4PWngj4+fCbwn4F1Dxd8GfgN418FXug6R8e9X8ffAfwxPq+iah8QviFf614muvGl9rfhbTvD08Ogar4I8T6Vqtp4z0sCdobLx+D9m39jPwj+zH8Gf2YPDnxsj8I+K/2Y/jf+xd8R7LxJB4C8QnxF44+O3wI+Gvw/134C3vjL4UsI9U8TT/GH4afBjQtGfRfAF7oM3xG8WadqXh/wVexfEia70J/1jj+BXwiht9Rtrb4feF7KPVrf4bW2ovpumR6Xc3a/B2/t9T+FM899pxtr57/4eX1nYz+EtS+0jUNFfT9P+xXMX2G18pmqfAb4Qa5qVjret/D7w1revaZql7rmneI9asBq3iew1nUfDmheEb7VrPxNqD3GvW2pXXh3wv4a02a+h1FLp18OaBcGX7XommXFqD5n1bet+m/fZnzX4k0j4F654T+Ntt8Y9U0HxN4E8dLf+Nv2lfBXxA+DnjrStL1fw34p8MQ/Afw/HZ+EvEksmsaHos+l/A+ZJTdW3i2412/0yfxRpEmiaPrmgOn556N+wt+yLot9+yH4ItPj34k8T237D/hD9qzVfhr8P/if8O/HPjDxP4+8D/tn/E2/8DSSajItx4Z8beNm+FviK68NeAdD1X4ezx+IdE8Rp4c1LxNdaXd+JvDkTftdqPwc+G+sJfJq/hi21Yaro48P61/at5qmpf8ACQaNHPrd1a2Hib7bfT/8JNHp134l8Q3mkvr39oS6Rea1qN3pklpc3Lymxc/CT4dX97Zalq3hax17VNN1Xw3rmnav4llvvE2s6dq/g661m88Lajp+r+ILvU9RsLvQZ/EXiA6bLaXELW8euavbr/o2o3kM4JNrq7f136n4r/tJfsw/Af8AaK1/4o+O/iB+1143+HvxV8Sfs1fs1fDVfi9p/wACtb8A6l8Nn+D/AMavHPxk8IfGXQdW8TaNFoWjQePPG3/CceFPEWmLNa6Df+F9Pu/B0d/Fqttf6lefUvxe/Z18FfGP4nfAH9qe7+J3inwX8dP2cPjmmveDvFNj8A/iLYeKNY8FeNPhovgrxV+z/a/DPxPJceL9U+FvjrQrvUvFXinVdGsr+bQNWsvFviLRta8KjQvGkkP33rHwX+E/iCG4tdf+HXg7XLS80i38P3VprGg2GqW1zoVtaeM9Pj0e4t76KeGbTH0r4iePtGurF0NtfaJ4z8T6NfR3Ol63qNpcbCfDzwiunXmljS3aK/1S21u9vpdT1ibXrjWrK2tLSx1d/EsuoP4h/tSws7GxsbDUBqf2ux06zttOtJobKGKBAbe3+St07effyPxe+Hf7F/wf+Anxl0L9ozwv+0D8UrDxR8M/jX+2P+0X8RtJtv2dPiVP4e8Y237W/g7/AIWV4q+FnxL0Lw/py+IbjVPhrZwaf4w+EHhm91FvHWm6jqllosvhzXNX8Y6XZ3uHoP7An7NXhH/gnn8Ff+Cd158ZNV+OfwY+KekfEn4O/AHxT4c8M6XfatrfxH+KWneOf20/DHxk0PxBbeNbf4aX2qfDvwf4Q8S+NPhZ4tjFpo5treOwh1bVrjxDJpeq/tSnwf8Ahql3d3y+ENJF1qMzXuqOVuWj1bV5PCsfgSXxHq1u1ybfVPFs3geCDwbN4v1CK58US+FIIfDsmrvo0SWSs1D4OfDTUv7HM3g/R7WTw9461r4naDc6PHcaBfaJ8QvEuieJ/DniLxno2o6Jc2F/pfiLX9C8a+MNK1zVLG5gutWsfFPiG31B7hNXvxOD5292391na1r/AInwL401L4f/ABG+HvgjT/FHxn+HPxC8Q/AzSfEXgv4vfEb4rfsveM/HV1H4p8H6B4DuvHniPxfZ/D/xn4C8IfCi6sItV0vWPiHLKw8H2up3WoJpbeHrDwlq+naf5/qHws+Efh/7Xd+Jvib+x94NsNP+IPh/4XJrXjf9kL4i+BtA1X4k+JvF+qeBNB8EeGPEvi79o7RtD8WeJ9Q8WaPe6XFpnhbUNZvIWNhf3EcWm6ppV5efpZJ8B/g9JbalZn4d+GI7TW4r+11+1t7D7Lb+ItP1fRPDvhvW9H8SQ28kcXiLQ9e0Pwj4W0vxBoWtpf6Pr1p4f0qLWLG9+xwlez0nwZ4a0TUtV1jT9LjXVNah0y11HULme71C7msdEutTvtE0yOfULi6ez0jRb3WtZvNI0exNtpel3OrajPY2cEt5cPICb0SV/wClr+v9bdQPp/P/AOtRSMSAT/P60UEn/9k='
											 width='99.96'
											 height='58.8' 
										/>
									</td>
									<td style='width:33%'>
										<div style='text-align: center;'>FUNERARIA UN ENCUENTRO CON DIOS</div>
										<div style='text-align: center;'>'PRESENTE EN LOS MOMENTOS DIFÍCILES 24/7'</div>
										<div style='text-align: center;'>SEMÁFOROS DE VILLA FLOR SUR 1 1/2 C. ARRIBA MI</div>
										<div style='text-align: center;'>RUC 0011910051026M</div>
									</td>
									<td style='width:33%'>&nbsp;&nbsp;
									</td>
								</tr>
								<tr>
									<td>&nbsp;&nbsp;</td>
								</tr>
								
								<tr>
									<td colspan='3'>
										<table style='width:100%'>
											<tbody>
												<tr>
													<td style='width: 33%;'>
														<table style='width: 100%;'>
															<tbody>
																<tr>
																	<td style='width: 20%;'>DÍA</td>
																	<td style='width: 20%;'>MES</td>
																	<td style='width: 20%;'>AÑO</td>
																	<td></td>
																</tr>
																<tr>
																	<td> ".helper_DateToSpanish($objTransactionMastser->transactionOn,"d") ."</td>
																	<td> ".helper_DateToSpanish($objTransactionMastser->transactionOn,"M") ."</td>
																	<td> ".helper_DateToSpanish($objTransactionMastser->transactionOn,"Y") ."</td>
																	<td></td>
																</tr>
															</tbody>
														</table>
													</td>
													<td style='width: 33%;text-align: center;vertical-align:top'>
														RECIBO OFICIAL DE CAJA                
													</td>
													<td style='width: 33%;'>
														<table style='width: 100%;'>
															<tbody>
																<tr>
																	<td>Nº ".$objTransactionMastser->transactionNumber."</td>
																</tr>
																<tr>
																	<td>
																		<table style='width: 100%;'>
																			<tbody>
																				<tr>
																					<td style='text-align: right;'>POR</td>
																					<td style='text-align: right;'>". $objCurrency->simbol ." ".  number_format(round($objTransactionMastser->amount,2),2,",",".") ."</td>
																				</tr>
																			</tbody>
																		</table>
																	</td>
																</tr>
															</tbody>
														</table>
													</td>
												</tr>
											</tbody>
										</table>
									</td>
								</tr>
								<tr>
									<td>&nbsp;&nbsp;</td>
								</tr>
								<!--objEntidadNatural-->
								<tr>
									<td colspan='3'>Recibimos de: _______________________________________________________________________________________</br></br>
									</td>
								</tr>
								<tr>
									<td colspan='3'>
										La cantidad de: _____________________________________________________________________________________</br></br>
										_____________________________________________________________________________________________________</br></br>
									</td>
								</tr>
								<tr>
									<td colspan='3'>
										En concepto de:______________________________________________________________________________________<br></br>
										_____________________________________________________________________________________________________
									</td>
								</tr>
								<tr>
									<td>&nbsp;&nbsp;</td>
								</tr>
								<tr>
									<td colspan='3'>
										<table style='width: 100%;'>
											<tbody>
												<tr>
													<td style='width:15%'>Forma de Pago:</td>
													<td style='width:15%'>[ ] Efectivo</td>
													<td style='width:30%'>[ ] Ck. Nº _________________</td>
													<td style='text-align:right'>
														Banco: _________________
													</td>
												</tr>
											</tbody>
										</table>
									</td>
								</tr>
								<tr>
									<td colspan='3'>adftasf</td>
								</tr>
								<tr>
									<td>&nbsp;&nbsp;</td>
								</tr>
								<tr>
									<td colspan='3'>
										<table style='width: 100%;'>
											<tbody>
												<tr>
													<td style='width: 33%;text-align: center;'>
																_______________________________________</br>
																Recibí Conforme
													</td>
													<td style='width: 33%;'>
													</td>
													<td style='width: 33%;text-align: center;'>
																_______________________________________</br>
																Entregué Conforme
													</td>
												</tr>
											</tbody>
										</table>						
									</td>
								</tr>
							</tbody>
						</table>
					
					
					
                    </body>
                                
                    </html>
            ";
    
    
	
    
    
    return $html;
}


function helper_reporte80mmTransactionMasterGlamCuts(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='220'  >
                          </td>
                        </tr>
                        
						<!--
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>
						-->
						";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                RUC : ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='2'>
                            SUBTOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",($objTransactionMastser->subAmount+$objTransactionMastser->tax1))."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='2'>
                            DESCUENTO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->discount)."
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            [[RECIBIDO]]
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            [[CAMBIO]]
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
	//Calculo del monto recibido
	$amountNac				= $objTransactionMasterInfo->receiptAmount + $objTransactionMasterInfo->receiptAmountBank + $objTransactionMasterInfo->receiptAmountCard + $objTransactionMasterInfo->receiptAmountPoint  ;
	$amountExt				= $objTransactionMasterInfo->receiptAmountDol + $objTransactionMasterInfo->receiptAmountBankDol + $objTransactionMasterInfo->receiptAmountCardDol + $objTransactionMasterInfo->receiptAmountPoint  ;
	$amountInvoiceTotal 	= $objTransactionMastser->amount;
	//CORRECCION (tasa unica): antes amountNac + amountExt * exchangeRate; ahora cada grupo se convierte a la moneda del documento
	$amountReceipt			= helper_reporteConvertirMonedaDocumento($amountNac,$objTransactionMastser,"default","doc") + helper_reporteConvertirMonedaDocumento($amountExt,$objTransactionMastser,"external","doc");
	$amountChange			= $amountReceipt - $amountInvoiceTotal;
	$html = str_replace("[[RECIBIDO]]", $objCurrency->simbol." ".sprintf("%.2f",$amountReceipt), $html);
	$html = str_replace("[[CAMBIO]]", $objCurrency->simbol." ".sprintf("%.2f",$amountChange), $html);
	
						
	
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 &&  strpos($key, "-comand-new-row") !== false  )
					{
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='". $colunCantidad ."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ". str_replace("-comand-new-row", "", $key );
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						break;
											
					}	
					else
					{	
						
						if($rowin > 0 && $colun == 0)
						$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
						$cuerpo 	= $cuerpo."</tr >";
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterAbonoKhadash(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
	$objUser,
	$objCustomerCreditDocument, /*documento de credito*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ 	
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

      
		$html	= $html."<tr>                              
						  <td colspan='3' style='text-align:center'>
							RUC: 3210302740000A
						  </td>
						</tr>";
          
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='1'>
                            Usuario:
                          </td>
						  <td colspan='2'>
                            ".$objUser->nickname."
                          </td>
                        </tr>
						
						
						";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        
						
						<tr>
                          <td colspan='2'>
                            DESEMBOLSO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objCustomerCreditDocument->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            FECHA INICIAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCustomerCreditDocument->dateOn."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            FECHA FINAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCustomerCreditDocument->dateFinish."
                          </td>
                        </tr>
						

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            _____________________
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            Cobrador
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;...
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;....
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;....
                          </td>
                        </tr>

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterMarysCosmetic(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,     
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:5px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>

                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "<tr style='width:100%' ><td colspan='3' style='width:100%' ><table style='width:100%' >";
    $colun  = 0;
	$rowin  = 0;
	
    foreach($arrayDetalle as $row)
	{           
		$rowin++;

		if($rowin == 1)
		{
			$cuerpo = $cuerpo."					  
					   <tr style='width:100%'>							
							<td style='width:33%;text-align:left'>Cantidad**</td>
							<td style='width:33%;text-align:right'>Precio**</td>
							<td style='width:33%;text-align:right'>Total</td>
					   </tr>
					   ";
		}
		
		
		$cuerpo = $cuerpo."
				   <tr style='width:100%'>
						<td colspan='3'>". $row->itemName . " ". strtolower($row->skuFormatoDescription) ."<td>
				   </tr>
				   <tr style='width:100%'>						
						<td style='width:33%;text-align:right'>". sprintf("%01.2f",round($row->quantity,2)) ."**</td>
						<td style='width:33%;text-align:right'>". sprintf("%01.2f",round($row->unitaryAmount,2)) ."**</td>
						<td style='width:33%;text-align:right'>". sprintf("%01.2f",round($row->amount,2)) ."</td>
				   </tr>
				   ";
            
    }
	$cuerpo = $cuerpo."</table></td></tr>";
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
	//$html = $html."<div style='page-break-before:always;' ></div>" .$html;
	$html = $html.$html;
    return $html;
}


function helper_reporte80mmTransactionMasterAxceso(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='220'  >
                          </td>
                        </tr>
                       
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            Multímetro las américa, contiguo al GRAN MALL primer piso 
							</br>
							<img style='width: 0.2cm;height: 0.2cm;' src='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAD0AAAA9CAYAAAAeYmHpAAAABHNCSVQICAgIfAhkiAAAAAFzUkdCAK7OHOkAAAAEZ0FNQQAAsY8L/GEFAAAACXBIWXMAAB4HAAAeBwGZeNkyAAAAGXRFWHRTb2Z0d2FyZQB3d3cuaW5rc2NhcGUub3Jnm+48GgAAEXFJREFUaEPNWwmUFNW5/rt7enr2fWEZmEGQHUFWFRCMS0iOj7jlPc0T9IhGYwgnJ8uJhkTQZ0xMgrsmRmNejOaYiHnRmARRjhoNuyyyZBCGRZiN2ffu6WXe9/1V1VO9DQPMYL46f9etW3f77v3vf/9bVe2QQUJPT48bMgbBCZDxpoyGlECKHA5HCu4HEG6AVEGOQMpNOQD5l9PpbMN5wDGgpEEiDXI5gldDLoWMBjk3750uUE4l8m7E+e+4XI8OqDTu/JsgFAqVQn4A2YNGDjhQbg3kOcglZpWfHdCIYZAHIdVm+2KAeyr9gZU2UXrEByCvQmabTTi3QMXLIBVmexS4PmXDexAdCAV6/EF/TyAY6DNdovIQ7oL8DMECszmnhdOe06iMxmgN5tuXjBidf2YIBTp6iwz0BOWEr1KOdh2XKl+11PhOSkuwVbwhn4Rwz4Ej2emRTFeGFCUXSEnKUBnhKZGy1JGSgngL9vIJqw7E78Xpm5jvGzSinzgt0iC8CKdnUOkoXiciW95xULa17pDd7ftAtkbagx3SIyFU5sSBX4fTTGmUEdKjRxwoLsWVIsXJhTIhfZzMzpou0zInS5IjKZzWgo04V4D7QPzHGtEP9Js0CH8dp0dQWXJE5SzCLGVT8zZZ17BB9nUckM5gl3hguJOdySZJTdknerRresQf8osP2uBG/vNSS+WK/AWyMG+epDlTjXTxyf8KpxUg79OIPtAv0iB8Lwp/iOF4Fe5p3y+v1Pyf7G7bp9dpGC2nuDR8NmAneENe7YRRaaXy5aIvgfxc41584q/hdAuId2hEApySNAh/D4X+hOHoirowmi/XrJU3T64Xf49f0l3pRgNs6c4aWp5IV6gLNiIgl+TMlmXDb5ahnmKNZ8cYycLE/4Twf0O8GhEHfZIG4WXI/DzD0YSPeU/I40d/KXvbyyUzKUPnndWAwQLLbw20SbGnSJaPWCazs6cnIv5rjPbtehEHCUmD8Hyc1qEgellGJMCCd7XtlZ8eeUoa/Q2SlZQVrvRcgJaBGsYav1qyVBYXwbbGJ74SxHVKRiMuaRAuwumfKGBMNOGtLTvkx4cfg6HpxtxNY+nm3XMItMOP+rsw328vWSL/OcRYPa22sp0IBxH8Aoi/rZE2JCL9IjIuYdhe0J62/XLfoZ9INwxLqjMl3LufBTjicG+wSnTKN0rviDvi4FGB8xwQ56YmjN4F0wQSLo5HuNJbgxF+HKrlxVLkgXOBxQX37cK4ICTevYEW1uHCkYLO/8Wnv5EtzR/FDCHI0pFaZVz1IoI0CKfj9COGWTBBwt1QpTVHn4FHVYcRTtW1NIR7FKbidVugQzrQ61xiOjDnuE7znnF/sKTHMKCo5FEY1Wp4fGwvYbUfuBO8ZplhRUTf4ObXkekphu2kX6z8gzx//GXJc+fwjsYbcEgQVdOwcP2clzdHUl2p4oM2vFX/vmxF76dz3kfkGQw4pDnQIvNzL5YHzv+ettnefoTfwKiH3eYwadzIgHyERGPtGSo6jsiK/SvR7B5xOw130ALTtQTa5cah18jXSm81Yw00+Vvkrr3fwf1W8cArG2xgOwJta5OVo78lVxYuiCZNxZgP4hsZF1Zv3LiGhM1L9IbRH7+rehW+czvUyKUFW8JC20B4bu4suav0Fk1rR647Wy7LnyudgU5Na887GMLWUtVfrlqr04xkCdaNMHneqRGAfU4v5Q9UXBOylD2t++XDxi3qabFgxltC1zAD8XeOXBruoGhcWbBQ0pPS1cra8w6GsH00aoc6j8j6uve0fuueGV4MbiMYVtK4mIhIPt5RWCRer31LvEGfXiN7xEFjNSdnppSmajlxMTqtTHdJHRztc3QkY5Py15NvS3ewO7ybI3GoNg0SH2OFR3oRIj1WrzicDqn21mIZ2KE7G0ZHCooP9cj07As0fV+4qnCh5jE0JbqcgRePI0UOdhyWHa0fq7YSFi+cv8izRXohf6ybxKam7VLf3SAuzGXaAbtwLXa73DLEU2imTow5OTOwPRwJjfHGlDMYQnDq/aNhs4btUw9zew445jjxQ98anrsBK9HW5p3oEScUBp0RLegcbh05h06FNCxhV8CadmF/HLesARequAfb3P3SFegKGzQC4UK/3z+JpOm1DDWicQOq3eJv1aWKm3gSjBEc7E06IP1Bk79Zn4rELWsQhEtrNTzIQ51HOYoKxhNJSUnjnMFgsAzz2W7F5UjXp1LX3aiqbS0JdmGXUl0rvdVmjsSgv/56zTrDk4tT1mCI9DjUeFZ0HjNb0UsamOB0uVx842AsVWQDVHbVYH2FarCbtJBoQSIU/FHzbk2fCPTX7y9fI96ATzswflmDIyT/aedxoyGIsgDyYznCw82L8M1a70lkglFAXKKDTyu3Ne/SJ5zxQNf0vvKH5Sgq5rxWQ3MODw5YNXgQ1HDbSJeRNNcvhWXEGjEHmaQvScK8qfXWyxvV63EVD9zsezHCTt0Y0K7GK2ewhFxomzh4hkNmAOSH0ZBlmNdhdAaMx0vsnb4k1ZUir1W9qWt6NHhvxXm3I52xhDAQr4zBEtLm8/VgiM8SDHAKA7lO0y+NQBAHM7KX+hJ6P7XYbj59+DdmzkhclDtDbh5xgzR1t5jlnbrMgRJOp6A+POkF2wC+LhKOeU5MMkZGHaCEQhJZSZnyZs3b8pcEan5n2VKZnz8Hjk6TZrLnH0xh21ySFLFOm4tUJ39j3gFzg6Fq0o+DSHYly6MVv4LROqHXdnBbef/478rEzPPVVhD2/PEOdjjtAR/59id9vINlcG+vqwauCbMDakm6jiGCiYkiT772lBLvh6TAA6rHuv4AlyfMo2gUegrkkckPgPg4qfc1mPk4IrFlUSW5KxuZOhwOjUMau5tNmxA/fSJhOfnJOUqUXCzg+jhJm4tZL4rhU6tjYnbDqYTpqOabGz+SNZ/8AjGxGJ46RJ6a+pBcWbQAxBvFh90bEVEWfhox/28quVZemvmUPDPtYbl+2NW6T27A9OADSSIiTwIJwmiNSBmGEFWdU5WxigrX6tWr8xDQxx68we0Yz3+v3YAeDuK6d06cCh5z7eYaPj1nihnbC67Xi4o/p5Z9N/bqTRhFEuKyRpDYwoK5ct/4b4kHU6Y4pVAWFl4il+ZfpEvk0Q54ir4mfaDBPGEaUeBQUVv+q2SxjE4vs6y2Nadfca1atSoAknchws2bfKuYgY3/O3UfqGV2o1H9BbuHJD5o2CJ5UK3JWfzMJBbskPkFF6nvTuelGaPbGmiH+o+VRy+4XzLdkatoXnKuGsPL0CF8IVjRcVSfu3NDFA8knJWUIV8tWyLZ0ECONAmbc/pJzvL2BQsW3ICIIYYrKuJOcsvB9sNwMz/WV6fsuf4e1BQ6Bu/VbZQcd5ZMyeZ3NrHIB5Erii6VuQWzsEFwS5Y7Ux6cdI+UpIb3PjHISc6Wufmz5MKcyfLWyfd1rpOIvX6OMx8XTcmagOXyeuq2xsPd5oh3I/1qpY6Lp3FxdyBgWEvsROQfdZvl7t33SJoz7bRUnNWSNOefFyP5jTHL5GvnxT5DOxtwM3Hd5mVy0lcf96Ejjd89Y5fLbaNuEjsn8NyFEZ9h6YcusqbO61ORWblTMR9GqQ/NOd5fwY+qE6cF5+4jnzwr9+59SJrhEg4UuJFp9reoekfXz87OdefI54rmGSNgAwZ2AySkLBF4D73wqUWaap6alCpXF1+huy0UF1N4X4IfJe4C8Wyo+B+P/0Vu3fZNWPcdWv7Zorz1oDT5WmNJ42j1t8sC2Iuy9BESChoemana7ILXeW2RboGsNcOamTuEa4YtkhFpw9VRYI7TEYINoarTqJW3HZI7tn9HVu3/uRyL48T0F2zbnyr/1vvQzyZcbVJdHvnKiOt4S5dSgpyA7ThvYsDIaeB/0Rs+a7TpqBem5MMYXCdt/g4UwAMjeIaSkZSma//vjq2VGzffLf/zr8dkd7Px5UJ/QcO1at/P5cOG7ZKO8uzl86CP/4Xiy2Va7iSMcsQyReIvQHSCR1gokP49btxkTX42sqvHK0u3rZC9LeW6zp4V0OOs0BfsVmPEpWlqzkS5qniBXJI/U0ZnlBnp4mBb42554uBz8k8Qzoal130SNEmBcvmoms/hX734WSlNK5FAMMKAHWltbZ2em5urfnAEaajjNMi7COYEzfnATOuq35Xlu1bqaPELoYEAK+YnV1yrA9CqAk+ejMscLTPzLlCHIhfLE40S9+wf1m/V1YRGlUtbNLijaoRhe3jy9+Wm0mslGMAuEQdHmQJOy3F+2kweSZpAr/Drg8/bTf1Lx16TH+77mS74uKfxAwoMGDcXHC06FtQwWn9OKH8ooPM3HYZV31AycRTq4M/fCO9rzdTVaoRpRAlzlHeizXNBOvwUM2LYkCAfvTLJvMRNqpDI++hlGiWC5wEXHCTKV0B0aKhR9Lz44p+qnIl4toVk7PnYtga4pbNzp8mqSd/Wa4swLTbShED4u3bCRLSuXoQEJVog4MR2m724r/WA+tNaz6AKyaBi7K6M2c83jtFpDGEaEh6PKfHkhT9StQ9AKwhqIwXlPQ4+MV8TRpPW91nWfGa9u5v3S1VnrTr5xph8lodpp8GagzExa6w8P3ONlKQNDXtehLkubwHxH5pREQiTRkF8XqakWaiFLY07zS2dsS+1hGkodpWz3x9oMerAshU0jNtlRXPlt7Mfk9L0EvH7/eE2mPOY34ovwSjH/YguTNrn852PxFOZkeAcotnf2rDTMCCMN4Ufs9KScnfU6GuGF9Sm77eM+zwPnOj7KZTL+lu629Tarxh7m7wwa40M8RQpYQtut76RaYam3gjCB83oGIRNMdTjNqjFr6kmrIAv6A60Vci1G5epU8De5vealtfDhwKTcsbJxXkzZCPWzjerNsAYOdXocD4R7L4zsfUR+XBBonw1PD13itw7YbksLLoYc5CvlnpVmoSBFrT/Kwj/TSMTIFw2eudF9M4Sq+dYyHOHfi9377hXn6QUpxZgHR0jc/IuVI9nSuZ4yUvJMUpAw96oXC/PVrwkO5r2wMbAA4OjwI3/mZAmdA2H309i52eNkltKb5Cby66XNCxdQX9AZzfBDqZKY6BqqNKQd/RGH9A2IUMGVJvbrtEkrbbT5ZAnPnkB86dOe3Zq9kQZklqkL/gUsHV0VbmWcrlxJjnFDy1ZV/uurD3xV9lav1MasMVjaj44TMaeGalMLbB3BVQXv7QN1CgfJIi1mhsV7sWvLVkk/zHsSsn1ZGud+rzMBA0W2sz270O5N0N2mbf6hEV6Hki/j0xOywqyKWwgHygoUCHnss7dBODcdyShSLD4pO2wbKzfLltgEw60Vkgt9r78RoVGUY0f0it91oF8/AqJvv4YuKKz8y+EWzoDpMcrsWiyhKnObPsrXV1d305PT+c/fvoFJQ2iK1H4g3ajQOjWzTyiYfUyYdkBC/SgXE401jSTHd2d+l6pCvtgPvij300tYfkp7hTsf7NkaEqxlMBOZCXDzWSrUBw3DdEP7G1kaaEfgPA779OCksZ8fgsEroombYedJAHNYMWHUGky4kcyLpo8QWIu5qNa92aPBbNBiUjS8qrssMiiXh/q/C3kYchhjTxNOFpaWvLT0tIOwhjkdnd3m9EGSVUtG9A5J0FwGyrehPOmurq6rYWFhdwB3AGytyJO/+ZAsAPYMWcKEIru6BbIn1HPM4jbakSdGRxo2OWo4B16YayAlVlAXDOudyK4GWd+eLYNaWLf1gHYuhVkZGQsRqO+DJmPBvOTyzBYPrXAEgusz5I49QdwzQ3DG5C1EP4776zhQMEPorKVvMDodCK8B0ElCWGPHsM5UmdPAa/XOx6awy/05oHgNESVoXMzEdfLKArUCkgX6jqBfB8jagvkA1zzK8bE8+4MQNJ/RiXlaBwfpXDZ6v1mYQCAcl0Qfj/Ol/+FIJYNLeD/LDlJg7j2ok6+T6uHVIFgNaR3ng04RP4fURa1+7RBRgYAAAAASUVORK5CYII=' />
							7652-2699
                          </td>
                        </tr>
						<!--
						<tr>
                          <td colspan='3' style='text-align:center'>
                            RUC: 3610802840006J
                          </td>
                        </tr>
						-->
						<tr>
                          <td colspan='3' style='text-align:center'>
                           <!-- +(505) 8909-5941 -->
                          </td>
                        </tr>
						
						
						";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                <!--".  $rucCompany ."-->
                              </td>
                            </tr>";
          }
    
          $html = $html."  
						<tr>
                          <td colspan='3' style='text-align:center'>
                            Comprobante de pago
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper(str_replace("FAC","",$objTransactionMastser->transactionNumber))."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>
						
						<tr>
							<td colspan='1'>Garantia:</td>
							<td colspan='2'>".$objTransactionMastser->note."</td>                          
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
                                
                        
                                
                     
                                
                         [[DETALLE]]
                         
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:left'>
                            No. Arti. [[QUANTITY_ARTICLE]]
                          </td>
                        </tr>						 
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

						<!--
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            1) Este producto se entrega PROBADO Y Sin Grantia
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						-->
						
						<!--
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            2) Este producto posee GARANTIA
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						-->
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ***Gracias por su compra***
                          </td>
                        </tr>
                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
	$html = str_replace("[[QUANTITY_ARTICLE]]", ($rowin-1), $html);
	
    return $html;
}



function helper_reporte80mmTransactionMasterShareCarlosLuis(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ____________________________
                          </td>
                        </tr>
						
						 <tr>
                          <td colspan='3' style='text-align:center'>
                            Firma
                          </td>
                        </tr>
						
						
						 <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}


function helper_reporte80mmTransactionMasterPabloRosales(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.8in 60in;                  
                          margin-top:0px;
                          margin-left:5px;
                          margin-right:-15px;
                        }
                        table{
                          font-size: x-small;
						  font-weight: bold;
						  font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:95%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
							". strtolower( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>
						
						
						<!--
						<tr>
						  <td colspan='3'>							
                            ". strtolower( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>
						-->
						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount + $objTransactionMasterInfo->changeAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->changeAmount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}



function helper_reporte80mmTransactionMasterInvoiceCarlosLuis(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>
						";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMasterInfo->receiptAmount)."
                          </td>
                        </tr>
						";
						
			if($causalName != "" && $causalName != "CREDITO")
			{			
				$html	= $html."
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->receiptAmount - $objTransactionMastser->amount)  )."
                          </td>
                        </tr>";
			}
						

			$html = $html."
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";


			if($causalName != "" && $causalName == "CREDITO"){
				$html	= $html."
							<tr>
							  <td colspan='3' style='text-align:center'>
								&nbsp;
							  </td>
							</tr>
							<tr>
							  <td colspan='3' style='text-align:center'>
								&nbsp;
							  </td>
							</tr>
							<tr>
								<td colspan='3'  style='text-align:center' >
									____________________________
								</td>
							</tr>";
							
				$html	= $html."<tr>
								<td colspan='3'  style='text-align:center' >
									Firma
								</td>
							</tr>";
			}
			
			  
            $html = $html."
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterInvoiceDouglas(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                       
						";
    
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

					
						
					
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                        
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMasterInfo->receiptAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f", ($objTransactionMasterInfo->receiptAmount - $objTransactionMastser->amount)  )."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                      
                      


                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterFcBlandon(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
	$objEmployee, /*empleado*/
	$objEmployeeNatural, /*datos del empleado*/
	$objDocumentAmortization,
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='1'>
                            Vencimiento:
                          </td>
						  <td colspan='2'>
                            ".$objDocumentAmortization->fechaVencimiento."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='1'>
                            Cuot Pend:
                          </td>
						  <td colspan='2'>
                            ".$objDocumentAmortization->numeroCuotasPendiente."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='1'>
                            Monto mora:
                          </td>
						  <td colspan='2'>
                            ".round($objDocumentAmortization->montoEnMora,2)."
                          </td>
                        </tr>
						
						";
						
					
			
		
						
          $html	= $html."
						<tr>
						  <td colspan='1'>
							Cliente:
                          <td colspan='2'>
                          </td>
                        </tr>
						
						<tr>
						  <td colspan='3'>							
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName." ".$objEntidadNatural->lastName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						<!--
                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						-->
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                      
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

						<tr>
                          <td colspan='3' style='text-align:center'>
                           somos su mejor opcion
                          </td>
                        </tr>
						
						
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ". ($objEmployeeNatural ?   $objEmployeeNatural->firstName : "N/D" ) ."
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            telefono: 2230-3056
                          </td>
                        </tr>
						
						
                        <tr>
                          <td colspan='3' style='text-align:center' >
                            whatsapp: 7748-6403
                          </td>
                        </tr>
                         
						<tr>
                          <td colspan='3' style='text-align:center' >
                            admin: 8918-7584 
                          </td>
                        </tr>
                               						 
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterInputUnpost(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle,
    $arrayDetalle,
    $objParameterTelefono,
	$statusDisplay
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 3in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                               
						<tr>
						  <td colspan='1' style='text-align:left'>ESTADO:</td>
                          <td colspan='2' style='text-align:left'>".$statusDisplay."</td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                       

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
    $rowin  = 0;
    foreach($arrayDetalle as $row){
        
        $colun  		= 0;
        $colunCantidad 	= count($row);
        $nuevaFila		= 0;
        foreach ($row as $col => $key){
            
            //encabezado
            if($rowin == 0){
                
                //Mostrar los productos en una sola fila
                if($colun == 0){
                    $cuerpo 		= $cuerpo."<tr >";
                }
                
                $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
                $cuerpo = $cuerpo." ".$key;
                $cuerpo = $cuerpo."</td>";
                
                if($colun == $colunCantidad ){
                    $cuerpo 	   = $cuerpo."</tr >";
                }
                
            }
            //datos
            else{
                
                if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
                    $cuerpo 		= $cuerpo."<tr >";
                    
                    $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                    $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                    $cuerpo = $cuerpo."</td>";
                    
                    $cuerpo 		= $cuerpo."</tr >";
                    $nuevaFila		= 1;
                }
                else{
                    
                    
                    if($nuevaFila == 1)
                        $cuerpo 	= $cuerpo."<tr >";
                        
                        if($rowin > 0 && $colun == 0)
                            $cuerpo 	= $cuerpo."<tr >";
                            
                            $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                            $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                            $cuerpo = $cuerpo."</td>";
                            
                            if($colun == $colunCantidad)
                                $cuerpo 	= $cuerpo."</tr >";
                                
                                $nuevaFila = 0;
                                
                }
                
                
            }
            
            
            
            $colun++;
        }
        
        $rowin++;
        
    }
    
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}
function helper_reporteA4mmTransactionMasterInputUnpost(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle,
    $arrayDetalle,
    $objParameterTelefono,
	$statusDisplay
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: A4;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                               
						<tr>
						  <td colspan='1' style='text-align:left'>ESTADO:</td>
                          <td colspan='2' style='text-align:left'>".$statusDisplay."</td>
                        </tr>
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                       

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
    $rowin  = 0;
    foreach($arrayDetalle as $row){
        
        $colun  		= 0;
        $colunCantidad 	= count($row);
        $nuevaFila		= 0;
        foreach ($row as $col => $key){
            
            //encabezado
            if($rowin == 0){
                
                //Mostrar los productos en una sola fila
                if($colun == 0){
                    $cuerpo 		= $cuerpo."<tr >";
                }
                
                $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
                $cuerpo = $cuerpo." ".$key;
                $cuerpo = $cuerpo."</td>";
                
                if($colun == $colunCantidad ){
                    $cuerpo 	   = $cuerpo."</tr >";
                }
                
            }
            //datos
            else{
                
                if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
                    $cuerpo 		= $cuerpo."<tr >";
                    
                    $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                    $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                    $cuerpo = $cuerpo."</td>";
                    
                    $cuerpo 		= $cuerpo."</tr >";
                    $nuevaFila		= 1;
                }
                else{
                    
                    
                    if($nuevaFila == 1)
                        $cuerpo 	= $cuerpo."<tr >";
                        
                        if($rowin > 0 && $colun == 0)
                            $cuerpo 	= $cuerpo."<tr >";
                            
                            $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                            $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                            $cuerpo = $cuerpo."</td>";
                            
                            if($colun == $colunCantidad)
                                $cuerpo 	= $cuerpo."</tr >";
                                
                                $nuevaFila = 0;
                                
                }
                
                
            }
            
            
            
            $colun++;
        }
        
        $rowin++;
        
    }
    
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte58mmTransactionMaster(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle,
    $arrayDetalle,
    $objParameterTelefono
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.2in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:0px;
                        }
                        table{			
						  
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Arial, Consolas, monaco, monospace;						  
						  
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
						  <!--
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
						  -->
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3'>
                            CLIENTE: ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3'>
                            ".$objEntidadNatural->firstName."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3'>
                            Moneda: ".$objCurrency->simbol."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                         [[DETALLE]]
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMasterInfo->receiptAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",0)."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
    $rowin  = 0;
    foreach($arrayDetalle as $row){
        
        $colun  		= 0;
        $colunCantidad 	= count($row);
        $nuevaFila		= 0;
        foreach ($row as $col => $key){
            
            //encabezado
            if($rowin == 0){
                
                //Mostrar los productos en una sola fila
                if($colun == 0){
                    $cuerpo 		= $cuerpo."<tr >";
                }
                
                $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
                $cuerpo = $cuerpo." ".$key;
                $cuerpo = $cuerpo."</td>";
                
                if($colun == $colunCantidad ){
                    $cuerpo 	   = $cuerpo."</tr >";
                }
                
            }
            //datos
            else{
                
                if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
                    $cuerpo 		= $cuerpo."<tr >";
                    
                    $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                    $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                    $cuerpo = $cuerpo."</td>";
                    
                    $cuerpo 		= $cuerpo."</tr >";
                    $nuevaFila		= 1;
                }
                else{
                    
                    
                    if($nuevaFila == 1)
                        $cuerpo 	= $cuerpo."<tr >";
                        
                        if($rowin > 0 && $colun == 0)
                            $cuerpo 	= $cuerpo."<tr >";
                            
                            $cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
                            $cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
                            $cuerpo = $cuerpo."</td>";
                            
                            if($colun == $colunCantidad)
                                $cuerpo 	= $cuerpo."</tr >";
                                
                                $nuevaFila = 0;
                                
                }
                
                
            }
            
            
            
            $colun++;
        }
        
        $rowin++;
        
    }
    
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterPosMe(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo,
    $confiDetalle,
    $arrayDetalle,
    $objParameterTelefono
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 3in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3'>
                            CLIENTE: ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3'>
                            ".$objEntidadNatural->firstName."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3'>
                            Moneda: ".$objCurrency->simbol."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3'>
                            Tipo de Cambio: ".$tipoCambio."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                                
                     
                                
                        [[DETALLE]]
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
                             
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   
                        <tr>
                          <td colspan='2'>
                            RECIBIDO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMasterInfo->receiptAmount)."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='2'>
                            CAMBIO
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",0)."
                          </td>
                        </tr>

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	if($arrayDetalle)
	{
		foreach($arrayDetalle as $row){
				$cuerpo = $cuerpo."<tr >";
				$colun  = 0;
				foreach ($row as $col => $key){
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix"]." ".$key;
					$cuerpo = $cuerpo."</td>";
					$colun++;
				}
				$cuerpo = $cuerpo."</tr>";        
		}
	}
    
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}
 

function helper_reporteA4TransactionMasterExamenLab(
    $titulo, /*titulo*/
    $objCompany, /*compania*/
    $objParameterLogo, /*Logo*/
    $objTransactionMastser, /*documento*/
    $objEntidadNatural, /*nombre del cliente*/
    $objEntidadCustomer, /*cliente*/
    $tipoCambio, /*tipo de cambio*/
    $objCurrency, /*moneda*/
    $objTransactionMasterInfo, /*informacion del documento*/    
	$objTransactionMasterDetail, /*detalle de transaccion*/ 
    $objParameterTelefono, /*objeto parametro telefono*/
	$statusName, /*estado del documento*/
	$causalName /*nombre del causal*/ ,	
	$objMuestra,
	$objTipoExamen,
	$objEdad,
	$objSexo,
	$sello
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
	$size0	 		= '30px';
    $size1	 		= '14px';
	$size2	 		= '16px';
	$size3	 		= '12px';
	$size4	 		= '10px';
	$color1  		= 'black';
    $type    		= pathinfo($path, PATHINFO_EXTENSION);
    $data    		= file_get_contents($path);
    $base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
	$transparente 	= 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAn8B9m7v0AAAAABJRU5ErkJggg==';
	$selloBase64 	= !empty($sello) ? 'data:image/png;base64,' . helper_imagenBase64AplanarFondoBlanco($sello) : $transparente;
	
    $html    		= "";
    $html    		= "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: a4;                  
                          margin-top:0px;
                          margin-left:20px;
                          margin-right:20px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
					  
					  <style>
						
						
						body {
						
							background-size: auto; /* ajustar imagen al tamaño */
							background-repeat: no-repeat; /*Evitar repeticiones*/
							background-position: center; /*Centrar la imagen*/
							
							
							-webkit-print-color-adjust: exact; /* Asegura la impresión de colores */
							height: 100vh; /* Ajusta la altura al tamaño del papel */
							margin: 0; /* Elimina márgenes */
						}
						/* El sello va centrado detras de la tabla de la firma */
						#firma-sello
						{
							background-image: url(". $selloBase64.");
							background-size: 200px 150px; /* ancho y alto de la imagen */
							background-repeat: no-repeat;
							background-position: center;
						}
					  </style>

                    </head>
        
                    <body>
        
						<table style='width:100%;'>
							<tr><td>&nbsp; &nbsp; </td></tr>
							<tr><td>&nbsp; &nbsp; </td></tr>
							<tr>
							  <td style='text-align:center;width: 150px;'>
								<img  src='".$base64."' width='110'  >
							  </td>
							  <td  style='text-align:left'>
									<table>
										<tbody>
											<tr><td style='font-size: ".$size2."; color: ".$color1."; ' > ".strtoupper($objCompany->name)."</td></tr>
											<tr><td style='font-size: ".$size1."; color: ".$color1."; '> ".$objCompany->address."</td></tr>
											<tr><td style='font-size: ".$size1."; color: ".$color1."; '> ".strtoupper($objTransactionMastser->transactionNumber)."</td></tr>
											<tr><td style='font-size: ".$size1."; color: ".$color1."; ' >  ".$objParameterTelefono->value." ".getBehavio(
												$objCompany->type,
												"app_lab_examen",
												"lblReportCelularEmergencia",
												" EMERGENCIA: 8611-1898"
											)."</td></tr>
											<tr><td style='font-size: ".$size1."; color: ".$color1."; ' >  ".getBehavio(
												$objCompany->type,
												"app_lab_examen",
												"lblReportHorarioAtencion",
												"Horario de atencion: Lunes - Viernes 7:00 A.M A  03:00 P.M"
											)."</td></tr>
										</tbody>									
									</table>
							  </td>
							</tr>
							<tr><td>&nbsp; &nbsp; </td></tr>
						</table>
						
                        ";
						
				$html	= $html."
						<table style='width:100%' >							
							<tr>
							  <td  style='text-align:left;width: 35px;font-size: ".$size1."; color: ".$color1."; ' >Paciente:</td>
							  <td  style='text-align:left;width: auto;font-size: ".$size1."; color: ".$color1."; ' >".$objEntidadNatural->firstName."</td>							  
							  <td  style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >Fecha:</td>
							  <td  style='text-align:left;width: 160px;font-size: 14px; color: ".$color1."; ' >".$objTransactionMastser->statusIDChangeOn."</td>
							  <td  style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >".getBehavio($objCompany->type,"web_tools_report_helper","Edad","").":</td>
							  <td  style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >".$objEdad->name."</td>
							  <td  style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >".getBehavio($objCompany->type,"web_tools_report_helper","Sexo","").":</td>
							  <td  style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >".$objSexo->name."</td>
							</tr>
							<tr>
								<td colspan='2' style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >
									Fecha de nacimineto:".$objEntidadCustomer->birthDate."
								</td>
								<td colspan='6' >
									
								</td>
							</tr>
							<tr>
								<td colspan='1' style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >
									Edad:
								</td>
								<td colspan='7' style='font-size: ".$size1."; color: ".$color1."; ' >
									".helper_GetFechaNacimiento($objEntidadCustomer->birthDate)." años
								</td>
							</tr>
							<tr>
								<td colspan='1' style='text-align:left;width: 25px;font-size: ".$size1."; color: ".$color1."; ' >
									Examen:
								</td>
								<td colspan='7'  style=' font-size: ".$size1."; color: ".$color1."; ' >
									".$objTipoExamen->name."
								</td>
							</tr>
							<tr><td colspan='8' >&nbsp; &nbsp; </td></tr>
						</table>";
			
			$objTransactionMasterDetail = array_filter($objTransactionMasterDetail , function($k){										
					return $k->reference3 != "";
			});
				
			$objListFilas	 	= array_column($objTransactionMasterDetail,"description");
			$objListFilas		= array_unique($objListFilas);
			foreach($objListFilas as $fila)
			{
				
					
				$columnas 		= array_filter($objTransactionMasterDetail , function($k) use ($fila)
				{										
					return $k->description == $fila;
				});
				$columnas	 	= array_column($columnas,"reference1");
				$columnas	 	= array_unique($columnas);
				$cant			= count($columnas);
				
				//Inicio de tabla de los grupos
				$html = $html."<table style='width:100%;border-collapse: collapse'>";
				$html = $html."<tr style='background-color: blanchedalmond;' ><td colspan='".($cant * 1)."' style='text-align:center;font-weight:bold'  >".strtoupper($fila)."</td></tr>";				
				$html = $html."<tr>";
				
				//Foreach de las una columna o dos columnas o tres columnas de los sub grupos
				foreach($columnas as $columna)
				{
					
					$html = $html."<td style='vertical-align:top'>";
					$valores 		= array_filter($objTransactionMasterDetail , function($k) use ($fila,$columna)
					{										
						return $k->description == $fila && $k->reference1 == $columna;
					});
					$html = $html."<table style='width:100%;border-collapse: collapse' >";					
					$html = $html."<tr style='background-color: blanchedalmond;' ><td colspan='3' style='text-align:left;;font-weight:bold' >".strtoupper($columna)."</td></tr>";
					
					//Encavezado
					if($cant == 1)
					{						
						
						$html = $html."<tr  >";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33% '>Análisis</td>";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33%'>Resultado</td>";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue;width:33%'>Valores esperados</td>";
						$html = $html."</tr>";

					}					
					else 
					{
												
						$html = $html."<tr  >";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse; '>Análisis</td>";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;'>Resultado</td>";
							$html = $html."<td style='text-align:right;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue'>Valores esperados</td>";
						$html = $html."</tr>";
					}
					
						
					
					//foreach de los indicadores de cada columna
					foreach($valores as $valor)
					{
						$valor->display	= str_replace("****","</br>",$valor->display);
						$valor->display	= str_replace("|","</br>",$valor->display);
						$valor->display	= str_replace(",","</br>",$valor->display);
						
						
						//si el examen solo tiene una columna mostrar el indicador de la siguiente manera						
						if($cant == 1)
						{
							
							
							$html = $html."<tr  >";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33% '>".$valor->name."</td>";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33%'>".$valor->reference3."</td>";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue;width:33%'>".												
												str_replace("&lt;/br&gt;","</br>",htmlentities($valor->display)).
											"</td>";
							$html = $html."</tr>";

						}
						//si el indicador tiene 2 columnas
						//mostrar el indicador de la siguiente manera
						else 
						{
													
							$html = $html."<tr  >";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse; '>".$valor->name."</td>";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;'>".$valor->reference3."</td>";
								$html = $html.
											"<td style='text-align:right;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue'>".												
												str_replace("&lt;/br&gt;","</br>",htmlentities($valor->display)).
											"</td>";
											
							$html = $html."</tr>";
						}
					}
					$html = $html."</table>";					
					$html = $html."</td>";
					
				}
				$html = $html."</tr>";	
				$html = $html."<tr><td>&nbsp;</td></tr>";					
				$html = $html."</table>";
				
				
			}
		  
						
			$html	= $html."		
						<table style='width:100%' >
							<tr><td style='text-align:left;'>&nbsp;</td></tr>							
							<tr><td style='text-align:left;' >Observacion general:</td></tr>
							<tr><td style='text-align:left;'>".$objTransactionMastser->note."</td></tr>
							<tr><td style='text-align:left;'>&nbsp;</td></tr>													
						</table>
						
						<div id='firma-sello'>
                        <table id='firma' style='width: 400px; margin: 0 auto; text-align: center;'>
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr>
								<td>_________________________________________________</td>
							</tr>
							<tr>
								<td style='font-size:". $size1."; color: ". $color1.";'>
									".getBehavio($objCompany->type,"app_lab_examen","lblReportFirmaAutorizada","Firma Autorizada: Lic. Heysell Morales")."
								</td>
							</tr>
						</table>
						</div>
						
						
						<table style='width:100%' >		
							<tr><td style='text-align:left;'>&nbsp;</td></tr>							
							<tr><td style='text-align:center;font-size: ".$size1."; color: ".$color1.";'>".getBehavio(
												$objCompany->type,
												"app_lab_examen",
												"lblReportHorarioAtencion",
												"Profesionales al cuidado de tu salud."
							)."</td></tr>
						</table>
					</body>     
                    </html>
            ";
    
   return $html;
}

function helper_reporteA4TransactionMasterExamenLabV1(
    $titulo, /*titulo*/
    $objCompany, /*compania*/
    $objParameterLogo, /*Logo*/
    $objTransactionMastser, /*documento*/
    $objEntidadNatural, /*nombre del cliente*/
    $objEntidadCustomer, /*cliente*/
    $tipoCambio, /*tipo de cambio*/
    $objCurrency, /*moneda*/
    $objTransactionMasterInfo, /*informacion del documento*/    
	$objTransactionMasterDetail, /*detalle de transaccion*/ 
    $objParameterTelefono, /*objeto parametro telefono*/
	$statusName, /*estado del documento*/
	$causalName /*nombre del causal*/ ,	
	$objMuestra,
	$objTipoExamen,
	$objEdad,
	$objSexo,
	$sello
)
{
    $path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
	
	$size0	 		= '30px';
    $size1	 		= '14px';
	$size2	 		= '16px';
	$size3	 		= '12px';
	$size4	 		= '10px';
	$color1  		= 'black';
    
    $type  			= pathinfo($path, PATHINFO_EXTENSION);
    $data  			= file_get_contents($path);
    $base64			= 'data:image/' . $type . ';base64,' . base64_encode($data);
	$transparente 	= 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAn8B9m7v0AAAAABJRU5ErkJggg==';
	$selloBase64 	= !empty($sello) ? 'data:image/png;base64,' . $sello : $transparente;
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: a4;                  
                          margin-top:0px;
                          margin-left:20px;
                          margin-right:20px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
					  <style>
						
						
						body {
						
							background-size: auto; /* ajustar imagen al tamaño */
							background-repeat: no-repeat; /*Evitar repeticiones*/
							background-position: center; /*Centrar la imagen*/
							
							
							-webkit-print-color-adjust: exact; /* Asegura la impresión de colores */
							height: 100vh; /* Ajusta la altura al tamaño del papel */
							margin: 0; /* Elimina márgenes */
						}
						#firma 
						{
							background-image: url(". $selloBase64.");
							background-size: 200px 150px; /* ancho y alto de la imagen */
							background-repeat: no-repeat;
							background-position: center; 
						}			
					  </style>
						
											
					  </style>
                    </head>
        
                    <body>
        
						<table style='width:100%'>
							<tr><td>&nbsp; &nbsp; </td></tr>
							<tr><td>&nbsp; &nbsp; </td></tr>
							<tr>
							  <td style='text-align:center;width: 150px;'>
								<img  src='".$base64."' width='110'  >
							  </td>
							  <td  style='text-align:left'>
									<table>
										<tbody>
											<tr><td> ".strtoupper($objCompany->name)."</td></tr>
											<tr><td> ".$objCompany->address."</td></tr>
											<tr><td> ".strtoupper($objTransactionMastser->transactionNumber)."</td></tr>
											<tr><td>  ".$objParameterTelefono->value."</td></tr>
											<tr><td>  Horario de atencion: 7:00 A.M A  03:00 P.M</td></tr>
										</tbody>									
									</table>
							  </td>
							</tr>
							<tr><td>&nbsp; &nbsp; </td></tr>
						</table>
						
                        ";
						
				$html	= $html."
						<table style='width:100%' >							
							<tr>
							  <td  style='text-align:left;width: 35px;' >Paciente:</td>
							  <td  style='text-align:left;width: auto;' >".$objEntidadNatural->firstName."</td>							  
							  <td  style='text-align:left;width: 25px;' >Fecha:</td>
							  <td  style='text-align:left;width: 160px;' >".$objTransactionMastser->statusIDChangeOn."</td>
							  <td  style='text-align:left;width: 25px;' >".getBehavio($objCompany->type,"web_tools_report_helper","Edad","").":</td>
							  <td  style='text-align:left;width: 25px;' >".$objEdad->name."</td>
							  <td  style='text-align:left;width: 25px;' >".getBehavio($objCompany->type,"web_tools_report_helper","Sexo","").":</td>
							  <td  style='text-align:left;width: 25px;' >".$objSexo->name."</td>
							</tr>
							<tr>
								<td colspan='2' style='text-align:left;width: 25px;' >
									Fecha de nacimineto:".$objEntidadCustomer->birthDate."
								</td>
								<td colspan='6' >
									
								</td>
							</tr>
							<tr>
								<td colspan='1' style='text-align:left;width: 25px;' >
									Edad:
								</td>
								<td colspan='7' >
									".helper_GetFechaNacimiento($objEntidadCustomer->birthDate)." años
								</td>
							</tr>
							<tr>
								<td colspan='1' style='text-align:left;width: 25px;' >
									Examen:
								</td>
								<td colspan='7' >
									".$objTipoExamen->name."
								</td>
							</tr>
							<tr><td colspan='8' >&nbsp; &nbsp; </td></tr>
						</table>";
			
			$objTransactionMasterDetail = array_filter($objTransactionMasterDetail , function($k){										
					return $k->reference3 != "";
			});
				
			$objListFilas	 	= array_column($objTransactionMasterDetail,"description");
			$objListFilas		= array_unique($objListFilas);
			foreach($objListFilas as $fila)
			{
				
					
				$columnas 		= array_filter($objTransactionMasterDetail , function($k) use ($fila)
				{										
					return $k->description == $fila;
				});
				$columnas	 	= array_column($columnas,"reference1");
				$columnas	 	= array_unique($columnas);
				$cant			= count($columnas);
				
				//Inicio de tabla de los grupos
				$html = $html."<table style='width:100%;border-collapse: collapse'>";
				$html = $html."<tr style='background-color: blanchedalmond;' ><td colspan='".($cant * 1)."' style='text-align:center;font-weight:bold'  >".strtoupper($fila)."</td></tr>";				
				$html = $html."<tr>";
				
				//Foreach de las una columna o dos columnas o tres columnas de los sub grupos
				foreach($columnas as $columna)
				{
					
					$html = $html."<td style='vertical-align:top'>";
					$valores 		= array_filter($objTransactionMasterDetail , function($k) use ($fila,$columna)
					{										
						return $k->description == $fila && $k->reference1 == $columna;
					});
					$html = $html."<table style='width:100%;border-collapse: collapse' >";					
					$html = $html."<tr style='background-color: blanchedalmond;' ><td colspan='3' style='text-align:left;;font-weight:bold' >".strtoupper($columna)."</td></tr>";
					
					//Encavezado
					if($cant == 1)
					{						
						
						$html = $html."<tr  >";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33% '>Análisis</td>";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33%'>Resultado</td>";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue;width:33%'>Valores esperados</td>";
						$html = $html."</tr>";

					}					
					else 
					{
												
						$html = $html."<tr  >";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse; '>Análisis</td>";
							$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;'>Resultado</td>";
							$html = $html."<td style='text-align:right;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue'>Valores esperados</td>";
						$html = $html."</tr>";
					}
					
						
					
					//foreach de los indicadores de cada columna
					foreach($valores as $valor)
					{
						$valor->display	= str_replace("****","</br>",$valor->display);
						$valor->display	= str_replace("|","</br>",$valor->display);
						$valor->display	= str_replace(",","</br>",$valor->display);
						
						
						//si el examen solo tiene una columna mostrar el indicador de la siguiente manera						
						if($cant == 1)
						{
							
							
							$html = $html."<tr  >";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33% '>".$valor->name."</td>";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;width:33%'>".$valor->reference3."</td>";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue;width:33%'>".												
												str_replace("&lt;/br&gt;","</br>",htmlentities($valor->display)).
											"</td>";
							$html = $html."</tr>";

						}
						//si el indicador tiene 2 columnas
						//mostrar el indicador de la siguiente manera
						else 
						{
													
							$html = $html."<tr  >";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse; '>".$valor->name."</td>";
								$html = $html."<td style='text-align:left;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;'>".$valor->reference3."</td>";
								$html = $html.
											"<td style='text-align:right;vertical-align:top;border-bottom: black solid 1px;border-collapse: collapse;color:blue'>".												
												str_replace("&lt;/br&gt;","</br>",htmlentities($valor->display)).
											"</td>";
											
							$html = $html."</tr>";
						}
					}
					$html = $html."</table>";					
					$html = $html."</td>";
					
				}
				$html = $html."</tr>";	
				$html = $html."<tr><td>&nbsp;</td></tr>";					
				$html = $html."</table>";
				
				
			}
		  
						
			$html	= $html."		
						<table style='width:100%' >
							<tr><td style='text-align:left;'>&nbsp;</td></tr>							
							<tr><td style='text-align:left;' >Observacion general:</td></tr>
							<tr><td style='text-align:left;'>".$objTransactionMastser->note."</td></tr>
							<tr><td style='text-align:left;'>&nbsp;</td></tr>													
						</table>
						
                        <table id='firma' style='width: 400px; margin: 0 auto; text-align: center;'>
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr><td style='text-align:left;'>&nbsp;</td></tr>	
							<tr>
								<td>_________________________________________________</td>
							</tr>
							<tr>
								<td style='font-size:". $size1."; color: ". $color1.";'>
									".getBehavio($objCompany->type,"app_lab_examen","lblReportFirmaAutorizada","Firma Autorizada: Lic. Heysell Morales")."
								</td>
							</tr>
						</table>
						
                     
						<table style='width:100%' >		
							<tr><td style='text-align:left;'>&nbsp;</td></tr>							
							<tr><td style='text-align:center;font-size: ".$size1."; color: ".$color1.";'>Servicio y Calidad</td></tr>
						</table>
						
					</body>     
                    </html>
            ";
    
   return $html;
}


function helper_reporteA4TransactionMasterConsultaMedica(
    $titulo,
	$rucCompany,
    $objCompany,
    $objParameterLogo,
    $fecha,
    $folio,
    $nombreCliente,  
	$objTransactionMasterDetail, 
	$objTransactionMaster,
	$objSexo,
	$objListPriorities,
	$objListFrecuencies,
	$objListDoses
) {
    $path    	= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;	
	$path1    	= PATH_FILE_OF_APP_ROOT.'/img/medi.jpg';
    $type    	= pathinfo($path, PATHINFO_EXTENSION);
	$type1    	= pathinfo($path1, PATHINFO_EXTENSION);
    $data    	= file_get_contents($path);
	$data1    	= file_get_contents($path1);
    $base64  	= 'data:image/' . $type . ';base64,' . base64_encode($data);
	$base641  	= 'data:image/' . $type1 . ';base64,' . base64_encode($data1);

    $html = "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8' />
            <meta name='viewport' content='width=device-width, initial-scale=1.0' />
            <style>
                @page {       
                    size: 13cm 21cm;                  
                    margin-top: 20px;
                    margin-left: 20px;
                    margin-right: 20px;
                }
                body {
                    font-family: Arial, sans-serif;
                    font-size: xx-small;
                }
                table {
                    font-size: xx-small;
                    font-family: Consolas, monaco, monospace;
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 2px;
                }
                th, td {
                    border: 0px solid black;
                    padding: 0px;
                    text-align: left;
                    vertical-align: top;
                }
                th {
                    background-color: #f2f2f2;
                    font-weight: bold;
                }
                td {
                    text-align: center;
                }
                img {
                    display: block;
                    margin: 0 auto;
                }
                .center {
                    text-align: center;
                }
                .right {
                    text-align: right;
                }
                .header-table td {
                    border: none;
                    font-size: xx-small;
                }
				
            </style>
        </head>
        <body>
            <table class='header-table'>
				<tr>
					<td colspan='2'>
						<table>
							<tr>
								<td style='text-align:left;' ><img src='".$base641."' style='margin:0px' width='50' height='60' >
								</td>
								<td><img src='".$base64."' width='110'   >
								</td>
								<td style='text-align:right;' ><img src='".$base641."' style='margin-right:0px' width='50' height='60'>
								</td>
							</tr>							
						</table>
					</td>
				</tr>
                <tr>
					<td colspan='2' class='center'>
						<b>".strtoupper($objCompany->name)."</b><br>
						CÉDULA PROFESIONAL: ".strtoupper($rucCompany)."<br>
						".strtoupper($titulo)."
					</td>
				</tr>

				<tr>
					<td colspan='2' class='right'>
						<table>
							<tr>
								<td>
								</td>
								<td  style='width: 80px;text-align:right' >Fecha:
								</td>
								<td  style='width: 80px;text-align:right' >".$fecha."
								</td>
							</tr>
							<tr>
								<td>
								</td>
								<td style='width: 80px;text-align:right' >Folio:
								</td>
								<td style='width: 80px;text-align:right' >".strtoupper($folio)."
								</td>
							</tr>
						</table>
					</td>
				</tr>
			</table>

			<table style='width: 100%; border-collapse: collapse;'>
				<thead>
					<tr>
						<th colspan='5' style='text-align: left;'>DETALLES DEL PACIENTE</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td colspan='5' style='text-align: left;'><b>NOMBRE DEL PACIENTE:</b> ".strtoupper($nombreCliente->firstName . " " . $nombreCliente->lastName)."</td>
					</tr>
					<tr>
						<td style='text-align: left;'><b>SEXO:</b> ".$objSexo."</td>
						<td style='text-align: left;'><b>EDAD:</b> ".number_format($objTransactionMaster->tax1, 0)." años</td>
						<td style='text-align: left;'><b>ALTURA:</b> ".number_format($objTransactionMaster->tax2, 1)."cms</td>
						<td style='text-align: left;'><b>PESO:</b> ".number_format($objTransactionMaster->tax3, 1)."kgs</td>
						<td style='text-align: left;'><b>IMC:</b> ".number_format($objTransactionMaster->tax4, 1)."</td>
					</tr>
				</tbody>
			</table>
			</br>
			<table>
				<thead>
					<tr>
						<th colspan='4'>DETALLES DE LA CONSULTA</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td colspan='1' style='text-align:left;'>	
							<b>EVALUACION</b>
						</td>
						<td colspan='3' style='text-align:left;'>" 
							. strtoupper($objTransactionMaster->reference2) . "<br>
						</td>";
						$html.="</td>				
					</tr>

					<tr>
						<td colspan='1' style='text-align:left;'>	
							<b>RECOMENDACION</b>
						</td>
						<td colspan='3' style='text-align:left;'>" 
							. strtoupper($objTransactionMaster->reference3) . "<br>
						</td>";
						$html.="</td>				
					</tr>
				</tbody>
			</table>
            <br/>
            <table>
			<thead>
				<tr>
            		<th colspan='2'>DETALLES DEL TRATAMIENTO</th>
                </tr>
            </thead>
            <tbody>
				";
					$count = 0;
					foreach($objTransactionMasterDetail as $detalle) 
					{
						
						$count++;
						$html .= "
						<tr>";
								
							$html .="
							<td style='text-align:left;width:50%'>
								".$count.")".$detalle->itemNameLog."
							</td>
							
							<td style='text-align:left;width:50%'>";

								foreach($objListDoses as $dose) {
									if ($detalle->typePriceID == $dose->catalogItemID) {
										$html .= $dose->name . " ";
									}
								}

								foreach($objListFrecuencies as $frecuency) {
									if ($detalle->skuQuantityBySku == $frecuency->catalogItemID) {
										$html .= $frecuency->name;
									}
								}
							$html .="</td>		
						</tr>";	
					
					}
    				$html .= "
                </tbody>
            </table>
			</br>
			<table class='header-table'>
				<tr>
					<td style='text-align:center;'>
						<b>Proxima Visita:</b><br>
						$objTransactionMaster->nextVisit
					</td>
				</tr>
			</table>

			<table class='header-table' style='position: fixed; bottom: 20px; width: 100%;'>
				<tr>
					<td style='text-align:center;'>
						_____________________ <br><br>
								<b>Sello</b>
					</td>
					<td style='text-align:center;'>
					_____________________ <br><br>
								<b>Firma</b>
					</td>
				</tr>
			</table>
        </body>
    </html>";

	return $html;
}

function helper_reporte80mmCocina(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $dataView, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                            
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          
          $html = $html."       
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
						
          $html	= $html."<tr>
                          <td colspan='3'>
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						
						
						
                                
                        [[DETALLE]]
                               
						<tr>
							<td colspan='3'>
								&nbsp;
							</td>
						</tr>
						
						<tr>
							<td colspan='3' >
								".$dataView["comment"]."
							</td>
						</tr>
						
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ****************************
                          </td>
                        </tr>
						
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte58mmCocina(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
	$dataView, 
    $objParameterTelefono, /*telefono*/	
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ 	
)
{
    
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                            
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          
          $html = $html."       
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style=''>
                            Zona: ".$dataView["objZone"]->name."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style=''>
                            Mesa: ".($dataView["objMesa"] ? $dataView["objMesa"]->name : "N/D")."
                          </td>
                        </tr>
						
						";
						
						
          $html	= $html."<tr>
                          <td colspan='3'>
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						
                                
                         [[DETALLE]]
                               
						<tr>
							<td colspan='3'>
								&nbsp;
							</td>
						</tr>
						
						<tr>
							<td colspan='3' >
								".$dataView["comment"]."
							</td>
						</tr>
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ****************************
                          </td>
                        </tr>
						
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte58mmCocinaChic(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
	$dataView, 
    $objParameterTelefono, /*telefono*/	
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/ 	
)
{
    
	
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                            
                        <tr>
                          <td colspan='3' style='text-align:center'>
							..........
                          </td>
                        </tr>";
    

          
          $html = $html."       
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style=''>
                            Zona: ".$dataView["objZone"]->name."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style=''>
                            Tecnico: ". ($dataView["objNaturalEmployer"] ? $dataView["objNaturalEmployer"]->firstName : "") ."
                          </td>
                        </tr>
						
						<!--
						<tr>
                          <td colspan='3' style=''>
                            Mesa: ".($dataView["objMesa"] ? $dataView["objMesa"]->name : "N/D")."
                          </td>
                        </tr>
						-->
						";
						
						
          $html	= $html."<tr>
                          <td colspan='3'>
                            ". ( $objTransactionMasterInfo->referenceClientName == "" ?   $objEntidadNatural->firstName  :  $objTransactionMasterInfo->referenceClientName)  ."
                          </td>
                        </tr>

						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						
                                
                         [[DETALLE]]
                               
						<tr>
							<td colspan='3'>
								&nbsp;
							</td>
						</tr>
						
						<tr>
							<td colspan='3' >
								".$dataView["comment"]."
							</td>
						</tr>
						
                       
						
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $cuerpo = "";
    $colun  = 0;
	$rowin  = 0;
    foreach($arrayDetalle as $row){
		
            $colun  		= 0;
			$colunCantidad 	= count($row);
			$nuevaFila		= 0;
            foreach ($row as $col => $key){				
			
			    //encabezado
				if($rowin == 0){
					
					//Mostrar los productos en una sola fila
					if($colun == 0){
						$cuerpo 		= $cuerpo."<tr >";							
					}	
						
					$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style"]." colspan='".$confiDetalle[$colun]["colspan"]."' >";
					$cuerpo = $cuerpo." ".$key;
					$cuerpo = $cuerpo."</td>";
						
					if($colun == $colunCantidad ){
						$cuerpo 	   = $cuerpo."</tr >";
					}
					
				}
				//datos
				else{
					
					if( $confiDetalle[$colun]["nueva_fila_row_data"] ==  1 ){
						$cuerpo 		= $cuerpo."<tr >";							
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";
						
						$cuerpo 		= $cuerpo."</tr >";	
						$nuevaFila		= 1;						
					}	
					else{
							
						
						if($nuevaFila == 1)
							$cuerpo 	= $cuerpo."<tr >";								
						
						if($rowin > 0 && $colun == 0)
							$cuerpo 	= $cuerpo."<tr >";								
						
						$cuerpo = $cuerpo."<td style=".$confiDetalle[$colun]["style_row_data"]." colspan='".$confiDetalle[$colun]["colspan_row_data"]."' >";
						$cuerpo = $cuerpo.$confiDetalle[$colun]["prefix_row_data"]." ".$key;
						$cuerpo = $cuerpo."</td>";								
						
						if($colun == $colunCantidad)
							$cuerpo 	= $cuerpo."</tr >";								
						
						$nuevaFila = 0;
							
					}
						
				
				}
				
                
				
                $colun++;
            }
			
			$rowin++;
            
    }
    
	
    
    $html = str_replace("[[DETALLE]]", $cuerpo, $html);
    return $html;
}

function helper_reporte80mmTransactionMasterAttendance(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."
						<tr>
                          <td colspan=''>
                            Codigo:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadCustomer->customerNumber."
                          </td>
                        </tr>
						<tr>
                          <td colspan=''>
                            Cliente:
                          </td>
						  <td colspan='2'>
                            ".$objEntidadNatural->firstName."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan=''>
                            Solvencia:
                          </td>
						  <td colspan='2'>
                            ".$objTransactionMastser->reference1."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan=''>
                            Proximo pago:
                          </td>
						  <td colspan='2'>
                            ".$objTransactionMastser->reference2."
                          </td>
                        </tr>
						
							<tr>
                          <td colspan=''>
                            Dias Pro. Pago:
                          </td>
						  <td colspan='2'>
                            ".$objTransactionMastser->reference4."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan=''>
                            Vencimiento:
                          </td>
						  <td colspan='2'>
                            ".$objTransactionMastser->reference3."
                          </td>
                        </tr>
						";
			
			
		 
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
					
						";
			
		
						
          $html	= $html."
                       
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    return $html;
}

/**
 * @param $titulo
 * @param $objCompany
 * @param $objParameterLogo
 * @param $objTransactionMastser
 * @param $objTransactionMasterReference
 * @param $objParameterTelefono
 * @param $statusName
 * @param $userNickName
 * @param $rucCompany
 * @return array|string|string[]
 */
function helper_reporte80mmTransactionMasterEndorsements(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objTransactionMasterReference,
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $userNickName = "", /*usuario*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);

    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 3.15in 6in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                        .firma {
                            text-align: center;
                            padding-top: 20px;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'   alt='logo' />
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";


    if($rucCompany != "")
    {
        $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
    }

    $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";

    if($userNickName != "")
    {
        $html	= $html."<tr>
                          <td colspan=''>
                            USUARIO:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
    }

    $html	= $html."    <tr>
                          <td colspan='1'>
                            ESTADO
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='1'>
                            DOCUMENTO
                          </td>
						  <td colspan='2'>
                            ". $objTransactionMasterReference->transactionReferenceNumber ."
                          </td>
                        </tr>
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            TIPO DE ENDOSO
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objTransactionMasterReference->reference3."
                          </td>
                        </tr>
						
						 <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            VALOR ANTERIOR
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objTransactionMasterReference->reference11."
                          </td>
                        </tr>
                        
						 <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            VALOR NUEVO
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objTransactionMasterReference->reference12."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                            <td colspan='3' style='text-align:center'>
                            &nbsp;
                            </td>
                        </tr>
                         <tr>
                            <td colspan='3' style='text-align:center'>
                                <div class='firma'>
                                    <p>________________________</p>
                                    <p>FIRMA</p>
                                </div>
                            </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>
                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    return $html;
}

function helper_reporte80mmTransactionMasterInputOutPutCash(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."
						
						";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						

						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                     
                                
                         [[DETALLE]]
                                
                     
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            REFERENCIA1
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objTransactionMastser->reference1."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            REFERENCIA2
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objTransactionMastser->reference2."
                          </td>
                        </tr>
						
						 <tr>
                          <td colspan='3' style='text-align:center'>
                            NOTA
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objTransactionMastser->note."
                          </td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $html = str_replace("[[DETALLE]]","", $html);
    return $html;
}


function helper_reporte80mmTransactionMasterShareCapital(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTransactionMastser,
    $objEntidadNatural,
    $objEntidadCustomer,
    $tipoCambio,
    $objCurrency,
    $objTransactionMasterInfo, 
    $confiDetalle, /**/
    $arrayDetalle, /**/
    $objParameterTelefono, /*telefono*/
    $statusName = "", /*estado*/
    $causalName = "", /*causal*/
	$userNickName = "", /*vendedor*/
    $rucCompany = "" /*ruc*/
)
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
    
    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    
    $html    = "";
    $html    = "
                    <!--
                    Online HTML, CSS and JavaScript editor to run code online.
                    https://www.programiz.com/html/online-compiler/
                    -->
                    <!DOCTYPE html>
                    <html lang='en'>
        
                    <head>
                      <meta charset='UTF-8' />
                      <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                      <style>
                        @page {       
                          size: 2.7in 60in;                  
                          margin-top:0px;
                          margin-left:0px;
                          margin-right:15px;
                        }
                        table{
                          font-size: x-small;
                          font-weight: bold;
                          font-family: Consolas, monaco, monospace;
                        }
                      </style>
                    </head>
        
                    <body>
        
                      <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($objCompany->name)."
                          </td>
                        </tr>";
    

          if($userNickName != "")
          {
            $html	= $html."<tr>                              
    						  <td colspan='3' style='text-align:center'>
                                ".  $rucCompany ."
                              </td>
                            </tr>";
          }
    
          $html = $html."<tr>
                          <td colspan='3' style='text-align:center'>
                            ".strtoupper($titulo)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTransactionMastser->transactionNumber)."
                          </td>
                        </tr>
                                
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            FECHA: ".$objTransactionMastser->createdOn."
                          </td>
                        </tr>
                                
                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>";
						
          if($userNickName != "")
		  {      
			$html	= $html."<tr>
                          <td colspan=''>
                            Vendedor:
                          </td>
						  <td colspan='2'>
                            ". (strpos($userNickName , "@") === false ? $userNickName : substr($userNickName,0,strpos($userNickName , "@") ) )   ."
                          </td>
                        </tr>";
		  }
						
          $html	= $html."
						
						";
			
			
		  if($causalName != ""){
			$html	= $html."<tr>
							<td colspan='1'>
								Tipo:
							</td>
							<td colspan='2'>
								".$causalName."
							</td>
						</tr>";
		  }
			
			
		  $html	= $html."<tr>
                          <td colspan='1'>
                            Estado
                          </td>
						  <td colspan='2'>
                            ". ($statusName == "CANCELADA" ? "APLICADA" : $statusName ) ."
                          </td>
                        </tr>
                            
						<tr>
                          <td colspan='1'>
                            Moneda:
                          </td>
						  <td colspan='2'>
                            ".$objCurrency->simbol."
                          </td>
                        </tr>";
			
		
						
          $html	= $html."
						

						
						<tr>
                          <td colspan='3' style='text-align:left'>".$objTransactionMastser->note."</td>
                        </tr>
                     
                                
                         [[DETALLE]]
                                
                     
                        <tr>
                          <td colspan='2'>
                            TOTAL
                          </td>
                          <td style='text-align:right'>
                            ".$objCurrency->simbol." ".sprintf("%.2f",$objTransactionMastser->amount)."
                          </td>
                        </tr>
   

                         <tr>
                          <td colspan='3' style='text-align:center'>
                            &nbsp;
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objCompany->address."
                          </td>
                        </tr>

                        <tr>
                          <td colspan='3' style='text-align:center'>
                            ".$objParameterTelefono->value."
                          </td>
                        </tr>


                        <tr>
                          <td colspan='3' style='text-align:center' >
                            sistema 505-8712-5827
                          </td>
                        </tr>
                                
                        

                                
                      </table>
                    </body>
                                
                    </html>
            ";
    
    $html = str_replace("[[DETALLE]]","", $html);
    return $html;
}

function helper_reporteA4mmTransactionMasterShareEbenezer(
		$titulo,
		$objCompany,
		$objParameterLogo,
		$objTransactionMastser,
		$objEntidadNatural,
		$objEntidadCustomer,
		$tipoCambio,
		$objCurrency,
		$objTransactionMasterInfo,    
		$objDetail,
		$objParameterTelefono, /*telefono*/
		$objEmployerNatural , /*venedor*/
		$objTelefonoEmployer , /*telefono cliente*/
		$statusName = "", /*estado*/
		$causalName = "", /*causal*/
		$userNickName = "", /*vendedor*/
		$rucCompany = "", /*ruc*/
		$saldoInicial = 0,
		$saldoFinal = 0,
		$objDetalleAbonos = '',
		$objPropertyAbonosTotal = ''
)
{
	$path    		= PATH_FILE_OF_APP_ROOT.'/img/logos/'.$objParameterLogo->value;
	
	$font_size1   	= "18px";
	$border_left 	= "border-left: 1px solid black;";
	$border_right 	= "border-right: 1px solid black;";
	$border_top 	= "border-top: 1px solid black;";
	$border_bottom 	= "border-bottom: 1px solid black;";
	$border_radius	= "border-radius: 10px;";
	$border_colapse = "border-collapse:separate;";
	
	
	
	$type    		= pathinfo($path, PATHINFO_EXTENSION);
	$data    		= file_get_contents($path);
	$base64  		= 'data:image/' . $type . ';base64,' . base64_encode($data);
	$numberDocument = str_replace("SHR","SERIE \"A\" RECIBO No ",$objTransactionMastser->transactionNumber);
	$tipoDocumento  = "ABONO";
	$clientName		= $objEntidadNatural->firstName;
	$telefono  		= $objEntidadCustomer->phoneNumber;
	
	$html    = "";
	$html    = "
					<!--
					Online HTML, CSS and JavaScript editor to run code online.
					https://www.programiz.com/html/online-compiler/
					-->
					<!DOCTYPE html>
					<html lang='en'>
		
					<head>
					  <meta charset='UTF-8' />
					  <meta name='viewport' content='width=device-width, initial-scale=1.0' />
					  <style>
						
						@page {       
						  size: Legal;   
						
						  
						  margin-top:25px;
						  margin-left:25px;
						  margin-right:20px;
						  margin-bottom: 25px;
						  
						  
						  padding-top: 0px;
						  padding-right: 0px;
						  padding-bottom: 0px;
						  padding-left: 0px;
						  
						}
						table{
						  font-size: xx-small;
						  font-family: sans-serif, monaco, monospace;						 
						  border-collapse: collapse;
						}
						td{
						  font-size: xx-small;
						  font-family: sans-serif, monaco, monospace;
						  /*border: 1px solid black;*/
						  border-collapse: collapse;
						}
					  </style>
					</head>
		
					<body>
					";
		
		$f_html = 	  "
					  <table style='width:98%'>
						<tr>
						  <td  style='text-align:center;width:20%;text-align:left'>
							
						  </td>
						  <td  style='text-align:center;width:60%'>
								<h2 style='margin:0px' >ESCUELA ADVENTISTA \"EBEN-EZER\" MALPAISILLO - LEON</h2>
								<h2 style='margin:0px' >EBEN-EZER</h2>
								<h2 style='margin:0px' >Antigua petronic 5c. al sur - Malpaisillo, León </h2>
						  </td>
						  <td style='width:20%;text-align: right;vertical-align: top;' >
							<img  src='".$base64."' width='70'  >
						  </td>
						</tr>
					</table>
					</br>
						";
		   
	$f_html = $f_html."
				
			";
			
			
	$f_html = $f_html."
			
				
				<table style='width:98%' >
					<tr>
						<td style='text-align:left;width:33%;vertical-align:bottom ' >
							<h2 style='margin:0px;color:blue' >RUC : ". $rucCompany ."</h2>
							<table style='width:100px ;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom." '>
								<tr>
									<td style='width:50px'> <h2 style='margin:0px;color:black' >Día</h2>
									</td>
									<td style='width:50px'> <h2 style='margin:0px;color:black' >Mes</h2>
									</td>
									<td style='width:50px'> <h2 style='margin:0px;color:black' >Año</h2>
									</td>
									<td style=''>.
									</td>
								</tr>
								<tr>
									<td>
										".(new \DateTime($objTransactionMastser->transactionOn))->format("d")."
									</td>
									<td>
										".(new \DateTime($objTransactionMastser->transactionOn))->format("m")."
									</td>
									<td>
										".(new \DateTime($objTransactionMastser->transactionOn))->format("Y")."
									</td>
									<td> 
									</td>
								</tr>
							</table>
						</td>
						<td style='text-align:center;width:33%; vertical-align:top' >
							<h1 style='margin:0px;color:black' >RECIBO DE INGRESO</h1>
						</td>
						<td style='text-align:right;width:33%; vertical-align:bottom' >
							<h2 style='margin:0px;color:red' >". $numberDocument ."</h2>
							<h2 style='margin:0px' >POR C$: ".number_format($objTransactionMastser->amount,2,'.',',')."</h2>
						</td>
					</tr>
				</table>
				
				</br>
			";
			
		   

		   
	$f_html = $f_html."
				
			";
				
	
	$f_html = $f_html."
				  <table style='width:98%;".$border_colapse.$border_radius.$border_top.$border_left.$border_right.$border_bottom."' >
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								Recibimos de:
							</td>
							<td style='width:500px;vertical-align:top;padding:5px;".$border_bottom."' >
								".$objEntidadNatural->firstName."
							</td>
							<td style='width:50px'>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								La cantidad de:
							</td>
							<td style='width:auto;vertical-align:top;padding:5px;".$border_bottom."' >
								".helper_GetLetras($objTransactionMastser->amount,"CORDOBAS CON ","")."
							</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td  style='text-align:right;vertical-align:top;width:120px;padding:5px' >
								En concepto de:
							</td>
							<td style='width:auto;vertical-align:top;padding:5px;".$border_bottom."' >
								".$objTransactionMastser->note."
							</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
						<tr>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
						</tr>
				   </table>
				   ";
				   
				   
	
		   
	$f_html = $f_html."
				
			";
				
	$f_html = $f_html."
				</br>
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' >
							<h1 style='margin:0px' >\"Educamos Para Redimir\"</h1>
							<h2 style='margin:0px' >No se aceptan devoluciones</h2>
						</td>
					</tr>	
				</table>
			";
			
		   

	
	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td>&nbsp;</td>						
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>
					<tr>
						<td>&nbsp;</td>
					</tr>				
				</table>
			";
				

	$f_html = $f_html."
				<table style='width:98%' >
					<tr>
						<td style='text-align:center' >________________________</td>
						<td style='text-align:center' >________________________</td>						
					</tr>							
					<tr>
						<td style='text-align:center' >Entregue conforme</td>
						<td style='text-align:center' >Recibí conforme</td>						
					</tr>							
				</table>
			";
			
	
	$f_html_copia 		= $f_html;
	$f_html_original 	= $f_html;
	$f_html_credito		= $f_html;
	
	$f_html_original 		= str_replace("[[TIPO_DOCUMENTO]]","ORIGINAL",$f_html_original);
	$f_html_copia 			= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	$f_html_credito 		= str_replace("[[TIPO_DOCUMENTO]]","COPIA",$f_html_copia);
	
	if($tipoDocumento == "PROFORMA")
	{
		$f_html				= $f_html_original;
	}
	else 
	{
		if(strtoupper($causalName) == strtoupper( "CREDITO" ) )
		$f_html				= $f_html_original;
		else 
		$f_html				= $f_html_original;
	
	}
	$html 				= $html.$f_html."</body></html>";	
	
	
	return $html;
}


function helper_reporteA4CreditAndDebitNote(
    $objNote,						/* Tipo de nota(credito o debito), estado de la nota, monto inicial, monto final */
    $objCompany, 					/* company name, address */
    $objParameterLogo, 				/* company logo */
    $objTransactionMastser, 		/* transaction number, date, amount, note, reference */
    $objEntity, 					/* tipo de entidad(proveedor, cliente...), nombre, numero*/
    $objCurrency, 					/* tipo de moneda(cordoba, dolar) */
    $objParameterTelefono, 			/* numero de telefono */
    $objEmployerNatural, 			/* usuario (vendedor) */
    $rucCompany 					/* codigo ruc */
) {
    $path = PATH_FILE_OF_APP_ROOT . '/img/logos/' . $objParameterLogo->value;

    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("FAC", "SERIE \"A\" RECIBO No ", $objTransactionMastser->transactionNumber);
	$montoInicial 	= $objNote["montoInicial"];
	$montoFinal 	= $objNote["montoFinal"];

    $html = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8' />
        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
        <style>
            @page {
                size: A4;
                margin: 25px;
            }
            body {
                font-family: Arial, sans-serif;
                font-size: 12px;
                color: #000;
            }
            .header, .footer {
                text-align: center;
                margin-bottom: 20px;
            }
            .header img {
                max-width: 200px;
            }
            .header h1 {
                font-size: 18px;
                margin: 5px 0;
            }
            .header h2 {
                font-size: 14px;
                margin: 5px 0;
            }
            .content {
                margin: 20px 0;
            }
            .content table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
                border: 1px solid #000;
            }
            .content table td {
                padding: 8px;
                border-right: 1px solid #000;
            }
            .content table td:last-child {
                border-right: none;
            }
            .content table tr:last-child td {
                border-bottom: none;
            }
            .content table th {
                padding: 8px;
                border: 1px solid #000;
                background-color: #f2f2f2;
            }
            .footer {
                font-size: 10px;
                margin-top: 20px;
            }
            .text-center {
                text-align: center;
            }
            .text-right {
                text-align: right;
            }
            .text-left {
                text-align: left;
            }
            .bold {
                font-weight: bold;
            }
            .col-30 {
                width: 30%;
            }
            .col-70 {
                width: 70%;
            }
			.col-60 {
				width: 60% !important;
			}
			.col-40 {
				width: 40% !important;
			}
        </style>
    </head>
    <body>
        <div class='header'>
            <img src='{$base64}' alt='Company Logo'>
            <h1>{$objCompany->name}</h1>
            <h2>RUC: {$rucCompany}</h2>
            <h2>Teléfono: {$objParameterTelefono->value}</h2>
            <h2>Dirección: {$objCompany->address}</h2>
        </div>

        <div class='content'>
            <table>
				<tr>
					<th class='text-left col-60' style='border-right:none'> NOTA DE " . $objNote["type"] . " DE ". strtoupper($objEntity["type"]) ."</th>
					<th class='text-right col-40' style='border-left:none'>" . $objNote["status"] . "</th>
				</tr>
                <tr>
                    <td class='bold col-30'>Número de Documento:</td>
                    <td class='col-70'>{$numberDocument}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Fecha de Emisión:</td>
                    <td class='col-70'>" . (new \DateTime($objTransactionMastser->transactionOn))->format("Y/m/d") . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Código de ". $objEntity["type"] .":</td>
                    <td class='col-70'>". $objEntity["number"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>". $objEntity["type"] .":</td>
                    <td class='col-70'>". $objEntity["name"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Usuario:</td>
                    <td class='col-70'>{$objEmployerNatural->nickname}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Moneda:</td>
                    <td class='col-70'>" . strtoupper($objCurrency->name) . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Monto Inicial:</td>
                    <td class='col-70'>{$objCurrency->simbol} " . number_format($montoInicial, 2, '.', ',') . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Monto:</td>
                    <td class='col-70'>{$objCurrency->simbol} " . number_format($objTransactionMastser->amount, 2, '.', ',') . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Monto Final:</td>
                    <td class='col-70'>{$objCurrency->simbol} " . number_format($montoFinal, 2, '.', ',') . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>{$objTransactionMastser->reference1}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Nota:</td>
                    <td class='col-70'>{$objTransactionMastser->note}</td>
                </tr>
            </table>
        </div>

        <div class='footer'>
            <p class='text-center'>Este documento es válido como comprobante de crédito según las normativas vigentes.</p>
        </div>
    </body>
    </html>
    ";

    return $html;
}


function helper_reporteA4Withholding(
    $objWithhold,						
    $objCompany, 					
    $objParameterLogo, 				
    $objTransactionMastser, 		
    $objEntity, 					
    $objCurrency, 					
    $objParameterTelefono, 			
    $objEmployerNatural, 			
    $rucCompany 					
) {
    $path = PATH_FILE_OF_APP_ROOT . '/img/logos/' . $objParameterLogo->value;

    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("FAC", "SERIE \"A\" RECIBO No ", $objTransactionMastser->transactionNumber);

    $html = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8' />
        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
        <style>
            @page {
                size: A4;
                margin: 25px;
            }
            body {
                font-family: Arial, sans-serif;
                font-size: 12px;
                color: #000;
            }
            .header, .footer {
                text-align: center;
                margin-bottom: 20px;
            }
            .header img {
                max-width: 200px;
            }
            .header h1 {
                font-size: 18px;
                margin: 5px 0;
            }
            .header h2 {
                font-size: 14px;
                margin: 5px 0;
            }
            .content {
                margin: 20px 0;
            }
            .content table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
                border: 1px solid #000;
            }
            .content table td {
                padding: 8px;
                border-right: 1px solid #000;
            }
            .content table td:last-child {
                border-right: none;
            }
            .content table tr:last-child td {
                border-bottom: none;
            }
            .content table th {
                padding: 8px;
                border: 1px solid #000;
                background-color: #f2f2f2;
            }
            .footer {
                font-size: 10px;
                margin-top: 20px;
            }
            .text-center {
                text-align: center;
            }
            .text-right {
                text-align: right;
            }
            .text-left {
                text-align: left;
            }
            .bold {
                font-weight: bold;
            }
            .col-30 {
                width: 30%;
            }
            .col-70 {
                width: 70%;
            }
        </style>
    </head>
    <body>
        <div class='header'>
            <img src='{$base64}' alt='Company Logo'>
            <h1>{$objCompany->name}</h1>
            <h2>RUC: {$rucCompany}</h2>
            <h2>Teléfono: {$objParameterTelefono->value}</h2>
            <h2>Dirección: {$objCompany->address}</h2>
        </div>

        <div class='content'>
            <table>
				<tr>
					<th class='text-left' style='border-right:none'> RETENCION DE ". strtoupper($objEntity["type"]) ."</th>
					<th class='text-right' style='border-left:none'>" . $objWithhold["status"] . "</th>
				</tr>
                <tr>
                    <td class='bold col-30'>Número de Documento:</td>
                    <td class='col-70'>{$numberDocument}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Fecha de Emisión:</td>
                    <td class='col-70'>" . (new \DateTime($objTransactionMastser->transactionOn))->format("Y/m/d") . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Código de ". $objEntity["type"] .":</td>
                    <td class='col-70'>". $objEntity["number"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>". $objEntity["type"] .":</td>
                    <td class='col-70'>". $objEntity["name"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Usuario:</td>
                    <td class='col-70'>{$objEmployerNatural->nickname}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Moneda:</td>
                    <td class='col-70'>" . strtoupper($objCurrency->name) . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Factura:</td>
                    <td class='col-70'>". $objWithhold["invoice"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Impuesto:</td>
                    <td class='col-70'>". $objWithhold["taxPercentage"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Monto de Factura:</td>
                    <td class='col-70'>{$objCurrency->simbol} " . number_format($objWithhold["invoiceAmount"], 2, '.', ',') . "</td>
                </tr>
				<tr>
                    <td class='bold col-30'>Monto de Retencion:</td>
                    <td class='col-70'>{$objCurrency->simbol} " . number_format($objWithhold["withholdingAmount"], 2, '.', ',') . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>{$objTransactionMastser->reference1}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Nota:</td>
                    <td class='col-70'>{$objTransactionMastser->note}</td>
                </tr>
            </table>
        </div>

        <div class='footer'>
            <p class='text-center'></p>
        </div>
    </body>
    </html>
    ";

    return $html;
}

function helper_reporteA4FixedAssetTransaction(
    $objFAI,						
    $objCompany, 					
    $objParameterLogo, 				
    $objTransactionMastser, 		
    $objTMD, 					
    $objParameterTelefono, 			
    $objEmployerNatural, 			
    $rucCompany 					
) {
    $path = PATH_FILE_OF_APP_ROOT . '/img/logos/' . $objParameterLogo->value;

    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("FAC", "SERIE \"A\" RECIBO No ", $objTransactionMastser->transactionNumber);

    $html = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8' />
        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
        <style>
            @page {
                size: A4;
                margin: 25px;
            }
            body {
                font-family: Arial, sans-serif;
                font-size: 12px;
                color: #000;
            }
            .header, .footer {
                text-align: center;
                margin-bottom: 20px;
            }
            .header img {
                max-width: 200px;
            }
            .header h1 {
                font-size: 18px;
                margin: 5px 0;
            }
            .header h2 {
                font-size: 14px;
                margin: 5px 0;
            }
            .content {
                margin: 20px 0;
            }
            .content table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
                border: 1px solid #000;
            }
            .content table td {
                padding: 8px;
                border-right: 1px solid #000;
            }
            .content table td:last-child {
                border-right: none;
            }
            .content table tr:last-child td {
                border-bottom: none;
            }
            .content table th {
                padding: 8px;
                border: 1px solid #000;
                background-color: #f2f2f2;
            }
            .footer {
                font-size: 10px;
                margin-top: 20px;
            }
            .text-center {
                text-align: center;
            }
            .text-right {
                text-align: right;
            }
            .text-left {
                text-align: left;
            }
            .bold {
                font-weight: bold;
            }
            .col-30 {
                width: 30%;
            }
            .col-70 {
                width: 70%;
            }
            .col-60 {
                width: 60% !important;
            }
            .col-40 {
                width: 40% !important;
            }

            /* New Styles for the Second Table */
            .table-fixed-assets {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
                border: 1px solid #000;
            }
            .table-fixed-assets th {
                background-color: #f2f2f2;
                padding: 10px;
                border: 1px solid #000;
                font-weight: bold;
                text-align: center;
            }
            .table-fixed-assets td {
                padding: 10px;
                border: 1px solid #000;
                text-align: left;
            }
            .table-fixed-assets td.text-center {
                text-align: center;
            }
            .table-fixed-assets td.text-right {
                text-align: right;
            }
            .table-fixed-assets tr:nth-child(even) {
                background-color: #f9f9f9; /* Alternate row color */
            }
            .table-fixed-assets tr:hover {
                background-color: #f1f1f1; /* Hover effect */
            }
        </style>
    </head>
    <body>
        <div class='header'>
            <img src='{$base64}' alt='Company Logo'>
            <h1>{$objCompany->name}</h1>
            <h2>RUC: {$rucCompany}</h2>
            <h2>Teléfono: {$objParameterTelefono->value}</h2>
            <h2>Dirección: {$objCompany->address}</h2>
        </div>

        <div class='content'>
            <table>
                <tr>
                    <th class='text-left col-30' style='border-right:none'>" . $objFAI["type"] ." DE ACTIVO FIJO</th>
                    <th class='text-right col-70' style='border-left:none'>" . $objFAI["status"] . "</th>
                </tr>
                <tr>
                    <td class='bold col-30'>Número de Documento:</td>
                    <td class='col-70'>{$numberDocument}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Fecha de Emisión:</td>
                    <td class='col-70'>" . ($objFAI["transactionOn"]) . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Código de ". $objFAI["entityType"] .":</td>
                    <td class='col-70'>". $objFAI["entityNumber"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>". $objFAI["entityType"] .":</td>
                    <td class='col-70'>". $objFAI["entityName"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Usuario:</td>
                    <td class='col-70'>{$objEmployerNatural->nickname}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Causal:</td>
                    <td class='col-70'>" . $objFAI["causalName"] . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Proyecto:</td>
                    <td class='col-70'>". $objFAI["projectName"] . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Area:</td>
                    <td class='col-70'>". $objFAI["areaName"] . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>". $objFAI["reference1"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>". $objFAI["reference2"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>". $objFAI["reference3"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Nota:</td>
                    <td class='col-70'>". $objFAI["comment"] ."</td>
                </tr>
            </table>

            <!-- New Table: Activos Fijos a Asignar -->
            <table class='table-fixed-assets'>
                <thead>
                    <tr>
                        <th colspan='3' class='text-center'>ACTIVOS FIJOS DE ".  $objFAI["type"] ."</th>
                    </tr>
                    <tr>
                        <th>Codigo</th>
                        <th>Nombre</th>
                        <th>Duración Estimada</th>
                    </tr>
                </thead>
                <tbody>
    ";

    if ($objTMD) {
        foreach ($objTMD as $detail) {
            $html .= "
                    <tr>
                        <td>{$detail->fixedAssetCode}</td>
                        <td>{$detail->fixedAssetName}</td>
                        <td  class='text-right'>{$detail->fixedAssetDuration}</td>
                    </tr>
            ";
        }
    }

    $html .= "
                </tbody>
            </table>
        </div>

        <div class='footer'>
            <p class='text-center'></p>
        </div>
    </body>
    </html>
    ";

    return $html;
}

function helper_reporteA4FixedAssetDepreciationAndValuation(
    $objFAD,						
    $objCompany, 					
    $objParameterLogo, 	
	$objCurrency,			
    $objTransactionMastser, 		
    $objTMD, 					
    $objParameterTelefono, 			
    $objEmployerNatural, 			
    $rucCompany 					
) {
    $path = PATH_FILE_OF_APP_ROOT . '/img/logos/' . $objParameterLogo->value;

    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("FAC", "SERIE \"A\" RECIBO No ", $objTransactionMastser->transactionNumber);

    $html = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8' />
        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
        <style>
            @page {
                size: A4;
                margin: 25px;
            }
            body {
                font-family: Arial, sans-serif;
                font-size: 12px;
                color: #000;
            }
            .header, .footer {
                text-align: center;
                margin-bottom: 20px;
            }
            .header img {
                max-width: 200px;
            }
            .header h1 {
                font-size: 18px;
                margin: 5px 0;
            }
            .header h2 {
                font-size: 14px;
                margin: 5px 0;
            }
            .content {
                margin: 20px 0;
            }
            .content table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
                border: 1px solid #000;
            }
            .content table td {
                padding: 8px;
                border-right: 1px solid #000;
            }
            .content table td:last-child {
                border-right: none;
            }
            .content table tr:last-child td {
                border-bottom: none;
            }
            .content table th {
                padding: 8px;
                border: 1px solid #000;
                background-color: #f2f2f2;
            }
            .footer {
                font-size: 10px;
                margin-top: 20px;
            }
            .text-center {
                text-align: center;
            }
            .text-right {
                text-align: right;
            }
            .text-left {
                text-align: left;
            }
            .bold {
                font-weight: bold;
            }
            .col-30 {
                width: 30%;
            }
            .col-70 {
                width: 70%;
            }
            .col-60 {
                width: 60% !important;
            }
            .col-40 {
                width: 40% !important;
            }

            /* New Styles for the Second Table */
            .table-fixed-assets {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
                border: 1px solid #000;
            }
            .table-fixed-assets th {
                background-color: #f2f2f2;
                padding: 10px;
                border: 1px solid #000;
                font-weight: bold;
                text-align: center;
            }
            .table-fixed-assets td {
                padding: 10px;
                border: 1px solid #000;
                text-align: left;
            }
            .table-fixed-assets td.text-center {
                text-align: center;
            }
            .table-fixed-assets td.text-right {
                text-align: right;
            }
            .table-fixed-assets tr:nth-child(even) {
                background-color: #f9f9f9; /* Alternate row color */
            }
            .table-fixed-assets tr:hover {
                background-color: #f1f1f1; /* Hover effect */
            }
        </style>
    </head>
    <body>
        <div class='header'>
            <img src='{$base64}' alt='Company Logo'>
            <h1>{$objCompany->name}</h1>
            <h2>RUC: {$rucCompany}</h2>
            <h2>Teléfono: {$objParameterTelefono->value}</h2>
            <h2>Dirección: {$objCompany->address}</h2>
        </div>

        <div class='content'>
            <table>
                <tr>
                    <th class='text-left col-30' style='border-right:none'>" . $objFAD["type"] ." DE ACTIVOS FIJOS</th>
                    <th class='text-right col-70' style='border-left:none'>" . $objFAD["status"] . "</th>
                </tr>
                <tr>
                    <td class='bold col-30'>Número de Documento:</td>
                    <td class='col-70'>{$numberDocument}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Fecha de Emisión:</td>
                    <td class='col-70'>" . ($objFAD["transactionOn"]) . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Año: </td>
                    <td class='col-70'>". $objFAD["yearPeriod"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Mes: </td>
                    <td class='col-70'>". $objFAD["monthCycle"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Usuario:</td>
                    <td class='col-70'>{$objEmployerNatural->nickname}</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Causal:</td>
                    <td class='col-70'>" . $objFAD["causalName"] . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Monto de Factura:</td>
                    <td class='col-70'>{$objCurrency->simbol} " . number_format($objFAD["totalAmount"], 2, '.', ',') . "</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>". $objFAD["reference1"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>". $objFAD["reference2"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Referencia:</td>
                    <td class='col-70'>". $objFAD["reference3"] ."</td>
                </tr>
                <tr>
                    <td class='bold col-30'>Nota:</td>
                    <td class='col-70'>". $objFAD["comment"] ."</td>
                </tr>
            </table>

            <!-- New Table: Activos Fijos a Asignar -->
            <table class='table-fixed-assets'>
                <thead>
                    <tr>
                        <th colspan='5' class='text-center'>LISTA DE ACTIVOS FIJOS EN ". $objFAD["type"] ." </th>
                    </tr>
                    <tr>
                        <th>Codigo</th>
                        <th>Nombre</th>
                        <th>Ratio</th>
                        <th>Monto Corriente</th>
                        <th>Monto De Liquidacion</th>
                    </tr>
                </thead>
                <tbody>
    ";

    if ($objTMD) {
        foreach ($objTMD as $detail) {
            $html .= "
                    <tr>
                        <td>{$detail->fixedAssetCode}</td>
                        <td>{$detail->fixedAssetName}</td>
                        <td>{$detail->amountRatio}</td>
                        <td>{$detail->currentAmount}</td>
                        <td  class='text-right'>{$detail->settlementAmount}</td>
                    </tr>
            ";
        }
    }

    $html .= "
                </tbody>
            </table>
        </div>

        <div class='footer'>
            <p class='text-center'></p>
        </div>
    </body>
    </html>
    ";

    return $html;
}



function helper_reporteA4TarjetaFidelidad(
    $objCompany, 					/* company name, address */
    $objParameterLogo, 				/* company logo */
    $objTransactionMastser, 		/* transaction number, date, amount, note, reference */
    $objParameterTelefono, 			/* numero de telefono */
    $rucCompany 					/* codigo ruc */
) {
    $path 			= PATH_FILE_OF_APP_ROOT . '/img/fidelidad_background.jpg';
	$imagenOcupado 	= PATH_FILE_OF_APP_ROOT . "/img/fidelidad_ocupado.jpg";
	$imagenExtra   	= PATH_FILE_OF_APP_ROOT . "/img/fidelidad_extra.jpg";
	
	$type               = pathinfo($path, PATHINFO_EXTENSION);
	$data               = file_get_contents($path);
	$base64             = 'data:image/' . $type . ';base64,' . base64_encode($data);
	$cantidadCuadros    = $objTransactionMastser->amount;
	$cantidadOcupados   = $objTransactionMastser->tax1;

	

	$base64Ocupado = 'data:image/' . pathinfo($imagenOcupado, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($imagenOcupado));
	$base64Extra   = 'data:image/' . pathinfo($imagenExtra, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($imagenExtra));

	$html = '
	<!DOCTYPE html>
	<html lang="es">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>Tarjeta con Cuadros</title>
		<style>
			@page {
				size: 3.5in 2in;
				margin: 0;
			}

			/*
			body {
				display: flex;
				justify-content: center;
				align-items: center;
				height: 100vh;
				background: url("' . $base64 . '") no-repeat center center/cover;
				background-size: cover;
				margin: 0;
				background-size:81%;
			}
			*/
			
			body {
				display: flex;
				justify-content: center;
				align-items: center;
				height: 100vh;
				background: url("' . $base64 . '") no-repeat center center/cover;
				background-size: cover;
				margin: 0;
				background-size:81%;
				
			}

			.tabla-container {
				background: rgba(255, 255, 255, 0.8);
				padding: 1px;
				border-radius: 10px;
				box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
				display: flex;
				flex-direction: column;
				align-items: center;
				
				background: url("' . $base64 . '") no-repeat center center/cover;
			}

			table {
				border-collapse: collapse;
				margin: auto;
				width:100%;
				border-spacing: 0; 
			}

			td {
				width: 50px;
				height: 50px;
				text-align: center;
				border: none;
			}

			.ocupado {
				background: url("' . $base64Ocupado . '") no-repeat center center;
				background-size: cover;
				border: 0.0px solid black;
				background-size:81%;
			}

			.no-ocupado {
				/*background-color: lightblue;*/
				background-color: white;
				border: 0.0px solid black;
			}

			.extra {
				background: url("' . $base64Extra . '") no-repeat center center;
				background-size: cover;
				border: 0.0px solid black;
				background-size:81%;
			}
		</style>
	</head>
	<body>
		<div class="tabla-container">
			<table>';
				
				$cantidadCuadros = $objTransactionMastser->amount;
				$cantidadOcupados = $objTransactionMastser->tax1;
				
				$maxPorFila = 5;
				$filas = ceil(($cantidadCuadros + 1) / $maxPorFila);
				$cuadro = 0;
				
				for ($i = 0; $i < $filas; $i++) {
					$html .= "<tr>";
					for ($j = 0; $j < $maxPorFila; $j++) {
						if ($cuadro < $cantidadCuadros) {
							$clase = ($cuadro < $cantidadOcupados) ? 'ocupado' : 'no-ocupado';
							$html .= "<td class='$clase'></td>";
						} elseif ($cuadro == $cantidadCuadros) {
							$html .= "<td class='extra'></td>";
						} else {
							$html .= "<td></td>";
						}
						$cuadro++;
					}
					$html .= "</tr>";
				}
			
	$html .= '
			</table>
			<table style="width:100%;border-collapse: collapse;  border-spacing: 0; ">
				<tr>
					<td style="height:25px;text-align: left;">
					  '.$objTransactionMastser->reference1.'
					</td>
				</tr>
				<tr>
					<td style="height:25px;text-align: left;">
					  Cliente: '.$objTransactionMastser->numberPhone.'
					</td>
				</tr>
				<tr>
					<td style="height:25px;text-align: left;">
					  '.$objTransactionMastser->transactionNumber.' Ptn: '.ceil($objTransactionMastser->tax1).' / '.ceil($objTransactionMastser->amount).'
					</td>
				</tr>
			</table>
		</div>
	</body>
	</html>
	';

	return $html;
}

function helper_reporteA4Checkbook(
    $objTMCheckbook,    
    $objCheckbook,    
    $objTM,                
    $objCompany,                     
    $objParameterLogo,                 
    $objTransactionMastser,         
    $objCurrency,                     
    $objParameterTelefono,             
    $objUser,             
    $rucCompany                     
) {
    $path = PATH_FILE_OF_APP_ROOT . '/img/logos/' . $objParameterLogo->value;

    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);

    $html = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8' />
        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
        <style>
        @page {
			size: A4;
			margin: 2px;
		}
		body {
			font-family: Arial, sans-serif;
			font-size: 12px;
			color: #000;
		}
		.check {
			width: 96%;
			margin: 0 auto;
			border: 2px solid #000;
			padding: 5px 10px;
			position: relative;
		}
		.header {
			overflow: hidden;
			border-bottom: 1px solid #eee;
		}
		.header .left {	
			float: left;
			text-align: left;
		}
		.header .right {
			float: right;
			text-align: right;
		}
		.header img {
			max-width: 120px;
			display: inline-block;
			margin-bottom: 5px;
			margin-right: 5px;
		}
		.header h1 {
			font-size: 14px;
			margin: 8px 0 2px;
		}
		.header h2 {
			font-size: 11px;
			margin: 2px 0;
		}
		.title-row {
			width: 100%;
			margin-top: 5px;
			overflow: hidden;
		}
		.title-row .title {
			font-size: 14px;
			font-weight: bold;
			float: left;
		}
		.title-row .status {
			font-size: 14px;
			float: right;
		}
		.content {
			margin: 2px 0;
		}

		/* Layout con CSS 2.1 usando floats */
		.container {
			width: 100%;
			margin-top: 5px;
		}
		.row {
			overflow: hidden;
			width: 100%;
			margin-bottom: 5px;
		}
		.field-name {
			float: left;
			width: auto;
			padding: 5px;
			font-weight: bold;
		}
		.field-value {
			float: left;
			width: 41%;
			padding: 5px;
			position: relative;
		}
		.field-value span {
			display: block;
			border-bottom: 1px solid #000; /* Línea debajo del valor */
			padding-bottom: 2px; 
		}
		.clearfix::after {
			content: '';
			display: table;
			clear: both;
		}
			
        </style>
    </head>
    <body>
        <div class='check'>
            <div class='header clearfix'>
                <div class='left'>
                    <div class='title-row'>
                        <img src='{$base64}' alt='Company Logo'>
                        <div style='display:inline-block'>
                            <h1>{$objCompany->name}</h1>
                            <h2>RUC: {$rucCompany}</h2>
                            <h2>Teléfono: {$objParameterTelefono->value}</h2>
                        </div>
                    </div>
                </div>
            </div>

			<div class='title-row clearfix' style='border-bottom: 1px solid #eee'>
				<div class='title'>{$objTMCheckbook["type"]} {$objCheckbook->name}</div>
				<div class='status'>{$objTMCheckbook["status"]}</div>
			</div>

            <div class='content'>
				<div class='container'>
					<div class='row clearfix'>
						<div class='field-name'><span>Número de Documento:</span></div>
						<div class='field-value'><span>{$objTM->transactionNumber}</span></div>
						<div class='field-name'><span>Fecha de Emisión:</span></div>
						<div class='field-value'><span>" . (new \DateTime($objTransactionMastser->transactionOn))->format("Y-m-d") ."</span></div>
					</div>
					<div class='row clearfix'>
						<div class='field-name'><span>Numero de Chequera:</span></div>
						<div class='field-value'><span>". $objCheckbook->chequeNumber ."</span></div>
						<div class='field-name'><span>Numero de Cheque:</span></div>
						<div class='field-value'><span>". (!empty($objTM->numberPhone) ? $objTM->numberPhone : "No disponible") ."</span></div>
					</div>
					<div class='row clearfix'>
						<div class='field-name'>Pagar A:</div>
						<div class='field-value'><span>{$objTM->reference4}</span></div>
						<div class='field-name'>Monto Total:</div>
						<div class='field-value'><span>". $objCurrency->simbol ." ".$objTM->amount."</span></div>
					</div>
				</div>
            </div>
        </div>
    </body>
    </html>
    ";

    return $html;
}


function helper_reporteA4ProductionOrder(
    $objProductionOrder,						
    $objCompany, 					
    $objParameterTelefono, 			
    $objParameterLogo, 				
    $rucCompany, 	
	$objTM,				
    $objWorkflowStage, 		
    $objTMD, 			
	$objCurrency,		
    $objRequestEmployeeName,
	$objSenderEmployeeName 			
) {
    $path = PATH_FILE_OF_APP_ROOT . '/img/logos/' . $objParameterLogo->value;

    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
    $numberDocument = str_replace("FAC", "SERIE \"A\" RECIBO No ", $objTM->transactionNumber);

	$html = "
	<!DOCTYPE html>
	<html lang='en'>
	<head>
		<meta charset='UTF-8' />
		<meta name='viewport' content='width=device-width, initial-scale=1.0' />
		<style>
			@page {
				size: A4;
				margin: 25px;
			}
			body {
				font-family: Arial, sans-serif;
				font-size: 12px;
				color: #000;
			}
			.header, .footer {
				text-align: center;
				margin-bottom: 20px;
			}
			.header img {
				max-width: 200px;
			}
			.header h1 {
				font-size: 18px;
				margin: 5px 0;
			}
			.header h2 {
				font-size: 14px;
				margin: 5px 0;
			}
			.content {
				margin: 20px 0;
			}
			.content table {
				width: 100%;
				border-collapse: collapse;
				margin-bottom: 20px;
				border: 1px solid #000;
			}
			.content table td {
				padding: 8px;
				border-right: 1px solid #000;
			}
			.content table td:last-child {
				border-right: none;
			}
			.content table tr:last-child td {
				border-bottom: none;
			}
			.content table th {
				padding: 8px;
				border: 1px solid #000;
				background-color: #f2f2f2;
			}
			.footer {
				font-size: 10px;
				margin-top: 20px;
			}
			.text-center {
				text-align: center;
			}
			.text-right {
				text-align: right;
			}
			.text-left {
				text-align: left;
			}
			.bold {
				font-weight: bold;
			}
			.col-30 {
				width: 30%;
			}
			.col-70 {
				width: 70%;
			}
			.col-60 {
				width: 60% !important;
			}
			.col-40 {
				width: 40% !important;
			}
		</style>
	</head>
	<body>
		<div class='header'>
			<img src='{$base64}' alt='Company Logo'>
			<h1>{$objCompany->name}</h1>
			<h2>RUC: {$rucCompany}</h2>
			<h2>Teléfono: {$objParameterTelefono->value}</h2>
			<h2>Dirección: {$objCompany->address}</h2>
		</div>

		<div class='content'>
			<!-- Transaction Info Table -->
			<table>
				<thead>
					<tr>
						<th class='text-left col-30 style='border-right:none'> ORDEN DE PRODUCCION</th>
						<th class='text-right col-70 style='border-left:none'>". $objWorkflowStage ."</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td class='bold'>Fecha:</td>
						<td>". explode(" ", $objTM->transactionOn)[0] ."</td>
					</tr>
					<tr>
						<td class='bold'>Orden de Produccion:</td>
						<td>". $objTM->transactionNumber ."</td>
					</tr>
					<tr>
						<td class='bold'>Solicitado Por:</td>
						<td>". $objRequestEmployeeName ."</td>
					</tr>
					<tr>
						<td class='bold'>Elaborado Por:</td>
						<td>". $objSenderEmployeeName ."</td>
					</tr>
					<tr>
						<td class='bold'>Monto Total:</td>
						<td>".$objCurrency->simbol . " " . $objTM->amount ."</td>
					</tr>
					<tr>
						<td class='bold'>Referencia 1:</td>
						<td>". $objTM->reference1 ."</td>
					</tr>
					<tr>
						<td class='bold'>Referencia 2:</td>
						<td>". $objTM->reference2 ."</td>
					</tr>
					<tr>
						<td class='bold'>Referencia 3:</td>
						<td>". $objTM->reference3 ."</td>
					</tr>
					<tr>
						<td class='bold'>Comentario:</td>
						<td>". $objTM->note ."</td>
					</tr>
				</tbody>
			</table>

			<!-- Input Items Table -->
			<table>
				<thead>
					<tr>
						<th colspan='7'>Insumos</th>
					</tr>
					<tr>
						<th>Código</th>
						<th>Nombre</th>
						<th>Cantidad</th>
						<th>Costo Unitario</th>
						<th>Costo Total</th>
						<th>Almacén Origen</th>
						<th>Producto Destino</th>
					</tr>
				</thead>
				<tbody>";
					if ($objTMD) {
						foreach ($objTMD as $detail) {
							if ($detail->itemWarehouseSourceID != null) {
								$html .= "
								<tr>
									<td>{$detail->itemNumber}</td>
									<td>{$detail->itemName}</td>
									<td class='text-right'>{$detail->itemQuantity}</td>
									<td class='text-right'>{$detail->itemUnitaryCost}</td>
									<td class='text-right'>{$detail->itemTotalCost}</td>
									<td>{$detail->itemWarehouseSource}</td>
									<td>". $detail->itemDestinationNumber . " | " . $detail->itemDestinationName ."</td>
								</tr>
								";
							}
						}
					}
			$html .="	</tbody>
			</table>

			<!-- Output Items Table -->
			<table>
				<thead>
					<tr>
						<th colspan='6'>Productos Finales</th>
					</tr>
					<tr>
						<th>Código</th>
						<th>Nombre</th>
						<th>Cantidad</th>
						<th>Costo Unitario</th>
						<th>Costo Total</th>
						<th>Almacén Destino</th>
					</tr>
				</thead>
				<tbody>";
					if ($objTMD) {
						foreach ($objTMD as $detail) {
							if ($detail->itemWarehouseTargetID != null) {
								$html .= "
								<tr>
									<td>{$detail->itemNumber}</td>
									<td>{$detail->itemName}</td>
									<td class='text-right'>{$detail->itemQuantity}</td>
									<td class='text-right'>{$detail->itemUnitaryCost}</td>
									<td class='text-right'>{$detail->itemTotalCost}</td>
									<td>{$detail->itemWarehouseTarget}</td>
								</tr>
								";
							}
						}
					}
				$html .="	</tbody>

				</tbody>
			</table>
		</div>

		<div class='footer'>
			<p class='text-center'>Este documento es generado automáticamente.</p>
		</div>
	</body>
	</html>
	";

    return $html;
}


function helper_reporteGeneralCreateTableGroupBy($objDetail,$configColumn,$widht,$titulo = NULL,$backgournd = NULL,$color = NULL){
		
	//iniciarlizar columnas
	$cantidadColumnas 		= 0;
	$resultado["columnas"] 	= 0;
	$resultado["width"] 	= 0;
	$resultado["table"] 	= "";
	$backgournd 			= $backgournd == NULL ? "00628e": $backgournd;
	$color 					= $color == NULL ? "white": $color;
	$idTable				= "MyTable";
	$filtrarRegistroOnLine	= !helper_reporteGeneralModoPdf();	//filtros por defecto, salvo en PDF
	$primeraColumna			= is_array($configColumn) ? reset($configColumn) : false;
	$estiloFila				= (is_array($primeraColumna) && array_key_exists("EstiloFila",$primeraColumna)) ? (string)$primeraColumna["EstiloFila"] : "";	//Estilo de cada <tr> del tbody (ej. alto de fila)
	$atributoFila			= $estiloFila != "" ? " style='".htmlspecialchars($estiloFila, ENT_QUOTES)."'" : "";
	$ultimoRegistro			= NULL;
			
	foreach($configColumn as $key => $value){
		$cantidadColumnas = $cantidadColumnas + 1;
		$configColumn[$key]["Titulo"] 					= helper_reporteGeneralTituloMayuscula(array_key_exists("Titulo",$value) ? $value["Titulo"] : "") ;
		$configColumn[$key]["TituloFoot"] 				= helper_reporteGeneralTituloMayuscula(array_key_exists("TituloFoot",$value) ? $value["TituloFoot"] : "") ;
		$configColumn[$key]["FiledSouce"] 				= array_key_exists("FiledSouce",$value) ? $value["FiledSouce"] : "" ;
		$configColumn[$key]["Colspan"] 					= array_key_exists("Colspan",$value) ? $value["Colspan"] : "1" ;
		$configColumn[$key]["Style"] 					= array_key_exists("Style",$value) ? $value["Style"] : "" ;		
		$configColumn[$key]["Formato"] 					= array_key_exists("Formato",$value) ? $value["Formato"] : "" ;
		$configColumn[$key]["Total"] 					= array_key_exists("Total",$value) ? $value["Total"] : False ;
		$configColumn[$key]["Alineacion"] 				= array_key_exists("Alineacion",$value) ? $value["Alineacion"] : ($configColumn[$key]["Formato"] == "Number" ? "Right" : "Left") ;	//Explicita gana; si no: Number a la derecha
		$configColumn[$key]["NoExportar"] 				= array_key_exists("NoExportar",$value) ? (bool)$value["NoExportar"] : False ;	//true: clase pr-noexport (no se imprime ni exporta)
		$configColumn[$key]["TotalValor"] 				= array_key_exists("TotalValor",$value) ? $value["TotalValor"] : 0 ;
		$configColumn[$key]["CantidadRegistro"]			= array_key_exists("CantidadRegistro",$value) ? $value["CantidadRegistro"] : 0 ;
		$configColumn[$key]["FiledSoucePrefix"] 		= array_key_exists("FiledSoucePrefix",$value) ? $value["FiledSoucePrefix"] : "" ;
		$configColumn[$key]["Width"] 					= array_key_exists("Width",$value) ? $value["Width"] : "auto" ;
		$configColumn[$key]["AutoIncrement"] 			= array_key_exists("AutoIncrement",$value) ? $value["AutoIncrement"] : False ;
		$configColumn[$key]["IsUrl"] 					= array_key_exists("IsUrl",$value) ? $value["IsUrl"] : False ;
		$configColumn[$key]["FiledSouceUrl"] 			= array_key_exists("FiledSouceUrl",$value) ? $value["FiledSouceUrl"] : "" ;
		$configColumn[$key]["Url"] 						= array_key_exists("Url",$value) ? $value["Url"] : "" ;
		$configColumn[$key]["FiledSoucePrefixCustom"] 	= array_key_exists("FiledSoucePrefixCustom",$value) ? $value["FiledSoucePrefixCustom"] : "" ;
		$configColumn[$key]["Promedio"] 				= array_key_exists("Promedio",$value) ? $value["Promedio"] : False ;
		$idTable										= array_key_exists("IdTable",$value) ? $value["IdTable"] : $idTable ;
		//Filtro en linea activo por defecto: solo se apaga si alguna columna trae FiltrarRegistroOnLine = false
		$filtrarRegistroOnLine							= (array_key_exists("FiltrarRegistroOnLine",$value) && $value["FiltrarRegistroOnLine"] == false) ? false : $filtrarRegistroOnLine;
	}
		
	$widthTemporal = 0;
	$table  = "";
	$table2 = "";
	$table3 = "";
	
	//Armar encabezado
	foreach($configColumn as $key => $value ){
		$widthTemporal 	= $widthTemporal + (float)str_replace("px","",$value['Width']);	//"auto" u otro valor no numerico suma 0
		
		if($value['Colspan'] != "0" )
		$table2 		= $table2.'<th nowrap style="text-overflow:ellipsis;overflow:hidden;white-space:nowrap;text-align:left;width:'.$value['Width'].'" colspan="'.$value['Colspan'].'" class="border'.($value['NoExportar'] ? ' pr-noexport' : '').'"  >'.$value['Titulo'].'</th>';
	
	}
	$widthTemporal = $widthTemporal > 0 ? $widthTemporal."px" : "100%";	//todas las columnas sin ancho en px: la tabla ocupa el ancho disponible
		
	//data-index = posicion de la celda <td> que se dibuja en cada fila del tbody
	//(las columnas con Colspan 0 no se dibujan y una columna con Colspan > 1 es un solo td)
	$couterIndexColumn = 0;
	foreach($configColumn as $key => $value ){
		if($value['Colspan'] != "0" )
		{
			$table3 =
			$table3.
			'<th nowrap style="text-overflow:ellipsis;overflow:hidden;white-space:nowrap;text-align:left;width:'.$value['Width'].'" colspan="'.$value['Colspan'].'" class="border'.($value['NoExportar'] ? ' pr-noexport' : '').'"  >
				<input class="pr-filter" autocomplete="off" style="width:80px;height: 10px;margin-top: 5px;margin-bottom: 5px;"  type="text" placeholder="Filtrar" data-index="'.$couterIndexColumn.'" />
			</th>';
			$couterIndexColumn++;
		}
	}
	
	//Armar titulo
	$table1 =  
	'<table id="'.$idTable.'" class="pr-table" style="
			width:'.$widthTemporal.';order-spacing: 10px; table-layout: fixed;
		" >
			<thead>
				';
					
				if($titulo != "" && $titulo != NULL){
					$table1 = $table1."
						<tr style='background-color:#".$backgournd.";color:".$color.";'>
							<th colspan='".$cantidadColumnas."' >".helper_reporteGeneralTituloMayuscula($titulo)."</th>
						</tr>
					";
				};
				
	//Unir Titulo y encabezado de la tabla
	$table =  	$table.
				$table1.
				'<tr class="pr-thead-row" style="background-color:#'.$backgournd.';color:'.$color.';">'.
				$table2.
				'</tr>'.
				
				(
					$filtrarRegistroOnLine == true ? 
					(
					'<tr class="pr-filter-row pr-noexport" style="background-color:#'.$backgournd.';color:'.$color.';">'.
					$table3.
					'</tr>'
					)
					: 
					""
				)
				
				;
		
	//Fin de encabezado
	$table =  $table.'
			</tr>				
		</thead>				
		<tbody>
		';
		
	
		
	//Si no hay datos	
	if(!$objDetail){
		//Resultado;
		$resultado["columnas"] 	= $cantidadColumnas;
		$resultado["width"] 	= $widthTemporal;
		$resultado["table"] 	= 0;
		
		return $resultado;
	}
	
	
	//Armar cuerpo
	$autoIncrementValue 	= 0;
	$counterRow				= 0;
	$vendorsFirsts          = "";

	if($objDetail)
	foreach($objDetail as $i){
		$autoIncrementValue++;
		$counterRow++;
		$ultimoRegistro = $i;
		$table = $table. "<tr".$atributoFila.">";
				
		foreach($configColumn as $key => $value ){
						
			if($value['Colspan'] != "0")
			{							
					//Codigo Original:
					//Celda numerica: clase pr-num y data-num con el valor puro (sin comas ni prefijos) para exportar a Excel
					$tdClass 	= "border";
					$tdDataNum 	= "";
					if($value["Formato"] == "Number"){
						$valorPuro 	= $value["FiledSouce"] == "" ? "" : $i[$value["FiledSouce"]];
						$tdClass 	= "border pr-num";
						$tdDataNum 	= " data-num='".number_format((float)$valorPuro,2,'.','')."'";
					}
					$table = $table. "<td nowrap style='text-overflow:ellipsis;overflow:hidden;white-space:nowrap;text-align:".$value["Alineacion"].";".$value["Style"]." ' colspan='".$value['Colspan']."'  class='".$tdClass.($value["NoExportar"] ? " pr-noexport" : "")."'".$tdDataNum.">";										
					$valueField 			= $value["FiledSouce"] == "" ? "" : ($i[$value["FiledSouce"] ] );
					//$valueField 			= $value["FiledSouce"] == "" ? "" : ($i[$value["FiledSouce"] ]." - ".$autoIncrementValue++ );
					$tipoData				= array_key_exists("Formato",$value) ? $value["Formato"] : "" ;
					$sumaryzar				= array_key_exists("Total",$value) ? $value["Total"] : False ; 
					$prefix					= array_key_exists("FiledSoucePrefix",$value) ? $value["FiledSoucePrefix"] : "" ;
					$FiledSoucePrefixCustom	= array_key_exists("FiledSoucePrefixCustom",$value) ? $value["FiledSoucePrefixCustom"] : "" ;										
					$autoIncrement			= array_key_exists("AutoIncrement",$value) ? $value["AutoIncrement"] : False ;
					$Promedio				= array_key_exists("Promedio",$value) ? $value["Promedio"] : False ;					
					$IsUrl					= array_key_exists("IsUrl",$value) ? $value["IsUrl"] : False ;					
					$Url					= array_key_exists("Url",$value) ? $value["Url"] : "" ;	
					$FiledSouceUrl			= array_key_exists("FiledSouceUrl",$value) ? $value["FiledSouceUrl"] : "" ;											
					$valueFieldPrefixValue 	= "";
					$valueFieldUrlValue 	= "";
					
					if($prefix != "")
					$valueFieldPrefixValue 	= ($i[$value["FiledSoucePrefix"] ]);
				
					if($FiledSouceUrl != "")
					$valueFieldUrlValue 	= ($i[$value["FiledSouceUrl"] ]);
										
					//Formato al valor
					if($tipoData == "Number"){																
						$valueField = number_format((float)$valueField,2,'.',',');					
					}
					else if($tipoData == "Date"){
						$valueField = (date_format(date_create($valueField),"Y-m-d"));
						$valueField = str_replace("-0001-11-30","0001-11-30",$valueField);
					}
					else if($tipoData == "DateTime"){
						$valueField = (date_format(date_create($valueField),"Y-m-d H:i A"));
						$valueField = str_replace("-0001-11-30","0001-11-30",$valueField);
					}
					
					//Sumaryzar datos
					if($sumaryzar){
						$configColumn[$key]["TotalValor"] 		= $value["TotalValor"] + str_replace(",","",$valueField);
						$configColumn[$key]["CantidadRegistro"] = $counterRow;						
					}
					if($Promedio){
						$configColumn[$key]["TotalValor"] = $value["TotalValor"] + str_replace(",","",$valueField);
						$configColumn[$key]["CantidadRegistro"] = $counterRow;
					}
					
					//Prefix					
					if($prefix != ""){						
						$valueField 			= $valueFieldPrefixValue." ".$valueField;
					}
					
					if($FiledSoucePrefixCustom != ""){
						$valueField 			= $FiledSoucePrefixCustom." ".$valueField;
					}
					
					if($autoIncrement){
						$valueField = $autoIncrementValue;
					}
					
					if($IsUrl){
						$valueField = "<a href='".$Url.$valueFieldUrlValue."' >".$valueField."</a>";
					}
															
				$table		= $table. $valueField;
				$table = $table. "</td>";											
			}
			
		}
		$table = $table. "</tr>";			
	}
		
	//Armar Pie de Tabla
	$table = $table.'</tbody>';
	
	$table = $table.'<tfoot class="pr-tfoot"><tr>';
			
				foreach($configColumn as $key => $value ){
					
					if($value['Colspan'] != "0" )
					{
						//Prefijo del pie tomado del ultimo registro dibujado (sin depender de la variable del foreach)
						$prefix		= $value["FiledSoucePrefix"] ;
						$prefijoPie	= ($prefix != "" && is_array($ultimoRegistro) && array_key_exists($prefix,$ultimoRegistro)) ? $ultimoRegistro[$prefix] : "";

						//data-pr-*: posme-report.js convierte el pie en un combo que recalcula con las filas filtradas (igual que CreateTable)
						$table = $table.'<th nowrap style="text-align:'.$value['Alineacion'].'" colspan="'.$value['Colspan'].'" class="border'.($value['NoExportar'] ? ' pr-noexport' : '').'" '.helper_reporteGeneralCreatePieAtributos($value,$prefijoPie).' >';
							$table = $table.helper_reporteGeneralCreatePieCelda($value,$counterRow,$prefijoPie);
						$table = $table.'</th>';
					}
				}
				
	$table = $table.'</tr></tfoot>';	
	$table = $table.'</table>';
		
	
	//Resultado;
	$resultado["columnas"] 		= $cantidadColumnas;
	$resultado["width"] 		= $widthTemporal;
	$resultado["table"] 		= $table;
	$resultado["configColumn"] 	= $configColumn;
	
	return $resultado;
}

function helper_reporteGeneralCreateTableGroupByVendors($objDetail,$configColumn,$widht,$titulo = NULL,$backgournd = NULL,$color = NULL)
{
	
	$lastEmployerName 		= null;
	$htmlFinal 				= "";
	$subtotalAmountConIva 	= 0;
	$totalAmountConIva 		= 0;
	if ($objDetail) 
	{
		foreach ($objDetail as $i) 
		{
			// Detectar cambio de employerName
			if ($lastEmployerName !== $i['employerName']) {
				// Si no es el primero, cerrar la tabla anterior y mostrar subtotal
				if ($lastEmployerName !== null) {
					// Subtotal row
					$table 		.= "<tr><td colspan='2' style='text-align:right;font-weight:bold;'>SUBTOTAL:</td><td class='pr-num' data-num='" . number_format((float)$subtotalAmountConIva, 2, '.', '') . "' style='text-align:right;font-weight:bold;'>"
								. number_format($subtotalAmountConIva, 2, '.', ',') . "</td></tr>";
					$table 		.= "</tbody></table>";
					$htmlFinal 	.= $table;
				}

				// Nueva tabla para el nuevo employerName
				$table = "<h3> DOCTOR: " . htmlspecialchars($i['employerName']) . "</h3>";
				$table .= "<table class='border pr-table' style='width:100%;margin-bottom:10px;'>
				<thead>
					<tr class='pr-thead-row'>
					<th style='font-weight:bold; text-align:left;'>NUMERO FACTURA</th>
					<th style='font-weight:bold; text-align:left;'>CLIENTE</th>
					<th style='font-weight:bold; text-align:right;'>MONTO</th>
					</tr>
				</thead>
				<tbody>";

				$subtotalAmountConIva 	= 0;
				$lastEmployerName 		= $i['employerName'];
			}

			// Fila de detalle transactionNumber
			$table .= "<tr>";
			$table .= "<td>" . htmlspecialchars($i['transactionNumber']) . "</td>";
			$table .= "<td>" . htmlspecialchars($i['legalName']) . "</td>";
			$table .= "<td class='pr-num' data-num='" . number_format((float)$i['amountConIva'], 2, '.', '') . "' style='text-align:right;'>" . number_format($i['amountConIva'], 2, '.', ',') . "</td>";
			$table .= "</tr>";

			// Sumar al subtotal
			$subtotalAmountConIva 	+= floatval($i['amountConIva']);
			$totalAmountConIva 		+= floatval($i['amountConIva']);
		}

		// Cerrar la última tabla y mostrar subtotal
		if ($lastEmployerName !== null) {
			
			$table 	.= "<tr><td colspan='2' style='text-align:right;font-weight:bold;'>SUBTOTAL:</td><td class='pr-num' data-num='" . number_format((float)$subtotalAmountConIva, 2, '.', '') . "' style='text-align:right;font-weight:bold;'>"
					. number_format($subtotalAmountConIva, 2, '.', ',') . "</td></tr>";
			
			$table 	.= "<tr><td colspan='2' style='text-align:right;font-weight:bold;'>TOTAL:</td><td class='pr-num' data-num='" . number_format((float)$totalAmountConIva, 2, '.', '') . "' style='text-align:right;font-weight:bold;'>"
					.number_format($totalAmountConIva, 2, '.', ',') . "</td></tr>";

			$table 		.= "</tbody></table>";
			$htmlFinal 	.= $table;
		}
	}

	$resultado["table"] 		= $htmlFinal;
	$resultado["columnas"] 	= 3;		//Numero Factura, Cliente, Monto: lo usan el encabezado y la firma
	$resultado["width"] 		= "100%";
	return $resultado;

}

function helper_reporte80mmInventoryInputGenerico(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTM,
    $objWorkflowStatusName,
    $objTMD,
    $objWarehouse
): string
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    // Crear un objeto DateTime a partir de la cadena
    $createdOn = new DateTime($objTM->createdOn);
    $fecha 	= $createdOn->format('Y-m-d');
    $hora 	= $createdOn->format('H:i A');
	
    $html    = "";
    $html    = "
                    <!DOCTYPE html>
                    <html lang='en'>
                    <title>$titulo</title>
                    <head>
                        <meta charset='UTF-8' />
                        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                        <style>
                        @page {       
                            size: 3.15in 15in;                  
                            margin-top:0px;
                            margin-left:5px;
                            margin-right:5px;
                        }
                        table{
                            font-size: small; /*x-small; small; medium ;  large ; x-large; xx-large; */
                            font-weight: bold;
                            font-family: Consolas, monaco, monospace;
                        }
                        th, td {
                            text-align: left;
                        }
                        th {
                            background-color: #f2f2f2;
                        }
                        .firma {
                            text-align: center;
                            padding-top: 20px;
                        }
                        </style>
                    </head>
                    
                    <body>
                    
                        <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            ".($objCompany->name)."
                            </td>
                        </tr>    
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            ".($objCompany->address)."
                            </td>
                        </tr>  
						      
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                            <td colspan='3' style='text-align:center'>
								Otras entrada de inventario
                            </td>
                        </tr>
						
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTM->transactionNumber)."
                            </td>
                        </tr>
                                
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						<tr style='text-align:center'>
                            <td>Fecha</td>
                            <td>".explode(" ",$objTM->createdOn)[0]."</td>
                        </tr>
						
                       
                        <tr style='text-align:center'>
                            <td>Estado</td>
                            <td>".$objWorkflowStatusName."</td>
                        </tr>
						
						<tr style='text-align:center'>
                            <td>Bodega</td>
                            <td colspan='2' >".$objWarehouse->name."</td>
                        </tr>
												
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>Descripcion</td>
                        </tr>
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>".$objTM->note."</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						<tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>Detalle</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						";
						
			
			foreach($objTMD as $item)
			{
				$html = $html."
					<tr>
					  <td colspan='3' style='text-align:left' >
						*".$item->itemName."
					  </td>
					</tr>
					<tr>
					  <td colspan='3' style='text-align:left' >
						unidades # ".round($item->quantity,2)."
					  </td>
					</tr>
				";
			}
						
			$html = $html."
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <div class='firma'>
                                    <p>________________________</p>
                                    <p>FIRMA</p>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                            </td>
                        </tr>
                        </table>
                    </body>
                                
                    </html>
            ";


    return $html;
}

function helper_reporte80mmInventoryOutputGenerico(
    $titulo,
    $objCompany,
    $objParameterLogo,
    $objTM,
    $objWorkflowStatusName,
    $objTMD,
    $objWarehouse
): string
{
    $path    = PATH_FILE_OF_APP_ROOT.'/img/logos/direct-ticket-'.$objParameterLogo->value;

    $type    = pathinfo($path, PATHINFO_EXTENSION);
    $data    = file_get_contents($path);
    $base64  = 'data:image/' . $type . ';base64,' . base64_encode($data);
    // Crear un objeto DateTime a partir de la cadena
    $createdOn = new DateTime($objTM->createdOn);
    $fecha 	= $createdOn->format('Y-m-d');
    $hora 	= $createdOn->format('H:i A');
	
    $html    = "";
    $html    = "
                    <!DOCTYPE html>
                    <html lang='en'>
                    <title>$titulo</title>
                    <head>
                        <meta charset='UTF-8' />
                        <meta name='viewport' content='width=device-width, initial-scale=1.0' />
                        <style>
                        @page {       
                            size: 3.15in 15in;                  
                            margin-top:0px;
                            margin-left:5px;
                            margin-right:5px;
                        }
                        table{
                            font-size: small; /*x-small; small; medium ;  large ; x-large; xx-large; */
                            font-weight: bold;
                            font-family: Consolas, monaco, monospace;
                        }
                        th, td {
                            text-align: left;
                        }
                        th {
                            background-color: #f2f2f2;
                        }
                        .firma {
                            text-align: center;
                            padding-top: 20px;
                        }
                        </style>
                    </head>
                    
                    <body>
                    
                        <table style='width:100%'>
                        <tr>
                          <td colspan='3' style='text-align:center'>
                            <img  src='".$base64."' width='110'  >
                          </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            ".($objCompany->name)."
                            </td>
                        </tr>    
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            ".($objCompany->address)."
                            </td>
                        </tr>  
						        
								
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                            <td colspan='3' style='text-align:center'>
								Otras salidas de inventario
                            </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center'>
                            # ".strtoupper($objTM->transactionNumber)."
                            </td>
                        </tr>
                                
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						<tr style='text-align:center'>
                            <td>Fecha</td>
                            <td>".explode(" ",$objTM->createdOn)[0]."</td>
                        </tr>
						
                       
                        <tr style='text-align:center'>
                            <td>Estado</td>
                            <td>".$objWorkflowStatusName."</td>
                        </tr>
						
						<tr style='text-align:center'>
                            <td>Bodega</td>
                            <td colspan='2' >".$objWarehouse->name."</td>
                        </tr>
												
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>Descripcion</td>
                        </tr>
                        <tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>".$objTM->note."</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						<tr style='text-align:center'>
                            <td colspan='3' style='text-align: center'>Detalle</td>
                        </tr>
						
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						
						";
						
			
			$total = 0;
			foreach($objTMD as $item)
			{
				$total = $total + $item->cost;
				$html = $html."
					<tr>
					  <td colspan='3' style='text-align:left' >
						*".$item->itemName."
					  </td>
					</tr>
					<tr>
					  <td colspan='1' style='text-align:left' >
						".number_format($item->quantity,2)." qyt.
					  </td>
					  <td colspan='1' style='text-align:left' >
						$ ".number_format($item->unitaryCost,2)."
					  </td>
					  <td colspan='1' style='text-align:left' >
						$ ".number_format($item->cost,2)."
					  </td>
					</tr>
				";
			}
						
			$html = $html."
						<tr>
                          <td colspan='3' style='text-align:center' >
                            &nbsp;
                          </td>
                        </tr>
						<tr>
                          <td colspan='2' style='text-align:left' >
                            Total
                          </td>
                          <td colspan='1' style='text-align:left' >
                            $ ".number_format($total,2)."
                          </td>
                        </tr>
						
                        <tr>
                            <td colspan='3' style='text-align:center'>
                                <div class='firma'>
                                    <p>________________________</p>
                                    <p>FIRMA</p>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan='3' style='text-align:center' >
                            posMe PRO Premium 3.1
                            </td>
                        </tr>
                        </table>
                    </body>
                                
                    </html>
            ";


    return $html;
}

?>
