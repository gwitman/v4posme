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
    var TEXTOS_ESTADO  = { COMPLETO: 'Completo', TARDE: 'Tarde', INCOMPLETO: 'Incompleto', AUSENTE: 'Ausente', LIBRE: 'Libre', FUTURO: 'Futuro', SIN_HORARIO: 'Sin horario', FERIADO: 'Feriado' };
    var CLASES_ESTADO  = { COMPLETO: 'is-ok', TARDE: 'is-warn', INCOMPLETO: 'is-orange', AUSENTE: 'is-bad', LIBRE: '', FUTURO: 'is-info', SIN_HORARIO: '', FERIADO: 'is-holiday' };
    /* Origen del horario que devuelve getHoras en employee.schedule.source */
    var TEXTOS_ORIGEN  = { EMPLOYEE: 'Horario propio', DEPARTMENT: 'Departamento', GENERAL: 'General de la empresa' };
    var CLASES_ORIGEN  = { EMPLOYEE: 'is-source-own', DEPARTMENT: 'is-source-dep', GENERAL: 'is-source-gen' };

    /* Contadores para descartar respuestas viejas: solo vale la de la última petición */
    var secEmpleados = 0;
    var secHoras     = 0;

    /* El gráfico vive fuera de Vue para que el proxy reactivo no envuelva la instancia de Chart.js */
    var grafico      = null;
    var temporizador = null;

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
                    hayGrafico:        typeof Chart !== 'undefined'
                };
            },
            computed: {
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
                    var existe     = this.empleados.some(function (e) { return String(e.employeeID) === actual; });
                    if (!existe) {
                        /* Con un solo resultado se selecciona directo */
                        this.filtro.employeeID = this.empleados.length === 1 ? String(this.empleados[0].employeeID) : '';
                    }
                },

                /* ---------------- Consulta ---------------- */
                validarFiltro: function () {
                    var desde = this.filtro.startOn;
                    var hasta = this.filtro.endOn;
                    if (this.filtro.employeeID === '') {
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
                        days:     aLista(datos.days),
                        startOn:  this.filtro.startOn,
                        endOn:    this.filtro.endOn
                    };
                    await this.$nextTick();
                    if (mia !== secHoras) { return; }
                    this.dibujarGrafico();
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
