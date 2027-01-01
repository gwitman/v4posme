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
                    <p class="pv2-header-sub">Horario por tramos (general, por departamento o propio del colaborador), tolerancias, horas extra y feriados del año</p>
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

        <!-- Avisos del servidor al guardar un horario -->
        <div v-for="(a, i) in avisos" :key="a" class="rhr-alert is-warn rhr-aviso" role="alert">
            <span>{{ a }}</span>
            <button type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" @click="avisos.splice(i, 1)">Entendido</button>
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
                        <span class="pv2-kpi-value">{{ entero(horariosConfigurados) }} <small class="rhr-kpi-sub">de {{ entero(tarjetas.length) }}</small></span>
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
                    <span class="rhr-tab-count">{{ entero(horariosConfigurados) }}</span>
                    <span v-if="tarjetasSucias.length > 0" class="rhr-tab-dot" title="Hay cambios sin guardar"></span>
                </button>
                <button type="button" role="tab" class="rhr-tab" :class="{ 'is-active': pestana === 'colaborador' }" :aria-selected="pestana === 'colaborador' ? 'true' : 'false'" @click="abrirPestanaColaborador">
                    <i class="icon16 i-user"></i> Por colaborador
                    <span v-if="colSucio" class="rhr-tab-dot" title="Hay cambios sin guardar"></span>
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
                                <span v-else-if="t.departamentID !== 0" class="rhr-chip" :class="tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0 ? 'is-info' : 'is-bad'">{{ tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0 ? 'Usa el general' : 'Sin horario' }}</span>
                                <span v-if="proximoCambio(t)" class="rhr-chip is-warn" :title="proximoCambio(t).general ? 'Desde esa fecha usa el horario GENERAL' : 'Hay un horario programado desde esa fecha'">Cambia el {{ proximoCambio(t).desde }}</span>
                                <span v-if="t.versiones.length > 1" class="rhr-chip">{{ t.versiones.length }} horarios en {{ anio }}</span>
                                <span v-if="estaSucia(t)" class="rhr-chip is-orange">Sin guardar</span>
                            </div>
                        </div>

                        <!-- Resumen del horario guardado; se edita en el modal #rhrModalHorario -->
                        <div class="rhr-card-body">
                            <template v-if="t.scheduleDepartmentID > 0">
                                <p class="rhr-card-total">
                                    <span class="rhr-strong">{{ horasSemana(t.actual.days) }}</span> por semana
                                    <span v-if="versionVigente(t)" class="rhr-sub">Vigente desde {{ versionVigente(t).desde }}</span>
                                    <span class="rhr-sub">Tolerancia de entrada {{ entero(t.actual.toleranceInMinutes) }} min · de salida {{ entero(t.actual.toleranceOutMinutes) }} min</span>
                                </p>
                                <ul class="rhr-resumen">
                                    <li v-for="l in lineasSemana(t.actual.days)" :key="l.n"><span class="rhr-resumen-dia">{{ l.corto }}</span> <span class="rhr-break"><rhr-hora-texto :texto="l.texto"></rhr-hora-texto></span></li>
                                </ul>
                                <div v-if="t.legacy" class="rhr-alert is-warn" role="alert">Horario anterior convertido a tramos: ábralo, elija Corregir este horario, revise y guarde.</div>
                            </template>
                            <div v-else class="rhr-card-empty">
                                <p v-if="t.departamentID === 0">Configure el horario general: se aplica a todo departamento que no tenga horario propio en {{ anio }}.</p>
                                <template v-else-if="tarjetaGeneral && tarjetaGeneral.scheduleDepartmentID > 0">
                                    <p>Usa el horario GENERAL{{ versionVigente(t) ? ' desde el ' + versionVigente(t).desde : '' }}: <span class="rhr-strong">{{ horasSemana(tarjetaGeneral.actual.days) }} por semana</span>.</p>
                                    <ul class="rhr-resumen">
                                        <li v-for="l in lineasSemana(tarjetaGeneral.actual.days)" :key="l.n"><span class="rhr-resumen-dia">{{ l.corto }}</span> <span class="rhr-break"><rhr-hora-texto :texto="l.texto"></rhr-hora-texto></span></li>
                                    </ul>
                                </template>
                                <p v-else>No tiene horario propio y no hay horario general en {{ anio }}.</p>
                            </div>
                        </div>
                        <div class="rhr-card-actions">
                            <span class="rhr-spacer"></span>
                            <button type="button" class="btn btn-primary" @click="abrirTarjeta(t)"><i class="icon16" :class="t.versiones.length > 0 ? 'i-pencil' : 'i-plus'"></i> {{ t.versiones.length > 0 ? 'Ver o cambiar horario' : (t.departamentID === 0 ? 'Configurar horario general' : 'Configurar horario propio') }}</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================= Pestaña: por colaborador ======================= -->
            <div v-show="pestana === 'colaborador'">
                <div class="rhr-alert is-info">
                    Cada colaborador usa el horario de su departamento (o el GENERAL si el departamento no tiene) o un horario propio.
                    El horario propio se usa en el cálculo de horas trabajadas en lugar del de su departamento.
                </div>

                <!-- Buscador y lista -->
                <div class="pv2-card rhr-col-lista-card">
                    <form class="rhr-col-buscar" autocomplete="off" @submit.prevent="buscarColaboradores">
                        <div class="rhr-col-buscar-campo">
                            <label class="pv2-label" for="rhrColBuscar">Buscar colaborador</label>
                            <input type="text" id="rhrColBuscar" class="form-control" autocomplete="off" placeholder="Código o nombre" v-model="colBuscar">
                        </div>
                        <button type="submit" class="btn btn-primary" :disabled="colCargando"><i class="icon16 i-search"></i> {{ colCargando ? 'Buscando...' : 'Buscar' }}</button>
                    </form>

                    <div v-if="colError" class="rhr-alert is-error" role="alert">
                        {{ colError }}
                        <div><button type="button" class="btn btn-default rhr-btn-soft" @click="buscarColaboradores">Reintentar</button></div>
                    </div>
                    <div v-else-if="colCargando" class="rhr-loading">Buscando colaboradores...</div>
                    <div v-else-if="colBuscado && colLista.length === 0" class="pv2-empty">
                        <i class="icon20 i-search"></i>Ningún colaborador activo coincide con la búsqueda.
                    </div>

                    <ul v-if="!colCargando && colLista.length > 0" class="rhr-col-lista">
                        <li v-for="c in colLista" :key="c.entityID">
                            <button type="button" class="rhr-col-item" :class="{ 'is-active': colAbierto && col.entityID === c.entityID }" @click="solicitarColaborador(c.entityID)">
                                <span class="rhr-col-item-main">
                                    <span class="rhr-strong rhr-break">{{ c.name }}</span>
                                    <span class="rhr-sub">{{ c.employeeNumber }}{{ c.departamentName ? ' · ' + c.departamentName : ' · Sin departamento' }}</span>
                                </span>
                                <span class="rhr-col-item-side">
                                    <span class="rhr-chip" :class="claseOrigen(c.appliedSource)">{{ textoOrigen(c.appliedSource) }}</span>
                                    <span class="rhr-col-horas">{{ c.weeklyHours === null || c.weeklyHours === undefined ? '—' : horas(c.weeklyHours) }}</span>
                                </span>
                            </button>
                        </li>
                    </ul>
                    <span v-if="colLista.length > 0" class="pv2-help">{{ entero(colLista.length) }} colaboradores. Horas por semana del año {{ ANIO_ACTUAL }}. Toque un colaborador para ver o cambiar su horario.</span>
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
                                    <span v-if="formReplicar.includeSchedules" class="pv2-help">De cada departamento se copia solo el horario vigente al 31 de diciembre de {{ formReplicar.fromYear }}, y rige desde el 1 de enero de {{ formReplicar.toYear || 'el año destino' }}.</span>
                                    <span class="pv2-help">Los feriados se mueven al mismo día y mes del año destino; el 29 de febrero no se copia a un año no bisiesto.</span>
                                </div>
                                <div class="rhr-bloque" :class="{ 'is-danger': formReplicar.overwrite }">
                                    <label class="rhr-check"><input type="checkbox" v-model="formReplicar.overwrite"> Sobrescribir lo que ya existe en el año destino</label>
                                    <span v-if="formReplicar.overwrite" class="rhr-alert is-error">Se reemplazarán todas las vigencias de horario y se darán de baja los feriados que ya tenga {{ formReplicar.toYear || 'el año destino' }}.</span>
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

            <!-- Modal horario de departamento / GENERAL: editor grande en escritorio y pantalla completa en teléfono -->
            <div class="modal fade" id="rhrModalHorario" tabindex="-1" role="dialog" aria-labelledby="rhrModalHorarioTitulo" aria-hidden="true" data-backdrop="static" data-keyboard="false" @keydown.esc="cerrarTarjeta">
                <div class="modal-dialog rhr-modal-dialog rhr-modal-xl" role="document">
                    <form v-if="tEdit" class="modal-content pv2 rhr" autocomplete="off" @submit.prevent="guardarHorario(tEdit)">
                        <div class="modal-header rhr-modal-header">
                            <div class="rhr-modal-head-info">
                                <span class="rhr-modal-icon"><i class="icon20" :class="tEdit.departamentID === 0 ? 'i-office' : 'i-users'"></i></span>
                                <div>
                                    <h4 class="modal-title" id="rhrModalHorarioTitulo">{{ tEdit.name }}</h4>
                                    <p class="rhr-modal-sub">Horario {{ anio }} · {{ tEdit.departamentID === 0 ? 'Respaldo para los departamentos sin horario propio' : (entero(tEdit.employeeCount) + (numero(tEdit.employeeCount) === 1 ? ' colaborador' : ' colaboradores')) }}</p>
                                </div>
                            </div>
                            <div class="rhr-modal-head-side">
                                <span v-if="tEdit.modo === 'NUEVO'" class="rhr-chip is-warn">Nuevo</span>
                                <span v-if="estaSucia(tEdit)" class="rhr-chip is-orange">Sin guardar</span>
                                <button type="button" class="rhr-modal-close" aria-label="Cerrar" title="Cerrar" :disabled="tEdit.guardando" @click="cerrarTarjeta">&#10005;</button>
                            </div>
                        </div>
                        <div class="modal-body rhr-modal-body">
                            <!-- Cerrar o cambiar de modo con cambios sin guardar -->
                            <div v-if="tPendiente" class="rhr-alert is-warn" role="alert">
                                Hay cambios sin guardar en el horario de {{ tEdit.name }}. Si {{ tPendiente.accion === 'CERRAR' ? 'cierra' : 'continúa' }}, se pierden.
                                <div class="rhr-col-confirm">
                                    <button type="button" class="btn btn-default rhr-btn-soft" @click="tPendiente = null">Seguir editando</button>
                                    <button type="button" class="btn btn-danger" @click="descartarYSeguirTarjeta"><i class="icon16 i-undo-2"></i> {{ tPendiente.accion === 'CERRAR' ? 'Descartar y cerrar' : 'Descartar y continuar' }}</button>
                                </div>
                            </div>
                            <div v-if="tEdit.error" class="rhr-alert is-error" role="alert">{{ tEdit.error }}</div>

                            <rhr-vigencia v-model:validFrom="tEdit.validFrom" v-model:entendido="tEdit.entendido"
                                          :modo="tEdit.modo" :versiones="tEdit.versiones" :seleccionado="tEdit.versionID" :use-general="tEdit.useGeneral"
                                          :puede-general="tEdit.departamentID !== 0 && versionVigente(tEdit) !== null && !versionVigente(tEdit).general"
                                          :sin-version="tEdit.departamentID === 0 ? 'No hay un horario general vigente.' : 'El departamento no tiene un horario propio vigente.'"
                                          :min="anio + '-01-01'" :max="anio + '-12-31'" :hoy="HOY" :ocupado="tEdit.guardando" id-prefix="rhrVigT"
                                          @accion="accionTarjeta" @historial="$refs.tHistorial.abrir()"></rhr-vigencia>

                            <div v-if="tVersion && tVersion.legacy" class="rhr-alert is-warn" role="alert">Horario anterior convertido a tramos: {{ tEdit.modo === 'CORREGIR' ? 'revise y guarde.' : 'elija Corregir este horario, revise y guarde.' }}</div>

                            <!-- Sin horario propio: se muestra el GENERAL que aplica -->
                            <div v-if="tSinPropio" class="rhr-section rhr-section-tramos">
                                <div class="rhr-section-head">
                                    <p class="rhr-section-title">{{ tEdit.departamentID === 0 ? 'Horario general' : 'Horario GENERAL que aplica' }}
                                        <span v-if="tEdit.departamentID !== 0 && hayGeneral" class="rhr-section-total">{{ horasSemana(tarjetaGeneral.actual.days) }} por semana</span>
                                    </p>
                                </div>
                                <rhr-schedule-editor v-if="tEdit.departamentID !== 0 && hayGeneral" :model-value="tarjetaGeneral.actual.days" :readonly="true" id-prefix="rhrTGen"></rhr-schedule-editor>
                                <div v-else class="rhr-alert is-warn">{{ tEdit.departamentID === 0 ? 'Ningún horario general rige ahora; revise el historial.' : 'La empresa no tiene un horario GENERAL vigente en ' + anio + ': el departamento queda sin horario.' }}</div>
                            </div>

                            <!-- Semana a la izquierda; tolerancias y horas extra a la derecha (una columna en teléfono) -->
                            <div v-else class="rhr-modal-layout">
                                <div class="rhr-modal-main">
                                    <!-- Horario por día con tramos (horario quebrado y turnos que pasan la medianoche) -->
                                    <div class="rhr-section rhr-section-tramos" :class="{ 'has-error': tEdit.errores.days }">
                                        <div class="rhr-section-head">
                                            <p class="rhr-section-title">Horario por día <span class="rhr-section-total">{{ horasSemana(tEdit.form.days) }} por semana</span></p>
                                        </div>
                                        <rhr-schedule-editor v-model="tEdit.form.days" :id-prefix="'rhrT' + tEdit.departamentID" :readonly="tEdit.modo === 'VER'" :key="tEdit.modo + tEdit.versionID"></rhr-schedule-editor>
                                    </div>
                                </div>
                                <div class="rhr-modal-side">
                                    <!-- Tolerancias: se aplican en cada tramo -->
                                    <div class="rhr-section">
                                        <p class="rhr-section-title">Tolerancias</p>
                                        <div class="rhr-grid rhr-grid-jornada">
                                            <div class="form-group" :class="{ 'has-error': tEdit.errores.toleranceInMinutes }">
                                                <label class="pv2-label" :for="'rhrTolE' + tEdit.departamentID">
                                                    Tolerancia de entrada (min)
                                                    <span class="rhr-tip" tabindex="0" @click.prevent role="note" aria-label="Ayuda de tolerancia de entrada" data-tip="Minutos de gracia para llegar tarde. Se aplica en cada tramo (en horario quebrado, en la entrada de la mañana y en la de la tarde). Si llega dentro de la tolerancia se toma como puntual: sin tardanza y sin descontar horas. Si pasa de la tolerancia, la tardanza se cuenta desde la hora de entrada del tramo (minuto 0). Ej.: entrada 08:00 am, tolerancia 10: llega 08:08 am = puntual; llega 08:15 am = 15 min tarde.">?</span>
                                                </label>
                                                <input type="number" min="0" max="240" step="1" inputmode="numeric" class="form-control pv2-num" :id="'rhrTolE' + tEdit.departamentID" autocomplete="off" :readonly="tEdit.modo === 'VER'" v-model="tEdit.form.toleranceInMinutes">
                                                <span class="pv2-help">{{ numero(tEdit.form.toleranceInMinutes) > 0 ? ('Se aplica en cada tramo: puntual si llega hasta ' + entero(tEdit.form.toleranceInMinutes) + ' min después de la entrada; después, tarde desde la hora de entrada') : 'Se aplica en cada tramo. 0 = sin gracia: llegar un minuto tarde ya es tardanza' }}</span>
                                            </div>
                                            <div class="form-group" :class="{ 'has-error': tEdit.errores.toleranceOutMinutes }">
                                                <label class="pv2-label" :for="'rhrTolS' + tEdit.departamentID">
                                                    Tolerancia de salida (min)
                                                    <span class="rhr-tip" tabindex="0" @click.prevent role="note" aria-label="Ayuda de tolerancia de salida" data-tip="Minutos de gracia para salir antes o después. Se aplica en cada tramo. Si sale antes, dentro de la tolerancia, se toma como tramo completo. Si sale después y no pasa de la tolerancia, no hay hora extra; si la pasa, cuenta completa. Ej.: salida 05:00 pm, tolerancia 10: sale 04:55 pm = completo; sale 05:08 pm = sin extra; sale 05:25 pm = 25 min extra.">?</span>
                                                </label>
                                                <input type="number" min="0" max="240" step="1" inputmode="numeric" class="form-control pv2-num" :id="'rhrTolS' + tEdit.departamentID" autocomplete="off" :readonly="tEdit.modo === 'VER'" v-model="tEdit.form.toleranceOutMinutes">
                                                <span class="pv2-help">{{ numero(tEdit.form.toleranceOutMinutes) > 0 ? ('Se aplica en cada tramo: completo si sale hasta ' + entero(tEdit.form.toleranceOutMinutes) + ' min antes de la salida; extra si pasa de ' + entero(tEdit.form.toleranceOutMinutes) + ' min después') : 'Se aplica en cada tramo. 0 = sin gracia: salir antes descuenta y salir después es extra' }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Horas extra -->
                                    <div class="rhr-section rhr-section-extra">
                                        <p class="rhr-section-title">Horas extra</p>
                                        <div class="rhr-grid rhr-grid-extra">
                                            <div class="form-group" :class="{ 'has-error': tEdit.errores.maxExtraHoursWeek }">
                                                <label class="pv2-label" :for="'rhrTope' + tEdit.departamentID">Máx. horas extra por semana</label>
                                                <input type="number" min="0" step="0.5" inputmode="decimal" class="form-control pv2-num" :id="'rhrTope' + tEdit.departamentID" autocomplete="off" :readonly="tEdit.modo === 'VER'" v-model="tEdit.form.maxExtraHoursWeek">
                                                <span class="pv2-help">{{ numero(tEdit.form.maxExtraHoursWeek) > 0 ? ('Lo que pase de ' + horas(tEdit.form.maxExtraHoursWeek) + ' en la semana no se paga') : '0 = sin tope' }}</span>
                                            </div>
                                            <div class="form-group" :class="{ 'has-error': tEdit.errores.extraHourCost }">
                                                <label class="pv2-label" :for="'rhrCosto' + tEdit.departamentID">Costo hora extra {{ simbolo }}</label>
                                                <input type="text" inputmode="decimal" class="form-control pv2-num" :id="'rhrCosto' + tEdit.departamentID" autocomplete="off" :readonly="tEdit.modo === 'VER'" v-model="tEdit.form.extraHourCost" @focus="desformatearCosto(tEdit)" @blur="formatearCosto(tEdit)">
                                                <span class="pv2-help">{{ numero(tEdit.form.extraHourCost) > 0 ? 'Se paga este valor fijo por hora extra (no usa el factor)' : '0 = usa el costo/hora de cada colaborador × factor' }}</span>
                                            </div>
                                            <div class="form-group" :class="{ 'has-error': tEdit.errores.extraHourFactor }">
                                                <label class="pv2-label" :for="'rhrFactor' + tEdit.departamentID">Factor hora extra</label>
                                                <input type="number" min="0" step="0.25" inputmode="decimal" class="form-control pv2-num" :id="'rhrFactor' + tEdit.departamentID" autocomplete="off" :readonly="tEdit.modo === 'VER'" v-model="tEdit.form.extraHourFactor">
                                                <span class="pv2-help">{{ numero(tEdit.form.extraHourCost) > 0 ? 'No se usa: hay costo fijo' : 'Costo/hora del colaborador × ' + (tEdit.form.extraHourFactor || 0) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <rhr-vigencia-historial ref="tHistorial" :versiones="tEdit.versiones" :seleccionado="tEdit.versionID" :confirmando="tEdit.confirmandoBaja"
                                                    :sin-anterior="tEdit.departamentID === 0 ? 'Esos días quedan sin horario general.' : 'Esos días quedan sin horario propio' + (hayGeneral ? ' y usan el GENERAL.' : '.')"
                                                    :hoy="HOY" :ocupado="tEdit.guardando" @accion="accionTarjeta" @no-eliminar="tEdit.confirmandoBaja = null" @eliminar="eliminarHorario(tEdit, $event)"></rhr-vigencia-historial>
                        </div>
                        <div class="modal-footer rhr-modal-footer">
                            <button v-if="tEdit.modo === 'VER'" type="button" class="btn btn-default rhr-btn-soft" :disabled="tEdit.guardando" @click="cerrarTarjeta">Cerrar</button>
                            <template v-else>
                                <button type="button" class="btn btn-default rhr-btn-soft" :disabled="tEdit.guardando" @click="accionTarjeta('CANCELAR', null)">Cancelar</button>
                                <button type="submit" class="btn btn-primary" :disabled="tEdit.guardando || (tEdit.modo === 'CORREGIR' && !estaSucia(tEdit) && !(tVersion && tVersion.legacy))"><i class="icon16 i-checkmark-4"></i> {{ tEdit.guardando ? 'Guardando...' : (tEdit.modo === 'CORREGIR' ? 'Guardar corrección' : 'Guardar nuevo horario') }}</button>
                            </template>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal horario del colaborador: editor grande en escritorio y pantalla completa en teléfono -->
            <div class="modal fade" id="rhrModalColaborador" tabindex="-1" role="dialog" aria-labelledby="rhrModalColaboradorTitulo" aria-hidden="true" data-backdrop="static" data-keyboard="false" @keydown.esc="cerrarColaborador">
                <div class="modal-dialog rhr-modal-dialog rhr-modal-xl" role="document">
                    <form class="modal-content pv2 rhr" autocomplete="off" @submit.prevent="guardarColaborador">
                        <div class="modal-header rhr-modal-header">
                            <div class="rhr-modal-head-info">
                                <span class="rhr-modal-icon"><i class="icon20 i-user"></i></span>
                                <div>
                                    <h4 class="modal-title" id="rhrModalColaboradorTitulo">{{ col ? col.name : 'Horario del colaborador' }}</h4>
                                    <p class="rhr-modal-sub">{{ col ? (col.employeeNumber + (col.departamentName ? ' · ' + col.departamentName : ' · Sin departamento') + ' · ') : '' }}Año {{ anio }}</p>
                                </div>
                            </div>
                            <div class="rhr-modal-head-side">
                                <span v-if="colSucio" class="rhr-chip is-orange">Sin guardar</span>
                                <button type="button" class="rhr-modal-close" aria-label="Cerrar" title="Cerrar" :disabled="colGuardando" @click="cerrarColaborador">&#10005;</button>
                            </div>
                        </div>
                        <div class="modal-body rhr-modal-body">
                            <!-- Cerrar o cambiar de modo con cambios sin guardar -->
                            <div v-if="colPendiente" class="rhr-alert is-warn" role="alert">
                                Hay cambios sin guardar en el horario de {{ col ? col.name : '' }}. Si {{ colPendiente.accion === 'CERRAR' ? 'cierra' : 'continúa' }}, se pierden.
                                <div class="rhr-col-confirm">
                                    <button type="button" class="btn btn-default rhr-btn-soft" @click="colPendiente = null">Seguir editando</button>
                                    <button type="button" class="btn btn-danger" @click="descartarColaborador"><i class="icon16 i-undo-2"></i> {{ colPendiente.accion === 'CERRAR' ? 'Descartar y cerrar' : 'Descartar y continuar' }}</button>
                                </div>
                            </div>

                            <div v-if="colCargandoUno" class="rhr-loading">Cargando el horario del colaborador...</div>
                            <div v-else-if="colErrorUno" class="rhr-alert is-error" role="alert">
                                {{ colErrorUno }}
                                <div><button type="button" class="btn btn-default rhr-btn-soft" @click="abrirColaborador(colUltimoID)">Reintentar</button></div>
                            </div>
                            <template v-else-if="colAbierto">
                                <div v-if="colErrorGuardar" class="rhr-alert is-error" role="alert">{{ colErrorGuardar }}</div>

                                <rhr-vigencia v-model:validFrom="col.validFrom" v-model:entendido="col.entendido"
                                              :modo="col.modo" :versiones="col.versiones" :seleccionado="col.versionID"
                                              sin-version="No hay un horario vigente hoy." :hoy="HOY" :ocupado="colGuardando" id-prefix="rhrVigC"
                                              @accion="accionColaborador" @historial="$refs.colHistorial.abrir()"></rhr-vigencia>

                                <div v-if="col.scheduleSource === 2 && col.legacy && colVersion && colVersion.estado === 'CURRENT'" class="rhr-alert is-warn" role="alert">Horario anterior convertido a tramos: {{ col.modo === 'CORREGIR' ? 'revise y guarde.' : 'elija Corregir este horario, revise y guarde.' }}</div>

                                <!-- Semana a la izquierda; origen y tolerancia a la derecha (una columna en teléfono) -->
                                <div class="rhr-modal-layout is-side-first">
                                    <div class="rhr-modal-main">
                                        <!-- Departamento: vista de solo lectura del horario que aplica -->
                                        <div v-if="col.scheduleSource === 1" class="rhr-section rhr-section-tramos">
                                            <div class="rhr-section-head">
                                                <p class="rhr-section-title">{{ col.departmentSource === 'GENERAL' ? 'Horario GENERAL' : 'Horario del departamento' }} {{ anio }}
                                                    <span v-if="col.departmentSchedule" class="rhr-section-total">{{ horasSemana(col.departmentDays) }} por semana</span>
                                                </p>
                                            </div>
                                            <span class="pv2-help rhr-vig-fija">Cada día se calcula con el horario que tenga el departamento en esa fecha; aquí se muestra el actual.</span>
                                            <div v-if="col.departmentSource === 'GENERAL'" class="rhr-alert is-warn">El departamento no tiene horario propio en {{ anio }}: se usa el horario GENERAL de la empresa.</div>
                                            <div v-if="!col.departmentSchedule" class="rhr-alert is-warn">
                                                Ni el departamento ni la empresa tienen horario en {{ anio }}. Configúrelo en la pestaña "Horarios por departamento" o elija Horario propio.
                                            </div>
                                            <rhr-schedule-editor v-else :model-value="col.departmentDays" :readonly="true" id-prefix="rhrColDep"></rhr-schedule-editor>
                                        </div>

                                        <!-- Propio: editor de tramos -->
                                        <template v-else>
                                            <div class="rhr-section rhr-section-tramos" :class="{ 'has-error': colErrores.days }">
                                                <div class="rhr-section-head">
                                                    <p class="rhr-section-title">Horario propio <span class="rhr-section-total">{{ horasSemana(col.days) }} por semana</span></p>
                                                    <button v-if="col.modo !== 'VER'" type="button" class="btn btn-default rhr-btn-soft rhr-btn-sm" :disabled="!col.departmentSchedule" :title="col.departmentSchedule ? '' : 'No hay horario de departamento ni GENERAL en ' + anio" @click="partirDelDepartamento"><i class="icon16 i-copy"></i> Partir del horario del departamento</button>
                                                </div>
                                                <rhr-schedule-editor v-if="col.modo === 'VER'" :model-value="col.days" :readonly="true" id-prefix="rhrColV"></rhr-schedule-editor>
                                                <template v-else>
                                                    <rhr-schedule-editor v-model="col.days" id-prefix="rhrColP"></rhr-schedule-editor>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="rhr-modal-side">
                                        <!-- Origen del horario: botones (sin select) -->
                                        <div class="rhr-section">
                                            <p class="rhr-section-title">Origen del horario</p>
                                            <div class="rhr-origen" role="group" aria-label="Origen del horario">
                                                <button type="button" class="rhr-origen-btn" :class="{ 'is-active': col.scheduleSource === 1 }" :disabled="col.modo === 'VER'" :aria-pressed="col.scheduleSource === 1 ? 'true' : 'false'" @click="col.scheduleSource = 1">
                                                    <i class="icon16 i-users"></i> Horario del departamento
                                                </button>
                                                <button type="button" class="rhr-origen-btn" :class="{ 'is-active': col.scheduleSource === 2 }" :disabled="col.modo === 'VER'" :aria-pressed="col.scheduleSource === 2 ? 'true' : 'false'" @click="col.scheduleSource = 2">
                                                    <i class="icon16 i-user"></i> Horario propio
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Propio: tolerancia -->
                                        <template v-if="col.scheduleSource === 2">
                                            <div class="rhr-section">
                                                <p class="rhr-section-title">Tolerancia</p>
                                                <div class="form-group rhr-col-tol" :class="{ 'has-error': colErrores.toleranceMinutes }">
                                                    <label class="pv2-label" for="rhrColTol">Tolerancia (min)</label>
                                                    <input type="number" min="0" max="240" step="1" inputmode="numeric" class="form-control pv2-num" id="rhrColTol" autocomplete="off" :readonly="col.modo === 'VER'" v-model="col.toleranceMinutes">
                                                    <span class="pv2-help">Se aplica en la entrada de cada tramo. Minutos de gracia al llegar; 0 = sin gracia.</span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <rhr-vigencia-historial ref="colHistorial" :versiones="col.versiones" :seleccionado="col.versionID" :confirmando="col.confirmandoBaja"
                                                        :hoy="HOY" :ocupado="colGuardando" @accion="accionColaborador" @no-eliminar="col.confirmandoBaja = null" @eliminar="eliminarHorarioColaborador($event)"></rhr-vigencia-historial>
                            </template>
                        </div>
                        <div class="modal-footer rhr-modal-footer">
                            <template v-if="colAbierto && col.modo !== 'VER'">
                                <button type="button" class="btn btn-default rhr-btn-soft" :disabled="colGuardando" @click="accionColaborador('CANCELAR', null)">Cancelar</button>
                                <button type="submit" class="btn btn-primary" :disabled="colGuardando || (col.modo === 'CORREGIR' && !colSucio && !(col.scheduleSource === 2 && col.legacy))"><i class="icon16 i-checkmark-4"></i> {{ colGuardando ? 'Guardando...' : (col.modo === 'CORREGIR' ? 'Guardar corrección' : 'Guardar nuevo horario') }}</button>
                            </template>
                            <button v-else type="button" class="btn btn-default rhr-btn-soft" :disabled="colGuardando" @click="cerrarColaborador">Cerrar</button>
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
                                <li v-if="colSucio && col"><span class="rhr-strong">Horario de {{ col.name }}</span> (por colaborador)</li>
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
