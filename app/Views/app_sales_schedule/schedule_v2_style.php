<style>
    /* ==========================================================
       Cronograma / Expediente - complemento visual de posme_v2_style (prefijo .sch)
       Usada por: app_sales_schedule (news, edit, record)
       Todo queda bajo .pv2 para no afectar otras pantallas.
       ========================================================== */
    .pv2 [v-cloak] { display:none !important; }
    .pv2 .sch-hidden { display:none !important; }
    .pv2 .sch-muted { color:var(--pv2-muted); font-size:13px; margin:6px 0 0; }
    .pv2 .sch-row-actions { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
    .pv2 .sch-row-actions .btn { border-radius:8px; min-height:38px; }
    /* Botón "Agregar actividad" del estado vacío: mismo redondeado que el resto y más llamativo */
    .pv2 .sch-empty-add { margin-top:12px; }
    .pv2 .sch-empty-add .btn { border-radius:8px; min-height:44px; padding:8px 22px; font-weight:700; font-size:14px; background:#28a745; border-color:#28a745; color:#fff; box-shadow:0 4px 12px rgba(40,167,69,.35); transition:transform .15s, box-shadow .15s, background .15s; }
    .pv2 .sch-empty-add .btn:hover, .pv2 .sch-empty-add .btn:focus { background:#218838; border-color:#1e7e34; color:#fff; transform:translateY(-1px); box-shadow:0 6px 16px rgba(40,167,69,.45); }

    /* Avisos */
    .pv2 .sch-alert { border-radius:10px; padding:10px 12px; margin:0 0 12px; font-size:13px; display:flex; gap:8px; align-items:flex-start; }
    .pv2 .sch-alert.is-warn { background:var(--pv2-warn-bg); color:var(--pv2-warn); }
    .pv2 .sch-alert.is-bad  { background:var(--pv2-bad-bg); color:var(--pv2-bad); }
    .pv2 .sch-alert.is-info { background:var(--pv2-info-bg); color:var(--pv2-info); }
    .pv2 .sch-alert.is-ok   { background:var(--pv2-ok-bg); color:var(--pv2-ok); }

    /* Tarjetas de colores (Tipo, tipo de entidad): un color por posicion; la elegida queda solida */
    .pv2 .sch-types { display:grid; grid-template-columns:repeat(auto-fill, minmax(120px, 1fr)); gap:8px; }
    .pv2 .sch-type { border:2px solid var(--sch-c, var(--pv2-border)); background:var(--sch-c-bg, #fff); border-radius:12px; padding:10px 6px; text-align:center; cursor:pointer; min-height:62px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px; width:100%; }
    .pv2 .sch-type:hover, .pv2 .sch-type:focus { box-shadow:0 0 0 3px var(--sch-c-bg, var(--pv2-accent-bg)); outline:0; }
    .pv2 .sch-type[disabled] { opacity:.6; cursor:not-allowed; }
    .pv2 .sch-type-name { font-weight:800; font-size:13px; color:var(--sch-c, #1f2933); text-transform:uppercase; word-break:break-word; }
    .pv2 .sch-type-sub { font-size:11px; color:var(--pv2-muted); }
    .pv2 .sch-type.is-active { background:var(--sch-c, var(--pv2-accent)); border-color:var(--sch-c, var(--pv2-accent)); box-shadow:0 4px 10px rgba(0,0,0,.15); }
    .pv2 .sch-type.is-active .sch-type-name, .pv2 .sch-type.is-active .sch-type-sub { color:#fff; }
    .pv2 .sch-color-0 { --sch-c:#2563eb; --sch-c-bg:#eff6ff; }
    .pv2 .sch-color-1 { --sch-c:#16a34a; --sch-c-bg:#f0fdf4; }
    .pv2 .sch-color-2 { --sch-c:#ea580c; --sch-c-bg:#fff7ed; }
    .pv2 .sch-color-3 { --sch-c:#9333ea; --sch-c-bg:#faf5ff; }
    .pv2 .sch-color-4 { --sch-c:#db2777; --sch-c-bg:#fdf2f8; }
    .pv2 .sch-color-5 { --sch-c:#0d9488; --sch-c-bg:#f0fdfa; }
    .pv2 .sch-dot { display:inline-block; width:10px; height:10px; border-radius:50%; background:var(--sch-c, var(--pv2-accent)); flex:0 0 10px; }

    /* Entidad seleccionada */
    .pv2 .sch-entity { display:flex; align-items:center; gap:10px; border:2px solid var(--pv2-accent); background:var(--pv2-accent-bg); border-radius:12px; padding:10px 12px; margin-top:10px; }
    .pv2 .sch-entity.is-empty { border-style:dashed; border-color:var(--pv2-border); background:var(--pv2-soft); }
    .pv2 .sch-avatar { width:40px; height:40px; border-radius:50%; background:var(--pv2-accent); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; flex:0 0 40px; text-transform:uppercase; }
    .pv2 .sch-entity.is-empty .sch-avatar { background:#cfd5dc; }
    .pv2 .sch-entity-body { min-width:0; flex:1 1 auto; }
    .pv2 .sch-entity-name { display:block; font-weight:700; font-size:15px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pv2 .sch-entity-sub { display:block; font-size:12px; color:var(--pv2-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pv2 .sch-entity .btn { flex:0 0 auto; border-radius:8px; min-height:38px; }

    /* Interruptor (Es plantilla) */
    .pv2 .sch-switch { display:flex; align-items:center; gap:10px; padding:10px 12px; border:1px solid var(--pv2-border); border-radius:10px; cursor:pointer; font-weight:600; min-height:48px; margin:0; }
    .pv2 .sch-switch input { width:20px; height:20px; margin:0; flex:0 0 20px; }

    /* Badges de estado: linea (PENDIENTE/ENTREGADO/VENCIDO) y cabecera (DETENIDO/EN PROGRESO/FINALIZADO) */
    .pv2 .sch-badge { display:inline-block; font-size:11px; font-weight:700; padding:2px 9px; border-radius:20px; white-space:nowrap; background:var(--pv2-soft); color:var(--pv2-muted); text-transform:uppercase; letter-spacing:.2px; }
    .pv2 .sch-badge.is-pending  { background:#fff4d6; color:#8a5a00; }
    .pv2 .sch-badge.is-done     { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
    .pv2 .sch-badge.is-expired  { background:var(--pv2-bad-bg); color:var(--pv2-bad); }
    .pv2 .sch-badge.is-stopped  { background:var(--pv2-bad-bg); color:var(--pv2-bad); }
    .pv2 .sch-badge.is-progress { background:var(--pv2-info-bg); color:var(--pv2-info); }
    .pv2 .sch-badge.is-finished { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
    .pv2 .sch-badge.is-template { background:var(--pv2-purple-bg); color:var(--pv2-purple); }
    .pv2-header .sch-badge { background:rgba(255,255,255,.92); }

    /* Filtros */
    .pv2 .sch-filters { display:grid; grid-template-columns:2fr 1fr 1fr 1fr; gap:8px; margin-bottom:10px; }
    .pv2 .sch-filters .form-group { margin:0; min-width:0; }
    .pv2 .sch-toggle { display:inline-flex; border:1px solid var(--pv2-border); border-radius:10px; overflow:hidden; }
    .pv2 .sch-toggle button { border:0; background:#fff; padding:8px 14px; font-weight:600; font-size:13px; color:var(--pv2-muted); min-height:38px; }
    .pv2 .sch-toggle button.is-active { background:var(--pv2-accent); color:#fff; }

    /* Agenda: tarjeta por linea */
    .pv2 .sch-agenda { list-style:none; margin:0; padding:0; }
    .pv2 .sch-line { display:flex; gap:12px; border:1px solid var(--pv2-border); border-left:5px solid #cfd5dc; border-radius:12px; padding:10px 12px; margin-bottom:8px; background:#fff; }
    .pv2 .sch-line.is-pending { border-left-color:#f59e0b; }
    .pv2 .sch-line.is-done    { border-left-color:var(--pv2-ok); }
    .pv2 .sch-line.is-expired { border-left-color:var(--pv2-bad); background:#fffafa; }
    .pv2 .sch-line-date { flex:0 0 64px; text-align:center; border-radius:10px; background:var(--pv2-soft); padding:6px 4px; align-self:flex-start; }
    .pv2 .sch-line-day { display:block; font-size:22px; font-weight:800; line-height:1.1; }
    .pv2 .sch-line-month { display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:var(--pv2-muted); }
    .pv2 .sch-line-time { display:block; font-size:12px; font-weight:700; color:var(--pv2-accent); }
    .pv2 .sch-line-body { min-width:0; flex:1 1 auto; }
    .pv2 .sch-line-head { display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; }
    .pv2 .sch-line-title { font-weight:700; font-size:15px; margin:0; word-break:break-word; }
    .pv2 .sch-line-text { font-size:13px; margin:4px 0 0; white-space:pre-line; word-break:break-word; }
    .pv2 .sch-line-text b { color:var(--pv2-muted); font-weight:600; }
    .pv2 .sch-line-actions { display:flex; gap:6px; margin-top:8px; flex-wrap:wrap; }
    .pv2 .sch-line-actions .btn { border-radius:8px; min-height:36px; }
    .pv2 .sch-chips { display:flex; flex-wrap:wrap; gap:4px; margin-top:6px; }
    .pv2 .sch-chip { font-size:12px; background:var(--pv2-accent-bg); color:var(--pv2-accent); border-radius:20px; padding:2px 9px; max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

    /* Calendario mensual (grilla CSS de 7 columnas) */
    .pv2 .sch-cal-head { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px; }
    .pv2 .sch-cal-title { font-weight:800; font-size:16px; text-transform:capitalize; margin:0; text-align:center; flex:1 1 auto; }
    .pv2 .sch-cal-head .btn { border-radius:8px; min-height:38px; min-width:44px; }
    .pv2 .sch-cal { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); gap:4px; }
    .pv2 .sch-cal-dow { font-size:11px; font-weight:700; color:var(--pv2-muted); text-align:center; text-transform:uppercase; padding:4px 0; }
    .pv2 .sch-cal-day { border:1px solid var(--pv2-border); border-radius:8px; min-height:62px; padding:4px; background:#fff; cursor:pointer; text-align:left; display:flex; flex-direction:column; gap:3px; min-width:0; width:100%; }
    .pv2 .sch-cal-day:hover, .pv2 .sch-cal-day:focus { border-color:var(--pv2-accent); outline:0; }
    .pv2 .sch-cal-day.is-out { background:var(--pv2-soft); color:#a0a7b0; }
    .pv2 .sch-cal-day.is-today { border-color:var(--pv2-accent); box-shadow:inset 0 0 0 1px var(--pv2-accent); }
    .pv2 .sch-cal-day.is-selected { background:var(--pv2-accent-bg); border-color:var(--pv2-accent); }
    .pv2 .sch-cal-num { font-size:13px; font-weight:700; }
    .pv2 .sch-cal-dots { display:flex; flex-wrap:wrap; gap:3px; }
    .pv2 .sch-cal-dot { width:8px; height:8px; border-radius:50%; background:#cfd5dc; }
    .pv2 .sch-cal-dot.is-pending { background:#f59e0b; }
    .pv2 .sch-cal-dot.is-done    { background:var(--pv2-ok); }
    .pv2 .sch-cal-dot.is-expired { background:var(--pv2-bad); }
    .pv2 .sch-cal-legend { display:flex; flex-wrap:wrap; gap:12px; font-size:12px; color:var(--pv2-muted); margin-top:8px; align-items:center; }
    .pv2 .sch-cal-legend span { display:inline-flex; align-items:center; gap:4px; }

    /* Productos por linea */
    .pv2 .sch-products { width:100%; border-collapse:collapse; margin-top:6px; }
    .pv2 .sch-products th { font-size:11px; color:var(--pv2-muted); font-weight:700; text-transform:uppercase; padding:4px 6px; border-bottom:1px solid var(--pv2-border); text-align:left; }
    .pv2 .sch-products td { padding:4px 6px; border-bottom:1px solid var(--pv2-border); vertical-align:middle; font-size:13px; }
    .pv2 .sch-products td.sch-col-qty { width:130px; }
    .pv2 .sch-products td.sch-col-del { width:44px; text-align:center; }
    .pv2 .sch-products .form-control { height:34px; }

    /* Ventana propia (editor de linea, plantillas) */
    .sch-overlay { position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15,23,42,.55); z-index:1040; display:flex; align-items:flex-start; justify-content:center; padding:30px 12px; overflow-y:auto; }
    .sch-dialog { background:#fff; border-radius:14px; width:100%; max-width:760px; box-shadow:0 20px 50px rgba(0,0,0,.25); }
    .sch-dialog-head { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:12px 16px; border-bottom:1px solid var(--pv2-border); }
    .sch-dialog-title { font-size:16px; font-weight:800; margin:0; }
    .sch-dialog-body { padding:14px 16px; }
    .sch-dialog-foot { display:flex; justify-content:flex-end; gap:8px; padding:12px 16px; border-top:1px solid var(--pv2-border); flex-wrap:wrap; }
    .sch-dialog-foot .btn, .sch-dialog-head .btn { border-radius:8px; min-height:40px; }
    body.sch-noscroll { overflow:hidden; }

    /* Lista de plantillas */
    .pv2 .sch-templates { list-style:none; margin:10px 0 0; padding:0; max-height:380px; overflow-y:auto; }
    .pv2 .sch-template { display:flex; align-items:center; gap:10px; width:100%; text-align:left; background:#fff; border:1px solid var(--pv2-border); border-radius:10px; padding:10px 12px; margin-bottom:6px; min-height:56px; cursor:pointer; }
    .pv2 .sch-template:hover, .pv2 .sch-template:focus { border-color:var(--pv2-accent); background:var(--pv2-accent-bg); outline:0; }

    /* Expediente: pestañas y linea de tiempo */
    .pv2 .sch-tabs { display:flex; gap:4px; border-bottom:2px solid var(--pv2-border); margin-bottom:12px; overflow-x:auto; }
    .pv2 .sch-tab { border:0; background:transparent; padding:10px 14px; font-weight:700; font-size:13px; color:var(--pv2-muted); border-bottom:3px solid transparent; margin-bottom:-2px; white-space:nowrap; min-height:44px; }
    .pv2 .sch-tab.is-active { color:var(--pv2-accent); border-bottom-color:var(--pv2-accent); }
    .pv2 .sch-timeline { list-style:none; margin:0; padding:0 0 0 18px; position:relative; }
    .pv2 .sch-timeline:before { content:""; position:absolute; left:6px; top:4px; bottom:4px; width:2px; background:var(--pv2-border); }
    .pv2 .sch-tl-item { position:relative; margin-bottom:10px; }
    .pv2 .sch-tl-item:before { content:""; position:absolute; left:-17px; top:14px; width:12px; height:12px; border-radius:50%; background:var(--sch-c, var(--pv2-accent)); border:2px solid #fff; box-shadow:0 0 0 2px var(--sch-c, var(--pv2-accent)); }
    .pv2 .sch-tl-card { display:block; width:100%; text-align:left; border:1px solid var(--pv2-border); border-radius:12px; padding:10px 12px; background:#fff; cursor:pointer; }
    .pv2 .sch-tl-card:hover, .pv2 .sch-tl-card:focus { border-color:var(--pv2-accent); outline:0; box-shadow:0 2px 8px rgba(16,24,40,.08); }
    .pv2 .sch-tl-date { font-size:12px; font-weight:700; color:var(--pv2-muted); }
    .pv2 .sch-result-text { font-size:14px; background:var(--pv2-soft); border-radius:8px; padding:8px 10px; margin-top:6px; white-space:pre-line; word-break:break-word; }

    /* Encabezado del expediente */
    .pv2 .sch-rec-head { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
    .pv2 .sch-rec-head .sch-avatar { width:52px; height:52px; flex-basis:52px; font-size:20px; }

    /* ===================== Tablet ===================== */
    @media (max-width:991px) {
        .pv2 .sch-filters { grid-template-columns:1fr 1fr; }
    }

    /* ===================== Telefono ===================== */
    @media (max-width:767px) {
        .pv2 .sch-types { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .pv2 .sch-type:last-child:nth-child(odd) { grid-column:1 / -1; }
        .pv2 .sch-filters { grid-template-columns:1fr; }
        .pv2 .sch-line { padding:10px; gap:10px; }
        .pv2 .sch-line-date { flex-basis:54px; }
        .pv2 .sch-line-actions .btn { flex:1 1 auto; min-height:44px; }
        .pv2 .sch-cal { gap:2px; }
        .pv2 .sch-cal-day { min-height:46px; padding:3px; }
        .pv2 .sch-cal-num { font-size:12px; }
        .pv2 .sch-cal-dot { width:6px; height:6px; }
        .pv2 .sch-products thead { display:none; }
        .pv2 .sch-products, .pv2 .sch-products tbody, .pv2 .sch-products tr { display:block; width:100%; }
        .pv2 .sch-products tr { border:1px solid var(--pv2-border); border-radius:10px; padding:6px 8px; margin-bottom:6px; position:relative; }
        .pv2 .sch-products td { display:block; border:0; padding:3px 0; width:auto !important; }
        .pv2 .sch-products td.sch-col-name { padding-right:44px; font-weight:700; }
        .pv2 .sch-products td.sch-col-del { position:absolute; top:4px; right:4px; }
        .pv2 .sch-products .form-control { height:44px; font-size:16px; }
        .sch-overlay { padding:0; }
        .sch-dialog { border-radius:0; min-height:100%; max-width:none; }
        .pv2 .sch-entity { flex-wrap:wrap; }
        .pv2 .sch-entity .btn { flex:1 1 auto; min-height:44px; }
        .pv2 .sch-toggle { width:100%; }
        .pv2 .sch-toggle button { flex:1 1 50%; min-height:44px; }
    }

    /* ===================== Impresion ===================== */
    @media print {
        #sidebar, #header, .navbar, .pv2-actions, .pv2-mbar, .sch-no-print, .sch-overlay, .sch-line-actions, .sch-filters, .sch-toggle, .sch-tabs { display:none !important; }
        .pv2 .pv2-card { box-shadow:none; border-color:#999; page-break-inside:avoid; }
        .pv2 .pv2-header { background:none !important; color:#000; border:1px solid #999; }
        .pv2 .pv2-header-title, .pv2 .pv2-header-sub { color:#000 !important; }
        .pv2 .sch-line, .pv2 .sch-tl-item { page-break-inside:avoid; }
        .pv2 .sch-badge { border:1px solid #999; }
    }
</style>
