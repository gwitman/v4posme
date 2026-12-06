<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px">

        <?php
        //Balance es el saldo corrido: sin total, el pie inicia en "ninguno"
        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Fecha",      "transactionOn",        "Date",     false, "100px"),
            helper_reporteColumna("Documento",  "transactionNumber",    "",         false, "130px"),
            helper_reporteColumna("Tipo",       "itemType",             "",         false, "150px"),
            helper_reporteColumna("Cantidad",   "quantity",             "Number",   true,  "120px"),
            helper_reporteColumna("Balance",    "balance",              "Number",   false, "120px")
        ], "myReport");
        $configColumn = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado    = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'AUXILIAR DE MOVIMIENTOS POR BODEGA',
            $objCompany->name,
            $resultado["columnas"],
            'MOVIMIENTOS DE '.$startOn.' AL '.$endOn,
            'BODEGA: '.($objWarehouse != null ? "'".$objWarehouse->number."' ".$objWarehouse->name : ''),
            'PRODUCTO: '.($objItem != null ? $objItem->itemNumber.' '.$objItem->name.' '.$objItem->barCode : ''),
            $resultado["width"]
        );
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
