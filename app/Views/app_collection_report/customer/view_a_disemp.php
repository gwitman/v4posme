<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Lista de Cliente y Su Mora ...<?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />
        <?php echo helper_reporteGeneralCreateStyle(); ?>
    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px">

        <?php
        //Clientes con dias de atraso se resaltan (antes se pintaba la fila completa)
        $detalle = array();
        if($objDetail){
            foreach($objDetail as $i){
                $i["ClienteMarcado"]    = $i["dias_atrazo"] > 0 ? "<span style='background-color:#f7e2e2;'>".$i["Cliente"]."</span>" : $i["Cliente"];
                $detalle[]              = $i;
            }
        }

        $configColumn = helper_reporteColumnas([
            helper_reporteColumna("#",        "CodigoCliente",     "",       false, "50px",  array("AutoIncrement" => true)),
            helper_reporteColumna("Gestor",   "Gestor",            "",       false, "150px"),
            helper_reporteColumna("Codigo",   "CodigoCliente",     "",       false, "110px"),
            helper_reporteColumna("Cliente",  "ClienteMarcado",    "",       false, "250px"),
            helper_reporteColumna("Tipo",     "TipoTelefono",      "",       false, "100px"),
            helper_reporteColumna("Telefono", "Telefono",          "",       false, "110px"),
            helper_reporteColumna("Factura",  "Factura",           "",       false, "120px", array("IsUrl" => true, "Url" => base_url()."app_collection_report/document_credit/viewReport/true/documentNumber/", "FiledSouceUrl" => "Factura")),
            helper_reporteColumna("Atrazo",   "dias_atrazo",       "Number", true,  "90px"),
            helper_reporteColumna("Pago",     "dias_proximo_pago", "Number", false, "90px")
        ], "myReport");

        $resultado = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado('LISTA DE CLIENTES', $objCompany->name, $resultado["columnas"], $objUser->nickname, "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
