<style>
	/* Moneda: tarjetas seleccionables, mismo diseno de la pantalla de abonos (abv2-tiles).
	   El combo queda oculto y es el que se envia */
	.pv2 .ade-tiles-source { display:none !important; }
	.ade-tiles { display:grid; grid-template-columns:repeat(auto-fill, minmax(120px, 1fr)); gap:10px; }
	.ade-tile { --ade-c:#2563eb; --ade-c-bg:#eff6ff; border:2px solid var(--ade-c); background:var(--ade-c-bg); border-radius:12px; padding:12px 8px; min-height:80px; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:all .15s ease; }
	.ade-tile:hover, .ade-tile:focus { box-shadow:0 0 0 3px var(--ade-c-bg); outline:0; }
	.ade-tile-name { font-weight:800; font-size:15px; color:var(--ade-c); text-transform:uppercase; }
	.ade-tile.is-active { background:var(--ade-c); box-shadow:0 4px 10px rgba(0,0,0,.15); }
	.ade-tile.is-active .ade-tile-name { color:#fff; }
	.ade-color-1 { --ade-c:#16a34a; --ade-c-bg:#f0fdf4; }
	.ade-color-2 { --ade-c:#ea580c; --ade-c-bg:#fff7ed; }
	.ade-color-3 { --ade-c:#9333ea; --ade-c-bg:#faf5ff; }
	.ade-color-4 { --ade-c:#db2777; --ade-c-bg:#fdf2f8; }
	.ade-color-5 { --ade-c:#0d9488; --ade-c-bg:#f0fdfa; }

	/* Adelanto aplicado: formulario deshabilitado */
	.ade-campos { min-width:0; margin:0; padding:0; border:0; }
	.ade-campos[disabled] .ade-tile { cursor:not-allowed; }
	.ade-campos[disabled] .ade-tile:not(.is-active) { opacity:.45; }
</style>
<script>
	/* Adelantos - funciones compartidas por news_script y edit_script. Requiere pv2*, afx* y pla* */

	//Arma un cuadro por cada moneda del combo #txtCurrencyID, que sigue siendo el que se envia
	function adeBuildCurrencyTiles(){
		var $select = $("#txtCurrencyID");
		var $tiles  = $('<div class="ade-tiles" role="radiogroup" aria-label="Moneda"></div>');

		$select.find("option").filter(function(){ return $.trim(this.value) != ""; }).each(function(indice,opt){
			var $tile = $('<button type="button" class="ade-tile" role="radio"></button>');
			$tile.addClass("ade-color-" + (indice % 6)).attr("data-value", opt.value);
			$tile.append($('<span class="ade-tile-name"></span>').text($.trim($(opt).text())));
			$tiles.append($tile);
		});
		if($tiles.children().length == 0) return;

		//Si el tema envolvio el combo con uniform (div.selector), se oculta el envoltorio completo
		var $anchor = $select.parent().is("div.selector") ? $select.parent() : $select;
		$anchor.addClass("ade-tiles-source").after($tiles);
		$select.addClass("ade-tiles-source");

		function marcarActiva(){
			$tiles.find(".ade-tile").each(function(){
				var activa = String($(this).attr("data-value")) == String($select.val());
				$(this).toggleClass("is-active", activa).attr("aria-checked", activa ? "true" : "false");
			});
		}
		$tiles.on("click",".ade-tile",function(){
			$select.val($(this).attr("data-value")).trigger("change");
		});
		$select.on("change", marcarActiva);
		marcarActiva();
	}

	//Saldo de la fila = monto menos lo ya abonado. Es informativo: el servidor lo vuelve a calcular
	function adeActualizarSaldo($fila, monto){
		var $saldo = $fila.find(".txtSaldo");
		var saldo  = Math.max(0, Math.round((monto - pv2Num($saldo.attr("data-abonado"))) * 100) / 100);

		$saldo.val(afxFmtMonto(saldo.toFixed(2)));
		$fila.find(".txtPagado").text(saldo == 0 && monto > 0 ? "Sí" : "No");
	}
</script>
