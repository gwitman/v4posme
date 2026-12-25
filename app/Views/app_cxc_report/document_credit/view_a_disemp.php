<?php
/*
 * Plantilla unica de la tabla de amortizacion. $amortizacionType define la variante:
 *   ""         = cliente (solo cuota y saldo)
 *   "fidlocal" = interna (desglosa interes, capital y remanente)
 */
$isFidLocal	= isset($amortizacionType) && $amortizacionType == "fidlocal";

//Simbolo de la moneda de la factura (lo envia el controlador)
$simbol		= isset($objCurrencySimbol) ? $objCurrencySimbol : "";

//Formato de montos: simbolo + miles con coma y dos decimales
$fnMoney	= function($value) use ($simbol){
	$value	= round((float)$value,2);
	$value	= $value == 0 ? 0 : $value; //evita "-0.00" por redondeo
	return htmlspecialchars(trim($simbol." ".number_format($value,2)));
};
//Montos de la tabla detallada: sin simbolo, para que las 9 columnas quepan en A4
$fnNumber	= function($value){
	$value	= round((float)$value,2);
	return number_format($value == 0 ? 0 : $value,2);
};
$fnText		= function($value){
	return htmlspecialchars((string)$value,ENT_QUOTES | ENT_SUBSTITUTE,"UTF-8");
};
$fnDate		= function($value){
	return date_format(date_create($value),"Y-m-d");
};

$documentNumber	= $objFirstDetail["documentNumber"];
$urlContract	= base_url()."/app_cxc_report/document_contract/viewReport/true/documentNumber/".$documentNumber;
$urlCredit		= base_url()."/app_cxc_report/document_credit/viewReport/true/documentNumber/".$documentNumber;
?>
<!DOCTYPE html>
<html lang="es">
	<head>
		<meta charset="utf-8">
		<title>Tabla de Amortización <?php echo $isFidLocal ? "FID LOCAL " : ""; ?><?php echo $fnText($documentNumber); ?></title>
		<meta name="viewport" 			content="width=device-width, initial-scale=1.0">
		<meta name="application-name" 	content="dsemp" />
		<style>
			@page { size: A4 portrait; margin: 12mm; }

			* { box-sizing: border-box; }
			body {
				margin: 0; padding: 20px 12px; background: #e9edf2; color: #26323f;
				font-family: "Segoe UI", Roboto, Helvetica, Arial, sans-serif; font-size: 13px; line-height: 1.4;
				-webkit-print-color-adjust: exact; print-color-adjust: exact;
			}
			table { width: 100%; border-collapse: collapse; }

			/* barra de acciones: solo pantalla */
			.actions { max-width: 210mm; margin: 0 auto 14px; display: flex; flex-wrap: wrap; gap: 8px; }
			.actions a, .actions button {
				padding: 9px 14px; border: 1px solid #c5d0dc; border-radius: 6px; background: #fff; color: #2f5f8a;
				font: inherit; font-weight: 600; text-decoration: none; cursor: pointer;
			}
			.actions button { background: #2f5f8a; border-color: #2f5f8a; color: #fff; }

			/* hoja A4 */
			.sheet { max-width: 210mm; min-height: 297mm; margin: 0 auto; padding: 12mm; background: #fff; box-shadow: 0 2px 14px rgba(38,50,63,.18); }

			.header { display: flex; align-items: center; gap: 18px; padding-bottom: 12px; border-bottom: 3px solid #2f5f8a; }
			.header img { max-width: 130px; max-height: 64px; object-fit: contain; }
			.header-company { flex: 1; }
			.header-company h1 { margin: 0; font-size: 20px; line-height: 1.2; color: #2f5f8a; }
			.header-company p { margin: 2px 0 0; font-size: 11px; color: #5d6b7a; }
			.header-document { text-align: right; }
			.header-document span { display: block; font-size: 11px; color: #5d6b7a; }
			.header-document strong { font-size: 17px; white-space: nowrap; }

			h2 { margin: 16px 0 12px; font-size: 16px; text-align: center; }
			h3 { margin: 0 0 6px; font-size: 13px; color: #2f5f8a; }

			.info { display: flex; gap: 24px; margin-bottom: 14px; }
			.info > div { flex: 1; min-width: 0; }
			.info td { padding: 4px 0; border-bottom: 1px solid #e3e8ee; vertical-align: top; }
			.info td:first-child { width: 88px; color: #5d6b7a; }
			.info td:last-child { font-weight: 600; overflow-wrap: anywhere; }

			.summary { display: flex; margin-bottom: 16px; border: 1px solid #cfd9e4; border-radius: 6px; background: #f3f7fb; }
			.summary div { flex: 1; padding: 9px 14px; }
			.summary div + div { border-left: 1px solid #cfd9e4; }
			.summary span { display: block; font-size: 11px; color: #5d6b7a; }
			.summary strong { font-size: 16px; white-space: nowrap; }

			.quotas { font-variant-numeric: tabular-nums; }
			.quotas thead { display: table-header-group; }
			.quotas tr { break-inside: avoid; page-break-inside: avoid; }
			.quotas th { padding: 7px 10px; background: #2f5f8a; color: #fff; font-size: 12px; text-align: left; }
			.quotas td { padding: 6px 10px; border-bottom: 1px solid #e3e8ee; white-space: nowrap; }
			.quotas tbody tr:nth-child(even) td { background: #f6f8fa; }
			.quotas .number { text-align: right; }
			.quotas .center { text-align: center; }
			.quotas .total td { border-top: 2px solid #2f5f8a; border-bottom: 0; background: #fff !important; font-size: 15px; font-weight: 700; }

			/* variante FID LOCAL: 9 columnas */
			.quotas-detail th { padding: 7px 5px; font-size: 11px; }
			.quotas-detail td { padding: 6px 5px; font-size: 11px; }
			.quotas-detail .total td { font-size: 12px; }

			.closing { break-inside: avoid; page-break-inside: avoid; }
			.signatures { display: flex; gap: 60px; padding-top: 64px; }
			.signatures div { flex: 1; padding-top: 6px; border-top: 1px solid #26323f; text-align: center; }
			.signatures strong, .signatures span { display: block; }
			.signatures span { font-size: 12px; color: #5d6b7a; }
			.bank { margin-top: 24px; padding: 9px 14px; border: 1px solid #cfd9e4; border-radius: 6px; }
			.footer { display: flex; justify-content: space-between; gap: 12px; margin-top: 24px; font-size: 10px; color: #5d6b7a; }

			@media screen and (max-width: 640px) {
				body { padding: 8px; }
				.sheet { min-height: 0; padding: 16px 12px; }
				.header, .info, .summary { flex-direction: column; align-items: stretch; gap: 8px; }
				.header-document { text-align: left; }
				.summary { gap: 0; }
				.summary div + div { border-left: 0; border-top: 1px solid #cfd9e4; }
				.quotas { font-size: 11px; }
				.quotas th, .quotas td { padding: 6px 3px; font-size: 11px; white-space: normal; }
				.signatures { gap: 20px; }
				.footer { flex-direction: column; overflow-wrap: anywhere; }
			}
			@media print {
				body { padding: 0; background: #fff; }
				.actions { display: none; }
				.sheet { max-width: none; min-height: 0; padding: 0; box-shadow: none; }
				.quotas td { padding-top: 3px; padding-bottom: 3px; font-size: 12px; }
				.quotas-detail td { font-size: 11px; }
			}
		</style>
	</head>
	<body>
		<div class="actions">
			<button type="button" onclick="window.print();">Imprimir</button>
			<a href="<?php echo $urlContract; ?>" target="_blank">Pagaré Local</a>
			<a href="<?php echo $urlContract; ?>/viewname/view_a_disemp_provider" target="_blank">Pagaré Con Proveedor</a>
			<a href="<?php echo $urlContract; ?>/viewname/view_a_disemp_producto" target="_blank">Pagaré De Producto</a>
			<a href="<?php echo $urlCredit; ?>" target="_blank">Amortización Cliente</a>
			<a href="<?php echo $urlCredit; ?>/viewname/view_a_disemp_fidlocal" target="_blank">Amortización FID LOCAL</a>
		</div>

		<div class="sheet">
			<div class="header">
				<img src="<?php echo base_url(); ?>/resource/img/logos/<?php echo $objLogo->value; ?>" alt="">
				<div class="header-company">
					<h1><?php echo $fnText(mb_strtoupper($objCompany->name,"UTF-8")); ?></h1>
					<p>FONDO DE INVERSIÓN PARA EL DESARROLLO LOCAL</p>
				</div>
				<div class="header-document">
					<span>Documento</span>
					<strong><?php echo $fnText($documentNumber); ?></strong>
					<span>Fecha: <?php echo $fnDate($objFirstDetail["dateOn"]); ?></span>
				</div>
			</div>

			<h2>Tabla de amortización del documento de crédito</h2>

			<div class="info">
				<div>
					<h3>Cliente</h3>
					<table>
						<tr><td>Código</td><td><?php echo $fnText($objFirstDetail["customerNumber"]); ?></td></tr>
						<tr><td>Nombre</td><td><?php echo $fnText($objFirstDetail["legalName"]); ?></td></tr>
						<tr><td>Línea</td><td><?php echo $fnText($objFirstDetail["accountNumber"]); ?></td></tr>
					</table>
				</div>
				<div>
					<h3>Crédito</h3>
					<table>
						<tr><td>Moneda</td><td><?php echo $fnText(trim($objFirstDetail["currencyName"]." ".($simbol !== "" ? "(".$simbol.")" : ""))); ?></td></tr>
						<tr><td>Estado</td><td><?php echo $fnText($objFirstDetail["statusDocument"]); ?></td></tr>
						<tr><td>Objetividad</td><td><?php echo $fnText($objFirstDetail["note"]); ?></td></tr>
					</table>
				</div>
			</div>

			<div class="summary">
				<?php if($isFidLocal){ ?>
				<div><span>Monto</span><strong><?php echo $fnMoney($objFirstDetail["TotalPrincipal"]); ?></strong></div>
				<div><span>Interés</span><strong><?php echo $fnMoney($objFirstDetail["TotalInteres"]); ?></strong></div>
				<div><span>Total</span><strong><?php echo $fnMoney($objFirstDetail["Total"]); ?></strong></div>
				<?php } else { ?>
				<div><span>Monto</span><strong><?php echo $fnMoney($objFirstDetail["Total"]); ?></strong></div>
				<?php } ?>
				<div><span>Plazo</span><strong><?php echo $fnText($objFirstDetail["term"]); ?> cuotas</strong></div>
				<div><span>Pago</span><strong><?php echo $fnText($objFirstDetail["periodPay"]); ?></strong></div>
			</div>

			<?php if($isFidLocal){ ?>
			<table class="quotas quotas-detail">
				<thead>
					<tr>
						<th class="center">No</th>
						<th>Fecha</th>
						<th class="number">Inicial</th>
						<th class="number">Interés</th>
						<th class="number">Capital</th>
						<th class="number">Cuota</th>
						<th class="number">Final</th>
						<th class="number">Remanente</th>
						<th class="center">Estado</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$count		= 0;
					foreach($objDetail as $i){
						$count++;
					?>
					<tr>
						<td class="center"><?php echo $count; ?></td>
						<td><?php echo $fnDate($i["dateApply"]); ?></td>
						<td class="number"><?php echo $fnNumber($i["balanceStart"]); ?></td>
						<td class="number"><?php echo $fnNumber($i["interest"]); ?></td>
						<td class="number"><?php echo $fnNumber($i["capital"]); ?></td>
						<td class="number"><?php echo $fnNumber($i["share"]); ?></td>
						<td class="number"><?php echo $fnNumber($i["balanceEnd"]); ?></td>
						<td class="number"><?php echo $fnNumber($i["remaining"]); ?></td>
						<td class="center"><?php echo $fnText($i["statusShare"]); ?></td>
					</tr>
					<?php } ?>
					<tr class="total">
						<td colspan="3" class="number">Total</td>
						<td class="number"><?php echo $fnNumber($objFirstDetail["TotalInteres"]); ?></td>
						<td class="number"><?php echo $fnNumber($objFirstDetail["TotalPrincipal"]); ?></td>
						<td class="number"><?php echo $fnNumber($objFirstDetail["Total"]); ?></td>
						<td colspan="3"></td>
					</tr>
				</tbody>
			</table>
			<?php } else { ?>
			<table class="quotas">
				<thead>
					<tr>
						<th class="center">No</th>
						<th>Fecha</th>
						<th class="number">Inicial</th>
						<th class="number">Cuota</th>
						<th class="number">Final</th>
						<th class="center">Estado</th>
					</tr>
				</thead>
				<tbody>
					<?php
					//El saldo parte del total (capital + interes) y baja con cada cuota
					$count		= 0;
					$balanceEnd	= $objFirstDetail["Total"];
					foreach($objDetail as $i){
						$count++;
						$balanceStart	= $balanceEnd;
						$balanceEnd		= $balanceStart - $i["share"];
					?>
					<tr>
						<td class="center"><?php echo $count; ?></td>
						<td><?php echo $fnDate($i["dateApply"]); ?></td>
						<td class="number"><?php echo $fnMoney($balanceStart); ?></td>
						<td class="number"><?php echo $fnMoney($i["share"]); ?></td>
						<td class="number"><?php echo $fnMoney($balanceEnd); ?></td>
						<td class="center"><?php echo $fnText($i["statusShare"]); ?></td>
					</tr>
					<?php } ?>
					<tr class="total">
						<td colspan="3" class="number">Total</td>
						<td class="number"><?php echo $fnMoney($objFirstDetail["Total"]); ?></td>
						<td colspan="2"></td>
					</tr>
				</tbody>
			</table>
			<?php } ?>

			<div class="closing">
				<div class="signatures">
					<div>
						<strong><?php echo $fnText($objPropietaryName->value); ?></strong>
						<span>Acreedor</span>
					</div>
					<div>
						<strong><?php echo $fnText($objFirstDetail["legalName"]); ?></strong>
						<span>Deudor</span>
					</div>
				</div>
				<?php if(trim((string)$objParameterBank->value) !== ""){ ?>
				<div class="bank"><?php echo $objParameterBank->value; ?></div>
				<?php } ?>
				<div class="footer">
					<span>Impreso: <?php echo date("Y-m-d H:i:s"); ?></span>
					<span><?php echo $objFirmaEncription; ?></span>
				</div>
			</div>
		</div>
	</body>
</html>
