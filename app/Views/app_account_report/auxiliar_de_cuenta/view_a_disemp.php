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
        //Datos de la cuenta: pueden no llegar si el procedimiento no devolvio la cuenta
        $accountNumber  = isset($accountNumber) ? $accountNumber : "";
        $name           = isset($name) ? $name : "";
        $naturaleza     = isset($naturaleza) ? $naturaleza : "";
        $money          = isset($money) ? $money : "";
        $description    = isset($description) ? $description : "";

        //Si el procedimiento no devuelve saldos, el controlador manda el arreglo completo: se toma 0
        $saldoInicial   = (isset($objBalanceStart) && is_numeric($objBalanceStart)) ? (float)$objBalanceStart : 0;
        $saldoFinal     = (isset($objBalanceEnd) && is_numeric($objBalanceEnd)) ? (float)$objBalanceEnd : 0;

        $periodo        = (isset($objCycleStart) && $objCycleStart) ? helper_DateToSpanish($objCycleStart->startOn, "Y-F") : "";

        $detalle        = $objMovement ? $objMovement : array();

        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Fecha",       "journalDate",   "Date",   false, "100px"),
            helper_reporteColumna("Comprobante", "journalNumber", "",       false, "120px"),
            helper_reporteColumna("Tipo",        "journalType",   "",       false, "120px"),
            helper_reporteColumna("Nota",        "note",          "",       false, "350px"),
            helper_reporteColumna("Referencia",  "reference1",    "",       false, "150px"),
            helper_reporteColumna("Debito",      "debit",         "Number", true,  "130px"),
            helper_reporteColumna("Credito",     "credit",        "Number", true,  "130px")
        ], "myReport");
        $resultado      = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'AUXILIAR DE CUENTA',
            $objCompany->name,
            $resultado["columnas"],
            'MOVIMIENTOS DEL '.$periodo,
            'CUENTA: '.$accountNumber.' '.$name.'  |  NATURALEZA: '.$naturaleza.'  |  MONEDA: '.$money.($description != "" ? '<br/>DESCRIPCION: '.$description : ''),
            'SALDO INICIAL: '.number_format($saldoInicial, 2, '.', ',').'  |  SALDO FINAL: '.number_format($saldoFinal, 2, '.', ','),
            $resultado["width"]
        );
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
