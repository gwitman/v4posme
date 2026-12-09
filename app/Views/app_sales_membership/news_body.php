<div id="gymApp" class="pv2 pv2-has-mbar<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>" style="visibility:hidden">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-credit"></i></div>
            <div>
                <p class="pv2-header-title">MEMBRESÍA <span class="pv2-chip">{{ resultado ? 'Registrada' : 'Nueva' }}</span></p>
                <p class="pv2-header-sub">Registra o cambia el plan de un cliente del gimnasio</p>
            </div>
        </div>
        <div class="pv2-actions">
            <a href="<?php echo base_url(); ?>/app_sales_membership/index" class="btn btn-default"><i class="icon16 i-rotate"></i> Lista</a>
            <a href="#" class="btn btn-primary pv2-hide-xs" v-if="!resultado" :class="{disabled: guardando}" @click.prevent="guardar"><i class="icon16 i-checkmark-4"></i> {{ guardando ? 'Guardando…' : 'Guardar' }}</a>
        </div>
    </div>
    <!-- /encabezado y acciones -->

    <!-- confirmacion -->
    <div class="gym-result-card" v-if="resultado" v-cloak>
        <div class="gym-result-icon">&#10003;</div>
        <h3>Membresía #{{ resultado.transactionNumber }} registrada</h3>
        <p>{{ beneficiario ? beneficiario.name : '' }} · {{ tipoSeleccionadoNombre }}</p>
        <p>Pagado hasta</p>
        <p class="gym-result-amount">{{ resultado.paidUntil || '—' }}</p>
        <p v-if="resultado.previousTransactionMasterID > 0" class="gym-muted">Cambio de plan: las membresías anteriores quedaron ANULADAS.</p>
        <div class="gym-result-actions">
            <a :href="urlVer" class="btn btn-default"><i class="icon16 i-file"></i> Ver</a>
            <button type="button" class="btn btn-primary" @click="nueva"><i class="icon16 i-plus"></i> Nueva</button>
        </div>
    </div>

    <form autocomplete="off" @submit.prevent="guardar" v-if="!resultado">
        <div class="row">

            <!-- columna personas -->
            <div class="col-md-6">

                <!-- pagador -->
                <div class="pv2-card" :class="{'has-error': errores.pagador}">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-credit"></i></span> Pagador <span class="pv2-req">*</span></p>

                    <div v-if="pagador" class="gym-person">
                        <div class="gym-avatar">{{ inicial(pagador.name) }}</div>
                        <div class="gym-result-body">
                            <span class="gym-result-name">{{ pagador.name }}</span>
                            <span class="gym-result-sub">Código: {{ pagador.customerNumber || '—' }}</span>
                            <span class="gym-result-sub" v-if="pagador.identification || pagador.phoneNumber">{{ [pagador.identification, pagador.phoneNumber].filter(Boolean).join(' · ') }}</span>
                        </div>
                        <button type="button" class="btn btn-default" @click="quitarPagador">Cambiar</button>
                    </div>

                    <div v-else>
                        <div class="gym-search-row">
                            <div class="gym-search">
                                <i class="icon16 i-search-5 gym-search-ico"></i>
                                <input type="search" class="form-control" autocomplete="off" placeholder="Nombre, código, cédula o teléfono" v-model="busPagador.q" @input="buscarDiferido('pagador')" @keydown.enter.prevent="buscar('pagador')">
                            </div>
                            <button type="button" class="btn btn-default" title="Búsqueda avanzada" @click="abrirBusquedaAvanzada('pagador')"><i class="icon16 i-search-5"></i></button>
                        </div>
                        <p class="gym-muted" v-if="busPagador.cargando">Buscando…</p>
                        <p class="gym-muted" v-else-if="busPagador.error">{{ busPagador.error }}</p>
                        <p class="gym-muted" v-else-if="busPagador.hecho && busPagador.resultados.length == 0">No se encontraron clientes.</p>
                        <ul class="gym-results" v-if="busPagador.resultados.length > 0">
                            <li v-for="item in busPagador.resultados" :key="'p' + item.entityID">
                                <button type="button" class="gym-result" @click="elegirPagador(item)">
                                    <span class="gym-avatar">{{ inicial(item.name) }}</span>
                                    <span class="gym-result-body">
                                        <span class="gym-result-name">{{ item.name }}</span>
                                        <span class="gym-result-sub">{{ subtitulo(item) }}</span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <!-- membresias que ya paga este cliente -->
                    <div v-if="pagador && membresiasPagador.length > 0" style="margin-top:12px;">
                        <p class="pv2-label">Membresías que paga ({{ membresiasPagador.length }})</p>
                        <ul class="gym-list">
                            <li v-for="m in membresiasPagador" :key="'m' + m.transactionMasterID">
                                <span class="gym-list-main">
                                    <span class="gym-list-name">{{ m.beneficiaryName || ('Cliente ' + m.entityIDSecondary) }}</span>
                                    <span class="gym-list-sub">#{{ m.transactionNumber }} · {{ m.membershipTypeName }} · {{ fmt(m.amount) }} · hasta {{ fecha(m.transactionOn2) }}</span>
                                </span>
                                <span class="gym-badge" :class="fecha(m.transactionOn2) > hoy ? 'is-ok' : 'is-due'">{{ fecha(m.transactionOn2) > hoy ? 'Al día' : 'Toca pago' }}</span>
                            </li>
                        </ul>
                    </div>
                    <div class="gym-alert is-bad" v-if="pagador && moraPagador && moraPagador.hasOverdue" style="margin-top:10px;">
                        <strong>!</strong>
                        <span>El pagador tiene {{ moraPagador.count }} factura(s) vencida(s) por {{ fmt(moraPagador.amount) }} (máx. {{ moraPagador.maxDaysLate }} días de atraso).</span>
                    </div>
                </div>

                <!-- beneficiario -->
                <div class="pv2-card" :class="{'has-error': errores.beneficiario}">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-credit"></i></span> Beneficiario <span class="pv2-req">*</span></p>

                    <label class="gym-switch">
                        <input type="checkbox" v-model="mismoPagador" @change="cambiarMismoPagador">
                        <span>Mismo que el pagador</span>
                    </label>

                    <div v-if="beneficiario" class="gym-person">
                        <div class="gym-avatar">{{ inicial(beneficiario.name) }}</div>
                        <div class="gym-result-body">
                            <span class="gym-result-name">{{ beneficiario.name }}</span>
                            <span class="gym-result-sub">Código: {{ beneficiario.customerNumber || '—' }}</span>
                            <span class="gym-result-sub" v-if="beneficiario.identification || beneficiario.phoneNumber">{{ [beneficiario.identification, beneficiario.phoneNumber].filter(Boolean).join(' · ') }}</span>
                        </div>
                        <button type="button" class="btn btn-default" v-if="!mismoPagador" @click="quitarBeneficiario">Cambiar</button>
                    </div>

                    <div v-else-if="!mismoPagador">
                        <div class="gym-search-row">
                            <div class="gym-search">
                                <i class="icon16 i-search-5 gym-search-ico"></i>
                                <input type="search" class="form-control" autocomplete="off" placeholder="Buscar familiar o socio" v-model="busBeneficiario.q" @input="buscarDiferido('beneficiario')" @keydown.enter.prevent="buscar('beneficiario')">
                            </div>
                            <button type="button" class="btn btn-default" title="Búsqueda avanzada" @click="abrirBusquedaAvanzada('beneficiario')"><i class="icon16 i-search-5"></i></button>
                        </div>
                        <p class="gym-muted" v-if="busBeneficiario.cargando">Buscando…</p>
                        <p class="gym-muted" v-else-if="busBeneficiario.error">{{ busBeneficiario.error }}</p>
                        <p class="gym-muted" v-else-if="busBeneficiario.hecho && busBeneficiario.resultados.length == 0">No se encontraron clientes.</p>
                        <ul class="gym-results" v-if="busBeneficiario.resultados.length > 0">
                            <li v-for="item in busBeneficiario.resultados" :key="'b' + item.entityID">
                                <button type="button" class="gym-result" @click="elegirBeneficiario(item)">
                                    <span class="gym-avatar">{{ inicial(item.name) }}</span>
                                    <span class="gym-result-body">
                                        <span class="gym-result-name">{{ item.name }}</span>
                                        <span class="gym-result-sub">{{ subtitulo(item) }}</span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <p class="gym-muted" v-else>Seleccione primero el pagador.</p>

                    <!-- membresia vigente del beneficiario -->
                    <p class="gym-muted" v-if="estadoBeneficiario.cargando">Consultando membresía…</p>
                    <div v-if="estadoBeneficiario.data && estadoBeneficiario.data.hasMembership" style="margin-top:12px;">
                        <div class="gym-alert is-info">
                            <strong>i</strong>
                            <span>Cambio de plan: ya tiene la membresía #{{ estadoBeneficiario.data.membership.transactionNumber }} ({{ estadoBeneficiario.data.membership.typeName }}). La nueva hereda el pagado hasta <strong>{{ estadoBeneficiario.data.membership.paidUntil || '—' }}</strong> (salvo que indique la fecha de pago) y las membresías anteriores del beneficiario con este pagador quedan ANULADAS.</span>
                        </div>
                        <div class="gym-info">
                            <div class="gym-info-item"><span class="gym-info-label">Estado</span><span class="gym-info-value">{{ estadoBeneficiario.data.status == 'AL_DIA' ? 'Al día' : 'Toca pago' }}</span></div>
                            <div class="gym-info-item"><span class="gym-info-label">Última asistencia</span><span class="gym-info-value">{{ estadoBeneficiario.data.membership.lastVisit || 'Sin registro' }}</span></div>
                            <div class="gym-info-item"><span class="gym-info-label">Paga</span><span class="gym-info-value">{{ estadoBeneficiario.data.payer ? estadoBeneficiario.data.payer.name : '—' }}</span></div>
                            <div class="gym-info-item"><span class="gym-info-label">Monto actual</span><span class="gym-info-value is-num">{{ fmt(estadoBeneficiario.data.membership.amount) }}</span></div>
                        </div>
                    </div>
                    <p class="gym-muted" v-else-if="beneficiario && estadoBeneficiario.data">No tiene membresía vigente: esta será la primera.</p>
                </div>
            </div>

            <!-- columna plan -->
            <div class="col-md-6">
                <!-- clase de membresia (catalogo classID: DEFAULT, GYM, TALLER) -->
                <div class="pv2-card" :class="{'has-error': errores.clase}" v-if="clases.length > 0">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-tag"></i></span> Clase <span class="pv2-req">*</span></p>
                    <div class="gym-types">
                        <button type="button" v-for="(c, i) in clases" :key="'c' + c.catalogItemID" :class="['gym-type', 'gym-color-' + (i % 6), {'is-active': form.classID == c.catalogItemID}]" @click="elegirClase(c)">
                            <span class="gym-type-name">{{ c.display || c.name }}</span>
                        </button>
                    </div>
                </div>

                <!-- tipo de membresia (catalogo periodPay: sequence = dias del periodo) -->
                <div class="pv2-card" :class="{'has-error': errores.tipo}">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-calendar-4"></i></span> Tipo de membresía <span class="pv2-req">*</span></p>
                    <div class="gym-types" v-if="tipos.length > 0">
                        <button type="button" v-for="(t, i) in tipos" :key="'t' + t.catalogItemID" :class="['gym-type', 'gym-color-' + (i % 6), {'is-active': form.periodPay == t.catalogItemID}]" @click="elegirTipo(t)">
                            <span class="gym-type-name">{{ t.display || t.name }}</span>
                            <span class="gym-type-days">{{ t.sequence }} día(s)</span>
                            <span class="gym-type-price" v-if="t.suggestedAmount > 0">{{ fmt(t.suggestedAmount) }}</span>
                        </button>
                    </div>
                    <p class="gym-alert is-warn" v-if="tipos.length == 0">No hay tipos de membresía configurados.</p>
                </div>

                <div class="pv2-card">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Pago</p>
                    <div class="row">
                        <div class="col-xs-12 form-group" :class="{'has-error': errores.monto}">
                            <label class="pv2-label" for="txtAmount">Monto por periodo <span class="pv2-req">*</span></label>
                            <input type="text" id="txtAmount" class="form-control gym-amount" inputmode="decimal" autocomplete="off" placeholder="0.00" v-model="form.montoTexto" @focus="enfocarMonto" @blur="formatearMonto">
                            <span class="pv2-help" v-if="tipoSeleccionado && tipoSeleccionado.itemName">Producto a facturar: {{ tipoSeleccionado.itemName }}</span>
                        </div>
                        <div class="col-xs-12 col-sm-6 form-group">
                            <label class="pv2-label" for="txtCurrencyID">Moneda</label>
                            <select id="txtCurrencyID" class="form-control" v-model="form.currencyID">
                                <option v-for="c in monedas" :key="'c' + c.currencyID" :value="String(c.currencyID)">{{ c.name }}</option>
                            </select>
                        </div>
                        <div class="col-xs-12 col-sm-6 form-group" :class="{'has-error': errores.fecha}">
                            <label class="pv2-label" for="txtDate">Fecha de la membresía <span class="pv2-req">*</span></label>
                            <input type="date" id="txtDate" class="form-control" autocomplete="off" v-model="form.transactionOn">
                        </div>
                        <div class="col-xs-12 col-sm-6 form-group" :class="{'has-error': errores.fechaPago}">
                            <label class="pv2-label" for="txtDate2">Fecha de pago (pagado hasta)</label>
                            <input type="date" id="txtDate2" class="form-control" autocomplete="off" v-model="form.paidUntil">
                            <span class="pv2-help">Vacía: {{ estadoBeneficiario.data && estadoBeneficiario.data.hasMembership ? 'se hereda del plan actual' : 'igual a la fecha de la membresía' }}.</span>
                        </div>
                        <div class="col-xs-12 form-group">
                            <label class="pv2-label" for="txtNote">Nota</label>
                            <textarea id="txtNote" class="form-control" rows="2" autocomplete="off" v-model="form.note" placeholder="Opcional"></textarea>
                        </div>
                    </div>
                    <div class="pv2-total">
                        <span class="pv2-label">Total por periodo</span>
                        <div style="font-size:24px; font-weight:800; text-align:right; color:var(--pv2-accent);">{{ simboloMoneda }} {{ fmt(montoNumero) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- barra inferior (telefono) -->
    <div class="pv2-mbar" v-if="!resultado">
        <div class="pv2-mbar-info">
            <p class="pv2-mbar-label">{{ tipoSeleccionadoNombre || 'Membresía' }}</p>
            <p class="pv2-mbar-total">{{ fmt(montoNumero) }}</p>
        </div>
        <button type="button" class="btn btn-primary" :disabled="guardando" @click="guardar"><i class="icon16 i-checkmark-4"></i> {{ guardando ? 'Guardando…' : 'Guardar' }}</button>
    </div>
</div>
