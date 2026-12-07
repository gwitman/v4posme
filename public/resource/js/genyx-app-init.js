// Pantalla de espera moderna (fnWaitOpen / $.isLoading). Estilos en resource/css/posme-loading.css
var isLoadingConfig  = {
	text		: "Espere un momento",
	position	: "overlay",
	tpl			:
		'<div class="isloading-wrapper pm-loading-card %wrapper%" role="status" aria-live="polite">' +
			'<div class="pm-loading-head">' +
				'<div class="pm-loading-spinner">' +
					'<span class="pm-loading-ring"></span>' +
					'<span class="pm-loading-ring pm-loading-ring2"></span>' +
				'</div>' +
			'</div>' +
			'<div class="pm-loading-body">' +
				'<div class="pm-loading-title">%text%<span class="pm-loading-dots"><span>.</span><span>.</span><span>.</span></span></div>' +
				'<div class="pm-loading-sub">Procesando su solicitud</div>' +
			'</div>' +
			'<div class="pm-loading-bar"><i></i></div>' +
		'</div>'
};

/**
 * Bloquea el botón "Atrás" del navegador.
 * Se agrega una entrada "guarda" al historial; cuando el usuario presiona Atrás
 * (evento popstate) se vuelve a agregar, de modo que la página no cambia.
 * Chrome ignora entradas creadas sin interacción del usuario, por eso la guarda
 * también se renueva en el primer clic/tecla/toque después de cada intento.
 * Para permitir Atrás en una pantalla puntual: window.posmeAllowBack = true; antes de cargar este archivo.
 */
(function () {
	if (window.posmeAllowBack === true)				return;
	if (!window.history || !window.history.pushState)	return;
	if (window.top !== window.self)						return; // no aplicar dentro de iframes

	var necesitaGuarda = true;

	function fnPonerGuarda() {
		history.pushState({ pmNoBack: true }, document.title, location.href);
		necesitaGuarda = false;
	}

	// Al presionar Atrás: volver a poner la guarda y quedarse en la página
	window.addEventListener("popstate", function () {
		history.pushState({ pmNoBack: true }, document.title, location.href);
		necesitaGuarda = true;
	});

	// Renovar la guarda con interacción real del usuario
	function fnInteraccion() {
		if (necesitaGuarda) fnPonerGuarda();
	}
	document.addEventListener("pointerdown",	fnInteraccion, true);
	document.addEventListener("keydown",		fnInteraccion, true);
	document.addEventListener("touchstart",		fnInteraccion, true);

	fnPonerGuarda();
	necesitaGuarda = true; // la primera guarda pudo crearse sin interacción
})();

/**
 * Combos nativos en todo el sistema (sin plugin de combos).
 * - El tema (app.js) aplica uniform a todos los select en su document.ready; aqui se
 *   deshace para que el combo quede nativo con el estilo de resource/css/posme-select-native.css.
 * - Combos con data-pm-buscar="1" (listas largas: proveedores, clientes, cuentas, ciudades...)
 *   reciben una caja "Buscar..." encima que filtra las opciones sin cambiar el control.
 */
(function (window, $) {
	if (!$) return;

	//Quita el envoltorio de uniform de los combos (los checkbox/radio/file lo conservan)
	function fnRestaurarCombos() {
		try {
			if ($.uniform && $.uniform.restore) $.uniform.restore("select");
		}
		catch (ex) {
			console.info("genyx-app-init: uniform.restore", ex);
		}
	}

	//Texto sin acentos y en minusculas para comparar
	function fnNormalizar(texto) {
		texto = String(texto || "").toLowerCase();
		if (texto.normalize) texto = texto.normalize("NFD").replace(/[̀-ͯ]/g, "");
		return texto;
	}

	//Guarda las opciones completas del combo (option y optgroup)
	function fnCapturarOpciones($select) {
		$select.data("pmOpciones", $select.children("option, optgroup").toArray());
		$select.data("pmFiltrado", false);
	}

	//Filtra las opciones por el texto; siempre conserva la opcion vacia y la seleccionada.
	//Devuelve la cantidad de coincidencias
	function fnFiltrarOpciones($select, texto) {
		var opciones	= $select.data("pmOpciones") || [];
		var valor		= $select.val();
		var buscado		= fnNormalizar(texto);
		var visibles	= [];
		var total		= 0;

		$.each(opciones, function (i, nodo) {
			var $nodo = $(nodo);
			if (nodo.tagName === "OPTGROUP") {
				var hijos = $nodo.data("pmHijos") || $nodo.children("option").toArray();
				$nodo.data("pmHijos", hijos);
				$nodo.children("option").detach();
				var alguno = false;
				$.each(hijos, function (j, hijo) {
					var coincide = buscado === "" || fnNormalizar($(hijo).text()).indexOf(buscado) >= 0 || hijo.selected;
					if (coincide) { $nodo.append(hijo); alguno = true; total++; }
				});
				if (alguno) visibles.push(nodo);
				return;
			}
			var vacia		= nodo.value === "";
			var coincide	= buscado === "" || fnNormalizar($nodo.text()).indexOf(buscado) >= 0;
			if (coincide && !vacia) total++;
			if (coincide || vacia || nodo.value == valor) visibles.push(nodo);
		});

		$select.children("option, optgroup").detach();
		$select.append(visibles);
		$select.val(valor);
		$select.data("pmVisibles", visibles);
		$select.data("pmFiltrado", buscado !== "");
		return total;
	}

	//Detecta si la vista recargo las opciones por AJAX (cambian los nodos del combo)
	function fnOpcionesCambiadas($select) {
		var visibles	= $select.data("pmVisibles");
		var actuales	= $select.children("option, optgroup").toArray();
		if (!visibles || visibles.length !== actuales.length) return true;
		for (var i = 0; i < actuales.length; i++) {
			if (actuales[i] !== visibles[i]) return true;
		}
		return false;
	}

	//Crea la caja "Buscar..." encima del combo (una sola vez por combo)
	function fnCrearFiltro(select) {
		var $select = $(select);
		if ($select.data("pmFiltro")) return;

		var $caja	= $('<div class="pm-select-buscar"><input type="search" class="form-control pm-select-filtro" placeholder="Buscar..." autocomplete="off"></div>');
		var $aviso	= $('<div class="pm-select-sin-resultados" style="display:none;">Sin coincidencias</div>');
		var $input	= $caja.find("input");

		$select.before($caja);
		$select.after($aviso);
		$select.data("pmFiltro", $input);
		$input.prop("disabled", $select.prop("disabled"));
		fnCapturarOpciones($select);

		//Al entrar con la caja vacia se vuelven a tomar las opciones (pudieron recargarse)
		$input.on("focus", function () {
			if ($input.val() === "") fnCapturarOpciones($select);
			$input.prop("disabled", $select.prop("disabled"));
		});

		//Filtrar mientras se escribe
		$input.on("input keyup search", function () {
			//Sin filtro activo, o si la vista recargo el combo, se toman las opciones actuales
			if (!$select.data("pmFiltrado") || fnOpcionesCambiadas($select)) fnCapturarOpciones($select);
			var total = fnFiltrarOpciones($select, $input.val());
			$aviso.toggle($input.val() !== "" && total === 0);
		});

		//Enter no envia el formulario
		$input.on("keydown", function (e) {
			if (e.keyCode === 13) e.preventDefault();
		});
	}

	//Agrega el buscador a los combos marcados dentro del contenedor
	function fnFiltrosEn(contenedor) {
		$(contenedor || document).find('select[data-pm-buscar="1"]').each(function () {
			fnCrearFiltro(this);
		});
	}

	$(document).ready(function () {
		fnRestaurarCombos();
		fnFiltrosEn(document);

		//Segunda pasada despues de los document.ready de las vistas
		setTimeout(function () {
			fnRestaurarCombos();
			fnFiltrosEn(document);
		}, 0);
	});

	$(window).on("load", function () {
		fnRestaurarCombos();
	});

	//Disponible para vistas que agreguen combos con data-pm-buscar despues de cargar
	window.pmFiltrosCombos = fnFiltrosEn;

})(window, window.jQuery);
