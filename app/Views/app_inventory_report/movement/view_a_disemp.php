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
        //Columnas de saldo (inicial y final): sin total, el pie inicia en "ninguno" y se resaltan en color bisque
        $estiloSaldo  = 'background-color:bisque';
        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Fecha",      "movementOn",           "Date",     false, "90px"),
            helper_reporteColumna("Documento",  "transactionNumber",    "",         false, "110px"),
            helper_reporteColumna("Bodega",     "warehouseNumber",      "",         false, "90px"),
            helper_reporteColumna("Tipo",       "transactionType",      "",         false, "120px"),
            helper_reporteColumna("Cnt Ini",    "oldQuantity",          "Number",   false, "100px", array('Style' => $estiloSaldo)),
            helper_reporteColumna("Cos Ini",    "oldCost",              "Number",   false, "100px", array('Style' => $estiloSaldo, 'Permiso' => 'COSTO')),
            helper_reporteColumna("Cnt",        "transactionQuantity",  "Number",   true,  "100px"),
            helper_reporteColumna("Cos",        "transactionCost",      "Number",   true,  "100px", array('Permiso' => 'COSTO')),
            helper_reporteColumna("Cnt Fin",    "newQuantity",          "Number",   false, "100px", array('Style' => $estiloSaldo)),
            helper_reporteColumna("Cos Fin",    "newCost",              "Number",   false, "100px", array('Style' => $estiloSaldo, 'Permiso' => 'COSTO'))
        ], "myReport");
        $configColumn = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado    = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'AUXILIAR DE MOVIMIENTOS',
            $objCompany->name,
            $resultado["columnas"],
            'MOVIMIENTOS DE '.$startOn.' AL '.$endOn,
            'PRODUCTO: '.($objItem != null ? $objItem->itemNumber.' '.$objItem->name.' '.$objItem->barCode : ''),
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
