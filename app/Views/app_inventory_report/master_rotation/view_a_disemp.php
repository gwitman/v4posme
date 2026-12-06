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
        //El procedimiento devuelve la rotacion como texto ("2.50 veces", "3.00 meses", "1,234.00 días"):
        //se separa el numero (para formatear, filtrar y calcular el pie) de la unidad (sufijo de la columna).
        //La unidad depende del tipo de compania, por eso es la misma en todas las filas.
        $detalle            = array();
        $sufijoRotacion     = "";
        $sufijoRotacionDia  = "";
        if($objDetail)
        foreach($objDetail as $i)
        {
            $textoRotacion      = trim((string)$i["rotacion"]);
            $textoRotacionDia   = trim((string)$i["rotacion_dia"]);

            $i["rotacionNumero"]    = (float)str_replace(",", "", $textoRotacion);
            $i["rotacionDiaNumero"] = (float)str_replace(",", "", $textoRotacionDia);

            if($sufijoRotacion == "" && $textoRotacion != "")
                $sufijoRotacion     = trim(preg_replace('/^[\-0-9\.,\s]+/', '', $textoRotacion));
            if($sufijoRotacionDia == "" && $textoRotacionDia != "")
                $sufijoRotacionDia  = trim(preg_replace('/^[\-0-9\.,\s]+/', '', $textoRotacionDia));

            $detalle[] = $i;
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Codigo del producto",    "itemNumber",           "",         false, "120px"),
            helper_reporteColumna("Nombre del producto",    "itemName",             "",         false, "300px"),
            helper_reporteColumna("Cantidad de venta",      "cantidad_venta",       "Number",   false, "120px"),
            helper_reporteColumna("Cantidad actual",        "quantity_actual",      "Number",   false, "120px"),
            helper_reporteColumna("Rotacion",               "rotacionNumero",       "Number",   false, "120px", array('FiledSouceSufixCustom' => htmlspecialchars($sufijoRotacion))),
            helper_reporteColumna("Rotacion en dias",       "rotacionDiaNumero",    "Number",   false, "130px", array('FiledSouceSufixCustom' => htmlspecialchars($sufijoRotacionDia)))
        ], "myReport");
        $configColumn = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado    = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'ROTACION DE INVENTARIO',
            $objCompany->name,
            $resultado["columnas"],
            'REPORTE DE '.$startOn.' AL '.$endOn.' '.($objWarehouse != null ? 'EN '.$objWarehouse->name : ''),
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
