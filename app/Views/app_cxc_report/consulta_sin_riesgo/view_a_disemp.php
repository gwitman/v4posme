<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />
        <?php echo helper_reporteGeneralCreateStyle(); ?>
    </head>
    <body style="font-family:monospace;font-size:smaller;margin:0px">

        <?php
        //Valor escalar de una propiedad del JSON de SinRiesgo ("" si no existe o viene como objeto vacio)
        $valor = function($objeto, $propiedad){
            return (is_object($objeto) && isset($objeto->$propiedad) && is_scalar($objeto->$propiedad)) ? $objeto->$propiedad : "";
        };

        //Lista de objetos de una seccion a arreglo de filas
        $filas = function($seccion, $campos) use ($valor, $objDetail){
            $resultado = array();
            if(isset($objDetail[$seccion]) && $objDetail[$seccion])
                foreach($objDetail[$seccion] as $ws){
                    $fila = array();
                    foreach($campos as $campo)
                        $fila[$campo] = $valor($ws, $campo);
                    $resultado[] = $fila;
                }
            return $resultado;
        };

        //Operaciones de credito: una fila por credito con los mismos datos que la ficha anterior.
        //Si el numero de credito es una factura propia (abreviatura + FAC) la entidad es la empresa.
        $creditos = function($lista) use ($valor, $objCompany){
            $resultado  = array();
            $cantidad   = 0;
            if($lista)
                foreach($lista as $ws){
                    $cantidad++;
                    $numeroCredito  = (string)$valor($ws, "NumeroCredito");
                    $estado         = (string)$valor($ws, "EstadoOP");
                    $recuperacion   = (string)$valor($ws, "FormaRecuperacion");
                    $resultado[]    = array(
                        "Numero"                => $cantidad,
                        "NumeroCredito"         => $numeroCredito,
                        "Entidad"               => strpos($numeroCredito, $objCompany->abreviature.'FAC') !== false ? $objCompany->name : $valor($ws, "Entidad"),
                        "TipoObligacion"        => strtolower((string)$valor($ws, "TipoObligacion")),
                        "FechaReporte"          => helper_DateToSpanish($valor($ws, "FechaReporte"),"Y-M-d"),
                        "MontoAutorizado"       => round((float)$valor($ws, "MontoAutorizado"),2),
                        "TipoCredito"           => strtolower((string)$valor($ws, "TipoCredito")),
                        "FechaDesembolso"       => helper_DateToSpanish($valor($ws, "FechaDesembolso"),"Y-M-d"),
                        "SaldoDeuda"            => round((float)$valor($ws, "SaldoDeuda"),2),
                        "TipoGarantia"          => strtolower(substr((string)$valor($ws, "TipoGarantia"),0,26)),
                        "Departamento"          => strtolower((string)$valor($ws, "Departamento")),
                        "MontoVencido"          => round((float)$valor($ws, "MontoVencido"),2),
                        "Estado"                => "<span style='color: ".helper_GetColorSinRiesgo($estado).";'>".strtolower($estado)."</span>",
                        "FormaDePago"           => strtolower((string)$valor($ws, "FormaDePago")),
                        "AntiguedadMoraEnDias"  => $valor($ws, "AntiguedadMoraEnDias"),
                        "FormaRecuperacion"     => "<span style='color: ".helper_GetColorSinRiesgo($recuperacion).";'>".strtolower($recuperacion)."</span>",
                        "PlazoMeses"            => $valor($ws, "PlazoMeses"),
                        "Cuota"                 => round((float)$valor($ws, "Cuota"),2)
                    );
                }
            return $resultado;
        };

        $columnasCredito = function($idTable){
            return helper_reporteColumnas([
                helper_reporteColumna("#",                      "Numero",               "",       false, "50px"),
                helper_reporteColumna("Numero de credito",      "NumeroCredito",        "",       false, "160px"),
                helper_reporteColumna("Entidad",                "Entidad",              "",       false, "250px"),
                helper_reporteColumna("Tipo de Obligación",     "TipoObligacion",       "",       false, "150px"),
                helper_reporteColumna("Fecha de Reporte",       "FechaReporte",         "",       false, "120px"),
                helper_reporteColumna("Monto Autorizado (C$)",  "MontoAutorizado",      "Number", false, "130px"),
                helper_reporteColumna("Tipo de Crédito",        "TipoCredito",          "",       false, "150px"),
                helper_reporteColumna("Fecha de Desembolso",    "FechaDesembolso",      "",       false, "120px"),
                helper_reporteColumna("Saldo de Deuda (C$)",    "SaldoDeuda",           "Number", false, "130px"),
                helper_reporteColumna("Tipo de Garantia",       "TipoGarantia",         "",       false, "200px"),
                helper_reporteColumna("Departamento",           "Departamento",         "",       false, "130px"),
                helper_reporteColumna("Monto Vencido (C$)",     "MontoVencido",         "Number", false, "130px"),
                helper_reporteColumna("Estado",                 "Estado",               "",       false, "120px"),
                helper_reporteColumna("Forma de Pago",          "FormaDePago",          "",       false, "120px"),
                helper_reporteColumna("Antiguedad Mora",        "AntiguedadMoraEnDias", "",       false, "100px"),
                helper_reporteColumna("Forma de Recuperación",  "FormaRecuperacion",    "",       false, "150px"),
                helper_reporteColumna("Plazo",                  "PlazoMeses",           "",       false, "80px"),
                helper_reporteColumna("Valor Cuota (C$)",       "Cuota",                "Number", false, "120px")
            ], $idTable);
        };

        $persona            = isset($objDetail["Persona"]) ? $objDetail["Persona"] : NULL;
        $subtitulo          = 'CEDULA DE IDENTIDAD. '.$valor($persona, "NumeroDocumentoIdentidad").' NOMBRE: '.$valor($persona, "NombreRazonSocial");

        $configDirecciones  = helper_reporteColumnas([
            helper_reporteColumna("Referencia",     "Referencia",   "", false, "150px"),
            helper_reporteColumna("Departamento",   "Departamento", "", false, "150px"),
            helper_reporteColumna("Municipio",      "Municipio",    "", false, "150px"),
            helper_reporteColumna("Direccion",      "Direccion",    "", false, "500px")
        ], "myReportDirecciones");

        $configTelefonos    = helper_reporteColumnas([
            helper_reporteColumna("Referencia",     "Referencia",   "", false, "150px"),
            helper_reporteColumna("Telefono",       "Telefono",     "", false, "150px")
        ], "myReportTelefonos");

        $configConsultas    = helper_reporteColumnas([
            helper_reporteColumna("Numero",         "Cantidad",      "", false, "100px"),
            helper_reporteColumna("Fecha",          "FechaConsulta", "", false, "150px"),
            helper_reporteColumna("Empresa",        "Entidad",       "", false, "350px")
        ], "myReportConsultas");

        $resultadoDirecciones   = helper_reporteGeneralCreateTable($filas("Direcciones", array("Referencia","Departamento","Municipio","Direccion")), $configDirecciones, '0px', 'Direcciones', NULL);
        $resultadoTelefonos     = helper_reporteGeneralCreateTable($filas("Telefonos",   array("Referencia","Telefono")),                            $configTelefonos,   '0px', 'Telefonos', NULL);
        $resultadoVigentes      = helper_reporteGeneralCreateTable($creditos(isset($objDetail["CreditosVigentes"])   ? $objDetail["CreditosVigentes"]   : NULL), $columnasCredito("myReportVigentes"),   '0px', 'Detalle de operaciones de credito', NULL);
        $resultadoCancelados    = helper_reporteGeneralCreateTable($creditos(isset($objDetail["CreditosCancelados"]) ? $objDetail["CreditosCancelados"] : NULL), $columnasCredito("myReportCancelados"), '0px', 'Detalle de operaciones de creditos cancelados', NULL);
        $resultadoConsultas     = helper_reporteGeneralCreateTable($filas("Consultas",   array("Cantidad","FechaConsulta","Entidad")),               $configConsultas,   '0px', 'Listado de consultas', NULL);

        //Secciones del informe de SinRiesgo que este reporte no detalla (se muestran solo como titulo)
        $seccionesSinDetalle    = array(
            'Detalle de operaciones de creditos activos grupos solidarios',
            'Detalle de tarjetas de credito',
            'Detalle de operaciones de creditos saneados',
            'Detalle de operaciones de creditos saneados grupos solidarios',
            'Detalle de operaciones de creditos cancelados grupos solidarios',
            'Detalle de nota de prensas',
            'Detalle de operaciones de servicios publicos'
        );

        $sinDatos = function($resultado, $titulo){
            return $resultado["table"] ? $resultado["table"] : '<p>'.mb_strtoupper($titulo, 'UTF-8').': No hay datos a mostrar.</p>';
        };

        echo helper_reporteGeneralCreateEncabezado('REPORTE DE CREDITO', $objCompany->name, $resultadoVigentes["columnas"], $subtitulo, "", "", $resultadoVigentes["width"]);
        echo '<br/>';
        echo $sinDatos($resultadoDirecciones, 'Direcciones');
        echo '<br/>';
        echo $sinDatos($resultadoTelefonos, 'Telefonos');
        echo '<br/>';
        echo $sinDatos($resultadoVigentes, 'Detalle de operaciones de credito');
        echo '<br/>';
        foreach(array_slice($seccionesSinDetalle, 0, 4) as $seccion)
            echo '<p>'.mb_strtoupper($seccion, 'UTF-8').'</p>';
        echo '<br/>';
        echo $sinDatos($resultadoCancelados, 'Detalle de operaciones de creditos cancelados');
        echo '<br/>';
        foreach(array_slice($seccionesSinDetalle, 4) as $seccion)
            echo '<p>'.mb_strtoupper($seccion, 'UTF-8').'</p>';
        echo '<br/>';
        echo $sinDatos($resultadoConsultas, 'Listado de consultas');
        echo '<br/>';
        helper_reporteGeneralCreateFirmaMulti(
            $objFirmaEncription,
            $resultadoVigentes["columnas"],
            $resultadoVigentes["width"],
            ["myReportVigentes", "myReportDirecciones", "myReportTelefonos", "myReportCancelados", "myReportConsultas"]
        );
        ?>

    </body>
</html>
