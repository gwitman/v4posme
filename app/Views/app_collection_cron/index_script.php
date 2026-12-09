<?php
    /**
     * Devuelve el valor listo para incrustar en un script: si el controlador ya lo
     * codificó como JSON (cadena) se usa tal cual; si llega como arreglo u objeto se codifica aquí.
     *
     * @param mixed  $valor   Valor recibido del controlador.
     * @param string $defecto JSON a usar si no llegó nada.
     * @return string
     */
    $crnJson = function ($valor, $defecto) {
        if ($valor === null || $valor === "") {
            return $defecto;
        }
        if (is_string($valor)) {
            return $valor;
        }
        $json = json_encode($valor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return $json === false ? $defecto : $json;
    };
?>
<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
(function () {
    'use strict';

    var URL_BASE = '<?php echo base_url(); ?>/app_collection_cron/';

    /* Datos del controlador (JSON ya seguro para script) */
    var CONFIG_SERVIDOR = <?php echo $crnJson($objConfig ?? null, '{}'); ?>;
    var JOBS_SERVIDOR   = <?php echo $crnJson($objJobs ?? null, '[]'); ?>;

    var MENSAJE_SESION = 'El servidor no respondió como se esperaba. Es posible que su sesión haya vencido: recargue la página e inicie sesión.';
    var MENSAJE_RED    = 'Error de conexión con el servidor. Verifique su red e intente de nuevo.';
    var MENSAJE_FALLA  = 'No se pudo completar la operación.';

    /* Reglas del contrato */
    var REGEX_SLUG      = /^[a-z0-9_]{3,50}$/;
    var REGEX_HORA      = /^([01]\d|2[0-3]):[0-5]\d$/;
    var MINUTOS_VALIDOS = [5, 10, 15, 20, 30];
    var MAX_PLANTILLA   = 1000;
    var MAX_PREVIEW     = 20;

    /* Días en el orden en que se muestran (lunes primero); el valor sigue a cron-job.org: 0 = domingo */
    var DIAS_SEMANA = [
        { valor: 1, corto: 'Lun', nombre: 'Lunes' },
        { valor: 2, corto: 'Mar', nombre: 'Martes' },
        { valor: 3, corto: 'Mié', nombre: 'Miércoles' },
        { valor: 4, corto: 'Jue', nombre: 'Jueves' },
        { valor: 5, corto: 'Vie', nombre: 'Viernes' },
        { valor: 6, corto: 'Sáb', nombre: 'Sábado' },
        { valor: 0, corto: 'Dom', nombre: 'Domingo' }
    ];

    /* Textos amigables para las opciones de los parámetros tipo select */
    var ETIQUETAS_OPCION = {
        atrasada:  'Cuotas atrasadas',
        porvencer: 'Cuotas por vencer'
    };

    /**
     * Parámetros que solo aplican con cierto valor de otro parámetro del mismo tipo.
     * Los ocultos se siguen enviando (con su valor o el predeterminado).
     */
    var VISIBILIDAD = {
        cuotaamortizacion: {
            campo: 'mode',
            reglas: {
                minDaysLate:   ['atrasada'],
                maxDaysLate:   ['atrasada'],
                everyDays:     ['atrasada'],
                daysBeforeDue: ['porvencer'],
                onlyLate:      ['porvencer']
            }
        }
    };

    /* Etiquetas de las claves del resumen de la última ejecución */
    var ETIQUETAS_RESUMEN = {
        candidatos: 'Candidatos', candidates: 'Candidatos',
        encolados:  'Encolados',  queued:     'Encolados',
        omitidos:   'Omitidos',   skipped:    'Omitidos'
    };

    /* ---------------- Utilidades ---------------- */

    function escaparHtml(texto) {
        return String(texto === null || texto === undefined ? '' : texto)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /* El toast pinta con innerHTML: todo texto se escapa antes de entregarlo */
    function notificar(mensaje, tipo) {
        fnShowNotification(escaparHtml(mensaje), tipo);
    }

    function aBooleano(valor) {
        return valor === true || valor === 1 || valor === '1' || String(valor).toLowerCase() === 'true';
    }

    function aEntero(valor, defecto) {
        var numero = parseInt(valor, 10);
        return isNaN(numero) ? defecto : numero;
    }

    function texto(valor) {
        return (valor === null || valor === undefined) ? '' : String(valor);
    }

    function esObjeto(valor) {
        return !!valor && typeof valor === 'object' && !Array.isArray(valor);
    }

    /* Entero con separador de miles (conteos): 1,250 */
    function formatoEntero(valor) {
        var numero = Math.round(pv2Num(valor));
        var signo  = numero < 0 ? '-' : '';
        return signo + String(Math.abs(numero)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function copiar(valor) {
        return JSON.parse(JSON.stringify(valor === undefined ? null : valor));
    }

    /* Nombre entendible -> nombre de sistema: minúsculas, sin acentos, guion bajo, máximo 50 */
    function generarSlug(nombre) {
        var valor = texto(nombre);
        if (valor.normalize) {
            valor = valor.normalize('NFD').replace(/[̀-ͯ]/g, '');
        }
        return valor.toLowerCase()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .substring(0, 50)
            .replace(/_+$/g, '');
    }

    /* ---------------- Normalización de datos del servidor ---------------- */

    /**
     * Normaliza la definición de un parámetro de tipo.
     *
     * @param {Object} param {key,label,type,min,max,default,options}
     * @return {Object|null}
     */
    function normalizarParametro(param) {
        if (!param || !param.key) { return null; }
        var tipo = String(param.type || 'int').toLowerCase();
        if (tipo !== 'bool' && tipo !== 'select') { tipo = 'int'; }
        var salida = {
            key:     String(param.key),
            label:   String(param.label || param.key),
            type:    tipo,
            min:     aEntero(param.min, 0),
            max:     aEntero(param.max, 999999),
            options: Array.isArray(param.options) ? param.options : []
        };
        if (tipo === 'bool') {
            salida['default'] = aBooleano(param['default']);
        } else if (tipo === 'select') {
            salida['default'] = texto(param['default']);
        } else {
            salida['default'] = aEntero(param['default'], salida.min);
        }
        return salida;
    }

    function normalizarTipos(lista) {
        if (!Array.isArray(lista)) { return []; }
        return lista.filter(function (item) {
            return item && item.code;
        }).map(function (item) {
            var variables = Array.isArray(item.variables) ? item.variables : [];
            return {
                code:            String(item.code),
                label:           String(item.label || item.code),
                params:          (Array.isArray(item.params) ? item.params : []).map(normalizarParametro).filter(Boolean),
                /* Las variables pueden llegar como texto o como {name,label} */
                variables:       variables.map(function (v) { return esObjeto(v) ? texto(v.name) : texto(v); }).filter(Boolean),
                defaultTemplate: texto(item.defaultTemplate)
            };
        });
    }

    /**
     * Configuración de la pantalla (objConfig).
     *
     * @param {Object} datos {apiKeyConfigured, queueCronActive, cronBaseUrl, minMinutes, maxJobs, types}
     * @return {Object}
     */
    function normalizarConfig(datos) {
        var origen = esObjeto(datos) ? datos : {};
        var minimo = aEntero(origen.minMinutes, 5);
        var maximo = aEntero(origen.maxJobs, 20);
        return {
            apiKeyConfigured: aBooleano(origen.apiKeyConfigured),
            queueCronActive:  aBooleano(origen.queueCronActive),
            cronBaseUrl:      texto(origen.cronBaseUrl),
            minMinutes:       minimo < 1 ? 5 : minimo,
            maxJobs:          maximo < 1 ? 20 : maximo,
            types:            normalizarTipos(origen.types)
        };
    }

    function normalizarHorario(datos) {
        var origen = esObjeto(datos) ? datos : {};
        var modo   = String(origen.mode || 'daily');
        if (['daily', 'hours', 'minutes', 'weekdays'].indexOf(modo) === -1) { modo = 'daily'; }
        return {
            mode:     modo,
            time:     REGEX_HORA.test(texto(origen.time)) ? texto(origen.time) : '08:00',
            every:    aEntero(origen.every, 0),
            weekdays: (Array.isArray(origen.weekdays) ? origen.weekdays : []).map(function (d) { return aEntero(d, -1); }).filter(function (d) { return d >= 0 && d <= 6; })
        };
    }

    /**
     * Normaliza un Job del contrato.
     *
     * @param {Object} datos Job recibido del servidor.
     * @return {Object|null}
     */
    function normalizarJob(datos) {
        if (!esObjeto(datos)) { return null; }
        var estado = esObjeto(datos.status) ? datos.status : {};
        var tipos  = Array.isArray(datos.types) ? datos.types : texto(datos.types).split(',');
        var state  = texto(estado.state).toUpperCase() || 'CONFIGURADO';
        return {
            jobID:      aEntero(datos.jobID, 0),
            name:       texto(datos.name),
            systemName: texto(datos.systemName),
            types:      tipos.map(function (t) { return texto(t).trim(); }).filter(Boolean),
            schedule:   normalizarHorario(datos.schedule),
            params:     esObjeto(datos.params) ? datos.params : {},
            templates:  esObjeto(datos.templates) ? datos.templates : {},
            status: {
                state:       state,
                active:      state === 'ACTIVO' || (aBooleano(estado.active) && state !== 'BAJA'),
                cronJobId:   texto(estado.cronJobId),
                url:         texto(estado.url),
                createdOn:   texto(estado.createdOn),
                lastRun:     texto(estado.lastRun),
                lastSummary: texto(estado.lastSummary)
            }
        };
    }

    /* Acepta un arreglo de jobs o un objeto {jobs:[...]} */
    function normalizarJobs(datos) {
        var lista = Array.isArray(datos) ? datos : (esObjeto(datos) && Array.isArray(datos.jobs) ? datos.jobs : []);
        return lista.map(normalizarJob).filter(function (job) { return job && job.jobID > 0; });
    }

    /* ---------------- Comunicación con el servidor ---------------- */

    /**
     * Interpreta la respuesta del servidor. Nunca lanza excepción: cualquier falla
     * (HTML por sesión vencida, JSON inválido) vuelve como {error:true, message}.
     *
     * @param {Response} res Respuesta de fetch.
     * @return {Promise<Object>}
     */
    async function leerRespuesta(res) {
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

    /**
     * POST JSON al controlador; las fallas de red vuelven como {error:true, message}.
     *
     * @param {string} metodo Método de app_collection_cron.
     * @param {Object} datos Cuerpo de la petición.
     * @return {Promise<Object>}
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
        return leerRespuesta(res);
    }

    /* ---------------- Horario ---------------- */

    function nombresDias(lista) {
        return DIAS_SEMANA.filter(function (dia) {
            return lista.indexOf(dia.valor) !== -1;
        }).map(function (dia) {
            return dia.corto;
        });
    }

    /* Horas del día en que corre un job "cada N horas desde HH:mm" */
    function horasDelDia(hora, cada) {
        var partes = hora.split(':');
        var inicio = aEntero(partes[0], 0);
        var salida = [];
        for (var h = inicio; h < 24; h += cada) {
            salida.push((h < 10 ? '0' : '') + h + ':' + partes[1]);
        }
        return salida;
    }

    /**
     * Texto legible del horario de un job.
     *
     * @param {Object} horario {mode,time,every,weekdays}
     * @return {string}
     */
    function textoHorario(horario) {
        var h    = horario || {};
        var hora = REGEX_HORA.test(texto(h.time)) ? h.time : '--:--';
        var cada = aEntero(h.every, 0);
        if (h.mode === 'hours') {
            if (cada < 1 || hora === '--:--') { return 'Cada cierta cantidad de horas (sin configurar)'; }
            var horas = horasDelDia(hora, cada);
            var base  = 'Cada ' + cada + (cada === 1 ? ' hora' : ' horas') + ' desde las ' + hora;
            return horas.length <= 6 ? base + ': ' + horas.join(', ') : base + ' (' + horas.length + ' veces al día)';
        }
        if (h.mode === 'minutes') {
            return cada > 0 ? 'Cada ' + cada + ' minutos, todo el día' : 'Cada cierta cantidad de minutos (sin configurar)';
        }
        if (h.mode === 'weekdays') {
            var dias = nombresDias(Array.isArray(h.weekdays) ? h.weekdays : []);
            if (dias.length === 0) { return 'Sin días seleccionados'; }
            if (dias.length === 7) { return 'Todos los días a las ' + hora; }
            return dias.join(', ') + ' a las ' + hora;
        }
        return 'Todos los días a las ' + hora;
    }

    /* ---------------- Formulario ---------------- */

    function formularioVacio(config) {
        var minutos = MINUTOS_VALIDOS.filter(function (n) { return n >= config.minMinutes; });
        return {
            jobID:        0,
            name:         '',
            systemName:   '',
            slugManual:   false,
            activo:       false,
            types:        [],
            mode:         'daily',
            time:         '08:00',
            everyHours:   4,
            everyMinutes: minutos.length > 0 ? minutos[minutos.length - 1] : 30,
            weekdays:     [1, 2, 3, 4, 5],
            params:       {},
            templates:    {},
            /* Datos de tipos que la pantalla no conoce (fase 2): se conservan tal cual al guardar */
            extraParams:    {},
            extraTemplates: {}
        };
    }

    /* Valores de los parámetros de un tipo: los guardados encima de los predeterminados */
    function parametrosConDefecto(tipo, guardados) {
        var origen = esObjeto(guardados) ? guardados : {};
        var salida = {};
        tipo.params.forEach(function (param) {
            var valor = origen.hasOwnProperty(param.key) ? origen[param.key] : param['default'];
            if (param.type === 'bool') {
                salida[param.key] = aBooleano(valor);
            } else if (param.type === 'select') {
                salida[param.key] = texto(valor);
            } else {
                salida[param.key] = aEntero(valor, param['default']);
            }
        });
        return salida;
    }

    function montar() {
        Vue.createApp({
            template: '#crnTemplate',
            data: function () {
                var config = normalizarConfig(CONFIG_SERVIDOR);
                return {
                    config:      config,
                    jobs:        normalizarJobs(JOBS_SERVIDOR),
                    diasSemana:  DIAS_SEMANA,
                    refrescando: false,
                    errorLista:  '',
                    /* Acción en curso por job: create | stop | test | delete */
                    procesando:  {},
                    form:        formularioVacio(config),
                    modal:       { abierto: false, guardando: false, errores: [] },
                    prueba:      { abierta: false, cargando: false, error: '', nombre: '', summary: { candidates: 0, queued: 0, skipped: 0 }, preview: [] }
                };
            },
            computed: {
                kpis: function () {
                    var salida = { total: this.jobs.length, activos: 0, baja: 0, configurados: 0 };
                    this.jobs.forEach(function (job) {
                        if (job.status.state === 'ACTIVO') { salida.activos++; }
                        else if (job.status.state === 'BAJA') { salida.baja++; }
                        else { salida.configurados++; }
                    });
                    return salida;
                },
                puedeCrear: function () {
                    return this.config.types.length > 0 && this.jobs.length < this.config.maxJobs;
                },
                motivoNoCrear: function () {
                    if (this.config.types.length === 0) { return 'No hay tipos de recordatorio disponibles.'; }
                    if (this.jobs.length >= this.config.maxJobs) { return 'Llegó al máximo de ' + this.config.maxJobs + ' jobs.'; }
                    return '';
                },
                /* Tipos activos en el formulario, en el orden de config.types */
                tiposSeleccionados: function () {
                    var seleccion = this.form.types;
                    return this.config.types.filter(function (tipo) {
                        return seleccion.indexOf(tipo.code) !== -1;
                    });
                },
                opcionesHoras: function () {
                    var salida = [];
                    for (var n = 1; n <= 23; n++) { salida.push(n); }
                    return salida;
                },
                opcionesMinutos: function () {
                    var minimo = this.config.minMinutes;
                    var lista  = MINUTOS_VALIDOS.filter(function (n) { return n >= minimo; });
                    return lista.length > 0 ? lista : [30];
                },
                horarioForm: function () {
                    return this.construirHorario();
                },
                /* Vista previa de la URL; el token real nunca llega a la pantalla */
                urlPrevia: function () {
                    var slug  = this.form.systemName || 'nombre_de_sistema';
                    var tipos = this.ordenarTipos(this.form.types);
                    return this.config.cronBaseUrl + slug + '/typeJob/' + (tipos.length > 0 ? tipos.join(',') : '...') + '/token/****';
                }
            },
            watch: {
                /* Si el mínimo de minutos deja fuera el valor elegido, se toma el primero permitido */
                'form.mode': function (modo) {
                    if (modo === 'minutes' && this.opcionesMinutos.indexOf(this.form.everyMinutes) === -1) {
                        this.form.everyMinutes = this.opcionesMinutos[this.opcionesMinutos.length - 1];
                    }
                }
            },
            methods: {
                entero: function (valor) { return formatoEntero(valor); },
                token: function (nombre) { return '{' + nombre + '}'; },
                horarioLegible: function (horario) { return textoHorario(horario); },

                etiquetaTipo: function (codigo) {
                    var tipo = this.config.types.find(function (t) { return t.code === codigo; });
                    return tipo ? tipo.label : texto(codigo);
                },
                textoEstado: function (estado) {
                    if (estado === 'ACTIVO') { return 'Activo'; }
                    if (estado === 'BAJA') { return 'En baja'; }
                    return 'Configurado';
                },
                claseEstado: function (estado) {
                    if (estado === 'ACTIVO') { return 'is-ok'; }
                    if (estado === 'BAJA') { return 'is-bad'; }
                    return 'is-info';
                },
                /* Fecha de la última ejecución: lastRun o la parte antes de "|" del resumen */
                ultimaEjecucion: function (job) {
                    if (job.status.lastRun) { return job.status.lastRun; }
                    var resumen = job.status.lastSummary;
                    return resumen.indexOf('|') !== -1 ? resumen.split('|')[0] : '';
                },
                /* "candidatos=40;encolados=38;omitidos=2" -> chips; si no tiene ese formato se muestra tal cual */
                resumenPartes: function (job) {
                    var resumen = job.status.lastSummary;
                    if (!resumen) { return []; }
                    if (resumen.indexOf('|') !== -1) { resumen = resumen.substring(resumen.indexOf('|') + 1); }
                    var self   = this;
                    var partes = [];
                    resumen.split(';').forEach(function (parte) {
                        var posicion = parte.indexOf('=');
                        if (posicion < 1) { return; }
                        var clave = parte.substring(0, posicion).trim();
                        var valor = parte.substring(posicion + 1).trim();
                        partes.push({
                            clave:    clave,
                            etiqueta: ETIQUETAS_RESUMEN[clave.toLowerCase()] || clave,
                            valor:    /^-?\d+$/.test(valor) ? self.entero(valor) : valor
                        });
                    });
                    if (partes.length === 0 && resumen.trim() !== '') {
                        partes.push({ clave: 'resumen', etiqueta: 'Resumen', valor: resumen.trim() });
                    }
                    return partes;
                },
                ocupado: function (job) {
                    return !!this.procesando[job.jobID];
                },
                marcarProceso: function (jobID, accion) {
                    this.procesando[jobID] = accion;
                },
                /* Reemplaza o agrega un job en la lista */
                ponerJob: function (datos) {
                    var job = normalizarJob(datos);
                    if (!job || job.jobID <= 0) { return false; }
                    var indice = this.jobs.findIndex(function (j) { return j.jobID === job.jobID; });
                    if (indice === -1) { this.jobs.push(job); } else { this.jobs.splice(indice, 1, job); }
                    return true;
                },
                ordenarTipos: function (lista) {
                    var orden = this.config.types.map(function (t) { return t.code; });
                    return lista.slice().sort(function (a, b) {
                        var ia = orden.indexOf(a);
                        var ib = orden.indexOf(b);
                        return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
                    });
                },

                /* ---------------- Lista ---------------- */

                /* Estado de todos los jobs (cronJobStatus); silencioso = sin toast de error */
                refrescar: async function (silencioso) {
                    if (this.refrescando) { return; }
                    this.refrescando = true;
                    var json = await llamar('cronJobStatus', {});
                    this.refrescando = false;

                    /* Error */
                    if (json.error === true) {
                        this.errorLista = json.message;
                        if (!silencioso) { notificar(json.message, 'error'); }
                        return;
                    }
                    this.errorLista = '';
                    if (json.queueCronActive !== undefined) {
                        this.config.queueCronActive = aBooleano(json.queueCronActive);
                    }
                    /* Sin datos: la pantalla muestra el estado vacío */
                    if (!Array.isArray(json.jobs) || json.jobs.length === 0) {
                        this.jobs = [];
                        return;
                    }
                    /* Con datos */
                    this.jobs = normalizarJobs(json.jobs);
                },
                /* Lista completa (getJobs) cuando una respuesta no trae el job */
                cargarJobs: async function () {
                    var json = await llamar('getJobs', {});
                    if (json.error === true) { notificar(json.message, 'error'); return; }
                    this.jobs = normalizarJobs(json.jobs);
                },

                /* ---------------- Acciones por job ---------------- */

                levantar: function (job) {
                    if (this.ocupado(job)) { return; }
                    if (!this.config.apiKeyConfigured) {
                        notificar('Falta configurar el parámetro CXC_ADVERTISING_CRONJOB_API_KEY.', 'warning');
                        return;
                    }
                    var self = this;
                    /* fnShowConfirm ya codifica el texto al pintarlo con $.tmpl: aquí no se escapa */
                    fnShowConfirm(
                        'Levantar job',
                        'Se registrará «' + job.name + '» en cron-job.org con el horario: ' + textoHorario(job.schedule) + '. ¿Desea continuar?',
                        function () { self.ejecutarLevantar(job); }
                    );
                },
                ejecutarLevantar: async function (job) {
                    this.marcarProceso(job.jobID, 'create');
                    var json = await llamar('cronJobCreate', { jobID: job.jobID });
                    this.marcarProceso(job.jobID, '');

                    /* Error */
                    if (json.error === true) { notificar(json.message, 'error'); return; }
                    /* Sin datos: se vuelve a consultar el estado */
                    if (!json.job || !this.ponerJob(json.job)) { await this.refrescar(true); }
                    /* Con datos */
                    if (json.created === false) {
                        notificar('No se registró el job en cron-job.org. Revise el estado e intente de nuevo.', 'warning');
                        return;
                    }
                    notificar('Job levantado: se ejecutará según su horario.', 'success');
                },
                detener: function (job) {
                    if (this.ocupado(job)) { return; }
                    var self = this;
                    fnShowConfirm(
                        'Detener job',
                        'Se dará de baja «' + job.name + '» en cron-job.org y dejará de enviar recordatorios. ¿Desea continuar?',
                        function () { self.ejecutarDetener(job); }
                    );
                },
                ejecutarDetener: async function (job) {
                    this.marcarProceso(job.jobID, 'stop');
                    var json = await llamar('cronJobDelete', { jobID: job.jobID });
                    this.marcarProceso(job.jobID, '');

                    if (json.error === true) { notificar(json.message, 'error'); return; }
                    if (!json.job || !this.ponerJob(json.job)) { await this.refrescar(true); }
                    notificar('Job detenido.', 'success');
                },
                eliminar: function (job) {
                    if (this.ocupado(job)) { return; }
                    var self  = this;
                    var aviso = job.status.active ? ' Está activo: primero se dará de baja en cron-job.org.' : '';
                    fnShowConfirm(
                        'Eliminar job',
                        'Se eliminará «' + job.name + '».' + aviso + ' Esta acción no se puede deshacer. ¿Desea continuar?',
                        function () { self.ejecutarEliminar(job); }
                    );
                },
                ejecutarEliminar: async function (job) {
                    this.marcarProceso(job.jobID, 'delete');
                    var json = await llamar('delete', { jobID: job.jobID });
                    this.marcarProceso(job.jobID, '');

                    if (json.error === true) { notificar(json.message, 'error'); return; }
                    this.jobs = this.jobs.filter(function (j) { return j.jobID !== job.jobID; });
                    notificar('Job eliminado.', 'success');
                },

                /* Simulación del job (dryRun en el servidor): no encola ni marca */
                probar: async function (job) {
                    if (this.ocupado(job)) { return; }
                    this.prueba = { abierta: true, cargando: true, error: '', nombre: job.name, summary: { candidates: 0, queued: 0, skipped: 0 }, preview: [] };
                    this.bloquearFondo(true);
                    this.marcarProceso(job.jobID, 'test');
                    var json = await llamar('testRun', { jobID: job.jobID });
                    this.marcarProceso(job.jobID, '');
                    this.prueba.cargando = false;

                    /* Error */
                    if (json.error === true) { this.prueba.error = json.message; return; }
                    /* Sin datos / con datos: la ventana muestra el vacío o la lista */
                    var resumen = esObjeto(json.summary) ? json.summary : {};
                    this.prueba.summary = {
                        candidates: aEntero(resumen.candidates, 0),
                        queued:     aEntero(resumen.queued, 0),
                        skipped:    aEntero(resumen.skipped, 0)
                    };
                    this.prueba.preview = (Array.isArray(json.preview) ? json.preview : []).slice(0, MAX_PREVIEW).map(function (item) {
                        return { type: texto(item && item.type), phoneNumber: texto(item && item.phoneNumber), mensaje: texto(item && item.mensaje) };
                    });
                },
                cerrarPrueba: function () {
                    this.prueba.abierta = false;
                    this.bloquearFondo(false);
                },

                /* ---------------- Ventana Nuevo / Editar ---------------- */

                bloquearFondo: function (bloquear) {
                    document.body.classList.toggle('crn-modal-open', !!bloquear);
                },
                abrirNuevo: function () {
                    if (!this.puedeCrear) {
                        if (this.motivoNoCrear) { notificar(this.motivoNoCrear, 'warning'); }
                        return;
                    }
                    this.form = formularioVacio(this.config);
                    /* Con un solo tipo disponible se activa de una vez */
                    if (this.config.types.length === 1) { this.alternarTipo(this.config.types[0].code, true); }
                    this.abrirModal();
                },
                abrirEditar: function (job) {
                    var self = this;
                    var form = formularioVacio(this.config);
                    form.jobID      = job.jobID;
                    form.name       = job.name;
                    form.systemName = job.systemName;
                    form.slugManual = true;
                    form.activo     = job.status.active;
                    form.types      = job.types.slice();
                    form.mode       = job.schedule.mode;
                    form.time       = job.schedule.time;
                    form.weekdays   = job.schedule.weekdays.slice();
                    if (job.schedule.mode === 'hours' && job.schedule.every >= 1 && job.schedule.every <= 23) { form.everyHours = job.schedule.every; }
                    if (job.schedule.mode === 'minutes' && MINUTOS_VALIDOS.indexOf(job.schedule.every) !== -1) { form.everyMinutes = job.schedule.every; }
                    if (job.schedule.mode !== 'weekdays' && form.weekdays.length === 0) { form.weekdays = [1, 2, 3, 4, 5]; }

                    /* Parámetros y plantillas: tipos conocidos con predeterminados; desconocidos se conservan */
                    job.types.forEach(function (codigo) {
                        var tipo = self.config.types.find(function (t) { return t.code === codigo; });
                        if (tipo) {
                            form.params[codigo]    = parametrosConDefecto(tipo, job.params[codigo]);
                            form.templates[codigo] = job.templates.hasOwnProperty(codigo) ? texto(job.templates[codigo]) : tipo.defaultTemplate;
                        } else {
                            form.extraParams[codigo]    = copiar(job.params[codigo] || {});
                            form.extraTemplates[codigo] = texto(job.templates[codigo]);
                        }
                    });
                    this.form = form;
                    this.abrirModal();
                },
                abrirModal: function () {
                    this.modal = { abierto: true, guardando: false, errores: [] };
                    this.bloquearFondo(true);
                    var self = this;
                    this.$nextTick(function () {
                        if (self.$refs.nombre && !pv2IsMobile()) { self.$refs.nombre.focus(); }
                    });
                },
                cerrarModal: function () {
                    if (this.modal.guardando) { return; }
                    this.modal.abierto = false;
                    this.bloquearFondo(false);
                },
                /* Mientras el usuario no edite el nombre de sistema, se sugiere desde el nombre */
                sugerirSlug: function () {
                    if (this.form.jobID > 0 || this.form.slugManual) { return; }
                    this.form.systemName = generarSlug(this.form.name);
                },
                marcarSlugManual: function (evento) {
                    var valor = texto(evento && evento.target ? evento.target.value : this.form.systemName).trim().toLowerCase();
                    this.form.systemName = valor;
                    /* Si lo deja vacío vuelve a sugerirse desde el nombre */
                    this.form.slugManual = valor !== '';
                },
                tipoActivo: function (codigo) {
                    return this.form.types.indexOf(codigo) !== -1;
                },
                alternarTipo: function (codigo, activo) {
                    var tipo = this.config.types.find(function (t) { return t.code === codigo; });
                    if (!tipo) { return; }
                    if (!activo) {
                        /* Se conservan parámetros y plantilla por si lo vuelve a activar; no se envían */
                        this.form.types = this.form.types.filter(function (c) { return c !== codigo; });
                        return;
                    }
                    if (!this.form.params[codigo]) { this.form.params[codigo] = parametrosConDefecto(tipo, {}); }
                    if (!this.form.templates[codigo]) { this.form.templates[codigo] = tipo.defaultTemplate; }
                    if (this.form.types.indexOf(codigo) === -1) {
                        this.form.types = this.ordenarTipos(this.form.types.concat([codigo]));
                    }
                },
                parametroVisible: function (codigo, clave) {
                    var regla = VISIBILIDAD[codigo];
                    if (!regla || !regla.reglas[clave]) { return true; }
                    var valores = this.form.params[codigo] || {};
                    return regla.reglas[clave].indexOf(texto(valores[regla.campo])) !== -1;
                },
                opcionesParametro: function (param) {
                    return param.options.map(function (opcion) {
                        if (esObjeto(opcion)) {
                            var valor = texto(opcion.value !== undefined ? opcion.value : opcion.code);
                            return { value: valor, label: texto(opcion.label) || ETIQUETAS_OPCION[valor] || valor };
                        }
                        return { value: texto(opcion), label: ETIQUETAS_OPCION[texto(opcion)] || texto(opcion) };
                    });
                },
                largoPlantilla: function (codigo) {
                    return texto(this.form.templates[codigo]).length;
                },
                restaurarPlantilla: function (codigo) {
                    var tipo = this.config.types.find(function (t) { return t.code === codigo; });
                    if (tipo) { this.form.templates[codigo] = tipo.defaultTemplate; }
                },
                /* Inserta {variable} donde está el cursor del mensaje del tipo */
                insertarVariable: function (codigo, variable) {
                    var campo  = document.getElementById('crnT' + codigo);
                    var actual = texto(this.form.templates[codigo]);
                    var nuevo  = this.token(variable);
                    if (actual.length + nuevo.length > MAX_PLANTILLA) {
                        notificar('El mensaje no puede superar 1,000 caracteres.', 'warning');
                        return;
                    }
                    var inicio = (campo && typeof campo.selectionStart === 'number') ? campo.selectionStart : actual.length;
                    var fin    = (campo && typeof campo.selectionEnd === 'number') ? campo.selectionEnd : actual.length;
                    this.form.templates[codigo] = actual.substring(0, inicio) + nuevo + actual.substring(fin);
                    this.$nextTick(function () {
                        if (!campo) { return; }
                        campo.focus();
                        var posicion = inicio + nuevo.length;
                        try { campo.setSelectionRange(posicion, posicion); } catch (ex) { console.warn(ex); }
                    });
                },
                /* Variables escritas a mano que el tipo no reconoce */
                variablesDesconocidas: function (tipo) {
                    var encontradas = [];
                    var regex       = /\{([A-Za-z0-9_]+)\}/g;
                    var plantilla   = texto(this.form.templates[tipo.code]);
                    var coincidencia;
                    while ((coincidencia = regex.exec(plantilla)) !== null) {
                        var nombre = coincidencia[1];
                        if (tipo.variables.indexOf(nombre) === -1 && encontradas.indexOf(this.token(nombre)) === -1) {
                            encontradas.push(this.token(nombre));
                        }
                    }
                    return encontradas;
                },
                /* Horario del formulario con la forma del contrato {mode,time,every,weekdays} */
                construirHorario: function () {
                    var modo = this.form.mode;
                    return {
                        mode:     modo,
                        time:     texto(this.form.time).substring(0, 5),
                        every:    modo === 'hours' ? aEntero(this.form.everyHours, 0) : (modo === 'minutes' ? aEntero(this.form.everyMinutes, 0) : 0),
                        weekdays: modo === 'weekdays' ? this.form.weekdays.map(function (d) { return aEntero(d, -1); }).filter(function (d) { return d >= 0 && d <= 6; }).sort(function (a, b) { return a - b; }) : []
                    };
                },

                /**
                 * Validaciones de cliente (el servidor vuelve a validar todo).
                 *
                 * @return {Array<string>} Lista de errores; vacía si el formulario es válido.
                 */
                validar: function () {
                    var self    = this;
                    var errores = [];
                    var form    = this.form;
                    var nombre  = texto(form.name).trim();

                    /* Datos */
                    if (nombre.length < 3 || nombre.length > 100) { errores.push('El nombre debe tener entre 3 y 100 caracteres.'); }
                    if (!REGEX_SLUG.test(form.systemName)) {
                        errores.push('El nombre de sistema debe tener de 3 a 50 caracteres: solo minúsculas, números y guion bajo.');
                    } else if (form.jobID === 0 && this.jobs.some(function (j) { return j.systemName === form.systemName; })) {
                        errores.push('Ya existe un job con el nombre de sistema «' + form.systemName + '».');
                    }
                    if (form.jobID === 0 && this.jobs.length >= this.config.maxJobs) {
                        errores.push('Llegó al máximo de ' + this.config.maxJobs + ' jobs.');
                    }

                    /* Tipos */
                    if (form.types.length === 0) { errores.push('Active al menos un tipo de recordatorio.'); }

                    /* Frecuencia */
                    var horario = this.construirHorario();
                    if (horario.mode !== 'minutes' && !REGEX_HORA.test(horario.time)) { errores.push('Indique una hora válida (HH:mm).'); }
                    if (horario.mode === 'hours' && (horario.every < 1 || horario.every > 23)) { errores.push('La frecuencia en horas debe estar entre 1 y 23.'); }
                    if (horario.mode === 'minutes' && (MINUTOS_VALIDOS.indexOf(horario.every) === -1 || horario.every < this.config.minMinutes)) {
                        errores.push('La frecuencia en minutos debe ser ' + this.opcionesMinutos.join(', ') + '.');
                    }
                    if (horario.mode === 'weekdays' && horario.weekdays.length === 0) { errores.push('Seleccione al menos un día de la semana.'); }

                    /* Parámetros y plantilla de cada tipo */
                    this.tiposSeleccionados.forEach(function (tipo) {
                        var valores = form.params[tipo.code];
                        tipo.params.forEach(function (param) {
                            var visible = self.parametroVisible(tipo.code, param.key);
                            var valor   = valores[param.key];
                            if (param.type === 'int') {
                                var cadena = texto(valor).trim();
                                var valido = /^-?\d+$/.test(cadena) && aEntero(cadena, 0) >= param.min && aEntero(cadena, 0) <= param.max;
                                if (!valido) {
                                    /* Un campo oculto inválido vuelve a su valor predeterminado */
                                    if (!visible) { valores[param.key] = param['default']; return; }
                                    errores.push(tipo.label + ': «' + param.label + '» debe ser un número entero entre ' + formatoEntero(param.min) + ' y ' + formatoEntero(param.max) + '.');
                                }
                            } else if (param.type === 'select') {
                                var permitidos = self.opcionesParametro(param).map(function (o) { return o.value; });
                                if (permitidos.length > 0 && permitidos.indexOf(texto(valor)) === -1) {
                                    errores.push(tipo.label + ': seleccione una opción en «' + param.label + '».');
                                }
                            }
                        });

                        /* Rango de días de atraso */
                        if (valores.hasOwnProperty('minDaysLate') && valores.hasOwnProperty('maxDaysLate')) {
                            var minimo = aEntero(valores.minDaysLate, 0);
                            var maximo = aEntero(valores.maxDaysLate, 0);
                            if (minimo > maximo) {
                                if (self.parametroVisible(tipo.code, 'minDaysLate')) {
                                    errores.push(tipo.label + ': los días mínimos de atraso no pueden ser mayores que los máximos.');
                                } else {
                                    var defectos = parametrosConDefecto(tipo, {});
                                    valores.minDaysLate = defectos.minDaysLate;
                                    valores.maxDaysLate = defectos.maxDaysLate;
                                }
                            }
                        }

                        var plantilla = texto(form.templates[tipo.code]);
                        if (plantilla.trim() === '') { errores.push(tipo.label + ': escriba el mensaje.'); }
                        if (plantilla.length > MAX_PLANTILLA) { errores.push(tipo.label + ': el mensaje no puede superar 1,000 caracteres.'); }
                    });
                    return errores;
                },
                /* Cuerpo de save con la forma del contrato: {job:{jobID,name,systemName,types,schedule,params,templates}} */
                construirPayload: function () {
                    var form      = this.form;
                    var tipos     = this.ordenarTipos(form.types);
                    var params    = {};
                    var templates = {};
                    var self      = this;
                    tipos.forEach(function (codigo) {
                        var tipo = self.config.types.find(function (t) { return t.code === codigo; });
                        if (!tipo) {
                            params[codigo]    = form.extraParams[codigo] || {};
                            templates[codigo] = texto(form.extraTemplates[codigo]);
                            return;
                        }
                        var valores = {};
                        tipo.params.forEach(function (param) {
                            var valor = form.params[codigo][param.key];
                            if (param.type === 'bool') { valores[param.key] = !!valor; }
                            else if (param.type === 'select') { valores[param.key] = texto(valor); }
                            else { valores[param.key] = aEntero(valor, param['default']); }
                        });
                        params[codigo]    = valores;
                        templates[codigo] = texto(form.templates[codigo]);
                    });
                    return {
                        job: {
                            jobID:      form.jobID,
                            name:       texto(form.name).trim(),
                            systemName: form.systemName,
                            types:      tipos,
                            schedule:   this.construirHorario(),
                            params:     params,
                            templates:  templates
                        }
                    };
                },
                guardar: async function () {
                    if (this.modal.guardando) { return; }
                    this.modal.errores = this.validar();
                    if (this.modal.errores.length > 0) {
                        this.$nextTick(function () { pv2FocusField('#crnErrores'); });
                        return;
                    }
                    this.modal.guardando = true;
                    var nuevo = this.form.jobID === 0;
                    var json  = await llamar('save', this.construirPayload());
                    this.modal.guardando = false;

                    /* Error */
                    if (json.error === true) {
                        this.modal.errores = [json.message];
                        this.$nextTick(function () { pv2FocusField('#crnErrores'); });
                        return;
                    }
                    /* Sin datos: se recarga la lista completa */
                    if (!json.job || !this.ponerJob(json.job)) { await this.cargarJobs(); }
                    /* Con datos */
                    this.cerrarModal();
                    notificar(nuevo ? 'Job creado. Use «Levantar» para registrarlo en cron-job.org.' : 'Job actualizado.', 'success');
                }
            },
            mounted: function () {
                document.getElementById('app').style.visibility = 'visible';
                pv2BindMobileBar();
                /* El estado real (ACTIVO/BAJA, última ejecución, cola) se consulta al abrir */
                this.refrescar(true);
            }
        }).mount('#app');
    }

    /* Después del $(function) de theme-genyx/js/app.js, que ya aplicó Uniform a los select existentes */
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
