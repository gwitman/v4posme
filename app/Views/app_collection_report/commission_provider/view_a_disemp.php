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
        //Las columnas A..N conservan la letra que usa la tabla de INFORMACION (formulas)
        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Fecha de Transaccion",            "FechaTransaccion",          "",       false, "140px"),
            helper_reporteColumna("Codigo de Transaccion",           "CodigoTransaccion",         "",       false, "140px"),
            helper_reporteColumna("Tipo de Transaccion",             "TipoTransaccion",           "",       false, "140px"),
            helper_reporteColumna("A) Saldo Inicial",                "SaldoInicial",              "Number", true,  "120px"),
            helper_reporteColumna("B) Abono",                        "Abono",                     "Number", true,  "120px"),
            helper_reporteColumna("C) Saldo Final",                  "SaldoFinal",                "Number", true,  "120px"),
            helper_reporteColumna("D) Interés Total Del Abono",      "InteresTotalDelAbono",      "Number", true,  "120px"),
            helper_reporteColumna("E) Capital Total Del Abono",      "CapitalTotalDelAbono",      "Number", true,  "120px"),
            helper_reporteColumna("F) Capital Desembolsado",         "CapitalDesembolso",         "Number", true,  "120px"),
            helper_reporteColumna("G) Interés General del Crédito",  "InterestTotalDelCredito",   "Number", true,  "120px"),
            helper_reporteColumna("H) Gasto Fijo",                   "GastoFijoMonto",            "Number", true,  "120px"),
            helper_reporteColumna("I) % Gasto Fijo",                 "GastoFijoPorcentaje",       "Number", true,  "120px", array("FiledSouceSufixCustom" => "%")),
            helper_reporteColumna("J) Rendimiento Compartido",       "RendimientoCompartido",     "Number", true,  "120px"),
            helper_reporteColumna("K) Rendimiento x Comisión",       "RendimientoXComision",      "Number", true,  "120px"),
            helper_reporteColumna("L) Rendimiento x Proveedor",      "RendimientoXProveedor",     "Number", true,  "120px"),
            helper_reporteColumna("M) Deposito a Proveedor",         "DepositoAProveedor",        "Number", true,  "120px", array("Style" => "background-color:bisque;")),
            helper_reporteColumna("N) Capital Invertido",            "Balance",                   "Number", true,  "120px"),
            helper_reporteColumna("Nombre del Cliente",              "NombreCliente",             "",       false, "250px"),
            helper_reporteColumna("Telefono del Ciente",             "TelefonoCliente",           "",       false, "120px"),
            helper_reporteColumna("Desembolso",                      "CodigoDesembolso",          "",       false, "120px"),
            helper_reporteColumna("Primer Fecha de Pago",            "PrimerFechaPagoMovimiento", "",       false, "120px"),
            helper_reporteColumna("Frecuencia de Pago",              "FrecuenciaPagoMovimiento",  "",       false, "120px")
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        //Tabla de ayuda con la descripcion de cada formula
        $informacion = array(
            array("atributo" => "A) Saldo Inicial C$",                                  "descripcion" => "Saldo del Cliente Antes de Aplicar el Abono."),
            array("atributo" => "B) Abono C$",                                          "descripcion" => "Total del abono pagado por el cliente."),
            array("atributo" => "C) Saldo Final C$",                                    "descripcion" => "Saldo del Cliente Después de Aplicar el Abono."),
            array("atributo" => "D) Interés Total Del Abono",                           "descripcion" => "Del abono aplicado por el cliente cuanto es de Interés"),
            array("atributo" => "E) Capital Total Del Abono",                           "descripcion" => "Del abono aplicado por el cliente cuanto es de Capital o Principal"),
            array("atributo" => "F) Capital Desembolsado",                              "descripcion" => "Total del desembolso inicial prestado al cliente."),
            array("atributo" => "G) Interés General del Crédito.",                      "descripcion" => "Es la suma de la porción de interés de todas las cuotas correspondiente al desembolso."),
            array("atributo" => "H) Gasto Fijo.",                                       "descripcion" => "Es el gasto, generado por el desembolso"),
            array("atributo" => "I) % Gasto Fijo sobre los intereses de cada cuota.",   "descripcion" => "valor igual a 0 ó mayor que uno."),
            array("atributo" => "J) Rendimiento Compartido.",                           "descripcion" => "D *  (1 - (I/100))"),
            array("atributo" => "K) Rendimiento x Comisión.",                           "descripcion" => "J * 0.3"),
            array("atributo" => "L) Rendimiento x Proveedor.",                          "descripcion" => "J * 0.7"),
            array("atributo" => "M) Deposito a Proveedor.",                             "descripcion" => "L  + E"),
            array("atributo" => "N) Capital Invertido.",                                "descripcion" => "Saldo del Capital.")
        );
        $configInformacion = helper_reporteColumnas([
            helper_reporteColumna("Atributo",                   "atributo",    "", false, "350px"),
            helper_reporteColumna("Descripcion de la Formula",  "descripcion", "", false, "550px")
        ], "myReportInformacion");
        $resultadoInformacion = helper_reporteGeneralCreateTable($informacion, $configInformacion, '0px', '..::Informacion::..', NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'LISTA DE COMISIONES POR ACREDOR',
            $objCompany->name,
            $resultado["columnas"],
            'ACREDOR: '.($objDetail ? $objDetail[0]["NombreProveedor"] : ''),
            'DEL '.$startOn.' AL '.$endOn,
            "",
            $resultado["width"]
        );
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        echo $resultadoInformacion["table"];
        echo '<br/>';
        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, $resultado["columnas"], $resultado["width"], ["myReport", "myReportInformacion"]);
        ?>

    </body>
</html>
