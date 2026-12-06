<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />
        <?php
        echo helper_reporteGeneralCreateStyle();

        //Tamano de letra y alto de fila configurables por empresa
        $tamanoLetra    = (isset($objParameterTamanoLetra) && trim((string)$objParameterTamanoLetra) != "") ? trim((string)$objParameterTamanoLetra) : "smaller";
        $altoFila       = isset($objParameterAltoDeLaFila) ? trim((string)$objParameterAltoDeLaFila) : "";
        $altoFila       = is_numeric($altoFila) ? $altoFila."px" : $altoFila;
        $estiloFila     = $altoFila != "" ? array("EstiloFila" => "height:".$altoFila) : array();
        ?>
    </head>
    <body style="font-family:monospace;font-size:<?php echo $tamanoLetra; ?>;margin:0px">

        <?php
        //Campos derivados: codigo corto (ultimos 15), costo total, valor total (precio x cantidad) y columna fisico para anotar
        $detalle = array();
        if($objDetail){
            foreach($objDetail as $i){
                $i["itemNumberCorto"]   = substr($i["itemNumber"], -15);
                $i["costoTotal"]        = (float)$i["cost"] * (float)$i["quantity"];
                $i["valorTotal"]        = (float)$i["price"] * (float)$i["quantity"];
                $i["fisico"]            = "";
                $detalle[]              = $i;
            }
        }

        //Costo y Costo T. se quitan si el usuario no tiene permiso de ver costos (antes se mostraban en 0)
        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Codigo",      "itemNumberCorto", "",       false, "120px", $estiloFila),
            helper_reporteColumna("Nombre",      "itemName",        "",       false, "300px"),
            helper_reporteColumna("Categoria",   "categoryName",    "",       false, "150px"),
            helper_reporteColumna("Cantidad",    "quantity",        "Number", true,  "100px"),
            helper_reporteColumna("Costo",       "cost",            "Number", false, "100px", array("Promedio" => true, "Permiso" => "COSTO")),
            helper_reporteColumna("Costo T.",    "costoTotal",      "Number", true,  "120px", array("Permiso" => "COSTO")),
            helper_reporteColumna("Precio",      "price",           "Number", false, "100px", array("Promedio" => true)),
            helper_reporteColumna("Valor total", "valorTotal",      "Number", true,  "120px"),
            helper_reporteColumna("Físico",      "fisico",          "",       false, "100px")
        ], "myReport");
        $configColumn   = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado      = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado('LISTA DE ITEM', $objCompany->name, $resultado["columnas"], "", "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
