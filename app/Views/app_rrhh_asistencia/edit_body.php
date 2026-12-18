<?php
    //Nombre del estado actual (chip del encabezado)
    $praEstadoActual = "";
    if($objListWorkflowStage)
    foreach($objListWorkflowStage as $ws){
        if($ws->workflowStageID == $objTransactionMaster->statusID)
            $praEstadoActual = $ws->name;
    }

    //Asistencia registrada por reloj biometrico: reference1 = IACLOCK, reference2 = tipo de marca, reference3 = serie
    $praEsReloj     = isset($objTransactionMaster->reference1) && strtoupper(trim((string)$objTransactionMaster->reference1)) == "IACLOCK";
    $praTiposMarca  = array(
        "ENTRADA"       => "Entrada",
        "SALIDA"        => "Salida",
        "SALIDA_BREAK"  => "Salida a descanso",
        "ENTRADA_BREAK" => "Regreso de descanso",
        "ENTRADA_EXTRA" => "Entrada horas extra",
        "SALIDA_EXTRA"  => "Salida horas extra"
    );
    //Los textos del catalogo de tipos tienen prioridad sobre los nombres base
    $praListaTipo   = (isset($objListTipoMarca) && $objListTipoMarca) ? $objListTipoMarca : array();
    $praTiposMarca  = array_merge($praTiposMarca, $praListaTipo);
    $praTipoCodigo  = strtoupper(trim((string)$objTransactionMaster->reference2));
    $praTipoMarca   = isset($praTiposMarca[$praTipoCodigo]) ? $praTiposMarca[$praTipoCodigo] : ($praTipoCodigo == "" ? "Sin tipo" : $praTipoCodigo);
    $praSerieReloj  = trim((string)$objTransactionMaster->reference3);
    $praFechaMarca  = "";
    $praHoraMarca   = "";
    if(isset($transactionOnFull) && $transactionOnFull != ""){
        $praFechaObj = date_create($transactionOnFull);
        if($praFechaObj){
            $praFechaMarca = date_format($praFechaObj, "Y-m-d");
            $praHoraMarca  = date_format($praFechaObj, "h:i:s A");
        }
    }

    //Hora editable (H:i:s) y tipo de marca actual para el combo
    $praHoraEdit    = "";
    if(isset($transactionTime) && $transactionTime != "")
        $praHoraEdit = htmlspecialchars((string)$transactionTime, ENT_QUOTES, 'UTF-8');
    else if(isset($praFechaObj) && $praFechaObj)
        $praHoraEdit = date_format($praFechaObj, "H:i:s");
    $praTipoBase    = isset($punchType) ? strtoupper(trim((string)$punchType)) : $praTipoCodigo;
    $praTipoEdit    = $praTipoBase != "" ? $praTipoBase : "ENTRADA";
?>
<div class="pv2 pra pv2-has-mbar<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header pra-hero">
        <div class="pv2-header-info pra-hero-info">
            <div class="pv2-header-icon pra-hero-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
            <div class="pra-hero-text">
                <p class="pra-eyebrow">Recursos humanos</p>
                <h2 class="pv2-header-title pra-hero-title">Asistencia de colaboradores</h2>
                <p class="pv2-header-sub pra-hero-sub">Revisa o corrige la asistencia del colaborador</p>
                <div class="pra-hero-meta">
                    <span class="pra-docnum">Documento #<span class="invoice-num"><?php echo htmlspecialchars((string)$objTransactionMaster->transactionNumber, ENT_QUOTES, 'UTF-8'); ?></span></span>
                    <?php if($praEstadoActual != ""){ ?>
                    <span class="pv2-chip pra-chip" title="Estado guardado"><?php echo htmlspecialchars($praEstadoActual, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                </div>
            </div>
        </div>
        <div class="pv2-actions pra-actions">
            <a href="<?php echo base_url(); ?>/app_rrhh_asistencia/add" class="btn btn-default" id="btnNuevo"><i class="icon16 i-plus"></i> Nuevo</a>
            <a href="<?php echo base_url(); ?>/app_rrhh_asistencia/index" id="btnBack" class="btn btn-default"><i class="icon16 i-rotate"></i> Atrás</a>
            <a href="#" class="btn btn-danger" id="btnDelete"><i class="icon16 i-remove"></i> Eliminar</a>
            <a href="#" class="btn btn-primary pv2-hide-xs" id="btnAcept"><i class="icon16 i-checkmark-4"></i> Guardar</a>
        </div>
    </div>
    <!-- /encabezado y acciones -->

    <?php if($praEsReloj){ ?>
    <!-- origen: reloj biometrico (solo lectura) -->
    <div class="pv2-card pra-bio" role="region" aria-label="Registrada por reloj biométrico">
        <span class="pra-bio-badge">
            <span class="pra-bio-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/><path d="M14 13.12c0 2.38 0 6.38-1 8.88"/><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/><path d="M2 12a10 10 0 0 1 18-6"/><path d="M2 16h.01"/><path d="M21.8 16c.2-2 .131-5.354 0-6"/><path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"/><path d="M8.65 22c.21-.66.45-1.32.57-2"/><path d="M9 6.8a6 6 0 0 1 9 5.2v2"/></svg>
            </span>
            Registrada por reloj biométrico
        </span>
        <ul class="pra-bio-items">
            <li>
                <span class="pra-bio-k">Tipo de marca</span>
                <span class="pra-bio-v is-tipo"><?php echo htmlspecialchars($praTipoMarca, ENT_QUOTES, 'UTF-8'); ?></span>
            </li>
            <li>
                <span class="pra-bio-k">Hora de la marca</span>
                <span class="pra-bio-v"><?php echo $praHoraMarca != "" ? htmlspecialchars($praHoraMarca, ENT_QUOTES, 'UTF-8') : "No disponible"; ?></span>
            </li>
            <li>
                <span class="pra-bio-k">Fecha</span>
                <span class="pra-bio-v"><?php echo $praFechaMarca != "" ? htmlspecialchars($praFechaMarca, ENT_QUOTES, 'UTF-8') : "No disponible"; ?></span>
            </li>
            <li>
                <span class="pra-bio-k">Serie del reloj</span>
                <span class="pra-bio-v"><?php echo $praSerieReloj != "" ? htmlspecialchars($praSerieReloj, ENT_QUOTES, 'UTF-8') : "No disponible"; ?></span>
            </li>
        </ul>
        <p class="pra-bio-help">La hora mostrada es la de la marca original; si la modifica, se guardará la nueva.</p>
    </div>
    <?php } ?>

    <!-- formulario -->
    <form id="form-new-invoice" name="form-new-invoice" role="form" autocomplete="off">
        <div class="printArea">
            <input type="hidden" name="txtCompanyID" value="<?php echo $objTransactionMaster->companyID; ?>">
            <input type="hidden" name="txtTransactionID" value="<?php echo $objTransactionMaster->transactionID; ?>">
            <input type="hidden" name="txtTransactionMasterID" value="<?php echo $objTransactionMaster->transactionMasterID; ?>">

            <div class="row">
                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card" id="home">
                        <p class="pv2-card-title">
                            <span class="pv2-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg></span>
                            ¿Quién?
                        </p>

                        <!-- Colaborador destacado: el avatar y el nombre se arman en JS desde txtCustomerDescription -->
                        <div class="pra-person" id="praPerson">
                            <div class="pra-avatar" id="praAvatar" aria-hidden="true">?</div>
                            <div class="pra-person-info">
                                <span class="pra-person-label">Colaborador <span class="pv2-req">*</span></span>
                                <span class="pra-person-name" id="praPersonName" aria-live="polite"><?php echo htmlspecialchars($customerDescription, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="pra-person-code" id="praPersonCode"></span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="pra-sr-only" for="txtCustomerDescription">Colaborador</label>
                            <input type="hidden" id="txtCustomerID" name="txtCustomerID" value="<?php echo $objTransactionMaster->entityID;  ?>">
                            <input class="form-control pra-sr-only" readonly id="txtCustomerDescription" type="text" autocomplete="off" tabindex="-1" value="<?php echo htmlspecialchars($customerDescription, ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="pra-person-actions">
                                <button class="btn btn-primary pra-btn" type="button" id="btnSearchCustomer">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                                    Buscar colaborador
                                </button>
                                <button class="btn btn-default pra-btn" type="button" id="btnClearCustomer">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                    Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card">
                        <p class="pv2-card-title">
                            <span class="pv2-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
                            Registro
                        </p>

                        <div class="pra-grid">
                            <div class="form-group pra-span-2">
                                <label class="pv2-label" for="txtDateOnly">Fecha y hora <span class="pv2-req">*</span></label>
                                <!-- Fecha y hora por separado; el campo oculto txtDate lleva 'Y-m-d H:i:s' al controlador -->
                                <div class="pra-datetime">
                                    <div class="input-group date pra-datetime-date" data-date-format="yyyy-mm-dd">
                                        <input size="16" class="form-control" type="text" autocomplete="off" id="txtDateOnly" aria-label="Fecha" value="<?php echo htmlspecialchars(substr((string)$objTransactionMaster->transactionOn, 0, 10), ENT_QUOTES, 'UTF-8'); ?>">
                                        <span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
                                    </div>
                                    <input class="form-control pra-datetime-time" type="time" step="1" autocomplete="off" id="txtTime" aria-label="Hora" value="<?php echo $praHoraEdit; ?>">
                                </div>
                                <input type="hidden" name="txtDate" id="txtDate" value="">
                            </div>

                            <div class="form-group pra-span-2">
                                <label class="pv2-label" for="txtPunchType">Tipo <span class="pv2-req">*</span></label>
                                <select name="txtPunchType" id="txtPunchType" class="form-control">
                                    <?php
                                    //Tipos del catalogo; si la marca trae un tipo fuera del catalogo (reloj) se muestra y se conserva
                                    if(!isset($praListaTipo[$praTipoEdit]) && $praTipoEdit != "")
                                        echo "<option value='".htmlspecialchars($praTipoEdit, ENT_QUOTES, 'UTF-8')."' selected>".htmlspecialchars($praTipoMarca, ENT_QUOTES, 'UTF-8')."</option>";
                                    foreach($praListaTipo as $praCodigo => $praTexto){
                                        echo "<option value='".htmlspecialchars($praCodigo, ENT_QUOTES, 'UTF-8')."'".($praCodigo == $praTipoEdit ? " selected" : "").">".htmlspecialchars($praTexto, ENT_QUOTES, 'UTF-8')."</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="pv2-label" for="txtStatusID">Estado</label>
                                <select name="txtStatusID" id="txtStatusID" class="form-control">
                                    <option></option>
                                    <?php
                                    if($objListWorkflowStage)
                                    foreach($objListWorkflowStage as $ws){

                                        if($ws->workflowStageID == $objTransactionMaster->statusID)
                                            echo "<option value='".$ws->workflowStageID."' selected>".$ws->name."</option>";
                                        else
                                            echo "<option value='".$ws->workflowStageID."' >".$ws->name."</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="pv2-label" for="txtPriorityID">Prioridad</label>
                                <select name="txtPriorityID" id="txtPriorityID" class="form-control">
                                    <option></option>
                                    <?php
                                    $count = 0;
                                    if($objListPrioridad)
                                    foreach($objListPrioridad as $price){
                                        if( $price->catalogItemID == $objTransactionMaster->priorityID )
                                            echo "<option value='".$price->catalogItemID."' selected >".$price->display."</option>";
                                        else
                                            echo "<option value='".$price->catalogItemID."'  >".$price->display."</option>";

                                        $count++;
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- /formulario -->

    <!-- barra inferior (telefono) -->
    <div class="pv2-mbar">
        <div class="pv2-mbar-info">
            <p class="pv2-mbar-label">Asistencia #<?php echo htmlspecialchars((string)$objTransactionMaster->transactionNumber, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
    </div>
</div>
