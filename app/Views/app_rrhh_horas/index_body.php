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

        <!-- Filtro -->
        <div class="pv2-card">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-search"></i></span> Consulta</p>

            <form class="rhh-filtros" autocomplete="off" @submit.prevent="consultar">
                <div class="rhh-filtro rhh-filtro-buscar">
                    <label class="pv2-label" for="rhhBuscar">Buscar colaborador</label>
                    <input type="text" id="rhhBuscar" class="form-control" autocomplete="off" placeholder="Nombre o código" v-model="textoBuscar">
                    <span class="pv2-help">{{ buscandoEmpleados ? 'Buscando...' : (errorEmpleados ? '' : (entero(empleados.length) + ' colaboradores encontrados')) }}</span>
                </div>
                <div class="rhh-filtro rhh-filtro-emp">
                    <label class="pv2-label" for="rhhColaborador">Colaborador <span class="pv2-req">*</span></label>
                    <select id="rhhColaborador" class="form-control" v-model="filtro.employeeID" :disabled="buscandoEmpleados && empleados.length === 0">
                        <option value="">{{ empleados.length === 0 ? 'Sin resultados' : 'Seleccione...' }}</option>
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
        </div>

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
                <div v-if="horario" class="rhh-chips">
                    <span class="rhh-chip" :class="claseOrigen(horario.source)">{{ textoOrigen(horario) }}</span>
                    <span class="rhh-chip is-info">Horario {{ horario.startTime }} a {{ horario.endTime }}</span>
                    <span class="rhh-chip">Tolerancia entrada {{ entero(toleranciaEntrada(horario)) }} min</span>
                    <span class="rhh-chip">Tolerancia salida {{ entero(horario.toleranceOutMin) }} min</span>
                    <span class="rhh-chip">Almuerzo {{ entero(horario.lunchMin) }} min</span>
                    <span class="rhh-chip">{{ textoDiasHorario(horario) }}</span>
                    <span class="rhh-chip is-extra">{{ numero(horario.maxExtraHoursWeek) > 0 ? ('Tope extra ' + fmt(horario.maxExtraHoursWeek) + ' h/semana') : 'Horas extra sin tope' }}</span>
                    <span class="rhh-chip is-extra">Hora extra {{ fmt(horario.extraHourCost) }}</span>
                </div>
            </div>

            <div v-if="!horario" class="rhh-alert is-warn" role="alert">El colaborador no tiene horario: configure el de su departamento o el general en RRHH &gt; Configuración de horarios, o un horario propio en Colaborador &gt; Horario.</div>
            <div v-if="horario && aniosHorario > 1" class="rhh-alert is-info">El rango abarca varios años: cada día se calcula con el horario y los feriados de su año.</div>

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
                        <span class="pv2-kpi-value">{{ fmt(resumen.hourCost) }}</span>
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
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list"></i></span> Detalle por día <span class="pv2-count">{{ entero(dias.length) }}</span></p>
                    <div class="pv2-table-wrap">
                        <table class="pv2-table rhh-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Día</th>
                                    <th>Entrada</th>
                                    <th>Salida</th>
                                    <th>Marcas</th>
                                    <th class="rhh-right">H. trabajadas</th>
                                    <th class="rhh-right">H. esperadas</th>
                                    <th class="rhh-right">Min. tarde</th>
                                    <th class="rhh-right">Min. salida anticipada</th>
                                    <th class="rhh-right">H. perdidas</th>
                                    <th class="rhh-right">Monto adeudado</th>
                                    <th class="rhh-right">H. extra</th>
                                    <th class="rhh-right">H. extra pagables</th>
                                    <th class="rhh-right">Sobre tope</th>
                                    <th class="rhh-right">Monto extra</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="dia in dias" :key="dia.date" class="row_razon" :class="claseFila(dia.status)">
                                    <td data-label="Fecha"><span class="rhh-strong">{{ dia.date }}</span></td>
                                    <td data-label="Día"><span>{{ dia.dayName || '—' }}</span></td>
                                    <td data-label="Entrada"><span>{{ dia.firstIn || '—' }}</span></td>
                                    <td data-label="Salida"><span>{{ dia.lastOut || '—' }}</span></td>
                                    <td data-label="Marcas"><span class="rhh-break">{{ textoMarcas(dia.marks) }}</span></td>
                                    <td data-label="H. trabajadas" class="rhh-right"><span>{{ fmt(dia.hoursWorked) }}</span></td>
                                    <td data-label="H. esperadas" class="rhh-right"><span>{{ fmt(dia.hoursExpected) }}</span></td>
                                    <td data-label="Min. tarde" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.minutesLate) > 0 }">{{ entero(dia.minutesLate) }}</span></td>
                                    <td data-label="Min. salida anticipada" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.minutesEarlyLeave) > 0 }">{{ entero(dia.minutesEarlyLeave) }}</span></td>
                                    <td data-label="H. perdidas" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(dia.hoursMissing) > 0 }">{{ fmt(dia.hoursMissing) }}</span></td>
                                    <td data-label="Monto adeudado" class="rhh-right"><span :class="{ 'rhh-bad-text': numero(dia.amountOwed) > 0 }">{{ fmt(dia.amountOwed) }}</span></td>
                                    <td data-label="H. extra" class="rhh-right"><span>{{ fmt(dia.hoursExtraRaw) }}</span></td>
                                    <td data-label="H. extra pagables" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(dia.hoursExtra) > 0 }">{{ fmt(dia.hoursExtra) }}</span></td>
                                    <td data-label="Sobre tope" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(dia.hoursExtraOverCap) > 0 }">{{ fmt(dia.hoursExtraOverCap) }}</span></td>
                                    <td data-label="Monto extra" class="rhh-right"><span :class="{ 'rhh-ok-text': numero(dia.amountExtra) > 0 }">{{ fmt(dia.amountExtra) }}</span></td>
                                    <td data-label="Estado">
                                        <span class="rhh-estado">
                                            <span class="rhh-chip" :class="claseEstado(dia.status)">{{ textoEstado(dia.status) }}</span>
                                            <span v-if="(dia.isHoliday || dia.status === 'FERIADO') && dia.holidayName" class="rhh-holiday-name">{{ dia.holidayName }}</span>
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
                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-calculate"></i></span> Resumen</p>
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
                            <tr class="row_razon"><td data-label="Concepto">Horas esperadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursExpected) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas trabajadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursWorked) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Minutos tarde</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.minutesLate) }} ({{ hm(resumen.minutesLate) }})</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Minutos de salida anticipada</td><td data-label="Valor" class="rhh-right">{{ entero(resumen.minutesEarlyLeave) }} ({{ hm(resumen.minutesEarlyLeave) }})</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas no trabajadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursMissing) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Costo por hora</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hourCost) }}</td></tr>
                            <tr class="row_razon rhh-fila-total">
                                <td data-label="Concepto">
                                    <span class="rhh-break">
                                        <span class="rhh-strong">Monto adeudado</span>
                                        <span class="rhh-sub">Horas no trabajadas × costo por hora = monto adeudado</span>
                                        <span class="rhh-sub">{{ fmt(resumen.hoursMissing) }} × {{ fmt(resumen.hourCost) }} = {{ fmt(resumen.amountOwed) }}</span>
                                    </span>
                                </td>
                                <td data-label="Valor" class="rhh-right"><span class="rhh-strong">{{ fmt(resumen.amountOwed) }}</span></td>
                            </tr>
                            <tr class="row_razon"><td data-label="Concepto">Monto devengado por horas trabajadas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.amountWorked) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas extra registradas</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursExtraRaw) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto"><span class="rhh-break">Horas extra sobre el tope <span class="rhh-sub">No se pagan</span></span></td><td data-label="Valor" class="rhh-right"><span :class="{ 'rhh-warn-text': numero(resumen.hoursExtraOverCap) > 0 }">{{ fmt(resumen.hoursExtraOverCap) }}</span></td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Horas extra pagables</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.hoursExtra) }}</td></tr>
                            <tr class="row_razon"><td data-label="Concepto">Costo hora extra</td><td data-label="Valor" class="rhh-right">{{ fmt(resumen.extraHourCost) }}</td></tr>
                            <tr class="row_razon rhh-fila-extra">
                                <td data-label="Concepto">
                                    <span class="rhh-break">
                                        <span class="rhh-strong">Monto horas extra</span>
                                        <span class="rhh-sub">Horas extra pagables × costo hora extra = monto horas extra</span>
                                        <span class="rhh-sub">{{ fmt(resumen.hoursExtra) }} × {{ fmt(resumen.extraHourCost) }} = {{ fmt(resumen.amountExtra) }}</span>
                                    </span>
                                </td>
                                <td data-label="Valor" class="rhh-right"><span class="rhh-strong">{{ fmt(resumen.amountExtra) }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </div>
</script>
