<?php
    /**
     * Expediente: carga con getCatalogs + getRecord. Si llega entityType/entityID (por $dataView o URL)
     * se abre directo.
     */
    $schCompanyID     = isset($companyID) ? (int)$companyID : 0;
    $schTransactionID = isset($transactionID) ? (int)$transactionID : 0;
    $schEntityType    = isset($entityType) ? strtoupper((string)$entityType) : "";
    $schEntityID      = isset($entityID) ? (int)$entityID : 0;
    $schJsonFlagsRec  = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<?php echo view('app_sales_schedule/schedule_common', array("labels" => isset($labels) ? $labels : array())); ?>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
(function () {
    'use strict';

    //Lee un valor de la URL con formato /clave/valor (record/entityType/CLIENTE/entityID/15)
    function segmentoUrl(clave) {
        var partes = window.location.pathname.split('/');
        var i      = partes.indexOf(clave);
        return i >= 0 && partes[i + 1] !== undefined ? decodeURIComponent(partes[i + 1]) : '';
    }

    var COMPANY_ID     = <?php echo $schCompanyID; ?>;
    var TRANSACTION_ID = <?php echo $schTransactionID; ?>;
    var ENTITY_TYPE    = (<?php echo json_encode($schEntityType, $schJsonFlagsRec); ?> || segmentoUrl('entityType') || '').toUpperCase();
    var ENTITY_ID      = <?php echo $schEntityID; ?> || parseInt(segmentoUrl('entityID') || '0', 10);

    Vue.createApp({
        data: function () {
            var hoy = SCH.hoy();
            return {
                lbl:            SCH.etiquetas(),
                tipos:          [],
                estadosLinea:   [],
                tiposEntidad:   ['CLIENTE', 'EMPLEADO', 'PROVEEDOR', 'ACTIVO'],
                componentIDs:   {},
                filasPopup:     10,
                errorCatalogos: '',
                entidad:        { type: 'CLIENTE', id: 0, code: '', name: '' },
                //Periodo por defecto: ultimos 12 meses
                filtro:         { q: '', areaID: '', estado: '', desde: SCH.sumarMeses(hoy, -12), hasta: hoy },
                pestana:        'timeline',
                cargando:       false,
                errorCarga:     '',
                datos:          null,
                secuencia:      0,
                ahoraTexto:     SCH.ahora()
            };
        },

        computed: {
            resumen: function () {
                var s = (this.datos && this.datos.summary) || {};
                return {
                    schedules:  parseInt(s.schedules, 10) || 0,
                    inProgress: parseInt(s.inProgress, 10) || 0,
                    finished:   parseInt(s.finished, 10) || 0,
                    delivered:  parseInt(s.delivered, 10) || 0,
                    pending:    parseInt(s.pending, 10) || 0,
                    expired:    parseInt(s.expired, 10) || 0,
                    lastDate:   s.lastDate || '',
                    nextDate:   s.nextDate || ''
                };
            },
            estadosFiltro: function () {
                var lista = this.estadosLinea.map(function (s) { return SCH.mayus(s.name); });
                ['PENDIENTE', 'ENTREGADO', 'VENCIDO'].forEach(function (e) { if (lista.indexOf(e) < 0) lista.push(e); });
                return lista;
            },
            hayFiltroLocal: function () {
                return !!((this.filtro.q || '').trim() || this.filtro.areaID || this.filtro.estado);
            },
            timelineFiltrada: function () {
                return this.filtrar(this.datos ? this.datos.timeline : []);
            },
            resultadosFiltrados: function () {
                var fuente = this.datos ? (this.datos.results || []) : [];
                return this.filtrar(fuente).filter(function (r) { return String(r.result || '').trim() !== ''; });
            },
            //Sin filtros locales se usa el total del servidor; con filtros se suma desde la linea de tiempo filtrada
            productosFiltrados: function () {
                if (!this.datos) return [];
                if (!this.hayFiltroLocal && Array.isArray(this.datos.products)) {
                    return this.datos.products.slice().sort(function (a, b) { return pv2Num(b.quantity) - pv2Num(a.quantity); });
                }
                var acumulado = {};
                this.timelineFiltrada.forEach(function (a) {
                    (a.products || []).forEach(function (p) {
                        var clave = p.itemID ? 'i' + p.itemID : 'n' + p.itemName;
                        if (!acumulado[clave]) acumulado[clave] = { itemID: p.itemID || 0, itemName: p.itemName || '', quantity: 0 };
                        acumulado[clave].quantity += pv2Num(p.quantity);
                    });
                });
                return Object.keys(acumulado).map(function (k) { return acumulado[k]; })
                    .sort(function (a, b) { return b.quantity - a.quantity; });
            }
        },

        methods: {
            /* ---------------- Formato ---------------- */
            fmt:             function (v) { return pv2Fmt(v); },
            claseEstado:     function (n) { return SCH.claseEstado(n); },
            etiquetaEntidad: function (t) { return SCH.etiquetaEntidad(t); },
            inicial:         function (n) { return SCH.inicial(n); },
            fechaCorta:      function (f) { return SCH.fechaCorta(f); },
            diaMes:          function (f) { return SCH.diaMes(f); },
            mesCorto:        function (f) { return SCH.mesCorto(f); },
            //Color del punto de la linea de tiempo segun la posicion del Tipo en el catalogo
            colorTipo: function (areaID) {
                var s = String(areaID || '');
                var i = this.tipos.findIndex(function (t) { return t.id === s; });
                return i >= 0 ? 'sch-color-' + (i % 6) : '';
            },

            /**
             * Agrega el estado visual y aplica los filtros locales (texto, Tipo, estado).
             * @param {Array} lista timeline o results del servidor.
             * @return {Array}
             */
            filtrar: function (lista) {
                var self  = this;
                var f     = this.filtro;
                var texto = (f.q || '').trim().toLowerCase();
                return (lista || []).map(function (a) {
                    //statusVisual viene del servidor; si falta se replica la regla VENCIDO
                    var visual = a.statusVisual ? SCH.mayus(a.statusVisual) : SCH.estadoVisual(a.statusName, String(a.date || '').substring(0, 10) + ' ' + String(a.time || '00:00').substring(0, 5), self.ahoraTexto);
                    return Object.assign({}, a, { date: String(a.date || '').substring(0, 10), time: String(a.time || '').substring(0, 5), visual: visual });
                }).filter(function (a) {
                    if (f.areaID && String(a.areaID) !== f.areaID) return false;
                    if (f.estado && a.visual !== f.estado) return false;
                    if (texto) {
                        var bolsa = [a.transactionNumber, a.title, a.typeName, a.objective, a.tasks, a.comment, a.result]
                            .concat((a.products || []).map(function (p) { return p.itemName; })).join(' ').toLowerCase();
                        if (bolsa.indexOf(texto) < 0) return false;
                    }
                    return true;
                });
            },

            /* ---------------- Entidad ---------------- */
            elegirTipoEntidad: function (tipo) {
                if (this.entidad.type === tipo) return;
                this.entidad = { type: tipo, id: 0, code: '', name: '' };
                this.datos   = null;
            },
            buscarEntidad: function () {
                var self = this;
                SCH.buscarEntidad(this.entidad.type, this.componentIDs, this.filasPopup, function (item) {
                    self.entidad = item;
                    self.cargar();
                });
            },

            /* ---------------- Periodo ---------------- */
            cambiarPeriodo: function () {
                if (!SCH.esFecha(this.filtro.desde) || !SCH.esFecha(this.filtro.hasta)) { fnShowNotification('Indique el período completo', 'error'); return; }
                if (this.filtro.desde > this.filtro.hasta) { fnShowNotification('La fecha inicial no puede ser mayor que la final', 'error'); return; }
                this.cargar();
            },

            /* ---------------- Carga ---------------- */
            cargarCatalogos: async function () {
                var json = await SCH.llamar('getCatalogs', {});
                if (json.error === true) { this.errorCatalogos = json.message; return; }
                if (!json.data) { this.errorCatalogos = 'No se recibieron los catálogos.'; return; }

                var d = json.data;
                this.tipos        = SCH.normalizar(d.types);
                this.estadosLinea = SCH.normalizar(d.lineStatuses);
                if (Array.isArray(d.entityTypes) && d.entityTypes.length > 0) this.tiposEntidad = d.entityTypes.map(function (t) { return String(t); });
                this.componentIDs = d.componentIDs || {};
                this.filasPopup   = parseInt(d.itemPopupRows, 10) || 10;
                if (d.labels) this.lbl = SCH.etiquetas(d.labels);
                if (d.now) SCH.fijarAhora(d.now);
                this.ahoraTexto   = SCH.ahora();
                //Periodo por defecto con la fecha del servidor
                if (d.today && SCH.esFecha(d.today)) {
                    this.filtro.hasta = d.today;
                    this.filtro.desde = SCH.sumarMeses(d.today, -12);
                }
            },
            cargar: async function () {
                if (!(this.entidad.id > 0)) return;
                //La secuencia descarta respuestas viejas (cambio rapido de entidad o periodo)
                this.secuencia++;
                var secuencia   = this.secuencia;
                this.cargando   = true;
                this.errorCarga = '';
                var json = await SCH.llamar('getRecord', {
                    entityType: this.entidad.type,
                    entityID:   this.entidad.id,
                    dateStart:  this.filtro.desde,
                    dateEnd:    this.filtro.hasta
                });
                if (secuencia !== this.secuencia) return;
                this.cargando = false;

                if (json.error === true) { this.datos = null; this.errorCarga = json.message; return; }
                if (!json.data) { this.datos = { summary: {}, timeline: [], results: [], products: [] }; return; }

                var d = json.data;
                this.datos = {
                    summary:  d.summary || {},
                    timeline: Array.isArray(d.timeline) ? d.timeline : [],
                    results:  Array.isArray(d.results) ? d.results : [],
                    products: Array.isArray(d.products) ? d.products : []
                };
                if (d.entity && d.entity.name) this.entidad.name = d.entity.name;
            },

            /* ---------------- Acciones ---------------- */
            /**
             * Abre el cronograma de la actividad. Si no se conoce el transactionID se resuelve
             * por numero con searchTransactionMaster.
             */
            abrirCronograma: async function (a) {
                var transactionID = parseInt(a.transactionID, 10) || TRANSACTION_ID;
                var companyID     = COMPANY_ID;
                if (transactionID > 0 && companyID > 0) {
                    window.location = SCH.URL_BASE + 'edit/companyID/' + companyID + '/transactionID/' + transactionID + '/transactionMasterID/' + a.transactionMasterID;
                    return;
                }
                fnWaitOpen();
                var json = await SCH.llamar('searchTransactionMaster', { transactionNumber: a.transactionNumber });
                fnWaitClose();
                if (json.error === true || !json.transactionMasterID) { fnShowNotification(json.message || 'No se pudo abrir el registro', 'error'); return; }
                window.location = SCH.URL_BASE + 'edit/companyID/' + json.companyID + '/transactionID/' + json.transactionID + '/transactionMasterID/' + json.transactionMasterID;
            },
            imprimir: function () {
                window.print();
            }
        },

        mounted: async function () {
            //Mostrar la pantalla solo cuando Vue ya la armo
            document.getElementById('schRecordApp').style.visibility = 'visible';
            await this.cargarCatalogos();

            //Entidad indicada por URL: se abre directo
            if (ENTITY_TYPE && ENTITY_ID > 0 && this.tiposEntidad.indexOf(ENTITY_TYPE) >= 0) {
                this.entidad = { type: ENTITY_TYPE, id: ENTITY_ID, code: '', name: SCH.etiquetaEntidad(ENTITY_TYPE) + ' ' + ENTITY_ID };
                await this.cargar();
            }
        }
    }).mount('#schRecordApp');
})();
</script>
