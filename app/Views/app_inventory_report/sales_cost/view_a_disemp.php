<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php
        echo helper_reporteGeneralCreateStyle();
        ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px 0px 0px 0px">

        <?php
        //Reporte COSTO DE VENTA: mismo origen que Detalle de Venta (pr_sales_get_report_sales_detail),
        //enfocado en el costo de lo vendido por linea de factura.
        $configColumn["0"]["IdTable"]                   = "myReport";
        $configColumn["0"]["FiltrarRegistroOnLine"]     = True;

        $configColumn["0"]["Titulo"]    = "Factura";
        $configColumn["1"]["Titulo"]    = "Tipo";
        $configColumn["2"]["Titulo"]    = "Fecha";
        $configColumn["3"]["Titulo"]    = $labelCodigoProducto;
        $configColumn["4"]["Titulo"]    = "Producto";
        $configColumn["5"]["Titulo"]    = "Categoria";
        $configColumn["6"]["Titulo"]    = "Cantidad";
        $configColumn["7"]["Titulo"]    = "Costo unitario";
        $configColumn["8"]["Titulo"]    = "Costo de venta<br/><span style='font-size:smaller;font-weight:normal'>Cantidad x Costo unitario</span>";
        $configColumn["9"]["Titulo"]    = "Precio unitario";
        $configColumn["10"]["Titulo"]   = "Venta neta<br/><span style='font-size:smaller;font-weight:normal'>Cantidad x Precio - Descuento</span>";
        $configColumn["11"]["Titulo"]   = "Utilidad<br/><span style='font-size:smaller;font-weight:normal'>Venta neta - Costo de venta</span>";
        $configColumn["12"]["Titulo"]   = "Utilidad %<br/><span style='font-size:smaller;font-weight:normal'>Utilidad / Costo de venta x 100</span>";

        $configColumn["0"]["FiledSouce"]    = "transactionNumber";
        $configColumn["1"]["FiledSouce"]    = "tipo";
        $configColumn["2"]["FiledSouce"]    = "transactionOn";
        $configColumn["3"]["FiledSouce"]    = $fieldCodigoProducto;
        $configColumn["4"]["FiledSouce"]    = "itemName";
        $configColumn["5"]["FiledSouce"]    = "nameCategory";
        $configColumn["6"]["FiledSouce"]    = "quantity";
        $configColumn["7"]["FiledSouce"]    = "unitaryCost";
        $configColumn["8"]["FiledSouce"]    = "cost";
        $configColumn["9"]["FiledSouce"]    = "unitaryPrice";
        $configColumn["10"]["FiledSouce"]   = "amountConDescuento";
        $configColumn["11"]["FiledSouce"]   = "utilidad";
        $configColumn["12"]["FiledSouce"]   = "utilidad_porcentual";

        $configColumn["0"]["Formato"]   = "";
        $configColumn["1"]["Formato"]   = "";
        $configColumn["2"]["Formato"]   = "Date";
        $configColumn["3"]["Formato"]   = "";
        $configColumn["4"]["Formato"]   = "";
        $configColumn["5"]["Formato"]   = "";
        $configColumn["6"]["Formato"]   = "Number";
        $configColumn["7"]["Formato"]   = "Number";
        $configColumn["8"]["Formato"]   = "Number";
        $configColumn["9"]["Formato"]   = "Number";
        $configColumn["10"]["Formato"]  = "Number";
        $configColumn["11"]["Formato"]  = "Number";
        $configColumn["12"]["Formato"]  = "Number";

        //Simbolo de moneda en las columnas de montos (solo visual)
        $simboloMoneda                                  = isset($simboloMoneda) ? htmlspecialchars($simboloMoneda) : "";
        $configColumn["7"]["FiledSoucePrefixCustom"]    = $simboloMoneda;   //Costo unitario
        $configColumn["8"]["FiledSoucePrefixCustom"]    = $simboloMoneda;   //Costo de venta
        $configColumn["9"]["FiledSoucePrefixCustom"]    = $simboloMoneda;   //Precio unitario
        $configColumn["10"]["FiledSoucePrefixCustom"]   = $simboloMoneda;   //Venta neta
        $configColumn["11"]["FiledSoucePrefixCustom"]   = $simboloMoneda;   //Utilidad
        $configColumn["12"]["FiledSouceSufixCustom"]    = "%";              //Utilidad %

        $configColumn["0"]["Width"]     = "80px";
        $configColumn["1"]["Width"]     = "80px";
        $configColumn["2"]["Width"]     = "80px";
        $configColumn["3"]["Width"]     = "100px";
        $configColumn["4"]["Width"]     = "250px";
        $configColumn["5"]["Width"]     = "180px";
        $configColumn["6"]["Width"]     = "100px";
        $configColumn["7"]["Width"]     = "150px";
        $configColumn["8"]["Width"]     = "180px";
        $configColumn["9"]["Width"]     = "150px";
        $configColumn["10"]["Width"]    = "180px";
        $configColumn["11"]["Width"]    = "180px";
        $configColumn["12"]["Width"]    = "180px";

        $configColumn["0"]["Total"]     = False;
        $configColumn["1"]["Total"]     = False;
        $configColumn["2"]["Total"]     = False;
        $configColumn["3"]["Total"]     = False;
        $configColumn["4"]["Total"]     = False;
        $configColumn["5"]["Total"]     = False;
        $configColumn["6"]["Total"]     = True;
        $configColumn["7"]["Total"]     = False;
        $configColumn["8"]["Total"]     = True;
        $configColumn["9"]["Total"]     = False;
        $configColumn["10"]["Total"]    = True;
        $configColumn["11"]["Total"]    = True;
        $configColumn["12"]["Total"]    = False;

        $configColumn["12"]["Promedio"] = True;
        $resultado  = helper_reporteGeneralCreateTable($objDetail,$configColumn,'0px',NULL,NULL);
        ?>

        <?php
        echo helper_reporteGeneralCreateEncabezado(
            'COSTO DE VENTA',
            $objCompany->name,
            $resultado["columnas"],
            'COSTO DE VENTA DEL '.$objStartOn.' AL '.$objEndOn,
            "",
            "",
            $resultado["width"]
        );
        ?>

        <br/>

        <?php
        echo $resultado["table"];
        ?>
        <br/>

        <?php
        echo helper_reporteGeneralCreateFirma(
            $objFirmaEncription,
            $resultado["columnas"],
            $resultado["width"]
        );
        ?>

    </body>
</html>
