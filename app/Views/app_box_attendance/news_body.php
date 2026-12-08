<?php $isMembershipSource = (isset($objParameterAttendanceSource) && $objParameterAttendanceSource == "MEMBERSHIP"); ?>
<div class="pv2 pv2-has-mbar atv2<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

	<!-- encabezado y acciones -->
	<div class="pv2-card pv2-header">
		<div class="pv2-header-info">
			<div class="pv2-header-icon"><i class="icon20 i-storage-2"></i></div>
			<div>
				<p class="pv2-header-title">ASISTENCIA:#<span class="invoice-num">00000000</span> <span class="pv2-chip">Nuevo</span></p>
				<p class="pv2-header-sub">Control de ingreso de <?php echo $isMembershipSource ? "beneficiarios" : "clientes"; ?></p>
			</div>
		</div>
		<div class="atv2-header-right">
			<!-- reloj en vivo (lo actualiza news_script) -->
			<div class="atv2-clock" aria-live="off">
				<span class="atv2-clock-time" id="lblAtvClockTime">--:--</span>
				<span class="atv2-clock-date" id="lblAtvClockDate"></span>
			</div>
			<div class="pv2-actions">
				<a href="<?php echo base_url(); ?>/app_box_attendance/index" id="btnBack" class="btn btn-default" ><i class="icon16 i-rotate"></i> Atras</a>
				<a href="#" class="btn btn-primary pv2-hide-xs" id="btnAcept"><i class="icon16 i-checkmark-4"></i> Guardar</a>
			</div>
		</div>
	</div>
	<!-- /encabezado y acciones -->

	<!-- body -->
	<form id="form-new-invoice" name="form-new-invoice" role="form" autocomplete="off">
		<div class="row">

			<!-- columna principal: cliente y su estado -->
			<div class="col-md-7 col-lg-8">

				<!-- cliente -->
				<div class="pv2-card atv2-hero is-empty" id="cardAtvCustomer">
					<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-user"></i></span> <?php echo $isMembershipSource ? "Beneficiario" : "Cliente"; ?></p>

					<div class="atv2-person">
						<div class="atv2-avatar" id="lblAtvAvatar"><i class="icon20 i-user"></i></div>
						<div class="atv2-person-body">
							<label class="pv2-label" for="txtCustomerDescription"><?php echo $isMembershipSource ? "Beneficiario" : "Cliente"; ?> seleccionado</label>
							<input type="hidden" id="txtCustomerID" name="txtCustomerID" value="<?php echo $objCustomerDefault->entityID;  ?>">
							<input class="form-control atv2-person-name" readonly id="txtCustomerDescription" type="text" autocomplete="off" placeholder="Ningún cliente seleccionado" value="<?php echo $objNaturalDefault != null ? strtoupper($objCustomerDefault->customerNumber . " ". $objNaturalDefault->firstName . " ". $objNaturalDefault->lastName ) : strtoupper($objCustomerDefault->customerNumber." ".$objLegalDefault->comercialName); ?>">
							<p class="atv2-person-hint" id="lblAtvHint">Busque el cliente o pida que coloque su huella en el lector</p>
						</div>
					</div>

					<div class="atv2-person-actions">
						<button class="btn btn-primary atv2-btn-main" type="button" id="btnSearchCustomer">
							<i aria-hidden="true" class="i-search-5"></i> Buscar <?php echo $isMembershipSource ? "beneficiario" : "cliente"; ?>
						</button>
						<button class="btn btn-warning" type="button" id="btnScanerHuella">
							<i aria-hidden="true" class="i-hand"></i> Leer huella
						</button>
						<button class="btn btn-default" type="button" id="btnClearCustomer">
							<i aria-hidden="true" class="i-undo-2"></i> Limpiar
						</button>
					</div>

					<p class="atv2-sensor" id="lblAtvSensor"><span class="atv2-sensor-dot"></span> <span id="lblAtvSensorText">Registro manual</span></p>
				</div>
				<!-- /cliente -->

				<!-- solvencia (modo AMORTIZATION). Modo MEMBERSHIP: estos campos los calcula el servidor y se muestran en las tarjetas -->
				<div id="divAttendanceReferences" class="pv2-kpis atv2-kpis">
					<div class="pv2-kpi" id="kpiAtvSolvencia">
						<div class="pv2-kpi-icon"><i class="icon16 i-thumbs-up"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference1">Solvencia</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference1" id="txtDetailReference1" value="" placeholder="—" readonly="true">
						</div>
					</div>
					<div class="pv2-kpi k-info">
						<div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference2">Próximo pago</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference2" id="txtDetailReference2" placeholder="—" readonly="true">
						</div>
					</div>
					<div class="pv2-kpi k-purple">
						<div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference4">Días próx. pago</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference4" id="txtDetailReference4" value="" placeholder="—" readonly="true">
						</div>
					</div>
					<div class="pv2-kpi k-warn">
						<div class="pv2-kpi-icon"><i class="icon16 i-alarm"></i></div>
						<div class="pv2-kpi-body">
							<label class="pv2-kpi-label" for="txtDetailReference3">Vencimiento</label>
							<input class="pv2-kpi-value" autocomplete="off" type="text" name="txtDetailReference3" id="txtDetailReference3" placeholder="—" readonly="true">
						</div>
					</div>
				</div>
				<!-- /divAttendanceReferences -->

				<?php if($isMembershipSource){ ?>
				<!-- Modo MEMBERSHIP: estado de la membresia del beneficiario (lo llena news_script) -->
				<div id="cardStatus" class="gym-status gym-hidden">
					<div class="gym-status-icon" id="cardStatusIcon">&#10003;</div>
					<div class="gym-status-body">
						<p class="gym-status-title" id="cardStatusTitle"></p>
						<p class="gym-status-amount gym-hidden" id="cardStatusAmount"></p>
						<p class="gym-status-sub" id="cardStatusSub"></p>
					</div>
				</div>
				<div id="cardStatusAlert" class="gym-alert is-bad gym-hidden"><strong>!</strong> <span id="cardStatusAlertText"></span></div>

				<div class="pv2-card gym-hidden" id="cardMembership">
					<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-credit"></i></span> Membresía vigente</p>
					<div class="gym-info">
						<div class="gym-info-item"><span class="gym-info-label">Membresía</span><span class="gym-info-value" id="lblMembershipNumber"></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Tipo</span><span class="gym-info-value" id="lblMembershipType"></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Monto</span><span class="gym-info-value is-num" id="lblMembershipAmount"></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Paga</span><span class="gym-info-value" id="lblMembershipPayer"></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Inicio</span><span class="gym-info-value" id="lblMembershipStart"></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Pagado hasta</span><span class="gym-info-value" id="lblMembershipPaidUntil"></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Última asistencia</span><span class="gym-info-value" id="lblMembershipLastVisit"></span></div>
						<div class="gym-info-item"><span class="gym-info-label">Última factura</span><span class="gym-info-value" id="lblMembershipLastInvoice"></span></div>
					</div>
				</div>

				<div class="gym-result-card gym-hidden" id="cardResult">
					<div class="gym-result-icon" id="cardResultIcon">&#10003;</div>
					<h3 id="cardResultTitle"></h3>
					<p id="cardResultText"></p>
					<p class="gym-result-amount gym-hidden" id="cardResultAmount"></p>
					<p class="atv2-solvency gym-hidden" id="cardResultSolvency"></p>
					<p class="gym-muted" id="cardResultExtra"></p>
					<div class="gym-result-actions">
						<a href="#" class="btn btn-default gym-hidden" id="btnResultInvoice" target="_blank"><i class="icon16 i-file"></i> Ver factura</a>
						<a href="#" class="btn btn-default gym-hidden" id="btnResultAttendance"><i class="icon16 i-file"></i> Ver asistencia</a>
						<button type="button" class="btn btn-primary" id="btnNextCustomer"><i class="icon16 i-plus"></i> Siguiente cliente</button>
					</div>
				</div>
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
									<input size="16"  class="form-control" autocomplete="off" type="text" name="txtDate" id="txtDate" >
									<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
								</div>
							</div>

							<div class="col-xs-12 col-sm-6 col-md-12 form-group">
								<label class="pv2-label" for="txtPriorityID">Prioridad</label>
								<select name="txtPriorityID" id="txtPriorityID" class="form-control">
										<option></option>
										<?php
										$count = 0;
										if($objListPrioridad)
										foreach($objListPrioridad as $price){
											if($count == 0)
												echo "<option value='".$price->catalogItemID."' selected >".$price->display."</option>";
											else
												echo "<option value='".$price->catalogItemID."'  >".$price->display."</option>";

											$count++;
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
											echo "<option value='".$ws->workflowStageID."' selected>".$ws->name."</option>";
										}
										?>
								</select>
							</div>
						</div>
					</div>

					<!-- ayuda rapida (solo PC / tablet) -->
					<div class="pv2-card atv2-hide-xs">
						<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-info"></i></span> Cómo registrar</p>
						<ol class="atv2-steps">
							<li><strong>Identifique al <?php echo $isMembershipSource ? "beneficiario" : "cliente"; ?></strong>Con el botón Buscar o con su huella.</li>
							<li><strong>Revise su estado</strong><?php echo $isMembershipSource ? "Al día, le toca pago o sin membresía." : "Solvencia, próximo pago y vencimiento."; ?></li>
							<li><strong>Guarde la asistencia</strong>Con el botón Guardar.</li>
						</ol>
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
			<p class="pv2-mbar-total" id="lblMbarStatus">Nuevo</p>
		</div>
		<a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
	</div>
</div>
