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
			<button class="btn btn-success w-100 mb-2" @click="fnAplicarCambiosConversaciones" >Aplicar</button>
			<button class="btn btn-danger w-100 mb-3" @click="fnLimpiarCambiosConversaciones" >Cancelar</button>

			<!-- Checkboxes -->
			<div class="form-check">
			  <input class="form-check-input" type="checkbox" id="chk1" v-model="marcarLeido" >
			  <label class="form-check-label" for="chk1">
				Marcar todos como leido
			  </label>
			</div>

			<div class="form-check">
			  <input class="form-check-input" type="checkbox" id="chk2" v-model="marcarCerrados" >
			  <label class="form-check-label" for="chk2">
				Cerrar todas las conversaciones
			  </label>
			</div>
			
			<div class="form-check">
			  <input class="form-check-input" type="checkbox" id="chk3" v-model="nuevaConversacion" >
			  <label class="form-check-label" for="chk3">
				Nueva conversacion
			  </label>
			</div>

			<!-- Filtros de la lista (se aplican al instante sobre la pestaña activa) -->
			<hr class="my-3" />
			<div class="d-flex justify-content-between align-items-center mb-2">
				<h6 class="mb-0">Filtrar</h6>
				<button type="button" class="btn btn-sm btn-outline-secondary" @click="fnLimpiarFiltros" :disabled="cantidadFiltrosActivos === 0">Limpiar filtros</button>
			</div>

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
		<a class="navbar-brand" href="javascript:void(0)">Buscar</a>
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

		  <form class="d-flex">
			<div class="input-group">
			  <span class="input-group-text"><i class="tf-icons bx bx-search"></i></span>
			  <input type="text" class="form-control" placeholder="Search..."   v-model="txtCustomerFind" />
			</div>
		  </form>
		</div>
	  </div>
	</nav>

	<!-- Role cards -->
	<div class="row g-3">
	
		    <div class=""				
				:class="mostrarAlerta ? '' : 'd-none' " 
			>		    	
		    	<div class="card-body">
		    	  <div class="demo-inline-spacing">
		    		
		    		<button class="btn btn-linkedin" type="button" disabled>
		    		  <span class="spinner-border" role="status" aria-hidden="true"></span>
		    		  Espere un momento...
		    		</button>
		    	  </div>
		    	</div>
		    </div>
		  
			
			<!-- Tarjeta compacta de conversación (misma para Iniciar, Mias y Todas) -->
			<div
				class="col-xl-3 col-lg-4 col-md-6 col-12"
				v-for="objConversation in objListConversationFilter"
			>
			  <a
				:href="'<?php echo  base_url() ?>' + '/app_cxc_conversation/edit/entityID/' + objConversation.entityID"
				class="card conv-card h-100"
				:class="{'conv-card-unread': objConversation.messgeConterNotRead > 0}"
				:style="fnEstiloTarjeta(objConversation)"
			  >
				<div class="card-body">
				  <!-- Fila 1: teléfono + fecha de última actividad -->
				  <div class="d-flex justify-content-between align-items-center gap-2">
					<span class="conv-phone text-truncate"><i class="bx bx-phone"></i> {{ objConversation.phoneNumber }}</span>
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
					<span>Cód: <b>{{ objConversation.customerNumber }}</b></span>
					<span
						v-if="objConversation.subCategoria"
						class="badge"
						:class="{
							'bg-success': objConversation.subCategoria === 'CLIENTE',
							'bg-info': objConversation.subCategoria === 'CONTACTO',
							'bg-secondary': objConversation.subCategoria !== 'CLIENTE' && objConversation.subCategoria !== 'CONTACTO'
						}"
					>{{ objConversation.subCategoria }}</span>
				  </div>

				  <!-- Fila 3b: estado del cliente (ej. EN SEGUIMIENTO), con color según el estado -->
				  <div class="mt-1" v-if="fnTextoEstado(objConversation.estado) !== ''">
					<span
						class="conv-estado text-truncate"
						:style="fnEstiloEstado(objConversation.estado)"
						:title="'Estado: ' + fnTextoEstado(objConversation.estado)"
					><i class="bx bx-flag"></i> {{ fnTextoEstado(objConversation.estado) }}</span>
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
				</div>
			  </a>
			</div>
			
			
	</div>
	<!--/ Role cards -->

</div>

<script>
  var offcanvas;
  window.onload = () => {
    offcanvas = new bootstrap.Offcanvas('#sidebarOpciones');    
  };
</script>