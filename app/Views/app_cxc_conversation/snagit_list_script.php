<script>
const { createApp } = Vue;
const PESTANA_INICIAR = 'LISTA DE CLIENTES PARA CREAR CONVERSACIONES';

createApp({
    data() {
        return {           
            timer: 							null,
			mensaje:						'',
			mostrarAlerta: 					true,			
			intervaloAjax: 					null,
			consultaEnCurso:				false, // hay una consulta del listado pendiente de responder
			numeroConsulta:					0, // identifica la última consulta; las respuestas anteriores se descartan
			sonidoReproducido:				false,
			permisoParaVerTodasLasActivas:	<?php echo $permisoParaVerTodasLasActivas; ?>,
			parametroNoDebeVerFoto:			<?php echo $objParameterCONVERSATION_LIST_CONVERSATION_NOT_PHOTE; ?>,
			parametroNoDebeEscucharSonido:	<?php echo $objParameterCONVERSATION_LIST_CONVERSATION_NOT_BELL; ?>,
			marcarLeido:					false,
			marcarCerrados:					false,
			cerrarAsignadasAMi:				false,
			cerrarPorEstado:				false,
			cerrarEstado:					'',
			cerrarSinInteraccion:			false,
			cerrarDias:						7,
			listaEstadoCliente:				<?php echo json_encode($objListEstadoCliente, JSON_HEX_TAG | JSON_HEX_AMP); ?>,
			totalPorCerrar:					null, // cantidad por confirmar antes de cerrar; null = sin confirmación pendiente
			aplicandoCambios:				false,
			mensajeOpciones:				'',
			temporizadorBusqueda:			null,
			nuevaConversacion:				false,
			activeTab: 						'LISTA DE CONVERSACIONES MIAS', // Por defecto activo
			txtCustomerFind: 				'',
			objListConversation: 			[],
			filtroEstado:					'',
			filtroCategoria:				'',
			filtroSubCategoria:				'',
			filtroAtencion:					'', // '' todas, 'noLeidas' o 'noContestadas'
			conversacionModal:				null, // conversación abierta en la modal
			conversacionCerrar:				null, // conversación por confirmar antes de cerrarla
			cerrandoConversacion:			false,
			errorCierre:					'',
        }
    },

	computed: {
		esPestanaIniciar() {
			return this.activeTab === PESTANA_INICIAR;
		},
		// Texto del tablero cuando no hay tarjetas
		textoListaVacia() {
			if (this.mensaje) 			return this.mensaje;
			if (!this.esPestanaIniciar) return 'No hay conversaciones para mostrar';
			if (!this.txtCustomerFind.trim()) return 'Escriba el teléfono o el nombre del cliente para buscarlo';
			return this.consultaEnCurso || this.temporizadorBusqueda ? 'Buscando...' : 'No se encontraron clientes';
		},
		// Opciones de cierre marcadas, tal como las recibe el servidor
		criteriosCierre() {
			return {
				txtCerrarTodasLasConversaciones:	this.marcarCerrados,
				txtCerrarAsignadasAMi:				this.cerrarAsignadasAMi,
				txtCerrarPorEstado:					this.cerrarPorEstado,
				txtEstado:							this.cerrarEstado,
				txtCerrarSinInteraccion:			this.cerrarSinInteraccion,
				txtDias:							this.cerrarDias
			};
		},
        objListConversationFilter() {
			// Filtros del panel lateral (atención, estado, categoría, subcategoría)
			let lista = this.objListConversation.filter(item =>
				this.fnCumpleAtencion(item, this.filtroAtencion) &&
				(!this.filtroEstado 		|| (item.estado 		|| '') === this.filtroEstado) &&
				(!this.filtroCategoria 		|| (item.categoria 		|| '') === this.filtroCategoria) &&
				(!this.filtroSubCategoria 	|| (item.subCategoria 	|| '') === this.filtroSubCategoria)
			);

			// Búsqueda por texto
			// (en Iniciar el servidor ya devolvió solo las coincidencias)
            if (!this.txtCustomerFind || this.esPestanaIniciar) {
                return lista;
            }

            const texto = this.txtCustomerFind.toLowerCase();
            return lista.filter(item =>
				 ['firstName', 'customerNumber', 'phoneNumber','identification','lastMessage','subCategoria','categoria','estado' ].some(key =>
					item[key]?.toString().toLowerCase().includes(texto)
				)

            );
        },
		// Opciones de los combos: valores distintos de la lista cargada (se conserva el seleccionado aunque ya no venga)
		opcionesEstado() {
			const orden = {};
			this.objListConversation.forEach(item => { orden[item.estado] = this.fnSecuenciaEstado(item); });
			return this.fnOpcionesDistintas('estado', this.filtroEstado)
				.sort((a, b) => (orden[a] ?? Infinity) - (orden[b] ?? Infinity) || a.localeCompare(b));
		},
		/**
		 * Columnas del tablero: una por estado del cliente, ordenadas por sequence.
		 * Dentro de cada columna, primero la última conversación atendida y al final la más antigua.
		 */
		columnasEstado() {
			const columnas = new Map();
			this.objListConversationFilter.forEach(item => {
				const nombre = this.fnTextoEstado(item.estado) || 'SIN ESTADO';
				if (!columnas.has(nombre)) {
					columnas.set(nombre, {
						nombre:			nombre,
						color:			this.fnColorEstado(item.estado, item.estadoColor),
						secuencia:		this.fnTextoEstado(item.estado) ? this.fnSecuenciaEstado(item) : Infinity,
						noLeidos:		0,
						conversaciones:	[]
					});
				}
				const columna = columnas.get(nombre);
				columna.conversaciones.push(item);
				columna.noLeidos += Number(item.messgeConterNotRead) || 0;
			});

			const lista = Array.from(columnas.values());
			lista.forEach(columna => columna.conversaciones.sort((a, b) => this.fnFechaActividad(b) - this.fnFechaActividad(a)));
			return lista.sort((a, b) => a.secuencia === b.secuencia ? a.nombre.localeCompare(b.nombre) : (a.secuencia < b.secuencia ? -1 : 1));
		},
		opcionesCategoria() 	{ return this.fnOpcionesDistintas('categoria', this.filtroCategoria); },
		opcionesSubCategoria() 	{ return this.fnOpcionesDistintas('subCategoria', this.filtroSubCategoria); },
		// Pestañas del panel lateral, con la cantidad de conversaciones de cada una
		opcionesAtencion() {
			return [
				{ valor: '', 				texto: 'Todas' },
				{ valor: 'noLeidas', 		texto: 'No leídas' },
				{ valor: 'noContestadas', 	texto: 'No contestadas' }
			].map(opcion => ({
				...opcion,
				cantidad: this.objListConversation.filter(item => this.fnCumpleAtencion(item, opcion.valor)).length
			}));
		},
		cantidadFiltrosActivos() {
			return [this.filtroAtencion, this.filtroEstado, this.filtroCategoria, this.filtroSubCategoria].filter(v => v !== '').length;
		}
    },

    methods: {
		// Devuelve los valores distintos (no vacíos) de un campo de la lista, ordenados
		fnOpcionesDistintas(campo, seleccionado) {
			const valores = new Set();
			this.objListConversation.forEach(item => {
				if (item[campo]) valores.add(item[campo].toString());
			});
			if (seleccionado) valores.add(seleccionado);
			return Array.from(valores).sort((a, b) => a.localeCompare(b));
		},
		/**
		 * Indica si la conversación pertenece a la pestaña de atención.
		 * @param {object} item conversación de la lista
		 * @param {string} atencion '' (todas), 'noLeidas' o 'noContestadas'
		 * @return {boolean}
		 */
		fnCumpleAtencion(item, atencion) {
			if (atencion === 'noLeidas') 		return Number(item.messgeConterNotRead) > 0;
			if (atencion === 'noContestadas') 	return Number(item.noContestada) === 1;
			return true;
		},
		fnLimpiarFiltros() {
			this.filtroAtencion 	= '';
			this.filtroEstado 		= '';
			this.filtroCategoria 	= '';
			this.filtroSubCategoria = '';
		},
		/**
		 * Texto del estado del cliente, sin espacios sobrantes.
		 * @param {string} estado nombre del estado (tb_workflow_stage.name)
		 * @return {string}
		 */
		fnTextoEstado(estado) {
			return (estado ?? '').toString().trim();
		},
		/**
		 * Color (hex) del estado del cliente.
		 * Se usa el color configurado en tb_workflow_stage.color; si no hay, se deduce del nombre.
		 * Los nombres de estado son por compañía: primero se reconocen palabras comunes
		 * y, si no coincide, se asigna un color fijo según el nombre (el mismo estado
		 * siempre tiene el mismo color).
		 * @param {string} estado nombre del estado
		 * @param {string} colorConfigurado color hex de tb_workflow_stage.color
		 * @return {string} color hex
		 */
		fnColorEstado(estado, colorConfigurado) {
			if (/^#[0-9a-f]{6}$/i.test((colorConfigurado ?? '').trim())) return colorConfigurado.trim();
			const nombre = this.fnTextoEstado(estado).toLowerCase();
			if (nombre.includes('seguimiento')) 																	return '#ff8a00';
			if (nombre.includes('inactiv') || nombre.includes('perdid') || nombre.includes('cancel') || nombre.includes('baja')) 	return '#ff3e1d';
			if (nombre.includes('activ') || nombre.includes('ganad') || nombre.includes('cerrad')) 						return '#56b52a';
			if (nombre.includes('nuev') || nombre.includes('prospect') || nombre.includes('regist')) 					return '#03a9cc';

			// Color fijo por nombre para los demás estados
			const paleta = ['#696cff', '#1aa179', '#e83e8c', '#8592a3', '#a0522d'];
			let hash = 0;
			for (let i = 0; i < nombre.length; i++) hash = (hash * 31 + nombre.charCodeAt(i)) >>> 0;
			return paleta[hash % paleta.length];
		},
		// Borde izquierdo de la tarjeta con el color del estado; los no leídos conservan su borde amarillo
		fnEstiloTarjeta(objConversation) {
			if (objConversation.messgeConterNotRead > 0 || !this.fnTextoEstado(objConversation.estado)) return {};
			return { borderLeftColor: this.fnColorEstado(objConversation.estado, objConversation.estadoColor) };
		},
		// Orden del estado (tb_workflow_stage.sequence); los que no tienen secuencia van después
		fnSecuenciaEstado(objConversation) {
			return Number(objConversation.estadoSequence) || 999999;
		},
		/**
		 * Convierte la última actividad ("2026-12-23 02:15 PM") en un número para ordenar.
		 * @param {object} objConversation conversación de la lista
		 * @return {number} 0 si no tiene fecha
		 */
		fnFechaActividad(objConversation) {
			const p = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{1,2}):(\d{2})(?::\d{2})?\s*(AM|PM)?/i.exec(objConversation.lastActivityOn || '');
			if (!p) return 0;
			let hora = Number(p[4]);
			if (p[6]) hora = (hora % 12) + (p[6].toUpperCase() === 'PM' ? 12 : 0);
			return Date.UTC(p[1], p[2] - 1, p[3], hora, p[5]);
		},
		// Desplaza el tablero hasta la columna del estado (teléfono)
		fnIrAEstado(nombre) {
			const tablero = this.$refs.tablero;
			const columna = Array.from(tablero.querySelectorAll('.conv-columna')).find(c => c.dataset.estado === nombre);
			if (columna) tablero.scrollTo({ left: columna.offsetLeft - tablero.offsetLeft, behavior: 'smooth' });
		},

		// MODAL DE LA CONVERSACIÓN
		fnUrlConversacion(objConversation) {
			return '<?php echo base_url(); ?>/app_cxc_conversation/edit/entityID/' + objConversation.entityID;
		},
		fnAbrirModal(objConversation) {
			if (this.conversacionModal) return;
			this.conversacionModal = objConversation;
			this.fnAjustarAltoModal();
			bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConversacion')).show();
			// Con esto el botón "atrás" del teléfono cierra la modal en vez de salir de la lista
			history.pushState({ modalConversacion: true }, '');
		},
		fnCerrarModal() {
			bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConversacion')).hide();
		},
		fnModalCerrada() {
			this.conversacionModal = null;
			if (history.state && history.state.modalConversacion) history.back();
			// Refrescar: pudo cambiar el estado o los mensajes sin leer
			this.cargarListado();
		},
		// CERRAR UNA CONVERSACIÓN DESDE SU TARJETA
		fnConfirmarCierre(objConversation) {
			if (this.cerrandoConversacion) return;
			this.conversacionCerrar	= objConversation;
			this.errorCierre		= '';
			bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCerrarConversacion')).show();
		},
		// Cierra la conversación confirmada; el servidor también marca sus mensajes como leídos
		async fnCerrarConversacion() {
			if (!this.conversacionCerrar || this.cerrandoConversacion) return;
			this.cerrandoConversacion	= true;
			this.errorCierre			= '';
			try {
				const res	= await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationConversation_Close', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ entityID: this.conversacionCerrar.entityID })
				});
				const json	= await res.json().catch(() => null);
				if (!json || json.success !== true) throw new Error(json?.message || 'No se pudo cerrar la conversación. Intente de nuevo');

				bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCerrarConversacion')).hide();
				this.cargarListado(true);
			} catch (error) {
				this.errorCierre = error.message;
			} finally {
				this.cerrandoConversacion = false;
			}
		},
		fnAjustarAltoModal() {
			// Al abrir el teclado del teléfono, la modal se reduce al área visible
			const vista = window.visualViewport;
			if (!vista || vista.scale > 1.01) return;
			const raiz = document.documentElement;
			raiz.style.setProperty('--modal-alto', vista.height + 'px');
			raiz.style.setProperty('--modal-top', vista.offsetTop + 'px');
		},
		playChatNotification() {
			const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

			const oscillator = audioCtx.createOscillator();
			const gainNode   = audioCtx.createGain();

			oscillator.type = "sine";
			oscillator.frequency.setValueAtTime(880, audioCtx.currentTime);
			oscillator.frequency.exponentialRampToValueAtTime(
				1320,
				audioCtx.currentTime + 0.15
			);

			gainNode.gain.setValueAtTime(0.0001, audioCtx.currentTime);
			gainNode.gain.exponentialRampToValueAtTime(
				0.15,
				audioCtx.currentTime + 0.05
			);
			gainNode.gain.exponentialRampToValueAtTime(
				0.0001,
				audioCtx.currentTime + 0.6
			);

			oscillator.connect(gainNode);
			gainNode.connect(audioCtx.destination);

			oscillator.start();
			oscillator.stop(audioCtx.currentTime + 0.6);
		},
		verificarMensajesNoLeidos(objListConversation)
		{
			const hayNoLeidos = objListConversation.some(
				obj => Number(obj.messgeConterNotRead) > 0
			);

			
			if (hayNoLeidos) {
				// Sonido de mensajes sin leer deshabilitado en el listado de conversaciones
				//this.playChatNotification();
				this.sonidoReproducido = true;
			}

			if (!hayNoLeidos) {
				this.sonidoReproducido = false;
			}
		},
        // TAB 1
		handleClick(tab) {
		  // Iniciar siempre abre en blanco; al salir de ella tampoco se arrastra lo que se buscó
		  if (tab === PESTANA_INICIAR || this.esPestanaIniciar) {
			this.txtCustomerFind 		= '';
			this.objListConversation 	= [];
		  }

		  // Cambiar la pestaña activa
		  this.activeTab = tab;

		  // Ejecutar AJAX según la pestaña
		  if(tab === PESTANA_INICIAR) 
		  {
            this.detenerAjax();
			this.cargarListado(); // sin texto no consulta: deja la pantalla en blanco
			this.$refs.txtBuscar.focus();
		  } 
		  else
		  {
			this.cargarListado(true);
			this.iniciarAjax();
		  }
		},
		// Botón Buscar (o Enter en el campo): vuelve a consultar la pestaña activa; el texto filtra el resultado
		fnBuscar() {
			this.cargarListado(true);
		},
		/**
		 * Búsqueda de clientes mientras se escribe (pestaña Iniciar).
		 * Espera una pausa corta para no consultar en cada tecla.
		 */
		fnBuscarMientrasEscribe() {
			clearTimeout(this.temporizadorBusqueda);
			this.numeroConsulta++; 			// lo que venga de un texto anterior ya no sirve
			this.consultaEnCurso 	= false;
			this.mostrarAlerta 		= false;
			this.temporizadorBusqueda = setTimeout(() => this.cargarListado(), this.txtCustomerFind.trim() ? 300 : 0);
		},
		/**
		 * Envía las acciones del panel de opciones.
		 * @param {object} parametros acciones marcadas
		 * @return {object} respuesta del servidor; lanza error si no fue exitosa
		 */
		async fnEnviarOpciones(parametros) {
			const res 	= await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationConversation_Tools', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(parametros)
			});
			const json 	= await res.json().catch(() => null);
			if (!json || json.success !== true) throw new Error(json?.message || 'No se pudo aplicar. Intente de nuevo');
			return json;
		},
		// Botón Aplicar: si hay que cerrar conversaciones, primero muestra cuántas son y pide confirmar
		async fnAplicarCambiosConversaciones()
		{
			if(this.nuevaConversacion == true )
			{
				offcanvas.hide();
				this.mostrarAlerta = true;
				window.location.href = '<?php echo base_url()."/app_cxc_conversation/edit/entityID/0"; ?>';
				return;
			}
			
			this.mensajeOpciones = '';
			const hayCierre = this.marcarCerrados || this.cerrarAsignadasAMi || this.cerrarPorEstado || this.cerrarSinInteraccion;
			if (!hayCierre && !this.marcarLeido) {
				this.mensajeOpciones = 'Marque al menos una opción';
				return;
			}
			if (!hayCierre) {
				await this.fnEjecutarCambiosConversaciones();
				return;
			}

			const criterios 		= this.criteriosCierre;
			this.aplicandoCambios 	= true;
			try {
				const json = await this.fnEnviarOpciones({ ...criterios, soloContar: true });
				if (criterios !== this.criteriosCierre) return; // cambió las opciones mientras se contaba

				if (json.total > 0) {
					this.totalPorCerrar = json.total;
				} else if (this.marcarLeido) {
					await this.fnEjecutarCambiosConversaciones();
				} else {
					this.mensajeOpciones = 'No hay conversaciones abiertas que cumplan lo marcado';
				}
			} catch (error) {
				this.mensajeOpciones = error.message;
			} finally {
				this.aplicandoCambios = false;
			}
		},
		// Aplica lo marcado y vuelve a cargar la lista
		async fnEjecutarCambiosConversaciones() {
			this.aplicandoCambios 	= true;
			try {
				await this.fnEnviarOpciones({ ...this.criteriosCierre, txtMarcarTodosComoLeido: this.marcarLeido });
				this.fnLimpiarCambiosConversaciones();
				offcanvas.hide();
				this.cargarListado(true);
			} catch (error) {
				this.totalPorCerrar 	= null;
				this.mensajeOpciones 	= error.message;
			} finally {
				this.aplicandoCambios 	= false;
			}
		},
		fnLimpiarCambiosConversaciones(){
			this.marcarLeido 			= false;
			this.marcarCerrados 		= false;
			this.cerrarAsignadasAMi 	= false;
			this.cerrarPorEstado 		= false;
			this.cerrarEstado 			= '';
			this.cerrarSinInteraccion 	= false;
			this.cerrarDias 			= 7;
			this.totalPorCerrar 		= null;
			this.mensajeOpciones 		= '';
		},
		/**
		 * Consulta las conversaciones de la pestaña activa.
		 * @param {boolean} mostrarCargando true cuando la pide el usuario; el refresco automático es silencioso
		 */
        async cargarListado(mostrarCargando = false) {
			clearTimeout(this.temporizadorBusqueda);
			this.temporizadorBusqueda = null;

			// Iniciar sin texto: pantalla en blanco, sin consultar al servidor
			if (this.esPestanaIniciar && !this.txtCustomerFind.trim()) {
				this.numeroConsulta++;
				this.consultaEnCurso 		= false;
				this.mostrarAlerta 			= false;
				this.mensaje 				= '';
				this.objListConversation 	= [];
				return;
			}

			// El refresco automático no se acumula sobre una consulta que aún no responde
			if (!mostrarCargando && this.consultaEnCurso) return;

			const consulta 			= ++this.numeroConsulta;
			this.consultaEnCurso 	= true;
			if (mostrarCargando) this.mostrarAlerta = true;

			try {
				
				const res = await fetch('<?php echo base_url(); ?>/app_cxc_api/getConversationConversation_ByEmployer', {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json'
						},
						body: JSON.stringify({
							entityID: this.activeTab,
							txtBuscar: this.esPestanaIniciar ? this.txtCustomerFind.trim() : ''
						})
				});				
				
				const json 			= await res.json();
				// Respuesta atrasada (el usuario ya cambió de pestaña): se descarta
				if (consulta !== this.numeroConsulta) return;

				// 🔴 CASO 1: success 	= false
				if (json.success === false) {
					this.objListConversation 	= [];
					this.mensaje 				= 'Ocurrió un error al cargar la información';
					return;
				}
				
				
				// 🟡 CASO 2: success = true pero sin datos
				if (json.success === true && (!json.data || json.data.length === 0)) {
					this.objListConversation 	= [];
					this.mensaje 				= '';
					return;
				}
				
				// 🟢 CASO 3: success = true con datos		
				var resultData = json.data.map(item => {
					
					// Procesar identification
					if (item.identification && item.identification.length > 10) {
						item.identification = item.identification.slice(-10);
					}

					// Procesar phoneNumber
					if (item.phoneNumber && item.phoneNumber.length > 10) {
						item.phoneNumber = item.phoneNumber.slice(-10);
					}

					// Quitar "posMeConnect_" del nombre. El texto va completo: la tarjeta lo corta con ... y lo muestra entero al pasar el cursor
					if (item.firstName && typeof item.firstName === 'string') {
						item.firstName = item.firstName.replace(/posMeConnect_/g, '');
					}

					return item;
				});

				
				this.mensaje 				= '';				
				this.objListConversation 	= resultData; 	// 🔥 aquí Vue limpia y vuelve a renderizar 				
				this.verificarMensajesNoLeidos(resultData) 	//this.playChatNotification();
			
			} 
			catch (error) 
			{
                console.error(error);
				if (consulta !== this.numeroConsulta) return;
                this.mensaje 				= 'Error de conexión con el servidor';
                this.objListConversation 	= [];
            }
			finally
			{
				// Con datos, sin datos o con error, el cargando se quita al responder la última consulta
				if (consulta === this.numeroConsulta) {
					this.consultaEnCurso 	= false;
					this.mostrarAlerta 		= false;
				}
			}
			
        },
		iniciarAjax() {
            if (this.intervaloAjax) return;

			var second 	= 10 ;
			var time 	= second * 1000;
            this.cargarListado();
            this.intervaloAjax = setInterval(() => {
                this.cargarListado();
            }, time);
        },
        detenerAjax() {
            if (this.intervaloAjax) {
                clearInterval(this.intervaloAjax);
                this.intervaloAjax = null;
                console.log('AJAX detenido');
            }
        }
    },
    
	watch: {
		// Si cambian las opciones de cierre, la cantidad mostrada ya no vale
		criteriosCierre() {
			this.totalPorCerrar 	= null;
			this.mensajeOpciones 	= '';
		},
        txtCustomerFind(nuevoValor) {
			
			// Iniciar: se busca en el servidor mientras se escribe
			if (this.esPestanaIniciar) {
				this.fnBuscarMientrasEscribe();
				return;
			}
            if (nuevoValor && nuevoValor.length > 0) {
                this.detenerAjax();
            } else {
                this.iniciarAjax();
            }
        }
    },
	
	mounted() {
		
		// Modal de la conversación
		document.getElementById('modalConversacion').addEventListener('hidden.bs.modal', () => this.fnModalCerrada());
		window.addEventListener('popstate', () => { if (this.conversacionModal) this.fnCerrarModal(); });
		if (window.visualViewport) {
			window.visualViewport.addEventListener('resize', this.fnAjustarAltoModal);
			window.visualViewport.addEventListener('scroll', this.fnAjustarAltoModal);
		}

		 // carga inicial
        this.iniciarAjax();

        //wg-// refresco cada 3 segundos
        //wg-this.timer = setInterval(() => {
        //wg-    this.cargarListado();
        //wg-}, 3000);
		
        // una vez montado, hacemos visible la app
        document.getElementById('app').style.visibility = 'visible';
    }
}).mount('#app');
</script>