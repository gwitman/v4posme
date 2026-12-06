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
        $cordoba        = array("FiledSoucePrefixCustom" => "C$");
        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Nombre", "firstName",   "",       false, "250px"),
            helper_reporteColumna("Mes",    "mes",         "",       false, "100px"),
            helper_reporteColumna("10%",    "comision10",  "Number", true,  "120px", $cordoba),
            helper_reporteColumna("20%",    "comision20",  "Number", true,  "120px", $cordoba),
            helper_reporteColumna("30%",    "comision30",  "Number", true,  "120px", $cordoba),
            helper_reporteColumna("40%",    "comision40",  "Number", true,  "120px", $cordoba),
            helper_reporteColumna("50%",    "comision50",  "Number", true,  "120px", $cordoba),
            helper_reporteColumna("100%",   "comision100", "Number", true,  "120px", $cordoba)
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'COMISIONES X GESTOR',
            $objCompany->name,
            $resultado["columnas"],
            'DEL '.helper_DateToSpanish($objCycle->startOn,"Y-F"),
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
