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
        //Campos derivados: codigo corto, costo total, valor total (precio x cantidad)
        //y utilidad proyectada = valor total - costo total
        $detalle = array();
        if($objDetail){
            foreach($objDetail as $i){
                $i["itemNumberCorto"]       = substr($i["itemNumber"], -15);
                $i["costoTotal"]            = (float)$i["cost"] * (float)$i["quantity"];
                $i["valorTotal"]            = (float)$i["price"] * (float)$i["quantity"];
                $i["utilidadProyectada"]    = $i["valorTotal"] - $i["costoTotal"];
                $i["fisico"]                = "";
                $detalle[]                  = $i;
            }
        }

        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Codigo",               "itemNumberCorto",    "",       false, "120px"),
            helper_reporteColumna("Nombre",               "itemName",           "",       false, "300px"),
            helper_reporteColumna("Categoria",            "categoryName",       "",       false, "150px"),
            helper_reporteColumna("Cantidad",             "quantity",           "Number", true,  "100px"),
            helper_reporteColumna("Costo",                "cost",               "Number", false, "100px", array("Promedio" => true, "Permiso" => "COSTO")),
            helper_reporteColumna("Costo T.",             "costoTotal",         "Number", true,  "120px", array("Permiso" => "COSTO")),
            helper_reporteColumna("Precio",               "price",              "Number", false, "100px", array("Promedio" => true)),
            helper_reporteColumna("Valor total",          "valorTotal",         "Number", true,  "120px"),
            helper_reporteColumna("Utilidad proyectada",  "utilidadProyectada", "Number", true,  "150px", array("Permiso" => "COSTO")),
            helper_reporteColumna("Físico",               "fisico",             "",       false, "100px")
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
