<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>
        <?php echo helper_reporteGeneralPaginaA4('portrait'); ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px">

        <?php
        //Cada fecha guarda dos filas (externa->defecto y defecto->externa); solo se muestra
        //la fila cuyo origen es la moneda por defecto de la compania
        $nombreMonedaDefecto    = $objCurrencyDefault ? $objCurrencyDefault->name : "";
        $detalle                = array();
        if($objDetail)
        foreach($objDetail as $i){
            if($i->nameSource != $nombreMonedaDefecto)
                continue;

            $ratio      = (float)$i->ratio;
            $detalle[]  = array(
                "date"          => $i->date,
                "nameSource"    => $i->nameSource,
                "ratio"         => number_format($ratio, 6, '.', ','),
                "ratioInverso"  => $ratio != 0 ? number_format(1 / $ratio, 6, '.', ',') : "0.000000",
                "nameTarget"    => $i->nameTarget
            );
        }

        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Fecha",             "date",         "",  false, "110px"),
            helper_reporteColumna("Moneda Local",      "nameSource",   "",  false, "150px"),
            helper_reporteColumna("Equivale A",        "ratio",        "",  false, "120px", array("Alineacion" => "Right")),
            helper_reporteColumna("Inverso",           "ratioInverso", "",  false, "120px", array("Alineacion" => "Right")),
            helper_reporteColumna("Moneda Extranjera", "nameTarget",   "",  false, "150px")
        ], "myReport");
        $resultado      = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'TASA DE CAMBIO',
            $objCompany->name,
            $resultado["columnas"],
            'DEL '.$startOn.' AL '.$endOn,
            'ELABORADO EL '.helper_getDateTime(),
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
