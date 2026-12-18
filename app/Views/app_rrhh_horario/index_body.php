<div id="app" class="pv2 rhr<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>"></div>

<?php
    // La plantilla vive aquí y se monta dentro de $(function(){...}) (ver index_script):
    // theme-genyx/js/app.js aplica Uniform a todo select presente al cargar, y eso rompe los controles de Vue.
    // Los valores se pintan siempre con {{ }}, nunca con v-html.
?>
<script type="text/x-template" id="rhrTemplate">
    <div>
        <!-- Encabezado: año y replicar -->
        <div class="pv2-card pv2-header rhr-header">
            <div class="pv2-header-info">
                <div class="pv2-header-icon"><i class="icon20 i-clock"></i></div>
                <div>
                    <p class="pv2-header-title">CONFIGURACIÓN DE HORARIOS <span class="pv2-chip">{{ anio }}</span></p>
                    <p class="pv2-header-sub">Horario por departamento, almuerzo, tolerancias, horas extra y feriados del año</p>
                </div>
            </div>
            <div class="rhr-header-actions">
                <div class="rhr-anio">
                    <label class="rhr-anio-label" for="rhrAnio">Año</label>
                    <select id="rhrAnio" class="form-control" :value="String(anio)" :disabled="cargando" @change="cambiarAnio($event)">
                        <option v-for="a in aniosOpciones" :key="a" :value="String(a)">{{ a }}</option>
                    </select>
                </div>
                <button type="button" class="btn btn-default rhr-btn-header" :disabled="cargando" @click="abrirReplicar"><i class="icon16 i-copy"></i> Replicar año</button>
            </div>
        </div>

        <!-- Carga inicial / error -->
        <div v-if="cargando" class="pv2-card"><div class="rhr-loading">Cargando la configuración de {{ anio }}...</div></div>
        <div v-else-if="errorCarga" class="pv2-card">
            <div class="rhr-alert is-error" role="alert">
                {{ errorCarga }}
                <div><button type="button" class="btn btn-default rhr-btn-soft" @click="cargar(anio)">Reintentar</button></div>
            </div>
        </div>

        <template v-else>
            <!-- Indicadores -->
            <div class="pv2-kpis rhr-kpis">
                <div class="pv2-kpi k-info">
                    <div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Horarios configurados</span>
                        <span class="pv2-kpi-value">{{ entero(conteos.schedules) }} <small class="rhr-kpi-sub">de {{ entero(tarjetas.length) }}</small></span>
                    </div>
                </div>
                <div class="pv2-kpi" :class="tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0 ? 'k-ok' : 'is-negative'">
                    <div class="pv2-kpi-icon"><i class="icon16 i-office"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Horario general</span>
                        <span class="pv2-kpi-value">{{ tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0 ? 'Configurado' : 'Pendiente' }}</span>
                    </div>
                </div>
                <div class="pv2-kpi k-warn">
                    <div class="pv2-kpi-icon"><i class="icon16 i-users"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Deptos. sin horario propio</span>
                        <span class="pv2-kpi-value">{{ entero(departamentosSinHorario) }} <small class="rhr-kpi-sub">{{ tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0 ? 'usan el general' : 'sin respaldo' }}</small></span>
                    </div>
                </div>
                <div class="pv2-kpi k-purple">
                    <div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Feriados {{ anio }}</span>
                        <span class="pv2-kpi-value">{{ entero(conteos.holidays) }} <small v-if="feriadosMoviles > 0" class="rhr-kpi-sub">{{ entero(feriadosMoviles) }} móviles</small></span>
                    </div>
                </div>
                <div class="pv2-kpi" :class="cantidadCambios > 0 ? 'is-negative' : 'k-ok'">
                    <div class="pv2-kpi-icon"><i class="icon16 i-pencil"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Cambios sin guardar</span>
                        <span class="pv2-kpi-value">{{ entero(cantidadCambios) }}</span>
                    </div>
                </div>
            </div>

            <!-- Pestañas -->
            <div class="rhr-tabs" role="tablist">
                <button type="button" role="tab" class="rhr-tab" :class="{ 'is-active': pestana === 'horarios' }" :aria-selected="pestana === 'horarios' ? 'true' : 'false'" @click="pestana = 'horarios'">
                    <i class="icon16 i-clock"></i> Horarios por departamento
                    <span class="rhr-tab-count">{{ entero(conteos.schedules) }}</span>
                    <span v-if="cantidadCambios > 0" class="rhr-tab-dot" title="Hay cambios sin guardar"></span>
                </button>
                <button type="button" role="tab" class="rhr-tab" :class="{ 'is-active': pestana === 'feriados' }" :aria-selected="pestana === 'feriados' ? 'true' : 'false'" @click="pestana = 'feriados'">
                    <i class="icon16 i-calendar-4"></i> Calendario y feriados
                    <span class="rhr-tab-count">{{ entero(conteos.holidays) }}</span>
                </button>
            </div>

            <!-- ======================= Pestaña: horarios ======================= -->
            <div v-show="pestana === 'horarios'">
                <div v-if="!tarjetaGeneral || tarjetaGeneral.scheduleDepartmentID === 0" class="rhr-alert is-warn" role="alert">
                    La empresa no tiene horario GENERAL para {{ anio }}. Los departamentos sin horario propio quedan sin horario
                    (solo se calculan los colaboradores que tienen horario propio).
                </div>

                <div class="pv2-card rhr-filtros">
                    <div class="rhr-filtro-buscar">
                        <label class="pv2-label" for="rhrBuscarDepto">Buscar departamento</label>
                        <input type="text" id="rhrBuscarDepto" class="form-control" autocomplete="off" placeholder="Nombre del departamento" v-model="textoDepto">
                    </div>
                    <label class="rhr-check rhr-filtro-check"><input type="checkbox" v-model="soloSinHorario"> Solo departamentos sin horario propio</label>
                    <span class="pv2-help rhr-filtro-total">{{ entero(tarjetasVisibles.length) }} de {{ entero(tarjetas.length) }} tarjetas</span>
                </div>

                <div v-if="tarjetas.length <= 1" class="rhr-alert is-info">
                    No hay departamentos en el catálogo de colaboradores; solo se puede configurar el horario GENERAL.
                </div>

                <div v-if="tarjetasVisibles.length === 0" class="pv2-card">
                    <div class="pv2-empty"><i class="icon20 i-search"></i>Ningún departamento coincide con el filtro.</div>
                </div>

                <div class="rhr-cards">
                    <div v-for="t in tarjetasVisibles" :key="t.departamentID" class="pv2-card rhr-card"
                         :class="{ 'is-general': t.departamentID === 0, 'is-dirty': estaSucia(t), 'is-empty': !t.configurando, 'has-error': t.error !== '' }">

                        <!-- Encabezado de la tarjeta -->
                        <div class="rhr-card-head">
                            <div class="rhr-card-title">
                                <span class="rhr-card-ico"><i class="icon16" :class="t.departamentID === 0 ? 'i-office' : 'i-users'"></i></span>
                                <div class="rhr-card-name">
                                    <span class="rhr-strong">{{ t.name }}</span>
                                    <span class="rhr-sub">
                                        {{ t.departamentID === 0 ? 'Respaldo para los departamentos sin horario propio' : (entero(t.employeeCount) + (numero(t.employeeCount) === 1 ? ' colaborador' : ' colaboradores')) }}
                                    </span>
                                </div>
                            </div>
                            <div class="rhr-chips">
                                <span v-if="t.departamentID === 0" class="rhr-chip is-accent">Respaldo de la empresa</span>
                                <span v-if="t.scheduleDepartmentID > 0" class="rhr-chip is-ok">Configurado</span>
                                <span v-else-if="t.configurando" class="rhr-chip is-warn">Nuevo</span>
                                <span v-else-if="t.departamentID !== 0" class="rhr-chip" :class="tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0 ? 'is-info' : 'is-bad'">{{ tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0 ? 'Usa el general' : 'Sin horario' }}</span>
                                <span v-if="estaSucia(t)" class="rhr-chip is-orange">Sin guardar</span>
                            </div>
                        </div>

                        <!-- Sin horario propio -->
                        <div v-if="!t.configurando" class="rhr-card-empty">
                            <p v-if="t.departamentID === 0">Configure el horario general: se aplica a todo departamento que no tenga horario propio en {{ anio }}.</p>
                            <p v-else-if="tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0">
                                Usa el horario GENERAL:
                                <span class="rhr-strong">{{ tarjetaGeneral.base.startTime }} a {{ tarjetaGeneral.base.endTime }}</span>,
                                almuerzo {{ entero(tarjetaGeneral.base.lunchMinutes) }} min,
                                {{ horas(sumaSemana(tarjetaGeneral.base)) }} por semana.
                            </p>
                            <p v-else>No tiene horario propio y no hay horario general en {{ anio }}.</p>
                            <button type="button" class="btn btn-primary" @click="configurar(t)"><i class="icon16 i-plus"></i> {{ t.departamentID === 0 ? 'Configurar horario general' : 'Configurar horario propio' }}</button>
                        </div>

                        <!-- Formulario del horario -->
                        <form v-else class="rhr-form" autocomplete="off" @submit.prevent="guardarHorario(t)">
                            <div v-if="t.error" class="rhr-alert is-error" role="alert">{{ t.error }}</div>

                            <!-- Jornada -->
                            <div class="rhr-section">
                                <p class="rhr-section-title">Jornada</p>
                                <div class="rhr-grid rhr-grid-jornada">
                                    <div class="form-group" :class="{ 'has-error': t.errores.startTime }">
                                        <label class="pv2-label" :for="'rhrIni' + t.departamentID">Hora de entrada <span class="pv2-req">*</span></label>
                                        <input type="time" step="60" class="form-control" :id="'rhrIni' + t.departamentID" autocomplete="off" v-model="t.form.startTime">
                                    </div>
                                    <div class="form-group" :class="{ 'has-error': t.errores.endTime }">
                                        <label class="pv2-label" :for="'rhrFin' + t.departamentID">Hora de salida <span class="pv2-req">*</span></label>
                                        <input type="time" step="60" class="form-control" :id="'rhrFin' + t.departamentID" autocomplete="off" v-model="t.form.endTime">
                                    </div>
                                    <div class="form-group" :class="{ 'has-error': t.errores.toleranceInMinutes }">
                                        <label class="pv2-label" :for="'rhrTolE' + t.departamentID">
                                            Tolerancia de entrada (min)
                                            <span class="rhr-tip" tabindex="0" @click.prevent role="note" aria-label="Ayuda de tolerancia de entrada" data-tip="Minutos de gracia para llegar tarde. Si llega dentro de la tolerancia se toma como puntual: sin tardanza y sin descontar horas. Si pasa de la tolerancia, la tardanza se cuenta desde la hora de entrada (minuto 0). Ej.: entrada 08:00, tolerancia 10: llega 08:08 = puntual; llega 08:15 = 15 min tarde.">?</span>
                                        </label>
                                        <input type="number" min="0" max="240" step="1" inputmode="numeric" class="form-control pv2-num" :id="'rhrTolE' + t.departamentID" autocomplete="off" v-model="t.form.toleranceInMinutes">
                                        <span class="pv2-help">{{ numero(t.form.toleranceInMinutes) > 0 && horaTolerancia(t.form.startTime, t.form.toleranceInMinutes, 1) ? ('Puntual si llega hasta las ' + horaTolerancia(t.form.startTime, t.form.toleranceInMinutes, 1) + '; después, tarde desde las ' + t.form.startTime) : '0 = sin gracia: llegar un minuto tarde ya es tardanza' }}</span>
                                    </div>
                                    <div class="form-group" :class="{ 'has-error': t.errores.toleranceOutMinutes }">
                                        <label class="pv2-label" :for="'rhrTolS' + t.departamentID">
                                            Tolerancia de salida (min)
                                            <span class="rhr-tip" tabindex="0" @click.prevent role="note" aria-label="Ayuda de tolerancia de salida" data-tip="Minutos de gracia para salir antes o después. Si sale antes, dentro de la tolerancia, se toma como jornada completa. Si sale después y no pasa de la tolerancia, no hay hora extra; si la pasa, cuenta completa. Ej.: salida 17:00, tolerancia 10: sale 16:55 = completo; sale 17:08 = sin extra; sale 17:25 = 25 min extra.">?</span>
                                        </label>
                                        <input type="number" min="0" max="240" step="1" inputmode="numeric" class="form-control pv2-num" :id="'rhrTolS' + t.departamentID" autocomplete="off" v-model="t.form.toleranceOutMinutes">
                                        <span class="pv2-help">{{ numero(t.form.toleranceOutMinutes) > 0 && horaTolerancia(t.form.endTime, t.form.toleranceOutMinutes, -1) ? ('Completo si sale desde las ' + horaTolerancia(t.form.endTime, t.form.toleranceOutMinutes, -1) + '; extra después de las ' + horaTolerancia(t.form.endTime, t.form.toleranceOutMinutes, 1)) : '0 = sin gracia: salir antes descuenta y salir después es extra' }}</span>
                                    </div>
                                </div>

                                <!-- Almuerzo: destacado, se descuenta de la jornada -->
                                <div class="rhr-almuerzo" :class="{ 'has-error': t.errores.lunchMinutes }">
                                    <span class="rhr-almuerzo-ico"><i class="icon16 i-food"></i></span>
                                    <div class="rhr-almuerzo-body">
                                        <label class="rhr-almuerzo-label" :for="'rhrAlm' + t.departamentID">Tiempo de almuerzo</label>
                                        <span class="rhr-sub">Se descuenta de la jornada: {{ textoJornada(t.form) }}</span>
                                    </div>
                                    <div class="rhr-almuerzo-input">
                                        <input type="number" min="0" max="240" step="5" inputmode="numeric" class="form-control pv2-num" :id="'rhrAlm' + t.departamentID" autocomplete="off" v-model="t.form.lunchMinutes">
                                        <span class="rhr-unit">min</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Horas por día -->
                            <div class="rhr-section">
                                <div class="rhr-section-head">
                                    <p class="rhr-section-title">Horas por día <span class="rhr-section-total">{{ horas(sumaSemana(t.form)) }} por semana</span></p>
                                    <button type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" :disabled="minutosJornada(t.form) <= 0" @click="aplicarJornada(t)">
                                        Aplicar {{ horas(minutosJornada(t.form) / 60) }} a Lun–Vie
                                    </button>
                                </div>
                                <div class="rhr-dias" :class="{ 'has-error': t.errores.hoursByDay }">
                                    <div v-for="d in DIAS" :key="d.n" class="rhr-dia" :class="{ 'is-off': numero(t.form.hours[d.n]) <= 0 }">
                                        <label class="rhr-dia-label" :for="'rhrH' + t.departamentID + '_' + d.n">{{ d.corto }}</label>
                                        <input type="number" min="0" max="24" step="0.25" inputmode="decimal" class="form-control pv2-num" :id="'rhrH' + t.departamentID + '_' + d.n" autocomplete="off" v-model="t.form.hours[d.n]">
                                    </div>
                                </div>
                                <span class="pv2-help">0 = día libre. Si las horas del día son iguales a la jornada se usa entrada–salida con almuerzo; si son otras, jornada corrida desde la entrada.</span>
                            </div>

                            <!-- Horas extra -->
                            <div class="rhr-section rhr-section-extra">
                                <p class="rhr-section-title">Horas extra</p>
                                <div class="rhr-grid rhr-grid-extra">
                                    <div class="form-group" :class="{ 'has-error': t.errores.maxExtraHoursWeek }">
                                        <label class="pv2-label" :for="'rhrTope' + t.departamentID">Máx. horas extra por semana</label>
                                        <input type="number" min="0" step="0.5" inputmode="decimal" class="form-control pv2-num" :id="'rhrTope' + t.departamentID" autocomplete="off" v-model="t.form.maxExtraHoursWeek">
                                        <span class="pv2-help">{{ numero(t.form.maxExtraHoursWeek) > 0 ? ('Lo que pase de ' + horas(t.form.maxExtraHoursWeek) + ' en la semana no se paga') : '0 = sin tope' }}</span>
                                    </div>
                                    <div class="form-group" :class="{ 'has-error': t.errores.extraHourCost }">
                                        <label class="pv2-label" :for="'rhrCosto' + t.departamentID">Costo hora extra {{ simbolo }}</label>
                                        <input type="text" inputmode="decimal" class="form-control pv2-num" :id="'rhrCosto' + t.departamentID" autocomplete="off" v-model="t.form.extraHourCost" @focus="desformatearCosto(t)" @blur="formatearCosto(t)">
                                        <span class="pv2-help">{{ numero(t.form.extraHourCost) > 0 ? 'Se paga este valor fijo por hora extra (no usa el factor)' : '0 = usa el costo/hora de cada colaborador × factor' }}</span>
                                    </div>
                                    <div class="form-group" :class="{ 'has-error': t.errores.extraHourFactor }">
                                        <label class="pv2-label" :for="'rhrFactor' + t.departamentID">Factor hora extra</label>
                                        <input type="number" min="0" step="0.25" inputmode="decimal" class="form-control pv2-num" :id="'rhrFactor' + t.departamentID" autocomplete="off" v-model="t.form.extraHourFactor">
                                        <span class="pv2-help">{{ numero(t.form.extraHourCost) > 0 ? 'No se usa: hay costo fijo' : 'Costo/hora del colaborador × ' + (t.form.extraHourFactor || 0) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="rhr-card-actions">
                                <template v-if="t.confirmandoBaja">
                                    <span class="rhr-confirm-text">¿Eliminar el horario de {{ t.name }} para {{ anio }}?</span>
                                    <button type="button" class="btn btn-default rhr-btn-soft" :disabled="t.guardando" @click="t.confirmandoBaja = false">No</button>
                                    <button type="button" class="btn btn-danger" :disabled="t.guardando" @click="eliminarHorario(t)"><i class="icon16 i-remove"></i> {{ t.guardando ? 'Eliminando...' : 'Sí, eliminar' }}</button>
                                </template>
                                <template v-else>
                                    <button v-if="t.scheduleDepartmentID > 0" type="button" class="btn btn-link rhr-btn-del" :disabled="t.guardando" @click="t.confirmandoBaja = true"><i class="icon16 i-remove"></i> Eliminar</button>
                                    <span class="rhr-spacer"></span>
                                    <button v-if="t.scheduleDepartmentID === 0" type="button" class="btn btn-default rhr-btn-soft" :disabled="t.guardando" @click="cancelarNuevo(t)">Cancelar</button>
                                    <button v-else-if="estaSucia(t)" type="button" class="btn btn-default rhr-btn-soft" :disabled="t.guardando" @click="descartar(t)">Descartar cambios</button>
                                    <button type="submit" class="btn btn-primary" :disabled="t.guardando || (!estaSucia(t) && t.scheduleDepartmentID > 0)"><i class="icon16 i-checkmark-4"></i> {{ t.guardando ? 'Guardando...' : 'Guardar' }}</button>
                                </template>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ======================= Pestaña: calendario y feriados ======================= -->
            <div v-show="pestana === 'feriados'">
                <div class="pv2-card">
                    <div class="pv2-detail-head">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-calendar-4"></i></span> Calendario {{ anio }}</p>
                        <button type="button" class="btn btn-primary" @click="abrirFeriado(null, '')"><i class="icon16 i-plus"></i> Agregar feriado</button>
                    </div>
                    <div class="rhr-legend">
                        <span><i class="rhr-leg is-holiday"></i> Feriado de fecha fija</span>
                        <span><i class="rhr-leg is-holiday is-movable"></i> Feriado móvil (revisar fecha cada año)</span>
                        <span><i class="rhr-leg is-holiday is-local"></i> Feriado local (departamento del país)</span>
                        <span><i class="rhr-leg is-today"></i> Hoy</span>
                        <span><i class="rhr-leg is-weekend"></i> Fin de semana</span>
                    </div>
                    <div v-if="estados.length > 0" class="form-group rhr-filtro-estado">
                        <label class="pv2-label" for="rhrFiltroEstado">Feriados que aplican en (departamento del país)</label>
                        <select id="rhrFiltroEstado" class="form-control" v-model="filtroEstado">
                            <option value="">Todos los feriados</option>
                            <option value="0">Solo nacionales</option>
                            <option v-for="s in estados" :key="s.stateID" :value="String(s.stateID)">{{ s.name }} (nacionales + locales)</option>
                        </select>
                    </div>
                    <div v-if="errorFeriados" class="rhr-alert is-error" role="alert">
                        {{ errorFeriados }}
                        <div><button type="button" class="btn btn-default rhr-btn-soft" @click="cargarFeriados">Reintentar</button></div>
                    </div>

                    <div class="rhr-cal">
                        <div v-for="mes in meses" :key="mes.numero" class="rhr-mes">
                            <p class="rhr-mes-title">{{ mes.nombre }} <span v-if="mes.cantidad > 0" class="rhr-mes-count">{{ mes.cantidad }}</span></p>
                            <div class="rhr-mes-grid">
                                <span v-for="(c, i) in CABECERA" :key="'h' + i" class="rhr-dow">{{ c }}</span>
                                <template v-for="celda in mes.celdas" :key="celda.clave">
                                    <span v-if="!celda.fecha" class="rhr-day is-blank"></span>
                                    <button v-else type="button" class="rhr-day"
                                            :class="{ 'is-weekend': celda.finSemana, 'is-today': celda.fecha === HOY, 'is-holiday': celda.feriados.length > 0, 'is-movable': celda.movil, 'is-local': celda.local }"
                                            :title="tituloDia(celda)" :aria-label="tituloDia(celda)" @click="clickDia(celda)">
                                        {{ celda.dia }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                    <span class="pv2-help">Toque un día para agregar un feriado o para editar el feriado de esa fecha.</span>
                </div>

                <!-- Lista de feriados -->
                <div class="pv2-card">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list"></i></span> Feriados de {{ anio }} <span class="pv2-count">{{ entero(feriadosVisibles.length) }}</span></p>
                    <div v-if="cargandoFeriados" class="rhr-loading">Cargando feriados...</div>
                    <div v-else-if="feriados.length === 0 && !errorFeriados" class="pv2-empty">
                        <i class="icon20 i-calendar-4"></i>No hay feriados registrados en {{ anio }}. Agréguelos o replíquelos desde otro año.
                    </div>
                    <div v-else-if="feriadosVisibles.length === 0 && !errorFeriados" class="pv2-empty">
                        <i class="icon20 i-search"></i>Ningún feriado coincide con el departamento del país elegido.
                    </div>
                    <div v-else-if="feriadosVisibles.length > 0" class="pv2-table-wrap">
                        <table class="pv2-table rhr-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Día</th>
                                    <th>Nombre</th>
                                    <th>Alcance</th>
                                    <th>Tipo</th>
                                    <th class="rhr-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="f in feriadosVisibles" :key="f.holidayID" class="row_razon" :class="{ 'is-movable': !esUno(f.isFixedDate) }">
                                    <td data-label="Fecha"><span class="rhr-strong">{{ f.date }}</span></td>
                                    <td data-label="Día"><span>{{ nombreDia(f.date) }}</span></td>
                                    <td data-label="Nombre"><span class="rhr-break">{{ f.name }}</span></td>
                                    <td data-label="Alcance"><span class="rhr-chip" :class="numero(f.stateID) === 0 ? 'is-accent' : 'is-local'" :title="numero(f.stateID) === 0 ? 'Aplica en todo el país' : 'Feriado local: solo colaboradores de este departamento del país'">{{ numero(f.stateID) === 0 ? 'Nacional' : (f.stateName || 'Departamento del país') }}</span></td>
                                    <td data-label="Tipo"><span class="rhr-chip" :class="esUno(f.isFixedDate) ? 'is-holiday' : 'is-movable'">{{ esUno(f.isFixedDate) ? 'Fecha fija' : 'Móvil' }}</span></td>
                                    <td data-label="Acciones" class="rhr-right">
                                        <span v-if="confirmarFeriadoID === f.holidayID" class="rhr-row-actions">
                                            <span class="rhr-confirm-text">¿Eliminar?</span>
                                            <button type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" :disabled="eliminandoFeriado" @click="confirmarFeriadoID = 0">No</button>
                                            <button type="button" class="btn btn-danger rhr-btn-sm" :disabled="eliminandoFeriado" @click="eliminarFeriado(f)">{{ eliminandoFeriado ? 'Eliminando...' : 'Sí' }}</button>
                                        </span>
                                        <span v-else class="rhr-row-actions">
                                            <button type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" @click="abrirFeriado(f, '')"><i class="icon16 i-pencil"></i> Editar</button>
                                            <button type="button" class="btn btn-link rhr-btn-del rhr-btn-sm" title="Eliminar" aria-label="Eliminar feriado" @click="confirmarFeriadoID = f.holidayID"><i class="icon16 i-remove"></i></button>
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>

        <!-- ======================= Modales (Bootstrap 3 del tema, teletransportados a body) ======================= -->
        <teleport to="body">
            <!-- Modal feriado -->
            <div class="modal fade" id="rhrModalFeriado" tabindex="-1" role="dialog" aria-labelledby="rhrModalFeriadoTitulo" aria-hidden="true" data-backdrop="static" data-keyboard="false">
                <div class="modal-dialog rhr-modal-dialog" role="document">
                    <form class="modal-content pv2 rhr" autocomplete="off" @submit.prevent="guardarFeriado">
                        <div class="modal-header rhr-modal-header">
                            <div class="rhr-modal-head-info">
                                <span class="rhr-modal-icon"><i class="icon20 i-calendar-4"></i></span>
                                <div>
                                    <h4 class="modal-title" id="rhrModalFeriadoTitulo">{{ formFeriado.holidayID > 0 ? 'Editar feriado' : 'Nuevo feriado' }}</h4>
                                    <p class="rhr-modal-sub">Año {{ anio }}</p>
                                </div>
                            </div>
                            <button type="button" class="rhr-modal-close" aria-label="Cerrar" title="Cerrar" :disabled="guardandoFeriado" @click="cerrarModal('#rhrModalFeriado', guardandoFeriado)">&#10005;</button>
                        </div>
                        <div class="modal-body rhr-modal-body">
                            <div v-if="errorFormFeriado" class="rhr-alert is-error" role="alert">{{ errorFormFeriado }}</div>

                            <div class="rhr-grid rhr-grid-2">
                                <div class="form-group">
                                    <label class="pv2-label" for="rhrFerFecha">Fecha <span class="pv2-req">*</span></label>
                                    <input type="date" id="rhrFerFecha" class="form-control" autocomplete="off" :min="anio + '-01-01'" :max="anio + '-12-31'" v-model="formFeriado.date">
                                    <span class="pv2-help">{{ formFeriado.date ? nombreDiaLargo(formFeriado.date) : 'Debe ser del año ' + anio }}</span>
                                </div>
                                <div class="form-group">
                                    <label class="pv2-label" for="rhrFerNombre">Nombre <span class="pv2-req">*</span></label>
                                    <input type="text" id="rhrFerNombre" class="form-control" maxlength="250" autocomplete="off" placeholder="Ej.: Día de la Independencia" v-model="formFeriado.name">
                                </div>
                            </div>

                            <div class="rhr-bloque">
                                <label class="rhr-check"><input type="checkbox" v-model="formFeriado.isFixedDate"> Fecha fija cada año</label>
                                <span class="pv2-help">{{ formFeriado.isFixedDate ? 'Al replicar el año se copia con el mismo día y mes.' : 'Feriado móvil (por ejemplo Semana Santa): al replicar se copia con el mismo día y mes, revise la fecha.' }}</span>
                            </div>

                            <!-- Alcance por departamento del país (ubicación del colaborador); al editar es uno solo -->
                            <div class="rhr-bloque" v-if="formFeriado.holidayID > 0">
                                <label class="pv2-label" for="rhrFerEstado">Alcance</label>
                                <select id="rhrFerEstado" class="form-control" v-model="formFeriado.stateID">
                                    <option value="0">Nacional (todo el país)</option>
                                    <option v-if="estadoFueraCatalogo" :value="formFeriado.stateID">{{ formFeriado.stateName || 'Departamento del país' }} (fuera del catálogo)</option>
                                    <option v-for="s in estados" :key="s.stateID" :value="String(s.stateID)">{{ s.name }}</option>
                                </select>
                                <span class="pv2-help">Un feriado local aplica solo a los colaboradores de ese departamento del país (ficha del colaborador), no al departamento de la empresa.</span>
                            </div>
                            <div class="rhr-bloque" v-else>
                                <span class="pv2-label">Alcance</span>
                                <div class="rhr-radios">
                                    <label class="rhr-check"><input type="radio" value="NACIONAL" v-model="formFeriado.alcance"> Nacional (todo el país)</label>
                                    <label class="rhr-check"><input type="radio" value="ESTADOS" v-model="formFeriado.alcance" :disabled="estados.length === 0"> Solo algunos departamentos del país</label>
                                </div>
                                <span v-if="estados.length === 0" class="pv2-help">No hay departamentos del país en el catálogo de colaboradores; solo se pueden registrar feriados nacionales.</span>
                                <span v-else class="pv2-help">Un feriado local aplica solo a los colaboradores de ese departamento del país (ficha del colaborador), no al departamento de la empresa.</span>
                                <div v-if="formFeriado.alcance === 'ESTADOS'" class="rhr-deptos">
                                    <label v-for="s in estados" :key="s.stateID" class="rhr-check rhr-depto-check">
                                        <input type="checkbox" v-model="formFeriado.seleccion[s.stateID]"> {{ s.name }}
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer rhr-modal-footer">
                            <button type="button" class="btn btn-default rhr-btn-soft" :disabled="guardandoFeriado" @click="cerrarModal('#rhrModalFeriado', guardandoFeriado)">Cancelar</button>
                            <button type="submit" class="btn btn-primary" :disabled="guardandoFeriado"><i class="icon16 i-checkmark-4"></i> {{ guardandoFeriado ? 'Guardando...' : 'Guardar' }}</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal replicar año -->
            <div class="modal fade" id="rhrModalReplicar" tabindex="-1" role="dialog" aria-labelledby="rhrModalReplicarTitulo" aria-hidden="true" data-backdrop="static" data-keyboard="false">
                <div class="modal-dialog rhr-modal-dialog" role="document">
                    <form class="modal-content pv2 rhr" autocomplete="off" @submit.prevent="replicar">
                        <div class="modal-header rhr-modal-header">
                            <div class="rhr-modal-head-info">
                                <span class="rhr-modal-icon"><i class="icon20 i-copy"></i></span>
                                <div>
                                    <h4 class="modal-title" id="rhrModalReplicarTitulo">Replicar año</h4>
                                    <p class="rhr-modal-sub">Copia horarios y feriados de un año a otro</p>
                                </div>
                            </div>
                            <button type="button" class="rhr-modal-close" aria-label="Cerrar" title="Cerrar" :disabled="replicando" @click="cerrarModal('#rhrModalReplicar', replicando)">&#10005;</button>
                        </div>
                        <div class="modal-body rhr-modal-body">
                            <div v-if="errorReplicar" class="rhr-alert is-error" role="alert">{{ errorReplicar }}</div>

                            <!-- Resultado -->
                            <template v-if="resultadoReplicar">
                                <div class="rhr-alert is-ok">Réplica de {{ formReplicar.fromYear }} a {{ formReplicar.toYear }} terminada.</div>
                                <div class="rhr-result">
                                    <div class="rhr-result-item"><span class="pv2-label">Horarios copiados</span><span class="rhr-result-value">{{ entero(resultadoReplicar.schedulesCopied) }}</span></div>
                                    <div class="rhr-result-item"><span class="pv2-label">Horarios omitidos (ya existían)</span><span class="rhr-result-value">{{ entero(resultadoReplicar.schedulesSkipped) }}</span></div>
                                    <div class="rhr-result-item"><span class="pv2-label">Feriados copiados</span><span class="rhr-result-value">{{ entero(resultadoReplicar.holidaysCopied) }}</span></div>
                                    <div class="rhr-result-item"><span class="pv2-label">Feriados omitidos (ya existían)</span><span class="rhr-result-value">{{ entero(resultadoReplicar.holidaysSkipped) }}</span></div>
                                </div>
                                <div v-if="numero(resultadoReplicar.holidaysMovable) > 0" class="rhr-alert is-warn">
                                    Se copiaron {{ entero(resultadoReplicar.holidaysMovable) }} feriados móviles con el mismo día y mes: revise sus fechas en {{ formReplicar.toYear }}.
                                </div>
                                <div v-if="omitidosReplicar.length > 0" class="rhr-bloque">
                                    <span class="pv2-label">Feriados no copiados</span>
                                    <ul class="rhr-omitidos">
                                        <li v-for="(o, i) in omitidosReplicar" :key="i"><span class="rhr-strong">{{ o.date }}</span> {{ o.name }} <span class="rhr-sub">{{ o.reason }}</span></li>
                                    </ul>
                                </div>
                                <div v-if="formReplicar.toYear === anio && cantidadCambios > 0" class="rhr-alert is-info">
                                    Tiene cambios sin guardar en {{ anio }}; recargue el año para ver lo replicado.
                                </div>
                            </template>

                            <!-- Formulario -->
                            <template v-else>
                                <div class="rhr-grid rhr-grid-2">
                                    <div class="form-group">
                                        <label class="pv2-label" for="rhrRepDesde">Copiar desde <span class="pv2-req">*</span></label>
                                        <select id="rhrRepDesde" class="form-control" v-model.number="formReplicar.fromYear">
                                            <option v-for="a in aniosOpciones" :key="a" :value="a">{{ a }}{{ aniosConDatos.indexOf(a) >= 0 ? '' : ' (sin datos)' }}</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="pv2-label" for="rhrRepHasta">Hacia el año <span class="pv2-req">*</span></label>
                                        <input type="number" id="rhrRepHasta" class="form-control" min="2000" max="2100" step="1" inputmode="numeric" autocomplete="off" v-model.number="formReplicar.toYear">
                                    </div>
                                </div>
                                <div class="rhr-bloque">
                                    <span class="pv2-label">Qué copiar</span>
                                    <label class="rhr-check"><input type="checkbox" v-model="formReplicar.includeSchedules"> Horarios por departamento (incluye el general)</label>
                                    <label class="rhr-check"><input type="checkbox" v-model="formReplicar.includeHolidays"> Feriados</label>
                                    <span class="pv2-help">Los feriados se mueven al mismo día y mes del año destino; el 29 de febrero no se copia a un año no bisiesto.</span>
                                </div>
                                <div class="rhr-bloque" :class="{ 'is-danger': formReplicar.overwrite }">
                                    <label class="rhr-check"><input type="checkbox" v-model="formReplicar.overwrite"> Sobrescribir lo que ya existe en el año destino</label>
                                    <span v-if="formReplicar.overwrite" class="rhr-alert is-error">Se reemplazarán los horarios y se darán de baja los feriados que ya tenga {{ formReplicar.toYear || 'el año destino' }}.</span>
                                    <span v-else class="pv2-help">Sin marcar, solo se copia lo que falta en el año destino.</span>
                                </div>
                            </template>
                        </div>
                        <div class="modal-footer rhr-modal-footer">
                            <template v-if="resultadoReplicar">
                                <button type="button" class="btn btn-default rhr-btn-soft" @click="cerrarModal('#rhrModalReplicar', false)">Cerrar</button>
                                <button v-if="formReplicar.toYear !== anio || cantidadCambios > 0" type="button" class="btn btn-primary" @click="verAnioReplicado"><i class="icon16 i-calendar-4"></i> Ver {{ formReplicar.toYear }}</button>
                            </template>
                            <template v-else>
                                <button type="button" class="btn btn-default rhr-btn-soft" :disabled="replicando" @click="cerrarModal('#rhrModalReplicar', replicando)">Cancelar</button>
                                <button type="submit" class="btn btn-primary" :class="{ 'btn-danger': formReplicar.overwrite }" :disabled="replicando"><i class="icon16 i-copy"></i> {{ replicando ? 'Replicando...' : 'Replicar' }}</button>
                            </template>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal cambios sin guardar -->
            <div class="modal fade" id="rhrModalCambios" tabindex="-1" role="dialog" aria-labelledby="rhrModalCambiosTitulo" aria-hidden="true" data-backdrop="static" data-keyboard="false">
                <div class="modal-dialog rhr-modal-dialog rhr-modal-sm" role="document">
                    <div class="modal-content pv2 rhr">
                        <div class="modal-header rhr-modal-header is-warn">
                            <div class="rhr-modal-head-info">
                                <span class="rhr-modal-icon"><i class="icon20 i-warning"></i></span>
                                <div>
                                    <h4 class="modal-title" id="rhrModalCambiosTitulo">Cambios sin guardar</h4>
                                    <p class="rhr-modal-sub">Año {{ anio }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="modal-body rhr-modal-body">
                            <p>Hay {{ entero(cantidadCambios) }} {{ cantidadCambios === 1 ? 'horario' : 'horarios' }} con cambios sin guardar:</p>
                            <ul class="rhr-omitidos">
                                <li v-for="t in tarjetasSucias" :key="t.departamentID"><span class="rhr-strong">{{ t.name }}</span></li>
                            </ul>
                            <p>Si continúa {{ pendiente ? ('a ' + pendiente.anio) : '' }}, esos cambios se pierden.</p>
                        </div>
                        <div class="modal-footer rhr-modal-footer">
                            <button type="button" class="btn btn-default rhr-btn-soft" @click="seguirEditando">Seguir editando</button>
                            <button type="button" class="btn btn-danger" @click="descartarYContinuar"><i class="icon16 i-undo-2"></i> Descartar y continuar</button>
                        </div>
                    </div>
                </div>
            </div>
        </teleport>
    </div>
</script>
