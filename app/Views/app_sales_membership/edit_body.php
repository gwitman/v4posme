<?php
    /* ---------------- Datos para la vista (solo presentacion) ---------------- */
    $tm         = $objTransactionMaster;
    $gymH       = function ($texto) { return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8'); };
    $gymNum     = function ($valor) { return number_format((float)$valor, 2, ".", ","); };
    $gymNombre  = function ($objCustomer, $entityID) {
        if (!$objCustomer)
            return "Cliente " . $entityID;
        $nombre = trim((isset($objCustomer->firstName) ? $objCustomer->firstName : "") . " " . (isset($objCustomer->lastName) ? $objCustomer->lastName : ""));
        return $nombre != "" ? $nombre : $objCustomer->customerNumber;
    };

    $payerName       = $gymNombre(isset($objPayer) ? $objPayer : null, $tm->entityID);
    $beneficiaryName = $gymNombre(isset($objBeneficiary) ? $objBeneficiary : null, $tm->entityIDSecondary);
    $payerNumber       = (isset($objPayer) && $objPayer) ? (string)$objPayer->customerNumber : "";
    $beneficiaryNumber = (isset($objBeneficiary) && $objBeneficiary) ? (string)$objBeneficiary->customerNumber : "";
    $typeName        = (isset($objMembershipType) && $objMembershipType) ? (isset($objMembershipType->display) && $objMembershipType->display != "" ? $objMembershipType->display : $objMembershipType->name) : "";
    $typeDays        = (isset($objMembershipType) && $objMembershipType && isset($objMembershipType->sequence)) ? (int)$objMembershipType->sequence : 0;
    $className       = isset($membershipClassName) ? (string)$membershipClassName : "";

    //Moneda de la membresia
    $currencyName = "";
    if (isset($objListCurrency) && $objListCurrency) {
        foreach ($objListCurrency as $objCur) {
            if ((int)$objCur->currencyID == (int)$tm->currencyID)
                $currencyName = isset($objCur->simbol) && $objCur->simbol != "" ? $objCur->simbol : $objCur->name;
        }
    }

    //Nombre del estado actual del documento
    $stageName = "";
    if (isset($objListWorkflowStage) && $objListWorkflowStage) {
        foreach ($objListWorkflowStage as $ws) {
            if ($ws && (int)$ws->workflowStageID == (int)$tm->statusID)
                $stageName = $ws->name;
        }
    }

    //Estado del beneficiario: solo aplica a esta membresia si es la vigente
    $st          = isset($objMembershipStatus) && is_array($objMembershipStatus) ? $objMembershipStatus : null;
    $isVigente   = $st && !empty($st["hasMembership"]) && isset($st["membership"]["transactionMasterID"]) && (int)$st["membership"]["transactionMasterID"] == (int)$tm->transactionMasterID;
    $status      = $isVigente ? $st["status"] : "";
    $paidUntil   = $isVigente ? $st["membership"]["paidUntil"] : (empty($tm->transactionOn2) ? "" : substr($tm->transactionOn2, 0, 10));
    $lastVisit   = $isVigente ? $st["membership"]["lastVisit"] : ((isset($tm->nextVisit) && !empty($tm->nextVisit)) ? substr($tm->nextVisit, 0, 10) : "");
    $overdue     = $isVigente && isset($st["overdue"]) ? $st["overdue"] : null;
    $vigenteTMID = ($st && !empty($st["hasMembership"])) ? (int)$st["membership"]["transactionMasterID"] : 0;
    $vigenteTID  = ($st && !empty($st["hasMembership"])) ? (int)$st["membership"]["transactionID"] : 0;
    $hasInvoices = (int)$tm->reference1 > 0;

    $urlInvoice  = (isset($objLastInvoice) && $objLastInvoice) ? base_url() . "/app_invoice_billing/edit/companyID/" . $objLastInvoice->companyID . "/transactionID/" . $objLastInvoice->transactionID . "/transactionMasterID/" . $objLastInvoice->transactionMasterID : "";
    $urlPrevious = (isset($objPreviousMembership) && $objPreviousMembership) ? base_url() . "/app_sales_membership/edit/companyID/" . $objPreviousMembership->companyID . "/transactionID/" . $objPreviousMembership->transactionID . "/transactionMasterID/" . $objPreviousMembership->transactionMasterID : "";
    $urlVigente  = $vigenteTMID > 0 ? base_url() . "/app_sales_membership/edit/companyID/" . $tm->companyID . "/transactionID/" . $vigenteTID . "/transactionMasterID/" . $vigenteTMID : "";
    $urlCambio   = base_url() . "/app_sales_membership/add?entityIDSecondary=" . (int)$tm->entityIDSecondary;
?>
<div class="pv2 pv2-has-mbar<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-credit"></i></div>
            <div>
                <p class="pv2-header-title">MEMBRESÍA #<span class="invoice-num"><?php echo $gymH($tm->transactionNumber); ?></span>
                    <span class="pv2-chip<?php echo $tm->isApplied ? " is-applied" : ""; ?>"><?php echo $gymH($stageName != "" ? $stageName : ($tm->isApplied ? "Aplicada" : "Pendiente")); ?></span>
                </p>
                <p class="pv2-header-sub"><?php echo $gymH($beneficiaryName); ?> · <?php echo $gymH($typeName); ?></p>
            </div>
        </div>
        <div class="pv2-actions">
            <a href="<?php echo base_url(); ?>/app_sales_membership/index" class="btn btn-default" id="btnBack"><i class="icon16 i-rotate"></i> Lista</a>
            <a href="<?php echo base_url(); ?>/app_sales_membership/add" class="btn btn-default" id="btnNuevo"><i class="icon16 i-plus"></i> Nueva</a>
            <a href="<?php echo $urlCambio; ?>" class="btn btn-default" id="btnCambiarPlan"><i class="icon16 i-credit"></i> Cambiar plan</a>
            <?php if ($isVigente) { ?>
            <a href="#" class="btn btn-success btnGenerarCobro" id="btnGenerarCobro"><i class="icon16 i-coin"></i> Generar cobro</a>
            <?php } ?>
            <a href="#" class="btn btn-info btnEnviarNotificacion" id="btnEnviarNotificacion" data-transactionmasterid="<?php echo (int)$tm->transactionMasterID; ?>"><i class="icon16 i-bubble"></i> Enviar notificación</a>
            <?php if (!$hasInvoices) { ?>
            <a href="#" class="btn btn-danger" id="btnDelete"><i class="icon16 i-remove"></i> Eliminar</a>
            <?php } ?>
            <a href="#" class="btn btn-primary pv2-hide-xs" id="btnAcept"><i class="icon16 i-checkmark-4"></i> Guardar</a>
        </div>
    </div>
    <!-- /encabezado y acciones -->

    <div class="row">
        <div class="col-md-6">

            <!-- estado -->
            <?php if ($isVigente && $status == "AL_DIA") { ?>
            <div class="gym-status is-ok">
                <div class="gym-status-icon">&#10003;</div>
                <div class="gym-status-body">
                    <p class="gym-status-title">AL DÍA</p>
                    <p class="gym-status-sub">Pagado hasta <?php echo $gymH($paidUntil); ?></p>
                </div>
            </div>
            <?php } else if ($isVigente && $status == "TOCA_PAGO") { ?>
            <div class="gym-status is-due">
                <div class="gym-status-icon">!</div>
                <div class="gym-status-body">
                    <p class="gym-status-title">LE TOCA PAGO</p>
                    <p class="gym-status-amount"><?php echo $gymH($currencyName); ?> <?php echo $gymNum($tm->amount); ?></p>
                    <?php if (!empty($st["pendingInvoice"])) { ?>
                    <p class="gym-status-sub"><?php echo $gymH($payerName); ?> tiene pendiente la factura #<?php echo $gymH($st["pendingInvoice"]["transactionNumber"]); ?>. La próxima asistencia no generará otra.</p>
                    <?php } else { ?>
                    <p class="gym-status-sub">En la próxima asistencia se generará una factura de crédito a <?php echo $gymH($payerName); ?>.</p>
                    <?php } ?>
                </div>
            </div>
            <?php } else { ?>
            <div class="gym-status is-none">
                <div class="gym-status-icon">&#10005;</div>
                <div class="gym-status-body">
                    <p class="gym-status-title">NO VIGENTE</p>
                    <p class="gym-status-sub">
                        Esta membresía está <?php echo $gymH($stageName != "" ? $stageName : "sin aplicar"); ?>.
                        <?php if ($urlVigente != "") { ?><a href="<?php echo $urlVigente; ?>">Ver la membresía vigente</a><?php } ?>
                    </p>
                </div>
            </div>
            <?php } ?>

            <?php if ($overdue && !empty($overdue["hasOverdue"])) { ?>
            <div class="gym-alert is-bad">
                <strong>!</strong>
                <span>El pagador tiene <?php echo (int)$overdue["count"]; ?> factura(s) vencida(s) por <?php echo $gymNum($overdue["amount"]); ?> (máx. <?php echo (int)$overdue["maxDaysLate"]; ?> días de atraso)<?php echo !empty($st["denyEntry"]) ? ". NO SE PERMITE EL INGRESO" : ""; ?>.</span>
            </div>
            <?php } ?>

            <!-- datos -->
            <div class="pv2-card">
                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Membresía</p>
                <div class="gym-info">
                    <div class="gym-info-item"><span class="gym-info-label">Beneficiario</span><span class="gym-info-value"><?php echo $gymH($beneficiaryName); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Código beneficiario</span><span class="gym-info-value"><?php echo $gymH($beneficiaryNumber != "" ? $beneficiaryNumber : "—"); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Pagador</span><span class="gym-info-value"><?php echo $gymH($payerName); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Código pagador</span><span class="gym-info-value"><?php echo $gymH($payerNumber != "" ? $payerNumber : "—"); ?></span></div>
                    <?php if ($className != "") { ?>
                    <div class="gym-info-item"><span class="gym-info-label">Clase</span><span class="gym-info-value"><?php echo $gymH($className); ?></span></div>
                    <?php } ?>
                    <div class="gym-info-item"><span class="gym-info-label">Tipo</span><span class="gym-info-value"><?php echo $gymH($typeName); ?><?php echo $typeDays > 0 ? " (" . $typeDays . " días)" : ""; ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Monto por periodo</span><span class="gym-info-value is-num"><?php echo $gymH($currencyName); ?> <?php echo $gymNum($tm->amount); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Inicio</span><span class="gym-info-value"><?php echo $gymH($tm->transactionOn); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Pagado hasta</span><span class="gym-info-value"><?php echo $gymH($paidUntil != "" ? $paidUntil : "—"); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Última asistencia</span><span class="gym-info-value"><?php echo $gymH($lastVisit != "" ? $lastVisit : "Sin registro"); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Estado</span><span class="gym-info-value"><?php echo $gymH($stageName); ?></span></div>
                </div>
                <?php if (trim((string)$tm->note) != "") { ?>
                <p class="gym-muted"><strong>Nota:</strong> <?php echo $gymH($tm->note); ?></p>
                <?php } ?>
            </div>
        </div>

        <div class="col-md-6">

            <!-- ultima factura -->
            <div class="pv2-card">
                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Última factura</p>
                <?php if (isset($objLastInvoice) && $objLastInvoice) { ?>
                <div class="gym-info">
                    <div class="gym-info-item"><span class="gym-info-label">Factura</span><span class="gym-info-value">#<?php echo $gymH($objLastInvoice->transactionNumber); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Fecha</span><span class="gym-info-value"><?php echo $gymH(substr((string)$objLastInvoice->transactionOn, 0, 10)); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Monto</span><span class="gym-info-value is-num"><?php echo $gymNum($objLastInvoice->amount); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">A nombre de</span><span class="gym-info-value"><?php echo $gymH($payerName); ?></span></div>
                </div>
                <div class="gym-result-actions" style="justify-content:flex-start;">
                    <a href="<?php echo $urlInvoice; ?>" class="btn btn-default" target="_blank"><i class="icon16 i-file"></i> Ver factura</a>
                </div>
                <?php } else if ($hasInvoices) { ?>
                <p class="gym-muted">Factura #<?php echo $gymH($tm->reference2); ?> (no disponible).</p>
                <?php } else { ?>
                <div class="pv2-empty">Aún no se ha generado ninguna factura. Se genera al registrar una asistencia cuando le toca pago.</div>
                <?php } ?>
            </div>

            <!-- membresia anterior (cambio de plan) -->
            <?php if (isset($objPreviousMembership) && $objPreviousMembership) { ?>
            <div class="pv2-card">
                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-rotate"></i></span> Plan anterior</p>
                <div class="gym-info">
                    <div class="gym-info-item"><span class="gym-info-label">Membresía</span><span class="gym-info-value">#<?php echo $gymH($objPreviousMembership->transactionNumber); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Monto</span><span class="gym-info-value is-num"><?php echo $gymNum($objPreviousMembership->amount); ?></span></div>
                </div>
                <div class="gym-result-actions" style="justify-content:flex-start;">
                    <a href="<?php echo $urlPrevious; ?>" class="btn btn-default"><i class="icon16 i-file"></i> Ver plan anterior</a>
                </div>
            </div>
            <?php } ?>

            <!-- cambio de estado (formulario clasico save/edit) -->
            <div class="pv2-card">
                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-checkmark-4"></i></span> Fechas y estado del documento</p>
                <form id="form-new-invoice" name="form-new-invoice" role="form" method="post" autocomplete="off" action="<?php echo base_url(); ?>/app_sales_membership/save/edit">
                    <input type="hidden" name="txtTransactionID" value="<?php echo (int)$tm->transactionID; ?>">
                    <input type="hidden" name="txtTransactionMasterID" value="<?php echo (int)$tm->transactionMasterID; ?>">

                    <div class="row">
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtDate">Fecha de la membresía <span class="pv2-req">*</span></label>
                            <input type="date" name="txtDate" id="txtDate" class="form-control" autocomplete="off" value="<?php echo $gymH($tm->transactionOn); ?>">
                        </div>
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtDate2">Fecha de pago (pagado hasta)</label>
                            <input type="date" name="txtDate2" id="txtDate2" class="form-control" autocomplete="off" value="<?php echo $gymH(substr((string)$tm->transactionOn2, 0, 10)); ?>" data-original="<?php echo $gymH(substr((string)$tm->transactionOn2, 0, 10)); ?>">
                            <span class="pv2-help">La próxima factura se genera en la primera asistencia desde esta fecha.</span>
                        </div>
                    </div>

                    <input type="hidden" name="txtCustomerID" value="<?php echo (int)$tm->entityID; ?>">
                    <input type="hidden" name="txtCustomerIDSecondary" value="<?php echo (int)$tm->entityIDSecondary; ?>">
                    <input type="hidden" name="txtClassID" value="<?php echo (int)$tm->classID; ?>">
                    <input type="hidden" name="txtPeriodPay" value="<?php echo (int)$tm->periodPay; ?>">
                    <input type="hidden" name="txtAmount" value="<?php echo number_format((float)$tm->amount, 2, ".", ""); ?>">
                    <input type="hidden" name="txtCurrencyID" value="<?php echo (int)$tm->currencyID; ?>">
                    <input type="hidden" name="txtNote" value="<?php echo $gymH($tm->note); ?>">

                    <div class="form-group">
                        <label class="pv2-label" for="txtStatusID">Estado</label>
                        <select name="txtStatusID" id="txtStatusID" class="form-control">
                            <?php
                            if (isset($objListWorkflowStage) && $objListWorkflowStage)
                            foreach ($objListWorkflowStage as $ws) {
                                if (!$ws)
                                    continue;
                                $selected = ((int)$ws->workflowStageID == (int)$tm->statusID) ? " selected" : "";
                                echo "<option value='" . (int)$ws->workflowStageID . "'" . $selected . ">" . $gymH($ws->name) . "</option>";
                            }
                            ?>
                        </select>
                        <span class="pv2-help">Para dar de baja un plan cámbielo a ANULADA. Para cambiar de plan use “Cambiar plan”.</span>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- barra inferior (telefono) -->
    <div class="pv2-mbar">
        <div class="pv2-mbar-info">
            <p class="pv2-mbar-label"><?php echo $gymH($beneficiaryName); ?></p>
            <p class="pv2-mbar-total"><?php echo $isVigente ? ($status == "AL_DIA" ? "Al día" : "Toca pago") : "No vigente"; ?></p>
        </div>
        <a href="<?php echo $urlCambio; ?>" class="btn btn-default"><i class="icon16 i-credit"></i> Plan</a>
        <?php if ($isVigente) { ?>
        <a href="#" class="btn btn-success btnGenerarCobro"><i class="icon16 i-coin"></i> Cobro</a>
        <?php } ?>
        <a href="#" class="btn btn-info btnEnviarNotificacion" data-transactionmasterid="<?php echo (int)$tm->transactionMasterID; ?>"><i class="icon16 i-bubble"></i> Notificar</a>
        <a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
    </div>

<?php if ($isVigente) { ?>
<!-- ventana generar cobro anticipado (estilo en core_template/posme_v2_print_dialog, igual que ABONOS) -->
<?php echo view('core_template/posme_v2_print_dialog'); ?>
<div class="modal fade pv2pd-modal" tabindex="-1" id="modalGenerarCobro" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content pv2pd">
            <div class="pv2pd-head">
                <div class="pv2pd-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></div>
                <div class="pv2pd-head-text">
                    <p class="pv2pd-title">Generar cobro</p>
                    <p class="pv2pd-sub">Cobro anticipado de <?php echo $gymH($beneficiaryName); ?></p>
                </div>
                <button type="button" class="pv2pd-x" data-dismiss="modal" aria-label="Cerrar">&times;</button>
            </div>
            <div class="pv2pd-body">
                <form id="formGenerarCobro" autocomplete="off" onsubmit="return false;">
                    <div class="row">
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtCobroPeriodos">Periodos a cobrar <span class="pv2-req">*</span></label>
                            <input type="number" id="txtCobroPeriodos" class="form-control" min="1" max="12" step="1" value="1" inputmode="numeric" autocomplete="off">
                            <span class="pv2-help">Plan <?php echo $gymH($typeName); ?>. Máximo 12.</span>
                        </div>
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtCobroFecha">Fecha de la factura</label>
                            <input type="date" id="txtCobroFecha" class="form-control" value="<?php echo date("Y-m-d"); ?>" readonly autocomplete="off">
                        </div>
                    </div>
                </form>

                <div class="gym-info" id="divCobroResumen">
                    <div class="gym-info-item"><span class="gym-info-label">Factura a nombre de</span><span class="gym-info-value"><?php echo $gymH($payerName); ?></span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Periodo desde</span><span class="gym-info-value" id="lblCobroDesde">—</span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Periodo hasta</span><span class="gym-info-value" id="lblCobroHasta">—</span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Pagado hasta actual</span><span class="gym-info-value" id="lblCobroPagadoActual">—</span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Nuevo pagado hasta</span><span class="gym-info-value" id="lblCobroPagadoNuevo">—</span></div>
                    <div class="gym-info-item"><span class="gym-info-label">Monto total</span><span class="gym-info-value is-num" id="lblCobroMonto">—</span></div>
                </div>
                <div class="gym-alert is-bad gym-hidden" id="divCobroAviso"><strong>!</strong> <span id="lblCobroAviso"></span></div>
                <p class="gym-muted">Se genera una factura de crédito (igual que la asistencia). El pago se registra en ABONOS.</p>
            </div>
            <div class="pv2pd-foot">
                <button type="button" class="pv2pd-btn" data-dismiss="modal">Cancelar</button>
                <button type="button" class="pv2pd-btn is-primary" id="btnConfirmarCobro" disabled><i class="icon16 i-coin"></i> Generar cobro</button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<!-- Ventana Enviar notificacion (WhatsApp manual de cobro): la abren los botones .btnEnviarNotificacion. JS en edit_script.php -->
<?php if (!$isVigente) echo view('core_template/posme_v2_print_dialog'); ?>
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
</div>
