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
        $columnas = [
            helper_reporteColumna("#",                     "orden",                 "",       false, "50px",  array("AutoIncrement" => true)),
            helper_reporteColumna("Usuario",               "nickname",              "",       false, "120px"),
            helper_reporteColumna("Cod. Cliente",          "customerNumber",        "",       false, "120px"),
            helper_reporteColumna("F.R. Cliente",          "customerCreatedOn",     "",       false, "120px"),
            helper_reporteColumna("Cliente",               "customerName",          "",       false, "250px"),
            helper_reporteColumna("Telefono",              "phoneNumber",           "",       false, "110px"),
            helper_reporteColumna("Estado Civil",          "statusCivil",           "",       false, "110px"),
            helper_reporteColumna("Categoria",             "comercialName",         "",       false, "150px"),
            helper_reporteColumna("Identificacion",        "identification",        "",       false, "130px"),
            helper_reporteColumna("Sexo",                  "sexo",                  "",       false, "80px"),
            helper_reporteColumna("Direccion",             "location",              "",       false, "300px"),
            helper_reporteColumna("Cod. Desembolso",       "documentNumber",        "",       false, "130px"),
            helper_reporteColumna("Plazo",                 "term",                  "Number", false, "90px"),
            helper_reporteColumna("Interes",               "interes",               "Number", false, "90px"),
            helper_reporteColumna("F. Desembolso",         "dateDocument",          "Date",   false, "100px"),
            helper_reporteColumna("F. Ultimo abono",       "dateLastShareDocument", "Date",   false, "100px"),
            helper_reporteColumna("Estado Cliente",        "statusCustomer",        "",       false, "120px"),
            helper_reporteColumna("Estado Desembolso",     "statusName",            "",       false, "130px"),
            helper_reporteColumna("Frecuencia de pago",    "periodPay",             "",       false, "130px"),
            helper_reporteColumna("Desembolso",            "amountDocument",        "Number", false, "120px"),
            helper_reporteColumna("Desembolso + Interes",  "deudaTotal",            "Number", false, "140px"),
            helper_reporteColumna("Monto Pagado",          "montoPagado",           "Number", false, "120px"),
            helper_reporteColumna("Avance",                "avance",                "Number", false, "100px"),
            helper_reporteColumna("Saldo",                 "saldo",                 "Number", false, "120px")
        ];

        //Columnas dinamicas: todo campo del procedimiento que no esta mapeado arriba
        //(excepto currencyID y customerCreditDocumentID) se agrega al final como numero
        if($objDetail){
            $camposFijos = array_column($columnas, "FiledSouce");
            foreach($objDetail[0] as $campo => $valorCampo){
                if(!in_array($campo, $camposFijos) && $campo != "currencyID" && $campo != "customerCreditDocumentID")
                    $columnas[] = helper_reporteColumna($campo, $campo, "Number", false, "120px");
            }
        }

        $configColumn   = helper_reporteColumnas($columnas, "myReport");
        $resultado      = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', 'Detalle de cartera', NULL);

        echo helper_reporteGeneralCreateEncabezado('SABANA DE CREDITOS', $objCompany->name, $resultado["columnas"], 'DEL '.$startOn.' AL '.$endOn, "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
