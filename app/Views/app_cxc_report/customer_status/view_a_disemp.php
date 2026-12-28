<?php
/*
 * Estado de cuenta del cliente. La misma plantilla sirve para pantalla, impresion y PDF ($isPdf):
 * dompdf no soporta flex ni grid, por eso la distribucion usa tablas.
 */
$fnText		= function($value){
	return htmlspecialchars((string)$value,ENT_QUOTES | ENT_SUBSTITUTE,"UTF-8");
};
$fnMoney	= function($value,$simbol){
	return htmlspecialchars(trim($simbol." ".number_format(round((float)$value,2),2)));
};
$fnDate		= function($value){
	return $value ? date_format(date_create($value),"d/m/Y") : "-";
};
//Tiempo de atraso: "3 meses (95 días)" o solo días si no llega al mes
$fnDelay	= function($months,$days){
	$textDays	= $days." ".($days == 1 ? "día" : "días");
	return $months > 0 ? $months." ".($months == 1 ? "mes" : "meses")." (".$textDays.")" : $textDays;
};
$fnCount	= function($count){
	return $count." ".($count == 1 ? "cuota" : "cuotas");
};

//Productos del credito en una linea: los primeros y cuantos faltan
$fnItems	= function($documentNumber) use ($listItemName){
	$items	= isset($listItemName[$documentNumber]) ? $listItemName[$documentNumber] : array();
	$text	= implode(", ",array_slice($items,0,3));
	return count($items) > 3 ? $text." y ".(count($items) - 3)." más" : $text;
};

$maxNext		= 3; //proximas cuotas por credito
$maxPay			= 5; //ultimos pagos por credito
$listCredit		= $objSummary["credits"];
$listCanceled	= $objSummary["canceled"];
$countOverdue	= count(array_filter($listCredit,function($credit){ return count($credit["overdue"]) > 0; }));
$customerName	= "";
if($objClient){
	$customerName	= trim($objClient["firstName"]." ".$objClient["lastName"]);
	$customerName	= $customerName != "" ? $customerName : $objClient["legalName"];
}
$urlPdf			= base_url()."/app_cxc_report/customer_status/viewReport/true/customerNumber/".rawurlencode($customerNumber)."/format/pdf";
?>
<!DOCTYPE html>
<html lang="es">
	<head>
		<meta charset="utf-8">
		<title>Estado de cuenta <?php echo $fnText($customerNumber." ".$customerName); ?></title>
		<meta name="viewport" 			content="width=device-width, initial-scale=1.0">
		<meta name="application-name" 	content="dsemp" />
		<style>
			@page { size: A4 portrait; margin: 12mm 12mm 16mm 12mm; }

			* { box-sizing: border-box; }
			body { margin: 0; color: #26323f; font-family: "Segoe UI", Helvetica, Arial, sans-serif; font-size: 12px; line-height: 1.35; }
			table { width: 100%; border-collapse: collapse; }
			td, th { vertical-align: top; }
			.right { text-align: right; }
			.center { text-align: center; }
			.muted { color: #5d6b7a; }
			.bad { color: #b3261e; }
			.ok { color: #1e7a3c; }

			/* encabezado */
			.header { border-bottom: 3px solid #2f5f8a; }
			.header td { padding: 0 0 10px; vertical-align: middle; }
			.header .logo { width: 140px; }
			.header img { max-width: 125px; max-height: 64px; }
			.header h1 { margin: 0; font-size: 18px; color: #2f5f8a; }
			.header p { margin: 1px 0 0; font-size: 10px; color: #5d6b7a; }
			.header .title { font-size: 17px; font-weight: bold; }

			.customer { margin-top: 12px; }
			.customer td { padding: 2px 0; }
			.customer .name { font-size: 16px; font-weight: bold; }

			/* situacion general */
			.status { margin-top: 10px; border-left: 6px solid #1e7a3c; background: #eaf5ee; }
			.status.is-bad { border-left-color: #b3261e; background: #fdeeed; }
			.status td { padding: 10px 14px; vertical-align: middle; }
			.status .big { font-size: 19px; font-weight: bold; }
			.status .label { font-size: 10px; color: #5d6b7a; }

			/* credito */
			.credit { margin-top: 18px; }
			.credit-head td { padding: 7px 12px; background: #2f5f8a; color: #fff; vertical-align: middle; }
			.credit-head .number { font-size: 14px; font-weight: bold; }
			.badge { padding: 3px 10px; background: #1e7a3c; color: #fff; font-size: 11px; font-weight: bold; white-space: nowrap; }
			.badge.is-bad { background: #b3261e; }
			.keep { page-break-inside: avoid; break-inside: avoid; }

			.facts { table-layout: fixed; border: 1px solid #d5dde6; border-top: 0; }
			.facts td { padding: 7px 12px; border-bottom: 1px solid #e3e8ee; }
			.facts span { display: block; font-size: 10px; color: #5d6b7a; }
			.facts strong { font-size: 13px; }
			.facts .due { background: #fdeeed; }
			.facts .due strong { font-size: 15px; }

			.progress { height: 7px; margin-top: 4px; background: #dfe5ec; }
			.progress div { height: 7px; background: #1e7a3c; }

			h3 { margin: 11px 0 4px; font-size: 12px; color: #2f5f8a; page-break-after: avoid; break-after: avoid; }
			.list thead { display: table-header-group; }
			.list tr { page-break-inside: avoid; break-inside: avoid; }
			.list th { padding: 5px 8px; border-bottom: 1px solid #9fb2c5; background: #eef3f8; font-size: 10px; text-align: left; }
			.list th.right { text-align: right; }
			.list th.center { text-align: center; }
			.list td { padding: 4px 8px; border-bottom: 1px solid #e3e8ee; font-size: 11px; }
			.list .total td { border-top: 1px solid #9fb2c5; border-bottom: 0; font-weight: bold; }
			.empty { margin: 24px 0; padding: 18px; border: 1px solid #d5dde6; text-align: center; font-size: 14px; }
			.footer { margin-top: 20px; padding-top: 8px; border-top: 1px solid #d5dde6; font-size: 9px; color: #5d6b7a; }

			<?php if(!$isPdf){ ?>
			/* solo pantalla */
			body { padding: 18px 12px; background: #e9edf2; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
			.actions { max-width: 210mm; margin: 0 auto 14px; }
			.actions a, .actions button {
				display: inline-block; margin: 0 6px 6px 0; padding: 10px 16px; border: 1px solid #c5d0dc; border-radius: 6px;
				background: #fff; color: #2f5f8a; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer;
			}
			.actions .primary { border-color: #2f5f8a; background: #2f5f8a; color: #fff; }
			.sheet { max-width: 210mm; margin: 0 auto; padding: 12mm; background: #fff; box-shadow: 0 2px 14px rgba(38,50,63,.18); }
			@media screen and (max-width: 640px) {
				body { padding: 8px; }
				.actions a, .actions button { display: block; width: 100%; text-align: center; }
				.sheet { padding: 14px 10px; }
				.header td, .status td, .customer td { display: block; width: auto !important; text-align: left; }
				.header td { padding-bottom: 6px; }
				.status td { padding: 6px 12px; }
				.facts tr { display: flex; flex-wrap: wrap; }
				.facts td { flex: 1 1 50%; min-width: 50%; }
				.list th, .list td { padding: 5px 3px; font-size: 10px; }
			}
			@media print {
				body { padding: 0; background: #fff; }
				.actions { display: none; }
				.sheet { max-width: none; padding: 0; box-shadow: none; }
			}
			<?php } ?>
		</style>
	</head>
	<body>
		<?php if(!$isPdf){ ?>
		<div class="actions">
			<?php if($objClient){ ?>
			<a class="primary" href="<?php echo $fnText($urlPdf); ?>">Descargar PDF</a>
			<button type="button" onclick="window.print();">Imprimir</button>
			<a href="<?php echo $fnText(base_url()."/".$objParameterUrlImpresion->value."/customerNumber/".rawurlencode($customerNumber)); ?>" target="_blank">Imprimir saldo en impresora</a>
			<a href="<?php echo $fnText(base_url()."/".$objParameterUrlImpresionViewDetalle->value."/customerNumber/".rawurlencode($customerNumber)); ?>" target="_blank">Ver detalle de productos</a>
			<?php } ?>
			<a href="<?php echo base_url(); ?>/app_cxc_report/customer_status">Otro cliente</a>
		</div>
		<?php } ?>

		<div class="sheet">
			<table class="header">
				<tr>
					<?php if($logoBase64 != ""){ ?>
					<td class="logo"><img src="<?php echo $logoBase64; ?>" alt=""></td>
					<?php } ?>
					<td>
						<h1><?php echo $fnText(mb_strtoupper($objCompany->name,"UTF-8")); ?></h1>
						<?php if(trim((string)$companyIdentifier) != ""){ ?><p>RUC: <?php echo $fnText($companyIdentifier); ?></p><?php } ?>
						<?php if(trim((string)$objCompany->address) != ""){ ?><p><?php echo $fnText($objCompany->address); ?></p><?php } ?>
						<?php if(trim((string)$companyPhone) != ""){ ?><p><?php echo $fnText($companyPhone); ?></p><?php } ?>
					</td>
					<td class="right" style="width:180px">
						<div class="title">Estado de cuenta</div>
						<p>Al <?php echo date("d/m/Y"); ?></p>
					</td>
				</tr>
			</table>

			<?php if(!$objClient){ ?>
			<div class="empty">El cliente <?php echo $fnText($customerNumber); ?> no tiene créditos registrados.</div>
			<?php } else { ?>

			<table class="customer">
				<tr>
					<td>
						<div class="name"><?php echo $fnText($customerName); ?></div>
						<div class="muted">
							Código <?php echo $fnText($customerNumber); ?>
							<?php if(trim((string)$objClient["identification"]) != ""){ ?>| Identificación <?php echo $fnText($objClient["identification"]); ?><?php } ?>
							<?php if(trim((string)$objClient["phoneNumber"]) != ""){ ?>| Teléfono <?php echo $fnText($objClient["phoneNumber"]); ?><?php } ?>
						</div>
						<?php if(trim((string)$objClient["address"]) != ""){ ?><div class="muted"><?php echo $fnText($objClient["address"]); ?></div><?php } ?>
					</td>
				</tr>
			</table>

			<?php if(count($listCredit) == 0){ ?>
			<table class="status"><tr><td><div class="big ok">SIN SALDO PENDIENTE</div>Todos los créditos están cancelados.</td></tr></table>
			<?php } else { ?>
			<table class="status <?php echo $countOverdue > 0 ? "is-bad" : ""; ?>">
				<?php $isFirst = true; foreach($objSummary["totals"] as $currency => $total){ ?>
				<tr>
					<td style="width:40%">
						<?php if($isFirst){ ?>
						<div class="big <?php echo $countOverdue > 0 ? "bad" : "ok"; ?>"><?php echo $countOverdue > 0 ? "ATRASADO" : "AL DÍA"; ?></div>
						<?php
						if($countOverdue > 0)
							echo $countOverdue." de ".count($listCredit)." ".(count($listCredit) == 1 ? "crédito" : "créditos")." con atraso";
						else
							echo count($listCredit)." ".(count($listCredit) == 1 ? "crédito activo" : "créditos activos");
						?>
						<?php } ?>
					</td>
					<td class="right">
						<div class="label">Saldo pendiente</div>
						<div class="big"><?php echo $fnMoney($total["balance"],$total["simbol"]); ?></div>
					</td>
					<td class="right">
						<div class="label">Para ponerse al día</div>
						<div class="big <?php echo $total["overdueAmount"] > 0 ? "bad" : "ok"; ?>"><?php echo $fnMoney($total["overdueAmount"],$total["simbol"]); ?></div>
						<?php if($total["overdueCount"] > 0){ ?><div class="label"><?php echo $fnCount($total["overdueCount"]); ?> sin pagar</div><?php } ?>
					</td>
				</tr>
				<?php $isFirst = false; } ?>
			</table>
			<?php } ?>

			<?php foreach($listCredit as $credit){
				$simbol			= $credit["simbol"];
				$isOverdue		= count($credit["overdue"]) > 0;
				$next			= count($credit["next"]) > 0 ? $credit["next"][0] : NULL;
				$lastPay		= count($credit["pays"]) > 0 ? $credit["pays"][0] : NULL;
				$items			= $fnItems($credit["documentNumber"]);
			?>
			<div class="credit">
				<div class="keep">
					<table class="credit-head">
						<tr>
							<td>
								<span class="number">Crédito <?php echo $fnText($credit["documentNumber"]); ?></span>
								<?php if($items != ""){ ?><br><?php echo $fnText($items); ?><?php } ?>
								<?php if($credit["note"] != "" && $credit["note"] != $items){ ?><br>Referencia: <?php echo $fnText($credit["note"]); ?><?php } ?>
							</td>
							<td class="right" style="width:130px"><span class="badge <?php echo $isOverdue ? "is-bad" : ""; ?>"><?php echo $isOverdue ? "ATRASADO" : "AL DÍA"; ?></span></td>
						</tr>
					</table>
					<table class="facts">
						<?php if($isOverdue){ ?>
						<tr>
							<td class="due"><span>Para ponerse al día</span><strong class="bad"><?php echo $fnMoney($credit["overdueAmount"],$simbol); ?></strong></td>
							<td class="due"><span>Cuotas atrasadas</span><strong class="bad"><?php echo count($credit["overdue"]); ?></strong></td>
							<td class="due"><span>Tiempo de atraso</span><strong class="bad"><?php echo $fnDelay($credit["overdueMonths"],$credit["overdueDays"]); ?></strong></td>
							<td class="due"><span>Atrasado desde</span><strong class="bad"><?php echo $fnDate($credit["overdue"][0]["date"]); ?></strong></td>
						</tr>
						<?php } ?>
						<tr>
							<td><span>Total con intereses</span><strong><?php echo $fnMoney($credit["total"],$simbol); ?></strong></td>
							<td><span>Pagado</span><strong><?php echo $fnMoney($credit["paid"],$simbol); ?></strong></td>
							<td><span>Saldo pendiente</span><strong><?php echo $fnMoney($credit["balance"],$simbol); ?></strong></td>
							<td>
								<span>Avance: <?php echo $credit["percent"]; ?>%</span>
								<div class="progress"><?php if($credit["percent"] > 0){ ?><div style="width:<?php echo $credit["percent"]; ?>%"></div><?php } ?></div>
							</td>
						</tr>
						<tr>
							<td><span>Monto del crédito</span><strong><?php echo $fnMoney($credit["amount"],$simbol); ?></strong></td>
							<td><span>Cuotas pagadas</span><strong><?php echo $credit["countPaid"]; ?> de <?php echo $credit["countTotal"]; ?></strong></td>
							<td><span>Próxima cuota</span><strong><?php echo $next ? $fnMoney($next["remaining"],$simbol) : "-"; ?></strong><?php if($next){ ?><span><?php echo $next["days"] == 0 ? "Vence hoy" : "Vence ".$fnDate($next["date"]); ?></span><?php } ?></td>
							<td><span>Frecuencia de pago</span><strong><?php echo $fnText($credit["periodPay"] ?: "-"); ?></strong></td>
						</tr>
						<tr>
							<td><span>Fecha del crédito</span><strong><?php echo $fnDate($credit["documentOn"]); ?></strong></td>
							<td><span>Última cuota vence</span><strong><?php echo $fnDate($credit["lastDate"]); ?></strong></td>
							<td><span>Último pago</span><strong><?php echo $lastPay ? $fnDate($lastPay["createdOn"]) : "-"; ?></strong></td>
							<td><span>Moneda</span><strong><?php echo $fnText($credit["currency"] ?: "-"); ?></strong></td>
						</tr>
					</table>
				</div>

				<?php if($isOverdue){ ?>
				<h3 class="bad">Cuotas atrasadas</h3>
				<table class="list">
					<thead>
						<tr><th class="center">Cuota</th><th>Venció</th><th class="right">Monto</th><th class="right">Abonado</th><th class="right">Pendiente</th><th class="right">Días de atraso</th></tr>
					</thead>
					<tbody>
						<?php foreach($credit["overdue"] as $cuota){ ?>
						<tr>
							<td class="center"><?php echo $cuota["number"]; ?></td>
							<td><?php echo $fnDate($cuota["date"]); ?></td>
							<td class="right"><?php echo $fnMoney($cuota["share"],$simbol); ?></td>
							<td class="right"><?php echo $fnMoney($cuota["paid"],$simbol); ?></td>
							<td class="right"><?php echo $fnMoney($cuota["remaining"],$simbol); ?></td>
							<td class="right"><?php echo $cuota["days"]; ?></td>
						</tr>
						<?php } ?>
						<tr class="total">
							<td colspan="4" class="right">Total para ponerse al día</td>
							<td class="right bad"><?php echo $fnMoney($credit["overdueAmount"],$simbol); ?></td>
							<td></td>
						</tr>
					</tbody>
				</table>
				<?php } ?>

				<?php if($next){ ?>
				<div class="keep">
					<h3>Próximas cuotas</h3>
					<table class="list">
						<thead>
							<tr><th class="center">Cuota</th><th>Vence</th><th class="right">Monto</th><th class="right">Abonado</th><th class="right">Pendiente</th></tr>
						</thead>
						<tbody>
							<?php foreach(array_slice($credit["next"],0,$maxNext) as $cuota){ ?>
							<tr>
								<td class="center"><?php echo $cuota["number"]; ?></td>
								<td><?php echo $fnDate($cuota["date"]); ?></td>
								<td class="right"><?php echo $fnMoney($cuota["share"],$simbol); ?></td>
								<td class="right"><?php echo $fnMoney($cuota["paid"],$simbol); ?></td>
								<td class="right"><?php echo $fnMoney($cuota["remaining"],$simbol); ?></td>
							</tr>
							<?php } ?>
						</tbody>
					</table>
				</div>
				<?php } ?>

				<?php if($lastPay){ ?>
				<div class="keep">
					<h3>Últimos pagos</h3>
					<table class="list">
						<thead>
							<tr><th>Fecha</th><th>Recibo</th><th>Moneda</th><th class="right">Monto pagado</th></tr>
						</thead>
						<tbody>
							<?php foreach(array_slice($credit["pays"],0,$maxPay) as $pay){ ?>
							<tr>
								<td><?php echo $fnDate($pay["createdOn"]); ?></td>
								<td><?php echo $fnText($pay["transactionNumber"]); ?></td>
								<td><?php echo $fnText($pay["MonedaDesembolso"]); ?></td>
								<td class="right"><?php echo number_format((float)$pay["Pago"],2); ?></td>
							</tr>
							<?php } ?>
						</tbody>
					</table>
				</div>
				<?php } ?>
			</div>
			<?php } ?>

			<?php if(count($listCanceled) > 0){ ?>
			<div class="credit">
				<h3>Créditos cancelados</h3>
				<table class="list">
					<thead><tr><th>Crédito</th><th>Producto</th><th>Fecha</th><th>Moneda</th><th class="right">Monto del crédito</th></tr></thead>
					<tbody>
						<?php foreach($listCanceled as $credit){ ?>
						<tr>
							<td><?php echo $fnText($credit["documentNumber"]); ?></td>
							<td><?php echo $fnText($fnItems($credit["documentNumber"])); ?></td>
							<td><?php echo $fnDate($credit["documentOn"]); ?></td>
							<td><?php echo $fnText($credit["currency"]); ?></td>
							<td class="right"><?php echo $fnMoney($credit["amount"],$credit["simbol"]); ?></td>
						</tr>
						<?php } ?>
					</tbody>
				</table>
			</div>
			<?php } ?>
			<?php } ?>

			<div class="footer">
				Generado el <?php echo date("d/m/Y H:i"); ?>. Los pagos recibidos después de esa hora no están incluidos.<br>
				<?php echo $fnText($objFirmaEncription); ?>
			</div>
		</div>
	</body>
</html>
