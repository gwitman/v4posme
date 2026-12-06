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
            helper_reporteColumna("Usuario",                   "nickname",                  "",       false, "200px"),
            helper_reporteColumna("# De Clientes",             "countCustomer",             "Number", true,  "120px"),
            helper_reporteColumna("# De Creditos",             "countCredit",               "Number", true,  "120px"),
            helper_reporteColumna("# De Clientes Cancelados",  "countCustomerCancel",       "Number", true,  "160px"),
            helper_reporteColumna("# De Clientes Nuevos",      "countCustomerNew",          "Number", true,  "150px"),
            helper_reporteColumna("# De Clientes Recuperados", "countCustomerRecuperation", "Number", true,  "170px"),
            helper_reporteColumna("C$ Monto de Cartera",       "amountCartera",             "Number", true,  "150px")
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', '..::Resumen::..', NULL);

        echo helper_reporteGeneralCreateEncabezado('RESUMEN DE CREDITO', $objCompany->name, $resultado["columnas"], 'DEL '.$startOn.' AL '.$endOn, "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
