<!-- ./ page heading -->
<script>
	var varUseMobile = '<?php echo isset($useMobile) ? $useMobile : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script>
	var objParameterAsistenciaManual = '<?php echo $objParameterAsistenciaManual; ?>';
	//Fuente de la asistencia: MEMBERSHIP (membresias GYM) o AMORTIZATION (flujo original por linea de credito)
	var varAttendanceSource			= '<?php echo isset($objParameterAttendanceSource) ? $objParameterAttendanceSource : "AMORTIZATION"; ?>';
	var isMembershipMode			= varAttendanceSource == "MEMBERSHIP";
	var varAttendanceAutoPrinter	= '<?php echo $objParameterATTENDANCE_AUTO_PRINTER; ?>';
	var varCustomerDefaultID		= '<?php echo (isset($objCustomerDefault) && $objCustomerDefault) ? $objCustomerDefault->entityID : "0"; ?>';
	var objMembershipStatusActual	= null;
	var isSavingAttendance			= false;
	var atvSensorListening			= false;	//true cuando ya se escucha el lector de huella (EventSource abierto)

	$(document).ready(function(){						 
		 //Fecha nativa y combos nativos en telefono; barra inferior (una sola vez: enlazarla dos veces guardaria dos veces)
		 //Solo #txtDate lleva calendario: Proximo Pago y Vencimiento son de solo lectura
		 pv2InitDate("txtDate", true);
		 pv2MobileSelects("#txtStatusID,#txtPriorityID");	
		 pv2BindMobileBar();

		 //Al recargar la misma URL el navegador restaura los valores de los campos (cliente, solvencia):
		 //se regresan a los valores con que el servidor pinto la pantalla para que quede limpia
		 $("#txtCustomerID").val($("#txtCustomerID").attr("value") || "");
		 $("#txtCustomerDescription").val($("#txtCustomerDescription").attr("value") || "");
		 $("#txtDetailReference1, #txtDetailReference2, #txtDetailReference3, #txtDetailReference4").val("");

		 //Reloj del encabezado y estado inicial del panel del cliente
		 fnAtvClock();
		 setInterval(fnAtvClock, 1000);
		 fnAtvRefresh();

		 
		 //$('#txtDetailReference2').datepicker({format:"yyyy-mm-dd"});
		 //$('#txtDetailReference2').val(moment().format("YYYY-MM-DD"));	
		 //$("#txtDetailReference2").datepicker("update");
		 //
		 //
		 //$('#txtDetailReference3').datepicker({format:"yyyy-mm-dd"});
		 //$('#txtDetailReference3').val(moment().format("YYYY-MM-DD"));	
		 //$("#txtDetailReference3").datepicker("update");
		
		 
		
		
		 //Regresar a la lista
		$(document).on("click","#btnBack",function(){
				fnWaitOpen();
		});
		
		//Evento Agregar el Usuario
		$(document).on("click","#btnAcept",function(e){
				//Modo MEMBERSHIP: se guarda por AJAX y se muestra el resultado (factura generada) en pantalla
				if(isMembershipMode)
				{
					e.preventDefault();
					fnRegisterAttendanceMembership();
					return;
				}
				$( "#form-new-invoice" ).attr("method","POST");
				$( "#form-new-invoice" ).attr("action","<?php echo base_url(); ?>/app_box_attendance/save/new");
				
				if(validateForm())
				{
					fnWaitOpen();
					$( "#form-new-invoice" ).submit();
				}
				
		});
		
		$(document).on("click","#btnClearCustomer",function(){
					$("#txtCustomerID").val("");
					$("#txtCustomerDescription").val("");
					$("#txtDetailReference1, #txtDetailReference2, #txtDetailReference3, #txtDetailReference4").val("");
					if(isMembershipMode)
					fnResetMembershipCards();
					fnAtvRefresh();
		});

		//Leer huella: activa el sensor y, si aun no se escucha (asistencia manual), abre la escucha una sola vez
		$(document).on("click","#btnScanerHuella",function(){
					fnActiveSensorRead();
					if(!atvSensorListening)
					{
						atvSensorListening = true;
						fnHuellaLeida();
					}
					fnAtvRefresh();
					fnShowNotification("Coloque el dedo en el lector","success");
		});

		//Modo MEMBERSHIP: botones y siguiente cliente
		if(isMembershipMode)
		{
			fnSetRegisterButton(null);
			$(document).on("click","#btnNextCustomer",function(){
				fnNextCustomer();
			});
		}
		
		
		$(document).on("click","#btnSearchCustomer",function(){
			var url_request = "<?php echo base_url(); ?>/core_view/showviewbyname/<?php echo $objComponentCustomer->componentID; ?>/onCompleteCustomer/SELECCIONAR_CLIENTES_BILLING/true/empty/false/not_redirect_when_empty";
			//Ventana emergente en PC, ventana interna en telefono
			pv2OpenSearch(url_request,"Buscar cliente","onCompleteCustomer",onCompleteCustomer,"width=900,height=450");
		});		

	
		
		
	});				

	if(objParameterAsistenciaManual == "false")
	{
		atvSensorListening = true;
		fnActiveSensorRead();
		fnHuellaLeida();
	}
	
	//Evento que verifica si ya se lello la huella
	function fnHuellaLeida()
	{
		
		if (typeof (EventSource) !== 'undefined') 
		{
			
			var source 			= new EventSource( '<?php echo base_url(); ?>' + '/app_api_fingerprint/web_ssejs');
			source.onmessage 	= function (event) 
			{ 							
				
				const data = JSON.parse(event.data);  
	
				if(data != null)
				{
					if (data.image !== null) {
						
						
						if (data.user_id != null) 
						{
							
							//jQuery("#" + localStorage.getItem("srnPc")).attr("src", "data:image/png;base64," + data.image);
							console.info("cliente encontrado por el lector: " + data.user_id + " nombre: " + data.name);
							$("#txtCustomerID").val(data.user_id);
							$("#txtCustomerDescription").val(data.name);
							$("#txtDetailReference1, #txtDetailReference2, #txtDetailReference3, #txtDetailReference4").val("");
							fnAtvRefresh();

							//Modo MEMBERSHIP: estado de la membresia en lugar de la linea de credito
							if(isMembershipMode)
							{
								fnLoadMembershipStatus(data.user_id);
								return;
							}

							$.ajax({									
								cache       : false,
								dataType    : 'json',
								type        : 'POST',
								url  		: "<?php echo base_url(); ?>/app_invoice_api/getLineByCustomer",
								data 		: {entityID : $("#txtCustomerID").val()  },
								success		: fnCompleteGetCustomerCreditLine,
								error:function(xhr,data){	
									console.info("complete data error");													
									fnShowNotification("Error 505","error");
								}
							});													
							
						} 
						else 
						{
							
							console.info("complete data error");
							fnShowNotification("El usuario no existe","error");
					
						}
					}
				}
	
			};
		} 
		else 
		{
				console.info("complete data error");													
				fnShowNotification("Error 505","error");
		}
		
	}
	
	//Preparar el lector
	function fnActiveSensorRead()
	{						
		$.ajax({									
			cache       : false,
			dataType    : 'json',
			type        : 'POST',
			url  		: "<?php echo base_url(); ?>/app_api_fingerprint/web_active_sensor_read",
			data 		: { customerID : 0  },
			success		: function()
			{
				
			},
			error:function(xhr,data)
			{	
				if(xhr.statusText != "OK")
				{
					console.info("complete data error");
					fnShowNotification("Error 505","error");
				}								
				
			}
		});			
		
	}
	
	
	
	function onCompleteCustomer(objResponse){
		
		console.info("CALL onCompleteCustomer");
	
		var entityID = objResponse[0][1];
		$("#txtCustomerID").val(objResponse[0][1]);
		$("#txtCustomerDescription").val(objResponse[0][2] + " " + objResponse[0][3] + " / " + objResponse[0][4]);
		$("#txtDetailReference1, #txtDetailReference2, #txtDetailReference3, #txtDetailReference4").val("");
		fnAtvRefresh();

		//Modo MEMBERSHIP: estado de la membresia en lugar de la linea de credito
		if(isMembershipMode)
		{
			fnLoadMembershipStatus(entityID);
			return;
		}

		$.ajax({									
			cache       : false,
			dataType    : 'json',
			type        : 'POST',
			url  		: "<?php echo base_url(); ?>/app_invoice_api/getLineByCustomer",
			data 		: {entityID : $("#txtCustomerID").val()  },
			success		: fnCompleteGetCustomerCreditLine,
			error:function(xhr,data){	
				console.info("complete data error");													
				fnShowNotification("Error 505","error");
			}
		});			
		
		
		
		
	}
	
	
	
	function fnCompleteGetCustomerCreditLine (data)
	{
		
		var timerNotification 	= 15000;
		console.info("complete success data credit line");		
		console.info(data);		
		var customer 	= data.objCustomer;
		data 			= data.objCustomerCreditAmoritizationAll;
		
		if(customer == null)
		{
			 $("#txtCustomerID").val("0");
			 $("#txtCustomerDescription").val("Cliente no encontrado");
			 fnShowNotification("Cliente no encontrado","error",timerNotification);
			 fnAtvRefresh();
			 return;
		}
		
		if(data == null)
		{
			 $("#txtCustomerID").val("0");
			 $("#txtCustomerDescription").val(customer.customerNumber + " Cliente no tiene membresia");
			 fnShowNotification("Cliente sin membresia","error",timerNotification);
			 fnAtvRefresh();
			 return;
		}
		
		if(data.length == 0)
		{
			 $("#txtCustomerID").val("0");
			 $("#txtCustomerDescription").val(customer.customerNumber + " Cliente no tiene membresia");
			 fnShowNotification("Cliente sin membresia","error",timerNotification);
			 fnAtvRefresh();
			 return;
		}
		
		
		//Cantidad de Cuotas en mora
		var CantidadMora 	= jLinq.from(data).where(function(a){ return a.stageDocumento  != "CANCELADO"   }).select();
		CantidadMora 		= jLinq.from(CantidadMora).where(function(a){ return parseFloat(a.Mora ) > 0 }).select();
		if(CantidadMora.length == 0)
			CantidadMora = 0
		else 
			CantidadMora = jLinq.from(jLinq.from(CantidadMora).select(function(a){ return parseFloat(a.Mora); })).max();
		
		
		if(CantidadMora > 0 )
		{							
			fnShowNotification("Cliente con Mora","error",timerNotification);
			$("#txtDetailReference1").val("NO");	
			$("#txtDetailReference4").val(0);
		}
		
		if(CantidadMora <= 0)
		{							
			$("#txtDetailReference1").val("SI");
		}
		
		////Fecha de Vencimiento
		var FechaVencimiento 		= jLinq.from(data).where(function(a){ return a.stageDocumento  != "CANCELADO" }).select();
		var FechaVencimientoMora	= jLinq.from(jLinq.from(FechaVencimiento).select(function(a){ return parseFloat(a.Mora); })).min();
		var FechaVencimiento 		= jLinq.from(FechaVencimiento).where(function(a){ return a.stageDocumento  != "CANCELADO" && a.Mora == FechaVencimientoMora  }).select();						
		var FechaVencimiento		= FechaVencimiento[0];
		var FechaVencimiento		= FechaVencimiento.dateApply;
		$("#txtDetailReference3").val(FechaVencimiento);
		
		
		//Fecha del proximo pago						
		var FechaProximoPago 		= jLinq.from(data).where(function(a){ return a.stageDocumento  != "CANCELADO" }).select();						
		var FechaProximoPagoMora	= jLinq.from(jLinq.from(FechaProximoPago).select(function(a){ return parseFloat(a.Mora); })).max();
		var FechaProximoPago 		= jLinq.from(FechaProximoPago).where(function(a){ return a.stageDocumento  != "CANCELADO" && a.Mora == FechaProximoPagoMora  }).select();						
		var FechaProximoPago		= FechaProximoPago[0];
		var FechaProximoPago		= FechaProximoPago.dateApply;
		
		
		$("#txtDetailReference2").val( FechaProximoPago );
		
		
		//Dias del Proximo Pago
		if(FechaProximoPagoMora > 0 )
			$("#txtDetailReference4").val(( 0 ));						
		else 
			$("#txtDetailReference4").val(( FechaProximoPagoMora * -1 ));

		//Colores del panel del cliente segun la solvencia
		fnAtvRefresh();


		//Enviar Formulario
		$( "#form-new-invoice" ).attr("method","POST");
		$( "#form-new-invoice" ).attr("action","<?php echo base_url(); ?>/app_box_attendance/save/new");
		
		
		if( '<?php echo $objParameterATTENDANCE_AUTO_PRINTER; ?>' == 'true')
		{
			if(validateForm())
			{
				fnWaitOpen();
				$( "#form-new-invoice" ).submit();
			}
		}
		
	}
	
	
	
	function validateForm(){
		var result 				= true;
		var timerNotification 	= 15000;
		
		
		
		//Validar Fecha						
		if($("#txtDate").val() == ""){
			fnShowNotification("Establecer Fecha al Documento","error",timerNotification);
			result = false;
		}					
	
		//Cliente vacio, sin membresia (0) o el cliente por defecto de facturacion (INVOICE_BILLING_CLIENTDEFAULT)
		if( $("#txtCustomerID").val() == "" || $("#txtCustomerID").val() == "0" ||  $("#txtCustomerID").val() == varCustomerDefaultID ){
			fnShowNotification("Seleccione el cliente","error",timerNotification);
			result = false;
		}					
		
		return result;
	}
	
	/* ==========================================================
	   Modo MEMBERSHIP (BOX_ATTENDANCE_SOURCE = MEMBERSHIP)
	   El servidor calcula el estado y, si toca pago, genera la factura de credito al pagador.
	   ========================================================== */

	//Texto seguro para insertar en el HTML
	function fnGymText(valor){
		return $("<div>").text(valor === null || valor === undefined ? "" : String(valor)).html();
	}

	//Consulta el estado de la membresia del beneficiario
	function fnLoadMembershipStatus(entityID)
	{
		fnResetMembershipCards();
		if(!entityID || entityID == "0")
		return;

		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : 'json',
			type        : 'POST',
			url  		: "<?php echo base_url(); ?>/app_box_attendance/getMembershipByCustomer",
			data 		: {entityID : entityID},
			success		: function(json){
				fnWaitClose();
				//Error
				if(json.error === true){
					fnShowNotification(json.message,"error",15000);
					return;
				}
				//Sin datos
				if(!json.data){
					fnShowNotification("No se pudo consultar la membresía","error",15000);
					return;
				}
				//Con datos
				fnRenderMembershipStatus(json.data);
			},
			error:function(xhr,data){
				fnWaitClose();
				console.info("getMembershipByCustomer error");
				fnShowNotification("Error de conexión con el servidor","error");
			}
		});
	}

	//Pinta las tarjetas de estado y membresia
	function fnRenderMembershipStatus(data)
	{
		objMembershipStatusActual = data;
		var $card		= $("#cardStatus");
		var membership	= data.membership;
		var payerName	= data.payer ? data.payer.name : "";

		//Compatibilidad: los campos de referencia se llenan igual que en el modo original (el servidor los recalcula)
		$("#txtDetailReference1").val(data.reference1);
		$("#txtDetailReference2").val(data.reference2);
		$("#txtDetailReference3").val(data.reference3);
		$("#txtDetailReference4").val(data.reference4);

		$card.removeClass("is-ok is-due is-none gym-hidden");
		$("#cardStatusAmount").addClass("gym-hidden");

		if(data.status == "AL_DIA")
		{
			var dias = "";
			if(membership && membership.paidUntil)
			dias = "Pagado hasta " + membership.paidUntil + (data.reference4 > 0 ? " · faltan " + data.reference4 + " día(s)" : "");
			$card.addClass("is-ok");
			$("#cardStatusIcon").html("&#10003;");
			$("#cardStatusTitle").text("AL DÍA");
			$("#cardStatusSub").text(dias);
		}
		else if(data.status == "TOCA_PAGO")
		{
			$card.addClass("is-due");
			$("#cardStatusIcon").text("!");
			$("#cardStatusTitle").text("LE TOCA PAGO");
			$("#cardStatusAmount").text(pv2Fmt(membership ? membership.amount : 0)).removeClass("gym-hidden");
			//Ya debe una factura de esta membresia: el servidor no genera otra
			if(data.pendingInvoice)
			{
				$("#cardStatusAmount").text(pv2Fmt(data.pendingInvoice.amount));
				$("#cardStatusSub").text(payerName + " tiene pendiente la factura #" + data.pendingInvoice.transactionNumber + " (" + data.pendingInvoice.start + " al " + data.pendingInvoice.end + "). Al registrar no se generará otra.");
			}
			else
			$("#cardStatusSub").text("Al registrar se generará una factura de crédito a " + payerName + (data.nextPeriod ? " por el periodo " + data.nextPeriod.start + " al " + data.nextPeriod.end : "") + ".");
		}
		else
		{
			$card.addClass("is-none");
			$("#cardStatusIcon").html("&#10005;");
			$("#cardStatusTitle").text("SIN MEMBRESÍA");
			$("#cardStatusSub").html(
				fnGymText(data.beneficiary ? data.beneficiary.name : "") + " no tiene una membresía vigente. " +
				"<a href='<?php echo base_url(); ?>/app_sales_membership/add?entityIDSecondary=" + parseInt(data.beneficiary ? data.beneficiary.entityID : 0, 10) + "'>Crear membresía</a>"
			);
		}

		//Aviso de mora del pagador / ingreso denegado
		if(data.overdue && data.overdue.hasOverdue)
		{
			$("#cardStatusAlertText").text(
				"El pagador tiene " + data.overdue.count + " factura(s) vencida(s) por " + pv2Fmt(data.overdue.amount) +
				(data.denyEntry ? ". NO SE PERMITE EL INGRESO." : ".")
			);
			$("#cardStatusAlert").removeClass("gym-hidden");
		}
		//Sin facturas vencidas pero con cuotas que vencen hoy: no esta solvente hasta que pague
		else if(data.pendingDue && data.pendingDue.hasOverdue)
		{
			$("#cardStatusAlertText").text("No solvente: el pagador tiene " + data.pendingDue.count + " factura(s) que vencen hoy por " + pv2Fmt(data.pendingDue.amount) + ".");
			$("#cardStatusAlert").removeClass("gym-hidden");
		}

		//Tarjeta de la membresia vigente
		if(membership)
		{
			$("#lblMembershipNumber").text("#" + membership.transactionNumber);
			$("#lblMembershipType").text(membership.typeName);
			$("#lblMembershipAmount").text(pv2Fmt(membership.amount));
			$("#lblMembershipPayer").text(payerName);
			$("#lblMembershipStart").text(membership.startOn || "—");
			$("#lblMembershipPaidUntil").text(membership.paidUntil || "—");
			$("#lblMembershipLastVisit").text(membership.lastVisit || "Sin registro");
			$("#lblMembershipLastInvoice").text(membership.lastInvoiceNumber ? "#" + membership.lastInvoiceNumber : "—");
			$("#cardMembership").removeClass("gym-hidden");
		}

		fnSetRegisterButton(data);

		//Impresion automatica: solo se envia sola si esta al dia (si toca pago el usuario debe ver que se facturara)
		if(varAttendanceAutoPrinter == "true" && data.status == "AL_DIA" && !data.denyEntry)
		fnRegisterAttendanceMembership();
	}

	//Texto y habilitado del boton Registrar segun el estado
	function fnSetRegisterButton(data)
	{
		var texto		= "Registrar";
		var bloquear	= false;
		var estado		= "Nuevo";

		if(data)
		{
			if(data.status == "TOCA_PAGO")		{ texto = data.pendingInvoice ? "Registrar" : "Registrar y facturar"; estado = "Toca pago"; }
			if(data.status == "AL_DIA")			{ estado = "Al día"; }
			if(data.status == "SIN_MEMBRESIA")	{ bloquear = true; estado = "Sin membresía"; }
			if(data.denyEntry)					{ bloquear = true; }
		}

		$("#btnAcept, #btnAceptMobile").html("<i class='icon16 i-checkmark-4'></i> " + texto).toggleClass("disabled", bloquear).attr("aria-disabled", bloquear ? "true" : "false");
		$("#lblMbarStatus").text(estado);
		fnAtvRefresh();
	}

	//Guarda la asistencia por AJAX (save/new responde JSON con X-Requested-With)
	function fnRegisterAttendanceMembership()
	{
		//Bloqueo anti doble toque
		if(isSavingAttendance)
		return;

		if(!validateForm())
		return;

		if(!objMembershipStatusActual || objMembershipStatusActual.beneficiary == null || String(objMembershipStatusActual.beneficiary.entityID) != String($("#txtCustomerID").val()))
		{
			fnShowNotification("Busque el cliente para ver su membresía","error",15000);
			return;
		}
		if(objMembershipStatusActual.status == "SIN_MEMBRESIA")
		{
			fnShowNotification("Cliente sin membresía","error",15000);
			return;
		}
		if(objMembershipStatusActual.denyEntry)
		{
			fnShowNotification("El pagador tiene facturas vencidas, no se permite el ingreso","error",15000);
			return;
		}

		isSavingAttendance = true;
		$("#btnAcept, #btnAceptMobile").addClass("disabled");
		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : 'json',
			type        : 'POST',
			headers		: {'X-Requested-With' : 'XMLHttpRequest'},
			url  		: "<?php echo base_url(); ?>/app_box_attendance/save/new",
			data 		: $("#form-new-invoice").serialize(),
			success		: function(json){
				fnWaitClose();
				isSavingAttendance = false;
				//Error
				if(json.error === true){
					$("#btnAcept, #btnAceptMobile").removeClass("disabled");
					fnShowNotification(json.message,"error",15000);
					return;
				}
				//Sin datos
				if(!json.data || !json.data.transactionMasterID){
					$("#btnAcept, #btnAceptMobile").removeClass("disabled");
					fnShowNotification("El servidor no devolvió la asistencia guardada","error",15000);
					return;
				}
				//Con datos
				fnRenderAttendanceResult(json.data);
			},
			error:function(xhr,data){
				fnWaitClose();
				isSavingAttendance = false;
				$("#btnAcept, #btnAceptMobile").removeClass("disabled");
				console.info("app_box_attendance save AJAX error");
				fnShowNotification("Error de conexión con el servidor o sesión vencida","error",15000);
			}
		});
	}

	//Muestra el resultado: factura generada al pagador o asistencia registrada
	function fnRenderAttendanceResult(data)
	{
		var $card			= $("#cardResult");
		var beneficiario	= objMembershipStatusActual && objMembershipStatusActual.beneficiary ? objMembershipStatusActual.beneficiary.name : "";

		$card.removeClass("gym-hidden is-invoice");
		$("#cardResultAmount, #btnResultInvoice").addClass("gym-hidden");
		$("#cardResultExtra").text("");

		if(data.invoiceCreated && data.invoice)
		{
			$card.addClass("is-invoice");
			$("#cardResultIcon").text("$");
			$("#cardResultTitle").text("Factura de crédito #" + data.invoice.transactionNumber + " generada");
			$("#cardResultText").text("Al pagador " + data.invoice.payerName + " · asistencia #" + data.transactionNumber + " de " + beneficiario);
			$("#cardResultAmount").text(pv2Fmt(data.invoice.amount)).removeClass("gym-hidden");

			//Enlace a la factura solo si el servidor envia su transactionID
			if(data.invoice.transactionID)
			{
				$("#btnResultInvoice").attr("href","<?php echo base_url(); ?>/app_invoice_billing/edit/companyID/<?php echo (int)$companyID; ?>/transactionID/" + data.invoice.transactionID + "/transactionMasterID/" + data.invoice.transactionMasterID).removeClass("gym-hidden");
			}
		}
		else
		{
			$("#cardResultIcon").html("&#10003;");
			$("#cardResultTitle").text("Asistencia #" + data.transactionNumber + " registrada");
			$("#cardResultText").text(beneficiario + (data.status == "AL_DIA" ? " · membresía al día" : ""));
		}

		//Solvencia guardada en la asistencia (incluye la factura recien generada si vence hoy)
		$("#txtDetailReference1").val(data.reference1 || "");
		$("#txtDetailReference2").val(data.reference2 || "");
		$("#txtDetailReference3").val(data.reference3 || "");
		$("#txtDetailReference4").val(data.reference4 === undefined || data.reference4 === null ? "" : data.reference4);
		$("#cardResultSolvency").removeClass("gym-hidden is-ok is-bad").addClass(data.reference1 == "SI" ? "is-ok" : "is-bad")
			.text(data.reference1 == "SI"
				? "Solvente: SI (sin deuda pendiente)"
				: "Solvente: NO" + (data.pendingDue && data.pendingDue.amount > 0 ? " · debe " + pv2Fmt(data.pendingDue.amount) : ""));

		var extra = [];
		if(data.paidUntil)	extra.push("Pagado hasta " + data.paidUntil);
		if(data.warning)	extra.push(data.warning);
		$("#cardResultExtra").text(extra.join(" · "));

		$("#btnResultAttendance").attr("href","<?php echo base_url(); ?>/app_box_attendance/edit/companyID/<?php echo (int)$companyID; ?>/transactionID/" + data.transactionID + "/transactionMasterID/" + data.transactionMasterID).removeClass("gym-hidden");

		//Ya no se puede registrar otra vez el mismo cliente desde esta pantalla
		$("#btnAcept, #btnAceptMobile").addClass("disabled");
		$("#lblMbarStatus").text(data.invoiceCreated ? "Facturado" : "Registrada");
		fnAtvRefresh();
		objMembershipStatusActual = null;

		try { $card[0].scrollIntoView({behavior:"smooth", block:"center"}); } catch(ex) { $card[0].scrollIntoView(); }
		fnShowNotification(data.invoiceCreated ? "Asistencia registrada y factura generada" : "Asistencia registrada","success");

		//Destino despues de guardar segun ATTENDANCE_AUTO_PRINTER (igual que el flujo por formulario):
		//true  = pantalla nueva limpia para el siguiente cliente (se deja ver el resultado unos segundos; mas si se facturo)
		//false = ver la asistencia elaborada (edit)
		var urlAttendanceNew	= "<?php echo base_url(); ?>/app_box_attendance/add";
		var urlAttendanceEdit	= "<?php echo base_url(); ?>/app_box_attendance/edit/companyID/<?php echo (int)$companyID; ?>/transactionID/" + data.transactionID + "/transactionMasterID/" + data.transactionMasterID;
		if(varAttendanceAutoPrinter == "true")
		setTimeout(function(){
			//Limpia antes de salir y carga una URL distinta (t=) para que el navegador no restaure el formulario
			fnNextCustomer();
			window.location.replace(urlAttendanceNew + "?t=" + new Date().getTime());
		}, data.invoiceCreated ? 6000 : 3000);
		else
		setTimeout(function(){ window.location.href = urlAttendanceEdit; }, 1500);
	}

	//Oculta las tarjetas de estado y resultado
	function fnResetMembershipCards()
	{
		objMembershipStatusActual = null;
		$("#cardStatus, #cardStatusAlert, #cardMembership, #cardResult").addClass("gym-hidden");
		$("#txtDetailReference1, #txtDetailReference2, #txtDetailReference3, #txtDetailReference4").val("");
		fnSetRegisterButton(null);
	}

	//Deja la pantalla lista para el siguiente cliente
	function fnNextCustomer()
	{
		fnResetMembershipCards();
		$("#txtCustomerID").val("0");
		$("#txtCustomerDescription").val("");
		isSavingAttendance = false;
		window.scrollTo(0,0);
		pv2FocusField("#btnSearchCustomer");
		fnAtvRefresh();
	}

	//Reloj en vivo del encabezado
	function fnAtvClock()
	{
		var ahora = moment();
		$("#lblAtvClockTime").text(ahora.format("hh:mm:ss A"));
		$("#lblAtvClockDate").text(ahora.format("YYYY-MM-DD"));
	}

	//Pinta el panel del cliente (color, icono y texto) segun el cliente elegido y su estado;
	//tambien el indicador de solvencia y el estado del lector de huella. Solo visual: no cambia datos del formulario.
	function fnAtvRefresh()
	{
		var $hero		= $("#cardAtvCustomer");
		if($hero.length == 0)
		return;

		var customerID	= $.trim($("#txtCustomerID").val());
		var descripcion	= $.trim($("#txtCustomerDescription").val());
		var solvencia	= $.trim($("#txtDetailReference1").val()).toUpperCase();
		//El cliente por defecto de facturacion no cuenta como cliente elegido
		var hasCustomer	= customerID != "" && customerID != "0" && customerID != varCustomerDefaultID;
		var estado		= hasCustomer ? "" : "is-empty";
		var hint		= hasCustomer ? "Cliente identificado" : "Busque el cliente o pida que coloque su huella en el lector";
		var $kpi		= $("#kpiAtvSolvencia").removeClass("k-ok is-negative");

		if(isMembershipMode)
		{
			//Solvencia segun la amortizacion del pagador (la calcula el servidor): SI = sin cuotas vencidas o que vencen hoy
			if(solvencia == "SI")	{ $kpi.addClass("k-ok"); }
			if(solvencia == "NO")	{ $kpi.addClass("is-negative"); }

			//Estado calculado por el servidor (getMembershipByCustomer)
			if(hasCustomer && objMembershipStatusActual)
			{
				if(objMembershipStatusActual.status == "AL_DIA")			{ estado = "is-ok";  hint = "Membresía al día"; }
				else if(objMembershipStatusActual.status == "TOCA_PAGO")	{ estado = "is-due"; hint = "Le toca pago: se generará una factura"; }
				else														{ estado = "is-bad"; hint = "Sin membresía vigente"; }
				if(objMembershipStatusActual.denyEntry)						{ estado = "is-bad"; hint = "Ingreso no permitido: el pagador tiene facturas vencidas"; }
			}
		}
		else
		{
			//Solvencia del flujo por linea de credito: SI = sin mora, NO = con mora
			if(solvencia == "SI")	{ $kpi.addClass("k-ok");		if(hasCustomer) { estado = "is-ok";  hint = "Cliente solvente"; } }
			if(solvencia == "NO")	{ $kpi.addClass("is-negative");	if(hasCustomer) { estado = "is-bad"; hint = "Cliente con mora"; } }

			//fnCompleteGetCustomerCreditLine deja el ID en 0 y escribe el motivo en la descripcion
			if(!hasCustomer && /no tiene membresia|no encontrado/i.test(descripcion))
			{ estado = "is-bad"; hint = "No se puede registrar la asistencia de este cliente"; }
		}

		$hero.removeClass("is-empty is-ok is-due is-bad").addClass(estado);
		$("#lblAtvHint").text(hint);

		//Icono del avatar segun el estado
		var icono = "<i class='icon20 i-user'></i>";
		if(estado == "is-ok")	icono = "&#10003;";
		if(estado == "is-due")	icono = "!";
		if(estado == "is-bad")	icono = "&#10005;";
		$("#lblAtvAvatar").html(icono);

		//Lector de huella
		$("#lblAtvSensor").toggleClass("is-on", atvSensorListening);
		$("#lblAtvSensorText").text(atvSensorListening ? "Lector de huella activo" : "Registro manual");
	}

	function refreschChecked(){
		$("[type='checkbox']").not('select, .toggle, .multiselect').uniform();
		//$('.txtDebit').mask('000,000.00', {reverse: true});
		//$('.txtCredit').mask('000,000.00', {reverse: true});
		$('.txt-numeric').mask('000,000.00', {reverse: true});
	}
	

</script>