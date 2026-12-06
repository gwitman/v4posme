<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/js/chart-google/loader.js"></script>

        <?php
        echo helper_reporteGeneralCreateStyle();
        ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px 0px 0px 0px">

        <?php
        $objDetail      = isset($objDetail) ? $objDetail : NULL;

        //Columnas dinamicas: las define el procedimiento (primera = Tipo de gasto, el resto = un monto por mes)
        $columnas       = array();
        $datosGrafico   = array(array("Tipo", "Gasto"));
        if($objDetail)
        {
            $indiceColumna = 0;
            foreach($objDetail[0] as $campo => $valor)
            {
                if($indiceColumna == 0)
                    $columnas[] = helper_reporteColumna($campo, $campo, "", false, "180px");
                else
                    $columnas[] = helper_reporteColumna($campo, $campo, "Number", false, "120px");
                $indiceColumna++;
            }

            //Grafico: gasto total por Tipo (suma de todos los meses de la fila)
            $sumaPorTipo = array();
            foreach($objDetail as $fila)
            {
                $tipo = array_key_exists("Tipo", $fila) ? (string)$fila["Tipo"] : "";
                $suma = 0;
                foreach($fila as $campo => $valor)
                {
                    if($campo != "Tipo")
                        $suma = $suma + (float)$valor;
                }
                $sumaPorTipo[$tipo] = (array_key_exists($tipo, $sumaPorTipo) ? $sumaPorTipo[$tipo] : 0) + $suma;
            }
            foreach($sumaPorTipo as $tipo => $suma)
                $datosGrafico[] = array($tipo, round($suma, 2));
        }
        else
        {
            $columnas[] = helper_reporteColumna("Tipo", "Tipo", "", false, "180px");
        }

        $configColumn   = helper_reporteColumnas($columnas, "myReport");
        $resultado      = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado(
            'COMPARATIVO MENSUAL DE GASTO',
            $objCompany->name,
            $resultado["columnas"],
            'INFORMACION DE '.$objStartOn.' AL '.$objEndOn,
            "",
            "",
            $resultado["width"]
        );

        echo '<br/>';
        echo $resultado["table"] ? $resultado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        ?>

        <?php if($objDetail): ?>
        <div class="pr-noexport" id="grafico1" style="height:400px;width:400px;max-width:100%;margin:auto"></div>
        <script>
            //Grafico circular del gasto por Tipo (datos ya sumados en PHP)
            var objDataSourceGastoPorTipo = <?php echo json_encode($datosGrafico); ?>;

            function drawChartBarraCirculo() {
                var data    = google.visualization.arrayToDataTable(objDataSourceGastoPorTipo);
                var options = { title: 'Reporte de gastos' };
                var chart   = new google.visualization.PieChart(document.getElementById('grafico1'));
                chart.draw(data, options);
            }

            google.charts.load('current', {packages:['corechart']});
            google.charts.setOnLoadCallback(drawChartBarraCirculo);
        </script>
        <br/>
        <?php endif; ?>

        <?php
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>

    </body>
</html>
