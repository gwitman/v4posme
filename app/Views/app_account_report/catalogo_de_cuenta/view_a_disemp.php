<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>
        <?php echo helper_reporteGeneralPaginaA4('portrait'); ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px">

        <?php
        //Copia del detalle con campos de presentacion; se conserva el orden que trae el procedimiento
        $detalle = array();
        if($objDetail)
        foreach($objDetail as $i){
            $nivel          = max(1, (int)$i["nivel"]);
            $esOperativa    = in_array(strtoupper(trim((string)$i["isOperative"])), array("1", "SI", "TRUE"), true);

            //Sangria segun el nivel de la cuenta; las cuentas no operativas (de agrupacion) en negrita
            $nombreSangria  = str_repeat('&nbsp;', ($nivel - 1) * 4).htmlspecialchars((string)$i["name"], ENT_QUOTES, 'UTF-8');
            if(!$esOperativa)
                $nombreSangria = '<b>'.$nombreSangria.'</b>';

            $i["nombreSangria"]     = $nombreSangria;
            $i["operativaTexto"]    = $esOperativa ? "SI" : "NO";
            $detalle[]              = $i;
        }

        $configColumn   = helper_reporteColumnas([
            helper_reporteColumna("Cuenta",     "accountNumber",  "",       false, "130px"),
            helper_reporteColumna("Nombre",     "nombreSangria",  "",       false, "300px", array("Style" => "white-space:pre;")),
            helper_reporteColumna("Tipo",       "tipo",           "",       false, "110px"),
            helper_reporteColumna("Naturaleza", "naturaleza",     "",       false, "100px"),
            helper_reporteColumna("Moneda",     "money",          "",       false, "90px"),
            helper_reporteColumna("Nivel",      "nivel",          "",       false, "70px", array('Alineacion' => 'Right')),
            helper_reporteColumna("Longitud",   "lengthTotal",    "",       false, "80px", array("Alineacion" => "Right")),
            helper_reporteColumna("Operativa",  "operativaTexto", "",       false, "80px", array("Alineacion" => "Center"))
        ], "myReport");
        $resultado      = helper_reporteGeneralCreateTable($detalle, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'CATALOGO DE CUENTA',
            $objCompany->name,
            $resultado["columnas"],
            'ELABORADO EL '.helper_getDateTime(),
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
