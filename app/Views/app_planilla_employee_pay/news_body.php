<div class="pv2 pv2-has-mbar<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-cone"></i></div>
            <div>
                <p class="pv2-header-title">PLANILLA:#<span class="invoice-num">00000000</span> <span class="pv2-chip">Nuevo</span></p>
                <p class="pv2-header-sub">Registra los colaboradores, ingresos y deducciones de la planilla</p>
            </div>
        </div>
        <div class="pv2-actions">
            <a href="<?php echo base_url(); ?>/app_planilla_employee_pay/index" id="btnBack" class="btn btn-default"><i class="icon16 i-rotate"></i> Atrás</a>
            <a href="#" class="btn btn-primary pv2-hide-xs" id="btnAcept"><i class="icon16 i-checkmark-4"></i> Guardar</a>
        </div>
    </div>
    <!-- /encabezado y acciones -->

								<!-- formulario -->
								<form id="form-new-invoice" name="form-new-invoice" role="form" autocomplete="off">
								<div class="printArea">
											<div class="row" id="home">
												<div class="col-xs-12 col-md-6">
												  <div class="pv2-card">
													<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Datos de la planilla</p>
													
														<div class="form-group">
															<label class="pv2-label">Ciclo</label>
															<div>
																<select name="txtCycleID" id="txtCycleID" class="form-control">							
																		<?php
																		if($objListCycle)
																		foreach($objListCycle as $item){
																			echo "<option value='".$item->componentCycleID."' >".$item->startOn."</option>";
																		}
																		?>
																</select>
															</div>
														</div>

														<div class="form-group">
															<label class="pv2-label">Quincena</label>
															<div>
																<select name="txtWeekID" id="txtWeekID" class="form-control">
																		<option></option>																
																		<?php
																		$counter = 0;
																		if($objListCatalogWeeks)
																		foreach($objListCatalogWeeks as $ws){
																			if($counter == 0)
																			{
																				echo "<option value='".$ws->catalogItemID."' data-secuencia='".$ws->sequence."' selected>".$ws->name."</option>";
																			}
																			else
																			{
																				echo "<option value='".$ws->catalogItemID."' data-secuencia='".$ws->sequence."' >".$ws->name."</option>";
																			}
																			$counter++;
																		}
																		?>
																</select>
															</div>
														</div>
														
														<?php echo view('app_planilla_employee_pay/pla_v2_fechas',array()); ?>

														<div class="form-group">
															<label class="pv2-label" for="txtNombre">Nombre</label>
															<div>
																<input class="form-control" type="text" autocomplete="off" name="txtNombre" id="txtNombre" value="">
															</div>
														</div>
													
														<div class="form-group">
															<label class="pv2-label">Estado</label>
															<div>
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
												</div>
												<div class="col-xs-12 col-md-6">
												  <div class="pv2-card">
													<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list-2"></i></span> Clasificación</p>
												
														<div class="form-group">
															<label class="pv2-label">Tipo</label>
															<div>
																<select name="txtTypeID" id="txtTypeID" class="form-control">
																		<option></option>																
																		<?php
																		if($objListType)
																		foreach($objListType as $ws){
																			echo "<option value='".$ws->catalogItemID."' selected>".$ws->name."</option>";
																		}
																		?>
																</select>
															</div>
														</div>
														<div class="form-group">
															<label class="pv2-label">Moneda</label>
															<div>
																<select name="txtCurrencyID" id="txtCurrencyID" class="form-control">
																		<option></option>																
																		<?php
																		if($objListCurrency)
																		foreach($objListCurrency as $ws){
																			echo "<option value='".$ws->currencyID."' selected>".$ws->simbol."</option>";
																		}
																		?>
																</select>
															</div>
														</div>
														
												  </div>
												</div>
											</div>

											<div class="pv2-card" id="dropdown">
												<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-pencil-4"></i></span> Comentario</p>
												<div class="form-group">
													<label class="pv2-label" for="txtNote">Descripción</label>
													<div>
														<textarea class="form-control" id="txtNote" name="txtNote" rows="4"></textarea>
													</div>
												</div>
											</div>

									<!-- detalle -->
									<div class="pv2-card">
										<div class="pv2-detail-head">
											<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list-2"></i></span> Colaboradores <span class="pv2-count" id="afxDetailCount">0</span></p>
											<div class="pv2-actions">
												<button type="button" class="btn btn-default btn-sm" id="btnDeleteShare"><i class="icon16 i-remove"></i> Quitar marcados</button>
												<button type="button" class="btn btn-primary btn-sm" id="btnNewShare"><i class="icon16 i-plus"></i> Agregar colaborador</button>
											</div>
										</div>
											<div id="div_transaction_master_detail" class="pv2-table-wrap">
												<table id="tb_transaction_master_detail" class="pv2-table pla-table-compacta">
													<thead>
														<tr>
															<th class="afx-col-quitar"></th>
															<th>Colaborador</th>
															<th>Código</th>
															<th class="pla-right">Salario neto</th>
															<th class="pla-center">Acción</th>
															<th class="pla-campos"></th>
														</tr>
													</thead>
													<tbody id="body_tb_transaction_master_detail">
													</tbody>
												</table>
											</div>
										<div class="pv2-empty" id="afxDetailEmpty">
											<i class="icon20 i-file-plus"></i>
											Esta planilla no tiene colaboradores. Toca <b>Agregar colaborador</b> para empezar.
										</div>
									</div>
									<!-- /detalle -->

									<!-- resumen -->
									<div class="pv2-card">
										<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-checkmark-4"></i></span> Resumen</p>
										<div class="pv2-table-wrap pla-resumen-wrap" id="plaResumen"></div>
										<div class="pv2-total">
											<label class="pv2-label" for="txtTotal">Total</label>
											<input type="text" id="txtTotal" name="txtTotal" readonly class="afx-monto" autocomplete="off" value="">
										</div>
									</div>
									<!-- /resumen -->
                                </div>
								</form>
								<!-- /formulario -->

    <!-- barra inferior (telefono) -->
    <div class="pv2-mbar">
        <div class="pv2-mbar-info">
            <p class="pv2-mbar-label">Nueva planilla</p>
        </div>
        <a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
    </div>
</div>
					
					
					<script type="text/template"  id="tmpl_row_document">
							<tr class="row_razon">
								<td class="td-checkbox" data-label="Quitar">
									<input type="checkbox"  class="txtCheckedIsActive" name="txtCheckedIsActive[]" value="1" />
									<input type="hidden"  name="txtCalendarDetailID[]" id="txtCalendarDetailID"  />
									<input type="hidden" class="classDetailItem" id="txtEmployeeID" name="txtEmployeeID[]" />
								</td>
								<td class="pla-col-emp" data-label="Colaborador">
									<div class="pla-emp" title="Editar colaborador"><span class="pla-avatar" aria-hidden="true"></span><span class="pla-emp-nombre" id="txtEmployeeName"></span></div>
								</td>
								<td class="pla-col-codigo" data-label="Código"><span class="pla-codigo" id="txtEmployeeCode"></span></td>
								<td class="pla-col-total pla-right" data-label="Salario neto"><span class="pla-total"><span class="pla-moneda"></span><span class="pla-total-valor">0.00</span></span></td>
								<td class="pla-col-accion pla-center" data-label="Acción"><button type="button" class="btn btn-default btn-sm pla-btn-editar"><i class="icon16 i-pencil-4"></i> Editar</button></td>
								<!-- campos del detalle: ocultos en el grid, se editan en el modal -->
								<td class="pla-campos">
									<input class="form-control pv2-num txtDetailShare" readonly type="text" id="txtVacationBalanceDay"  name="txtVacationBalanceDay[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" readonly type="text" id="txtINSSPatronal"  name="txtINSSPatronal[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" readonly type="text" id="txtSalario"  name="txtSalario[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" inputmode="decimal" autocomplete="off" type="text" id="txtComision"  name="txtComision[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" inputmode="decimal" autocomplete="off" type="text" id="txtBonoQuincenal"  name="txtBonoQuincenal[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" inputmode="decimal" autocomplete="off" type="text" id="txtAdelantos"  name="txtAdelantos[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" inputmode="decimal" autocomplete="off" type="text" id="txtDeduccionesPrestamo"  name="txtDeduccionesPrestamo[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" inputmode="decimal" autocomplete="off" type="text" id="txtDeduccionesLlegadaTarde"  name="txtDeduccionesLlegadaTarde[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" readonly type="text" id="txtINSS"  name="txtINSS[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" readonly  type="text" id="txtAhorro"  name="txtAhorro[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" readonly  type="text" id="txtIR"  name="txtIR[]"  value="0" />
								
									<input class="form-control pv2-num txtDetailShare afx-monto" readonly type="text" id="txtNeto"  name="txtNeto[]"  value="0" />
								</td>
							</tr>
					</script>