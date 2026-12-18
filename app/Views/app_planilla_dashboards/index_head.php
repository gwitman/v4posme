<?php echo view('core_template/posme_v2_style'); ?>
<link href="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/css/posme-planilla-dashboard.css?v=1" rel="stylesheet" />

<div id="heading" class="page-header">
    <h1><i class="icon20 i-stats"></i> <?php echo esc(isset($title) && $title !== '' ? $title : 'Inicio'); ?></h1>
</div>
