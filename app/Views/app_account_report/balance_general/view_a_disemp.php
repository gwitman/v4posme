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
        /**
         * Prepara las filas de una seccion: nivel segun los segmentos del numero de cuenta
         * (ej. 01-02-03 = nivel 3) y negrita para las cuentas de agrupacion (no operativas).
         * @param array|null $filas filas del procedimiento
         * @return array filas con _nivel y _grupo
         */
        $prepararFilas = function($filas){
            $resultado = array();
            if(!$filas)
                return $resultado;

            foreach($filas as $fila){
                $fila               = (array)$fila;
                $segmentos          = preg_split('/[^0-9A-Za-z]+/', trim((string)$fila["accountNumber"]), -1, PREG_SPLIT_NO_EMPTY);
                $fila["_nivel"]     = max(1, count($segmentos));
                $fila["_grupo"]     = !(bool)$fila["isOperative"];
                $resultado[]        = $fila;
            }
            return $resultado;
        };

        /**
         * Total de una seccion sin doble conteo: los saldos vienen mayorizados (la cuenta padre
         * ya incluye a sus hijas), por eso solo se suman las filas cuya cuenta padre no esta en la seccion.
         * @param array $filas filas de la seccion
         * @return float total de saldo final
         */
        $totalSeccion = function($filas){
            $ids = array();
            foreach($filas as $fila)
                $ids[(string)$fila["accountID"]] = true;

            $total = 0;
            foreach($filas as $fila){
                $padre = (string)$fila["parentAccountID"];
                if($padre === "" || !array_key_exists($padre, $ids))
                    $total += (float)$fila["balanceEnd"];
            }
            return $total;
        };

        $filasActivo            = $prepararFilas($objDetailActivo);
        $filasPasivo            = $prepararFilas($objDetailPasivo);
        $filasCapital           = $prepararFilas($objDetailCapital);

        //Totales oficiales del procedimiento: cuenta raiz de activo y suma de las raices de pasivo y capital
        $totalActivo            = (isset($objTotalActivo[0]["balanceEnd"]) && is_numeric($objTotalActivo[0]["balanceEnd"])) ? (float)$objTotalActivo[0]["balanceEnd"] : $totalSeccion($filasActivo);
        $totalPasivo            = $totalSeccion($filasPasivo);
        $totalCapital           = $totalSeccion($filasCapital);
        $totalPasivoCapital     = (isset($objTotalPasivoCapital[0]["balanceEnd"]) && is_numeric($objTotalPasivoCapital[0]["balanceEnd"])) ? (float)$objTotalPasivoCapital[0]["balanceEnd"] : ($totalPasivo + $totalCapital);

        $periodo                = $objCycle ? helper_DateToSpanish($objCycle->startOn, "Y-F") : "";

        $columnas = array(
            array('titulo' => 'Codigo',      'campo' => 'accountNumber', 'tipo' => 'texto',  'ancho' => '20%'),
            array('titulo' => 'Cuenta',      'campo' => 'name',          'tipo' => 'cuenta', 'ancho' => '58%'),
            array('titulo' => 'Saldo final', 'campo' => 'balanceEnd',    'tipo' => 'monto',  'ancho' => '22%')
        );

        $secciones = array(
            array('titulo' => 'ACTIVO',  'id' => 'tblActivo',  'filas' => $filasActivo,  'totales' => array('etiqueta' => 'TOTAL ACTIVO',  'valores' => array('balanceEnd' => $totalActivo))),
            array('titulo' => 'PASIVO',  'id' => 'tblPasivo',  'filas' => $filasPasivo,  'totales' => array('etiqueta' => 'TOTAL PASIVO',  'valores' => array('balanceEnd' => $totalPasivo))),
            array('titulo' => 'CAPITAL', 'id' => 'tblCapital', 'filas' => $filasCapital, 'totales' => array('etiqueta' => 'TOTAL CAPITAL', 'valores' => array('balanceEnd' => $totalCapital)))
        );

        $opciones = array(
            'prefijo'           => 'C$',
            'mensajeVacio'      => 'SIN MOVIMIENTOS',
            'totalesGenerales'  => array(
                array('etiqueta' => 'TOTAL ACTIVO',           'valores' => array('balanceEnd' => $totalActivo)),
                array('etiqueta' => 'TOTAL PASIVO + CAPITAL', 'valores' => array('balanceEnd' => $totalPasivoCapital), 'destacado' => true)
            ),
            'cuadre'            => array(
                'etiquetaA' => 'TOTAL ACTIVO',
                'valorA'    => $totalActivo,
                'etiquetaB' => 'TOTAL PASIVO + CAPITAL',
                'valorB'    => $totalPasivoCapital
            )
        );

        echo helper_reporteGeneralCreateEncabezado('BALANCE GENERAL', $objCompany->name, count($columnas), 'DEL '.$periodo, "", "", '100%');
        echo '<br/>';
        $ids = array();
        echo helper_reporteContableSecciones($secciones, $columnas, $opciones, $ids);
        echo helper_reporteContableFirmas();
        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, count($columnas), '100%', $ids);
        ?>

    </body>
</html>
