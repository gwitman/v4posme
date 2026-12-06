<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>
        <?php echo helper_reporteGeneralPaginaA4('landscape'); ?>

    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px">

        <?php
        //Nivel segun los segmentos del numero de cuenta (ej. 01-02-03 = nivel 3); cuentas no operativas en negrita
        $filas = array();
        if($objDetail){
            foreach($objDetail as $fila){
                $fila               = (array)$fila;
                $segmentos          = preg_split('/[^0-9A-Za-z]+/', trim((string)$fila["accountNumber"]), -1, PREG_SPLIT_NO_EMPTY);
                $fila["_nivel"]     = max(1, count($segmentos));
                $fila["_grupo"]     = !(bool)$fila["isOperative"];
                $filas[]            = $fila;
            }
        }

        //Totales del procedimiento (suma de las cuentas raiz), igual que antes
        $totalDebito            = (isset($objSumary["debit"]) && is_numeric($objSumary["debit"])) ? (float)$objSumary["debit"] : 0;
        $totalCredito           = (isset($objSumary["credit"]) && is_numeric($objSumary["credit"])) ? (float)$objSumary["credit"] : 0;

        $periodo                = $objCycle ? helper_DateToSpanish($objCycle->startOn, "Y-F") : "";

        $columnas = array(
            array('titulo' => 'Cuenta',        'campo' => 'accountNumber', 'tipo' => 'texto',  'ancho' => '14%'),
            array('titulo' => 'Nombre',        'campo' => 'name',          'tipo' => 'cuenta', 'ancho' => '34%'),
            array('titulo' => 'Saldo inicial', 'campo' => 'balanceStart',  'tipo' => 'monto',  'ancho' => '13%'),
            array('titulo' => 'Debito',        'campo' => 'debit',         'tipo' => 'monto',  'ancho' => '13%'),
            array('titulo' => 'Credito',       'campo' => 'credit',        'tipo' => 'monto',  'ancho' => '13%'),
            array('titulo' => 'Saldo final',   'campo' => 'balanceEnd',    'tipo' => 'monto',  'ancho' => '13%')
        );

        $secciones = array(
            array(
                'titulo'    => 'CUENTAS',
                'id'        => 'tblBalanza',
                'filas'     => $filas
            )
        );

        $opciones = array(
            'prefijo'           => 'C$',
            'mensajeVacio'      => 'SIN MOVIMIENTOS',
            'totalesGenerales'  => array(
                array('etiqueta' => 'DEBITOS',  'valores' => array('debit' => $totalDebito)),
                array('etiqueta' => 'CREDITOS', 'valores' => array('credit' => $totalCredito))
            ),
            'cuadre'            => array(
                'etiquetaA' => 'DEBITOS',
                'valorA'    => $totalDebito,
                'etiquetaB' => 'CREDITOS',
                'valorB'    => $totalCredito
            )
        );

        echo helper_reporteGeneralCreateEncabezado('BALANZA DE COMPROBACION', $objCompany->name, count($columnas), 'DEL '.$periodo, "", "", '100%');
        echo '<br/>';
        $ids = array();
        echo helper_reporteContableSecciones($secciones, $columnas, $opciones, $ids);
        echo helper_reporteContableFirmas();
        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, count($columnas), '100%', $ids);
        ?>

    </body>
</html>
