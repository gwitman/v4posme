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
        //El pie anterior mostraba solo el balance en cordobas (Moneda "Cordoba" o "C$").
        //Las columnas Referencia1..4 van vacias para anotar a mano en la hoja impresa.
        $detalle            = array();
        $balanceCordoba     = 0;
        if($objDetail){
            foreach($objDetail as $i){
                if($i["Moneda"] == "Cordoba" || $i["Moneda"] == "C$")
                    $balanceCordoba = $balanceCordoba + $i["balanceTotal"];

                $i["referencia"]    = "";
                $detalle[]          = $i;
            }
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Codigo",      "customerNumber", "",       false, "100px"),
            helper_reporteColumna("Cliente",     "customerName",   "",       false, "250px"),
            helper_reporteColumna("Balance",     "balanceTotal",   "Number", true,  "120px"),
            helper_reporteColumna("Referencia1", "referencia",     "",       false, "120px"),
            helper_reporteColumna("Referencia2", "referencia",     "",       false, "120px"),
            helper_reporteColumna("Referencia3", "referencia",     "",       false, "120px"),
            helper_reporteColumna("Referencia4", "referencia",     "",       false, "120px")
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'LISTA DE CLIENTES',
            $objCompany->name,
            $resultado["columnas"],
            'Balance C$ '.number_format($balanceCordoba,2,'.',','),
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
