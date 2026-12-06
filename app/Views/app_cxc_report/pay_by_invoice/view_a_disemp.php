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
        //Datos del cliente (una sola fila): tabla vertical etiqueta / valor
        $extraVertical  = array("FiledSoucePrefix" => "", "Alineacion" => "Left", "Colspan" => "2");
        $configCliente  = helper_reporteColumnas([
            helper_reporteColumna("Nombre",            "customerName",         "", false, "auto", $extraVertical),
            helper_reporteColumna("Cédula",            "identification",       "", false, "auto", $extraVertical),
            helper_reporteColumna("Teléfono",          "phoneNumber",          "", false, "auto", $extraVertical),
            helper_reporteColumna("Dirección",         "location",             "", false, "auto", $extraVertical),
            helper_reporteColumna("Identificación",    "customerNumber",       "", false, "auto", $extraVertical),
            helper_reporteColumna("Fecha desembolso",  "fechaDesembolso",      "", false, "auto", $extraVertical),
            helper_reporteColumna("Monto desembolso",  "montoDesembolso",      "", false, "auto", $extraVertical),
            helper_reporteColumna("Interes",           "interesDesembolso",    "", false, "auto", $extraVertical),
            helper_reporteColumna("Plazo",             "plazo",                "", false, "auto", $extraVertical),
            helper_reporteColumna("Frecuencia",        "frecuenciaDesembolso", "", false, "auto", $extraVertical)
        ], "myReportCliente");

        //Historial de pagos: los pagos sin usuario se resaltan en rojo (antes se pintaba la fila completa)
        $detalle = array();
        if($objPayList){
            foreach($objPayList as $item){
                $fecha              = (new DateTime($item["createdOn"]))->format('Y-m-d h:i A');
                $sinUsuario         = empty(trim((string)$item["userName"]));
                $item["fechaPago"]  = $sinUsuario ? "<span style='color:#dc2626;'>".$fecha."</span>" : $fecha;
                $detalle[]          = $item;
            }
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Fecha de Pago", "fechaPago",  "",       false, "160px"),
            helper_reporteColumna("Monto",         "Pago",       "Number", false, "130px", array("FiledSoucePrefix" => "MonedaDesembolso")),
            helper_reporteColumna("Usuario",       "userName",   "",       false, "150px"),
            helper_reporteColumna("Saldo Final",   "SaldoNuevo", "Number", false, "130px", array("FiledSoucePrefix" => "MonedaDesembolso"))
        ], "myReportPagos");

        $resultado = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', 'Historial de Pagos', NULL);

        echo helper_reporteGeneralCreateEncabezado('INFORMACIÓN DEL CLIENTE', $objCompany->name, $resultado["columnas"], "", "", "", $resultado["width"]);
        echo '<br/>';
        echo $objClient ? helper_reporteGeneralCreateTableVertical($objClient, $configCliente, null, $resultado["width"]) : '<p>No hay datos del cliente para la factura indicada.</p>';
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>HISTORIAL DE PAGOS: No hay datos a mostrar.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReportPagos");
        ?>

    </body>
</html>
