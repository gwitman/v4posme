/*
 * posme-report.js
 * Utilidades comunes para los reportes de posMe (ES5, sin jQuery).
 *
 * - Exporta a Excel exactamente lo que el usuario ve (respeta filtros y filas ocultas).
 * - Imprime el reporte.
 * - Las funciones puras (parseNumero, esTextoConCeros, escaparHtml, coincideFiltro,
 *   nombreArchivo, documentoExcel) funcionan tambien en node (sin window/document),
 *   lo que permite probarlas con Jest.
 */
(function (global) {
    'use strict';

    var FORMATO_NUMERO = '\\#\\,\\#\\#0\\.00';
    var FORMATO_TEXTO  = '\\@';
    var REGEX_NUMERO_FORMATEADO = /^-?\(?[\d,]+\.\d{1,4}\)?$/;

    /**
     * Convierte un texto con formato visual (1,234.56 / -1,000.00 / (500.00)) a numero puro.
     * Devuelve null si el texto no representa un numero.
     */
    function parseNumero(texto) {
        if (texto === null || texto === undefined) {
            return null;
        }
        var t = String(texto).replace(/[\s ]+/g, '');
        if (t === '') {
            return null;
        }

        var negativo = false;

        // Contabilidad: (500.00) significa negativo
        if (/^\(.*\)$/.test(t)) {
            negativo = true;
            t = t.substring(1, t.length - 1);
        }
        if (t.charAt(0) === '-') {
            negativo = !negativo;
            t = t.substring(1);
        }
        // Tambien se acepta -(500.00)
        if (/^\(.*\)$/.test(t)) {
            negativo = !negativo;
            t = t.substring(1, t.length - 1);
        }

        // Las comas solo pueden ser separadores de miles
        if (!/^(\d{1,3}(,\d{3})+|\d+)?(\.\d+)?$/.test(t) || t === '' || t === '.') {
            return null;
        }

        var valor = parseFloat(t.replace(/,/g, ''));
        if (isNaN(valor)) {
            return null;
        }
        return negativo ? -valor : valor;
    }

    /**
     * Indica si el texto es un codigo numerico con ceros a la izquierda ("00123")
     * que debe conservarse como texto al exportar.
     */
    function esTextoConCeros(texto) {
        if (texto === null || texto === undefined) {
            return false;
        }
        return /^0\d+$/.test(String(texto).replace(/^\s+|\s+$/g, ''));
    }

    /**
     * Escapa los caracteres especiales de HTML.
     */
    function escaparHtml(s) {
        if (s === null || s === undefined) {
            return '';
        }
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**
     * Evalua si el texto de una celda cumple el filtro escrito por el usuario.
     * - Vacio: siempre coincide.
     * - ">100", "<0", ">=5", "<=5", "=10": comparacion numerica.
     * - Otro texto: la celda lo contiene (sin distinguir mayusculas).
     */
    function coincideFiltro(textoCelda, filtro) {
        var f = (filtro === null || filtro === undefined) ? '' : String(filtro).replace(/^\s+|\s+$/g, '');
        if (f === '') {
            return true;
        }
        var celda = (textoCelda === null || textoCelda === undefined) ? '' : String(textoCelda);

        var m = /^(>=|<=|>|<|=)\s*(.+)$/.exec(f);
        if (m) {
            var limite = parseNumero(m[2]);
            if (limite !== null) {
                var valor = parseNumero(celda);
                if (valor === null) {
                    return false;
                }
                switch (m[1]) {
                    case '>':  return valor > limite;
                    case '<':  return valor < limite;
                    case '>=': return valor >= limite;
                    case '<=': return valor <= limite;
                    default:   return valor === limite;
                }
            }
        }
        return celda.toLowerCase().indexOf(f.toLowerCase()) !== -1;
    }

    /**
     * Fecha local actual en formato YYYY-MM-DD.
     */
    function fechaHoyISO() {
        var d  = new Date();
        var mm = d.getMonth() + 1;
        var dd = d.getDate();
        return d.getFullYear() + '-' + (mm < 10 ? '0' : '') + mm + '-' + (dd < 10 ? '0' : '') + dd;
    }

    /**
     * Construye el nombre del archivo Excel: "Detalle de Venta", "2026-11-01" -> "detalle_de_venta_20261101.xls".
     */
    function nombreArchivo(titulo, fechaISO) {
        var base = (titulo === null || titulo === undefined) ? '' : String(titulo).toLowerCase();
        if (typeof base.normalize === 'function') {
            base = base.normalize('NFD').replace(/[̀-ͯ]/g, '');
        }
        base = base
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/_+/g, '_')
            .replace(/^_+|_+$/g, '');
        if (base === '') {
            base = 'reporte';
        }

        var fecha = (fechaISO === null || fechaISO === undefined || String(fechaISO) === '') ? fechaHoyISO() : String(fechaISO);
        fecha = fecha.replace(/[^0-9]/g, '');

        return base + '_' + fecha + '.xls';
    }

    /**
     * Nombre valido para la hoja de Excel: maximo 31 caracteres y sin : \ / ? * [ ].
     */
    function nombreHoja(titulo) {
        var n = (titulo === null || titulo === undefined) ? '' : String(titulo);
        n = n.replace(/[:\\\/\?\*\[\]]/g, '').replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
        n = n.substring(0, 31).replace(/\s+$/, '');
        return n === '' ? 'Reporte' : n;
    }

    /**
     * Arma el documento HTML que Excel interpreta como libro (sin BOM; el BOM se agrega al Blob).
     */
    function documentoExcel(cuerpoHtml, titulo) {
        var hoja = escaparHtml(nombreHoja(titulo));
        return '' +
            '<html xmlns:o="urn:schemas-microsoft-com:office:office" ' +
            'xmlns:x="urn:schemas-microsoft-com:office:excel" ' +
            'xmlns="http://www.w3.org/TR/REC-html40">' +
            '<head>' +
            '<meta charset="utf-8">' +
            '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' +
            '<title>' + escaparHtml(titulo || 'reporte') + '</title>' +
            '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>' +
            '<x:Name>' + hoja + '</x:Name>' +
            '<x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>' +
            '</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->' +
            '<style>' +
            'table{border-collapse:collapse;}' +
            'td,th{vertical-align:top;}' +
            '.pr-xnum{mso-number-format:"' + FORMATO_NUMERO + '";}' +
            '.pr-xtxt{mso-number-format:"' + FORMATO_TEXTO + '";}' +
            '</style>' +
            '</head>' +
            '<body>' + (cuerpoHtml || '') + '</body>' +
            '</html>';
    }

    /* ------------------------------------------------------------------ */
    /* Funciones de DOM (solo navegador)                                   */
    /* ------------------------------------------------------------------ */

    var ETIQUETAS_CON_ESTILO = {
        TABLE: 1, TR: 1, TD: 1, TH: 1, CAPTION: 1,
        H1: 1, H2: 1, H3: 1, H4: 1, H5: 1, H6: 1,
        P: 1, SPAN: 1, B: 1, STRONG: 1, A: 1, DIV: 1, FONT: 1
    };

    function tieneClase(el, clase) {
        return !!(el && typeof el.className === 'string' &&
            (' ' + el.className + ' ').indexOf(' ' + clase + ' ') !== -1);
    }

    function agregarEstilo(el, css) {
        var actual = el.getAttribute('style') || '';
        actual = actual.replace(/^\s+|\s+$/g, '');
        if (actual !== '' && actual.charAt(actual.length - 1) !== ';') {
            actual += ';';
        }
        el.setAttribute('style', actual + css);
    }

    function agregarClase(el, clase) {
        el.className = (el.className ? el.className + ' ' : '') + clase;
    }

    /**
     * Copia como estilo inline los estilos calculados relevantes del nodo original al clon.
     */
    function copiarEstilos(original, clon, cs) {
        var css = '';
        var fondo = cs.backgroundColor;
        if (fondo && fondo !== 'transparent' && fondo !== 'rgba(0, 0, 0, 0)') {
            css += 'background-color:' + fondo + ';';
        }
        if (cs.color) {
            css += 'color:' + cs.color + ';';
        }
        if (cs.fontWeight) {
            css += 'font-weight:' + cs.fontWeight + ';';
        }
        if (cs.textAlign && original.tagName !== 'TR' && original.tagName !== 'TABLE') {
            css += 'text-align:' + cs.textAlign + ';';
        }
        // El shorthand "border" no siempre viene calculado: se arma por cada lado
        var lados = ['Top', 'Right', 'Bottom', 'Left'];
        var i;
        for (i = 0; i < lados.length; i++) {
            var estilo = cs['border' + lados[i] + 'Style'];
            if (estilo && estilo !== 'none' && estilo !== 'hidden') {
                css += 'border-' + lados[i].toLowerCase() + ':' +
                    cs['border' + lados[i] + 'Width'] + ' ' + estilo + ' ' +
                    cs['border' + lados[i] + 'Color'] + ';';
            }
        }
        if (css !== '') {
            agregarEstilo(clon, css);
        }
    }

    function quitarNodos(raiz, selector) {
        var nodos = raiz.querySelectorAll(selector);
        var i;
        for (i = nodos.length - 1; i >= 0; i--) {
            if (nodos[i].parentNode) {
                nodos[i].parentNode.removeChild(nodos[i]);
            }
        }
    }

    /**
     * Convierte las celdas numericas a valor puro con formato de Excel
     * y protege como texto los codigos con ceros a la izquierda.
     */
    function prepararCeldas(raiz) {
        var celdas = raiz.getElementsByTagName('td');
        var i;
        for (i = 0; i < celdas.length; i++) {
            var td = celdas[i];
            if (td.getElementsByTagName('table').length > 0) {
                continue;
            }
            var texto = (td.textContent || '').replace(/^\s+|\s+$/g, '');
            var valor = null;

            if (tieneClase(td, 'pr-num') && td.getAttribute('data-num') !== null && td.getAttribute('data-num') !== '') {
                valor = parseFloat(td.getAttribute('data-num'));
                if (isNaN(valor)) {
                    valor = null;
                }
            } else if (esTextoConCeros(texto)) {
                agregarClase(td, 'pr-xtxt');
                agregarEstilo(td, "mso-number-format:'" + FORMATO_TEXTO + "';");
                continue;
            } else if (REGEX_NUMERO_FORMATEADO.test(texto)) {
                valor = parseNumero(texto);
            }

            if (valor !== null) {
                td.textContent = String(valor);
                agregarClase(td, 'pr-xnum');
                agregarEstilo(td, "mso-number-format:'" + FORMATO_NUMERO + "';");
            }
        }
    }

    /**
     * Descarga el html como archivo .xls; en iOS (o si falla la descarga) abre el blob en otra ventana.
     */
    function descargar(html, archivo) {
        var blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8' });

        if (window.navigator && typeof window.navigator.msSaveOrOpenBlob === 'function') {
            window.navigator.msSaveOrOpenBlob(blob, archivo);
            return;
        }

        var url = (window.URL || window.webkitURL).createObjectURL(blob);
        var esIOS = /iPad|iPhone|iPod/.test(window.navigator.userAgent || '');
        try {
            var a = document.createElement('a');
            if (esIOS || !('download' in a)) {
                throw new Error('descarga no soportada');
            }
            a.href = url;
            a.download = archivo;
            a.style.display = 'none';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        } catch (e) {
            window.open(url, '_blank');
        }
        setTimeout(function () {
            (window.URL || window.webkitURL).revokeObjectURL(url);
        }, 60000);
    }

    /**
     * Exporta a Excel el contenido visible del reporte.
     */
    function exportar() {
        if (typeof document === 'undefined' || typeof window === 'undefined') {
            return;
        }
        var original = document.body;
        var clon = original.cloneNode(true);

        // Recorrido paralelo (mismo orden de elementos) antes de quitar nodos
        var elsOriginal = original.getElementsByTagName('*');
        var elsClon = clon.getElementsByTagName('*');
        var total = Math.min(elsOriginal.length, elsClon.length);
        var i;
        for (i = 0; i < total; i++) {
            var o = elsOriginal[i];
            var c = elsClon[i];
            if (!ETIQUETAS_CON_ESTILO[o.tagName]) {
                continue;
            }
            var cs = window.getComputedStyle(o);
            if (!cs) {
                continue;
            }
            if (o.tagName === 'TR' && cs.display === 'none') {
                c.setAttribute('data-pr-oculto', '1');
                continue;
            }
            copiarEstilos(o, c, cs);
        }

        quitarNodos(clon, 'script, style, link, noscript, .pr-noexport, input, button, select, img, tr[data-pr-oculto]');
        prepararCeldas(clon);

        var nodoTitulo = document.querySelector('.pr-title');
        var titulo = nodoTitulo ? (nodoTitulo.textContent || '').replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '') : '';
        if (titulo === '') {
            titulo = 'reporte';
        }

        descargar(documentoExcel(clon.innerHTML, titulo), nombreArchivo(titulo, fechaHoyISO()));
    }

    /**
     * Imprime el reporte.
     */
    function imprimir() {
        if (typeof window !== 'undefined' && typeof window.print === 'function') {
            window.print();
        }
    }

    /* ------------------------------------------------------------------ */
    /* Pie de tabla con calculo seleccionable                              */
    /* ------------------------------------------------------------------ */

    var AGREGADOS = [
        { id: 'suma',     etiqueta: 'SUMA' },
        { id: 'promedio', etiqueta: 'PROMEDIO' },
        { id: 'minimo',   etiqueta: 'MÍNIMO' },
        { id: 'maximo',   etiqueta: 'MÁXIMO' },
        { id: 'conteo',   etiqueta: 'CONTEO' },
        { id: 'ninguno',  etiqueta: 'NINGUNO' }
    ];

    function etiquetaAgregado(tipo) {
        var i;
        for (i = 0; i < AGREGADOS.length; i++) {
            if (AGREGADOS[i].id === tipo) {
                return AGREGADOS[i].etiqueta;
            }
        }
        return '';
    }

    /**
     * Calcula el agregado de una lista de numeros.
     * tipo: suma | promedio | minimo | maximo | conteo | ninguno.
     * Devuelve null cuando no aplica (ninguno, o promedio/minimo/maximo sin valores).
     */
    function calcularAgregado(valores, tipo) {
        var lista = valores || [];
        var n = lista.length;
        var i, resultado;

        if (tipo === 'conteo') {
            return n;
        }
        if (tipo === 'suma') {
            resultado = 0;
            for (i = 0; i < n; i++) {
                resultado += lista[i];
            }
            return resultado;
        }
        if (n === 0) {
            return null;
        }
        if (tipo === 'promedio') {
            resultado = 0;
            for (i = 0; i < n; i++) {
                resultado += lista[i];
            }
            return resultado / n;
        }
        if (tipo === 'minimo' || tipo === 'maximo') {
            resultado = lista[0];
            for (i = 1; i < n; i++) {
                if (tipo === 'minimo' ? lista[i] < resultado : lista[i] > resultado) {
                    resultado = lista[i];
                }
            }
            return resultado;
        }
        return null;
    }

    /**
     * Formatea un numero con separador de miles: 1234.5 -> "1,234.50".
     */
    function formatearNumero(valor, decimales) {
        if (valor === null || valor === undefined || isNaN(valor)) {
            return '';
        }
        var d      = (decimales === undefined || decimales === null) ? 2 : decimales;
        var factor = Math.pow(10, d);
        var abs    = Math.round(Math.abs(valor) * factor + 1e-9) / factor;
        var partes = abs.toFixed(d).split('.');
        partes[0]  = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return (valor < 0 && abs !== 0 ? '-' : '') + partes.join('.');
    }

    /**
     * Texto final de la celda del pie: prefijo (moneda) + valor + sufijo (%).
     * El conteo se muestra sin decimales ni prefijo.
     */
    function textoAgregado(valor, tipo, prefijo, sufijo) {
        if (tipo === 'ninguno') {
            return '';
        }
        if (valor === null || valor === undefined) {
            return '—';
        }
        if (tipo === 'conteo') {
            return formatearNumero(valor, 0);
        }
        return (prefijo ? prefijo + ' ' : '') + formatearNumero(valor, 2) + (sufijo ? ' ' + sufijo : '');
    }

    /**
     * Mapa posicion de columna -> celda de una fila, respetando colspan.
     */
    function celdasPorPosicion(fila) {
        var mapa = {};
        var pos = 0;
        var i;
        for (i = 0; i < fila.cells.length; i++) {
            mapa[pos] = fila.cells[i];
            pos += Math.max(1, parseInt(fila.cells[i].getAttribute('colspan'), 10) || 1);
        }
        return mapa;
    }

    function crearElemento(etiqueta, clase) {
        var el = document.createElement(etiqueta);
        el.className = clase;
        return el;
    }

    /**
     * Convierte la celda del pie de una columna numerica en combo + valor.
     */
    function construirCeldaPie(th, pos) {
        var tipo   = th.getAttribute('data-pr-agg') || 'ninguno';
        var titulo = th.getAttribute('data-pr-titulo') || '';
        var select = crearElemento('select', 'pr-agg-select pr-noexport');
        var i;

        th.innerHTML = '';
        agregarClase(th, 'pr-agg-celda');

        if (titulo !== '') {
            var divTitulo = crearElemento('div', 'pr-tfoot-label');
            divTitulo.innerHTML = titulo;
            th.appendChild(divTitulo);
        }

        select.title = 'Elija el cálculo de esta columna';
        select.setAttribute('aria-label', 'Cálculo de la columna');
        for (i = 0; i < AGREGADOS.length; i++) {
            var opcion = document.createElement('option');
            opcion.value = AGREGADOS[i].id;
            opcion.textContent = AGREGADOS[i].etiqueta;
            select.appendChild(opcion);
        }
        select.value = tipo;

        var etiqueta = crearElemento('div', 'pr-tfoot-label pr-agg-etiqueta');
        var valor    = crearElemento('div', 'pr-tfoot-valor');

        th.appendChild(select);
        th.appendChild(etiqueta);
        th.appendChild(valor);

        return {
            pos:      pos,
            select:   select,
            etiqueta: etiqueta,
            valor:    valor,
            prefijo:  th.getAttribute('data-pr-prefijo') || '',
            sufijo:   th.getAttribute('data-pr-sufijo') || ''
        };
    }

    /**
     * Activa el pie con combo en una tabla de reporte (table.pr-table con tfoot.pr-tfoot).
     * Solo aplica a las columnas numericas (td con data-num) cuyo pie trae data-pr-agg.
     * Los calculos usan solo las filas visibles, asi respetan los filtros de los titulos.
     */
    function inicializarPie(tabla) {
        if (tabla.getAttribute('data-pr-pie') === '1') {
            return;
        }
        var tfoot = tabla.tFoot;
        var tbody = tabla.tBodies.length ? tabla.tBodies[0] : null;
        if (!tfoot || !tbody || !tfoot.rows.length || !tbody.rows.length) {
            return;
        }

        var celdasPie   = celdasPorPosicion(tfoot.rows[0]);
        var primeraFila = celdasPorPosicion(tbody.rows[0]);
        var columnas    = [];
        var pos;

        for (pos in celdasPie) {
            if (!celdasPie.hasOwnProperty(pos)) {
                continue;
            }
            var th = celdasPie[pos];
            var td = primeraFila[pos];
            if (!th.hasAttribute('data-pr-agg') || !td || td.getAttribute('data-num') === null) {
                continue;
            }
            columnas.push(construirCeldaPie(th, parseInt(pos, 10)));
        }
        if (!columnas.length) {
            return;
        }
        tabla.setAttribute('data-pr-pie', '1');

        // Contador de registros en la primera celda del pie, si esta libre (no se imprime ni exporta)
        var contador = null;
        var primeraPie = celdasPie[0];
        if (primeraPie && primeraPie.className.indexOf('pr-agg-celda') === -1 &&
            (primeraPie.textContent || '').replace(/[\s ]/g, '') === '') {
            primeraPie.innerHTML = '';
            var cajaContador = crearElemento('div', 'pr-agg-contador pr-noexport');
            var labelContador = crearElemento('div', 'pr-tfoot-label');
            labelContador.textContent = 'REGISTROS';
            contador = crearElemento('div', 'pr-tfoot-valor');
            cajaContador.appendChild(labelContador);
            cajaContador.appendChild(contador);
            primeraPie.appendChild(cajaContador);
        }

        function recalcular() {
            var filas    = tbody.rows;
            var valores  = {};
            var total    = filas.length;
            var visibles = 0;
            var i, j;

            for (j = 0; j < columnas.length; j++) {
                valores[columnas[j].pos] = [];
            }
            for (i = 0; i < total; i++) {
                var fila = filas[i];
                if (fila.style.display === 'none' || fila.hidden) {
                    continue;
                }
                visibles++;
                var mapa = celdasPorPosicion(fila);
                for (j = 0; j < columnas.length; j++) {
                    var celda = mapa[columnas[j].pos];
                    if (!celda) {
                        continue;
                    }
                    var numero = parseFloat(celda.getAttribute('data-num'));
                    if (!isNaN(numero)) {
                        valores[columnas[j].pos].push(numero);
                    }
                }
            }

            for (j = 0; j < columnas.length; j++) {
                var col   = columnas[j];
                var tipo  = col.select.value;
                var texto = textoAgregado(calcularAgregado(valores[col.pos], tipo), tipo, col.prefijo, col.sufijo);
                col.valor.textContent    = texto;
                col.valor.title          = texto;
                col.etiqueta.textContent = tipo === 'ninguno' ? '' : etiquetaAgregado(tipo).toUpperCase();
            }

            var filtrado = visibles < total;
            tfoot.className = tfoot.className.replace(/\s*pr-tfoot-filtrado/g, '') + (filtrado ? ' pr-tfoot-filtrado' : '');
            tfoot.title = filtrado ? 'Cálculos sobre ' + visibles + ' de ' + total + ' registros filtrados' : '';
            if (contador) {
                contador.textContent = filtrado
                    ? formatearNumero(visibles, 0) + ' de ' + formatearNumero(total, 0)
                    : formatearNumero(total, 0);
            }
        }

        // Recalcular cuando el filtro muestra u oculta filas (agrupado para no repetir en cada fila)
        var pendiente = null;
        function programar() {
            if (pendiente !== null) {
                return;
            }
            pendiente = setTimeout(function () {
                pendiente = null;
                recalcular();
            }, 40);
        }
        if (window.MutationObserver) {
            new window.MutationObserver(programar).observe(tbody, {
                attributes: true,
                attributeFilter: ['style', 'hidden', 'class'],
                subtree: true,
                childList: true
            });
        }
        tfoot.addEventListener('change', function (e) {
            if (tieneClase(e.target, 'pr-agg-select')) {
                recalcular();
            }
        }, false);

        // Expuesto por tabla: inicializarFiltros lo llama apenas termina de filtrar
        tabla.__prRecalcular = recalcular;

        recalcular();
    }

    function inicializarPies() {
        var tablas = document.querySelectorAll('table.pr-table');
        var i;
        for (i = 0; i < tablas.length; i++) {
            inicializarPie(tablas[i]);
        }
    }

    /**
     * Recalcula el pie de una tabla (si tiene pie con combo). Util cuando otro codigo oculta filas.
     */
    function recalcularPie(tabla) {
        if (tabla && typeof tabla.__prRecalcular === 'function') {
            tabla.__prRecalcular();
        }
    }

    /* ------------------------------------------------------------------ */
    /* Filtros de los titulos (tr.pr-filter-row > input.pr-filter)         */
    /* ------------------------------------------------------------------ */

    /**
     * Celdas td de una fila en orden (data-index del filtro = posicion en esta lista).
     */
    function celdasTd(fila) {
        var lista = [];
        var i;
        for (i = 0; i < fila.cells.length; i++) {
            if (fila.cells[i].tagName === 'TD') {
                lista.push(fila.cells[i]);
            }
        }
        return lista;
    }

    /**
     * Texto con el que se compara una celda: en filtros numericos (>, <, >=, <=, =) se usa
     * data-num si existe (valor puro, sin prefijos de moneda); en el resto el texto visible.
     */
    function textoParaFiltro(celda, filtro) {
        if (!celda) {
            return '';
        }
        var dataNum = celda.getAttribute('data-num');
        if (dataNum !== null && dataNum !== '' && /^\s*(>=|<=|>|<|=)/.test(filtro)) {
            return dataNum;
        }
        return celda.textContent || '';
    }

    /**
     * Aplica a la vez todos los filtros escritos en los titulos de una tabla:
     * una fila queda visible solo si cumple todos. Luego recalcula el pie.
     */
    function filtrarTabla(tabla) {
        var tbody = tabla.tBodies.length ? tabla.tBodies[0] : null;
        if (!tbody) {
            return;
        }
        var entradas = tabla.querySelectorAll('tr.pr-filter-row input.pr-filter');
        var filtros  = [];
        var i, j;

        for (i = 0; i < entradas.length; i++) {
            var valor  = (entradas[i].value || '').replace(/^\s+|\s+$/g, '');
            var indice = parseInt(entradas[i].getAttribute('data-index'), 10);
            if (valor !== '' && !isNaN(indice)) {
                filtros.push({ indice: indice, valor: valor });
            }
        }

        for (i = 0; i < tbody.rows.length; i++) {
            var fila    = tbody.rows[i];
            var celdas  = celdasTd(fila);
            var mostrar = true;
            for (j = 0; j < filtros.length; j++) {
                if (!coincideFiltro(textoParaFiltro(celdas[filtros[j].indice], filtros[j].valor), filtros[j].valor)) {
                    mostrar = false;
                    break;
                }
            }
            var display = mostrar ? '' : 'none';
            if (fila.style.display !== display) {
                fila.style.display = display;
            }
        }

        recalcularPie(tabla);
    }

    /**
     * Activa los filtros de los titulos en cada table.pr-table que tenga tr.pr-filter-row.
     * Cada tabla se filtra por separado y se inicializa una sola vez.
     * raiz (opcional): una tabla o un contenedor con tablas agregadas despues de cargar la pagina.
     */
    function inicializarFiltros(raiz) {
        if (typeof document === 'undefined') {
            return;
        }
        var base   = raiz || document;
        var tablas = (base.tagName === 'TABLE') ? [base] : base.querySelectorAll('table.pr-table');
        var i;

        for (i = 0; i < tablas.length; i++) {
            (function (tabla) {
                if (!tieneClase(tabla, 'pr-table') || tabla.getAttribute('data-pr-filtros') === '1' ||
                    !tabla.querySelector('tr.pr-filter-row input.pr-filter')) {
                    return;
                }
                tabla.setAttribute('data-pr-filtros', '1');

                // Agrupado: en reportes grandes no se filtra en cada tecla
                var pendiente = null;
                tabla.addEventListener('input', function (e) {
                    if (!tieneClase(e.target, 'pr-filter')) {
                        return;
                    }
                    if (pendiente !== null) {
                        clearTimeout(pendiente);
                    }
                    pendiente = setTimeout(function () {
                        pendiente = null;
                        filtrarTabla(tabla);
                    }, 120);
                }, false);
            }(tablas[i]));
        }
    }

    /* ------------------------------------------------------------------ */
    /* Ordenar por columna: clic en el titulo (tr.pr-thead-row > th)       */
    /* ------------------------------------------------------------------ */

    /**
     * Valor con el que se ordena una celda: numero (data-num o texto con formato 1,234.56)
     * o texto. Celda vacia = null (siempre queda al final).
     */
    function valorParaOrden(celda) {
        if (!celda) {
            return null;
        }
        var dataNum = celda.getAttribute('data-num');
        if (dataNum !== null && dataNum !== '' && !isNaN(parseFloat(dataNum))) {
            return parseFloat(dataNum);
        }
        var texto = (celda.textContent || '').replace(/[\s ]+/g, ' ').replace(/^\s+|\s+$/g, '');
        if (texto === '') {
            return null;
        }
        // Los codigos con ceros a la izquierda ("00123") se ordenan como texto
        var numero = esTextoConCeros(texto) ? null : parseNumero(texto);
        return numero !== null ? numero : texto;
    }

    /**
     * Compara dos valores de orden: vacios al final, numeros antes que textos,
     * textos sin distinguir mayusculas/acentos y con numeros naturales ("A2" < "A10").
     * direccion: 1 ascendente, -1 descendente (los vacios quedan al final en ambos casos).
     */
    function compararValores(a, b, direccion) {
        if (a === null && b === null) {
            return 0;
        }
        if (a === null) {
            return 1;
        }
        if (b === null) {
            return -1;
        }
        var resultado;
        if (typeof a === 'number' && typeof b === 'number') {
            resultado = a < b ? -1 : (a > b ? 1 : 0);
        } else if (typeof a === 'number') {
            resultado = -1;
        } else if (typeof b === 'number') {
            resultado = 1;
        } else {
            resultado = String(a).localeCompare(String(b), 'es', { sensitivity: 'base', numeric: true });
        }
        return resultado * direccion;
    }

    /**
     * Ordena las filas del tbody de la tabla por la columna indicada (posicion del td).
     * Conserva las filas ocultas por los filtros y es estable (empates mantienen su orden).
     */
    function ordenarTabla(tabla, indice, direccion) {
        var tbody = tabla.tBodies.length ? tabla.tBodies[0] : null;
        if (!tbody || tbody.rows.length < 2) {
            return;
        }
        var filas = [];
        var i;
        for (i = 0; i < tbody.rows.length; i++) {
            filas.push({ fila: tbody.rows[i], pos: i, valor: valorParaOrden(celdasTd(tbody.rows[i])[indice]) });
        }
        filas.sort(function (x, y) {
            return compararValores(x.valor, y.valor, direccion) || (x.pos - y.pos);
        });
        var fragmento = document.createDocumentFragment();
        for (i = 0; i < filas.length; i++) {
            fragmento.appendChild(filas[i].fila);
        }
        tbody.appendChild(fragmento);
    }

    /**
     * Activa el orden por columna en cada table.pr-table: clic en un titulo ordena
     * ascendente, otro clic descendente. La flecha lleva pr-noexport (no se exporta ni imprime).
     * raiz (opcional): una tabla o un contenedor con tablas agregadas despues de cargar la pagina.
     */
    function inicializarOrden(raiz) {
        if (typeof document === 'undefined') {
            return;
        }
        var base   = raiz || document;
        var tablas = (base.tagName === 'TABLE') ? [base] : base.querySelectorAll('table.pr-table');
        var i, j;

        for (i = 0; i < tablas.length; i++) {
            var tabla  = tablas[i];
            var filaTh = tabla.querySelector('thead tr.pr-thead-row');
            if (!tieneClase(tabla, 'pr-table') || tabla.getAttribute('data-pr-orden') === '1' || !filaTh) {
                continue;
            }
            tabla.setAttribute('data-pr-orden', '1');

            // Posicion del th = posicion del td en cada fila (igual que data-index del filtro)
            for (j = 0; j < filaTh.cells.length; j++) {
                (function (tabla, th, indice) {
                    var flecha = crearElemento('span', 'pr-orden-flecha pr-noexport');
                    th.appendChild(flecha);
                    agregarClase(th, 'pr-ordenable');
                    th.setAttribute('title', 'Clic para ordenar');

                    th.addEventListener('click', function () {
                        var direccion = th.getAttribute('data-pr-dir') === '1' ? -1 : 1;
                        var otros = filaTh.querySelectorAll('th[data-pr-dir]');
                        var k;
                        for (k = 0; k < otros.length; k++) {
                            otros[k].removeAttribute('data-pr-dir');
                            var f = otros[k].querySelector('.pr-orden-flecha');
                            if (f) {
                                f.textContent = '';
                            }
                        }
                        th.setAttribute('data-pr-dir', String(direccion));
                        flecha.textContent = direccion === 1 ? ' ▲' : ' ▼';
                        ordenarTabla(tabla, indice, direccion);
                    }, false);
                }(tabla, filaTh.cells[j], j));
            }
        }
    }

    /**
     * Arranque en el navegador: pies con combo, filtros y orden de los titulos.
     */
    function inicializarReporte() {
        inicializarPies();
        inicializarFiltros();
        inicializarOrden();
    }

    var PosmeReport = {
        calcularAgregado: calcularAgregado,
        formatearNumero: formatearNumero,
        textoAgregado: textoAgregado,
        parseNumero: parseNumero,
        esTextoConCeros: esTextoConCeros,
        escaparHtml: escaparHtml,
        coincideFiltro: coincideFiltro,
        compararValores: compararValores,
        inicializarOrden: inicializarOrden,
        nombreArchivo: nombreArchivo,
        documentoExcel: documentoExcel,
        exportar: exportar,
        imprimir: imprimir,
        inicializarFiltros: inicializarFiltros,
        inicializarPies: inicializarPies,
        recalcularPie: recalcularPie
    };

    if (typeof window !== 'undefined') {
        window.PosmeReport = PosmeReport;
    }

    /* Enlace delegado de los botones; una sola vez aunque el script se incluya varias veces */
    if (typeof document !== 'undefined' && typeof window !== 'undefined' && !window.__posmeReportEnlazado) {
        window.__posmeReportEnlazado = true;

        /*
         * Pestana flotante "Exportar / Imprimir" (.pr-toolbar), abajo a la izquierda.
         * - Mouse: la abre/cierra el CSS (:hover); el clic en la pestana no la deja pegada.
         * - Tactil: el toque en la pestana alterna la clase pr-toolbar-abierto;
         *   un toque fuera, Esc o usar un boton la cierran.
         */
        var conHover = function () {
            return !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
        };
        var barraAcciones = function () {
            return document.getElementById('prToolbar');
        };
        var fijarAbierta = function (valor) {
            var barra = barraAcciones();
            if (!barra) {
                return;
            }
            var abierta = tieneClase(barra, 'pr-toolbar-abierto');
            if (abierta === valor) {
                return;
            }
            barra.className = barra.className.replace(/\s*pr-toolbar-abierto/g, '') + (valor ? ' pr-toolbar-abierto' : '');
            var asa = document.getElementById('prToolbarAsa');
            if (asa) {
                asa.setAttribute('aria-expanded', valor ? 'true' : 'false');
            }
        };
        var cerrarSiFuera = function (e) {
            var barra = barraAcciones();
            if (barra && tieneClase(barra, 'pr-toolbar-abierto') && !barra.contains(e.target)) {
                fijarAbierta(false);
            }
        };

        document.addEventListener('click', function (e) {
            var el = e.target;
            while (el && el !== document) {
                if (tieneClase(el, 'pr-btn-excel')) {
                    e.preventDefault();
                    fijarAbierta(false);
                    window.PosmeReport.exportar();
                    return;
                }
                if (tieneClase(el, 'pr-btn-print')) {
                    e.preventDefault();
                    fijarAbierta(false);
                    window.PosmeReport.imprimir();
                    return;
                }
                if (tieneClase(el, 'pr-toolbar-asa')) {
                    e.preventDefault();
                    if (!conHover()) {
                        var barra = barraAcciones();
                        fijarAbierta(!(barra && tieneClase(barra, 'pr-toolbar-abierto')));
                    }
                    return;
                }
                el = el.parentNode;
            }
            cerrarSiFuera(e);
        }, false);

        document.addEventListener('touchstart', cerrarSiFuera, false);

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape' && e.keyCode !== 27) {
                return;
            }
            var barra = barraAcciones();
            if (!barra) {
                return;
            }
            fijarAbierta(false);
            // Si el foco quedo dentro, el CSS (:has(:focus-visible)) la mantendria abierta
            var activo = document.activeElement;
            if (activo && activo !== document.body && barra.contains(activo) && typeof activo.blur === 'function') {
                activo.blur();
            }
        }, false);
    }

    /* Pie con combo y filtros de los titulos (cada tabla se inicializa una sola vez,
       aunque el script se incluya varias veces; no depende de la pestana de acciones) */
    if (typeof document !== 'undefined' && typeof window !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', inicializarReporte, false);
        } else {
            inicializarReporte();
        }
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = PosmeReport;
    }
}(typeof window !== 'undefined' ? window : this));
