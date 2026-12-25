<?php
/*
 * Plantilla unica del pagare. $pagareType define la variante:
 *   ""         = pagare local (acreedor: propietario de la empresa)
 *   "provider" = pagare con proveedor (acreedor: proveedor del credito)
 *   "producto" = pagare de producto (credito de productos facturados)
 * Los montos llegan en $objPagare, ya convertidos por el controlador segun CXC_PAGARE_CURRENCY.
 */
$pagareType		= isset($pagareType) ? $pagareType : "";
$isProvider		= $pagareType == "provider";
$isProducto		= $pagareType == "producto";

$fnText			= function($value){
	return htmlspecialchars(trim((string)$value),ENT_QUOTES | ENT_SUBSTITUTE,"UTF-8");
};
$fnMoney		= function($value) use ($objPagare){
	return $objPagare["simbol"]." ".number_format(round((float)$value,2),2);
};
$fnDate			= function($value){
	return helper_DateToSpanish($value,"d")." de ".mb_strtolower(helper_DateToSpanish($value,"F"),"UTF-8")." del ".helper_DateToSpanish($value,"Y");
};

//Acreedor
$acreedorName		= $fnText($isProvider ? $objFirstDetail["NombreProveedor"]		: $objPropietaryName->value);
$acreedorID			= $fnText($isProvider ? $objFirstDetail["CedulaProveedor"]		: $objPropietaryID->value);
$acreedorAddress	= $fnText($isProvider ? $objFirstDetail["DireccionProveedor"]	: $objPropietaryAddress->value);

//Deudor: si no tiene direccion se usa el domicilio; sin ninguno queda la linea para escribirlo a mano
$deudorName			= $fnText($objFirstDetail["legalName"]);
$deudorID			= $fnText($objFirstDetail["identification"]);
$deudorAddress		= $fnText($objFirstDetail["address"]);
$deudorAddress		= $deudorAddress != "" ? $deudorAddress : $fnText($objFirstDetail["Domicilio"]);
$deudorAddress		= $deudorAddress != "" ? $deudorAddress : "______________________________";

//Sin punto final: la direccion va en medio de la oracion
$acreedorAddress	= rtrim($acreedorAddress,". ");
$deudorAddress		= rtrim($deudorAddress,". ");

//Textos segun la moneda en que se presenta el pagare
$isLocal			= $objPagare["isLocal"];
$montoLetras		= helper_GetLetras(number_format($objPagare["monto"],2,".",""),$isLocal ? "CÓRDOBAS" : "DÓLARES DE LOS ESTADOS UNIDOS DE AMÉRICA","");
$monedaPago			= $isLocal ? "córdobas, moneda de curso legal de la República de Nicaragua" : "dólares de los Estados Unidos de América";
?>
<!DOCTYPE html>
<html lang="es">
	<head>
		<meta charset="utf-8">
		<title>Pagaré <?php echo $fnText($objFirstDetail["documentNumber"]); ?></title>
		<meta name="viewport" 			content="width=device-width, initial-scale=1.0">
		<meta name="application-name" 	content="dsemp" />
		<style>
			/* sin tamaño fijo: usa el papel elegido al imprimir (legal, A4, carta); fijarlo deja franjas en blanco si el papel es otro */
			@page { margin: 10mm 15mm; }

			* { box-sizing: border-box; }
			body {
				margin: 0; padding: 20px 12px; background: #e9edf2; color: #1d2630;
				font-family: Cambria, "Times New Roman", serif; font-size: 11pt; line-height: 1.45;
				-webkit-print-color-adjust: exact; print-color-adjust: exact;
			}
			.actions { max-width: 210mm; margin: 0 auto 14px; }
			.actions button {
				padding: 9px 18px; border: 0; border-radius: 6px; background: #2f5f8a; color: #fff;
				font: 600 14px "Segoe UI", Roboto, Arial, sans-serif; cursor: pointer;
			}
			.sheet { max-width: 210mm; margin: 0 auto; padding: 14mm 18mm; background: #fff; box-shadow: 0 2px 14px rgba(38,50,63,.18); }

			h1 { margin: 0 0 10px; font-size: 22pt; line-height: 1.1; text-align: center; color: #2f5f8a; }
			.summary { display: flex; margin-bottom: 14px; border-top: 2px solid #2f5f8a; border-bottom: 1px solid #b9c6d4; }
			.summary div { flex: 1; padding: 7px 10px; }
			.summary div + div { border-left: 1px solid #b9c6d4; }
			.summary span { display: block; font-size: 9pt; color: #56636f; }
			.summary strong { font-size: 11.5pt; }

			p { margin: 0 0 9px; text-align: justify; orphans: 3; widows: 3; }
			ol { margin: 0 0 9px; padding-left: 24px; }
			li { margin-bottom: 4px; text-align: justify; }
			.nowrap { white-space: nowrap; }

			.closing { break-inside: avoid; page-break-inside: avoid; }
			.signature { width: 320px; max-width: 100%; margin: 0 auto; padding-top: 60px; text-align: center; break-inside: avoid; page-break-inside: avoid; }
			.signature div { padding-top: 5px; border-top: 1px solid #1d2630; }
			.signature strong, .signature span { display: block; }
			.notary { margin-top: 28px; padding-top: 14px; border-top: 1px solid #b9c6d4; break-inside: avoid; page-break-inside: avoid; }

			.notary p { text-align: left; }

			@media screen and (max-width: 640px) {
				body { padding: 8px; }
				.sheet { padding: 18px 14px; }
				.summary { flex-direction: column; }
				.summary div + div { border-left: 0; border-top: 1px solid #b9c6d4; }
				p, li { text-align: left; overflow-wrap: anywhere; }
			}
			@media print {
				body { padding: 0; background: #fff; }
				.actions { display: none; }
				.sheet { max-width: none; padding: 0; box-shadow: none; }
				/* compacto para que quepa en una hoja legal u oficio */
				body { font-size: 10.5pt; line-height: 1.3; }
				p, ol { margin-bottom: 7px; }
				.signature { padding-top: 50px; }
				.notary { margin-top: 18px; padding-top: 10px; }
			}
		</style>
	</head>
	<body>
		<div class="actions"><button type="button" onclick="window.print();">Imprimir</button></div>

		<div class="sheet">
			<h1>PAGARÉ</h1>
			<div class="summary">
				<div><span>Documento</span><strong><?php echo $fnText($objFirstDetail["documentNumber"]); ?></strong></div>
				<div><span>Monto</span><strong class="nowrap"><?php echo $fnMoney($objPagare["monto"]); ?></strong></div>
				<div><span>Vencimiento</span><strong><?php echo $fnDate($objFirstDetail["fechFinal"]); ?></strong></div>
			</div>

			<p>
				Yo, <b><?php echo $deudorName; ?></b>, mayor de edad, identificado(a) con cédula <b class="nowrap"><?php echo $deudorID; ?></b>
				y con domicilio en <?php echo $deudorAddress; ?>, debo y pagaré incondicionalmente en la ciudad de Malpaisillo,
				o en el lugar que se me solicite, a la orden del Sr(a). <b><?php echo $acreedorName; ?></b>, reconocido(a) con
				cédula <b class="nowrap"><?php echo $acreedorID; ?></b> y con domicilio en <?php echo $acreedorAddress; ?><?php echo $isProvider ? "" : ($isProducto ? ", casado(a)" : ", casado"); ?>,
				la suma de <b><?php echo $montoLetras; ?></b> <b class="nowrap">(<?php echo $fnMoney($objPagare["monto"]); ?>)</b><?php
				if(!$isLocal){
					echo ", a razón de <span class=\"nowrap\">C$ ".number_format($objPagare["tipoCambio"],2)."</span> córdobas por cada dólar ";
					echo $isProducto ? "cuando se facturaron los productos" : "cuando sucedió el desembolso";
				}
				?>.
				<?php if($isProducto){ ?>
				La referencia de factura es <b><?php echo $fnText($objFirstDetail["documentNumber"]); ?></b>, emitida en concepto de:
				<b><?php echo $fnText($objFirstDetail["Concepto"]); ?></b>
				<?php } ?>
			</p>

			<p>
				<?php echo $isProducto ? "El o los productos serán pagados" : "El dinero será pagado"; ?> en <?php echo $monedaPago; ?>.
				Este valor se pagará en <b><?php echo $fnText($objFirstDetail["term"]); ?> cuotas</b>
				de <b class="nowrap"><?php echo $fnMoney($objPagare["montoCuota"]); ?></b><?php
				echo $isLocal ? "" : ", o su equivalente en córdobas según el tipo de cambio emitido por el Banco Central de Nicaragua"; ?>,
				iguales y sucesivas cada periodo <b><?php echo $fnText($objFirstDetail["period"]); ?></b>, iniciando a partir del día
				<b><?php echo $fnDate($objFirstDetail["fechInicial"]); ?></b>. La fecha en que la deuda deberá ser cancelada en su totalidad
				será el día <b><?php echo $fnDate($objFirstDetail["fechFinal"]); ?></b>.
			</p>

			<p>
				Si no fuere pagado íntegramente en los plazos señalados, el Sr(a). <b><?php echo $acreedorName; ?></b> tendrá la facultad
				de declarar por este solo hecho vencida toda obligación y demandar el pago de los saldos insolutos. También me comprometo a
				pagar todos los gastos judiciales y extrajudiciales, incluyendo también los honorarios legales, así como otras pérdidas y
				daños causados por el incumplimiento.
			</p>

			<p>
				Al fiel cumplimiento de lo estipulado me obligo con todos mis bienes presentes y futuros. Además, faculto expresamente al
				Sr(a). <b><?php echo $acreedorName; ?></b> para que cuando esta obligación sea exigible pueda disponer de valores y documentos
				a mi favor u orden, en su poder, como pago parcial o total de este pagaré. Yo quedo sometido(a) a los jueces competentes de esta
				ciudad, o a los que elija el Sr(a). <b><?php echo $acreedorName; ?></b>. Yo dejo constancia que el plazo de vista corre desde la
				fecha en que, en señal de conformidad y aceptación, suscribo este documento.
			</p>

			<p>
				De igual manera quedan como testigos de este compromiso, que yo <b><?php echo $deudorName; ?></b> estoy firmando
				<b>(PAGARÉ)</b>, 3 personas que estuvieron durante el <?php echo $isProducto ? "crédito de el o los productos" : "préstamo del dinero"; ?>.
				Los testigos son:
			</p>
			<ol>
				<li>Señora <b>Petrona Argentina Lechado López</b>, mayor de edad, identificada con cédula de identidad 291-290661-0000G y con domicilio en la ciudad de Malpaisillo, de la Policía Nacional 3C.E y 1/2C.S.</li>
				<li>Señora <b>Castalia Diomara Picado Lechado</b>, mayor de edad, identificada con cédula de identidad 291-120685-0000P y con domicilio en la ciudad de Malpaisillo, de la Policía Nacional 3C.E y 1/2C.S.</li>
				<li>Señora <b>Martha Ryder Ramírez Rostran</b>, mayor de edad, identificada con cédula de identidad 291-070974-0001J y con domicilio en la ciudad de Malpaisillo, del Restaurante el Campestre 2C.N y 10V.O.</li>
			</ol>

			<p>
				<?php if($isProducto){ ?>
				El o los productos me fueron entregados en su totalidad en mis manos y en buenas condiciones,
				<?php } else { ?>
				El dinero me fue entregado en su totalidad en mis manos, en efectivo y en <?php echo $isLocal ? "córdobas" : "dólares americanos"; ?>,
				<?php } ?>
				en la casa de habitación del Sr(a). <b><?php echo $acreedorName; ?></b>, ubicada en la siguiente dirección:
				<?php echo $isProvider ? $acreedorAddress : "Bo. Cayetano Sánchez de la ciudad de Malpaisillo, de la Policía Nacional 3C.E. y 1/2C.S"; ?>.
				Yo, <b><?php echo $deudorName; ?></b>, he recibido copia de este pagaré y he leído este pagaré completamente, y el
				Sr(a). <b><?php echo $acreedorName; ?></b> no ha hecho nada de forma oculta, y todos los términos están claros.
			</p>

			<!-- el parrafo final va siempre en la misma hoja que la firma -->
			<div class="closing">
			<p>
				Ambas partes señalan y aseguran que en la celebración del mismo no ha mediado error, dolo de nulidad o anulabilidad que pudiera
				invalidar el contenido del documento, por lo que proceden a firmar en la ciudad de Malpaisillo, el día
				<b><?php echo $fnDate($objFirstDetail["fechActual"]); ?></b> a las
				<b><?php echo helper_DateToSpanish($objFirstDetail["createdOn"],"H"); ?> horas y <?php echo helper_DateToSpanish($objFirstDetail["createdOn"],"i"); ?> minutos</b>.
			</p>

			<div class="signature">
				<div>
					<strong><?php echo mb_strtoupper($deudorName,"UTF-8"); ?></strong>
					<span>Cédula: <?php echo $deudorID; ?></span>
					<span>Deudor</span>
				</div>
			</div>
			</div>

			<div class="notary">
				<p>
					Ante mí ____________________________________, Abogado y Notario Público de la República de Nicaragua, con domicilio y
					residencia en la ciudad de ______________________________, debidamente autorizado(a) por la Excelentísima Corte Suprema de
					Justicia para ejercer el Notariado durante un quinquenio que finaliza el día ______________________________. Dando fe que
					las firmas que anteceden corresponden a los señores, a los <?php echo helper_DateToSpanish($objFirstDetail["fechActual"],"d"); ?>
					días del mes de <?php echo mb_strtolower(helper_DateToSpanish($objFirstDetail["fechActual"],"F"),"UTF-8"); ?>
					del año <?php echo helper_DateToSpanish($objFirstDetail["fechActual"],"Y"); ?>.
				</p>
				<div class="signature"><div><strong>Abogado y Notario Público</strong></div></div>
			</div>
		</div>
	</body>
</html>
