<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>
        <?php echo helper_reporteGeneralPaginaA4('landscape'); ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px">

        <?php
        $detalle        = $objDetail ? $objDetail : array();

        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Fecha",          "journalDate",      "Date",   false, "100px"),
            helper_reporteColumna("Comprobante",    "journalNumber",    "",       false, "120px"),
            helper_reporteColumna("Tipo",           "journalType",      "",       false, "120px"),
            helper_reporteColumna("Cuenta",         "accountNumber",    "",       false, "120px"),
            helper_reporteColumna("Nombre",         "accountName",      "",       false, "250px"),
            helper_reporteColumna("Nota",           "note",             "",       false, "300px"),
            helper_reporteColumna("Referencia",     "reference1",       "",       false, "150px"),
            helper_reporteColumna("Debito",         "debit",            "Number", true,  "130px"),
            helper_reporteColumna("Credito",        "credit",           "Number", true,  "130px"),
            helper_reporteColumna("Tipo de cambio", "tb_exchange_rate", "Number", false, "120px")
        ], "myReport");
        $resultado      = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'AUXILIAR DE MOVIMIENTOS POR TIPO DE COMPROBANTES',
            $objCompany->name,
            $resultado["columnas"],
            'DEL '.$startOn.' AL '.$endOn,
            'TIPO: '.$objTipo,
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
