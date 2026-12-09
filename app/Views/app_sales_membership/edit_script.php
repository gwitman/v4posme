<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script>
    $(document).ready(function(){
        //Combo nativo en telefono; barra inferior (una sola vez: enlazarla dos veces guardaria dos veces)
        pv2MobileSelects("#txtStatusID");
        pv2BindMobileBar();

        //Regresar a la lista / nueva / cambiar plan
        $(document).on("click","#btnBack,#btnNuevo,#btnCambiarPlan",function(){
            fnWaitOpen();
        });

        //Guardar el cambio de estado (formulario clasico save/edit)
        var guardando = false;
        $(document).on("click","#btnAcept",function(e){
            e.preventDefault();
            if(guardando) return;
            if($("#txtStatusID").val() == "" || $("#txtStatusID").val() == null){
                fnShowNotification("Seleccione el estado","error");
                return;
            }
            //Fecha de la membresia obligatoria; la fecha de pago no puede ser menor que la de inicio
            var fechaInicio = $("#txtDate").val() || "";
            var fechaPago   = $("#txtDate2").val() || "";
            if(!/^\d{4}-\d{2}-\d{2}$/.test(fechaInicio)){
                fnShowNotification("Indique la fecha de la membresía","error");
                return;
            }
            //Solo se valida si el usuario cambio la fecha de pago (la heredada de otro plan puede ser anterior)
            if(fechaPago != "" && fechaPago != $("#txtDate2").data("original") && fechaPago < fechaInicio){
                fnShowNotification("La fecha de pago no puede ser menor a la fecha de la membresía","error");
                return;
            }
            guardando = true;
            fnWaitOpen();
            $("#form-new-invoice").submit();
        });

        //Eliminar: solo membresias sin facturas (las facturadas se anulan cambiando el estado)
        $(document).on("click","#btnDelete",function(e){
            e.preventDefault();
            fnShowConfirm("Confirmar..","¿Desea eliminar esta membresía?",function(){
                fnWaitOpen();
                $.ajax({
                    cache       : false,
                    dataType    : 'json',
                    type        : 'POST',
                    url         : "<?php echo base_url(); ?>/app_sales_membership/delete",
                    data        : {
                        companyID           : <?php echo (int)$objTransactionMaster->companyID; ?>,
                        transactionID       : <?php echo (int)$objTransactionMaster->transactionID; ?>,
                        transactionMasterID : <?php echo (int)$objTransactionMaster->transactionMasterID; ?>
                    },
                    success:function(data){
                        fnWaitClose();
                        if(data.error){
                            fnShowNotification(data.message,"error");
                            return;
                        }
                        window.location = "<?php echo base_url(); ?>/app_sales_membership/index";
                    },
                    error:function(xhr,data){
                        console.info("app_sales_membership delete error");
                        fnWaitClose();
                        fnShowNotification("Error de conexión con el servidor","error");
                    }
                });
            });
        });

        /* ---------------- Generar cobro anticipado ---------------- */
        var cobroTransactionMasterID = <?php echo (int)$objTransactionMaster->transactionMasterID; ?>;
        var cobroGenerando           = false;
        var cobroTimer               = null;
        var cobroConsulta            = 0;
        var cobroPagadoEsperado      = ""; //Pagado hasta del resumen: el servidor rechaza el cobro si ya cambio

        //Formato visual 15,500.25 (no altera el valor enviado)
        function fnCobroFormatNum(valor){
            return Number(valor || 0).toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2});
        }

        //Periodos validos: entero de 1 a 12 (0 = no valido)
        function fnCobroPeriodos(){
            var texto    = String($("#txtCobroPeriodos").val() || "").trim();
            var periodos = /^\d+$/.test(texto) ? parseInt(texto,10) : 0;
            return (periodos >= 1 && periodos <= 12) ? periodos : 0;
        }

        function fnCobroLimpiarResumen(aviso){
            cobroPagadoEsperado = "";
            $("#lblCobroDesde,#lblCobroHasta,#lblCobroPagadoActual,#lblCobroPagadoNuevo,#lblCobroMonto").text("—");
            $("#btnConfirmarCobro").prop("disabled",true);
            fnCobroAviso(aviso);
        }

        function fnCobroAviso(texto){
            $("#lblCobroAviso").text(texto || "");
            $("#divCobroAviso").toggleClass("gym-hidden",!texto);
        }

        //Consulta el resumen del cobro (periodo, monto, nuevo pagado hasta) sin modificar nada
        function fnCobroConsultarResumen(){
            var periodos = fnCobroPeriodos();
            if(periodos == 0){
                fnCobroLimpiarResumen("Indique entre 1 y 12 periodos");
                return;
            }
            var consulta = ++cobroConsulta;
            $("#btnConfirmarCobro").prop("disabled",true);
            $.ajax({
                cache       : false,
                dataType    : 'json',
                type        : 'POST',
                url         : "<?php echo base_url(); ?>/app_sales_membership/getAdvanceChargePreview",
                data        : { transactionMasterID : cobroTransactionMasterID, periods : periodos },
                success:function(data){
                    if(consulta != cobroConsulta) return; //Respuesta vieja: el usuario ya cambio los periodos
                    //Error
                    if(data.error){
                        fnCobroLimpiarResumen(data.message);
                        return;
                    }
                    //Sin datos
                    if(!data.data){
                        fnCobroLimpiarResumen("No se pudo calcular el cobro");
                        return;
                    }
                    //Con datos
                    var r = data.data;
                    $("#lblCobroDesde").text(r.period.start);
                    $("#lblCobroHasta").text(r.period.end);
                    $("#lblCobroPagadoActual").text(r.paidUntilOld + (r.isPaymentDue ? " (le toca pago)" : ""));
                    $("#lblCobroPagadoNuevo").text(r.paidUntilNew);
                    $("#lblCobroMonto").text(r.currencySymbol + " " + fnCobroFormatNum(r.amountTotal) + (r.periods > 1 ? " (" + r.periods + " x " + fnCobroFormatNum(r.amountUnit) + ")" : ""));

                    if(r.alreadyBilled){
                        fnCobroAviso("Ya existe una factura activa para el periodo que inicia el " + r.period.start);
                        return;
                    }
                    fnCobroAviso(r.warning);
                    cobroPagadoEsperado = r.paidUntilOld;
                    //Mientras se genera un cobro el boton sigue bloqueado aunque llegue un resumen
                    if(!cobroGenerando)
                        $("#btnConfirmarCobro").prop("disabled",false);
                },
                error:function(xhr,data){
                    console.info("app_sales_membership getAdvanceChargePreview error");
                    if(consulta != cobroConsulta) return;
                    fnCobroLimpiarResumen("Error de conexión con el servidor");
                }
            });
        }

        //Abrir la ventana de configuracion (boton de escritorio y de la barra del telefono)
        $(document).on("click",".btnGenerarCobro",function(e){
            e.preventDefault();
            if(cobroGenerando) return; //Ya hay un cobro en proceso o recien generado
            $("#txtCobroPeriodos").val(1);
            fnCobroLimpiarResumen("");
            $("#modalGenerarCobro").modal("show");
            fnCobroConsultarResumen();
        });

        //Recalcular al cambiar los periodos (espera a que termine de escribir)
        $(document).on("input change","#txtCobroPeriodos",function(){
            if(cobroGenerando) return;
            clearTimeout(cobroTimer);
            $("#btnConfirmarCobro").prop("disabled",true);
            cobroTimer = setTimeout(fnCobroConsultarResumen,350);
        });

        //Generar la factura y adelantar pagado hasta (una sola vez)
        $(document).on("click","#btnConfirmarCobro",function(e){
            e.preventDefault();
            var periodos = fnCobroPeriodos();
            //Bloqueo inmediato: un segundo clic (o doble toque) no envia otra peticion
            if(cobroGenerando || periodos == 0 || cobroPagadoEsperado == "") return;
            cobroGenerando = true;
            clearTimeout(cobroTimer);
            $("#btnConfirmarCobro").prop("disabled",true);
            $("#txtCobroPeriodos").prop("disabled",true);
            fnWaitOpen();
            $.ajax({
                cache       : false,
                dataType    : 'json',
                type        : 'POST',
                url         : "<?php echo base_url(); ?>/app_sales_membership/generateAdvanceCharge",
                data        : { transactionMasterID : cobroTransactionMasterID, periods : periodos, paidUntilExpected : cobroPagadoEsperado },
                success:function(data){
                    //Error: se libera el bloqueo y se recalcula el resumen con los datos actuales
                    if(data.error){
                        fnWaitClose();
                        cobroGenerando = false;
                        $("#txtCobroPeriodos").prop("disabled",false);
                        fnShowNotification(data.message,"error");
                        fnCobroConsultarResumen();
                        return;
                    }
                    //Sin datos: no se libera el bloqueo (pudo haberse generado); se recarga la pantalla
                    if(!data.data){
                        fnShowNotification("No se recibió la factura generada, verifique la última factura","error");
                        setTimeout(function(){ window.location.reload(); },1500);
                        return;
                    }
                    //Con datos: el bloqueo sigue hasta recargar para ver la nueva factura y el nuevo pagado hasta
                    $("#modalGenerarCobro").modal("hide");
                    fnShowNotification("Factura #" + data.data.transactionNumber + " generada. Pagado hasta " + data.data.paidUntil,"success");
                    setTimeout(function(){ window.location.reload(); },1500);
                },
                error:function(xhr,data){
                    //Sin respuesta: no se sabe si se genero; se recarga en lugar de permitir reintentar
                    console.info("app_sales_membership generateAdvanceCharge error");
                    fnShowNotification("Error de conexión con el servidor, verifique la última factura","error");
                    setTimeout(function(){ window.location.reload(); },1500);
                }
            });
        });
    });
</script>
<?php /* Ventana Enviar notificacion (WhatsApp manual) */ echo view('app_sales_membership/notification_modal'); ?>
