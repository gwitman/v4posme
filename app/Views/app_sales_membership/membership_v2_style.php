<style>
    /* ==========================================================
       Membresias GYM - complemento visual de posme_v2_style (prefijo .gym)
       Usada por: app_sales_membership (news/edit) y app_box_attendance (modo MEMBERSHIP)
       Todo queda bajo .pv2 para no afectar otras pantallas.
       ========================================================== */
    .pv2 [v-cloak] { display:none !important; }
    .pv2 .gym-hidden { display:none !important; }

    /* Boton principal de la ventana (pv2pd): mismo tamano y borde redondo que Cancelar, en verde */
    .pv2 .pv2pd .pv2pd-btn.is-primary { background:var(--pv2-ok); border-color:var(--pv2-ok); color:#fff; }
    .pv2 .pv2pd .pv2pd-btn.is-primary:hover { background:#256a29; border-color:#256a29; }
    .pv2 .pv2pd .pv2pd-btn.is-primary:disabled { opacity:.55; cursor:not-allowed; }

    /* Tarjeta grande de estado */
    .pv2 .gym-status { border-radius:14px; padding:16px; margin-bottom:14px; color:#fff; display:flex; align-items:center; gap:14px; box-shadow:0 4px 14px rgba(16,24,40,.12); }
    .pv2 .gym-status-icon { width:56px; height:56px; border-radius:50%; background:rgba(255,255,255,.22); display:flex; align-items:center; justify-content:center; font-size:26px; flex:0 0 56px; }
    .pv2 .gym-status-body { min-width:0; flex:1 1 auto; }
    .pv2 .gym-status-title { font-size:22px; font-weight:800; margin:0; line-height:1.15; letter-spacing:.3px; }
    .pv2 .gym-status-sub { font-size:13px; margin:4px 0 0; opacity:.95; }
    .pv2 .gym-status-amount { font-size:24px; font-weight:800; margin:6px 0 0; font-variant-numeric:tabular-nums; }
    .pv2 .gym-status.is-ok   { background:linear-gradient(135deg, #2e7d32 0%, #43a047 100%); }
    .pv2 .gym-status.is-due  { background:linear-gradient(135deg, #e65100 0%, #f9a825 100%); }
    .pv2 .gym-status.is-none { background:linear-gradient(135deg, #b71c1c 0%, #e53935 100%); }
    .pv2 .gym-status a, .pv2 .gym-status a:hover { color:#fff; text-decoration:underline; font-weight:700; }

    /* Avisos */
    .pv2 .gym-alert { border-radius:10px; padding:10px 12px; margin:0 0 12px; font-size:13px; display:flex; gap:8px; align-items:flex-start; }
    .pv2 .gym-alert.is-warn { background:var(--pv2-warn-bg); color:var(--pv2-warn); }
    .pv2 .gym-alert.is-bad  { background:var(--pv2-bad-bg); color:var(--pv2-bad); }
    .pv2 .gym-alert.is-info { background:var(--pv2-info-bg); color:var(--pv2-info); }
    .pv2 .gym-alert.is-ok   { background:var(--pv2-ok-bg); color:var(--pv2-ok); }

    /* Datos clave / valor */
    .pv2 .gym-info { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin:0; }
    .pv2 .gym-info-item { background:var(--pv2-soft); border-radius:10px; padding:8px 10px; min-width:0; }
    .pv2 .gym-info-label { display:block; font-size:11px; font-weight:600; color:var(--pv2-muted); text-transform:uppercase; letter-spacing:.3px; }
    .pv2 .gym-info-value { display:block; font-size:15px; font-weight:700; color:#1f2933; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pv2 .gym-info-value.is-num { font-variant-numeric:tabular-nums; }

    /* Buscador rapido */
    .pv2 .gym-search { position:relative; }
    .pv2 .gym-search .form-control { padding-left:36px; }
    .pv2 .gym-search-ico { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--pv2-muted); pointer-events:none; }
    .pv2 .gym-search-row { display:flex; gap:6px; }
    .pv2 .gym-search-row .gym-search { flex:1 1 auto; min-width:0; }
    .pv2 .gym-search-row .btn { flex:0 0 auto; border-radius:8px; height:38px; }
    .pv2 .gym-results { list-style:none; margin:8px 0 0; padding:0; max-height:320px; overflow-y:auto; }
    .pv2 .gym-result { display:flex; align-items:center; gap:10px; width:100%; text-align:left; background:#fff; border:1px solid var(--pv2-border); border-radius:10px; padding:10px 12px; margin-bottom:6px; min-height:56px; cursor:pointer; }
    .pv2 .gym-result:hover, .pv2 .gym-result:focus { border-color:var(--pv2-accent); background:var(--pv2-accent-bg); outline:0; }
    .pv2 .gym-avatar { width:38px; height:38px; border-radius:50%; background:var(--pv2-accent-bg); color:var(--pv2-accent); display:flex; align-items:center; justify-content:center; font-weight:800; flex:0 0 38px; text-transform:uppercase; }
    .pv2 .gym-result-body { min-width:0; flex:1 1 auto; }
    .pv2 .gym-result-name { display:block; font-weight:700; font-size:15px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pv2 .gym-result-sub { display:block; font-size:12px; color:var(--pv2-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pv2 .gym-muted { color:var(--pv2-muted); font-size:13px; margin:8px 0 0; }

    /* Persona seleccionada */
    .pv2 .gym-person { display:flex; align-items:center; gap:10px; border:2px solid var(--pv2-accent); background:var(--pv2-accent-bg); border-radius:12px; padding:10px 12px; }
    .pv2 .gym-person .gym-avatar { background:var(--pv2-accent); color:#fff; }
    .pv2 .gym-person .btn { flex:0 0 auto; border-radius:8px; }

    /* Interruptor "mismo que el pagador" */
    .pv2 .gym-switch { display:flex; align-items:center; gap:10px; padding:10px 12px; border:1px solid var(--pv2-border); border-radius:10px; margin-bottom:10px; cursor:pointer; font-weight:600; min-height:48px; }
    .pv2 .gym-switch input { width:20px; height:20px; margin:0; flex:0 0 20px; }

    /* Tipos de membresia en botones grandes */
    .pv2 .gym-types { display:grid; grid-template-columns:repeat(auto-fill, minmax(110px, 1fr)); gap:8px; }
    .pv2 .gym-type { border:2px solid var(--pv2-border); background:#fff; border-radius:12px; padding:12px 6px; text-align:center; cursor:pointer; min-height:72px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px; }
    .pv2 .gym-type:hover, .pv2 .gym-type:focus { border-color:var(--pv2-accent); outline:0; }
    .pv2 .gym-type-name { font-weight:800; font-size:14px; color:#1f2933; text-transform:uppercase; }
    .pv2 .gym-type-days { font-size:11px; color:var(--pv2-muted); }
    .pv2 .gym-type-price { font-size:12px; font-weight:700; color:var(--pv2-accent); font-variant-numeric:tabular-nums; }
    .pv2 .gym-type.is-active { border-color:var(--pv2-accent); background:linear-gradient(135deg, var(--pv2-accent) 0%, var(--pv2-accent-2) 100%); }
    .pv2 .gym-type.is-active .gym-type-name, .pv2 .gym-type.is-active .gym-type-days, .pv2 .gym-type.is-active .gym-type-price { color:#fff; }

    /* Cuadritos de colores (clase y tipo): cada opcion toma un color por posicion; la elegida queda en color solido */
    .pv2 .gym-type[class*="gym-color-"] { border-color:var(--gym-c); background:var(--gym-c-bg); }
    .pv2 .gym-type[class*="gym-color-"]:hover, .pv2 .gym-type[class*="gym-color-"]:focus { border-color:var(--gym-c); box-shadow:0 0 0 3px var(--gym-c-bg); }
    .pv2 .gym-type[class*="gym-color-"] .gym-type-name, .pv2 .gym-type[class*="gym-color-"] .gym-type-price { color:var(--gym-c); }
    .pv2 .gym-type[class*="gym-color-"].is-active { background:var(--gym-c); border-color:var(--gym-c); box-shadow:0 4px 10px rgba(0,0,0,.15); }
    .pv2 .gym-type[class*="gym-color-"].is-active .gym-type-name, .pv2 .gym-type[class*="gym-color-"].is-active .gym-type-days, .pv2 .gym-type[class*="gym-color-"].is-active .gym-type-price { color:#fff; }
    .pv2 .gym-color-0 { --gym-c:#2563eb; --gym-c-bg:#eff6ff; }
    .pv2 .gym-color-1 { --gym-c:#16a34a; --gym-c-bg:#f0fdf4; }
    .pv2 .gym-color-2 { --gym-c:#ea580c; --gym-c-bg:#fff7ed; }
    .pv2 .gym-color-3 { --gym-c:#9333ea; --gym-c-bg:#faf5ff; }
    .pv2 .gym-color-4 { --gym-c:#db2777; --gym-c-bg:#fdf2f8; }
    .pv2 .gym-color-5 { --gym-c:#0d9488; --gym-c-bg:#f0fdfa; }

    /* Monto grande */
    .pv2 .gym-amount { font-size:24px !important; font-weight:800; text-align:right; height:52px !important; color:var(--pv2-accent); font-variant-numeric:tabular-nums; }

    /* Lista de membresias del pagador */
    .pv2 .gym-list { list-style:none; margin:0; padding:0; }
    .pv2 .gym-list li { display:flex; align-items:center; justify-content:space-between; gap:10px; border:1px solid var(--pv2-border); border-radius:10px; padding:8px 10px; margin-bottom:6px; }
    .pv2 .gym-list-main { min-width:0; }
    .pv2 .gym-list-name { display:block; font-weight:700; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pv2 .gym-list-sub { display:block; font-size:12px; color:var(--pv2-muted); }
    .pv2 .gym-badge { display:inline-block; font-size:11px; font-weight:700; padding:2px 8px; border-radius:20px; white-space:nowrap; background:var(--pv2-accent-bg); color:var(--pv2-accent); }
    .pv2 .gym-badge.is-ok  { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
    .pv2 .gym-badge.is-due { background:var(--pv2-warn-bg); color:var(--pv2-warn); }
    .pv2 .gym-badge.is-bad { background:var(--pv2-bad-bg); color:var(--pv2-bad); }

    /* Resultado (confirmacion / factura generada) */
    .pv2 .gym-result-card { border-radius:14px; padding:18px 16px; margin-bottom:14px; text-align:center; border:2px solid var(--pv2-ok); background:var(--pv2-ok-bg); }
    .pv2 .gym-result-card.is-invoice { border-color:#e65100; background:#fff3e0; }
    .pv2 .gym-result-card .gym-result-icon { width:64px; height:64px; border-radius:50%; margin:0 auto 8px; display:flex; align-items:center; justify-content:center; font-size:28px; color:#fff; background:var(--pv2-ok); }
    .pv2 .gym-result-card.is-invoice .gym-result-icon { background:#e65100; }
    .pv2 .gym-result-card h3 { font-size:20px; font-weight:800; margin:0 0 4px; }
    .pv2 .gym-result-card p { margin:0 0 4px; font-size:14px; }
    .pv2 .gym-result-card .gym-result-amount { font-size:26px; font-weight:800; font-variant-numeric:tabular-nums; }
    .pv2 .gym-result-actions { display:flex; flex-wrap:wrap; gap:8px; justify-content:center; margin-top:12px; }
    .pv2 .gym-result-actions .btn { border-radius:8px; min-height:44px; padding:10px 16px; }

    /* ===================== Telefono ===================== */
    @media (max-width:767px) {
        .pv2 .gym-types { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .pv2 .gym-type:last-child:nth-child(odd) { grid-column:1 / -1; }
        .pv2 .gym-status { padding:14px; }
        .pv2 .gym-status-icon { width:48px; height:48px; flex-basis:48px; font-size:22px; }
        .pv2 .gym-status-title { font-size:20px; }
        .pv2 .gym-info { grid-template-columns:1fr 1fr; gap:8px; }
        .pv2 .gym-search-row .btn { height:44px; }
        .pv2 .gym-result-actions .btn { flex:1 1 auto; }
    }
</style>
