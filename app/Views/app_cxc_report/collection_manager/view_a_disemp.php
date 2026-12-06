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
        //Tabla plana: los datos del cliente se repiten en cada cuota para poder filtrar por cliente;
        //el subtotal por cliente se obtiene filtrando la columna "No" (el pie recalcula la cuota).
        $detalle            = array();
        $montoTotalAtrazo   = 0;
        $montoTotalMeta     = 0;
        $filtro             = "N/D";
        if($objDetail){
            $filtro             = $objDetail[0]["FiltroCode"]."/".$objDetail[0]["FiltroName"];
            $montoTotalAtrazo   = array_sum(array_column($objDetail, 'MontoTotalAtrazo'));
            $montoTotalMeta     = array_sum(array_column($objDetail, 'MontoTotalCobradoCorriente'));

            $countCliente       = 0;
            $clienteAnterior    = NULL;
            foreach($objDetail as $i){
                //Numero consecutivo por cliente (no por fila)
                if($clienteAnterior !== $i["NoCliente"])
                    $countCliente++;
                $clienteAnterior    = $i["NoCliente"];

                //La fecha conserva el color de atraso que envia el procedimiento (campo Atraso)
                $fecha              = date_format(date_create($i["Fecha"]),"Y-m-d");
                $i["NumeroCliente"] = $countCliente;
                $i["FechaAtraso"]   = "<span style='border-bottom:1px dashed ".htmlspecialchars((string)$i["Atraso"], ENT_QUOTES).";'>".$fecha."</span>";
                $i["Comentario"]    = "*";
                $detalle[]          = $i;
            }
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("#",          "NumeroCliente", "",       false, "50px"),
            helper_reporteColumna("No",         "NoCliente",     "",       false, "120px"),
            helper_reporteColumna("Cliente",    "Cliente",       "",       false, "250px"),
            helper_reporteColumna("Telefono",   "Telefono",      "",       false, "120px"),
            helper_reporteColumna("Factura",    "Factura",       "",       false, "120px"),
            helper_reporteColumna("Fecha",      "FechaAtraso",   "",       false, "100px"),
            helper_reporteColumna("Cuota",      "Cuota",         "Number", true,  "120px"),
            helper_reporteColumna("Abono",      "Abono",         "Number", false, "120px"),
            helper_reporteColumna("Moneda",     "Moneda",        "",       false, "90px"),
            helper_reporteColumna("Gestor",     "Gestor",        "",       false, "180px"),
            helper_reporteColumna("Comentario", "Comentario",    "",       false, "120px"),
            helper_reporteColumna("Dirección",  "Direccion",     "",       false, "300px")
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'CRONOGRAMA DE COBRANZA',
            $objCompany->name,
            $resultado["columnas"],
            $filtro,
            'Monto Total Atrazado: '.number_format($montoTotalAtrazo,2,'.',','),
            'Monto Total Meta: '.number_format($montoTotalMeta,2,'.',','),
            $resultado["width"]
        );
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
