<?php
//Detalle de un concepto de la planilla para un colaborador (se abre en otra pestaña).
//Cada columna: [titulo, funcion que devuelve el texto de la fila, es numero]
$monto = function ($valor) { return number_format((float)$valor, 2); };
$fecha = function ($valor) { return substr((string)$valor, 0, 10); };

if ($isApplied) {
    $columnas = array(
        array($concepto === "prestamos" ? "Abono" : "Adelanto", function ($r) { return $r->transactionNumber; }, false),
        array($concepto === "prestamos" ? "Crédito" : "Referencia", function ($r) { return $r->reference1; }, false),
        array("Fecha", function ($r) use ($fecha) { return $fecha($r->transactionOn); }, false),
        array("Saldo anterior", function ($r) use ($monto) { return $monto($r->balanceBefore); }, true),
        array("Saldo nuevo", function ($r) use ($monto) { return $monto($r->balanceAfter); }, true),
        array("Descontado", function ($r) use ($monto) { return $monto($r->amount); }, true)
    );
} elseif ($concepto === "comision") {
    $columnas = array(
        array("Fecha", function ($r) use ($fecha) { return $fecha($r->transactionOn); }, false),
        array("Factura", function ($r) { return $r->transactionNumber; }, false),
        array("Cliente", function ($r) { return $r->customerName; }, false),
        array("Producto", function ($r) { return $r->itemNameLog; }, false),
        array("Cantidad", function ($r) use ($monto) { return $monto($r->quantity); }, true),
        array("Precio", function ($r) use ($monto) { return $r->currencySimbol . " " . $monto($r->unitaryAmount); }, true),
        array("Venta", function ($r) use ($monto) { return $r->currencySimbol . " " . $monto($r->amount); }, true),
        array("Comisión", function ($r) use ($monto) { return $monto($r->commission); }, true)
    );
} elseif ($concepto === "adelantos") {
    $columnas = array(
        array("Fecha", function ($r) use ($fecha) { return $fecha($r->dateOn); }, false),
        array("Adelanto", function ($r) { return $r->transactionNumber; }, false),
        array("Comentario", function ($r) { return $r->note; }, false),
        array("Monto", function ($r) use ($monto) { return $monto($r->amount); }, true),
        array("Saldo pendiente", function ($r) use ($monto) { return $monto($r->balance); }, true)
    );
} elseif ($concepto === "prestamos") {
    $columnas = array(
        array("Fecha de la cuota", function ($r) use ($fecha) { return $fecha($r->dateApply); }, false),
        array("Crédito", function ($r) { return $r->documentNumber; }, false),
        array("Capital", function ($r) use ($monto) { return $monto($r->capital); }, true),
        array("Interés", function ($r) use ($monto) { return $monto($r->interest); }, true),
        array("Cuota", function ($r) use ($monto) { return $monto($r->share); }, true),
        array("Saldo pendiente", function ($r) use ($monto) { return $monto($r->remaining); }, true)
    );
} else {
    $columnas = array(
        array("Fecha", function ($r) { return $r->date; }, false),
        array("Entrada", function ($r) { return $r->firstIn; }, false),
        array("Minutos tarde", function ($r) { return $r->minutesLate; }, true),
        array("Costo por hora", function ($r) use ($monto) { return $monto($r->hourCost); }, true),
        array("Deducción", function ($r) use ($monto) { return $monto($r->amountLate); }, true)
    );
}
$rows = $detalle["rows"];
?>
<div class="pv2<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

    <!-- encabezado -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-list-2"></i></div>
            <div>
                <p class="pv2-header-title"><?php echo esc(trim($objEmployee->employeNumber . " " . $objEmployee->firstName)); ?></p>
                <p class="pv2-header-sub"><?php echo $title; ?> · del <?php echo esc($startOn); ?> al <?php echo esc($endOn); ?><?php echo $isApplied ? " · descontado por la " . (isset($documento) ? $documento : "planilla") : ""; ?></p>
            </div>
        </div>
    </div>
    <!-- /encabezado -->

    <!-- detalle -->
    <div class="pv2-card">
        <?php foreach ($detalle["warnings"] as $aviso) { ?>
            <p class="pla-aviso"><?php echo esc($aviso); ?></p>
        <?php } ?>
        <?php if (empty($rows)) { ?>
            <div class="pv2-empty">
                <i class="icon20 i-file-plus"></i>
                No hay registros de este concepto para el colaborador en el periodo.
            </div>
        <?php } else { ?>
            <div class="pv2-table-wrap">
                <table class="pv2-table pla-concepto">
                    <thead>
                        <tr>
                            <?php foreach ($columnas as $col) { ?>
                                <th class="<?php echo $col[2] ? "pla-right" : ""; ?>"><?php echo $col[0]; ?></th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row) { ?>
                            <tr class="row_razon">
                                <?php foreach ($columnas as $col) { ?>
                                    <td data-label="<?php echo $col[0]; ?>" class="<?php echo $col[2] ? "pla-right" : ""; ?>"><?php echo esc((string)$col[1]($row)); ?></td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                        <tr class="row_razon pla-concepto-total">
                            <td colspan="<?php echo count($columnas) - 1; ?>">TOTAL</td>
                            <td class="pla-right"><?php echo esc($simbol) . " " . $monto($detalle["total"]); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <!-- /detalle -->
</div>
