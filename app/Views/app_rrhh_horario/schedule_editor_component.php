<?php
    // Editor de la semana por tramos (Vue 3). Lo usan GENERAL, DEPARTAMENTO y PROPIO (pestaña "Por colaborador").
    // Requiere: Vue 3, posme_v2_common (pv2Fmt) y public/resource/js/posme-rrhh-schedule.js (window.PosmeHorario).
    // La plantilla es x-template: theme-genyx/js/app.js no la ve y Uniform no la toca. Sin select y sin v-html.
?>
<script type="text/x-template" id="rhrScheduleEditorTemplate">
    <div class="rse" :class="{ 'is-readonly': readonly }">
        <!-- Plantillas rápidas para Lun–Vie -->
        <div v-if="!readonly" class="rse-plantillas">
            <span class="rse-plantillas-label">Plantillas para Lun–Vie</span>
            <div class="rse-plantillas-btns">
                <button v-for="p in PLANTILLAS" :key="p.id" type="button" class="btn btn-default rhr-btn-soft rse-btn-plantilla" :title="'Aplicar ' + p.nombre + ' (' + p.detalle + ') de lunes a viernes'" @click="aplicarPlantilla(p.id, LUN_VIE)">
                    <span class="rse-plantilla-nombre">{{ p.nombre }}</span>
                    <span class="rse-plantilla-detalle">{{ p.detalle }}</span>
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
                            {{ x.texto }}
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
                        <span class="rse-ayuda">{{ textoPlantillas }}</span>
                    </div>

                    <!-- Copiar este día a otros -->
                    <div v-if="panel.dia === d.n && panel.tipo === 'copiar'" class="rse-panel">
                        <span class="rse-label">Copiar {{ d.largo }} ({{ tramos(d.n).length === 0 ? 'libre' : textoDia(d.n) }}) a:</span>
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
                '<button type="button" class="btn btn-default rhr-btn-soft rse-ampm" :title="\'Cambiar a \' + (periodo === \'am\' ? \'pm\' : \'am\')" :aria-label="periodo + \', cambiar a \' + (periodo === \'am\' ? \'pm\' : \'am\')" @click="alternar">{{ periodo }}</button>' +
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
