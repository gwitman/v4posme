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
            array('titulo' => 'Cuenta',                                 'campo' => 'accountNumber',     'tipo' => 'texto', 'ancho' => '12%'),
            array('titulo' => 'Nombre',                                 'campo' => 'accountName',       'tipo' => 'texto', 'ancho' => '30%'),
            array('titulo' => 'Presupuesto de gasto',                   'campo' => 'presupuesto',       'tipo' => 'monto', 'ancho' => '15%'),
            array('titulo' => 'Gasto realizado',                        'campo' => 'realizado',         'tipo' => 'monto', 'ancho' => '15%'),
            array('titulo' => 'Diferencia<br/>(presupuesto - realizado)', 'campo' => 'diferencia',      'tipo' => 'monto', 'ancho' => '16%'),
            array('titulo' => '% Ejecutado',                            'campo' => 'porcentaje',        'tipo' => 'numero', 'ancho' => '12%', 'sufijo' => '%')
        );

        $filas              = array();
        $totalPresupuesto   = 0;
        $totalRealizado     = 0;
        $totalDiferencia    = 0;
        if($objDetail)
        foreach($objDetail as $i){
            //realPresupuesto llega con signo invertido (gasto en negativo): el gasto realizado es su opuesto,
            //asi la diferencia queda igual que antes (presupuesto + realPresupuesto)
            $presupuesto    = (float)$i["numberPresupuesto"];
            $realizado      = (float)$i["realPresupuesto"] * -1;
            $diferencia     = $presupuesto - $realizado;
            $porcentaje     = $presupuesto != 0 ? ($realizado / $presupuesto) * 100 : 0;

            $filas[]        = array(
                'accountNumber'     => trim((string)$i["accountNumber"], "'"),
                'accountName'       => $i["accountName"],
                'presupuesto'       => $presupuesto,
                'realizado'         => $realizado,
                'diferencia'        => $diferencia,
                'porcentaje'        => $porcentaje
            );

            $totalPresupuesto   += $presupuesto;
            $totalRealizado     += $realizado;
            $totalDiferencia    += $diferencia;
        }

        $secciones = array(
            array(
                'titulo'    => 'PRESUPUESTO DE GASTO',
                'id'        => 'tblPresupuesto',
                'filas'     => $filas,
                'totales'   => array(
                    'etiqueta'  => 'TOTAL',
                    'valores'   => array(
                        'presupuesto'   => $totalPresupuesto,
                        'realizado'     => $totalRealizado,
                        'diferencia'    => $totalDiferencia
                    )
                )
            )
        );

        $opciones = array('prefijo' => 'U$');

        echo helper_reporteGeneralCreateEncabezado(
            'PRESUPUESTO MENSUAL',
            $objCompany->name,
            count($columnas),
            'DEL '.helper_DateToSpanish($objCycle->startOn, "Y-F"),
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
