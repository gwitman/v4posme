<?php helper_getHtmlOfReportFilterOpen("Estado de cuenta", "👥", "Clientes"); ?>

	<div class="prf-field is-wide">
		<label class="pv2-label" for="txtCustomerDescription">Cliente</label>
		<input type="hidden" id="txtCustomerNumber" name="txtCustomerNumber" value="">
		<div class="prf-input-group">
			<input class="form-control" readonly id="txtCustomerDescription" type="text" value="" placeholder="Presione Buscar para elegir el cliente" autocomplete="off">
			<button class="btn btn-primary" type="button" id="btnSearchCustomer" title="Buscar cliente">
				<i aria-hidden="true" class="i-search-5"></i>
				Buscar
			</button>
			<button class="btn btn-danger" type="button" id="btnClearCustomer" title="Limpiar cliente">
				<i aria-hidden="true" class="i-undo-2"></i>
				Limpiar
			</button>
		</div>
	</div>

<?php helper_getHtmlOfReportFilterClose(); ?>
