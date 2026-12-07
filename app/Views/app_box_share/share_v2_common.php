<script>
	/* ==========================================================
	   app_box_share v2 - funciones compartidas de nuevo y edicion
	   Requiere que antes esten definidas: varUseMobile, objListaCustomerCredit, varCurrencyNacionalID
	   y las funciones de core_template/posme_currency_common
	   ========================================================== */

	//Convierte cualquier valor (texto con comas, vacio, numero) a numero. Nunca devuelve NaN
	function abv2Num(value){
		if(value === null || value === undefined) return 0;
		if(typeof value === "number") return isNaN(value) ? 0 : value;
		var texto  = String(value).replace(/\s/g,"");
		//Teclado del telefono en espanol: "150,5" o "150,50" (una sola coma, sin punto, 1 o 2 decimales) es decimal, no miles
		if(texto.indexOf(".") < 0 && /^-?\d+,\d{1,2}$/.test(texto)) texto = texto.replace(",",".");
		texto      = texto.replace(/,/g,"").replace(/[^0-9.\-]/g,"");
		var numero = parseFloat(texto);
		return isNaN(numero) ? 0 : numero;
	}
	//Formato sin separador de miles (para los campos que se envian al servidor)
	function abv2Plain(value){
		return (Math.round(abv2Num(value) * 100) / 100).toFixed(2);
	}
	//Formato con separador de miles (para mostrar)
	function abv2Fmt(value){
		var numero = Math.round(abv2Num(value) * 100) / 100;
		var partes = Math.abs(numero).toFixed(2).split(".");
		partes[0]  = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
		return (numero < 0 ? "-" : "") + partes[0] + "." + partes[1];
	}
	function abv2IsMobile(){
		var pantallaChica = window.matchMedia ? window.matchMedia("(max-width: 767px)").matches : (window.innerWidth < 768);
		return varUseMobile == "1" || pantallaChica;
	}
	//Mascara de montos. En telefono NO se usa: con el teclado numerico la mascara inversa
	//convierte "100" en "1.00" y falla con los teclados Android; ahi el monto se escribe libre
	//y se formatea al salir del campo (abv2BindCommon)
	function abv2Mask($elements){
		if(abv2IsMobile()){
			$elements.addClass("abv2-free-num");
			return;
		}
		$elements.mask('000,000,000.00', {reverse: true});
	}
	//Deja los montos escritos libremente (telefono) con formato 1,234.56
	function abv2FormatFreeNumbers(){
		$(".abv2 .abv2-free-num").each(function(i,obj){
			if($.trim($(obj).val()) != "") $(obj).val(abv2Fmt($(obj).val()));
		});
	}

	/* ---------------- Controles segun el dispositivo ---------------- */
	//Estado y Moneda son combos nativos en PC y telefono; solo se asegura que esten visibles
	function abv2SetupMobileSelects(){
		$("#txtStatusID, #txtCurrencyID").addClass("form-control").show();
		abv2BuildCurrencyTiles();
	}

	/* ---------------- Moneda como tarjetas seleccionables ---------------- */
	//Arma un cuadro de color por cada moneda del combo #txtCurrencyID (igual que los tipos de membresia).
	//El combo sigue existiendo pero oculto: es el que se envia al servidor y el que dispara "change",
	//asi que toda la logica que ya usa $("#txtCurrencyID") funciona igual.
	function abv2BuildCurrencyTiles(){
		var $select = $("#txtCurrencyID");
		if($select.length == 0 || $select.data("abv2Tiles")) return;

		var $tiles = $('<div class="abv2-tiles" role="radiogroup" aria-label="Moneda"></div>');
		var indice = 0;
		$select.find("option").each(function(i,opt){
			if($.trim(opt.value) == "") return;		//la opcion vacia no se muestra
			var $tile = $('<button type="button" class="abv2-tile" role="radio"></button>');
			$tile.addClass("abv2-color-" + (indice % 6));
			$tile.attr("data-value", opt.value);
			$tile.append($('<span class="abv2-tile-name"></span>').text($.trim($(opt).text())));
			$tiles.append($tile);
			indice++;
		});
		if(indice == 0) return;

		//Si el tema envolvio el combo con uniform (div.selector), se oculta el envoltorio completo
		var $anchor = $select.parent().is("div.selector") ? $select.parent() : $select;
		$anchor.addClass("abv2-tiles-source");
		$select.data("abv2Tiles", true).addClass("abv2-tiles-source");
		$anchor.after($tiles);
		abv2SyncCurrencyTiles();

		//Tocar un cuadro = elegir esa moneda en el combo y avisar el cambio
		$tiles.on("click", ".abv2-tile", function(){
			var valor = String($(this).attr("data-value"));
			if(String($select.val()) == valor) return;
			$select.val(valor).trigger("change");
		});
		//Si el combo cambia por codigo (personalizaciones), los cuadros se actualizan
		$select.on("change", abv2SyncCurrencyTiles);
	}
	function abv2SyncCurrencyTiles(){
		var valor = String($("#txtCurrencyID").val());
		$(".abv2-tiles .abv2-tile").each(function(i,obj){
			var activo = String($(obj).attr("data-value")) == valor;
			$(obj).toggleClass("is-active", activo).attr("aria-checked", activo ? "true" : "false");
		});
	}
	//Fecha: calendario del tema en PC, selector nativo del telefono en movil
	function abv2InitDate(setToday){
		var input = document.getElementById("txtDate");
		if(!input) return;

		var valor = $.trim(input.value);
		if(setToday || valor == "") valor = moment().format("YYYY-MM-DD");
		valor = valor.substring(0,10);

		if(abv2IsMobile()){
			try { input.type = "date"; } catch(ex) { console.info("abv2InitDate", ex); }
			input.value = valor;
			$(input).closest(".input-group").find(".input-group-addon").hide();
			$(input).closest(".input-group").removeClass("input-group date");
			return;
		}

		$(input).datepicker({format:"yyyy-mm-dd"});
		$(input).val(valor);
		$(input).datepicker("update");
	}

	/* ---------------- Busqueda (ventana emergente en PC, ventana interna en telefono) ---------------- */
	function abv2EnsureSearchModal(){
		var $modal = $("#abv2SearchModal");
		if($modal.length > 0) return $modal;
		$modal = $(
			'<div class="modal fade" tabindex="-1" id="abv2SearchModal" role="dialog">' +
				'<div class="modal-dialog" role="document">' +
					'<div class="modal-content">' +
						'<div class="modal-header">' +
							'<h4 class="modal-title">Buscar</h4>' +
							'<button type="button" class="btn btn-default" data-dismiss="modal"><i class="icon16 i-close-2"></i> Cerrar</button>' +
						'</div>' +
						'<div class="modal-body"></div>' +
					'</div>' +
				'</div>' +
			'</div>'
		);
		$("body").append($modal);
		$modal.on("hidden.bs.modal", function(){ $modal.find(".modal-body").empty(); });
		return $modal;
	}
	function abv2CloseSearch(){
		$("#abv2SearchModal").modal("hide");
	}
	function abv2OpenSearch(url, title, callbackName, callbackFn, popupFeatures){
		if(!abv2IsMobile()){
			window[callbackName] = callbackFn;
			window.open(url, "MsgWindow", popupFeatures);
			return;
		}

		//En telefono: la pagina de busqueda se carga dentro de la misma pantalla.
		//La pagina de busqueda llama window.opener.<callback>(data) y window.close(),
		//por eso se los entregamos desde aqui sin tocar core_view.
		window[callbackName] = function(data){
			try { callbackFn(data); }
			finally { abv2CloseSearch(); }
		};

		var $modal  = abv2EnsureSearchModal();
		var $iframe = $('<iframe title="Buscar"></iframe>');
		$modal.find(".modal-title").text(title);
		$modal.find(".modal-body").empty().append($iframe);
		$iframe.on("load", function(){
			try{
				var ventana		= this.contentWindow;
				ventana.opener	= window;
				ventana.close	= function(){ abv2CloseSearch(); };
			}
			catch(ex){
				console.info("abv2OpenSearch: no se pudo enlazar la busqueda", ex);
			}
		});
		$iframe.attr("src", url);
		$modal.modal("show");
	}

	/* ---------------- Saldos del cliente ---------------- */
	//Consecutivo de la ultima consulta de saldo: si el usuario cambia la moneda o el cliente
	//rapido, solo se aplica la respuesta mas reciente (una respuesta vieja no pisa el saldo)
	var abv2BalanceRequestSeq = 0;
	function abv2LoadCustomerBalance(updateBalanceStart){
		if($("#txtCustomerID").val() == "" || $("#txtCurrencyID").val() == "") return;

		var requestSeq = ++abv2BalanceRequestSeq;
		//Mientras llega la respuesta el saldo mostrado ya no corresponde a la moneda elegida
		if(updateBalanceStart){
			objListaCustomerCredit = [];
			$("#txtBalanceStart").val("0.00");
			updateSummary();
		}

		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : 'json',
			type        : 'POST',
			url  		: "<?php echo base_url(); ?>/app_cxc_api/getCustomerBalance",
			data 		: { customerID : $("#txtCustomerID").val() , currencyID : $("#txtCurrencyID").val() },
			success		: function(obj){
				fnWaitClose();
				if(requestSeq != abv2BalanceRequestSeq) return;	//respuesta vieja

				//Error
				if(!obj || obj.error === true){
					objListaCustomerCredit = [];
					fnShowNotification((obj && obj.message) ? obj.message : "No se pudo obtener el saldo del cliente","error");
					return;
				}

				//Sin datos o con datos: el saldo es la suma de lo pendiente en la moneda elegida
				objListaCustomerCredit = obj.array ? obj.array : [];
				if(updateBalanceStart){
					var saldoTotal = 0;
					objListaCustomerCredit.forEach(function(item){ saldoTotal = saldoTotal + abv2Num(item.remaining); });
					$("#txtBalanceStart").val(abv2Fmt(saldoTotal));
					updateSummary();
					if(objListaCustomerCredit.length == 0)
						fnShowNotification("El cliente no tiene saldo pendiente en " + $("#txtCurrencyID option:selected").text(),"warning");
				}
			},
			error		: function(){
				fnWaitClose();
				if(requestSeq != abv2BalanceRequestSeq) return;
				fnShowNotification("No se pudo obtener el saldo del cliente. Revisa tu conexion e intenta de nuevo","error");
			}
		});
	}
	function abv2HasRows(){
		return $("#body_tb_transaction_master_detail tr.row_razon").length > 0;
	}
	function abv2ClearRows(message){
		if(!abv2HasRows()) return;
		$("#body_tb_transaction_master_detail tr.row_razon").remove();
		if(message) fnShowNotification(message,"error");
		updateSummary();
		updateCalculateChange();
	}

	/* ---------------- Detalle ---------------- */
	function abv2RecalcRow($row){
		var saldoInicial = abv2Num($row.find("#txtDetailBalanceStart").val());
		var abono		 = abv2Num($row.find(".txtDetailShare").val());
		var saldoFinal	 = saldoInicial - abono;
		$row.find("#txtBalanceFinishShare").text(abv2Fmt(saldoFinal));
		$row.find("#txtDetailBalanceFinish").val(abv2Plain(saldoFinal));
	}
	function abv2RefreshDetailState(){
		var cantidad = $("#body_tb_transaction_master_detail tr.row_razon").length;
		$("#abv2DetailCount").text(cantidad);
		$("#abv2EmptyDetail").toggle(cantidad == 0);
		$("#tb_transaction_master_detail").toggle(cantidad > 0);
	}
	function abv2SyncMobileBar(){
		var cambio = abv2Num($("#txtChangeAmount").val());
		$("#abv2MbarTotal").text(abv2Fmt($("#txtTotal").val()));
		$("#abv2MbarChange").text(abv2Fmt(cambio)).toggleClass("is-negative", cambio < 0);
		$(".abv2-change").toggleClass("is-negative", cambio < 0);
	}

	function updateSummary(){
		var total = 0;
		$("#body_tb_transaction_master_detail .txtDetailShare").each(function(index,obj){
			total = total + abv2Num($(obj).val());
		});
		$("#txtTotal").val(abv2Fmt(total));
		$("#txtBalanceFinish").val(abv2Fmt(abv2Num($("#txtBalanceStart").val()) - total));
		abv2RefreshDetailState();
		abv2SyncMobileBar();
	}
	function updateCalculateChange(){
		var currencyID 		= String($("#txtCurrencyID").val());
		var exchangeRate 	= $("#txtExchangeRate").val();
		var amountIng		= abv2Num($("#txtReceiptAmount").val());		//Recibido NAC (C$)
		var amountIngDol	= abv2Num($("#txtReceiptAmountDol").val());		//Recibido EXT (US$)
		var amountDiscount	= abv2Num($("#txtDiscountAmount").val());		//En la moneda del abono
		var total			= abv2Num($("#txtTotal").val());
		//Moneda nacional de la empresa (getCurrencyDefault); si la vista no la envia se asume 1
		var monedaNacional	= (typeof varCurrencyNacionalID !== "undefined" && varCurrencyNacionalID != "") ? String(varCurrencyNacionalID) : "1";

		//Recibido en la moneda del abono con T = cordobas por dolar (sirve con tasa 0.0273 o 36.6243):
		//abono C$ = NAC + EXT x T ; abono US$ = EXT + NAC / T ; cambio = recibido + descuento - total
		var recibido		= fnTotalRecibidoFactura(currencyID == monedaNacional, [amountIng], [amountIngDol], exchangeRate);
		var change			= fnMonedaRedondear(recibido + amountDiscount - total);

		$("#txtChangeAmount").val(abv2Fmt(change));
		abv2SyncMobileBar();
	}

	//Agrega una factura seleccionada en la busqueda
	function onCompleteNewShare(objResponse){
		console.info("CALL onCompleteNewShare");
		if(!objResponse || !objResponse.length || !objResponse[0]){
			fnShowNotification("Selecciona una factura","error");
			return;
		}

		var documentNumber		= objResponse[0][4];
		var objBalancesDocument = jLinq.from(objListaCustomerCredit || []).where(function(obj){ return obj.documentNumber == documentNumber }).select()[0];
		if(!objBalancesDocument){
			fnShowNotification("No se encontro el saldo de la factura " + documentNumber + ". Vuelve a seleccionar el cliente e intenta de nuevo","error");
			return;
		}

		var objRow 						= {};
		objRow.customerCreditDocumentID = objResponse[0][2];	/*customerCreditDocumentID*/
		objRow.creditAmortizationID 	= objResponse[0][3];	/*creditAmortizationID*/
		objRow.doc 						= documentNumber;		/*Doc*/
		objRow.balance					= abv2Num(objBalancesDocument.remaining);
		objRow.abonoFaltante			= "";

		if(varShareMountDefaultOfAmortization == "true")
		{
			objRow.abonoFaltante 		= abv2Fmt($("<div>" + objResponse[0][7] + "</div>").text());	/*AbonoFaltante*/
		}

		//Validar si esta el item
		var yaExiste = false;
		$(".classDetailItem").each(function(i,obj){
			if($(obj).val() == objRow.customerCreditDocumentID) yaExiste = true;
		});
		if(yaExiste){
			fnShowNotification("La factura " + objRow.doc + " ya esta agregada","error");
			return;
		}

		var tmpl = $($("#tmpl_row_document").html());
		tmpl.find("#txtDetailCustomerCreditDocumentID").attr("value",objRow.customerCreditDocumentID);
		tmpl.find("#txtDetailTransactionDetailID").attr("value",0);
		tmpl.find("#txtDetailTransactionDetailDocument").attr("value",objRow.doc);
		tmpl.find("#txtDetailTransactionDetailFecha").attr("value",'');
		tmpl.find("#txtDetailAmortizationID").attr("value",objRow.creditAmortizationID);
		tmpl.find("#txtDocument").text(objRow.doc);
		tmpl.find("#txtBalanceStartShare").text(abv2Fmt(objRow.balance));
		tmpl.find("#txtDetailBalanceStart").attr("value",abv2Plain(objRow.balance));
		tmpl.find("#txtDetailShare").attr("value",objRow.abonoFaltante);
		$("#body_tb_transaction_master_detail").append(tmpl);

		tmpl.find("input[type='checkbox']").uniform();
		abv2Mask(tmpl.find(".txt-numeric"));
		abv2RecalcRow(tmpl);
		updateSummary();
		updateCalculateChange();
	}
	function fnCompleteGetDocumentInfo(data){
		console.info("fnCompleteGetDocumentInfo");
		fnWaitClose();
	}

	//Validaciones comunes antes de guardar
	function abv2ValidateCommon(){
		var result 				= true;
		var timerNotification 	= 15000;

		//No permitir un segundo envio mientras el primero se procesa (doble toque en el telefono)
		if(abv2Submitting){
			fnShowNotification("El abono ya se esta guardando, espera un momento","warning");
			return false;
		}

		//Montos escritos libremente en el telefono: se dejan como 1,234.56 antes de enviar
		//(el servidor solo quita las comas, "150,50" se guardaria como 15050)
		abv2FormatFreeNumbers();

		//Los montos vacios se toman como 0
		$("#txtDiscountAmount, #txtReceiptAmountDol, #txtReceiptAmount").each(function(i,obj){
			if($.trim($(obj).val()) == "") $(obj).val("0.00");
		});
		updateSummary();
		updateCalculateChange();

		if($("#txtDate").val() == ""){
			fnShowNotification("Establece la fecha del documento","error",timerNotification);
			result = false;
		}
		if($("#txtCustomerID").val() == ""){
			fnShowNotification("Selecciona el cliente","error",timerNotification);
			result = false;
		}
		if($("#txtStatusID").val() == ""){
			fnShowNotification("Selecciona el estado","error",timerNotification);
			result = false;
		}
		if(abv2Num($("#txtChangeAmount").val()) < 0){
			fnShowNotification("Monto insuficiente para aplicar el abono","error",timerNotification);
			result = false;
		}
		return result;
	}

	//true desde que el formulario se envia: evita guardar dos veces el mismo abono
	var abv2Submitting = false;

	//Eventos comunes de las dos pantallas
	function abv2BindCommon(){
		abv2SetupMobileSelects();
		abv2Mask($('.abv2 .txt-numeric'));

		//Marcar el envio del formulario (el boton Guardar llama submit() solo si la validacion pasa)
		$("#form-new-invoice").on("submit", function(){
			abv2Submitting = true;
		});
		//Si el usuario regresa con el boton atras del navegador, la pagina puede venir de cache
		$(window).on("pageshow", function(e){
			if(e.originalEvent && e.originalEvent.persisted){
				abv2Submitting = false;
				fnWaitClose();
			}
		});

		//Telefono: al entrar a un monto se selecciona todo (para no escribir detras de "0.00")
		//y al salir se le da formato 1,234.56. Este evento va antes del recalculo.
		$(document).on("focus",".abv2 .abv2-free-num",function(){
			var input = this;
			if(abv2Num(input.value) == 0) input.value = "";
			setTimeout(function(){ try { input.select(); } catch(ex) {} }, 0);
		});
		$(document).on("blur",".abv2 .abv2-free-num",function(){
			if($.trim(this.value) != "") this.value = abv2Fmt(this.value);
		});

		//Recalcular mientras se escribe (no solo al salir del campo)
		$(document).on("keyup change blur","input.txtDetailShare",function(){
			abv2RecalcRow($(this).closest("tr"));
			updateSummary();
			updateCalculateChange();
		});
		$(document).on("keyup change blur","#txtReceiptAmount, #txtReceiptAmountDol, #txtDiscountAmount",function(){
			updateCalculateChange();
		});

		//Quitar una factura
		$(document).on("click",".btnShareRemoveRow",function(e){
			e.preventDefault();
			$(this).closest("tr").remove();
			updateSummary();
			updateCalculateChange();
		});

		//Eliminar las facturas marcadas
		$(document).on("click","#btnDeleteShare",function(e){
			e.preventDefault();
			var marcadas = $("#body_tb_transaction_master_detail .txtCheckedIsActive:checked");
			if(marcadas.length == 0){
				fnShowNotification("Marca las facturas que quieres quitar","error");
				return;
			}
			marcadas.closest("tr").remove();
			updateSummary();
			updateCalculateChange();
		});

		//Si cambia la moneda, se recargan los saldos del cliente
		$(document).on("change","#txtCurrencyID",function(){
			abv2ClearRows("Cambiaste la moneda: se quitaron las facturas agregadas, vuelve a agregarlas");
			abv2LoadCustomerBalance(true);
		});

		//Seleccion de cliente desde la lista
		$(document).on("change","#txtMobileEntityID",function(){
			var entityID = $(this).val();
			if(!entityID || entityID == "Seleccionar") return;
			if($("#txtCustomerID").val() != entityID)
				abv2ClearRows("Cambiaste de cliente: se quitaron las facturas del cliente anterior");

			$("#txtCustomerID").val(entityID);
			$("#txtCustomerDescription").val($(this).find(":selected").data("name"));
			abv2LoadCustomerBalance(true);
		});

		//Limpiar cliente
		$(document).on("click","#btnClearCustomer",function(){
			abv2ClearRows("Se quitaron las facturas del cliente");
			objListaCustomerCredit = [];
			$("#txtCustomerID").val("");
			$("#txtCustomerDescription").val("");
			$("#txtBalanceStart").val("0.00");
			updateSummary();
		});

		//Ver movimientos
		$(document).on("click","#btnVerMovement",function(e){
			e.preventDefault();
			if($("#txtCustomerDescription").val() == ""){
				fnShowNotification("Selecciona el cliente","error");
				return;
			}
			var customerNumber	= $.trim($("#txtCustomerDescription").val()).split(" ")[0];
			window.open("<?php echo base_url(); ?>/app_cxc_report/movement_customer/viewReport/true/customerNumber/"+customerNumber,"MsgWindow","width=1200,height=450");
		});

		//Regresar a la lista
		$(document).on("click","#btnBack",function(){
			fnWaitOpen();
		});

		//Guardar desde la barra del telefono
		$(document).on("click","#btnAceptMobile",function(e){
			e.preventDefault();
			$("#btnAcept").first().trigger("click");
		});

		//En telefono: ocultar la barra inferior mientras el teclado esta abierto
		$(document).on("focusin",".abv2 input[type='text'], .abv2 textarea",function(){
			if(abv2IsMobile()) $("body").addClass("abv2-typing");
		});
		$(document).on("focusout",".abv2 input[type='text'], .abv2 textarea",function(){
			setTimeout(function(){
				if(!$(document.activeElement).is(".abv2 input[type='text'], .abv2 textarea")) $("body").removeClass("abv2-typing");
			}, 50);
		});

		updateSummary();
		abv2SyncMobileBar();
	}

	function onCompleteCustomerCommon(objResponse){
		if(!objResponse || !objResponse.length || !objResponse[0]){
			fnShowNotification("Selecciona un cliente","error");
			return;
		}
		if($("#txtCustomerID").val() != "" && $("#txtCustomerID").val() != objResponse[0][1])
			abv2ClearRows("Cambiaste de cliente: se quitaron las facturas del cliente anterior");

		$("#txtCustomerID").val(objResponse[0][1]);
		$("#txtCustomerDescription").val(objResponse[0][2] + " " + objResponse[0][3] + " / " + objResponse[0][4]);
		abv2LoadCustomerBalance(true);
	}
</script>
