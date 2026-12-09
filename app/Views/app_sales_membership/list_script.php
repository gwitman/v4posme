<script>
    $(document).ready(function(){
        //Elegir otra vista de la lista
        $(document).on("click","#btnView",function(){
            window.open("<?php echo base_url(); ?>/core_view/chooseview/"+componentID,"MsgWindow","width=900,height=450");
            window.fn_aceptCallback = fn_aceptCallback;
        });

        //Abrir la membresia seleccionada
        $(document).on("click","#btnEdit",function(){
            if(objRowTableListView != undefined){
                fnWaitOpen();
                var data        = objTableListView.fnGetData(objRowTableListView);
                window.location = "<?php echo base_url(); ?>/app_sales_membership/edit/companyID/"+data[0]+"/transactionID/"+data[1]+"/transactionMasterID/"+data[2];
            }
            else{
                fnShowNotification("Seleccionar el Registro...","error");
            }
        });

        //Buscar una membresia por numero
        $(document).on("click","#btnSearchTransaction",function(){
            if($.trim($("#txtSearchTransaction").val()) == ""){
                fnShowNotification("Escriba el número de la membresía","error");
                return;
            }
            fnWaitOpen();
            $.ajax({
                cache       : false,
                dataType    : 'json',
                type        : 'POST',
                url         : "<?php echo base_url(); ?>/app_sales_membership/searchTransactionMaster",
                data        : {transactionNumber : $("#txtSearchTransaction").val() },
                success:function(data){
                    fnWaitClose();
                    if(data.error){
                        fnShowNotification(data.message,"error");
                        return;
                    }
                    window.location = "<?php echo base_url(); ?>/app_sales_membership/edit/companyID/"+data.companyID+"/transactionID/"+data.transactionID+"/transactionMasterID/"+data.transactionMasterID;
                },
                error:function(xhr,data){
                    console.info("app_sales_membership searchTransactionMaster error");
                    fnWaitClose();
                    fnShowNotification("Error de conexión con el servidor","error");
                }
            });
        });

        //Eliminar (solo membresias sin facturas; las facturadas se anulan desde la membresia)
        $(document).on("click","#btnEliminar",function(){
            if(objRowTableListView != undefined){
                var data = objTableListView.fnGetData(objRowTableListView);
                fnShowConfirm("Confirmar..","¿Desea eliminar esta membresía? Si ya tiene facturas debe anularla en lugar de eliminarla.",function(){
                    fnWaitOpen();
                    $.ajax({
                        cache       : false,
                        dataType    : 'json',
                        type        : 'POST',
                        url         : "<?php echo base_url(); ?>/app_sales_membership/delete",
                        data        : {companyID : data[0], transactionID : data[1], transactionMasterID : data[2] },
                        success:function(data){
                            fnWaitClose();
                            if(data.error){
                                fnShowNotification(data.message,"error");
                                return;
                            }
                            fnShowNotification("Membresía eliminada","success");
                            objTableListView.fnDeleteRow(objRowTableListView);
                        },
                        error:function(xhr,data){
                            console.info("app_sales_membership delete error");
                            fnWaitClose();
                            fnShowNotification("Error de conexión con el servidor","error");
                        }
                    });
                });
            }
            else{
                fnShowNotification("Seleccionar el Registro...","error");
            }
        });

        //Nueva membresia
        $(document).on("click","#btnNuevo",function(){
            fnWaitOpen();
            window.location = "<?php echo base_url(); ?>/app_sales_membership/add";
        });
    });

    function fn_aceptCallback(data){
        var dataViewID  = data[0];
        window.location = "../../app_sales_membership/index/"+dataViewID;
    }
</script>
<!-- JS de la ventana Enviar notificacion (HTML en list_footer.php). El envio manual no incrementa ningun contador. -->
<script>
    $(document).ready(function(){
        var notiTransactionMasterID = 0;    //Membresia de la ventana abierta
        var notiDestinatarios       = [];   //Pagador / beneficiario con su telefono
        var notiMensajeSugerido     = "";   //Para "Restaurar mensaje sugerido"
        var notiEnviando            = false;
        var notiConsulta            = 0;    //Descarta respuestas viejas si cambian el destinatario rapido

        //Muestra u oculta el aviso de la ventana
        function fnNotiAviso(texto){
            if(texto == ""){ $("#divNotiAviso").addClass("gymnoti-hidden").text(""); return; }
            $("#divNotiAviso").removeClass("gymnoti-hidden").text(texto);
        }

        //Telefono y aviso del destinatario elegido
        function fnNotiAplicarDestinatario(){
            var entityID = parseInt($("#txtNotiDestinatario").val() || "0",10);
            var objDest  = null;
            $.each(notiDestinatarios,function(i,d){ if(d.entityID == entityID) objDest = d; });
            $("#txtNotiTelefono").val(objDest ? objDest.phone : "");
            if(!objDest)                         fnNotiAviso("");
            else if(objDest.phone == "")         fnNotiAviso("El cliente no tiene un teléfono válido registrado; escríbalo para enviar.");
            else if(!objDest.allowWhatsappCollection) fnNotiAviso("El cliente no tiene marcado que acepta cobro por WhatsApp. El mensaje se enviará igual.");
            else                                 fnNotiAviso("");
        }

        //Consulta destinatarios y mensaje sugerido (entityID = 0: destinatario sugerido por el sistema)
        function fnNotiConsultar(entityID){
            var consulta = ++notiConsulta;
            $("#btnNotiEnviar").prop("disabled",true);
            $.ajax({
                cache       : false,
                dataType    : 'json',
                type        : 'POST',
                url         : "<?php echo base_url(); ?>/app_sales_membership/getNotificationPreview",
                data        : { transactionMasterID : notiTransactionMasterID, entityID : entityID },
                success:function(data){
                    if(consulta != notiConsulta) return;
                    //Error
                    if(data.error){
                        fnNotiAviso(data.message);
                        return;
                    }
                    //Sin datos
                    if(!data.data || !data.data.recipients || data.data.recipients.length == 0){
                        fnNotiAviso("La membresía no tiene destinatarios");
                        return;
                    }
                    //Con datos
                    notiDestinatarios   = data.data.recipients;
                    notiMensajeSugerido = data.data.message;
                    $("#lblNotiMembresia").text(data.data.transactionNumber);
                    $("#txtNotiDestinatario").empty();
                    $.each(notiDestinatarios,function(i,d){
                        $("#txtNotiDestinatario").append($("<option>").val(d.entityID).text(d.role + ": " + d.name + (d.customerNumber != "" ? " (" + d.customerNumber + ")" : "")));
                    });
                    $("#txtNotiDestinatario").val(data.data.to);
                    $("#txtNotiMensaje").val(notiMensajeSugerido);
                    fnNotiAplicarDestinatario();
                    $("#btnNotiEnviar").prop("disabled",false);
                },
                error:function(xhr,data){
                    if(consulta != notiConsulta) return;
                    console.info("app_sales_membership getNotificationPreview error");
                    fnNotiAviso("Error de conexión con el servidor");
                }
            });
        }

        //Abrir la ventana desde el edit o desde la fila de la lista
        $(document).on("click",".btnEnviarNotificacion,.btnSendNotificationMembership",function(e){
            e.preventDefault();
            e.stopPropagation();
            var transactionMasterID = parseInt($(this).attr("data-transactionmasterid") || "0",10);
            if(transactionMasterID <= 0){
                fnShowNotification("Seleccionar el Registro...","error");
                return;
            }
            if(notiEnviando) return;
            notiTransactionMasterID = transactionMasterID;
            notiDestinatarios       = [];
            notiMensajeSugerido     = "";
            $("#lblNotiMembresia").text("—");
            $("#txtNotiDestinatario").empty();
            $("#txtNotiTelefono").val("");
            $("#txtNotiMensaje").val("");
            fnNotiAviso("");
            $("#modalEnviarNotificacion").modal("show");
            fnNotiConsultar(0);
        });

        //Cambiar destinatario: el mensaje sugerido se arma con su nombre y codigo
        $(document).on("change","#txtNotiDestinatario",function(){
            //Si el usuario ya redacto su propio mensaje se conserva; solo cambia el telefono
            if($.trim($("#txtNotiMensaje").val()) != $.trim(notiMensajeSugerido)){
                fnNotiAplicarDestinatario();
                return;
            }
            fnNotiConsultar(parseInt($(this).val() || "0",10));
        });

        //Volver al mensaje sugerido
        $(document).on("click","#btnNotiRestaurar",function(e){
            e.preventDefault();
            $("#txtNotiMensaje").val(notiMensajeSugerido);
        });

        //Enviar el WhatsApp en el momento (una sola peticion a la vez)
        $(document).on("click","#btnNotiEnviar",function(e){
            e.preventDefault();
            if(notiEnviando) return;
            var telefono = $.trim($("#txtNotiTelefono").val());
            var mensaje  = $.trim($("#txtNotiMensaje").val());
            if(telefono == ""){ fnShowNotification("Escriba el teléfono del destinatario","error"); return; }
            if(mensaje == "") { fnShowNotification("Escriba el mensaje a enviar","error"); return; }

            notiEnviando = true;
            $("#btnNotiEnviar").prop("disabled",true);
            fnWaitOpen();
            $.ajax({
                cache       : false,
                dataType    : 'json',
                type        : 'POST',
                url         : "<?php echo base_url(); ?>/app_sales_membership/sendNotification",
                data        : { transactionMasterID : notiTransactionMasterID, phone : telefono, message : mensaje },
                success:function(data){
                    fnWaitClose();
                    notiEnviando = false;
                    $("#btnNotiEnviar").prop("disabled",false);
                    //Error
                    if(data.error){
                        fnShowNotification(data.message,"error");
                        return;
                    }
                    //Sin datos / con datos: el servidor confirmo el envio
                    $("#modalEnviarNotificacion").modal("hide");
                    fnShowNotification("Notificación enviada" + (data.data && data.data.phone ? " al " + data.data.phone : ""),"success");
                },
                error:function(xhr,data){
                    console.info("app_sales_membership sendNotification error");
                    fnWaitClose();
                    notiEnviando = false;
                    $("#btnNotiEnviar").prop("disabled",false);
                    fnShowNotification("Error de conexión con el servidor","error");
                }
            });
        });
    });
</script>
