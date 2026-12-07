<?php
    /**
     * Funciones comunes de Cronograma / Expediente (objeto global SCH).
     * Requiere antes: core_template/posme_v2_common (pv2OpenSearch, pv2Fmt, pv2Num).
     * No contiene logica de negocio: solo llamadas al controlador, formato y popups.
     */
    $schJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $schLabelsPhp = (isset($labels) && is_array($labels)) ? $labels : array();
?>
<script>
var SCH = (function () {
    'use strict';

    var BASE     = '<?php echo base_url(); ?>';
    var URL_BASE = BASE + '/app_sales_schedule/';

    var MENSAJE_SESION = 'El servidor no respondió como se esperaba. Es posible que su sesión haya vencido: recargue la página e inicie sesión.';
    var MENSAJE_RED    = 'Error de conexión con el servidor. Verifique su red e intente de nuevo.';

    //Textos por defecto (el controlador los reemplaza con getBehavio en $labels / getCatalogs.labels)
    var LABELS_DEFECTO = {
        scheduleTitle:       'Cronograma',
        scheduleTitlePlural: 'Cronogramas',
        recordTitle:         'Expediente',
        labelTitle:          'Título',
        labelObjective:      'Objetivo',
        labelProcess:        'Proceso',
        labelDescription:    'Descripción',
        labelComment:        'Comentario',
        labelTasks:          'Tareas',
        labelResult:         'Resultado / Diagnóstico',
        labelProducts:       'Productos a suministrar',
        labelEntity:         'Entidad',
        labelType:           'Tipo',
        labelClassification: 'Clasificación',
        labelPriority:       'Prioridad'
    };
    var LABELS_PHP = <?php echo json_encode((object)$schLabelsPhp, $schJsonFlags); ?>;

    var MESES        = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    var MESES_LARGOS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /**
     * POST al controlador. Los endpoints leen con getPost, por eso se envia como formulario
     * (no JSON). X-Requested-With hace que el servidor responda JSON.
     * @param {string} metodo Metodo de app_sales_schedule.
     * @param {Object} datos  Parametros.
     * @return {Promise<Object>} {error, message, data}; las fallas de red vuelven como error.
     */
    async function llamar(metodo, datos) {
        var cuerpo = new URLSearchParams();
        Object.keys(datos || {}).forEach(function (k) {
            cuerpo.append(k, datos[k] === null || datos[k] === undefined ? '' : datos[k]);
        });

        var res;
        try {
            res = await fetch(URL_BASE + metodo, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
                body: cuerpo.toString(),
                credentials: 'same-origin'
            });
        } catch (ex) {
            console.error(ex);
            return { error: true, message: MENSAJE_RED };
        }

        try {
            return await res.json();
        } catch (ex) {
            //Respuesta no JSON: normalmente la pagina de login por sesion vencida
            console.error(ex);
            return { error: true, message: MENSAJE_SESION };
        }
    }

    //Une los textos por defecto, los de PHP y los que lleguen por getCatalogs
    function etiquetas(extra) {
        return Object.assign({}, LABELS_DEFECTO, LABELS_PHP || {}, extra || {});
    }

    /**
     * Normaliza catalogos y estados a {id, name} (catalogItemID o workflowStageID).
     * @param {Array} lista Lista del servidor.
     * @return {Array}
     */
    function normalizar(lista) {
        if (!Array.isArray(lista)) return [];
        return lista.filter(function (c) { return !!c; }).map(function (c) {
            var id = c.catalogItemID !== undefined ? c.catalogItemID : (c.workflowStageID !== undefined ? c.workflowStageID : c.id);
            return { id: String(id), name: String(c.display || c.name || '') };
        });
    }

    function nombreDe(lista, id) {
        var s = String(id || '');
        var x = (lista || []).find(function (c) { return c.id === s; });
        return x ? x.name : '';
    }

    function mayus(texto) { return String(texto || '').trim().toUpperCase(); }

    //Clase CSS del badge segun el nombre del estado (linea o cabecera)
    function claseEstado(nombre) {
        switch (mayus(nombre)) {
            case 'PENDIENTE':   return 'is-pending';
            case 'ENTREGADO':   return 'is-done';
            case 'VENCIDO':     return 'is-expired';
            case 'DETENIDO':    return 'is-stopped';
            case 'EN PROGRESO': return 'is-progress';
            case 'FINALIZADO':  return 'is-finished';
            default:            return '';
        }
    }

    /**
     * Regla visual (igual a core_web_schedule::computeLineStatus): PENDIENTE con fecha/hora
     * menor que ahora se muestra VENCIDO. No altera el estado guardado.
     * @param {string} estado     Nombre del estado guardado.
     * @param {string} fechaHora  'YYYY-MM-DD HH:MM'.
     * @param {string} ahoraTexto 'YYYY-MM-DD HH:MM'.
     * @return {string}
     */
    function estadoVisual(estado, fechaHora, ahoraTexto) {
        //Estado vacio se trata como PENDIENTE (igual que el servidor)
        var e = mayus(estado) || 'PENDIENTE';
        if (e === 'PENDIENTE' && fechaHora && fechaHora < ahoraTexto) return 'VENCIDO';
        return e;
    }

    /* ---------------- Fechas (reloj del servidor + tiempo transcurrido) ---------------- */
    var relojBase  = null;
    var relojLocal = 0;

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function fmtFecha(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function fmtFechaHora(d) { return fmtFecha(d) + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()); }
    function aFecha(texto) {
        var m = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(String(texto || ''));
        if (!m) return null;
        return new Date(+m[1], +m[2] - 1, +m[3], m[4] ? +m[4] : 0, m[5] ? +m[5] : 0);
    }
    //Toma la hora del servidor (America/Managua) como referencia
    function fijarAhora(texto) {
        var d = aFecha(texto);
        if (!d) return;
        relojBase  = d.getTime();
        relojLocal = Date.now();
    }
    function ahora() {
        var d = relojBase !== null ? new Date(relojBase + (Date.now() - relojLocal)) : new Date();
        return fmtFechaHora(d);
    }
    function hoy() { return ahora().substring(0, 10); }
    function sumarMeses(texto, meses) {
        var d = aFecha(texto) || new Date();
        d.setMonth(d.getMonth() + meses);
        return fmtFecha(d);
    }
    //Rechaza fechas imposibles (2026-02-30) que Date desplazaria al mes siguiente
    function esFecha(texto) { var d = /^\d{4}-\d{2}-\d{2}$/.test(String(texto || '')) ? aFecha(texto) : null; return d !== null && fmtFecha(d) === texto; }
    function esHora(texto) { return /^([01]\d|2[0-3]):[0-5]\d$/.test(String(texto || '')); }
    //'2026-12-07' -> '07 dic 2026'
    function fechaCorta(texto) {
        var d = aFecha(texto);
        if (!d) return '';
        return pad(d.getDate()) + ' ' + MESES[d.getMonth()] + ' ' + d.getFullYear();
    }
    function diaMes(texto) { var d = aFecha(texto); return d ? pad(d.getDate()) : '--'; }
    function mesCorto(texto) { var d = aFecha(texto); return d ? MESES[d.getMonth()] : ''; }
    function nombreMes(anioMes) {
        var d = aFecha(anioMes + '-01');
        return d ? MESES_LARGOS[d.getMonth()] + ' ' + d.getFullYear() : '';
    }

    //Identificador de linea generado en el cliente (reference6)
    function uid() {
        return 'a' + Date.now().toString(36) + Math.random().toString(36).substring(2, 8);
    }

    function inicial(nombre) { return nombre ? String(nombre).trim().charAt(0) : '?'; }

    /* ---------------- Popups de busqueda ---------------- */
    /*
     * Columnas verificadas en las vistas existentes:
     *  SELECCIONAR_CLIENTES_ALL_PAGINATED  id=1 codigo=2 nombre=3 (app_collection_manager)
     *  SELECCIONAR_EMPLOYEE_PAGINATED      id=2 codigo=3 nombre=4 (app_collection_manager, transferpiece)
     *  SELECCIONAR_PROVEEDOR_PAGINATED     id=1 codigo=2 nombre=3 (app_cxp_expenses)
     *  SELECCIONAR_FIXEDASSENT             id=0 codigo=1 nombre=2 (app_afx_fixedassent_input)
     *  SELECCIONAR_ITEM_PAGINATED          id=1 codigo=2 nombre=3 unidad=4 (app_inventory_otherinput)
     * Las vistas paginadas estan registradas con el componente tb_item (asi las abren todas las pantallas).
     */
    var ENTIDADES = {
        CLIENTE:   { label: 'Cliente',     view: 'SELECCIONAR_CLIENTES_ALL_PAGINATED', paginado: true,  comp: 'item',        alterno: 'customer',    col: { id: 1, code: 2, name: 3 } },
        EMPLEADO:  { label: 'Empleado',    view: 'SELECCIONAR_EMPLOYEE_PAGINATED',     paginado: true,  comp: 'item',        alterno: 'employee',    col: { id: 2, code: 3, name: 4 } },
        PROVEEDOR: { label: 'Proveedor',   view: 'SELECCIONAR_PROVEEDOR_PAGINATED',    paginado: true,  comp: 'item',        alterno: 'provider',    col: { id: 1, code: 2, name: 3 } },
        ACTIVO:    { label: 'Activo fijo', view: 'SELECCIONAR_FIXEDASSENT',            paginado: false, comp: 'fixedAssent', alterno: 'fixedAssent', col: { id: 0, code: 1, name: 2 } }
    };

    function etiquetaEntidad(tipo) {
        return ENTIDADES[tipo] ? ENTIDADES[tipo].label : String(tipo || '');
    }

    function urlPopup(vista, paginado, componentID, callback, multiple, filas) {
        if (paginado) {
            return BASE + '/core_view/showviewbynamepaginate/' + componentID + '/' + callback + '/' + vista +
                '/true/empty/' + (multiple ? 'true' : 'false') + '/not_redirect_when_empty/1/1/' + (parseInt(filas, 10) || 10) + '/';
        }
        return BASE + '/core_view/showviewbyname/' + componentID + '/' + callback + '/' + vista +
            '/true/empty/' + (multiple ? 'true' : 'false') + '/not_redirect_when_empty';
    }

    function celda(fila, indice) {
        var v = fila && fila[indice] !== undefined && fila[indice] !== null ? String(fila[indice]) : '';
        return v.trim();
    }

    /**
     * Abre el popup de la entidad (PC: ventana; telefono: ventana interna).
     * @param {string}   tipo         CLIENTE|EMPLEADO|PROVEEDOR|ACTIVO.
     * @param {Object}   componentIDs getCatalogs.componentIDs.
     * @param {number}   filas        Filas por pagina del popup.
     * @param {Function} alElegir     Recibe {type, id, code, name}.
     */
    function buscarEntidad(tipo, componentIDs, filas, alElegir) {
        var cfg = ENTIDADES[tipo];
        if (!cfg) { fnShowNotification('Seleccione el tipo de entidad', 'error'); return; }
        componentIDs = componentIDs || {};
        var comp = parseInt(componentIDs[cfg.comp] || componentIDs[cfg.alterno] || 0, 10);
        if (!(comp > 0)) { fnShowNotification('No está configurado el componente para buscar ' + cfg.label.toLowerCase(), 'error'); return; }

        var callback = 'onCompleteSch' + tipo;
        var url      = urlPopup(cfg.view, cfg.paginado, comp, callback, false, filas);
        pv2OpenSearch(url, 'Buscar ' + cfg.label.toLowerCase(), callback, function (objResponse) {
            if (!objResponse || !objResponse[0]) return;
            var fila = objResponse[0];
            var item = {
                type: tipo,
                id:   parseInt(celda(fila, cfg.col.id), 10) || 0,
                code: celda(fila, cfg.col.code),
                name: celda(fila, cfg.col.name) || celda(fila, cfg.col.code)
            };
            if (!(item.id > 0)) { fnShowNotification('La fila elegida no trae un identificador válido', 'error'); return; }
            alElegir(item);
        }, 'width=900,height=450');
    }

    /**
     * Popup de productos con seleccion multiple: recorre todas las filas devueltas.
     * @param {Object}   componentIDs getCatalogs.componentIDs.
     * @param {number}   filas        Filas por pagina.
     * @param {Function} alElegir     Recibe [{itemID, itemNumber, itemName, unit}].
     */
    function buscarProductos(componentIDs, filas, alElegir) {
        var comp = parseInt((componentIDs || {}).item || 0, 10);
        if (!(comp > 0)) { fnShowNotification('No está configurado el componente de productos', 'error'); return; }
        var url = urlPopup('SELECCIONAR_ITEM_PAGINATED', true, comp, 'onCompleteSchItem', true, filas);
        pv2OpenSearch(url, 'Buscar producto', 'onCompleteSchItem', function (objResponse) {
            if (!objResponse || objResponse.length == 0) return;
            var lista = [];
            for (var i = 0; i < objResponse.length; i++) {
                var fila   = objResponse[i];
                var itemID = parseInt(celda(fila, 1), 10) || 0;
                if (!(itemID > 0)) continue;
                lista.push({ itemID: itemID, itemNumber: celda(fila, 2), itemName: celda(fila, 3) || celda(fila, 2), unit: celda(fila, 4) });
            }
            alElegir(lista);
        }, 'width=900,height=450');
    }

    //Bloquea el scroll del fondo mientras hay una ventana propia abierta
    function bloquearFondo(activo) {
        if (activo) document.body.classList.add('sch-noscroll');
        else        document.body.classList.remove('sch-noscroll');
    }

    return {
        BASE: BASE,
        URL_BASE: URL_BASE,
        ENTIDADES: ENTIDADES,
        llamar: llamar,
        etiquetas: etiquetas,
        normalizar: normalizar,
        nombreDe: nombreDe,
        mayus: mayus,
        claseEstado: claseEstado,
        estadoVisual: estadoVisual,
        fijarAhora: fijarAhora,
        ahora: ahora,
        hoy: hoy,
        aFecha: aFecha,
        fmtFecha: fmtFecha,
        sumarMeses: sumarMeses,
        esFecha: esFecha,
        esHora: esHora,
        fechaCorta: fechaCorta,
        diaMes: diaMes,
        mesCorto: mesCorto,
        nombreMes: nombreMes,
        uid: uid,
        inicial: inicial,
        etiquetaEntidad: etiquetaEntidad,
        buscarEntidad: buscarEntidad,
        buscarProductos: buscarProductos,
        bloquearFondo: bloquearFondo
    };
})();
</script>
