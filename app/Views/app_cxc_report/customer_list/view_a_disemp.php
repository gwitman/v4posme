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
        //Totales separados por moneda (igual que el pie anterior): Cordoba = "Cordoba" o "C$"; lo demas, dolares
        $balanceCordoba     = 0;
        $capitalCordoba     = 0;
        $balanceDolar       = 0;
        $capitalDolar       = 0;
        if($objDetail){
            foreach($objDetail as $i){
                if($i["Moneda"] == "Cordoba" || $i["Moneda"] == "C$"){
                    $balanceCordoba = $balanceCordoba + $i["balanceTotal"];
                    $capitalCordoba = $capitalCordoba + $i["balanceTotalCapital"];
                }
                else{
                    $balanceDolar   = $balanceDolar + $i["balanceTotal"];
                    $capitalDolar   = $capitalDolar + $i["balanceTotalCapital"];
                }
            }
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("Codigo",         "customerNumber",      "",       false, "100px"),
            helper_reporteColumna("Cliente",        "customerName",        "",       false, "250px"),
            helper_reporteColumna("Identificacion", "identification",      "",       false, "130px"),
            helper_reporteColumna("Telefono",       "phone",               "",       false, "110px"),
            helper_reporteColumna("Email",          "email",               "",       false, "180px"),
            helper_reporteColumna("Moneda",         "Moneda",              "",       false, "80px"),
            helper_reporteColumna("Balance",        "balanceTotal",        "Number", true,  "120px"),
            helper_reporteColumna("Cartera",        "customerNumber",      "",       false, "100px", array("IsUrl" => true, "Url" => base_url()."app_cxc_report/customer_status/viewReport/true/customerNumber/", "FiledSouceUrl" => "customerNumber", "Alineacion" => "Right")),
            helper_reporteColumna("Pagos",          "customerNumber",      "",       false, "100px", array("IsUrl" => true, "Url" => base_url()."app_cxc_report/pay/viewReport/true/customerNumber/", "FiledSouceUrl" => "customerNumber", "Alineacion" => "Right")),
            helper_reporteColumna("Capital",        "balanceTotalCapital", "Number", true,  "120px"),
            helper_reporteColumna("Interes",        "balanceTotalInteres", "Number", false, "120px")
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'LISTA DE CLIENTES',
            $objCompany->name,
            $resultado["columnas"],
            'Balance C$ '.number_format($balanceCordoba,2,'.',',').'  |  Capital C$ '.number_format($capitalCordoba,2,'.',','),
            'Balance $ '.number_format($balanceDolar,2,'.',',').'  |  Capital $ '.number_format($capitalDolar,2,'.',','),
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
