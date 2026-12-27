<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<style>
	/* Tarjetas compactas de conversación (pestañas Iniciar, Mias y Todas) */
	.conv-card                  { color: #566a7f; border-left: 4px solid transparent; transition: box-shadow .15s, transform .15s; }
	.conv-card:hover            { color: #566a7f; box-shadow: 0 4px 12px rgba(67, 89, 113, .2); transform: translateY(-1px); }
	.conv-card .card-body       { padding: .65rem .8rem; }
	.conv-card-unread           { border-left-color: #ffab00; background-color: #fff6e0; }
	.conv-phone                 { font-weight: 700; font-size: .85rem; color: #696cff; }
	.conv-date                  { font-size: .7rem; color: #a1acb8; }
	.conv-name                  { font-weight: 600; font-size: .95rem; color: #233446; }
	.conv-meta                  { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem .6rem; font-size: .72rem; color: #8592a3; }
	.conv-meta > span           { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
	.conv-meta .badge           { font-size: .6rem; font-weight: 500; }
	.conv-message               { min-height: 1.2rem; font-size: .78rem; color: #697a8d; }
	.conv-ai                    { display: flex; gap: .3rem; align-items: center; min-width: 0; font-size: .7rem; padding: .2rem .45rem; border-radius: .35rem; color: #fff; }
	.conv-ai-activa             { background-color: #7c3aed; }
	.conv-ai-derivada           { background-color: #a78bfa; }
	.conv-acciones              { display: flex; gap: .4rem; margin-top: .55rem; }
	.conv-acciones .btn         { flex: 1 1 0; display: inline-flex; align-items: center; justify-content: center; gap: .3rem; min-height: 38px; padding: .25rem .4rem; font-size: .78rem; white-space: nowrap; }

	.conv-acciones .conv-btn-cerrar { flex: 0 0 38px; padding: 0; font-size: 1.1rem; }

	/* ===== Tablero por estado: una columna por estado, tarjetas de la más reciente a la más antigua ===== */
	.content-footer             { display: none !important; }
	.layout-page::before        { display: none !important; }
	.content-wrapper > .container-xxl.container-p-y { max-width: none; padding: .75rem !important; }
	#app                        { display: flex; flex-direction: column; height: calc(100vh - 1.5rem); height: calc(100dvh - 1.5rem); }
	#app > .navbar              { flex: 0 0 auto; }
	.conv-tablero               { flex: 1 1 auto; min-height: 0; display: flex; gap: .75rem; margin-top: .75rem; padding-bottom: .4rem; overflow-x: auto; }
	/* Ancho fijo en Iniciar, Mias y Todas: min-width 0 evita que un texto largo ensanche la columna (se corta con ...) */
	.conv-columna               { flex: 0 0 320px; min-width: 0; max-width: 320px; min-height: 0; display: flex; flex-direction: column; background: #eceff4; border-top: 4px solid #8592a3; border-radius: .5rem; }
	.conv-columna-titulo        { flex: 0 0 auto; display: flex; align-items: center; gap: .5rem; padding: .55rem .75rem; font-weight: 700; font-size: .82rem; color: #233446; }
	.conv-punto                 { flex: 0 0 auto; width: 12px; height: 12px; border-radius: 50%; }
	.conv-columna-tarjetas      { flex: 1 1 auto; min-height: 0; overflow-x: hidden; overflow-y: auto; scrollbar-gutter: stable; padding: .15rem .5rem .5rem; }
	.conv-columna-tarjetas .conv-card { margin-bottom: .55rem; cursor: pointer; }
	.conv-estados               { display: none; }
	.conv-tablero, .conv-columna-tarjetas { scrollbar-width: thin; scrollbar-color: #a1acb8 transparent; }
	/* Con la conversación abierta, Jordania no debe tapar el botón de enviar */
	body.modal-open .jdn-root   { display: none !important; }
	.conv-vacio                 { margin: 2rem auto; text-align: center; color: #697a8d; }
	/* Cargando: cubre la pantalla sin bloquear los clics, para poder cambiar de pestaña mientras responde */
	.conv-cargando              { position: fixed; inset: 0; z-index: 1050; display: flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, .6); pointer-events: none; }
	.conv-cargando-caja         { display: flex; align-items: center; gap: .75rem; padding: 1rem 1.5rem; border-radius: .75rem; background: #fff; color: #1976d2; font-size: 1rem; font-weight: 600; box-shadow: 0 6px 24px rgba(0, 0, 0, .25); }

	/* ===== Trasladar una tarjeta a otro estado (arrastrar o mantener presionada) ===== */
	.conv-tablero .conv-card    { user-select: none; -webkit-user-select: none; -webkit-touch-callout: none; }
	.conv-arrastrando           { cursor: grabbing; }
	.conv-arrastrando .conv-columna, .conv-arrastrando .conv-estados button { transition: opacity .15s; }
	.conv-arrastrando .conv-bloqueada { opacity: .3; filter: grayscale(1); }
	.conv-arrastrando .conv-permitida { outline: 2px dashed #43962a; outline-offset: -2px; }
	.conv-arrastrando .conv-columna.conv-destino { background: #d9f2d0; outline-style: solid; }
	.conv-arrastrando .conv-estados button.conv-destino { outline: 3px solid #233446; }
	.conv-arrastrando .conv-tablero { scroll-snap-type: none; }
	.conv-card-origen           { opacity: .45; }
	.conv-fantasma              { position: fixed; z-index: 1085; left: 0; top: 0; width: 230px; padding: .55rem .75rem; border-left: 4px solid #8592a3; border-radius: .5rem; background: #fff; color: #233446; font-size: .85rem; box-shadow: 0 8px 24px rgba(0, 0, 0, .3); pointer-events: none; }
	.conv-fantasma small        { display: block; color: #697a8d; }

	/* Modal de la conversación: ocupa casi toda la pantalla en PC y toda en el teléfono */
	.conv-modal .modal-dialog   { width: 96vw; max-width: 1500px; height: calc(100% - 2rem); margin: 1rem auto; }
	.conv-modal .modal-content  { height: 100%; overflow: hidden; }
	.conv-modal .modal-header   { flex: 0 0 auto; gap: .5rem; padding: .35rem .75rem; border-bottom: 1px solid #e0e0e0; }
	.conv-modal .modal-title    { flex: 1 1 auto; min-width: 0; font-size: 1rem; }
	.conv-modal .modal-header .btn { min-height: 38px; }
	.conv-modal .btn-cerrar     { flex: 0 0 auto; width: 44px; padding: 0; font-size: 1.5rem; line-height: 1; }
	.conv-modal .modal-body     { flex: 1 1 auto; min-height: 0; padding: 0; }
	.conv-modal iframe          { display: block; width: 100%; height: 100%; border: 0; }

	@media (max-width: 767.98px) {
		/* Teléfono: una columna por pantalla; se cambia deslizando o tocando el estado */
		.conv-estados           { flex: 0 0 auto; display: flex; gap: .4rem; margin-top: .6rem; padding-bottom: .2rem; overflow-x: auto; scrollbar-width: none; }
		.conv-estados button    { flex: 0 0 auto; min-height: 38px; padding: .2rem .75rem; border: 0; border-radius: 20px; color: #fff; font-size: .75rem; font-weight: 600; }
		/* Al trasladar se ven todos los estados a la vez y se puede soltar sobre ellos */
		.conv-arrastrando .conv-estados { flex-wrap: wrap; overflow: visible; }
		.conv-tablero           { margin-top: .4rem; scroll-snap-type: x mandatory; }
		.conv-columna           { flex: 0 0 92%; max-width: 92%; scroll-snap-align: start; }
		.conv-acciones .btn     { min-height: 42px; }
		.conv-acciones .conv-btn-cerrar { flex-basis: 42px; }
		.conv-modal             { padding: 0 !important; top: var(--modal-top, 0px); height: var(--modal-alto, 100%); overflow: hidden; }
		.modal.conv-modal .modal-dialog:not(.modal-fullscreen) { width: 100%; max-width: none; height: 100%; margin: 0; padding: 0 !important; }
		.conv-modal .modal-content { border: 0; border-radius: 0; }
	}
</style>