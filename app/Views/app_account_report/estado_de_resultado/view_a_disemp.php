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
         * Con filtro de centro de costo pueden faltar cuentas padre; en ese caso suman las hijas presentes.
         * @param array  $filas filas de la seccion
         * @param string $campo balanceMensual o balanceEnd
         * @return float total del campo
         */
        $totalSeccion = function($filas, $campo){
            $ids = array();
            foreach($filas as $fila)
                $ids[(string)$fila["accountID"]] = true;

            $total = 0;
            foreach($filas as $fila){
                $padre = (string)$fila["parentAccountID"];
                if($padre === "" || !array_key_exists($padre, $ids))
                    $total += (float)$fila[$campo];
            }
            return $total;
        };

        $filasIngresos          = $prepararFilas($objDetailIngresos);
        $filasCostos            = $prepararFilas($objDetailCostos);
        $filasGastos            = $prepararFilas($objDetailGastos);

        $totalIngresos          = array('balanceMensual' => $totalSeccion($filasIngresos, 'balanceMensual'), 'balanceEnd' => $totalSeccion($filasIngresos, 'balanceEnd'));
        $totalCostos            = array('balanceMensual' => $totalSeccion($filasCostos,   'balanceMensual'), 'balanceEnd' => $totalSeccion($filasCostos,   'balanceEnd'));
        $totalGastos            = array('balanceMensual' => $totalSeccion($filasGastos,   'balanceMensual'), 'balanceEnd' => $totalSeccion($filasGastos,   'balanceEnd'));

        //Utilidad oficial: la calcula el procedimiento (cuentas operativas) y la envia el controlador, igual que antes
        $utilidadMensual        = is_numeric($objUtilityMensual) ? (float)$objUtilityMensual : 0;
        $utilidadAcumulada      = is_numeric($objUtilityNeta) ? (float)$objUtilityNeta : 0;

        $periodo                = $objCycle ? helper_DateToSpanish($objCycle->startOn, "Y-F") : "";
        $centroCosto            = ($objCenterCost == NULL ? "TODOS" : $objCenterCost->description);

        $columnas = array(
            array('titulo' => 'Codigo',    'campo' => 'accountNumber',  'tipo' => 'texto',  'ancho' => '18%'),
            array('titulo' => 'Cuenta',    'campo' => 'name',           'tipo' => 'cuenta', 'ancho' => '42%'),
            array('titulo' => 'Mensual',   'campo' => 'balanceMensual', 'tipo' => 'monto',  'ancho' => '20%'),
            array('titulo' => 'Acumulado', 'campo' => 'balanceEnd',     'tipo' => 'monto',  'ancho' => '20%')
        );

        $secciones = array(
            array('titulo' => 'INGRESOS', 'id' => 'tblIngresos', 'filas' => $filasIngresos, 'totales' => array('etiqueta' => 'TOTAL INGRESOS', 'valores' => $totalIngresos)),
            array('titulo' => 'COSTOS',   'id' => 'tblCostos',   'filas' => $filasCostos,   'totales' => array('etiqueta' => 'TOTAL COSTOS',   'valores' => $totalCostos)),
            array('titulo' => 'GASTOS',   'id' => 'tblGastos',   'filas' => $filasGastos,   'totales' => array('etiqueta' => 'TOTAL GASTOS',   'valores' => $totalGastos))
        );

        $opciones = array(
            'prefijo'           => 'C$',
            'mensajeVacio'      => 'SIN MOVIMIENTOS',
            'totalesGenerales'  => array(
                array('etiqueta' => 'UTILIDAD (PERDIDA) DEL PERIODO', 'valores' => array('balanceMensual' => $utilidadMensual, 'balanceEnd' => $utilidadAcumulada), 'destacado' => true)
            )
        );

        echo helper_reporteGeneralCreateEncabezado('ESTADO DE RESULTADO', $objCompany->name, count($columnas), 'DEL '.$periodo, 'CENTRO DE COSTO: '.$centroCosto, "", '100%');
        echo '<br/>';
        $ids = array();
        echo helper_reporteContableSecciones($secciones, $columnas, $opciones, $ids);
        echo helper_reporteContableFirmas();
        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, count($columnas), '100%', $ids);
        ?>

    </body>
</html>
