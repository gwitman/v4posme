<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/js/posme-rrhh-schedule.js?v=3"></script>
<?php echo view('app_rrhh_horario/schedule_editor_component'); ?>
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
    var RE_FECHA     = /^\d{4}-\d{2}-\d{2}$/;
    var NOMBRE_GENERAL = 'GENERAL (toda la empresa)';

    /* Reglas, totales y plantillas de los tramos (public/resource/js/posme-rrhh-schedule.js) */
    var PH = window.PosmeHorario;
    /* Reglas de fechas de la vigencia (schedule_editor_component.php) */
    var VG = window.RhrVigenciaReglas;

    /* Contadores para descartar respuestas viejas: solo vale la de la última petición */
    var secCarga    = 0;
    var secFeriados = 0;
    var secColLista = 0;
    var secCol      = 0;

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

    /* Fecha 'YYYY-MM-DD' -> Date local (sin desfase de zona horaria) */
    function aFecha(texto) {
        var p = String(texto || '').split('-');
        return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
    }

    function dos(n) {
        return (n < 10 ? '0' : '') + n;
    }

    /* Semana sugerida para un horario nuevo: corrida 08:00-17:00 con 60 min de almuerzo de lunes a viernes */
    function semanaSugerida() {
        var days = PH.diasVacios();
        PH.LUN_VIE.forEach(function (d) { days[String(d)] = PH.tramosPlantilla('corrida'); });
        return days;
    }

    /* Formulario editable de una tarjeta: desde el SCHEDULE del servidor o con valores sugeridos.
       El almuerzo va en cada día (tramo único); ya no hay almuerzo de cabecera. */
    function formDesde(s) {
        if (!s) {
            return {
                toleranceInMinutes: 0, toleranceOutMinutes: 0,
                maxExtraHoursWeek: 0, extraHourCost: '0.00', extraHourFactor: 2,
                days: semanaSugerida()
            };
        }
        return {
            toleranceInMinutes:  aNumero(s.toleranceInMinutes),
            toleranceOutMinutes: aNumero(s.toleranceOutMinutes),
            maxExtraHoursWeek:   aNumero(s.maxExtraHoursWeek),
            extraHourCost:       pv2Fmt(s.extraHourCost),
            extraHourFactor:     (s.extraHourFactor === null || s.extraHourFactor === undefined || s.extraHourFactor === '') ? 2 : aNumero(s.extraHourFactor),
            days:                PH.desdeServidor(s.days)
        };
    }

    /* Firma comparable del formulario (números puros) para detectar cambios sin guardar */
    function firmaForm(f) {
        return JSON.stringify([
            aNumero(f.toleranceInMinutes), aNumero(f.toleranceOutMinutes),
            aNumero(f.maxExtraHoursWeek), aNumero(f.extraHourCost), aNumero(f.extraHourFactor),
            PH.firma(f.days)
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
            /* Horario guardado antes de los tramos: se muestra convertido y se pide revisar y guardar */
            legacy:               s !== null && s.legacy === true,
            /* actual = horario que rige (tarjeta); form = lo que muestra o edita el modal y base = form al entrar al modo */
            actual:               clonar(form),
            form:                 form,
            base:                 clonar(form),
            firma:                firmaForm(form),
            /* Vigencias del año: schedules tal como llegan y versiones para mostrar (versionesDepto) */
            schedules:            Array.isArray(dep.schedules) ? dep.schedules : [],
            versiones:            [],
            /* Modo del modal: VER, NUEVO (vigencia nueva) o CORREGIR (la versión versionID) */
            modo:                 'VER',
            versionID:            null,
            validFrom:            '',
            validFromBase:        '',
            useGeneral:           false,
            entendido:            false,
            guardando:            false,
            error:                '',
            errores:              {},
            confirmandoBaja:      null
        };
    }

    /* Fecha con que se decide qué horario "rige" en el año mostrado: hoy, su último día (año pasado) o el primero (futuro) */
    function fechaReferencia(anio) {
        if (anio < ANIO_ACTUAL) { return anio + '-12-31'; }
        return anio > ANIO_ACTUAL ? anio + '-01-01' : HOY;
    }

    /* Fecha sugerida para un horario nuevo: hoy si está en el año mostrado; si no, el 1 de enero de ese año */
    function fechaSugerida(anio) {
        return HOY.substring(0, 4) === String(anio) ? HOY : anio + '-01-01';
    }

    /* Vigencias de un departamento (getConfig departments[].schedules) para el bloque y el historial */
    function versionesDepto(schedules) {
        return aLista(schedules).map(function (s) {
            var general = esUno(s.useGeneral);
            return {
                id:      aNumero(s.scheduleDepartmentID),
                desde:   String(s.validFrom || '').substring(0, 10),
                hasta:   String(s.validTo || '').substring(0, 10),
                esBase:  false,
                estado:  s.status || 'PAST',
                general: general,
                legacy:  s.legacy === true,
                horas:   general ? null : PH.totalSemana(PH.prepararSemana(PH.desdeServidor(s.days))) / 60,
                origen:  general ? 'Usa el horario GENERAL' : '',
                lineas:  general ? [] : VG.resumenTramos(s.days)
            };
        });
    }

    /* Vigencias de un colaborador (getEmployeeSchedule history) */
    function versionesColaborador(history) {
        return aLista(history).map(function (h) {
            var propio = aNumero(h.scheduleSource) === 2;
            return {
                id:      aNumero(h.employeeScheduleID),
                desde:   String(h.validFrom || '').substring(0, 10),
                hasta:   String(h.validTo || '').substring(0, 10),
                esBase:  esUno(h.isBase),
                estado:  h.status || 'PAST',
                general: false,
                legacy:  false,
                horas:   h.weeklyHours === null || h.weeklyHours === undefined ? null : aNumero(h.weeklyHours),
                origen:  propio ? 'Horario propio' : 'Horario del departamento',
                lineas:  propio ? VG.resumenTramos(h.days) : []
            };
        });
    }

    /* Colaborador abierto en la pestaña "Por colaborador" desde getEmployeeSchedule */
    function crearColaborador(d) {
        var deptSchedule = (d.departmentSchedule && typeof d.departmentSchedule === 'object') ? d.departmentSchedule : null;
        var col = {
            entityID:           aNumero(d.entityID),
            employeeNumber:     String(d.employeeNumber || ''),
            name:               String(d.name || ''),
            departamentID:      aNumero(d.departamentID),
            departamentName:    String(d.departamentName || ''),
            scheduleSource:     aNumero(d.scheduleSource) === 2 ? 2 : 1,
            toleranceMinutes:   aNumero(d.toleranceMinutes),
            days:               PH.desdeServidor(d.days),
            legacy:             d.legacy === true,
            departmentSource:   d.departmentSource || null,
            departmentSchedule: deptSchedule,
            departmentDays:     PH.desdeServidor(deptSchedule ? deptSchedule.days : null),
            /* Historial de vigencias y modo del modal (mismos nombres que en las tarjetas) */
            history:            Array.isArray(d.history) ? d.history : [],
            versiones:          [],
            modo:               'VER',
            versionID:          null,
            validFrom:          '',
            validFromBase:      '',
            entendido:          false,
            confirmandoBaja:    null
        };
        col.firma = firmaColaborador(col);
        return col;
    }

    /* Con horario del departamento solo cuenta el origen; con propio, también tolerancia y tramos */
    function firmaColaborador(c) {
        if (c.scheduleSource !== 2) { return JSON.stringify([1]); }
        return JSON.stringify([2, aNumero(c.toleranceMinutes), PH.firma(c.days)]);
    }

    /* Valor de un parámetro de la URL (?tab=colaborador&entityID=123); '' si no viene */
    function parametroUrl(nombre) {
        try {
            return new URLSearchParams(window.location.search).get(nombre) || '';
        } catch (ex) {
            return '';
        }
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
                    ANIO_ACTUAL:      ANIO_ACTUAL,

                    anio:             ANIO_INICIAL,
                    aniosServidor:    [],
                    simbolo:          SIMBOLO,
                    conteos:          { holidays: 0 },
                    tarjetas:         [],
                    /* Avisos del servidor al guardar (warning, año siguiente): quedan visibles hasta cerrarlos */
                    avisos:           [],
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
                    pendiente:          null,

                    /* Por colaborador (getEmployeesSchedule / getEmployeeSchedule / saveEmployeeSchedule) */
                    colBuscar:          '',
                    colLista:           [],
                    colCargando:        false,
                    colBuscado:         false,
                    colError:           '',
                    col:                null,
                    colUltimoID:        0,
                    colCargandoUno:     false,
                    colErrorUno:        '',
                    colGuardando:       false,
                    colErrorGuardar:    '',
                    colErrores:         {},
                    /* Acción {accion, id} que espera confirmar que se descartan los cambios; null = ninguna */
                    colPendiente:       null,
                    /* entityID recibido por la URL: se abre al terminar la carga del año */
                    colInicial:         0,

                    /* Modal #rhrModalHorario: departamento (0 = GENERAL) en edición; null = cerrado */
                    editDepID:          null,
                    /* Acción {accion, id} pedida con cambios sin guardar: se muestra la confirmación */
                    tPendiente:         null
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
                hayGeneral: function () {
                    return this.tarjetaGeneral !== null && this.tarjetaGeneral.scheduleDepartmentID > 0;
                },
                /* Tarjetas con horario propio que rige (cuenta departamentos, no vigencias) */
                horariosConfigurados: function () {
                    return this.tarjetas.filter(function (t) { return t.scheduleDepartmentID > 0; }).length;
                },
                departamentosSinHorario: function () {
                    return this.tarjetas.filter(function (t) { return t.departamentID !== 0 && t.scheduleDepartmentID === 0; }).length;
                },
                /* Tarjeta abierta en el modal #rhrModalHorario */
                tEdit: function () {
                    var id = this.editDepID;
                    if (id === null) { return null; }
                    for (var i = 0; i < this.tarjetas.length; i++) {
                        if (this.tarjetas[i].departamentID === id) { return this.tarjetas[i]; }
                    }
                    return null;
                },
                /* Versión que se muestra o corrige en el modal de departamento / GENERAL; null = ninguna */
                tVersion: function () {
                    return this.tEdit ? this.buscarVersion(this.tEdit, this.tEdit.versionID) : null;
                },
                /* En solo lectura sin horario propio, o al pasar al GENERAL, no hay semana que editar */
                tSinPropio: function () {
                    var t = this.tEdit;
                    return t !== null && (t.useGeneral || (t.modo === 'VER' && t.versionID === null));
                },
                tarjetasSucias: function () {
                    var self = this;
                    return this.tarjetas.filter(function (t) { return self.estaSucia(t); });
                },
                /* Tarjetas con cambios más el horario del colaborador abierto */
                cantidadCambios: function () {
                    return this.tarjetasSucias.length + (this.colSucio ? 1 : 0);
                },
                colAbierto: function () {
                    return this.col !== null && !this.colCargandoUno && this.colErrorUno === '';
                },
                colSucio: function () {
                    var c = this.col;
                    return c !== null && c.modo !== 'VER' && (firmaColaborador(c) !== c.firma || c.validFrom !== c.validFromBase);
                },
                colVersion: function () {
                    return this.col ? this.buscarVersion(this.col, this.col.versionID) : null;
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
                /* Horas por semana de un "days" del editor (mismo cálculo que el servidor) */
                horasSemana: function (days) {
                    return pv2Fmt(PH.totalSemana(PH.prepararSemana(days)) / 60) + ' h';
                },
                /* Tramos por día para los resúmenes: [{n, corto, texto}] */
                lineasSemana: function (days) {
                    return PH.resumenLineas(PH.prepararSemana(days));
                },
                textoOrigen: function (origen) {
                    if (origen === 'EMPLOYEE')   { return 'Propio'; }
                    if (origen === 'DEPARTMENT') { return 'Departamento'; }
                    if (origen === 'GENERAL')    { return 'General'; }
                    return 'Sin horario';
                },
                claseOrigen: function (origen) {
                    if (origen === 'EMPLOYEE')   { return 'is-orange'; }
                    if (origen === 'DEPARTMENT') { return 'is-ok'; }
                    if (origen === 'GENERAL')    { return 'is-info'; }
                    return 'is-bad';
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
                    this.tarjetas      = deps.map(function (d) {
                        var t       = crearTarjeta(d);
                        t.versiones = versionesDepto(t.schedules);
                        return t;
                    });
                    /* Departamentos del país (catálogo tb_employee.stateID) para el alcance de los feriados */
                    this.estados       = aLista(datos.states)
                        .map(function (s) { return { stateID: aNumero(s.stateID), name: String(s.name || '') }; })
                        .filter(function (s) { return s.stateID > 0; });
                    var self           = this;
                    if (this.filtroEstado !== '' && this.filtroEstado !== '0' && !this.estados.some(function (s) { return String(s.stateID) === self.filtroEstado; })) {
                        this.filtroEstado = '';
                    }
                    var counts        = datos.counts || {};
                    this.conteos       = { holidays: aNumero(counts.holidays) };

                    this.aplicarFeriados(respuestas[1]);

                    /* El colaborador abierto (o el pedido por la URL) se consulta con el año cargado */
                    if (this.col !== null) {
                        this.abrirColaborador(this.col.entityID);
                    } else if (this.colInicial > 0) {
                        var inicial     = this.colInicial;
                        this.colInicial = 0;
                        this.solicitarColaborador(inicial);
                    }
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
                /* Vuelve a leer el año después de guardar o eliminar, sin perder la posición de la página */
                recargar: async function () {
                    var y = window.pageYOffset;
                    await this.cargar(this.anio);
                    await this.$nextTick();
                    window.scrollTo(0, y);
                },
                avisar: function (texto) {
                    if (texto && this.avisos.indexOf(texto) < 0) { this.avisos.push(texto); }
                },
                /* Los errores y confirmaciones van arriba del modal: se sube para que se vean */
                subirModal: function (selector) {
                    this.$nextTick(function () { $(selector + ' .rhr-modal-body').scrollTop(0); });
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
                /* Solo hay cambios si se modificó algo después de entrar a NUEVO o CORREGIR */
                estaSucia: function (t) {
                    return t !== null && t.modo !== 'VER' && (firmaForm(t.form) !== firmaForm(t.base) || t.validFrom !== t.validFromBase);
                },
                /* Versión de una tarjeta o de un colaborador por id; null si no existe */
                buscarVersion: function (o, id) {
                    return o.versiones.filter(function (v) { return v.id === id; })[0] || null;
                },
                /* Versión que rige en el año mostrado (también si es "usa el GENERAL"); null = ninguna */
                versionVigente: function (t) {
                    return VG.versionEn(t.versiones, fechaReferencia(this.anio));
                },
                /* Próximo cambio programado de una tarjeta; null = no hay */
                proximoCambio: function (t) {
                    return VG.siguiente(t.versiones, fechaReferencia(this.anio), null);
                },
                /* Abre el horario del departamento (o GENERAL) en el modal grande, en solo lectura; sin vigencias, directo en nuevo */
                abrirTarjeta: function (t) {
                    this.tPendiente = null;
                    if (t.versiones.length === 0) {
                        this.nuevaVigencia(t, false);
                    } else {
                        this.verVersion(t, this.versionVigente(t));
                    }
                    this.editDepID = t.departamentID;
                    this.$nextTick(function () { $('#rhrModalHorario').modal('show'); });
                },
                /**
                 * Acción del bloque Vigencia, del historial o del pie. Con cambios sin guardar primero se pide descartarlos.
                 *
                 * @param {string} accion VER, NUEVO, GENERAL, CORREGIR, ELIMINAR, CANCELAR o CERRAR.
                 * @param {number|null} id Versión (VER, CORREGIR y ELIMINAR).
                 */
                accionTarjeta: function (accion, id) {
                    var t = this.tEdit;
                    if (!t || t.guardando) { return; }
                    if (this.estaSucia(t)) {
                        this.tPendiente = { accion: accion, id: id };
                        this.subirModal('#rhrModalHorario');
                        return;
                    }
                    this.aplicarAccionTarjeta(accion, id);
                },
                descartarYSeguirTarjeta: function () {
                    if (this.tPendiente) { this.aplicarAccionTarjeta(this.tPendiente.accion, this.tPendiente.id); }
                },
                aplicarAccionTarjeta: function (accion, id) {
                    var t = this.tEdit;
                    this.tPendiente = null;
                    if (!t) { return; }
                    if (accion === 'NUEVO' || accion === 'GENERAL') {
                        this.nuevaVigencia(t, accion === 'GENERAL');
                    } else if (accion === 'CERRAR' || accion === 'CANCELAR') {
                        this.verVersion(t, this.versionVigente(t));
                        if (accion === 'CERRAR' || t.versiones.length === 0) { this.ocultarModalHorario(); }
                        return;
                    } else {
                        this.verVersion(t, this.buscarVersion(t, id));
                        if (accion === 'CORREGIR') { t.modo = 'CORREGIR'; }
                        if (accion === 'ELIMINAR') { t.confirmandoBaja = id; return; }
                    }
                    this.subirModal('#rhrModalHorario');
                },
                /* Cerrar (✕, Esc o Cerrar): si hay cambios se pide confirmar dentro del modal */
                cerrarTarjeta: function () {
                    if (!this.tEdit) { this.ocultarModalHorario(); return; }
                    this.accionTarjeta('CERRAR', null);
                },
                ocultarModalHorario: function () {
                    this.tPendiente = null;
                    $('#rhrModalHorario').modal('hide');
                },
                /* Carga en el formulario una versión del historial en solo lectura (null = hoy no rige ninguna) */
                verVersion: function (t, version) {
                    var s = null;
                    if (version && !version.general) {
                        s = t.schedules.filter(function (x) { return aNumero(x.scheduleDepartmentID) === version.id; })[0] || null;
                    }
                    t.modo       = 'VER';
                    t.versionID  = version ? version.id : null;
                    t.useGeneral = version !== null && version.general;
                    t.form       = formDesde(s);
                    t.validFrom  = version ? version.desde : '';
                    this.fijarBase(t);
                },
                /* Vigencia nueva: copia el horario actual (o el GENERAL) y sugiere la fecha */
                nuevaVigencia: function (t, useGeneral) {
                    var primera = t.versiones.length === 0;
                    this.verVersion(t, this.versionVigente(t));
                    if (!useGeneral && (t.versionID === null || t.useGeneral) && t.departamentID !== 0 && this.hayGeneral) {
                        t.form = clonar(this.tarjetaGeneral.actual);
                    }
                    t.modo       = 'NUEVO';
                    t.versionID  = null;
                    t.useGeneral = useGeneral;
                    /* El primer horario cubre todo el año, salvo que hasta hoy aplicara el GENERAL */
                    t.validFrom  = primera && (t.departamentID === 0 || !this.hayGeneral) ? this.anio + '-01-01' : fechaSugerida(this.anio);
                    this.fijarBase(t);
                },
                /* Lo que hay en el formulario pasa a ser el punto de comparación de "sin guardar" */
                fijarBase: function (t) {
                    t.base            = clonar(t.form);
                    t.firma           = firmaForm(t.form);
                    t.validFromBase   = t.validFrom;
                    t.entendido       = false;
                    t.error           = '';
                    t.errores         = {};
                    t.confirmandoBaja = null;
                },
                /* El costo se muestra con formato 1,000.00 y se edita sin comas */
                desformatearCosto: function (t) {
                    if (t.modo === 'VER') { return; }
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

                    /* Tramos por día: mismas reglas y mensajes que core_web_rrhh_horario::normalizarTramos */
                    var semana = PH.validarSemana(PH.prepararSemana(f.days));
                    if (!semana.ok) { marcar('days', semana.mensaje); }
                    if (!enteroValido(f.toleranceInMinutes, 240))  { marcar('toleranceInMinutes', 'La tolerancia de entrada debe ser un entero de 0 a 240 minutos.'); }
                    if (!enteroValido(f.toleranceOutMinutes, 240)) { marcar('toleranceOutMinutes', 'La tolerancia de salida debe ser un entero de 0 a 240 minutos.'); }

                    if (!decimalValido(f.maxExtraHoursWeek)) { marcar('maxExtraHoursWeek', 'El máximo de horas extra por semana debe ser 0 o mayor.'); }
                    if (!decimalValido(f.extraHourCost))     { marcar('extraHourCost', 'El costo de la hora extra debe ser 0 o mayor.'); }
                    if (!decimalValido(f.extraHourFactor))   { marcar('extraHourFactor', 'El factor de hora extra debe ser 0 o mayor.'); }

                    t.errores = errores;
                    return msgs;
                },
                guardarHorario: async function (t) {
                    if (t.guardando || t.modo === 'VER') { return; }
                    var corrige  = t.modo === 'CORREGIR';
                    var msgs = this.validarTarjeta(t);
                    var vigencia = VG.validar({
                        modo: t.modo, validFrom: t.validFrom, actual: this.buscarVersion(t, t.versionID), versiones: t.versiones,
                        hoy: HOY, min: this.anio + '-01-01', max: this.anio + '-12-31'
                    }, t.entendido);
                    if (vigencia !== '') { msgs.unshift(vigencia); }
                    if (msgs.length > 0) {
                        t.error = msgs.join(' ');
                        this.subirModal('#rhrModalHorario');
                        return;
                    }
                    t.error = '';

                    var f      = t.form;
                    /* Tramos sin filas vacías; almuerzo 0 en los días con dos o más tramos */
                    var days   = PH.paraEnviar(f.days);
                    var anio   = this.anio;

                    t.guardando = true;
                    var json = await llamar('saveSchedule', {
                        mode:                 corrige ? 'FIX' : 'NEW',
                        scheduleDepartmentID: corrige ? t.versionID : undefined,
                        validFrom:            t.validFrom,
                        useGeneral:           t.useGeneral,
                        year:                anio,
                        departamentID:       t.departamentID,
                        toleranceInMinutes:  Math.round(aNumero(f.toleranceInMinutes)),
                        toleranceOutMinutes: Math.round(aNumero(f.toleranceOutMinutes)),
                        maxExtraHoursWeek:   aNumero(f.maxExtraHoursWeek),
                        extraHourCost:       aNumero(f.extraHourCost),
                        extraHourFactor:     aNumero(f.extraHourFactor),
                        days:                days
                    });
                    t.guardando = false;
                    /* Si mientras tanto se cambió de año, la respuesta ya no aplica a esta tarjeta */
                    if (anio !== this.anio) { return; }

                    /* Caso error */
                    if (json.error === true) {
                        t.error = json.message;
                        this.subirModal('#rhrModalHorario');
                        return;
                    }
                    /* Caso sin datos */
                    var datos = (json.data && typeof json.data === 'object') ? json.data : null;
                    if (!datos || aNumero(datos.scheduleDepartmentID) <= 0) {
                        t.error = 'El servidor no confirmó el horario guardado. Recargue el año para verificarlo.';
                        this.subirModal('#rhrModalHorario');
                        return;
                    }
                    /* Caso con datos */
                    var desde = datos.validFrom || t.validFrom;
                    notificar(t.useGeneral
                        ? (t.name + ' usa el horario GENERAL desde el ' + desde + '.')
                        : ('Horario de ' + t.name + (corrige ? ' corregido' : ' guardado') + ', vigente desde el ' + desde + ': ' + pv2Fmt(datos.weeklyHours) + ' h por semana.'), 'success');
                    this.avisar(datos.warning ? t.name + ': ' + datos.warning : '');
                    if (datos.nextYearHasSchedule === true) {
                        this.avisar(t.name + ': el año ' + (anio + 1) + ' ya tiene su propio horario y este cambio no lo modifica. Revíselo.');
                    }
                    /* Guardado: se cierra el modal y se vuelve a leer el año (las demás vigencias pudieron cambiar) */
                    this.verVersion(t, this.versionVigente(t));
                    if (this.editDepID === t.departamentID) { this.ocultarModalHorario(); }
                    await this.recargar();
                },
                /* Elimina una vigencia; la anterior se extiende */
                eliminarHorario: async function (t, id) {
                    if (t.guardando || aNumero(id) <= 0) { return; }
                    var anio    = this.anio;
                    var depID   = t.departamentID;
                    t.guardando = true;
                    var json = await llamar('deleteSchedule', { scheduleDepartmentID: id });
                    t.guardando = false;
                    if (anio !== this.anio) { return; }

                    /* Caso error */
                    if (json.error === true) {
                        t.error           = json.message;
                        t.confirmandoBaja = null;
                        this.subirModal('#rhrModalHorario');
                        return;
                    }
                    /* Caso sin datos / con datos: la vigencia quedó dada de baja */
                    t.confirmandoBaja = null;
                    notificar('Horario de ' + t.name + ' eliminado.', 'success');
                    this.avisar(json.data && json.data.warning ? t.name + ': ' + json.data.warning : '');
                    await this.recargar();
                    /* El modal sigue abierto con lo que quedó; sin vigencias (o si falló la recarga) se cierra */
                    if (this.editDepID !== depID) { return; }
                    if (!this.tEdit || this.tEdit.versiones.length === 0) {
                        this.ocultarModalHorario();
                        return;
                    }
                    this.verVersion(this.tEdit, this.versionVigente(this.tEdit));
                },

                /* ---------------- Por colaborador ---------------- */
                /* Al entrar por primera vez a la pestaña se carga la lista */
                abrirPestanaColaborador: function () {
                    this.pestana = 'colaborador';
                    if (!this.colBuscado && !this.colCargando) { this.buscarColaboradores(); }
                },
                buscarColaboradores: async function () {
                    var mia = ++secColLista;
                    this.colCargando = true;
                    this.colError    = '';
                    var json = await llamar('getEmployeesSchedule', { search: String(this.colBuscar || '').trim() });
                    if (mia !== secColLista) { return; }
                    this.colCargando = false;
                    this.colBuscado  = true;

                    /* Caso error */
                    if (json.error === true) {
                        this.colError = json.message;
                        this.colLista = [];
                        return;
                    }
                    /* Caso sin datos / con datos */
                    this.colLista = aLista(json.data).map(function (c) {
                        return {
                            entityID:        aNumero(c.entityID),
                            employeeNumber:  String(c.employeeNumber || ''),
                            name:            String(c.name || ''),
                            departamentName: String(c.departamentName || ''),
                            scheduleSource:  aNumero(c.scheduleSource) === 2 ? 2 : 1,
                            appliedSource:   c.appliedSource || null,
                            weeklyHours:     c.weeklyHours === null || c.weeklyHours === undefined ? null : aNumero(c.weeklyHours)
                        };
                    });
                },
                /* Abre el horario del colaborador en el modal grande (con su carga dentro del modal) */
                solicitarColaborador: function (entityID) {
                    if (aNumero(entityID) <= 0) { return; }
                    this.col = null;
                    this.abrirColaborador(entityID);
                    $('#rhrModalColaborador').modal('show');
                },
                /* Acción del bloque Vigencia, del historial o del pie (ver accionTarjeta) */
                accionColaborador: function (accion, id) {
                    if (!this.col || this.colGuardando) { return; }
                    if (this.colSucio) {
                        this.colPendiente = { accion: accion, id: id };
                        this.subirModal('#rhrModalColaborador');
                        return;
                    }
                    this.aplicarAccionColaborador(accion, id);
                },
                /* Confirmó descartar los cambios: sigue con la acción que pidió */
                descartarColaborador: function () {
                    if (this.colPendiente) { this.aplicarAccionColaborador(this.colPendiente.accion, this.colPendiente.id); }
                },
                aplicarAccionColaborador: function (accion, id) {
                    var c       = this.col;
                    var vigente = c ? VG.versionEn(c.versiones, HOY) : null;
                    this.colPendiente = null;
                    if (!c || accion === 'CERRAR') { this.ocultarModalColaborador(); return; }
                    if (accion === 'NUEVO') {
                        /* Copia el horario que rige hoy y sugiere la fecha */
                        this.verVersionColaborador(vigente);
                        c.modo          = 'NUEVO';
                        c.versionID     = null;
                        c.validFrom     = fechaSugerida(this.anio);
                        c.validFromBase = c.validFrom;
                    } else if (accion === 'CANCELAR') {
                        this.verVersionColaborador(vigente);
                    } else {
                        this.verVersionColaborador(this.buscarVersion(c, id));
                        if (accion === 'CORREGIR') { c.modo = 'CORREGIR'; }
                        if (accion === 'ELIMINAR') { c.confirmandoBaja = id; return; }
                    }
                    this.subirModal('#rhrModalColaborador');
                },
                /* Carga una versión del historial en solo lectura (null = hoy no rige ninguna) */
                verVersionColaborador: function (version) {
                    var c = this.col;
                    var h = version ? c.history.filter(function (x) { return aNumero(x.employeeScheduleID) === version.id; })[0] : null;
                    if (h) {
                        c.scheduleSource   = aNumero(h.scheduleSource) === 2 ? 2 : 1;
                        c.toleranceMinutes = aNumero(h.toleranceMinutes);
                        c.days             = PH.desdeServidor(h.days);
                    }
                    c.modo               = 'VER';
                    c.versionID          = version ? version.id : null;
                    c.validFrom          = version ? version.desde : '';
                    c.validFromBase      = c.validFrom;
                    c.entendido          = false;
                    c.confirmandoBaja    = null;
                    c.firma              = firmaColaborador(c);
                    this.colErrorGuardar = '';
                    this.colErrores      = {};
                },
                ocultarModalColaborador: function () {
                    this.colPendiente = null;
                    $('#rhrModalColaborador').modal('hide');
                },
                abrirColaborador: async function (entityID) {
                    var id = aNumero(entityID);
                    if (id <= 0) { return; }
                    var mia = ++secCol;
                    this.colUltimoID     = id;
                    this.colCargandoUno  = true;
                    this.colErrorUno     = '';
                    this.colErrorGuardar = '';
                    this.colErrores      = {};
                    this.colPendiente    = null;
                    var json = await llamar('getEmployeeSchedule', { entityID: id, year: this.anio });
                    if (mia !== secCol) { return; }
                    this.colCargandoUno = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.colErrorUno = json.message;
                        this.col         = null;
                        return;
                    }
                    /* Caso sin datos */
                    if (!json.data || typeof json.data !== 'object' || aNumero(json.data.entityID) <= 0) {
                        this.colErrorUno = 'No se recibió el horario del colaborador. Intente de nuevo.';
                        this.col         = null;
                        return;
                    }
                    /* Caso con datos */
                    var c = crearColaborador(json.data);
                    /* Sin historial se arma la base con lo que rige hoy */
                    if (c.history.length === 0) {
                        c.history = [{ employeeScheduleID: 0, validFrom: null, validTo: null, isBase: true, status: 'CURRENT', scheduleSource: c.scheduleSource, toleranceMinutes: c.toleranceMinutes, days: c.days, weeklyHours: null }];
                    }
                    c.versiones = versionesColaborador(c.history);
                    this.col    = c;
                    this.verVersionColaborador(VG.versionEn(c.versiones, HOY));
                },
                /* Cerrar (✕, Esc o Cerrar): si hay cambios se pide confirmar dentro del modal */
                cerrarColaborador: function () {
                    if (this.colGuardando) { return; }
                    if (!this.col) { this.ocultarModalColaborador(); return; }
                    this.accionColaborador('CERRAR', null);
                },
                /* Copia los tramos del departamento (o GENERAL) al horario propio */
                partirDelDepartamento: function () {
                    if (!this.col || !this.col.departmentSchedule) { return; }
                    this.col.days = PH.desdeServidor(this.col.departmentDays);
                    if (aNumero(this.col.toleranceMinutes) === 0) {
                        this.col.toleranceMinutes = aNumero(this.col.departmentSchedule.toleranceInMinutes);
                    }
                },
                guardarColaborador: async function () {
                    if (this.colGuardando || !this.col || this.col.modo === 'VER') { return; }
                    var c        = this.col;
                    var propio   = c.scheduleSource === 2;
                    var corrige  = c.modo === 'CORREGIR';
                    var version  = this.colVersion;
                    var errores  = {};
                    var msgs     = [];
                    var vigencia = VG.validar({ modo: c.modo, validFrom: c.validFrom, actual: version, versiones: c.versiones, hoy: HOY }, c.entendido);
                    if (vigencia !== '') { msgs.push(vigencia); }

                    /* Validaciones (mismas reglas que saveEmployeeSchedule) */
                    if (propio) {
                        var semana = PH.validarSemana(PH.prepararSemana(c.days));
                        if (!semana.ok) { errores.days = true; msgs.push(semana.mensaje); }
                        if (!enteroValido(c.toleranceMinutes, 240)) { errores.toleranceMinutes = true; msgs.push('La tolerancia debe ser un entero de 0 a 240 minutos.'); }
                    }
                    this.colErrores = errores;
                    if (msgs.length > 0) {
                        this.colErrorGuardar = msgs.join(' ');
                        this.subirModal('#rhrModalColaborador');
                        return;
                    }
                    this.colErrorGuardar = '';

                    var datos = { entityID: c.entityID, mode: corrige ? 'FIX' : 'NEW', validFrom: c.validFrom, scheduleSource: String(c.scheduleSource) };
                    var days  = null;
                    if (corrige) {
                        datos.employeeScheduleID = c.versionID;
                        /* La base rige desde el inicio: no lleva fecha */
                        if (version && version.esBase) { datos.validFrom = null; }
                    }
                    if (propio) {
                        days                   = PH.paraEnviar(c.days);
                        datos.toleranceMinutes = Math.round(aNumero(c.toleranceMinutes));
                        datos.days             = days;
                    }

                    this.colGuardando = true;
                    var json = await llamar('saveEmployeeSchedule', datos);
                    this.colGuardando = false;
                    /* Si mientras tanto se abrió otro colaborador, la respuesta ya no aplica */
                    if (!this.col || this.col.entityID !== c.entityID) { return; }

                    /* Caso error */
                    if (json.error === true) {
                        this.colErrorGuardar = json.message;
                        this.subirModal('#rhrModalColaborador');
                        return;
                    }
                    /* Caso sin datos */
                    var r = (json.data && typeof json.data === 'object') ? json.data : null;
                    if (!r || aNumero(r.entityID) !== c.entityID) {
                        this.colErrorGuardar = 'El servidor no confirmó el horario guardado. Vuelva a abrir el colaborador para verificarlo.';
                        this.subirModal('#rhrModalColaborador');
                        return;
                    }
                    /* Caso con datos */
                    var semanal = r.weeklyHours === null || r.weeklyHours === undefined ? null : aNumero(r.weeklyHours);
                    notificar('Horario de ' + c.name + (corrige ? ' corregido' : ' guardado') + (datos.validFrom ? ', vigente desde el ' + datos.validFrom : '') + ': ' +
                        (propio ? 'horario propio' : 'usa el horario del departamento') + (semanal === null ? '.' : ', ' + pv2Fmt(semanal) + ' h por semana.'), 'success');
                    this.avisar(r.warning ? c.name + ': ' + r.warning : '');
                    /* Guardado: se cierra el modal; la lista se vuelve a leer porque un horario programado aún no cambia lo que aplica hoy */
                    this.verVersionColaborador(VG.versionEn(c.versiones, HOY));
                    this.ocultarModalColaborador();
                    if (this.colBuscado) { this.buscarColaboradores(); }
                },
                /* Elimina una vigencia del colaborador (nunca la base); la anterior se extiende */
                eliminarHorarioColaborador: async function (id) {
                    var c = this.col;
                    if (!c || this.colGuardando || aNumero(id) <= 0) { return; }
                    this.colGuardando = true;
                    var json = await llamar('deleteEmployeeSchedule', { entityID: c.entityID, employeeScheduleID: id });
                    this.colGuardando = false;
                    if (!this.col || this.col.entityID !== c.entityID) { return; }

                    /* Caso error */
                    if (json.error === true) {
                        this.col.confirmandoBaja = null;
                        this.colErrorGuardar     = json.message;
                        this.subirModal('#rhrModalColaborador');
                        return;
                    }
                    /* Caso sin datos / con datos: se vuelve a leer el historial dentro del mismo modal */
                    notificar('Horario de ' + c.name + ' eliminado.', 'success');
                    this.avisar(json.data && json.data.warning ? c.name + ': ' + json.data.warning : '');
                    if (this.colBuscado) { this.buscarColaboradores(); }
                    await this.abrirColaborador(c.entityID);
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
                /* Desde la ficha del colaborador: ?tab=colaborador&entityID=123 abre su horario */
                if (parametroUrl('tab') === 'colaborador') {
                    var entityID    = parseInt(parametroUrl('entityID'), 10);
                    this.colInicial = isNaN(entityID) || entityID <= 0 ? 0 : entityID;
                    this.abrirPestanaColaborador();
                }
                this.cargar(this.anio);

                /* Al terminar de cerrarse cada modal se suelta lo que estaba en edición */
                var self = this;
                $('#rhrModalHorario').on('hidden.bs.modal', function () {
                    self.editDepID  = null;
                    self.tPendiente = null;
                });
                $('#rhrModalColaborador').on('hidden.bs.modal', function () {
                    /* Descarta una carga del colaborador que aún no haya respondido */
                    secCol++;
                    self.col             = null;
                    self.colCargandoUno  = false;
                    self.colErrorUno     = '';
                    self.colErrorGuardar = '';
                    self.colErrores      = {};
                    self.colPendiente    = null;
                });
            }
        });

        /* Editor de la semana por tramos (schedule_editor_component.php) */
        app.component('rhr-hora-texto', window.RhrHoraTexto);
        app.component('rhr-schedule-editor', window.RhrScheduleEditor);
        /* Bloque "Vigente desde" e historial, iguales en los dos modales */
        app.component('rhr-vigencia', window.RhrVigencia);
        app.component('rhr-vigencia-historial', window.RhrVigenciaHistorial);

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
        if (typeof Vue === 'undefined' || !window.PosmeHorario || !window.RhrScheduleEditor) {
            var contenedor = document.getElementById('app');
            contenedor.style.visibility = 'visible';
            contenedor.textContent = 'No se pudo cargar la pantalla. Verifique su conexión a internet y recargue la página.';
            return;
        }
        montar();
    });
}());
</script>
