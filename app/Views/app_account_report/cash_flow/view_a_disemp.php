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
            array('titulo' => 'Código',        'campo' => 'codigo',       'tipo' => 'texto', 'ancho' => '14%'),
            array('titulo' => 'Cuenta',        'campo' => 'account',      'tipo' => 'texto', 'ancho' => '38%'),
            array('titulo' => 'Saldo inicial', 'campo' => 'saldoInicial', 'tipo' => 'monto', 'ancho' => '16%'),
            array('titulo' => 'Saldo final',   'campo' => 'saldoFinal',   'tipo' => 'monto', 'ancho' => '16%'),
            array('titulo' => 'Flujo',         'campo' => 'flujo',        'tipo' => 'monto', 'ancho' => '16%')
        );

        //Agrupa por tipo (ENTRADA / SALIDA) en el orden en que los entrega el procedimiento
        $grupos         = array();
        $count          = 0;
        $total          = 0;
        $valorFinal     = 0;
        if($objDetail)
        foreach($objDetail as $i){
            $count++;

            //Regla del flujo: la primera fila es la cuenta de caja (saldo inicial del ciclo);
            //las demas aportan su saldo final. Su suma es el saldo final calculado de caja.
            if($count == 1){
                $flujo      = (float)$i["saldoInicial"];
                $valorFinal = (float)$i["saldoFinal"];
            }
            else
                $flujo      = (float)$i["saldoFinal"];
            $total          += $flujo;

            $tipo           = (string)$i["accountType"];
            if(!array_key_exists($tipo, $grupos))
                $grupos[$tipo] = array('filas' => array(), 'saldoInicial' => 0, 'saldoFinal' => 0, 'flujo' => 0);

            $grupos[$tipo]['filas'][]       = array(
                'codigo'        => trim((string)$i["accountNumber"], "'"),
                'account'       => $i["account"],
                'saldoInicial'  => $i["saldoInicial"],
                'saldoFinal'    => $i["saldoFinal"],
                'flujo'         => $flujo
            );
            $grupos[$tipo]['saldoInicial']  += (float)$i["saldoInicial"];
            $grupos[$tipo]['saldoFinal']    += (float)$i["saldoFinal"];
            $grupos[$tipo]['flujo']         += $flujo;
        }

        $secciones      = array();
        foreach($grupos as $tipo => $grupo){
            $secciones[] = array(
                'titulo'    => $tipo,
                'id'        => 'tblFlujo'.preg_replace('/[^A-Za-z0-9]/', '', ucfirst(strtolower($tipo))),
                'filas'     => $grupo['filas'],
                'totales'   => array(
                    'etiqueta'  => 'TOTAL '.$tipo,
                    'valores'   => array(
                        'saldoInicial'  => $grupo['saldoInicial'],
                        'saldoFinal'    => $grupo['saldoFinal'],
                        'flujo'         => $grupo['flujo']
                    )
                )
            );
        }

        if(count($secciones) == 0)
            $secciones[] = array('titulo' => 'FLUJO DE CAJA', 'id' => 'tblFlujo', 'filas' => array());

        $opciones       = array(
            'prefijo'           => 'C$',
            'totalesGenerales'  => array(
                array('etiqueta' => 'SALDO FINAL CALCULADO', 'valores' => array('flujo' => $total)),
                array('etiqueta' => 'SALDO FINAL DE CAJA',   'valores' => array('flujo' => $valorFinal)),
                array('etiqueta' => 'DIFERENCIA',            'valores' => array('flujo' => $valorFinal - $total), 'destacado' => true)
            )
        );

        echo helper_reporteGeneralCreateEncabezado(
            'FLUJO DE CAJA',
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
        echo '<div style="margin:8px 0px">NOTA #1. SI LA DIFERENCIA ES NEGATIVA DEBE DE SER IGUAL A LA CUENTA PROVISIONES.</div>';
        echo helper_reporteContableFirmas();
        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, count($columnas), '100%', $ids);
        ?>

    </body>
</html>
