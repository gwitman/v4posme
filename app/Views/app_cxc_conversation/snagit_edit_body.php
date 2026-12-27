<!--
<div class="referencia">
  <strong>Juan Pérez</strong>
  <p>Hola, ¿cuándo pueden entregar el pedido?</p>
</div>
Podemos entregar mañana a las 10:00 AM



<div class="referencia">
  <strong>María González</strong>
  <p>Aquí está el diseño que solicitaste</p>
  <span class="badge bg-light text-primary">
    <i class="bx bx-image"></i> Imagen
  </span>
</div>
Perfecto, me gusta el diseño. Procede con la producción.



<div class="referencia">
  <strong>María González</strong>
  <p>Aquí está el diseño</p>
  <img src="ruta/a/la/imagen-thumb.jpg" alt="Preview">
</div>
Perfecto, me gusta el diseño.



<div class="referencia">
  <strong>Carlos Ramírez</strong>
  <p>Te envío el contrato firmado</p>
  <span class="badge bg-light text-primary">
    <i class="bx bx-file"></i> contrato.pdf
  </span>
</div>
Recibido, revisaré y te confirmo.


<div class="referencia">
  <strong>Ana López</strong>
  <p>Escucha esta nota de voz</p>
  <span class="badge bg-light text-primary">
    <i class="bx bx-volume-full"></i> Audio (0:45)
  </span>
</div>
Entendido, procederé como indicaste.




<div class="referencia">
  <strong>Pedro Martínez</strong>
  <p>Necesito que me ayudes con el siguiente problema: tengo un error en el sistema que no me permite procesar los pagos y los clientes están reportando que no pueden completar sus compras. Esto es urgente porque estamos perdiendo ventas.</p>
</div>
Ya estoy revisando el problema, te actualizo en 15 minutos.




<div class="referencia">
  <p>¿A qué hora es la reunión?</p>
</div>
La reunión es a las 3:00 PM






// Mensaje con referencia de texto
$messageWithReference = '<div class="referencia">'
    . '<strong>' . htmlspecialchars($referencedMessage->authorName) . '</strong>'
    . '<p>' . htmlspecialchars($referencedMessage->text) . '</p>'
    . '</div>'
    . htmlspecialchars($newMessageText);

// Mensaje con referencia de imagen
$messageWithImageReference = '<div class="referencia">'
    . '<strong>' . htmlspecialchars($referencedMessage->authorName) . '</strong>'
    . '<p>' . htmlspecialchars($referencedMessage->text) . '</p>'
    . '<span class="badge bg-light text-primary">'
    . '<i class="bx bx-image"></i> Imagen'
    . '</span>'
    . '</div>'
    . htmlspecialchars($newMessageText);

// Mensaje con referencia de audio
$messageWithAudioReference = '<div class="referencia">'
    . '<strong>' . htmlspecialchars($referencedMessage->authorName) . '</strong>'
    . '<p>Nota de voz</p>'
    . '<span class="badge bg-light text-primary">'
    . '<i class="bx bx-volume-full"></i> Audio (' . $audioDuration . ')'
    . '</span>'
    . '</div>'
    . htmlspecialchars($newMessageText);

-->

<style>
#app { visibility: hidden; }
.light-style .bootstrap-select .filter-option-inner-inner{
	color: red;
}
.layout-navbar-fixed .layout-wrapper:not(.layout-horizontal):not(.layout-without-menu) .layout-page {
  padding-top: 0px !important;
}
.layout-navbar-fixed .layout-wrapper:not(.layout-without-menu) .layout-page {
  padding-top: 0px !important;
}
.cursor-pointer {
  cursor: pointer;
}

/* Estilos para mensajes */
.timeline-item-message {
  border-radius: 12px;
  padding: 10px 14px;
  margin-bottom: 10px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  transition: transform 0.2s ease;
  max-width: 80%;
}

.timeline-item-message:hover {
  transform: translateX(2px);
  box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}

.message-from-customer {
  background: #e3f2fd;
  color: #1565c0;
  margin-left: 0;
  margin-right: auto;
}

.message-from-employer {
  background: #1976d2;
  color: white;
  margin-left: auto;
  margin-right: 0;
}

.message-internal {
  background: #fff9c4;
  color: #f57f17;
  border-left: 4px solid #fbc02d;
}

/* Mensaje enviado por el agente de IA de WhatsApp */
.message-ai {
  background: #7c3aed;
  color: white;
  margin-left: auto;
  margin-right: 0;
}

/* Tarjeta del agente de IA */
.ai-agent-card .ai-dato {
  font-size: 0.85rem;
  word-break: break-word;
}

/* Mensaje de sistema (ej. notificacion enviada al colaborador): centrado y discreto */
.message-system {
  background: #eceff1;
  color: #546e7a;
  border: 1px dashed #b0bec5;
  margin-left: auto;
  margin-right: auto;
  font-size: 0.85rem;
  text-align: center;
}

/* Estilos para mensaje referenciado (citado) */
.referencia {
  background: rgba(0, 0, 0, 0.08);
  border-left: 4px solid rgba(0, 0, 0, 0.3);
  border-radius: 6px;
  padding: 8px 10px;
  margin-bottom: 8px;
  font-size: 0.85rem;
  max-width: 100%;
  overflow: hidden;
  cursor: pointer;
  transition: background 0.2s ease;
}

.referencia:hover {
  background: rgba(0, 0, 0, 0.12);
}

/* Referencia en mensaje de cliente */
.message-from-customer .referencia {
  background: rgba(21, 101, 192, 0.15);
  border-left-color: rgba(21, 101, 192, 0.5);
  color: #0d47a1;
}

.message-from-customer .referencia:hover {
  background: rgba(21, 101, 192, 0.22);
}

/* Referencia en mensaje de empleado */
.message-from-employer .referencia {
  background: rgba(255, 255, 255, 0.2);
  border-left-color: rgba(255, 255, 255, 0.6);
  color: rgba(255, 255, 255, 0.95);
}

.message-from-employer .referencia:hover {
  background: rgba(255, 255, 255, 0.28);
}

/* Referencia en mensaje interno */
.message-internal .referencia {
  background: rgba(245, 127, 23, 0.15);
  border-left-color: rgba(245, 127, 23, 0.5);
  color: #e65100;
}

.message-internal .referencia:hover {
  background: rgba(245, 127, 23, 0.22);
}

/* Texto dentro de la referencia */
.referencia p {
  margin: 0;
  line-height: 1.4;
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
}

/* Nombre del autor en la referencia */
.referencia strong,
.referencia .autor-referencia {
  display: block;
  font-weight: 600;
  margin-bottom: 4px;
  font-size: 0.8rem;
  opacity: 0.9;
}

/* Imagen en referencia */
.referencia img {
  max-width: 60px;
  max-height: 60px;
  border-radius: 4px;
  margin-top: 4px;
  object-fit: cover;
}

/* Badge de archivo en referencia */
.referencia .badge {
  font-size: 0.75rem;
  padding: 3px 8px;
  margin-top: 4px;
  display: inline-block;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.7; }
}

/* Miniatura de imagen: tamaño fijo para que los mensajes no salten al cargar */
.conv-miniatura {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 160px;
  height: 160px;
  max-width: 100%;
  margin-top: 4px;
  padding: 0;
  border: 1px solid rgba(0,0,0,0.12);
  border-radius: 8px;
  background: #e4e8ee;
  color: #90a4ae;
  font-size: 2rem;
  overflow: hidden;
  cursor: zoom-in;
}
.conv-miniatura img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* Visor de imagen a pantalla completa con zoom */
.visor-imagen {
  background: #111 !important;
  overflow: hidden;
}
.visor-imagen-area {
  width: 100%;
  height: 100%;
  overflow: auto;
  cursor: zoom-in;
  touch-action: pan-x pan-y; /* el pellizco lo maneja fnPellizcarImagen */
}
.visor-imagen-ampliada { cursor: grab; }
.visor-imagen-ampliada:active { cursor: grabbing; }
.visor-imagen-area img {
  display: block;
  max-width: none;
  object-fit: contain;
  user-select: none;
}
.visor-imagen-barra {
  position: absolute;
  top: 10px;
  right: 18px;
  z-index: 2;
  display: flex;
  gap: 6px;
}
.visor-imagen-barra button {
  min-width: 42px;
  height: 42px;
  border: 0;
  border-radius: 8px;
  background: rgba(0,0,0,0.65);
  color: #fff;
}
.visor-imagen-barra button:disabled { opacity: 0.45; }

/* Preview de imagen pegada */
/* Archivos por enviar: miniaturas en fila, con scroll si son muchos */
.conv-adjuntos {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  max-height: 184px;
  overflow-y: auto;
  padding: 4px 0;
}
.conv-adjunto {
  position: relative;
  width: 84px;
  height: 84px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  overflow: hidden;
  background: #f5f9fd;
}
.conv-adjunto img { width: 100%; height: 100%; object-fit: cover; }
.conv-adjunto-doc {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-end;
  height: 100%;
  padding: 4px;
  color: #1976d2;
}
.conv-adjunto-doc i { font-size: 1.6rem; }
.conv-adjunto-doc small {
  width: 100%;
  overflow: hidden;
  text-align: center;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.conv-adjunto button {
  position: absolute;
  top: 0;
  right: 0;
  width: 32px;
  height: 32px;
  padding: 0;
  border: 0;
  border-radius: 0 0 0 8px;
  background: #ef5350;
  color: #fff;
}

.badge-file {
  background: #1976d2;
  border-radius: 8px;
  padding: 6px 12px;
  font-size: 0.85rem;
  color: white;
}

/* Scrollbar personalizado */
.chat-messages::-webkit-scrollbar {
  width: 6px;
}

.chat-messages::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.chat-messages::-webkit-scrollbar-thumb {
  background: #1976d2;
  border-radius: 10px;
}

.chat-messages::-webkit-scrollbar-thumb:hover {
  background: #1565c0;
}

.messages-container {
  display: flex;
  flex-direction: column;
}

.loading-more {
  order: 1; /* la lista está invertida: así el aviso queda arriba, junto a los antiguos */
  text-align: center;
  padding: 10px;
  color: #1976d2;
  font-size: 0.9rem;
}

.message-time {
  font-size: 0.75rem;
  opacity: 0.7;
  margin-top: 4px;
}

.audio-recording-indicator {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: #ffebee;
  border-radius: 8px;
  color: #c62828;
  font-size: 0.9rem;
}

.recording-dot {
  width: 8px;
  height: 8px;
  background: #ef5350;
  border-radius: 50%;
  animation: pulse 1s infinite;
}

/* ===== Distribución tipo chat: solo se desplazan los mensajes ===== */
.content-footer { display: none !important; }
/* Abierta dentro de la modal de la lista de conversaciones */
.conv-en-modal .layout-menu,
.conv-en-modal .drag-target,
.conv-en-modal .jdn-root,
.conv-en-modal .conv-volver { display: none !important; }
.conv-en-modal .layout-page { padding-left: 0 !important; }
.conv-en-modal .conv-app {
  height: var(--conv-alto, 100vh);
  margin: 0;
  border: 0;
  border-radius: 0;
}
/* Franja difuminada del tema (barra superior que esta pantalla no usa) */
.layout-page::before { display: none !important; }
.content-wrapper > .container-xxl.container-p-y {
  max-width: none;
  padding: 0 !important;
}

/* Teléfono y tablet: ocupa la parte visible de la pantalla (se ajusta al abrir el teclado) */
.conv-app {
  position: fixed;
  top: var(--conv-top, 0px);
  left: 0;
  right: 0;
  height: 100vh;
  height: var(--conv-alto, 100dvh);
  z-index: 5;
  display: flex;
  overflow: hidden;
  background: #fff;
}
.conv-principal {
  position: relative;
  flex: 1 1 auto;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

/* Encabezado */
.conv-encabezado {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  background: #2a7a3b; /* verde posMe (#3fae55 del login) oscurecido para que el texto blanco se lea */
  color: #fff;
}
.conv-avatar {
  flex: 0 0 auto;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #fff;
  color: #2a7a3b;
  font-weight: 700;
}
.conv-titulo {
  flex: 1 1 auto;
  min-width: 0;
  padding: 0;
  border: 0;
  background: none;
  color: inherit;
  text-align: left;
  line-height: 1.25;
}
.conv-titulo strong,
.conv-titulo small {
  display: block;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.conv-boton {
  position: relative;
  flex: 0 0 auto;
  min-width: 42px;
  height: 42px;
  padding: 0 10px;
  border: 0;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  background: rgba(255, 255, 255, 0.15);
  color: #fff;
  font-weight: 500;
}
.conv-boton:hover { background: rgba(255, 255, 255, 0.28); color: #fff; }
.conv-boton.activo { background: #fff; color: #2a7a3b; }
.conv-boton i { font-size: 1.35rem; }
.conv-boton span { display: none; }
.conv-app button:focus-visible,
.conv-app a:focus-visible,
.conv-app label:focus-within { outline: 2px solid #90caf9; outline-offset: 2px; }

/* Acción de la conversación: botones que quedan marcados hasta guardar */
.conv-acciones { display: flex; gap: 8px; }
.conv-accion {
  flex: 1 1 0;
  min-height: 46px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  border: 2px solid var(--color-accion);
  border-radius: 10px;
  background: #fff;
  color: var(--color-accion);
  font-weight: 700;
  cursor: pointer;
  user-select: none;
}
.conv-accion i { font-size: 1.3rem; }
.conv-accion.mantener  { --color-accion: #2e7d32; }
.conv-accion.finalizar { --color-accion: #d32f2f; }
.conv-accion.marcada { background: var(--color-accion); color: #fff; box-shadow: 0 3px 10px rgba(0,0,0,0.25); }

/* Avisos flotantes: no empujan el contenido */
.conv-avisos {
  position: absolute;
  top: 66px;
  left: 12px;
  right: 12px;
  z-index: 30;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  pointer-events: none;
}
.conv-avisos > * {
  max-width: 100%;
  margin: 0;
  pointer-events: auto;
  box-shadow: 0 4px 14px rgba(0,0,0,0.18);
}
.conv-espere {
  padding: 6px 14px;
  border-radius: 20px;
  background: #fff;
  color: #1976d2;
  font-size: 0.85rem;
}

/* Agente de IA: franja compacta con detalle desplegable */
.ai-agent-card {
  flex: 0 0 auto;
  padding: 6px 12px;
  border-left: 4px solid #7c3aed;
  border-bottom: 1px solid #e0e0e0;
  background: #faf7ff;
}
.ai-agent-detalle { max-height: 30vh; overflow-y: auto; }

.conv-filtro {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 4px 12px;
  background: #fff9c4;
  color: #8a5300;
  font-size: 0.85rem;
}

/* Contenedor de mensajes */
.chat-messages {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 15px;
  background: #f4f7fb;
  display: flex;
  flex-direction: column-reverse;
}
.chat-messages .timeline-item-message { overflow-wrap: anywhere; }

/* Caja para escribir: siempre visible abajo */
.message-input-area {
  flex: 0 0 auto;
  padding: 8px 10px calc(8px + env(safe-area-inset-bottom, 0px));
  background: #fff;
  border-top: 1px solid #e0e0e0;
}
.conv-escribir { display: flex; align-items: flex-end; gap: 6px; }
.message-input-area textarea {
  flex: 1 1 auto;
  min-width: 0;
  min-height: 44px;
  max-height: 120px;
  border-radius: 20px;
  padding: 9px 14px;
  resize: none;
  font-size: 16px; /* 16px evita el zoom automático del iPhone */
}
.conv-icono {
  flex: 0 0 auto;
  width: 44px;
  height: 44px;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #e3f2fd;
  color: #1976d2;
  cursor: pointer;
}
.conv-icono i { font-size: 1.35rem; }
.conv-icono:hover { background: #cfe6fb; }
.conv-icono.enviar { background: #1976d2; color: #fff; }
.conv-icono.enviar:hover { background: #1565c0; }
.conv-icono.btn-recording { background: #ef5350; color: #fff; }

/* Paneles laterales */
.conv-fondo {
  position: absolute;
  inset: 0;
  z-index: 40;
  background: rgba(31, 41, 51, 0.45);
}
.conv-panel {
  position: absolute;
  top: 0;
  bottom: 0;
  z-index: 50;
  width: min(380px, 90%);
  display: flex;
  flex-direction: column;
  background: #fff;
  visibility: hidden;
  transition: transform 0.25s ease, visibility 0.25s;
}
.conv-panel-izquierdo { left: 0; transform: translateX(-100%); }
.conv-panel-derecho { right: 0; transform: translateX(100%); }
.conv-panel.abierto {
  visibility: inherit;
  transform: none;
  box-shadow: 0 0 24px rgba(0,0,0,0.25);
}
.conv-panel-titulo {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 58px;
  padding: 8px 16px;
  border-bottom: 1px solid #e0e0e0;
}
.conv-panel-titulo h5 { margin: 0; }
.conv-panel-cuerpo {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 16px;
}
.conv-panel-pie {
  flex: 0 0 auto;
  display: flex;
  gap: 8px;
  padding: 10px 16px calc(10px + env(safe-area-inset-bottom, 0px));
  border-top: 1px solid #e0e0e0;
}
.conv-panel-pie .btn { flex: 1 1 0; min-height: 44px; }
.conv-colaborador {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 44px;
  padding: 6px 10px;
  margin-bottom: 6px;
  border: 1px solid #e0e0e0;
  border-radius: 10px;
  cursor: pointer;
}
.conv-colaborador .form-check-input { flex: 0 0 auto; margin: 0; }

/* Botón de Jordania: arriba de la caja de escribir para no tapar Enviar */
.jdn-root .jdn-boton {
  right: 10px;
  bottom: 84px;
  width: 42px;
  height: 42px;
}
.jdn-root .jdn-logo-boton { width: 28px; height: 28px; }

@media (min-width: 768px) {
  .conv-boton span { display: inline; }
}

/* PC: el panel del cliente queda fijo al lado del chat y se puede ocultar */
@media (min-width: 1200px) {
  .conv-app {
    position: relative;
    top: 0;
    height: calc(100vh - 2rem);
    margin: 1rem;
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
  }
  .timeline-item-message { max-width: 70%; }
  .conv-panel-derecho {
    position: relative;
    flex: 0 0 340px;
    width: 340px;
    transform: none;
    transition: none;
    border-left: 1px solid #e0e0e0;
  }
  .conv-panel-derecho:not(.abierto) { display: none; }
  .conv-panel-derecho.abierto { z-index: 1; box-shadow: none; }
  .conv-fondo.solo-movil { display: none; }
  .jdn-root .jdn-boton { right: 28px; bottom: 96px; }
}

@media (prefers-reduced-motion: reduce) {
  .conv-panel { transition: none; }
}
</style>


<script>
// Dentro de la modal de la lista se oculta el menú y el botón de volver
if (window.self !== window.top) document.documentElement.classList.add('conv-en-modal');
</script>
<div id='app' >

	<div class="conv-app">

		<!-- Panel izquierdo: enviar mensaje a otro teléfono o nota interna -->
		<div class="conv-fondo" :class="{ 'solo-movil': !panelMensaje }" v-if="panelMensaje || panelCliente" @click="fnCerrarPaneles"></div>
		<aside class="conv-panel conv-panel-izquierdo" :class="{ abierto: panelMensaje }" aria-label="Enviar Mensaje">
			<div class="conv-panel-titulo">
				<h5><i class="bx bx-send"></i> Enviar Mensaje</h5>
				<button type="button" class="btn-close" @click="panelMensaje = false" aria-label="Cerrar"></button>
			</div>
			<div class="conv-panel-cuerpo">
			  <div class="mb-3">
				<label for="txtTab3CustomerPhone" class="form-label text-dark fw-bold">Telefono</label>
				<input
				  class="form-control"
				  type="text"
				  id="txtTab3CustomerPhone"
				  v-model="txtTab3CustomerPhone"
				  placeholder="" 
				/>
			  </div>
			  
			  <label for="txtTab3CustomerMessage" class="form-label text-dark fw-bold">Mensaje</label>
			  <textarea class="form-control" id="txtTab3CustomerMessage" rows="3"  v-model="txtTab3CustomerMessage" :readonly="guardando" @paste="fnPegarArchivos($event, 'archivosPanel')" ></textarea>
			  
			  <div class="mb-3">
				<label for="formFile" class="form-label text-dark fw-bold">Subir archivos</label>
				<input class="form-control" type="file" id="formFile" multiple accept="image/png,image/jpeg,image/webp,application/pdf" :disabled="guardando" @change="fnSeleccionarArchivos($event, 'archivosPanel')" />
				<div v-if="archivosPanel.length" class="conv-adjuntos">
					<div v-for="a in archivosPanel" :key="a.id" class="conv-adjunto" :title="a.file.name">
						<img v-if="a.preview" :src="a.preview" :alt="a.file.name" />
						<span v-else class="conv-adjunto-doc"><i class="bx bx-file"></i><small>{{ a.file.name }}</small></span>
						<button type="button" :disabled="guardando" @click="fnQuitarArchivo('archivosPanel', a.id)" title="Quitar" :aria-label="'Quitar ' + a.file.name"><i class="bx bx-x"></i></button>
					</div>
				</div>
			  </div>
			  
			  <div class="mb-3">
				<div class="form-check">
				  <input
					class="form-check-input"
					type="checkbox"
					id="txtTab3IsInternalMessage"
					v-model="txtTab3IsInternalMessage"
				  />
				  <label class="form-check-label text-dark fw-bold" for="txtTab3IsInternalMessage">
					Mensaje Interno (no enviar por WhatsApp)
				  </label>
				</div>
			  </div>
			</div>
			<div class="conv-panel-pie">
				<button v-if="!guardando" type="button" class="btn btn-secondary" @click="fnClearNotification" >
				  <span class="tf-icons bx bx-eraser"></span>&nbsp; Limpiar
				</button>
				<button v-if="!guardando" type="button" class="btn btn-primary" @click="fnGuardarNotification" >
				  <span class="tf-icons bx bx-send"></span>&nbsp; Enviar
				</button>
				<button v-if="guardando" class="btn btn-danger" type="button" disabled>
				  <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> {{ progresoEnvio || 'Enviando...' }}
				</button>
			</div>
		</aside>

		<!-- Chat -->
		<section class="conv-principal">
			<header class="conv-encabezado">
				<a class="conv-boton conv-volver" href="<?php echo base_url(); ?>/app_cxc_conversation/index" title="Volver a la lista de conversaciones" aria-label="Volver a la lista de conversaciones">
					<i class="bx bx-arrow-back"></i>
				</a>
				<div class="conv-avatar d-none d-sm-flex" aria-hidden="true">{{ inicialCliente }}</div>
				<button type="button" class="conv-titulo" @click="fnAlternarPanelCliente" title="Ver datos del cliente">
					<strong>{{ txtTab2CustomerName || 'Conversación' }}</strong>
					<small>{{ txtTab2CustomerPhone }}<template v-if="unreadCount > 0"> · {{ unreadCount }} sin leer</template></small>
				</button>
				<button type="button" class="conv-boton" :class="{ activo: filtroMensajes === 'internos' }" :aria-pressed="filtroMensajes === 'internos'" @click="filtroMensajes = filtroMensajes === 'internos' ? 'todos' : 'internos'" title="Ver solo mensajes internos" aria-label="Ver solo mensajes internos">
					<i class="bx bx-filter-alt"></i> <span>Internos</span>
				</button>
				<button type="button" class="conv-boton" :class="{ activo: panelMensaje }" :aria-expanded="panelMensaje" @click="fnAbrirPanelMensaje" title="Enviar mensaje a otro teléfono o nota interna" aria-label="Enviar mensaje a otro teléfono o nota interna">
					<i class="bx bx-send"></i> <span>Mensaje</span>
				</button>
				<button type="button" class="conv-boton" :class="{ activo: panelCliente }" :aria-expanded="panelCliente" @click="fnAlternarPanelCliente" title="Datos del cliente" aria-label="Datos del cliente">
					<i class="bx bx-user-circle"></i> <span>Cliente</span>
				</button>
			</header>

			<!-- Agente de IA de WhatsApp: estado, datos captados y acciones -->
			<div class="ai-agent-card" v-if="conversationAI">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
							<div>
								<strong>🤖 Agente IA</strong>
								<span
									class="badge ms-1"
									:style="conversationAI.aiStatus === 'activa' ? 'background-color:#7c3aed;' : (conversationAI.aiStatus === 'derivada' ? 'background-color:#a78bfa;' : 'background-color:#8592a3;')"
								>{{ fnTextoEstadoIA(conversationAI.aiStatus) }}</span>
								<span class="badge bg-label-primary ms-1" v-if="conversationAI.aiIntent">{{ conversationAI.aiIntent }}</span>
								<span class="badge bg-label-success ms-1" v-if="conversationAI.verificado">Identidad verificada</span>
								<button type="button" class="btn btn-sm btn-link px-1" v-if="conversationAI.resumen || conversationAI.motivo || Object.keys(conversationAI.datos || {}).length > 0 || (conversationAI.adjuntos || []).length > 0" :aria-expanded="verDetalleIA" @click="verDetalleIA = !verDetalleIA">
									{{ verDetalleIA ? 'Ocultar detalle' : 'Ver detalle' }}
								</button>
							</div>
							<div class="d-flex flex-wrap gap-2" v-if="conversationAI.aiStatus === 'activa' || conversationAI.aiStatus === 'derivada'">
								<button type="button" class="btn btn-sm btn-primary" :disabled="procesandoIA" @click="fnConfirmarAccionIA('tomar')">
									<i class="bx bx-user-check"></i> Tomar conversación
								</button>
								<button type="button" class="btn btn-sm btn-outline-secondary" :disabled="procesandoIA" @click="fnConfirmarAccionIA('atendida')">
									<i class="bx bx-check-double"></i> Marcar atendida por IA
								</button>
							</div>
						</div>
						<div class="mt-2 ai-agent-detalle" v-if="verDetalleIA">
							<div class="ai-dato" v-if="conversationAI.resumen"><strong>Resumen:</strong> {{ conversationAI.resumen }}</div>
							<div class="ai-dato" v-if="conversationAI.motivo"><strong>Motivo del traspaso:</strong> {{ conversationAI.motivo }}</div>
							<div class="ai-dato" v-for="(valor, campo) in (conversationAI.datos || {})" :key="campo"><strong>{{ campo }}:</strong> {{ valor }}</div>
							<div class="ai-dato" v-if="(conversationAI.adjuntos || []).length > 0">
								<strong>Adjuntos:</strong>
								<a
									v-for="(url, idx) in conversationAI.adjuntos"
									:key="url"
									:href="url"
									target="_blank"
									rel="noopener"
									class="badge bg-light text-primary ms-1"
								><i class="bx bx-paperclip"></i> {{ idx + 1 }}</a>
							</div>
						</div>
			</div>

			<!-- Aviso de filtro activo -->
			<div class="conv-filtro" v-if="filtroMensajes === 'internos'">
				<span>Viendo solo mensajes internos</span>
				<button type="button" class="btn btn-sm btn-link p-1" @click="filtroMensajes = 'todos'">Ver todos</button>
			</div>

					  <!-- Mensajes -->
					  <div class="chat-messages" ref="chatMessages" @scroll="handleScroll">
						<!-- Indicador de carga -->
						<div v-if="loadingMore" class="loading-more">
						  <span class="spinner-border spinner-border-sm me-2"></span>
						  Cargando más mensajes...
						</div>
						
						<div class="messages-container">
						  <div 
							  v-for="objNotification in objListNotificationFiltrada"
							  :key="objNotification.notificationID"
							  class="timeline-item-message"
							  :class="{
								'message-internal': objNotification.summary === 'mensaje interno',
								'message-system': objNotification.summary === 'mensaje sistema',
								'message-ai': objNotification.summary === 'mensaje ia',
								'message-from-employer': objNotification.summary !== 'mensaje interno' && objNotification.summary !== 'mensaje sistema' && objNotification.summary !== 'mensaje ia' && objNotification.targetIDIsEmployeer > 0,
								'message-from-customer': objNotification.summary !== 'mensaje interno' && objNotification.summary !== 'mensaje sistema' && objNotification.summary !== 'mensaje ia' && objNotification.targetIDIsEmployeer == 0
							  }"
						  >
							  <!-- Mensaje de sistema: sin avatar ni nombre, solo la etiqueta -->
							  <div class="d-flex align-items-center gap-2 mb-1" v-if="objNotification.summary === 'mensaje sistema'">
								<strong style="font-size: 0.8rem;"><i class="bx bx-cog"></i> Sistema</strong>
							  </div>
							  <!-- Mensaje del agente de IA -->
							  <div class="d-flex align-items-center gap-2 mb-1" v-else-if="objNotification.summary === 'mensaje ia'">
								<strong style="font-size: 0.85rem;">🤖 IA</strong>
							  </div>
							  <div class="d-flex align-items-center gap-2 mb-1" v-else>
								<div 
								  class="avatar avatar-xs" 
								  v-if="parametroNoDebeVerFoto === false"  
								>
								  <img src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/themplate-sneat-bootstrap-html-admin-template-v-1-1-1/sneat-bootstrap-html-admin-template/html/vertical-menu-template/../../assets/img/avatars/3.png" alt="Avatar" class="rounded-circle" />
								</div>
								<strong style="font-size: 0.9rem;">{{ objNotification.firstNameSource }}</strong>
							  </div>

							  <div style="white-space: pre-line; margin-bottom: 4px; font-size: 0.95rem;">
								  <div v-html="objNotification.message"></div>
								  
								  <template v-if="objNotification.title == 'image'">
									<br/>
									<!-- Imagen reciente: miniatura (fnCargarMiniaturas las carga una a una) -->
									<button
									  v-if="objNotification.showThumbnail && miniaturas[objNotification.notificationID] !== 'error'"
									  type="button"
									  class="conv-miniatura"
									  title="Ver imagen"
									  aria-label="Ver imagen"
									  :data-miniatura="objNotification.notificationID"
									  @click="openImageModal(objNotification.subject)"
									>
									  <img v-if="miniaturas[objNotification.notificationID]" :src="miniaturas[objNotification.notificationID]" alt="" />
									  <i v-else class="bx bx-image"></i>
									</button>
									<span 
									  v-else
									  class="badge bg-light text-primary cursor-pointer mt-1" 
									  @click="openImageModal(objNotification.subject)"
									><i class="bx bx-image"></i> Ver imagen</span>
								  </template> 								
								  <template v-else-if="objNotification.title == 'audio'">
									  <br/>
									  <span 
										  class="badge bg-light text-primary cursor-pointer mt-1" 
										  @click="openImageModalAudio(objNotification.subject)"
									  ><i class="bx bx-volume-full"></i> Escuchar</span>
								  </template>
								  <template v-else-if="objNotification.title == 'video'">
									  <br/>
									  <span 
										  class="badge bg-light text-primary cursor-pointer mt-1" 
										  @click="openImageModalVideo(objNotification.subject)"
									  ><i class="bx bx-video"></i> Ver video</span>
								  </template>
								  <template v-else-if="objNotification.title == 'pdf'">
									  <br/>
									  <span 
										  class="badge bg-light text-primary cursor-pointer mt-1" 
										  @click="openImageModalDownloadDocument(objNotification.subject)"
									  ><i class="bx bx-file"></i> Documento</span>
								  </template>
								  <template v-else-if="objNotification.title == 'document'">
									  <br/>
									  <span 
										  class="badge bg-light text-primary cursor-pointer mt-1" 
										  @click="openImageModalDownloadDocument(objNotification.subject)"
									  ><i class="bx bx-file"></i> Documento</span>
								  </template>
							  </div>
								
							  <div class="message-time">
								  {{ objNotification.createdOnFormato12H }}
								  <!-- Eliminar mensaje: solo el autor, isAdmin o isAdminCompany -->
								  <span
									  v-if="objNotification.canDelete"
									  class="badge bg-label-danger cursor-pointer ms-2"
									  title="Eliminar mensaje"
									  @click="fnConfirmarEliminarMensaje(objNotification)"
								  ><i class="bx bx-trash"></i> Eliminar</span>
							  </div>
						  </div>
						</div>
					  </div>

			<!-- Área de envío de mensajes -->
			<div class="message-input-area">
				<div class="mb-2" v-if="archivosChat.length || txtTab1AudioBlob">
						  <!-- Imágenes y documentos por enviar -->
						<div v-if="archivosChat.length" class="conv-adjuntos">
							<div v-for="a in archivosChat" :key="a.id" class="conv-adjunto" :title="a.file.name">
								<img v-if="a.preview" :src="a.preview" :alt="a.file.name" />
								<span v-else class="conv-adjunto-doc"><i class="bx bx-file"></i><small>{{ a.file.name }}</small></span>
								<button type="button" :disabled="guardando" @click="fnQuitarArchivo('archivosChat', a.id)" title="Quitar" :aria-label="'Quitar ' + a.file.name"><i class="bx bx-x"></i></button>
							</div>
						</div>
						  <small v-if="progresoEnvio" class="text-muted" role="status">{{ progresoEnvio }}</small>
						  
						  <!-- Preview de audio grabado -->
						  <div v-if="txtTab1AudioBlob" class="mt-2">
							<span class="badge badge-file">
							  <i class="bx bx-microphone"></i> Audio grabado ({{ recordingTime }}s)
							</span>
							<button 
							  type="button" 
							  class="btn btn-sm btn-danger ms-2"
							  :disabled="guardando"
							  @click="clearRecordedAudio"
							>
							  <i class="bx bx-x"></i>
							</button>
						  </div>
				</div>
				<div class="conv-escribir">
					<!-- Grabando: indicador y botón para detener -->
					<template v-if="isRecording">
						<div class="audio-recording-indicator flex-grow-1">
						  <span class="recording-dot"></span>
						  <span>Grabando audio... {{ recordingTime }}s</span>
						</div>
						<button type="button" class="conv-icono btn-recording" @click="stopRecording" title="Detener" aria-label="Detener grabación">
							<i class="bx bx-stop"></i>
						</button>
					</template>
					<template v-else>
						<label class="conv-icono" title="Adjuntar imágenes o documentos">
							<i class="bx bx-paperclip"></i>
							<input type="file" class="visually-hidden" aria-label="Adjuntar imágenes o documentos" multiple accept="image/png,image/jpeg,image/webp,application/pdf" :disabled="guardando" @change="fnSeleccionarArchivos($event, 'archivosChat')" />
						</label>
						<textarea
							class="form-control"
							id="txtTab1Message"
							ref="txtTab1Message"
							rows="1"
							autocomplete="off"
							v-model="txtTab1Message"
							:readonly="guardando"
							@paste="fnPegarArchivos($event, 'archivosChat')"
							placeholder="Escribe tu mensaje..."
							aria-label="Escribe tu mensaje"
						></textarea>
						<button v-if="hayBorrador && !guardando" type="button" class="conv-icono" @click="clearTab1Message" title="Limpiar" aria-label="Limpiar">
							<i class="bx bx-eraser"></i>
						</button>
						<button v-if="!hayBorrador" type="button" class="conv-icono" @click="startRecording" title="Grabar Audio" aria-label="Grabar Audio">
							<i class="bx bx-microphone"></i>
						</button>
						<button type="button" class="conv-icono enviar" :disabled="guardando" @click="fnEnviarMensajeTab1" title="Enviar" aria-label="Enviar">
							<span v-if="guardando" class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
							<i v-else class="bx bxs-send"></i>
						</button>
					</template>
				</div>
			</div>
		</section>

		<!-- Panel derecho: datos del cliente -->
		<aside class="conv-panel conv-panel-derecho" :class="{ abierto: panelCliente }" aria-label="Datos del cliente">
			<div class="conv-panel-titulo">
				<h5><i class="bx bx-user-circle"></i> Cliente</h5>
				<button type="button" class="btn-close" @click="panelCliente = false" aria-label="Cerrar"></button>
			</div>
			<div class="conv-panel-cuerpo">
			  <div class="mb-3">
				<label for="txtTab2CustomerName" class="form-label text-dark fw-bold">
					<?php echo getBahavioSession(
						$company->type,
						"app_cxc_conversation",
						"labelNombre",
						"Nombre",
						$objListCompanyPageSetting
					); ?>
				</label>
				<input
				  type="email"
				  class="form-control"
				  id="txtTab2CustomerName"
				  v-model="txtTab2CustomerName"
				  placeholder="nombre" 
				/>
			  </div>
			  <div class="mb-3">
				<label for="txtTab2CustomerPhone" class="form-label text-dark fw-bold">
					<?php echo getBahavioSession(
						$company->type,
						"app_cxc_conversation",
						"labelTelefono",
						"Telefono",
						$objListCompanyPageSetting
					); ?>
				</label>
				<input
				  class="form-control"
				  type="text"
				  id="txtTab2CustomerPhone"
				  v-model="txtTab2CustomerPhone"
				  placeholder="88888888" 
				/>
			  </div>
			  
			  <!-- Users List -->
			  <!--
			  <div class="mb-3">
				  <label for="selectpickerMultiple" class="form-label">Colaboradores</label>
				  <select
					id="selectpickerMultiple"
					class="selectpicker w-100"
					data-style="btn-default"
					multiple
					v-model="txtTab2ListEmployerAsigned"
					data-icon-base="bx"
					data-tick-icon="bx-check text-primary"
				  >
					<option
						v-for="(objEmployer, index) in txtTab2ListEmployer"  
						:key="index"
						:value="objEmployer.entityID"  
						>{{ objEmployer.firstName }}</option>
						
				  </select>
                        
			  </div>
			  -->
			  
			  <div class="mb-3">
				  <div id="lblAccionConversacion" class="form-label text-dark fw-bold">
					<?php echo getBahavioSession(
						$company->type,
						"app_cxc_conversation",
						"labelAccion",
						"Accion",
						$objListCompanyPageSetting
					); ?>
				  </div>
				  <!-- Solo queda marcada; se ejecuta al presionar Guardar -->
				  <div class="conv-acciones" role="radiogroup" aria-labelledby="lblAccionConversacion">
					<label
						v-for="objWorkflowStage in txtTab2ListWorkflowStage"
						:key="objWorkflowStage.workflowStageID"
						class="conv-accion"
						:class="[objWorkflowStage.clase, { marcada: txtTab2WorkflowStageID === objWorkflowStage.workflowStageID }]"
					>
						<input type="radio" class="visually-hidden" name="txtAccionConversationID" :value="objWorkflowStage.workflowStageID" v-model="txtTab2WorkflowStageID" />
						<i class="bx" :class="objWorkflowStage.icono" aria-hidden="true"></i> {{ objWorkflowStage.name }}
					</label>
				  </div>
				  <small v-if="txtTab2WorkflowStageID === 206" class="text-danger d-block mt-1">La conversación se cerrará al presionar Guardar.</small>
			  </div>
			  
			  <div class="mb-3">
				  <label for="txtTab2CategoryID" class="form-label text-dark fw-bold"><?php echo getBehavio($company->type,"app_cxc_customer","Categoria",""); ?></label>
				  <select class="form-select" 
					id="txtTab2CategoryID" aria-label="Categoría"
					v-model="txtTab2CategoryID"
				  >
					<option value="">Seleccione</option>
					<option
						v-for="(objCategory, index) in txtTab2ListCategoryID"  
						:key="index"
						:value="objCategory.catalogItemID"  
						>{{ objCategory.name }}</option>
						
				  </select>
			  </div>
			  
			  <div class="mb-3">
				  <label for="txtTab2StatusID" class="form-label text-dark fw-bold">
					<?php echo getBahavioSession(
						$company->type,
						"app_cxc_conversation",
						"labelEstado",
						"Estado",
						$objListCompanyPageSetting
					); ?>
				  </label>
				  <select class="form-select" 
					id="txtTab2StatusID" aria-label="Estado"
					v-model="txtTab2StatusID"
				  >
					<option value="">Seleccione</option>
					<option
						v-for="(objStatus, index) in txtTab2ListWorkflowStageCustomer"  
						:key="index"
						:value="objStatus.workflowStageID"  
						>{{ objStatus.name }}</option>
						
				  </select>
			  </div>
			  
			  <div class="mb-3">
				  <label for="txtTab2SubCategoryID" class="form-label text-dark fw-bold">
					<?php echo getBahavioSession(
						$company->type,
						"app_cxc_conversation",
						"labelSubCategoria",
						"Sub Categoría",
						$objListCompanyPageSetting
					); ?>
				  </label>
				  <select class="form-select" 
					id="txtTab2SubCategoryID" aria-label="Sub Categoría"
					v-model="txtTab2SubCategoryID"
				  >
					<option value="">Seleccione</option>
					<option
						v-for="(objSubCategory, index) in txtTab2ListSubCategoryID"  
						:key="index"
						:value="objSubCategory.catalogItemID"  
						>{{ objSubCategory.name }}</option>
						
				  </select>
			  </div>
			  
			  <div class="mb-3">
				<label for="txtTab2Budget" class="form-label text-dark fw-bold">
					<?php echo getBahavioSession(
						$company->type,
						"app_cxc_conversation",
						"labelPresupuesto",
						"Presupuesto U$",
						$objListCompanyPageSetting
					); ?>
				</label>
				<input
				  type="text"
				  class="form-control"
				  id="txtTab2Budget"
				  v-model="txtTab2Budget" 
				  placeholder="Budget" 
				/>
			  </div>
			  
			  <div class="mb-3">
				<label for="txtTab2Location" class="form-label text-dark fw-bold"><?php echo getBehavio($company->type,"app_cxc_customer","txtDomicilio","Domicilio"); ?></label>
				<input
				  type="text"
				  class="form-control"
				  id="txtTab2Location"
				  v-model="txtTab2Location"
				  placeholder="Location" 
				/>
			  </div>
			  
			  <div class="mb-3">
				<label for="txtTab2Reference1" class="form-label text-dark fw-bold"><?php echo getBehavio($company->type,"app_cxc_customer","Referencia1",""); ?></label>
				<input
				  type="text"
				  class="form-control"
				  id="txtTab2Reference1"
				  v-model="txtTab2Reference1"
				  placeholder="Referencia 1" 
				/>
			  </div>
			  
			  <div class="mb-3">
				<div class="form-check">
				  <input
					class="form-check-input"
					type="checkbox"
					id="txtTab2AllowWhatsappCollection"
					v-model="txtTab2AllowWhatsappCollection"
				  />
				  <label class="form-check-label text-dark fw-bold" for="txtTab2AllowWhatsappCollection">
					<?php echo getBahavioSession(
						$company->type,
						"app_cxc_conversation",
						"labelPermiteCobroPorWhatsapp",
						"Permite cobro por WhatsApp",
						$objListCompanyPageSetting
					); ?>
				  </label>
				</div>
			  </div>

				<!-- Colaboradores asignados -->
				<button type="button" class="btn btn-outline-primary w-100 d-flex justify-content-between align-items-center mb-2" style="min-height: 44px;" :aria-expanded="verColaboradores" @click="verColaboradores = !verColaboradores">
					<span><i class="bx bx-group me-1"></i> Colaboradores ({{ txtTab2ListEmployerAsigned.length }})</span>
					<i class="bx" :class="verColaboradores ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
				</button>
				<div v-show="verColaboradores">
					<template v-for="(row, rowIndex) in txtTab2ListEmployer" :key="rowIndex">
						<label class="conv-colaborador" v-for="collaborator in row" :key="collaborator.entityID">
							<input
							  type="checkbox"
							  class="form-check-input"
							  :value="collaborator.entityID"
							  v-model="txtTab2ListEmployerAsigned"
							/>
							<span>{{ collaborator.firstName }}</span>
						</label>
					</template>
				</div>
			</div>
			<div class="conv-panel-pie">
				<button type="button" class="btn btn-primary" :disabled="guardando" @click="fnGuardarCliente">
				  <span v-if="guardando" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
				  <span v-else class="tf-icons bx bx-save"></span>&nbsp; Guardar
				</button>
			</div>
		</aside>

		<!-- Avisos flotantes -->
		<div class="conv-avisos" style="z-index: 60;" aria-live="polite">
			<div class="conv-espere" v-if="mostrarWaite">
				<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
				Espere un momento...
			</div>
			<div v-if="mostrarAlerta"
				 class="alert alert-dismissible"
				 role="alert"
				 :class="error ? 'alert-danger' : 'alert-success' "
			>
				{{ message }}
				<button type="button"
						class="btn-close"
						@click="mostrarAlerta = false"
						aria-label="Close"></button>
			</div>
		</div>
	</div>

	<!-- Confirmacion de acciones del agente de IA -->
	<div class="modal fade" id="modalConfirmarAccionIA" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
		  <div class="modal-content">
			<div class="modal-header">
			  <h5 class="modal-title">🤖 {{ accionIA === 'tomar' ? 'Tomar conversación' : 'Marcar atendida por IA' }}</h5>
			  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
			</div>
			<div class="modal-body">
			  <p class="mb-0" v-if="accionIA === 'tomar'">La IA dejará de contestar en esta conversación y la atenderás tú.</p>
			  <p class="mb-0" v-else>La conversación se cerrará como atendida por la IA. El próximo mensaje del cliente abrirá una conversación nueva que atenderá la IA.</p>
			</div>
			<div class="modal-footer">
			  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
			  <button type="button" class="btn btn-primary" :disabled="procesandoIA" @click="fnEjecutarAccionIA">
				<span v-if="procesandoIA" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
				Confirmar
			  </button>
			</div>
		  </div>
		</div>
	</div>

	<!-- Confirmacion para eliminar un mensaje de la conversacion -->
	<div class="modal fade" id="modalConfirmarEliminarMensaje" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
		  <div class="modal-content">
			<div class="modal-header">
			  <h5 class="modal-title"><i class="bx bx-trash"></i> Eliminar mensaje</h5>
			  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
			</div>
			<div class="modal-body">
			  <p class="mb-2">El mensaje se eliminará de la conversación en posMe y, si es posible, también del WhatsApp del cliente (WhatsApp solo permite borrar mensajes recientes).</p>
			  <div class="border rounded p-2 bg-light" style="white-space: pre-line; max-height: 150px; overflow-y: auto; word-break: break-word;" v-if="mensajeEliminar">
				<div v-html="mensajeEliminar.message"></div>
			  </div>
			</div>
			<div class="modal-footer">
			  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
			  <button type="button" class="btn btn-danger" :disabled="eliminandoMensaje" @click="fnEliminarMensaje">
				<span v-if="eliminandoMensaje" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
				Eliminar
			  </button>
			</div>
		  </div>
		</div>
	</div>

	<!-- Add New Credit Card Modal -->
	<div class="modal fade" id="addNewCCModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-fullscreen">
		  <div class="modal-content visor-imagen">
			<div class="visor-imagen-barra">
			  <button type="button" title="Alejar" aria-label="Alejar" :disabled="modalImageZoom <= 1" @click="fnZoomImagen(modalImageZoom - 0.5)"><i class="bx bx-minus"></i></button>
			  <button type="button" title="Ajustar a la pantalla" @click="fnZoomImagen(1)">{{ Math.round(modalImageZoom * 100) }}%</button>
			  <button type="button" title="Acercar" aria-label="Acercar" :disabled="modalImageZoom >= 6" @click="fnZoomImagen(modalImageZoom + 0.5)"><i class="bx bx-plus"></i></button>
			  <button type="button" title="Cerrar" aria-label="Cerrar" data-bs-dismiss="modal"><i class="bx bx-x"></i></button>
			</div>
			<div class="visor-imagen-area"
				 ref="visorImagen"
				 :class="{ 'visor-imagen-ampliada': modalImageZoom > 1 }"
				 @wheel.prevent="fnZoomImagen(modalImageZoom * ($event.deltaY < 0 ? 1.2 : 1 / 1.2), $event)"
				 @dblclick="fnZoomImagen(modalImageZoom > 1 ? 1 : 2.5, $event)"
				 @mousedown.prevent="fnArrastrarImagen"
				 @touchstart="fnPellizcarImagen"
				 @touchmove="fnPellizcarImagen">
			   <img :src="modalImageSrc"
					:style="{ width: (modalImageZoom * 100) + '%', height: (modalImageZoom * 100) + '%' }"
					alt="Imagen de la conversación"
					draggable="false" />
			</div>
		  </div>
		</div>
	</div>
	<!--/ Add New Credit Card Modal -->
	
	<!-- Add New Credit Card Modal -->
	<div class="modal fade" id="addNewCCModalAudio" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered1 modal-simple modal-add-new-cc">
		  <div class="modal-content p-3 p-md-5">
			<div class="modal-body text-center">
			   <audio 
					v-if="audioUrl"
					ref="audioPlayer"
		  
					controls 
					autoplay 
					style="width:100%"
				>
				  <source :src="audioUrl" type="audio/ogg">
				  Tu navegador no soporta audio.
			   </audio>
			</div>
		  </div>
		</div>
	</div>

	<!-- Reproductor de video de la conversación: pantalla completa, sin márgenes -->
	<div class="modal fade" id="modalVideoConversacion" tabindex="-1" aria-label="Video de la conversación" aria-hidden="true">
		<div class="modal-dialog modal-fullscreen">
		  <div class="modal-content visor-imagen">
			<div class="visor-imagen-barra">
			  <!-- Descargar: alternativa si el navegador no reproduce el formato (ej. HEVC de iPhone) -->
			  <button type="button" title="Descargar" aria-label="Descargar" @click="openImageModalDownloadDocument(videoUrl)"><i class="bx bx-download"></i></button>
			  <button type="button" title="Cerrar" aria-label="Cerrar" data-bs-dismiss="modal"><i class="bx bx-x"></i></button>
			</div>
			<video
				v-if="videoUrl"
				:src="videoUrl"
				controls
				autoplay
				playsinline
				style="width:100%; height:100%; object-fit:contain"
			>Tu navegador no soporta video.</video>
		  </div>
		</div>
	</div>
	<!--/ Add New Credit Card Modal -->
	  
</div>