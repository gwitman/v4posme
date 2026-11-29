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
			objParameterRows.push({ tr: this, key: [q.display, q.description, q.name, q.value, q.customValue, q.companyParameterID].join(" ").toLowerCase() });
		});
		fnParamFilter();
		fnParamDirtyCount();
	}

	//Filtro en cliente: todas las palabras escritas deben aparecer en la fila
	function fnParamFilter(){
		var q        = $.trim($("#txtParameterSearch").val() || "").toLowerCase();
		var terms    = q === "" ? [] : q.split(/\s+/);
		var visibles = 0, i, j, ok;
		for(i = 0; i < objParameterRows.length; i++){
			ok = true;
			for(j = 0; j < terms.length; j++){ if(objParameterRows[i].key.indexOf(terms[j]) < 0){ ok = false; break; } }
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
			st.rows.push({ tr: this, key: q ? [q.namei, q.controller, q.method, q.element, q.type, q.id, q.__cur].join(" ").toLowerCase() : "" });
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

	//Filtro en cliente: todas las palabras deben aparecer
	function fnPsFilter(t){
		var st = objPs[t], terms = $.trim($("#txtPs" + t + "Search").val()).toLowerCase().split(/\s+/), i, j, ok, visibles = 0;
		for(i = 0; i < st.rows.length; i++){
			ok = true;
			for(j = 0; j < terms.length; j++){ if(terms[j] !== "" && st.rows[i].key.indexOf(terms[j]) < 0){ ok = false; break; } }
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

	/* ==================== Navegacion entre secciones (tarjetas en PC, select nativo en telefono) ==================== */
	var CFG_SECCIONES    = ["compania", "parametros", "pantallas", "plantillas"];
	var varCfgSeccion    = "";

	//Seccion valida desde el hash de la URL (#compania, #parametros, #pantallas, #plantillas); por defecto Compania
	function fnCfgSeccionDeHash(){
		var h = String(window.location.hash || "").replace(/^#/, "").toLowerCase();
		return CFG_SECCIONES.indexOf(h) >= 0 ? h : "compania";
	}

	//Cambios sin guardar de una seccion (Compania no lleva seguimiento)
	function fnCfgPendientes(sec){
		if(sec === "parametros") return fnParamDirtyCount();
		if(sec === "pantallas")  { fnPsSync("normal"); return fnPsDirtyCount("normal"); }
		if(sec === "plantillas") { fnPsSync("large");  return fnPsDirtyCount("large"); }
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
		//aviso del navegador al salir con parametros o configuraciones sin guardar
		$(window).on("beforeunload", function(e){
			fnPsSync("normal");
			fnPsSync("large");
			if((fnParamDirtyCount() + fnPsDirtyCount()) > 0){
				e.preventDefault();
				e.originalEvent.returnValue = "";
				return "";
			}
		});

		fnCfgMostrar(fnCfgSeccionDeHash());
	});
</script>
