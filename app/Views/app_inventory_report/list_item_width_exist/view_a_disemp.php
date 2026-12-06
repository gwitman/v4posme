<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>

    </head>
    <?php
    //Parametros CORE_VIEW_CUSTOM_REPORT_IN_LIST_ITEM_SIZE_LATTER y CORE_VIEW_CUSTOM_REPORT_IN_LIST_ITEM_ALTO_FILA
    $tamanoLetra    = (isset($objParameterTamanoLetra) && $objParameterTamanoLetra != "") ? $objParameterTamanoLetra : "smaller";
    $altoDeLaFila   = isset($objParameterAltoDeLaFila) ? $objParameterAltoDeLaFila : "";
    ?>
    <body style="font-family:monospace;font-size:<?php echo htmlspecialchars($tamanoLetra); ?>;margin:0px">

        <?php
        //Codigo recortado a los ultimos 15 caracteres, costo total = costo x cantidad y valor total = precio x cantidad
        $detalle = array();
        if($objDetail)
        foreach($objDetail as $i)
        {
            $i["itemNumberCorto"]   = substr($i["itemNumber"], -15);
            $i["costTotal"]         = $i["cost"] * $i["quantity"];
            $i["valorTotal"]        = $i["price"] * $i["quantity"];
            $detalle[]              = $i;
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Codigo",     "itemNumberCorto",  "",         false, "120px", array('EstiloFila' => ($altoDeLaFila != "" ? 'height:'.$altoDeLaFila : ''))),
            helper_reporteColumna("Nombre",     "itemName",         "",         false, "300px"),
            helper_reporteColumna("Categoria",  "categoryName",     "",         false, "200px"),
            helper_reporteColumna("Cantidad",   "quantity",         "Number",   false, "100px"),
            helper_reporteColumna("Costo",      "cost",             "Number",   false, "100px", array('Permiso' => 'COSTO')),
            helper_reporteColumna("Costo T.",   "costTotal",        "Number",   true,  "120px", array('Permiso' => 'COSTO')),
            helper_reporteColumna("Precio",     "price",            "Number",   false, "100px", array('Promedio' => true)),
            helper_reporteColumna("Valor Total", "valorTotal",       "Number",   true,  "120px"),
            helper_reporteColumna("Fisico",     "",                 "",         false, "80px")
        ], "myReport");
        $configColumn = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado    = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'LISTA DE ITEM CON EXISTENCIA UNICAMENTE',
            $objCompany->name,
            $resultado["columnas"],
            "",
            "",
            "",
            $resultado["width"]
        );
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
