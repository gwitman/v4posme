                            </div>
                        </div>
                    </div>
                </div>

<!-- Ventana Enviar notificacion (WhatsApp manual de cobro): la abre el boton .btnSendNotificationMembership de la columna Notificar (LISTA DE MEMBRESIAS en tb_company_dataview). JS en list_script.php -->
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
    /* Boton Enviar: primario azul de ABONOS (pv2pd no define is-primary para modales Bootstrap) */
    #modalEnviarNotificacion .pv2pd-btn.is-primary          { background:#2f6fb5; border-color:#2f6fb5; color:#fff; }
    #modalEnviarNotificacion .pv2pd-btn.is-primary:hover    { background:#285f9b; border-color:#285f9b; color:#fff; }
    #modalEnviarNotificacion .pv2pd-btn.is-primary:disabled { opacity:.55; cursor:not-allowed; }
    /* Boton Notificar de la columna del grid (sqlScript de LISTA DE MEMBRESIAS): contorno verde WhatsApp */
    .gymnoti-gridbtn        { display:inline-flex; align-items:center; gap:4px; padding:3px 12px; border:1px solid #25a244; border-radius:999px; background:#fff; color:#1e8a3a; font-size:12px; font-weight:600; line-height:1.4; white-space:nowrap; cursor:pointer; transition:background-color .15s ease, color .15s ease; }
    .gymnoti-gridbtn:hover,
    .gymnoti-gridbtn:focus  { background:#25a244; color:#fff; outline:none; }
    .gymnoti-gridbtn i      { font-size:12px; }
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
