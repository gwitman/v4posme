<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
(function () {
    'use strict';

    var URL_BASE     = '<?php echo base_url(); ?>/app_rrhh_horario/';
    var HOY          = '<?php echo date('Y-m-d'); ?>';
    var ANIO_ACTUAL  = <?php echo (int)date('Y'); ?>;
    var ANIO_INICIAL = <?php echo (isset($year) && (int)$year > 0) ? (int)$year : (int)date('Y'); ?>;
    var SIMBOLO      = <?php echo json_encode(isset($currencySymbol) ? (string)$currencySymbol : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    var MENSAJE_SESION = 'El servidor no respondió como se esperaba. Es posible que su sesión haya vencido: recargue la página e inicie sesión.';
    var MENSAJE_RED    = 'Error de conexión con el servidor. Verifique su red e intente de nuevo.';
    var MENSAJE_FALLA  = 'No se pudo completar la operación.';

    var DIAS         = [
        { n: 1, corto: 'Lun' }, { n: 2, corto: 'Mar' }, { n: 3, corto: 'Mié' }, { n: 4, corto: 'Jue' },
        { n: 5, corto: 'Vie' }, { n: 6, corto: 'Sáb' }, { n: 7, corto: 'Dom' }
    ];
    var CABECERA     = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];
    var NOMBRES_MES  = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    var NOMBRES_DOW  = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    var RE_HORA      = /^([01]\d|2[0-3]):[0-5]\d$/;
    var RE_FECHA     = /^\d{4}-\d{2}-\d{2}$/;
    var NOMBRE_GENERAL = 'GENERAL (toda la empresa)';

    /* Contadores para descartar respuestas viejas: solo vale la de la última petición */
    var secCarga    = 0;
    var secFeriados = 0;

    /**
     * POST JSON al controlador. Nunca lanza excepción: cualquier falla (red, HTML por sesión
     * vencida, JSON inválido) vuelve como {error:true, message}.
     *
     * @param {string} metodo Método de app_rrhh_horario.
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

    function escaparHtml(texto) {
        return String(texto === null || texto === undefined ? '' : texto)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    /* Avisos del tema (nunca alert nativo) */
    function notificar(mensaje, tipo) {
        if (typeof fnShowNotification === 'function') {
            fnShowNotification(escaparHtml(mensaje), tipo);
        }
    }

    /* Número puro desde texto con comas, vacío o número; nunca NaN */
    function aNumero(valor) {
        return pv2Num(valor);
    }

    function aLista(valor) {
        return Array.isArray(valor) ? valor : [];
    }

    function esUno(valor) {
        return valor === true || valor === 1 || valor === '1';
    }

    function clonar(objeto) {
        return JSON.parse(JSON.stringify(objeto));
    }

    function sinAcentos(texto) {
        var t = String(texto || '').toLowerCase();
        return t.normalize ? t.normalize('NFD').replace(/[̀-ͯ]/g, '') : t;
    }

    /* 'HH:MM:SS' o 'HH:MM' -> 'HH:MM' */
    function hhmm(valor) {
        return String(valor || '').substring(0, 5);
    }

    /* 'HH:MM' -> minutos del día; -1 si no es válida */
    function minutos(hora) {
        if (!RE_HORA.test(String(hora || ''))) { return -1; }
        var p = hora.split(':');
        return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
    }

    /* Fecha 'YYYY-MM-DD' -> Date local (sin desfase de zona horaria) */
    function aFecha(texto) {
        var p = String(texto || '').split('-');
        return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
    }

    function dos(n) {
        return (n < 10 ? '0' : '') + n;
    }

    /* Formulario editable de una tarjeta: desde el SCHEDULE del servidor o con valores sugeridos */
    function formDesde(s) {
        if (!s) {
            return {
                startTime: '08:00', endTime: '17:00', lunchMinutes: 60, toleranceInMinutes: 0, toleranceOutMinutes: 0,
                maxExtraHoursWeek: 0, extraHourCost: '0.00', extraHourFactor: 2,
                hours: { 1: 8, 2: 8, 3: 8, 4: 8, 5: 8, 6: 0, 7: 0 }
            };
        }
        var porDia = (s.hoursByDay && typeof s.hoursByDay === 'object') ? s.hoursByDay : {};
        var horas  = {};
        DIAS.forEach(function (d) { horas[d.n] = aNumero(porDia[d.n] !== undefined ? porDia[d.n] : porDia[String(d.n)]); });
        return {
            startTime:           hhmm(s.startTime),
            endTime:             hhmm(s.endTime),
            lunchMinutes:        aNumero(s.lunchMinutes),
            toleranceInMinutes:  aNumero(s.toleranceInMinutes),
            toleranceOutMinutes: aNumero(s.toleranceOutMinutes),
            maxExtraHoursWeek:   aNumero(s.maxExtraHoursWeek),
            extraHourCost:       pv2Fmt(s.extraHourCost),
            extraHourFactor:     (s.extraHourFactor === null || s.extraHourFactor === undefined || s.extraHourFactor === '') ? 2 : aNumero(s.extraHourFactor),
            hours:               horas
        };
    }

    /* Firma comparable del formulario (números puros) para detectar cambios sin guardar */
    function firmaForm(f) {
        return JSON.stringify([
            String(f.startTime || ''), String(f.endTime || ''),
            aNumero(f.lunchMinutes), aNumero(f.toleranceInMinutes), aNumero(f.toleranceOutMinutes),
            aNumero(f.maxExtraHoursWeek), aNumero(f.extraHourCost), aNumero(f.extraHourFactor),
            DIAS.map(function (d) { return aNumero(f.hours[d.n]); })
        ]);
    }

    function crearTarjeta(dep) {
        var s    = (dep && dep.schedule && typeof dep.schedule === 'object') ? dep.schedule : null;
        var form = formDesde(s);
        var id   = aNumero(dep.departamentID);
        return {
            departamentID:        id,
            name:                 dep.name || (id === 0 ? NOMBRE_GENERAL : ('Departamento ' + id)),
            employeeCount:        aNumero(dep.employeeCount),
            scheduleDepartmentID: s ? aNumero(s.scheduleDepartmentID) : 0,
            configurando:         s !== null,
            form:                 form,
            base:                 clonar(form),
            firma:                firmaForm(form),
            guardando:            false,
            error:                '',
            errores:              {},
            confirmandoBaja:      false
        };
    }

    /* Entero de 0 a 240 (vacío = 0) */
    function enteroValido(valor, maximo) {
        var t = String(valor === null || valor === undefined ? '' : valor).trim();
        if (t === '') { return true; }
        return /^\d+$/.test(t) && parseInt(t, 10) <= maximo;
    }

    /* Decimal >= 0 (vacío = 0); admite comas de miles */
    function decimalValido(valor) {
        var t = String(valor === null || valor === undefined ? '' : valor).replace(/,/g, '').trim();
        if (t === '') { return true; }
        return /^\d*\.?\d*$/.test(t) && t !== '.';
    }

    function montar() {
        var app = Vue.createApp({
            template: '#rhrTemplate',
            data: function () {
                return {
                    HOY:              HOY,
                    DIAS:             DIAS,
                    CABECERA:         CABECERA,

                    anio:             ANIO_INICIAL,
                    aniosServidor:    [],
                    simbolo:          SIMBOLO,
                    conteos:          { schedules: 0, holidays: 0 },
                    tarjetas:         [],
                    cargando:         false,
                    errorCarga:       '',
                    pestana:          'horarios',
                    textoDepto:       '',
                    soloSinHorario:   false,

                    /* Feriados (alcance por departamento del país: tb_employee.stateID; 0 = nacional) */
                    estados:            [],
                    filtroEstado:       '',
                    feriados:           [],
                    cargandoFeriados:   false,
                    errorFeriados:      '',
                    confirmarFeriadoID: 0,
                    eliminandoFeriado:  false,
                    formFeriado:        { holidayID: 0, date: '', name: '', isFixedDate: true, stateID: '0', stateName: '', alcance: 'NACIONAL', seleccion: {} },
                    errorFormFeriado:   '',
                    guardandoFeriado:   false,

                    /* Replicar */
                    formReplicar:       { fromYear: ANIO_INICIAL, toYear: ANIO_INICIAL + 1, includeSchedules: true, includeHolidays: true, overwrite: false },
                    replicando:         false,
                    errorReplicar:      '',
                    resultadoReplicar:  null,

                    /* Cambio de año pendiente de confirmar (modal cambios sin guardar) */
                    pendiente:          null
                };
            },
            computed: {
                aniosConDatos: function () {
                    return this.aniosServidor;
                },
                /* Años del selector: los que tienen datos más el anterior, el actual y el siguiente */
                aniosOpciones: function () {
                    var lista = this.aniosServidor.concat([this.anio - 1, this.anio, this.anio + 1, ANIO_ACTUAL]);
                    var unicos = [];
                    lista.forEach(function (a) {
                        var n = parseInt(a, 10);
                        if (n >= 2000 && n <= 2100 && unicos.indexOf(n) < 0) { unicos.push(n); }
                    });
                    return unicos.sort(function (a, b) { return a - b; });
                },
                tarjetaGeneral: function () {
                    for (var i = 0; i < this.tarjetas.length; i++) {
                        if (this.tarjetas[i].departamentID === 0) { return this.tarjetas[i]; }
                    }
                    return null;
                },
                /* El feriado en edición pertenece a un departamento del país que ya no está en el catálogo */
                estadoFueraCatalogo: function () {
                    var id = aNumero(this.formFeriado.stateID);
                    if (id === 0) { return false; }
                    return !this.estados.some(function (s) { return s.stateID === id; });
                },
                departamentosSinHorario: function () {
                    return this.tarjetas.filter(function (t) { return t.departamentID !== 0 && t.scheduleDepartmentID === 0; }).length;
                },
                tarjetasSucias: function () {
                    var self = this;
                    return this.tarjetas.filter(function (t) { return self.estaSucia(t); });
                },
                cantidadCambios: function () {
                    return this.tarjetasSucias.length;
                },
                /* El general siempre se muestra primero; el filtro aplica a los departamentos */
                tarjetasVisibles: function () {
                    var texto = sinAcentos(this.textoDepto).trim();
                    var solo  = this.soloSinHorario;
                    return this.tarjetas.filter(function (t) {
                        if (t.departamentID === 0) { return true; }
                        if (solo && t.scheduleDepartmentID > 0) { return false; }
                        return texto === '' || sinAcentos(t.name).indexOf(texto) >= 0;
                    });
                },
                feriadosMoviles: function () {
                    return this.feriados.filter(function (f) { return !esUno(f.isFixedDate); }).length;
                },
                /* Filtro por departamento del país: '' = todos; '0' = solo nacionales; X = nacionales + locales de X */
                feriadosVisibles: function () {
                    var filtro = this.filtroEstado;
                    if (filtro === '') { return this.feriados; }
                    var id = parseInt(filtro, 10) || 0;
                    return this.feriados.filter(function (f) {
                        var s = aNumero(f.stateID);
                        return s === 0 || (id !== 0 && s === id);
                    });
                },
                feriadosPorFecha: function () {
                    var mapa = {};
                    this.feriadosVisibles.forEach(function (f) {
                        var fecha = String(f.date || '').substring(0, 10);
                        if (!mapa[fecha]) { mapa[fecha] = []; }
                        mapa[fecha].push(f);
                    });
                    return mapa;
                },
                /* 12 meses del año con semanas que inician el lunes */
                meses: function () {
                    var anio  = this.anio;
                    var mapa  = this.feriadosPorFecha;
                    var lista = [];
                    for (var m = 0; m < 12; m++) {
                        var desfase  = (new Date(anio, m, 1).getDay() + 6) % 7;
                        var totalDia = new Date(anio, m + 1, 0).getDate();
                        var celdas   = [];
                        var cantidad = 0;
                        for (var b = 0; b < desfase; b++) {
                            celdas.push({ clave: 'b' + b, fecha: '' });
                        }
                        for (var d = 1; d <= totalDia; d++) {
                            var fecha    = anio + '-' + dos(m + 1) + '-' + dos(d);
                            var delDia   = mapa[fecha] || [];
                            var columna  = (desfase + d - 1) % 7;
                            cantidad    += delDia.length;
                            celdas.push({
                                clave:     fecha,
                                fecha:     fecha,
                                dia:       d,
                                finSemana: columna >= 5,
                                feriados:  delDia,
                                movil:     delDia.some(function (f) { return !esUno(f.isFixedDate); }),
                                /* Todos los feriados del día son locales (de un departamento del país) */
                                local:     delDia.length > 0 && delDia.every(function (f) { return aNumero(f.stateID) !== 0; })
                            });
                        }
                        lista.push({ numero: m + 1, nombre: NOMBRES_MES[m], celdas: celdas, cantidad: cantidad });
                    }
                    return lista;
                },
                omitidosReplicar: function () {
                    return this.resultadoReplicar ? aLista(this.resultadoReplicar.holidaysOmitted) : [];
                }
            },
            methods: {
                /* ---------------- Utilidades de presentación ---------------- */
                numero: function (valor) {
                    return aNumero(valor);
                },
                esUno: function (valor) {
                    return esUno(valor);
                },
                /* Enteros con separador de miles (1,000) */
                entero: function (valor) {
                    return Math.round(aNumero(valor)).toLocaleString('en-US');
                },
                /* Horas con formato 1,000.00 h */
                horas: function (valor) {
                    return pv2Fmt(aNumero(valor)) + ' h';
                },
                nombreDia: function (fecha) {
                    if (!RE_FECHA.test(String(fecha || '').substring(0, 10))) { return '—'; }
                    return NOMBRES_DOW[aFecha(fecha).getDay()].substring(0, 3);
                },
                nombreDiaLargo: function (fecha) {
                    if (!RE_FECHA.test(String(fecha || ''))) { return ''; }
                    var f = aFecha(fecha);
                    return NOMBRES_DOW[f.getDay()] + ' ' + f.getDate() + ' de ' + NOMBRES_MES[f.getMonth()].toLowerCase();
                },
                tituloDia: function (celda) {
                    if (celda.feriados.length === 0) { return celda.fecha; }
                    return celda.fecha + ': ' + celda.feriados.map(function (f) {
                        return f.name + (esUno(f.isFixedDate) ? '' : ' (móvil)') + (aNumero(f.stateID) === 0 ? ' - Nacional' : ' - ' + (f.stateName || 'Departamento del país'));
                    }).join(' · ');
                },

                /* ---------------- Carga del año ---------------- */
                cargar: async function (anio) {
                    var mia = ++secCarga;
                    secFeriados++;
                    this.anio               = anio;
                    this.cargando           = true;
                    this.errorCarga         = '';
                    this.errorFeriados      = '';
                    this.confirmarFeriadoID = 0;

                    /* Configuración y feriados del año en paralelo */
                    var respuestas = await Promise.all([
                        llamar('getConfig',   { year: anio }),
                        llamar('getHolidays', { year: anio })
                    ]);
                    if (mia !== secCarga) { return; }
                    this.cargando = false;

                    var config = respuestas[0];
                    /* Caso error */
                    if (config.error === true) {
                        this.errorCarga = config.message;
                        this.tarjetas   = [];
                        return;
                    }
                    /* Caso sin datos */
                    var datos = (config.data && typeof config.data === 'object') ? config.data : null;
                    if (!datos) {
                        this.errorCarga = 'No se recibió la configuración de horarios del año ' + anio + '.';
                        this.tarjetas   = [];
                        return;
                    }

                    /* Caso con datos: la tarjeta GENERAL (departamentID 0) siempre va primero */
                    var deps = aLista(datos.departments);
                    if (deps.length === 0 || aNumero(deps[0].departamentID) !== 0) {
                        deps = [{ departamentID: 0, name: NOMBRE_GENERAL, employeeCount: 0, schedule: null }].concat(
                            deps.filter(function (d) { return aNumero(d.departamentID) !== 0; })
                        );
                    }
                    this.anio          = aNumero(datos.year) || anio;
                    this.aniosServidor = aLista(datos.years).map(function (a) { return parseInt(a, 10); }).filter(function (a) { return !isNaN(a); });
                    this.simbolo       = datos.currencySymbol || this.simbolo;
                    this.tarjetas      = deps.map(crearTarjeta);
                    /* Departamentos del país (catálogo tb_employee.stateID) para el alcance de los feriados */
                    this.estados       = aLista(datos.states)
                        .map(function (s) { return { stateID: aNumero(s.stateID), name: String(s.name || '') }; })
                        .filter(function (s) { return s.stateID > 0; });
                    var self           = this;
                    if (this.filtroEstado !== '' && this.filtroEstado !== '0' && !this.estados.some(function (s) { return String(s.stateID) === self.filtroEstado; })) {
                        this.filtroEstado = '';
                    }
                    var counts        = datos.counts || {};
                    this.conteos       = { schedules: aNumero(counts.schedules), holidays: aNumero(counts.holidays) };

                    this.aplicarFeriados(respuestas[1]);
                },
                cargarFeriados: async function () {
                    var mia = ++secFeriados;
                    this.cargandoFeriados = true;
                    this.errorFeriados    = '';
                    var json = await llamar('getHolidays', { year: this.anio });
                    if (mia !== secFeriados) { return; }
                    this.cargandoFeriados = false;
                    this.aplicarFeriados(json);
                },
                aplicarFeriados: function (json) {
                    /* Caso error: se conserva la lista anterior */
                    if (json.error === true) {
                        this.errorFeriados = json.message;
                        return;
                    }
                    /* Caso sin datos / con datos */
                    this.feriados = aLista(json.data).slice().sort(function (a, b) {
                        return String(a.date) < String(b.date) ? -1 : (String(a.date) > String(b.date) ? 1 : 0);
                    });
                    this.conteos.holidays = this.feriados.length;
                },
                registrarAnio: function (anio) {
                    var n = parseInt(anio, 10);
                    if (!isNaN(n) && this.aniosServidor.indexOf(n) < 0) { this.aniosServidor.push(n); }
                },

                /* ---------------- Cambio de año con cambios sin guardar ---------------- */
                cambiarAnio: function (evento) {
                    var nuevo = parseInt(evento.target.value, 10);
                    /* El selector vuelve al año actual hasta que se confirme el cambio */
                    evento.target.value = String(this.anio);
                    if (isNaN(nuevo) || nuevo === this.anio) { return; }
                    this.solicitarAnio(nuevo);
                },
                solicitarAnio: function (anio) {
                    if (this.cantidadCambios > 0) {
                        this.pendiente = { anio: anio };
                        $('#rhrModalCambios').modal('show');
                        return;
                    }
                    this.cargar(anio);
                },
                seguirEditando: function () {
                    this.pendiente = null;
                    $('#rhrModalCambios').modal('hide');
                },
                descartarYContinuar: function () {
                    var self    = this;
                    var destino = this.pendiente ? this.pendiente.anio : this.anio;
                    this.pendiente = null;
                    $('#rhrModalCambios').one('hidden.bs.modal', function () { self.cargar(destino); }).modal('hide');
                },
                cerrarModal: function (selector, ocupado) {
                    if (ocupado) { return; }
                    $(selector).modal('hide');
                },

                /* ---------------- Tarjetas de horario ---------------- */
                estaSucia: function (t) {
                    if (!t.configurando) { return false; }
                    return t.scheduleDepartmentID === 0 || firmaForm(t.form) !== t.firma;
                },
                /* Un departamento nuevo parte del horario general (si existe) */
                configurar: function (t) {
                    var general = this.tarjetaGeneral;
                    t.form            = (t.departamentID !== 0 && general && general.scheduleDepartmentID > 0) ? clonar(general.base) : formDesde(null);
                    t.base            = clonar(t.form);
                    t.configurando    = true;
                    t.error           = '';
                    t.errores         = {};
                    t.confirmandoBaja = false;
                },
                cancelarNuevo: function (t) {
                    t.configurando = false;
                    t.form         = formDesde(null);
                    t.base         = clonar(t.form);
                    t.firma        = firmaForm(t.form);
                    t.error        = '';
                    t.errores      = {};
                },
                descartar: function (t) {
                    t.form    = clonar(t.base);
                    t.error   = '';
                    t.errores = {};
                },
                /* Minutos netos de la jornada: salida - entrada - almuerzo */
                minutosJornada: function (f) {
                    var ini = minutos(f.startTime);
                    var fin = minutos(f.endTime);
                    if (ini < 0 || fin <= ini) { return 0; }
                    return Math.max(0, fin - ini - Math.round(aNumero(f.lunchMinutes)));
                },
                textoJornada: function (f) {
                    var ini = minutos(f.startTime);
                    var fin = minutos(f.endTime);
                    if (ini < 0 || fin < 0) { return 'indique la entrada y la salida'; }
                    if (fin <= ini) { return 'la salida debe ser mayor que la entrada'; }
                    return f.startTime + ' a ' + f.endTime + ' = ' + pv2Fmt(this.minutosJornada(f) / 60) + ' h netas';
                },
                /**
                 * Texto de ayuda de la tolerancia: hora límite (entrada + tolerancia o salida - tolerancia).
                 * @param {string} hora    HH:MM de entrada o salida.
                 * @param {*}      min     Minutos de tolerancia.
                 * @param {number} signo   1 = suma (entrada), -1 = resta (salida).
                 * @return {string} HH:MM o '' si la hora no es válida.
                 */
                horaTolerancia: function (hora, min, signo) {
                    var base = minutos(hora);
                    if (base < 0) { return ''; }
                    var total = (base + signo * Math.round(aNumero(min)) + 1440) % 1440;
                    return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
                },
                aplicarJornada: function (t) {
                    var h = Math.round(this.minutosJornada(t.form) / 60 * 100) / 100;
                    if (h <= 0) { return; }
                    [1, 2, 3, 4, 5].forEach(function (d) { t.form.hours[d] = h; });
                },
                sumaSemana: function (f) {
                    var total = 0;
                    DIAS.forEach(function (d) { total += aNumero(f.hours[d.n]); });
                    return Math.round(total * 100) / 100;
                },
                /* El costo se muestra con formato 1,000.00 y se edita sin comas */
                desformatearCosto: function (t) {
                    var n = aNumero(t.form.extraHourCost);
                    t.form.extraHourCost = n === 0 ? '' : String(n);
                },
                formatearCosto: function (t) {
                    if (!decimalValido(t.form.extraHourCost)) { return; }
                    t.form.extraHourCost = pv2Fmt(aNumero(t.form.extraHourCost));
                },
                /* Mismas reglas que saveSchedule en el servidor */
                validarTarjeta: function (t) {
                    var f       = t.form;
                    var errores = {};
                    var msgs    = [];
                    function marcar(campo, mensaje) { errores[campo] = true; msgs.push(mensaje); }

                    var ini = minutos(f.startTime);
                    var fin = minutos(f.endTime);
                    if (ini < 0) { marcar('startTime', 'Indique la hora de entrada (HH:MM).'); }
                    if (fin < 0) { marcar('endTime', 'Indique la hora de salida (HH:MM).'); }
                    if (ini >= 0 && fin >= 0 && fin <= ini) { marcar('endTime', 'La hora de salida debe ser mayor que la de entrada (los turnos que pasan la medianoche no se soportan).'); }
                    if (!enteroValido(f.toleranceInMinutes, 240))  { marcar('toleranceInMinutes', 'La tolerancia de entrada debe ser un entero de 0 a 240 minutos.'); }
                    if (!enteroValido(f.toleranceOutMinutes, 240)) { marcar('toleranceOutMinutes', 'La tolerancia de salida debe ser un entero de 0 a 240 minutos.'); }
                    if (!enteroValido(f.lunchMinutes, 240)) {
                        marcar('lunchMinutes', 'El almuerzo debe ser un entero de 0 a 240 minutos.');
                    } else if (ini >= 0 && fin > ini && aNumero(f.lunchMinutes) >= fin - ini) {
                        marcar('lunchMinutes', 'El almuerzo no puede ser igual o mayor que la jornada.');
                    }

                    var algunDia  = false;
                    var diaMalo   = false;
                    DIAS.forEach(function (d) {
                        var v = f.hours[d.n];
                        var t2 = String(v === null || v === undefined ? '' : v).trim();
                        if (t2 !== '' && (!decimalValido(t2) || aNumero(t2) > 24)) { diaMalo = true; }
                        if (aNumero(t2) > 0) { algunDia = true; }
                    });
                    if (diaMalo)   { marcar('hoursByDay', 'Las horas de cada día deben estar entre 0 y 24.'); }
                    if (!algunDia) { marcar('hoursByDay', 'Indique las horas de al menos un día.'); }

                    if (!decimalValido(f.maxExtraHoursWeek)) { marcar('maxExtraHoursWeek', 'El máximo de horas extra por semana debe ser 0 o mayor.'); }
                    if (!decimalValido(f.extraHourCost))     { marcar('extraHourCost', 'El costo de la hora extra debe ser 0 o mayor.'); }
                    if (!decimalValido(f.extraHourFactor))   { marcar('extraHourFactor', 'El factor de hora extra debe ser 0 o mayor.'); }

                    t.errores = errores;
                    return msgs;
                },
                guardarHorario: async function (t) {
                    if (t.guardando) { return; }
                    var msgs = this.validarTarjeta(t);
                    if (msgs.length > 0) {
                        t.error = msgs.join(' ');
                        return;
                    }
                    t.error = '';

                    var f      = t.form;
                    var porDia = {};
                    DIAS.forEach(function (d) { porDia[String(d.n)] = aNumero(f.hours[d.n]); });
                    var anio   = this.anio;
                    var nuevo  = t.scheduleDepartmentID === 0;

                    t.guardando = true;
                    var json = await llamar('saveSchedule', {
                        year:                anio,
                        departamentID:       t.departamentID,
                        startTime:           f.startTime,
                        endTime:             f.endTime,
                        lunchMinutes:        Math.round(aNumero(f.lunchMinutes)),
                        toleranceInMinutes:  Math.round(aNumero(f.toleranceInMinutes)),
                        toleranceOutMinutes: Math.round(aNumero(f.toleranceOutMinutes)),
                        maxExtraHoursWeek:   aNumero(f.maxExtraHoursWeek),
                        extraHourCost:       aNumero(f.extraHourCost),
                        extraHourFactor:     aNumero(f.extraHourFactor),
                        hoursByDay:          porDia
                    });
                    t.guardando = false;
                    /* Si mientras tanto se cambió de año, la respuesta ya no aplica a esta tarjeta */
                    if (anio !== this.anio) { return; }

                    /* Caso error */
                    if (json.error === true) {
                        t.error = json.message;
                        return;
                    }
                    /* Caso sin datos */
                    var datos = (json.data && typeof json.data === 'object') ? json.data : null;
                    if (!datos || aNumero(datos.scheduleDepartmentID) <= 0) {
                        t.error = 'El servidor no confirmó el horario guardado. Recargue el año para verificarlo.';
                        return;
                    }
                    /* Caso con datos */
                    t.scheduleDepartmentID = aNumero(datos.scheduleDepartmentID);
                    t.form.extraHourCost   = pv2Fmt(aNumero(f.extraHourCost));
                    t.base                 = clonar(t.form);
                    t.firma                = firmaForm(t.form);
                    t.errores              = {};
                    if (nuevo) { this.conteos.schedules++; }
                    this.registrarAnio(anio);
                    notificar('Horario de ' + t.name + ' guardado: ' + pv2Fmt(datos.weeklyHours) + ' h por semana.', 'success');
                },
                eliminarHorario: async function (t) {
                    if (t.guardando || t.scheduleDepartmentID === 0) { return; }
                    var anio    = this.anio;
                    t.guardando = true;
                    var json = await llamar('deleteSchedule', { scheduleDepartmentID: t.scheduleDepartmentID });
                    t.guardando = false;
                    if (anio !== this.anio) { return; }

                    /* Caso error */
                    if (json.error === true) {
                        t.error           = json.message;
                        t.confirmandoBaja = false;
                        return;
                    }
                    /* Caso sin datos / con datos: el horario quedó dado de baja */
                    t.scheduleDepartmentID = 0;
                    t.confirmandoBaja      = false;
                    this.cancelarNuevo(t);
                    this.conteos.schedules = Math.max(0, this.conteos.schedules - 1);
                    notificar('Horario de ' + t.name + ' eliminado.', 'success');
                },

                /* ---------------- Feriados ---------------- */
                clickDia: function (celda) {
                    if (celda.feriados.length > 0) {
                        this.abrirFeriado(celda.feriados[0], '');
                        return;
                    }
                    this.abrirFeriado(null, celda.fecha);
                },
                abrirFeriado: function (f, fecha) {
                    this.formFeriado = f ? {
                        holidayID:     aNumero(f.holidayID),
                        date:          String(f.date || '').substring(0, 10),
                        name:          f.name || '',
                        isFixedDate:   esUno(f.isFixedDate),
                        stateID:       String(aNumero(f.stateID)),
                        stateName:     f.stateName || '',
                        alcance:       'NACIONAL',
                        seleccion:     {}
                    } : {
                        holidayID: 0, date: fecha || '', name: '', isFixedDate: true,
                        stateID: '0', stateName: '', alcance: 'NACIONAL', seleccion: {}
                    };
                    this.errorFormFeriado = '';
                    $('#rhrModalFeriado').modal('show');
                },
                guardarFeriado: async function () {
                    if (this.guardandoFeriado) { return; }
                    var f      = this.formFeriado;
                    var nombre = String(f.name || '').trim();
                    var anio   = this.anio;
                    var ids    = [];

                    /* Validaciones */
                    if (!RE_FECHA.test(String(f.date || ''))) {
                        this.errorFormFeriado = 'Indique la fecha del feriado.';
                        return;
                    }
                    if (f.date.substring(0, 4) !== String(anio)) {
                        this.errorFormFeriado = 'La fecha debe pertenecer al año ' + anio + '.';
                        return;
                    }
                    if (nombre === '') {
                        this.errorFormFeriado = 'Escriba el nombre del feriado.';
                        return;
                    }
                    if (f.holidayID > 0) {
                        /* Al editar, el feriado tiene un solo alcance (0 = nacional) */
                        ids = [parseInt(f.stateID, 10) || 0];
                    } else if (f.alcance === 'ESTADOS') {
                        Object.keys(f.seleccion).forEach(function (k) { if (f.seleccion[k]) { ids.push(parseInt(k, 10)); } });
                        if (ids.length === 0) {
                            this.errorFormFeriado = 'Marque al menos un departamento del país o elija Nacional.';
                            return;
                        }
                    } else {
                        ids = [0];
                    }

                    this.errorFormFeriado = '';
                    this.guardandoFeriado = true;
                    var json = await llamar('saveHoliday', {
                        holidayID:      f.holidayID,
                        date:           f.date,
                        name:           nombre,
                        isFixedDate:    f.isFixedDate ? 1 : 0,
                        stateIDs:       ids
                    });
                    this.guardandoFeriado = false;

                    /* Caso error: el mensaje queda visible dentro del modal */
                    if (json.error === true) {
                        this.errorFormFeriado = json.message;
                        return;
                    }
                    /* Caso sin datos */
                    var guardados = json.data ? aLista(json.data.holidayIDs) : [];
                    if (guardados.length === 0) {
                        this.errorFormFeriado = 'El servidor no confirmó el feriado guardado. Revise la lista e intente de nuevo.';
                        return;
                    }
                    /* Caso con datos */
                    $('#rhrModalFeriado').modal('hide');
                    notificar(guardados.length === 1 ? 'Feriado guardado.' : (guardados.length + ' feriados guardados.'), 'success');
                    this.registrarAnio(anio);
                    if (anio === this.anio) { this.cargarFeriados(); }
                },
                eliminarFeriado: async function (f) {
                    if (this.eliminandoFeriado) { return; }
                    this.eliminandoFeriado = true;
                    var json = await llamar('deleteHoliday', { holidayID: aNumero(f.holidayID) });
                    this.eliminandoFeriado  = false;
                    this.confirmarFeriadoID = 0;

                    /* Caso error */
                    if (json.error === true) {
                        notificar(json.message, 'error');
                        return;
                    }
                    /* Caso sin datos / con datos */
                    notificar('Feriado eliminado.', 'success');
                    this.cargarFeriados();
                },

                /* ---------------- Replicar año ---------------- */
                abrirReplicar: function () {
                    this.formReplicar      = { fromYear: this.anio, toYear: this.anio + 1, includeSchedules: true, includeHolidays: true, overwrite: false };
                    this.errorReplicar     = '';
                    this.resultadoReplicar = null;
                    $('#rhrModalReplicar').modal('show');
                },
                replicar: async function () {
                    if (this.replicando) { return; }
                    var r     = this.formReplicar;
                    var desde = parseInt(r.fromYear, 10);
                    var hasta = parseInt(r.toYear, 10);

                    /* Validaciones */
                    if (isNaN(desde) || isNaN(hasta) || desde < 2000 || desde > 2100 || hasta < 2000 || hasta > 2100) {
                        this.errorReplicar = 'Indique años válidos (2000 a 2100).';
                        return;
                    }
                    if (desde === hasta) {
                        this.errorReplicar = 'El año destino debe ser distinto al de origen.';
                        return;
                    }
                    if (!r.includeSchedules && !r.includeHolidays) {
                        this.errorReplicar = 'Marque qué desea copiar: horarios, feriados o ambos.';
                        return;
                    }

                    this.errorReplicar = '';
                    this.replicando    = true;
                    var json = await llamar('replicateYear', {
                        fromYear:         desde,
                        toYear:           hasta,
                        includeSchedules: r.includeSchedules ? 1 : 0,
                        includeHolidays:  r.includeHolidays ? 1 : 0,
                        overwrite:        r.overwrite ? 1 : 0
                    });
                    this.replicando = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorReplicar = json.message;
                        return;
                    }
                    /* Caso sin datos */
                    if (!json.data || typeof json.data !== 'object') {
                        this.errorReplicar = 'El servidor no devolvió el resultado de la réplica. Revise el año ' + hasta + '.';
                        return;
                    }
                    /* Caso con datos */
                    r.fromYear             = desde;
                    r.toYear               = hasta;
                    this.resultadoReplicar = json.data;
                    this.registrarAnio(hasta);
                    /* Si se replicó hacia el año en pantalla y no hay ediciones pendientes, se recarga */
                    if (hasta === this.anio && this.cantidadCambios === 0) {
                        this.cargar(hasta);
                    }
                },
                verAnioReplicado: function () {
                    var self    = this;
                    var destino = parseInt(this.formReplicar.toYear, 10);
                    $('#rhrModalReplicar').one('hidden.bs.modal', function () { self.solicitarAnio(destino); }).modal('hide');
                }
            },
            mounted: function () {
                document.getElementById('app').style.visibility = 'visible';
                this.cargar(this.anio);
            }
        });

        var vm = app.mount('#app');

        /* Aviso del navegador al salir con cambios sin guardar */
        window.addEventListener('beforeunload', function (e) {
            if (vm && vm.cantidadCambios > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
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
