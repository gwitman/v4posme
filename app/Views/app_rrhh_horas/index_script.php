<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/js/chartjs/chart.umd.min.js"></script>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
(function () {
    'use strict';

    var URL_BASE      = '<?php echo base_url(); ?>/app_rrhh_horas/';
    var HOY           = '<?php echo date('Y-m-d'); ?>';
    var INICIO_MES    = '<?php echo date('Y-m-01'); ?>';
    var MAX_DIAS      = 93;
    var ESPERA_BUSCAR = 300;

    var MENSAJE_SESION = 'El servidor no respondió como se esperaba. Es posible que su sesión haya vencido: recargue la página e inicie sesión.';
    var MENSAJE_RED    = 'Error de conexión con el servidor. Verifique su red e intente de nuevo.';
    var MENSAJE_FALLA  = 'No se pudo completar la operación.';

    var NOMBRES_DIA    = { 1: 'Lun', 2: 'Mar', 3: 'Mié', 4: 'Jue', 5: 'Vie', 6: 'Sáb', 7: 'Dom' };
    var TEXTOS_ESTADO  = { COMPLETO: 'Completo', TARDE: 'Tarde', INCOMPLETO: 'Incompleto', AUSENTE: 'Ausente', LIBRE: 'Libre', FUTURO: 'Futuro', SIN_HORARIO: 'Sin horario', FERIADO: 'Feriado', SALIDA_TEMPRANA: 'Salida temprana', PERMISO: 'Permiso', VACACIONES: 'Vacaciones' };
    var CLASES_ESTADO  = { COMPLETO: 'is-ok', TARDE: 'is-warn', INCOMPLETO: 'is-orange', AUSENTE: 'is-bad', LIBRE: '', FUTURO: 'is-info', SIN_HORARIO: '', FERIADO: 'is-holiday', SALIDA_TEMPRANA: 'is-warn', PERMISO: 'is-info', VACACIONES: 'is-holiday' };
    /* Origen del horario que devuelve getHoras en employee.schedule.source */
    var TEXTOS_ORIGEN  = { EMPLOYEE: 'Horario propio', DEPARTMENT: 'Departamento', GENERAL: 'General de la empresa' };
    var CLASES_ORIGEN  = { EMPLOYEE: 'is-source-own', DEPARTMENT: 'is-source-dep', GENERAL: 'is-source-gen' };

    /* Contadores para descartar respuestas viejas: solo vale la de la última petición */
    var secEmpleados = 0;
    var secHoras     = 0;
    var secTodos     = 0;

    /* El gráfico vive fuera de Vue para que el proxy reactivo no envuelva la instancia de Chart.js */
    var grafico       = null;
    var graficosTodos = [];
    var temporizador  = null;

    /* Colores de la estadística: trabajado (índigo), perdido (rojo), extra (verde) */
    var COLOR_TRABAJADO = 'rgba(57, 73, 171, .88)';
    var COLOR_PERDIDO   = 'rgba(211, 47, 47, .85)';
    var COLOR_EXTRA     = 'rgba(46, 125, 50, .85)';

    /* ---------------- Excel (SheetJS, se descarga solo al exportar) ---------------- */
    var URL_SHEETJS    = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';
    var promesaSheetJs = null;

    function cargarSheetJs() {
        if (window.XLSX) { return Promise.resolve(window.XLSX); }
        if (promesaSheetJs) { return promesaSheetJs; }
        promesaSheetJs = new Promise(function (resolver, rechazar) {
            var script            = document.createElement('script');
            script.src            = URL_SHEETJS;
            script.crossOrigin    = 'anonymous';
            script.referrerPolicy = 'no-referrer';
            script.onload  = function () {
                if (window.XLSX) { resolver(window.XLSX); } else { promesaSheetJs = null; rechazar(new Error('XLSX')); }
            };
            script.onerror = function () {
                promesaSheetJs = null;
                rechazar(new Error('XLSX'));
            };
            document.head.appendChild(script);
        });
        return promesaSheetJs;
    }

    /* Rótulo de los días libres y feriados: no hay horas esperadas y lo trabajado se paga como extra */
    var TEXTO_EXTRA_LIBRE = 'En día libre o feriado lo trabajado se paga como extra';

    /**
     * Convierte las horas de 24 h que haya en el texto a 12 h: '14:25:00 IN' -> '02:25 pm IN', '00:10' -> '12:10 am'.
     * El sufijo de día siguiente se conserva tal cual: '03:05:00 SALIDA (+1)' -> '03:05 am SALIDA (+1)',
     * '03:05:00 (+1)' -> '03:05 am (+1)' (turnos que pasan la medianoche).
     * Solo cambia la presentación; el cálculo se hace en el servidor con la hora original.
     *
     * @param {string} texto Hora o marca (HH:MM[:SS] [tipo]).
     * @return {string} '' si viene vacío.
     */
    function hora12(texto) {
        if (texto === null || texto === undefined) { return ''; }
        return String(texto).replace(/\b(\d{1,2}):(\d{2})(?::\d{2})?\b/g, function (todo, h, m) {
            var hora = parseInt(h, 10);
            if (hora > 23) { return todo; }
            var sufijo = hora < 12 ? 'am' : 'pm';
            var h12    = hora % 12 === 0 ? 12 : hora % 12;
            return (h12 < 10 ? '0' : '') + h12 + ':' + m + ' ' + sufijo;
        });
    }

    /* Texto con horas de 12 h (ya pasado por hora12): muestra cada am / pm como etiqueta de color.
       Solo cambia la pantalla; el Excel sigue usando el texto sin etiquetas */
    var ComponenteHora = {
        props: ['texto'],
        computed: {
            partes: function () {
                return String(this.texto || '').split(/ (am|pm)\b/);
            }
        },
        template: '<span><template v-for="(parte, i) in partes" :key="i">'
            + '<span v-if="i % 2 === 1" class="pm-ampm" :class="parte === \'am\' ? \'is-am\' : \'is-pm\'">{{ parte === \'am\' ? \'A.M.\' : \'P.M.\' }}</span>'
            + '<template v-else>{{ parte }}</template>'
            + '</template></span>'
    };

    /* Marcas agrupadas en pares entrada / salida: una línea por par (07:58 am IN → 12:01 pm OUT);
       las del día siguiente conservan su sufijo (09:02 pm IN → 03:05 am OUT (+1)) */
    function paresMarcas(marcas) {
        var lista  = aLista(marcas).map(hora12);
        var lineas = [];
        for (var i = 0; i < lista.length; i += 2) {
            lineas.push(lista[i] + (i + 1 < lista.length ? '  →  ' + lista[i + 1] : ''));
        }
        return lineas;
    }

    /**
     * Marcas de un día, una fila por marca, para el modal "Ver marcas". Llegan como 'HH:MM:SS TIPO (+1)';
     * (+1) = la marca cayó en el día siguiente, por eso se suma a la fecha de la jornada.
     *
     * @param {Object} dia Día del resultado de getHoras (usa dia.date y dia.marks).
     * @return {Array<{fecha: string, hora: string, tipo: string, diaSiguiente: boolean}>}
     */
    function filasMarcasDia(dia) {
        return aLista(dia ? dia.marks : null).map(function (marca) {
            var m     = /^(\S+)\s*(.*?)\s*(?:\(\+(\d+)\))?$/.exec(String(marca).trim()) || ['', String(marca), '', ''];
            var mas   = parseInt(m[3] || '0', 10);
            var fecha = String(dia.date || '');
            var p     = fecha.split('-');
            if (mas > 0 && p.length === 3) {
                fecha = new Date(Date.UTC(Number(p[0]), Number(p[1]) - 1, Number(p[2]) + mas)).toISOString().substring(0, 10);
            }
            return { fecha: fecha, hora: hora12(m[1]), tipo: m[2], diaSiguiente: mas > 0 };
        });
    }

    /**
     * Texto de un tramo del horario (12 h): '08:00 am - 12:00 pm'; si termina al día siguiente '09:00 pm → 03:00 am (+1)'.
     * startNextDay / endNextDay llegan como booleano (days[].blocks) o como 1 / 0 (employee.schedule.days).
     *
     * @param {Object} b Tramo {start, startNextDay, end, endNextDay}.
     * @return {string} '' si no hay tramo.
     */
    function textoTramo(b) {
        if (!b) { return ''; }
        var iniSig = aNumero(b.startNextDay) > 0;
        var finSig = aNumero(b.endNextDay) > 0;
        return hora12(b.start) + (iniSig ? ' (+1)' : '') + (finSig && !iniSig ? ' → ' : ' - ') + hora12(b.end) + (finSig ? ' (+1)' : '');
    }

    /**
     * Tramos esperados del día para la columna Turno. En horario quebrado (más de un tramo) cada línea
     * indica su propia tardanza y salida temprana; con un solo tramo eso ya está en las columnas del día.
     *
     * @param {Object} dia Día del resultado de getHoras (usa dia.blocks).
     * @return {Array<{texto: string, alerta: boolean}>}
     */
    function lineasTurnoDia(dia) {
        var lista = aLista(dia ? dia.blocks : null);
        var multi = lista.length > 1;
        return lista.map(function (b) {
            var tarde = multi ? Math.round(aNumero(b.minutesLate)) : 0;
            var antes = multi ? Math.round(aNumero(b.minutesEarlyLeave)) : 0;
            var texto = textoTramo(b);
            if (tarde > 0) { texto += ' · tarde ' + tarde.toLocaleString('en-US') + ' min'; }
            if (antes > 0) { texto += ' · salida temprana ' + antes.toLocaleString('en-US') + ' min'; }
            return { texto: texto, alerta: tarde > 0 || antes > 0 };
        });
    }

    /* Días en rangos para el chip del horario: [1,2,3,4,5] -> 'Lun–Vie'; [1,3] -> 'Lun, Mié'; [6,7] -> 'Sáb, Dom' */
    function textoRangoDias(dias) {
        var partes = [];
        var i      = 0;
        while (i < dias.length) {
            var j = i;
            while (j + 1 < dias.length && dias[j + 1] === dias[j] + 1) { j++; }
            if (j - i >= 2) {
                partes.push(NOMBRES_DIA[dias[i]] + '–' + NOMBRES_DIA[dias[j]]);
            } else {
                for (var k = i; k <= j; k++) { partes.push(NOMBRES_DIA[dias[k]]); }
            }
            i = j + 1;
        }
        return partes.join(', ');
    }

    /**
     * Horario por tramos (employee.schedule.days) agrupado por días con los mismos tramos, un texto por grupo:
     * ['Lun–Vie 08:00 am - 12:00 pm / 02:00 pm - 06:00 pm', 'Sáb 08:00 am - 12:00 pm', 'Dom nocturno 09:00 pm → 03:00 am (+1)'].
     * El almuerzo solo se informa en los días de un tramo: '08:00 am - 05:00 pm (alm. 60 min)'.
     *
     * @param {Object} h employee.schedule con days {1..7: [{start, startNextDay, end, endNextDay, minutes, lunch}]}.
     * @return {string[]} ['Sin días laborables'] si ningún día tiene tramos.
     */
    function gruposHorario(h) {
        var porDia = (h && h.days && typeof h.days === 'object') ? h.days : {};
        var grupos = [];
        var indice = {};
        [1, 2, 3, 4, 5, 6, 7].forEach(function (d) {
            var tramos = aLista(porDia[d] !== undefined ? porDia[d] : porDia[String(d)]);
            if (tramos.length === 0) { return; }
            var texto = tramos.map(function (b) {
                var almuerzo = Math.round(aNumero(b.lunch));
                return textoTramo(b) + (almuerzo > 0 ? ' (alm. ' + almuerzo + ' min)' : '');
            }).join(' / ');
            var nocturno = tramos.some(function (b) { return aNumero(b.startNextDay) > 0 || aNumero(b.endNextDay) > 0; });
            if (indice[texto] === undefined) {
                indice[texto] = grupos.length;
                grupos.push({ dias: [], texto: texto, nocturno: nocturno });
            }
            grupos[indice[texto]].dias.push(d);
        });
        if (grupos.length === 0) { return ['Sin días laborables']; }
        return grupos.map(function (g) {
            return textoRangoDias(g.dias) + (g.nocturno ? ' nocturno ' : ' ') + g.texto;
        });
    }

    /* Horarios distintos en el rango (employee.schedulePeriods); los períodos sin horario no cuentan. 0 = rige uno solo */
    function contarHorarios(employee) {
        return aLista(employee ? employee.schedulePeriods : null).filter(function (p) { return !!p.schedule; }).length;
    }

    /* Un texto por período de costo (employee.hourCosts): ['Del 2027-01-01 al 2027-01-15: 50.00', ...] */
    function textosCosto(employee) {
        return aLista(employee ? employee.hourCosts : null).map(function (h) {
            return 'Del ' + h.from + ' al ' + h.to + ': ' + pv2Fmt(aNumero(h.hourCost));
        });
    }

    /* Marca el primer día de cada período de horario, salvo el primero (lo usan la tabla y el Excel) */
    function marcarCambiosHorario(employee, dias) {
        var cambios = {};
        aLista(employee ? employee.schedulePeriods : null).slice(1).forEach(function (p) {
            cambios[p.from] = p.schedule ? 'Nuevo horario' : 'Sin horario';
        });
        return aLista(dias).map(function (d) {
            d.cambioHorario = cambios[d.date] || '';
            return d;
        });
    }

    function textoEstadoDia(dia) {
        var texto = TEXTOS_ESTADO[dia.status] || (dia.status || '');
        if ((dia.isHoliday || dia.status === 'FERIADO') && dia.holidayName) { texto += ' - ' + dia.holidayName; }
        /* Permiso aprobado del día (tipo de permiso) */
        if (dia.leaveName) { texto += ' - ' + dia.leaveName; }
        return texto;
    }

    /* Columnas del detalle por día: [título, valor]. Los números van puros (sin formato) a Excel */
    function columnasDia(conMarcas) {
        /* Tramos esperados del día en una celda ('08:00 am - 12:00 pm / 02:00 pm - 06:00 pm', '09:00 pm → 03:00 am (+1)').
           Se arma aquí mismo (sin textoTramo) para que la función se pueda compilar sola en las pruebas */
        var turno = function (d) {
            return (Array.isArray(d.blocks) ? d.blocks : []).map(function (b) {
                var iniSig = Number(b.startNextDay) > 0;
                var finSig = Number(b.endNextDay) > 0;
                return hora12(b.start) + (iniSig ? ' (+1)' : '') + (finSig && !iniSig ? ' → ' : ' - ') + hora12(b.end) + (finSig ? ' (+1)' : '');
            }).join(' / ');
        };
        var cols = [
            ['Fecha',   function (d) { return d.date || ''; }],
            ['Día',     function (d) { return d.dayName || ''; }],
            ['Turno',   function (d) { return turno(d); }],
            ['Cambio de horario', function (d) { return d.cambioHorario || ''; }],
            ['Entrada', function (d) { return hora12(d.firstIn); }],
            ['Salida',  function (d) { return hora12(d.lastOut); }],
            ['Termina día siguiente', function (d) { return d.crossesMidnight ? 'Sí' : 'No'; }]
        ];
        if (conMarcas) {
            cols.push(['Marcas', function (d) { return paresMarcas(d.marks).join(' | '); }]);
        }
        return cols.concat([
            ['H. trabajadas',          function (d) { return aNumero(d.hoursWorked); }],
            ['H. esperadas',           function (d) { return aNumero(d.hoursExpected); }],
            ['Min. tarde',             function (d) { return aNumero(d.minutesLate); }],
            ['Min. salida anticipada', function (d) { return aNumero(d.minutesEarlyLeave); }],
            ['H. perdidas',            function (d) { return aNumero(d.hoursMissing); }],
            ['Costo/h',                function (d) { return d.hourCost === null || d.hourCost === undefined ? '' : aNumero(d.hourCost); }],
            ['Monto adeudado',        function (d) { return aNumero(d.amountOwed); }],
            ['H. permiso c/goce',      function (d) { return aNumero(d.hoursLeavePaid); }],
            ['H. permiso s/goce',      function (d) { return aNumero(d.hoursLeaveUnpaid); }],
            ['Min. fuera',             function (d) { return aNumero(d.minutesOut); }],
            ['Min. compensados',       function (d) { return aNumero(d.minutesCompensated); }],
            ['H. extra',               function (d) { return aNumero(d.hoursExtraRaw); }],
            ['H. extra pagables',      function (d) { return aNumero(d.hoursExtra); }],
            ['Sobre tope',             function (d) { return aNumero(d.hoursExtraOverCap); }],
            ['Monto extra',            function (d) { return aNumero(d.amountExtra); }],
            ['Estado',                 function (d) { return textoEstadoDia(d); }]
        ]);
    }

    /* Columnas del resumen por colaborador */
    var COLUMNAS_TODOS = [
        ['Código',        function (c) { return c.employee.code || ''; }],
        ['Colaborador',   function (c) { return c.employee.name || ''; }],
        ['Horario',       function (c) { var n = contarHorarios(c.employee); return n > 1 ? n + ' horarios' : (c.employee.schedule || n > 0 ? 'Sí' : 'Sin horario'); }],
        ['Costo/h',       function (c) { return c.summary.hourCostMixed === true ? 'Varios costos. ' + textosCosto(c.employee).join('; ') : aNumero(c.summary.hourCost); }],
        ['Días lab.',     function (c) { return aNumero(c.summary.daysWorkable); }],
        ['Días trab.',    function (c) { return aNumero(c.summary.daysWorked); }],
        ['Ausencias',     function (c) { return aNumero(c.summary.daysAbsent); }],
        ['H. esperadas',  function (c) { return aNumero(c.summary.hoursExpected); }],
        ['H. trabajadas', function (c) { return aNumero(c.summary.hoursWorked); }],
        ['H. perdidas',   function (c) { return aNumero(c.summary.hoursMissing); }],
        ['Min. tarde',    function (c) { return aNumero(c.summary.minutesLate); }],
        ['H. extra pag.', function (c) { return aNumero(c.summary.hoursExtra); }],
        ['Cumplimiento %', function (c) { return cumpleResumen(c.summary); }],
        ['Devengado',     function (c) { return aNumero(c.summary.amountWorked); }],
        ['Monto extra',   function (c) { return aNumero(c.summary.amountExtra); }],
        ['Adeudado',      function (c) { return aNumero(c.summary.amountOwed); }],
        ['Permiso c/goce', function (c) { return aNumero(c.summary.amountLeavePaid); }],
        ['Total a pagar', function (c) { return aNumero(c.summary.amountTotal); }]
    ];

    /* Hoja a partir de encabezados de título + columnas + filas; ancho de columna según el contenido */
    function crearHoja(XLSX, titulo, columnas, filas, filaFinal) {
        var aoa = [[titulo], [], columnas.map(function (c) { return c[0]; })];
        filas.forEach(function (f) { aoa.push(columnas.map(function (c) { return c[1](f); })); });
        if (filaFinal) { aoa.push(filaFinal); }
        var hoja = XLSX.utils.aoa_to_sheet(aoa);
        hoja['!cols'] = columnas.map(function (c, i) {
            var ancho = String(c[0]).length;
            aoa.slice(3).forEach(function (fila) {
                String(fila[i] === undefined ? '' : fila[i]).split('\n').forEach(function (l) { ancho = Math.max(ancho, l.length); });
            });
            return { wch: Math.min(60, ancho + 2) };
        });
        return hoja;
    }

    /* Nombre de hoja válido en Excel: sin []:*?/\ y máximo 31 caracteres */
    function nombreHoja(texto) {
        return String(texto || 'Hoja').replace(/[\[\]:*?\/\\]/g, ' ').substring(0, 31);
    }

    function nombreArchivo(texto) {
        return String(texto || 'horas').replace(/[^A-Za-z0-9_\-]+/g, '_').replace(/_+/g, '_') + '.xlsx';
    }

    function destruirGraficosTodos() {
        graficosTodos.forEach(function (g) {
            try { g.destroy(); } catch (ex) { console.info('destruirGraficosTodos', ex); }
        });
        graficosTodos = [];
    }

    /* Porcentaje de cumplimiento: horas trabajadas (tope esperadas) / horas esperadas */
    function porcentajeCumple(trabajadas, esperadas) {
        var esp = aNumero(esperadas);
        if (esp <= 0) { return 0; }
        return Math.round((Math.min(aNumero(trabajadas), esp) / esp) * 10000) / 100;
    }

    /**
     * Minutos exactos de un concepto del resumen: usa minutes* si el servidor lo envía; si no (respuestas
     * anteriores), las horas redondeadas × 60. Así los totales se redondean una sola vez y cuadran con el detalle.
     *
     * @param {Object} s          summary del colaborador.
     * @param {string} claveMin   Clave en minutos (minutesWorked, minutesExpected, minutesMissing, minutesExtra).
     * @param {string} claveHoras Clave equivalente en horas (hoursWorked...).
     * @return {number}
     */
    function minutosResumen(s, claveMin, claveHoras) {
        var v = s ? s[claveMin] : undefined;
        if (v !== undefined && v !== null && v !== '' && !isNaN(Number(v))) { return Number(v); }
        return aNumero(s ? s[claveHoras] : 0) * 60;
    }

    /* Cumplimiento de un colaborador con los minutos exactos (o las horas si no vienen los minutos) */
    function cumpleResumen(s) {
        return porcentajeCumple(minutosResumen(s, 'minutesWorked', 'hoursWorked'), minutosResumen(s, 'minutesExpected', 'hoursExpected'));
    }

    /**
     * POST JSON al controlador. Nunca lanza excepción: cualquier falla (red, HTML por sesión
     * vencida, JSON inválido) vuelve como {error:true, message}.
     *
     * @param {string} metodo Método de app_rrhh_horas.
     * @param {Object} datos Cuerpo de la petición.
     * @return {Promise<Object>} Respuesta del servidor.
     */
    async function llamar(metodo, datos) {
        var res;
        try {
            res = await fetch(URL_BASE + metodo, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(datos || {})
            });
        } catch (ex) {
            console.error(ex);
            return { error: true, message: MENSAJE_RED };
        }

        var json;
        try {
            json = await res.json();
        } catch (ex) {
            console.error(ex);
            return { error: true, message: MENSAJE_SESION };
        }

        if (!json || typeof json !== 'object') {
            return { error: true, message: MENSAJE_SESION };
        }
        if (json.error === true) {
            return { error: true, message: json.message || MENSAJE_FALLA };
        }
        if (!res.ok) {
            return { error: true, message: MENSAJE_FALLA };
        }
        return json;
    }

    function aNumero(valor) {
        var n = Number(valor);
        return isNaN(n) ? 0 : n;
    }

    function aLista(valor) {
        return Array.isArray(valor) ? valor : [];
    }

    /* Días entre dos fechas YYYY-MM-DD (en UTC para no depender del horario de verano) */
    function diasEntre(desde, hasta) {
        var a = desde.split('-');
        var b = hasta.split('-');
        var ta = Date.UTC(parseInt(a[0], 10), parseInt(a[1], 10) - 1, parseInt(a[2], 10));
        var tb = Date.UTC(parseInt(b[0], 10), parseInt(b[1], 10) - 1, parseInt(b[2], 10));
        return Math.round((tb - ta) / 86400000);
    }

    function destruirGrafico() {
        if (grafico) {
            try { grafico.destroy(); } catch (ex) { console.info('destruirGrafico', ex); }
            grafico = null;
        }
    }

    function montar() {
        Vue.createApp({
            template: '#rhhTemplate',
            components: { 'rhh-hora': ComponenteHora },
            data: function () {
                return {
                    /* Filtro */
                    textoBuscar:       '',
                    empleados:         [],
                    buscandoEmpleados: false,
                    errorEmpleados:    '',
                    filtro:            { employeeID: '', startOn: INICIO_MES, endOn: HOY },
                    errorFiltro:       '',

                    /* Consulta */
                    cargando:          false,
                    errorConsulta:     '',
                    resultado:         null,
                    /* Día abierto en el modal de marcas */
                    marcasDia:         null,
                    hayGrafico:        typeof Chart !== 'undefined',

                    /* Pestaña activa: 'uno' = por colaborador, 'todos' = todos los colaboradores */
                    tab:               'uno',
                    employeeUno:       '',
                    cargandoTodos:     false,
                    errorTodos:        '',
                    resultadoTodos:    null,
                    ordenTodos:        'nombre',
                    abiertos:          {},

                    /* Exportación a Excel */
                    exportando:        false,
                    errorExport:       ''
                };
            },
            computed: {
                colaboradores: function () {
                    return this.resultadoTodos ? aLista(this.resultadoTodos.employees) : [];
                },
                /* Lista ordenada según el combo "Ordenar por" (no altera los datos) */
                colaboradoresOrdenados: function () {
                    var orden = this.ordenTodos;
                    var lista = this.colaboradores.slice();
                    var campo = { adeudado: 'amountOwed', perdidas: 'hoursMissing', trabajadas: 'hoursWorked' }[orden];
                    lista.sort(function (a, b) {
                        var sa = a.summary || {};
                        var sb = b.summary || {};
                        if (campo) { return aNumero(sb[campo]) - aNumero(sa[campo]); }
                        if (orden === 'cumplimiento') {
                            return cumpleResumen(sa) - cumpleResumen(sb);
                        }
                        return String(a.employee.name || '').localeCompare(String(b.employee.name || ''), 'es');
                    });
                    return lista;
                },
                /* Totales del consolidado (suma de los resúmenes de cada colaborador) */
                totales: function () {
                    var t = {
                        hoursWorked: 0, hoursExpected: 0, hoursMissing: 0, hoursExtra: 0, minutesLate: 0,
                        amountWorked: 0, amountOwed: 0, amountExtra: 0, amountLeavePaid: 0, amountTotal: 0,
                        daysWorkable: 0, daysWorked: 0, daysAbsent: 0, cumplimiento: 0
                    };
                    /* Las horas se acumulan en minutos exactos (minutes*) y se pasan a horas una sola vez al final,
                       en lugar de sumar horas ya redondeadas por colaborador: así el total cuadra con el detalle */
                    var claveMin  = { hoursWorked: 'minutesWorked', hoursExpected: 'minutesExpected', hoursMissing: 'minutesMissing', hoursExtra: 'minutesExtra' };
                    var minutos   = { hoursWorked: 0, hoursExpected: 0, hoursMissing: 0, hoursExtra: 0 };
                    var minCumple = 0;
                    this.colaboradores.forEach(function (c) {
                        var s = c.summary || {};
                        Object.keys(t).forEach(function (k) {
                            if (k === 'cumplimiento') { return; }
                            if (claveMin[k]) { minutos[k] += minutosResumen(s, claveMin[k], k); return; }
                            t[k] += aNumero(s[k]);
                        });
                        /* Para el cumplimiento lo trabajado de cada colaborador se topa en sus esperadas */
                        minCumple += Math.min(minutosResumen(s, 'minutesWorked', 'hoursWorked'), minutosResumen(s, 'minutesExpected', 'hoursExpected'));
                    });
                    Object.keys(minutos).forEach(function (k) { t[k] = minutos[k] / 60; });
                    /* Redondeo a 2 decimales para evitar residuos de punto flotante */
                    Object.keys(t).forEach(function (k) { t[k] = Math.round(t[k] * 100) / 100; });
                    t.cumplimiento = porcentajeCumple(minCumple, minutos.hoursExpected);
                    return t;
                },
                sinHorario: function () {
                    return this.colaboradores.filter(function (c) { return !c.employee.schedule && contarHorarios(c.employee) === 0; }).length;
                },
                /* Alto de las barras horizontales según la cantidad de colaboradores */
                altoGrafico: function () {
                    return Math.max(280, this.colaboradores.length * 34 + 80);
                },
                resumen: function () {
                    return (this.resultado && this.resultado.summary) ? this.resultado.summary : {};
                },
                dias: function () {
                    return this.resultado ? aLista(this.resultado.days) : [];
                },
                /* Horario principal del rango (employee.schedule) o null */
                horario: function () {
                    var h = this.resultado && this.resultado.employee ? this.resultado.employee.schedule : null;
                    return (h && typeof h === 'object') ? h : null;
                },
                /* Horarios que rigen por período dentro del rango; vacío si rige uno solo */
                periodos: function () {
                    return this.resultado && this.resultado.employee ? aLista(this.resultado.employee.schedulePeriods) : [];
                },
                /* Chips del encabezado: los períodos o, con un solo horario, un grupo sin fechas */
                gruposPeriodo: function () {
                    if (this.periodos.length > 0) { return this.periodos; }
                    return this.horario ? [{ from: '', to: '', schedule: this.horario }] : [];
                },
                /* Cantidad de años con horario dentro del rango (employee.schedules) */
                aniosHorario: function () {
                    var s = this.resultado && this.resultado.employee ? this.resultado.employee.schedules : null;
                    return (s && typeof s === 'object') ? Object.keys(s).length : 0;
                }
            },
            watch: {
                /* Búsqueda con espera de 300 ms para no consultar en cada tecla */
                textoBuscar: function () {
                    var self = this;
                    if (temporizador) { clearTimeout(temporizador); }
                    temporizador = setTimeout(function () {
                        temporizador = null;
                        self.buscarEmpleados();
                    }, ESPERA_BUSCAR);
                },
                /* La opción "Todos los colaboradores" del combo abre la segunda pestaña */
                'filtro.employeeID': function (valor) {
                    if (valor === 'TODOS' && this.tab !== 'todos') {
                        this.cambiarTab('todos');
                    } else if (valor !== 'TODOS' && this.tab === 'todos') {
                        this.employeeUno = valor;
                        this.cambiarTab('uno');
                    }
                }
            },
            methods: {
                /* ---------------- Utilidades de presentación ---------------- */
                numero: function (valor) {
                    return aNumero(valor);
                },
                /* Montos y horas con formato 1,000.00 */
                fmt: function (valor) {
                    return pv2Fmt(aNumero(valor));
                },
                horas: function (valor) {
                    return pv2Fmt(aNumero(valor)) + ' h';
                },
                /* Enteros con separador de miles (1,000) */
                entero: function (valor) {
                    return Math.round(aNumero(valor)).toLocaleString('en-US');
                },
                /* Minutos expresados en h:mm (95 -> 1:35) */
                hm: function (minutos) {
                    var total = Math.max(0, Math.round(aNumero(minutos)));
                    var h     = Math.floor(total / 60);
                    var m     = total % 60;
                    return h.toLocaleString('en-US') + ':' + (m < 10 ? '0' : '') + m;
                },
                etiquetaEmpleado: function (emp) {
                    return (emp.code ? emp.code + ' - ' : '') + (emp.name || ('ID ' + emp.employeeID));
                },
                textoDias: function (dias) {
                    var lista = aLista(dias).map(function (d) { return NOMBRES_DIA[aNumero(d)] || ''; }).filter(function (t) { return t !== ''; });
                    return lista.length === 0 ? 'Sin días laborables' : lista.join(', ');
                },
                textoMarcas: function (marcas) {
                    var lista = aLista(marcas);
                    return lista.length === 0 ? '—' : lista.join(' · ');
                },
                textoEstado: function (estado) {
                    return TEXTOS_ESTADO[estado] || (estado || '—');
                },
                claseEstado: function (estado) {
                    return CLASES_ESTADO[estado] || '';
                },
                claseFila: function (estado) {
                    return {
                        'is-libre':   estado === 'LIBRE' || estado === 'FUTURO',
                        'has-error':  estado === 'AUSENTE',
                        'is-feriado': estado === 'FERIADO'
                    };
                },
                /* EMPLOYEE = Horario propio, DEPARTMENT = Departamento <nombre>, GENERAL = General de la empresa */
                textoOrigen: function (h) {
                    var origen = h ? h.source : '';
                    if (origen === 'DEPARTMENT') {
                        return 'Departamento' + (h.departamentName ? ' ' + h.departamentName : '');
                    }
                    return TEXTOS_ORIGEN[origen] || 'Horario';
                },
                claseOrigen: function (origen) {
                    return CLASES_ORIGEN[origen] || 'is-info';
                },
                /* Tolerancia de entrada; los horarios anteriores solo traen toleranceMin */
                toleranciaEntrada: function (h) {
                    if (!h) { return 0; }
                    return (h.toleranceInMin !== undefined && h.toleranceInMin !== null) ? h.toleranceInMin : h.toleranceMin;
                },
                /* Días con sus horas (hoursByDay); sin ese dato se usan los días laborables */
                textoDiasHorario: function (h) {
                    if (!h) { return ''; }
                    var porDia = (h.hoursByDay && typeof h.hoursByDay === 'object') ? h.hoursByDay : null;
                    if (!porDia) { return this.textoDias(h.workDays); }
                    var lista = [];
                    [1, 2, 3, 4, 5, 6, 7].forEach(function (d) {
                        var horasDia = aNumero(porDia[d] !== undefined ? porDia[d] : porDia[String(d)]);
                        if (horasDia > 0) { lista.push(NOMBRES_DIA[d] + ' ' + pv2Fmt(horasDia)); }
                    });
                    return lista.length === 0 ? 'Sin días laborables' : lista.join(' · ');
                },

                /* Horario por tramos agrupado por días (chips del encabezado) */
                gruposHorario: function (h) {
                    return gruposHorario(h);
                },
                totalHorarios: function (employee) {
                    return contarHorarios(employee);
                },
                lineasCosto: function (employee) {
                    return textosCosto(employee);
                },
                /* El costo de la hora extra cambia dentro del grupo (todo el rango o un período de horario) */
                costoExtraVaria: function (p) {
                    if (!this.resumen || this.resumen.extraCostMixed !== true) { return false; }
                    return !p.from || (p.schedule.extraHourCostFixed !== true && aLista(this.resultado.employee.hourCosts).some(function (h) { return h.from > p.from && h.from <= p.to; }));
                },
                /* Tramos esperados del día (columna Turno) */
                lineasTurno: function (dia) {
                    return lineasTurnoDia(dia);
                },
                /* En día libre o feriado no hay horas esperadas: todo lo trabajado se paga como extra */
                tituloExtra: function (dia) {
                    var libre = dia && (dia.status === 'LIBRE' || dia.status === 'FERIADO' || dia.isHoliday);
                    return libre ? TEXTO_EXTRA_LIBRE : null;
                },

                hora12: function (texto) {
                    return hora12(texto);
                },
                filasMarcas: function (dia) {
                    return filasMarcasDia(dia);
                },
                /* Abre el modal con las marcas del día */
                abrirMarcas: function (dia) {
                    this.marcasDia = dia;
                    this.$nextTick(function () { $('#rhhModalMarcas').modal('show'); });
                },

                /* ---------------- Exportar a Excel ---------------- */
                /* Descarga SheetJS, arma el libro con la función recibida y lo guarda; nunca lanza excepción */
                exportar: async function (armarLibro, archivo) {
                    if (this.exportando) { return; }
                    this.exportando  = true;
                    this.errorExport = '';
                    try {
                        var XLSX  = await cargarSheetJs();
                        var libro = XLSX.utils.book_new();
                        armarLibro(XLSX, libro);
                        XLSX.writeFile(libro, nombreArchivo(archivo));
                    } catch (ex) {
                        console.error(ex);
                        this.errorExport = 'No se pudo generar el Excel. Verifique su conexión a internet e intente de nuevo.';
                    }
                    this.exportando = false;
                },
                rango: function (r) {
                    return r ? (r.startOn + '_' + r.endOn) : '';
                },
                /* Pestaña por colaborador: detalle por día */
                exportarDiasUno: function () {
                    var r = this.resultado;
                    if (!r) { return; }
                    var titulo = 'Horas trabajadas - ' + (r.employee.code ? r.employee.code + ' - ' : '') + (r.employee.name || '') + ' - Del ' + r.startOn + ' al ' + r.endOn;
                    this.exportar(function (XLSX, libro) {
                        XLSX.utils.book_append_sheet(libro, crearHoja(XLSX, titulo, columnasDia(true), r.days), 'Detalle por dia');
                    }, 'horas_' + (r.employee.code || r.employee.employeeID) + '_' + this.rango(r));
                },
                /* Pestaña por colaborador: resumen concepto / valor */
                exportarResumenUno: function () {
                    var r = this.resultado;
                    if (!r) { return; }
                    var s      = r.summary || {};
                    var titulo = 'Resumen de horas - ' + (r.employee.name || '') + ' - Del ' + r.startOn + ' al ' + r.endOn;
                    var filas  = [
                        ['Días laborables', s.daysWorkable], ['Días trabajados', s.daysWorked], ['Ausencias', s.daysAbsent],
                        ['Días incompletos', s.daysIncomplete], ['Días con tardanza', s.daysLate], ['Días feriados', s.daysHoliday],
                        ['Horas esperadas', s.hoursExpected], ['Horas trabajadas', s.hoursWorked], ['Minutos tarde', s.minutesLate],
                        ['Minutos de salida anticipada', s.minutesEarlyLeave], ['Horas no trabajadas', s.hoursMissing],
                        ['Costo por hora', s.hourCostMixed === true ? 'Varios costos. ' + textosCosto(r.employee).join('; ') : s.hourCost], ['Monto adeudado', s.amountOwed], ['Monto devengado por horas trabajadas', s.amountWorked],
                        ['Horas extra registradas', s.hoursExtraRaw], ['Horas extra sobre el tope (no se pagan)', s.hoursExtraOverCap],
                        ['Horas extra pagables', s.hoursExtra], ['Costo hora extra', s.extraCostMixed === true ? 'Varios costos' : s.extraHourCost], ['Monto horas extra', s.amountExtra],
                        ['Días con salida temprana', s.daysEarlyLeave], ['Días de permiso', s.daysLeave], ['Días de vacaciones', s.daysVacation],
                        ['Minutos fuera sin permiso', s.minutesOut], ['Minutos compensados', s.minutesCompensated], ['Horas de permiso con goce', s.hoursLeavePaid], ['Monto permiso con goce', s.amountLeavePaid],
                        ['Horas de permiso sin goce', s.hoursLeaveUnpaid], ['Monto permiso sin goce (no se paga)', s.amountLeaveUnpaid],
                        ['Total a pagar (trabajado + permiso con goce + extra)', s.amountTotal]
                    ];
                    var columnas = [['Concepto', function (f) { return f[0]; }], ['Valor', function (f) { return typeof f[1] === 'string' && f[1].indexOf('Varios costos') === 0 ? f[1] : aNumero(f[1]); }]];
                    this.exportar(function (XLSX, libro) {
                        XLSX.utils.book_append_sheet(libro, crearHoja(XLSX, titulo, columnas, filas), 'Resumen');
                    }, 'resumen_horas_' + (r.employee.code || r.employee.employeeID) + '_' + this.rango(r));
                },
                /* Todos: hoja Resumen (con TOTAL) + hoja Detalle por día de todos los colaboradores */
                exportarTodos: function () {
                    var r = this.resultadoTodos;
                    if (!r) { return; }
                    var lista  = this.colaboradoresOrdenados;
                    var t      = this.totales;
                    var total  = ['', 'TOTAL', '', '', t.daysWorkable, t.daysWorked, t.daysAbsent, t.hoursExpected, t.hoursWorked,
                                  t.hoursMissing, t.minutesLate, t.hoursExtra, t.cumplimiento, t.amountWorked, t.amountExtra, t.amountOwed,
                                  t.amountLeavePaid, t.amountTotal];
                    var rotulo = ' - Del ' + r.startOn + ' al ' + r.endOn;
                    /* El detalle repite código y nombre del colaborador en cada día */
                    var colsDetalle = [
                        ['Código',      function (f) { return f.c.employee.code || ''; }],
                        ['Colaborador', function (f) { return f.c.employee.name || ''; }]
                    ].concat(columnasDia(true).map(function (col) { return [col[0], function (f) { return col[1](f.d); }]; }));
                    var filasDetalle = [];
                    lista.forEach(function (c) { aLista(c.days).forEach(function (d) { filasDetalle.push({ c: c, d: d }); }); });

                    this.exportar(function (XLSX, libro) {
                        XLSX.utils.book_append_sheet(libro, crearHoja(XLSX, 'Resumen por colaborador' + rotulo, COLUMNAS_TODOS, lista, total), 'Resumen');
                        XLSX.utils.book_append_sheet(libro, crearHoja(XLSX, 'Detalle por día' + rotulo, colsDetalle, filasDetalle), 'Detalle por dia');
                    }, 'horas_todos_' + this.rango(r));
                },
                /* Todos: detalle por día de un colaborador */
                exportarDiasColaborador: function (c) {
                    var r = this.resultadoTodos;
                    if (!r || !c) { return; }
                    var titulo = 'Horas trabajadas - ' + (c.employee.code ? c.employee.code + ' - ' : '') + (c.employee.name || '') + ' - Del ' + r.startOn + ' al ' + r.endOn;
                    this.exportar(function (XLSX, libro) {
                        XLSX.utils.book_append_sheet(libro, crearHoja(XLSX, titulo, columnasDia(true), aLista(c.days)), nombreHoja(c.employee.name || 'Detalle'));
                    }, 'horas_' + (c.employee.code || c.employee.employeeID) + '_' + this.rango(r));
                },

                cumplimiento: function (s) {
                    return cumpleResumen(s || {});
                },
                claseCumple: function (pct) {
                    return pct >= 95 ? 'is-ok' : (pct >= 80 ? 'is-warn' : 'is-bad');
                },
                toggleDetalle: function (employeeID) {
                    this.abiertos[employeeID] = !this.abiertos[employeeID];
                },

                /* ---------------- Pestañas ---------------- */
                /* Al cambiar de pestaña los canvas se recrean, por eso se vuelven a dibujar los gráficos */
                cambiarTab: async function (tab) {
                    if (this.tab === tab) { return; }
                    destruirGrafico();
                    destruirGraficosTodos();
                    this.errorFiltro = '';
                    if (tab === 'todos') {
                        if (this.filtro.employeeID !== 'TODOS') { this.employeeUno = this.filtro.employeeID; }
                        this.tab               = 'todos';
                        this.filtro.employeeID = 'TODOS';
                    } else {
                        this.tab               = 'uno';
                        this.filtro.employeeID = this.employeeUno === 'TODOS' ? '' : (this.employeeUno || '');
                    }
                    await this.$nextTick();
                    if (this.tab === 'todos' && this.resultadoTodos) { this.dibujarGraficosTodos(); }
                    if (this.tab === 'uno' && this.resultado) { this.dibujarGrafico(); }
                },

                /* ---------------- Colaboradores ---------------- */
                buscarEmpleados: async function () {
                    var mia = ++secEmpleados;
                    this.buscandoEmpleados = true;
                    this.errorEmpleados    = '';
                    var json = await llamar('getEmployees', { search: String(this.textoBuscar || '').trim() });
                    if (mia !== secEmpleados) { return; }
                    this.buscandoEmpleados = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorEmpleados = json.message;
                        this.empleados      = [];
                        return;
                    }

                    /* Caso sin datos / con datos */
                    this.empleados = aLista(json.data);
                    var actual     = this.filtro.employeeID;
                    var existe     = actual === 'TODOS' || this.empleados.some(function (e) { return String(e.employeeID) === actual; });
                    if (!existe) {
                        /* Con un solo resultado se selecciona directo */
                        this.filtro.employeeID = this.empleados.length === 1 ? String(this.empleados[0].employeeID) : '';
                    }
                },

                /* ---------------- Consulta ---------------- */
                validarFiltro: function () {
                    var desde = this.filtro.startOn;
                    var hasta = this.filtro.endOn;
                    if (this.tab === 'uno' && (this.filtro.employeeID === '' || this.filtro.employeeID === 'TODOS')) {
                        return 'Seleccione el colaborador.';
                    }
                    if (!desde || !hasta) {
                        return 'Indique las fechas Desde y Hasta.';
                    }
                    if (desde > hasta) {
                        return 'La fecha Desde no puede ser posterior a la fecha Hasta.';
                    }
                    if (diasEntre(desde, hasta) + 1 > MAX_DIAS) {
                        return 'El rango máximo es de ' + MAX_DIAS + ' días.';
                    }
                    return '';
                },
                consultar: async function () {
                    this.errorFiltro = this.validarFiltro();
                    if (this.errorFiltro !== '') { return; }
                    if (this.tab === 'todos') { return this.consultarTodos(); }

                    var mia = ++secHoras;
                    destruirGrafico();
                    this.cargando      = true;
                    this.errorConsulta = '';
                    var json = await llamar('getHoras', {
                        employeeID: parseInt(this.filtro.employeeID, 10),
                        startOn:    this.filtro.startOn,
                        endOn:      this.filtro.endOn
                    });
                    if (mia !== secHoras) { return; }
                    this.cargando = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorConsulta = json.message;
                        this.resultado     = null;
                        return;
                    }

                    /* Caso sin datos */
                    var datos = (json.data && typeof json.data === 'object') ? json.data : null;
                    if (!datos || !datos.employee) {
                        this.errorConsulta = 'No se encontró información del colaborador para el rango seleccionado.';
                        this.resultado     = null;
                        return;
                    }

                    /* Caso con datos: se guardan las fechas consultadas para el encabezado */
                    this.resultado = {
                        employee: datos.employee,
                        summary:  datos.summary || {},
                        days:     marcarCambiosHorario(datos.employee, datos.days),
                        startOn:  this.filtro.startOn,
                        endOn:    this.filtro.endOn
                    };
                    await this.$nextTick();
                    if (mia !== secHoras) { return; }
                    this.dibujarGrafico();
                },

                /* Horas de todos los colaboradores activos en el rango */
                consultarTodos: async function () {
                    var mia = ++secTodos;
                    destruirGraficosTodos();
                    this.cargandoTodos = true;
                    this.errorTodos    = '';
                    var json = await llamar('getHorasTodos', {
                        startOn: this.filtro.startOn,
                        endOn:   this.filtro.endOn
                    });
                    if (mia !== secTodos) { return; }
                    this.cargandoTodos = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorTodos     = json.message;
                        this.resultadoTodos = null;
                        return;
                    }

                    /* Caso sin datos / con datos: la vista muestra el aviso si la lista viene vacía */
                    var datos = (json.data && typeof json.data === 'object') ? json.data : {};
                    this.abiertos       = {};
                    aLista(datos.employees).forEach(function (c) { c.days = marcarCambiosHorario(c.employee, c.days); });
                    this.resultadoTodos = {
                        employees: aLista(datos.employees),
                        truncated: datos.truncated === true,
                        startOn:   this.filtro.startOn,
                        endOn:     this.filtro.endOn
                    };
                    await this.$nextTick();
                    if (mia !== secTodos || this.tab !== 'todos') { return; }
                    this.dibujarGraficosTodos();
                },

                /* Donas (totales) y barras horizontales por colaborador: tiempo y dinero */
                dibujarGraficosTodos: async function () {
                    destruirGraficosTodos();
                    await this.$nextTick();
                    var r = this.$refs;
                    if (!this.hayGrafico || this.colaboradores.length === 0 || !r.barTiempo) { return; }

                    var t          = this.totales;
                    var lista      = this.colaboradoresOrdenados;
                    var nombres    = lista.map(function (c) { return c.employee.name || ('ID ' + c.employee.employeeID); });
                    var serie      = function (campo) { return lista.map(function (c) { return aNumero((c.summary || {})[campo]); }); };
                    var fmtHoras   = function (v) { return pv2Fmt(aNumero(v)) + ' h'; };
                    var fmtDinero  = function (v) { return pv2Fmt(aNumero(v)); };
                    /* hoursWorked ya es solo lo trabajado dentro del horario (la extra va aparte): trabajadas + perdidas = esperadas */
                    var trabajadasNormales = aNumero(t.hoursWorked);

                    var dona = function (canvas, etiquetas, valores, colores, formato) {
                        return new Chart(canvas.getContext('2d'), {
                            type: 'doughnut',
                            data: { labels: etiquetas, datasets: [{ data: valores, backgroundColor: colores, borderColor: '#fff', borderWidth: 3, hoverOffset: 10 }] },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '68%',
                                plugins: {
                                    legend: { position: 'bottom' },
                                    tooltip: {
                                        callbacks: {
                                            label: function (ctx) {
                                                var total = ctx.dataset.data.reduce(function (a, b) { return a + aNumero(b); }, 0);
                                                var pct   = total > 0 ? Math.round(aNumero(ctx.parsed) / total * 1000) / 10 : 0;
                                                return ctx.label + ': ' + formato(ctx.parsed) + ' (' + pct + '%)';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    };

                    var barras = function (canvas, datasets, formato, tituloEje) {
                        return new Chart(canvas.getContext('2d'), {
                            type: 'bar',
                            data: { labels: nombres, datasets: datasets },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: {
                                    legend: { position: 'top' },
                                    tooltip: { callbacks: { label: function (ctx) { return ctx.dataset.label + ': ' + formato(ctx.parsed.x); } } }
                                },
                                scales: {
                                    x: { beginAtZero: true, stacked: true, title: { display: true, text: tituloEje } },
                                    y: { stacked: true, ticks: { autoSkip: false } }
                                }
                            }
                        });
                    };

                    try {
                        graficosTodos.push(dona(r.donaTiempo,
                            ['Trabajadas en horario', 'Perdidas', 'Extra pagables'],
                            [trabajadasNormales, aNumero(t.hoursMissing), aNumero(t.hoursExtra)],
                            [COLOR_TRABAJADO, COLOR_PERDIDO, COLOR_EXTRA], fmtHoras));
                        graficosTodos.push(dona(r.donaDinero,
                            ['Devengado', 'Adeudado', 'Horas extra'],
                            [aNumero(t.amountWorked), aNumero(t.amountOwed), aNumero(t.amountExtra)],
                            [COLOR_TRABAJADO, COLOR_PERDIDO, COLOR_EXTRA], fmtDinero));
                        graficosTodos.push(barras(r.barTiempo, [
                            { label: 'Horas trabajadas', data: serie('hoursWorked'),  backgroundColor: COLOR_TRABAJADO, borderRadius: 4 },
                            { label: 'Horas perdidas',   data: serie('hoursMissing'), backgroundColor: COLOR_PERDIDO,   borderRadius: 4 },
                            { label: 'Horas extra pag.', data: serie('hoursExtra'),   backgroundColor: COLOR_EXTRA,     borderRadius: 4 }
                        ], fmtHoras, 'Horas'));
                        graficosTodos.push(barras(r.barDinero, [
                            { label: 'Devengado',   data: serie('amountWorked'), backgroundColor: COLOR_TRABAJADO, borderRadius: 4 },
                            { label: 'Adeudado',    data: serie('amountOwed'),   backgroundColor: COLOR_PERDIDO,   borderRadius: 4 },
                            { label: 'Horas extra', data: serie('amountExtra'),  backgroundColor: COLOR_EXTRA,     borderRadius: 4 }
                        ], fmtDinero, 'Monto'));
                    } catch (ex) {
                        console.error(ex);
                        destruirGraficosTodos();
                    }
                },

                /* ---------------- Gráfico ---------------- */
                /* Barras: horas trabajadas vs esperadas por día; línea: minutos tarde en el eje derecho */
                dibujarGrafico: function () {
                    destruirGrafico();
                    if (!this.hayGrafico || this.dias.length === 0 || !this.$refs.grafico) { return; }

                    var etiquetas  = [];
                    var trabajadas = [];
                    var esperadas  = [];
                    var tarde      = [];
                    this.dias.forEach(function (dia) {
                        var fecha = String(dia.date || '');
                        etiquetas.push((dia.dayName ? String(dia.dayName).substring(0, 3) + ' ' : '') + fecha.substring(8, 10) + '/' + fecha.substring(5, 7));
                        trabajadas.push(aNumero(dia.hoursWorked));
                        esperadas.push(aNumero(dia.hoursExpected));
                        tarde.push(aNumero(dia.minutesLate));
                    });

                    try {
                        grafico = new Chart(this.$refs.grafico.getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels: etiquetas,
                                datasets: [
                                    { type: 'bar',  label: 'Horas trabajadas', data: trabajadas, backgroundColor: 'rgba(57, 73, 171, .85)', borderRadius: 4, yAxisID: 'y', order: 2 },
                                    { type: 'bar',  label: 'Horas esperadas',  data: esperadas,  backgroundColor: 'rgba(148, 163, 184, .55)', borderRadius: 4, yAxisID: 'y', order: 3 },
                                    { type: 'line', label: 'Minutos tarde',    data: tarde,      borderColor: '#d97706', backgroundColor: '#d97706', tension: .25, pointRadius: 3, yAxisID: 'y1', order: 1 }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: {
                                    legend: { position: 'bottom' },
                                    tooltip: {
                                        callbacks: {
                                            label: function (ctx) {
                                                var valor = aNumero(ctx.parsed.y);
                                                return ctx.dataset.yAxisID === 'y1'
                                                    ? ctx.dataset.label + ': ' + Math.round(valor).toLocaleString('en-US') + ' min'
                                                    : ctx.dataset.label + ': ' + pv2Fmt(valor) + ' h';
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    y:  { beginAtZero: true, position: 'left',  title: { display: true, text: 'Horas' } },
                                    y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Minutos tarde' }, grid: { drawOnChartArea: false } }
                                }
                            }
                        });
                    } catch (ex) {
                        console.error(ex);
                        grafico = null;
                    }
                }
            },
            mounted: function () {
                document.getElementById('app').style.visibility = 'visible';
                /* Lista inicial de colaboradores (sin texto de búsqueda) */
                this.buscarEmpleados();
            },
            beforeUnmount: function () {
                destruirGrafico();
                destruirGraficosTodos();
            }
        }).mount('#app');
    }

    /* Después del $(function) de theme-genyx/js/app.js, que ya aplicó Uniform a los controles existentes */
    $(function () {
        if (typeof Vue === 'undefined') {
            var contenedor = document.getElementById('app');
            contenedor.style.visibility = 'visible';
            contenedor.textContent = 'No se pudo cargar la pantalla. Verifique su conexión a internet y recargue la página.';
            return;
        }
        montar();
    });
}());
</script>
