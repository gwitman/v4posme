<?php
	//tipo de compania para el chip del encabezado (ambar si es demo)
	$cfgCompanyType   = isset($company->type) ? trim((string)$company->type) : "";
	$cfgCompanyIsDemo = strtolower($cfgCompanyType) === "demo";
	$cfgCompanyName   = $objCompanyEdit ? $objCompanyEdit->name : "";
?>
<div class="pv2 pinv pinv-form">

	<!-- encabezado -->
	<div class="pv2-card pv2-header">
		<div class="pv2-header-info">
			<div class="pv2-header-icon"><i class="icon20 i-cogs"></i></div>
			<div>
				<p class="pv2-header-title">Configuración de la empresa
					<?php if($cfgCompanyType !== ""): ?>
					<span class="pv2-chip<?php echo $cfgCompanyIsDemo ? " is-demo" : ""; ?>">Tipo: <?php echo esc($cfgCompanyType); ?></span>
					<?php endif; ?>
				</p>
				<p class="pv2-header-sub"><?php echo esc($cfgCompanyName); ?></p>
			</div>
		</div>
	</div>
	<!-- /encabezado -->

	<input type="hidden" id="companyID" value="<?php echo esc($companyID); ?>" />

	<?php if(empty($canEditParameter)): ?>
	<div class="pinv-empty"><i class="icon16 i-info"></i> No tiene permiso para modificar la configuración de la empresa.</div>
	<?php else: ?>

	<!-- navegacion: tarjetas en PC/tablet -->
	<div class="cfg-nav" id="cfgNav" role="tablist">
		<button type="button" class="cfg-nav-btn" data-sec="compania" role="tab">
			<span class="cfg-nav-ico"><i class="icon16 i-office"></i></span>
			<span class="cfg-nav-text"><span class="cfg-nav-title">Compañía</span><span class="cfg-nav-sub">Nombre, abreviatura y dirección</span></span>
		</button>
		<button type="button" class="cfg-nav-btn" data-sec="parametros" role="tab">
			<span class="cfg-nav-ico"><i class="icon16 i-cog"></i></span>
			<span class="cfg-nav-text"><span class="cfg-nav-title">Parámetros</span><span class="cfg-nav-sub">Comportamiento del sistema</span></span>
			<span class="cfg-nav-badge" id="lblNavParameterDirty" title="Parámetros modificados sin guardar" style="display:none">0</span>
		</button>
		<button type="button" class="cfg-nav-btn" data-sec="pantallas" role="tab">
			<span class="cfg-nav-ico"><i class="icon16 i-cogs"></i></span>
			<span class="cfg-nav-text"><span class="cfg-nav-title">Configuración pantallas</span><span class="cfg-nav-sub">Ajustes por pantalla y elemento</span></span>
		</button>
		<button type="button" class="cfg-nav-btn" data-sec="plantillas" role="tab">
			<span class="cfg-nav-ico"><i class="icon16 i-file"></i></span>
			<span class="cfg-nav-text"><span class="cfg-nav-title">Plantillas</span><span class="cfg-nav-sub">Impresión y textos largos</span></span>
		</button>
		<button type="button" class="cfg-nav-btn" data-sec="logos" role="tab">
			<span class="cfg-nav-ico"><i class="icon16 i-image"></i></span>
			<span class="cfg-nav-text"><span class="cfg-nav-title">Logos</span><span class="cfg-nav-sub">Logos de reportes y tickets</span></span>
		</button>
		<?php if(!empty($canEditConfigFiles)): ?>
		<button type="button" class="cfg-nav-btn" data-sec="archivos" role="tab">
			<span class="cfg-nav-ico"><i class="icon16 i-file"></i></span>
			<span class="cfg-nav-text"><span class="cfg-nav-title">File System</span><span class="cfg-nav-sub">Archivos de app/Config del servidor</span></span>
			<span class="cfg-nav-badge" id="lblNavCfgfDirty" title="Archivo modificado sin guardar" style="display:none">1</span>
		</button>
		<button type="button" class="cfg-nav-btn" data-sec="reset" role="tab">
			<span class="cfg-nav-ico"><i class="icon16 i-loop-4"></i></span>
			<span class="cfg-nav-text"><span class="cfg-nav-title">Reset</span><span class="cfg-nav-sub">Limpiar la BD y renombrar la carpeta</span></span>
		</button>
		<?php endif; ?>
	</div>
	<!-- navegacion: select nativo en telefono -->
	<div class="cfg-nav-mobile">
		<label class="pv2-label" for="cboCfgSection">Sección</label>
		<select class="form-control" id="cboCfgSection" autocomplete="off">
			<option value="compania">Compañía</option>
			<option value="parametros">Parámetros</option>
			<option value="pantallas">Configuración pantallas</option>
			<option value="plantillas">Plantillas</option>
			<option value="logos">Logos</option>
			<?php if(!empty($canEditConfigFiles)): ?>
			<option value="archivos">File System</option>
			<option value="reset">Reset</option>
			<?php endif; ?>
		</select>
	</div>

	<!--Compania: se guarda por AJAX JSON-->
	<form autocomplete="off" onsubmit="return false">
	<div class="pv2-card cfg-section" id="secCompania" data-sec="compania">
		<div class="pv2-detail-head">
			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-office"></i></span> Datos de la compañía</p>
			<div class="pv2-actions">
				<a href="#" class="btn btn-primary btn-sm" id="btnCompanySave"><i class="icon16 i-checkmark-4"></i> Guardar compañía</a>
			</div>
		</div>
		<div class="row">
			<div class="col-xs-12 col-sm-8 form-group">
				<label class="pv2-label" for="txtCompanyName">Nombre</label>
				<input class="form-control" type="text" id="txtCompanyName" maxlength="250" autocomplete="off" value="<?php echo $objCompanyEdit ? esc($objCompanyEdit->name) : ""; ?>">
			</div>
			<div class="col-xs-12 col-sm-4 form-group">
				<label class="pv2-label" for="txtCompanyAbreviature">Abreviatura</label>
				<input class="form-control" type="text" id="txtCompanyAbreviature" maxlength="255" autocomplete="off" value="<?php echo $objCompanyEdit ? esc($objCompanyEdit->abreviature) : ""; ?>">
			</div>
			<div class="col-xs-12 form-group">
				<label class="pv2-label" for="txtCompanyAddress">Dirección</label>
				<textarea class="form-control" id="txtCompanyAddress" rows="3" maxlength="550" autocomplete="off"><?php echo $objCompanyEdit ? esc($objCompanyEdit->address) : ""; ?></textarea>
			</div>
		</div>
		<p class="pv2-help">Estos datos se guardan con su propio botón y afectan a toda la compañía.</p>
	</div>
	</form>

	<!--Parametros: controles SIN atributo name; se guardan por AJAX JSON-->
	<form autocomplete="off" onsubmit="return false">
	<div class="pv2-card cfg-section" id="secParametros" data-sec="parametros">
		<div class="pv2-detail-head">
			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-cog"></i></span> Parámetros <span class="pinv-count" id="lblParameterCount">0</span></p>
			<div class="pv2-actions">
				<a href="#" class="btn btn-default btn-sm" id="btnParameterReload"><i class="icon16 i-rotate"></i> Recargar</a>
				<a href="#" class="btn btn-primary btn-sm" id="btnParameterSave"><i class="icon16 i-checkmark-4"></i> Guardar parámetros <span id="lblParameterDirty"></span></a>
			</div>
		</div>
		<div class="row">
			<div class="col-xs-12 col-sm-6 form-group">
				<label class="pv2-label" for="txtParameterSearch">Buscar</label>
				<input class="form-control" type="search" id="txtParameterSearch" placeholder="Nombre, descripción o valor" autocomplete="off">
			</div>
		</div>
		<p class="pv2-help">Solo se guardan los parámetros modificados (resaltados). Deje vacío el valor personalizado para usar el valor de la empresa.</p>
		<!--una tarjeta por parametro (sin tabla, sin scroll horizontal)-->
		<div class="cuser-param-list" id="tbody_parameter"></div>
		<div class="pinv-empty" id="divParameterEmpty" style="display:none"><i class="icon16 i-info"></i> <span id="lblParameterEmpty"></span></div>
	</div>
	</form>

	<!--Configuracion de pantallas: controles SIN atributo name; cada tarjeta se guarda sola por AJAX JSON-->
	<form autocomplete="off" onsubmit="return false">
	<div class="pv2-card cfg-section" id="secPantallas" data-sec="pantallas">
		<div class="pv2-detail-head">
			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-cogs"></i></span> Configuración de pantallas <span class="pinv-count" id="lblPsnormalCount">0</span></p>
			<div class="pv2-actions">
				<a href="#" class="btn btn-default btn-sm" id="btnPsnormalReload"><i class="icon16 i-rotate"></i> Recargar</a>
				<a href="#" class="btn btn-info btn-sm" id="btnPsnormalFill"><i class="icon16 i-plus"></i> Llenar valores no existentes</a>
			</div>
		</div>
		<div class="row">
			<div class="col-xs-12 col-sm-6 form-group">
				<label class="pv2-label" for="txtPsnormalSearch">Buscar</label>
				<input class="form-control" type="search" id="txtPsnormalSearch" placeholder="Nombre, controlador, elemento o valor" autocomplete="off">
			</div>
		</div>
		<p class="pv2-help">Configuración de la empresa (tb_company_page_setting). Cada tarjeta se guarda con su propio botón. Los registros marcados como Nuevo (demo) se agregan a la empresa solo al guardarlos.</p>
		<div class="pinv-empty cuser-ps-warn" id="divPsnormalWarn" style="display:none"><i class="icon16 i-warning"></i> <span id="lblPsnormalWarn"></span></div>
		<div class="cuser-param-list" id="list_ps_normal"></div>
		<div class="pinv-empty" id="divPsnormalEmpty" style="display:none"><i class="icon16 i-info"></i> <span id="lblPsnormalEmpty"></span></div>
	</div>
	</form>

	<!--Plantillas: controles SIN atributo name; cada tarjeta se guarda sola por AJAX JSON-->
	<form autocomplete="off" onsubmit="return false">
	<div class="pv2-card cfg-section" id="secPlantillas" data-sec="plantillas">
		<div class="pv2-detail-head">
			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Plantillas <span class="pinv-count" id="lblPslargeCount">0</span></p>
			<div class="pv2-actions">
				<a href="#" class="btn btn-default btn-sm" id="btnPslargeReload"><i class="icon16 i-rotate"></i> Recargar</a>
				<!--el editor se abre en otra pestana; el codigo se pasa copiando y pegando-->
				<a href="<?php echo base_url(); ?>/app_config_core/templateEditor" target="_blank" rel="noopener" class="btn btn-primary btn-sm" id="btnTplEditorOpen"><i class="icon16 i-pencil"></i> Abrir editor visual</a>
				<a href="#" class="btn btn-info btn-sm" id="btnPslargeFill"><i class="icon16 i-plus"></i> Llenar valores no existentes</a>
			</div>
		</div>
		<div class="row">
			<div class="col-xs-12 col-sm-6 form-group">
				<label class="pv2-label" for="txtPslargeSearch">Buscar</label>
				<input class="form-control" type="search" id="txtPslargeSearch" placeholder="Nombre, controlador, elemento o valor" autocomplete="off">
			</div>
		</div>
		<p class="pv2-help">Plantillas de impresión y textos largos de la empresa (tb_company_page_setting_large). Cada tarjeta se guarda con su propio botón. Los registros marcados como Nuevo (demo) se agregan a la empresa solo al guardarlos.</p>
		<div class="pinv-empty cuser-ps-warn" id="divPslargeWarn" style="display:none"><i class="icon16 i-warning"></i> <span id="lblPslargeWarn"></span></div>
		<div class="cuser-param-list" id="list_ps_large"></div>
		<div class="pinv-empty" id="divPslargeEmpty" style="display:none"><i class="icon16 i-info"></i> <span id="lblPslargeEmpty"></span></div>
	</div>
	</form>

	<?php if(!empty($canEditConfigFiles)): ?>
	<!--Archivos de configuracion (app/Config): lista, lectura y guardado por AJAX; el editor no tiene atributo name-->
	<form autocomplete="off" onsubmit="return false">
	<div class="pv2-card cfg-section" id="secArchivos" data-sec="archivos">
		<div class="pv2-detail-head">
			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> File System <span class="pinv-count" id="lblCfgfCount">0</span></p>
			<div class="pv2-actions">
				<button type="button" class="btn btn-default btn-sm" id="btnCfgfList"><i class="icon16 i-loop-4"></i> Actualizar lista</button>
			</div>
		</div>
		<p class="pv2-help">Al guardar se valida la sintaxis PHP, se respalda el archivo y se comprueba que el sistema siga respondiendo; si no responde se restaura el original.</p>
		<div id="divCfgfList"><p class="cfgf-hint">Cargando...</p></div>
		<div id="divCfgfEditorBox" class="cfgf-editor-box" style="display:none">
			<div class="cfgf-chips" id="divCfgfFileChips"></div>
			<label class="pv2-label" for="txtCfgfEditor">Contenido del archivo</label>
			<textarea id="txtCfgfEditor" class="cfgf-editor" spellcheck="false" autocomplete="off" autocapitalize="off" autocorrect="off" wrap="off"></textarea>
			<p class="cfgf-hint">Tab inserta una tabulación; Shift+Tab sale del editor. Se conserva el fin de línea original del archivo.</p>
			<label class="cfgf-option is-danger" for="chkCfgfCritical" id="lblCfgfCritical" style="display:none">
				<input type="checkbox" id="chkCfgfCritical" autocomplete="off">
				<span><span class="cfgf-option-title">Entiendo que un error en este archivo puede dejar caído el sistema</span>
				<span class="cfgf-option-desc">Archivo crítico: marque la casilla para habilitar Guardar.</span></span>
			</label>
			<div class="cfgf-btns">
				<button type="button" class="btn btn-primary" id="btnCfgfSave" disabled><i class="icon16 i-checkmark-4"></i> Guardar</button>
				<button type="button" class="btn btn-default" id="btnCfgfDiscard" disabled><i class="icon16 i-undo"></i> Descartar cambios</button>
				<button type="button" class="btn btn-default" id="btnCfgfClose"><i class="icon16 i-remove"></i> Cerrar</button>
			</div>
		</div>
		<div id="divCfgfResult"></div>
	</div>
	</form>

	<!--Reset: limpiar la BD (script_start_clear_base.sql) y renombrar la carpeta del sistema. Al terminar se cierra la sesion-->
	<form autocomplete="off" onsubmit="return false">
	<div class="pv2-card cfg-section" id="secReset" data-sec="reset">
		<div class="pv2-detail-head">
			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-loop-4"></i></span> Reset</p>
		</div>

		<p class="pv2-card-title">Limpiar la base de datos</p>
		<p class="pv2-help">Ejecuta <b>script_start_clear_base.sql</b> sobre la base de datos actual: borra contabilidad, créditos, clientes, transacciones, inventario, bitácoras y notificaciones. Antes se guarda un respaldo completo de la base de datos; si el respaldo falla no se borra nada. Al terminar se cierra la sesión.</p>
		<div class="cfgf-alert is-bad">Esta acción no se puede deshacer desde la pantalla: para recuperar los datos hay que restaurar el respaldo.</div>
		<label class="pv2-label" for="txtResetConfirm">Escriba RESET para confirmar</label>
		<input type="text" class="form-control" id="txtResetConfirm" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="10">
		<div class="cfgf-btns">
			<button type="button" class="btn btn-danger" id="btnResetRun" disabled><i class="icon16 i-loop-4"></i> Ejecutar reset</button>
		</div>
		<div id="divResetResult"></div>

		<hr>
		<p class="pv2-card-title">Renombrar la carpeta del sistema</p>
		<p class="pv2-help">Carpeta actual: <b><?php echo esc(isset($resetFolderName) ? $resetFolderName : ""); ?></b> · APP_COMERCE_NAME: <b><?php echo esc(isset($resetAppName) ? $resetAppName : ""); ?></b>. Se renombra la carpeta y APP_COMERCE_NAME en Constants.php toma el mismo nombre. Las rutas PATH_* de Constants.php no se cambian. Al terminar se cierra la sesión.</p>
		<label class="pv2-label" for="txtResetFolder">Nombre nuevo de la carpeta</label>
		<input type="text" class="form-control" id="txtResetFolder" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="60" placeholder="Letras, números, - y _">
		<div class="cfgf-btns">
			<button type="button" class="btn btn-danger" id="btnResetRename" disabled><i class="icon16 i-checkmark-4"></i> Renombrar carpeta</button>
		</div>
		<div id="divResetRenameResult"></div>
	</div>
	</form>
	<?php endif; ?>

	<?php
		//nombres de los logos (los envia el controlador; si no vienen se usan los 4 de siempre)
		$cfgLogoFiles = (isset($logoFiles) && is_array($logoFiles) && count($logoFiles) > 0) ? array_values($logoFiles) : array("logo-micro-finanza.png", "logo-micro-finanza.jpg", "direct-ticket-logo-micro-finanza.png", "direct-ticket-logo-micro-finanza.jpg");
	?>
	<!--Logos: se envian por AJAX con FormData (logo_1..logo_4); los input file no tienen atributo name-->
	<form autocomplete="off" onsubmit="return false">
	<div class="pv2-card cfg-section" id="secLogos" data-sec="logos">
		<div class="pv2-detail-head">
			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-image"></i></span> Logos</p>
		</div>
		<p class="pv2-help">Adjunte solo los que desea reemplazar. Se acepta PNG o JPG de hasta 1 MB: el servidor convierte cada imagen al formato del nombre (.png o .jpg).</p>
		<div class="cfgf-logo-grid">
			<?php foreach($cfgLogoFiles as $logoIdx => $logoName): $logoN = $logoIdx + 1; ?>
			<div class="cfgf-logo" id="divLogo<?php echo $logoN; ?>">
				<p class="cfgf-logo-name"><?php echo esc($logoName); ?></p>
				<span class="cfgf-logo-cap">Actual</span>
				<div class="cfgf-logo-box">
					<img class="cfgf-logo-img jsLogoCur" id="imgLogoCur<?php echo $logoN; ?>" data-name="<?php echo esc($logoName); ?>" alt="Logo actual <?php echo esc($logoName); ?>" style="display:none">
					<span class="cfgf-hint" id="lblLogoCur<?php echo $logoN; ?>">Cargando...</span>
				</div>
				<label class="pv2-label" for="fileLogo<?php echo $logoN; ?>">Nueva imagen PNG o JPG (máx. 1 MB)</label>
				<input type="file" class="form-control cfgf-logo-file" id="fileLogo<?php echo $logoN; ?>" data-n="<?php echo $logoN; ?>" data-field="logo_<?php echo $logoN; ?>" data-target="<?php echo esc($logoName); ?>" accept="image/png,image/jpeg" autocomplete="off">
				<img class="cfgf-logo-img cfgf-logo-prev" id="imgLogoPrev<?php echo $logoN; ?>" alt="Vista previa de <?php echo esc($logoName); ?>" style="display:none">
				<p class="cfgf-hint" id="lblLogoInfo<?php echo $logoN; ?>"></p>
				<div class="cfgf-btns">
					<button type="button" class="btn btn-default btn-sm cfgf-logo-clear" data-n="<?php echo $logoN; ?>" style="display:none"><i class="icon16 i-remove"></i> Quitar</button>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<label class="cfgf-option" for="chkLogoSame">
			<input type="checkbox" id="chkLogoSame" autocomplete="off" disabled>
			<span><span class="cfgf-option-title">Usar el mismo logo para los 4</span>
			<span class="cfgf-option-desc">Disponible cuando hay exactamente una imagen adjunta.</span></span>
		</label>
		<div class="cfgf-btns">
			<button type="button" class="btn btn-primary" id="btnLogoSend" disabled><i class="icon16 i-upload"></i> Enviar logos</button>
		</div>
		<div id="divLogoResult"></div>
	</div>
	</form>

	<?php endif; ?>

</div>
