<style>

	/* Estilo para ocultar la barra lateral */
	.sidebar{
		height		: 100%;
		width		: 0;
		position	: fixed;
		top			: 0;
		right		: 0;
		background-color: #fff;
		overflow-x	: hidden;		
		padding-top	: 60px;
	}

	/* Estilo para el contenido de la barra lateral */
	.sidebar-content{
		padding: 20px;
	}

	/* DISEÑO DE TABLA AL PASAR EL MOUSE Y DAR CLIC EN UNA CELDA */
	.container-overlay.selected{
		border-color: #ff0000 !important;
		border-width: 5px !important;
	}

	.container-overlay.selected > .overlay{		
		display: block;
	}
	.container-overlay {
		border			: 1px solid #dee2e6;
		border-radius	: 8px;
		background-size	: cover;
		background-position: center;
		cursor			: pointer;
		height			: 150px;
		width			: 150px;
		position		: relative;		
	}
	.container-overlay .overlay {
		position: absolute;
		top		: 0;
		left	: 0;
		width	: 100%;
		height	: 100%;
		background-color: rgba(0, 0, 0, 0.5);
		z-index	: 1; 
		display	: none;
	}
	.text-overlay {
		position	: relative;
		z-index		: 2;
		font-size	: 18px;
		color		: #fff;
		top			: 1%; 
		left		: 1%;
		transform	: translate(-1%, -1%);
	}

	.container-overlay:hover {
		border-color: #007bff;
	}
	.container-overlay:hover .overlay {
		display: block;
	}
</style>

<style>
	/* FIN DISEÑO DE TABLA AL PASAR EL MOUSE Y DAR CLIC EN UNA CELDA */
    <?php if($useMobile == "1"){?>
    #tb_transaction_master_detail {
        border-collapse	: separate; /* Necesario para que border-spacing funcione */
        border-spacing	: 0 3px; /* Espaciado vertical entre filas */
        width			: 100%;
    }

    #tb_transaction_master_detail td, th {
        padding: 3px; /* Espaciado interno en las celdas */
    }
    <?php } ?>
</style>


<style>
	.custom-table-container-categorias  {
		max-height		: 400px; /* Ajusta la altura según sea necesario */
        overflow-y		: auto;
		scrollbar-width	:thin;
	}
    .text-overlay-categoria{
        position	: relative;
        z-index		: 2;
        font-size	: 18px;
        color		: #ffffff;
		top			: 1%; 
		left		: 1%;
		transform	: translate(-1%, -1%);
    }
	.custom-table-categorias .item-categoria {
		border			: 1px solid #dee2e6;
		border-radius	: 8px;
		background-size	: cover;
		background-position: center;
		cursor			: pointer;
		min-height		: 150px;
	}
	.custom-table-categorias .item-categoria:hover {
		border-color	: #007bff;
        border-radius	: 8px;
	}
	.custom-table-categorias .overlay {
		position	: absolute;
		top			: 0;
		bottom		: 0;
		left		: 0;
		right		: 0;
        border-radius: 8px;
		background-color: rgba(0, 0, 0, 0.5);
		color		: white;
		display		: flex;
		align-items	: center;
		justify-content: center;
		/*opacity	: 0;*/
		transition	: opacity 0.3s;
	}
	.item-categoria:hover .overlay {
		opacity: 1;
	}
	.item-categoria.selected {
		border-color	: #ff0000 !important;
		border-width	: 5px !important;
        border-radius	: 12px;
	}
</style>


<style>
	.custom-table-container-inventory  {
        max-height		: 550px;
        overflow-y		: auto;
		scrollbar-width	:thin;
	}

	.item-producto {
		border		: 1px solid #dee2e6;
		border-radius: 8px;
		background-size: cover;
		background-position: center;
		cursor		: pointer;
		min-height	: 150px;
		min-width	: 150px;
		position	: relative;
	}
	.item-producto:hover {
		border-color	: #007bff;
        border-radius	: 8px;
	}
    .item-producto .overlay {
		position	: absolute;
		top			: 0;
		bottom		: 0;
		left		: 0;
		right		: 0;
        border-radius: 8px;
		background-color: rgba(0, 0, 0, 0.1);
		color		: white;
		display		: flex;
		align-items	: center;
		justify-content: center;
		/*opacity	: 0;*/
		transition	: opacity 0.3s;
	}
    .item-producto td:hover .overlay {
		opacity			: 1;
        border-radius	: 8px;
	}
    .item-producto.selected {
		border-color	: #ff0000 !important;
		border-width	: 5px !important;
        border-radius	: 12px;
	}
</style>


<?php 
if($objParameterRestaurant == "true")
{
?>
	<style>
	.has-switch span, .has-switch label
	{
		position:static !important
	}
	</style>
<?php 
}
?>


<?php 
	helper_getCssWidthInvoiceMobile();
?>


<style>	
	/*label de los etiquetas*/
	@media (min-width: 768px) {
	  .form-horizontal .control-label {
		text-align: left;
	  }
	}
	
	
	/*detalle de factura*/
	.table thead > tr > td, .table tbody > tr > td, .table tfoot > tr > td
	{
		padding: 0px
	}

	.form-group
	{
		margin-bottom:0px;
	}
	
</style>

<?php 
echo helper_getHtmlOfPageLanding();
?>


<div class="row" id="rowCssPrincipal" >
			
	<div class="col-lg-12" >
		<div class="panel panel-default">						
			<!-- titulo de comprobante-->
			<div class="panel-heading">				
				<h4>FACTURA:#<span class="invoice-num" id="invoice-num">00000000</span></h4>
			</div>
			<!-- /titulo de comprobante-->
				
			<!-- body -->	
			<form id="form-new-invoice" name="form-new-invoice" class="form-horizontal" role="form" autocomplete="off" >
				<div class="panel-body printArea"> 				
					<div id="panelComandoAlternativa2">
					</div>
					
					<ul id="myTab" class="nav nav-tabs">
						<li class="active <?= getBehavio($company->type,"app_invoice_billing","divPestanaInformacion",""); ?>">
							<a href="#home" data-toggle="tab">Informacion</a>
						</li>
						<li class="elementMovilOculto <?= getBehavio($company->type,"app_invoice_billing","divPestanaReferencias",""); ?>  ">
							<a href="#profile" data-toggle="tab">Referencias.</a>
						</li>
						
						<li class="<?php echo getBehavio($company->type,"app_invoice_billing","divPestanaCredito",""); ?> " >
							<a href="#credit" data-toggle="tab">Info de Credito.</a>
						</li>
						<li class="dropdown elementMovilOculto <?php echo getBehavio($company->type,"app_invoice_billing","divPestanaMas",""); ?> ">
							<a href="javascript:void(0);" class="dropdown-toggle" data-toggle="dropdown">Mas <b class="caret"></b></a>
							<ul class="dropdown-menu">
								<li><a href="#dropdown" data-toggle="tab">Comentario</a></li>
								<li><a href="#dropdown-file" data-toggle="tab">Archivos</a></li>
								</ul>
						</li>
					</ul>
					
					<div class="tab-content">
						<div class="tab-pane fade in active" id="home">	
							<div class="row">										
								<div class="col-lg-6 col-md-6" id="divInformacionLeft" >
								
										<input type="hidden" name="txtUserID" value="<?= $userID; ?>">
										<input type="hidden" id="txtCompanyID" name="txtCompanyID" value="">
										<input type="hidden" id="txtTransactionID" name="txtTransactionID" value="">
										<input type="hidden" id="txtTransactionMasterID" name="txtTransactionMasterID"  value="">
										<input type="hidden" id="txtCodigoMesero" name="txtCodigoMesero" value="<?= $codigoMesero;  ?>">

										<div class="form-group <?= getBehavio($company->type,"app_invoice_billing","divTxtFecha","") ?>">
											<label class="col-lg-4 col-md-4 control-label" for="txtDate">Fecha</label>
											<div class="col-lg-8 col-md-8">
												<div id="datepicker" class="input-group date" data-date-format="yyyy-mm-dd">
													<input size="16"  class="form-control" type="text" name="txtDate" id="txtDate" >
													<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
												</div>
											</div>
										</div>
										
									
										<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divTxtCambio",""); ?> ">
												<label class="col-lg-4 col-md-4 control-label" for="normal">Cambio</label>
												<div class="col-lg-8 col-md-8">
													<input class="form-control"   type="text" disabled="disabled" name="txtExchangeRate" id="txtExchangeRate" value="<?php echo $exchangeRate; ?>">
												</div>
										</div>
										
										
										<div class="form-group" id="divNote" >
											<label class="col-lg-4 col-md-4 control-label" for="txtNote"><?php echo getBehavio($company->type,"app_invoice_billing","divTxtDescripcion","Descripcion"); ?></label>
											<div class="col-lg-8 col-md-8">										
												<input class="form-control"   type="text" name="txtNote" id="txtNote" value="<?php echo getBehavio($company->type,"app_invoice_billing","divTxtValueComment","sin comentario."); ?>">
											</div>
										</div>
										
										<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divTxtMoneda",""); ?> " id="divMoneda" >
											<label class="col-lg-4 col-md-4 control-label" for="txtCurrencyID">Moneda</label>
											<div class="col-lg-8 col-md-8">
												<select name="txtCurrencyID" id="txtCurrencyID"  class="pm-select">
														<?php
														$count = 0;
														if($listCurrency)
														foreach($listCurrency as $currency){
															if( $currency->name == $objParameterACCOUNTING_CURRENCY_NAME_IN_BILLING  )
															echo "<option value='".$currency->currencyID."' selected >".$currency->name."</option>";
															else
															echo "<option value='".$currency->currencyID."'  >".$currency->name."</option>";
															$count++;
														}
														?>
												</select>
											</div>
										</div>
										
									
								</div>
								<div class="col-lg-6 col-md-6" id="divInformacionRight" >
								
									<div class="form-group <?= getBehavio($company->type,"app_invoice_billing","divTxtCliente","") ?>">
										<label class="col-lg-4 col-md-4 control-label" for="buttons"><?php echo getBehavio($company->type,"app_invoice_billing","divTxtClienteBeneficiarioPrincipal","Cliente"); ?></label>
										<div class="col-lg-8 col-md-8">
											<div class="input-group">
												<input type="hidden" id="txtCustomerID" name="txtCustomerID" value="<?php echo $objCustomerDefault->entityID;  ?>">
												<input class="form-control" readonly id="txtCustomerDescription" type="txtCustomerDescription" value="<?php echo $objNaturalDefault != null ? strtoupper($objCustomerDefault->customerNumber . " ". $objNaturalDefault->firstName . " ". $objNaturalDefault->lastName ) : strtoupper($objCustomerDefault->customerNumber." ".$objLegalDefault->comercialName); ?>">
												
												<span class="input-group-btn">
													<button class="btn btn-danger" type="button" id="btnClearCustomer">
														<i aria-hidden="true" class="i-undo-2"></i>
														clear
													</button>
												</span>
												<span class="input-group-btn">
													<button class="btn btn-primary" type="button" id="btnSearchCustomer">
														<i aria-hidden="true" class="i-search-5"></i>
														buscar
													</button>
												</span>
											</div>
										</div>
									</div>
									
									<div class="form-group  <?php echo getBehavio($company->type,"app_invoice_billing","divTxtCliente2",""); ?>  " id="divBeneficiario" >
											<label class="col-lg-4 col-md-4 control-label" for="txtReferenceClientName"><?php echo getBehavio($company->type,"app_invoice_billing","divTxtClienteBeneficiario","Cliente"); ?></label>
											<div class="col-lg-8 col-md-8">
												<input class="form-control"   type="text" name="txtReferenceClientName" id="txtReferenceClientName" value="">
											</div>
									</div>
									
									<div id="divTxtElementoDisponibleParaMover1" class="hidden" >
									</div>
									
									<div class="form-group   <?php echo getBehavio($company->type,"app_invoice_billing","divTxtCedula2",""); ?> "  id="divCedula"  >
											<label class="col-lg-4 col-md-4 control-label" for="txtReferenceClientIdentifier"><?php echo getBehavio($company->type,"app_invoice_billing","divTxtCedulaBeneficiario","Cedula"); ?></label>
											<div class="col-lg-8 col-md-8">
												<input class="form-control"   type="text" name="txtReferenceClientIdentifier" id="txtReferenceClientIdentifier" value="">
											</div>
									</div>
									
									<div class="form-group <?= getBehavio($company->type,"app_invoice_billing","divTxtCausalID",""); ?>" id="divTipoFactura" >
										<label class="col-lg-4 col-md-4 control-label" for="txtCausalID">Tipo</label>
										<div class="col-lg-8 col-md-8">
											<select name="txtCausalID" id="txtCausalID" class="pm-select">
													<?php
													$count = 0;
													if($objCaudal)
													foreach($objCaudal as $causal){
														if($count == 0 )
														echo "<option value='".$causal->transactionCausalID."' selected >".$causal->name."</option>";
														else
														echo "<option value='".$causal->transactionCausalID."'  >".$causal->name."</option>";
														$count++;
													}
													?>
											</select>
										</div>
									</div>


									<div class="form-group hidden" id="divLineaCredit">
										<label class="col-lg-4 col-md-4 control-label" for="txtCustomerCreditLineID">Línea de Crédito</label>
										<div class="col-lg-8 col-md-8">
											<select name="txtCustomerCreditLineID" id="txtCustomerCreditLineID" class="pm-select" > 
											</select>
										</div>
									</div>
									<div id="divTxtElementoDisponibleParaMove2" class="hidden" >											
									</div>											
								</div>
							</div>
						</div>
						<div class="tab-pane fade" id="profile">
							<div class="row">
								<div class="col-lg-6 col-md-6" id="divInformacionLeftZone" >
									<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divTxtZone",""); ?>" id="divZone"  >
										<label class="col-lg-4 col-md-4 control-label" for="txtZoneID"><?php echo getBehavio($company->type,"app_invoice_billing","divLabelZone","Zona"); ?></label>
										<div class="col-lg-8 col-md-8">
										
											<select name="txtZoneID" id="txtZoneID" class="pm-select">																
													<?php
													$count = 0;
													if($objListZone)
													foreach($objListZone as $z){
														if($count == 0 )
														echo "<option value='".$z->catalogItemID."' selected >".$z->display."</option>";
														else
														echo "<option value='".$z->catalogItemID."'  >".$z->display."</option>";
														$count++;
													}
													?>
											</select>
											
											<?php 
											if($objParameterEsResrarante == "true")
											{
												?>
												<a href="javascript:void(0);" class="btn btn-flat btn-info btn-block btn-comando-showsona" id="btnShowZona">
													<i class="icon16 i-checkmark-4"></i> Zona
												</a>
												<?php 
											}
											?>
											
											
										</div>
									</div>
									
										
									<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divPrecio",""); ?>  " id="divPrice">
										<label class="col-lg-4 col-md-4 control-label" for="txtTypePriceID">Precio</label>
										<div class="col-lg-8 col-md-8">
											<select name="txtTypePriceID" id="txtTypePriceID" class="pm-select">															
													<?php
													$count = 0;
													if($objListTypePrice)
													foreach($objListTypePrice as $price){
														if($price->catalogItemID == $objParameterTypePreiceDefault )
														echo "<option value='".$price->catalogItemID."' selected >".getBehavio($company->type,"app_inventory_item_label_price",$price->display,"")."</option>";
														else
														echo "<option value='".$price->catalogItemID."'  >".getBehavio($company->type,"app_inventory_item_label_price",$price->display,"")."</option>";
														$count++;
													}
													?>
											</select>
										</div>
									</div>
									
									<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divBodegaHidden",""); ?> " id="divBodega" >
										<label class="col-lg-4 col-md-4 control-label" for="txtWarehouseID">Bodega</label>
										<div class="col-lg-8 col-md-8">
											<select name="txtWarehouseID" id="txtWarehouseID" class="pm-select">															
													<?php
													$count 	= 0;
													$find	= false;
													if($objListWarehouse)
													foreach($objListWarehouse as $ware){
														if(
															$ware->typeWarehouse == $objParameterTipoWarehouseDespacho &&
															$find == false
														)
														{
															echo "<option value='".$ware->warehouseID."' selected >".$ware->name."</option>";
															$find = true;
														}
														else
														{
															echo "<option value='".$ware->warehouseID."'  >".$ware->name."</option>";
														}
														$count++;
													}
													?>
											</select>
										</div>
									</div>
								</div>
								
								<div class="col-lg-6 col-md-6" id="divInformacionRightZone"  >										
									<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divHiddenReference",""); ?> " id="divReferencia">
										<label class="col-lg-4 col-md-4 control-label" for="txtReference3"><?php echo getBehavio($company->type,"app_invoice_billing","lblReferencia","Referencia"); ?></label>
										<div class="col-lg-8 col-md-8">
											<input class="form-control"  type="text"  name="txtReference3" id="txtReference3" value="<?php echo getBehavio($company->type,"app_invoice_billing","valueReferencia","Predeterminado"); ?>">
										</div>
									</div>
									
									<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divHiddenEmployer",""); ?> " id="divVendedor">
										<label class="col-lg-4 col-md-4 control-label" for="txtEmployeeID"><?php echo getBehavio($company->type,"app_invoice_billing","txtTraductionVendedor","Vendedor"); ?></label>
										<div class="col-lg-8 col-md-8">
											<select name="txtEmployeeID" id="txtEmployeeID" class="pm-select" data-pm-buscar="1">															
													<?php
													$count					= 0;
													$employerDefault 		= "true"; //$objParameterINVOICE_BILLING_EMPLOYEE_DEFAULT;
													
													if($objListEmployee)
													foreach($objListEmployee as $employee){
														if($count == 0 && $employerDefault == "true")
															echo "<option value='".$employee->entityID."' selected >".$employee->firstName."</option>";
														else
															echo "<option value='".$employee->entityID."'  >".$employee->firstName."</option>";
														$count++;
													}
													?>
											</select>
										</div>
									</div>

									<div id="divTransactionPhoneBefore">
									</div>
									
									<div class="form-group" id="divTrasuctionPhone"  >
											<label class="col-lg-4 col-md-4 control-label" for="normal"><?php echo getBehavio($company->type,"app_invoice_billing","txtTraductionPhone","Telefono"); ?></label>
											<div class="col-lg-8 col-md-8">
												<input class="form-control"  type="text"  name="txtNumberPhone" id="txtNumberPhone" value="">												
											</div>
									</div>	
									
								
									
									<div class="form-group  <?php echo getBehavio($company->type,"app_invoice_billing","divMesa",""); ?>" id="divMesa" >
										<label class="col-lg-4 col-md-4 control-label" for="txtMesaID"><?php echo getBehavio($company->type,"app_invoice_billing","txtTraductionMesa","Mesa"); ?></label>
										<div class="col-lg-8 col-md-8">
											<select name="txtMesaID" id="txtMesaID" class="pm-select">
													<?php
													$count = 0;
													if($objListMesa)
													foreach($objListMesa as $ware){
														if($count == 0)
														echo "<option value='".$ware->catalogItemID."' selected data-ratio='".$ware->ratio."' >".$ware->name."</option>";
														else
														echo "<option value='".$ware->catalogItemID."' data-ratio='".$ware->ratio."' >".$ware->name."</option>";
														$count++;
													}
													?>
											</select>
											
											
											<?php 
											if($objParameterEsResrarante == "true")
											{
												?>
												<a href="javascript:void(0);" class="btn btn-flat btn-info btn-block btn-comando-showmesa" id="btnShowMesa">
													<i class="icon16 i-checkmark-4"></i> Mesa
												</a>
												<?php 
											}
											?>
											
											
										</div>
									</div>
									
									<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divNextVisitHidden",""); ?> " id="divSiguienteVisita">
										<label class="col-lg-4 col-md-4 control-label" for="txtNextVisit">Siguiente Visita</label>
										<div class="col-lg-8 col-md-8">

										    <?php
											echo  getBehavio(
												$company->type,
												"app_invoice_billing",
												"controlNextVisit",
												'
												<div id="datepicker" class="input-group date" data-date-format="yyyy-mm-dd">
													<input size="16"  class="form-control" type="text" name="txtNextVisit" id="txtNextVisit" >
													<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
												</div>
												'
											);
											?>
										</div>
									</div>


								</div>
							</div>
						</div>
						
						<div class="tab-pane fade" id="credit">
							<div class="row">
									<div class="col-lg-6 col-md-6" id="divInformacionLeftReference" >
										<div class="form-group">
											<label class="col-lg-4 col-md-4 control-label" for="txtDateFirst">Primer Pago</label>
											<div class="col-lg-8 col-md-8">
												<div id="datepicker" class="input-group date" data-date-format="yyyy-mm-dd">
													<input size="16"  class="form-control" type="text" name="txtDateFirst" id="txtDateFirst" value=""      >
													<span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
												</div>
											</div>
										</div>
										
										<div class="form-group <?php echo $objParameterINVOICE_PARAMTER_AMORITZATION_DURAN_INVOICE=="true" ? "" : "hidden"; ?>  ">
											<label class="col-lg-4 col-md-4 control-label" for="normal"><?php echo getBehavio($company->type,"app_invoice_billing","txtTermReference","Plazo ó Referencia2"); ?></label>
											<div class="col-lg-8 col-md-8">
												<input class="form-control"  type="text"  name="txtReference2" id="txtReference2" value="<?php echo  $objParameterCXC_PLAZO_DEFAULT; ?>">												
											</div>
										</div>	
										
										
										<div class="form-group <?php echo $objParameterINVOICE_PARAMTER_AMORITZATION_DURAN_INVOICE=="true" ? "" : "hidden"; ?> ">
												<label class="col-lg-4 col-md-4 control-label" for="txtPeriodPay">Frecuencia</label>
												<div class="col-lg-8 col-md-8">													
													<select name="txtPeriodPay" id="txtPeriodPay" class="pm-select">	
															<?php
															$index = -1;
															if($objListPay)
															foreach($objListPay as $ws){
																	$index = $index + 1;																
																	if($ws->catalogItemID == $objParameterCXC_FRECUENCIA_PAY_DEFAULT )
																		echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
																	else 
																		echo "<option value='".$ws->catalogItemID."' >".$ws->name."</option>";	
															}
															?>
													</select>
												</div>
										</div>
										
										
										<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divProviderCredit",""); ?> ">
												<label class="col-lg-4 col-md-4 control-label" for="txtReference1">Proveedor de Credito</label>
												<div class="col-lg-8 col-md-8">													
													<select name="txtReference1" id="txtReference1" class="pm-select">
															<?php
															$index = -1;
															if($listProvider)
															foreach($listProvider as $ws){
																	$index = $index + 1;																
																	if($index == 0)
																	echo "<option value='".$ws->entityID."' selected >".$ws->firstName." ".$ws->lastName."</option>";
																	else 
																	echo "<option value='".$ws->entityID."' >".$ws->firstName." ".$ws->lastName."</option>";	
															}
															?>
													</select>
												</div>
										</div>
										
										<div class="form-group <?php echo $objParameterINVOICE_PARAMTER_AMORITZATION_DURAN_INVOICE=="true" ? "" : "hidden"; ?> ">
												<label class="col-lg-4 col-md-4 control-label" for="txtDayExcluded">Dias Excluidos</label>
												<div class="col-lg-8 col-md-8">												
													<select name="txtDayExcluded" id="txtDayExcluded" class="pm-select">		
															<?php
															$index = -1;
															if($objListDayExcluded)
															foreach($objListDayExcluded as $ws){
																	$index = $index + 1;																
																	if($ws->catalogItemID == $objParameterCXC_DAY_EXCLUDED_IN_CREDIT)
																	echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
																	else 
																	echo "<option value='".$ws->catalogItemID."' >".$ws->name."</option>";	
															}
															?>
													</select>
												</div>
										</div>
										
									</div>
									<div class="col-lg-6 col-md-6" id="divInformacionRightReference"  >
									
										<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divApplied","hidden"); ?>  ">
											<label class="col-lg-4 col-md-4 control-label" for="txtIsApplied">Aplicado</label>
											<div class="col-lg-8 col-md-8">
												<input type="checkbox" disabled data-on-color="success" data-off-color="warning"  name="txtIsApplied" id="txtIsApplied" value="1" >
											</div>
											<br/>	
										</div>
										<div class="form-group " id="divFixedExpenses">
												<label class="col-lg-4 col-md-4 control-label" for="txtFixedExpenses"><?php echo getBehavio($company->type,"app_invoice_billing","txtTraductionExpenseLabel","% Interes."); ?></label>
												<div class="col-lg-8 col-md-8">
													<input class="form-control"   type="text" name="txtFixedExpenses" id="txtFixedExpenses" value="0">
													
												</div>
										</div>
										
									
										<div  id="divPanelExoneracion" class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divApplyExoneracion",""); ?> ">
											<label class="col-lg-4 col-md-4 control-label" id="txtLabelApplyExoneracion" for="txtCheckApplyExoneracion">Aplica exoneración?</label>
											<div class="col-lg-8 col-md-8">
                                                <div class="switch" data-on="success" data-off="warning">
                                                    <input class="toggle controls-row" type="checkbox"  id="txtCheckApplyExoneracion" name="txtCheckApplyExoneracion" />
                                                    <input type="hidden" id="txtCheckApplyExoneracionValue"  name="txtCheckApplyExoneracionValue" value="0" />
                                                </div>
                                            </div>
										</div>
										
										<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divExoneracion",""); ?>">
											<label class="col-lg-4 col-md-4 control-label" for="txtLayFirstLineProtocolo">Codigo de exoneración.</label>
											<div class="col-lg-8 col-md-8">
												<input class="form-control"   type="text" name="txtLayFirstLineProtocolo" id="txtLayFirstLineProtocolo" value="">
											</div>
										</div>
										
										<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divDesembolsoEfectivo",""); ?> ">
											<label class="col-lg-4 col-md-4 control-label" for="txtCheckDeEfectivo" id="txtLabelIsDesembolsoEfectivo">Es un desembolso en efectivo?</label>
											<div class="col-lg-8 col-md-8">
                                                <div class="switch" data-on="success" data-off="warning">
                                                    <input class="toggle controls-row" type="checkbox" id="txtCheckDeEfectivo" />
                                                    <input type="hidden" name="txtCheckDeEfectivoValue" id="txtCheckDeEfectivoValue" value="0" />
                                                </div>
											</div>
										</div>
										
										<div class="form-group <?php echo getBehavio($company->type,"app_invoice_billing","divReportSinRiesgo",""); ?>">
											<label class="col-lg-4 col-md-4 control-label" for="txtCheckReportSinRiesgo" id="txtLabelIsReportSinRiesgo">Reportar a SinRiesgo</label>
											<div class="col-lg-8 col-md-8">
                                                <div class="switch" data-on="success" data-off="warning">
                                                    <input class="toggle controls-row" type="checkbox" id="txtCheckReportSinRiesgo" name="txtCheckReportSinRiesgo" />
                                                    <input type="hidden" name="txtCheckReportSinRiesgoValue" id="txtCheckReportSinRiesgoValue" value="0" />
                                                </div>
											</div>													
										</div>
									</div>
							</div>								
						</div>
						
						<div class="tab-pane fade" id="dropdown">
							<div class="form-group">
								<label class="col-lg-2 control-label" for="txtTMIReference1"><?php echo getBehavio($company->type,"app_invoice_billing","divTxtProcedimiento","Procedimiento"); ?></label>
								<div class="col-lg-10">
									<textarea class="form-control" type="text"  name="txtTMIReference1" id="txtTMIReference1" ></textarea>
								</div>
							</div>						
						</div>

						<div class="tab-pane fade" id="dropdown-file">
						</div>
					</div>
					<br/>

					<!-- Rediseño v2: dos columnas en escritorio (detalle | cobro). Todo sigue dentro de form#form-new-invoice. Logica en posme-invoice-billing-news.js -->
					<div class="pm-layout" id="pmLayout">
					<div class="pm-col-main" id="pmColMain">

					<!-- Barra de captura fija (sticky): escaner + botones de producto -->
					<div class="pm-barra-captura" id="pmBarraCaptura">
						<br id="saltoDeLineaFila6" />
						<br id="saltoDeLineaFila7" />
						<input class="form-control <?php echo getBehavio($company->type,"app_invoice_billing","txtScanerBarCode",""); ?>  "  type="text"  name="txtScanerCodigo" id="txtScanerCodigo" value="" >

						<?php if($useMobile != "1")	{ ?>
								<div class="row" id="rowBotoneraFacturaFila1">
									<div class="col col-lg-2">
										<a href="javascript:void(0);" class="btn btn-flat btn-info   btn-block hidden btn-comando-factura" id="btnNewItem" ><i class="icon16 i-plus"></i> AGREGAR PRO</a>
									</div>
									<div class="col col-lg-2">
										<a href="javascript:void(0);" class="btn btn-flat btn-danger  btn-block hidden btn-comando-factura" id="btnDeleteItem" ><i class="icon16 i-remove"></i> ELIMINAR PRO</a>
									</div>
									<div class="col col-lg-2">
										<div class="btn-group  btn-block">
											<button type="button" class="btn btn-flat btn-success dropdown-toggle  btn-block hidden btn-comando-factura" data-toggle="dropdown" id="btnGroupdProducto"  ><i class="icon16 i-box"></i> <?php echo getBehavio($company->type,"app_invoice_billing","lablBotunConfiguracion","PRODUCTO"); ?>  <span class="caret"></span></button>
											<ul class="dropdown-menu">
												<li class="<?= getBehavio($company->type,"app_invoice_billing","btnNewItemCatalog",""); ?>"><a href="javascript:void(0);" id="btnNewItemCatalog" >NUEVO PRODUCTO</a></li>
												<li><a href="javascript:void(0);" id="btnRefreshDataCatalogo" >ACTUALIZAR CATALOGO</a></li>
											</ul>
										</div>
									</div>
									<div class="col col-lg-2">
										<div class="btn-group btn-block  hidden btn-comando-factura ">
											<button  type="button" class="btn btn-flat btn-inverse dropdown-toggle btn-block" data-toggle="dropdown"><i class="icon16 i-pencil"></i> SELECCION <span class="caret"></span></button>
											<ul class="dropdown-menu">
												<li><a href="javascript:void(0);" id="btnBack"  >REGRESAR</a></li>
												<li><a href="javascript:void(0);" id="btnSelectInvoice"  >SELECCIONAR</a></li>
												<li><a href="javascript:void(0);" id="btnLinkPayment"  > LINK DE PAGO</a></li>
											</ul>
										</div>
									</div>

								</div>
						<?php } ?>
					</div><!-- End .pm-barra-captura  -->

					<?php if($useMobile == "1")	{ ?>
					<!-- Botonera de la version movil (useMobile=1): arriba del detalle para que no se desplace al agregar filas -->
					<div class="pm-botonera-movil">
							<div class="row">
									<div class="col col-lg-6 col-md-6 col-sm-6 col-xs-6">
										<div class="btn-group  btn-block hidden btn-comando-factura">
											<button type="button" class="btn btn-flat btn-info dropdown-toggle  btn-block" data-toggle="dropdown">PRO <span class="caret"></span></button>
											<ul class="dropdown-menu">
													<li><a href="javascript:void(0);" id="btnNewItem" >AGREGAR PRO</a></li>
													<li><a href="javascript:void(0);" id="btnDeleteItem" >ELIMINAR PRO</a></li>
											</ul>
										</div>
									</div>
									<div class="col col-lg-6 col-md-6 col-sm-6 col-xs-6">
										<div class="btn-group  btn-block hidden btn-comando-factura">
											<button type="button" class="btn btn-flat btn-danger dropdown-toggle  btn-block" data-toggle="dropdown">FAC <span class="caret"></span></button>
											<ul class="dropdown-menu">
												<li><a href="javascript:void(0);" id="btnBack" >REGRESAR</a></li>
												<li><a href="<?php echo base_url(); ?>/app_invoice_billing/add/codigoMesero/<?php echo $codigoMesero; ?>" id="btnNew">NUEVA FAC</a></li>
												<li class="showPanelEdicion"><a href="javascript:void(0);" id="btnDelete">ELIMINAR FAC</a></li>
												<li class="showPanelEdicion"><a href="javascript:void(0);" id="btnPrinter">IMPRIMIR</a></li>
												<li><a href="javascript:void(0);" id="btnSelectInvoice"  > SELECCIONAR</a></li>
												<li><a href="javascript:void(0);" id="btnLinkPayment"  > LINK DE PAGO</a></li>
											</ul>
										</div>
									</div>
							</div>

							</br>
							<div class="row" >
									<div class="col col-lg-6 col-md-6 col-sm-6 col-xs-6">
										<div class="btn-group  btn-block hidden btn-comando-factura">
											<button type="button" class="btn btn-flat btn-primary dropdown-toggle  btn-block" data-toggle="dropdown">SALV <span class="caret"></span></button>
											<!-- Se añadiran de forma dinamica-->
											<ul class="dropdown-menu" id="linkMobile">
												<li><a href="javascript:void(0);"  id="btnFooterMobile">COCINA</a></li>
												<li><a href="javascript:void(0);"  id="btnBarMobile">BAR</a></li>
											</ul>
										</div>
									</div>
							</div>
							<br/>
							<div class="row <?php echo getBehavio($company->type,"app_invoice_billing","divPanelBtnMasMobileD","" ) ?> ">
									<div class="col col-lg-6 col-md-6 col-sm-6 col-xs-6">
										<div class="btn-group  btn-block hidden btn-comando-factura">
											<button type="button" class="btn btn-flat btn-success dropdown-toggle  btn-block" data-toggle="dropdown">MAS <span class="caret"></span></button>
											<ul class="dropdown-menu">
													<li><a href="javascript:void(0);" id="btnNewItemCatalog" >NUEVO PRODUCTO</a></li>
													<li><a href="javascript:void(0);" id="btnRefreshDataCatalogo" >ACTUALIZAR CATALOGO</a></li>
											</ul>
										</div>
									</div>
							</div>

							<br/>
							<br/>
							<br/>
					</div><!-- End .pm-botonera-movil  -->
					<?php } ?>

					<div class="row" id="panelContainterDetailInvoice" >
						<div class="col-lg-12">
							<h3 id="labelTitleDetalle" >Detalle:</h3>
							<div class="pm-table-wrap">
							<table id="tb_transaction_master_detail" class="<?= $useMobile=="1" ? '' : 'table table-bordered' ?>"  >
								<thead>
									<tr>
										<th></th><!--checked-->
										<th></th><!--transactionMasterDetail-->
										<th></th><!--itemID-->
										<th>Codigo</th><!--itemNumber-->
										<th>Descripcion</th><!--Nombre del producto-->
										<th>U/M</th><!--Unidad de medida del producto-->
										<th>Cantidad</th><!--Cantidad-->
										<th>Precio</th><!--Precio-->
										<th>Total</th><!--Sub total-->
										<th></th><!--Iva-->
										<th>skuQuantityBySku</th><!--Cantidad en unidades por cada sku es decir 1 paquete = 25 unidades-->
										<th>unitaryPriceInvidual</th><!--Precio individual-->
										<th>Accion</th><!--Acciones-->
										<th>skuFormatoDescription</th><!--Descripcion del sku-->
										<th>Precio2</th><!--Precio 2-->
										<th>Precio3</th><!--Precio 3-->
										<th>itemNameDescription</th><!--Nombre del producto cambiado-->
										<th>TAX_SERVICES</th><!--Impuesto por servicio-->
										<th>Peso</th><!--Peso o Lote-->
										<th>Vendedor</th><!--Vendedor Id-->
										<th>Serie</th><!--Serie-->
										<th>Referencia</th> <!--Referencia-->
										<th>Precio1</th><!--Precio 1-->
										<th>Value Sku</th><!--catalogItemID SKU-->
										<th>Ratio Sku</th><!--Ratio SKU-->
										
										<th>Descuento</th><!--Descuento-->
										<th>Comision POS Banco</th><!--Comision Banco-->
										<th>% Desc.</th><!--Porcentaje de descuento de la linea (INVOICE_BILLING_DISCOUNT_BY_ITEM)-->
									</tr>
								</thead>
								<tbody id="body_tb_transaction_master_detail">
								</tbody>
							</table>
							</div><!-- End .pm-table-wrap  -->

						</div><!-- End .col-lg-12  --> 
					</div><!-- End .row-fluid  -->
					<?php
					$countWorkflow 		= 0;
					$valueWorkflowFirst = 0;
					if($objListWorkflowStage)
					foreach($objListWorkflowStage as $ws){
						$countWorkflow++;
						if($countWorkflow == 1)
							$valueWorkflowFirst = $ws->workflowStageID;
					}
					?>
					<input class="form-control"  type="hidden"  name="txtStatusIDOld" id="txtStatusIDOld" value="" >
					<input class="form-control"  type="hidden"  name="txtStatusID" id="txtStatusID" value="<?php echo $valueWorkflowFirst; ?>" >
					
					<br id="saltoDeLineaFila0" />


					<!-- Rediseño v3: atajos (#panelResumenFactura) y calculadora (#panelResumenFacturaTool) se movieron al panel flotante izquierdo #pmPanelAux (despues de .pm-layout) -->
					</div><!-- End .pm-col-main  -->

					<!-- Panel de cobro: escritorio = columna derecha sticky; tablet = barra fija inferior expandible; telefono = hoja inferior (boton COBRAR) -->
					<aside class="pm-col-cobro" id="pmColCobro" aria-label="Cobro">
						<div class="pm-cobro-cabecera">
							<span class="pm-cobro-titulo">Cobro</span>
							<button type="button" class="pm-cobro-btn" id="pmBtnCobroExpandir" aria-expanded="false">Más</button>
							<button type="button" class="pm-cobro-btn pm-cobro-btn-cerrar" id="pmBtnCobroCerrar">Cerrar</button>
						</div>
						<div class="pm-cobro-cuerpo">
						<div class="col-lg-4 col-md-6 col-sm-12 <?php echo getBehavio($company->type,"app_invoice_billing","panelSummaryInvoice",""); ?> " id="divPanelShowSummaryNumber"  >
							<div class="page-header">
								<h3>Resumen</h3>
							</div>
							<table class="<?php echo $useMobile == "1" ? "" : "table table-bordered "  ?>" id="table-resumen-pago" >
								<tbody>
									<tr class="<?= getBehavio($company->type,"app_invoice_billing","divHiddeValue",""); ?>">
										<th style="text-align:left;" >SUB TOTAL</th>
										<td >
											<input type="text" id="txtSubTotal" name="txtSubTotal" readonly class="col-lg-12" value="" style="text-align:<?= $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
									</tr>
									<tr class="<?= getBehavio($company->type,"app_invoice_billing","divHiddeValue",""); ?>">
										<th style="text-align:left">IVA</th>
										<td >
											<input type="text" id="txtIva" name="txtIva" readonly class="col-lg-12" value="" style="text-align:<?= $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
									</tr>
									<tr class="<?= getBehavio($company->type,"app_invoice_billing","divHiddeValue",""); ?>">
										<th style="text-align:left;">% DESC</th>
										<td>
											<input type="text" id="txtPorcentajeDescuento" name="txtPorcentajeDescuento" <?= getBehavio($company->type,"app_invoice_billing","attributeTxtPorcentageDescuento","readonly"); ?> class="col-lg-12 txt-numeric" inputmode="decimal" value="0" style="text-align:<?= $useMobile != "1" ? "right" : "left"  ?>" />
										</td>
									</tr>
									<tr class="<?= getBehavio($company->type,"app_invoice_billing","divHiddeValue",""); ?>">
										<th style="text-align:left;">DESC</th>
										<td>
											<input type="text" id="txtDescuento" name="txtDescuento"   <?= getBehavio($company->type,"app_invoice_billing","attributeTxtDescuento","readonly"); ?>   class="col-lg-12" value="" style="text-align:<?= $useMobile != "1" ? "right" : "left"  ?>" />
										</td>
									</tr>
									<tr class="<?= getBehavio($company->type,"app_invoice_billing","divHiddeValue",""); ?>">
										<th style="text-align:left;">% SERV</th>
										<td>
											<input type="text" id="txtServices" name="txtServices" readonly class="col-lg-12" value="" style="text-align:<?= $useMobile != "1" ? "right" : "left"  ?>" />
										</td>
									</tr>

									<tr>
										<th style="text-align:left">TOTAL</th>
										<td >
											<input type="text" id="txtTotal" name="txtTotal" readonly class="col-lg-12" value="" style="text-align:<?= $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
									</tr>
								</tbody>
							</table>
						</div>

						<!-- Pago: Recibido / Cambio siempre visibles; tarjeta, transferencia y puntos en "Mas formas de pago" (clase pm-collapsed, no .hidden) -->
						<div class="pm-cobro-pagos pm-collapsed" id="pmCobroPagos">
						<div class="col-lg-5 col-md-6 col-sm-12  <?php echo getBehavio($company->type,"app_invoice_billing","divPanelPagosIncome",""); ?> " id="divPaymentOption" >
							<div class="page-header">
								<h3>Pago</h3>
							</div>
							<table class="<?php echo $useMobile == "1" ? "" : "table table-bordered  "  ?>" id="table-resumen" >
								<tbody>
								
								
									
									<tr>
										<th style="text-align:left" >CAMBIO</th>
										<td >
											<input type="text" id="txtChangeAmount" name="txtChangeAmount" readonly class="col-lg-12" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
									</tr>								
									<tr>
										<th style="text-align:left">MON.</th>
										<td >
											<input type="text" id="txtReceiptAmount" name="txtReceiptAmount"  class="col-lg-12 txt-numeric" inputmode="decimal" autocomplete="off" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
										
									</tr>
									
									<tr class="<?php echo getBehavio($company->type,"app_invoice_billing","rowOptionAmountReceiptExtranjera",""); ?>" >
										<th style="text-align:left" >MON. EXT.</th>
										<td >
											<input type="text" id="txtReceiptAmountDol" name="txtReceiptAmountDol"  class="col-lg-12 txt-numeric" inputmode="decimal" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
										
									</tr>
									
									
									<tr class="<?php echo getBehavio($company->type,"app_invoice_billing","rowOptionPaymentExtrasTarjeta",""); ?>" >
										<th style="text-align:left">TARJETA. NAC.</th>
										<td>
											<input type="text" id="txtReceiptAmountTarjeta" name="txtReceiptAmountTarjeta"   class="col-lg-12 txt-numeric" inputmode="decimal" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
										<td style="min-width: 100px;">
											<select name="txtReceiptAmountTarjeta_BankID" id="txtReceiptAmountTarjeta_BankID"  class="">
												<?php
												if (!empty($objListBank)) {
												    foreach ($objListBank as $k => $bank) {
												        $comisionPos    = htmlspecialchars($bank->comisionPos);
												        $comisionSave   = htmlspecialchars($bank->comisionSave);
												        $bankID         = htmlspecialchars($bank->bankID);
												        $bankName       = htmlspecialchars($bank->name);
												        echo "<option data-comision-pos='{$comisionPos}' data-comision-save='{$comisionSave}' value='{$bankID}'>{$bankName}</option>";
												    }
												}
												?>
											</select>
										</td>
										<td>
											<input type="text" id="txtReceiptAmountTarjeta_Reference" name="txtReceiptAmountTarjeta_Reference"   class="col-lg-12" value="" />
										</td>
									</tr>
									<tr class="<?php echo getBehavio($company->type,"app_invoice_billing","rowOptionPaymentExtrasTarjeta",""); ?>" >
										<th style="text-align:left">TARJETA. EXT.</th>
										<td>
											<input type="text" id="txtReceiptAmountTarjetaDol" name="txtReceiptAmountTarjetaDol"   class="col-lg-12 txt-numeric" inputmode="decimal" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
										<td>
											<select name="txtReceiptAmountTarjetaDol_BankID" id="txtReceiptAmountTarjetaDol_BankID"  class="">
												<?php
												if (!empty($objListBank)) {
												    foreach ($objListBank as $k => $bank) {
                                                        $comisionPos    = htmlspecialchars($bank->comisionPos);
                                                        $comisionSave   = htmlspecialchars($bank->comisionSave);
												        $bankID         = htmlspecialchars($bank->bankID);
												        $bankName       = htmlspecialchars($bank->name);
												        echo "<option data-comision-pos='{$comisionPos}' data-comision-save='{$comisionSave}' value='{$bankID}'>{$bankName}</option>";
												    }
												}
												?>
											</select>
										</td>
										<td>
											<input type="text" id="txtReceiptAmountTarjetaDol_Reference" name="txtReceiptAmountTarjetaDol_Reference"   class="col-lg-12" value="" />
										</td>
									</tr>
									
									<tr class="<?php echo getBehavio($company->type,"app_invoice_billing","rowOptionPaymentExtras",""); ?>" >
										<th style="text-align:left">TRANS. NAC.</th>
										<td >
											<input type="text" id="txtReceiptAmountBank" name="txtReceiptAmountBank"  class="col-lg-12 txt-numeric" inputmode="decimal" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
										<td>
											<select name="txtReceiptAmountBank_BankID" id="txtReceiptAmountBank_BankID"  class="">
												<?php
												if (!empty($objListBank)) {
												    foreach ($objListBank as $k => $bank) {
                                                        $comisionPos    = htmlspecialchars($bank->comisionPos);
                                                        $comisionSave   = htmlspecialchars($bank->comisionSave);
												        $bankID         = htmlspecialchars($bank->bankID);
												        $bankName       = htmlspecialchars($bank->name);
												        echo "<option data-comision-pos='{$comisionPos}' data-comision-save='{$comisionSave}' value='{$bankID}'>{$bankName}</option>";
												    }
												}
												?>
											</select>
										</td>
										<td>
											<input type="text" id="txtReceiptAmountBank_Reference" name="txtReceiptAmountBank_Reference"   class="col-lg-12" value="" />
										</td>
									</tr>
									<tr class="<?php echo getBehavio($company->type,"app_invoice_billing","rowOptionPaymentExtras",""); ?>" >
										<th style="text-align:left">TRANS. EXT.</th>
										<td >
											<input type="text" id="txtReceiptAmountBankDol" name="txtReceiptAmountBankDol"  class="col-lg-12 txt-numeric" inputmode="decimal" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
										<td>										
											<select name="txtReceiptAmountBankDol_BankID" id="txtReceiptAmountBankDol_BankID"  class="">
												<?php
												if (!empty($objListBank)) {
												    foreach ($objListBank as $k => $bank) {
                                                        $comisionPos    = htmlspecialchars($bank->comisionPos);
                                                        $comisionSave   = htmlspecialchars($bank->comisionSave);
												        $bankID         = htmlspecialchars($bank->bankID);
												        $bankName       = htmlspecialchars($bank->name);
												        echo "<option data-comision-pos='{$comisionPos}' data-comision-save='{$comisionSave}' value='{$bankID}'>{$bankName}</option>";
												    }
												}
												?>
											</select>										
										</td>
										<td>
											<input type="text" id="txtReceiptAmountBankDol_Reference" name="txtReceiptAmountBankDol_Reference"   class="col-lg-12" value="" />
										</td>
									</tr>
									
									<tr class="<?php echo getBehavio($company->type,"app_invoice_billing","rowOptionPaymentExtras",""); ?>" >
										<th style="text-align:left" >PT</th>
										<td >
											<input type="text" id="txtReceiptAmountPoint" name="txtReceiptAmountPoint"  class="col-lg-12 txt-numeric" inputmode="decimal" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
									</tr>

									<!-- Pago con Notas de Credito del cliente: solo contado, misma moneda de la factura; el servidor consume las NC mas antiguas primero -->
									<tr id="rowReceiptAmountNoteCredit" class="pm-fila-nota-credito" >
										<th style="text-align:left" >NOTAS CRÉD.</th>
										<td colspan="3" >
											<input type="text" id="txtReceiptAmountNoteCredit" name="txtReceiptAmountNoteCredit"  class="col-lg-12 txt-numeric" inputmode="decimal" autocomplete="off" value="" placeholder="0.00" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
											<div class="pm-nc-info">
												<span class="pm-nc-saldo">Disponible: <b id="lblNoteCreditAvailable">0.00</b></span>
												<span class="pm-nc-mensaje" id="lblNoteCreditMessage"></span>
											</div>
										</td>								
									</tr>
									
									
								</tbody>
							</table>
						</div>
							<button type="button" class="pm-btn-mas-pagos hidden" id="pmBtnMasPagos" aria-expanded="false">Más formas de pago</button>
						</div><!-- End .pm-cobro-pagos  -->
						</div><!-- End .pm-cobro-cuerpo  -->

						<!-- Botonera de acciones (REGISTRAR/APLICAR, NUEVA, IMPRIMIR, ELIMINAR, COCINA, BAR, workflow, abrir caja) -->
						<?php if($useMobile != "1")	{ ?>
							<div class="row" id="rowBotoneraFacturaFila2">
								<br id="saltoDeLineaFila2" />
								<div class="col col-lg-2">
									<a href="javascript:void(0);" class="btn btn-flat btn-info btn-block hidden btn-comando-factura" id="btnNew"><i class="icon16 i-checkmark-4"></i> NUEVA FAC</a>
								</div>

								<div class="col col-lg-2" id="registrarFacturaNueva">
									<?php
									if ($objParameterInvoiceAutoApply == "true"){
										?>
										<a href="javascript:void(0);" class="btn btn-warning  btn-block hidden btn-comando-factura" id="btnAcept"><i class="icon16 i-checkmark-4"></i>
										<?php echo getBehavio($company->type,"core_web_language_workflowstage","billing_APLICAR","APLICAR" ) ?>
										</a>
										<?php
									}
									else{
										?>
										<a href="javascript:void(0);" class="btn btn-warning  btn-block hidden btn-comando-factura" id="btnAcept"><i class="icon16 i-checkmark-4"></i>
										<?php echo getBehavio($company->type,"core_web_language_workflowstage","billing_REGISTRAR","REGISTRAR") ?>
										</a>
										<?php
									}
									?>
								</div>

								<div class="col col-lg-2 showPanelEdicion">
									<a href="javascript:void(0);" class="btn btn-flat btn-danger btn-block hidden btn-comando-factura" id="btnDelete"><i class="icon16 i-remove "></i> ELIMINAR FAC</a>
								</div>
								<div class="col col-lg-2 showPanelEdicion">
									<a href="javascript:void(0);" class="btn btn-flat btn-primary btn-block hidden btn-comando-factura" id="btnPrinter"><i class="icon16 i-print "></i> IMPRIMIR</a>
								</div>
								<div class="col col-lg-2 showComandoDeCocina">
									<a href="javascript:void(0);" class="btn btn-flat btn-primary btn-block hidden btn-comando-factura" id="btnFooter"><i class="icon16 i-print "></i> <?php echo getBehavio($company->type,"app_invoice_billing","lablBotunCocina","COCINA"); ?></a>
								</div>
								<div class="col col-lg-2" id="showCommandBar">
									<a href="javascript:void(0);" class="btn btn-flat btn-primary btn-block hidden btn-comando-factura" id="btnBar"><i class="icon16 i-print "></i> BAR</a>
								</div>

							</div>

							<div class="row" id="rowBotoneraFacturaFila3">
								<br id="saltoDeLineaFila3" />
								<div class="col col-lg-2 showRestaurante">
									<a href="javascript:void(0);" class="btn btn-flat btn-primary btn-block btn-comando-factura" id="btnOptionPago"><i class="icon16 i-arrow-down-12 "></i> PROCESAR PAGO</a>
								</div>
								<div class="col col-lg-2 showRestaurante">
									<a href="javascript:void(0);" class="btn btn-flat btn-primary btn-block btn-comando-factura" id="btnVeDetalleFactura"><i class="icon16 i-accessibility "></i> <?php echo getBehavio($company->type,"app_invoice_billing","lablBotunVerDetalle","DETALLE"); ?>  </a>
								</div>
							</div>

							<div class="row" id="rowBotoneraFacturaFila4">
								<div id="workflowLink">
								</div>
								<div id="divPanelOpenCash">
									<div class="col col-lg-2">
										<a href="javascript:void(0);" class="btn btn-flat btn-primary btn-block hidden btn-comando-factura" id="btnAbrirCaja"><i class="icon16 i-print "></i> ABRIR CAJA</a>
									</div>
								</div>
								<?php echo getBahavioSession($company->type,'app_invoice_billing','botonRegresarDuplcado','',$objListCompanyPageSetting) ?>
							</div>
						<?php } ?>
					</aside><!-- End .pm-col-cobro  -->
					</div><!-- End .pm-layout  -->

					<!--
						Rediseño v3: panel flotante izquierdo (Ayuda / Herramientas).
						Dentro de form#form-new-invoice (los txtTool* tienen name) y ANTES de #mySidebar: no es ancestro de ninguna sidebar.
						Oculto a la izquierda dejando visible la pestaña #pmPanelAuxAsa; hover (escritorio) o toque (tactil, clase pm-aux-abierto).
						Logica en posme-invoice-billing-news.js (seccion 7).
					-->
					<div id="pmPanelAux" class="pm-panel-aux <?php echo $useMobile == "1" ? "pm-aux-movil" : ""; ?>">
						<div class="pm-panel-aux-cuerpo" id="pmPanelAuxCuerpo">

						<div class="col-lg-3 <?php echo getBehavio($company->type,"app_invoice_billing","panelResumenFacturaTool",""); ?>   " id="panelResumenFacturaTool" >
							<div class="page-header">
								<h3>Tool Calcular Monto sin Iva</h3>
							</div>
							<table class="<?php echo $useMobile == "1" ? "" : "table table-bordered "  ?>"  >
								<tbody>
									<tr>
										<th style="width:200px;text-align:left;" >MONTO</th>
										<td >
											<input type="text" id="txtToolMontoConIva" name="txtToolMontoConIva"  class="col-lg-12" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
									</tr>
									<tr>
										<th style="text-align:left"></th>
										<td >
											<a href="javascript:void(0);" class="btn btn-warning  btn-block" id="txtToolCalcular"><i class="icon16 i-checkmark-4"></i> CALCULAR</a>
										</td>
									</tr>
									<tr>
										<th style="text-align:left">MONTO SIN IVA</th>
										<td >
											<input type="text" id="txtToolMontoSinIva" name="txtToolMontoSinIva"  class="col-lg-12" value="" style="text-align:<?php echo $useMobile != "1" ? "right" : "left"  ?>"/>
										</td>
									</tr>
								</tbody>
							</table>
						</div>



						<div class="col-lg-3 col-sm-12 <?php echo getBehavio($company->type,"app_invoice_billing","panelResumenFactura",""); ?>   " id="panelResumenFactura" >
							<div class="page-header">
								<h3 id="labelRef" >Ref.</h4>
							</div>
							<ul class="list-unstyled">
								<li><h3>CC: <span class="red-smooth">*</span></h3></li>
								<li><i class="icon16 i-arrow-right-3"></i>Resumen de la factura</li>
								<li><strong>Atajos de teclado</strong></li>
								<li><i class="icon16 i-arrow-right-3"></i>Scaner vacio: Enter = Abrir cobro (Cordobas)</li>
								<li><i class="icon16 i-arrow-right-3"></i>Scaner: ++texto + Enter = Buscar producto</li>
								<li><i class="icon16 i-arrow-right-3"></i>Scaner: Control + k = Nueva factura</li>
								<li><i class="icon16 i-arrow-right-3"></i>Scaner: Control + i = Abrir caja</li>
								<li><i class="icon16 i-arrow-right-3"></i>Scaner: Control + m = Reimprimir factura anterior</li>
								<li><i class="icon16 i-arrow-right-3"></i>Ingreso Cordobas: Enter = Pasar a Dolares</li>
								<li><i class="icon16 i-arrow-right-3"></i>Ingreso Dolares: Enter = Registrar factura</li>
								<li><i class="icon16 i-arrow-right-3"></i>Ingreso Dolares: Control + a = Registrar y aplicar</li>
								<li><i class="icon16 i-arrow-right-3"></i>Ingreso Dolares: Control + b = Regresar al scaner</li>
								<li><i class="icon16 i-arrow-right-3"></i>Cobro abierto: Esc = Cerrar cobro</li>

							</ul>

						</div>

						</div><!-- End .pm-panel-aux-cuerpo  -->
						<button type="button" class="pm-panel-aux-asa" id="pmPanelAuxAsa" aria-controls="pmPanelAuxCuerpo" aria-expanded="false" title="Ayuda y herramientas">
							<span class="pm-panel-aux-asa-texto">Ayuda / Herramientas</span>
						</button>
					</div><!-- End .pm-panel-aux  -->                                       
				</div>
			
				
				<!-- Barra Lateral -->
				<div id="mySidebar" class="sidebar" style="background-color:white">
					<div class="sidebar-content"> 
					
						<div class="row">
							<div id="siderbar_content_right">
							</div>
						</div>
						
						<div class="row" id="divPanelPaymentSideBar" >
							<div class="col-md-12">
								<a href="javascript:void(0);" class="btn btn-flat btn-danger btn-block" id="btnRollbackPayment">
									<i class="icon16 i-arrow-bottom"></i> Regresar
								</a>
							</div>	
						</div>
					<div>
				</div>


				<!-- Barra Lateral Factura-->
				<div id="mySidebarFactura" class="sidebar" style="background-color:white">
					<div class="sidebar-content"> 
						<div id="siderbar_content_right_factura">
						</div>
						
						
						<div class="row" id="divPanelFacturaSideBarComandos" >				
						</div>
						<br/>
						<div class="row" id="divPanelFacturaSideBar" >
							<div class="col col-lg-2">
								<a href="javascript:void(0);" class="btn btn-flat btn-danger btn-block" id="btnRollbackFactura"><i class="icon16 i-arrow-bottom "></i> REGRESAR</a>						
							</div>	
							<div class="col col-lg-2">
								<a href="javascript:void(0);" class="btn btn-flat btn-success btn-block" id="btnSaveInvoice"><i class="icon16 i-arrow-bottom "></i> GUARDAR MESA</a>
							</div>	
						</div>
						
						<br/>

						<div class="mt-5 custom-table-container-categorias">
							<div style="width: 98%; margin: 0 auto;">
								<div class="row custom-table-categorias">
									<?php
									if (isset($objListInventoryCategoryRestaurant)):
										foreach($objListInventoryCategoryRestaurant as $k=>$category):
											?>
											<div class="col-md-2 item-categoria lazy-background"
													data-bg="<?= $category->description ?>"
													data-value="<?= $category->inventoryCategoryID ?>"
													data-parent="<?= $category->inventoryCategoryID?>"
													data-filter="[data-value='<?= $category->inventoryCategoryID ?>']"
													onclick="fnSelectCellCategoryInventory(this)">
												<span class="badge badge-success text-overlay-categoria"><?= $category->name; ?></span>
												<div class="overlay">
												</div>
											</div>
										<?php
										endforeach;
									endif;
									?>
								</div>
							</div>
						</div>
						<div id="row-items">

						</div>	
					</div>
				</div>


				<!-- Barra Lateral Zona-->
				<div id="mySidebarZona" class="sidebar hidden" style="background-color:white">
					<div class="sidebar-content"> 
					<div id="siderbar_content_right_zona">
					</div>
					<div class="row" id="divPanelFacturaSideZona" >			
						<div class="container mt-5">
							<table class="table custom-table-zalones">
								<tbody>
									<?php foreach ($objListZone as $index => $item): ?>
										<?php if ($index % 3 == 0): ?>
											<tr>
										<?php endif; ?>
										<td class="container-overlay" style="background-image: url('<?= $item->reference1 ?>'); background-size: 180%; background-repeat: no-repeat;" 
											ondblclick="fnSelectCellZone(this)" data-value="<?= $item->catalogItemID; ?>"> 
											<span class="badge badge-success text-overlay" ><?= $item->display; ?></span>
											<div class="overlay"> 											
											</div>
										</td>
										<?php if ($index % 3 == 2): ?>
											</tr>
										<?php endif; ?>
									<?php endforeach; ?>
									<?php if (count($objListZone) % 3 != 0): ?>
										</tr>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
					</div>
					
					</br>
					
					
					<div class="row" id="divPanelFacturaZona" >
						<div class="col col-lg-12">
							<a href="javascript:void(0);" class="btn btn-flat btn-danger btn-block" id="btnRollbackZona"><i class="icon16 i-arrow-bottom "></i> Regresar</a>
						</div>	
					</div>
					</div>
				</div>
				
				
				<!-- Barra Lateral Mesa-->
				<div id="mySidebarMesa" class="sidebar hidden" style="background-color:white">
					<div class="sidebar-content"> 
					<div id="siderbar_content_right_mesa">
					</div>
					
					<div class="row" id="divPanelFacturaSideMesa" >				
						<div class="container mt-5">
							<table class="table custom-table-mesas">
								<tbody id="mesa-body"></tbody>
							</table>
						</div>
					</div>
					
					</br>
					
					
					<div class="row" id="divPanelFacturaMesa" >
						<div class="col-md-6">
							<a href="javascript:void(0);" class="btn btn-flat btn-warning btn-block" id="btnRollbackZonas"><i class="icon16 i-arrow-left "></i> Zonas</a>
						</div>	
						<div class="col-md-6">
							<a href="javascript:void(0);" class="btn btn-flat btn-danger btn-block" id="btnRollbackMesa"><i class="icon16 i-arrow-bottom "></i> Regresar</a>
						</div>
					</div>
					</div>
				</div>
				
			</form>
			<!-- /body -->
		
			<div id="modalCargandoDatos" style="display:flex">
				<h3 id="title-modal">ESPERE UN MOMENTO<h3/>
				<img class="img-fluid" style="height: 80px;" src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/img/loading.gif" />
			</div>
			
			<?php
				helper_getHtmlOfModalDialog("ModalCargandoDatos","modalCargandoDatos","fnAceptarModalDialogCargandoDatos",false);
			?>
			<style>
				.modal-customer1-ModalCargandoDatos{
					background-color: rgba(0, 0, 0, 1) !important;
					display			:flex;
				}
			</style>
			
			
			<div id="modalActualizandoCatalogo" style="display:none">
				<h3 id="title-modal">ACTUALIZANDO CATALOGO, POR FAVOR ESPERE...<h3/>
				<img class="img-fluid" style="height: 80px;" src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/img/loading.gif" />
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalActualizandoCatalogo","modalActualizandoCatalogo","",false);
			?>

			<!-- ventana opciones de impresion (estilo en core_template/posme_v2_print_dialog) -->
			<?php echo view('core_template/posme_v2_print_dialog'); ?>
			<div id="modalDialogHtmlPrinterV2" style="display:none">
				<div class="pv2pd">
					<div class="pv2pd-head">
						<div class="pv2pd-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg></div>
						<div class="pv2pd-head-text">
							<p class="pv2pd-title">Opciones de impresion</p>
							<p class="pv2pd-sub">Elige el formato de impresion</p>
						</div>
					</div>
					<div class="pv2pd-body">
						<a href="javascript:void(0);" class="pv2pd-opt hidden btnAceptarModalOpcionesImpresion" id="btnAceptarDialogPrinterV2AceptarTabla"><span class="pv2pd-opt-text"><?php echo getBehavio($company->type,"app_invoice_billing","labelPrinterTabla","Tabla"); ?></span><span class="pv2pd-opt-arrow">&rsaquo;</span></a>
						<a href="javascript:void(0);" class="pv2pd-opt btnAceptarModalOpcionesImpresion" id="btnAceptarDialogPrinterV2AceptarDocument"><span class="pv2pd-opt-text"><?php echo getBehavio($company->type,"app_invoice_billing","labelPrinterPreview","Preview"); ?></span><span class="pv2pd-opt-arrow">&rsaquo;</span></a>
						<a href="javascript:void(0);" class="pv2pd-opt btnAceptarModalOpcionesImpresion <?php echo getBehavio($company->type,"app_invoice_billing","divOpcionViewA4","hidden"); ?> " id="btnAceptarDialogPrinterV2AceptarDocumentA4"><span class="pv2pd-opt-text"><?php echo getBehavio($company->type,"app_invoice_billing","labelPrinterPreviewA4","Preview A4"); ?></span><span class="pv2pd-opt-arrow">&rsaquo;</span></a>
						<a href="javascript:void(0);" class="pv2pd-opt btnAceptarModalOpcionesImpresion <?php echo getBehavio($company->type,"app_invoice_billing","divOpcionViewA4White","hidden"); ?> " id="btnAceptarDialogPrinterV2AceptarDocumentA4White"><span class="pv2pd-opt-text"><?php echo getBehavio($company->type,"app_invoice_billing","labelPrinterPreviewA4White","Preview A4 Blanco"); ?></span><span class="pv2pd-opt-arrow">&rsaquo;</span></a>
						<a href="javascript:void(0);" class="pv2pd-opt hidden btnAceptarModalOpcionesImpresion" id="btnAceptarDialogPrinterV2AceptarDirect"><span class="pv2pd-opt-text"><?php echo getBehavio($company->type,"app_invoice_billing","labelPrinterDirect","Directa"); ?></span><span class="pv2pd-opt-arrow">&rsaquo;</span></a>
					</div>
					<div class="pv2pd-foot">
						<button type="button" class="pv2pd-btn btnCerrarModalOpcionesImpresion" data-dismiss="modal" id="btnCloseModalOpcionesImpresion">Cerrar</button>
					</div>
				</div>
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalOpcionesImpresion","modalDialogHtmlPrinterV2","fnAceptarModalDialogHtmlPrinterV2",false);
			?>
			
			
			<div id="modalBodyHtmlBackToList" style="display:none">
				<h3>REGRESAR A LA LISTA DE FACTURA</h3>
				<br />
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalBackToList","modalBodyHtmlBackToList","fnAceptarModalBackToList",true);
			?>

			<div id="modalDelteInvoice" style="display:none">
				<h3>¿SEGURO DESEA ELIMINAR LA FACTURA SELECCIONADA?</h3>
				<br/>
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalDeleteInvoice","modalDelteInvoice","fnAceptarModalDeleteInvoice",true);
			?>


            <div id="modalBodyHtmlInfoProducto" class="pm-info-producto" style="display:none">
                <!-- Encabezado: nombre, codigo y resumen de la linea -->
                <div class="pm-info-header">
                    <div class="pm-info-icono"><i class="fas fa-box-open"></i></div>
                    <div class="pm-info-titulos">
                        <span class="pm-info-etiqueta">Información del producto</span>
                        <h3 id="pmInfoNombre">PRODUCTO</h3>
                        <span class="pm-info-codigo" id="pmInfoCodigo"></span>
                    </div>
                </div>
                <div class="pm-info-resumen">
                    <div class="pm-info-dato"><span>Cantidad</span><strong id="pmInfoCantidad">0</strong></div>
                    <div class="pm-info-dato"><span>Precio</span><strong id="pmInfoPrecio">0.00</strong></div>
                    <div class="pm-info-dato"><span>Sub total</span><strong id="pmInfoSubtotal">0.00</strong></div>
                </div>

                <div class="pm-info-cuerpo">
                    <div class="pm-info-campo">
                        <label for="selectPrecio">Precio</label>
                        <select class="pm-select" id="selectPrecio"></select>
                    </div>
                    <div class="pm-info-campo">
                        <label for="selectVendedor">Vendedor</label>
                        <select class="pm-select" id="selectVendedor">
                            <?php
                            $count					= 0;
                            $employerDefault 		= "true"; //$objParameterINVOICE_BILLING_EMPLOYEE_DEFAULT;

                            if($objListEmployee)
                                foreach($objListEmployee as $employee){
                                    if($count == 0 && $employerDefault == "true")
                                        echo "<option value='".$employee->entityID."' selected >".$employee->firstName."</option>";
                                    else
                                        echo "<option value='".$employee->entityID."'  >".$employee->firstName."</option>";
                                    $count++;
                                }
                            ?>
                        </select>
                    </div>
                    <div class="pm-info-campo">
                        <label for="txtSerieProducto">Serie</label>
                        <input class="form-control" type="text" id="txtSerieProducto" value="" autocomplete="off" />
                    </div>
                    <div class="pm-info-campo">
                        <label for="txtReferenciaProducto">Referencia</label>
                        <input class="form-control" type="text" id="txtReferenciaProducto" value="" autocomplete="off" />
                    </div>

                    <!-- Descuento de la linea (solo con INVOICE_BILLING_DISCOUNT_BY_ITEM = true; se muestra por JS) -->
                    <div class="pm-info-descuento hidden" id="pmInfoDescuento">
                        <div class="pm-info-descuento-titulo">
                            <span><i class="fas fa-tags"></i> Descuento del producto</span>
                            <small><i class="fas fa-lock"></i> Requiere autorización</small>
                        </div>
                        <div class="pm-info-descuento-campos">
                            <div class="pm-info-campo">
                                <label for="txtInfoDescuentoPct">Descuento %</label>
                                <div class="pm-info-input-sufijo">
                                    <input class="form-control" type="text" inputmode="decimal" id="txtInfoDescuentoPct" value="0" autocomplete="off" />
                                    <span>%</span>
                                </div>
                            </div>
                            <div class="pm-info-campo">
                                <label for="txtInfoDescuentoMonto">Descuento monto</label>
                                <div class="pm-info-input-sufijo">
                                    <input class="form-control" type="text" inputmode="decimal" id="txtInfoDescuentoMonto" value="0.00" autocomplete="off" />
                                </div>
                            </div>
                        </div>
                        <div class="pm-info-descuento-neto">
                            <span>Sub total con descuento</span>
                            <strong id="pmInfoNeto">0.00</strong>
                        </div>
                        <div class="pm-info-aviso hidden" id="pmInfoDescuentoAviso"></div>
                    </div>
                </div>
                <input type="hidden" id="indexTransctionMasterDetail" value="" />
            </div>
            <?php
            helper_getHtmlOfModalDialog("ModalInfoProducto","modalBodyHtmlInfoProducto","fnAceptarModalInfoProducto",true);
            ?>
			
			
			<div id="ModalCustomCocinaBodyV2" style="display:none">
				<h3>Impresion de cocina</h3>
				</br>	
				<button type="button" class="btn btn-flat btn-block btnCerrarModalCustomCocinaV2 " data-dismiss="modal" id="btnCloseModalImpresionCocinV2">Cerrar</button>
				</br>
				<a href="javascript:void(0);" class="btn btn-primary hidden btn-flat btn-block" id="btnAceptarDialogCocinaV2">Aceptar</a>
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalCustomCocinaV2","ModalCustomCocinaBodyV2","fnAceptarModalImpresionCocinaV2",false);
			?>
						
			
			
			<div id="customModalImprimirComanaBarBody" style="display:none">
				<h3>Imprimir comanda bar</h3>
				<br/>
				<button type="button" class="btn btn-default btn-flat btn-block" data-dismiss="modal" id="btnCancelarComandaBar">Cerrar</button>
				<br/>
				<a href="javascript:void(0);" class="btn btn-primary hidden btn-flat btn-block" id="btnAceptarDialogBarV2">Aceptar</a>
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalImprimirComandaBar","customModalImprimirComanaBarBody","",false);				
			?>

			<div id="ModalCodigoCajaBody" style="display:none">
				<h3>Codigo de caja</h3>
				
				<input type="text" id="txtClaveOpenCash" autocomplete="off" class="form-control" placeholder="Código de caja" />
				<span id="errorMessageOpenCash" style="color: red; display: none;">Por favor, ingresa un código.</span>
					
				<br/>
				<button type="button" class="btn btn-default btn-flat btn-block" data-dismiss="modal" id="btnCancelarCashOpen"> Cerrar</button>
				<br/>
				<a href="javascript:void(0);" class="btn btn-primary btn-flat btn-block" id="btnAceptarClaveOpenCash">Aceptar</a>
					
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalCodigoCaja","ModalCodigoCajaBody","",false);
			?>

			<!-- Autorizacion del descuento por linea / global (INVOICE_BILLING_DISCOUNT_BY_ITEM). La clave se valida en el servidor. -->
			<div id="ModalAutorizarDescuentoBody" style="display:none">
				<h3>Autorizar descuento</h3>
				<br/>
				<input type="password" id="txtClaveDescuento" name="txtClaveDescuento" autocomplete="new-password" class="form-control" placeholder="Clave de autorización" />
				<span id="errorMessageClaveDescuento" style="color: red; display: none;"></span>
				<br/>
				<button type="button" class="btn btn-default btn-flat btn-block" id="btnCancelarClaveDescuento">Cancelar</button>
				<br/>
				<a href="javascript:void(0);" class="btn btn-primary btn-flat btn-block" id="btnAceptarClaveDescuento">Aceptar</a>
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalAutorizarDescuento","ModalAutorizarDescuentoBody","",false,false);
			?>
			
			
			
			
			<div id="customModalIrAMesaBody" style="display:none;text-align: -webkit-center;">
				<h3>Ir a mesa</h3>
				<input type="text" id="txtMesaOcupada" class="hidden" >
				<br/>
				<table>
					<tr>
						<td>
							<button type="button" class="btnCerrarModalIrMesaDocumentDialogCustom"  id="btnCancelarIrMesa">Cerrar</button>
						</td>
						<td>				
							<button type="button" class="btnAceptarModalIrMesaDocumentDialogCustom" id="btnAceptarMesaBussyV2">Aceptar</a>
						</td>
					</tr>
				</table>
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalIrMesaDocumentDialogCustom","customModalIrAMesaBody","",false);				
			?>

			
			<div id="modalPrinterDocumentBody" style="display:none">
				<div class="pv2pd">
					<div class="pv2pd-head">
						<div class="pv2pd-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg></div>
						<div class="pv2pd-head-text">
							<p class="pv2pd-title">Imprimir documento</p>
							<p class="pv2pd-sub">Aceptar para imprimir</p>
						</div>
					</div>
				</div>
			</div>
			<?php
				helper_getHtmlOfModalDialog("ModalPrinterDocumentDialogCustom","modalPrinterDocumentBody","fnAceptarModalModalPrinterDocumentDialogCustom",true);				
			?>
			
			
			
			
			<div id="labelTotalAlternativo"  class="<?php echo getBehavio($company->type,"app_invoice_billing","panelLabelSumaryAlternativo","hidden"); ?>" >
				<div class="col col-lg-2 text-right">
					<h2>TOTAL: <span class="invoice-num red" id="txtTotalAlternativo">0.00</span></h2>
				</div>
			</div>
			
	
	</div>
</div>

<div class="row"> 
	<div id="email" class="col-lg-12">
	</div>
	<!-- End #email  -->
</div>
<!-- End .row-fluid  -->

<!-- Rediseño: barra fija inferior para telefono (<=767px): total + cambio + COBRAR (abre el panel de cobro como hoja inferior). Sin inputs. Logica en posme-invoice-billing-news.js -->
<div id="pmBarraMovil" class="pm-barra-movil">
	<div class="pm-barra-movil-total">
		<span class="pm-barra-movil-label">TOTAL</span>
		<span class="pm-barra-movil-monto" id="pmBarraMovilMonto">0.00</span>
	</div>
	<div class="pm-barra-movil-total pm-barra-movil-cambio">
		<span class="pm-barra-movil-label">CAMBIO</span>
		<span class="pm-barra-movil-monto pm-barra-movil-monto-cambio" id="pmBarraMovilCambio">0.00</span>
	</div>
	<button type="button" class="pm-barra-movil-btn" id="pmBarraMovilRegistrar">COBRAR</button>
</div>
<?php echo getBehavio($company->type,"app_invoice_billing","divTraslateElement",""); ?>  

<?php echo getBahavioDB($company->type,"app_invoice_billing","divTraslateElement",""); ?>  
 