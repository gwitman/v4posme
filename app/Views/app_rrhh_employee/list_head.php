<?php echo view('core_template/posme_v2_style'); ?>
<style>
    /* ==========================================================
       Lista de colaboradores: encabezado de color, resumen y grilla #ListView con avatares
       y departamentos en color (la decoracion la pone list_script: empListDecorar).
       Solo pantalla: la impresion queda como la grilla estandar.
       ========================================================== */
    @media screen {
        .emp-list-hero { position:relative; overflow:hidden; border-radius:16px; padding:18px 20px; margin:0 0 14px; color:#fff; background:linear-gradient(120deg, #3949ab 0%, #7b1fa2 45%, #c2185b 75%, #f57c00 100%); box-shadow:0 8px 20px rgba(123,31,162,.25); }
        .emp-list-hero::after { content:""; position:absolute; right:-40px; top:-40px; width:180px; height:180px; border-radius:50%; background:rgba(255,255,255,.12); pointer-events:none; }
        .emp-list-hero h1 { margin:0; font-size:22px; font-weight:800; color:#fff; letter-spacing:.3px; }
        .emp-list-hero h1 i { margin-right:8px; }
        .emp-list-hero p { margin:4px 0 0; font-size:13px; opacity:.9; }

        .emp-list-stats { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; margin:0 0 14px; }
        .emp-stat { border-radius:14px; padding:12px 14px; color:#fff; box-shadow:0 4px 12px rgba(15,23,42,.12); overflow-wrap:anywhere; }
        .emp-stat span { display:block; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; opacity:.9; }
        .emp-stat b { display:block; font-size:26px; font-weight:800; line-height:1.2; }
        .emp-stat-total { background:linear-gradient(135deg, #1e88e5 0%, #42a5f5 100%); }
        .emp-stat-depto { background:linear-gradient(135deg, #00897b 0%, #26a69a 100%); }
        .emp-stat-nuevo { background:linear-gradient(135deg, #f4511e 0%, #ffa726 100%); }

        .pv2 .emp-list-bar .btn { font-weight:700; border:none; color:#fff; box-shadow:0 2px 6px rgba(15,23,42,.15); }
        .pv2 .emp-list-bar #btnView     { background:#5e35b1; }
        .pv2 .emp-list-bar #btnEdit     { background:#1e88e5; }
        .pv2 .emp-list-bar #btnEliminar { background:#e53935; }
        .pv2 .emp-list-bar #btnNuevo    { background:#43a047; }
        .pv2 .emp-list-bar .btn:hover   { filter:brightness(1.08); color:#fff; }

        /* Grilla: cabecera en degradado y franja de color por fila */
        table#ListView.pm-grid.table > thead > tr > th { background:linear-gradient(135deg, #3949ab 0%, #7b1fa2 100%); border-right-color:rgba(255,255,255,.15); }
        table#ListView.pm-grid.table > tbody > tr > td:first-child { box-shadow:inset 4px 0 0 var(--emp-row-color, #c5cae9); }
        table#ListView.pm-grid.table > tbody > tr:nth-child(even) > td { background-color:#f7f5fd; }
        table#ListView.pm-grid.table > tbody > tr:hover > td { background-color:#ede7f6; }
        table#ListView.pm-grid.table > tbody > tr.row-selected > td { background-color:#e1bee7; }
        table#ListView.pm-grid.table > tbody > tr.row-selected > td:first-child { box-shadow:inset 6px 0 0 #7b1fa2; }

        /* Decoraciones: sin eventos de clic, para que la seleccion de fila (genyx-fn.js) reciba el td */
        .emp-avatar, .emp-nombre, .emp-pill, .emp-codigo, .emp-fecha { pointer-events:none; }
        .emp-avatar { display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto; width:34px; height:34px; margin-right:10px; border-radius:50%; color:#fff; font-size:13px; font-weight:800; vertical-align:middle; box-shadow:0 2px 5px rgba(15,23,42,.2); }
        .emp-nombre { font-weight:700; vertical-align:middle; }
        .emp-pill { display:inline-block; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700; border:1px solid transparent; }
        .emp-codigo { display:inline-block; padding:2px 8px; border-radius:6px; background:#e8eaf6; color:#283593; font-family:Consolas, 'Courier New', monospace; font-size:12px; font-weight:700; }
        .emp-fecha { display:inline-block; padding:2px 8px; border-radius:6px; background:#fff3e0; color:#e65100; font-size:12px; font-weight:700; }
    }
    @media screen and (max-width:767px) {
        .emp-list-stats { grid-template-columns:1fr 1fr; }
        .emp-stat-nuevo { grid-column:1 / -1; }
        .emp-stat b { font-size:22px; }
        .emp-list-hero h1 { font-size:18px; }
        table#ListView.pm-grid.table > tbody > tr { border-left:5px solid var(--emp-row-color, #c5cae9); }
        table#ListView.pm-grid.table > tbody > tr > td:first-child { box-shadow:none; }
    }
</style>

<div class="emp-list-hero">
    <h1><i class="icon20 i-vcard"></i><?php echo getBehavio($company->type,"app_rrhh_employee","lblList","LISTA DE COLABORADORES"); ?></h1>
    <p>Seleccione un colaborador para editarlo o cree uno nuevo.</p>
</div>

<div class="emp-list-stats" aria-live="polite">
    <div class="emp-stat emp-stat-total"><span>Colaboradores</span><b id="empStatTotal">0</b></div>
    <div class="emp-stat emp-stat-depto"><span>Departamentos</span><b id="empStatDepto">0</b></div>
    <div class="emp-stat emp-stat-nuevo"><span>Ingresos este a&ntilde;o</span><b id="empStatNuevo">0</b></div>
</div>

<div class="pv2">
    <div class="pv2-card pv2-listbar emp-list-bar">
        <div class="pv2-actions">
            <a href="#" class="btn btn-default" id="btnView"><i class="icon16 i-grid-2"></i> Vistas</a>
            <a href="#" class="btn btn-default" id="btnEdit"><i class="icon16 i-pencil-4"></i> Editar</a>
            <a href="#" class="btn btn-danger" id="btnEliminar"><i class="icon16 i-remove"></i> Eliminar</a>
            <a href="#" class="btn btn-primary" id="btnNuevo"><i class="icon16 i-plus"></i> Nuevo</a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <div class="icon"><i class="icon20 i-table"></i></div>
                <h4>...</h4>
                <a href="#" class="minimize"></a>
            </div>
            <div class="panel-body">
