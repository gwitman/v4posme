<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php
        echo helper_reporteGeneralCreateStyle();
        ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px 0px 0px 0px">

        <?php
        $tienda             = (isset($emailResponsability) && is_array($emailResponsability) && count($emailResponsability) > 0) ? $emailResponsability[0] : "";
        $objDetail          = isset($objDetail) ? $objDetail : NULL;
        $objDetailInventory = isset($objDetailInventory) ? $objDetailInventory : NULL;

        //Seccion 1: productos vendidos en el periodo
        $configColumnVenta  = helper_reporteColumnas([
            helper_reporteColumna("Codigo",     "itemNumber",   "",       false, "100px"),
            helper_reporteColumna("Nombre",     "itemName",     "",       false, "250px"),
            helper_reporteColumna("Cantidad",   "quantity",     "Number", false, "120px"),
            helper_reporteColumna("Precio",     "unitaryPrice", "Number", false, "120px", array("FiledSoucePrefixCustom" => "C$")),
            helper_reporteColumna("Subtotal",   "amount",       "Number", true,  "140px", array("FiledSoucePrefixCustom" => "C$"))
        ], "tablaVentas");
        $resultadoVenta     = helper_reporteGeneralCreateTable($objDetail, $configColumnVenta, '0px', 'PRODUCTOS VENDIDOS', NULL);

        //Seccion 2: existencia actual de la bodega
        $configColumnInv    = helper_reporteColumnas([
            helper_reporteColumna("Codigo",             "itemNumber",   "",       false, "100px"),
            helper_reporteColumna("Nombre",             "itemName",     "",       false, "250px"),
            helper_reporteColumna("Existencia Actual",  "quantity",     "Number", false, "120px")
        ], "tablaInventario");
        $resultadoInv       = helper_reporteGeneralCreateTable($objDetailInventory, $configColumnInv, '0px', 'INVENTARIO GENERAL', NULL);

        //El encabezado y la firma toman el ancho de la tabla mas ancha
        $columnasMax        = max($resultadoVenta["columnas"], $resultadoInv["columnas"]);
        $widthMax           = ((float)$resultadoVenta["width"] >= (float)$resultadoInv["width"]) ? $resultadoVenta["width"] : $resultadoInv["width"];

        echo helper_reporteGeneralCreateEncabezado(
            'Reporte de Ventas e Inventario FARMA LEY',
            $objCompany->name,
            $columnasMax,
            'TIENDA: '.$tienda,
            'FECHA DE GENERACION: '.helper_getDateTime(),
            "",
            $widthMax
        );

        echo '<br/>';
        echo $resultadoVenta["table"] ? $resultadoVenta["table"] : '<p>PRODUCTOS VENDIDOS: No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        echo $resultadoInv["table"] ? $resultadoInv["table"] : '<p>INVENTARIO GENERAL: No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';

        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, $columnasMax, $widthMax, array("tablaVentas", "tablaInventario"));
        ?>

    </body>
</html>
