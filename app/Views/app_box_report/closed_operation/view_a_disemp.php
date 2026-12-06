<!DOCTYPE html>
<?php
    /*
     * Arqueo de caja: una tabla estandar por seccion (facturas, abonos, ingreso de caja,
     * egreso de caja y gastos), un resumen por seccion y los totales por moneda.
     */

    //Monedas: se toman del primer registro que las traiga (facturas primero, como antes)
    $monedaLocal = '';
    $monedaExt   = '';
    foreach (array($objFacturas, $objAbonos, $objIngCaja, $objEgrCaja, $objGastos) as $lista) {
        if (!$lista || $monedaLocal != '') {
            continue;
        }
        $primero = reset($lista);
        if (is_array($primero) && array_key_exists('MonedaLocal', $primero)) {
            $monedaLocal = $primero['MonedaLocal'];
            $monedaExt   = array_key_exists('MonedaExt', $primero) ? $primero['MonedaExt'] : '';
        }
    }

    /**
     * Prepara las filas de una seccion: numero de cliente (cambia cuando cambia la Entidad)
     * y el monto separado por moneda (CurrencyID 1 = moneda local) para totalizar cada una.
     * @param array|null $lista registros de la seccion
     * @return array filas, cantidad, totalLocal, totalExt
     */
    $prepararSeccion = function ($lista) {
        $filas        = array();
        $countCliente = 0;
        $cliente      = null;
        $totalLocal   = 0;
        $totalExt     = 0;

        if ($lista) {
            foreach ($lista as $i) {
                if ($cliente === null || $i['Entidad'] != $cliente) {
                    $countCliente++;
                    $cliente = $i['Entidad'];
                }

                $esLocal            = $i['CurrencyID'] == 1;
                $i['numeroCliente'] = $countCliente;
                $i['montoLocal']    = $esLocal ? (float)$i['Monto'] : 0;
                $i['montoExt']      = $esLocal ? 0 : (float)$i['Monto'];
                $totalLocal        += $i['montoLocal'];
                $totalExt          += $i['montoExt'];
                $filas[]            = $i;
            }
        }

        return array(
            'filas'      => $filas,
            'cantidad'   => count($filas),
            'totalLocal' => $totalLocal,
            'totalExt'   => $totalExt
        );
    };

    /**
     * Imprime la tabla de una seccion o un aviso corto cuando no tiene registros.
     * @param array  $resultado resultado de helper_reporteGeneralCreateTable
     * @param string $titulo    titulo de la seccion
     * @param string $width     ancho del aviso
     * @return void
     */
    $imprimirSeccion = function ($resultado, $titulo, $width) {
        if ($resultado['table'] !== 0) {
            echo $resultado['table'];
        } else {
            echo '<table class="pr-head" style="width:' . $width . ';"><thead><tr><th style="text-align:left;background-color:#00628e;color:white;">' . $titulo . ': SIN REGISTROS</th></tr></thead></table>';
        }
        echo '<br/>';
    };

    $facturas = $prepararSeccion($objFacturas);
    $abonos   = $prepararSeccion($objAbonos);
    $ingCaja  = $prepararSeccion($objIngCaja);
    $egrCaja  = $prepararSeccion($objEgrCaja);
    $gastos   = $prepararSeccion($objGastos);

    //Facturas: separar contado y credito (cantidad y total por moneda)
    $cantFacturasContado     = 0;
    $cantFacturasCredito     = 0;
    $sumFacturasContadoLocal = 0;
    $sumFacturasContadoExt   = 0;
    $sumFacturasCreditoLocal = 0;
    $sumFacturasCreditoExt   = 0;
    foreach ($facturas['filas'] as $i) {
        if ($i['ESTADO'] == 'CONTADO') {
            $sumFacturasContadoLocal += $i['montoLocal'];
            $sumFacturasContadoExt   += $i['montoExt'];
            $cantFacturasContado++;
        } else {
            $sumFacturasCreditoLocal += $i['montoLocal'];
            $sumFacturasCreditoExt   += $i['montoExt'];
            $cantFacturasCredito++;
        }
    }

    $tituloMontoLocal = trim('Monto ' . $monedaLocal);
    $tituloMontoExt   = trim('Monto ' . $monedaExt);
    $widthX           = 1370;
    $columnX          = 10;
?>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"         content="width=device-width, initial-scale=1.0">
        <meta name="application-name" content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>
    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px 0px 0px 0px">

        <?php
        echo helper_reporteGeneralCreateEncabezado(
            'ARQUEO CAJA',
            $objCompany->name,
            $columnX,
            'FECHA INICIO: ' . $fechaInicio . '  |  FECHA FINAL: ' . $fechaFin,
            'USUARIO: ' . $user,
            '',
            $widthX . 'px'
        );
        ?>
        <br/>

        <?php
        /************************************/
        /*FACTURAS*/
        $configColumnFacturas = helper_reporteColumnas(array(
            helper_reporteColumna('#',             'numeroCliente',  '',         false, '40px'),
            helper_reporteColumna('No',            'Entidad',        '',         false, '100px'),
            helper_reporteColumna('Cliente',       'NombreCliente',  '',         false, '250px'),
            helper_reporteColumna('Documento',     'Documento',      '',         false, '120px'),
            helper_reporteColumna('Tipo de Doc.',  'ESTADO',         '',         false, '110px'),
            helper_reporteColumna('Fecha',         'Fecha',          'DateTime', false, '150px'),
            helper_reporteColumna($tituloMontoLocal, 'montoLocal',   'Number',   true,  '120px'),
            helper_reporteColumna($tituloMontoExt,   'montoExt',     'Number',   true,  '120px'),
            helper_reporteColumna('Cod. Usuario',  'CodigoEmpleado', '',         false, '110px'),
            helper_reporteColumna('Comentario',    'Concepto',       '',         false, '250px', array('NoExportar' => true))
        ), 'tblFacturas');

        $resultadoFacturas = helper_reporteGeneralCreateTable($facturas['filas'], $configColumnFacturas, '0px', 'FACTURAS');
        $imprimirSeccion($resultadoFacturas, 'FACTURAS', $widthX . 'px');

        /************************************/
        /*ABONOS*/
        $configColumnAbonos = helper_reporteColumnas(array(
            helper_reporteColumna('#',          'numeroCliente',  '',         false, '40px'),
            helper_reporteColumna('No',         'Entidad',        '',         false, '100px'),
            helper_reporteColumna('Cliente',    'NombreCliente',  '',         false, '250px'),
            helper_reporteColumna('Documento',  'Documento',      '',         false, '120px'),
            helper_reporteColumna('Fecha',      'Fecha',          'DateTime', false, '150px'),
            helper_reporteColumna($tituloMontoLocal, 'montoLocal', 'Number',  true,  '120px'),
            helper_reporteColumna($tituloMontoExt,   'montoExt',   'Number',  true,  '120px'),
            helper_reporteColumna('Usuario',    'CodigoEmpleado', '',         false, '110px'),
            helper_reporteColumna('Comentario', 'Concepto',       '',         false, '250px', array('NoExportar' => true))
        ), 'tblAbonos');

        $resultadoAbonos = helper_reporteGeneralCreateTable($abonos['filas'], $configColumnAbonos, '0px', 'ABONOS');
        $imprimirSeccion($resultadoAbonos, 'ABONOS', $widthX . 'px');

        /************************************/
        /*INGRESO CAJA*/
        $configColumnIngresoCaja = helper_reporteColumnas(array(
            helper_reporteColumna('#',          'numeroCliente',  '',         false, '40px'),
            helper_reporteColumna('No',         'Entidad',        '',         false, '100px'),
            helper_reporteColumna('Caja',       'NombreCliente',  '',         false, '250px'),
            helper_reporteColumna('Documento',  'Documento',      '',         false, '120px'),
            helper_reporteColumna('Fecha',      'Fecha',          'DateTime', false, '150px'),
            helper_reporteColumna($tituloMontoLocal, 'montoLocal', 'Number',  true,  '120px'),
            helper_reporteColumna($tituloMontoExt,   'montoExt',   'Number',  true,  '120px'),
            helper_reporteColumna('Usuario',    'CodigoEmpleado', '',         false, '110px'),
            helper_reporteColumna('Tipo',       'Categoria',      '',         false, '110px'),
            helper_reporteColumna('Comentario', 'Concepto',       '',         false, '250px', array('NoExportar' => true))
        ), 'tblIngresoCaja');

        $resultadoIngresoCaja = helper_reporteGeneralCreateTable($ingCaja['filas'], $configColumnIngresoCaja, '0px', 'INGRESO CAJA');
        $imprimirSeccion($resultadoIngresoCaja, 'INGRESO CAJA', $widthX . 'px');

        /************************************/
        /*EGRESO CAJA*/
        $configColumnEgresoCaja = helper_reporteColumnas(array(
            helper_reporteColumna('#',          'numeroCliente',  '',         false, '40px'),
            helper_reporteColumna('No',         'Entidad',        '',         false, '100px'),
            helper_reporteColumna('Caja',       'NombreCliente',  '',         false, '250px'),
            helper_reporteColumna('Documento',  'Documento',      '',         false, '120px'),
            helper_reporteColumna('Fecha',      'Fecha',          'DateTime', false, '150px'),
            helper_reporteColumna($tituloMontoLocal, 'montoLocal', 'Number',  true,  '120px'),
            helper_reporteColumna($tituloMontoExt,   'montoExt',   'Number',  true,  '120px'),
            helper_reporteColumna('Usuario',    'CodigoEmpleado', '',         false, '110px'),
            helper_reporteColumna('Tipo',       'Categoria',      '',         false, '110px'),
            helper_reporteColumna('Comentario', 'Concepto',       '',         false, '250px', array('NoExportar' => true))
        ), 'tblEgresoCaja');

        $resultadoEgresoCaja = helper_reporteGeneralCreateTable($egrCaja['filas'], $configColumnEgresoCaja, '0px', 'EGRESO CAJA');
        $imprimirSeccion($resultadoEgresoCaja, 'EGRESO CAJA', $widthX . 'px');

        /************************************/
        /*GASTOS*/
        $configColumnGastos = helper_reporteColumnas(array(
            helper_reporteColumna('#',          'numeroCliente',  '',         false, '40px'),
            helper_reporteColumna('No',         'Entidad',        '',         false, '100px'),
            helper_reporteColumna('Proveedor',  'NombreCliente',  '',         false, '250px'),
            helper_reporteColumna('Documento',  'Documento',      '',         false, '120px'),
            helper_reporteColumna('Fecha',      'Fecha',          'DateTime', false, '150px'),
            helper_reporteColumna($tituloMontoLocal, 'montoLocal', 'Number',  true,  '120px'),
            helper_reporteColumna($tituloMontoExt,   'montoExt',   'Number',  true,  '120px'),
            helper_reporteColumna('Usuario',    'CodigoEmpleado', '',         false, '110px'),
            helper_reporteColumna('Tipo',       'Categoria',      '',         false, '110px'),
            helper_reporteColumna('Comentario', 'Concepto',       '',         false, '250px', array('NoExportar' => true))
        ), 'tblGastos');

        $resultadoGastos = helper_reporteGeneralCreateTable($gastos['filas'], $configColumnGastos, '0px', 'GASTOS');
        $imprimirSeccion($resultadoGastos, 'GASTOS', $widthX . 'px');

        /************************************/
        /*RESUMEN POR SECCION: cantidades y totales por moneda (antes en el pie de cada seccion)*/
        $detailResumen = array(
            array('concepto' => 'Facturas Contado', 'cantidad' => $cantFacturasContado, 'totalLocal' => $sumFacturasContadoLocal, 'totalExt' => $sumFacturasContadoExt),
            array('concepto' => 'Facturas Credito', 'cantidad' => $cantFacturasCredito, 'totalLocal' => $sumFacturasCreditoLocal, 'totalExt' => $sumFacturasCreditoExt),
            array('concepto' => 'Facturas',         'cantidad' => $facturas['cantidad'], 'totalLocal' => $facturas['totalLocal'],  'totalExt' => $facturas['totalExt']),
            array('concepto' => 'Abonos',           'cantidad' => $abonos['cantidad'],   'totalLocal' => $abonos['totalLocal'],    'totalExt' => $abonos['totalExt']),
            array('concepto' => 'Ingreso Caja',     'cantidad' => $ingCaja['cantidad'],  'totalLocal' => $ingCaja['totalLocal'],   'totalExt' => $ingCaja['totalExt']),
            array('concepto' => 'Egreso Caja',      'cantidad' => $egrCaja['cantidad'],  'totalLocal' => $egrCaja['totalLocal'],   'totalExt' => $egrCaja['totalExt']),
            array('concepto' => 'Gastos',           'cantidad' => $gastos['cantidad'],   'totalLocal' => $gastos['totalLocal'],    'totalExt' => $gastos['totalExt'])
        );

        //Sin Total en el pie: sumar ingresos con egresos no tiene sentido
        $configColumnResumen = helper_reporteColumnas(array(
            helper_reporteColumna('Concepto',         'concepto',   '',       false, '250px'),
            helper_reporteColumna('Cant.',            'cantidad',   '',       false, '100px', array('Alineacion' => 'Right')),
            helper_reporteColumna(trim('Total ' . $monedaLocal), 'totalLocal', 'Number', false, '150px'),
            helper_reporteColumna(trim('Total ' . $monedaExt),   'totalExt',   'Number', false, '150px')
        ), 'tblResumenArqueo');

        $resultadoResumen = helper_reporteGeneralCreateTable($detailResumen, $configColumnResumen, '0px', 'RESUMEN');
        $imprimirSeccion($resultadoResumen, 'RESUMEN', $widthX . 'px');

        //Total de caja por moneda: facturas + abonos + ingresos - egresos - gastos
        $totalCajaLocal = $sumFacturasContadoLocal + $sumFacturasCreditoLocal + $abonos['totalLocal'] + $ingCaja['totalLocal'] - $egrCaja['totalLocal'] - $gastos['totalLocal'];
        $totalCajaExt   = $sumFacturasContadoExt   + $sumFacturasCreditoExt   + $abonos['totalExt']   + $ingCaja['totalExt']   - $egrCaja['totalExt']   - $gastos['totalExt'];
        ?>

        <table class="pr-head" style="width:650px;">
            <thead>
                <tr>
                    <th style="text-align:left;background-color:#00a676;color:white;">TOTAL C&Oacute;RDOBAS:</th>
                    <th style="text-align:right;background-color:#00a676;color:white;"><?php echo $monedaLocal . ' ' . number_format($totalCajaLocal, 2, '.', ','); ?></th>
                </tr>
                <tr>
                    <th style="text-align:left;background-color:#00a676;color:white;">TOTAL D&Oacute;LARES:</th>
                    <th style="text-align:right;background-color:#00a676;color:white;"><?php echo $monedaExt . ' ' . number_format($totalCajaExt, 2, '.', ','); ?></th>
                </tr>
            </thead>
        </table>
        <br/>

        <?php
        helper_reporteGeneralCreateFirmaMulti(
            $objFirmaEncription,
            $columnX,
            $widthX . 'px',
            array('tblFacturas', 'tblAbonos', 'tblIngresoCaja', 'tblEgresoCaja', 'tblGastos', 'tblResumenArqueo')
        );
        ?>
    </body>
</html>
