<script>
const { createApp } = Vue;

createApp({
    data() {
        return {
            tab: 						1,
			message: 					'',
            timer: 						null,
			entityID:					<?php echo $entityID; ?> ,
			guardando: 					false,			
			mostrarAlerta: 				false,
			mostrarWaite:				true,
			error:						false,
			modalImageSrc: 				'',
			modalImageZoom: 			1,
			// Miniaturas por notificationID: url ya descargada o 'error' (queda el botón)
			miniaturas:					{},
			cargandoMiniatura:			false,
			audioUrl:					'',
			videoUrl:					'',
			// Archivos por enviar: [{ id, file, preview }] del chat y del panel "Enviar Mensaje"
			archivosChat:				[],
			archivosPanel:				[],
			progresoEnvio:				'',
			sonidoReproducido:			false,
			parametroNoDebeVerFoto:			<?php echo $objParameterCONVERSATION_LIST_CONVERSATION_NOT_PHOTE; ?>,
			parametroNoDebeEscucharSonido:	<?php echo $objParameterCONVERSATION_LIST_CONVERSATION_NOT_BELL; ?>,
			unreadCount:				0,

			// Paneles laterales: en PC (o conversación nueva) el del cliente inicia abierto
			panelCliente:				window.innerWidth >= 1200 || <?php echo (int)$entityID; ?> === 0,
			panelMensaje:				false,
			verColaboradores:			false,
			verDetalleIA:				false,
			timerAlerta:				null,

			// Agente de IA de WhatsApp (tarjeta "Agente IA")
			conversationAI:				null,
			accionIA:					'',
			procesandoIA:				false,

			// Eliminar mensaje de la conversación
			mensajeEliminar:			null,
			eliminandoMensaje:			false,

			// Variables para paginación de mensajes
			currentPage:				1,
			messagesPerPage:			50,
			totalMessages:				0,
			loadingMore:				false,
			allMessagesLoaded:			false,
			isInitialLoad:				true,
			
			//Tab 1 - Nuevas variables para envío desde tab 1
			txtTab1Message:				'',
			
			// Variables para grabación de audio
			isRecording:				false,
			mediaRecorder:				null,
			audioChunks:				[],
			txtTab1AudioBlob:			null,
			recordingTime:				0,
			recordingInterval:			null,
			
			//Tab 1
			objListNotification: 		[],
			// Filtro del historial: 'todos' o 'internos' (solo notas internas)
			filtroMensajes:				'todos',
			
			//Tab 2 
			txtTab2ListEmployer:		[],
			txtTab2CustomerName:		'',
			txtTab2CustomerPhone:		'',
			txtTab2ListEmployerAsigned: [],
			txtTab2WorkflowStageID:		205,
			txtTab2ListWorkflowStage:	[
				{ workflowStageID: 205, name: 'Mantener', 	clase: 'mantener', 	icono: 'bx-message-rounded-dots' },
				{ workflowStageID: 206, name: 'Finalizar', 	clase: 'finalizar', icono: 'bx-check-circle' }
			],
			txtTab2CategoryID:			'',
			txtTab2StatusID:			'',
			txtTab2SubCategoryID:		'',
			txtTab2ListCategoryID:		[],
			txtTab2ListSubCategoryID:	[],
			txtTab2ListWorkflowStageCustomer: [],
			txtTab2Budget:				'',
			txtTab2Location:			'',
			txtTab2Reference1:			'',
			txtTab2AllowWhatsappCollection: false,
			
			//Tab 3
			txtTab3CustomerPhone:		'',
			txtTab3CustomerMessage:		'',
			txtTab3IsInternalMessage:	false	
			
			
        }
    },
    computed: {
		// Inicial del cliente para el avatar del encabezado
		inicialCliente() {
			return (this.txtTab2CustomerName || '?').trim().charAt(0).toUpperCase() || '?';
		},
		// Hay algo escrito o adjunto en la caja de mensaje
		hayBorrador() {
			return !!(this.txtTab1Message || this.archivosChat.length || this.txtTab1AudioBlob);
		},
		// Historial que se muestra según el filtro elegido (no altera la lista cargada)
		objListNotificationFiltrada() {
			if (this.filtroMensajes === 'internos') {
				return this.objListNotification.filter(m => m.summary === 'mensaje interno');
			}
			return this.objListNotification;
		}
    },
    watch: {
		// Mensajes nuevos, antiguos o cambio de filtro: cargar las miniaturas que falten
		objListNotificationFiltrada() {
			this.$nextTick(() => this.fnCargarMiniaturas());
		},
		// La caja de mensaje crece con el texto (hasta el máximo definido en el CSS)
		txtTab1Message() {
			this.$nextTick(() => {
				const caja = this.$refs.txtTab1Message;
				if (!caja) return;
				caja.style.height = 'auto';
				caja.style.height = (caja.scrollHeight + 2) + 'px';
			});
		},
		// Los avisos de éxito se cierran solos; los de error los cierra el usuario
		mostrarAlerta(visible) {
			clearTimeout(this.timerAlerta);
			if (visible) {
				this.timerAlerta = setTimeout(() => {
					if (!this.error) this.mostrarAlerta = false;
				}, 4000);
			}
		}
    },
    methods: {
		// PANELES LATERALES
		fnAlternarPanelCliente() {
			this.panelMensaje = false;
			this.panelCliente = !this.panelCliente;
		},
		fnAbrirPanelMensaje() {
			// En teléfono y tablet solo se muestra un panel a la vez
			if (window.innerWidth < 1200) this.panelCliente = false;
			this.panelMensaje = !this.panelMensaje;
		},
		fnCerrarPaneles() {
			this.panelMensaje = false;
			// En PC el panel del cliente es fijo: solo lo cierra su botón
			if (window.innerWidth < 1200) this.panelCliente = false;
		},
		fnTeclaEscape(event) {
			// Con un modal abierto, Escape solo cierra el modal
			if (event.key === 'Escape' && !document.querySelector('.modal.show')) this.fnCerrarPaneles();
		},
		fnAjustarAltoVisible() {
			// Al abrir el teclado del teléfono, el chat se reduce al área visible
			const vista = window.visualViewport;
			if (!vista || vista.scale > 1.01) return;
			const raiz = document.documentElement;
			raiz.style.setProperty('--conv-alto', vista.height + 'px');
			raiz.style.setProperty('--conv-top', vista.offsetTop + 'px');
		},
        // TAB 1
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
		verificarMensajesNoLeidos(objListNotification)
		{
			const hayNoLeidos = objListNotification.some(
				obj => Number(obj.isRead) == 0 
			);
	
			
			if (hayNoLeidos && this.sonidoReproducido == false) {
				// Sonido de mensajes sin leer deshabilitado en la conversación
				//this.playChatNotification();
				this.sonidoReproducido = true;
			}

			if (!hayNoLeidos) {
				this.sonidoReproducido = false;
			}
		},
        async cargarListado(loadMore = false, showLoading = true) {
			try {
				// Si estamos cargando más, no mostrar el indicador principal
				if (!loadMore && showLoading) {
					this.mostrarWaite = true;
				} else if (loadMore) {
					this.loadingMore = true;
				}
				
				const res = await fetch('<?php echo base_url(); ?>/app_cxc_api/getConversationNotification_ByCustomer', {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json'
						},
						body: JSON.stringify({
							entityID: this.entityID,
							// El refresco (no loadMore) siempre pide la página 1 (mensajes recientes);
							// solo "cargar más" usa la página actual
							page: loadMore ? this.currentPage : 1,
							limit: this.messagesPerPage
						})
				});				
				const json 			= await res.json();
				this.mostrarWaite	= false;
				this.loadingMore	= false;

				// Estado del agente de IA: solo viene en la primera página
				if (!loadMore && json.success === true) {
					this.conversationAI = json.conversationAI || null;
				}

				// 🔴 CASO 1: success 	= false
				if (json.success === false) {
					if (!loadMore) {
						this.objListNotification = [];
					}
					this.mensaje = 'Ocurrió un error al cargar la información';
					return;
				}
				
				// 🟡 CASO 2: success = true pero sin datos
				if (json.success === true && (!json.data || json.data.length === 0)) {
					if (!loadMore) {
						this.objListNotification = [];
						this.mensaje = 'No hay datos disponibles';
					} else {
						// No hay mensajes más antiguos: regresar a la última página con datos
						this.allMessagesLoaded = true;
						this.currentPage = Math.max(1, this.currentPage - 1);
					}
					return;
				}
				
				// 🟢 CASO 3: success = true con datos				
				this.mensaje = '';
				
				if (loadMore) {
					// Agregar mensajes antiguos al inicio, sin repetir los que ya están
					const cargados = new Set(this.objListNotification.map(m => String(m.notificationID)));
					this.objListNotification = [
						...json.data.filter(m => !cargados.has(String(m.notificationID))),
						...this.objListNotification
					];
					
					// Si recibimos menos mensajes de los solicitados, ya no hay más
					if (json.data.length < this.messagesPerPage) {
						this.allMessagesLoaded = true;
					}
				} else {
					// Primera carga o recarga
					// (se conservan los mensajes antiguos que el usuario ya cargó al subir)
					const primerID 		= Number(json.data[0].notificationID);
					const antiguos 		= this.objListNotification.filter(m => Number(m.notificationID) < primerID);
					this.objListNotification = json.data.length < this.messagesPerPage ? json.data : [...antiguos, ...json.data];
					if (json.data.length < this.messagesPerPage) {
						this.allMessagesLoaded = true;
					} else if (antiguos.length === 0) {
						this.allMessagesLoaded = false;
					}
					
					// Solo hacer scroll automático en la carga inicial
					if (this.isInitialLoad) {
						this.$nextTick(() => {
							this.scrollToBottom();
						});
						this.isInitialLoad = false;
					}
				}
				
				this.totalMessages = json.total || this.objListNotification.length;
				
				// Contar mensajes no leídos
				this.unreadCount = this.objListNotification.filter(msg => msg.isRead == 0).length;
				
				this.verificarMensajesNoLeidos(this.objListNotification);
			
			} 
			catch (error) 
			{
                console.error(error);
                this.mensaje = 'Error de conexión con el servidor';
				// Un fallo momentáneo del refresco automático no debe vaciar la conversación
                if (!loadMore && showLoading) {
					this.objListNotification = [];
				}
				this.loadingMore = false;
            }
			
        },
		scrollToBottom() {
			const chatContainer = this.$refs.chatMessages;
			if (chatContainer) {
				// Como usamos flex-direction: column-reverse, scrollTop debe ser 0
				chatContainer.scrollTop = 0;
			}
		},
		handleScroll(event) {
			const container = event.target;
			
			// Detectar si llegamos al tope (mensajes antiguos)
			// Con column-reverse, scrollTop va de 0 (abajo) a -(scrollHeight - clientHeight) (tope)
			const scrollPosition = Math.abs(container.scrollTop);
			const maxScroll = container.scrollHeight - container.clientHeight;
			
			// Si estamos cerca del tope (mensajes antiguos) y no estamos cargando
			if (Math.abs(scrollPosition - maxScroll) < 50 && !this.loadingMore && !this.allMessagesLoaded) {
				this.loadMoreMessages();
			}
			this.fnCargarMiniaturas();
		},
		/**
		 * Descarga las miniaturas de una en una, de la más reciente hacia atrás,
		 * solo las que están a la vista o cerca. Al terminar una sigue con la otra.
		 */
		fnCargarMiniaturas() {
			const chat = this.$refs.chatMessages;
			if (!chat || this.cargandoMiniatura) return;

			const area 		= chat.getBoundingClientRect();
			const pendiente = [...chat.querySelectorAll('[data-miniatura]')].reverse().find(caja => {
				if (this.miniaturas[caja.dataset.miniatura]) return false;
				const rect = caja.getBoundingClientRect();
				return rect.bottom > area.top - 300 && rect.top < area.bottom + 300;
			});
			if (!pendiente) return;

			const id 		= pendiente.dataset.miniatura;
			const url 		= '<?php echo base_url(); ?>/app_cxc_api/getConversationNotification_Thumbnail?notificationID=' + id;
			const imagen 	= new Image();
			const terminar 	= (resultado) => {
				this.miniaturas[id] 	= resultado;
				this.cargandoMiniatura 	= false;
				this.$nextTick(() => this.fnCargarMiniaturas());
			};
			this.cargandoMiniatura 	= true;
			imagen.onload 			= () => terminar(url);
			imagen.onerror 			= () => terminar('error');
			imagen.src 				= url;
		},
		async loadMoreMessages() {
			if (this.loadingMore || this.allMessagesLoaded) {
				return;
			}
			
			// La página sale de lo ya cargado: así no se saltan mensajes si entraron o se eliminaron otros.
			// No hay que restaurar el scroll: con column-reverse la posición se mide desde abajo.
			this.currentPage = Math.floor(this.objListNotification.length / this.messagesPerPage) + 1;
			await this.cargarListado(true);
		},
		fnTextoEstadoIA(aiStatus)
		{
			// Texto visible del estado del agente de IA
			const textos = {
				activa: 	'IA atendiendo',
				derivada: 	'IA derivó a un asesor',
				humano: 	'Atiende un asesor',
				atendida: 	'Atendida por IA'
			};
			return textos[aiStatus] || aiStatus;
		},
		fnConfirmarAccionIA(accion)
		{
			// Abrir el modal de confirmación (nunca confirm() del navegador)
			this.accionIA = accion;
			bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarAccionIA')).show();
		},
		async fnEjecutarAccionIA()
		{
			// Tomar la conversación o marcarla atendida por IA
			if (this.procesandoIA) return;
			this.procesandoIA = true;
			try {
				const res = await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationAI_Status', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json'
					},
					body: JSON.stringify({
						entityID: 	this.entityID,
						accion: 	this.accionIA
					})
				});
				const json = await res.json();
				bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarAccionIA')).hide();

				// 🔴 CASO 1: error
				if (json.error === true || json.success === false) {
					this.mensaje = json.message || 'No se pudo cambiar el estado del agente de IA';
					console.error(this.mensaje);
					return;
				}

				// 🟡 CASO 2: sin datos (la conversación quedó cerrada o ya no tiene IA)
				// 🟢 CASO 3: con datos
				this.conversationAI = json.conversationAI || null;
				await this.cargarListado(false, false);
			}
			catch (error) {
				console.error(error);
				this.mensaje = 'Error de conexión con el servidor';
			}
			finally {
				this.procesandoIA = false;
			}
		},
		fnConfirmarEliminarMensaje(objNotification)
		{
			// Abrir el modal de confirmación (nunca confirm() del navegador)
			this.mensajeEliminar = objNotification;
			bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarEliminarMensaje')).show();
		},
		async fnEliminarMensaje()
		{
			// Anular el mensaje en posMe y, si se puede, en el WhatsApp del cliente
			if (this.eliminandoMensaje || !this.mensajeEliminar) return;
			this.eliminandoMensaje = true;
			try {
				const res = await fetch('<?php echo base_url(); ?>/app_cxc_api/deleteConversationNotification', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json'
					},
					body: JSON.stringify({
						entityID: 		this.entityID,
						notificationID: this.mensajeEliminar.notificationID
					})
				});
				const json = await res.json();
				bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarEliminarMensaje')).hide();

				// 🔴 CASO 1: error (sin permiso, ya eliminado, etc.)
				if (json.error === true || json.success !== true) {
					this.message 		= json.message || 'No se pudo eliminar el mensaje';
					this.mostrarAlerta 	= true;
					this.error 			= true;
					return;
				}

				// 🟡 CASO 2: eliminado en posMe pero no en WhatsApp (aviso)
				// 🟢 CASO 3: eliminado en ambos
				const notificationID 		= this.mensajeEliminar.notificationID;
				this.objListNotification 	= this.objListNotification.filter(m => m.notificationID != notificationID);
				this.message 				= json.message;
				this.mostrarAlerta 			= true;
				this.error 					= !!json.warning;
			}
			catch (error) {
				console.error(error);
				this.message 		= 'Error de conexión con el servidor';
				this.mostrarAlerta 	= true;
				this.error 			= true;
			}
			finally {
				this.eliminandoMensaje 	= false;
				this.mensajeEliminar 	= null;
			}
		},
		openImageModal(imageUrl)
		{
		  this.modalImageSrc 	= imageUrl;
		  this.modalImageZoom 	= 1;
		  bootstrap.Modal.getOrCreateInstance(document.getElementById('addNewCCModal')).show();
		},
		/**
		 * Cambia el zoom del visor (1 = ajustada a la pantalla, máximo 6)
		 * manteniendo fijo el punto indicado.
		 * @param {number} zoom
		 * @param {{clientX: number, clientY: number}} [punto] por defecto, el centro
		 */
		fnZoomImagen(zoom, punto)
		{
			const area 		= this.$refs.visorImagen;
			const rect 		= area.getBoundingClientRect();
			const x 		= punto ? punto.clientX - rect.left : area.clientWidth / 2;
			const y 		= punto ? punto.clientY - rect.top : area.clientHeight / 2;
			const nuevo 	= Math.min(6, Math.max(1, zoom));
			const factor 	= nuevo / this.modalImageZoom;
			const left 		= (area.scrollLeft + x) * factor - x;
			const top 		= (area.scrollTop + y) * factor - y;

			this.modalImageZoom = nuevo;
			this.$nextTick(() => {
				area.scrollLeft = left;
				area.scrollTop 	= top;
			});
		},
		// Mover la imagen ampliada arrastrando con el mouse
		fnArrastrarImagen(event)
		{
			const area 		= this.$refs.visorImagen;
			const left 		= area.scrollLeft + event.clientX;
			const top 		= area.scrollTop + event.clientY;
			const mover 	= (e) => {
				area.scrollLeft = left - e.clientX;
				area.scrollTop 	= top - e.clientY;
			};
			document.addEventListener('mousemove', mover);
			document.addEventListener('mouseup', () => document.removeEventListener('mousemove', mover), { once: true });
		},
		// Zoom con dos dedos en pantallas táctiles
		fnPellizcarImagen(event)
		{
			if (event.touches.length !== 2) return;

			event.preventDefault();
			const [a, b] 	= event.touches;
			const distancia = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
			if (event.type === 'touchstart') {
				this.pellizcoInicial = { distancia: distancia, zoom: this.modalImageZoom };
				return;
			}
			if (!this.pellizcoInicial) return;
			this.fnZoomImagen(this.pellizcoInicial.zoom * distancia / this.pellizcoInicial.distancia, {
				clientX: (a.clientX + b.clientX) / 2,
				clientY: (a.clientY + b.clientY) / 2
			});
		},
		openImageModalAudio(imageUrl) 
		{
		  
		  this.audioUrl 		= imageUrl;
		  const modal 			= new bootstrap.Modal(
			document.getElementById('addNewCCModalAudio')
		  );
		  modal.show();
		  
		  this.$nextTick(() => {
			  const audio = this.$refs.audioPlayer
			  if (audio) {
				audio.load()
				audio.play().catch(() => {})
			  }
		  });
			
		},
		/**
		 * Abre el reproductor con el video del mensaje; al cerrarlo se detiene.
		 * @param {string} videoUrl
		 */
		openImageModalVideo(videoUrl)
		{
			const modal 	= document.getElementById('modalVideoConversacion');
			this.videoUrl 	= videoUrl;
			modal.addEventListener('hidden.bs.modal', () => { this.videoUrl = ''; }, { once: true });
			bootstrap.Modal.getOrCreateInstance(modal).show();
		},
		openImageModalDownloadDocument(documentUrl) 
		{
		  // Crear un enlace temporal para descargar el documento
		  const link 	= document.createElement('a');
		  link.href 	= documentUrl;
		  link.target 	= '_blank';
		  
		  // Extraer el nombre del archivo de la URL
		  const fileName 	= documentUrl.split('/').pop() || 'documento.pdf';
		  link.download 	= fileName;
		  
		  // Agregar al DOM, hacer clic y remover
		  document.body.appendChild(link);
		  link.click();
		  document.body.removeChild(link);
		},
		
		// TAB 1 - Nuevos métodos para envío desde tab 1
		/**
		 * Agrega archivos a la lista por enviar; descarta los formatos que el servidor no acepta.
		 * @param {string} lista 'archivosChat' o 'archivosPanel'
		 * @param {File[]} archivos archivos elegidos o pegados
		 */
		fnAgregarArchivos(lista, archivos) {
			if (this.guardando) return;
			const permitidos	= ['image/png', 'image/jpeg', 'image/webp', 'application/pdf', 'video/webm'];
			const rechazados	= [];
			archivos.forEach(file => {
				if (!permitidos.includes(file.type)) {
					rechazados.push(file.name);
					return;
				}
				this[lista].push({
					id:			Date.now() + '-' + Math.random(),
					file:		file,
					preview:	file.type.startsWith('image/') ? URL.createObjectURL(file) : null
				});
			});
			if (rechazados.length) {
				this.message		= 'Formato no permitido (solo imágenes PNG, JPG, WEBP y documentos PDF): ' + rechazados.join(', ');
				this.mostrarAlerta	= true;
				this.error			= true;
			}
		},
		// Selección desde el explorador: se vacía el input para poder elegir de nuevo el mismo archivo
		fnSeleccionarArchivos(event, lista) {
			const archivos = Array.from(event.target.files);
			event.target.value = '';
			this.fnAgregarArchivos(lista, archivos);
		},
		// Pegar desde el portapapeles: una o varias imágenes o archivos copiados; el texto se pega normal
		fnPegarArchivos(event, lista) {
			const archivos = Array.from(event.clipboardData.files);
			if (!archivos.length) return;
			event.preventDefault();
			this.fnAgregarArchivos(lista, archivos);
		},
		fnQuitarArchivo(lista, id) {
			const indice = this[lista].findIndex(a => a.id === id);
			if (indice < 0) return;
			const [quitado] = this[lista].splice(indice, 1);
			if (quitado.preview) URL.revokeObjectURL(quitado.preview);
		},
		fnLimpiarArchivos(lista) {
			this[lista].forEach(a => { if (a.preview) URL.revokeObjectURL(a.preview); });
			this[lista] = [];
		},
		/**
		 * Envía los mensajes en orden, uno por petición, y se detiene en el primer error.
		 * @param {Array} cola [{ texto, archivo, nombre, alEnviar }]; alEnviar se ejecuta al confirmarse ese envío
		 * @param {string} telefono teléfono destino
		 * @param {boolean} interno true = nota interna, no se envía por WhatsApp
		 * @return {Object} { error, entityID }; error vacío si todo se envió
		 */
		async fnEnviarCola(cola, telefono, interno) {
			let entityID = this.entityID;
			for (let i = 0; i < cola.length; i++) {
				const item 			= cola[i];
				this.progresoEnvio	= cola.length > 1 ? 'Enviando ' + (i + 1) + ' de ' + cola.length + '...' : '';
				const url			= '<?php echo base_url(); ?>/app_cxc_api/setConversationNotification_ByCustomer';
				const datos			= {
					entityID:					entityID ?? '',
					txtTab3CustomerPhone:		telefono ?? '',
					txtTab3CustomerMessage:		item.texto ?? '',
					txtTab3IsInternalMessage:	interno ? '1' : '0'
				};
				let json;
				// Si el servidor falla o no responde JSON, json queda undefined y se informa el error
				try {
					let opciones;
					if (item.archivo) {
						const formData = new FormData();
						formData.append('image', item.archivo, item.nombre);
						Object.keys(datos).forEach(campo => formData.append(campo, datos[campo]));
						opciones = { method: 'POST', body: formData };
					} else {
						opciones = {
							method: 'POST',
							headers: { 'Content-Type': 'application/json' },
							body: JSON.stringify(datos)
						};
					}
					const res	= await fetch(url, opciones);
					json		= await res.json();
				} catch (e) {
					console.error(e);
				}

				// Cualquier respuesta que no sea success = true se considera error
				if (!json || json.success !== true) {
					this.progresoEnvio	= '';
					let error			= (json && json.message) || 'No se pudo enviar el mensaje';
					if (item.nombre) error = item.nombre + ': ' + error;
					if (cola.length > 1) error += ' (enviados ' + i + ' de ' + cola.length + '; los pendientes siguen en la lista)';
					return { error: error, entityID: entityID };
				}
				if (Number(json.entityID) > 0) entityID = Number(json.entityID);
				item.alEnviar();
			}
			this.progresoEnvio = '';
			return { error: '', entityID: entityID };
		},
		/**
		 * Arma la cola de una lista de archivos: el texto acompaña solo al primero.
		 * @param {string} lista 'archivosChat' o 'archivosPanel'
		 * @param {string} texto texto escrito (puede ir vacío si hay archivos)
		 * @param {Function} limpiarTexto se ejecuta cuando el texto ya fue enviado
		 * @return {Array} cola para fnEnviarCola
		 */
		fnArmarCola(lista, texto, limpiarTexto) {
			if (!this[lista].length) {
				return texto ? [{ texto: texto, alEnviar: limpiarTexto }] : [];
			}
			return this[lista].map((a, i) => ({
				texto:		i === 0 ? texto : '',
				archivo:	a.file,
				nombre:		a.file.name,
				alEnviar:	() => {
					if (i === 0) limpiarTexto();
					this.fnQuitarArchivo(lista, a.id);
				}
			}));
		},
		clearTab1Message() {
			this.txtTab1Message = '';
			this.fnLimpiarArchivos('archivosChat');
			this.clearRecordedAudio();
		},
		// Métodos para grabación de audio
		async startRecording() {
			try {
				const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
				this.mediaRecorder = new MediaRecorder(stream);
				this.audioChunks = [];
				this.recordingTime = 0;
				
				this.mediaRecorder.ondataavailable = (event) => {
					this.audioChunks.push(event.data);
				};
				
				this.mediaRecorder.onstop = () => {
					const audioBlob = new Blob(this.audioChunks, { type: 'audio/ogg; codecs=opus' });
					this.txtTab1AudioBlob = audioBlob;
					
					// Detener el stream
					stream.getTracks().forEach(track => track.stop());
					
					// Detener el contador
					if (this.recordingInterval) {
						clearInterval(this.recordingInterval);
						this.recordingInterval = null;
					}
				};
				
				this.mediaRecorder.start();
				this.isRecording = true;
				
				// Iniciar contador de tiempo
				this.recordingInterval = setInterval(() => {
					this.recordingTime++;
				}, 1000);
				
			} catch (error) {
				console.error('Error al acceder al micrófono:', error);
				this.message = 'No se pudo acceder al micrófono';
				this.mostrarAlerta = true;
				this.error = true;
			}
		},
		stopRecording() {
			if (this.mediaRecorder && this.isRecording) {
				this.mediaRecorder.stop();
				this.isRecording = false;
			}
		},
		clearRecordedAudio() {
			this.txtTab1AudioBlob = null;
			this.recordingTime = 0;
			this.audioChunks = [];
		},
		async fnEnviarMensajeTab1() {
			if (this.guardando) return;
			const texto	= (this.txtTab1Message || '').trim();
			const cola	= this.fnArmarCola('archivosChat', texto, () => { this.txtTab1Message = ''; });
			// El audio de WhatsApp no lleva texto: va de último, como mensaje aparte
			if (this.txtTab1AudioBlob) {
				cola.push({
					texto:		'',
					archivo:	this.txtTab1AudioBlob,
					nombre:		'audio_recording.ogg',
					alEnviar:	() => this.clearRecordedAudio()
				});
			}

			// Validación: el texto es opcional si hay archivos o audio
			if (!cola.length) {
				this.message = 'Escriba un mensaje o adjunte un archivo';
				this.mostrarAlerta = true;
				this.error = true;
				return;
			}

			this.guardando = true;
			const resultado = await this.fnEnviarCola(cola, this.txtTab2CustomerPhone, false);
			this.guardando = false;

			// Error: lo que no se envió queda en la caja para reintentar
			if (resultado.error) {
				this.message = resultado.error;
				this.mostrarAlerta = true;
				this.error = true;
				await this.cargarListado(false, false);
				return;
			}

			// Redirigir solo si el servidor devolvió un entityID válido
			if (Number(resultado.entityID) > 0 && this.entityID != resultado.entityID) {
				window.location.href = '<?php echo base_url().'/app_cxc_conversation/edit/entityID/'; ?>' + resultado.entityID;
				return;
			}
			
			// Notificar
			this.message = cola.length > 1 ? 'Mensajes enviados' : 'Mensaje enviado';
			this.mostrarAlerta = true;
			this.error = false;
			
			// Recargar mensajes y hacer scroll al final solo cuando el usuario envía un mensaje
			this.isInitialLoad = true;
			await this.cargarListado(false, true);
		},
		
		// TAB 2
		async cargarDatosDePantalla(){
			try {
				const res = await fetch('<?php echo base_url(); ?>/app_cxc_api/getConversationCustomer_ByCustomer', {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json'
						},
						body: JSON.stringify({
							entityID: this.entityID
						})
				});				
				const json 			= await res.json();				
				// 🔴 CASO 1: success 	= false
				if (json.success === false) {
					this.objListNotification 	= [];
					this.mensaje 				= 'Ocurrió un error al cargar la información';
					return;
				}
				// 🟢 CASO 3: success = true con datos
				this.mensaje 					= '';
				this.txtTab2CustomerName		= json.objNatural.firstName;
				this.txtTab2CustomerPhone		= json.objCustomer.phoneNumber;
				this.txtTab2CategoryID			= json.objCustomer.categoryID;
				this.txtTab2StatusID			= json.objCustomer.statusID;
				this.txtTab2SubCategoryID		= json.objCustomer.subCategoryID;
				this.txtTab2Budget				= json.objCustomer.budget;
				this.txtTab2Location			= json.objCustomer.location;
				this.txtTab2Reference1			= json.objCustomer.reference1;
				this.txtTab2AllowWhatsappCollection = json.objCustomer.allowWhatsappCollection == 1;
				
				this.txtTab2ListEmployerAsigned = json.objListEmployerAsigned.map(
					item => Number(item.entityID)
				);
				this.txtTab3CustomerPhone		= json.objCustomer.phoneNumber;
				
				// Cargar catálogos
				this.txtTab2ListCategoryID 			= json.objListCategoryID || [];
				this.txtTab2ListSubCategoryID 		= json.objListSubCategoryID || [];
				this.txtTab2ListWorkflowStageCustomer = json.objListWorkflowStage || [];
				
				//Parse los datos de 3 en  3
				//this.txtTab2ListEmployer		= json.objListEmployer;
				this.txtTab2ListEmployer 		= [];
				for (let i = 0; i < json.objListEmployer.length; i += 3) {
					this.txtTab2ListEmployer.push(json.objListEmployer.slice(i, i + 3));
				} 
				
				//// 🔄 REFRESH obligatorio
				//this.$nextTick(() => {
				//	$('#selectpickerMultiple').selectpicker('refresh')
				//})
				
			
			} 
			catch (error) 
			{
                console.error(error);
                this.mensaje 				= 'Error de conexión con el servidor';
                this.objListNotification 	= [];
            }
		},
        async fnGuardarCliente() {
            this.guardando = true;
			
			const res 	   = await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationCustomer', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json'
					},
					body: JSON.stringify({
						entityID: 					this.entityID,
						txtTab2CustomerName: 		this.txtTab2CustomerName,
						txtTab2CustomerPhone:		this.txtTab2CustomerPhone,
						txtTab2ListEmployerAsigned:	this.txtTab2ListEmployerAsigned,
						txtTab2WorkflowStageID:		this.txtTab2WorkflowStageID,
						txtTab2CategoryID:			this.txtTab2CategoryID,
						txtTab2StatusID:			this.txtTab2StatusID,
						txtTab2SubCategoryID:		this.txtTab2SubCategoryID,
						txtTab2Budget:				this.txtTab2Budget,
						txtTab2Location:			this.txtTab2Location,
						txtTab2Reference1:			this.txtTab2Reference1,
						txtTab2AllowWhatsappCollection: this.txtTab2AllowWhatsappCollection
					})
			});		
			
			
			json 				= await res.json();	
			if(this.entityID != Number(json.entityID) && json.redirect == true)
			{
				window.location.href = '<?php echo base_url().'/app_cxc_conversation/edit/entityID/'; ?>'+json.entityID;
				return;
			}
			else
			{
				this.message 		= 'Datos guardados con exito';
				this.mostrarAlerta 	= true;
				this.error 			= false;
				this.guardando 		= false;
			}
			
			
        },
		
		// TAB 3
        async fnGuardarNotification() {
			if (this.guardando) return;
			const texto	= (this.txtTab3CustomerMessage || '').trim();
			const cola	= this.fnArmarCola('archivosPanel', texto, () => { this.txtTab3CustomerMessage = ''; });

			// Validación: el texto es opcional si hay archivos
			if (!cola.length) {
				this.message		= 'Escriba un mensaje o adjunte un archivo';
				this.mostrarAlerta	= true;
				this.error			= true;
				return;
			}

			this.guardando		= true;
			const resultado		= await this.fnEnviarCola(cola, this.txtTab3CustomerPhone, this.txtTab3IsInternalMessage);
			this.guardando		= false;

			// Error: lo que no se envió queda en el panel para reintentar
			if (resultado.error) {
				this.message		= resultado.error;
				this.mostrarAlerta	= true;
				this.error			= true;
				return;
			}

			// Redirigir solo si el servidor devolvió un entityID válido
			if (Number(resultado.entityID) > 0 && this.entityID != resultado.entityID) {
				window.location.href = '<?php echo base_url().'/app_cxc_conversation/edit/entityID/'; ?>' + resultado.entityID;
				return;
			}

			// Notificar
			this.fnClearNotification();
			this.panelMensaje	= false;
			this.message		= cola.length > 1 ? 'Mensajes enviados' : 'Mensaje enviado';
			this.mostrarAlerta	= true;
			this.error			= false;
        },
		fnClearNotification() {
			this.txtTab3CustomerMessage		= '';
			this.txtTab3IsInternalMessage	= false;
			this.fnLimpiarArchivos('archivosPanel');
		}
    },
    beforeUnmount() {
        clearInterval(this.timer);
		clearTimeout(this.timerAlerta);
		document.removeEventListener('keydown', this.fnTeclaEscape);
		if (window.visualViewport) {
			window.visualViewport.removeEventListener('resize', this.fnAjustarAltoVisible);
			window.visualViewport.removeEventListener('scroll', this.fnAjustarAltoVisible);
		}
    },
	mounted() {
		
		document.addEventListener('keydown', this.fnTeclaEscape);
		if (window.visualViewport) {
			window.visualViewport.addEventListener('resize', this.fnAjustarAltoVisible);
			window.visualViewport.addEventListener('scroll', this.fnAjustarAltoVisible);
			this.fnAjustarAltoVisible();
		}

		 // carga inicial con indicador de carga
        this.cargarListado(false, true);
		this.cargarDatosDePantalla();

        // refresco cada 3 segundos SIN mostrar indicador de carga
        this.timer = setInterval(() => {
            this.cargarListado(false, false);
        }, 3000);
		
        // una vez montado, hacemos visible la app
        document.getElementById('app').style.visibility = 'visible';
    }
}).mount('#app');
</script>