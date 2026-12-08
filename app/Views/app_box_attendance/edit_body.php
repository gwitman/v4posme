<?php
	//Modo MEMBERSHIP: la asistencia se calculo desde la membresia y pudo generar una factura de credito al pagador
	$isMembershipSource		= (isset($objParameterAttendanceSource) && $objParameterAttendanceSource == "MEMBERSHIP");
	$objMembershipView		= isset($objMembership) ? $objMembership : null;
	$objInvoiceView			= isset($objInvoiceGenerated) ? $objInvoiceGenerated : null;
	$objReferencesView		= isset($objAttendanceReferences) ? $objAttendanceReferences : null;
	$showMembershipCards	= $isMembershipSource && ($objMembershipView != null || $objInvoiceView != null);

	//Color del panel del cliente segun la solvencia guardada (mismo criterio visual que la pantalla de agregar)
	$heroState				= "is-empty";
	$heroHint				= "Sin cliente asignado";
	if(!empty($objTransactionMaster->entityID))
	{
		if($isMembershipSource && $objInvoiceView)			{ $heroState = "is-due";	$heroHint = "Esta asistencia generó factura de crédito · ".($objTransactionMaster->reference1 == "SI" ? "Cliente solvente" : "Cliente no solvente"); }
		else if($objTransactionMaster->reference1 == "SI")	{ $heroState = "is-ok";		$heroHint = "Cliente solvente"; }
		else if($objTransactionMaster->reference1 == "NO")	{ $heroState = "is-bad";	$heroHint = "Cliente no solvente"; }
		else												{ $heroState = "";			$heroHint = "Cliente registrado en la asistencia"; }
	}
?>
<div class="pv2 pv2-has-mbar atv2<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

	<!-- encabezado y acciones -->
	<div class="pv2-card pv2-header">
		<div class="pv2-header-info">
			<div class="pv2-header-icon"><i class="icon20 i-storage-2"></i></div>
			<div>
				<p class="pv2-header-title">ASISTENCIA:#<span class="invoice-num"><?php echo $objTransactionMaster->transactionNumber; ?></span>
					<?php if($objTransactionMaster->isApplied){ ?><span class="pv2-chip is-applied">Aplicado</span><?php } else { ?><span class="pv2-chip">Pendiente</span><?php } ?>
				</p>
				<p class="pv2-header-sub">Editar asistencia de <?php echo $isMembershipSource ? "beneficiarios" : "clientes"; ?></p>
			</div>
		</div>
		<div class="pv2-actions">
			<a href="<?php echo base_url(); ?>/app_box_attendance/add" class="btn btn-default" id="btnNuevo"><i class="icon16 i-plus"></i> Nuevo</a>
			<a href="#" class="btn btn-default" id="btnNuevoAndPrinterDirect"><i class="icon16 i-print"></i> Nuevo e Imprimir</a>
			<a href="<?php echo base_url(); ?>/app_box_attendance/index" id="btnBack" class="btn btn-default" ><i class="icon16 i-rotate"></i> Atras</a>
			<!-- El menu necesita su propia envoltura btn-group para abrir junto al boton -->
			<div class="btn-group">
				<button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"><i class="icon16 i-print"></i> Imprimir <span class="caret"></span></button>
				<ul class="dropdown-menu">
					<li><a href="#" id="btnPrinter"   ><i class="icon16 i-print"></i> Imprimir preview</a></li>
					<li><a href="#" id="btnPrinterdDirect"   ><i class="icon16 i-print"></i> Imprimir direct</a></li>
				</ul>
			</div>
			<a href="#" class="btn btn-danger" id="btnDelete"><i class="icon16 i-remove"></i> Eliminar</a>
			<a href="#" class="btn btn-primary pv2-hide-xs" id="btnAcept"><i class="icon16 i-checkmark-4"></i> Guardar</a>
		</div>
	</div>
	<!-- /encabezado y acciones -->

	<!-- body -->
	<form id="form-new-invoice" name="form-new-invoice" role="form" autocomplete="off">
		<input type="hidden" name="txtCompanyID" value="<?php echo $objTransactionMaster->companyID; ?>">
		<input type="hidden" name="txtTransactionID" value="<?php echo $objTransactionMaster->transactionID; ?>">
		<input type="hidden" name="txtTransactionMasterID" value="<?php echo $objTransactionMaster->transactionMasterID; ?>">

		<div class="row">

			<!-- columna principal: cliente y su estado -->
			<div class="col-md-7 col-lg-8">

				<!-- cliente -->
				<div class="pv2-card atv2-hero <?php echo $heroState; ?>" id="cardAtvCustomer">
					<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-user"></i></span> <?php echo $isMembershipSource ? "Beneficiario" : "Cliente"; ?></p>

					<div class="atv2-person">
						<div class="atv2-avatar" id="lblAtvAvatar"><i class="icon20 i-user"></i></div>
						<div class="atv2-person-body">
							<label class="pv2-label" for="txtCustomerDescription"><?php echo $isMembershipSource ? "Beneficiario" : "Cliente"; ?> registrado</label>
							<input type="hidden" id="txtCustomerID" name="txtCustomerID" value="<?php echo $objTransactionMaster->entityID;  ?>">
							<input class="form-control atv2-person-name" readonly id="txtCustomerDescription" type="text" autocomplete="off" placeholder="Ningún cliente seleccionado" value="<?php echo $objNaturalDefault != null ? strtoupper($objCustomerDefault->customerNumber . " ". $objNaturalDefault->firstName . " ". $objNaturalDefault->lastName ) : strtoupper($objCustomerDefault->customerNumber." ".$objLegalDefault->comercialName); ?>">
							<p class="atv2-person-hint" id="lblAtvHint"><?php echo $heroHint; ?></p>
						</div>
					</div>

					<!-- Modo MEMBERSHIP: el beneficiario no se cambia desde la edicion -->
					<div class="atv2-person-actions<?php echo $isMembershipSource ? " hidden" : ""; ?>">
						<button class="btn btn-primary atv2-btn-main" type="button" id="btnSearchCustomer">
							<i aria-hidden="true" class="i-search-5"></i> Buscar <?php echo $isMembershipSource ? "beneficiario" : "cliente"; ?>
						</button>
						<button class="btn btn-default" type="button" id="btnClearCustomer">
							<i aria-hidden="true" class="i-undo-2"></i> Limpiar
						</button>
					</div>
				</div>
				<!-- /cliente -->

				<!-- solvencia (modo AMORTIZATION). Modo MEMBERSHIP: se muestran las tarjetas de membresia, los campos se conservan ocultos -->
				<div id="divAttendanceReferences" class="pv2-kpis atv2-kpis">
					<div class="pv2-kpi<?php echo $objTransactionMaster->reference1 == "NO" ? " is-negative" : ($objTransactionMaster->reference1 == "SI" ? " k-ok" : ""); ?>" id="kpiAtvSolvencia">
						<div class="pv2-kpi-icon"><i class="icon16 i-thumbs-up"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference1">Solvencia</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference1" id="txtDetailReference1" value="<?php echo $objTransactionMaster->reference1; ?>" placeholder="—" readonly="true">
						</div>
					</div>
					<div class="pv2-kpi k-info">
						<div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference2">Próximo pago</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference2" id="txtDetailReference2" value="<?php echo $objTransactionMaster->reference2; ?>" placeholder="—" readonly="true">
						</div>
					</div>
					<div class="pv2-kpi k-purple">
						<div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference4">Días próx. pago</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference4" id="txtDetailReference4" value="<?php echo $objTransactionMaster->reference4; ?>" placeholder="—" readonly="true">
						</div>
					</div>
					<div class="pv2-kpi k-warn">
						<div class="pv2-kpi-icon"><i class="icon16 i-alarm"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference3">Vencimiento</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference3" id="txtDetailReference3" value="<?php echo $objTransactionMaster->reference3; ?>" placeholder="—" readonly="true">
						</div>
					</div>
				</div>
				<!-- /divAttendanceReferences -->

				<?php if($showMembershipCards){ ?>
				<!-- Modo MEMBERSHIP: resultado de esta asistencia (solo lectura) -->
				<?php if($objInvoiceView){ ?>
				<div class="gym-result-card is-invoice">
					<div class="gym-result-icon">$</div>
					<h3>Factura de crédito #<?php echo htmlspecialchars((string)$objInvoiceView->transactionNumber, ENT_QUOTES, 'UTF-8'); ?> generada</h3>
					<p>Esta asistencia generó la factura al pagador<?php echo (isset($objPayer) && $objPayer) ? " ".htmlspecialchars(trim($objPayer->firstName." ".$objPayer->lastName), ENT_QUOTES, 'UTF-8') : ""; ?>.</p>
					<p class="gym-result-amount"><?php echo number_format((float)$objInvoiceView->amount, 2, ".", ","); ?></p>
					<p class="atv2-solvency <?php echo $objTransactionMaster->reference1 == "SI" ? "is-ok" : "is-bad"; ?>">Solvente: <?php echo $objTransactionMaster->reference1 == "SI" ? "SI (sin deuda pendiente)" : "NO (con deuda pendiente)"; ?></p>
					<?php if($objReferencesView){ ?>
					<p class="gym-muted">Pagado hasta: <?php echo htmlspecialchars((string)$objReferencesView->reference7, ENT_QUOTES, 'UTF-8'); ?> &rarr; <?php echo htmlspecialchars((string)$objReferencesView->reference8, ENT_QUOTES, 'UTF-8'); ?></p>
					<?php } ?>
					<div class="gym-result-actions">
						<a href="<?php echo base_url(); ?>/app_invoice_billing/edit/companyID/<?php echo (int)$objInvoiceView->companyID; ?>/transactionID/<?php echo (int)$objInvoiceView->transactionID; ?>/transactionMasterID/<?php echo (int)$objInvoiceView->transactionMasterID; ?>" class="btn btn-default" target="_blank"><i class="icon16 i-file"></i> Ver factura</a>
					</div>
				</div>
				<?php } else { ?>
				<div class="gym-status <?php echo $objTransactionMaster->reference1 == "SI" ? "is-ok" : "is-due"; ?>">
					<div class="gym-status-icon"><?php echo $objTransactionMaster->reference1 == "SI" ? "&#10003;" : "!"; ?></div>
					<div class="gym-status-body">
						<p class="gym-status-title"><?php echo $objTransactionMaster->reference1 == "SI" ? "AL DÍA" : "NO SOLVENTE"; ?></p>
						<p class="gym-status-sub">Esta asistencia no generó factura.</p>
					</div>
				</div>
				<?php } ?>

				<?php if($objMembershipView){ ?>
				<div class="pv2-card">
					<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-credit"></i></span> Membresía</p>
					<div class="gym-info">
						<div class="gym-info-item"><span class="gym-info-label">Membresía</span><span class="gym-info-value">#<?php echo htmlspecialchars((string)$objMembershipView->transactionNumber, ENT_QUOTES, 'UTF-8'); ?></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Monto</span><span class="gym-info-value is-num"><?php echo number_format((float)$objMembershipView->amount, 2, ".", ","); ?></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Inicio</span><span class="gym-info-value"><?php echo htmlspecialchars(substr((string)$objMembershipView->transactionOn, 0, 10), ENT_QUOTES, 'UTF-8'); ?></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Pagado hasta (hoy)</span><span class="gym-info-value"><?php echo htmlspecialchars(substr((string)$objMembershipView->transactionOn2, 0, 10), ENT_QUOTES, 'UTF-8'); ?></span></div>
					</div>
					<div class="gym-result-actions" style="justify-content:flex-start;">
						<a href="<?php echo base_url(); ?>/app_sales_membership/edit/companyID/<?php echo (int)$objMembershipView->companyID; ?>/transactionID/<?php echo (int)$objMembershipView->transactionID; ?>/transactionMasterID/<?php echo (int)$objMembershipView->transactionMasterID; ?>" class="btn btn-default"><i class="icon16 i-file"></i> Ver membresía</a>
					</div>
				</div>
				<?php } ?>
				<?php } ?>

			</div>
			<!-- /columna principal -->

			<!-- columna lateral: datos del registro -->
			<div class="col-md-5 col-lg-4">
				<div class="pv2-sticky">

					<div class="pv2-card" id="home">
						<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Datos del registro</p>
						<div class="row">
							<div class="col-xs-12 form-group">
								<label class="pv2-label" for="txtDate">Fecha</label>
								<div id="datepicker" class="input-group date" data-date-format="yyyy-mm-dd">
									<input size="16"  class="form-control" autocomplete="off" type="text" name="txtDate" id="txtDate" value="<?php echo $objTransactionMaster->transactionOn; ?>" >
									<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
								</div>
							</div>

							<div class="col-xs-12 col-sm-6 col-md-12 form-group">
								<label class="pv2-label" for="txtPriorityID">Prioridad</label>
								<select name="txtPriorityID" id="txtPriorityID" class="form-control">
										<option></option>
										<?php
										if($objListPrioridad)
										foreach($objListPrioridad as $price){
											if( $price->catalogItemID == $objTransactionMaster->priorityID )
												echo "<option value='".$price->catalogItemID."' selected >".$price->display."</option>";
											else
												echo "<option value='".$price->catalogItemID."'  >".$price->display."</option>";
										}
										?>
								</select>
							</div>

							<div class="col-xs-12 col-sm-6 col-md-12 form-group">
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
						</div>
					</div>

				</div>
			</div>
			<!-- /columna lateral -->

		</div>
	</form>
	<!-- /body -->

	<!-- barra inferior (telefono) -->
	<div class="pv2-mbar">
		<div class="pv2-mbar-info">
			<p class="pv2-mbar-label">Asistencia</p>
			<p class="pv2-mbar-total"><?php echo $objTransactionMaster->transactionNumber; ?></p>
		</div>
		<a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
	</div>
</div>
