<?php
    // Sucursales para el modal Editar: el controlador entrega $objListBranchJson como texto JSON [{branchID,name}].
    // Si llegara como arreglo se codifica aquí. Las banderas HEX evitan que un nombre rompa el bloque script.
    $rikFlagsJson = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    if (isset($objListBranchJson) && is_string($objListBranchJson) && trim($objListBranchJson) !== '') {
        $rikDecodificado  = json_decode($objListBranchJson, true);
        $rikSucursalesJson = json_encode(is_array($rikDecodificado) ? $rikDecodificado : array(), $rikFlagsJson);
    } elseif (isset($objListBranchJson) && is_array($objListBranchJson)) {
        $rikSucursalesJson = json_encode($objListBranchJson, $rikFlagsJson);
    } else {
        $rikSucursalesJson = '[]';
    }

    // Compañía de la sesión para armar el enlace a la edición de asistencia
    $rikUsuarioSesion = \Config\Services::session()->get("user");
    $rikCompanyID     = isset($companyID) ? (int)$companyID : ($rikUsuarioSesion ? (int)$rikUsuarioSesion->companyID : 0);
?>
<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
(function () {
    'use strict';

    var URL_BASE         = '<?php echo base_url(); ?>/app_rrhh_iaclock/';
    var URL_ASISTENCIA   = '<?php echo base_url(); ?>/app_rrhh_asistencia/edit/companyID/';
    var COMPANY_ID       = <?php echo $rikCompanyID; ?>;
    var SUCURSALES       = <?php echo $rikSucursalesJson; ?>;
    var HOY              = '<?php echo date('Y-m-d'); ?>';
    var LIMITE_COMANDOS  = 100;
    var LIMITE_MARCAS    = 200;

    var MENSAJE_SESION = 'El servidor no respondió como se esperaba. Es posible que su sesión haya vencido: recargue la página e inicie sesión.';
    var MENSAJE_RED    = 'Error de conexión con el servidor. Verifique su red e intente de nuevo.';
    var MENSAJE_FALLA  = 'No se pudo completar la operación.';

    /* Contadores para descartar respuestas viejas: solo vale la de la última petición de cada lista */
    var secDispositivos = 0;
    var secComandos     = 0;
    var secMarcas       = 0;
    var secEmpleados    = 0;

    /**
     * POST JSON al controlador. Nunca lanza excepción: cualquier falla (red, HTML por sesión
     * vencida, JSON inválido) vuelve como {error:true, message}, así cada llamada solo atiende
     * los casos error / sin datos / con datos.
     *
     * @param {string} metodo Método de app_rrhh_iaclock.
     * @param {Object} datos Cuerpo de la petición.
     * @return {Promise<Object>} Respuesta del servidor.
     */
    async function llamar(metodo, datos) {
        var res;
        try {
            res = await fetch(URL_BASE + metodo, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(datos || {})
            });
        } catch (ex) {
            console.error(ex);
            return { error: true, message: MENSAJE_RED };
        }

        var json;
        try {
            json = await res.json();
        } catch (ex) {
            console.error(ex);
            return { error: true, message: MENSAJE_SESION };
        }

        if (!json || typeof json !== 'object') {
            return { error: true, message: MENSAJE_SESION };
        }
        if (json.error === true) {
            return { error: true, message: json.message || MENSAJE_FALLA };
        }
        if (!res.ok) {
            return { error: true, message: MENSAJE_FALLA };
        }
        return json;
    }

    function escaparHtml(valor) {
        return String(valor === null || valor === undefined ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /* El toast pinta con innerHTML: todo texto se escapa antes de entregarlo */
    function notificar(mensaje, tipo) {
        if (typeof fnShowNotification === 'function') {
            fnShowNotification(escaparHtml(mensaje), tipo);
        }
    }

    function aNumero(valor) {
        var n = Number(valor);
        return isNaN(n) ? 0 : n;
    }

    function aLista(valor) {
        return Array.isArray(valor) ? valor : [];
    }

    /**
     * Pasa una fecha del servidor (yyyy-MM-dd HH:mm:ss) a hora de 12 horas, sin segundos. Se trabaja sobre el
     * texto, sin Date, para que la zona horaria del navegador no mueva la hora.
     *
     * @param {string} valor Fecha y hora en formato de 24 horas.
     * @return {Object} {texto, periodo}; periodo es 'AM', 'PM' o '' si el valor no trae hora.
     */
    function fechaHora12(valor) {
        var texto  = String(valor === null || valor === undefined ? '' : valor);
        var partes = /^(\d{4}-\d{2}-\d{2})[ T](\d{2})(:\d{2})/.exec(texto);
        if (!partes) {
            return { texto: texto || '—', periodo: '' };
        }
        var hora   = parseInt(partes[2], 10);
        var hora12 = hora % 12 === 0 ? 12 : hora % 12;
        return {
            texto:   partes[1] + ' ' + (hora12 < 10 ? '0' : '') + hora12 + partes[3],
            periodo: hora < 12 ? 'AM' : 'PM'
        };
    }

    /* Fecha y hora de las tablas: hora de 12 horas con etiqueta A.M. / P.M. de color y tooltip */
    var ComponenteFecha = {
        props: ['valor'],
        computed: {
            fecha: function () {
                return fechaHora12(this.valor);
            }
        },
        template: '<span class="rik-nowrap">{{ fecha.texto }}'
            + '<template v-if="fecha.periodo"> <span class="rik-periodo" :class="fecha.periodo === \'AM\' ? \'is-am\' : \'is-pm\'"'
            + ' :title="fecha.periodo === \'AM\' ? \'A.M. Mañana\' : \'P.M. Tarde\'">{{ fecha.periodo === \'AM\' ? \'A.M.\' : \'P.M.\' }}</span></template>'
            + '</span>'
    };

    function montar() {
        Vue.createApp({
            template: '#rikTemplate',
            components: { 'rik-fecha': ComponenteFecha },
            data: function () {
                return {
                    seccion:              'dispositivos',
                    LIMITE_COMANDOS:      LIMITE_COMANDOS,
                    LIMITE_MARCAS:        LIMITE_MARCAS,
                    sucursales:           aLista(SUCURSALES),

                    /* Dispositivos */
                    dispositivos:         [],
                    cargandoDispositivos: false,
                    errorDispositivos:    '',

                    /* Modal Editar / Aprobar */
                    formEditar:           { deviceID: null, serialNumber: '', ipAddress: '', firmwareVersion: '', model: '', name: '', branchID: '', isAuthorized: false, isActive: true },
                    editarEsAprobacion:   false,
                    confirmandoBaja:      false,
                    guardandoDispositivo: false,
                    errorEditar:          '',

                    /* Modal Enviar empleados */
                    envioDispositivo:     null,
                    modoEnvio:            'all',
                    textoEmpleado:        '',
                    empleados:            [],
                    empleadosBuscados:    false,
                    buscandoEmpleados:    false,
                    errorEmpleados:       '',
                    seleccionados:        {},
                    incluirHuellas:       false,
                    limpiarUsuarios:      false,
                    enviando:             false,
                    errorEnviar:          '',
                    resultadoEnvio:       null,

                    /* Cola de comandos */
                    filtroComandos:       { deviceID: '', status: '' },
                    comandos:             [],
                    comandosCargados:     false,
                    cargandoComandos:     false,
                    errorComandos:        '',
                    reintentando:         {},

                    /* Últimas marcas */
                    filtroMarcas:         { deviceID: '', dateFrom: HOY, dateTo: HOY },
                    marcas:               [],
                    marcasCargadas:       false,
                    cargandoMarcas:       false,
                    errorMarcas:          '',
                    errorFiltroMarcas:    ''
                };
            },
            computed: {
                totalSeleccionados: function () {
                    return Object.keys(this.seleccionados).length;
                }
            },
            watch: {
                /* Al pasar a Seleccionados se hace una primera búsqueda para no mostrar la lista vacía */
                modoEnvio: function (valor) {
                    if (valor === 'selected' && !this.empleadosBuscados) {
                        this.buscarEmpleados();
                    }
                }
            },
            methods: {
                /* ---------------- Utilidades de presentación ---------------- */
                numero: function (valor) {
                    return aNumero(valor);
                },
                /* Enteros con separador de miles (1,000) */
                entero: function (valor) {
                    return Math.round(aNumero(valor)).toLocaleString('en-US');
                },
                esUno: function (valor) {
                    return aNumero(valor) === 1 || valor === true;
                },
                etiquetaDispositivo: function (disp) {
                    var nombre = disp.name ? disp.name : 'Sin nombre';
                    return nombre + ' (' + (disp.serialNumber || '') + ')';
                },
                textoEstadoComando: function (estado) {
                    var textos = { 0: 'Pendiente', 1: 'Enviado', 2: 'Ejecutado', 3: 'Error' };
                    return textos[aNumero(estado)] || 'Desconocido';
                },
                claseEstadoComando: function (estado) {
                    var clases = { 0: 'is-info', 1: 'is-warn', 2: 'is-ok', 3: 'is-bad' };
                    return clases[aNumero(estado)] || '';
                },
                textoEstadoMarca: function (estado) {
                    var textos = { 0: 'Pendiente', 1: 'Procesada', 2: 'Duplicada', 3: 'Sin empleado', 4: 'Error' };
                    return textos[aNumero(estado)] || 'Desconocido';
                },
                claseEstadoMarca: function (estado) {
                    /* 1 verde, 2 gris, 3 amarillo, 4 rojo, 0 azul (pendiente) */
                    var clases = { 0: 'is-info', 1: 'is-ok', 2: '', 3: 'is-warn', 4: 'is-bad' };
                    return clases[aNumero(estado)] || '';
                },
                /* Estado de marcación ZKTeco (punchStatus) y forma de verificación (verifyType) */
                textoTipoMarca: function (marca) {
                    var estados = { 0: 'Entrada', 1: 'Salida', 2: 'Salida a descanso', 3: 'Regreso de descanso', 4: 'Entrada horas extra', 5: 'Salida horas extra' };
                    var verificacion = { 0: 'Contraseña', 1: 'Huella', 2: 'Tarjeta', 4: 'Tarjeta', 15: 'Rostro' };
                    var texto = (marca.punchStatus !== null && marca.punchStatus !== undefined && marca.punchStatus !== '')
                        ? (estados[aNumero(marca.punchStatus)] || ('Estado ' + marca.punchStatus))
                        : '—';
                    if (marca.verifyType !== null && marca.verifyType !== undefined && marca.verifyType !== '') {
                        texto += ' · ' + (verificacion[aNumero(marca.verifyType)] || ('Verificación ' + marca.verifyType));
                    }
                    return texto;
                },
                /* Enlace a la edición de asistencia (mismo formato que app_rrhh_asistencia/list_script) */
                urlAsistencia: function (marca) {
                    var transactionID       = parseInt(marca.transactionID, 10);
                    var transactionMasterID = parseInt(marca.transactionMasterID, 10);
                    if (!marca.transactionNumber || !(transactionMasterID > 0) || !(transactionID > 0) || !(COMPANY_ID > 0)) {
                        return '';
                    }
                    return URL_ASISTENCIA + COMPANY_ID + '/transactionID/' + transactionID + '/transactionMasterID/' + transactionMasterID;
                },

                /* ---------------- Navegación ---------------- */
                irASeccion: function (seccion) {
                    this.seccion = seccion;
                    /* La primera vez que se abre cada pestaña se consulta; después solo con Refrescar */
                    if (seccion === 'comandos' && !this.comandosCargados && !this.cargandoComandos) {
                        this.cargarComandos();
                    }
                    if (seccion === 'marcas' && !this.marcasCargadas && !this.cargandoMarcas) {
                        this.cargarMarcas();
                    }
                },

                /* ---------------- Dispositivos ---------------- */
                cargarDispositivos: async function () {
                    var mia = ++secDispositivos;
                    this.cargandoDispositivos = true;
                    this.errorDispositivos    = '';
                    var json = await llamar('getDevices', {});
                    if (mia !== secDispositivos) { return; }
                    this.cargandoDispositivos = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorDispositivos = json.message;
                        return;
                    }
                    /* Caso sin datos / con datos */
                    this.dispositivos = aLista(json.data);
                },

                abrirEditar: function (disp, esAprobacion) {
                    /* Si la sucursal del reloj no está en la lista, se obliga a elegir una */
                    var branchID = disp.branchID !== null && disp.branchID !== undefined ? String(disp.branchID) : '';
                    var existe   = this.sucursales.some(function (s) { return String(s.branchID) === branchID; });

                    this.formEditar = {
                        deviceID:        disp.deviceID,
                        serialNumber:    disp.serialNumber || '',
                        ipAddress:       disp.ipAddress || '',
                        firmwareVersion: disp.firmwareVersion || '',
                        model:           disp.model || '',
                        name:            disp.name || '',
                        branchID:        existe ? branchID : '',
                        /* Al aprobar, la casilla Autorizado ya viene marcada */
                        isAuthorized:    esAprobacion ? true : this.esUno(disp.isAuthorized),
                        isActive:        true
                    };
                    this.editarEsAprobacion = esAprobacion;
                    this.confirmandoBaja    = false;
                    this.errorEditar        = '';
                    $('#rikModalEditar').modal('show');
                },
                cerrarEditar: function () {
                    if (this.guardandoDispositivo) { return; }
                    $('#rikModalEditar').modal('hide');
                },
                /* Valida el formulario; si se desmarcó Activo pide confirmación antes de guardar */
                guardarDispositivo: function () {
                    if (this.guardandoDispositivo) { return; }
                    var errores = [];
                    if (String(this.formEditar.name || '').trim() === '') { errores.push('Escriba el nombre del reloj.'); }
                    if (this.formEditar.branchID === '')                  { errores.push('Seleccione la sucursal.'); }
                    if (errores.length > 0) {
                        this.errorEditar = errores.join(' ');
                        return;
                    }
                    this.errorEditar = '';
                    if (!this.formEditar.isActive) {
                        this.confirmandoBaja = true;
                        return;
                    }
                    this.enviarGuardarDispositivo();
                },
                enviarGuardarDispositivo: async function () {
                    this.guardandoDispositivo = true;
                    this.errorEditar          = '';
                    var json = await llamar('saveDevice', {
                        deviceID:     this.formEditar.deviceID,
                        name:         String(this.formEditar.name).trim(),
                        branchID:     parseInt(this.formEditar.branchID, 10),
                        isAuthorized: this.formEditar.isAuthorized ? 1 : 0,
                        isActive:     this.formEditar.isActive ? 1 : 0
                    });
                    this.guardandoDispositivo = false;

                    /* Caso error: el mensaje queda visible dentro del modal */
                    if (json.error === true) {
                        this.errorEditar = json.message;
                        return;
                    }
                    notificar(this.formEditar.isActive ? 'Reloj guardado.' : 'Reloj dado de baja.', 'success');
                    $('#rikModalEditar').modal('hide');
                    this.cargarDispositivos();
                },

                /* ---------------- Enviar empleados ---------------- */
                abrirEnviar: function (disp) {
                    if (!this.esUno(disp.isAuthorized)) { return; }
                    secEmpleados++;
                    this.envioDispositivo  = disp;
                    this.modoEnvio         = 'all';
                    this.textoEmpleado     = '';
                    this.empleados         = [];
                    this.empleadosBuscados = false;
                    this.buscandoEmpleados = false;
                    this.errorEmpleados    = '';
                    this.seleccionados     = {};
                    this.incluirHuellas    = false;
                    this.limpiarUsuarios   = false;
                    this.errorEnviar       = '';
                    this.resultadoEnvio    = null;
                    $('#rikModalEnviar').modal('show');
                },
                cerrarEnviar: function () {
                    if (this.enviando) { return; }
                    $('#rikModalEnviar').modal('hide');
                },
                buscarEmpleados: async function () {
                    if (!this.envioDispositivo) { return; }
                    var mia = ++secEmpleados;
                    this.buscandoEmpleados = true;
                    this.errorEmpleados    = '';
                    var json = await llamar('getEmployees', {
                        search:   String(this.textoEmpleado || '').trim(),
                        deviceID: this.envioDispositivo.deviceID
                    });
                    if (mia !== secEmpleados) { return; }
                    this.buscandoEmpleados = false;
                    this.empleadosBuscados = true;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorEmpleados = json.message;
                        this.empleados      = [];
                        return;
                    }
                    /* Caso sin datos / con datos (la selección previa se conserva entre búsquedas) */
                    this.empleados = aLista(json.data);
                },
                alternarEmpleado: function (emp, marcado) {
                    var copia = Object.assign({}, this.seleccionados);
                    if (marcado) { copia[emp.employeeID] = true; } else { delete copia[emp.employeeID]; }
                    this.seleccionados = copia;
                },
                marcarVisibles: function () {
                    var copia = Object.assign({}, this.seleccionados);
                    this.empleados.forEach(function (emp) { copia[emp.employeeID] = true; });
                    this.seleccionados = copia;
                },
                limpiarSeleccion: function () {
                    this.seleccionados = {};
                },
                enviarEmpleados: async function () {
                    if (this.enviando || !this.envioDispositivo || this.resultadoEnvio) { return; }
                    /* En modo Seleccionados debe haber al menos uno marcado */
                    if (this.modoEnvio === 'selected' && this.totalSeleccionados === 0) {
                        this.errorEnviar = 'Marque al menos un empleado para enviar.';
                        return;
                    }
                    var ids = this.modoEnvio === 'selected'
                        ? Object.keys(this.seleccionados).map(function (id) { return parseInt(id, 10); })
                        : [];

                    this.enviando    = true;
                    this.errorEnviar = '';
                    var json = await llamar('sendEmployees', {
                        deviceID:            this.envioDispositivo.deviceID,
                        mode:                this.modoEnvio,
                        employeeIDs:         ids,
                        includeFingerprints: this.incluirHuellas,
                        clearUsers:          this.limpiarUsuarios
                    });
                    this.enviando = false;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorEnviar = json.message;
                        return;
                    }
                    /* Caso con datos: se muestra el resumen dentro del modal */
                    var datos = (json.data && typeof json.data === 'object') ? json.data : {};
                    this.resultadoEnvio = {
                        commandsQueued:   aNumero(datos.commandsQueued),
                        employeesSent:    aNumero(datos.employeesSent),
                        employeesSkipped: aLista(datos.employeesSkipped)
                    };
                },

                /* ---------------- Cola de comandos ---------------- */
                cargarComandos: async function () {
                    var mia = ++secComandos;
                    this.cargandoComandos = true;
                    this.errorComandos    = '';
                    var json = await llamar('getCommands', {
                        deviceID: this.filtroComandos.deviceID === '' ? '' : parseInt(this.filtroComandos.deviceID, 10),
                        status:   this.filtroComandos.status === '' ? '' : parseInt(this.filtroComandos.status, 10),
                        limit:    LIMITE_COMANDOS
                    });
                    if (mia !== secComandos) { return; }
                    this.cargandoComandos = false;
                    this.comandosCargados = true;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorComandos = json.message;
                        this.comandos      = [];
                        return;
                    }
                    /* Caso sin datos / con datos */
                    this.comandos = aLista(json.data);
                },
                reintentarComando: async function (cmd) {
                    var id = cmd.commandID;
                    if (this.reintentando[id] === true) { return; }
                    this.reintentando = Object.assign({}, this.reintentando, { [id]: true });
                    var json = await llamar('retryCommand', { commandID: id });
                    var copia = Object.assign({}, this.reintentando);
                    delete copia[id];
                    this.reintentando = copia;

                    /* Caso error */
                    if (json.error === true) {
                        notificar(json.message, 'error');
                        return;
                    }
                    notificar('El comando volvió a la cola.', 'success');
                    this.cargarComandos();
                },

                /* ---------------- Últimas marcas ---------------- */
                cargarMarcas: async function () {
                    /* Validación del rango de fechas */
                    var desde = this.filtroMarcas.dateFrom;
                    var hasta = this.filtroMarcas.dateTo;
                    if (!desde || !hasta) {
                        this.errorFiltroMarcas = 'Indique las fechas Desde y Hasta.';
                        return;
                    }
                    if (desde > hasta) {
                        this.errorFiltroMarcas = 'La fecha Desde no puede ser posterior a la fecha Hasta.';
                        return;
                    }
                    this.errorFiltroMarcas = '';

                    var mia = ++secMarcas;
                    this.cargandoMarcas = true;
                    this.errorMarcas    = '';
                    var json = await llamar('getPunches', {
                        deviceID: this.filtroMarcas.deviceID === '' ? '' : parseInt(this.filtroMarcas.deviceID, 10),
                        dateFrom: desde,
                        dateTo:   hasta,
                        limit:    LIMITE_MARCAS
                    });
                    if (mia !== secMarcas) { return; }
                    this.cargandoMarcas = false;
                    this.marcasCargadas = true;

                    /* Caso error */
                    if (json.error === true) {
                        this.errorMarcas = json.message;
                        this.marcas      = [];
                        return;
                    }
                    /* Caso sin datos / con datos */
                    this.marcas = aLista(json.data);
                }
            },
            mounted: function () {
                document.getElementById('app').style.visibility = 'visible';
                var self = this;
                /* Si el modal se cierra con Esc, se limpian sus mensajes */
                $('#rikModalEditar').on('hidden.bs.modal', function () {
                    self.errorEditar     = '';
                    self.confirmandoBaja = false;
                });
                $('#rikModalEnviar').on('hidden.bs.modal', function () {
                    secEmpleados++;
                    /* Tras un envío los contadores de comandos pendientes cambiaron */
                    var huboEnvio       = self.resultadoEnvio !== null;
                    self.errorEnviar    = '';
                    self.resultadoEnvio = null;
                    if (huboEnvio) { self.cargarDispositivos(); }
                });
                this.cargarDispositivos();
            }
        }).mount('#app');
    }

    /* Después del $(function) de theme-genyx/js/app.js, que ya aplicó Uniform a los controles existentes */
    $(function () {
        if (typeof Vue === 'undefined') {
            var contenedor = document.getElementById('app');
            contenedor.style.visibility = 'visible';
            contenedor.textContent = 'No se pudo cargar la pantalla. Verifique su conexión a internet y recargue la página.';
            return;
        }
        montar();
    });
}());
</script>
