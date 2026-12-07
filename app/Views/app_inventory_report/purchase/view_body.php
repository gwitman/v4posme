<?php helper_getHtmlOfReportFilterOpen("Compras", "📦", "Inventario"); ?>

	<div class="prf-field">
		<label class="pv2-label" for="txtWarehouseID">Bodega</label>
		<select name="txtWarehouseID" id="txtWarehouseID" class="form-control">
				<option value="0">TODAS</option>
				<?php
				if($objListWarehouse)
				foreach($objListWarehouse as $i){
					echo "<option value='".$i->warehouseID."'>".$i->name."</option>";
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
		<label class="pv2-label" for="txtHoraInicial_hora">Hora inicial</label>
		<?php
		echo helper_GetHtmlControlHora("txtHoraInicial",helper_getDate());
		?>
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtHoraFinal_hora">Hora final</label>
		<?php
		echo helper_GetHtmlControlHora("txtHoraFinal",helper_getDateTime());
		?>
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtProviderID">Proveedores</label>
		<select name="txtProviderID" id="txtProviderID" class="form-control" data-pm-buscar="1">
				<option value="0">TODOS</option>
				<?php
				if($objListProvider)
				foreach($objListProvider as $i){
					echo "<option value='".$i->entityID."'>".$i->firstName."</option>";
				}
				?>
		</select>
	</div>

<?php helper_getHtmlOfReportFilterClose(); ?>
