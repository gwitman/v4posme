<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<title><?php echo $objFirmaEncription; ?></title>
		<meta name="viewport" 			content="width=device-width, initial-scale=1.0">
		<meta name="application-name" 	content="dsemp" /> 
		
		<?php 
		echo helper_reporteGeneralCreateStyle();
		?>
		
	</head>
	<body style="font-family:monospace;font-size:smaller;margin:0px 0px 0px 0px"> 
		
		
		
		<?php
		
		$configColumn["0"]["IdTable"] 				= "myReport";		
		
		
		if($objCompany->type == "globalpro")
		$configColumn["0"]["FiltrarRegistroOnLine"] = False;	
		else
		$configColumn["0"]["FiltrarRegistroOnLine"] = True;	
		
		$configColumn["0"]["Titulo"] 		= "Factura";	
		$configColumn["1"]["Titulo"] 		= "Tipo";		
		$configColumn["2"]["Titulo"] 		= "Fecha";		
		$configColumn["3"]["Titulo"] 		= "Cod Cliente";		
		$configColumn["4"]["Titulo"] 		= "Cliente";		
		$configColumn["5"]["Titulo"] 		= "Precio unitario";
		$configColumn["6"]["Titulo"] 		= "Cantidad";
		$configColumn["19"]["Titulo"] 		= "DESCUENTO TOTAL<br/><span style='font-size:smaller;font-weight:normal'>Descuento x Cantidad</span>";
		$configColumn["21"]["Titulo"] 		= "Descuento %<br/><span style='font-size:smaller;font-weight:normal'>Descuento / Sub Total x 100</span>";
		$configColumn["7"]["Titulo"] 		= "Costo unitario";
		$configColumn["8"]["Titulo"] 		= "Costo Total";		
		$configColumn["9"]["Titulo"] 		= "Sub Total<br/><span style='font-size:smaller;font-weight:normal'>Cantidad x Precio unitario</span>";
		$configColumn["20"]["Titulo"] 		= "Total<br/><span style='font-size:smaller;font-weight:normal'>Sub Total - Descuento Total</span>";
		$configColumn["10"]["Titulo"] 		= "Utilidad<br/><span style='font-size:smaller;font-weight:normal'>Total - Costo Total</span>";
		$configColumn["11"]["Titulo"] 		= "Utilidad %<br/><span style='font-size:smaller;font-weight:normal'>Utilidad / Costo Total x 100</span>";
		$configColumn["12"]["Titulo"] 		= $labelCodigoProducto;
		$configColumn["13"]["Titulo"] 		= "Producto";
		$configColumn["14"]["Titulo"] 		= "Categoria";
		$configColumn["15"]["Titulo"] 		= "Vendedor";
		$configColumn["16"]["Titulo"] 		= "IVA";
		$configColumn["17"]["Titulo"] 		= "Precio Con Iva<br/><span style='font-size:smaller;font-weight:normal'>Sub Total + IVA</span>";
		$configColumn["18"]["Titulo"] 		= "Comision";

		$configColumn["0"]["FiledSouce"] 		= "transactionNumber";		
		$configColumn["1"]["FiledSouce"] 		= "tipo";		
		$configColumn["2"]["FiledSouce"] 		= "transactionOn";		
		$configColumn["3"]["FiledSouce"] 		= "customerNumber";		
		$configColumn["4"]["FiledSouce"] 		= "legalName";		
		$configColumn["5"]["FiledSouce"] 		= "unitaryPrice";
		$configColumn["6"]["FiledSouce"] 		= "quantity";
		$configColumn["19"]["FiledSouce"] 		= "discount";
		$configColumn["21"]["FiledSouce"] 		= "discountPorcentual";
		$configColumn["7"]["FiledSouce"] 		= "unitaryCost";
		$configColumn["8"]["FiledSouce"] 		= "cost";
		$configColumn["9"]["FiledSouce"] 		= "amount";
		$configColumn["20"]["FiledSouce"] 		= "amountConDescuento";
		$configColumn["10"]["FiledSouce"] 		= "utilidad";
		$configColumn["11"]["FiledSouce"] 		= "utilidad_porcentual";
		$configColumn["12"]["FiledSouce"] 		= $fieldCodigoProducto;
		$configColumn["13"]["FiledSouce"] 		= "itemName";	
		$configColumn["14"]["FiledSouce"] 		= "nameCategory";
		$configColumn["15"]["FiledSouce"] 		= "employerName";
		$configColumn["16"]["FiledSouce"] 		= "ivaTotal";
		$configColumn["17"]["FiledSouce"] 		= "amountConIva";
		$configColumn["18"]["FiledSouce"] 		= "amountCommision";
		
		$configColumn["0"]["Formato"] 		= "";		
		$configColumn["1"]["Formato"] 		= "";		
		$configColumn["2"]["Formato"] 		= "Date";		
		$configColumn["3"]["Formato"] 		= "";		
		$configColumn["4"]["Formato"] 		= "";		
		$configColumn["5"]["Formato"] 		= "Number";
		$configColumn["6"]["Formato"] 		= "Number";
		$configColumn["19"]["Formato"] 		= "Number";
		$configColumn["21"]["Formato"] 		= "Number";
		$configColumn["7"]["Formato"] 		= "Number";
		$configColumn["8"]["Formato"] 		= "Number";
		$configColumn["9"]["Formato"] 		= "Number";
		$configColumn["20"]["Formato"] 		= "Number";
		$configColumn["10"]["Formato"] 		= "Number";
		$configColumn["11"]["Formato"] 		= "Number";
		$configColumn["12"]["Formato"] 		= "";
		$configColumn["13"]["Formato"] 		= "";	
		$configColumn["14"]["Formato"] 		= "";	
		$configColumn["15"]["Formato"] 		= "";
		$configColumn["16"]["Formato"] 		= "Number";
		$configColumn["17"]["Formato"] 		= "Number";
		$configColumn["18"]["Formato"] 		= "Number";

		//Simbolo de moneda en las columnas de montos (solo visual; data-num conserva el valor puro para Excel)
		$simboloMoneda 							= isset($simboloMoneda) ? htmlspecialchars($simboloMoneda) : "";
		$configColumn["5"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Precio unitario
		$configColumn["19"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Descuento
		$configColumn["7"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Costo unitario
		$configColumn["9"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Sub Total
		$configColumn["20"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Total
		$configColumn["10"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Utilidad
		$configColumn["8"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Costo Total
		$configColumn["16"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//IVA
		$configColumn["17"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Precio Con Iva
		$configColumn["18"]["FiledSoucePrefixCustom"] 	= $simboloMoneda;	//Comision

		//Signo % al final en las columnas porcentuales
		$configColumn["21"]["FiledSouceSufixCustom"] 	= "%";				//Descuento %
		$configColumn["11"]["FiledSouceSufixCustom"] 	= "%";				//Utilidad %

		$configColumn["0"]["Width"] 		= "80px";		
		$configColumn["1"]["Width"] 		= "80px";		
		$configColumn["2"]["Width"] 		= "80px";		
		$configColumn["3"]["Width"] 		= "80px";		
		$configColumn["4"]["Width"] 		= "250px";		
		$configColumn["5"]["Width"] 		= "180px";
		$configColumn["6"]["Width"] 		= "180px";
		$configColumn["19"]["Width"] 		= "180px";
		$configColumn["21"]["Width"] 		= "180px";
		$configColumn["7"]["Width"] 		= "180px";
		$configColumn["8"]["Width"] 		= "180px";
		$configColumn["9"]["Width"] 		= "180px";
		$configColumn["20"]["Width"] 		= "180px";
		$configColumn["10"]["Width"] 		= "180px";
		$configColumn["11"]["Width"] 		= "180px";
		$configColumn["12"]["Width"] 		= "100px";
		$configColumn["13"]["Width"] 		= "220px";	
		$configColumn["14"]["Width"] 		= "220px";	
		$configColumn["15"]["Width"] 		= "250px";
		$configColumn["16"]["Width"] 		= "100px";
		$configColumn["17"]["Width"] 		= "100px";
		$configColumn["18"]["Width"] 		= "100px";
		
		$configColumn["0"]["Total"] 		= False;		
		$configColumn["1"]["Total"] 		= False;		
		$configColumn["2"]["Total"] 		= False;		
		$configColumn["3"]["Total"] 		= False;		
		$configColumn["4"]["Total"] 		= False;		
		$configColumn["5"]["Total"] 		= True;
		$configColumn["6"]["Total"] 		= True;
		$configColumn["19"]["Total"] 		= True;
		$configColumn["21"]["Total"] 		= False;
		$configColumn["7"]["Total"] 		= True;
		$configColumn["8"]["Total"] 		= True;
		$configColumn["9"]["Total"] 		= True;
		$configColumn["20"]["Total"] 		= True;
		$configColumn["10"]["Total"] 		= True;
		$configColumn["11"]["Total"] 		= False;		
		$configColumn["12"]["Total"] 		= False;
		$configColumn["13"]["Total"] 		= False;	
		$configColumn["14"]["Total"] 		= False;	
		$configColumn["15"]["Total"] 		= False;
		$configColumn["16"]["Total"] 		= True;
		$configColumn["17"]["Total"] 		= True;
		$configColumn["18"]["Total"] 		= True;	
			
		$configColumn["11"]["Promedio"] 	= True;
		$configColumn["21"]["Promedio"] 	= True;
		$resultado 	= helper_reporteGeneralCreateTable($objDetail,$configColumn,'0px',NULL,NULL);
		?>
		
		
		
		
		<?php 
		echo helper_reporteGeneralCreateEncabezado(
			'DETALLE DE VENTA',
			$objCompany->name,
			$resultado["columnas"],
			'VENTAS DEL '.$objStartOn.' AL '.$objEndOn,
			"",
			"",
			$resultado["width"]
		);
		?>
		
		
		<br/>	
		
		<?php 
		echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
		?>
		<br/>	
		
		
		<?php 
		echo helper_reporteGeneralCreateFirma(	
			$objFirmaEncription,
			$resultado["columnas"],
			$resultado["width"]
		);
		?>
		
		
		
	</body>	
</html>