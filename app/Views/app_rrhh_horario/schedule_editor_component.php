<?php
    // Editor de la semana por tramos (Vue 3). Lo usan GENERAL, DEPARTAMENTO y PROPIO (pestaña "Por colaborador").
    // Requiere: Vue 3, posme_v2_common (pv2Fmt) y public/resource/js/posme-rrhh-schedule.js (window.PosmeHorario).
    // La plantilla es x-template: theme-genyx/js/app.js no la ve y Uniform no la toca. Sin select y sin v-html.
    // Al final van los componentes de la vigencia: rhr-vigencia (bloque "Vigente desde") y rhr-vigencia-historial.
?>
<script type="text/x-template" id="rhrScheduleEditorTemplate">
    <div class="rse" :class="{ 'is-readonly': readonly }">
        <!-- Plantillas rápidas para Lun–Vie -->
        <div v-if="!readonly" class="rse-plantillas">
            <span class="rse-plantillas-label">Plantillas para Lun–Vie</span>
            <div class="rse-plantillas-btns">
                <button v-for="p in PLANTILLAS" :key="p.id" type="button" class="btn btn-default rhr-btn-soft rse-btn-plantilla" :title="'Aplicar ' + p.nombre + ' (' + p.detalle + ') de lunes a viernes'" @click="aplicarPlantilla(p.id, LUN_VIE)">
                    <span class="rse-plantilla-nombre">{{ p.nombre }}</span>
                    <span class="rse-plantilla-detalle"><rhr-hora-texto :texto="p.detalle"></rhr-hora-texto></span>
                </button>
            </div>
        </div>

        <!-- Error que no es de un día (ningún día con tramos) -->
        <div v-if="!readonly && errorGeneral" class="rhr-alert is-error" role="alert">{{ errorGeneral }}</div>

        <!-- Cuadrícula Lun–Dom -->
        <div class="rse-dias">
            <div v-for="d in DIAS" :key="d.n" class="rse-dia" :class="{ 'is-off': tramos(d.n).length === 0, 'has-error': !readonly && errorDia(d.n) !== '' }">
                <div class="rse-dia-head">
                    <span class="rse-dia-nombre">{{ d.largo }}</span>
                    <span class="rse-dia-total" :class="{ 'is-off': tramos(d.n).length === 0 }">{{ tramos(d.n).length === 0 ? 'Libre' : horas(totalDia(d.n)) }}</span>
                </div>

                <!-- Solo lectura -->
                <template v-if="readonly">
                    <p v-if="lineasDia(d.n).length === 0" class="rse-libre">Libre</p>
                    <ul v-else class="rse-ro">
                        <li v-for="(x, i) in lineasDia(d.n)" :key="i">
                            <rhr-hora-texto :texto="x.texto"></rhr-hora-texto>
                            <span v-if="x.endNextDay" class="rse-mas1">termina al día siguiente (+1)</span>
                        </li>
                    </ul>
                </template>

                <!-- Edición -->
                <template v-else>
                    <p v-if="tramos(d.n).length === 0" class="rse-libre">Libre (sin tramos)</p>

                    <div v-for="(t, i) in tramos(d.n)" :key="i" class="rse-tramo" :class="{ 'has-error': errorEn(d.n, i, '') }">
                        <span v-if="tramos(d.n).length > 1" class="rse-tramo-num">Tramo {{ i + 1 }}</span>
                        <div class="rse-tramo-campos">
                            <div class="rse-campo" :class="{ 'has-error': errorEn(d.n, i, 'start') }">
                                <label class="rse-label" :for="idCampo(d.n, i, 'e')">Entrada</label>
                                <rhr-hora :input-id="idCampo(d.n, i, 'e')" v-model="t.start"></rhr-hora>
                            </div>
                            <div class="rse-campo" :class="{ 'has-error': errorEn(d.n, i, 'end') }">
                                <label class="rse-label" :for="idCampo(d.n, i, 's')">Salida</label>
                                <rhr-hora :input-id="idCampo(d.n, i, 's')" v-model="t.end"></rhr-hora>
                            </div>
                            <button type="button" class="btn btn-link rhr-btn-del rse-quitar" title="Quitar tramo" :aria-label="'Quitar tramo ' + (i + 1) + ' del ' + d.largo" @click="quitarTramo(d.n, i)"><i class="icon16 i-remove"></i></button>
                        </div>
                        <span v-if="infoTramo(d.n, i).startNextDay" class="rse-mas1">inicia al día siguiente (+1)</span>
                        <span v-if="infoTramo(d.n, i).endNextDay" class="rse-mas1">termina al día siguiente (+1)</span>
                    </div>

                    <!-- Almuerzo del día: solo con un tramo; con varios, el hueco entre tramos es la pausa -->
                    <div v-if="tramos(d.n).length === 1" class="rse-almuerzo" :class="{ 'has-error': errorEn(d.n, 0, 'lunch') }">
                        <label class="rse-label" :for="idCampo(d.n, 0, 'a')">Almuerzo (min)</label>
                        <input type="number" min="0" max="240" step="5" inputmode="numeric" class="form-control pv2-num" :id="idCampo(d.n, 0, 'a')" autocomplete="off" :value="tramos(d.n)[0].lunch" @input="cambiarAlmuerzo(d.n, $event.target.value)">
                    </div>
                    <p v-else-if="tramos(d.n).length > 1" class="rse-ayuda">Con varios tramos el tiempo entre ellos es la pausa: no se descuenta almuerzo.</p>

                    <p v-if="errorDia(d.n) !== ''" class="rse-error" role="alert">{{ errorDia(d.n) }}</p>

                    <div class="rse-acciones">
                        <button type="button" class="btn btn-default rhr-btn-soft rse-btn" :disabled="tramos(d.n).length >= MAX_TRAMOS" :title="tramos(d.n).length >= MAX_TRAMOS ? 'Máximo ' + MAX_TRAMOS + ' tramos por día' : 'Agregar un tramo'" @click="agregarTramo(d.n)"><i class="icon16 i-plus"></i> tramo</button>
                        <button v-if="tramos(d.n).length > 0" type="button" class="btn btn-default rhr-btn-soft rse-btn" @click="dejarLibre(d.n)">Libre</button>
                        <button type="button" class="btn btn-default rhr-btn-soft rse-btn" :class="{ 'is-active': panel.dia === d.n && panel.tipo === 'plantilla' }" :aria-expanded="panel.dia === d.n && panel.tipo === 'plantilla' ? 'true' : 'false'" @click="abrirPanel(d.n, 'plantilla')">Plantilla</button>
                        <button type="button" class="btn btn-default rhr-btn-soft rse-btn" :class="{ 'is-active': panel.dia === d.n && panel.tipo === 'copiar' }" :aria-expanded="panel.dia === d.n && panel.tipo === 'copiar' ? 'true' : 'false'" @click="abrirPanel(d.n, 'copiar')"><i class="icon16 i-copy"></i> Copiar este día a…</button>
                    </div>

                    <!-- Plantillas para este día -->
                    <div v-if="panel.dia === d.n && panel.tipo === 'plantilla'" class="rse-panel">
                        <span class="rse-label">Aplicar al {{ d.largo }}</span>
                        <div class="rse-panel-btns">
                            <button v-for="p in PLANTILLAS" :key="p.id" type="button" class="btn btn-default rhr-btn-soft rse-btn" :title="p.detalle" @click="aplicarPlantilla(p.id, [d.n])">{{ p.nombre }}</button>
                        </div>
                        <span class="rse-ayuda"><rhr-hora-texto :texto="textoPlantillas"></rhr-hora-texto></span>
                    </div>

                    <!-- Copiar este día a otros -->
                    <div v-if="panel.dia === d.n && panel.tipo === 'copiar'" class="rse-panel">
                        <span class="rse-label">Copiar {{ d.largo }} (<rhr-hora-texto :texto="tramos(d.n).length === 0 ? 'libre' : textoDia(d.n)"></rhr-hora-texto>) a:</span>
                        <div class="rse-copia-dias">
                            <label v-for="o in DIAS" :key="o.n" class="rhr-check rse-copia-dia" :class="{ 'is-origen': o.n === d.n }">
                                <input type="checkbox" :disabled="o.n === d.n" v-model="panel.seleccion[o.n]"> {{ o.corto }}
                            </label>
                        </div>
                        <div class="rse-panel-btns">
                            <button type="button" class="btn btn-default rhr-btn-soft rse-btn" @click="marcarCopia(LUN_VIE)">Lun–Vie</button>
                            <button type="button" class="btn btn-default rhr-btn-soft rse-btn" @click="marcarCopia([1, 2, 3, 4, 5, 6, 7])">Todos</button>
                            <button type="button" class="btn btn-default rhr-btn-soft rse-btn" @click="cerrarPanel">Cancelar</button>
                            <button type="button" class="btn btn-primary rse-btn" :disabled="diasCopia.length === 0" @click="copiarDia(d.n)"><i class="icon16 i-copy"></i> Copiar</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="rse-semana">
            <span>Total de la semana</span>
            <span class="rse-semana-total">{{ horas(totalSemana) }}</span>
        </div>
    </div>
</script>
<script>
    /**
     * Texto con horas de 12 horas ('08:00 am - 05:00 pm'): muestra cada am / pm como etiqueta de color
     * (.pm-ampm en posme_v2_style). Solo cambia la presentación.
     */
    window.RhrHoraTexto = {
        props: { texto: { type: String, default: '' } },
        computed: {
            partes: function () {
                return String(this.texto || '').split(/ (am|pm)\b/);
            }
        },
        template: '<span><template v-for="(parte, i) in partes" :key="i">' +
            '<span v-if="i % 2 === 1" class="pm-ampm" :class="parte === \'am\' ? \'is-am\' : \'is-pm\'">{{ parte === \'am\' ? \'A.M.\' : \'P.M.\' }}</span>' +
            '<template v-else>{{ parte }}</template>' +
            '</template></span>'
    };

    /**
     * Campo de hora de 12 horas con botón am/pm. No usa input type="time" porque ese muestra 12 o 24 horas
     * según el idioma del navegador. modelValue entra y sale en 'HH:MM' de 24 horas; si lo digitado no es una
     * hora válida se emite tal cual para que la validación del editor lo marque.
     */
    window.RhrHora = (function () {
        'use strict';
        var PH = window.PosmeHorario;

        return {
            template: '<div class="rse-hora">' +
                '<input type="text" inputmode="numeric" maxlength="8" placeholder="hh:mm" class="form-control" :id="inputId" autocomplete="off" :value="texto" @input="digitar($event.target.value)" @blur="normalizar">' +
                '<button type="button" class="btn btn-default rhr-btn-soft rse-ampm" :class="periodo === \'am\' ? \'is-am\' : \'is-pm\'" :title="\'Cambiar a \' + (periodo === \'am\' ? \'pm\' : \'am\')" :aria-label="periodo + \', cambiar a \' + (periodo === \'am\' ? \'pm\' : \'am\')" @click="alternar">{{ periodo === \'am\' ? \'A.M.\' : \'P.M.\' }}</button>' +
                '</div>',
            props: {
                modelValue: { type: String, default: '' },
                inputId:    { type: String, default: '' }
            },
            emits: ['update:modelValue'],
            data: function () {
                /* base: am/pm antes de empezar a digitar; evita que un texto a medias (ej. "15" de "1:50") lo cambie */
                return { texto: '', periodo: 'am', base: 'am', emitido: null };
            },
            watch: {
                /* Cambio desde fuera (plantilla, copiar, quitar tramo): se vuelve a pintar */
                modelValue: function (valor) {
                    if (valor !== this.emitido) { this.pintar(valor); }
                }
            },
            created: function () {
                this.pintar(this.modelValue);
            },
            methods: {
                pintar: function (valor) {
                    var min = PH.minutos(valor);
                    if (min === null) {
                        this.texto = valor || '';
                    } else {
                        var partes   = PH.hora12Texto(min).split(' ');
                        this.texto   = partes[0];
                        this.periodo = partes[1];
                        this.base    = partes[1];
                    }
                    this.emitido = valor;
                },
                emitir: function (valor) {
                    this.emitido = valor;
                    this.$emit('update:modelValue', valor);
                },
                digitar: function (texto) {
                    this.texto   = texto;
                    var hora     = PH.hora24DeTexto(texto, this.base);
                    this.periodo = hora === null ? this.base : (PH.minutos(hora) < 720 ? 'am' : 'pm');
                    this.emitir(hora === null ? texto.trim() : hora);
                },
                /* Al salir del campo: '930' queda '09:30' */
                normalizar: function () {
                    this.pintar(this.emitido);
                },
                alternar: function () {
                    var min      = PH.minutos(this.emitido);
                    this.periodo = this.periodo === 'am' ? 'pm' : 'am';
                    this.base    = this.periodo;
                    if (min !== null) {
                        this.emitir(PH.horaTexto(min + 720));
                        this.pintar(this.emitido);
                    }
                }
            }
        };
    }());

    /**
     * Componente del editor de la semana por tramos.
     * props: modelValue (formato "days" del editor, se modifica en el mismo objeto), readonly, idPrefix (ids únicos).
     * Emite update:modelValue con el mismo objeto después de cada cambio de estructura.
     */
    window.RhrScheduleEditor = (function () {
        'use strict';
        var PH = window.PosmeHorario;

        return {
            template: '#rhrScheduleEditorTemplate',
            components: { 'rhr-hora': window.RhrHora },
            props: {
                modelValue: { type: Object, required: true },
                readonly:   { type: Boolean, default: false },
                idPrefix:   { type: String, default: 'rse' }
            },
            emits: ['update:modelValue'],
            data: function () {
                return {
                    DIAS:       PH.DIAS,
                    LUN_VIE:    PH.LUN_VIE,
                    PLANTILLAS: PH.PLANTILLAS,
                    MAX_TRAMOS: PH.MAX_TRAMOS_DIA,
                    /* Panel abierto de un día: plantilla o copiar */
                    panel:      { dia: 0, tipo: '', seleccion: {} }
                };
            },
            computed: {
                /* Semana como se valida y envía (almuerzo 0 con varios tramos) */
                preparada: function () {
                    return PH.prepararSemana(this.modelValue);
                },
                /* Validación en vivo con las mismas reglas del servidor */
                validacion: function () {
                    return PH.validarSemana(this.preparada);
                },
                errorGeneral: function () {
                    var e = this.validacion.errores.filter(function (x) { return x.dia === 0; });
                    return e.length > 0 ? e[0].mensaje : '';
                },
                normalizados: function () {
                    var result = {};
                    for (var d = 1; d <= 7; d++) {
                        result[d] = PH.normalizarDia(this.preparada[String(d)]);
                    }
                    return result;
                },
                totalSemana: function () {
                    return PH.totalSemana(this.preparada);
                },
                diasCopia: function () {
                    var sel = this.panel.seleccion;
                    var origen = this.panel.dia;
                    return [1, 2, 3, 4, 5, 6, 7].filter(function (n) { return n !== origen && sel[n] === true; });
                },
                textoPlantillas: function () {
                    return this.PLANTILLAS.map(function (p) { return p.nombre + ': ' + p.detalle; }).join(' · ');
                }
            },
            methods: {
                tramos: function (d) {
                    var lista = this.modelValue[String(d)];
                    return Array.isArray(lista) ? lista : [];
                },
                idCampo: function (d, i, campo) {
                    return this.idPrefix + '_' + d + '_' + i + '_' + campo;
                },
                /* Horas con formato 1,000.00 h */
                horas: function (min) {
                    return pv2Fmt(min / 60) + ' h';
                },
                totalDia: function (d) {
                    return PH.totalDia(this.preparada[String(d)]);
                },
                textoDia: function (d) {
                    return PH.textoDia(this.preparada[String(d)]);
                },
                infoTramo: function (d, i) {
                    var lista = this.normalizados[d] || [];
                    return lista[i] || { startNextDay: 0, endNextDay: 0 };
                },
                /* Líneas de solo lectura: '08:00 am a 05:00 pm' por tramo y si termina al día siguiente */
                lineasDia: function (d) {
                    var tramos = this.preparada[String(d)];
                    var norm   = (this.normalizados[d] || []).filter(function (x) { return x.valido; });
                    var unico  = norm.length === 1;
                    return norm.map(function (x) {
                        var t     = tramos[x.pos] || {};
                        var lunch = unico ? Math.round(pv2Num(t.lunch)) : 0;
                        return {
                            texto:      PH.hora12Texto(x.startAbs) + ' a ' + PH.hora12Texto(x.endAbs) + (lunch > 0 ? ', almuerzo ' + lunch + ' min' : ''),
                            endNextDay: x.endNextDay === 1
                        };
                    });
                },
                errorDia: function (d) {
                    var e = this.validacion.porDia[d];
                    return e ? e.mensaje : '';
                },
                /* campo '' = cualquier error del tramo; 'start' | 'end' | 'lunch' = ese campo */
                errorEn: function (d, pos, campo) {
                    var e = this.validacion.porDia[d];
                    if (!e || e.pos !== pos) { return false; }
                    return campo === '' ? true : e.campo === campo;
                },
                avisar: function () {
                    this.$emit('update:modelValue', this.modelValue);
                },

                /* Almuerzo del día (solo con un tramo): se guarda en el único tramo */
                cambiarAlmuerzo: function (d, valor) {
                    var lista = this.tramos(d);
                    if (lista.length !== 1) { return; }
                    lista[0].lunch = valor;
                    this.avisar();
                },

                /* ---------------- Acciones por día ---------------- */
                /* Nuevo tramo: después del último (+1 hora de pausa) o 08:00-12:00 si el día está libre */
                agregarTramo: function (d) {
                    var lista = this.tramos(d).slice();
                    if (lista.length >= this.MAX_TRAMOS) { return; }
                    var nuevo = { start: '08:00', end: '12:00', lunch: 0 };
                    if (lista.length > 0) {
                        var fin = PH.minutos(lista[lista.length - 1].end);
                        if (fin !== null) {
                            nuevo.start = PH.horaTexto(fin + 60);
                            nuevo.end   = PH.horaTexto(fin + 300);
                        } else {
                            nuevo.start = '';
                            nuevo.end   = '';
                        }
                    }
                    lista.push(nuevo);
                    this.modelValue[String(d)] = lista;
                    this.avisar();
                },
                quitarTramo: function (d, i) {
                    var lista = this.tramos(d).slice();
                    lista.splice(i, 1);
                    this.modelValue[String(d)] = lista;
                    this.avisar();
                },
                dejarLibre: function (d) {
                    this.modelValue[String(d)] = [];
                    if (this.panel.dia === d) { this.cerrarPanel(); }
                    this.avisar();
                },
                abrirPanel: function (d, tipo) {
                    if (this.panel.dia === d && this.panel.tipo === tipo) {
                        this.cerrarPanel();
                        return;
                    }
                    this.panel = { dia: d, tipo: tipo, seleccion: {} };
                },
                cerrarPanel: function () {
                    this.panel = { dia: 0, tipo: '', seleccion: {} };
                },
                /* Marca los días destino (nunca el de origen) */
                marcarCopia: function (dias) {
                    var origen = this.panel.dia;
                    var sel    = {};
                    dias.forEach(function (n) { if (n !== origen) { sel[n] = true; } });
                    this.panel.seleccion = sel;
                },
                copiarDia: function (d) {
                    var origen = this.tramos(d);
                    var self   = this;
                    this.diasCopia.forEach(function (n) {
                        self.modelValue[String(n)] = origen.map(function (t) { return { start: t.start, end: t.end, lunch: t.lunch }; });
                    });
                    this.cerrarPanel();
                    this.avisar();
                },
                /* Plantilla a uno o varios días (reemplaza sus tramos) */
                aplicarPlantilla: function (id, dias) {
                    var self = this;
                    dias.forEach(function (n) {
                        var tramos = PH.tramosPlantilla(id);
                        if (tramos) { self.modelValue[String(n)] = tramos; }
                    });
                    if (dias.length === 1 && this.panel.dia === dias[0]) { this.cerrarPanel(); }
                    this.avisar();
                }
            }
        };
    }());
</script>

<!-- ======================= Vigencia del horario (bloque superior de los modales) ======================= -->
<script type="text/x-template" id="rhrVigenciaTemplate">
    <div class="rhr-section rhr-vig" :class="{ 'is-nuevo': modo === 'NUEVO', 'is-corregir': modo === 'CORREGIR' }">
        <div class="rhr-section-head">
            <p class="rhr-section-title">Vigencia
                <span v-if="modo === 'VER' && actual" class="rhr-chip" :class="claseEstado(actual.estado)">{{ textoEstado(actual.estado) }}</span>
            </p>
            <button v-if="versiones.length > 1" type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" @click="$emit('historial')"><i class="icon16 i-list"></i> Ver historial ({{ versiones.length }})</button>
        </div>
        <p class="rhr-vig-titulo">{{ titulo }}</p>

        <!-- Solo lectura: elegir qué se quiere hacer -->
        <div v-if="modo === 'VER'" class="rhr-vig-acciones">
            <div class="rhr-vig-accion">
                <button type="button" class="btn btn-primary" :disabled="ocupado" @click="$emit('accion', 'NUEVO', null)"><i class="icon16 i-plus"></i> Cambiar horario desde una fecha</button>
                <span class="pv2-help">El horario actual se conserva para los días anteriores.</span>
            </div>
            <div v-if="actual" class="rhr-vig-accion">
                <button type="button" class="btn btn-default rhr-btn-soft" :disabled="ocupado" @click="$emit('accion', 'CORREGIR', actual.id)"><i class="icon16 i-pencil"></i> Corregir este horario</button>
                <span class="pv2-help">{{ ayudaCorregir }}</span>
            </div>
            <div v-if="puedeGeneral" class="rhr-vig-accion">
                <button type="button" class="btn btn-default rhr-btn-soft" :disabled="ocupado" @click="$emit('accion', 'GENERAL', null)"><i class="icon16 i-office"></i> Usar el GENERAL desde una fecha</button>
                <span class="pv2-help">Desde esa fecha el departamento deja de tener horario propio.</span>
            </div>
        </div>

        <!-- Nuevo o corrección: fecha y avisos -->
        <template v-else>
            <div v-if="fechaFija" class="pv2-help rhr-vig-fija">Este es el primer horario del colaborador: rige desde el inicio y su fecha no se cambia.</div>
            <div v-else class="form-group rhr-vig-fecha" :class="{ 'has-error': error !== '' }">
                <label class="pv2-label" :for="idPrefix + 'Desde'">Vigente desde <span class="pv2-req">*</span></label>
                <input type="date" autocomplete="off" class="form-control" :id="idPrefix + 'Desde'" :min="min || null" :max="max || null" :disabled="ocupado" :value="validFrom" @input="$emit('update:validFrom', $event.target.value)">
            </div>
            <div v-if="error !== ''" class="rhr-alert is-error" role="alert">{{ error }}</div>
            <template v-else>
                <div v-if="rango" class="rhr-alert is-warn" role="alert">
                    Cambia días pasados: se recalculan las horas, tardanzas y montos {{ textoRango(rango.desde, rango.hasta, true) }}.
                    <label class="rhr-check rhr-vig-check"><input type="checkbox" :checked="entendido" :disabled="ocupado" @change="$emit('update:entendido', $event.target.checked)"> Entiendo que cambia días pasados</label>
                </div>
                <div v-else-if="validFrom === hoy" class="rhr-alert is-info">Rige desde hoy. Los días anteriores no cambian.</div>
                <div v-else class="rhr-alert is-info">Empieza el {{ validFrom }}. Hasta el día anterior no cambia nada.</div>
                <div v-if="siguiente" class="rhr-alert is-info">Regirá hasta el {{ finAntesDeSiguiente }}: el {{ siguiente.desde }} empieza el siguiente horario ya registrado.</div>
            </template>
        </template>
    </div>
</script>

<!-- ======================= Historial de vigencias (al final de los modales) ======================= -->
<script type="text/x-template" id="rhrVigenciaHistorialTemplate">
    <div v-if="versiones.length > 0" class="rhr-section rhr-hist">
        <button type="button" class="rhr-hist-toggle" :aria-expanded="abierto ? 'true' : 'false'" @click="abierto = !abierto">
            <span class="rhr-section-title">Historial de horarios <span class="rhr-section-total">{{ versiones.length }}</span></span>
            <span class="rhr-hist-ver">{{ abierto ? 'Ocultar' : 'Mostrar' }}</span>
        </button>
        <template v-if="abierto">
            <ul class="rhr-hist-lista">
                <li v-for="v in visibles" :key="v.id" class="rhr-hist-item" :class="{ 'is-sel': v.id === seleccionado }">
                    <div class="rhr-hist-fila">
                        <div class="rhr-hist-info">
                            <span class="rhr-strong">{{ textoRango(v.desde, v.hasta, false) }}</span>
                            <span class="rhr-chip" :class="claseEstado(v.estado)">{{ textoEstado(v.estado) }}</span>
                            <span class="rhr-sub">{{ v.origen }}{{ v.horas === null ? '' : ((v.origen ? ' · ' : '') + horasTexto(v.horas) + ' por semana') }}</span>
                            <span v-for="(l, i) in v.lineas" :key="i" class="rhr-hist-tramos"><rhr-hora-texto :texto="l"></rhr-hora-texto></span>
                        </div>
                        <div class="rhr-hist-acciones">
                            <button type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" :disabled="ocupado" @click="$emit('accion', 'VER', v.id)">Ver</button>
                            <button type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" :disabled="ocupado" @click="$emit('accion', 'CORREGIR', v.id)">Corregir</button>
                            <button v-if="!v.esBase" type="button" class="btn btn-link rhr-btn-del rhr-btn-sm" :disabled="ocupado" @click="$emit('accion', 'ELIMINAR', v.id)">Eliminar</button>
                        </div>
                    </div>
                    <div v-if="confirmando === v.id" class="rhr-hist-confirma" role="alert">
                        <span class="rhr-confirm-text">{{ textoEliminar(v) }}</span>
                        <div class="rhr-hist-acciones">
                            <button type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" :disabled="ocupado" @click="$emit('no-eliminar')">No</button>
                            <button type="button" class="btn btn-danger rhr-btn-sm" :disabled="ocupado" @click="$emit('eliminar', v.id)">{{ ocupado ? 'Eliminando...' : 'Sí, eliminar' }}</button>
                        </div>
                    </div>
                </li>
            </ul>
            <button v-if="versiones.length > FILAS" type="button" class="btn btn-default rhr-btn-soft rhr-hist-todos" @click="todos = !todos">{{ todos ? 'Ver menos' : 'Ver todos (' + versiones.length + ')' }}</button>
        </template>
    </div>
</script>
<script>
    /**
     * Reglas de fechas de la vigencia, compartidas por los modales de departamento y de colaborador.
     * Una versión es {id, desde, hasta, esBase, estado, horas, origen, lineas}; desde '' = desde el inicio y
     * hasta '' = sigue abierta. Las fechas son texto yyyy-MM-dd, por eso se comparan directamente.
     */
    window.RhrVigenciaReglas = (function () {
        'use strict';
        var PH = window.PosmeHorario;

        function sumarDias(fecha, dias) {
            var p = String(fecha).split('-');
            return new Date(Date.UTC(Number(p[0]), Number(p[1]) - 1, Number(p[2]) + dias)).toISOString().substring(0, 10);
        }

        function fechaValida(fecha) {
            return /^\d{4}-\d{2}-\d{2}$/.test(String(fecha || '')) && sumarDias(fecha, 0) === fecha;
        }

        /* 'Del X al Y', 'Desde el X' o 'Desde el inicio hasta el Y' */
        function textoRango(desde, hasta, minuscula) {
            var texto;
            if (desde === '') {
                texto = 'Desde el inicio' + (hasta === '' ? '' : ' hasta el ' + hasta);
            } else {
                texto = hasta === '' ? 'Desde el ' + desde : 'Del ' + desde + ' al ' + hasta;
            }
            return minuscula ? texto.charAt(0).toLowerCase() + texto.substring(1) : texto;
        }

        /* Versión que rige en una fecha o null */
        function versionEn(versiones, fecha) {
            var result = null;
            versiones.forEach(function (v) {
                if (v.desde <= fecha && (v.hasta === '' || v.hasta >= fecha) && (result === null || v.desde >= result.desde)) { result = v; }
            });
            return result;
        }

        /* Primera versión posterior a la fecha, sin contar la que se corrige */
        function siguiente(versiones, fecha, exceptoID) {
            var result = null;
            versiones.forEach(function (v) {
                if (v.id !== exceptoID && v.desde > fecha && (result === null || v.desde < result.desde)) { result = v; }
            });
            return result;
        }

        function anterior(versiones, version) {
            var result = null;
            versiones.forEach(function (v) {
                if (v.id !== version.id && v.desde < version.desde && (result === null || v.desde > result.desde)) { result = v; }
            });
            return result;
        }

        function esCorreccion(o) {
            return o.modo === 'CORREGIR' && !!o.actual;
        }

        /* Fecha de inicio resultante; '' en la base del colaborador */
        function inicio(o) {
            return esCorreccion(o) && o.actual.esBase ? '' : String(o.validFrom || '');
        }

        /**
         * Días ya transcurridos que se recalculan al guardar.
         * @param {Object} o {modo, validFrom, actual, versiones, hoy, max}
         * @return {Object|null} {desde, hasta} o null si no cambia días pasados.
         */
        function recalculo(o) {
            var fecha   = inicio(o);
            var corrige = esCorreccion(o);
            var desde   = corrige && o.actual.desde < fecha ? o.actual.desde : fecha;
            if (desde >= o.hoy) { return null; }
            var sig     = siguiente(o.versiones, fecha, corrige ? o.actual.id : null);
            var hasta   = sig ? sumarDias(sig.desde, -1) : (o.max || '');
            if (corrige && hasta !== '' && (o.actual.hasta === '' || o.actual.hasta > hasta)) { hasta = o.actual.hasta; }
            if (hasta === '' || hasta > o.hoy) { hasta = o.hoy; }
            return { desde: desde, hasta: hasta };
        }

        /* Error de la fecha o '' (min y max '' = sin límite) */
        function errorFecha(o) {
            if (esCorreccion(o) && o.actual.esBase) { return ''; }
            var fecha = String(o.validFrom || '');
            if (fecha === '')         { return 'Indique desde qué fecha rige.'; }
            if (!fechaValida(fecha) || fecha < '2000-01-01' || fecha > '2100-12-31') { return 'La fecha de vigencia no es válida.'; }
            if ((o.min && fecha < o.min) || (o.max && fecha > o.max)) { return 'La fecha debe estar entre ' + o.min + ' y ' + o.max + '.'; }
            var usada = o.versiones.some(function (v) { return v.desde === fecha && !(esCorreccion(o) && v.id === o.actual.id); });
            return usada ? 'Ya hay un horario que empieza el ' + fecha + ': corríjalo en el historial o elija otra fecha.' : '';
        }

        /* Mensaje que impide guardar o '' */
        function validar(o, entendido) {
            var error = errorFecha(o);
            if (error !== '') { return error; }
            return recalculo(o) !== null && entendido !== true ? 'Marque "Entiendo que cambia días pasados" para continuar.' : '';
        }

        /* Tramos en pocas líneas: ['Lun–Vie: 08:00 am - 05:00 pm (almuerzo 60 min)', 'Sáb: ...'] */
        function resumenTramos(days) {
            var grupos = [];
            PH.resumenLineas(PH.prepararSemana(PH.desdeServidor(days))).forEach(function (l) {
                var ultimo = grupos[grupos.length - 1];
                if (ultimo && ultimo.texto === l.texto && ultimo.n === l.n - 1) {
                    ultimo.n     = l.n;
                    ultimo.hasta = l.corto;
                } else {
                    grupos.push({ n: l.n, desde: l.corto, hasta: l.corto, texto: l.texto });
                }
            });
            return grupos.map(function (g) { return g.desde + (g.desde === g.hasta ? '' : '–' + g.hasta) + ': ' + g.texto; });
        }

        return {
            sumarDias:     sumarDias,
            textoRango:    textoRango,
            versionEn:     versionEn,
            siguiente:     siguiente,
            anterior:      anterior,
            recalculo:     recalculo,
            errorFecha:    errorFecha,
            validar:       validar,
            resumenTramos: resumenTramos,
            textoEstado:   function (estado) { return { PAST: 'Anterior', CURRENT: 'Vigente', FUTURE: 'Programado' }[estado] || 'Anterior'; },
            claseEstado:   function (estado) { return { CURRENT: 'is-ok', FUTURE: 'is-info' }[estado] || ''; }
        };
    }());

    /**
     * Bloque "Vigencia" de los modales.
     * Emite accion(NUEVO | GENERAL | CORREGIR, id), historial, update:validFrom y update:entendido.
     */
    window.RhrVigencia = (function () {
        'use strict';
        var VG = window.RhrVigenciaReglas;

        return {
            template: '#rhrVigenciaTemplate',
            props: {
                modo:         { type: String, default: 'VER' },
                versiones:    { type: Array, default: function () { return []; } },
                /* id de la versión mostrada o en corrección; null = ninguna */
                seleccionado: { type: Number, default: null },
                validFrom:    { type: String, default: '' },
                entendido:    { type: Boolean, default: false },
                useGeneral:   { type: Boolean, default: false },
                puedeGeneral: { type: Boolean, default: false },
                sinVersion:   { type: String, default: '' },
                min:          { type: String, default: '' },
                max:          { type: String, default: '' },
                hoy:          { type: String, required: true },
                ocupado:      { type: Boolean, default: false },
                idPrefix:     { type: String, default: 'rhrVig' }
            },
            emits: ['accion', 'historial', 'update:validFrom', 'update:entendido'],
            watch: {
                /* Otra fecha cambia otros días: se vuelve a pedir la casilla */
                validFrom: function () { this.$emit('update:entendido', false); }
            },
            computed: {
                actual: function () {
                    var id = this.seleccionado;
                    return this.versiones.filter(function (v) { return v.id === id; })[0] || null;
                },
                datos: function () {
                    return { modo: this.modo, validFrom: this.validFrom, actual: this.actual, versiones: this.versiones, hoy: this.hoy, min: this.min, max: this.max };
                },
                fechaFija: function () {
                    return this.modo === 'CORREGIR' && this.actual !== null && this.actual.esBase;
                },
                error: function () { return VG.errorFecha(this.datos); },
                rango: function () { return VG.recalculo(this.datos); },
                siguiente: function () {
                    return VG.siguiente(this.versiones, this.fechaFija ? '' : this.validFrom, this.modo === 'CORREGIR' ? this.seleccionado : null);
                },
                finAntesDeSiguiente: function () {
                    return this.siguiente ? VG.sumarDias(this.siguiente.desde, -1) : '';
                },
                titulo: function () {
                    if (this.modo === 'NUEVO') {
                        return (this.useGeneral ? 'Usar el GENERAL desde ' : 'Nuevo horario desde ') + (this.validFrom || '...');
                    }
                    if (!this.actual) { return this.sinVersion; }
                    var rango = VG.textoRango(this.actual.desde, this.actual.hasta, true);
                    return this.modo === 'CORREGIR' ? 'Corrigiendo el horario ' + rango : 'Horario ' + rango;
                },
                ayudaCorregir: function () {
                    var r = VG.recalculo({ modo: 'CORREGIR', validFrom: this.actual.desde, actual: this.actual, versiones: this.versiones, hoy: this.hoy, max: this.max });
                    return 'Solo si se digitó mal. ' + (r ? 'Recalcula ' + VG.textoRango(r.desde, r.hasta, true) + '.' : 'No cambia días pasados.');
                }
            },
            methods: { textoRango: VG.textoRango, textoEstado: VG.textoEstado, claseEstado: VG.claseEstado }
        };
    }());

    /**
     * Historial de vigencias en lista, la más reciente primero.
     * Emite accion(VER | CORREGIR | ELIMINAR, id), no-eliminar y eliminar(id). abrir() lo despliega y lo muestra.
     */
    window.RhrVigenciaHistorial = (function () {
        'use strict';
        var VG    = window.RhrVigenciaReglas;
        var FILAS = 3;

        return {
            template: '#rhrVigenciaHistorialTemplate',
            props: {
                versiones:    { type: Array, default: function () { return []; } },
                seleccionado: { type: Number, default: null },
                /* id de la versión que pide confirmar su eliminación; null = ninguna */
                confirmando:  { type: Number, default: null },
                /* Qué pasa con los días si no hay una versión anterior */
                sinAnterior:  { type: String, default: '' },
                hoy:          { type: String, required: true },
                ocupado:      { type: Boolean, default: false }
            },
            emits: ['accion', 'no-eliminar', 'eliminar'],
            data: function () {
                /* En teléfono inicia plegado */
                return { FILAS: FILAS, abierto: !pv2IsMobile(), todos: false };
            },
            computed: {
                visibles: function () {
                    var lista = this.versiones.slice().reverse();
                    return this.todos ? lista : lista.slice(0, FILAS);
                }
            },
            methods: {
                textoRango:  VG.textoRango,
                textoEstado: VG.textoEstado,
                claseEstado: VG.claseEstado,
                horasTexto: function (horas) {
                    return pv2Fmt(horas) + ' h';
                },
                textoEliminar: function (v) {
                    var previa = VG.anterior(this.versiones, v);
                    var hasta  = v.hasta === '' || v.hasta > this.hoy ? this.hoy : v.hasta;
                    return 'Se elimina el horario ' + VG.textoRango(v.desde, v.hasta, true) + '. ' +
                        (previa ? 'Esos días pasan al horario anterior (' + VG.textoRango(previa.desde, previa.hasta, true) + '). ' : this.sinAnterior + ' ') +
                        (v.desde < this.hoy ? 'Se recalculan los días ' + VG.textoRango(v.desde, hasta, true) + '. ' : 'No cambia días pasados. ') + '¿Eliminar?';
                },
                abrir: function () {
                    var self = this;
                    this.abierto = true;
                    this.$nextTick(function () {
                        if (self.$el && self.$el.scrollIntoView) { self.$el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
                    });
                }
            }
        };
    }());
</script>
