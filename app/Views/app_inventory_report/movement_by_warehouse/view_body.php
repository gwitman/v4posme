<?php helper_getHtmlOfReportFilterOpen("Movimientos por bodega", "📦", "Inventario"); ?>

	<div class="prf-field">
		<label class="pv2-label" for="txtWarehouseID">Bodega</label>
		<select name="txtWarehouseID" id="txtWarehouseID" class="form-control">
				<option></option>
				<?php
				if($objListWarehouse)
				foreach($objListWarehouse as $i){
					echo "<option value='".$i->warehouseID."'>".$i->name."</option>";
				}
				?>
		</select>
	</div>

	<div class="prf-field is-wide">
		<label class="pv2-label" for="txtItemName">Producto</label>
		<input type="hidden" id="txtItemID" name="txtItemID" value="">
		<div class="prf-input-group">
			<input class="form-control" readonly id="txtItemName" type="text" value="" placeholder="Seleccione un producto" autocomplete="off">
			<button class="btn btn-primary" type="button" id="btnSearchItem" title="Buscar producto">
				<i aria-hidden="true" class="i-search-5"></i>
				Buscar
			</button>
			<button class="btn btn-danger" type="button" id="btnClearItem" title="Limpiar producto">
				<i aria-hidden="true" class="i-undo-2"></i>
				Limpiar
			</button>
		</div>
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtStartOn">Fecha inicial</label>
		<input class="form-control" type="text" name="txtStartOn" id="txtStartOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtEndOn">Fecha final</label>
		<input class="form-control" type="text" name="txtEndOn" id="txtEndOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

<?php helper_getHtmlOfReportFilterClose(); ?>
