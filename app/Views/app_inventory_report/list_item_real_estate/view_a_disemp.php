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
        //Columnas de detalle interno: se ven en pantalla pero no salen en el Excel ni al imprimir
        $noExportar         = array('NoExportar' => true);

        $configColumn       = helper_reporteColumnas([
            helper_reporteColumna("Fecha de enlistamiento", "Fecha de enlistamiento", "", false, "80px"),
            helper_reporteColumna("Fecha de actualizacion", "Fecha de actualizacion", "", false, "80px"),
            helper_reporteColumna("Tipo de casa",           "Tipo de casa",           "", false, "80px"),
            helper_reporteColumna("Proposito",              "Proposito",              "", false, "80px"),
            helper_reporteColumna("Amueblado",              "Amueblado",              "", false, "80px", $noExportar),
            helper_reporteColumna("Disponible",             "Disponible",             "", false, "80px"),
            helper_reporteColumna("Ubicacion",              "Ubicacion",              "", false, "80px"),
            helper_reporteColumna("Zona",                   "Zona",                   "", false, "80px", $noExportar),
            helper_reporteColumna("Condominio",             "Condominio",             "", false, "80px", $noExportar),
            helper_reporteColumna("Agente",                 "Agente",                 "", false, "80px"),
            helper_reporteColumna("ID Encuentra 24",        "ID Encuentra 24",        "", false, "80px"),
            helper_reporteColumna("Pagina Web",             "Pagina Web",             "", false, "80px", $noExportar),
            helper_reporteColumna("Link Youtube",           "Link Youtube",           "", false, "80px", $noExportar),
            helper_reporteColumna("Precio Venta",           "Precio Venta",           "", false, "80px"),
            helper_reporteColumna("Precio Renta",           "Precio Renta",           "", false, "80px"),
            helper_reporteColumna("Area de contruccion M2", "Area de contruccion M2", "", false, "80px", $noExportar),
            helper_reporteColumna("Area de terreno V2",     "Area de terreno V2",     "", false, "80px", $noExportar),
            helper_reporteColumna("Niveles",                "Niveles",                "", false, "80px", $noExportar),
            helper_reporteColumna("Habitaciones",           "Habitaciones",           "", false, "80px", $noExportar),
            helper_reporteColumna("Baños",                  "Baños",                  "", false, "80px", $noExportar),
            helper_reporteColumna("Baño de servicio",       "Baño de servicio",       "", false, "80px", $noExportar),
            helper_reporteColumna("Baño de visita",         "Baño de visita",         "", false, "80px", $noExportar),
            helper_reporteColumna("Cuarto de servicio",     "Cuarto de servicio",     "", false, "80px", $noExportar),
            helper_reporteColumna("Walk in closet",         "Walk in closet",         "", false, "80px", $noExportar),
            helper_reporteColumna("Aires",                  "Aires",                  "", false, "80px", $noExportar),
            helper_reporteColumna("Piscina privada",        "Piscina privada",        "", false, "80px", $noExportar),
            helper_reporteColumna("Area club con piscina",  "Area club con piscina",  "", false, "80px", $noExportar),
            helper_reporteColumna("Hora de visita",         "Hora de visita",         "", false, "80px", $noExportar),
            helper_reporteColumna("Acepta mascota",         "Acepta mascota",         "", false, "80px", $noExportar),
            helper_reporteColumna("Diseño de propiedad",    "Diseño de propiedad",    "", false, "80px", $noExportar),
            helper_reporteColumna("Estilo de cocina",       "Estilo de cocina",       "", false, "80px", $noExportar),
            helper_reporteColumna("Corretaje",              "Corretaje",              "", false, "80px"),
            helper_reporteColumna("Plan de referido",       "Plan de referido",       "", false, "80px", $noExportar),
            helper_reporteColumna("Nombre",                 "Nombre",                 "", false, "80px"),
            helper_reporteColumna("Pagina Web Link",        "Pagina Web Link",        "", false, "80px"),
            helper_reporteColumna("Otros Link",             "Otros Link",             "", false, "80px", $noExportar),
            helper_reporteColumna("Foto",                   "Foto",                   "", false, "80px", $noExportar),
            helper_reporteColumna("Google",                 "Google",                 "", false, "80px", $noExportar),
            helper_reporteColumna("Exclusividad de agente", "Exclusividad de agente", "", false, "80px", $noExportar),
            helper_reporteColumna("Moneda",                 "Moneda",                 "", false, "80px", $noExportar),
            helper_reporteColumna("Telefono",               "Telefono",               "", false, "80px")
        ], "myReport");
        $configColumn       = helper_reporteGeneralAplicarPermisoColumnas($configColumn, isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false");
        $resultado          = helper_reporteGeneralCreateTable($objDetail, $configColumn, '0px', NULL, NULL);

        echo helper_reporteGeneralCreateEncabezado('DETALLE DE INMUEBLES', $objCompany->name, $resultado["columnas"], 'DEL '.$objStartOn.' AL '.$objEndOn, "", "", $resultado["width"]);
        echo '<br/>';
        echo $resultado["table"] ? str_replace("[[BASE_URL]]", base_url(), $resultado["table"]) : '<p>No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirma($objFirmaEncription, $resultado["columnas"], $resultado["width"], "myReport");
        ?>
    </body>
</html>
