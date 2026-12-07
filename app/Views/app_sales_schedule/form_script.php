<?php
    /**
     * Logica comun del formulario de cronograma (news / edit).
     * $schMode lo define news_script / edit_script. En edit los IDs llegan del controlador
     * ($companyID, $transactionID, $transactionMasterID) o se leen de la URL.
     */
    $schMode             = isset($schMode) ? $schMode : "news";
    $schCompanyID        = isset($companyID) ? (int)$companyID : 0;
    $schTransactionID    = isset($transactionID) ? (int)$transactionID : 0;
    $schTransactionMaster = isset($transactionMasterID) ? (int)$transactionMasterID : 0;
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

    var MODO = '<?php echo $schMode == "edit" ? "edit" : "news"; ?>';

    //Lee un valor de la URL con formato /clave/valor (edit/companyID/2/transactionID/..)
    function segmentoUrl(clave) {
        var partes = window.location.pathname.split('/');
        var i      = partes.indexOf(clave);
        return i >= 0 && partes[i + 1] !== undefined ? decodeURIComponent(partes[i + 1]) : '';
    }

    var COMPANY_ID            = <?php echo $schCompanyID; ?> || parseInt(segmentoUrl('companyID') || '0', 10);
    var TRANSACTION_ID        = <?php echo $schTransactionID; ?> || parseInt(segmentoUrl('transactionID') || '0', 10);
    var TRANSACTION_MASTER_ID = MODO === 'edit' ? (<?php echo $schTransactionMaster; ?> || parseInt(segmentoUrl('transactionMasterID') || '0', 10)) : 0;

    var DIAS_SEMANA = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    //Largos maximos (columnas de tb_transaction_master / tb_transaction_master_detail segun contrato)
    var MAX = { title: 250, objective: 1000, process: 1000, description: 4000, comment: 3500,
                lineObjective: 250, lineTasks: 500, lineComment: 800, lineResult: 250 };

    function formularioVacio() {
        return {
            transactionMasterID: 0,
            transactionID:       TRANSACTION_ID,
            transactionNumber:   '',
            statusID:            '',
            statusName:          '',
            transactionOn:       SCH.hoy(),
            title:               '',
            objective:           '',
            process:             '',
            description:         '',
            comment:             '',
            areaID:              '',
            classID:             '',
            priorityID:          '',
            isTemplate:          false,
            editable:            null
        };
    }

    /**
     * Convierte una linea del servidor (detailJson / getSchedule / getTemplate) al modelo de la vista.
     * @param {Object}  d         Linea del servidor.
     * @param {boolean} nuevoUid  true = genera un uid nuevo (plantillas).
     * @return {Object}
     */
    function lineaDesdeServidor(d, nuevoUid) {
        var productos = Array.isArray(d.products) ? d.products : [];
        return {
            uid:       nuevoUid || !d.uid ? SCH.uid() : String(d.uid),
            date:      d.date ? String(d.date).substring(0, 10) : SCH.hoy(),
            time:      d.time ? String(d.time).substring(0, 5) : '08:00',
            objective: d.objective || '',
            tasks:     d.tasks || '',
            comment:   d.comment || '',
            result:    d.result || '',
            statusID:  d.statusID ? String(d.statusID) : '',
            error:     false,
            products:  productos.map(function (p) {
                return {
                    itemID:       parseInt(p.itemID, 10) || 0,
                    itemNumber:   p.itemNumber || '',
                    itemName:     p.itemName || '',
                    quantity:     pv2Num(p.quantity),
                    quantityText: pv2Fmt(p.quantity),
                    error:        false
                };
            }).filter(function (p) { return p.itemID > 0; })
        };
    }

    function copiaLinea(l) {
        return JSON.parse(JSON.stringify(l));
    }

    Vue.createApp({
        data: function () {
            return {
                modo:            MODO,
                lbl:             SCH.etiquetas(),
                cargando:        false,
                errorCarga:      '',
                tipos:           [],
                clasificaciones: [],
                prioridades:     [],
                estadosLinea:    [],
                estados:         [],
                tiposEntidad:    ['CLIENTE', 'EMPLEADO', 'PROVEEDOR', 'ACTIVO'],
                componentIDs:    {},
                filasPopup:      10,
                hoyTexto:        SCH.hoy(),
                ahoraTexto:      SCH.ahora(),
                form:            formularioVacio(),
                entidad:         { type: 'CLIENTE', id: 0, code: '', name: '' },
                lineas:          [],
                errores:         {},
                guardando:       false,
                vista:           'lista',
                calMes:          SCH.hoy().substring(0, 7),
                calDia:          '',
                diasSemana:      DIAS_SEMANA,
                filtro:          { q: '', estado: '', desde: '', hasta: '' },
                editor:          null,
                plantillas:      { abierto: false, q: '', lista: [], cargando: false, error: '', aplicando: false, timer: null, secuencia: 0 },
                reloj:           null
            };
        },

        computed: {
            esEdicion: function () { return this.modo === 'edit'; },
            /**
             * En edicion se respeta el indicador editable del servidor; si no viene,
             * FINALIZADO se considera no editable (el servidor valida de todas formas).
             */
            editable: function () {
                if (this.cargando || this.errorCarga) return false;
                if (!this.esEdicion) return true;
                if (this.form.editable === true || this.form.editable === false) return this.form.editable;
                return SCH.mayus(this.form.statusName) !== 'FINALIZADO';
            },
            //Lineas con su estado visual (VENCIDO si PENDIENTE y fecha/hora < ahora), ordenadas por fecha y hora
            lineasCalculadas: function () {
                var self = this;
                return this.lineas.map(function (l) {
                    //Copia superficial: no se escribe estado visual en la linea original
                    var nombre = SCH.nombreDe(self.estadosLinea, l.statusID);
                    return Object.assign({}, l, { visual: SCH.estadoVisual(nombre, l.date + ' ' + l.time, self.ahoraTexto) });
                }).sort(function (a, b) {
                    var x = a.date + ' ' + a.time;
                    var y = b.date + ' ' + b.time;
                    return x < y ? -1 : (x > y ? 1 : 0);
                });
            },
            //Filtros de texto, estado y rango (sin el dia del calendario)
            lineasFiltradas: function () {
                var f     = this.filtro;
                var texto = (f.q || '').trim().toLowerCase();
                return this.lineasCalculadas.filter(function (l) {
                    if (f.estado && l.visual !== f.estado) return false;
                    if (f.desde && l.date < f.desde) return false;
                    if (f.hasta && l.date > f.hasta) return false;
                    if (texto) {
                        var bolsa = [l.objective, l.tasks, l.comment, l.result].concat(l.products.map(function (p) { return p.itemName; })).join(' ').toLowerCase();
                        if (bolsa.indexOf(texto) < 0) return false;
                    }
                    return true;
                });
            },
            lineasVisibles: function () {
                var self = this;
                if (this.vista === 'calendario') {
                    return this.lineasFiltradas.filter(function (l) {
                        return self.calDia ? l.date === self.calDia : l.date.substring(0, 7) === self.calMes;
                    });
                }
                return this.lineasFiltradas;
            },
            //Estados para el filtro: los del catalogo mas VENCIDO (estado visual)
            estadosFiltro: function () {
                var lista = this.estadosLinea.map(function (s) { return SCH.mayus(s.name); });
                if (lista.indexOf('VENCIDO') < 0) lista.push('VENCIDO');
                return lista;
            },
            //Celdas del mes (semanas de lunes a domingo)
            celdasCalendario: function () {
                var primero = SCH.aFecha(this.calMes + '-01');
                if (!primero) return [];
                var inicio  = new Date(primero.getTime());
                inicio.setDate(1 - ((primero.getDay() + 6) % 7));
                var ultimo  = new Date(primero.getFullYear(), primero.getMonth() + 1, 0);
                var fin     = new Date(ultimo.getTime());
                fin.setDate(ultimo.getDate() + (6 - ((ultimo.getDay() + 6) % 7)));

                var porDia = {};
                this.lineasFiltradas.forEach(function (l) {
                    (porDia[l.date] = porDia[l.date] || []).push(l);
                });

                var celdas = [];
                for (var d = new Date(inicio.getTime()); d <= fin; d.setDate(d.getDate() + 1)) {
                    var fecha = SCH.fmtFecha(d);
                    celdas.push({ fecha: fecha, dia: d.getDate(), enMes: d.getMonth() === primero.getMonth(), lineas: porDia[fecha] || [] });
                }
                return celdas;
            },
            hayDatos: function () {
                var f = this.form;
                return !!((f.title || '').trim() || (f.objective || '').trim() || (f.process || '').trim() ||
                    (f.description || '').trim() || (f.comment || '').trim() || this.lineas.length > 0);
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
            nombreMes:       function (m) { return SCH.nombreMes(m); },

            /* ---------------- Entidad ---------------- */
            elegirTipoEntidad: function (tipo) {
                if (this.entidad.type === tipo) return;
                //Cambiar el tipo invalida la entidad elegida
                this.entidad        = { type: tipo, id: 0, code: '', name: '' };
                this.errores.entity = false;
            },
            buscarEntidad: function () {
                var self = this;
                SCH.buscarEntidad(this.entidad.type, this.componentIDs, this.filasPopup, function (item) {
                    self.entidad        = item;
                    self.errores.entity = false;
                });
            },
            verExpediente: function () {
                if (!(this.entidad.id > 0)) return;
                window.location = SCH.URL_BASE + 'record/entityType/' + encodeURIComponent(this.entidad.type) + '/entityID/' + this.entidad.id;
            },

            /* ---------------- Tipo ---------------- */
            elegirTipo: function (t) {
                this.form.areaID    = t.id;
                this.errores.areaID = false;
            },

            /* ---------------- Calendario ---------------- */
            moverMes: function (delta) {
                this.calMes = SCH.sumarMeses(this.calMes + '-01', delta).substring(0, 7);
                this.calDia = '';
            },
            //Tocar un dia filtra la agenda a ese dia; tocarlo otra vez quita el filtro
            elegirDia: function (fecha) {
                this.calDia = this.calDia === fecha ? '' : fecha;
                if (fecha.substring(0, 7) !== this.calMes) this.calMes = fecha.substring(0, 7);
            },

            /* ---------------- Lineas de agenda ---------------- */
            estadoPendienteID: function () {
                var p = this.estadosLinea.find(function (s) { return SCH.mayus(s.name) === 'PENDIENTE'; });
                return p ? p.id : (this.estadosLinea[0] ? this.estadosLinea[0].id : '');
            },
            abrirEditor: function (linea, nueva) {
                this.editor = { linea: linea, nueva: nueva, errores: {} };
                SCH.bloquearFondo(true);
            },
            nuevaLinea: function () {
                //Fecha propuesta: el dia elegido en el calendario o hoy
                var fecha = this.vista === 'calendario' && this.calDia ? this.calDia : this.hoyTexto;
                this.abrirEditor({ uid: SCH.uid(), date: fecha, time: '08:00', objective: '', tasks: '', comment: '', result: '', statusID: this.estadoPendienteID(), error: false, products: [] }, true);
            },
            editarLinea: function (l) {
                this.abrirEditor(copiaLinea(l), false);
            },
            duplicarLinea: function (l) {
                var copia      = copiaLinea(l);
                copia.uid      = SCH.uid();
                copia.statusID = this.estadoPendienteID();
                copia.result   = '';
                this.abrirEditor(copia, true);
            },
            eliminarLinea: function (l) {
                var self = this;
                fnShowConfirm('Confirmar..', '¿Eliminar la actividad del ' + SCH.fechaCorta(l.date) + ' ' + l.time + '?', function () {
                    self.lineas = self.lineas.filter(function (x) { return x.uid !== l.uid; });
                });
            },
            cerrarEditor: function () {
                this.editor = null;
                SCH.bloquearFondo(false);
            },
            /**
             * Valida una linea. Devuelve los mensajes y marca los campos con error.
             * @param {Object} l       Linea.
             * @param {Object} errores Objeto donde se marcan los campos.
             * @return {Array<string>}
             */
            validarLinea: function (l, errores) {
                var m = [];
                if (!SCH.esFecha(l.date))  { errores.date = true;     m.push('Indique la fecha de la actividad'); }
                if (!SCH.esHora(l.time))   { errores.time = true;     m.push('Indique la hora de la actividad (HH:MM)'); }
                if (!l.statusID)           { errores.statusID = true; m.push('Seleccione el estado de la actividad'); }
                if (!(l.objective || '').trim() && !(l.tasks || '').trim()) { errores.objective = true; m.push('Indique el ' + this.lbl.labelObjective.toLowerCase() + ' o las ' + this.lbl.labelTasks.toLowerCase()); }
                if ((l.objective || '').length > MAX.lineObjective) { errores.objective = true; m.push(this.lbl.labelObjective + ': máximo ' + MAX.lineObjective + ' caracteres'); }
                if ((l.tasks || '').length > MAX.lineTasks)         { errores.tasks = true;     m.push(this.lbl.labelTasks + ': máximo ' + MAX.lineTasks + ' caracteres'); }
                if ((l.comment || '').length > MAX.lineComment)     { errores.comment = true;   m.push('Comentarios: máximo ' + MAX.lineComment + ' caracteres'); }
                if ((l.result || '').length > MAX.lineResult)       { errores.result = true;    m.push(this.lbl.labelResult + ': máximo ' + MAX.lineResult + ' caracteres'); }
                var malas = 0;
                l.products.forEach(function (p) {
                    p.quantity = pv2Num(p.quantityText);
                    p.error    = !(p.quantity > 0);
                    if (p.error) malas++;
                });
                if (malas > 0) m.push('La cantidad de cada producto debe ser mayor que 0');
                return m;
            },
            aceptarLinea: function () {
                var errores = {};
                var m       = this.validarLinea(this.editor.linea, errores);
                this.editor.errores = errores;
                if (m.length > 0) { fnShowNotification(m.join('<br>'), 'error', 10000); return; }

                var linea   = this.editor.linea;
                linea.error = false;
                var i       = this.lineas.findIndex(function (x) { return x.uid === linea.uid; });
                if (i >= 0) this.lineas.splice(i, 1, linea);
                else        this.lineas.push(linea);
                this.errores.lines = false;
                this.cerrarEditor();
            },

            /* ---------------- Productos de la linea ---------------- */
            agregarProductos: function () {
                var linea = this.editor ? this.editor.linea : null;
                if (!linea) return;
                SCH.buscarProductos(this.componentIDs, this.filasPopup, function (lista) {
                    //El popup devuelve todas las filas marcadas: se agregan las que no esten ya en la linea
                    var repetidos = 0;
                    lista.forEach(function (it) {
                        if (linea.products.some(function (p) { return p.itemID === it.itemID; })) { repetidos++; return; }
                        linea.products.push({ itemID: it.itemID, itemNumber: it.itemNumber, itemName: it.itemName, quantity: 1, quantityText: pv2Fmt(1), error: false });
                    });
                    if (repetidos > 0) fnShowNotification(repetidos + ' producto(s) ya estaban en la actividad', 'warning');
                });
            },
            quitarProducto: function (k) {
                this.editor.linea.products.splice(k, 1);
            },
            //Al editar se muestra el numero sin comas; al salir se formatea 1,000.00
            enfocarCantidad: function (p) {
                var n = pv2Num(p.quantityText);
                p.quantityText = n === 0 ? '' : String(n);
            },
            formatearCantidad: function (p) {
                p.quantity     = pv2Num(p.quantityText);
                p.quantityText = String(p.quantityText).trim() === '' ? '' : pv2Fmt(p.quantity);
                p.error        = !(p.quantity > 0);
            },

            /* ---------------- Plantillas ---------------- */
            abrirPlantillas: function () {
                this.plantillas.abierto = true;
                this.plantillas.q       = '';
                SCH.bloquearFondo(true);
                this.buscarPlantillas();
            },
            cerrarPlantillas: function () {
                this.plantillas.abierto = false;
                SCH.bloquearFondo(false);
            },
            buscarPlantillasDiferido: function () {
                var self = this;
                clearTimeout(this.plantillas.timer);
                this.plantillas.timer = setTimeout(function () { self.buscarPlantillas(); }, 300);
            },
            buscarPlantillas: async function () {
                var pl = this.plantillas;
                clearTimeout(pl.timer);
                //La secuencia descarta respuestas viejas que lleguen tarde
                pl.secuencia++;
                var secuencia = pl.secuencia;
                pl.cargando   = true;
                pl.error      = '';
                var json      = await SCH.llamar('getTemplates', { q: (pl.q || '').trim() });
                if (secuencia !== pl.secuencia) return;
                pl.cargando   = false;

                if (json.error === true) { pl.lista = []; pl.error = json.message; return; }
                if (!json.data || json.data.length == 0) { pl.lista = []; return; }
                //No se ofrece la misma plantilla que se esta editando
                var actual = this.form.transactionMasterID;
                pl.lista   = json.data.filter(function (t) { return parseInt(t.transactionMasterID, 10) !== actual; });
            },
            elegirPlantilla: function (t) {
                var self = this;
                if (this.hayDatos) {
                    fnShowConfirm('Confirmar..', 'Se reemplazarán los textos, el tipo y la agenda actual con la plantilla “' + (t.title || t.transactionNumber) + '”. ¿Desea continuar?', function () {
                        self.aplicarPlantilla(t);
                    });
                    return;
                }
                this.aplicarPlantilla(t);
            },
            aplicarPlantilla: async function (t) {
                this.plantillas.aplicando = true;
                var json = await SCH.llamar('getTemplate', { transactionMasterID: t.transactionMasterID });
                this.plantillas.aplicando = false;

                if (json.error === true) { fnShowNotification(json.message, 'error', 10000); return; }
                if (!json.data || !json.data.header) { fnShowNotification('La plantilla no tiene datos.', 'error'); return; }

                var h = json.data.header;
                this.form.title       = h.title || '';
                this.form.objective   = h.objective || '';
                this.form.process     = h.process || '';
                this.form.description = h.description || '';
                this.form.comment     = h.comment || '';
                this.form.areaID      = h.areaID ? String(h.areaID) : this.form.areaID;
                this.form.classID     = h.classID ? String(h.classID) : '';
                this.form.priorityID  = h.priorityID ? String(h.priorityID) : '';
                //Uids nuevos para que las lineas no se confundan con las de la plantilla
                this.lineas           = (json.data.detail || []).map(function (d) { return lineaDesdeServidor(d, true); });
                this.errores          = {};
                this.cerrarPlantillas();
                fnShowNotification('Plantilla cargada: revise las fechas de la agenda antes de guardar', 'success');
            },

            /* ---------------- Imprimir ---------------- */
            imprimir: function () {
                if (!(this.form.transactionMasterID > 0)) return;
                window.open(SCH.URL_BASE + 'viewRegisterFormatoA4/companyID/' + COMPANY_ID +
                    '/transactionID/' + (this.form.transactionID || TRANSACTION_ID) +
                    '/transactionMasterID/' + this.form.transactionMasterID, '_blank');
            },

            /* ---------------- Guardar ---------------- */
            validar: function () {
                var e = {};
                var m = [];
                var f = this.form;
                if (!(f.title || '').trim())                          { e.title = true;         m.push('Indique el ' + this.lbl.labelTitle.toLowerCase()); }
                if ((f.title || '').length > MAX.title)               { e.title = true;         m.push(this.lbl.labelTitle + ': máximo ' + MAX.title + ' caracteres'); }
                if (!SCH.esFecha(f.transactionOn))                    { e.transactionOn = true; m.push('Indique la fecha'); }
                if (!f.statusID)                                      { e.statusID = true;      m.push('Seleccione el estado'); }
                if (this.tiposEntidad.indexOf(this.entidad.type) < 0) { e.entity = true;        m.push('Seleccione el tipo de ' + this.lbl.labelEntity.toLowerCase()); }
                else if (!(this.entidad.id > 0))                      { e.entity = true;        m.push('Seleccione ' + SCH.etiquetaEntidad(this.entidad.type).toLowerCase()); }
                if (!f.areaID)                                        { e.areaID = true;        m.push('Seleccione el ' + this.lbl.labelType.toLowerCase()); }
                if ((f.objective || '').length > MAX.objective)       { e.objective = true;     m.push(this.lbl.labelObjective + ': máximo ' + MAX.objective + ' caracteres'); }
                if ((f.process || '').length > MAX.process)           { e.process = true;       m.push(this.lbl.labelProcess + ': máximo ' + MAX.process + ' caracteres'); }
                if ((f.description || '').length > MAX.description)   { e.description = true;   m.push(this.lbl.labelDescription + ': máximo ' + MAX.description + ' caracteres'); }
                if ((f.comment || '').length > MAX.comment)           { e.comment = true;       m.push(this.lbl.labelComment + ': máximo ' + MAX.comment + ' caracteres'); }

                //Cada linea de la agenda (las plantillas pueden traer datos incompletos)
                var self   = this;
                var malas  = 0;
                this.lineas.forEach(function (l) {
                    var errLinea = self.validarLinea(l, {});
                    l.error      = errLinea.length > 0;
                    if (l.error) malas++;
                });
                if (malas > 0) { e.lines = true; m.push(malas + ' actividad(es) de la agenda tienen datos incompletos (marcadas en rojo)'); }

                this.errores = e;
                if (m.length > 0) {
                    fnShowNotification(m.join('<br>'), 'error', 12000);
                    return false;
                }
                return true;
            },
            //Detalle en el formato de saveJson (cantidades sin comas)
            detalleJson: function () {
                return JSON.stringify(this.lineasCalculadas.map(function (l) {
                    return {
                        uid:       l.uid,
                        date:      l.date,
                        time:      l.time,
                        objective: l.objective || '',
                        tasks:     l.tasks || '',
                        comment:   l.comment || '',
                        result:    l.result || '',
                        statusID:  parseInt(l.statusID, 10) || 0,
                        products:  l.products.map(function (p) {
                            return { itemID: p.itemID, itemName: p.itemName, quantity: pv2Plain(p.quantityText) };
                        })
                    };
                }));
            },
            guardar: async function () {
                //Bloqueo anti doble clic
                if (this.guardando || !this.editable) return;
                if (!this.validar()) return;

                this.guardando = true;
                var f    = this.form;
                var json = await SCH.llamar('saveJson', {
                    transactionMasterID: f.transactionMasterID || 0,
                    statusID:            f.statusID,
                    transactionOn:       f.transactionOn,
                    title:               (f.title || '').trim(),
                    objective:           f.objective || '',
                    process:             f.process || '',
                    entityType:          this.entidad.type,
                    entityID:            this.entidad.id,
                    entityName:          this.entidad.name,
                    description:         f.description || '',
                    comment:             f.comment || '',
                    areaID:              f.areaID,
                    classID:             f.classID || 0,
                    priorityID:          f.priorityID || 0,
                    isTemplate:          f.isTemplate ? 1 : 0,
                    detailJson:          this.detalleJson()
                });

                if (json.error === true) { this.guardando = false; fnShowNotification(json.message, 'error', 15000); return; }
                if (!json.data || !json.data.transactionMasterID) { this.guardando = false; fnShowNotification('El servidor no devolvió el registro guardado.', 'error'); return; }

                fnShowNotification(this.lbl.scheduleTitle + ' #' + (json.data.transactionNumber || '') + ' guardado', 'success');

                //Nuevo: se abre en modo edicion (queda bloqueado guardando hasta que cambie la pagina)
                if (!this.esEdicion) {
                    window.location = SCH.URL_BASE + 'edit/companyID/' + COMPANY_ID +
                        '/transactionID/' + json.data.transactionID +
                        '/transactionMasterID/' + json.data.transactionMasterID;
                    return;
                }

                //Edicion: recargar estados siguientes y datos guardados
                this.guardando = false;
                await this.cargarCatalogos();
                await this.cargarCronograma();
            },

            /* ---------------- Carga inicial ---------------- */
            cargarCatalogos: async function () {
                var json = await SCH.llamar('getCatalogs', this.esEdicion ? { transactionMasterID: TRANSACTION_MASTER_ID } : {});
                if (json.error === true) { this.errorCarga = json.message; return false; }
                if (!json.data) { this.errorCarga = 'No se recibieron los catálogos.'; return false; }

                var d = json.data;
                this.tipos           = SCH.normalizar(d.types);
                this.clasificaciones = SCH.normalizar(d.classifications);
                this.prioridades     = SCH.normalizar(d.priorities);
                this.estadosLinea    = SCH.normalizar(d.lineStatuses);
                this.estados         = SCH.normalizar(d.statuses);
                if (Array.isArray(d.entityTypes) && d.entityTypes.length > 0) this.tiposEntidad = d.entityTypes.map(function (t) { return String(t); });
                this.componentIDs    = d.componentIDs || {};
                this.filasPopup      = parseInt(d.itemPopupRows, 10) || 10;
                if (d.labels) this.lbl = SCH.etiquetas(d.labels);
                if (d.now) SCH.fijarAhora(d.now);
                this.hoyTexto        = d.today || SCH.hoy();
                this.ahoraTexto      = SCH.ahora();

                //Nuevo: estado inicial y fecha de hoy
                if (!this.esEdicion) {
                    if (!this.form.statusID && this.estados.length > 0) this.form.statusID = this.estados[0].id;
                    this.form.transactionOn = this.hoyTexto;
                    this.calMes             = this.hoyTexto.substring(0, 7);
                }
                return true;
            },
            cargarCronograma: async function () {
                if (!(TRANSACTION_MASTER_ID > 0)) { this.errorCarga = 'No se indicó el registro a consultar.'; return; }
                var json = await SCH.llamar('getSchedule', { transactionMasterID: TRANSACTION_MASTER_ID });
                if (json.error === true) { this.errorCarga = json.message; return; }
                if (!json.data || !json.data.header) { this.errorCarga = 'No se encontró el registro.'; return; }

                var h = json.data.header;
                this.form = {
                    transactionMasterID: TRANSACTION_MASTER_ID,
                    transactionID:       parseInt(h.transactionID, 10) || TRANSACTION_ID,
                    transactionNumber:   h.transactionNumber || '',
                    statusID:            h.statusID ? String(h.statusID) : '',
                    statusName:          h.statusName || '',
                    transactionOn:       h.transactionOn ? String(h.transactionOn).substring(0, 10) : this.hoyTexto,
                    title:               h.title || '',
                    objective:           h.objective || '',
                    process:             h.process || '',
                    description:         h.description || '',
                    comment:             h.comment || '',
                    areaID:              h.areaID ? String(h.areaID) : '',
                    classID:             h.classID && String(h.classID) !== '0' ? String(h.classID) : '',
                    priorityID:          h.priorityID && String(h.priorityID) !== '0' ? String(h.priorityID) : '',
                    isTemplate:          String(h.isTemplate) === '1' || h.isTemplate === true,
                    editable:            h.editable === undefined || h.editable === null ? null : (h.editable === true || String(h.editable) === '1')
                };
                this.entidad = {
                    type: h.entityType || 'CLIENTE',
                    id:   parseInt(h.entityID, 10) || 0,
                    code: h.entityCode || '',
                    name: h.entityName || ''
                };

                //El estado actual debe aparecer en el combo aunque no este entre los siguientes
                var actual = this.form.statusID;
                if (actual && !this.estados.some(function (s) { return s.id === actual; }))
                    this.estados.unshift({ id: actual, name: this.form.statusName || ('Estado ' + actual) });

                this.lineas = (json.data.detail || []).map(function (d) { return lineaDesdeServidor(d, false); });

                //Calendario: mes de la proxima actividad pendiente o el de hoy
                var hoy       = this.hoyTexto;
                var proxima   = this.lineas.map(function (l) { return l.date; }).filter(function (f) { return f >= hoy; }).sort()[0];
                this.calMes   = (proxima || hoy).substring(0, 7);
            }
        },

        mounted: async function () {
            var self = this;
            //Mostrar la pantalla solo cuando Vue ya la armo
            document.getElementById('schApp').style.visibility = 'visible';
            //Oculta la barra inferior mientras el teclado esta abierto
            pv2BindMobileBar();
            //Actualiza "ahora" cada minuto para que VENCIDO se recalcule
            this.reloj = setInterval(function () { self.ahoraTexto = SCH.ahora(); self.hoyTexto = SCH.hoy(); }, 60000);
            //Esc cierra la ventana abierta
            document.addEventListener('keydown', function (ev) {
                if (ev.key !== 'Escape') return;
                if (self.editor) self.cerrarEditor();
                else if (self.plantillas.abierto) self.cerrarPlantillas();
            });

            this.cargando = true;
            var ok = await this.cargarCatalogos();
            if (ok && this.esEdicion) await this.cargarCronograma();
            this.cargando = false;
        }
    }).mount('#schApp');
})();
</script>
