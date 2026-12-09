<?php echo view('core_template/posme_v2_style'); ?>
<link href="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/css/posme-rrhh-asistencia.css?v=1" rel="stylesheet" />

<div id="heading" class="page-header">
    <h1><i class="icon20 i-storage-2"></i> LISTA DE ASISTENCIA COLABORADOR</h1>
</div>

<div class="pv2 pra">
    <!-- encabezado -->
    <div class="pv2-card pv2-header pra-hero">
        <div class="pv2-header-info pra-hero-info">
            <div class="pv2-header-icon pra-hero-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
            <div class="pra-hero-text">
                <p class="pra-eyebrow">Recursos humanos</p>
                <h2 class="pv2-header-title pra-hero-title">Asistencia de colaboradores</h2>
                <p class="pv2-header-sub pra-hero-sub">Seleccione una fila para editarla o eliminarla; use Nuevo para registrar una asistencia</p>
            </div>
        </div>
    </div>
    <!-- /encabezado -->

    <div class="pv2-card pv2-listbar pra-listbar">
        <form class="pv2-search" role="search" autocomplete="off" onsubmit="$('#btnSearchTransaction').trigger('click'); return false;">
            <label class="pra-sr-only" for="txtSearchTransaction">Buscar por número</label>
            <input type="text" class="form-control" id="txtSearchTransaction" placeholder="Buscar por número…" autocomplete="off">
            <button type="button" class="btn btn-primary" id="btnSearchTransaction" title="Buscar" aria-label="Buscar"><i class="icon16 i-search-2"></i></button>
        </form>
        <div class="pv2-actions">
            <a href="#" class="btn btn-default" id="btnView"><i class="icon16 i-grid-2"></i> Vistas</a>
            <a href="#" class="btn btn-default" id="btnEdit"><i class="icon16 i-pencil-4"></i> Editar</a>
            <a href="#" class="btn btn-danger" id="btnEliminar"><i class="icon16 i-remove"></i> Eliminar</a>
            <a href="#" class="btn btn-primary" id="btnNuevo"><i class="icon16 i-plus"></i> Nuevo</a>
        </div>
    </div>
</div>

<!-- contenedor de la grilla (se cierra en list_footer.php) -->
<div class="pra-list-wrap">
<div class="row">
    <div class="col-lg-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <div class="icon"><i class="icon20 i-table"></i></div>
                <h4>Asistencias registradas</h4>
                <a href="#" class="minimize"></a>
            </div>
            <div class="panel-body">
