<?php
    // Mes inicial que envía el controlador (Y-m); si no es válido se usa el mes actual
    $mesInicial = (isset($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month)) ? (string) $month : date('Y-m');
?>
<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/js/chartjs/chart.umd.min.js"></script>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
(function () {
    'use strict';

    var URL_BASE    = '<?php echo base_url(); ?>/app_planilla_dashboards/';
    var MES_INICIAL = <?php echo json_encode($mesInicial); ?>;
    var REGEX_MES   = /^\d{4}-(0[1-9]|1[0-2])$/;

    var MENSAJE_SESION = 'El servidor no respondió como se esperaba. Es posible que su sesión haya vencido: recargue la página e inicie sesión.';
    var MENSAJE_RED    = 'Error de conexión con el servidor. Verifique su red e intente de nuevo.';
    var MENSAJE_FALLA  = 'No se pudo completar la operación.';

    var NOMBRES_MES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    /* Paleta de la pantalla (misma familia que posme v2) */
    var COLOR = {
        tarde:     'rgba(217, 119, 6, .85)',
        temprano:  'rgba(211, 47, 47, .80)',
        extra:     'rgba(46, 125, 50, .80)',
        extraLin:  '#1b5e20',
        aprobado:  'rgba(21, 101, 192, .85)',
        pendiente: 'rgba(245, 158, 11, .85)',
        vacacion:  'rgba(106, 27, 154, .75)',
        solicitud: '#37474f',
        trabajado: '#3949ab',
        esperado:  '#94a3b8',
        presente:  'rgba(46, 125, 50, .80)',
        ausente:   'rgba(211, 47, 47, .80)',
        tasa:      '#3949ab'
    };
    var COLORES_DONA = ['#3949ab', '#00897b', '#f59e0b', '#c62828', '#6a1b9a', '#1565c0', '#2e7d32', '#ef6c00', '#455a64', '#ad1457'];

    /* Contador para descartar respuestas viejas: solo vale la de la última petición */
    var secDashboard = 0;
    var secDetalle   = 0;

    /* Números de la tabla por día que abren el modal: clave del día => título */
    var TITULOS_DETALLE = {
        absent:     'Ausentes',
        incomplete: 'Asistencia incompleta',
        late:       'Llegadas tarde',
        earlyLeave: 'Salidas tempranas'
    };

    /* Los gráficos viven fuera de Vue para que el proxy reactivo no envuelva las instancias de Chart.js */
    var graficos = [];

    /**
     * POST JSON al controlador. Nunca lanza excepción: cualquier falla (red, HTML por sesión
     * vencida, JSON inválido) vuelve como {error:true, message}.
     *
     * @param {string} metodo Método de app_planilla_dashboards.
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

    function esNulo(valor) {
        return valor === null || valor === undefined || valor === '';
    }

    /* Valor para las series: null se respeta (días futuros sin asistencia = hueco en el gráfico) */
    function aSerie(valor) {
        return esNulo(valor) ? null : aNumero(valor);
    }

    function aLista(valor) {
        return Array.isArray(valor) ? valor : [];
    }

    function entero(valor) {
        return Math.round(aNumero(valor)).toLocaleString('en-US');
    }

    function destruirGraficos() {
        graficos.forEach(function (g) {
            try { g.destroy(); } catch (ex) { console.info('destruirGraficos', ex); }
        });
        graficos = [];
    }

    /* Etiqueta corta del eje X: 'Lun 01' */
    function etiquetaDia(dia) {
        var numeroDia = aNumero(dia.dayNumber) || aNumero(String(dia.date || '').substring(8, 10));
        var nombre    = dia.dayName ? String(dia.dayName).substring(0, 3) + ' ' : '';
        return nombre + (numeroDia < 10 ? '0' : '') + numeroDia;
    }

    /* Opciones comunes de los gráficos por día; ejes adicionales se agregan en cada uno */
    function opcionesBase(formatoTooltip, escalas) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 14 } },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            if (ctx.parsed.y === null || ctx.parsed.y === undefined) { return ctx.dataset.label + ': sin datos'; }
                            return ctx.dataset.label + ': ' + formatoTooltip(ctx);
                        }
                    }
                }
            },
            scales: escalas
        };
    }

    /* Texto con horas 'hh:mm A.M.' / 'hh:mm P.M.': muestra cada A.M. / P.M. como etiqueta de color (.pm-ampm),
       igual que la pantalla de Horas */
    var ComponenteHora = {
        props: ['texto'],
        computed: {
            partes: function () {
                return String(this.texto || '').split(/ (A\.M\.|P\.M\.)/);
            }
        },
        template: '<span><template v-for="(parte, i) in partes" :key="i">'
            + '<span v-if="i % 2 === 1" class="pm-ampm" :class="parte === \'A.M.\' ? \'is-am\' : \'is-pm\'">{{ parte }}</span>'
            + '<template v-else>{{ parte }}</template>'
            + '</template></span>'
    };

    /* 'yyyy-MM-dd HH:mm' -> 'yyyy-MM-dd hh:mm A.M.' */
    function fechaHora12(valor) {
        return String(valor || '').replace(/ (\d{2}):(\d{2})$/, function (todo, h, m) {
            var hora = parseInt(h, 10);
            var h12  = hora % 12 === 0 ? 12 : hora % 12;
            return ' ' + (h12 < 10 ? '0' : '') + h12 + ':' + m + (hora < 12 ? ' A.M.' : ' P.M.');
        });
    }

    function montar() {
        Vue.createApp({
            template: '#pdbTemplate',
            components: { 'pdb-hora': ComponenteHora },
            data: function () {
                return {
                    /* Filtro */
                    mes:           MES_INICIAL,
                    errorFiltro:   '',

                    /* Consulta */
                    cargando:      false,
                    errorConsulta: '',
                    sinDatos:      false,
                    resultado:     null,
                    mesConsultado: '',
                    hayGrafico:    typeof Chart !== 'undefined',
                    verDetalle:    typeof Chart === 'undefined',

                    /* Modal: quiénes forman un número del día y por qué */
                    detalle:       { fecha: '', tipo: '', titulo: '', dia: '', conMinutos: false, cargando: false, error: '', filas: [], truncado: false }
                };
            },
            computed: {
                periodo: function () {
                    return (this.resultado && this.resultado.period) ? this.resultado.period : {};
                },
                kpis: function () {
                    return (this.resultado && this.resultado.kpis) ? this.resultado.kpis : {};
                },
                dias: function () {
                    return this.resultado ? aLista(this.resultado.days) : [];
                },
                tiposPermiso: function () {
                    return this.resultado ? aLista(this.resultado.leavesByType).filter(function (t) { return aNumero(t.count) > 0; }) : [];
                },
                topTarde: function () {
                    return this.resultado ? aLista(this.resultado.topLate).slice(0, 10) : [];
                },
                topAusentes: function () {
                    return this.resultado ? aLista(this.resultado.topAbsent).slice(0, 10) : [];
                },
                alertas: function () {
                    return (this.resultado && this.resultado.alerts) ? this.resultado.alerts : {};
                },
                sinHorario: function () {
                    return aLista(this.alertas.withoutSchedule);
                },
                /* Se listan hasta 20 nombres para no saturar la alerta */
                sinHorarioVisibles: function () {
                    return this.sinHorario.slice(0, 20);
                },
                hayFuturos: function () {
                    return this.dias.some(function (d) { return d.isFuture === true; });
                },
                /* 'Diciembre 2026' a partir del mes consultado */
                nombreMes: function () {
                    var mes = this.periodo.month || this.mesConsultado;
                    if (!REGEX_MES.test(String(mes || ''))) { return mes || ''; }
                    var partes = String(mes).split('-');
                    return NOMBRES_MES[parseInt(partes[1], 10) - 1] + ' ' + partes[0];
                },
                textoSinDatos: function () {
                    return this.sinDatos
                        ? 'No hay información de planilla para el mes seleccionado.'
                        : 'Elija el mes y presione Actualizar para ver los indicadores.';
                }
            },
            methods: {
                /* ---------------- Utilidades de presentación ---------------- */
                numero: function (valor) {
                    return aNumero(valor);
                },
                esNulo: function (valor) {
                    return esNulo(valor);
                },
                /* Cantidades con decimales en formato 1,000.00 */
                fmt: function (valor) {
                    return pv2Fmt(aNumero(valor));
                },
                fmtONulo: function (valor) {
                    return esNulo(valor) ? '—' : pv2Fmt(aNumero(valor));
                },
                horas: function (valor) {
                    return pv2Fmt(aNumero(valor)) + ' h';
                },
                /* Enteros con separador de miles (1,000) */
                entero: function (valor) {
                    return entero(valor);
                },
                enteroONulo: function (valor) {
                    return esNulo(valor) ? '—' : entero(valor);
                },
                /* Minutos expresados en h:mm (95 -> 1:35) */
                hm: function (minutos) {
                    var total = Math.max(0, Math.round(aNumero(minutos)));
                    var h     = Math.floor(total / 60);
                    var m     = total % 60;
                    return h.toLocaleString('en-US') + ':' + (m < 10 ? '0' : '') + m;
                },
                /* Color del KPI de porcentaje: >= 95 verde, >= 85 advertencia, menor rojo */
                claseTasa: function (valor) {
                    var n = aNumero(valor);
                    if (n >= 95) { return 'k-ok'; }
                    if (n >= 85) { return 'k-warn'; }
                    return 'is-negative';
                },

                /* ---------------- Consulta ---------------- */
                /* Valida el mes (AAAA-MM); en navegadores sin input month el campo queda como texto */
                validarMes: function () {
                    var mes = String(this.mes || '').trim();
                    if (mes === '') {
                        return 'Indique el mes a consultar.';
                    }
                    if (!REGEX_MES.test(mes)) {
                        return 'El mes debe tener el formato AAAA-MM, por ejemplo 2026-12.';
                    }
                    return '';
                },

                consultar: async function () {
                    this.errorFiltro = this.validarMes();
                    if (this.errorFiltro) { return; }

                    var mia = ++secDashboard;
                    var mes = String(this.mes).trim();
                    destruirGraficos();
                    this.cargando      = true;
                    this.errorConsulta = '';
                    this.sinDatos      = false;

                    var json = await llamar('getDashboard', { month: mes });
                    /* Una consulta más nueva ya está en curso: se descarta esta respuesta */
                    if (mia !== secDashboard) { return; }
                    this.cargando = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorConsulta = json.message || MENSAJE_FALLA;
                        this.resultado     = null;
                        return;
                    }

                    /* Caso sin datos */
                    var datos = (json.data && typeof json.data === 'object') ? json.data : null;
                    if (!datos || !datos.kpis) {
                        this.sinDatos  = true;
                        this.resultado = null;
                        return;
                    }

                    /* Caso con datos */
                    this.mesConsultado = mes;
                    this.resultado     = {
                        period:       datos.period || {},
                        kpis:         datos.kpis || {},
                        days:         aLista(datos.days),
                        leavesByType: aLista(datos.leavesByType),
                        topLate:      aLista(datos.topLate),
                        topAbsent:    aLista(datos.topAbsent),
                        alerts:       datos.alerts || {},
                        truncated:    datos.truncated === true
                    };
                    await this.$nextTick();
                    if (mia !== secDashboard) { return; }
                    this.dibujarGraficos();
                },

                /* ---------------- Detalle de un número del día ---------------- */
                /* Rango del permiso; los de días completos (00:00 a 00:00) se muestran sin hora */
                rangoPermiso: function (p) {
                    var inicio = String(p.startOn || '');
                    var fin    = String(p.endOn || '');
                    if (/ 00:00$/.test(inicio) && / 00:00$/.test(fin)) {
                        return 'Del ' + inicio.substring(0, 10) + ' al ' + fin.substring(0, 10);
                    }
                    return 'Del ' + fechaHora12(inicio) + ' al ' + fechaHora12(fin);
                },

                abrirDetalle: function (dia, tipo) {
                    this.detalle = {
                        fecha:      dia.date,
                        tipo:       tipo,
                        titulo:     TITULOS_DETALLE[tipo] || '',
                        dia:        (dia.dayName ? dia.dayName + ' ' : '') + dia.date,
                        conMinutos: tipo === 'late' || tipo === 'earlyLeave',
                        cargando:   false,
                        error:      '',
                        filas:      [],
                        truncado:   false
                    };
                    $('#pdbModalDetalle').modal('show');
                    this.cargarDetalle();
                },

                cargarDetalle: async function () {
                    var mia = ++secDetalle;
                    this.detalle.cargando = true;
                    this.detalle.error    = '';

                    var json = await llamar('getDayDetail', { date: this.detalle.fecha, type: this.detalle.tipo });
                    /* Ya se abrió otro número: se descarta esta respuesta */
                    if (mia !== secDetalle) { return; }
                    this.detalle.cargando = false;

                    if (json.error === true) {
                        this.detalle.error = json.message || MENSAJE_FALLA;
                        return;
                    }
                    var datos = (json.data && typeof json.data === 'object') ? json.data : {};
                    this.detalle.filas = aLista(datos.rows).map(function (f) {
                        return Object.assign({}, f, {
                            shift:   aLista(f.shift),
                            marks:   aLista(f.marks),
                            reasons: aLista(f.reasons),
                            leaves:  aLista(f.leaves)
                        });
                    });
                    this.detalle.truncado = datos.truncated === true;
                },

                /* ---------------- Gráficos ---------------- */
                dibujarGraficos: function () {
                    destruirGraficos();
                    var r = this.$refs;
                    if (!this.hayGrafico || this.dias.length === 0 || !r.gTarde) { return; }

                    var dias      = this.dias;
                    var etiquetas = dias.map(etiquetaDia);
                    var serie     = function (campo) { return dias.map(function (d) { return aSerie(d[campo]); }); };
                    var fmtEntero = function (ctx) { return entero(ctx.parsed.y); };
                    var ejeConteo = function (titulo, apilado) {
                        return { beginAtZero: true, stacked: apilado === true, position: 'left', ticks: { precision: 0 }, title: { display: true, text: titulo } };
                    };
                    var ejeX      = function (apilado) {
                        return { stacked: apilado === true, ticks: { autoSkip: true, maxRotation: 0 } };
                    };
                    var crear     = function (canvas, config) {
                        if (!canvas) { return; }
                        graficos.push(new Chart(canvas.getContext('2d'), config));
                    };

                    try {
                        /* (a) Personas que llegan tarde vs. personas que salen temprano */
                        crear(r.gTarde, {
                            type: 'bar',
                            data: {
                                labels: etiquetas,
                                datasets: [
                                    { label: 'Llegaron tarde',   data: serie('late'),       backgroundColor: COLOR.tarde,    borderRadius: 4 },
                                    { label: 'Salieron temprano', data: serie('earlyLeave'), backgroundColor: COLOR.temprano, borderRadius: 4 }
                                ]
                            },
                            options: opcionesBase(function (ctx) { return entero(ctx.parsed.y) + ' persona(s)'; }, {
                                x: ejeX(false),
                                y: ejeConteo('Personas')
                            })
                        });

                        /* (b) Personas con horas extra (barras) y total de horas extra (línea, eje derecho) */
                        crear(r.gExtra, {
                            type: 'bar',
                            data: {
                                labels: etiquetas,
                                datasets: [
                                    { type: 'bar',  label: 'Personas con extra', data: serie('withOvertime'),  backgroundColor: COLOR.extra, borderRadius: 4, yAxisID: 'y',  order: 2 },
                                    { type: 'line', label: 'Horas extra',        data: serie('overtimeHours'), borderColor: COLOR.extraLin, backgroundColor: COLOR.extraLin, tension: .25, pointRadius: 3, spanGaps: false, yAxisID: 'y1', order: 1 }
                                ]
                            },
                            options: opcionesBase(function (ctx) {
                                return ctx.dataset.yAxisID === 'y1' ? pv2Fmt(ctx.parsed.y) + ' h' : entero(ctx.parsed.y) + ' persona(s)';
                            }, {
                                x:  ejeX(false),
                                y:  ejeConteo('Personas'),
                                y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Horas' }, grid: { drawOnChartArea: false } }
                            })
                        });

                        /* (c) Permisos por día: aprobados / pendientes / vacaciones apilados; solicitudes como línea en su propia pila */
                        crear(r.gPermisos, {
                            type: 'bar',
                            data: {
                                labels: etiquetas,
                                datasets: [
                                    { type: 'bar',  label: 'Permiso aprobado',  data: serie('leaveApproved'), backgroundColor: COLOR.aprobado,  stack: 'permisos', order: 2 },
                                    { type: 'bar',  label: 'Permiso pendiente', data: serie('leavePending'),  backgroundColor: COLOR.pendiente, stack: 'permisos', order: 2 },
                                    { type: 'bar',  label: 'Vacaciones',        data: serie('vacation'),      backgroundColor: COLOR.vacacion,  stack: 'permisos', order: 2 },
                                    { type: 'line', label: 'Solicitudes registradas', data: serie('leaveRequests'), borderColor: COLOR.solicitud, backgroundColor: COLOR.solicitud, tension: .25, pointRadius: 3, stack: 'solicitudes', order: 1 }
                                ]
                            },
                            options: opcionesBase(fmtEntero, {
                                x: ejeX(true),
                                y: ejeConteo('Personas / solicitudes', true)
                            })
                        });

                        /* (c) Dona de permisos por tipo */
                        if (r.gTipos && this.tiposPermiso.length > 0) {
                            var tipos = this.tiposPermiso;
                            crear(r.gTipos, {
                                type: 'doughnut',
                                data: {
                                    labels: tipos.map(function (t) { return t.name || 'Sin tipo'; }),
                                    datasets: [{
                                        data: tipos.map(function (t) { return aNumero(t.count); }),
                                        backgroundColor: tipos.map(function (t, i) { return COLORES_DONA[i % COLORES_DONA.length]; }),
                                        borderColor: '#fff',
                                        borderWidth: 3,
                                        hoverOffset: 8
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    cutout: '62%',
                                    plugins: {
                                        legend: { position: 'bottom', labels: { boxWidth: 14 } },
                                        tooltip: {
                                            callbacks: {
                                                label: function (ctx) {
                                                    var total = ctx.dataset.data.reduce(function (a, b) { return a + aNumero(b); }, 0);
                                                    var pct   = total > 0 ? aNumero(ctx.parsed) / total * 100 : 0;
                                                    return ctx.label + ': ' + entero(ctx.parsed) + ' (' + pv2Fmt(pct) + ' %)';
                                                }
                                            }
                                        }
                                    }
                                }
                            });
                        }

                        /* (d) Horas trabajadas promedio vs. esperadas promedio; los huecos (días futuros) se unen */
                        crear(r.gHoras, {
                            type: 'line',
                            data: {
                                labels: etiquetas,
                                datasets: [
                                    { label: 'Trabajadas promedio', data: serie('avgHoursWorked'),   borderColor: COLOR.trabajado, backgroundColor: 'rgba(57, 73, 171, .12)', fill: true, tension: .25, pointRadius: 3, spanGaps: true },
                                    { label: 'Esperadas promedio',  data: serie('avgHoursExpected'), borderColor: COLOR.esperado,  backgroundColor: COLOR.esperado, borderDash: [6, 4], tension: .25, pointRadius: 2, spanGaps: true }
                                ]
                            },
                            options: opcionesBase(function (ctx) { return pv2Fmt(ctx.parsed.y) + ' h'; }, {
                                x: ejeX(false),
                                y: { beginAtZero: true, title: { display: true, text: 'Horas por persona' } }
                            })
                        });

                        /* (e) Presentes / ausentes apilados y % de asistencia en el eje derecho */
                        crear(r.gAsistencia, {
                            type: 'bar',
                            data: {
                                labels: etiquetas,
                                datasets: [
                                    { type: 'bar',  label: 'Presentes',    data: serie('present'),        backgroundColor: COLOR.presente, stack: 'asistencia', yAxisID: 'y', order: 2 },
                                    { type: 'bar',  label: 'Ausentes',     data: serie('absent'),         backgroundColor: COLOR.ausente,  stack: 'asistencia', yAxisID: 'y', order: 2 },
                                    { type: 'line', label: '% Asistencia', data: serie('attendanceRate'), borderColor: COLOR.tasa, backgroundColor: COLOR.tasa, tension: .25, pointRadius: 3, yAxisID: 'y1', order: 1 }
                                ]
                            },
                            options: opcionesBase(function (ctx) {
                                return ctx.dataset.yAxisID === 'y1' ? pv2Fmt(ctx.parsed.y) + ' %' : entero(ctx.parsed.y) + ' persona(s)';
                            }, {
                                x:  ejeX(true),
                                y:  ejeConteo('Personas', true),
                                y1: { beginAtZero: true, suggestedMax: 100, position: 'right', title: { display: true, text: '% Asistencia' }, grid: { drawOnChartArea: false } }
                            })
                        });
                    } catch (ex) {
                        console.error(ex);
                        destruirGraficos();
                        /* Si Chart.js falla al dibujar, se muestra la tabla por día como respaldo */
                        this.hayGrafico = false;
                        this.verDetalle = true;
                    }
                }
            },
            mounted: function () {
                document.getElementById('app').style.visibility = 'visible';
                /* Carga inicial con el mes que envía el controlador */
                this.consultar();
            },
            beforeUnmount: function () {
                destruirGraficos();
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
