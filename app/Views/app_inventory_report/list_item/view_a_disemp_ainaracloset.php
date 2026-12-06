<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title><?php echo $objFirmaEncription; ?></title>
        <meta name="viewport"           content="width=device-width, initial-scale=1.0">
        <meta name="application-name"   content="dsemp" />
        <?php
        echo helper_reporteGeneralCreateStyle();

        //Tamano de letra y alto de fila configurables por empresa
        $tamanoLetra    = (isset($objParameterTamanoLetra) && trim((string)$objParameterTamanoLetra) != "") ? trim((string)$objParameterTamanoLetra) : "smaller";
        $altoFila       = isset($objParameterAltoDeLaFila) ? trim((string)$objParameterAltoDeLaFila) : "";
        $altoFila       = is_numeric($altoFila) ? $altoFila."px" : $altoFila;
        $estiloFila     = $altoFila != "" ? array("EstiloFila" => "height:".$altoFila) : array();
        ?>
    </head>
    <body style="font-family:monospace;font-size:<?php echo $tamanoLetra; ?>;margin:0px">

        <?php
        //Separacion por moneda (campo Moneda), igual que la vista anterior:
        //Cordoba = todo lo que no es "Dolar"; Dolar = todo lo que no es "Cordoba"
        $detalleCordoba = array();
        $detalleDolar   = array();
        if($objDetail){
            foreach($objDetail as $i){
                $i["itemNumberCorto"]   = substr($i["itemNumber"], -15);
                $i["costoTotal"]        = (float)$i["cost"] * (float)$i["quantity"];
                $i["valorTotal"]        = (float)$i["price"] * (float)$i["quantity"];

                if($i["Moneda"] != "Dolar")
                    $detalleCordoba[]   = $i;
                if($i["Moneda"] != "Cordoba")
                    $detalleDolar[]     = $i;
            }
        }

        //Mismas columnas para ambas tablas; cambia el id de la tabla y el simbolo de moneda
        $permisoCosto       = isset($objPermissionNotMostrarCosto) ? $objPermissionNotMostrarCosto : "false";
        $columnasPorMoneda  = function($idTable, $simbolo) use ($estiloFila, $permisoCosto){
            $configColumn   = helper_reporteColumnas([
                helper_reporteColumna("Codigo",      "itemNumberCorto", "",       false, "120px", $estiloFila),
                helper_reporteColumna("Nombre",      "itemName",        "",       false, "300px"),
                helper_reporteColumna("Cantidad",    "quantity",        "Number", true,  "100px"),
                helper_reporteColumna("Costo",       "cost",            "Number", false, "120px", array("Promedio" => true, "Permiso" => "COSTO", "FiledSoucePrefixCustom" => $simbolo)),
                helper_reporteColumna("Costo T.",    "costoTotal",      "Number", true,  "140px", array("Permiso" => "COSTO", "FiledSoucePrefixCustom" => $simbolo)),
                helper_reporteColumna("Precio",      "price",           "Number", false, "120px", array("Promedio" => true, "FiledSoucePrefixCustom" => $simbolo)),
                helper_reporteColumna("Valor total", "valorTotal",      "Number", true,  "140px", array("FiledSoucePrefixCustom" => $simbolo))
            ], $idTable);

            return helper_reporteGeneralAplicarPermisoColumnas($configColumn, $permisoCosto);
        };

        $resultadoCordoba   = helper_reporteGeneralCreateTable($detalleCordoba, $columnasPorMoneda("myReportCordoba", "C$"), '0px', 'Inventario en Córdoba', NULL);
        $resultadoDolar     = helper_reporteGeneralCreateTable($detalleDolar,   $columnasPorMoneda("myReportDolar",   "$"),  '0px', 'Inventario en Dolares', NULL);

        echo helper_reporteGeneralCreateEncabezado('LISTA DE ITEM', $objCompany->name, $resultadoCordoba["columnas"], "", "", "", $resultadoCordoba["width"]);
        echo '<br/>';
        echo $resultadoCordoba["table"] ? $resultadoCordoba["table"] : '<p>INVENTARIO EN CÓRDOBA: No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        echo $resultadoDolar["table"] ? $resultadoDolar["table"] : '<p>INVENTARIO EN DOLARES: No hay datos a mostrar con los filtros indicados.</p>';
        echo '<br/>';
        helper_reporteGeneralCreateFirmaMulti($objFirmaEncription, $resultadoCordoba["columnas"], $resultadoCordoba["width"], ["myReportCordoba", "myReportDolar"]);
        ?>

    </body>
</html>
