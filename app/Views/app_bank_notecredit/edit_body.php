<div class="pv2 pv2-has-mbar<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-storage-2"></i></div>
            <div>
                <p class="pv2-header-title">Nota de Credito:#<span class="invoice-num"><?php echo $objTM->transactionNumber ?></span></p>
                <p class="pv2-header-sub">Editar nota de crédito de banco</p>
            </div>
        </div>
        <div class="pv2-actions">
            <a href="<?php echo base_url(); ?>/app_bank_notecredit/add" class="btn btn-default" id="btnNuevo"><i class="icon16 i-plus"></i> Nuevo</a>
            <a href="<?php echo base_url(); ?>/app_bank_notecredit/index" id="btnBack" class="btn btn-default"><i class="icon16 i-rotate"></i> Atras</a>
            <a href="#" class="btn btn-default" id="btnClickArchivo"><i class="icon16 i-attachment"></i> Archivos</a>
            <a href="#" class="btn btn-default" id="btnPrinter"><i class="icon16 i-print"></i> Imprimir</a>
            <a href="#" class="btn btn-danger" id="btnDelete"><i class="icon16 i-remove"></i> Eliminar</a>
            <a href="#" class="btn btn-primary pv2-hide-xs" id="btnAcept"><i class="icon16 i-checkmark-4"></i> Guardar</a>
        </div>
    </div>
    <!-- /encabezado y acciones -->

    <!-- body -->
    <form id="form-new-notecredit" name="form-new-notecredit" role="form" autocomplete="off">
        <input type="hidden" name="txtTransactionID" id="txtTransactionID" value="<?= $objTM->transactionID ?>">
        <input type="hidden" name="txtTransactionMasterID" id="txtTransactionMasterID" value="<?= $objTM->transactionMasterID ?>">

        <div class="pv2-card" id="home">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Información</p>
            <div class="row">
                <div class="col-sm-6">
                    <div class="form-group">
                        <label class="pv2-label" for="txtDate">Fecha</label>
                        <div id="datepicker" class="input-group date" data-date-format="yyyy-mm-dd">
                            <input size="16" class="form-control" autocomplete="off" type="text" name="txtDate" id="txtDate" value="<?= explode(' ', $objTM->transactionOn)[0]; ?>">
                            <span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="pv2-label" for="txtStatusID">Estado</label>
                        <select name="txtStatusID" id="txtStatusID" class="form-control">
                            <option></option>
                            <?php
                            if ($objListWorkflowStage)
                                foreach ($objListWorkflowStage as $ws) {
                                    if ($ws->workflowStageID == $objTM->statusID)
                                        echo "<option value='" . $ws->workflowStageID . "' selected>" . $ws->name . "</option>";
                                    else
                                        echo "<option value='" . $ws->workflowStageID . "' >" . $ws->name . "</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="pv2-label" for="txtCurrencyID">Moneda</label>
                        <select name="txtCurrencyID" id="txtCurrencyID" class="form-control">
                            <?php
                            if ($objListCurrency)
                                foreach ($objListCurrency as $ws) {
                                    if ($ws->currencyID == $objTM->currencyID)
                                        echo "<option value='" . $ws->currencyID . "' selected>" . $ws->simb . "</option>";
                                    else
                                        echo "<option value='" . $ws->currencyID . "' >" . $ws->simb . "</option>";
                                }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="col-sm-6">
                    <div class="form-group">
                        <label class="pv2-label" for="txtAmount">Monto</label>
                        <input class="form-control pv2-num" autocomplete="off" inputmode="decimal" type="text" name="txtAmount" id="txtAmount" value="<?= number_format((float)$objTM->amount, 2) ?>">
                    </div>

                    <div class="form-group">
                        <label class="pv2-label" for="txtBankDescription">Banco</label>
                        <div class="input-group">
                            <input type="hidden" id="txtBankID" name="txtBankID" value="<?= $objTM->entityID ?>">
                            <input class="form-control" readonly autocomplete="off" id="txtBankDescription" type="text" value="<?= $objBank->name ?>">

                            <span class="input-group-btn">
                                <button class="btn btn-danger" type="button" id="btnClearBank">
                                    <i aria-hidden="true" class="i-undo-2"></i>
                                    Limpiar
                                </button>
                            </span>
                            <span class="input-group-btn">
                                <button class="btn btn-primary" type="button" id="btnSearchBank">
                                    <i aria-hidden="true" class="i-search-5"></i>
                                    Buscar
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pv2-card">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-pencil-4"></i></span> Referencias</p>
            <div class="row">
                <div class="col-sm-4">
                    <div class="form-group">
                        <label class="pv2-label" for="txtReference1">Referencia 1</label>
                        <input class="form-control" autocomplete="off" type="text" name="txtReference1" id="txtReference1" value="<?= $objTM->reference1 ?>">
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="form-group">
                        <label class="pv2-label" for="txtReference2">Referencia 2</label>
                        <input class="form-control" autocomplete="off" type="text" name="txtReference2" id="txtReference2" value="<?= $objTM->reference2 ?>">
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="form-group">
                        <label class="pv2-label" for="txtReference3">Referencia 3</label>
                        <input class="form-control" autocomplete="off" type="text" name="txtReference3" id="txtReference3" value="<?= $objTM->reference3 ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="pv2-card">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-bubble"></i></span> Comentario</p>
            <div class="form-group">
                <label class="pv2-label" for="txtComment">Comentario</label>
                <textarea class="form-control" id="txtComment" name="txtComment" rows="6"><?= $objTM->note; ?></textarea>
            </div>
        </div>

    </form>
    <!-- /body -->

    <!-- barra inferior (telefono) -->
    <div class="pv2-mbar">
        <div class="pv2-mbar-info">
            <p class="pv2-mbar-label">Nota de crédito</p>
            <p class="pv2-mbar-total"><?php echo $objTM->transactionNumber ?></p>
        </div>
        <a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
    </div>
</div>