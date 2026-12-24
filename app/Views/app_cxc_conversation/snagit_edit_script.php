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
			imageFile: 					null,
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
			txtTab1File:				null,
			txtTab1ImagePreview:		null,
			txtTab1PastedImage:			null,
			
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
			return !!(this.txtTab1Message || this.txtTab1File || this.txtTab1ImagePreview || this.txtTab1AudioBlob);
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
		handlePaste(event) {
			const items = event.clipboardData.items;
			for (let i = 0; i < items.length; i++) {
				if (items[i].type.indexOf('image') !== -1) {
					event.preventDefault();
					const blob = items[i].getAsFile();
					this.txtTab1PastedImage = blob;
					
					// Crear preview
					const reader = new FileReader();
					reader.onload = (e) => {
						this.txtTab1ImagePreview = e.target.result;
					};
					reader.readAsDataURL(blob);
					break;
				}
			}
		},
		clearPastedImage() {
			this.txtTab1ImagePreview = null;
			this.txtTab1PastedImage = null;
		},
		onTab1FileChange(e) {
			this.txtTab1File = e.target.files[0];
			// Limpiar imagen pegada si se selecciona un archivo
			this.clearPastedImage();
		},
		clearTab1File() {
			this.txtTab1File = null;
		},
		clearTab1Message() {
			this.txtTab1Message = '';
			this.clearTab1File();
			this.clearPastedImage();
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
			// Validación
			if (!this.txtTab1Message || this.txtTab1Message.trim() === '') {
				this.message = 'El mensaje no puede estar vacío';
				this.mostrarAlerta = true;
				this.error = true;
				return;
			}
			
			this.guardando = true;
			var json = true;
			
			// Determinar qué archivo enviar (audio grabado, imagen pegada o archivo seleccionado)
			const fileToSend = this.txtTab1AudioBlob || this.txtTab1PastedImage || this.txtTab1File;

			// Si el servidor falla o no responde JSON, json queda undefined y se muestra el error
			try {
			if (fileToSend) {
				const formData = new FormData();
				
				// Si es audio grabado, usar nombre específico
				if (this.txtTab1AudioBlob) {
					formData.append('image', fileToSend, 'audio_recording.ogg');
				} else {
					formData.append('image', fileToSend);
				}
				
				formData.append('entityID', this.entityID ?? '');
				formData.append('txtTab3CustomerPhone', this.txtTab2CustomerPhone ?? '');
				formData.append('txtTab3CustomerMessage', this.txtTab1Message ?? '');
				
				const res = await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationNotification_ByCustomer', {
					method: 'POST',
					body: formData
				});
				json = await res.json();
			} else {
				const res = await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationNotification_ByCustomer', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json'
					},
					body: JSON.stringify({
						entityID: this.entityID,
						txtTab3CustomerPhone: this.txtTab2CustomerPhone,
						txtTab3CustomerMessage: this.txtTab1Message
					})
				});
				json = await res.json();
			}
			} catch (e) {
				console.error(e);
				json = undefined;
			}


			// Mostrar errores
			if (json == undefined) {
				this.clearTab1Message();
				this.message = "No se pudo enviar el mensaje";
				this.mostrarAlerta = true;
				this.error = true;
				this.guardando = false;
				return;
			}

			// Cualquier respuesta que no sea success = true se considera error
			if (json.success !== true) {
				this.clearTab1Message();
				this.message = json.message || "No se pudo enviar el mensaje";
				this.mostrarAlerta = true;
				this.error = true;
				this.guardando = false;
				return;
			}

			// Redirigir solo si el servidor devolvió un entityID válido
			if (Number(json.entityID) > 0 && this.entityID != Number(json.entityID)) {
				window.location.href = '<?php echo base_url().'/app_cxc_conversation/edit/entityID/'; ?>' + json.entityID;
				return;
			}
			
			// Notificar
			this.clearTab1Message();
			this.message = 'Mensaje enviado';
			this.mostrarAlerta = true;
			this.error = false;
			this.guardando = false;
			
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
		onFileChange(e) {
			this.imageFile = e.target.files[0];
		},
		clearFileInput() {
			// Limpiar la variable
			this.imageFile 	= null;
			// Limpiar visualmente el input
			const input 	= document.getElementById('formFile');
			if (input) input.value = '';
		},
        async fnGuardarNotification() {
			
			// ?? VALIDACIÓN
		    if (!this.txtTab3CustomerMessage || this.txtTab3CustomerMessage.trim() === '') {
				 this.message       = 'El mensaje no puede estar vacio';
				 this.mostrarAlerta = true;
				 this.error         = true;
				 return; // ? Detiene el envío
		    }
		  
			this.guardando 	= true;		
			var json		= true;
			// Si el servidor falla o no responde JSON, json queda undefined y se muestra el error
			try {
			//Enviar imagen en un mensaje aparte
			if (this.imageFile)
			{				
				const formData = new FormData();
				formData.append('image', this.imageFile);	
				formData.append('entityID', this.entityID ?? '');				
				formData.append('txtTab3CustomerPhone', this.txtTab3CustomerPhone ?? '');				
				formData.append('txtTab3CustomerMessage', this.txtTab3CustomerMessage ?? '');
				formData.append('txtTab3IsInternalMessage', this.txtTab3IsInternalMessage ? '1' : '0');
				const res 	= await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationNotification_ByCustomer', {
					method: 'POST',
					body: formData
				});
				json 		= await res.json();
			}
			else
			{	
				const res 		= await fetch('<?php echo base_url(); ?>/app_cxc_api/setConversationNotification_ByCustomer', {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json'
						},
						body: JSON.stringify({
							entityID: 					this.entityID,
							txtTab3CustomerPhone:		this.txtTab3CustomerPhone,
							txtTab3CustomerMessage: 	this.txtTab3CustomerMessage,
							txtTab3IsInternalMessage:	this.txtTab3IsInternalMessage ? '1' : '0'
						})
				});		
				json 			= await res.json();
			}
			} catch (e) {
				console.error(e);
				json = undefined;
			}

			//Mostrar errores
			if(json == undefined)
			{
				this.txtTab3CustomerMessage = '';
				this.imageFile 				= false;
				this.message 				= "No se pudo enviar el mensaje";
				this.mostrarAlerta 			= true;
				this.error 					= true;
				this.guardando 				= false;
				// ?? Aquí limpiamos el input
				this.clearFileInput();
				return;
			}
			
			
			
			//Mostrar errores: cualquier respuesta que no sea success = true se considera error
			if(json.success !== true)
			{
				this.txtTab3CustomerMessage = '';
				this.imageFile 				= false;
				this.message 				= json.message || "No se pudo enviar el mensaje";
				this.mostrarAlerta 			= true;
				this.error 					= true;
				this.guardando 				= false;
				// ?? Aquí limpiamos el input
				this.clearFileInput();
				return;
			}
			
			//Redirijir solo si el servidor devolvió un entityID válido
			if(Number(json.entityID) > 0 && this.entityID != Number(json.entityID))
			{
				window.location.href = '<?php echo base_url().'/app_cxc_conversation/edit/entityID/'; ?>'+json.entityID;
				return;
			}
			
			//Notificar 
			this.txtTab3CustomerMessage = '';
			this.imageFile 				= false;
			this.txtTab3IsInternalMessage = false;
			this.panelMensaje 			= false;
			this.message 				= 'Mensaje enviado';
			this.mostrarAlerta 			= true;
			this.error 					= false;
            this.guardando 				= false;
			// ?? Aquí limpiamos el input
			this.clearFileInput();
            
        },
		async fnClearNotification() {
			this.txtTab3CustomerMessage = '';
			this.imageFile 				= false;
			this.txtTab3IsInternalMessage = false;
			// ?? Aquí limpiamos el input
			this.clearFileInput();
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