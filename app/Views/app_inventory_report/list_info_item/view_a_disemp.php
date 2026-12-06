<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />
        <?php
        echo helper_reporteGeneralCreateStyle();

        //Tamano de letra configurable por empresa (CORE_VIEW_CUSTOM_REPORT_IN_LIST_ITEM_SIZE_LATTER)
        $tamanoLetra    = (isset($objParameterTamanoLetra) && trim((string)$objParameterTamanoLetra) != "") ? trim((string)$objParameterTamanoLetra) : "smaller";
        ?>
    </head>
    <body style="font-family:monospace;font-size:<?php echo $tamanoLetra; ?>;margin:0px">

        <?php
        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Sistema",      "itemNumber",       "",       false, "150px"),
            helper_reporteColumna("Barra",        "barCode",          "",       false, "150px"),
            helper_reporteColumna("Categoria",    "categoryName",     "",       false, "150px"),
            helper_reporteColumna("Nombre",       "itemName",         "",       false, "300px"),
            helper_reporteColumna("Precio Minsa", "price2",           "Number", false, "110px", array("Promedio" => true)),
            helper_reporteColumna("Precio",       "price",            "Number", false, "110px", array("Promedio" => true)),
            helper_reporteColumna("Familia",      "familyName",       "",       false, "150px"),
            helper_reporteColumna("UM",           "unidadMedidaName", "",       false, "100px")
        ], "myReport");
        $configColumn   = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado      = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado('LISTA DE ITEM', $objCompany->name, $resultado["columnas"], "", "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
