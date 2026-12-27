<style>
#app { 
	visibility: hidden; 
}
.layout-navbar-fixed .layout-wrapper:not(.layout-horizontal):not(.layout-without-menu) .layout-page {
  padding-top: 0px !important;
}
.layout-navbar-fixed .layout-wrapper:not(.layout-without-menu) .layout-page {
  padding-top: 0px !important;
}

.btn-sidebar 
{
	z-index: 1055; /* mayor que navbar, dropdowns, etc */
}

.btn-sidebar-tab 
{
  z-index: 1055;

  /* Tamaño */
  width: 48px;
  height: 56px;

  /* Pegado a la derecha */
  right: 0;
  padding: 0;

  /* Forma */
  border-radius: 12px 0 0 12px;

  /* Centrar icono */
  display: flex;
  align-items: center;
  justify-content: center;

  /* Quitar sombras raras si hay */
  box-shadow: 0 2px 8px rgba(0,0,0,.25);
}

.btn-sidebar-tab:hover {
  background-color: #0b5ed7; /* azul bootstrap más oscuro */
}

.btn-sidebar-tab {
  margin-right: -1px;
}


</style>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<div id='app' >
	
	<button class="btn btn-primary position-fixed top-50 end-0 translate-middle-y btn-sidebar-tab"
			data-bs-toggle="offcanvas"
			data-bs-target="#sidebarOpciones">
		<i class="bi bi-tools"></i>
		<!-- Indicador de filtros activos -->
		<span v-if="cantidadFiltrosActivos > 0" class="position-absolute top-0 start-0 badge rounded-pill bg-danger">{{ cantidadFiltrosActivos }}</span>
	</button>


	<div class="offcanvas offcanvas-end" tabindex="-1" id="sidebarOpciones">
		  <div class="offcanvas-header">
			<h5 class="offcanvas-title">Opciones</h5>
			<button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
		  </div>

		  <div class="offcanvas-body">
			
			<!-- Botones -->
			<button class="btn btn-success w-100 mb-2" @click="fnAplicarCambiosConversaciones" :disabled="aplicandoCambios || totalPorCerrar !== null">
				<span v-if="aplicandoCambios" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Aplicar
			</button>
			<button class="btn btn-danger w-100 mb-3" @click="fnLimpiarCambiosConversaciones" >Cancelar</button>

			<div v-if="mensajeOpciones" class="alert alert-warning py-2" role="alert">{{ mensajeOpciones }}</div>

			<!-- Confirmación con la cantidad real antes de cerrar -->
			<div v-if="totalPorCerrar !== null" class="alert alert-danger" role="alert">
				<div class="mb-2">Se cerrarán <b>{{ totalPorCerrar }}</b> conversaciones. ¿Desea continuar?</div>
				<div class="d-flex gap-2">
					<button type="button" class="btn btn-danger flex-fill" @click="fnEjecutarCambiosConversaciones" :disabled="aplicandoCambios">Sí, cerrar</button>
					<button type="button" class="btn btn-outline-secondary flex-fill" @click="totalPorCerrar = null" :disabled="aplicandoCambios">No</button>
				</div>
			</div>

			<!-- Checkboxes -->
			<div class="form-check">
			  <input class="form-check-input" type="checkbox" id="chk1" v-model="marcarLeido" >
			  <label class="form-check-label" for="chk1">
				Marcar todos como leido
			  </label>
			</div>

			<div class="form-check">
			  <input class="form-check-input" type="checkbox" id="chk3" v-model="nuevaConversacion" >
			  <label class="form-check-label" for="chk3">
				Nueva conversacion
			  </label>
			</div>

			<!-- Cerrar conversaciones: los checks se combinan (debe cumplir todos los marcados) -->
			<hr class="my-3" />
			<h6 class="mb-1">Cerrar conversaciones</h6>
			<small class="text-muted d-block mb-2">Puede marcar una o varias opciones. Se cierran solo las que cumplan todas las marcadas a la vez.</small>

			<div class="form-check mb-2">
			  <input class="form-check-input" type="checkbox" id="chk2" v-model="marcarCerrados" >
			  <label class="form-check-label" for="chk2">Cerrar todas las conversaciones</label>
			</div>
			<div class="form-check mb-2">
			  <input class="form-check-input" type="checkbox" id="chkCerrarMias" v-model="cerrarAsignadasAMi" >
			  <label class="form-check-label" for="chkCerrarMias">Cerrar las asignadas a mí</label>
			</div>
			<div class="form-check mb-2">
			  <input class="form-check-input" type="checkbox" id="chkCerrarEstado" v-model="cerrarPorEstado" >
			  <label class="form-check-label" for="chkCerrarEstado">Cerrar las de clientes en estado</label>
			  <select class="form-select mt-1" v-model="cerrarEstado" @change="cerrarPorEstado = cerrarEstado !== ''" aria-label="Estado del cliente" autocomplete="off">
				<option value="">Seleccione...</option>
				<option v-for="estado in listaEstadoCliente" :key="estado" :value="estado">{{ estado }}</option>
			  </select>
			</div>
			<div class="form-check mb-2">
			  <input class="form-check-input" type="checkbox" id="chkCerrarDias" v-model="cerrarSinInteraccion" >
			  <label class="form-check-label" for="chkCerrarDias">Cerrar las que no tienen interacción</label>
			  <div class="input-group mt-1">
				<span class="input-group-text">Más de</span>
				<input type="number" class="form-control" min="1" max="3650" step="1" inputmode="numeric" v-model.number="cerrarDias" aria-label="Días sin interacción" autocomplete="off" />
				<span class="input-group-text">días</span>
			  </div>
			</div>

			<!-- Filtros de la lista (se aplican al instante sobre la pestaña activa) -->
			<hr class="my-3" />
			<div class="d-flex justify-content-between align-items-center mb-2">
				<h6 class="mb-0">Filtrar</h6>
				<button type="button" class="btn btn-sm btn-outline-secondary" @click="fnLimpiarFiltros" :disabled="cantidadFiltrosActivos === 0">Limpiar filtros</button>
			</div>

			<!-- Pestañas: todas, no leídas y no contestadas -->
			<ul class="nav nav-pills nav-fill flex-nowrap gap-1 mb-3">
				<li class="nav-item" v-for="opcion in opcionesAtencion" :key="opcion.valor">
					<button
						type="button"
						class="nav-link w-100 h-100 px-1 py-2 small"
						:class="{ active: filtroAtencion === opcion.valor }"
						:aria-pressed="filtroAtencion === opcion.valor"
						@click="filtroAtencion = opcion.valor"
					>{{ opcion.texto }} ({{ opcion.cantidad }})</button>
				</li>
			</ul>

			<form autocomplete="off" @submit.prevent>
				<div class="mb-2">
					<label class="form-label" for="cmbFiltroEstado">Estado</label>
					<select id="cmbFiltroEstado" class="form-select" v-model="filtroEstado" autocomplete="off">
						<option value="">Todos</option>
						<option v-for="opcion in opcionesEstado" :key="opcion" :value="opcion">{{ opcion }}</option>
					</select>
				</div>
				<div class="mb-2">
					<label class="form-label" for="cmbFiltroCategoria">Categoría</label>
					<select id="cmbFiltroCategoria" class="form-select" v-model="filtroCategoria" autocomplete="off">
						<option value="">Todas</option>
						<option v-for="opcion in opcionesCategoria" :key="opcion" :value="opcion">{{ opcion }}</option>
					</select>
				</div>
				<div class="mb-2">
					<label class="form-label" for="cmbFiltroSubCategoria">Subcategoría</label>
					<select id="cmbFiltroSubCategoria" class="form-select" v-model="filtroSubCategoria" autocomplete="off">
						<option value="">Todas</option>
						<option v-for="opcion in opcionesSubCategoria" :key="opcion" :value="opcion">{{ opcion }}</option>
					</select>
				</div>
			</form>
			<small class="text-muted">Mostrando {{ objListConversationFilter.length }} de {{ objListConversation.length }}</small>

		  </div>
	</div>



	<nav class="navbar navbar-example navbar-expand-lg bg-danger">
	  <div class="container-fluid">
		<a class="navbar-brand" href="javascript:void(0)" @click="fnBuscar">Buscar</a>
		<button
		  class="navbar-toggler"
		  type="button"
		  data-bs-toggle="collapse"
		  data-bs-target="#navbar-ex-4"
		>
		  <span class="navbar-toggler-icon"></span>
		</button>

		<div class="collapse navbar-collapse" id="navbar-ex-4">
		 
		  <div class="navbar-nav me-auto">
			<a 
				class="nav-item nav-link" 
				href="javascript:void(0)"
				:class="{ active: activeTab === 'LISTA DE CLIENTES PARA CREAR CONVERSACIONES' }"     
				@click="handleClick('LISTA DE CLIENTES PARA CREAR CONVERSACIONES')"
			>Iniciar</a>
			<a 
				class="nav-item nav-link" 
				href="javascript:void(0)"
				:class="{ active: activeTab === 'LISTA DE CONVERSACIONES MIAS' }"
				@click="handleClick('LISTA DE CONVERSACIONES MIAS')"
			>Mias</a>
			<a 
				v-if="permisoParaVerTodasLasActivas"
				class="nav-item nav-link" 
				href="javascript:void(0)"
				:class="{ active: activeTab === 'activas' }"
				@click="handleClick('activas')"
			>Todas</a>
		  </div>

		  <form class="d-flex" autocomplete="off" @submit.prevent="fnBuscar">
			<div class="input-group">
			  <span class="input-group-text">
				<span v-if="esPestanaIniciar && consultaEnCurso" class="spinner-border spinner-border-sm" role="status" aria-label="Buscando"></span>
				<i v-else class="tf-icons bx bx-search"></i>
			  </span>
			  <input type="text" class="form-control" ref="txtBuscar" :placeholder="esPestanaIniciar ? 'Teléfono o nombre...' : 'Buscar...'" v-model="txtCustomerFind" />
			</div>
		  </form>
		</div>
	  </div>
	</nav>

	<div class="conv-cargando" v-if="mostrarAlerta" role="status">
		<div class="conv-cargando-caja">
			<span class="spinner-border" aria-hidden="true"></span>
			Cargando, espere un momento...
		</div>
	</div>

	<!-- Teléfono: acceso rápido a cada estado -->
	<div class="conv-estados" v-if="columnasEstado.length > 1">
		<button
			type="button"
			v-for="columna in columnasEstado"
			:key="columna.nombre"
			:data-estado="columna.nombre"
			:class="fnClaseTraslado(columna.nombre)"
			:style="{ backgroundColor: columna.color }"
			@click="fnIrAEstado(columna.nombre)"
		>{{ columna.nombre }} ({{ columna.conversaciones.length }})</button>
	</div>

	<!-- Tablero: una columna por estado del cliente, en el orden de tb_workflow_stage.sequence -->
	<div class="conv-tablero" ref="tablero">
		<div class="conv-vacio" v-if="columnasEstado.length === 0 && !mostrarAlerta">{{ textoListaVacia }}</div>

		<section
			class="conv-columna"
			v-for="columna in columnasEstado"
			:key="columna.nombre"
			:data-estado="columna.nombre"
			:class="fnClaseTraslado(columna.nombre)"
			:style="{ borderTopColor: columna.color }"
			:aria-label="'Estado ' + columna.nombre"
		>
			<div class="conv-columna-titulo">
				<span class="conv-punto" :style="{ backgroundColor: columna.color }"></span>
				<span class="text-truncate flex-grow-1" :title="columna.nombre">{{ columna.nombre }}</span>
				<span v-if="columna.noLeidos > 0" class="badge rounded-pill bg-danger" title="Mensajes sin leer">{{ columna.noLeidos }}</span>
				<span class="badge rounded-pill" :style="{ backgroundColor: columna.color }" title="Conversaciones">{{ columna.conversaciones.length }}</span>
			</div>

			<div class="conv-columna-tarjetas">
			<!-- Tarjeta compacta de conversación (misma para Iniciar, Mias y Todas) -->
			  <div
				v-for="objConversation in columna.conversaciones"
				:key="objConversation.entityID + '-' + objConversation.conversationID"
				class="card conv-card"
				:class="{'conv-card-unread': objConversation.messgeConterNotRead > 0, 'conv-card-origen': arrastre && arrastre.conversacion.entityID === objConversation.entityID}"
				:style="fnEstiloTarjeta(objConversation)"
				@pointerdown="fnPresionarTarjeta($event, objConversation)"
				@click="fnClicTarjeta(objConversation)"
			  >
				<div class="card-body">
				  <!-- Fila 1: teléfono + fecha de última actividad -->
				  <div class="d-flex justify-content-between align-items-center gap-2">
					<span class="conv-phone text-truncate" :title="objConversation.phoneNumber"><i class="bx bx-phone"></i> {{ objConversation.phoneNumber }}</span>
					<span class="conv-date text-nowrap">{{ objConversation.lastActivityOn }}</span>
				  </div>

				  <!-- Fila 2: nombre del cliente + contador de no leídos -->
				  <div class="d-flex justify-content-between align-items-center gap-2 mt-1">
					<span class="conv-name text-truncate" :title="objConversation.firstName">{{ objConversation.firstName }}</span>
					<span v-if="objConversation.messgeConterNotRead > 0" class="badge rounded-pill bg-danger">{{ objConversation.messgeConterNotRead }}</span>
				  </div>

				  <!-- Fila 3: id y código del cliente + tipo -->
				  <div class="conv-meta mt-1">
					<span>ID: <b>{{ objConversation.entityID }}</b></span>
					<span :title="objConversation.customerNumber">Cód: <b>{{ objConversation.customerNumber }}</b></span>
					<span
						v-if="objConversation.subCategoria"
						class="badge"
						:title="objConversation.subCategoria"
						:class="{
							'bg-success': objConversation.subCategoria === 'CLIENTE',
							'bg-info': objConversation.subCategoria === 'CONTACTO',
							'bg-secondary': objConversation.subCategoria !== 'CLIENTE' && objConversation.subCategoria !== 'CONTACTO'
						}"
					>{{ objConversation.subCategoria }}</span>
				  </div>

				  <!-- Fila 4: último mensaje (una línea) -->
				  <div class="conv-message text-truncate mt-1" :title="objConversation.lastMessage">{{ objConversation.lastMessage }}</div>

				  <!-- Fila 5: información de la IA -->
				  <div
					v-if="objConversation.aiStatus === 'activa' || objConversation.aiStatus === 'derivada'"
					class="conv-ai mt-2"
					:class="objConversation.aiStatus === 'activa' ? 'conv-ai-activa' : 'conv-ai-derivada'"
				  >
					<span class="text-nowrap">🤖 {{ objConversation.aiStatus === 'activa' ? 'IA atendiendo' : 'IA derivó' }}</span>
					<span v-if="objConversation.aiIntent" class="text-truncate" :title="objConversation.aiIntent">· {{ objConversation.aiIntent }}</span>
				  </div>
				  <!-- Fila 6: cómo abrir la conversación -->
				  <div class="conv-acciones">
					<button type="button" class="btn btn-primary" title="Abrir aquí" aria-label="Abrir aquí" @click.stop="fnAbrirModal(objConversation)">
						<i class="bx bx-window-open"></i>
					</button>
					<a class="btn btn-outline-primary" target="_blank" rel="noopener" :href="fnUrlConversacion(objConversation)" title="Abrir en nueva pestaña" aria-label="Abrir en nueva pestaña" @click.stop>
						<i class="bx bx-link-external"></i>
					</a>
					<!-- En Iniciar son clientes, no conversaciones abiertas -->
					<button v-if="!esPestanaIniciar" type="button" class="btn btn-outline-warning" title="Marcar como no leído" aria-label="Marcar como no leído" :disabled="marcandoNoLeido === objConversation.entityID" @click.stop="fnMarcarNoLeido(objConversation)">
						<i class="bx bx-envelope"></i>
					</button>
					<button v-if="!esPestanaIniciar" type="button" class="btn btn-outline-danger conv-btn-cerrar" title="Cerrar conversación" aria-label="Cerrar conversación" @click.stop="fnConfirmarCierre(objConversation)">
						<i class="bx bx-x-circle"></i>
					</button>
				  </div>
				  <div v-if="errorNoLeido && errorNoLeido.entityID === objConversation.entityID" class="text-danger small mt-1" role="alert">{{ errorNoLeido.mensaje }}</div>
				</div>
			  </div>
			</div>
		</section>
	</div>

	<!-- Tarjeta que sigue al puntero mientras se traslada -->
	<div v-if="arrastre" class="conv-fantasma" :style="{ transform: 'translate(' + arrastre.x + 'px,' + arrastre.y + 'px)' }" role="status">
		<b class="d-block text-truncate">{{ arrastre.conversacion.firstName || arrastre.conversacion.phoneNumber }}</b>
		<small>{{ textoArrastre }}</small>
	</div>

	<!-- Confirmar el traslado a otro estado -->
	<div class="modal fade" id="modalTraslado" tabindex="-1" data-bs-backdrop="static" aria-hidden="true" aria-labelledby="modalTrasladoTitulo">
		<div class="modal-dialog modal-dialog-centered">
			<form class="modal-content" autocomplete="off" @submit.prevent="fnTrasladar">
				<div class="modal-header">
					<h5 class="modal-title" id="modalTrasladoTitulo">Trasladar conversación</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancelar"></button>
				</div>
				<div class="modal-body" v-if="traslado">
					<p><b>{{ traslado.nombreCliente }}</b> pasará de <b>{{ traslado.origen || 'SIN ESTADO' }}</b> a <b>{{ traslado.destino.nombre }}</b>.</p>
					<label class="form-label" for="txtComentarioTraslado">Comentario (opcional)</label>
					<textarea class="form-control" id="txtComentarioTraslado" rows="3" maxlength="900" v-model="comentarioTraslado" :disabled="trasladando"></textarea>
					<div class="form-text">Se guarda como mensaje interno; no se envía al cliente.</div>
					<div v-if="errorTraslado" class="alert alert-danger py-2 mt-3 mb-0" role="alert">{{ errorTraslado }}</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
					<button type="submit" class="btn btn-primary" :disabled="trasladando">
						<span v-if="trasladando" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Trasladar
					</button>
				</div>
			</form>
		</div>
	</div>

	<!-- Confirmar el cierre de una conversación -->
	<div class="modal fade" id="modalCerrarConversacion" tabindex="-1" aria-hidden="true" aria-labelledby="modalCerrarConversacionTitulo">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="modalCerrarConversacionTitulo">Cerrar conversación</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancelar"></button>
				</div>
				<div class="modal-body" v-if="conversacionCerrar">
					<p class="mb-0">¿Desea cerrar la conversación con <b>{{ conversacionCerrar.firstName || conversacionCerrar.phoneNumber }}</b>?</p>
					<p class="mt-2 mb-0" v-if="conversacionCerrar.messgeConterNotRead > 0">Tiene mensajes sin leer; se marcarán como leídos.</p>
					<div v-if="errorCierre" class="alert alert-danger py-2 mt-3 mb-0" role="alert">{{ errorCierre }}</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
					<button type="button" class="btn btn-danger" @click="fnCerrarConversacion" :disabled="cerrandoConversacion">
						<span v-if="cerrandoConversacion" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Sí, cerrar
					</button>
				</div>
			</div>
		</div>
	</div>

	<!-- Modal con la conversación -->
	<div class="modal fade conv-modal" id="modalConversacion" tabindex="-1" aria-hidden="true" aria-labelledby="modalConversacionTitulo">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title text-truncate" id="modalConversacionTitulo">{{ conversacionModal ? conversacionModal.firstName : '' }}</h5>
					<a v-if="conversacionModal" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center" target="_blank" rel="noopener" :href="fnUrlConversacion(conversacionModal)" title="Abrir en una nueva pestaña" aria-label="Abrir en una nueva pestaña" @click="fnCerrarModal">
						<i class="bx bx-link-external"></i><span class="d-none d-md-inline ms-1">Nueva pestaña</span>
					</a>
					<button type="button" class="btn btn-sm btn-label-secondary btn-cerrar" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar"><i class="bx bx-x"></i></button>
				</div>
				<div class="modal-body">
					<!-- Se crea al abrir y se destruye al cerrar, para que no siga consultando mensajes -->
					<iframe v-if="conversacionModal" :key="conversacionModal.entityID" :src="fnUrlConversacion(conversacionModal)" title="Conversación con el cliente" allow="microphone; autoplay; clipboard-write"></iframe>
				</div>
			</div>
		</div>
	</div>

</div>

<script>
  var offcanvas;
  window.onload = () => {
    offcanvas = new bootstrap.Offcanvas('#sidebarOpciones');    
  };
</script>