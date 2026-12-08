<style>
    /* ==========================================================
       Asistencia v2 - complemento visual de posme_v2_style (prefijo .atv2)
       Usada por: app_box_attendance/news y edit
       Todo queda bajo .pv2.atv2 para no afectar otras pantallas.
       ========================================================== */

    /* Encabezado: reloj en vivo */
    .atv2 .atv2-clock { display:flex; flex-direction:column; align-items:flex-end; justify-content:center; padding:4px 14px; border-radius:10px; background:rgba(255,255,255,.16); color:#fff; line-height:1.15; min-width:120px; }
    .atv2 .atv2-clock-time { font-size:22px; font-weight:800; letter-spacing:.5px; font-variant-numeric:tabular-nums; }
    .atv2 .atv2-clock-date { font-size:11px; opacity:.9; text-transform:capitalize; }
    .atv2 .atv2-header-right { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }

    /* Panel principal del cliente */
    .atv2 .atv2-hero { position:relative; overflow:hidden; padding:18px; border-top:4px solid var(--pv2-accent); transition:border-color .2s ease; }
    .atv2 .atv2-hero:before { content:""; position:absolute; right:-60px; top:-60px; width:180px; height:180px; border-radius:50%; background:var(--pv2-accent-bg); opacity:.6; pointer-events:none; }
    .atv2 .atv2-hero > * { position:relative; }
    .atv2 .atv2-person { display:flex; align-items:center; gap:14px; margin-bottom:14px; }
    .atv2 .atv2-avatar { width:64px; height:64px; border-radius:50%; flex:0 0 64px; display:flex; align-items:center; justify-content:center; font-size:26px; color:#fff; background:linear-gradient(135deg, var(--pv2-accent) 0%, var(--pv2-accent-2) 100%); box-shadow:0 4px 12px rgba(57,73,171,.25); transition:background .2s ease; }
    .atv2 .atv2-person-body { min-width:0; flex:1 1 auto; }
    .atv2 .atv2-person-body .pv2-label { text-transform:uppercase; letter-spacing:.4px; font-size:11px; }
    .atv2 .form-control.atv2-person-name { height:auto; padding:2px 0; border:0; background:transparent; box-shadow:none; font-size:20px; font-weight:800; color:#1f2933; text-overflow:ellipsis; cursor:default; }
    .atv2 .form-control.atv2-person-name:focus { box-shadow:none; }
    .atv2 .atv2-person-hint { margin:2px 0 0; font-size:12px; color:var(--pv2-muted); }

    /* Botones del cliente */
    .atv2 .atv2-person-actions { display:flex; flex-wrap:wrap; gap:8px; }
    .atv2 .atv2-person-actions .btn { border-radius:10px; min-height:44px; padding:10px 18px; font-weight:700; display:inline-flex; align-items:center; justify-content:center; gap:6px; }
    .atv2 .atv2-person-actions .atv2-btn-main { flex:1 1 220px; font-size:15px; }

    /* Estado del lector de huella */
    .atv2 .atv2-sensor { display:inline-flex; align-items:center; gap:8px; margin:12px 0 0; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:700; background:var(--pv2-soft); color:var(--pv2-muted); }
    .atv2 .atv2-sensor-dot { width:9px; height:9px; border-radius:50%; background:#9aa3ad; flex:0 0 9px; }
    .atv2 .atv2-sensor.is-on { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
    .atv2 .atv2-sensor.is-on .atv2-sensor-dot { background:var(--pv2-ok); animation:atv2Pulse 1.6s infinite; }
    @keyframes atv2Pulse { 0% { box-shadow:0 0 0 0 rgba(46,125,50,.5); } 70% { box-shadow:0 0 0 8px rgba(46,125,50,0); } 100% { box-shadow:0 0 0 0 rgba(46,125,50,0); } }

    /* Colores del panel segun el estado del cliente */
    .atv2 .atv2-hero.is-empty .atv2-avatar { background:#cfd5dc; box-shadow:none; }
    .atv2 .atv2-hero.is-empty .atv2-person-name { color:var(--pv2-muted); font-weight:600; }
    .atv2 .atv2-hero.is-ok  { border-top-color:var(--pv2-ok); }
    .atv2 .atv2-hero.is-ok .atv2-avatar  { background:linear-gradient(135deg, #2e7d32 0%, #43a047 100%); box-shadow:0 4px 12px rgba(46,125,50,.3); }
    .atv2 .atv2-hero.is-ok:before  { background:var(--pv2-ok-bg); }
    .atv2 .atv2-hero.is-due { border-top-color:#e65100; }
    .atv2 .atv2-hero.is-due .atv2-avatar { background:linear-gradient(135deg, #e65100 0%, #f9a825 100%); box-shadow:0 4px 12px rgba(230,81,0,.3); }
    .atv2 .atv2-hero.is-due:before { background:#fff3e0; }
    .atv2 .atv2-hero.is-bad { border-top-color:var(--pv2-bad); }
    .atv2 .atv2-hero.is-bad .atv2-avatar { background:linear-gradient(135deg, #b71c1c 0%, #e53935 100%); box-shadow:0 4px 12px rgba(198,40,40,.3); }
    .atv2 .atv2-hero.is-bad:before { background:var(--pv2-bad-bg); }

    /* Indicadores de solvencia (ambos modos) */
    .atv2 .atv2-kpis { grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); }
    .atv2 .pv2-kpi.is-negative .pv2-kpi-value { color:var(--pv2-bad); }
    .atv2 .pv2-kpi.k-ok .pv2-kpi-value { color:var(--pv2-ok); }
    /* Solvencia en la tarjeta de resultado (modo MEMBERSHIP) */
    .atv2 .atv2-solvency { font-weight:800; font-size:15px; margin:6px 0; }
    .atv2 .atv2-solvency.is-ok  { color:var(--pv2-ok); }
    .atv2 .atv2-solvency.is-bad { color:var(--pv2-bad); }

    /* Pasos */
    .atv2 .atv2-steps { list-style:none; margin:0; padding:0; counter-reset:atv2step; }
    .atv2 .atv2-steps li { position:relative; padding:0 0 10px 36px; font-size:13px; color:#3e4a56; min-height:28px; }
    .atv2 .atv2-steps li:last-child { padding-bottom:0; }
    .atv2 .atv2-steps li:before { counter-increment:atv2step; content:counter(atv2step); position:absolute; left:0; top:0; width:26px; height:26px; border-radius:50%; background:var(--pv2-accent-bg); color:var(--pv2-accent); font-weight:800; font-size:12px; display:flex; align-items:center; justify-content:center; }
    .atv2 .atv2-steps strong { display:block; color:#1f2933; }

    /* ===================== Telefono ===================== */
    @media (max-width:767px) {
        .atv2 .atv2-clock { display:none; }
        .atv2 .atv2-header-right { width:100%; }
        .atv2 .atv2-hero { padding:14px; }
        .atv2 .atv2-hero:before { width:120px; height:120px; right:-40px; top:-40px; }
        .atv2 .atv2-avatar { width:52px; height:52px; flex-basis:52px; font-size:22px; }
        .atv2 .form-control.atv2-person-name { height:auto; font-size:17px; }
        .atv2 .atv2-person-actions .btn { flex:1 1 auto; min-height:48px; }
        .atv2 .atv2-person-actions .atv2-btn-main { flex:1 1 100%; }
        .atv2 .atv2-kpis { grid-template-columns:1fr 1fr; }
        .atv2 .atv2-hide-xs { display:none; }
    }
</style>
