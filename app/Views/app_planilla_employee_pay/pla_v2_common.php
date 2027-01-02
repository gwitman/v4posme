<style>
	/* ==========================================================
	   Planilla - complementos del estandar pv2 (prefijo pla)
	   Usada por: app_planilla_employee_pay, _adelantos, _settlement y _leave.
	   Requiere: core_template/posme_v2_style, posme_v2_common y
	   app_afx_fixedassent/afx_v2_common.
	   ========================================================== */

	/* Detalle de 14 columnas: en PC conserva un ancho minimo y se desplaza dentro de .pv2-table-wrap.
	   En telefono no aplica porque la tabla pasa a tarjetas */
	@media (min-width:768px) {
		.pv2 #tb_transaction_master_detail.pla-table-ancha { min-width:1700px; }
		.pv2 #tb_transaction_master_detail.pla-table-ancha td { padding:6px; }
		.pv2 #tb_transaction_master_detail.pla-table-ancha .form-control { padding-left:6px; padding-right:6px; }
	}

	/* ---------------- Combos como cuadros seleccionables (quincena, estado de la liquidacion) ----------------
	   El combo original queda oculto: es el que se envía al servidor y el que dispara "change" */
	.pv2 .pla-tiles-source { display:none !important; }
	.pla-tiles { display:grid; grid-template-columns:repeat(auto-fill, minmax(120px, 1fr)); gap:10px; }
	.pla-tile { --pla-t:#2563eb; --pla-t-bg:#eff6ff; position:relative; border:2px solid var(--pla-t); background:var(--pla-t-bg); border-radius:16px; padding:12px 10px; min-height:76px; display:flex; align-items:center; justify-content:center; text-align:center; cursor:pointer; transition:all .15s ease; }
	.pla-tile:hover, .pla-tile:focus { box-shadow:0 0 0 4px var(--pla-t-bg), 0 6px 14px -6px var(--pla-t); transform:translateY(-1px); outline:0; }
	.pla-tile-name { font-weight:800; font-size:15px; line-height:1.2; color:var(--pla-t); text-transform:uppercase; word-break:break-word; }
	.pla-tile.is-active { background:var(--pla-t); box-shadow:0 8px 18px -8px var(--pla-t); }
	.pla-tile.is-active .pla-tile-name { color:#fff; }
	.pla-tile.is-active:after { content:"\2713"; position:absolute; top:6px; right:8px; width:20px; height:20px; border-radius:50%; background:rgba(255,255,255,.25); color:#fff; font-size:12px; font-weight:800; line-height:20px; text-align:center; }
	.pla-tile-c0 { --pla-t:#2563eb; --pla-t-bg:#eff6ff; }
	.pla-tile-c1 { --pla-t:#16a34a; --pla-t-bg:#f0fdf4; }
	.pla-tile-c2 { --pla-t:#ea580c; --pla-t-bg:#fff7ed; }
	.pla-tile-c3 { --pla-t:#9333ea; --pla-t-bg:#faf5ff; }
	.pla-tile-c4 { --pla-t:#db2777; --pla-t-bg:#fdf2f8; }
	.pla-tile-c5 { --pla-t:#0d9488; --pla-t-bg:#f0fdfa; }
	@media (max-width:767px) {
		.pla-tiles { grid-template-columns:repeat(auto-fill, minmax(100px, 1fr)); }
		.pla-tile { min-height:64px; }
	}
</style>
<script>
	/* ==========================================================
	   Planilla - funciones de interfaz compartidas (prefijo pla)
	   No contiene logica de negocio ni calculos de planilla.
	   ========================================================== */

	/* Inicializa una fecha sin inventar valor: pv2InitDate rellena hoy cuando el campo esta vacio,
	   y aqui una fecha vacia debe seguir vacia. No dispara change, asi que no recalcula al abrir. */
	function plaInitDate(id){
		var input = document.getElementById(id);
		if(!input) return;

		var fechaOriginal = $.trim(input.value);
		pv2InitDate(id,false);
		if(fechaOriginal == "") $(input).val("");
	}

	/* Reemplazo seguro de refreschChecked: los combos son nativos, uniform nunca se aplica a select.
	   La casilla de quitar filas tambien se excluye para que siga visible al tacto. */
	function plaRefreshChecked(){
		$("[type='checkbox'], [type='radio'], [type='file'], select").not("select, .toggle, .multiselect, .form-control, .txtCheckedIsActive").uniform();
	}

	/* Deja los montos como numero puro antes de .submit(). Un monto vacio se envia como 0,
	   igual que lo trata pv2Num en los calculos de pantalla. */
	function plaLimpiarMontos(formSelector){
		$(formSelector).find("input.afx-monto").each(function(){
			if($.trim(this.value) == "") this.value = "0";
		});
		afxLimpiarMontos(formSelector);
	}

	// Convierte un combo en cuadros grandes de color (uno por opción).
	// El combo sigue existiendo oculto: se envía al servidor y dispara "change",
	// así toda la lógica que usa $("#idCombo") funciona igual.
	function plaConstruirCuadros(idCombo, etiqueta){
		var $select = $("#" + idCombo);
		if($select.length === 0 || $select.data("plaTiles")) return;

		var $tiles = $('<div class="pla-tiles" role="radiogroup"></div>').attr("aria-label", etiqueta);
		var indice = 0;
		$select.find("option").each(function(i, opt){
			if($.trim(opt.value) === "") return;   // la opción vacía no se muestra
			var $tile = $('<button type="button" class="pla-tile" role="radio"></button>');
			$tile.addClass("pla-tile-c" + (indice % 6));
			$tile.attr("data-value", opt.value);
			$tile.append($('<span class="pla-tile-name"></span>').text($.trim($(opt).text())));
			$tiles.append($tile);
			indice++;
		});
		if(indice === 0) return;

		// Si el tema envolvió el combo con uniform (div.selector), se oculta el envoltorio completo
		var $anchor = $select.parent().is("div.selector") ? $select.parent() : $select;
		$anchor.addClass("pla-tiles-source");
		$select.data("plaTiles", true).addClass("pla-tiles-source");
		$anchor.after($tiles);

		var sincronizar = function(){
			var valor = String($select.val());
			$tiles.find(".pla-tile").each(function(i, obj){
				var activo = String($(obj).attr("data-value")) === valor;
				$(obj).toggleClass("is-active", activo).attr("aria-checked", activo ? "true" : "false");
			});
		};
		sincronizar();

		// Tocar un cuadro = elegir esa opción en el combo y avisar el cambio
		$tiles.on("click", ".pla-tile", function(){
			var valor = String($(this).attr("data-value"));
			if(String($select.val()) === valor) return;
			$select.val(valor).trigger("change");
		});
		// Si el combo cambia por código, los cuadros se actualizan
		$select.on("change", sincronizar);
	}
</script>
