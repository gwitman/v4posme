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
        $columnas = array(
            array('titulo' => 'Código',      'campo' => 'codigo',      'tipo' => 'texto', 'ancho' => '10%'),
            array('titulo' => 'Nombre',      'campo' => 'name',        'tipo' => 'texto', 'ancho' => '35%'),
            array('titulo' => 'Valor',       'campo' => 'valorHtml',   'tipo' => 'html',  'ancho' => '20%'),
            array('titulo' => 'Descripción', 'campo' => 'description', 'tipo' => 'texto', 'ancho' => '35%')
        );
        $estiloValor = 'display:block;text-align:right;white-space:nowrap;';

        //Razones: valor formateado seguido de su simbolo (%, C$...), igual que antes
        $filasRazon = array();
        $count      = 0;
        if($objDetailRazon)
        foreach($objDetailRazon as $i){
            $count++;
            $valor          = trim(number_format((float)$i["value"], 2, '.', ',').' '.(string)$i["simbol"]);
            $filasRazon[]   = array(
                'codigo'        => $count,
                'name'          => $i["name"],
                'valorHtml'     => '<span style="'.$estiloValor.'">'.htmlspecialchars($valor, ENT_QUOTES, 'UTF-8').'</span>',
                'description'   => $i["description"]
            );
        }

        //Indicadores: los grupos (isGroup = 1) son subtitulos; el resto lleva prefijo + valor + posfijo
        $filasIndicador = array();
        if($objDetailIndicadores)
        foreach($objDetailIndicadores as $i){
            if($i["isGroup"] == 1){
                $partes = array();
                foreach(array("code", "name", "description") as $campo){
                    $texto = trim((string)$i["prefix"].(string)$i[$campo].(string)$i["posfix"]);
                    if($texto !== "")
                        $partes[] = $texto;
                }
                $filasIndicador[] = array('_subtitulo' => implode(' - ', $partes));
                continue;
            }

            $valor              = trim((string)$i["prefix"].' '.number_format((float)$i["value"], 2, '.', ',').' '.(string)$i["posfix"]);
            $filasIndicador[]   = array(
                'codigo'        => $i["code"],
                'name'          => $i["name"],
                'valorHtml'     => '<span style="'.$estiloValor.'">'.htmlspecialchars($valor, ENT_QUOTES, 'UTF-8').'</span>',
                'description'   => $i["description"]
            );
        }

        $periodo    = 'DEL '.helper_DateToSpanish($objCycle->endOn, "Y-F");
        $secciones  = array(
            array('titulo' => 'RAZONES',     'id' => 'tblRazones',     'filas' => $filasRazon),
            array('titulo' => 'INDICADORES', 'id' => 'tblIndicadores', 'filas' => $filasIndicador)
        );
        $opciones   = array('mensajeVacio' => 'SIN DATOS');

        echo helper_reporteGeneralCreateEncabezado(
            'RAZONES FINANCIERAS',
            $objCompany->name,
            count($columnas),
            $periodo,
            "",
            "",
            '100%'
        );
        echo '<br/>';
        $ids = array();
        echo helper_reporteContableSecciones($secciones, $columnas, $opciones, $ids);
        echo helper_reporteContableFirmas();
        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, count($columnas), '100%', $ids);
        ?>

    </body>
</html>
