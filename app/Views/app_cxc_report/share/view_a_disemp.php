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
        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Codigo",       "customerNumber",    "",       false, "110px"),
            helper_reporteColumna("Cliente",      "firstName",         "",       false, "250px"),
            helper_reporteColumna("Moneda",       "moneda",            "",       false, "90px"),
            helper_reporteColumna("Fecha",        "transactionOn",     "Date",   false, "100px"),
            helper_reporteColumna("Fac",          "Fac",               "",       false, "120px"),
            helper_reporteColumna("Transaccion",  "transactionName",   "",       false, "150px"),
            helper_reporteColumna("Tran. Number", "transactionNumber", "",       false, "130px"),
            helper_reporteColumna("Estado",       "estado",            "",       false, "110px"),
            helper_reporteColumna("Monto",        "montoFac",          "Number", true,  "120px"),
            helper_reporteColumna("Tipo Cambio",  "tipoCambio",        "Number", false, "100px")
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'LISTA DE ABONOS',
            $objCompany->name,
            $resultado["columnas"],
            'DEL '.(isset($startOn) ? $startOn : '').' AL '.(isset($endOn) ? $endOn : ''),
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
