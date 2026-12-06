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
        //Formato de conteo fisico: codigo recortado a 15 caracteres y columna FISICO vacia para anotar a mano
        $objDetailConteo    = array();
        if($objDetail)
        {
            foreach($objDetail as $fila)
            {
                $fila                       = (array)$fila;
                $fila["itemNumberCorto"]    = substr($fila["itemNumber"], -15);
                $objDetailConteo[]          = $fila;
            }
        }

        $configColumn       = helper_reporteColumnas([
            helper_reporteColumna("Codigo",    "itemNumberCorto", "",       false, "100px"),
            helper_reporteColumna("Nombre",    "itemName",        "",       false, "350px"),
            helper_reporteColumna("Categoria", "categoryName",    "",       false, "150px"),
            helper_reporteColumna("Cantidad",  "quantity",        "Number", true,  "100px"),
            helper_reporteColumna("Físico",    "",                "",       false, "120px")
        ], "myReport");
        $configColumn       = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado          = helper_reporteGeneralCreateTable($objDetailConteo, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado('LISTA DE ITEM', $objCompany->name, $resultado["columnas"], 'CONTEO FISICO DE INVENTARIO', "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>
    </body>
</html>
