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
        //La fecha de vencimiento y los dias que faltan van en columnas separadas (antes: "fecha (n dias)")
        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Codigo",     "itemNumber",       "",         false, "100px"),
            helper_reporteColumna("Nombre",     "itemName",         "",         false, "250px"),
            helper_reporteColumna("Proveedor",  "proveedorName",    "",         false, "180px"),
            helper_reporteColumna("Bodega",     "warehouseName",    "",         false, "150px"),
            helper_reporteColumna("Vence",      "dateExpired",      "Date",     false, "100px"),
            helper_reporteColumna("Días",       "dateExpiredInDay", "Number",   false, "80px"),
            helper_reporteColumna("Cantidad",   "quantityExpired",  "Number",   false, "100px")
        ], "myReport");
        $configColumn = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado    = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'LISTA DE PRODUCTO Y VENCIMIENTO',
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
