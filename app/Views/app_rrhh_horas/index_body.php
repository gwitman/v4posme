<div id="app" class="pv2 rhh<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>"></div>

<?php
    // La plantilla vive aquí y se monta dentro de $(function(){...}) (ver index_script):
    // theme-genyx/js/app.js aplica Uniform a todo select presente al cargar, y eso rompe los controles de Vue.
    // Los valores se pintan siempre con {{ }}, nunca con v-html.
?>
<script type="text/x-template" id="rhhTemplate">
    <div>
        <!-- Encabezado -->
        <div class="pv2-card pv2-header">
            <div class="pv2-header-info">
                <div class="pv2-header-icon"><i class="icon20 i-clock"></i></div>
                <div>
                    <p class="pv2-header-title">HORAS TRABAJADAS</p>
                    <p class="pv2-header-sub">Horas trabajadas, tardanzas y monto adeudado por colaborador según su horario</p>
                </div>
            </div>
        </div>

        <!-- Pestañas -->
        <div class="rhh-tabs" role="tablist">
            <button type="button" role="tab" class="rhh-tab" :class="{ 'is-active': tab === 'uno' }" :aria-selected="tab === 'uno'" @click="cambiarTab('uno')"><i class="icon16 i-user"></i> Por colaborador</button>
            <button type="button" role="tab" class="rhh-tab" :class="{ 'is-active': tab === 'todos' }" :aria-selected="tab === 'todos'" @click="cambiarTab('todos')"><i class="icon16 i-users"></i> Todos los colaboradores</button>
        </div>

        <!-- Filtro -->
        <div class="pv2-card">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-search"></i></span> Consulta {{ tab === 'todos' ? '· Todos los colaboradores' : '' }}</p>

            <form class="rhh-filtros" autocomplete="off" @submit.prevent="consultar">
                <div v-if="tab === 'uno'" class="rhh-filtro rhh-filtro-buscar">
                    <label class="pv2-label" for="rhhBuscar">Buscar colaborador</label>
                    <input type="text" id="rhhBuscar" class="form-control" autocomplete="off" placeholder="Nombre o código" v-model="textoBuscar">
                    <span class="pv2-help">{{ buscandoEmpleados ? 'Buscando...' : (errorEmpleados ? '' : (entero(empleados.length) + ' colaboradores encontrados')) }}</span>
                </div>
                <div class="rhh-filtro rhh-filtro-emp" :class="{ 'is-todos': tab === 'todos' }">
                    <label class="pv2-label" for="rhhColaborador">Colaborador <span class="pv2-req">*</span></label>
                    <select id="rhhColaborador" class="form-control" v-model="filtro.employeeID" :disabled="buscandoEmpleados && empleados.length === 0 && tab === 'uno'">
                        <option value="">{{ empleados.length === 0 ? 'Sin resultados' : 'Seleccione...' }}</option>
                        <option value="TODOS">★ Todos los colaboradores</option>
                        <option v-for="emp in empleados" :key="emp.employeeID" :value="String(emp.employeeID)">{{ etiquetaEmpleado(emp) }}</option>
                    </select>
                </div>
                <div class="rhh-filtro rhh-filtro-fecha">
                    <label class="pv2-label" for="rhhDesde">Desde <span class="pv2-req">*</span></label>
                    <input type="date" id="rhhDesde" class="form-control" autocomplete="off" v-model="filtro.startOn">
                </div>
                <div class="rhh-filtro rhh-filtro-fecha">
                    <label class="pv2-label" for="rhhHasta">Hasta <span class="pv2-req">*</span></label>
                    <input type="date" id="rhhHasta" class="form-control" autocomplete="off" v-model="filtro.endOn">
                </div>
                <div class="rhh-filtro-btn">
                    <button type="submit" class="btn btn-primary" :disabled="cargando"><i class="icon16 i-search"></i> {{ cargando ? 'Consultando...' : 'Consultar' }}</button>
                </div>
            </form>

            <div v-if="errorEmpleados" class="rhh-alert is-error" role="alert">
                {{ errorEmpleados }}
                <div><button type="button" class="btn btn-default rhh-btn-soft" @click="buscarEmpleados">Reintentar</button></div>
            </div>
            <div v-if="errorFiltro" class="rhh-alert is-warn" role="alert">{{ errorFiltro }}</div>
            <div v-if="errorExport" class="rhh-alert is-error" role="alert">{{ errorExport }}</div>
        </div>

        <!-- ===================== PESTAÑA: POR COLABORADOR ===================== -->
        <template v-if="tab === 'uno'">
        <!-- Estados de la consulta -->
        <div v-if="cargando" class="pv2-card"><div class="rhh-loading">Calculando horas trabajadas...</div></div>
        <div v-else-if="errorConsulta" class="pv2-card">
            <div class="rhh-alert is-error" role="alert">
                {{ errorConsulta }}
                <div><button type="button" class="btn btn-default rhh-btn-soft" @click="consultar">Reintentar</button></div>
            </div>
        </div>
        <div v-else-if="!resultado" class="pv2-card">
            <div class="pv2-empty"><i class="icon20 i-clock"></i>Elija el colaborador y el rango de fechas, luego presione Consultar.</div>
        </div>

        <!-- Resultado -->
        <template v-else>
            <!-- Colaborador consultado -->
            <div class="pv2-card rhh-emp">
                <div class="rhh-emp-info">
                    <span class="rhh-emp-nombre">{{ resultado.employee.name || 'Sin nombre' }}</span>
                    <span class="rhh-sub">Código {{ resultado.employee.code || '—' }} · Del {{ resultado.startOn }} al {{ resultado.endOn }}</span>
                </div>
                <!-- Un grupo de chips por período; con un solo horario en el rango hay un único grupo sin fechas -->
                <div v-if="gruposPeriodo.length > 0" class="rhh-periodos">
                    <div v-for="(p, n) in gruposPeriodo" :key="'p' + n">
                        <span v-if="p.from" class="rhh-periodo-rango">Del {{ p.from }} al {{ p.to }}</span>
                        <div v-if="p.schedule" class="rhh-chips">
                            <span class="rhh-chip" :class="claseOrigen(p.schedule.source)">{{ textoOrigen(p.schedule) }}</span>
                            <!-- Horario por tramos: un chip por grupo de días con los mismos tramos (Lun–Vie 08:00-12:00 / 14:00-18:00) -->
                            <template v-if="p.schedule.hasBlocks">
                                <span v-for="(grupo, i) in gruposHorario(p.schedule)" :key="'hg' + i" class="rhh-chip is-info">{{ grupo }}</span>
                            </template>
                            <span v-else class="rhh-chip is-info">Horario {{ hora12(p.schedule.startTime) }} a {{ hora12(p.schedule.endTime) }}</span>
                            <span class="rhh-chip">Tolerancia entrada {{ entero(toleranciaEntrada(p.schedule)) }} min</span>
                            <span class="rhh-chip">Tolerancia salida {{ entero(p.schedule.toleranceOutMin) }} min</span>
                            <span v-if="!p.schedule.hasBlocks" class="rhh-chip">Almuerzo {{ entero(p.schedule.lunchMin) }} min</span>
                            <span v-if="!p.schedule.hasBlocks" class="rhh-chip">{{ textoDiasHorario(p.schedule) }}</span>
                            <span class="rhh-chip is-extra">{{ numero(p.schedule.maxExtraHoursWeek) > 0 ? ('Tope extra ' + fmt(p.schedule.maxExtraHoursWeek) + ' h/semana') : 'Horas extra sin tope' }}</span>
                            <span class="rhh-chip is-extra">Hora extra {{ costoExtraVaria(p) ? 'varios costos' : fmt(p.schedule.extraHourCost) }}</span>
                        </div>
                        <div v-else class="rhh-chips"><span class="rhh-chip is-bad">Sin horario</span></div>
                    </div>
                </div>
            </div>

            <div v-if="periodos.length > 0" class="rhh-alert is-info">{{ totalHorarios(resultado.employee) > 1 ? ('En este rango rigen ' + entero(totalHorarios(resultado.employee)) + ' horarios; cada día se calcula con el suyo.') : 'El colaborador no tuvo horario en todo el rango; cada día se calcula con el que le corresponde.' }}</div>
            <div v-else-if="!horario" class="rhh-alert is-warn" role="alert">El colaborador no tiene horario: configure el de su departamento o el general en RRHH &gt; Configuración de horarios, o un horario propio en Colaborador &gt; Horario.</div>
            <div v-else-if="aniosHorario > 1" class="rhh-alert is-info">El rango abarca varios años: cada día se calcula con el horario y los feriados de su año.</div>

            <!-- KPI -->
            <div class="pv2-kpis rhh-kpis">
                <div class="pv2-kpi k-ok">
                    <div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Horas trabajadas</span>
                        <span class="pv2-kpi-value">{{ horas(resumen.hoursWorked) }}</span>
                    </div>
                </div>
                <div class="pv2-kpi k-info">
                    <div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Horas esperadas</span>
                        <span class="pv2-kpi-value">{{ horas(resumen.hoursExpected) }}</span>
                    </div>
                </div>
                <div class="pv2-kpi" :class="numero(resumen.hoursMissing) > 0 ? 'is-negative' : 'k-ok'">
                    <div class="pv2-kpi-icon"><i class="icon16 i-minus"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Horas no trabajadas</span>
                        <span class="pv2-kpi-value">{{ horas(resumen.hoursMissing) }}</span>
                    </div>
                </div>
                <div class="pv2-kpi k-warn">
                    <div class="pv2-kpi-icon"><i class="icon16 i-warning"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Minutos tarde</span>
                        <span class="pv2-kpi-value">{{ entero(resumen.minutesLate) }} min <small class="rhh-kpi-sub">({{ hm(resumen.minutesLate) }})</small></span>
                    </div>
                </div>
                <div class="pv2-kpi k-purple">
                    <div class="pv2-kpi-icon"><i class="icon16 i-coin"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Costo por hora</span>
                        <template v-if="resumen.hourCostMixed === true">
                            <span class="pv2-kpi-value rhh-kpi-texto">Varios costos</span>
                            <span v-for="(l, i) in lineasCosto(resultado.employee)" :key="i" class="rhh-costo-linea">{{ l }}</span>
                        </template>
                        <span v-else class="pv2-kpi-value">{{ fmt(resumen.hourCost) }}</span>
                    </div>
                </div>
                <div class="pv2-kpi k-info">
                    <div class="pv2-kpi-icon"><i class="icon16 i-plus"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Horas extra pagables</span>
                        <span class="pv2-kpi-value">{{ horas(resumen.hoursExtra) }} <small v-if="numero(resumen.hoursExtraOverCap) > 0" class="rhh-kpi-sub">({{ fmt(resumen.hoursExtraOverCap) }} sobre tope)</small></span>
                    </div>
                </div>
                <div class="pv2-kpi k-ok">
                    <div class="pv2-kpi-icon"><i class="icon16 i-coin"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Monto horas extra</span>
                        <span class="pv2-kpi-value">{{ fmt(resumen.amountExtra) }}</span>
                    </div>
                </div>
                <div class="pv2-kpi rhh-kpi-adeudado" :class="{ 'is-zero': numero(resumen.amountOwed) === 0 }">
                    <div class="pv2-kpi-icon"><i class="icon16 i-coin"></i></div>
                    <div class="pv2-kpi-body">
                        <span class="pv2-kpi-label">Monto adeudado</span>
                        <span class="pv2-kpi-value">{{ fmt(resumen.amountOwed) }}</span>
                    </div>
                </div>
            </div>

            <!-- Sin días en el rango -->
            <div v-if="dias.length === 0" class="pv2-card">
                <div class="pv2-empty"><i class="icon20 i-calendar-4"></i>No hay días para mostrar en el rango seleccionado.</div>
            </div>

            <template v-else>
                <!-- Gráfico -->
                <div class="pv2-card">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-stats"></i></span> Horas por día</p>
                    <div v-if="!hayGrafico" class="rhh-alert is-info">No se pudo cargar la librería de gráficos; el detalle se muestra en las tablas.</div>
                    <div v-else class="rhh-chart-wrap">
                        <canvas ref="grafico" aria-label="Horas trabajadas contra horas esperadas por día y minutos tarde" role="img"></canvas>
                    </div>
                </div>

                <!-- Detalle por día -->
                <div class="pv2-card">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list"></i></span> Detalle por día <span class="pv2-count">{{ entero(dias.length) }}</span><button type="button" class="btn btn-default rhh-btn-soft rhh-btn-mini rhh-btn-excel" :disabled="exportando" @click="exportarDiasUno"><i class="icon16 i-file-excel"></i> Excel</button></p>
                    <div class="pv2-table-wrap rhh-table-scroll">
                        <table class="pv2-table rhh-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Día</th>
                                    <th>Turno</th>
                                    <th>Entrada</th>
                                    <th>Salida</th>
                                    <th>Marcas</th>
                                    <th class="rhh-right">H. trabajadas</th>
                                    <th class="rhh-right">H. esperadas</th>
                                    <th class="rhh-right">Min. tarde</th>
                                    <th class="rhh-right">Min. salida anticipada</th>
                                    <th class="rhh-right">H. perdidas</th>
                                    <th class="rhh-right">Monto adeudado</th>
                                    <th class="rhh-right">H. permiso c/goce</th>
                                    <th class="rhh-right">H. permiso s/goce</th>
                                    <th class="rhh-right">Min. fuera</th>
                                    <th class="rhh-right">Min. compensados</th>
                                    <th class="rhh-right">H. extra</th>
                                    <th class="rhh-right">H. extra pagables</th>
                                    <th class="rhh-right">Sobre tope</th>
                                    <th class="rhh-right">Monto extra</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="dia in dias" :key="dia.date" class="row_razon" :class="claseFila(dia.status)">
                                    <td data-label="Fecha"><span><span class="rhh-strong">{{ dia.date }}</span><span v-if="dia.cambioHorario" class="rhh-nuevo-horario">{{ dia.cambioHorario }}</span></span></td>
                                    <td data-label="Día"><span>{{ dia.dayName || '—' }}</span></td>
                                    <td data-label="Turno"><span class="rhh-marcas"><span v-if="lineasTurno(dia).length === 0">—</span><span v-for="(tramo, i) in lineasTurno(dia)" :key="'t' + i" class="rhh-marca-linea" :class="{ 'rhh-warn-text': tramo.alerta }"><rhh-hora :texto="tramo.texto"></rhh-hora></span><span v-if="(dia.blocks || []).some(function (b) { return !!Number(b.endNextDay); })" class="rhh-holiday-name">Turno nocturno</span></span></td>
                                    <td data-label="Entrada"><rhh-hora :texto="hora12(dia.firstIn) || '—'"></rhh-hora></td>
                                    <td data-label="Salida"><rhh-hora :texto="hora12(dia.lastOut) || '—'"></rhh-hora></td>
                                    <td data-label="Marcas"><button v-if="filasMarcas(dia).length > 0" type="button" class="btn btn-default rhh-btn-soft rhh-btn-mini" :aria-label="'Ver marcas del ' + dia.date" @click="abrirMarcas(dia)"><i class="icon16 i-clock"></i> Ver marcas ({{ filasMarcas(dia).length }})</button><span v-else>—</span></td>
                                    <td data-label="H. trabajadas" class="rhh-right" :title="tituloExtra(dia)"><span>{{ fmt(dia.hoursWorked) }}</span><span v-if="tituloExtra(dia) && numero(dia.hoursExtraRaw) > 0" class="rhh-sub">Se paga como extra</span></td>
                                    <td data-label="H. esperadas" class="rhh-right"><span>{{ fmt(dia.hoursExpected) }}</span></td>
                                    <td data-label="Min. tarde" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.minutesLate) > 0 }">{{ entero(dia.minutesLate) }}</span></td>
                                    <td data-label="Min. salida anticipada" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.minutesEarlyLeave) > 0 }">{{ entero(dia.minutesEarlyLeave) }}</span></td>
                                    <td data-label="H. perdidas" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(dia.hoursMissing) > 0 }">{{ fmt(dia.hoursMissing) }}</span></td>
                                    <td data-label="Monto adeudado" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(dia.amountOwed) > 0 }">{{ fmt(dia.amountOwed) }}</span></td>
                                    <td data-label="H. permiso c/goce" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(dia.hoursLeavePaid) > 0 }">{{ fmt(dia.hoursLeavePaid) }}</span></td>
                                    <td data-label="H. permiso s/goce" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.hoursLeaveUnpaid) > 0 }">{{ fmt(dia.hoursLeaveUnpaid) }}</span></td>
                                    <td data-label="Min. fuera" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(dia.minutesOut) > 0 }">{{ entero(dia.minutesOut) }}</span></td>
                                    <td data-label="Min. compensados" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(dia.minutesCompensated) > 0 }">{{ entero(dia.minutesCompensated) }}</span></td>
                                    <td data-label="H. extra" class="rhh-right" :title="tituloExtra(dia)"><span>{{ fmt(dia.hoursExtraRaw) }}</span></td>
                                    <td data-label="H. extra pagables" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(dia.hoursExtra) > 0 }">{{ fmt(dia.hoursExtra) }}</span></td>
                                    <td data-label="Sobre tope" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.hoursExtraOverCap) > 0 }">{{ fmt(dia.hoursExtraOverCap) }}</span></td>
                                    <td data-label="Monto extra" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(dia.amountExtra) > 0 }">{{ fmt(dia.amountExtra) }}</span></td>
                                    <td data-label="Estado">
                                        <span class="rhh-estado">
                                            <span class="rhh-chip" :class="claseEstado(dia.status)">{{ textoEstado(dia.status) }}</span>
                                            <span v-if="(dia.isHoliday || dia.status === 'FERIADO') && dia.holidayName" class="rhh-holiday-name">{{ dia.holidayName }}</span>
                                            <span v-if="dia.leaveName" class="rhh-holiday-name">{{ dia.leaveName }}</span>
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- Resumen -->
            <div class="pv2-card">
                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-calculate"></i></span> Resumen<button type="button" class="btn btn-default rhh-btn-soft rhh-btn-mini rhh-btn-excel" :disabled="exportando" @click="exportarResumenUno"><i class="icon16 i-file-excel"></i> Excel</button></p>
                <div class="pv2-table-wrap">
                    <table class="pv2-table rhh-resumen">
                        <thead>
                            <tr>
                                <th>Concepto</th>
                                <th class="rhh-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="row_razon"><td data-label="Concepto">Días laborables</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysWorkable) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Días trabajados</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysWorked) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Ausencias</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysAbsent) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Días incompletos</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysIncomplete) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Días con tardanza</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysLate) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Días feriados</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysHoliday) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Días con salida temprana</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysEarlyLeave) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Días de permiso</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysLeave) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Días de vacaciones</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.daysVacation) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto"><span class="rhh-break">Minutos fuera sin permiso <span class="rhh-sub">Salidas temporales que pasan del almuerzo</span></span></td><td data-label="Valor" class="rhh-right">{{ entero(resumen.minutesOut) }} ({{ hm(resumen.minutesOut) }})</td></tr>
                            <tr class="row_razon"><td data-label="Concepto"><span class="rhh-break">Minutos compensados <span class="rhh-sub">Tardanza, almuerzo largo o salida temprana repuestos el mismo día</span></span></td><td data-label="Valor" class="rhh-right">{{ entero(resumen.minutesCompensated) }} ({{ hm(resumen.minutesCompensated) }})</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas esperadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursExpected) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas trabajadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursWorked) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Minutos tarde</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.minutesLate) }} ({{ hm(resumen.minutesLate) }})</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Minutos de salida anticipada</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.minutesEarlyLeave) }} ({{ hm(resumen.minutesEarlyLeave) }})</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas no trabajadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursMissing) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Costo por hora</td><td data-label="Valor" class="rhh-right"><span v-if="resumen.hourCostMixed === true">Varios costos<span v-for="(l, i) in lineasCosto(resultado.employee)" :key="i" class="rhh-costo-linea">{{ l }}</span></span><template v-else>{{ fmt(resumen.hourCost) }}</template></td></tr>
                            <tr class="row_razon rhh-fila-total">
                                <td data-label="Concepto">
                                    <span class="rhh-break">
                                        <span class="rhh-strong">Monto adeudado</span>
                                        <span class="rhh-sub">Horas no trabajadas × costo por hora = monto adeudado</span>
                                        <span v-if="resumen.hourCostMixed === true" class="rhh-sub">Varios costos: se suma lo de cada día con el costo que regía esa fecha.</span>
                                        <span v-else class="rhh-sub">{{ fmt(resumen.hoursMissing) }} × {{ fmt(resumen.hourCost) }} = {{ fmt(resumen.amountOwed) }}</span>
                                    </span>
                                </td>
                                <td data-label="Valor" class="rhh-right"><span class="rhh-strong">{{ fmt(resumen.amountOwed) }}</span></td>
                            </tr>
                            <tr class="row_razon"><td data-label="Concepto">Monto devengado por horas trabajadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.amountWorked) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas extra registradas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursExtraRaw) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto"><span class="rhh-break">Horas extra sobre el tope <span class="rhh-sub">No se pagan</span></span></td><td data-label="Valor" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(resumen.hoursExtraOverCap) > 0 }">{{ fmt(resumen.hoursExtraOverCap) }}</span></td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas extra pagables</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursExtra) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Costo hora extra</td><td data-label="Valor" class="rhh-right">{{ resumen.extraCostMixed === true ? 'Varios costos' : fmt(resumen.extraHourCost) }}</td></tr>
                            <tr class="row_razon rhh-fila-extra">
                                <td data-label="Concepto">
                                    <span class="rhh-break">
                                        <span class="rhh-strong">Monto horas extra</span>
                                        <span class="rhh-sub">Horas extra pagables × costo hora extra = monto horas extra</span>
                                        <span v-if="resumen.extraCostMixed === true" class="rhh-sub">Varios costos: se suma lo de cada día con el costo de hora extra que regía esa fecha.</span>
                                        <span v-else class="rhh-sub">{{ fmt(resumen.hoursExtra) }} × {{ fmt(resumen.extraHourCost) }} = {{ fmt(resumen.amountExtra) }}</span>
                                    </span>
                                </td>
                                <td data-label="Valor" class="rhh-right"><span class="rhh-strong">{{ fmt(resumen.amountExtra) }}</span></td>
                            </tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas de permiso con goce</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursLeavePaid) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Monto permiso con goce</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.amountLeavePaid) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas de permiso sin goce</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursLeaveUnpaid) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto"><span class="rhh-break">Monto permiso sin goce <span class="rhh-sub">No se paga</span></span></td><td data-label="Valor" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(resumen.amountLeaveUnpaid) > 0 }">{{ fmt(resumen.amountLeaveUnpaid) }}</span></td></tr>
                            <tr class="row_razon rhh-fila-total">
                                <td data-label="Concepto">
                                    <span class="rhh-break">
                                        <span class="rhh-strong">Total a pagar</span>
                                        <span class="rhh-sub">Devengado + permiso con goce + horas extra = total a pagar</span>
                                        <span class="rhh-sub">{{ fmt(resumen.amountWorked) }} + {{ fmt(resumen.amountLeavePaid) }} + {{ fmt(resumen.amountExtra) }} = {{ fmt(resumen.amountTotal) }}</span>
                                    </span>
                                </td>
                                <td data-label="Valor" class="rhh-right"><span class="rhh-strong">{{ fmt(resumen.amountTotal) }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
        </template>

        <!-- ===================== PESTAÑA: TODOS LOS COLABORADORES ===================== -->
        <template v-else>
            <div v-if="cargandoTodos" class="pv2-card"><div class="rhh-loading">Calculando horas de todos los colaboradores...</div></div>
            <div v-else-if="errorTodos" class="pv2-card">
                <div class="rhh-alert is-error" role="alert">
                    {{ errorTodos }}
                    <div><button type="button" class="btn btn-default rhh-btn-soft" @click="consultar">Reintentar</button></div>
                </div>
            </div>
            <div v-else-if="!resultadoTodos" class="pv2-card">
                <div class="pv2-empty"><i class="icon20 i-users"></i>Elija el rango de fechas y presione Consultar para ver a todos los colaboradores.</div>
            </div>
            <div v-else-if="colaboradores.length === 0" class="pv2-card">
                <div class="pv2-empty"><i class="icon20 i-users"></i>No hay colaboradores activos para mostrar.</div>
            </div>

            <template v-else>
                <div class="pv2-card rhh-emp">
                    <div class="rhh-emp-info">
                        <span class="rhh-emp-nombre">Todos los colaboradores</span>
                        <span class="rhh-sub">{{ entero(colaboradores.length) }} colaboradores · Del {{ resultadoTodos.startOn }} al {{ resultadoTodos.endOn }}</span>
                    </div>
                    <div class="rhh-orden">
                        <label class="pv2-label" for="rhhOrden">Ordenar por</label>
                        <select id="rhhOrden" class="form-control" v-model="ordenTodos" @change="dibujarGraficosTodos">
                            <option value="nombre">Nombre</option>
                            <option value="adeudado">Monto adeudado (mayor primero)</option>
                            <option value="perdidas">Horas perdidas (mayor primero)</option>
                            <option value="trabajadas">Horas trabajadas (mayor primero)</option>
                            <option value="cumplimiento">Cumplimiento (menor primero)</option>
                        </select>
                    </div>
                </div>

                <div v-if="resultadoTodos.truncated" class="rhh-alert is-warn" role="alert">Se muestran solo los primeros {{ entero(colaboradores.length) }} colaboradores.</div>
                <div v-if="sinHorario > 0" class="rhh-alert is-info">{{ entero(sinHorario) }} colaborador(es) sin horario configurado: sus horas esperadas y perdidas quedan en cero.</div>

                <!-- KPI totales -->
                <div class="pv2-kpis rhh-kpis">
                    <div class="pv2-kpi k-ok">
                        <div class="pv2-kpi-icon"><i class="icon16 i-clock"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Horas trabajadas</span>
                            <span class="pv2-kpi-value">{{ horas(totales.hoursWorked) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-info">
                        <div class="pv2-kpi-icon"><i class="icon16 i-calendar-4"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Horas esperadas</span>
                            <span class="pv2-kpi-value">{{ horas(totales.hoursExpected) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi" :class="totales.hoursMissing > 0 ? 'is-negative' : 'k-ok'">
                        <div class="pv2-kpi-icon"><i class="icon16 i-minus"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Horas perdidas</span>
                            <span class="pv2-kpi-value">{{ horas(totales.hoursMissing) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-purple">
                        <div class="pv2-kpi-icon"><i class="icon16 i-stats"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Cumplimiento</span>
                            <span class="pv2-kpi-value">{{ fmt(totales.cumplimiento) }} %</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-info">
                        <div class="pv2-kpi-icon"><i class="icon16 i-plus"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Horas extra pagables</span>
                            <span class="pv2-kpi-value">{{ horas(totales.hoursExtra) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-ok">
                        <div class="pv2-kpi-icon"><i class="icon16 i-coin"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Monto devengado</span>
                            <span class="pv2-kpi-value">{{ fmt(totales.amountWorked) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi k-ok">
                        <div class="pv2-kpi-icon"><i class="icon16 i-coin"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Monto horas extra</span>
                            <span class="pv2-kpi-value">{{ fmt(totales.amountExtra) }}</span>
                        </div>
                    </div>
                    <div class="pv2-kpi rhh-kpi-adeudado" :class="{ 'is-zero': totales.amountOwed === 0 }">
                        <div class="pv2-kpi-icon"><i class="icon16 i-coin"></i></div>
                        <div class="pv2-kpi-body">
                            <span class="pv2-kpi-label">Monto adeudado</span>
                            <span class="pv2-kpi-value">{{ fmt(totales.amountOwed) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Tabla consolidada -->
                <div class="pv2-card">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list"></i></span> Resumen por colaborador <span class="pv2-count">{{ entero(colaboradores.length) }}</span><button type="button" class="btn btn-default rhh-btn-soft rhh-btn-mini rhh-btn-excel" :disabled="exportando" @click="exportarTodos"><i class="icon16 i-file-excel"></i> Excel (resumen y días)</button></p>
                    <div class="pv2-table-wrap rhh-table-scroll">
                        <table class="pv2-table rhh-table rhh-table-todos">
                            <thead>
                                <tr>
                                    <th>Colaborador</th>
                                    <th class="rhh-right">Costo/h</th>
                                    <th class="rhh-right">Días lab.</th>
                                    <th class="rhh-right">Días trab.</th>
                                    <th class="rhh-right">Ausencias</th>
                                    <th class="rhh-right">H. esperadas</th>
                                    <th class="rhh-right">H. trabajadas</th>
                                    <th class="rhh-right">H. perdidas</th>
                                    <th class="rhh-right">Min. tarde</th>
                                    <th class="rhh-right">H. extra pag.</th>
                                    <th class="rhh-right">Cumplimiento</th>
                                    <th class="rhh-right">Devengado</th>
                                    <th class="rhh-right">Monto extra</th>
                                    <th class="rhh-right">Adeudado</th>
                                    <th class="rhh-right">Permiso c/goce</th>
                                    <th class="rhh-right">Total a pagar</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in colaboradoresOrdenados" :key="c.employee.employeeID" class="row_razon" :class="{ 'has-error': numero(c.summary.amountOwed) > 0 }">
                                    <td data-label="Colaborador" class="rhh-col-nombre"><span class="rhh-nombre-wrap" :title="c.employee.name"><span class="rhh-strong rhh-nombre">{{ c.employee.name || 'Sin nombre' }}</span><span class="rhh-sub">{{ c.employee.code || '—' }}{{ c.employee.schedule || totalHorarios(c.employee) > 0 ? '' : ' · Sin horario' }}{{ totalHorarios(c.employee) > 1 ? ' · ' + totalHorarios(c.employee) + ' horarios' : '' }}</span></span></td>
                                    <td data-label="Costo/h" class="rhh-right"><span v-if="c.summary.hourCostMixed === true">Varios costos<span v-for="(l, i) in lineasCosto(c.employee)" :key="i" class="rhh-costo-linea">{{ l }}</span></span><span v-else>{{ fmt(c.summary.hourCost) }}</span></td>
                                    <td data-label="Días lab." class="rhh-right"><span>{{ entero(c.summary.daysWorkable) }}</span></td>
                                    <td data-label="Días trab." class="rhh-right"><span>{{ entero(c.summary.daysWorked) }}</span></td>
                                    <td data-label="Ausencias" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(c.summary.daysAbsent) > 0 }">{{ entero(c.summary.daysAbsent) }}</span></td>
                                    <td data-label="H. esperadas" class="rhh-right"><span>{{ fmt(c.summary.hoursExpected) }}</span></td>
                                    <td data-label="H. trabajadas" class="rhh-right"><span>{{ fmt(c.summary.hoursWorked) }}</span></td>
                                    <td data-label="H. perdidas" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(c.summary.hoursMissing) > 0 }">{{ fmt(c.summary.hoursMissing) }}</span></td>
                                    <td data-label="Min. tarde" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(c.summary.minutesLate) > 0 }">{{ entero(c.summary.minutesLate) }}</span></td>
                                    <td data-label="H. extra pag." class="rhh-right"><span :class="{ 'rhh-ok-text': numero(c.summary.hoursExtra) > 0 }">{{ fmt(c.summary.hoursExtra) }}</span></td>
                                    <td data-label="Cumplimiento" class="rhh-right">
                                        <span class="rhh-cumple">
                                            <span class="rhh-cumple-bar"><span :class="claseCumple(cumplimiento(c.summary))" :style="{ width: Math.min(100, cumplimiento(c.summary)) + '%' }"></span></span>
                                            <span class="rhh-strong">{{ fmt(cumplimiento(c.summary)) }} %</span>
                                        </span>
                                    </td>
                                    <td data-label="Devengado" class="rhh-right"><span>{{ fmt(c.summary.amountWorked) }}</span></td>
                                    <td data-label="Monto extra" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(c.summary.amountExtra) > 0 }">{{ fmt(c.summary.amountExtra) }}</span></td>
                                    <td data-label="Adeudado" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(c.summary.amountOwed) > 0 }">{{ fmt(c.summary.amountOwed) }}</span></td>
                                    <td data-label="Permiso c/goce" class="rhh-right"><span>{{ fmt(c.summary.amountLeavePaid) }}</span></td>
                                    <td data-label="Total a pagar" class="rhh-right"><span class="rhh-strong">{{ fmt(c.summary.amountTotal) }}</span></td>
                                    <td data-label="Detalle"><button type="button" class="btn btn-default rhh-btn-soft rhh-btn-mini" @click="toggleDetalle(c.employee.employeeID)">{{ abiertos[c.employee.employeeID] ? 'Ocultar' : 'Ver días' }}</button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="rhh-fila-totales">
                                    <td data-label="Colaborador"><span class="rhh-strong">TOTAL</span></td>
                                    <td data-label="Costo/h" class="rhh-right"><span>—</span></td>
                                    <td data-label="Días lab." class="rhh-right"><span>{{ entero(totales.daysWorkable) }}</span></td>
                                    <td data-label="Días trab." class="rhh-right"><span>{{ entero(totales.daysWorked) }}</span></td>
                                    <td data-label="Ausencias" class="rhh-right"><span>{{ entero(totales.daysAbsent) }}</span></td>
                                    <td data-label="H. esperadas" class="rhh-right"><span>{{ fmt(totales.hoursExpected) }}</span></td>
                                    <td data-label="H. trabajadas" class="rhh-right"><span>{{ fmt(totales.hoursWorked) }}</span></td>
                                    <td data-label="H. perdidas" class="rhh-right"><span>{{ fmt(totales.hoursMissing) }}</span></td>
                                    <td data-label="Min. tarde" class="rhh-right"><span>{{ entero(totales.minutesLate) }}</span></td>
                                    <td data-label="H. extra pag." class="rhh-right"><span>{{ fmt(totales.hoursExtra) }}</span></td>
                                    <td data-label="Cumplimiento" class="rhh-right"><span>{{ fmt(totales.cumplimiento) }} %</span></td>
                                    <td data-label="Devengado" class="rhh-right"><span>{{ fmt(totales.amountWorked) }}</span></td>
                                    <td data-label="Monto extra" class="rhh-right"><span>{{ fmt(totales.amountExtra) }}</span></td>
                                    <td data-label="Adeudado" class="rhh-right"><span>{{ fmt(totales.amountOwed) }}</span></td>
                                    <td data-label="Permiso c/goce" class="rhh-right"><span>{{ fmt(totales.amountLeavePaid) }}</span></td>
                                    <td data-label="Total a pagar" class="rhh-right"><span class="rhh-strong">{{ fmt(totales.amountTotal) }}</span></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Tabla por colaborador (detalle por día, se abre con "Ver días") -->
                <template v-for="c in colaboradoresOrdenados" :key="'det' + c.employee.employeeID">
                    <div v-if="abiertos[c.employee.employeeID]" class="pv2-card rhh-detalle-emp">
                        <p class="pv2-card-title">
                            <span class="pv2-ico"><i class="icon16 i-user"></i></span>
                            <span class="rhh-titulo-texto">{{ c.employee.name || 'Sin nombre' }}</span>
                            <span class="pv2-count">{{ c.employee.code || '—' }}</span>
                            <span class="rhh-acciones">
                                <button type="button" class="btn btn-default rhh-btn-soft rhh-btn-mini" :disabled="exportando" @click="exportarDiasColaborador(c)"><i class="icon16 i-file-excel"></i> Excel</button>
                                <button type="button" class="btn btn-default rhh-btn-soft rhh-btn-mini" @click="toggleDetalle(c.employee.employeeID)">Cerrar</button>
                            </span>
                        </p>
                        <div class="pv2-table-wrap rhh-table-scroll">
                            <table class="pv2-table rhh-table">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Día</th>
                                        <th>Turno</th>
                                        <th>Entrada</th>
                                        <th>Salida</th>
                                        <th class="rhh-right">H. trabajadas</th>
                                        <th class="rhh-right">H. esperadas</th>
                                        <th class="rhh-right">Min. tarde</th>
                                        <th class="rhh-right">H. perdidas</th>
                                        <th class="rhh-right">Monto adeudado</th>
                                        <th class="rhh-right">H. extra pag.</th>
                                        <th class="rhh-right">Monto extra</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="dia in c.days" :key="dia.date" class="row_razon" :class="claseFila(dia.status)">
                                        <td data-label="Fecha"><span><span class="rhh-strong">{{ dia.date }}</span><span v-if="dia.cambioHorario" class="rhh-nuevo-horario">{{ dia.cambioHorario }}</span></span></td>
                                        <td data-label="Día"><span>{{ dia.dayName || '—' }}</span></td>
                                        <td data-label="Turno"><span class="rhh-marcas"><span v-if="lineasTurno(dia).length === 0">—</span><span v-for="(tramo, i) in lineasTurno(dia)" :key="'t' + i" class="rhh-marca-linea" :class="{ 'rhh-warn-text': tramo.alerta }"><rhh-hora :texto="tramo.texto"></rhh-hora></span><span v-if="(dia.blocks || []).some(function (b) { return !!Number(b.endNextDay); })" class="rhh-holiday-name">Turno nocturno</span></span></td>
                                        <td data-label="Entrada"><rhh-hora :texto="hora12(dia.firstIn) || '—'"></rhh-hora></td>
                                        <td data-label="Salida"><rhh-hora :texto="hora12(dia.lastOut) || '—'"></rhh-hora></td>
                                        <td data-label="H. trabajadas" class="rhh-right" :title="tituloExtra(dia)"><span>{{ fmt(dia.hoursWorked) }}</span><span v-if="tituloExtra(dia) && numero(dia.hoursExtraRaw) > 0" class="rhh-sub">Se paga como extra</span></td>
                                        <td data-label="H. esperadas" class="rhh-right"><span>{{ fmt(dia.hoursExpected) }}</span></td>
                                        <td data-label="Min. tarde" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.minutesLate) > 0 }">{{ entero(dia.minutesLate) }}</span></td>
                                        <td data-label="H. perdidas" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(dia.hoursMissing) > 0 }">{{ fmt(dia.hoursMissing) }}</span></td>
                                        <td data-label="Monto adeudado" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(dia.amountOwed) > 0 }">{{ fmt(dia.amountOwed) }}</span></td>
                                        <td data-label="H. extra pag." class="rhh-right" :title="tituloExtra(dia)"><span :class="{ 'rhh-ok-text': numero(dia.hoursExtra) > 0 }">{{ fmt(dia.hoursExtra) }}</span></td>
                                        <td data-label="Monto extra" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(dia.amountExtra) > 0 }">{{ fmt(dia.amountExtra) }}</span></td>
                                        <td data-label="Estado">
                                            <span class="rhh-estado">
                                                <span class="rhh-chip" :class="claseEstado(dia.status)">{{ textoEstado(dia.status) }}</span>
                                                <span v-if="(dia.isHoliday || dia.status === 'FERIADO') && dia.holidayName" class="rhh-holiday-name">{{ dia.holidayName }}</span>
                                            <span v-if="dia.leaveName" class="rhh-holiday-name">{{ dia.leaveName }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                <!-- Estadística: tiempo y dinero -->
                <div class="pv2-card rhh-stats">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-stats"></i></span> Estadística en tiempo y dinero</p>
                    <div v-if="!hayGrafico" class="rhh-alert is-info">No se pudo cargar la librería de gráficos; el detalle se muestra en las tablas.</div>
                    <template v-else>
                        <div class="rhh-stats-grid">
                            <div class="rhh-stat-box is-time">
                                <p class="rhh-stat-title"><i class="icon16 i-clock"></i> Distribución del tiempo</p>
                                <div class="rhh-donut-wrap">
                                    <canvas ref="donaTiempo" role="img" aria-label="Distribución de horas trabajadas, perdidas y extra"></canvas>
                                    <div class="rhh-donut-centro"><span class="rhh-donut-valor">{{ fmt(totales.cumplimiento) }}%</span><span class="rhh-donut-sub">cumplimiento</span></div>
                                </div>
                            </div>
                            <div class="rhh-stat-box is-money">
                                <p class="rhh-stat-title"><i class="icon16 i-coin"></i> Distribución del dinero</p>
                                <div class="rhh-donut-wrap">
                                    <canvas ref="donaDinero" role="img" aria-label="Distribución de monto devengado, extra y adeudado"></canvas>
                                    <div class="rhh-donut-centro"><span class="rhh-donut-valor">{{ fmt(totales.amountOwed) }}</span><span class="rhh-donut-sub">adeudado</span></div>
                                </div>
                            </div>
                        </div>
                        <p class="rhh-stat-title rhh-stat-sep"><i class="icon16 i-clock"></i> Tiempo por colaborador (horas)</p>
                        <div class="rhh-chart-wrap" :style="{ height: altoGrafico + 'px' }">
                            <canvas ref="barTiempo" role="img" aria-label="Horas trabajadas, perdidas y extra por colaborador"></canvas>
                        </div>
                        <p class="rhh-stat-title rhh-stat-sep"><i class="icon16 i-coin"></i> Dinero por colaborador (horas × costo por hora)</p>
                        <div class="rhh-chart-wrap" :style="{ height: altoGrafico + 'px' }">
                            <canvas ref="barDinero" role="img" aria-label="Monto devengado, extra y adeudado por colaborador"></canvas>
                        </div>
                    </template>
                </div>
            </template>
        </template>

        <!-- Modal: marcas de un día, una fila por marca -->
        <div class="modal fade" id="rhhModalMarcas" tabindex="-1" role="dialog" aria-labelledby="rhhModalMarcasTitulo" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content rhh-modal">
                    <div class="modal-header rhh-modal-header">
                        <div>
                            <h4 class="modal-title" id="rhhModalMarcasTitulo">Marcas del {{ marcasDia ? (marcasDia.dayName || '') + ' ' + marcasDia.date : '' }}</h4>
                            <p v-if="resultado && resultado.employee" class="rhh-modal-sub">{{ etiquetaEmpleado(resultado.employee) }}</p>
                        </div>
                        <button type="button" class="rhh-modal-close" data-dismiss="modal" aria-label="Cerrar" title="Cerrar">&#10005;</button>
                    </div>
                    <div class="modal-body rhh-modal-body">
                        <div class="pv2-table-wrap">
                            <table class="pv2-table rhh-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Tipo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(marca, i) in filasMarcas(marcasDia)" :key="i" class="row_razon">
                                        <td data-label="No."><span>{{ i + 1 }}</span></td>
                                        <td data-label="Fecha"><span>{{ marca.fecha }}<span v-if="marca.diaSiguiente" class="rhh-sub">Día siguiente</span></span></td>
                                        <td data-label="Hora"><span class="rhh-strong">{{ marca.hora }}</span></td>
                                        <td data-label="Tipo"><span>{{ marca.tipo || '—' }}</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</script>
