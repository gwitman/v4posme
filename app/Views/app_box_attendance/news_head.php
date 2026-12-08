				<link href="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/theme-genyx/js/plugins/forms/datepicker/datepicker.css" rel="stylesheet" /> 
				<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/theme-genyx/js/plugins/forms/datepicker/bootstrap-datepicker.js"></script>
				<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/theme-genyx/js/moment.min.js"></script>
				<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/theme-genyx/js/plugins/forms/mask/jquery.mask.min.js"></script>
				<script src="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/js/jLinq-2.2.1.js"></script>
				<?php echo view('core_template/posme_v2_style'); ?>
				<?php if(isset($objParameterAttendanceSource) && $objParameterAttendanceSource == "MEMBERSHIP") echo view('app_sales_membership/membership_v2_style'); ?>
				<?php echo view('app_box_attendance/attendance_v2_style'); ?>
				
				<div id="heading" class="page-header">
							<h1><i class="icon20  i-storage-2"></i> Agregar Asistencia</h1>
				</div> 