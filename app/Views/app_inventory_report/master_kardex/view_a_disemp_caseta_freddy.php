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
        //Cantidad y costo final: saldo del kardex a la fecha final (igual que el inicial), lo devuelve el procedimiento.
        //Si la BD aun no tiene el procedimiento actualizado se calcula inicial + entradas - salidas
        $detalle = array();
        if($objDetail)
        foreach($objDetail as $i)
        {
            if(!isset($i["quantityFinal"]) || !isset($i["costFinal"]))
            {
                $i["quantityFinal"] = $i["quantityInicial"] + $i["quantityInput"] - $i["quantityOutput"];
                $i["costFinal"]     = $i["costInicial"] + $i["costInput"] - $i["costOutput"];
            }
            $detalle[]          = $i;
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Codigo",     "itemNumber",       "",         false, "100px"),
            helper_reporteColumna("Categoria",  "itemCategoryName", "",         false, "150px"),
            helper_reporteColumna("Nombre",     "itemName",         "",         false, "250px"),
            helper_reporteColumna("Cant Ini",   "quantityInicial",  "Number",   false, "100px"),
            helper_reporteColumna("Cost Ini",   "costInicial",      "Number",   true,  "120px", array('Permiso' => 'COSTO')),
            helper_reporteColumna("Cant Ent",   "quantityInput",    "Number",   false, "100px"),
            helper_reporteColumna("Cost Ent",   "costInput",        "Number",   true,  "120px", array('Permiso' => 'COSTO')),
            helper_reporteColumna("Cant Sal",   "quantityOutput",   "Number",   false, "100px"),
            helper_reporteColumna("Cost Sal",   "costOutput",       "Number",   true,  "120px", array('Permiso' => 'COSTO')),
            helper_reporteColumna("Cant Fin",   "quantityFinal",    "Number",   false, "100px"),
            helper_reporteColumna("Cost Fin",   "costFinal",        "Number",   true,  "120px", array('Permiso' => 'COSTO'))
        ], "myReport");
        $configColumn = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado    = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            (isset($reportTitle) ? $reportTitle : 'MASTER KARDEX'),
            $objCompany->name,
            $resultado["columnas"],
            (isset($reportTitle) && $reportTitle != 'MASTER KARDEX' ? $reportTitle : 'KARDEX').' DE '.$startOn.' AL '.$endOn.' '.($objWarehouse != null ? 'EN '.$objWarehouse->name : ''),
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
