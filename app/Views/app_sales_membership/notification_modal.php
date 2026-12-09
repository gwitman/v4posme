<?php
/**
 * Ventana "Enviar notificación" de membresías (WhatsApp manual de cobro).
 * Compartida por el edit (botón .btnEnviarNotificacion) y la lista (botón .btnSendNotificationMembership
 * de la vista LISTA DE MEMBRESIAS en tb_company_dataview). Ambos botones llevan data-transactionmasterid.
 * El mensaje sugerido sale de tb_company_page_setting (gymMembershipNotificationTemplate) y se puede redactar.
 * El envío manual no incrementa ningún contador.
 */
?>
<?php echo view('core_template/posme_v2_print_dialog'); ?>
<style>
    /* Campos de la ventana (fuera de .pv2: colores directos, igual que pv2pd) */
    .gymnoti-group          { margin:0 0 12px; }
    .gymnoti-label          { display:block; margin:0 0 4px; font-size:12px; font-weight:600; color:#4b5563; }
    .gymnoti-group .form-control { width:100%; max-width:100%; height:auto; min-height:38px; font-size:14px; border-radius:8px; }
    .gymnoti-group textarea.form-control { min-height:200px; resize:vertical; }
    .gymnoti-help           { display:block; margin-top:4px; font-size:12px; color:#6b7280; }
    .gymnoti-warn           { margin:0 0 12px; padding:9px 12px; border-radius:10px; background:#fff7e6; color:#92400e; font-size:13px; }
    .gymnoti-hidden         { display:none !important; }
    .gymnoti-link           { border:0; background:transparent; color:#2f6fb5; font-size:12px; padding:0; cursor:pointer; }
</style>
<div class="modal fade pv2pd-modal" tabindex="-1" id="modalEnviarNotificacion" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content pv2pd">
            <div class="pv2pd-head">
                <div class="pv2pd-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.8-.9L3 21l1.9-5.2A8.4 8.4 0 1 1 21 11.5z"/></svg></div>
                <div class="pv2pd-head-text">
                    <p class="pv2pd-title">Enviar notificación</p>
                    <p class="pv2pd-sub">Membresía #<span id="lblNotiMembresia">—</span> · WhatsApp</p>
                </div>
                <button type="button" class="pv2pd-x" data-dismiss="modal" aria-label="Cerrar">&times;</button>
            </div>
            <div class="pv2pd-body">
                <form id="formEnviarNotificacion" autocomplete="off" onsubmit="return false;">
                    <div class="gymnoti-group">
                        <label class="gymnoti-label" for="txtNotiDestinatario">Destinatario</label>
                        <select id="txtNotiDestinatario" class="form-control" autocomplete="off"></select>
                    </div>
                    <div class="gymnoti-group">
                        <label class="gymnoti-label" for="txtNotiTelefono">Teléfono WhatsApp</label>
                        <input type="tel" id="txtNotiTelefono" class="form-control" inputmode="tel" autocomplete="off" placeholder="Ej. 88887777">
                    </div>
                    <div class="gymnoti-warn gymnoti-hidden" id="divNotiAviso"></div>
                    <div class="gymnoti-group">
                        <label class="gymnoti-label" for="txtNotiMensaje">Mensaje</label>
                        <textarea id="txtNotiMensaje" class="form-control" autocomplete="off"></textarea>
                        <span class="gymnoti-help">Puede usar el mensaje sugerido o redactar uno nuevo. <button type="button" class="gymnoti-link" id="btnNotiRestaurar">Restaurar mensaje sugerido</button></span>
                    </div>
                </form>
            </div>
            <div class="pv2pd-foot">
                <button type="button" class="pv2pd-btn" data-dismiss="modal">Cancelar</button>
                <button type="button" class="pv2pd-btn is-primary" id="btnNotiEnviar" disabled><i class="icon16 i-bubble"></i> Enviar</button>
            </div>
        </div>
    </div>
</div>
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
