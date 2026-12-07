<?php helper_getHtmlOfReportFilterOpen("Lista de comisiones por acreedor", "🛵", "Recolectores"); ?>

	<div class="prf-field">
		<label class="pv2-label" for="txtStartOn">Fecha inicial</label>
		<input class="form-control" type="text" name="txtStartOn" id="txtStartOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtEndOn">Fecha final</label>
		<input class="form-control" type="text" name="txtEndOn" id="txtEndOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtProviderID">Proveedor</label>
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
