														<?php
														//Fechas de la planilla (news y edit). Una planilla antigua sin fecha de registro muestra la de creacion
														$fechas = array(
															"txtRegisterOn" => array("Fecha de registro",isset($objCalendarPay) ? substr((string)($objCalendarPay->registerOn ? $objCalendarPay->registerOn : $objCalendarPay->createdOn),0,10) : date("Y-m-d")),
															"txtStartOn"    => array("Fecha de inicio",isset($objCalendarPay) ? substr((string)$objCalendarPay->startOn,0,10) : ""),
															"txtEndOn"      => array("Fecha de fin",isset($objCalendarPay) ? substr((string)$objCalendarPay->endOn,0,10) : "")
														);
														?>
														<div class="pla-fechas">
															<?php foreach($fechas as $idFecha => $fecha){ ?>
															<div class="form-group">
																<label class="pv2-label" for="<?php echo $idFecha; ?>"><?php echo $fecha[0]; ?></label>
																<div>
																	<div class="input-group date" data-date-format="yyyy-mm-dd">
																		<input size="16" class="form-control" type="text" autocomplete="off" name="<?php echo $idFecha; ?>" id="<?php echo $idFecha; ?>" value="<?php echo $fecha[1]; ?>">
																		<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
																	</div>
																</div>
															</div>
															<?php } ?>
														</div>
