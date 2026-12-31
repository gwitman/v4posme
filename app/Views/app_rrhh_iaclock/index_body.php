<div id="app" class="pv2 rik<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>"></div>

<?php
    // La plantilla vive aquí y se monta dentro de $(function(){...}) (ver index_script):
    // theme-genyx/js/app.js aplica Uniform a todo select y checkbox presente al cargar, y eso rompe los controles de Vue.
    // Los valores se pintan siempre con {{ }}, nunca con v-html.
?>
<script type="text/x-template" id="rikTemplate">
    <div>
        <!-- Encabezado -->
        <div class="pv2-card pv2-header">
            <div class="pv2-header-info">
                <div class="pv2-header-icon"><i class="icon20 i-clock"></i></div>
                <div>
                    <p class="pv2-header-title">RELOJES BIOMÉTRICOS</p>
                    <p class="pv2-header-sub">Dispositivos ZKTeco conectados por ADMS, envío de empleados, cola de comandos y marcas recibidas</p>
                </div>
            </div>
        </div>

        <!-- Pestañas -->
        <div class="rik-tabs" role="tablist">
            <button type="button" role="tab" class="rik-tab" :class="{ 'is-active': seccion === 'dispositivos' }" :aria-selected="seccion === 'dispositivos'" @click="irASeccion('dispositivos')"><i class="icon16 i-clock"></i> Dispositivos <span class="pv2-count">{{ entero(dispositivos.length) }}</span></button>
            <button type="button" role="tab" class="rik-tab" :class="{ 'is-active': seccion === 'comandos' }" :aria-selected="seccion === 'comandos'" @click="irASeccion('comandos')"><i class="icon16 i-list"></i> Cola de comandos</button>
            <button type="button" role="tab" class="rik-tab" :class="{ 'is-active': seccion === 'marcas' }" :aria-selected="seccion === 'marcas'" @click="irASeccion('marcas')"><i class="icon16 i-history"></i> Últimas marcas</button>
        </div>

        <!-- (1) Dispositivos -->
        <div v-show="seccion === 'dispositivos'" class="pv2-card">
            <div class="pv2-detail-head">
                <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-clock"></i></span> Dispositivos</p>
                <button type="button" class="btn btn-default rik-btn-soft" :disabled="cargandoDispositivos" @click="cargarDispositivos"><i class="icon16 i-loop"></i> {{ cargandoDispositivos ? 'Cargando...' : 'Refrescar' }}</button>
            </div>

            <div v-if="cargandoDispositivos && dispositivos.length === 0" class="rik-loading">Cargando dispositivos...</div>
            <div v-else-if="errorDispositivos" class="rik-alert is-error" role="alert">
                {{ errorDispositivos }}
                <div><button type="button" class="btn btn-default rik-btn-soft" @click="cargarDispositivos">Reintentar</button></div>
            </div>
            <div v-else-if="dispositivos.length === 0" class="pv2-empty"><i class="icon20 i-clock"></i>Aún no se ha conectado ningún reloj. Configure en el reloj el servidor ADMS con el dominio de esta instalación.</div>
            <div v-else class="pv2-table-wrap">
                <table class="pv2-table">
                    <thead>
                        <tr>
                            <th>Reloj</th>
                            <th>Sucursal</th>
                            <th>Estado</th>
                            <th>Última actividad</th>
                            <th class="rik-right">Usuarios / Huellas</th>
                            <th class="rik-right">Comandos</th>
                            <th>Última marca</th>
                            <th class="rik-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="disp in dispositivos" :key="disp.deviceID" class="row_razon">
                            <td data-label="Reloj">
                                <div class="rik-reloj">
                                    <span class="rik-reloj-icono" :class="esUno(disp.isOnline) ? 'is-online' : 'is-offline'"><i class="icon16 i-clock"></i></span>
                                    <div class="rik-reloj-info">
                                        <span class="rik-reloj-nombre">{{ disp.name || 'Sin nombre' }}</span>
                                        <div class="rik-meta">
                                            <span class="rik-meta-item"><span class="rik-meta-label">Serie</span><span class="rik-meta-valor">{{ disp.serialNumber }}</span></span>
                                            <span v-if="disp.model" class="rik-meta-item"><span class="rik-meta-label">Modelo</span><span class="rik-meta-valor">{{ disp.model }}</span></span>
                                            <span v-if="disp.ipAddress" class="rik-meta-item"><span class="rik-meta-label">IP</span><span class="rik-meta-valor">{{ disp.ipAddress }}</span></span>
                                            <span v-if="disp.firmwareVersion" class="rik-meta-item"><span class="rik-meta-label">Firmware</span><span class="rik-meta-valor">{{ disp.firmwareVersion }}</span></span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Sucursal"><span>{{ disp.branchName || 'Sin asignar' }}</span></td>
                            <td data-label="Estado">
                                <div class="rik-estados">
                                    <span class="rik-chip rik-chip-dot" :class="esUno(disp.isAuthorized) ? 'is-ok' : 'is-warn'">{{ esUno(disp.isAuthorized) ? 'Autorizado' : 'Pendiente de aprobar' }}</span>
                                    <span class="rik-chip rik-chip-dot" :class="esUno(disp.isOnline) ? 'is-ok is-pulse' : 'is-bad'">{{ esUno(disp.isOnline) ? 'En línea' : 'Desconectado' }}</span>
                                </div>
                            </td>
                            <td data-label="Última actividad"><rik-fecha :valor="disp.lastActivityOn"></rik-fecha></td>
                            <td data-label="Usuarios / Huellas" class="rik-right"><span>{{ entero(disp.userCount) }} / {{ entero(disp.fpCount) }}</span></td>
                            <td data-label="Comandos" class="rik-right">
                                <div class="rik-estados">
                                    <span class="rik-chip is-info">{{ entero(disp.pendingCommands) }} pendientes</span>
                                    <span v-if="numero(disp.errorCommands) > 0" class="rik-chip is-bad">{{ entero(disp.errorCommands) }} con error</span>
                                </div>
                            </td>
                            <td data-label="Última marca"><rik-fecha :valor="disp.lastPunchOn"></rik-fecha></td>
                            <td class="rik-td-acciones">
                                <div class="rik-acciones-fila">
                                    <button v-if="esUno(disp.isAuthorized)" type="button" class="btn btn-default rik-btn-purple" @click="abrirEditar(disp, false)"><i class="icon16 i-pencil-4"></i> Editar</button>
                                    <button v-else type="button" class="btn btn-default rik-btn-green" @click="abrirEditar(disp, true)"><i class="icon16 i-checkmark-4"></i> Aprobar</button>
                                    <button type="button" class="btn btn-default rik-btn-teal" :disabled="!esUno(disp.isAuthorized)" :title="esUno(disp.isAuthorized) ? 'Enviar empleados al reloj' : 'Primero apruebe el reloj'" @click="abrirEnviar(disp)"><i class="icon16 i-upload"></i> Enviar empleados</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- (2) Cola de comandos -->
        <div v-show="seccion === 'comandos'" class="pv2-card">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-list"></i></span> Cola de comandos</p>

            <form class="rik-filtros" autocomplete="off" @submit.prevent="cargarComandos">
                <div class="rik-filtro">
                    <label class="pv2-label" for="rikCmdDispositivo">Dispositivo</label>
                    <select id="rikCmdDispositivo" class="form-control" v-model="filtroComandos.deviceID">
                        <option value="">Todos</option>
                        <option v-for="disp in dispositivos" :key="disp.deviceID" :value="String(disp.deviceID)">{{ etiquetaDispositivo(disp) }}</option>
                    </select>
                </div>
                <div class="rik-filtro">
                    <label class="pv2-label" for="rikCmdEstado">Estado</label>
                    <select id="rikCmdEstado" class="form-control" v-model="filtroComandos.status">
                        <option value="">Todos</option>
                        <option value="0">Pendiente</option>
                        <option value="1">Enviado</option>
                        <option value="2">Ejecutado</option>
                        <option value="3">Error</option>
                    </select>
                </div>
                <div class="rik-filtro-btn">
                    <button type="submit" class="btn btn-default rik-btn-soft" :disabled="cargandoComandos"><i class="icon16 i-loop"></i> {{ cargandoComandos ? 'Cargando...' : 'Refrescar' }}</button>
                </div>
            </form>

            <div class="rik-alert is-info">
                <strong>Para entrar al menú del reloj</strong> use un colaborador con la etiqueta <strong>Administrador</strong>:
                en <strong>ID de usuario</strong> escriba su <strong>PIN</strong> (el número que lo identifica en el reloj) y en <strong>Contraseña</strong>, la que aparece junto a su PIN.
            </div>

            <div v-if="cargandoComandos && comandos.length === 0" class="rik-loading">Cargando comandos...</div>
            <div v-else-if="errorComandos" class="rik-alert is-error" role="alert">{{ errorComandos }}</div>
            <div v-else-if="!comandosCargados" class="pv2-empty">Presione Refrescar para consultar la cola.</div>
            <div v-else-if="comandos.length === 0" class="pv2-empty">No hay comandos para los filtros seleccionados.</div>
            <div v-else>
                <p class="rik-sub" style="margin-bottom:8px">Se muestran hasta {{ entero(LIMITE_COMANDOS) }} comandos, los más recientes primero.</p>
                <div class="pv2-table-wrap">
                    <table class="pv2-table">
                        <thead>
                            <tr>
                                <th>Reloj</th>
                                <th>Comando</th>
                                <th>Estado</th>
                                <th>Creado</th>
                                <th>Enviado</th>
                                <th>Resultado</th>
                                <th class="rik-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="cmd in comandos" :key="cmd.commandID" class="row_razon" :class="{ 'has-error': numero(cmd.status) === 3 }">
                                <td data-label="Reloj">
                                    <div class="rik-break">
                                        <span class="rik-strong">{{ cmd.deviceName || 'Sin nombre' }}</span>
                                        <span class="rik-sub">{{ cmd.serialNumber }}</span>
                                    </div>
                                </td>
                                <td data-label="Comando">
                                    <div class="rik-break">
                                        <span class="rik-strong">{{ cmd.commandType }}</span>
                                        <template v-if="cmd.isAdmin"> <span class="rik-chip is-info">Administrador</span></template>
                                        <span v-if="cmd.commandSummary" class="rik-sub">{{ cmd.commandSummary }}</span>
                                        <div v-if="cmd.isAdmin">PIN: <strong>{{ cmd.userPin }}</strong> · Contraseña: <strong>{{ cmd.userPassword || 'sin contraseña' }}</strong></div>
                                    </div>
                                </td>
                                <td data-label="Estado"><span class="rik-chip" :class="claseEstadoComando(cmd.status)">{{ cmd.statusText || textoEstadoComando(cmd.status) }}</span></td>
                                <td data-label="Creado"><rik-fecha :valor="cmd.createdOn"></rik-fecha></td>
                                <td data-label="Enviado"><rik-fecha :valor="cmd.sentOn"></rik-fecha></td>
                                <td data-label="Resultado">
                                    <div class="rik-break">
                                        <rik-fecha :valor="cmd.resultOn"></rik-fecha>
                                        <span v-if="numero(cmd.status) === 3" class="rik-error-text">{{ cmd.returnMessage || 'Error sin detalle' }}<template v-if="cmd.returnCode !== null && cmd.returnCode !== undefined && cmd.returnCode !== ''"> (código {{ cmd.returnCode }})</template></span>
                                    </div>
                                </td>
                                <td class="rik-td-acciones">
                                    <div v-if="numero(cmd.status) === 3 && cmd.commandType !== 'CLEAR_DATA'" class="rik-acciones-fila">
                                        <button type="button" class="btn btn-default rik-btn-warn" :disabled="reintentando[cmd.commandID] === true" @click="reintentarComando(cmd)"><i class="icon16 i-redo"></i> {{ reintentando[cmd.commandID] === true ? 'Reintentando...' : 'Reintentar' }}</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- (3) Últimas marcas -->
        <div v-show="seccion === 'marcas'" class="pv2-card">
            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-history"></i></span> Últimas marcas</p>

            <form class="rik-filtros" autocomplete="off" @submit.prevent="cargarMarcas">
                <div class="rik-filtro">
                    <label class="pv2-label" for="rikMarDispositivo">Dispositivo</label>
                    <select id="rikMarDispositivo" class="form-control" v-model="filtroMarcas.deviceID">
                        <option value="">Todos</option>
                        <option v-for="disp in dispositivos" :key="disp.deviceID" :value="String(disp.deviceID)">{{ etiquetaDispositivo(disp) }}</option>
                    </select>
                </div>
                <div class="rik-filtro">
                    <label class="pv2-label" for="rikMarDesde">Desde <span class="pv2-req">*</span></label>
                    <input type="date" id="rikMarDesde" class="form-control" autocomplete="off" v-model="filtroMarcas.dateFrom">
                </div>
                <div class="rik-filtro">
                    <label class="pv2-label" for="rikMarHasta">Hasta <span class="pv2-req">*</span></label>
                    <input type="date" id="rikMarHasta" class="form-control" autocomplete="off" v-model="filtroMarcas.dateTo">
                </div>
                <div class="rik-filtro-btn">
                    <button type="submit" class="btn btn-default rik-btn-soft" :disabled="cargandoMarcas"><i class="icon16 i-loop"></i> {{ cargandoMarcas ? 'Cargando...' : 'Refrescar' }}</button>
                </div>
            </form>

            <div v-if="errorFiltroMarcas" class="rik-alert is-warn" role="alert">{{ errorFiltroMarcas }}</div>
            <div v-if="cargandoMarcas && marcas.length === 0" class="rik-loading">Cargando marcas...</div>
            <div v-else-if="errorMarcas" class="rik-alert is-error" role="alert">{{ errorMarcas }}</div>
            <div v-else-if="!marcasCargadas" class="pv2-empty">Elija el rango de fechas y presione Refrescar.</div>
            <div v-else-if="marcas.length === 0" class="pv2-empty">No hay marcas en el rango seleccionado.</div>
            <div v-else>
                <p class="rik-sub" style="margin-bottom:8px">Se muestran hasta {{ entero(LIMITE_MARCAS) }} marcas, las más recientes primero.</p>
                <div class="pv2-table-wrap">
                    <table class="pv2-table">
                        <thead>
                            <tr>
                                <th>Fecha y hora</th>
                                <th>Empleado</th>
                                <th>Reloj</th>
                                <th>Tipo</th>
                                <th>Procesamiento</th>
                                <th>Asistencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="marca in marcas" :key="marca.logID" class="row_razon" :class="{ 'has-error': numero(marca.processStatus) === 4 }">
                                <td data-label="Fecha y hora"><rik-fecha class="rik-strong" :valor="marca.punchOn"></rik-fecha></td>
                                <td data-label="Empleado">
                                    <div class="rik-break">
                                        <span class="rik-strong">{{ marca.employeeName || 'Sin empleado' }}</span>
                                        <span class="rik-sub">PIN {{ marca.pin }}<template v-if="marca.employeNumber"> · Código {{ marca.employeNumber }}</template></span>
                                    </div>
                                </td>
                                <td data-label="Reloj"><span class="rik-break">{{ marca.deviceName || '—' }}</span></td>
                                <td data-label="Tipo"><span>{{ textoTipoMarca(marca) }}</span></td>
                                <td data-label="Procesamiento">
                                    <div class="rik-break">
                                        <span class="rik-chip" :class="claseEstadoMarca(marca.processStatus)">{{ marca.processStatusText || textoEstadoMarca(marca.processStatus) }}</span>
                                        <span v-if="numero(marca.processStatus) === 4 && marca.processMessage" class="rik-error-text">{{ marca.processMessage }}</span>
                                    </div>
                                </td>
                                <td data-label="Asistencia">
                                    <span v-if="urlAsistencia(marca)"><a class="rik-link" :href="urlAsistencia(marca)">{{ marca.transactionNumber }}</a></span>
                                    <span v-else>—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar / Aprobar dispositivo (Bootstrap 3 del tema, teletransportado a body) -->
    <teleport to="body">
        <div class="modal fade" id="rikModalEditar" tabindex="-1" role="dialog" aria-labelledby="rikModalEditarTitulo" aria-hidden="true" data-backdrop="static" data-keyboard="false">
            <div class="modal-dialog rik-modal-dialog" role="document">
                <form class="modal-content pv2 rik" autocomplete="off" @submit.prevent="guardarDispositivo">
                    <div class="modal-header rik-modal-header" :class="{ 'is-danger': confirmandoBaja }">
                        <div class="rik-modal-head-info">
                            <span class="rik-modal-icon"><i class="icon20" :class="confirmandoBaja ? 'i-warning' : 'i-clock'"></i></span>
                            <div>
                                <h4 class="modal-title" id="rikModalEditarTitulo">{{ confirmandoBaja ? 'Confirmar baja del reloj' : (editarEsAprobacion ? 'Aprobar reloj' : 'Editar reloj') }}</h4>
                                <p class="rik-modal-sub">Serie {{ formEditar.serialNumber }}</p>
                            </div>
                        </div>
                        <button type="button" class="rik-modal-close" aria-label="Cerrar" title="Cerrar" :disabled="guardandoDispositivo" @click="cerrarEditar">&#10005;</button>
                    </div>

                    <!-- Paso de confirmación de la baja: reemplaza el formulario dentro del mismo modal -->
                    <div v-if="confirmandoBaja" class="modal-body rik-modal-body">
                        <div v-if="errorEditar" class="rik-alert is-error" role="alert">{{ errorEditar }}</div>
                        <div class="rik-alert is-warn">
                            Va a dar de baja el reloj <strong>{{ formEditar.name }}</strong> (serie {{ formEditar.serialNumber }}).
                            Dejará de aparecer en la lista y sus comandos pendientes no se enviarán. ¿Desea continuar?
                        </div>
                    </div>

                    <div v-else class="modal-body rik-modal-body">
                        <div v-if="errorEditar" class="rik-alert is-error" role="alert">{{ errorEditar }}</div>

                        <div class="rik-bloque rik-grid">
                            <div class="rik-dato">
                                <span class="pv2-label">Número de serie</span>
                                <span class="rik-dato-valor">{{ formEditar.serialNumber || '—' }}</span>
                            </div>
                            <div class="rik-dato">
                                <span class="pv2-label">Dirección IP</span>
                                <span class="rik-dato-valor">{{ formEditar.ipAddress || '—' }}</span>
                            </div>
                            <div class="rik-dato">
                                <span class="pv2-label">Firmware</span>
                                <span class="rik-dato-valor">{{ formEditar.firmwareVersion || '—' }}</span>
                            </div>
                            <div class="rik-dato">
                                <span class="pv2-label">Modelo</span>
                                <span class="rik-dato-valor">{{ formEditar.model || '—' }}</span>
                            </div>
                        </div>

                        <div class="rik-bloque rik-grid">
                            <div class="form-group">
                                <label class="pv2-label" for="rikEditNombre">Nombre <span class="pv2-req">*</span></label>
                                <input type="text" id="rikEditNombre" class="form-control" maxlength="150" autocomplete="off" placeholder="Ej.: Reloj entrada principal" v-model="formEditar.name">
                            </div>
                            <div class="form-group">
                                <label class="pv2-label" for="rikEditSucursal">Sucursal <span class="pv2-req">*</span></label>
                                <select id="rikEditSucursal" class="form-control" v-model="formEditar.branchID">
                                    <option value="">Seleccione...</option>
                                    <option v-for="suc in sucursales" :key="suc.branchID" :value="String(suc.branchID)">{{ suc.name }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="rik-bloque">
                            <div class="rik-checks">
                                <label class="rik-check"><input type="checkbox" v-model="formEditar.isAuthorized"> Autorizado</label>
                                <label class="rik-check"><input type="checkbox" v-model="formEditar.isActive"> Activo</label>
                            </div>
                            <span class="pv2-help">Solo los relojes autorizados reciben empleados y sus marcas se procesan. Desmarcar "Activo" da de baja el reloj.</span>
                        </div>
                    </div>

                    <div class="modal-footer rik-modal-footer">
                        <template v-if="confirmandoBaja">
                            <button type="button" class="btn btn-default rik-btn-soft" :disabled="guardandoDispositivo" @click="confirmandoBaja = false">Volver</button>
                            <button type="button" class="btn btn-danger" :disabled="guardandoDispositivo" @click="enviarGuardarDispositivo"><i class="icon16 i-warning"></i> {{ guardandoDispositivo ? 'Guardando...' : 'Sí, dar de baja' }}</button>
                        </template>
                        <template v-else>
                            <button type="button" class="btn btn-default rik-btn-soft" :disabled="guardandoDispositivo" @click="cerrarEditar">Cancelar</button>
                            <button type="submit" class="btn btn-primary" :disabled="guardandoDispositivo"><i class="icon16 i-checkmark-4"></i> {{ guardandoDispositivo ? 'Guardando...' : 'Guardar' }}</button>
                        </template>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Enviar empleados -->
        <div class="modal fade" id="rikModalEnviar" tabindex="-1" role="dialog" aria-labelledby="rikModalEnviarTitulo" aria-hidden="true" data-backdrop="static" data-keyboard="false">
            <div class="modal-dialog rik-modal-dialog" role="document">
                <form class="modal-content pv2 rik" autocomplete="off" @submit.prevent="enviarEmpleados">
                    <div class="modal-header rik-modal-header">
                        <div class="rik-modal-head-info">
                            <span class="rik-modal-icon"><i class="icon20 i-users"></i></span>
                            <div>
                                <h4 class="modal-title" id="rikModalEnviarTitulo">Enviar empleados</h4>
                                <p class="rik-modal-sub">{{ envioDispositivo ? etiquetaDispositivo(envioDispositivo) : '' }}</p>
                            </div>
                        </div>
                        <button type="button" class="rik-modal-close" aria-label="Cerrar" title="Cerrar" :disabled="enviando" @click="cerrarEnviar">&#10005;</button>
                    </div>

                    <div class="modal-body rik-modal-body">
                        <div v-if="errorEnviar" class="rik-alert is-error" role="alert">{{ errorEnviar }}</div>

                        <!-- Resultado del envío -->
                        <template v-if="resultadoEnvio">
                            <div class="rik-alert is-ok">Los comandos quedaron en cola. El reloj los tomará en su próxima conexión.</div>
                            <div class="rik-resumen">
                                <div class="rik-resumen-item">
                                    <span class="pv2-label">Comandos en cola</span>
                                    <span class="rik-resumen-valor">{{ entero(resultadoEnvio.commandsQueued) }}</span>
                                </div>
                                <div class="rik-resumen-item">
                                    <span class="pv2-label">Empleados enviados</span>
                                    <span class="rik-resumen-valor">{{ entero(resultadoEnvio.employeesSent) }}</span>
                                </div>
                                <div class="rik-resumen-item" :class="{ 'is-warn': resultadoEnvio.employeesSkipped.length > 0 }">
                                    <span class="pv2-label">Omitidos</span>
                                    <span class="rik-resumen-valor">{{ entero(resultadoEnvio.employeesSkipped.length) }}</span>
                                </div>
                            </div>
                            <div v-if="resultadoEnvio.employeesSkipped.length > 0" class="rik-bloque">
                                <p class="pv2-label">Empleados omitidos</p>
                                <div class="pv2-table-wrap">
                                    <table class="pv2-table">
                                        <thead>
                                            <tr><th>Empleado</th><th>Motivo</th></tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="omitido in resultadoEnvio.employeesSkipped" :key="omitido.employeeID" class="row_razon">
                                                <td data-label="Empleado"><span class="rik-break">{{ omitido.name || ('ID ' + omitido.employeeID) }}</span></td>
                                                <td data-label="Motivo"><span class="rik-break">{{ omitido.reason }}</span></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>

                        <!-- Formulario de envío -->
                        <template v-else>
                            <div class="rik-bloque">
                                <span class="pv2-label">¿Qué empleados desea enviar?</span>
                                <div class="rik-checks">
                                    <label class="rik-check"><input type="radio" name="rikModoEnvio" value="all" v-model="modoEnvio" :disabled="enviando"> Todos los empleados</label>
                                    <label class="rik-check"><input type="radio" name="rikModoEnvio" value="selected" v-model="modoEnvio" :disabled="enviando"> Seleccionados</label>
                                </div>
                            </div>

                            <div v-if="modoEnvio === 'selected'" class="rik-bloque">
                                <div class="rik-busqueda">
                                    <input type="text" class="form-control" aria-label="Buscar empleado" autocomplete="off" placeholder="Nombre, código o PIN" v-model="textoEmpleado" @keydown.enter.prevent="buscarEmpleados">
                                    <button type="button" class="btn btn-default rik-btn-soft" :disabled="buscandoEmpleados" @click="buscarEmpleados"><i class="icon16 i-search"></i> Buscar</button>
                                </div>
                                <div class="rik-contador">
                                    <span class="pv2-count">{{ entero(totalSeleccionados) }} seleccionados</span>
                                    <span>
                                        <button type="button" class="btn btn-default rik-btn-soft" :disabled="empleados.length === 0" @click="marcarVisibles(true)">Marcar visibles</button>
                                        <button type="button" class="btn btn-default rik-btn-soft" :disabled="totalSeleccionados === 0" @click="limpiarSeleccion">Quitar todos</button>
                                    </span>
                                </div>

                                <div v-if="buscandoEmpleados" class="rik-loading">Buscando empleados...</div>
                                <div v-else-if="errorEmpleados" class="rik-alert is-error" role="alert">{{ errorEmpleados }}</div>
                                <div v-else-if="!empleadosBuscados" class="pv2-empty">Escriba un nombre, código o PIN y presione Buscar.</div>
                                <div v-else-if="empleados.length === 0" class="pv2-empty">Ningún empleado coincide con la búsqueda.</div>
                                <div v-else class="rik-empleados">
                                    <label v-for="emp in empleados" :key="emp.employeeID" class="rik-empleado">
                                        <input type="checkbox" :checked="seleccionados[emp.employeeID] === true" @change="alternarEmpleado(emp, $event.target.checked)">
                                        <span class="rik-empleado-info">
                                            <span class="rik-strong">{{ emp.name }}</span>
                                            <span class="rik-sub">Código {{ emp.code || '—' }} · PIN {{ emp.pin || 'sin PIN' }} · {{ entero(emp.fingerCount) }} huellas · Rol {{ emp.role == 14 ? 'Administrador' : 'Normal' }}</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div class="rik-bloque">
                                <label class="rik-check"><input type="checkbox" v-model="incluirHuellas" :disabled="enviando"> Incluir huellas</label>
                                <span class="pv2-help">Envía también las plantillas de huella registradas de cada empleado.</span>
                            </div>

                            <div class="rik-bloque">
                                <label class="rik-check"><input type="checkbox" v-model="limpiarUsuarios" :disabled="enviando"> Limpiar los usuarios del reloj antes de enviar</label>
                                <div v-if="limpiarUsuarios" class="rik-alert is-warn">
                                    Se borrarán del reloj <strong>todos</strong> los usuarios, sus huellas y contraseñas, y las marcas guardadas en el equipo (las ya recibidas en posMe se conservan).
                                    Solo quedarán los empleados de este envío<template v-if="!incluirHuellas">, <strong>sin huellas</strong></template>. Las huellas que no estén en posMe y las contraseñas de los usuarios normales deberán registrarse de nuevo.
                                </div>
                            </div>

                            <div v-if="modoEnvio === 'selected' && totalSeleccionados === 0" class="rik-alert is-warn">Marque al menos un empleado para enviar.</div>
                        </template>
                    </div>

                    <div class="modal-footer rik-modal-footer">
                        <template v-if="resultadoEnvio">
                            <button type="button" class="btn btn-primary" @click="cerrarEnviar">Cerrar</button>
                        </template>
                        <template v-else>
                            <button type="button" class="btn btn-default rik-btn-soft" :disabled="enviando" @click="cerrarEnviar">Cancelar</button>
                            <button type="submit" class="btn btn-primary" :disabled="enviando || (modoEnvio === 'selected' && totalSeleccionados === 0)"><i class="icon16 i-upload"></i> {{ enviando ? 'Enviando...' : 'Enviar' }}</button>
                        </template>
                    </div>
                </form>
            </div>
        </div>
    </teleport>
</script>
