<?php
    /* Formulario comun de cronograma (news / edit). $schMode lo define news_body / edit_body. */
    $schMode   = isset($schMode) ? $schMode : "news";
    $schMobile = (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : "";
?>
<div id="schApp" class="pv2 pv2-has-mbar<?php echo $schMobile; ?>" style="visibility:hidden" data-mode="<?php echo $schMode == "edit" ? "edit" : "news"; ?>">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-calendar-4"></i></div>
            <div style="min-width:0;">
                <p class="pv2-header-title">
                    {{ lbl.scheduleTitle.toUpperCase() }}
                    <span class="pv2-chip">{{ form.transactionNumber ? ('#' + form.transactionNumber) : 'Nuevo' }}</span>
                    <span class="sch-badge" v-if="form.statusName" :class="claseEstado(form.statusName)" v-cloak>{{ form.statusName }}</span>
                    <span class="sch-badge is-template" v-if="form.isTemplate" v-cloak>Plantilla</span>
                </p>
                <p class="pv2-header-sub">{{ entidad.id > 0 ? (etiquetaEntidad(entidad.type) + ': ' + entidad.name) : 'Ficha técnica y agenda de actividades' }}</p>
            </div>
        </div>
        <div class="pv2-actions">
            <a href="<?php echo base_url(); ?>/app_sales_schedule/index" class="btn btn-default"><i class="icon16 i-rotate"></i> Lista</a>
            <a href="#" class="btn btn-default" v-if="editable" @click.prevent="abrirPlantillas"><i class="icon16 i-file"></i> Cargar plantilla</a>
            <a href="#" class="btn btn-default" v-if="esEdicion && entidad.id > 0" v-cloak @click.prevent="verExpediente"><i class="icon16 i-list-2"></i> Ver {{ lbl.recordTitle.toLowerCase() }}</a>
            <a href="#" class="btn btn-default" v-if="esEdicion && form.transactionMasterID > 0" v-cloak @click.prevent="imprimir"><i class="icon16 i-print"></i> Imprimir</a>
            <a href="#" class="btn btn-primary pv2-hide-xs" v-if="editable" :class="{disabled: guardando}" @click.prevent="guardar"><i class="icon16 i-checkmark-4"></i> {{ guardando ? 'Guardando…' : 'Guardar' }}</a>
        </div>
    </div>
    <!-- /encabezado y acciones -->

    <div class="sch-alert is-info" v-if="cargando" v-cloak><strong>i</strong><span>Cargando información…</span></div>
    <div class="sch-alert is-bad" v-if="errorCarga" v-cloak><strong>!</strong><span>{{ errorCarga }}</span></div>
    <div class="sch-alert is-warn" v-if="!editable && !cargando && !errorCarga" v-cloak><strong>!</strong><span>Este {{ lbl.scheduleTitle.toLowerCase() }} está {{ form.statusName || 'cerrado' }}: solo se puede consultar e imprimir.</span></div>

    <form autocomplete="off" @submit.prevent="guardar" v-if="!errorCarga">
        <div class="row">

            <!-- ===================== Ficha tecnica ===================== -->
            <div class="col-md-5">

                <div class="pv2-card">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Ficha técnica</p>
                    <div class="row">
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtSchNumber">Código</label>
                            <input type="text" id="txtSchNumber" class="form-control" autocomplete="off" readonly :value="form.transactionNumber || 'Automático'">
                        </div>
                        <div class="col-xs-12 col-sm-6 form-group" :class="{'has-error': errores.transactionOn}">
                            <label class="pv2-label" for="txtSchDate">Fecha <span class="pv2-req">*</span></label>
                            <input type="date" id="txtSchDate" class="form-control" autocomplete="off" v-model="form.transactionOn" :disabled="!editable">
                        </div>
                        <div class="col-xs-12 form-group" :class="{'has-error': errores.statusID}">
                            <label class="pv2-label" for="txtSchStatus">Estado <span class="pv2-req">*</span></label>
                            <select id="txtSchStatus" class="form-control" v-model="form.statusID" :disabled="!editable">
                                <option value="">-- Seleccione --</option>
                                <option v-for="s in estados" :key="'st' + s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                        </div>
                        <div class="col-xs-12 form-group" :class="{'has-error': errores.title}">
                            <label class="pv2-label" for="txtSchTitle">{{ lbl.labelTitle }} <span class="pv2-req">*</span></label>
                            <input type="text" id="txtSchTitle" class="form-control" autocomplete="off" maxlength="250" v-model="form.title" :disabled="!editable">
                        </div>
                        <div class="col-xs-12">
                            <label class="sch-switch">
                                <input type="checkbox" v-model="form.isTemplate" :disabled="!editable">
                                <span>Es plantilla <small class="sch-muted">(se podrá cargar en otros {{ lbl.scheduleTitlePlural.toLowerCase() }})</small></span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- entidad -->
                <div class="pv2-card" :class="{'has-error': errores.entity}">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-user"></i></span> {{ lbl.labelEntity }} <span class="pv2-req">*</span></p>
                    <div class="sch-types">
                        <button type="button" v-for="(t, i) in tiposEntidad" :key="'et' + t" :class="['sch-type', 'sch-color-' + (i % 6), {'is-active': entidad.type == t}]" :disabled="!editable" @click="elegirTipoEntidad(t)">
                            <span class="sch-type-name">{{ etiquetaEntidad(t) }}</span>
                        </button>
                    </div>
                    <div class="sch-entity" :class="{'is-empty': !(entidad.id > 0)}">
                        <div class="sch-avatar">{{ entidad.id > 0 ? inicial(entidad.name) : '?' }}</div>
                        <div class="sch-entity-body">
                            <span class="sch-entity-name">{{ entidad.id > 0 ? entidad.name : ('Sin ' + etiquetaEntidad(entidad.type).toLowerCase() + ' seleccionado') }}</span>
                            <span class="sch-entity-sub">{{ entidad.id > 0 ? (etiquetaEntidad(entidad.type) + (entidad.code ? ' · ' + entidad.code : '')) : 'Use el botón Buscar' }}</span>
                        </div>
                        <button type="button" class="btn btn-default" v-if="editable" @click="buscarEntidad"><i class="icon16 i-search-5"></i> {{ entidad.id > 0 ? 'Cambiar' : 'Buscar' }}</button>
                    </div>
                </div>

                <!-- tipo, clasificacion y prioridad -->
                <div class="pv2-card" :class="{'has-error': errores.areaID}">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-tag"></i></span> {{ lbl.labelType }} <span class="pv2-req">*</span></p>
                    <div class="sch-types" v-if="tipos.length > 0">
                        <button type="button" v-for="(t, i) in tipos" :key="'ty' + t.id" :class="['sch-type', 'sch-color-' + (i % 6), {'is-active': form.areaID == t.id}]" :disabled="!editable" @click="elegirTipo(t)">
                            <span class="sch-type-name">{{ t.name }}</span>
                        </button>
                    </div>
                    <p class="sch-alert is-warn" v-else>No hay tipos configurados.</p>
                    <div class="row" style="margin-top:10px;">
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtSchClass">{{ lbl.labelClassification }}</label>
                            <select id="txtSchClass" class="form-control" v-model="form.classID" :disabled="!editable">
                                <option value="">-- Ninguna --</option>
                                <option v-for="c in clasificaciones" :key="'cl' + c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtSchPriority">{{ lbl.labelPriority }}</label>
                            <select id="txtSchPriority" class="form-control" v-model="form.priorityID" :disabled="!editable">
                                <option value="">-- Ninguna --</option>
                                <option v-for="p in prioridades" :key="'pr' + p.id" :value="p.id">{{ p.name }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- textos -->
                <div class="pv2-card">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-pencil-4"></i></span> Detalle</p>
                    <div class="form-group" :class="{'has-error': errores.objective}">
                        <label class="pv2-label" for="txtSchObjective">{{ lbl.labelObjective }}</label>
                        <textarea id="txtSchObjective" class="form-control" rows="2" autocomplete="off" maxlength="1000" v-model="form.objective" :disabled="!editable"></textarea>
                    </div>
                    <div class="form-group" :class="{'has-error': errores.process}">
                        <label class="pv2-label" for="txtSchProcess">{{ lbl.labelProcess }}</label>
                        <textarea id="txtSchProcess" class="form-control" rows="2" autocomplete="off" maxlength="1000" v-model="form.process" :disabled="!editable"></textarea>
                    </div>
                    <div class="form-group" :class="{'has-error': errores.description}">
                        <label class="pv2-label" for="txtSchDescription">{{ lbl.labelDescription }}</label>
                        <textarea id="txtSchDescription" class="form-control" rows="3" autocomplete="off" maxlength="4000" v-model="form.description" :disabled="!editable"></textarea>
                    </div>
                    <div class="form-group" :class="{'has-error': errores.comment}">
                        <label class="pv2-label" for="txtSchComment">{{ lbl.labelComment }}</label>
                        <textarea id="txtSchComment" class="form-control" rows="2" autocomplete="off" maxlength="3500" v-model="form.comment" :disabled="!editable"></textarea>
                    </div>
                </div>
            </div>

            <!-- ===================== Agenda ===================== -->
            <div class="col-md-7">
                <div class="pv2-card" :class="{'has-error': errores.lines}">
                    <div class="pv2-detail-head">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-calendar-4"></i></span> Agenda <span class="pv2-count">{{ lineas.length }}</span></p>
                        <div class="sch-row-actions">
                            <div class="sch-toggle" role="group" aria-label="Vista de la agenda">
                                <button type="button" :class="{'is-active': vista == 'lista'}" @click="vista = 'lista'">Lista</button>
                                <button type="button" :class="{'is-active': vista == 'calendario'}" @click="vista = 'calendario'">Calendario</button>
                            </div>
                            <button type="button" class="btn btn-primary" v-if="editable" @click="nuevaLinea"><i class="icon16 i-plus"></i> Agregar</button>
                        </div>
                    </div>

                    <!-- filtros -->
                    <div class="sch-filters">
                        <div class="form-group">
                            <label class="pv2-label" for="txtSchFilterQ">Buscar</label>
                            <input type="search" id="txtSchFilterQ" class="form-control" autocomplete="off" placeholder="Objetivo, tareas, producto…" v-model="filtro.q">
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtSchFilterStatus">Estado</label>
                            <select id="txtSchFilterStatus" class="form-control" v-model="filtro.estado">
                                <option value="">Todos</option>
                                <option v-for="e in estadosFiltro" :key="'fe' + e" :value="e">{{ e }}</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtSchFilterFrom">Desde</label>
                            <input type="date" id="txtSchFilterFrom" class="form-control" autocomplete="off" v-model="filtro.desde">
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtSchFilterTo">Hasta</label>
                            <input type="date" id="txtSchFilterTo" class="form-control" autocomplete="off" v-model="filtro.hasta">
                        </div>
                    </div>

                    <!-- calendario mensual -->
                    <div v-if="vista == 'calendario'" v-cloak>
                        <div class="sch-cal-head">
                            <button type="button" class="btn btn-default" title="Mes anterior" @click="moverMes(-1)">&lsaquo;</button>
                            <p class="sch-cal-title">{{ nombreMes(calMes) }}</p>
                            <button type="button" class="btn btn-default" title="Mes siguiente" @click="moverMes(1)">&rsaquo;</button>
                        </div>
                        <div class="sch-cal">
                            <div class="sch-cal-dow" v-for="d in diasSemana" :key="'dw' + d">{{ d }}</div>
                            <button type="button" v-for="c in celdasCalendario" :key="'cd' + c.fecha"
                                :class="['sch-cal-day', {'is-out': !c.enMes, 'is-today': c.fecha == hoyTexto, 'is-selected': c.fecha == calDia}]"
                                @click="elegirDia(c.fecha)">
                                <span class="sch-cal-num">{{ c.dia }}</span>
                                <span class="sch-cal-dots">
                                    <span v-for="(l, k) in c.lineas.slice(0, 6)" :key="'dt' + k" :class="['sch-cal-dot', claseEstado(l.visual)]"></span>
                                </span>
                            </button>
                        </div>
                        <div class="sch-cal-legend">
                            <span><span class="sch-cal-dot is-pending"></span> Pendiente</span>
                            <span><span class="sch-cal-dot is-done"></span> Entregado</span>
                            <span><span class="sch-cal-dot is-expired"></span> Vencido</span>
                        </div>
                        <p class="sch-muted" v-if="calDia">Mostrando el día {{ fechaCorta(calDia) }} · <a href="#" @click.prevent="calDia = ''">ver todo el mes</a></p>
                        <hr style="margin:10px 0;">
                    </div>

                    <!-- lista de lineas -->
                    <div class="pv2-empty" v-if="lineas.length == 0">
                        <i class="icon16 i-calendar-4"></i>
                        Aún no hay actividades en la agenda.
                        <div v-if="editable" style="margin-top:8px;"><button type="button" class="btn btn-primary" @click="nuevaLinea"><i class="icon16 i-plus"></i> Agregar actividad</button></div>
                    </div>
                    <div class="pv2-empty" v-else-if="lineasVisibles.length == 0">
                        <i class="icon16 i-search-5"></i>
                        Ninguna actividad coincide con los filtros.
                    </div>
                    <ul class="sch-agenda" v-else>
                        <li v-for="l in lineasVisibles" :key="l.uid" :class="['sch-line', claseEstado(l.visual), {'has-error': l.error}]">
                            <div class="sch-line-date">
                                <span class="sch-line-day">{{ diaMes(l.date) }}</span>
                                <span class="sch-line-month">{{ mesCorto(l.date) }}</span>
                                <span class="sch-line-time">{{ l.time }}</span>
                            </div>
                            <div class="sch-line-body">
                                <div class="sch-line-head">
                                    <p class="sch-line-title">{{ l.objective || '(sin ' + lbl.labelObjective.toLowerCase() + ')' }}</p>
                                    <span class="sch-badge" :class="claseEstado(l.visual)">{{ l.visual || 'SIN ESTADO' }}</span>
                                </div>
                                <p class="sch-line-text" v-if="l.tasks"><b>{{ lbl.labelTasks }}:</b> {{ l.tasks }}</p>
                                <p class="sch-line-text" v-if="l.result"><b>{{ lbl.labelResult }}:</b> {{ l.result }}</p>
                                <p class="sch-line-text" v-if="l.comment"><b>{{ lbl.labelComment }}:</b> {{ l.comment }}</p>
                                <div class="sch-chips" v-if="l.products.length > 0">
                                    <span class="sch-chip" v-for="p in l.products" :key="l.uid + '-' + p.itemID">{{ p.itemName }} × {{ fmt(p.quantity) }}</span>
                                </div>
                                <div class="sch-line-actions">
                                    <button type="button" class="btn btn-default" @click="editarLinea(l)"><i class="icon16 i-pencil-4"></i> {{ editable ? 'Editar' : 'Ver' }}</button>
                                    <button type="button" class="btn btn-default" v-if="editable" @click="duplicarLinea(l)"><i class="icon16 i-plus"></i> Duplicar</button>
                                    <button type="button" class="btn btn-default pv2-btn-del" v-if="editable" @click="eliminarLinea(l)"><i class="icon16 i-remove"></i> Eliminar</button>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </form>

    <!-- ===================== Editor de linea ===================== -->
    <div class="sch-overlay" v-if="editor" v-cloak @click.self="cerrarEditor">
        <div class="sch-dialog" role="dialog" aria-modal="true">
            <div class="sch-dialog-head">
                <p class="sch-dialog-title">{{ editor.nueva ? 'Nueva actividad' : (editable ? 'Editar actividad' : 'Actividad') }}</p>
                <button type="button" class="btn btn-default" @click="cerrarEditor"><i class="icon16 i-close-2"></i> Cerrar</button>
            </div>
            <div class="sch-dialog-body">
                <div class="row">
                    <div class="col-xs-6 col-sm-4 form-group" :class="{'has-error': editor.errores.date}">
                        <label class="pv2-label" for="txtSchLineDate">Fecha <span class="pv2-req">*</span></label>
                        <input type="date" id="txtSchLineDate" class="form-control" autocomplete="off" v-model="editor.linea.date" :disabled="!editable">
                    </div>
                    <div class="col-xs-6 col-sm-4 form-group" :class="{'has-error': editor.errores.time}">
                        <label class="pv2-label" for="txtSchLineTime">Hora <span class="pv2-req">*</span></label>
                        <input type="time" id="txtSchLineTime" class="form-control" autocomplete="off" v-model="editor.linea.time" :disabled="!editable">
                    </div>
                    <div class="col-xs-12 col-sm-4 form-group" :class="{'has-error': editor.errores.statusID}">
                        <label class="pv2-label" for="txtSchLineStatus">Estado <span class="pv2-req">*</span></label>
                        <select id="txtSchLineStatus" class="form-control" v-model="editor.linea.statusID" :disabled="!editable">
                            <option value="">-- Seleccione --</option>
                            <option v-for="s in estadosLinea" :key="'ls' + s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                    <div class="col-xs-12 form-group" :class="{'has-error': editor.errores.objective}">
                        <label class="pv2-label" for="txtSchLineObjective">{{ lbl.labelObjective }} <span class="pv2-req">*</span></label>
                        <input type="text" id="txtSchLineObjective" class="form-control" autocomplete="off" maxlength="250" v-model="editor.linea.objective" :disabled="!editable">
                    </div>
                    <div class="col-xs-12 form-group" :class="{'has-error': editor.errores.tasks}">
                        <label class="pv2-label" for="txtSchLineTasks">{{ lbl.labelTasks }}</label>
                        <textarea id="txtSchLineTasks" class="form-control" rows="3" autocomplete="off" maxlength="500" v-model="editor.linea.tasks" :disabled="!editable"></textarea>
                        <span class="pv2-help">{{ (editor.linea.tasks || '').length }} / 500</span>
                    </div>
                    <div class="col-xs-12 form-group" :class="{'has-error': editor.errores.result}">
                        <label class="pv2-label" for="txtSchLineResult">{{ lbl.labelResult }}</label>
                        <input type="text" id="txtSchLineResult" class="form-control" autocomplete="off" maxlength="250" v-model="editor.linea.result" :disabled="!editable">
                    </div>
                    <div class="col-xs-12 form-group" :class="{'has-error': editor.errores.comment}">
                        <label class="pv2-label" for="txtSchLineComment">Comentarios</label>
                        <textarea id="txtSchLineComment" class="form-control" rows="2" autocomplete="off" maxlength="800" v-model="editor.linea.comment" :disabled="!editable"></textarea>
                        <span class="pv2-help">{{ (editor.linea.comment || '').length }} / 800</span>
                    </div>
                </div>

                <!-- productos de la linea -->
                <div class="pv2-detail-head" style="margin-top:4px;">
                    <p class="pv2-card-title">{{ lbl.labelProducts }} <span class="pv2-count">{{ editor.linea.products.length }}</span></p>
                    <button type="button" class="btn btn-default" v-if="editable" @click="agregarProductos"><i class="icon16 i-plus"></i> Agregar producto</button>
                </div>
                <p class="sch-muted" v-if="editor.linea.products.length == 0">Sin productos para esta actividad.</p>
                <table class="sch-products" v-else>
                    <thead>
                        <tr><th>Producto</th><th>Cantidad</th><th></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(p, k) in editor.linea.products" :key="'ep' + p.itemID">
                            <td class="sch-col-name">{{ p.itemName }} <small class="sch-muted" v-if="p.itemNumber">{{ p.itemNumber }}</small></td>
                            <td class="sch-col-qty" :class="{'has-error': p.error}">
                                <input type="text" class="form-control pv2-num" inputmode="decimal" autocomplete="off" maxlength="15" v-model="p.quantityText" :disabled="!editable" @focus="enfocarCantidad(p)" @blur="formatearCantidad(p)">
                            </td>
                            <td class="sch-col-del">
                                <button type="button" class="btn btn-link pv2-btn-del" v-if="editable" title="Quitar" @click="quitarProducto(k)"><i class="icon16 i-remove"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="sch-dialog-foot">
                <button type="button" class="btn btn-default" @click="cerrarEditor">{{ editable ? 'Cancelar' : 'Cerrar' }}</button>
                <button type="button" class="btn btn-primary" v-if="editable" @click="aceptarLinea"><i class="icon16 i-checkmark-4"></i> Aceptar</button>
            </div>
        </div>
    </div>

    <!-- ===================== Plantillas ===================== -->
    <div class="sch-overlay" v-if="plantillas.abierto" v-cloak @click.self="cerrarPlantillas">
        <div class="sch-dialog" role="dialog" aria-modal="true">
            <div class="sch-dialog-head">
                <p class="sch-dialog-title">Cargar plantilla</p>
                <button type="button" class="btn btn-default" @click="cerrarPlantillas"><i class="icon16 i-close-2"></i> Cerrar</button>
            </div>
            <div class="sch-dialog-body">
                <input type="search" class="form-control" autocomplete="off" maxlength="100" placeholder="Buscar plantilla por número, título o tipo" v-model="plantillas.q" @input="buscarPlantillasDiferido" @keydown.enter.prevent="buscarPlantillas">
                <p class="sch-muted" v-if="plantillas.cargando">Buscando…</p>
                <p class="sch-alert is-bad" v-else-if="plantillas.error" style="margin-top:10px;">{{ plantillas.error }}</p>
                <div class="pv2-empty" v-else-if="plantillas.lista.length == 0" style="margin-top:10px;">
                    <i class="icon16 i-file"></i>
                    No hay plantillas. Marque “Es plantilla” en un {{ lbl.scheduleTitle.toLowerCase() }} para reutilizarlo.
                </div>
                <ul class="sch-templates" v-else>
                    <li v-for="t in plantillas.lista" :key="'tp' + t.transactionMasterID">
                        <button type="button" class="sch-template" :disabled="plantillas.aplicando" @click="elegirPlantilla(t)">
                            <span class="sch-avatar">{{ inicial(t.title) }}</span>
                            <span class="sch-entity-body">
                                <span class="sch-entity-name">{{ t.title || ('#' + t.transactionNumber) }}</span>
                                <span class="sch-entity-sub">#{{ t.transactionNumber }}<template v-if="t.typeName"> · {{ t.typeName }}</template><template v-if="t.entityName"> · {{ t.entityName }}</template><template v-if="t.transactionOn"> · {{ fechaCorta(t.transactionOn) }}</template></span>
                            </span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- barra inferior (telefono) -->
    <div class="pv2-mbar" v-if="editable">
        <div class="pv2-mbar-info">
            <p class="pv2-mbar-label">{{ lbl.scheduleTitle }} · {{ lineas.length }} actividad(es)</p>
            <p class="pv2-mbar-total" style="font-size:15px;">{{ entidad.id > 0 ? entidad.name : 'Sin ' + lbl.labelEntity.toLowerCase() }}</p>
        </div>
        <button type="button" class="btn btn-primary" :disabled="guardando" @click="guardar"><i class="icon16 i-checkmark-4"></i> {{ guardando ? 'Guardando…' : 'Guardar' }}</button>
    </div>
</div>
