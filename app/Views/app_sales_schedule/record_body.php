<?php
    /* Expediente: historial de cronogramas de una entidad (cliente, empleado, proveedor o activo) */
    $schMobile = (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : "";
?>
<div id="schRecordApp" class="pv2<?php echo $schMobile; ?>" style="visibility:hidden">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-list-2"></i></div>
            <div style="min-width:0;">
                <p class="pv2-header-title">{{ lbl.recordTitle.toUpperCase() }} <span class="pv2-chip" v-if="entidad.id > 0" v-cloak>{{ etiquetaEntidad(entidad.type) }}</span></p>
                <p class="pv2-header-sub">{{ entidad.id > 0 ? entidad.name : ('Historial de ' + lbl.scheduleTitlePlural.toLowerCase() + ', resultados y productos') }}</p>
            </div>
        </div>
        <div class="pv2-actions">
            <a href="<?php echo base_url(); ?>/app_sales_schedule/index" class="btn btn-default"><i class="icon16 i-rotate"></i> {{ lbl.scheduleTitlePlural }}</a>
            <a href="<?php echo base_url(); ?>/app_sales_schedule/news" class="btn btn-default"><i class="icon16 i-plus"></i> Nuevo</a>
            <a href="#" class="btn btn-primary" v-if="datos" v-cloak @click.prevent="imprimir"><i class="icon16 i-print"></i> Imprimir</a>
        </div>
    </div>

    <div class="sch-alert is-bad" v-if="errorCatalogos" v-cloak><strong>!</strong><span>{{ errorCatalogos }}</span></div>

    <!-- seleccion de entidad -->
    <div class="pv2-card sch-no-print">
        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-user"></i></span> {{ lbl.labelEntity }}</p>
        <div class="sch-types">
            <button type="button" v-for="(t, i) in tiposEntidad" :key="'et' + t" :class="['sch-type', 'sch-color-' + (i % 6), {'is-active': entidad.type == t}]" @click="elegirTipoEntidad(t)">
                <span class="sch-type-name">{{ etiquetaEntidad(t) }}</span>
            </button>
        </div>
        <div class="sch-entity" :class="{'is-empty': !(entidad.id > 0)}">
            <div class="sch-avatar">{{ entidad.id > 0 ? inicial(entidad.name) : '?' }}</div>
            <div class="sch-entity-body">
                <span class="sch-entity-name">{{ entidad.id > 0 ? entidad.name : ('Seleccione ' + etiquetaEntidad(entidad.type).toLowerCase()) }}</span>
                <span class="sch-entity-sub">{{ entidad.id > 0 ? (etiquetaEntidad(entidad.type) + (entidad.code ? ' · ' + entidad.code : '')) : 'Use el botón Buscar para abrir su ' + lbl.recordTitle.toLowerCase() }}</span>
            </div>
            <button type="button" class="btn btn-primary" @click="buscarEntidad"><i class="icon16 i-search-5"></i> {{ entidad.id > 0 ? 'Cambiar' : 'Buscar' }}</button>
        </div>
    </div>

    <!-- sin entidad -->
    <div class="pv2-card" v-if="!(entidad.id > 0)" v-cloak>
        <div class="pv2-empty">
            <i class="icon16 i-list-2"></i>
            Elija el tipo y busque {{ etiquetaEntidad(entidad.type).toLowerCase() }} para ver su {{ lbl.recordTitle.toLowerCase() }}.
        </div>
    </div>

    <template v-else>
        <div class="sch-alert is-info" v-if="cargando" v-cloak><strong>i</strong><span>Cargando {{ lbl.recordTitle.toLowerCase() }}…</span></div>
        <div class="sch-alert is-bad" v-if="errorCarga" v-cloak><strong>!</strong><span>{{ errorCarga }}</span> <a href="#" @click.prevent="cargar">Reintentar</a></div>

        <template v-if="datos">
            <!-- resumen -->
            <div class="pv2-card">
                <div class="sch-rec-head">
                    <div class="sch-avatar">{{ inicial(entidad.name) }}</div>
                    <div class="sch-entity-body">
                        <span class="sch-entity-name" style="font-size:18px;">{{ entidad.name }}</span>
                        <span class="sch-entity-sub">{{ etiquetaEntidad(entidad.type) }} · Período {{ fechaCorta(filtro.desde) }} al {{ fechaCorta(filtro.hasta) }}</span>
                    </div>
                </div>
            </div>
            <div class="pv2-kpis">
                <div class="pv2-kpi"><div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">{{ lbl.scheduleTitlePlural }}</span><span class="pv2-kpi-value">{{ resumen.schedules }}</span></div></div>
                <div class="pv2-kpi k-info"><div class="pv2-kpi-icon"><i class="icon16 i-rotate"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">En progreso</span><span class="pv2-kpi-value">{{ resumen.inProgress }}</span></div></div>
                <div class="pv2-kpi k-ok"><div class="pv2-kpi-icon"><i class="icon16 i-checkmark-4"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">Finalizados</span><span class="pv2-kpi-value">{{ resumen.finished }}</span></div></div>
                <div class="pv2-kpi k-ok"><div class="pv2-kpi-icon"><i class="icon16 i-checkmark-4"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">Entregadas</span><span class="pv2-kpi-value">{{ resumen.delivered }}</span></div></div>
                <div class="pv2-kpi k-warn"><div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">Pendientes</span><span class="pv2-kpi-value">{{ resumen.pending }}</span></div></div>
                <div class="pv2-kpi" :class="{'is-negative': resumen.expired > 0}"><div class="pv2-kpi-icon"><i class="icon16 i-remove"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">Vencidas</span><span class="pv2-kpi-value">{{ resumen.expired }}</span></div></div>
                <div class="pv2-kpi k-purple"><div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">Última actividad</span><span class="pv2-kpi-value">{{ resumen.lastDate ? fechaCorta(resumen.lastDate) : '—' }}</span></div></div>
                <div class="pv2-kpi k-info"><div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div><div class="pv2-kpi-body"><span class="pv2-kpi-label">Próxima actividad</span><span class="pv2-kpi-value">{{ resumen.nextDate ? fechaCorta(resumen.nextDate) : '—' }}</span></div></div>
            </div>
        </template>

        <!-- filtros y pestañas -->
        <div class="pv2-card">
            <div class="sch-filters">
                <div class="form-group">
                    <label class="pv2-label" for="txtRecQ">Buscar</label>
                    <input type="search" id="txtRecQ" class="form-control" autocomplete="off" maxlength="100" placeholder="Objetivo, resultado, producto…" v-model="filtro.q">
                </div>
                <div class="form-group">
                    <label class="pv2-label" for="txtRecType">{{ lbl.labelType }}</label>
                    <select id="txtRecType" class="form-control" v-model="filtro.areaID">
                        <option value="">Todos</option>
                        <option v-for="t in tipos" :key="'ft' + t.id" :value="t.id">{{ t.name }}</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="pv2-label" for="txtRecStatus">Estado</label>
                    <select id="txtRecStatus" class="form-control" v-model="filtro.estado">
                        <option value="">Todos</option>
                        <option v-for="e in estadosFiltro" :key="'fe' + e" :value="e">{{ e }}</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="pv2-label">Período</label>
                    <div style="display:flex; gap:6px;">
                        <input type="date" class="form-control" autocomplete="off" aria-label="Desde" v-model="filtro.desde" @change="cambiarPeriodo">
                        <input type="date" class="form-control" autocomplete="off" aria-label="Hasta" v-model="filtro.hasta" @change="cambiarPeriodo">
                    </div>
                </div>
            </div>

            <div class="sch-tabs" role="tablist">
                <button type="button" role="tab" :class="['sch-tab', {'is-active': pestana == 'timeline'}]" @click="pestana = 'timeline'">Línea de tiempo <span class="pv2-count">{{ timelineFiltrada.length }}</span></button>
                <button type="button" role="tab" :class="['sch-tab', {'is-active': pestana == 'results'}]" @click="pestana = 'results'">{{ lbl.labelResult }} <span class="pv2-count">{{ resultadosFiltrados.length }}</span></button>
                <button type="button" role="tab" :class="['sch-tab', {'is-active': pestana == 'products'}]" @click="pestana = 'products'">Productos suministrados <span class="pv2-count">{{ productosFiltrados.length }}</span></button>
            </div>

            <p class="sch-muted" v-if="cargando">Cargando…</p>

            <template v-else-if="datos">
                <!-- linea de tiempo -->
                <div v-if="pestana == 'timeline'">
                    <div class="pv2-empty" v-if="timelineFiltrada.length == 0">
                        <i class="icon16 i-calendar-4"></i>
                        {{ (datos.timeline || []).length == 0 ? 'No hay actividades registradas en el período.' : 'Ninguna actividad coincide con los filtros.' }}
                    </div>
                    <ul class="sch-timeline" v-else>
                        <li v-for="(a, k) in timelineFiltrada" :key="'tl' + k" :class="['sch-tl-item', colorTipo(a.areaID)]">
                            <button type="button" class="sch-tl-card" :title="'Abrir ' + lbl.scheduleTitle.toLowerCase() + ' #' + a.transactionNumber" @click="abrirCronograma(a)">
                                <div class="sch-line-head">
                                    <span class="sch-tl-date">{{ fechaCorta(a.date) }} {{ a.time }} · #{{ a.transactionNumber }}</span>
                                    <span class="sch-badge" :class="claseEstado(a.visual)">{{ a.visual || 'SIN ESTADO' }}</span>
                                </div>
                                <p class="sch-line-title" style="margin-top:4px;">{{ a.objective || a.title }}</p>
                                <p class="sch-line-text"><span class="sch-chip" v-if="a.typeName">{{ a.typeName }}</span> <span class="sch-muted" v-if="a.title && a.objective">{{ a.title }}</span></p>
                                <p class="sch-line-text" v-if="a.tasks"><b>{{ lbl.labelTasks }}:</b> {{ a.tasks }}</p>
                                <p class="sch-line-text" v-if="a.result"><b>{{ lbl.labelResult }}:</b> {{ a.result }}</p>
                                <p class="sch-line-text" v-if="a.comment"><b>{{ lbl.labelComment }}:</b> {{ a.comment }}</p>
                                <div class="sch-chips" v-if="a.products && a.products.length > 0">
                                    <span class="sch-chip" v-for="(p, j) in a.products" :key="'tp' + k + '-' + j">{{ p.itemName }} × {{ fmt(p.quantity) }}</span>
                                </div>
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- diagnosticos / resultados -->
                <div v-if="pestana == 'results'">
                    <div class="pv2-empty" v-if="resultadosFiltrados.length == 0">
                        <i class="icon16 i-file"></i>
                        No hay {{ lbl.labelResult.toLowerCase() }} registrados con estos filtros.
                    </div>
                    <ul class="sch-agenda" v-else>
                        <li v-for="(r, k) in resultadosFiltrados" :key="'rs' + k" :class="['sch-line', claseEstado(r.visual)]">
                            <div class="sch-line-date">
                                <span class="sch-line-day">{{ diaMes(r.date) }}</span>
                                <span class="sch-line-month">{{ mesCorto(r.date) }}</span>
                                <span class="sch-line-time">{{ r.time }}</span>
                            </div>
                            <div class="sch-line-body">
                                <div class="sch-line-head">
                                    <p class="sch-line-title">{{ r.objective || r.title }}</p>
                                    <span class="sch-badge" :class="claseEstado(r.visual)">{{ r.visual }}</span>
                                </div>
                                <div class="sch-result-text">{{ r.result }}</div>
                                <div class="sch-line-actions">
                                    <button type="button" class="btn btn-default" @click="abrirCronograma(r)"><i class="icon16 i-file"></i> #{{ r.transactionNumber }}<template v-if="r.typeName"> · {{ r.typeName }}</template></button>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- productos suministrados -->
                <div v-if="pestana == 'products'">
                    <div class="pv2-empty" v-if="productosFiltrados.length == 0">
                        <i class="icon16 i-list-2"></i>
                        No hay productos en el período.
                    </div>
                    <div class="pv2-table-wrap" v-else>
                        <table class="pv2-table">
                            <thead>
                                <tr><th>Producto</th><th style="text-align:right;">Cantidad total</th></tr>
                            </thead>
                            <tbody>
                                <tr class="row_razon" v-for="(p, k) in productosFiltrados" :key="'pd' + k">
                                    <td class="pv2-doc" data-label="Producto">{{ p.itemName }}</td>
                                    <td class="pv2-num" data-label="Cantidad total">{{ fmt(p.quantity) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>
