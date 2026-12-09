<?php
    /**
     * Datos iniciales de la pantalla (los tipos y monedas tambien se recargan con getCatalogs
     * para obtener el monto sugerido de cada tipo).
     */
    $gymTipos = array();
    if (isset($objListMembershipType) && $objListMembershipType) {
        foreach ($objListMembershipType as $objType) {
            if (!$objType)
                continue;
            $gymTipos[] = array(
                "catalogItemID"   => (int)$objType->catalogItemID,
                "name"            => $objType->name,
                "display"         => isset($objType->display) ? $objType->display : $objType->name,
                "sequence"        => isset($objType->sequence) ? (int)$objType->sequence : 0,
                "itemNumber"      => "",
                "itemName"        => "",
                "suggestedAmount" => 0
            );
        }
    }
    //Clases de membresia (catalogo classID: DEFAULT, GYM, TALLER)
    $gymClases = array();
    if (isset($objListMembershipClass) && $objListMembershipClass) {
        foreach ($objListMembershipClass as $objClass) {
            if (!$objClass)
                continue;
            $gymClases[] = array(
                "catalogItemID" => (int)$objClass->catalogItemID,
                "name"          => $objClass->name,
                "display"       => isset($objClass->display) ? $objClass->display : $objClass->name
            );
        }
    }
    $gymMonedas = array();
    if (isset($objListCurrency) && $objListCurrency) {
        foreach ($objListCurrency as $objCur) {
            $gymMonedas[] = array(
                "currencyID" => (int)$objCur->currencyID,
                "name"       => $objCur->name,
                "simbol"     => isset($objCur->simbol) ? $objCur->simbol : ""
            );
        }
    }
    $gymJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
(function () {
    'use strict';

    var URL_BASE         = '<?php echo base_url(); ?>/app_sales_membership/';
    var COMPANY_ID       = <?php echo (int)$companyID; ?>;
    var COMPONENT_CLIENT = <?php echo isset($objComponentCustomer) && $objComponentCustomer ? (int)$objComponentCustomer->componentID : 0; ?>;
    var HOY              = <?php echo json_encode((string)$dateToday, $gymJsonFlags); ?>;
    var TIPOS_INICIALES  = <?php echo json_encode($gymTipos, $gymJsonFlags); ?>;
    var CLASES_INICIALES = <?php echo json_encode($gymClases, $gymJsonFlags); ?>;
    var MONEDAS          = <?php echo json_encode($gymMonedas, $gymJsonFlags); ?>;
    var MONEDA_DEFECTO   = '<?php echo isset($objCurrency) && $objCurrency ? (int)$objCurrency->currencyID : 0; ?>';

    var MENSAJE_SESION = 'El servidor no respondió como se esperaba. Es posible que su sesión haya vencido: recargue la página e inicie sesión.';
    var MENSAJE_RED    = 'Error de conexión con el servidor. Verifique su red e intente de nuevo.';

    /**
     * POST al controlador. Los endpoints leen con getPost, por eso se envia como formulario
     * (no JSON). X-Requested-With hace que el servidor responda JSON.
     * @param {string} metodo Metodo de app_sales_membership.
     * @param {Object} datos  Parametros.
     * @return {Promise<Object>} {error, message, data}; las fallas de red vuelven como error.
     */
    async function llamar(metodo, datos) {
        var cuerpo = new URLSearchParams();
        Object.keys(datos || {}).forEach(function (k) {
            cuerpo.append(k, datos[k] === null || datos[k] === undefined ? '' : datos[k]);
        });

        var res;
        try {
            res = await fetch(URL_BASE + metodo, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
                body: cuerpo.toString(),
                credentials: 'same-origin'
            });
        } catch (ex) {
            console.error(ex);
            return { error: true, message: MENSAJE_RED };
        }

        try {
            return await res.json();
        } catch (ex) {
            //Respuesta no JSON: normalmente la pagina de login por sesion vencida
            console.error(ex);
            return { error: true, message: MENSAJE_SESION };
        }
    }

    function busquedaVacia() {
        return { q: '', resultados: [], cargando: false, hecho: false, error: '', timer: null, secuencia: 0 };
    }

    /**
     * Clase propuesta al abrir la pantalla: la llamada DEFAULT o, si no existe, la primera.
     * @param {Array} clases Catalogo de clases.
     * @return {string} catalogItemID o '' si no hay clases.
     */
    function claseDefecto(clases) {
        if (!clases || clases.length == 0) return '';
        var def = clases.find(function (c) { return String(c.name || '').toUpperCase() === 'DEFAULT'; });
        return String((def || clases[0]).catalogItemID);
    }

    function formularioVacio() {
        return { classID: claseDefecto(CLASES_INICIALES), periodPay: '', montoTexto: '', currencyID: MONEDA_DEFECTO, transactionOn: HOY, paidUntil: '', note: '' };
    }

    Vue.createApp({
        data: function () {
            return {
                hoy:                HOY,
                tipos:              TIPOS_INICIALES,
                clases:             CLASES_INICIALES,
                monedas:            MONEDAS,
                pagador:            null,
                beneficiario:       null,
                mismoPagador:       false,
                busPagador:         busquedaVacia(),
                busBeneficiario:    busquedaVacia(),
                membresiasPagador:  [],
                moraPagador:        null,
                estadoBeneficiario: { cargando: false, data: null },
                form:               formularioVacio(),
                montoSugerido:      0,
                errores:            {},
                guardando:          false,
                resultado:          null
            };
        },

        computed: {
            montoNumero: function () {
                return pv2Num(this.form.montoTexto);
            },
            tipoSeleccionado: function () {
                var id = String(this.form.periodPay);
                return this.tipos.find(function (t) { return String(t.catalogItemID) === id; }) || null;
            },
            tipoSeleccionadoNombre: function () {
                return this.tipoSeleccionado ? (this.tipoSeleccionado.display || this.tipoSeleccionado.name) : '';
            },
            simboloMoneda: function () {
                var id = String(this.form.currencyID);
                var m  = this.monedas.find(function (c) { return String(c.currencyID) === id; });
                return m ? m.simbol : '';
            },
            urlVer: function () {
                if (!this.resultado) return '#';
                return '<?php echo base_url(); ?>/app_sales_membership/edit/companyID/' + COMPANY_ID +
                    '/transactionID/' + this.resultado.transactionID +
                    '/transactionMasterID/' + this.resultado.transactionMasterID;
            }
        },

        methods: {
            /* ---------------- Formato ---------------- */
            fmt: function (valor) { return pv2Fmt(valor); },
            fecha: function (valor) { return valor ? String(valor).substring(0, 10) : ''; },
            inicial: function (nombre) { return nombre ? String(nombre).trim().charAt(0) : '?'; },
            subtitulo: function (item) {
                var partes = [];
                if (item.customerNumber) partes.push(item.customerNumber);
                if (item.identification) partes.push(item.identification);
                if (item.phoneNumber)    partes.push(item.phoneNumber);
                return partes.join(' · ');
            },

            /* ---------------- Busqueda rapida (searchEntity) ---------------- */
            estadoBusqueda: function (quien) {
                return quien === 'pagador' ? this.busPagador : this.busBeneficiario;
            },
            //Espera 300 ms despues de la ultima tecla para no consultar en cada pulsacion
            buscarDiferido: function (quien) {
                var self = this;
                var bus  = this.estadoBusqueda(quien);
                clearTimeout(bus.timer);
                bus.timer = setTimeout(function () { self.buscar(quien); }, 300);
            },
            buscar: async function (quien) {
                var bus   = this.estadoBusqueda(quien);
                var texto = (bus.q || '').trim();
                clearTimeout(bus.timer);

                if (texto.length < 2) {
                    bus.resultados = [];
                    bus.hecho      = false;
                    bus.error      = '';
                    return;
                }

                //La secuencia descarta respuestas viejas que lleguen tarde
                bus.secuencia++;
                var secuencia = bus.secuencia;
                bus.cargando  = true;
                bus.error     = '';
                var json      = await llamar('searchEntity', { q: texto, limit: 15 });
                if (secuencia !== bus.secuencia) return;
                bus.cargando  = false;
                bus.hecho     = true;

                if (json.error === true) { bus.resultados = []; bus.error = json.message; return; }
                if (!json.data || json.data.length == 0) { bus.resultados = []; return; }
                bus.resultados = json.data;
            },
            //Busqueda completa del sistema: ventana emergente en PC, ventana interna en telefono
            abrirBusquedaAvanzada: function (quien) {
                var self = this;
                var url  = '<?php echo base_url(); ?>/core_view/showviewbyname/' + COMPONENT_CLIENT +
                    '/onCompleteGymCustomer/SELECCIONAR_CLIENTES_BILLING/true/empty/false/not_redirect_when_empty';
                pv2OpenSearch(url, 'Buscar cliente', 'onCompleteGymCustomer', function (objResponse) {
                    if (!objResponse || !objResponse[0]) return;
                    var fila = objResponse[0];
                    var item = {
                        entityID:       parseInt(fila[1], 10),
                        customerNumber: fila[2] || '',
                        name:           fila[3] || fila[2] || '',
                        identification: '',
                        phoneNumber:    ''
                    };
                    if (quien === 'pagador') self.elegirPagador(item);
                    else                     self.elegirBeneficiario(item);
                }, 'width=900,height=450');
            },

            /* ---------------- Pagador ---------------- */
            elegirPagador: function (item) {
                this.pagador                = item;
                this.busPagador             = busquedaVacia();
                this.errores.pagador        = false;
                this.cargarMembresiasPagador();
                if (this.mismoPagador) this.elegirBeneficiario(item);
            },
            quitarPagador: function () {
                this.pagador           = null;
                this.membresiasPagador = [];
                this.moraPagador       = null;
                if (this.mismoPagador) this.quitarBeneficiario();
            },
            cargarMembresiasPagador: async function () {
                if (!this.pagador) return;
                var entityID = this.pagador.entityID;
                var json     = await llamar('getMembershipByPayer', { entityID: entityID });
                if (!this.pagador || this.pagador.entityID !== entityID) return;

                if (json.error === true) { fnShowNotification(json.message, 'error'); return; }
                if (!json.data) { this.membresiasPagador = []; this.moraPagador = null; return; }
                this.membresiasPagador = json.data.memberships || [];
                this.moraPagador       = json.data.overdue || null;
                if (json.data.payer && json.data.payer.name && !this.pagador.name) this.pagador.name = json.data.payer.name;
                if (json.data.payer && json.data.payer.customerNumber && !this.pagador.customerNumber) this.pagador.customerNumber = json.data.payer.customerNumber;
            },

            /* ---------------- Beneficiario ---------------- */
            cambiarMismoPagador: function () {
                if (this.mismoPagador) {
                    if (this.pagador) this.elegirBeneficiario(this.pagador);
                } else {
                    this.quitarBeneficiario();
                }
            },
            elegirBeneficiario: function (item) {
                this.beneficiario         = item;
                this.busBeneficiario      = busquedaVacia();
                this.errores.beneficiario = false;
                this.cargarEstadoBeneficiario();
            },
            quitarBeneficiario: function () {
                this.beneficiario       = null;
                this.estadoBeneficiario = { cargando: false, data: null };
            },
            cargarEstadoBeneficiario: async function () {
                if (!this.beneficiario) return;
                var entityID = this.beneficiario.entityID;
                this.estadoBeneficiario = { cargando: true, data: null };
                var json = await llamar('getMembershipByBeneficiary', { entityIDSecondary: entityID });
                if (!this.beneficiario || this.beneficiario.entityID !== entityID) return;

                this.estadoBeneficiario.cargando = false;
                if (json.error === true) { fnShowNotification(json.message, 'error'); return; }
                if (!json.data) return;
                this.estadoBeneficiario.data = json.data;

                //Cambio de plan: proponer la misma moneda que el plan actual
                if (json.data.hasMembership && json.data.membership && json.data.membership.currencyID)
                    this.form.currencyID = String(json.data.membership.currencyID);
            },

            /* ---------------- Clase, tipo y monto ---------------- */
            elegirClase: function (clase) {
                this.form.classID   = String(clase.catalogItemID);
                this.errores.clase  = false;
            },
            elegirTipo: function (tipo) {
                this.form.periodPay = String(tipo.catalogItemID);
                this.aplicarMontoSugerido(tipo);
            },
            //El monto sugerido solo reemplaza el monto si esta vacio o si era el sugerido anterior
            aplicarMontoSugerido: function (tipo) {
                this.errores.tipo = false;
                var actual        = this.montoNumero;
                if (tipo.suggestedAmount > 0 && (actual <= 0 || actual === this.montoSugerido)) {
                    this.form.montoTexto = pv2Fmt(tipo.suggestedAmount);
                    this.montoSugerido   = pv2Num(tipo.suggestedAmount);
                    this.errores.monto   = false;
                }
            },
            //Al editar se muestra el numero sin comas; al salir se formatea 1,000.00
            enfocarMonto: function () {
                if (this.form.montoTexto !== '') this.form.montoTexto = pv2Num(this.form.montoTexto) === 0 ? '' : String(pv2Num(this.form.montoTexto));
            },
            formatearMonto: function () {
                if (String(this.form.montoTexto).trim() === '') return;
                this.form.montoTexto = pv2Fmt(this.form.montoTexto);
            },

            /* ---------------- Guardar ---------------- */
            validar: function () {
                var errores  = {};
                var mensajes = [];
                if (!this.pagador)                 { errores.pagador = true;      mensajes.push('Seleccione el pagador'); }
                if (!this.beneficiario)            { errores.beneficiario = true; mensajes.push('Seleccione el beneficiario'); }
                if (this.clases.length > 0 && !this.form.classID) { errores.clase = true; mensajes.push('Seleccione la clase de membresía'); }
                if (!this.form.periodPay)          { errores.tipo = true;         mensajes.push('Seleccione el tipo de membresía'); }
                if (!(this.montoNumero > 0))       { errores.monto = true;        mensajes.push('El monto debe ser mayor que 0'); }
                if (!/^\d{4}-\d{2}-\d{2}$/.test(this.form.transactionOn || '')) { errores.fecha = true; mensajes.push('Indique la fecha de la membresía'); }
                //Fecha de pago opcional: si se indica no puede ser menor a la fecha de la membresia
                if (this.form.paidUntil && this.form.paidUntil < this.form.transactionOn) { errores.fechaPago = true; mensajes.push('La fecha de pago no puede ser menor a la fecha de la membresía'); }
                this.errores = errores;
                if (mensajes.length > 0) {
                    fnShowNotification(mensajes.join('<br>'), 'error', 10000);
                    return false;
                }
                return true;
            },
            guardar: async function () {
                //Bloqueo anti doble toque
                if (this.guardando) return;
                if (!this.validar()) return;

                this.guardando = true;
                var json = await llamar('saveJson', {
                    entityID:          this.pagador.entityID,
                    entityIDSecondary: this.beneficiario.entityID,
                    classID:           this.form.classID,
                    periodPay:         this.form.periodPay,
                    amount:            pv2Plain(this.montoNumero),
                    currencyID:        this.form.currencyID,
                    transactionOn:     this.form.transactionOn,
                    paidUntil:         this.form.paidUntil || '',
                    note:              this.form.note
                });
                this.guardando = false;

                if (json.error === true) { fnShowNotification(json.message, 'error', 15000); return; }
                if (!json.data || !json.data.transactionMasterID) { fnShowNotification('El servidor no devolvió la membresía guardada.', 'error'); return; }

                this.resultado = json.data;
                fnShowNotification('Membresía registrada', 'success');
                window.scrollTo(0, 0);
            },
            nueva: function () {
                this.pagador            = null;
                this.beneficiario       = null;
                this.mismoPagador       = false;
                this.membresiasPagador  = [];
                this.moraPagador        = null;
                this.estadoBeneficiario = { cargando: false, data: null };
                this.form               = formularioVacio();
                this.form.classID       = claseDefecto(this.clases);
                this.montoSugerido      = 0;
                this.errores            = {};
                this.resultado          = null;
                window.scrollTo(0, 0);
            },

            /* ---------------- Carga inicial ---------------- */
            cargarCatalogos: async function () {
                var json = await llamar('getCatalogs', {});
                if (json.error === true) { console.info('getCatalogs', json.message); return; }
                if (!json.data) return;
                if (json.data.types && json.data.types.length > 0)           this.tipos   = json.data.types;
                if (json.data.classes && json.data.classes.length > 0) {
                    this.clases = json.data.classes;
                    if (!this.form.classID) this.form.classID = claseDefecto(this.clases);
                }
                if (json.data.currencies && json.data.currencies.length > 0) this.monedas = json.data.currencies;
                if (!this.form.currencyID && json.data.currencyDefaultID)     this.form.currencyID = String(json.data.currencyDefaultID);
                if (json.data.today) this.hoy = json.data.today;
            },
            //Cambiar plan: add?entityIDSecondary=X precarga beneficiario y pagador; add?entityID=Y precarga el pagador
            precargarDesdeUrl: async function () {
                var params            = new URLSearchParams(window.location.search);
                var entityIDSecondary = parseInt(params.get('entityIDSecondary') || '0', 10);
                var entityID          = parseInt(params.get('entityID') || '0', 10);

                if (entityIDSecondary > 0) {
                    var json = await llamar('getMembershipByBeneficiary', { entityIDSecondary: entityIDSecondary });
                    if (json.error === true) { fnShowNotification(json.message, 'error'); return; }
                    if (!json.data) return;

                    var d = json.data;
                    if (d.payer && d.payer.entityID) {
                        this.pagador = { entityID: d.payer.entityID, name: d.payer.name, customerNumber: d.payer.customerNumber || '', identification: '', phoneNumber: '' };
                        this.cargarMembresiasPagador();
                    }
                    if (d.beneficiary && d.beneficiary.entityID) {
                        this.beneficiario       = { entityID: d.beneficiary.entityID, name: d.beneficiary.name, customerNumber: d.beneficiary.customerNumber || '', identification: '', phoneNumber: '' };
                        this.mismoPagador       = !!(this.pagador && this.pagador.entityID === this.beneficiario.entityID);
                        this.estadoBeneficiario = { cargando: false, data: d };
                    }
                    if (d.membership && d.membership.currencyID) this.form.currencyID = String(d.membership.currencyID);
                    return;
                }

                if (entityID > 0) {
                    this.pagador = { entityID: entityID, name: '', customerNumber: '', identification: '', phoneNumber: '' };
                    await this.cargarMembresiasPagador();
                    if (!this.pagador.name) this.pagador.name = 'Cliente ' + entityID;
                }
            }
        },

        mounted: function () {
            //Mostrar la pantalla solo cuando Vue ya la armo
            document.getElementById('gymApp').style.visibility = 'visible';
            //Oculta la barra inferior mientras el teclado esta abierto
            pv2BindMobileBar();
            this.cargarCatalogos();
            this.precargarDesdeUrl();
        }
    }).mount('#gymApp');
})();
</script>
