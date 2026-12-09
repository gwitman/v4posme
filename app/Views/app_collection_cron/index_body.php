<div id="app" class="pv2 pv2-has-mbar crn<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>"></div>

<?php
    // La plantilla vive aquí y se monta dentro de $(function(){...}) (ver index_script):
    // theme-genyx/js/app.js aplica Uniform a todo select presente al cargar, y eso rompe los controles de Vue.
    // Los valores se pintan con llaves de Vue o v-text; nunca v-html con datos del servidor.
    // Las variables de plantilla usan una sola llave ({cliente}); no escribir llaves dobles literales aquí.
?>
<script type="text/x-template" id="crnTemplate">
    <div>

        <!-- Encabezado -->
        <div class="pv2-card pv2-header crn-header">
            <div class="pv2-header-info">
                <div class="pv2-header-icon"><i class="bi bi-alarm" aria-hidden="true"></i></div>
                <div>
                    <p class="pv2-header-title">CRON de cobranza <span class="pv2-chip">WhatsApp</span></p>
                    <p class="pv2-header-sub">Recordatorios automáticos de cuotas y membresías</p>
                </div>
            </div>
            <div class="pv2-actions">
                <button type="button" class="btn btn-default crn-hide-xs" :disabled="refrescando" @click="refrescar(false)">
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> {{ refrescando ? 'Actualizando...' : 'Actualizar' }}
                </button>
                <button type="button" class="btn btn-primary" :disabled="!puedeCrear" :title="motivoNoCrear" @click="abrirNuevo">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo job
                </button>
            </div>
        </div>

        <!-- KPIs -->
        <div class="pv2-kpis" aria-live="polite">
            <div class="pv2-kpi">
                <div class="pv2-kpi-icon"><i class="bi bi-list-task" aria-hidden="true"></i></div>
                <div class="pv2-kpi-body"><span class="pv2-kpi-label">Total de jobs</span><span class="pv2-kpi-value">{{ entero(kpis.total) }}</span></div>
            </div>
            <div class="pv2-kpi k-ok">
                <div class="pv2-kpi-icon"><i class="bi bi-play-circle" aria-hidden="true"></i></div>
                <div class="pv2-kpi-body"><span class="pv2-kpi-label">Activos</span><span class="pv2-kpi-value">{{ entero(kpis.activos) }}</span></div>
            </div>
            <div class="pv2-kpi" :class="kpis.baja > 0 ? 'is-negative' : 'k-warn'">
                <div class="pv2-kpi-icon"><i class="bi bi-stop-circle" aria-hidden="true"></i></div>
                <div class="pv2-kpi-body"><span class="pv2-kpi-label">En baja</span><span class="pv2-kpi-value">{{ entero(kpis.baja) }}</span></div>
            </div>
            <div class="pv2-kpi k-info">
                <div class="pv2-kpi-icon"><i class="bi bi-gear" aria-hidden="true"></i></div>
                <div class="pv2-kpi-body"><span class="pv2-kpi-label">Configurados</span><span class="pv2-kpi-value">{{ entero(kpis.configurados) }}</span></div>
            </div>
        </div>

        <!-- Avisos de configuración -->
        <div v-if="!config.apiKeyConfigured" class="crn-alert is-warn" role="alert">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <span>Falta configurar el parámetro CXC_ADVERTISING_CRONJOB_API_KEY: puede crear y probar jobs, pero no levantarlos.</span>
        </div>
        <div v-if="!config.queueCronActive" class="crn-alert is-warn" role="alert">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            <span>Los mensajes quedan en cola hasta que levante el envío automático en Campañas de WhatsApp.</span>
        </div>
        <div v-if="errorLista" class="crn-alert is-error" role="alert">
            <i class="bi bi-x-circle-fill" aria-hidden="true"></i><span>{{ errorLista }}</span>
        </div>

        <!-- Lista de jobs -->
        <div class="crn-listbar">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="bi bi-clock-history" aria-hidden="true"></i></span> Jobs programados <span class="pv2-count">{{ entero(jobs.length) }} / {{ entero(config.maxJobs) }}</span></p>
            <button type="button" class="crn-icon-btn" aria-label="Actualizar estado" title="Actualizar estado" :disabled="refrescando" @click="refrescar(false)"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></button>
        </div>

        <div v-if="refrescando && jobs.length === 0" class="pv2-card crn-loading" aria-live="polite"><span class="crn-spinner" aria-hidden="true"></span> Consultando jobs...</div>

        <div v-else-if="jobs.length === 0" class="pv2-empty crn-empty">
            <i class="bi bi-alarm" aria-hidden="true"></i>
            Aún no hay jobs de cobranza. Cree uno para enviar recordatorios automáticos por WhatsApp.
            <div><button type="button" class="btn btn-primary" :disabled="!puedeCrear" @click="abrirNuevo"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo job</button></div>
        </div>

        <div v-else class="crn-jobs">
            <div v-for="job in jobs" :key="job.jobID" class="pv2-card crn-job" :class="'is-' + job.status.state">
                <div class="crn-job-head">
                    <div style="min-width: 0;">
                        <p class="crn-job-title">{{ job.name }}</p>
                        <code class="crn-job-code">{{ job.systemName }}</code>
                    </div>
                    <span class="crn-badge" :class="claseEstado(job.status.state)">{{ textoEstado(job.status.state) }}</span>
                </div>

                <div class="crn-chips">
                    <span v-for="tipo in job.types" :key="tipo" class="crn-badge is-type"><i class="bi bi-tag" aria-hidden="true"></i> {{ etiquetaTipo(tipo) }}</span>
                </div>

                <div class="crn-job-row"><i class="bi bi-calendar-week" aria-hidden="true"></i><span>{{ horarioLegible(job.schedule) }}</span></div>

                <div class="crn-job-row">
                    <i class="bi bi-activity" aria-hidden="true"></i>
                    <div style="min-width: 0;">
                        <p class="crn-muted">Última ejecución: <strong>{{ ultimaEjecucion(job) || 'Sin ejecuciones' }}</strong></p>
                        <div v-if="resumenPartes(job).length > 0" class="crn-chips">
                            <span v-for="parte in resumenPartes(job)" :key="parte.clave" class="crn-badge">{{ parte.etiqueta }}: {{ parte.valor }}</span>
                        </div>
                    </div>
                </div>

                <div v-if="job.status.createdOn" class="crn-job-row"><i class="bi bi-person-check" aria-hidden="true"></i><span class="crn-muted">Creado: {{ job.status.createdOn }}</span></div>
                <div v-if="job.status.url" class="crn-job-row"><i class="bi bi-link-45deg" aria-hidden="true"></i><code class="crn-job-url">{{ job.status.url }}</code></div>

                <div class="crn-job-actions">
                    <button v-if="!job.status.active" type="button" class="btn crn-btn-ok" :disabled="ocupado(job) || !config.apiKeyConfigured" :title="!config.apiKeyConfigured ? 'Falta CXC_ADVERTISING_CRONJOB_API_KEY' : ''" @click="levantar(job)">
                        <i class="bi bi-play-circle" aria-hidden="true"></i> {{ procesando[job.jobID] === 'create' ? 'Procesando...' : 'Levantar' }}
                    </button>
                    <button v-else type="button" class="btn crn-btn-danger-soft" :disabled="ocupado(job)" @click="detener(job)">
                        <i class="bi bi-stop-circle" aria-hidden="true"></i> {{ procesando[job.jobID] === 'stop' ? 'Procesando...' : 'Detener' }}
                    </button>
                    <button type="button" class="btn crn-btn-soft" :disabled="ocupado(job)" @click="abrirEditar(job)"><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar</button>
                    <button type="button" class="btn crn-btn-soft" :disabled="ocupado(job)" @click="probar(job)">
                        <i class="bi bi-eye" aria-hidden="true"></i> {{ procesando[job.jobID] === 'test' ? 'Probando...' : 'Probar' }}
                    </button>
                    <button type="button" class="btn crn-btn-danger-soft crn-push" :disabled="ocupado(job)" @click="eliminar(job)">
                        <i class="bi bi-trash" aria-hidden="true"></i> {{ procesando[job.jobID] === 'delete' ? 'Eliminando...' : 'Eliminar' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Barra inferior del teléfono -->
        <div v-if="!modal.abierto && !prueba.abierta" class="pv2-mbar">
            <div class="pv2-mbar-info">
                <p class="pv2-mbar-label">{{ entero(kpis.total) }} jobs · {{ entero(kpis.activos) }} activos</p>
                <p class="pv2-mbar-label">{{ entero(kpis.baja) }} en baja · {{ entero(kpis.configurados) }} configurados</p>
            </div>
            <button type="button" class="btn btn-primary" :disabled="!puedeCrear" @click="abrirNuevo"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo job</button>
        </div>

        <!-- ================= Ventana Nuevo / Editar ================= -->
        <div v-if="modal.abierto" class="crn-overlay" role="dialog" aria-modal="true" aria-labelledby="crnDialogTitle" @keydown.esc="cerrarModal">
            <form class="crn-dialog" autocomplete="off" @submit.prevent="guardar">
                <div class="crn-dialog-head">
                    <p class="crn-dialog-title" id="crnDialogTitle">{{ form.jobID > 0 ? 'Editar job' : 'Nuevo job' }}</p>
                    <button type="button" class="crn-icon-btn" aria-label="Cerrar" title="Cerrar" :disabled="modal.guardando" @click="cerrarModal"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>

                <div class="crn-dialog-body">

                    <!-- Datos -->
                    <div class="pv2-card">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="bi bi-card-text" aria-hidden="true"></i></span> Datos del job</p>
                        <div class="crn-grid">
                            <div class="form-group">
                                <label class="pv2-label" for="crnNombre">Nombre <span class="pv2-req">*</span></label>
                                <input type="text" id="crnNombre" ref="nombre" class="form-control" maxlength="100" autocomplete="off" placeholder="Ej.: Recordatorio de mora" v-model="form.name" @input="sugerirSlug">
                                <span class="pv2-help">Entre 3 y 100 caracteres.</span>
                            </div>
                            <div class="form-group">
                                <label class="pv2-label" for="crnSlug">Nombre de sistema <span class="pv2-req">*</span></label>
                                <input type="text" id="crnSlug" class="form-control" maxlength="50" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="recordatorio_mora"
                                       :readonly="form.jobID > 0" v-model.trim="form.systemName" @input="marcarSlugManual">
                                <span class="pv2-help">{{ form.jobID > 0 ? 'No se puede cambiar al editar: forma parte de la URL del cron.' : 'Minúsculas, números y guion bajo (3 a 50). Se sugiere desde el nombre.' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tipos -->
                    <div class="pv2-card">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="bi bi-tags" aria-hidden="true"></i></span> Tipos de recordatorio <span class="pv2-req">*</span></p>
                        <p v-if="config.types.length === 0" class="crn-muted">No hay tipos disponibles.</p>
                        <div class="crn-types">
                            <div v-for="tipo in config.types" :key="tipo.code" class="crn-type-opt" :class="{ 'is-on': tipoActivo(tipo.code) }">
                                <label class="crn-switch">
                                    <input type="checkbox" :checked="tipoActivo(tipo.code)" @change="alternarTipo(tipo.code, $event.target.checked)">
                                    <span class="crn-switch-ui" aria-hidden="true"></span>
                                    <span>{{ tipo.label }}</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Frecuencia -->
                    <div class="pv2-card">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="bi bi-calendar-week" aria-hidden="true"></i></span> Frecuencia</p>
                        <div class="crn-grid">
                            <div class="form-group">
                                <label class="pv2-label" for="crnModo">Se ejecuta</label>
                                <select id="crnModo" class="form-control" v-model="form.mode">
                                    <option value="daily">Todos los días</option>
                                    <option value="hours">Cada cierta cantidad de horas</option>
                                    <option value="minutes">Cada cierta cantidad de minutos</option>
                                    <option value="weekdays">Días de la semana</option>
                                </select>
                            </div>
                            <div v-if="form.mode !== 'minutes'" class="form-group">
                                <label class="pv2-label" for="crnHora">{{ form.mode === 'hours' ? 'Desde la hora' : 'Hora' }} <span class="pv2-req">*</span></label>
                                <input type="time" id="crnHora" class="form-control" step="60" autocomplete="off" v-model="form.time">
                            </div>
                            <div v-if="form.mode === 'hours'" class="form-group">
                                <label class="pv2-label" for="crnCadaHoras">Cada</label>
                                <select id="crnCadaHoras" class="form-control" v-model.number="form.everyHours">
                                    <option v-for="n in opcionesHoras" :key="n" :value="n">{{ n }} {{ n === 1 ? 'hora' : 'horas' }}</option>
                                </select>
                            </div>
                            <div v-if="form.mode === 'minutes'" class="form-group">
                                <label class="pv2-label" for="crnCadaMinutos">Cada</label>
                                <select id="crnCadaMinutos" class="form-control" v-model.number="form.everyMinutes">
                                    <option v-for="n in opcionesMinutos" :key="n" :value="n">{{ n }} minutos</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="form.mode === 'weekdays'" class="form-group">
                            <span class="pv2-label">Días <span class="pv2-req">*</span></span>
                            <div class="crn-days" role="group" aria-label="Días de la semana">
                                <label v-for="dia in diasSemana" :key="dia.valor" class="crn-day" :class="{ 'is-on': form.weekdays.indexOf(dia.valor) !== -1 }" :title="dia.nombre">
                                    <input type="checkbox" :value="dia.valor" v-model="form.weekdays"> {{ dia.corto }}
                                </label>
                            </div>
                        </div>
                        <div class="crn-alert is-info"><i class="bi bi-clock" aria-hidden="true"></i><span>{{ horarioLegible(horarioForm) }} (hora de Managua).</span></div>
                        <div v-if="form.mode === 'hours' || form.mode === 'minutes'" class="crn-alert is-warn"><i class="bi bi-info-circle-fill" aria-hidden="true"></i><span>Aunque el job se ejecute varias veces al día, cada cliente recibe como máximo un recordatorio de cuotas por día.</span></div>
                    </div>

                    <!-- Configuración por tipo -->
                    <div v-if="form.types.length === 0" class="pv2-empty"><i class="bi bi-tags" aria-hidden="true"></i>Active al menos un tipo para configurar sus parámetros y su mensaje.</div>
                    <div v-for="tipo in tiposSeleccionados" :key="'cfg' + tipo.code" class="pv2-card crn-type-section">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="bi bi-sliders" aria-hidden="true"></i></span> {{ tipo.label }}</p>

                        <div class="crn-grid">
                            <template v-for="param in tipo.params" :key="tipo.code + param.key">
                                <div v-if="parametroVisible(tipo.code, param.key)" class="form-group">
                                    <template v-if="param.type === 'bool'">
                                        <span class="pv2-label">{{ param.label }}</span>
                                        <label class="crn-switch">
                                            <input type="checkbox" v-model="form.params[tipo.code][param.key]">
                                            <span class="crn-switch-ui" aria-hidden="true"></span>
                                            <span>{{ form.params[tipo.code][param.key] ? 'Sí' : 'No' }}</span>
                                        </label>
                                    </template>
                                    <template v-else-if="param.type === 'select'">
                                        <label class="pv2-label" :for="'crnP' + tipo.code + param.key">{{ param.label }}</label>
                                        <select class="form-control" :id="'crnP' + tipo.code + param.key" v-model="form.params[tipo.code][param.key]">
                                            <option v-for="opcion in opcionesParametro(param)" :key="opcion.value" :value="opcion.value">{{ opcion.label }}</option>
                                        </select>
                                    </template>
                                    <template v-else>
                                        <label class="pv2-label" :for="'crnP' + tipo.code + param.key">{{ param.label }}</label>
                                        <input type="number" class="form-control pv2-num" :id="'crnP' + tipo.code + param.key" step="1" inputmode="numeric" autocomplete="off"
                                               :min="param.min" :max="param.max" v-model="form.params[tipo.code][param.key]">
                                        <span class="pv2-help">Entre {{ entero(param.min) }} y {{ entero(param.max) }}.</span>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <!-- Plantilla del mensaje -->
                        <div class="form-group">
                            <label class="pv2-label" :for="'crnT' + tipo.code">Mensaje <span class="pv2-req">*</span></label>
                            <div class="crn-editor">
                                <div class="crn-editor-bar" role="group" :aria-label="'Variables de ' + tipo.label">
                                    <button v-for="variable in tipo.variables" :key="variable" type="button" class="crn-chip-var" :title="'Insertar ' + token(variable)" @click="insertarVariable(tipo.code, variable)" v-text="token(variable)"></button>
                                    <span class="crn-counter" :class="{ 'is-over': largoPlantilla(tipo.code) > 1000 }" aria-live="polite">{{ entero(largoPlantilla(tipo.code)) }} / 1,000</span>
                                </div>
                                <textarea class="form-control crn-textarea" :id="'crnT' + tipo.code" rows="6" maxlength="1000" autocomplete="off"
                                          v-model="form.templates[tipo.code]"></textarea>
                            </div>
                            <span class="pv2-help">Toque una variable para insertarla donde está el cursor. Use *negrita* y _cursiva_.</span>
                            <button v-if="tipo.defaultTemplate" type="button" class="btn btn-default crn-btn-soft" style="margin-top: 6px;" @click="restaurarPlantilla(tipo.code)"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Usar mensaje sugerido</button>
                            <div v-if="variablesDesconocidas(tipo).length > 0" class="crn-alert is-warn" style="margin-top: 8px;">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                <span>Variables no reconocidas (se enviarán tal cual): {{ variablesDesconocidas(tipo).join(', ') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Vista previa de la URL -->
                    <div class="pv2-card">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="bi bi-link-45deg" aria-hidden="true"></i></span> URL que se registrará en cron-job.org</p>
                        <code class="crn-url">{{ urlPrevia }}</code>
                        <span class="pv2-help">El token real se genera en el servidor y no se muestra.</span>
                    </div>

                    <!-- Errores -->
                    <div v-if="modal.errores.length > 0" id="crnErrores" class="crn-alert is-error" role="alert">
                        <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                        <ul><li v-for="error in modal.errores" :key="error">{{ error }}</li></ul>
                    </div>
                    <div v-if="form.jobID > 0 && form.activo" class="crn-alert is-info"><i class="bi bi-info-circle-fill" aria-hidden="true"></i><span>El job está activo: si cambia la frecuencia se actualizará también en cron-job.org.</span></div>
                </div>

                <div class="crn-dialog-foot">
                    <button type="button" class="btn btn-default" :disabled="modal.guardando" @click="cerrarModal"><i class="bi bi-x-lg" aria-hidden="true"></i> Cancelar</button>
                    <button type="submit" class="btn btn-primary" :disabled="modal.guardando"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ modal.guardando ? 'Guardando...' : 'Guardar' }}</button>
                </div>
            </form>
        </div>

        <!-- ================= Ventana Probar (dryRun) ================= -->
        <div v-if="prueba.abierta" class="crn-overlay" role="dialog" aria-modal="true" aria-labelledby="crnTestTitle" @keydown.esc="cerrarPrueba">
            <div class="crn-dialog is-small">
                <div class="crn-dialog-head">
                    <p class="crn-dialog-title" id="crnTestTitle">Prueba: {{ prueba.nombre }}</p>
                    <button type="button" class="crn-icon-btn" aria-label="Cerrar" title="Cerrar" @click="cerrarPrueba"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>
                <div class="crn-dialog-body">
                    <div v-if="prueba.cargando" class="pv2-card crn-loading" aria-live="polite"><span class="crn-spinner" aria-hidden="true"></span> Calculando destinatarios...</div>
                    <div v-else-if="prueba.error" class="crn-alert is-error" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i><span>{{ prueba.error }}</span></div>
                    <template v-else>
                        <div class="crn-alert is-info"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Simulación: no se encoló ningún mensaje ni se marcó la ejecución.</span></div>
                        <div class="pv2-kpis">
                            <div class="pv2-kpi k-info">
                                <div class="pv2-kpi-icon"><i class="bi bi-people" aria-hidden="true"></i></div>
                                <div class="pv2-kpi-body"><span class="pv2-kpi-label">Candidatos</span><span class="pv2-kpi-value">{{ entero(prueba.summary.candidates) }}</span></div>
                            </div>
                            <div class="pv2-kpi k-ok">
                                <div class="pv2-kpi-icon"><i class="bi bi-send-check" aria-hidden="true"></i></div>
                                <div class="pv2-kpi-body"><span class="pv2-kpi-label">Se encolarían</span><span class="pv2-kpi-value">{{ entero(prueba.summary.queued) }}</span></div>
                            </div>
                            <div class="pv2-kpi k-warn">
                                <div class="pv2-kpi-icon"><i class="bi bi-skip-forward" aria-hidden="true"></i></div>
                                <div class="pv2-kpi-body"><span class="pv2-kpi-label">Omitidos</span><span class="pv2-kpi-value">{{ entero(prueba.summary.skipped) }}</span></div>
                            </div>
                        </div>
                        <div v-if="prueba.preview.length === 0" class="pv2-empty"><i class="bi bi-inbox" aria-hidden="true"></i>Hoy no hay clientes que cumplan las condiciones del job.</div>
                        <template v-else>
                            <p class="crn-subtitle">Vista previa ({{ entero(prueba.preview.length) }} de {{ entero(prueba.summary.queued) }})</p>
                            <div class="crn-previews">
                                <div v-for="(item, indice) in prueba.preview" :key="indice" class="crn-preview">
                                    <div class="crn-preview-head">
                                        <span class="crn-preview-phone">+{{ item.phoneNumber }}</span>
                                        <span class="crn-badge is-type">{{ etiquetaTipo(item.type) }}</span>
                                    </div>
                                    <p class="crn-preview-text">{{ item.mensaje }}</p>
                                </div>
                            </div>
                        </template>
                    </template>
                </div>
                <div class="crn-dialog-foot">
                    <button type="button" class="btn btn-primary" @click="cerrarPrueba"><i class="bi bi-check-lg" aria-hidden="true"></i> Cerrar</button>
                </div>
            </div>
        </div>

    </div>
</script>
