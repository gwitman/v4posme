<script>
	var site_url = "<?php echo base_url(); ?>/";

	/* ==================== Tab Parametros (AJAX JSON, sin name en los controles) ==================== */
	var varCanEditParameter = <?php echo !empty($canEditParameter) ? "true" : "false"; ?>;
	var objParameterList    = [];	//filas recibidas del servidor
	var objParameterIndex   = {};	//companyParameterID -> fila
	var objParameterRows    = [];	//{tr, key} para el filtro en cliente
	var varParameterLoaded  = false;
	var varParameterTimer   = null;
	var PARAM_REGEX         = {
		"int"  : /^-?\d+$/,
		"dec"  : /^-?\d+(\.\d+)?$/,
		"date" : /^\d{4}-\d{2}-\d{2}$/
	};

	//Escapa texto antes de insertarlo como HTML (display, description, value, customValue, source vienen de BD)
	function fnParamEsc(v){
		if(v === null || v === undefined) return "";
		return String(v).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#39;");
	}
	function fnParamStr(v){ return (v === null || v === undefined) ? "" : String(v); }

	//Tipo de editor: primero el campo type de la BD; si viene vacio o desconocido se detecta por value (o customValue)
	function fnParamType(p){
		var tipoBD = $.trim(fnParamStr(p.type)).toLowerCase();
		var mapa   = { "bool":"bool", "int":"int", "decimal":"dec", "text":"text", "datetime":"date", "combobox":"combobox" };
		if(mapa[tipoBD]) return mapa[tipoBD];

		var t = $.trim(fnParamStr(p.value));
		if(t === "") t = $.trim(fnParamStr(p.customValue));
		if(/^(true|false)$/i.test(t))     return "bool";
		if(/^-?\d+$/.test(t))             return "int";
		if(/^-?\d*\.\d+$/.test(t))        return "dec";
		if(/^\d{4}-\d{2}-\d{2}$/.test(t)) return "date";
		return "text";
	}

	//Devuelve "true"/"false" respetando el formato del valor base (TRUE, True o true)
	function fnParamBoolText(base, flag){
		var w = flag ? "true" : "false";
		base  = $.trim(fnParamStr(base));
		//solo se copia el formato si el valor base es texto true/false (ej. "1" o "0" se guarda en minuscula)
		if(!/^(true|false)$/i.test(base))                                       return w;
		if(base === base.toUpperCase())                                         return w.toUpperCase();
		if(base.length > 1 && base.charAt(0) === base.charAt(0).toUpperCase()) return w.charAt(0).toUpperCase() + w.substring(1);
		return w;
	}

	//Control de edicion segun el tipo (los valores son configuracion: se muestran y guardan tal cual, sin formato de miles)
	function fnParamEditor(p, tipo){
		var id    = fnParamEsc(p.companyParameterID);
		var cv    = fnParamStr(p.customValue);
		var movil = pv2IsMobile();
		var attr  = ' data-id="' + id + '" data-type="' + tipo + '" autocomplete="off"';
		var i, b, opciones, existe, html;

		if(tipo === "bool"){
			b = $.trim(cv).toLowerCase();
			return '<select class="form-control jsParamEdit"' + attr + '>' +
				'<option value="">Seleccione</option>' +
				'<option value="1"' + (b === "true"  ? ' selected' : '') + '>Verdadero</option>' +
				'<option value="0"' + (b === "false" ? ' selected' : '') + '>Falso</option>' +
			'</select>';
		}
		if(tipo === "combobox"){
			//opciones de source separadas por coma, sin vacias
			opciones = $.map(fnParamStr(p.source).split(","), function(o){ o = $.trim(o); return o === "" ? null : o; });
			existe   = (cv === "");
			html     = '<select class="form-control jsParamEdit"' + attr + '><option value="">Seleccione</option>';
			for(i = 0; i < opciones.length; i++){
				if(opciones[i] === cv) existe = true;
				html += '<option value="' + fnParamEsc(opciones[i]) + '"' + (opciones[i] === cv ? ' selected' : '') + '>' + fnParamEsc(opciones[i]) + '</option>';
			}
			//si el valor actual no esta en las opciones se agrega para no perderlo
			if(!existe) html += '<option value="' + fnParamEsc(cv) + '" selected>' + fnParamEsc(cv) + '</option>';
			return html + '</select>';
		}
		if(tipo === "int" || tipo === "dec"){
			//el teclado numerico del telefono no tiene "-": si el valor es negativo se usa teclado de texto
			var im = fnParamStr(p.value).charAt(0) === "-" ? "text" : (tipo === "int" ? "numeric" : "decimal");
			return '<input type="text" class="form-control jsParamEdit jsParamNum" inputmode="' + im + '" maxlength="30"' + attr + ' value="' + fnParamEsc(cv) + '">';
		}
		if(tipo === "date"){
			if(movil) return '<input type="date" class="form-control jsParamEdit"' + attr + ' value="' + fnParamEsc(PosmeInv.normalizarFecha(cv)) + '">';
			return '<input type="text" class="form-control jsParamEdit jsParamDate" placeholder="yyyy-mm-dd" maxlength="10"' + attr + ' value="' + fnParamEsc(cv) + '">';
		}
		return '<input type="text" class="form-control jsParamEdit" maxlength="300"' + attr + ' value="' + fnParamEsc(cv) + '">';
	}

	//Campo de solo lectura para textos largos: textarea sin name, con salto de linea y alto segun el largo
	function fnParamReadOnly(v){
		var s     = fnParamStr(v);
		var lines = s.split("\n").length + Math.floor(s.length / 55);
		var rows  = Math.max(1, Math.min(5, lines));
		return '<textarea class="form-control cuser-param-ro" readonly tabindex="-1" rows="' + rows + '">' + fnParamEsc(s) + '</textarea>';
	}

	//Pinta todas las tarjetas de una sola vez (rapido con ~300 parametros)
	function fnParamRender(){
		var html = [], i, p, tipo, tipoBD;
		objParameterIndex = {};
		for(i = 0; i < objParameterList.length; i++){
			p        = objParameterList[i];
			tipo     = fnParamType(p);
			tipoBD   = $.trim(fnParamStr(p.type));
			p.__type = tipo;
			p.__orig = fnParamStr(p.customValue);
			objParameterIndex[String(p.companyParameterID)] = p;
			//tarjeta: encabezado (display, nombre, tipo, ID), descripcion y valor de solo lectura, y editor
			html.push(
				'<div class="cuser-param-card" data-id="' + fnParamEsc(p.companyParameterID) + '">' +
					'<div class="cuser-param-head">' +
						'<div class="cuser-param-title">' + fnParamEsc(p.display || p.name) +
							'<small class="cuser-param-name">' + fnParamEsc(p.name) +
							(tipoBD !== "" ? '<span class="cuser-param-type">' + fnParamEsc(tipoBD) + '</span>' : '') +
							'</small>' +
						'</div>' +
						'<span class="cuser-param-id">ID ' + fnParamEsc(p.companyParameterID) + '</span>' +
					'</div>' +
					'<div class="cuser-param-grid">' +
						'<div class="cuser-param-field is-full"><label>Descripcion</label>' + fnParamReadOnly(p.description) + '</div>' +
						'<div class="cuser-param-field"><label>Valor</label>' + fnParamReadOnly(p.value) + '</div>' +
						'<div class="cuser-param-field"><label>Valor personalizado</label>' + fnParamEditor(p, tipo) + '</div>' +
					'</div>' +
				'</div>'
			);
		}
		var tbody = document.getElementById("tbody_parameter");
		tbody.innerHTML = html.join("");
		//clave de busqueda calculada una sola vez por tarjeta (la propiedad tr guarda el elemento de la tarjeta)
		objParameterRows = [];
		$(tbody).children(".cuser-param-card").each(function(idx){
			var q = objParameterList[idx];
			//etiquetas fijas + valor de BD; el valor personalizado se lee del editor al filtrar (incluye lo escrito sin guardar)
			objParameterRows.push({ tr: this, p: q, ed: $(this).find(".jsParamEdit")[0], key: fnSearchNorm([q.display, q.description, q.name, q.value, q.companyParameterID].join(" ")) });
		});
		fnParamFilter();
		fnParamDirtyCount();
	}

	//Normaliza texto para buscar: minusculas y sin acentos ("Configuración" = "configuracion")
	function fnSearchNorm(v){
		var s = fnParamStr(v).toLowerCase();
		return s.normalize ? s.normalize("NFD").replace(/[̀-ͯ]/g, "") : s;
	}
	//Valor actual del editor de un parametro: en combos se usa valor + texto visible (Verdadero/Falso, opcion)
	function fnParamEditorText(el){
		if(!el) return "";
		if(el.tagName === "SELECT"){
			var op = el.options[el.selectedIndex];
			return fnSearchNorm(el.value + " " + (op && el.value !== "" ? op.text : ""));
		}
		return fnSearchNorm(el.value);
	}

	//Filtro en cliente: todas las palabras escritas deben aparecer en la fila (etiquetas o valores)
	function fnParamFilter(){
		var q        = fnSearchNorm($.trim($("#txtParameterSearch").val() || ""));
		var terms    = q === "" ? [] : q.split(/\s+/);
		var visibles = 0, i, j, ok, r, key;
		for(i = 0; i < objParameterRows.length; i++){
			ok  = true;
			r   = objParameterRows[i];
			//clave = etiquetas + value + customValue guardado + valor actual del editor (texto visible si es combo)
			key = terms.length === 0 ? "" : r.key + " " + fnSearchNorm(r.p.customValue) + " " + fnParamEditorText(r.ed);
			for(j = 0; j < terms.length; j++){ if(key.indexOf(terms[j]) < 0){ ok = false; break; } }
			objParameterRows[i].tr.style.display = ok ? "" : "none";
			if(ok) visibles++;
		}
		$("#lblParameterCount").text(visibles);
		var msg = objParameterRows.length === 0 ? "No hay parametros editables." : (visibles === 0 ? "Ningun parametro coincide con la busqueda." : "");
		$("#lblParameterEmpty").text(msg);
		$("#divParameterEmpty").toggle(msg !== "");
	}

	//Lee el valor del control en el formato que se guarda
	function fnParamRead(el){
		var tipo = $(el).attr("data-type");
		var v    = $.trim($(el).val() || "");
		var p    = objParameterIndex[$(el).attr("data-id")];
		if(tipo === "bool"){
			if(v === "") return "";
			return fnParamBoolText($.trim(fnParamStr(p.value)) !== "" ? p.value : p.customValue, v === "1");
		}
		return v;
	}
	//Una fila esta modificada si su valor difiere del original (bool sin importar mayusculas)
	function fnParamIsDirty(el){
		var p = objParameterIndex[$(el).attr("data-id")];
		var v = fnParamRead(el);
		return p.__type === "bool" ? v.toLowerCase() !== $.trim(p.__orig).toLowerCase() : v !== p.__orig;
	}
	function fnParamDirtyCount(){
		var n = $("#tbody_parameter .cuser-param-card.is-dirty").length;
		$("#lblParameterDirty").text(n > 0 ? "(" + n + ")" : "");
		//contador en la tarjeta de navegacion Parametros
		$("#lblNavParameterDirty").text(n).toggle(n > 0);
		return n;
	}

	//Carga la lista (solo la primera vez que se abre la seccion, o con Recargar)
	function fnParamLoad(){
		fnWaitOpen();
		$.ajax({
			cache    : false,
			dataType : "json",
			type     : "POST",
			url      : site_url + "app_config_core/getParameterCompany",
			data     : { companyID: $("#companyID").val() },
			success  : function(data){
				fnWaitClose();
				//caso error
				if(data.error){ fnShowNotification(fnParamEsc(data.message || "No fue posible cargar los parametros"), "error"); return; }
				varParameterLoaded = true;
				//sin datos / con datos: fnParamRender muestra el aviso de vacio
				objParameterList = (data.data && data.data.length) ? data.data : [];
				fnParamRender();
			},
			error    : function(){ fnWaitClose(); fnShowNotification("Error al cargar los parametros", "error"); }
		});
	}

	//Marca en rojo las filas que el servidor rechazo
	function fnParamMarkErrors(errors){
		var mensajes = [], i, $tr;
		for(i = 0; i < errors.length; i++){
			$tr = $("#tbody_parameter .cuser-param-card[data-id='" + String(errors[i].companyParameterID).replace(/[^0-9A-Za-z_\-]/g, "") + "']");
			$tr.addClass("has-error");
			if($tr.length) $tr[0].style.display = "";
			mensajes.push(fnParamEsc((errors[i].display || errors[i].companyParameterID) + ": " + (errors[i].message || "valor no valido")));
		}
		return mensajes;
	}

	//Valida y envia solo las filas modificadas
	function fnParamSave(){
		var cambios = [], errores = 0;
		$("#tbody_parameter .cuser-param-card.is-dirty .jsParamEdit").each(function(){
			var tipo = $(this).attr("data-type"), v = fnParamRead(this), ok = true;
			if(v !== "" && PARAM_REGEX[tipo] && !PARAM_REGEX[tipo].test(v)) ok = false;
			if(v.length > 300) ok = false;
			$(this).closest(".cuser-param-card").toggleClass("has-error", !ok);
			if(!ok){ errores++; return; }
			cambios.push({ companyParameterID: $(this).attr("data-id"), customValue: v });
		});
		if(errores > 0){
			fnShowNotification("Revise los " + errores + " valores marcados en rojo", "error");
			var $f = $("#tbody_parameter .cuser-param-card.has-error").first();
			$f[0].style.display = "";
			$f.find(".jsParamEdit").focus();
			return;
		}
		if(cambios.length === 0){ fnShowNotification("No hay parametros modificados", "warning"); return; }

		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : "json",
			type        : "POST",
			contentType : "application/json; charset=utf-8",
			url         : site_url + "app_config_core/saveParameterCompany",
			data        : JSON.stringify({ companyID: $("#companyID").val(), items: cambios }),
			success     : function(data){
				fnWaitClose();
				var listaErrores = (data.errors && data.errors.length) ? data.errors : [];
				var i, p;

				//filas rechazadas: el servidor guarda todo o nada, asi que no se confirma ninguna fila
				if(listaErrores.length > 0){
					var mensajes = fnParamMarkErrors(listaErrores);
					fnShowNotification((data.message ? fnParamEsc(data.message) + "<br>" : "") + mensajes.join("<br>"), "error");
					return;
				}
				//caso error general sin detalle por fila: no se confirma nada
				if(data.error){
					fnShowNotification(fnParamEsc(data.message || "No fue posible guardar los parametros"), "error");
					return;
				}
				//guardado correcto: los valores enviados pasan a ser los originales
				for(i = 0; i < cambios.length; i++){
					p = objParameterIndex[cambios[i].companyParameterID];
					if(p){ p.customValue = cambios[i].customValue; p.__orig = cambios[i].customValue; }
					$("#tbody_parameter .cuser-param-card[data-id='" + String(cambios[i].companyParameterID).replace(/[^0-9A-Za-z_\-]/g, "") + "']").removeClass("is-dirty has-error");
				}
				fnParamDirtyCount();
				fnShowNotification(fnParamEsc(data.message || "Parametros guardados"), "success");
			},
			error       : function(){ fnWaitClose(); fnShowNotification("Error al guardar los parametros", "error"); }
		});
	}

	$(document).ready(function(){
		if(!varCanEditParameter) return;

		//recargar (avisa si hay cambios sin guardar)
		$(document).on("click", "#btnParameterReload", function(e){
			e.preventDefault();
			if(fnParamDirtyCount() > 0) fnShowConfirm("Confirmar..", "Hay parametros modificados sin guardar. Desea recargar?", fnParamLoad);
			else fnParamLoad();
		});
		$(document).on("click", "#btnParameterSave", function(e){ e.preventDefault(); fnParamSave(); });
		//buscador con espera de 150 ms entre teclas
		$(document).on("input", "#txtParameterSearch", function(){
			clearTimeout(varParameterTimer);
			varParameterTimer = setTimeout(fnParamFilter, 150);
		});
		//entero/decimal: solo digitos, "-" al inicio y un solo punto
		$(document).on("input", "#tbody_parameter input.jsParamNum", function(){
			var dec = $(this).attr("data-type") === "dec";
			var v   = this.value.replace(dec ? /[^0-9.\-]/g : /[^0-9\-]/g, "");
			v = v.charAt(0) + v.substring(1).replace(/-/g, "");
			if(dec){ var k = v.indexOf("."); if(k >= 0) v = v.substring(0, k + 1) + v.substring(k + 1).replace(/\./g, ""); }
			if(v !== this.value) this.value = v;
		});
		//fecha en PC: datepicker del tema, creado al recibir el foco
		$(document).on("focus", "#tbody_parameter input.jsParamDate", function(){
			if(!$(this).data("datepicker")) $(this).datepicker({ format: "yyyy-mm-dd" }).datepicker("show");
		});
		//seguimiento de cambios por fila
		$(document).on("input change changeDate", "#tbody_parameter .jsParamEdit", function(){
			$(this).closest(".cuser-param-card").toggleClass("is-dirty", fnParamIsDirty(this)).removeClass("has-error");
			fnParamDirtyCount();
		});
	});
	/* ==================== Tab Compania (AJAX JSON: name, address, abreviature de tb_company) ==================== */
	function fnCompanySave(){
		var datos = {
			companyID   : $("#companyID").val(),
			name        : $.trim($("#txtCompanyName").val()),
			address     : $.trim($("#txtCompanyAddress").val()),
			abreviature : $.trim($("#txtCompanyAbreviature").val())
		};
		//validacion en cliente: el nombre es obligatorio
		if(datos.name === ""){
			fnShowNotification("El nombre de la compañia es obligatorio", "error");
			$("#txtCompanyName").focus();
			return;
		}

		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : "json",
			type        : "POST",
			contentType : "application/json; charset=utf-8",
			url         : site_url + "app_config_core/saveCompany",
			data        : JSON.stringify(datos),
			success     : function(data){
				fnWaitClose();
				//caso error
				if(data.error){ fnShowNotification(fnParamEsc(data.message || "No fue posible guardar la compañia"), "error"); return; }
				//guardado correcto: se muestran los valores tal como quedaron en el servidor
				if(data.data){
					$("#txtCompanyName").val(data.data.name);
					$("#txtCompanyAddress").val(data.data.address);
					$("#txtCompanyAbreviature").val(data.data.abreviature);
				}
				fnShowNotification(fnParamEsc(data.message || "Compañia guardada"), "success");
			},
			error       : function(){ fnWaitClose(); fnShowNotification("Error al guardar la compañia", "error"); }
		});
	}

	$(document).ready(function(){
		if(!varCanEditParameter) return;
		$(document).on("click", "#btnCompanySave", function(e){ e.preventDefault(); fnCompanySave(); });
	});

	/* ==================== Tabs Configuracion pantallas / Plantillas (AJAX JSON, una tarjeta = un guardado) ==================== */
	//t = "normal" (tb_company_page_setting) o "large" (tb_company_page_setting_large)
	var objPs = {
		normal : { list: [], rows: [], loaded: false, timer: null, companyType: "" },
		large  : { list: [], rows: [], loaded: false, timer: null, companyType: "" }
	};
	var PS_MAX_NORMAL = 4000;

	//Normaliza saltos de linea como lo hace el textarea (\r\n -> \n) para comparar sin falsos cambios
	function fnPsNorm(v){ return fnParamStr(v).replace(/\r\n?/g, "\n"); }
	//Clave de tarjeta: c<id> registro de la empresa, n<id> registro demo aun no guardado
	function fnPsKey(p){ return (p.__new ? "n" : "c") + parseInt(p.id, 10); }
	//Identidad de negocio del registro
	function fnPsIdent(p){ return [fnParamStr(p.controller), fnParamStr(p.method), fnParamStr(p.element)].join("|").toLowerCase(); }
	function fnPsFind(t, key){
		var i, l = objPs[t].list;
		for(i = 0; i < l.length; i++){ if(fnPsKey(l[i]) === key) return l[i]; }
		return null;
	}
	function fnPsIsDirty(p){ return !!p.__new || fnPsNorm(p.__cur) !== p.__orig; }
	//Tabla segun el contenedor de la tarjeta
	function fnPsTableOf($card){ return $card.closest("#list_ps_large").length ? "large" : "normal"; }

	//Copia lo escrito en los textarea a la lista (antes de volver a pintar, para no perder cambios)
	function fnPsSync(t){
		$("#list_ps_" + t + " .cuser-ps-card").each(function(){
			var p = fnPsFind(t, $(this).attr("data-key"));
			if(p) p.__cur = $(this).find(".jsPsEdit").val();
		});
	}
	//Registros de la empresa modificados sin guardar (sin contar los nuevos de demo)
	function fnPsDirtyCount(t){
		if(!t) return fnPsDirtyCount("normal") + fnPsDirtyCount("large");
		var n = 0, i, l = objPs[t].list;
		for(i = 0; i < l.length; i++){ if(!l[i].__new && fnPsIsDirty(l[i])) n++; }
		return n;
	}

	//Pinta las tarjetas; todo el texto de BD se escapa (valuei puede traer HTML de plantillas)
	function fnPsRender(t){
		var st = objPs[t], html = [], i, p, cur, rows, lines, key;
		for(i = 0; i < st.list.length; i++){
			p     = st.list[i];
			cur   = fnPsNorm(p.__cur);
			key   = fnPsKey(p);
			lines = cur.split("\n").length + Math.floor(cur.length / 70);
			rows  = t === "large" ? 14 : Math.max(2, Math.min(8, lines));
			html.push(
				'<div class="cuser-param-card cuser-ps-card' + (t === "large" ? ' cuser-ps-large' : '') + (p.__new ? ' is-new' : '') + (fnPsIsDirty(p) && !p.__new ? ' is-dirty' : '') + '" data-key="' + key + '">' +
					'<div class="cuser-param-head">' +
						'<div class="cuser-param-title">' + fnParamEsc(p.namei || p.element) +
							(p.__new ? '<span class="cuser-ps-badge is-new">Nuevo (demo)</span>' : '<span class="cuser-ps-badge">Empresa</span>') +
						'</div>' +
						'<span class="cuser-param-id">' + (p.__new ? 'demo ' : '') + 'ID ' + fnParamEsc(p.id) + '</span>' +
					'</div>' +
					'<div class="cuser-ps-meta">' +
						'Controlador: <b>' + fnParamEsc(p.controller) + '</b> &middot; ' +
						'Metodo: <b>' + fnParamEsc(p.method) + '</b> &middot; ' +
						'Elemento: <b>' + fnParamEsc(p.element) + '</b>' +
						(fnParamStr(p.type) !== "" ? ' &middot; Tipo: <b>' + fnParamEsc(p.type) + '</b>' : '') +
					'</div>' +
					'<textarea class="form-control cuser-ps-value jsPsEdit" rows="' + rows + '" spellcheck="false" autocomplete="off"' +
						(t === "normal" ? ' maxlength="' + PS_MAX_NORMAL + '"' : '') + '>' + fnParamEsc(cur) + '</textarea>' +
					'<div class="cuser-ps-foot">' +
						'<span class="cuser-ps-msg">' + (p.__new ? 'Se agregara a la empresa al guardar' : '') + '</span>' +
						//Plantillas: Guardar siempre visible; Configuracion: solo cuando hay algo que guardar
						'<a href="#" class="btn btn-success btn-sm jsPsSave"' + (t === "large" || fnPsIsDirty(p) ? '' : ' style="display:none"') + '><i class="icon16 i-checkmark-4"></i> Guardar</a>' +
					'</div>' +
				'</div>'
			);
		}
		var cont = document.getElementById("list_ps_" + t);
		cont.innerHTML = html.join("");
		//clave de busqueda por tarjeta (tr guarda el elemento, igual que en Parametros)
		st.rows = [];
		$(cont).children(".cuser-ps-card").each(function(){
			var q = fnPsFind(t, $(this).attr("data-key"));
			//etiquetas fijas + valuei de BD; el valor actual (__cur, lo escrito sin guardar) se agrega al filtrar
			st.rows.push({ tr: this, p: q, key: q ? fnSearchNorm([q.namei, q.controller, q.method, q.element, q.type, q.id, q.valuei].join(" ")) : "" });
		});
		$("#lblPs" + t + "Count").text(st.list.length);
		//aviso: si la empresa es demo los cambios modifican la configuracion base
		if(st.companyType === "demo"){
			$("#lblPs" + t + "Warn").text("La empresa es de tipo demo: los cambios modifican la configuracion base que usan las empresas sin configuracion propia.");
			$("#divPs" + t + "Warn").show();
		}
		else $("#divPs" + t + "Warn").hide();
		fnPsFilter(t);
	}

	//Filtro en cliente: todas las palabras deben aparecer en las etiquetas o en el valor (valuei)
	function fnPsFilter(t){
		var st = objPs[t], terms = fnSearchNorm($.trim($("#txtPs" + t + "Search").val())).split(/\s+/), i, j, ok, key, visibles = 0;
		for(i = 0; i < st.rows.length; i++){
			ok  = true;
			key = st.rows[i].key + " " + (st.rows[i].p ? fnSearchNorm(st.rows[i].p.__cur) : "");
			for(j = 0; j < terms.length; j++){ if(terms[j] !== "" && key.indexOf(terms[j]) < 0){ ok = false; break; } }
			st.rows[i].tr.style.display = ok ? "" : "none";
			if(ok) visibles++;
		}
		var msg = st.rows.length === 0 ? "No hay registros para la empresa. Use Llenar valores no existentes para agregar los de demo." : (visibles === 0 ? "Ningun registro coincide con la busqueda." : "");
		$("#lblPs" + t + "Empty").text(msg);
		$("#divPs" + t + "Empty").toggle(msg !== "");
	}

	//Prepara un registro recibido del servidor
	function fnPsPrepare(p, isNew){
		p.__new  = !!isNew;
		p.__orig = fnPsNorm(p.valuei);
		p.__cur  = p.__orig;
		return p;
	}

	//Carga los registros de la empresa (mode "company") o los demo faltantes (mode "missing")
	function fnPsLoad(t, mode){
		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : "json",
			type        : "POST",
			contentType : "application/json; charset=utf-8",
			url         : site_url + "app_config_core/getPageSetting",
			data        : JSON.stringify({ companyID: $("#companyID").val(), table: t, mode: mode }),
			success     : function(data){
				fnWaitClose();
				var st = objPs[t], lista, i, ya = {}, agregados = [];
				//caso error
				if(!data || data.error){ fnShowNotification(fnParamEsc((data && data.message) || "No fue posible cargar los registros"), "error"); return; }
				st.companyType = fnParamStr(data.companyType);
				lista = (data.data && data.data.length) ? data.data : [];

				if(mode === "company"){
					//sin datos / con datos: fnPsFilter muestra el aviso de vacio
					st.loaded = true;
					st.list   = [];
					for(i = 0; i < lista.length; i++) st.list.push(fnPsPrepare(lista[i], false));
					fnPsRender(t);
					return;
				}

				//mode missing: agrega arriba solo los demo que aun no estan en pantalla
				fnPsSync(t);
				for(i = 0; i < st.list.length; i++) ya[fnPsIdent(st.list[i])] = true;
				for(i = 0; i < lista.length; i++){
					if(!ya[fnPsIdent(lista[i])]){ agregados.push(fnPsPrepare(lista[i], true)); ya[fnPsIdent(lista[i])] = true; }
				}
				if(agregados.length === 0){ fnShowNotification("No hay valores faltantes: la empresa ya tiene todos los registros de demo", "warning"); return; }
				st.list = agregados.concat(st.list);
				fnPsRender(t);
				fnShowNotification(agregados.length + " registro(s) de demo agregados. Revise y guarde cada tarjeta que desee conservar.", "success");
			},
			error       : function(){ fnWaitClose(); fnShowNotification("Error al cargar los registros", "error"); }
		});
	}

	//Guarda una sola tarjeta
	function fnPsSave(t, $card){
		var p = fnPsFind(t, $card.attr("data-key"));
		if(!p) return;
		var valor = $card.find(".jsPsEdit").val();
		p.__cur   = valor;
		if(!fnPsIsDirty(p)){ fnShowNotification("No hay cambios en este registro", "warning"); return; }
		//validacion en cliente (el servidor vuelve a validar)
		if(t === "normal" && valor.length > PS_MAX_NORMAL){
			$card.addClass("has-error").find(".cuser-ps-msg").text("Maximo " + PS_MAX_NORMAL + " caracteres");
			return;
		}
		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : "json",
			type        : "POST",
			contentType : "application/json; charset=utf-8",
			url         : site_url + "app_config_core/savePageSetting",
			//JSON.stringify escapa comillas, HTML y saltos de linea: el valor llega intacto
			data        : JSON.stringify({ companyID: $("#companyID").val(), table: t, id: p.id, isNew: p.__new, valuei: valor }),
			success     : function(data){
				fnWaitClose();
				var st = objPs[t], i;
				//caso error
				if(!data || data.error){
					var msg = fnParamStr((data && data.message) || "No fue posible guardar el registro");
					$card.addClass("has-error").find(".cuser-ps-msg").text(msg);
					fnShowNotification(fnParamEsc(msg), "error");
					return;
				}
				fnPsSync(t);
				//guardado: lo enviado pasa a ser el valor original
				p.valuei = valor;
				p.__orig = fnPsNorm(valor);
				p.__cur  = valor;
				if(p.__new){
					//si ya existia en la empresa (no se inserto) se quita la tarjeta repetida
					for(i = st.list.length - 1; i >= 0; i--){
						if(st.list[i] !== p && !st.list[i].__new && parseInt(st.list[i].id, 10) === parseInt(data.id, 10)) st.list.splice(i, 1);
					}
					p.__new = false;
					p.id    = data.id;
					p.keyi  = data.keyi;
				}
				fnPsRender(t);
				fnShowNotification(data.inserted ? "Registro agregado a la empresa" : "Registro guardado", "success");
			},
			error       : function(){ fnWaitClose(); fnShowNotification("Error al guardar el registro", "error"); }
		});
	}

	$(document).ready(function(){
		if(!varCanEditParameter) return;

		//recargar (avisa si hay cambios o tarjetas nuevas sin guardar)
		$(document).on("click", "#btnPsnormalReload, #btnPslargeReload", function(e){
			e.preventDefault();
			var t = this.id === "btnPslargeReload" ? "large" : "normal", i, pend = 0;
			fnPsSync(t);
			for(i = 0; i < objPs[t].list.length; i++){ if(fnPsIsDirty(objPs[t].list[i])) pend++; }
			if(pend > 0) fnShowConfirm("Confirmar..", "Hay registros modificados o nuevos sin guardar. Desea recargar?", function(){ fnPsLoad(t, "company"); });
			else fnPsLoad(t, "company");
		});
		//llenar valores no existentes: trae los demo que la empresa no tiene (no guarda nada)
		$(document).on("click", "#btnPsnormalFill, #btnPslargeFill", function(e){
			e.preventDefault();
			var t = this.id === "btnPslargeFill" ? "large" : "normal";
			if(!objPs[t].loaded){ fnShowNotification("Espere a que carguen los registros de la empresa", "warning"); return; }
			fnPsLoad(t, "missing");
		});
		//guardar una tarjeta
		$(document).on("click", ".cuser-ps-card .jsPsSave", function(e){
			e.preventDefault();
			var $card = $(this).closest(".cuser-ps-card");
			fnPsSave(fnPsTableOf($card), $card);
		});
		//seguimiento de cambios por tarjeta
		$(document).on("input change", ".cuser-ps-card .jsPsEdit", function(){
			var $card = $(this).closest(".cuser-ps-card");
			var p     = fnPsFind(fnPsTableOf($card), $card.attr("data-key"));
			if(!p) return;
			p.__cur   = this.value;
			var sucio = fnPsIsDirty(p);
			$card.toggleClass("is-dirty", sucio && !p.__new).removeClass("has-error");
			$card.find(".cuser-ps-msg").text(p.__new ? "Se agregara a la empresa al guardar" : "");
			//Configuracion: mostrar u ocultar Guardar segun haya cambios; Plantillas: siempre visible
			$card.find(".jsPsSave").toggle(sucio || fnPsTableOf($card) === "large");
		});
		//buscadores con espera de 150 ms entre teclas
		$(document).on("input", "#txtPsnormalSearch, #txtPslargeSearch", function(){
			var t = this.id === "txtPslargeSearch" ? "large" : "normal";
			clearTimeout(objPs[t].timer);
			objPs[t].timer = setTimeout(function(){ fnPsFilter(t); }, 150);
		});
	});

	/* ==================== Seccion Archivos de configuracion (portado de core_merge/deploy, sin compania ni agente) ==================== */
	var varCanEditConfigFiles = <?php echo !empty($canEditConfigFiles) ? "true" : "false"; ?>;
	var objCfgf               = {
		loaded     : false,	//la lista ya se pidio (carga diferida al abrir la seccion)
		busy       : false,	//hay una peticion en curso
		critical   : [],	//nombres de archivos criticos
		files      : [],	//archivos listados
		name       : "",	//archivo abierto en el editor
		sha        : "",	//sha256 del contenido leido/guardado (control de concurrencia)
		original   : "",	//contenido leido/guardado (normalizado a \n)
		eol        : "",	//fin de linea original (solo informativo: el servidor lo conserva)
		readonly   : false,
		isCritical : false,
		dirty      : false
	};

	//Entero con separador de miles (1,234)
	function fnCfgfInt(n){ return Number(n || 0).toLocaleString("en-US", { maximumFractionDigits: 0 }); }
	//Tamano legible: bytes, KB o MB con dos decimales (1,234.56 KB)
	function fnCfgfBytes(bytes){
		var n = Number(bytes || 0);
		if(n < 1024)    return fnCfgfInt(n) + " bytes";
		if(n < 1048576) return (n / 1024).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + " KB";
		return (n / 1048576).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + " MB";
	}
	//Fecha legible: acepta marca Unix (segundos) o texto del servidor
	function fnCfgfDate(value){
		if(value === null || value === undefined || value === "") return "-";
		if(!/^\d+$/.test(String(value))) return String(value);
		var d   = new Date(Number(value) * 1000);
		var pad = function(x){ return (x < 10 ? "0" : "") + x; };
		return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate()) + " " + pad(d.getHours()) + ":" + pad(d.getMinutes());
	}
	//El textarea normaliza los saltos a \n: se compara y se envia siempre normalizado (LF)
	function fnCfgfNorm(text){ return fnParamStr(text).replace(/\r\n?/g, "\n"); }
	//Aviso en linea: tipo ok, bad, warn o info (el html ya debe venir escapado)
	function fnCfgfAlert(tipo, html){ return '<div class="cfgf-alert is-' + tipo + '">' + html + '</div>'; }
	//Cambios sin guardar del editor (para la navegacion y beforeunload)
	function fnCfgfPendientes(){ return objCfgf.dirty ? 1 : 0; }

	//Habilita o deshabilita los controles segun el estado
	function fnCfgfButtons(){
		var has    = !!objCfgf.name;
		var conCri = has && objCfgf.isCritical && !objCfgf.readonly;
		var chk    = $("#chkCfgfCritical").prop("checked");
		//archivo critico: Guardar exige marcar la casilla de confirmacion
		var critOk = !objCfgf.isCritical || chk;
		$("#btnCfgfList").prop("disabled", objCfgf.busy);
		$("#btnCfgfSave").prop("disabled", objCfgf.busy || !has || objCfgf.readonly || !objCfgf.dirty || !critOk);
		$("#btnCfgfDiscard").prop("disabled", objCfgf.busy || !has || objCfgf.readonly || !objCfgf.dirty);
		$("#btnCfgfClose").prop("disabled", objCfgf.busy);
		$("#divCfgfList .jsCfgfOpen").prop("disabled", objCfgf.busy);
		$("#lblCfgfCritical").toggle(conCri).toggleClass("is-on", conCri && chk);
		$("#lblNavCfgfDirty").toggle(objCfgf.dirty);
		fnCfgfFileChips();
	}

	//Chips del archivo abierto: nombre, fin de linea, solo lectura, critico y estado de cambios
	function fnCfgfFileChips(){
		if(!objCfgf.name){ $("#divCfgfFileChips").html(""); return; }
		$("#divCfgfFileChips").html(
			'<span class="cfgf-chip">Archivo: <b>' + fnParamEsc(objCfgf.name) + '</b></span>' +
			(objCfgf.eol ? '<span class="cfgf-chip">Fin de línea: <b>' + fnParamEsc(objCfgf.eol) + '</b></span>' : '') +
			(objCfgf.readonly ? '<span class="cfgf-chip is-warn">Solo lectura</span>' : '') +
			(objCfgf.isCritical ? '<span class="cfgf-chip is-bad">Crítico</span>' : '') +
			(objCfgf.dirty ? '<span class="cfgf-chip is-warn">Cambios sin guardar</span>' : (objCfgf.readonly ? '' : '<span class="cfgf-chip is-ok">Sin cambios</span>'))
		);
	}

	//Ejecuta callback; si el archivo abierto tiene cambios sin guardar primero pide confirmacion
	function fnCfgfConfirmDiscard(callback){
		if(!objCfgf.dirty){ callback(); return; }
		fnShowConfirm("Cambios sin guardar", "El archivo <b>" + fnParamEsc(objCfgf.name) + "</b> tiene cambios sin guardar. Si continúa, se perderán.", callback);
	}

	//Cierra el editor y olvida el archivo abierto
	function fnCfgfCloseEditor(){
		objCfgf.name       = "";
		objCfgf.sha        = "";
		objCfgf.original   = "";
		objCfgf.eol        = "";
		objCfgf.readonly   = false;
		objCfgf.isCritical = false;
		objCfgf.dirty      = false;
		$("#txtCfgfEditor").val("").prop("readonly", false);
		$("#chkCfgfCritical").prop("checked", false);
		$("#divCfgfEditorBox").hide();
		fnCfgfMarkRow();
		fnCfgfButtons();
	}

	//Resalta en la lista la fila del archivo abierto
	function fnCfgfMarkRow(){
		$("#divCfgfList .cfgf-row").each(function(){
			$(this).toggleClass("is-current", $(this).attr("data-name") === objCfgf.name);
		});
	}

	//Pinta la lista de archivos (una fila por archivo, sin tabla)
	function fnCfgfRenderList(){
		$("#lblCfgfCount").text(fnCfgfInt(objCfgf.files.length));
		//sin datos
		if(!objCfgf.files.length){
			$("#divCfgfList").html(fnCfgfAlert("info", "No hay archivos de configuración para mostrar."));
			return;
		}
		//con datos
		var html = $.map(objCfgf.files, function(f){
			var critico = !!f.critical || objCfgf.critical.indexOf(f.name) >= 0;
			return '<div class="cfgf-row" data-name="' + fnParamEsc(f.name) + '">' +
				'<div class="cfgf-row-info">' +
					'<span class="cfgf-row-name">' + fnParamEsc(f.name) + '</span>' +
					(f.readonly ? '<span class="cfgf-badge is-warn">Solo lectura</span>' : '') +
					(critico ? '<span class="cfgf-badge is-risk">Crítico</span>' : '') +
					'<div class="cfgf-hint">' + fnParamEsc(fnCfgfBytes(f.size)) + ' &middot; Modificado: ' + fnParamEsc(fnCfgfDate(f.mtime)) + '</div>' +
				'</div>' +
				'<button type="button" class="btn btn-default btn-sm jsCfgfOpen">' + (f.readonly ? 'Ver' : 'Abrir') + '</button>' +
			'</div>';
		}).join("");
		$("#divCfgfList").html('<div class="cfgf-list">' + html + '</div>');
		fnCfgfMarkRow();
		fnCfgfButtons();
	}

	//Lista los archivos de app/Config (configList)
	function fnCfgfLoadList(){
		objCfgf.loaded = true;
		objCfgf.busy   = true;
		$("#divCfgfList").html('<p class="cfgf-hint">Consultando los archivos...</p>');
		fnCfgfButtons();
		$.ajax({
			cache    : false,
			dataType : "json",
			type     : "POST",
			url      : site_url + "app_config_core/configList",
			data     : {},
			success  : function(data){
				objCfgf.busy = false;
				//caso error
				if(!data || data.error){
					objCfgf.files = [];
					$("#lblCfgfCount").text("0");
					$("#divCfgfList").html(fnCfgfAlert("bad", fnParamEsc((data && data.message) || "No fue posible listar los archivos de configuración")));
					fnCfgfButtons();
					return;
				}
				//sin datos / con datos: fnCfgfRenderList muestra el aviso de vacio
				objCfgf.critical = (data.data && data.data.critical && data.data.critical.length) ? data.data.critical : [];
				objCfgf.files    = (data.data && data.data.files && data.data.files.length) ? data.data.files : [];
				fnCfgfRenderList();
				fnCfgfButtons();
			},
			error    : function(){
				objCfgf.busy = false;
				$("#divCfgfList").html(fnCfgfAlert("bad", "Error de comunicación al listar los archivos de configuración"));
				fnCfgfButtons();
			}
		});
	}

	//Lee un archivo y lo carga en el editor (configRead)
	function fnCfgfRead(name){
		objCfgf.busy = true;
		fnCfgfButtons();
		$("#divCfgfResult").html(fnCfgfAlert("info", "Leyendo " + fnParamEsc(name) + "..."));
		$.ajax({
			cache    : false,
			dataType : "json",
			type     : "POST",
			url      : site_url + "app_config_core/configRead",
			data     : { name: name },
			success  : function(data){
				objCfgf.busy = false;
				//caso error
				if(!data || data.error){
					$("#divCfgfResult").html(fnCfgfAlert("bad", fnParamEsc((data && data.message) || ("No fue posible leer " + name))));
					fnCfgfButtons();
					return;
				}
				//sin datos: el servidor no devolvio el contenido
				if(!data.data || data.data.content === undefined || data.data.content === null){
					$("#divCfgfResult").html(fnCfgfAlert("warn", "El servidor no devolvió el contenido de " + fnParamEsc(name) + "."));
					fnCfgfButtons();
					return;
				}
				//con datos: se guarda sha y original para detectar cambios y concurrencia
				var d     = data.data;
				var entry = $.grep(objCfgf.files, function(f){ return f.name === (d.name || name); })[0] || {};
				objCfgf.name       = d.name || name;
				objCfgf.sha        = d.sha256 || "";
				objCfgf.original   = fnCfgfNorm(d.content);
				objCfgf.eol        = fnParamStr(d.eol);
				objCfgf.readonly   = !!d.readonly;
				objCfgf.isCritical = !!d.critical || !!entry.critical || objCfgf.critical.indexOf(objCfgf.name) >= 0;
				objCfgf.dirty      = false;
				$("#chkCfgfCritical").prop("checked", false);
				$("#txtCfgfEditor").val(objCfgf.original).prop("readonly", objCfgf.readonly).scrollTop(0).scrollLeft(0);
				$("#divCfgfEditorBox").show();
				$("#divCfgfResult").html(objCfgf.readonly ? fnCfgfAlert("info", "Archivo de solo lectura: se muestra para consulta y no se puede guardar desde aquí.") : "");
				fnCfgfMarkRow();
				fnCfgfButtons();
			},
			error    : function(){
				objCfgf.busy = false;
				$("#divCfgfResult").html(fnCfgfAlert("bad", "Error de comunicación al leer " + fnParamEsc(name)));
				fnCfgfButtons();
			}
		});
	}

	//Guarda el archivo abierto (configSave); el contenido viaja en LF
	function fnCfgfSave(){
		var name = objCfgf.name;
		if(!name || objCfgf.readonly || !objCfgf.dirty || objCfgf.busy) return;
		//validacion en cliente: archivo critico exige la casilla marcada
		if(objCfgf.isCritical && !$("#chkCfgfCritical").prop("checked")){
			fnShowNotification("Marque la casilla de confirmación para guardar un archivo crítico", "error");
			return;
		}
		var content = fnCfgfNorm($("#txtCfgfEditor").val());
		objCfgf.busy = true;
		fnCfgfButtons();
		$("#divCfgfResult").html(fnCfgfAlert("info", "Validando, respaldando y guardando " + fnParamEsc(name) + "..."));
		fnWaitOpen();
		$.ajax({
			cache    : false,
			dataType : "json",
			type     : "POST",
			url      : site_url + "app_config_core/configSave",
			data     : { name: name, content: content, sha: objCfgf.sha, confirm: (objCfgf.isCritical && $("#chkCfgfCritical").prop("checked")) ? "1" : "" },
			success  : function(data){
				fnWaitClose();
				objCfgf.busy = false;
				//el usuario cerro o cambio de archivo mientras se guardaba
				if(objCfgf.name !== name){ fnCfgfButtons(); return; }
				//caso error (sintaxis, concurrencia por sha, permisos...): el texto se conserva en el editor
				if(!data || data.error){
					$("#divCfgfResult").html(fnCfgfAlert("bad", fnParamEsc((data && data.message) || ("No fue posible guardar " + name))));
					fnCfgfButtons();
					return;
				}
				//sin datos: no se puede confirmar el nuevo sha
				if(!data.data){
					$("#divCfgfResult").html(fnCfgfAlert("warn", "El servidor no confirmó el guardado. Actualice la lista y vuelva a abrir el archivo."));
					fnCfgfButtons();
					return;
				}
				var d = data.data;
				if(d.restored){
					//el sistema dejo de responder y se restauro el original: los cambios siguen en el editor para corregirlos
					$("#divCfgfResult").html(fnCfgfAlert("bad", "El sistema dejó de responder y se restauró el archivo original. Revise el contenido; sus cambios siguen en el editor."));
					fnCfgfButtons();
					return;
				}
				//con datos: lo guardado pasa a ser el original
				objCfgf.sha      = d.sha256 || objCfgf.sha;
				objCfgf.original = content;
				objCfgf.dirty    = fnCfgfNorm($("#txtCfgfEditor").val()) !== content;	//por si escribio mientras se guardaba
				$("#chkCfgfCritical").prop("checked", false);
				$("#divCfgfResult").html(fnCfgfAlert("ok", "Archivo guardado." +
					(d.backup ? " Respaldo: <b>" + fnParamEsc(d.backup) + "</b>." : " Sin respaldo.") +
					(d.pingOk ? " El sistema responde." : "")));
				fnCfgfButtons();
				fnShowNotification(fnParamEsc(data.message || "Archivo guardado"), "success");
			},
			error    : function(){
				fnWaitClose();
				objCfgf.busy = false;
				$("#divCfgfResult").html(fnCfgfAlert("bad", "Error de comunicación al guardar " + fnParamEsc(name) + ". Verifique el archivo antes de volver a intentar."));
				fnCfgfButtons();
			}
		});
	}

	$(document).ready(function(){
		if(!varCanEditParameter || !varCanEditConfigFiles) return;

		//actualizar lista (cierra el editor; pide confirmacion si hay cambios)
		$(document).on("click", "#btnCfgfList", function(e){
			e.preventDefault();
			if(objCfgf.busy) return;
			fnCfgfConfirmDiscard(function(){
				fnCfgfCloseEditor();
				$("#divCfgfResult").html("");
				fnCfgfLoadList();
			});
		});
		//abrir un archivo: la fila completa es el blanco tactil (incluye el boton Abrir/Ver)
		$(document).on("click", "#divCfgfList .cfgf-row", function(e){
			e.preventDefault();
			var name = $(this).attr("data-name");
			if(objCfgf.busy || !name) return;
			fnCfgfConfirmDiscard(function(){ fnCfgfRead(name); });
		});
		//cada cambio en el editor recalcula si hay cambios sin guardar
		$(document).on("input", "#txtCfgfEditor", function(){
			if(!objCfgf.name || objCfgf.readonly) return;
			var dirty = fnCfgfNorm(this.value) !== objCfgf.original;
			if(dirty !== objCfgf.dirty){ objCfgf.dirty = dirty; fnCfgfButtons(); }
		});
		//Tab inserta una tabulacion (Shift+Tab conserva la navegacion para salir del editor)
		$(document).on("keydown", "#txtCfgfEditor", function(ev){
			var oe = ev.originalEvent || ev;
			if(oe.key !== "Tab" || oe.shiftKey || oe.ctrlKey || oe.altKey || oe.metaKey || this.readOnly) return;
			ev.preventDefault();
			var inserted = false;
			try { inserted = document.execCommand("insertText", false, "\t"); } catch(err){ inserted = false; }	//conserva deshacer (Ctrl+Z)
			if(!inserted){
				var start = this.selectionStart, end = this.selectionEnd;
				this.value = this.value.substring(0, start) + "\t" + this.value.substring(end);
				this.selectionStart = this.selectionEnd = start + 1;
				$(this).trigger("input");
			}
		});
		//casilla de archivo critico: habilita Guardar
		$(document).on("change", "#chkCfgfCritical", function(){ fnCfgfButtons(); });
		$(document).on("click", "#btnCfgfSave", function(e){ e.preventDefault(); fnCfgfSave(); });
		//descartar: vuelve al contenido leido/guardado sin consultar al servidor
		$(document).on("click", "#btnCfgfDiscard", function(e){
			e.preventDefault();
			if(!objCfgf.dirty) return;
			fnShowConfirm("Descartar cambios", "Se perderán los cambios hechos en <b>" + fnParamEsc(objCfgf.name) + "</b>. Desea continuar?", function(){
				$("#txtCfgfEditor").val(objCfgf.original);
				objCfgf.dirty = false;
				$("#chkCfgfCritical").prop("checked", false);
				$("#divCfgfResult").html("");
				fnCfgfButtons();
			});
		});
		//cerrar el editor (pide confirmacion si hay cambios)
		$(document).on("click", "#btnCfgfClose", function(e){
			e.preventDefault();
			if(objCfgf.busy) return;
			fnCfgfConfirmDiscard(function(){
				fnCfgfCloseEditor();
				$("#divCfgfResult").html("");
			});
		});
	});

	/* ==================== Seccion Logos (FormData logo_1..logo_4, sameForAll) ==================== */
	var LOGO_MAX       = 1048576;	//1 MB por imagen (validacion en el cliente; el servidor vuelve a validar)
	var CFGF_LOGO_BASE = <?php echo json_encode(isset($logoBaseUrl) ? (string)$logoBaseUrl : ""); ?>;
	var objLogo        = { loaded: false, busy: false, previews: {} };
	if(CFGF_LOGO_BASE !== "" && CFGF_LOGO_BASE.charAt(CFGF_LOGO_BASE.length - 1) !== "/") CFGF_LOGO_BASE += "/";

	//Inputs con imagen adjunta (las invalidas se quitan al elegirlas)
	function fnLogoAttached(){
		return $(".cfgf-logo-file").filter(function(){ return this.files && this.files.length > 0; });
	}

	//Quita el adjunto y la vista previa de un bloque (message: aviso opcional ya escapado)
	function fnLogoClear(n, message){
		var input = document.getElementById("fileLogo" + n);
		if(input) input.value = "";
		if(objLogo.previews[n]){ URL.revokeObjectURL(objLogo.previews[n]); delete objLogo.previews[n]; }
		$("#imgLogoPrev" + n).removeAttr("src").hide();
		$("#lblLogoInfo" + n).html(message || "");
		$("#divLogo" + n).removeClass("is-on");
		$(".cfgf-logo-clear[data-n='" + n + "']").hide();
	}
	function fnLogoClearAll(){
		$(".cfgf-logo-file").each(function(){ fnLogoClear($(this).attr("data-n")); });
	}

	//Casilla "mismo logo" solo con un adjunto; Enviar solo con adjuntos
	function fnLogoState(){
		var count = fnLogoAttached().length;
		var $same = $("#chkLogoSame");
		$(".cfgf-logo-file").prop("disabled", objLogo.busy);
		if(count !== 1) $same.prop("checked", false);
		$same.prop("disabled", count !== 1 || objLogo.busy);
		$same.closest(".cfgf-option").toggleClass("is-on", $same.prop("checked"));
		$("#btnLogoSend").prop("disabled", count === 0 || objLogo.busy);
	}

	//Vuelve a pedir las imagenes actuales con ?v= para no usar la cache del navegador
	function fnLogoRefreshCurrent(){
		var v = Date.now();
		objLogo.loaded = true;
		$(".jsLogoCur").each(function(){
			var n = this.id.replace("imgLogoCur", "");
			if(CFGF_LOGO_BASE === ""){
				$(this).hide();
				$("#lblLogoCur" + n).text("Sin ruta de logos configurada").show();
				return;
			}
			$("#lblLogoCur" + n).text("Cargando...").show();
			this.src = CFGF_LOGO_BASE + encodeURIComponent($(this).attr("data-name")) + "?v=" + v;
		});
	}

	//Envia los logos adjuntos (logoUpload)
	function fnLogoSend(){
		var $inputs = fnLogoAttached();
		if(!$inputs.length || objLogo.busy) return;
		var form = new FormData();
		form.append("sameForAll", ($("#chkLogoSame").prop("checked") && $inputs.length === 1) ? "1" : "0");
		$inputs.each(function(){ form.append($(this).attr("data-field"), this.files[0]); });

		objLogo.busy = true;
		fnLogoState();
		$("#divLogoResult").html(fnCfgfAlert("info", "Enviando " + fnCfgfInt($inputs.length) + " imagen(es)..."));
		fnWaitOpen();
		$.ajax({
			cache       : false,
			dataType    : "json",
			type        : "POST",
			url         : site_url + "app_config_core/logoUpload",
			data        : form,
			processData : false,
			contentType : false,
			success     : function(data){
				fnWaitClose();
				objLogo.busy = false;
				var html = "", files, failed;
				//caso error
				if(!data || data.error){
					$("#divLogoResult").html(fnCfgfAlert("bad", fnParamEsc((data && data.message) || "No fue posible guardar los logos")));
					fnLogoState();
					return;
				}
				files = (data.data && data.data.files && data.data.files.length) ? data.data.files : [];
				//sin datos
				if(!files.length){
					html = fnCfgfAlert("warn", "El servidor no devolvió resultados por archivo.");
				}
				//con datos: resultado por archivo
				else {
					failed = $.grep(files, function(f){ return !f.ok; }).length;
					html   = fnCfgfAlert(failed ? "bad" : "ok", failed ? fnCfgfInt(failed) + " de " + fnCfgfInt(files.length) + " logos no se pudieron guardar." : fnCfgfInt(files.length) + " logos guardados.") +
						'<div class="cfgf-list">' + $.map(files, function(f){
							return '<div class="cfgf-row is-static"><div class="cfgf-row-info">' +
								'<span class="cfgf-row-name">' + fnParamEsc(f.name) + '</span>' +
								'<span class="cfgf-badge ' + (f.ok ? 'is-new' : 'is-risk') + '">' + (f.ok ? 'Guardado' : 'Error') + '</span>' +
								'<div class="cfgf-hint">' + (f.size ? fnParamEsc(fnCfgfBytes(f.size)) : '-') +
								(f.width && f.height ? ' &middot; ' + fnCfgfInt(f.width) + ' &times; ' + fnCfgfInt(f.height) + ' px' : '') + '</div>' +
								(f.message ? '<div class="cfgf-hint">' + fnParamEsc(f.message) + '</div>' : '') +
							'</div></div>';
						}).join("") + '</div>';
					//si todo se guardo se limpian los adjuntos para no reenviarlos
					if(!failed) fnLogoClearAll();
					//se refrescan las imagenes actuales si al menos uno se guardo
					if(failed < files.length) fnLogoRefreshCurrent();
				}
				if(data.data && data.data.warnings && data.data.warnings.length){
					html += fnCfgfAlert("warn", $.map(data.data.warnings, function(w){ return fnParamEsc(w); }).join("<br>"));
				}
				$("#divLogoResult").html(html);
				fnLogoState();
			},
			error       : function(){
				fnWaitClose();
				objLogo.busy = false;
				$("#divLogoResult").html(fnCfgfAlert("bad", "Error de comunicación al enviar los logos"));
				fnLogoState();
			}
		});
	}

	$(document).ready(function(){
		if(!varCanEditParameter) return;

		//imagen actual: se muestra al cargar; si no existe se avisa (load/error no burbujean: enlace directo)
		$(".jsLogoCur").on("load", function(){
			$(this).show();
			$("#lblLogoCur" + this.id.replace("imgLogoCur", "")).hide();
		}).on("error", function(){
			$(this).hide();
			$("#lblLogoCur" + this.id.replace("imgLogoCur", "")).text("Sin imagen actual").show();
		});
		//validacion al elegir: solo PNG/JPEG y maximo 1 MB; vista previa local
		$(document).on("change", ".cfgf-logo-file", function(){
			var n    = $(this).attr("data-n");
			var file = this.files && this.files[0];
			if(!file){ fnLogoClear(n); fnLogoState(); return; }
			var typeOk = /^image\/(png|jpeg)$/i.test(file.type) || (!file.type && /\.(png|jpe?g)$/i.test(file.name));
			if(!typeOk){
				fnLogoClear(n, '<span style="color:var(--pv2-bad)">' + fnParamEsc(file.name) + ': solo se aceptan imágenes PNG o JPG.</span>');
				fnLogoState();
				return;
			}
			if(file.size > LOGO_MAX){
				fnLogoClear(n, '<span style="color:var(--pv2-bad)">' + fnParamEsc(file.name) + ' pesa ' + fnParamEsc(fnCfgfBytes(file.size)) + ': el máximo es 1 MB.</span>');
				fnLogoState();
				return;
			}
			if(objLogo.previews[n]) URL.revokeObjectURL(objLogo.previews[n]);
			objLogo.previews[n] = URL.createObjectURL(file);
			$("#imgLogoPrev" + n).attr("src", objLogo.previews[n]).show();
			$("#lblLogoInfo" + n).html(fnParamEsc(file.name) + ' &middot; ' + fnParamEsc(fnCfgfBytes(file.size)) + ' &rarr; se guardará como <b>' + fnParamEsc($(this).attr("data-target")) + '</b>');
			$("#divLogo" + n).addClass("is-on");
			$(".cfgf-logo-clear[data-n='" + n + "']").show();
			$("#divLogoResult").html("");
			fnLogoState();
		});
		//quitar el adjunto de un bloque
		$(document).on("click", ".cfgf-logo-clear", function(e){
			e.preventDefault();
			fnLogoClear($(this).attr("data-n"));
			fnLogoState();
		});
		$(document).on("change", "#chkLogoSame", function(){
			$(this).closest(".cfgf-option").toggleClass("is-on", this.checked);
		});
		$(document).on("click", "#btnLogoSend", function(e){ e.preventDefault(); fnLogoSend(); });
		fnLogoState();
	});

	/* ==================== Reset: limpiar la BD y renombrar la carpeta (solo isAdmin) ==================== */
	var varResetBusy = false;

	//Habilita los botones segun lo escrito: RESET exacto y nombre de carpeta valido
	function fnResetButtons(){
		var confirmOk = String($("#txtResetConfirm").val() || "").trim() === "RESET";
		var folderOk  = /^[A-Za-z0-9_-]{1,60}$/.test(String($("#txtResetFolder").val() || "").trim());
		$("#btnResetRun").prop("disabled", varResetBusy || !confirmOk);
		$("#btnResetRename").prop("disabled", varResetBusy || !folderOk);
	}

	//Cierra la sesion despues de un reset correcto (vuelve a entrar con la BD limpia)
	function fnResetLogout(url){
		setTimeout(function(){ window.location.href = url; }, 2500);
	}

	//Ejecuta script_start_clear_base.sql: el servidor respalda la BD antes de borrar
	function fnResetRun(){
		if(varResetBusy) return;
		if(String($("#txtResetConfirm").val() || "").trim() !== "RESET"){
			fnShowNotification("Escriba RESET para confirmar", "error");
			return;
		}
		fnShowConfirm("Limpiar la base de datos", "Se borrarán los datos de la base de datos actual (se guarda un respaldo antes). Al terminar se cerrará la sesión. ¿Desea continuar?", function(){
			varResetBusy = true;
			fnResetButtons();
			$("#divResetResult").html(fnCfgfAlert("info", "Respaldando la base de datos y ejecutando el reset..."));
			fnWaitOpen();
			$.ajax({
				cache    : false,
				dataType : "json",
				type     : "POST",
				url      : site_url + "app_config_core/resetDatabase",
				data     : { confirm: "RESET" },
				success  : function(data){
					fnWaitClose();
					varResetBusy = false;
					//caso error: respaldo fallido o sentencia fallida (el mensaje dice cual y donde quedo el respaldo)
					if(!data || data.error){
						$("#divResetResult").html(fnCfgfAlert("bad", fnParamEsc((data && data.message) || "No fue posible ejecutar el reset.")));
						fnResetButtons();
						return;
					}
					//sin datos: no se puede confirmar lo ejecutado
					if(!data.data){
						$("#divResetResult").html(fnCfgfAlert("warn", "El servidor no confirmó el reset. Se cerrará la sesión."));
						fnResetLogout(site_url + "core_acount/logout");
						return;
					}
					//con datos: informar y cerrar la sesion
					var d = data.data;
					$("#divResetResult").html(fnCfgfAlert("ok", "Reset aplicado: " + fnCfgfInt(d.executed) + " de " + fnCfgfInt(d.total) + " sentencias." +
						(d.backup ? " Respaldo: <b>" + fnParamEsc(d.backup) + "</b>." : "") + " Cerrando la sesión..."));
					$("#txtResetConfirm").val("");
					fnResetLogout(site_url + "core_acount/logout");
				},
				error    : function(){
					fnWaitClose();
					varResetBusy = false;
					$("#divResetResult").html(fnCfgfAlert("bad", "Error de comunicación al ejecutar el reset. Revise los datos antes de volver a intentar."));
					fnResetButtons();
				}
			});
		});
	}

	//Renombra la carpeta del sistema y APP_COMERCE_NAME; la sesion se cierra en el servidor
	function fnResetRename(){
		if(varResetBusy) return;
		var folder = String($("#txtResetFolder").val() || "").trim();
		if(!/^[A-Za-z0-9_-]{1,60}$/.test(folder)){
			fnShowNotification("Nombre de carpeta inválido: solo letras, números, - y _", "error");
			return;
		}
		fnShowConfirm("Renombrar la carpeta del sistema", "La carpeta pasará a llamarse <b>" + fnParamEsc(folder) + "</b> y APP_COMERCE_NAME tomará el mismo nombre. Se cerrará la sesión. ¿Desea continuar?", function(){
			varResetBusy = true;
			fnResetButtons();
			$("#divResetRenameResult").html(fnCfgfAlert("info", "Renombrando la carpeta..."));
			fnWaitOpen();
			$.ajax({
				cache    : false,
				dataType : "json",
				type     : "POST",
				url      : site_url + "app_config_core/renameFolder",
				data     : { folderName: folder },
				success  : function(data){
					fnWaitClose();
					varResetBusy = false;
					//caso error: carpeta ya existe, archivos abiertos, etc. (si la sesion se cerro el mensaje lo dice)
					if(!data || data.error){
						$("#divResetRenameResult").html(fnCfgfAlert("bad", fnParamEsc((data && data.message) || "No fue posible renombrar la carpeta.")));
						fnResetButtons();
						return;
					}
					//sin datos: no se conoce la URL nueva
					if(!data.data){
						$("#divResetRenameResult").html(fnCfgfAlert("warn", "El servidor no confirmó el cambio. Vuelva a entrar al sistema."));
						return;
					}
					//con datos: avisar las rutas que quedaron con el nombre viejo y llevar a la URL nueva
					var d     = data.data;
					var aviso = (d.pathsWarning && d.pathsWarning.length)
						? " Corrija a mano en Constants.php: <b>" + d.pathsWarning.map(fnParamEsc).join(", ") + "</b> (siguen con el nombre anterior)."
						: "";
					$("#divResetRenameResult").html(fnCfgfAlert("ok", "Carpeta renombrada a <b>" + fnParamEsc(d.folder) + "</b>. Nueva dirección: <b>" + fnParamEsc(d.newUrl) + "</b>." + aviso +
						" Si el sistema usa un Alias de Apache, actualícelo y reinicie Apache. <a href=\"" + fnParamEsc(d.newUrl) + "\">Entrar de nuevo</a>"));
					$("#btnResetRun, #btnResetRename, #txtResetConfirm, #txtResetFolder").prop("disabled", true);
				},
				error    : function(){
					fnWaitClose();
					varResetBusy = false;
					$("#divResetRenameResult").html(fnCfgfAlert("bad", "Error de comunicación al renombrar. Verifique si la carpeta cambió antes de volver a intentar."));
					fnResetButtons();
				}
			});
		});
	}

	$(document).ready(function(){
		$(document).on("input", "#txtResetConfirm, #txtResetFolder", fnResetButtons);
		$(document).on("click", "#btnResetRun", function(e){ e.preventDefault(); fnResetRun(); });
		$(document).on("click", "#btnResetRename", function(e){ e.preventDefault(); fnResetRename(); });
		fnResetButtons();
	});

	/* ==================== Navegacion entre secciones (tarjetas en PC, select nativo en telefono) ==================== */
	//File System y Reset solo existen si el usuario es isAdmin (la tarjeta, la opcion y la seccion no se dibujan)
	var CFG_SECCIONES    = ["compania", "parametros", "pantallas", "plantillas"].concat(["logos"], varCanEditConfigFiles ? ["archivos", "reset"] : []);
	var varCfgSeccion    = "";

	//Seccion valida desde el hash de la URL (#compania, #parametros, #pantallas, #plantillas, #archivos, #logos); por defecto Compania
	function fnCfgSeccionDeHash(){
		var h = String(window.location.hash || "").replace(/^#/, "").toLowerCase();
		return CFG_SECCIONES.indexOf(h) >= 0 ? h : "compania";
	}

	//Cambios sin guardar de una seccion (Compania no lleva seguimiento)
	function fnCfgPendientes(sec){
		if(sec === "parametros") return fnParamDirtyCount();
		if(sec === "pantallas")  { fnPsSync("normal"); return fnPsDirtyCount("normal"); }
		if(sec === "plantillas") { fnPsSync("large");  return fnPsDirtyCount("large"); }
		if(sec === "archivos")   return fnCfgfPendientes();
		return 0;
	}

	//Muestra la seccion, sincroniza tarjetas, select y hash, y carga sus datos la primera vez
	function fnCfgMostrar(sec){
		varCfgSeccion = sec;
		$(".cfg-section").removeClass("is-active").filter("[data-sec='" + sec + "']").addClass("is-active");
		$(".cfg-nav-btn").removeClass("is-active").attr("aria-selected", "false").filter("[data-sec='" + sec + "']").addClass("is-active").attr("aria-selected", "true");
		$("#cboCfgSection").val(sec);
		//se recuerda la seccion sin agregar entradas al historial
		if(window.location.hash !== "#" + sec){
			if(window.history && window.history.replaceState) window.history.replaceState(null, "", "#" + sec);
			else window.location.hash = sec;
		}
		//carga diferida: primera apertura de cada seccion
		if(sec === "parametros" && !varParameterLoaded) fnParamLoad();
		if(sec === "pantallas"  && !objPs.normal.loaded) fnPsLoad("normal", "company");
		if(sec === "plantillas" && !objPs.large.loaded)  fnPsLoad("large", "company");
		if(sec === "archivos"   && !objCfgf.loaded)      fnCfgfLoadList();
		if(sec === "logos"      && !objLogo.loaded)      fnLogoRefreshCurrent();
	}

	//Cambio pedido por el usuario: avisa si la seccion actual tiene cambios sin guardar
	function fnCfgCambiar(sec){
		if(CFG_SECCIONES.indexOf(sec) < 0 || sec === varCfgSeccion) return;
		//el select vuelve a la seccion actual hasta que se confirme el cambio
		$("#cboCfgSection").val(varCfgSeccion);
		var n = fnCfgPendientes(varCfgSeccion);
		if(n > 0){
			fnShowConfirm("Confirmar..", "Hay " + n + " cambio(s) sin guardar en esta sección. Se conservan mientras no salga de la pantalla, pero no están guardados. Desea cambiar de sección?", function(){ fnCfgMostrar(sec); });
			return;
		}
		fnCfgMostrar(sec);
	}

	$(document).ready(function(){
		if(!varCanEditParameter) return;

		//tarjetas de navegacion (PC/tablet)
		$(document).on("click", ".cfg-nav-btn", function(e){ e.preventDefault(); fnCfgCambiar($(this).attr("data-sec")); });
		//select nativo (telefono)
		$(document).on("change", "#cboCfgSection", function(){ fnCfgCambiar($(this).val()); });
		//atras/adelante del navegador o hash escrito a mano
		$(window).on("hashchange", function(){ fnCfgCambiar(fnCfgSeccionDeHash()); });
		//aviso del navegador al salir con parametros, configuraciones o archivo de configuracion sin guardar
		$(window).on("beforeunload", function(e){
			fnPsSync("normal");
			fnPsSync("large");
			if((fnParamDirtyCount() + fnPsDirtyCount() + fnCfgfPendientes()) > 0){
				e.preventDefault();
				e.originalEvent.returnValue = "";
				return "";
			}
		});

		fnCfgMostrar(fnCfgSeccionDeHash());
	});
</script>
