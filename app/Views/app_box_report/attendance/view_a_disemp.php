<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>REPORTE DE ASISTENCIA</title>
        <meta name="viewport"         content="width=device-width, initial-scale=1.0">
        <meta name="application-name" content="dsemp" />

        <?php echo helper_reporteGeneralCreateStyle(); ?>
    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px 0px 0px 0px">

        <?php
        $widthX  = 470;
        $columnX = 3;

        echo helper_reporteGeneralCreateEncabezado(
            'RESUMEN DE ASISTENCIA',
            $objCompany->name,
            $columnX,
            'DEL ' . $startOn . ' AL ' . $endOn,
            'FECHA DE REPORTE: ' . $dateCurrent,
            'USUARIO: ' . ($obUserModel ? $obUserModel->nickname : 'TODOS'),
            $widthX . 'px'
        );
        ?>
        <br/>

        <?php
        $configColumnAsistencia = helper_reporteColumnas(array(
            helper_reporteColumna('Numero',    'transactionNumber', '', false, '130px'),
            helper_reporteColumna('Nombre',    'firstName',         '', false, '220px'),
            helper_reporteColumna('Solvencia', 'solvencia',         '', false, '120px')
        ), 'tblAsistencia');

        $resultadoAsistencia = helper_reporteGeneralCreateTable($objDetail, $configColumnAsistencia, '0px', 'ASISTENCIA');

        if ($resultadoAsistencia['table'] !== 0) {
            echo $resultadoAsistencia['table'];
        } else {
            echo '<table class="pr-head" style="width:' . $widthX . 'px;"><thead><tr><th style="text-align:left;background-color:#00628e;color:white;">ASISTENCIA: SIN REGISTROS</th></tr></thead></table>';
        }
        ?>
        <br/><br/><br/><br/>

        <!-- Bloque de firmas: no es tabular, se conserva -->
        <table style="width:<?php echo $widthX; ?>px;">
            <tr><td style="text-align:center">---------------------------</td></tr>
            <tr><td style="text-align:center">Revizado</td></tr>
            <tr><td style="text-align:center">&nbsp;</td></tr>
            <tr><td style="text-align:center">&nbsp;</td></tr>
            <tr><td style="text-align:center">&nbsp;</td></tr>
            <tr><td style="text-align:center">---------------------------</td></tr>
            <tr><td style="text-align:center">Autorizado</td></tr>
            <tr><td style="text-align:center">&nbsp;</td></tr>
            <tr><td style="text-align:center">******* fin reporte *******</td></tr>
        </table>
        <br/>

        <?php
        helper_reporteGeneralCreateFirmaMulti(
            $objFirmaEncription,
            $columnX,
            $widthX . 'px',
            array('tblAsistencia')
        );
        ?>
    </body>
</html>
