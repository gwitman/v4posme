                <?php
                    //Etiquetas opcionales (getBehavio); la lista se renderiza sin $dataView en el molde
                    $schListTitle = (isset($labels) && is_array($labels) && !empty($labels["scheduleTitlePlural"])) ? $labels["scheduleTitlePlural"] : "Cronogramas";
                    $schRecTitle  = (isset($labels) && is_array($labels) && !empty($labels["recordTitle"])) ? $labels["recordTitle"] : "Expediente";
                ?>
                <div id="heading" class="page-header">
                    <h1><i class="icon20 i-calendar-4"></i> LISTA DE <?php echo htmlspecialchars(mb_strtoupper($schListTitle, "UTF-8"), ENT_QUOTES, "UTF-8"); ?></h1>
                </div>

                <?php echo view('core_template/posme_v2_style'); ?>

                <!-- Barra de busqueda y acciones de la lista (estandar pv2) -->
                <div class="pv2">
                    <div class="pv2-card pv2-listbar">
                        <form class="pv2-search" role="search" autocomplete="off" onsubmit="$('#btnSearchTransaction').trigger('click'); return false;">
                            <input type="text" class="form-control" id="txtSearchTransaction" placeholder="Buscar por número…" autocomplete="off" maxlength="250">
                            <button type="button" class="btn btn-primary" id="btnSearchTransaction" title="Buscar"><i class="icon16 i-search-2"></i></button>
                        </form>
                        <div class="pv2-actions">
                            <a href="#" class="btn btn-default" id="btnView"><i class="icon16 i-grid-2"></i> Vistas</a>
                            <a href="#" class="btn btn-default" id="btnEdit"><i class="icon16 i-pencil-4"></i> Ver</a>
                            <a href="#" class="btn btn-default" id="btnRecord"><i class="icon16 i-list-2"></i> <?php echo htmlspecialchars($schRecTitle, ENT_QUOTES, "UTF-8"); ?></a>
                            <a href="#" class="btn btn-danger"  id="btnEliminar"><i class="icon16 i-remove"></i> Eliminar</a>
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
