                <?php echo view('core_template/posme_v2_style'); ?>
                <?php echo view('app_sales_schedule/schedule_v2_style'); ?>
                <?php $schRecTitle = (isset($labels) && is_array($labels) && !empty($labels["recordTitle"])) ? $labels["recordTitle"] : "Expediente"; ?>

                <div id="heading" class="page-header">
                    <h1><i class="icon20 i-list-2"></i> <?php echo htmlspecialchars($schRecTitle, ENT_QUOTES, "UTF-8"); ?></h1>
                </div>
