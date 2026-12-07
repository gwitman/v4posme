/* ==========================================================================
   posMe - Pantallas de filtros de reportes (contenedor .prf)
   --------------------------------------------------------------------------
   Objetivo: en telefono/tableta tactil usar los controles NATIVOS del
   dispositivo (calendario y combo del sistema) en lugar de
   bootstrap-datepicker, SOLO dentro de .prf (los combos ya son nativos).
   En PC, o fuera de .prf, todo se comporta exactamente igual que antes.

   Orden de carga (core_masterpage/default_report.php):
       1. jQuery, genyx-app-init.js (head)
       2. bootstrap-datepicker (lo carga cada view_head dentro del body)
       3. core_template/posme_v2_common (pv2IsMobile, pv2MobileSelects)
       4. ESTE ARCHIVO
       5. $script (view_script de cada reporte)
   Asi, cuando el view_script llama $(...).datepicker() en document.ready,
   ya usa el envoltorio.
   ES5: sin let/const/arrow functions.
   ========================================================================== */
(function (window, $) {
    'use strict';

    if (!$ || !$.fn) {
        return;
    }

    var SELECTOR_CONTENEDOR = '.prf';

    /* ----------------------------------------------------------------------
     * 1. Deteccion de dispositivo (se calcula una sola vez)
     * -------------------------------------------------------------------- */

    /**
     * Evalua una media query sin romper en navegadores sin matchMedia.
     * @param {string} consulta Media query.
     * @return {boolean}
     */
    function coincideMedia(consulta) {
        try {
            return !!(window.matchMedia && window.matchMedia(consulta).matches);
        } catch (e) {
            return false;
        }
    }

    /**
     * Indica si se deben usar controles nativos: telefono (pv2IsMobile o
     * ancho <= 767px) o tableta tactil (sin hover y puntero grueso).
     * @return {boolean}
     */
    function esDispositivoTactil() {
        if (typeof window.pv2IsMobile === 'function') {
            try {
                if (window.pv2IsMobile()) {
                    return true;
                }
            } catch (e) {
                /* se continua con la deteccion propia */
            }
        }
        if (window.matchMedia) {
            return coincideMedia('(hover:none) and (pointer:coarse)') || coincideMedia('(max-width:767px)');
        }
        return (window.innerWidth || 1024) <= 767;
    }

    var usarNativos = esDispositivoTactil();
    window.prfUsarNativos = usarNativos;

    if (!usarNativos) {
        //PC: no se toca nada
        return;
    }

    //Clases para el CSS: html.prf-native y .pv2-mobile en cada contenedor
    //(.pv2.pv2-mobile aplica el estilo tactil desde el inicio)
    document.documentElement.className += ' prf-native';
    $(SELECTOR_CONTENEDOR).addClass('pv2-mobile');

    /**
     * Copia las propiedades estaticas de un plugin (defaults, locales, etc.)
     * al envoltorio, para que el codigo que las usa siga funcionando.
     */
    function copiarPropiedades(origen, destino) {
        if (!origen) {
            return;
        }
        for (var clave in origen) {
            if (Object.prototype.hasOwnProperty.call(origen, clave)) {
                destino[clave] = origen[clave];
            }
        }
    }

    /**
     * Separa un conjunto jQuery en elementos dentro y fuera de .prf.
     * @return {{dentro: jQuery, fuera: jQuery}}
     */
    function separarPorContenedor($elementos) {
        var dentro = $elementos.filter(function () {
            return $(this).closest(SELECTOR_CONTENEDOR).length > 0;
        });
        return {
            dentro: dentro,
            fuera: $elementos.not(dentro)
        };
    }

    /* ----------------------------------------------------------------------
     * 2. Fechas: bootstrap-datepicker -> <input type="date">
     *    Patron de posme-invoice-billing-news.js (fechas nativas).
     * -------------------------------------------------------------------- */

    /**
     * Normaliza un valor de fecha a YYYY-MM-DD (formato del input date).
     * Acepta texto ("2024-01-30 00:00:00") u objeto Date.
     * @return {string} Fecha normalizada o "" si no es valida.
     */
    function normalizarFecha(valor) {
        if (valor === null || valor === undefined) {
            return '';
        }
        if (Object.prototype.toString.call(valor) === '[object Date]') {
            if (isNaN(valor.getTime())) {
                return '';
            }
            var mes = String(valor.getMonth() + 1);
            var dia = String(valor.getDate());
            return valor.getFullYear() + '-' + (mes.length < 2 ? '0' + mes : mes) + '-' + (dia.length < 2 ? '0' + dia : dia);
        }
        var texto = $.trim(String(valor)).substring(0, 10);
        return /^\d{4}-\d{2}-\d{2}$/.test(texto) ? texto : '';
    }

    /**
     * Convierte un input de texto en input nativo de fecha conservando su valor.
     * Si recibe el envoltorio (div.input-group.date) busca el input interno.
     */
    function convertirAFechaNativa(elemento) {
        var $el = $(elemento);
        if (!$el.is('input')) {
            $el = $el.find('input[type="text"], input:not([type])').first();
        }
        if ($el.length !== 1) {
            return;
        }
        var input = $el[0];
        if ($el.data('prfFechaNativa')) {
            return;
        }

        var valorAnterior = normalizarFecha(input.value);
        try {
            input.type = 'date';
        } catch (e) {
            return;
        }
        if (input.type !== 'date') {
            //Navegador sin soporte: queda como texto (yyyy-mm-dd manual)
            return;
        }
        $el.data('prfFechaNativa', true).addClass('prf-date-native');

        //El icono de calendario del tema ya no sirve: se oculta
        var $grupo = $el.closest('.input-group.date');
        if ($grupo.length > 0) {
            $grupo.find('.input-group-addon').hide();
            $grupo.addClass('prf-date-native-group');
        }
        input.value = valorAnterior;
    }

    if (typeof $.fn.datepicker === 'function') {
        var datepickerOriginal = $.fn.datepicker;

        var datepickerEnvoltorio = function (opcion) {
            var partes = separarPorContenedor(this);

            //Ningun elemento dentro de .prf: comportamiento original intacto
            if (partes.dentro.length === 0) {
                return datepickerOriginal.apply(this, arguments);
            }

            //Mezcla: los de fuera de .prf siguen con el plugin
            if (partes.fuera.length > 0) {
                datepickerOriginal.apply(partes.fuera, arguments);
            }

            if (partes.dentro.length > 0) {
                if (typeof opcion === 'string') {
                    //Metodos ("update", "setDate", "setValue", "remove"...): no-op.
                    //Si traen una fecha se asigna al input nativo.
                    if ((opcion === 'update' || opcion === 'setDate' || opcion === 'setValue') && arguments.length > 1) {
                        var fecha = normalizarFecha(arguments[1]);
                        partes.dentro.each(function () {
                            var $input = $(this).is('input') ? $(this) : $(this).find('input').first();
                            $input.val(fecha);
                        });
                    }
                } else {
                    //Primera llamada con opciones: se convierte a input date
                    partes.dentro.each(function () {
                        convertirAFechaNativa(this);
                    });
                }
            }
            return this;
        };

        copiarPropiedades(datepickerOriginal, datepickerEnvoltorio);
        $.fn.datepicker = datepickerEnvoltorio;
    }

    //Cuando el view_script asigna el valor con .val("2024-01-30 00:00:00")
    //el input date lo descartaria (queda vacio): se normaliza a YYYY-MM-DD
    //antes de asignarlo. Solo para input date dentro de .prf.
    if ($.valHooks && !$.valHooks.date) {
        $.valHooks.date = {
            set: function (elem, valor) {
                if ($(elem).closest(SELECTOR_CONTENEDOR).length === 0) {
                    //undefined = jQuery usa la asignacion normal
                    return undefined;
                }
                var normalizada = normalizarFecha(valor);
                elem.value = (normalizada !== '' || valor === '' || valor === null) ? normalizada : String(valor);
                return true;
            }
        };
    }

    /* ----------------------------------------------------------------------
     * 3. Combos: ya son <select> nativos en todo el sistema (sin plugin).
     *    Solo se asegura form-control y que no queden envueltos por uniform.
     * -------------------------------------------------------------------- */
    function asegurarCombosNativos() {
        var $combos = $(SELECTOR_CONTENEDOR + ' select');
        try {
            if ($.uniform && $.uniform.restore) {
                $.uniform.restore($combos);
            }
        } catch (e) {
            if (window.console) {
                console.info('posme-report-filter: uniform.restore', e);
            }
        }
        $combos.addClass('form-control').css('display', '');
    }

    $(function () {
        //Despues del document.ready de app.js (uniform) y genyx-app-init.js
        setTimeout(asegurarCombosNativos, 0);
    });

})(window, window.jQuery);
