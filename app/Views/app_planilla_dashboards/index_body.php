<div id="app" class="pv2 pdb<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>"></div>

<?php
    // La plantilla vive aquí y se monta dentro de $(function(){...}) (ver index_script):
    // theme-genyx/js/app.js aplica Uniform a los controles presentes al cargar, y eso rompe los controles de Vue.
    // Los valores se pintan siempre con {{ }}, nunca con v-html. Esta pantalla no muestra montos de dinero.
?>
<script type="text/x-template" id="pdbTemplate">
    <div>
        <!-- Encabezado -->
        <div class="pv2-card pv2-header">
            <div class="pv2-header-info">
                <div class="pv2-header-icon"><i class="icon20 i-stats"></i></div>
                <div>
                    <p class="pv2-header-title">INICIO · PLANILLA</p>
                    <p class="pv2-header-sub">Asistencia, puntualidad, horas extra y permisos del mes</p>
                </div>
            </div>
        </div>

        <!-- Filtro -->
        <div class="pv2-card">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-search"></i></span> Mes a consultar</p>
            <form class="pdb-filtros" autocomplete="off" @submit.prevent="consultar">
                <div class="pdb-filtro-mes">
                    <label class="pv2-label" for="pdbMes">Mes <span class="pv2-req">*</span></label>
                    <input type="month" id="pdbMes" class="form-control" autocomplete="off" placeholder="AAAA-MM" maxlength="7" v-model.trim="mes">
                </div>
                <div class="pdb-filtro-btn">
                    <button type="submit" class="btn btn-primary" :disabled="cargando"><i class="icon16 i-search"></i> {{ cargando ? 'Actualizando...' : 'Actualizar' }}</button>
                </div>
            </form>
            <div v-if="errorFiltro" class="pdb-alert is-warn" role="alert">{{ errorFiltro }}</div>
        </div>

        <!-- Estados de la consulta -->
        <div v-if="cargando" class="pv2-card"><div class="pdb-loading">Calculando indicadores del mes...</div></div>
        <div v-else-if="errorConsulta" class="pv2-card">
            <div class="pdb-alert is-error" role="alert">
                {{ errorConsulta }}
                <div><button type="button" class="btn btn-default pdb-btn-soft" @click="consultar">Reintentar</button></div>
            </div>
        </div>
        <div v-else-if="!resultado" class="pv2-card">
            <div class="pv2-empty"><i class="icon20 i-stats"></i>{{ textoSinDatos }}</div>
        </div>

        <!-- Resultado -->
        <template v-else>
            <!-- Periodo consultado -->
            <div class="pv2-card pdb-periodo">
                <div class="pdb-periodo-info">
                    <span class="pdb-periodo-mes">{{ nombreMes }}</span>
                    <span class="pdb-sub">Del {{ periodo.startOn || '—' }} al {{ periodo.endOn || '—' }}<template v-if="periodo.cutOffOn"> · Asistencia calculada hasta {{ periodo.cutOffOn }}</template></span>
                </div>
                <div class="pdb-chips">
                    <span class="pdb-chip is-info">{{ entero(periodo.workDays) }} días laborables</span>
                    <span class="pdb-chip">{{ entero(kpis.activeEmployees) }} colaboradores activos</span>
                </div>
            </div>

            <!-- Alertas -->
            <div v-if="resultado.truncated" class="pdb-alert is-warn" role="alert">La consulta se limitó por la cantidad de colaboradores: los indicadores pueden estar incompletos.</div>
            <div v-if="hayFuturos" class="pdb-alert is-info">Los días posteriores a la fecha de corte no tienen datos de asistencia; solo se muestran sus permisos.</div>
            <div v-if="numero(alertas.pendingLeaves) > 0" class="pdb-alert is-warn" role="alert">Hay {{ entero(alertas.pendingLeaves) }} permiso(s) pendiente(s) de aprobar en el mes.</div>
            <div v-if="sinHorario.length > 0" class="pdb-alert is-info">
                <span class="pdb-strong">{{ entero(sinHorario.length) }} colaborador(es) sin horario configurado:</span> no se les calculan tardanzas, ausencias ni horas esperadas.
                <div class="pdb-chips pdb-chips-alerta">
                    <span v-for="(e, i) in sinHorarioVisibles" :key="i" class="pdb-chip">{{ (e.code ? e.code + ' - ' : '') + (e.name || 'Sin nombre') }}</span>
                    <span v-if="sinHorario.length > sinHorarioVisibles.length" class="pdb-chip is-info">y {{ entero(sinHorario.length - sinHorarioVisibles.length) }} más</span>
                </div>
            </div>

            <div v-if="numero(kpis.activeEmployees) === 0" class="pv2-card">
                <div class="pv2-empty"><i class="icon20 i-users"></i>No hay colaboradores activos para calcular los indicadores.</div>
            </div>

            <template v-else>
                <!-- KPI -->
                <div class="pv2-kpis pdb-kpis">
                    <div class="pv2-kpi">
                        <div class="pv2-kpi-icon"><i class="icon16 i-users"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Colaboradores activos</span>
                            <span class="pv2-kpi-value">{{ entero(kpis.activeEmployees) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-warn">
                        <div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Tardanzas promedio / día</span>
                            <span class="pv2-kpi-value">{{ fmt(kpis.avgLatePerDay) }}</span>
                            <span class="pdb-kpi-sub">personas por día laborable</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-warn">
                        <div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Salidas tempranas / día</span>
                            <span class="pv2-kpi-value">{{ fmt(kpis.avgEarlyLeavePerDay) }}</span>
                            <span class="pdb-kpi-sub">personas por día laborable</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-ok">
                        <div class="pv2-kpi-icon"><i class="icon16 i-plus"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Personas con horas extra</span>
                            <span class="pv2-kpi-value">{{ entero(kpis.employeesWithOvertime) }}</span>
                            <span class="pdb-kpi-sub">{{ horas(kpis.overtimeHours) }} en el mes · {{ horas(kpis.avgOvertimePerDay) }} / día</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-info">
                        <div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Permisos solicitados</span>
                            <span class="pv2-kpi-value">{{ entero(kpis.leaveRequests) }}</span>
                            <span class="pdb-kpi-sub">{{ fmt(kpis.leaveDaysApproved) }} días aprobados · {{ fmt(kpis.leaveDaysPending) }} pendientes</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-purple">
                        <div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Días de vacaciones</span>
                            <span class="pv2-kpi-value">{{ fmt(kpis.vacationDays) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-info">
                        <div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Horas trabajadas promedio / día</span>
                            <span class="pv2-kpi-value">{{ horas(kpis.avgHoursWorkedPerDay) }}</span>
                            <span class="pdb-kpi-sub">esperadas {{ horas(kpis.avgHoursExpectedPerDay) }} por persona</span>
                        </div>
                    </div>
                    <div class="pv2-kpi" :class="numero(kpis.absences) > 0 ? 'is-negative' : 'k-ok'">
                        <div class="pv2-kpi-icon"><i class="icon16 i-user"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Ausencias</span>
                            <span class="pv2-kpi-value">{{ entero(kpis.absences) }}</span>
                            <span class="pdb-kpi-sub">días-persona sin marca ni permiso</span>
                        </div>
                    </div>
                    <div class="pv2-kpi" :class="claseTasa(kpis.attendanceRate)">
                        <div class="pv2-kpi-icon"><i class="icon16 i-stats"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">% Asistencia</span>
                            <span class="pv2-kpi-value">{{ fmt(kpis.attendanceRate) }} %</span>
                        </div>
                    </div>
                    <div class="pv2-kpi" :class="claseTasa(kpis.punctualityRate)">
                        <div class="pv2-kpi-icon"><i class="icon16 i-stats"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">% Puntualidad</span>
                            <span class="pv2-kpi-value">{{ fmt(kpis.punctualityRate) }} %</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-warn">
                        <div class="pv2-kpi-icon"><i class="icon16 i-warning"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Minutos tarde</span>
                            <span class="pv2-kpi-value">{{ entero(kpis.minutesLateTotal) }} min</span>
                            <span class="pdb-kpi-sub">{{ hm(kpis.minutesLateTotal) }} h · promedio {{ fmt(kpis.avgMinutesLate) }} min por tardanza</span>
                        </div>
                    </div>
                    <div class="pv2-kpi" :class="numero(kpis.hoursMissing) > 0 ? 'is-negative' : 'k-ok'">
                        <div class="pv2-kpi-icon"><i class="icon16 i-minus"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Horas faltantes</span>
                            <span class="pv2-kpi-value">{{ horas(kpis.hoursMissing) }}</span>
                            <span class="pdb-kpi-sub">esperadas no trabajadas</span>
                        </div>
                    </div>
                </div>

                <!-- Sin días en el mes -->
                <div v-if="dias.length === 0" class="pv2-card">
                    <div class="pv2-empty"><i class="icon20 i-calendar-4"></i>No hay días para mostrar en el mes seleccionado.</div>
                </div>

                <template v-else>
                    <div v-if="!hayGrafico" class="pdb-alert is-info">No se pudo cargar la librería de gráficos; el detalle se muestra en la tabla por día.</div>

                    <template v-if="hayGrafico">
                        <!-- (a) Tardanzas y salidas tempranas -->
                        <div class="pv2-card">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-clock"></i></span> Llegadas tarde y salidas tempranas por día</p>
                            <div class="pdb-chart-wrap">
                                <canvas ref="gTarde" role="img" aria-label="Cantidad de personas que llegan tarde y que salen temprano por día"></canvas>
                            </div>
                        </div>

                        <!-- (b) Horas extra -->
                        <div class="pv2-card">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-plus"></i></span> Horas extra por día</p>
                            <div class="pdb-chart-wrap">
                                <canvas ref="gExtra" role="img" aria-label="Personas con horas extra y total de horas extra por día"></canvas>
                            </div>
                        </div>

                        <!-- (c) Permisos -->
                        <div class="pdb-grid-2">
                            <div class="pv2-card">
                                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-calendar-4"></i></span> Permisos por día</p>
                                <div class="pdb-chart-wrap">
                                    <canvas ref="gPermisos" role="img" aria-label="Personas con permiso aprobado, pendiente o de vacaciones y solicitudes registradas por día"></canvas>
                                </div>
                            </div>
                            <div class="pv2-card">
                                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list"></i></span> Permisos por tipo</p>
                                <div v-if="tiposPermiso.length === 0" class="pv2-empty"><i class="icon20 i-calendar-4"></i>Sin permisos en el mes.</div>
                                <div v-else class="pdb-chart-wrap pdb-donut-wrap">
                                    <canvas ref="gTipos" role="img" aria-label="Cantidad de permisos por tipo"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- (d) Horas trabajadas -->
                        <div class="pv2-card">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-clock"></i></span> Horas trabajadas promedio por día</p>
                            <div class="pdb-chart-wrap">
                                <canvas ref="gHoras" role="img" aria-label="Horas trabajadas promedio contra horas esperadas promedio por día"></canvas>
                            </div>
                        </div>

                        <!-- (e) Asistencia -->
                        <div class="pv2-card">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-users"></i></span> Presentes y ausentes por día</p>
                            <div class="pdb-chart-wrap">
                                <canvas ref="gAsistencia" role="img" aria-label="Colaboradores presentes y ausentes por día y porcentaje de asistencia"></canvas>
                            </div>
                        </div>
                    </template>

                    <!-- Rankings -->
                    <div class="pdb-grid-2 is-even">
                        <div class="pv2-card">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-warning"></i></span> Top 10 tardanzas <span class="pv2-count">{{ entero(topTarde.length) }}</span></p>
                            <div v-if="topTarde.length === 0" class="pv2-empty"><i class="icon20 i-clock"></i>Nadie llegó tarde en el mes.</div>
                            <div v-else class="pv2-table-wrap">
                                <table class="pv2-table pdb-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Colaborador</th>
                                            <th class="pdb-right">Veces</th>
                                            <th class="pdb-right">Minutos</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(t, i) in topTarde" :key="'t' + (t.employeeID || i)" class="row_razon">
                                            <td data-label="#"><span class="pdb-strong">{{ i + 1 }}</span></td>
                                            <td data-label="Colaborador" class="pdb-col-nombre"><span class="pdb-nombre-wrap"><span class="pdb-strong pdb-nombre" :title="t.name">{{ t.name || 'Sin nombre' }}</span><span class="pdb-sub">{{ t.code || '—' }}</span></span></td>
                                            <td data-label="Veces" class="pdb-right"><span>{{ entero(t.count) }}</span></td>
                                            <td data-label="Minutos" class="pdb-right"><span class="pdb-warn-text">{{ entero(t.minutes) }} <small class="pdb-sub-inline">({{ hm(t.minutes) }})</small></span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="pv2-card">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-user"></i></span> Top 10 ausencias <span class="pv2-count">{{ entero(topAusentes.length) }}</span></p>
                            <div v-if="topAusentes.length === 0" class="pv2-empty"><i class="icon20 i-users"></i>No hubo ausencias en el mes.</div>
                            <div v-else class="pv2-table-wrap">
                                <table class="pv2-table pdb-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Colaborador</th>
                                            <th class="pdb-right">Ausencias</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(a, i) in topAusentes" :key="'a' + (a.employeeID || i)" class="row_razon">
                                            <td data-label="#"><span class="pdb-strong">{{ i + 1 }}</span></td>
                                            <td data-label="Colaborador" class="pdb-col-nombre"><span class="pdb-nombre-wrap"><span class="pdb-strong pdb-nombre" :title="a.name">{{ a.name || 'Sin nombre' }}</span><span class="pdb-sub">{{ a.code || '—' }}</span></span></td>
                                            <td data-label="Ausencias" class="pdb-right"><span class="pdb-bad-text">{{ entero(a.count) }}</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Detalle por día (siempre disponible; abierto si no hay gráficos) -->
                    <div class="pv2-card">
                        <p class="pv2-card-title">
                            <span class="pv2-ico"><i class="icon16 i-list"></i></span> Detalle por día <span class="pv2-count">{{ entero(dias.length) }}</span>
                            <button type="button" class="btn btn-default pdb-btn-soft pdb-btn-mini pdb-titulo-accion" :aria-expanded="verDetalle" @click="verDetalle = !verDetalle">{{ verDetalle ? 'Ocultar' : 'Ver detalle' }}</button>
                        </p>
                        <div v-if="verDetalle" class="pv2-table-wrap pdb-dias-wrap" tabindex="0" role="region" aria-label="Detalle por día">
                            <table class="pv2-table pdb-table pdb-table-dias">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Día</th>
                                        <th class="pdb-right">Programados</th>
                                        <th class="pdb-right">Presentes</th>
                                        <th class="pdb-right">Ausentes</th>
                                        <th class="pdb-right">Incompletos</th>
                                        <th class="pdb-right">Tarde</th>
                                        <th class="pdb-right">Salida temprana</th>
                                        <th class="pdb-right">Con extra</th>
                                        <th class="pdb-right">H. extra</th>
                                        <th class="pdb-right">Solicitudes</th>
                                        <th class="pdb-right">Permiso aprob.</th>
                                        <th class="pdb-right">Permiso pend.</th>
                                        <th class="pdb-right">Vacaciones</th>
                                        <th class="pdb-right">H. trab. prom.</th>
                                        <th class="pdb-right">H. esp. prom.</th>
                                        <th class="pdb-right">% Asistencia</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="d in dias" :key="d.date" class="row_razon" :class="{ 'is-futuro': d.isFuture }">
                                        <td data-label="Fecha"><span class="pdb-strong">{{ d.date }}</span></td>
                                        <td data-label="Día"><span>{{ d.dayName || '—' }}</span></td>
                                        <td data-label="Programados" class="pdb-right"><span>{{ enteroONulo(d.scheduled) }}</span></td>
                                        <td data-label="Presentes" class="pdb-right"><span>{{ enteroONulo(d.present) }}</span></td>
                                        <td data-label="Ausentes" class="pdb-right"><button v-if="numero(d.absent) > 0" type="button" class="pdb-bad-text pdb-num" title="Ver quiénes y por qué" @click="abrirDetalle(d, 'absent')">{{ entero(d.absent) }}</button><span v-else>{{ enteroONulo(d.absent) }}</span></td>
                                        <td data-label="Incompletos" class="pdb-right"><button v-if="numero(d.incomplete) > 0" type="button" class="pdb-num" title="Ver quiénes y por qué" @click="abrirDetalle(d, 'incomplete')">{{ entero(d.incomplete) }}</button><span v-else>{{ enteroONulo(d.incomplete) }}</span></td>
                                        <td data-label="Tarde" class="pdb-right"><button v-if="numero(d.late) > 0" type="button" class="pdb-warn-text pdb-num" title="Ver quiénes y por qué" @click="abrirDetalle(d, 'late')">{{ entero(d.late) }}</button><span v-else>{{ enteroONulo(d.late) }}</span></td>
                                        <td data-label="Salida temprana" class="pdb-right"><button v-if="numero(d.earlyLeave) > 0" type="button" class="pdb-warn-text pdb-num" title="Ver quiénes y por qué" @click="abrirDetalle(d, 'earlyLeave')">{{ entero(d.earlyLeave) }}</button><span v-else>{{ enteroONulo(d.earlyLeave) }}</span></td>
                                        <td data-label="Con extra" class="pdb-right"><span>{{ enteroONulo(d.withOvertime) }}</span></td>
                                        <td data-label="H. extra" class="pdb-right"><span>{{ fmtONulo(d.overtimeHours) }}</span></td>
                                        <td data-label="Solicitudes" class="pdb-right"><span>{{ enteroONulo(d.leaveRequests) }}</span></td>
                                        <td data-label="Permiso aprob." class="pdb-right"><span>{{ enteroONulo(d.leaveApproved) }}</span></td>
                                        <td data-label="Permiso pend." class="pdb-right"><span :class="{ 'pdb-warn-text': numero(d.leavePending) > 0 }">{{ enteroONulo(d.leavePending) }}</span></td>
                                        <td data-label="Vacaciones" class="pdb-right"><span>{{ enteroONulo(d.vacation) }}</span></td>
                                        <td data-label="H. trab. prom." class="pdb-right"><span>{{ fmtONulo(d.avgHoursWorked) }}</span></td>
                                        <td data-label="H. esp. prom." class="pdb-right"><span>{{ fmtONulo(d.avgHoursExpected) }}</span></td>
                                        <td data-label="% Asistencia" class="pdb-right"><span>{{ esNulo(d.attendanceRate) ? '—' : fmt(d.attendanceRate) + ' %' }}</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </template>
        </template>

        <!-- Modal: quiénes forman un número del día y por qué (se carga por AJAX) -->
        <div class="modal fade" id="pdbModalDetalle" tabindex="-1" role="dialog" aria-labelledby="pdbModalDetalleTitulo" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content pdb-modal">
                    <div class="modal-header pdb-modal-header">
                        <div>
                            <h4 class="modal-title" id="pdbModalDetalleTitulo">{{ detalle.titulo }}</h4>
                            <p class="pdb-modal-sub">{{ detalle.dia }}<template v-if="!detalle.cargando && !detalle.error"> · {{ entero(detalle.filas.length) }} colaborador(es)</template></p>
                        </div>
                        <button type="button" class="pdb-modal-close" data-dismiss="modal" aria-label="Cerrar" title="Cerrar">&#10005;</button>
                    </div>
                    <div class="modal-body pdb-modal-body">
                        <div v-if="detalle.cargando" class="pdb-loading">Consultando colaboradores...</div>
                        <div v-else-if="detalle.error" class="pdb-alert is-error" role="alert">
                            {{ detalle.error }}
                            <div><button type="button" class="btn btn-default pdb-btn-soft" @click="cargarDetalle">Reintentar</button></div>
                        </div>
                        <div v-else-if="detalle.filas.length === 0" class="pv2-empty"><i class="icon20 i-users"></i>Ya no hay colaboradores en este caso. Presione Actualizar para refrescar la tabla.</div>
                        <template v-else>
                            <div v-if="detalle.truncado" class="pdb-alert is-warn" role="alert">La consulta se limitó por la cantidad de colaboradores: la lista puede estar incompleta.</div>
                            <div class="pv2-table-wrap">
                                <table class="pv2-table pdb-table pdb-table-detalle">
                                    <thead>
                                        <tr>
                                            <th>Colaborador</th>
                                            <th>Turno</th>
                                            <th>Marcas</th>
                                            <th v-if="detalle.conMinutos" class="pdb-right">Minutos</th>
                                            <th>Motivo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="f in detalle.filas" :key="f.employeeID" class="row_razon">
                                            <td data-label="Colaborador"><span><span class="pdb-strong">{{ f.name || 'Sin nombre' }}</span><span class="pdb-sub">{{ f.code }}</span></span></td>
                                            <td data-label="Turno"><span><span v-for="(t, i) in f.shift" :key="i" class="pdb-linea"><pdb-hora :texto="t"></pdb-hora></span><template v-if="f.shift.length === 0">—</template></span></td>
                                            <td data-label="Marcas"><span><span v-for="(m, i) in f.marks" :key="i" class="pdb-linea"><pdb-hora :texto="m"></pdb-hora></span><template v-if="f.marks.length === 0">Sin marcas</template></span></td>
                                            <td v-if="detalle.conMinutos" data-label="Minutos" class="pdb-right"><span class="pdb-warn-text">{{ entero(f.minutes) }}</span></td>
                                            <td data-label="Motivo" class="pdb-col-motivo">
                                                <span>
                                                    <span v-for="(m, i) in f.reasons" :key="i" class="pdb-motivo"><pdb-hora :texto="m"></pdb-hora></span>
                                                    <span v-for="(p, i) in f.leaves" :key="'p' + i" class="pdb-permiso" :class="{ 'is-aprobado': p.approved }">
                                                        <span class="pdb-strong">{{ p.type || 'Permiso' }} {{ p.number }}</span> · {{ p.status || 'Sin estado' }}
                                                        <span class="pdb-sub"><pdb-hora :texto="rangoPermiso(p)"></pdb-hora></span>
                                                        <span v-if="p.note" class="pdb-sub">Nota: {{ p.note }}</span>
                                                    </span>
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </template>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</script>
