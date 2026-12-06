<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />

        <?php
        echo helper_reporteGeneralCreateStyle();
        ?>

        <style>
            @media print {
                body {
                    font-size:<?php echo $objParameterTamanoLetra; ?>
                }
            }
        </style>
    </head>
    <body style="font-family:monospace;font-size:<?php echo $objParameterTamanoLetra; ?>;margin:0px 0px 0px 0px">

        <?php
        $objDetail              = isset($objDetail) ? $objDetail : NULL;
        $objListItem            = isset($objListItem) ? $objListItem : NULL;
        $objListEmployeer       = isset($objListEmployeer) ? $objListEmployeer : NULL;
        $objTransaccionMaster   = isset($objTransaccionMaster) ? $objTransaccionMaster : NULL;
        $formato                = isset($formato) ? $formato : "";

        //Colaboradores a mostrar: todos ("-1,0") o solo los seleccionados en el filtro
        $bodegasArray           = explode(",", $employerListID);
        $bodegasArrayTodas      = $employerListID == "-1,0" ? "true" : "false";
        $listaColaboradores     = array();
        if($objListEmployeer)
        {
            foreach($objListEmployeer as $iele)
            {
                if($bodegasArrayTodas == "true" || in_array($iele->entityID, $bodegasArray))
                    $listaColaboradores[] = $iele;
            }
        }

        //Seccion 1: cantidad por Estado (filas) y Colaborador (columnas)
        $columnasEstado         = array(helper_reporteColumna("Estado", "Estado", "", false, "220px"));
        foreach($listaColaboradores as $iele)
            $columnasEstado[]   = helper_reporteColumna($iele->employeNumber."<br/>".$iele->firstName, "emp_".$iele->entityID, "Number", false, "120px");

        //Se toma la primera fila del detalle que coincida con Estado y nombre del colaborador; si no hay, 0
        $detalleEstado          = array();
        if($objListItem && $objDetail)
        {
            foreach($objListItem as $ielement)
            {
                $fila           = array("Estado" => $ielement);
                foreach($listaColaboradores as $iele)
                {
                    $ieleName   = $iele->firstName;
                    $w          = array_filter($objDetail, function($var) use ($ielement, $ieleName) {
                                    return $var["Estado"] == $ielement && $var["firstName"] == $ieleName;
                                  });
                    $w          = reset($w);
                    $fila["emp_".$iele->entityID] = ($w === false) ? 0 : $w["Cantidad"];
                }
                $detalleEstado[] = $fila;
            }
        }

        $configColumnEstado     = helper_reporteColumnas($columnasEstado, "tablaEstado");
        $resultadoEstado        = helper_reporteGeneralCreateTable($detalleEstado, $configColumnEstado, '0px', NULL, NULL);

        //Seccion 2: documentos de taller
        if($formato == "tabla")
        {
            //Formato TABLA: cada dato del documento en su propia columna
            $detalleDocumento   = array();
            if($objTransaccionMaster)
            {
                foreach($objTransaccionMaster as $w)
                {
                    $w["colaborador"]   = $w["employeNumber"]." ".$w["firstNameEmployer"];
                    $detalleDocumento[] = $w;
                }
            }

            $configColumnDoc    = helper_reporteColumnas([
                helper_reporteColumna("Documento",   "transactionNumber",   "", false, "120px"),
                helper_reporteColumna("Fecha",       "transactionOn",       "", false, "150px"),
                helper_reporteColumna("Cod Cliente", "customerNumber",      "", false, "120px"),
                helper_reporteColumna("Cliente",     "firstName",           "", false, "220px"),
                helper_reporteColumna("Colaborador", "colaborador",         "", false, "200px"),
                helper_reporteColumna("Factura",     "note",                "", false, "120px"),
                helper_reporteColumna("Problema",    "reference2",          "", false, "250px"),
                helper_reporteColumna("Nota",        "reference1",          "", false, "250px"),
                helper_reporteColumna("Solucion",    "reference3",          "", false, "250px"),
                helper_reporteColumna("Estado",      "estado_equipo",       "", false, "150px"),
                helper_reporteColumna("Modelo",      "modelo",              "", false, "150px"),
                helper_reporteColumna("Articulo",    "articulo",            "", false, "200px"),
                helper_reporteColumna("Otra Desc",   "referenceClientName", "", false, "200px"),
                helper_reporteColumna("Referencias", "detalles",            "", false, "250px")
            ], "tablaDocumento");
        }
        else
        {
            //Formato DEFAULT: datos del documento y, en una columna de detalle, sus datos uno por linea
            $detalleDocumento   = array();
            if($objTransaccionMaster)
            {
                foreach($objTransaccionMaster as $w)
                {
                    $w["colaborador"]   = $w["employeNumber"]." ".$w["firstNameEmployer"];
                    $w["detalleTaller"] =
                        "<b>Problema:</b>".$w["reference2"].
                        "<br/><b>Nota:</b>".$w["reference1"].
                        "<br/><b>Solucion:</b>".$w["reference3"].
                        "<br/><b>Estado:</b>".$w["estado_equipo"].
                        "<br/><b>Modelo:</b>".$w["modelo"].
                        "<br/><b>Articulo:</b>".$w["articulo"].
                        "<br/><b>Otra Desc:</b>".$w["referenceClientName"].
                        "<br/><b>Referencias:</b>".$w["detalles"];
                    $detalleDocumento[] = $w;
                }
            }

            $configColumnDoc    = helper_reporteColumnas([
                helper_reporteColumna("Documento",   "transactionNumber",   "", false, "120px"),
                helper_reporteColumna("Fecha",       "transactionOn",       "", false, "150px"),
                helper_reporteColumna("Cod Cliente", "customerNumber",      "", false, "120px"),
                helper_reporteColumna("Cliente",     "firstName",           "", false, "220px"),
                helper_reporteColumna("Colaborador", "colaborador",         "", false, "200px"),
                helper_reporteColumna("Factura",     "note",                "", false, "120px"),
                helper_reporteColumna("Detalle",     "detalleTaller",       "", false, "400px", array("Style" => "white-space:normal;vertical-align:top;"))
            ], "tablaDocumento");
        }

        $resultadoDoc           = helper_reporteGeneralCreateTable($detalleDocumento, $configColumnDoc, '0px', NULL, NULL);

        //El encabezado y la firma toman el ancho de la tabla mas ancha
        $columnasMax            = max($resultadoEstado["columnas"], $resultadoDoc["columnas"]);
        $widthMax               = ((float)$resultadoEstado["width"] >= (float)$resultadoDoc["width"]) ? $resultadoEstado["width"] : $resultadoDoc["width"];

        echo helper_reporteGeneralCreateEncabezado(
            'REPORTE DE TALLER',
            $objCompany->name,
            $columnasMax,
            'DEL '.$objStartOn.' AL '.$objEndOn,
            "",
            "",
            $widthMax
        );

        echo '<br/>';
        echo $resultadoEstado["table"] ? $resultadoEstado["table"] : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        echo $resultadoDoc["table"] ? $resultadoDoc["table"] : '<p>No hay documentos a mostrar con los filtros indicados.</p>';
        echo '<br/>';

        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, $columnasMax, $widthMax, array("tablaEstado", "tablaDocumento"));
        ?>

    </body>
</html>
