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
        //El total de costo suma todas las monedas: filtrar por la columna Moneda recalcula el pie solo con esa moneda
        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Compra",         "transactionNumber",    "",         false, "100px"),
            helper_reporteColumna("Fecha",          "createdOn",            "",         false, "140px"),
            helper_reporteColumna("Moneda",         "currencyName",         "",         false, "100px"),
            helper_reporteColumna("Proveedor",      "providerName",         "",         false, "180px"),
            helper_reporteColumna("Bodega",         "warehouseName",        "",         false, "120px"),
            helper_reporteColumna("Producto",       "itemNumber",           "",         false, "100px"),
            helper_reporteColumna("Descripcion",    "itemName",             "",         false, "300px"),
            helper_reporteColumna("Cantidad",       "quantity",             "Number",   false, "100px"),
            helper_reporteColumna("Cost. Unitario", "unitaryCost",          "Number",   false, "120px", array('Permiso' => 'COSTO')),
            helper_reporteColumna("Costo",          "cost",                 "Number",   true,  "120px", array('Permiso' => 'COSTO'))
        ], "myReport");
        $configColumn = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado    = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'COMPRAS',
            $objCompany->name,
            $resultado["columnas"],
            'LISTA DE COMPRAS DE '.$startOn.' AL '.$endOn.' '.($objWarehouse != null ? 'EN '.$objWarehouse->name : ''),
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
