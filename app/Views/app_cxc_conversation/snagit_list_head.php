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
	.conv-meta .badge           { font-size: .6rem; font-weight: 500; }
	.conv-message               { font-size: .78rem; color: #697a8d; }
	.conv-ai                    { display: flex; gap: .3rem; align-items: center; min-width: 0; font-size: .7rem; padding: .2rem .45rem; border-radius: .35rem; color: #fff; }
	.conv-ai-activa             { background-color: #7c3aed; }
	.conv-ai-derivada           { background-color: #a78bfa; }
	/* Estado del cliente: el color de fondo y del borde se asignan en línea desde el script */
	.conv-estado                { display: inline-block; max-width: 100%; font-size: .7rem; font-weight: 600; padding: .15rem .5rem; border-radius: .35rem; line-height: 1.3; }
</style>