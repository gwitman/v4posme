<?php helper_getHtmlOfReportFilterOpen("Reporte de taller", "🛒", "Compras"); ?>

	<div class="prf-field">
		<label class="pv2-label" for="employerID">Colaboradores</label>
		<select name="employerID" id="employerID" class="form-control" multiple >
				<option value="0">TODOS</option>
				<?php
				if($objListaEmployer)
				foreach($objListaEmployer as $i){
					echo "<option value='".$i->entityID."'>".$i->firstName."</option>";
				}
				?>
		</select>
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtStartOn">Fecha inicial</label>
		<input class="form-control" type="text" name="txtStartOn" id="txtStartOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtEndOn">Fecha final</label>
		<input class="form-control" type="text" name="txtEndOn" id="txtEndOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtCustomerNumber">Código de cliente</label>
		<input type="text" name="txtCustomerNumber" id="txtCustomerNumber" class="form-control" autocomplete="off" />
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtFormato">Formato de visualización</label>
		<select name="txtFormato" id="txtFormato" class="form-control">
			<option value="default" selected>Default</option>
			<option value="tabla">Tabla</option>
		</select>
	</div>

<?php helper_getHtmlOfReportFilterClose(); ?>
