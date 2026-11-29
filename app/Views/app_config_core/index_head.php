				<?php echo view('core_template/posme_v2_style'); ?>
				<?php echo view('core_template/posme_v2_common'); ?>
				<link href="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/css/posme-inventory.css?v=1" rel="stylesheet" />
				<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/js/posme-inventory.js?v=2"></script>
				<style>
					/* == app_config_core: navegacion entre secciones (Compania, Parametros, Configuracion pantallas, Plantillas) == */
					.pv2.pinv .pv2-chip.is-demo { background:var(--pv2-warn-bg); color:var(--pv2-warn); }
					.pv2.pinv .cfg-nav { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:12px; }
					.pv2.pinv .cfg-nav-btn { display:flex; align-items:center; gap:10px; width:100%; min-width:0; min-height:58px; text-align:left; border:1px solid var(--pv2-border); border-radius:12px; background:#fff; color:#1f2933; padding:10px 14px; cursor:pointer; box-shadow:0 1px 3px rgba(16,24,40,.05); }
					.pv2.pinv .cfg-nav-btn:hover { border-color:var(--pv2-accent); }
					.pv2.pinv .cfg-nav-btn:focus { outline:0; box-shadow:0 0 0 3px rgba(57,73,171,.15); }
					.pv2.pinv .cfg-nav-ico { width:34px; height:34px; flex:0 0 34px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; background:var(--pv2-soft); color:var(--pv2-muted); }
					.pv2.pinv .cfg-nav-text { min-width:0; flex:1; }
					.pv2.pinv .cfg-nav-title { display:block; font-weight:700; overflow-wrap:anywhere; }
					.pv2.pinv .cfg-nav-sub { display:block; font-size:11px; color:var(--pv2-muted); overflow-wrap:anywhere; }
					.pv2.pinv .cfg-nav-btn.is-active { border-color:var(--pv2-accent); background:var(--pv2-accent-bg); color:var(--pv2-accent); }
					.pv2.pinv .cfg-nav-btn.is-active .cfg-nav-ico { background:var(--pv2-accent); color:#fff; }
					.pv2.pinv .cfg-nav-badge { flex:0 0 auto; font-size:11px; font-weight:700; border-radius:20px; padding:1px 8px; color:var(--pv2-warn); background:var(--pv2-warn-bg); }
					/* telefono: select nativo en lugar de la grilla de tarjetas */
					.pv2.pinv .cfg-nav-mobile { display:none; margin-bottom:12px; }
					.pv2.pinv .cfg-section { display:none; }
					.pv2.pinv .cfg-section.is-active { display:block; }
					@media (max-width:767px) {
						.pv2.pinv .cfg-nav { display:none; }
						.pv2.pinv .cfg-nav-mobile { display:block; }
						.pv2.pinv .cfg-nav-mobile select { height:44px; font-size:16px; }
						.pv2.pinv .cfg-section .pv2-actions .btn { min-height:44px; }
					}
					/* == tab Parametros (movido desde core_user/edit) == */
					/* una tarjeta por parametro; 2 columnas en pantallas grandes, 1 en tablet y telefono */
					.pv2.pinv .cuser-param-list { display:grid; grid-template-columns:1fr; gap:12px; }
					@media (min-width:1200px) { .pv2.pinv .cuser-param-list { grid-template-columns:1fr 1fr; } }
					.pv2.pinv .cuser-param-card { min-width:0; border:1px solid var(--pv2-border); border-radius:10px; background:#fff; padding:12px 14px; }
					.pv2.pinv .cuser-param-head { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; margin-bottom:8px; }
					.pv2.pinv .cuser-param-title { min-width:0; font-weight:700; overflow-wrap:anywhere; }
					.pv2.pinv .cuser-param-name { display:block; font-size:11px; font-weight:400; color:var(--pv2-muted); overflow-wrap:anywhere; }
					.pv2.pinv .cuser-param-type { display:inline-block; font-size:10px; font-weight:700; text-transform:uppercase; color:var(--pv2-accent); background:var(--pv2-accent-bg); border-radius:10px; padding:0 6px; margin-left:4px; }
					.pv2.pinv .cuser-param-id { flex:0 0 auto; font-size:11px; color:var(--pv2-muted); white-space:nowrap; }
					.pv2.pinv .cuser-param-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px 12px; }
					.pv2.pinv .cuser-param-field { min-width:0; }
					.pv2.pinv .cuser-param-field.is-full { grid-column:1 / -1; }
					.pv2.pinv .cuser-param-field label { display:block; font-size:12px; color:var(--pv2-muted); margin-bottom:2px; }
					/* descripcion y valor: solo lectura, el texto largo hace salto de linea (sin scroll horizontal) */
					.pv2.pinv .cuser-param-ro { width:100%; resize:vertical; white-space:pre-wrap; overflow-wrap:anywhere; overflow-x:hidden; background:var(--pv2-soft); cursor:default; }
					.pv2.pinv .cuser-param-card .jsParamEdit { width:100%; }
					.pv2.pinv .cuser-param-card.is-dirty { background:var(--pv2-warn-bg); }
					.pv2.pinv .cuser-param-card.has-error { background:var(--pv2-bad-bg); border-color:var(--pv2-bad); }
					.pv2.pinv .cuser-param-card.has-error .jsParamEdit { border-color:var(--pv2-bad); }
					/* == tabs Configuracion pantallas y Plantillas (reutilizan la tarjeta de Parametros) == */
					.pv2.pinv .cuser-ps-badge { display:inline-block; font-size:10px; font-weight:700; text-transform:uppercase; border-radius:10px; padding:0 6px; margin-left:4px; color:var(--pv2-ok); background:var(--pv2-ok-bg); }
					.pv2.pinv .cuser-ps-badge.is-new { color:var(--pv2-info); background:var(--pv2-info-bg); }
					.pv2.pinv .cuser-ps-meta { font-size:12px; color:var(--pv2-muted); overflow-wrap:anywhere; margin-bottom:6px; }
					.pv2.pinv .cuser-ps-meta b { color:#1f2933; font-weight:600; }
					.pv2.pinv .cuser-ps-value { width:100%; resize:vertical; white-space:pre-wrap; overflow-wrap:anywhere; overflow-x:hidden; }
					.pv2.pinv .cuser-ps-large .cuser-ps-value { font-family:Consolas, "Courier New", monospace; font-size:12px; }
					.pv2.pinv .cuser-ps-foot { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:8px; flex-wrap:wrap; }
					/* boton Guardar de la tarjeta: mismo redondeo que los botones de la barra */
					.pv2.pinv .cuser-ps-foot .btn { border-radius:8px; }
					.pv2.pinv .cuser-ps-msg { font-size:12px; color:var(--pv2-muted); min-width:0; overflow-wrap:anywhere; }
					.pv2.pinv .cuser-param-card.has-error .cuser-ps-msg { color:var(--pv2-bad); }
					.pv2.pinv .cuser-param-card.is-new { border-style:dashed; border-color:var(--pv2-info); }
					.pv2.pinv .cuser-ps-warn { color:var(--pv2-warn); background:var(--pv2-warn-bg); }
					@media (max-width:767px) {
						.pv2.pinv .cuser-ps-foot .btn { width:100%; min-height:44px; }
						.pv2.pinv .cuser-ps-value { font-size:16px !important; }
						.pv2.pinv .cuser-param-grid { grid-template-columns:1fr; }
						.pv2.pinv .cuser-param-card .jsParamEdit { height:44px; font-size:16px; }
						.pv2.pinv .cuser-param-ro { font-size:16px; }
					}
					/* == secciones Archivos de configuracion y Logos (portado de core_merge/deploy, clases dpl-* -> cfgf-*) == */
					.pv2.pinv .cfgf-hint { font-size:12px; color:var(--pv2-muted); margin:4px 0 0; overflow-wrap:anywhere; }
					.pv2.pinv .cfgf-chips { display:flex; flex-wrap:wrap; gap:6px; margin:8px 0; }
					.pv2.pinv .cfgf-chip { font-size:12px; border-radius:20px; padding:3px 10px; background:var(--pv2-soft); color:var(--pv2-muted); overflow-wrap:anywhere; }
					.pv2.pinv .cfgf-chip b { color:#1f2933; }
					.pv2.pinv .cfgf-chip.is-ok { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
					.pv2.pinv .cfgf-chip.is-bad { background:var(--pv2-bad-bg); color:var(--pv2-bad); }
					.pv2.pinv .cfgf-chip.is-warn { background:var(--pv2-warn-bg); color:var(--pv2-warn); }
					.pv2.pinv .cfgf-btns { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
					.pv2.pinv .cfgf-btns .btn { border-radius:8px; }
					.pv2.pinv .cfgf-alert { border-radius:8px; padding:10px 12px; font-size:13px; margin:10px 0 0; overflow-wrap:anywhere; }
					.pv2.pinv .cfgf-alert.is-ok { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
					.pv2.pinv .cfgf-alert.is-bad { background:var(--pv2-bad-bg); color:var(--pv2-bad); }
					.pv2.pinv .cfgf-alert.is-warn { background:var(--pv2-warn-bg); color:var(--pv2-warn); }
					.pv2.pinv .cfgf-alert.is-info { background:var(--pv2-accent-bg); color:var(--pv2-accent); }
					.pv2.pinv .cfgf-option { display:flex; gap:10px; align-items:flex-start; border:1px solid var(--pv2-border); border-radius:10px; padding:10px 12px; margin:10px 0; cursor:pointer; font-weight:400; }
					.pv2.pinv .cfgf-option.is-on { border-color:var(--pv2-accent); background:var(--pv2-accent-bg); }
					.pv2.pinv .cfgf-option input[type=checkbox] { width:20px; height:20px; margin:2px 0 0; flex:0 0 20px; }
					.pv2.pinv .cfgf-option-title { display:block; font-weight:700; font-size:14px; margin:0; }
					.pv2.pinv .cfgf-option-desc { display:block; font-size:12px; color:var(--pv2-muted); margin:2px 0 0; }
					.pv2.pinv .cfgf-option.is-danger { border-color:var(--pv2-bad); }
					.pv2.pinv .cfgf-option.is-danger .cfgf-option-title { color:var(--pv2-bad); }
					.pv2.pinv .cfgf-option.is-danger.is-on { background:var(--pv2-bad-bg); }
					.pv2.pinv .cfgf-badge { display:inline-block; font-size:11px; font-weight:700; border-radius:20px; padding:1px 8px; margin-left:4px; background:var(--pv2-soft); color:var(--pv2-muted); }
					.pv2.pinv .cfgf-badge.is-warn { background:var(--pv2-warn-bg); color:var(--pv2-warn); }
					.pv2.pinv .cfgf-badge.is-risk { background:var(--pv2-bad-bg); color:var(--pv2-bad); }
					.pv2.pinv .cfgf-badge.is-new { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
					/* lista de archivos: una fila por archivo (sin tabla, sin scroll horizontal) */
					.pv2.pinv .cfgf-list { max-height:340px; overflow-y:auto; overflow-x:hidden; border:1px solid var(--pv2-border); border-radius:8px; margin-top:8px; }
					.pv2.pinv .cfgf-row { display:flex; align-items:center; gap:10px; padding:8px 10px; border-bottom:1px solid var(--pv2-border); cursor:pointer; }
					.pv2.pinv .cfgf-row:last-child { border-bottom:0; }
					.pv2.pinv .cfgf-row.is-current { background:var(--pv2-accent-bg); }
					.pv2.pinv .cfgf-row.is-static { cursor:default; }
					.pv2.pinv .cfgf-row-info { flex:1; min-width:0; }
					.pv2.pinv .cfgf-row-name { font-weight:700; overflow-wrap:anywhere; }
					.pv2.pinv .cfgf-row .btn { flex:0 0 auto; border-radius:8px; }
					/* editor: monoespaciado, sin salto de linea, scroll dentro del textarea (no rompe el ancho de la pagina) */
					.pv2.pinv .cfgf-editor-box { margin-top:12px; min-width:0; }
					.pv2.pinv .cfgf-editor { display:block; width:100%; max-width:100%; box-sizing:border-box; height:440px; margin:0; padding:10px; border:1px solid var(--pv2-border); border-radius:8px; background:#fff; color:#1f2933; font:13px/1.45 Consolas, "Courier New", monospace; tab-size:4; -moz-tab-size:4; white-space:pre; overflow-wrap:normal; overflow:auto; resize:vertical; }
					.pv2.pinv .cfgf-editor:focus { outline:none; border-color:var(--pv2-accent); }
					.pv2.pinv .cfgf-editor[readonly] { background:var(--pv2-soft); color:var(--pv2-muted); }
					/* logos: 4 columnas en PC, 2 en tablet, 1 en telefono */
					.pv2.pinv .cfgf-logo-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; }
					.pv2.pinv .cfgf-logo { min-width:0; border:1px solid var(--pv2-border); border-radius:10px; background:#fff; padding:10px 12px; }
					.pv2.pinv .cfgf-logo.is-on { border-color:var(--pv2-accent); background:var(--pv2-accent-bg); }
					.pv2.pinv .cfgf-logo-name { font-weight:700; font-size:13px; margin:0 0 6px; word-break:break-all; }
					.pv2.pinv .cfgf-logo-cap { display:block; font-size:12px; color:var(--pv2-muted); }
					.pv2.pinv .cfgf-logo-box { min-height:60px; display:flex; align-items:center; margin:4px 0 8px; }
					.pv2.pinv .cfgf-logo-img { display:block; max-width:100%; max-height:90px; border-radius:6px; border:1px solid var(--pv2-border); background:var(--pv2-soft); }
					.pv2.pinv .cfgf-logo-prev { margin:8px 0 6px; }
					.pv2.pinv .cfgf-logo input[type=file] { max-width:100%; height:auto; }
					@media (max-width:1199px) { .pv2.pinv .cfgf-logo-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
					@media (max-width:767px) {
						.pv2.pinv .cfgf-logo-grid { grid-template-columns:1fr; }
						.pv2.pinv .cfgf-btns .btn { flex:1 1 auto; min-height:44px; }
						.pv2.pinv .cfgf-row { flex-wrap:wrap; }
						.pv2.pinv .cfgf-row .btn { width:100%; min-height:44px; }
						.pv2.pinv .cfgf-editor { height:300px; font-size:16px; }
						.pv2.pinv .cfgf-option input[type=checkbox] { width:24px; height:24px; flex-basis:24px; }
						.pv2.pinv .cfgf-logo .btn { min-height:44px; min-width:44px; }
						.pv2.pinv .cfgf-logo input[type=file] { min-height:44px; font-size:16px; }
					}
				</style>
				<div id="heading" class="page-header">
							<h1><i class="icon20 i-cogs"></i> Configuraciones</h1>
				</div>
