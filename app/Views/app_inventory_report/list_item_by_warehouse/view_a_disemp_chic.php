<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />
        <?php echo helper_reporteGeneralCreateStyle(); ?>
    </head>
    <body style="font-family:monospace;font-size:<?php echo $objParameterTamanoLetra; ?>;margin:0px">
        <?php
        //Bodegas a mostrar: "-1,0" = todas; si no, solo las de la lista enviada en el filtro
        $bodegasArray       = explode(",", $warehouseListID);
        $bodegasArrayTodas  = $warehouseListID == "-1,0";
        $bodegasMostrar     = array();
        if($objListWarehouse)
        {
            foreach($objListWarehouse as $iele)
            {
                if($bodegasArrayTodas || in_array($iele->warehouseID, $bodegasArray))
                    $bodegasMostrar[] = $iele;
            }
        }

        //Una fila por producto y una columna "bod_<nombre bodega>" con la existencia (0 si no hay)
        $nombresBodega      = array_map(function($iele){ return $iele->name; }, $bodegasMostrar);
        $objDetailPivot     = helper_reporteGeneralPivotear($objDetail, "itemNumber", "warehouseName", "quantity", $nombresBodega, "bod_");
        foreach($objDetailPivot as $indice => $fila)
            $objDetailPivot[$indice]["itemNumberCorto"] = substr($fila["itemNumber"], -15);

        $columnas           = array();
        $columnas[]         = helper_reporteColumna("Codigo",    "itemNumberCorto", "",       false, "80px");
        $columnas[]         = helper_reporteColumna("Nombre",    "itemName",        "",       false, "350px");
        $columnas[]         = helper_reporteColumna("Categoria", "categoryName",    "",       false, "150px");
        foreach($bodegasMostrar as $iele)
            $columnas[]     = helper_reporteColumna(htmlspecialchars($iele->name), "bod_".$iele->name, "Number", true, "120px");
        $columnas[]         = helper_reporteColumna("Precio 1",  "price",           "Number", false, "80px");
        $columnas[]         = helper_reporteColumna("Precio 2",  "price2",          "Number", false, "80px");
        $columnas[]         = helper_reporteColumna("Precio 3",  "price3",          "Number", false, "80px");

        $configColumn       = helper_reporteColumnas($columnas, "myReport");
        $configColumn       = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado          = helper_reporteGeneralCreateTable($objDetailPivot, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado('LISTA DE ITEM', $objCompany->name, $resultado["columnas"], 'EXISTENCIA POR BODEGA', "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>
    </body>
</html>
