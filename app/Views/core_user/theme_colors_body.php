<?php
/**
 * Pestaña "Tema / Colores" del usuario (se incluye en edit_body y news_body).
 * Guarda en el campo oculto txtThemeColors el JSON del tema; vacio = tema original (NULL).
 * Variable opcional: $objUser (en edicion) para cargar el tema guardado.
 */
$themeColorsActual = isset($objUser) && isset($objUser->themeColors) ? helper_ThemeColorsParse($objUser->themeColors) : null;
$themeColorsJson   = $themeColorsActual ? json_encode($themeColorsActual) : "";

// Combinaciones listas (orden: top, side1, side2, accent, text)
$themePresets = array(
    array("nombre" => "Grafito + Esmeralda", "top" => "#1e293b", "side1" => "#0f172a", "side2" => "#1e293b", "accent" => "#10b981", "text" => "#e2e8f0"),
    array("nombre" => "Índigo",              "top" => "#312e81", "side1" => "#1e1b4b", "side2" => "#312e81", "accent" => "#818cf8", "text" => "#e0e7ff"),
    array("nombre" => "Vino",                "top" => "#4c0519", "side1" => "#2a0410", "side2" => "#4c0519", "accent" => "#f43f5e", "text" => "#ffe4e6"),
    array("nombre" => "Carbón + Naranja",    "top" => "#18181b", "side1" => "#09090b", "side2" => "#27272a", "accent" => "#f97316", "text" => "#f4f4f5"),
    array("nombre" => "Bosque",              "top" => "#14532d", "side1" => "#052e16", "side2" => "#14532d", "accent" => "#84cc16", "text" => "#ecfccb"),
    array("nombre" => "Azul original",       "top" => "#006e98", "side1" => "#06263a", "side2" => "#073a56", "accent" => "#0099cc", "text" => "#ffffff")
);

// Valores iniciales de los selectores: el tema guardado o el azul original
$themeInicial = $themeColorsActual ? $themeColorsActual : $themePresets[5];

$themeCampos = array(
    "top"    => "Barra superior",
    "side1"  => "Menú (arriba)",
    "side2"  => "Menú (abajo)",
    "accent" => "Acento",
    "text"   => "Texto menú"
);
?>
		<!--Tema / Colores-->
		<div class="tab-pane fade pv2-card" id="tema1">
			<style>
				.pm-tema-presets		{ display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
				.pm-tema-preset			{ display: inline-flex; align-items: center; gap: 8px; min-height: 40px; }
				.pm-tema-preset.active	{ box-shadow: inset 0 0 0 2px #0099cc; }
				.pm-tema-chips			{ display: inline-flex; border-radius: 4px; overflow: hidden; border: 1px solid rgba(0,0,0,.15); }
				.pm-tema-chips span		{ display: inline-block; width: 12px; height: 18px; }
				.pm-tema-color			{ width: 100%; height: 40px; padding: 2px; cursor: pointer; }
			</style>

			<input type="hidden" name="txtThemeColors" id="txtThemeColors" value="<?php echo htmlspecialchars($themeColorsJson, ENT_QUOTES); ?>" />

			<p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-brush"></i></span> Tema / Colores</p>
			<p class="pv2-help">Colores de la barra superior y del menú izquierdo para este usuario. La vista previa se aplica en esta pantalla; se guarda al presionar Guardar.</p>

			<label class="pv2-label">Combinaciones listas</label>
			<div class="pm-tema-presets">
				<?php foreach ($themePresets as $preset) { ?>
				<button type="button" class="btn btn-default pm-tema-preset"
					data-top="<?php echo $preset["top"]; ?>"
					data-side1="<?php echo $preset["side1"]; ?>"
					data-side2="<?php echo $preset["side2"]; ?>"
					data-accent="<?php echo $preset["accent"]; ?>"
					data-text="<?php echo $preset["text"]; ?>">
					<span class="pm-tema-chips">
						<span style="background:<?php echo $preset["top"]; ?>"></span>
						<span style="background:<?php echo $preset["side1"]; ?>"></span>
						<span style="background:<?php echo $preset["accent"]; ?>"></span>
					</span>
					<?php echo $preset["nombre"]; ?>
				</button>
				<?php } ?>
			</div>

			<div class="row">
				<?php foreach ($themeCampos as $llave => $etiqueta) { ?>
				<div class="col-xs-6 col-sm-4 col-md-2 form-group">
					<label class="pv2-label" for="txtThemeColor_<?php echo $llave; ?>"><?php echo $etiqueta; ?></label>
					<input class="form-control pm-tema-color" type="color" data-llave="<?php echo $llave; ?>" id="txtThemeColor_<?php echo $llave; ?>" value="<?php echo $themeInicial[$llave]; ?>" autocomplete="off">
				</div>
				<?php } ?>
			</div>

			<a href="#" class="btn btn-default" id="btnThemeReset"><i class="icon16 i-rotate"></i> Restablecer original</a>
			<span class="pv2-help" id="lblThemeEstado"><?php echo $themeColorsActual ? "Tema personalizado" : "Tema original"; ?></span>
		</div>
