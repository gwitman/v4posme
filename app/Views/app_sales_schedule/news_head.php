                <?php echo view('core_template/posme_v2_style'); ?>
                <?php echo view('app_sales_schedule/schedule_v2_style'); ?>
                <?php $schTitle = (isset($labels) && is_array($labels) && !empty($labels["scheduleTitle"])) ? $labels["scheduleTitle"] : "Cronograma"; ?>

                <div id="heading" class="page-header">
                    <h1><i class="icon20 i-calendar-4"></i> Nuevo <?php echo htmlspecialchars($schTitle, ENT_QUOTES, "UTF-8"); ?></h1>
                </div>
