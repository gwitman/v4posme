<?php
	//Modo MEMBERSHIP: la asistencia se calculo desde la membresia y pudo generar una factura de credito al pagador
	$isMembershipSource		= (isset($objParameterAttendanceSource) && $objParameterAttendanceSource == "MEMBERSHIP");
	$objMembershipView		= isset($objMembership) ? $objMembership : null;
	$objInvoiceView			= isset($objInvoiceGenerated) ? $objInvoiceGenerated : null;
	$objReferencesView		= isset($objAttendanceReferences) ? $objAttendanceReferences : null;
	$showMembershipCards	= $isMembershipSource && ($objMembershipView != null || $objInvoiceView != null);
?>
<div class="pv2 pv2-has-mbar<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

	<!-- encabezado y acciones -->
	<div class="pv2-card pv2-header">
		<div class="pv2-header-info">
			<div class="pv2-header-icon"><i class="icon20 i-storage-2"></i></div>
			<div>
				<p class="pv2-header-title">ASISTENCIA:#<span class="invoice-num"><?php echo $objTransactionMaster->transactionNumber; ?></span>
					<?php if($objTransactionMaster->isApplied){ ?><span class="pv2-chip is-applied">Aplicado</span><?php } else { ?><span class="pv2-chip">Pendiente</span><?php } ?>
				</p>
				<p class="pv2-header-sub">Editar asistencia</p>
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

					<div class="pv2-card" id="home">
						<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Información</p>	
						<div class="row">										
							<div class="col-lg-12">
								
									<input type="hidden" name="txtCompanyID" value="<?php echo $objTransactionMaster->companyID; ?>">
									<input type="hidden" name="txtTransactionID" value="<?php echo $objTransactionMaster->transactionID; ?>">
									<input type="hidden" name="txtTransactionMasterID" value="<?php echo $objTransactionMaster->transactionMasterID; ?>">									
									
									<div class="form-group">
										<label class="pv2-label" for="txtDate">Fecha</label>
										<div>
											<div id="datepicker" class="input-group date" data-date-format="yyyy-mm-dd">
												<input size="16"  class="form-control" autocomplete="off" type="text" name="txtDate" id="txtDate" value="<?php echo $objTransactionMaster->transactionOn; ?>" >
												<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
											</div>
										</div>
									</div>
									
									
									<div class="form-group">
										<label class="pv2-label" for="txtPriorityID">Prioridad</label>
										<div>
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
									
									
								
								
									<div class="form-group">
										<label class="pv2-label" for="txtStatusID">Estado</label>
										<div>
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
									
									
									
									<div class="form-group">
										<label class="pv2-label" for="txtCustomerDescription"><?php echo $isMembershipSource ? "Beneficiario" : "Cliente"; ?></label>
										<div>
											<div class="input-group">
												<input type="hidden" id="txtCustomerID" name="txtCustomerID" value="<?php echo $objTransactionMaster->entityID;  ?>">
												<input class="form-control" readonly id="txtCustomerDescription" type="text" value="<?php echo $objNaturalDefault != null ? strtoupper($objCustomerDefault->customerNumber . " ". $objNaturalDefault->firstName . " ". $objNaturalDefault->lastName ) : strtoupper($objCustomerDefault->customerNumber." ".$objLegalDefault->comercialName); ?>">
												
												<span class="input-group-btn">
													<button class="btn btn-danger<?php echo $isMembershipSource ? " hidden" : ""; ?>" type="button" id="btnClearCustomer">
														<i aria-hidden="true" class="i-undo-2"></i>
														Limpiar
													</button>
												</span>
												<span class="input-group-btn">
													<button class="btn btn-primary<?php echo $isMembershipSource ? " hidden" : ""; ?>" type="button" id="btnSearchCustomer">
														<i aria-hidden="true" class="i-search-5"></i>
														Buscar
													</button>
												</span>										
											</div>
										</div>
									</div>
								
								
									<div class="form-group">
											<label class="pv2-label" for="txtDetailReference1">Solvencia</label>
											<div>																	
												<input class="form-control" autocomplete="off" type="text"  name="txtDetailReference1" id="txtDetailReference1" value="<?php echo $objTransactionMaster->reference1; ?>" readonly="true" >												
											</div>
									</div>
									
								
									
									<div class="form-group">
										<label class="pv2-label" for="txtDetailReference2">Próximo Pago</label>
										<div>
											<div class="input-group">
												<input size="16"  class="form-control" autocomplete="off" type="text" name="txtDetailReference2" id="txtDetailReference2" value="<?php echo $objTransactionMaster->reference2; ?>" readonly="true" >
												<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
											</div>
										</div>
									</div>		
									
									<div class="form-group">
											<label class="pv2-label" for="txtDetailReference4">Días Próx. Pago</label>
											<div>																	
												<input class="form-control" autocomplete="off" type="text"  name="txtDetailReference4" id="txtDetailReference4" value="<?php echo $objTransactionMaster->reference4; ?>" readonly="true">												
											</div>
									</div>
									
									<div class="form-group">
										<label class="pv2-label" for="txtDetailReference3">Vencimiento</label>
										<div>
											<div class="input-group">
												<input size="16"  class="form-control" autocomplete="off" type="text" name="txtDetailReference3" id="txtDetailReference3" value="<?php echo $objTransactionMaster->reference3; ?>" readonly="true" >
												<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
											</div>
										</div>
									</div>		
								
								
								
								
							</div>							
						</div>
					</div>

			</form>
			<!-- /body -->

			<?php if($showMembershipCards){ ?>
			<!-- Modo MEMBERSHIP: resultado de esta asistencia (solo lectura) -->
			<?php if($objInvoiceView){ ?>
			<div class="gym-result-card is-invoice">
				<div class="gym-result-icon">$</div>
				<h3>Factura de crédito #<?php echo htmlspecialchars((string)$objInvoiceView->transactionNumber, ENT_QUOTES, 'UTF-8'); ?> generada</h3>
				<p>Esta asistencia generó la factura al pagador<?php echo (isset($objPayer) && $objPayer) ? " ".htmlspecialchars(trim($objPayer->firstName." ".$objPayer->lastName), ENT_QUOTES, 'UTF-8') : ""; ?>.</p>
				<p class="gym-result-amount"><?php echo number_format((float)$objInvoiceView->amount, 2, ".", ","); ?></p>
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

	<!-- barra inferior (telefono) -->
	<div class="pv2-mbar">
		<div class="pv2-mbar-info">
			<p class="pv2-mbar-label">Asistencia</p>
			<p class="pv2-mbar-total"><?php echo $objTransactionMaster->transactionNumber; ?></p>
		</div>
		<a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
	</div>
</div>
