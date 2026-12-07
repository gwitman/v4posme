<?php helper_getHtmlOfReportFilterOpen("Reporte de caja", "💵", "Caja"); ?>

	<div class="prf-field">
		<label class="pv2-label" for="txtStartOn">Fecha inicial</label>
		<input class="form-control" type="text" name="txtStartOn" id="txtStartOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtEndOn">Fecha final</label>
		<input class="form-control" type="text" name="txtEndOn" id="txtEndOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtHourStartOn">Hora inicial</label>
		<input class="form-control" type="text" inputmode="numeric" maxlength="2" name="txtHourStartOn" id="txtHourStartOn" value="00" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtHourEndOn">Hora final</label>
		<input class="form-control" type="text" inputmode="numeric" maxlength="2" name="txtHourEndOn" id="txtHourEndOn" value="23" autocomplete="off">
	</div>

	<div class="prf-field">
		<label class="pv2-label" for="txtUserID">Usuario</label>
		<select name="txtUserID" id="txtUserID" class="form-control">
				<?php
				if($objListaUsuarios["showTodos"] == true)
				{
					echo '<option value="0">TODOS</option>';
				}

				if($objListaUsuarios["user"])
				foreach($objListaUsuarios["user"] as $i){
					echo "<option value='".$i->userID."'>".$i->nickname."</option>";
				}
				?>
		</select>
	</div>

<?php helper_getHtmlOfReportFilterClose(); ?>
