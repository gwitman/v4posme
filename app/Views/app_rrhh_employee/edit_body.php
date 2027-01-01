<?php
//Vigencia del departamento y del costo por hora: historial que entrega el controlador y fecha de hoy
$empHoy          = isset($todayDate) ? (string)$todayDate : substr((string)helper_getDateTime(), 0, 10);
$empHistDepto    = (isset($valueHistory["departamentID"]) && is_array($valueHistory["departamentID"])) ? $valueHistory["departamentID"] : array();
$empHistCosto    = (isset($valueHistory["hourCost"]) && is_array($valueHistory["hourCost"])) ? $valueHistory["hourCost"] : array();
//Fechas del historial separadas por coma (la vigencia sin fecha rige desde el inicio y no cuenta)
$empVigFechas    = function($lista){
    $fechas = array();
    foreach($lista as $fila){
        if(!empty($fila["validFrom"])) $fechas[] = substr((string)$fila["validFrom"], 0, 10);
    }
    return htmlspecialchars(implode(",", $fechas), ENT_QUOTES, 'UTF-8');
};
//Lista de solo lectura, la vigencia mas reciente primero
$empVigHistorial = function($lista, $titulo) use ($empHoy){
    if(count($lista) == 0) return "";
    $html    = "";
    $vigente = false;
    foreach(array_reverse($lista) as $fila){
        $desde   = empty($fila["validFrom"]) ? "" : substr((string)$fila["validFrom"], 0, 10);
        $esActual = !$vigente && $desde <= $empHoy;
        $vigente = $vigente || $esActual;
        $html   .= "<li><span>".htmlspecialchars($desde == "" ? "Desde el inicio" : "Desde el ".$desde, ENT_QUOTES, 'UTF-8').($esActual ? " (vigente)" : "")."</span> <b>".htmlspecialchars((string)$fila["label"], ENT_QUOTES, 'UTF-8')."</b></li>";
    }
    return "<div class='emp-vig-hist'><span class='pv2-label'>".$titulo."</span><ul>".$html."</ul></div>";
};
?>
<div class="pv2 emp-form pv2-has-mbar<?php echo (isset($useMobile) && $useMobile == "1") ? " pv2-mobile" : ""; ?>">

    <!-- encabezado y acciones -->
    <div class="pv2-card pv2-header">
        <div class="pv2-header-info">
            <div class="pv2-header-icon"><i class="icon20 i-vcard"></i></div>
            <div>
                <p class="pv2-header-title">CODIGO:#<span class="invoice-num"><?php echo $objEmployee->employeNumber; ?></span></p>
                <p class="pv2-header-sub">Revisa o actualiza los datos del colaborador</p>
            </div>
        </div>
        <div class="pv2-actions">
            <a href="<?php echo base_url(); ?>/app_rrhh_employee/index" id="btnBack" class="btn btn-default"><i class="icon16 i-rotate"></i> Atras</a>
            <a href="#" class="btn btn-danger" id="btnDelete"><i class="icon16 i-remove"></i> Eliminar</a>
            <a href="#" class="btn btn-primary pv2-hide-xs" id="btnAcept"><i class="icon16 i-checkmark-4"></i> Guardar</a>
            <a href="#" class="btn btn-default <?php echo getBahavioSession($company->type, "app_rrhh_employee", "btnEmployerMenuDigital", "hidden", $objListCompanyPageSetting); ?>" id="btnLinkMenu"><i class="icon16 i-link"></i> Url Menu</a>
        </div>
    </div>
    <!-- /encabezado y acciones -->

    <!-- formulario -->
    <form id="form-new-rrhh-employee" name="form-new-rrhh-employee" role="form" autocomplete="off">
        <div class="printArea">
            <input type="hidden" id="txtCompanyID" name="txtCompanyID" value="<?php echo $objEmployee->companyID; ?>">
            <input type="hidden" id="txtBranchID" name="txtBranchID" value="<?php echo $objEmployee->branchID; ?>">
            <input type="hidden" id="txtEntityID" name="txtEntityID" value="<?php echo $objEmployee->entityID; ?>">

            <div class="row">
                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card emp-c-indigo" id="home">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-user"></i></span> Datos personales</p>

                        <div class="form-group">
                            <label class="pv2-label" for="txtFirstName">Primer Nombre <span class="pv2-req">*</span></label>
                            <input class="form-control" type="text" autocomplete="off" name="txtFirstName" id="txtFirstName" value="<?php echo $objNatural->firstName; ?>">
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtLastName">Apellidos</label>
                            <input class="form-control" type="text" autocomplete="off" name="txtLastName" id="txtLastName" value="<?php echo $objNatural->lastName; ?>">
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtIdentificationTypeID">Tipo Identificacion</label>
                            <select name="txtIdentificationTypeID" id="txtIdentificationTypeID" class="form-control">
                                <option></option>
                                <?php
                                if($objListIdentificationType)
                                foreach($objListIdentificationType as $ws){
                                    if($ws->catalogItemID == $objEmployee->identificationTypeID )
                                    echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                    echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtIdentification">Identificacion <span class="pv2-req">*</span></label>
                            <input class="form-control" type="text" autocomplete="off" name="txtIdentification" id="txtIdentification" value="<?php echo $objEmployee->numberIdentification; ?>">
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtSocialSecurityNumber">INSS</label>
                            <input class="form-control" type="text" autocomplete="off" name="txtSocialSecurityNumber" id="txtSocialSecurityNumber" value="<?php echo $objEmployee->socialSecurityNumber; ?>">
                        </div>
                    </div>
                </div>

                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card emp-c-purple">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Su trabajo</p>

                        <div class="form-group">
                            <label class="pv2-label" for="txtStatusID">Estado</label>
                            <select name="txtStatusID" id="txtStatusID" class="form-control">
                                <option></option>
                                <?php
                                if($objListWorkflowStage)
                                foreach($objListWorkflowStage as $ws){
                                    if($ws->workflowStageID == $objEmployee->statusID)
                                        echo "<option value='".$ws->workflowStageID."' selected>".$ws->name."</option>";
                                    else
                                        echo "<option value='".$ws->workflowStageID."' >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtClasificationID">Clasificacion</label>
                            <select name="txtClasificationID" id="txtClasificationID" class="form-control">
                                <option></option>
                                <?php
                                if($objListClasificationID)
                                foreach($objListClasificationID as $ws){
                                    if($ws->catalogItemID == $objEmployee->clasificationID )
                                    echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                    echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtCategoryID">Contrato</label>
                            <select name="txtCategoryID" id="txtCategoryID" class="form-control">
                                <option></option>
                                <?php
                                if($objListCategoryID)
                                foreach($objListCategoryID as $ws){
                                    if($ws->catalogItemID == $objEmployee->categoryID )
                                    echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                    echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtTypeEmployeeID">Grado</label>
                            <select name="txtTypeEmployeeID" id="txtTypeEmployeeID" class="form-control">
                                <option></option>
                                <?php
                                if($objListTypeEmployeeID)
                                foreach($objListTypeEmployeeID as $ws){
                                    if($ws->catalogItemID == $objEmployee->typeEmployeeID )
                                    echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                    echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtDepartamentID">Departamento de la empresa</label>
                            <select name="txtDepartamentID" id="txtDepartamentID" class="form-control">
                                <option></option>
                                <?php
                                if($objListDepartamentID)
                                foreach($objListDepartamentID as $ws){
                                    if($ws->catalogItemID == $objEmployee->departamentID )
                                    echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                    echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                            <?php echo $empVigHistorial($empHistDepto, "Historial de departamento"); ?>
                        </div>
                        <!-- Aparece solo si cambia el departamento (empVigRevisar) -->
                        <div class="form-group emp-vig" data-emp-vig="txtDepartamentID" data-original="<?php echo (int)$objEmployee->departamentID; ?>" data-nombre="departamento" data-hoy="<?php echo $empHoy; ?>" data-fechas="<?php echo $empVigFechas($empHistDepto); ?>" style="display:none">
                            <label class="pv2-label" for="txtDepartamentValidFrom">El nuevo departamento rige desde <span class="pv2-req">*</span></label>
                            <input class="form-control emp-vig-fecha" type="date" autocomplete="off" name="txtDepartamentValidFrom" id="txtDepartamentValidFrom" max="<?php echo $empHoy; ?>" value="<?php echo $empHoy; ?>">
                            <span class="pv2-help">Los días anteriores conservan el departamento anterior. Para deshacer el cambio, vuelva a elegir el departamento anterior con la misma fecha.</span>
                            <div class="emp-horario-aviso is-warn emp-vig-aviso" role="alert" style="display:none"></div>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtAreaID">Area</label>
                            <select name="txtAreaID" id="txtAreaID" class="form-control">
                                <option></option>
                                <?php
                                if($objListAreaID)
                                foreach($objListAreaID as $ws){
                                    if($ws->catalogItemID == $objEmployee->areaID )
                                    echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                    echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtParentDescription">Jefe Inmediato</label>
                            <div class="input-group afx-search">
                                <input type="hidden" id="txtParentEmployeeID" name="txtParentEmployeeID" value="<?php echo $objEmployee->parentEmployeeID; ?>">
                                <input class="form-control" readonly id="txtParentDescription" type="text" autocomplete="off" value="<?php echo $objParentEmployee == null  ?  ""  : ($objParentEmployee->employeNumber." / ".$objParentNatural->firstName." ".$objParentNatural->lastName); ?>">
                                <span class="input-group-btn">
                                    <button class="btn btn-default" type="button" id="btnClearEmployeeParent">
                                        <i aria-hidden="true" class="i-undo-2"></i>
                                        Limpiar
                                    </button>
                                </span>
                                <span class="input-group-btn">
                                    <button class="btn btn-primary" type="button" id="btnSearchEmployeeParent">
                                        <i aria-hidden="true" class="i-search-5"></i>
                                        Buscar
                                    </button>
                                </span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtStartOn">Fecha Inicio</label>
                            <div class="input-group date" data-date-format="yyyy-mm-dd">
                                <input size="16" class="form-control" type="text" autocomplete="off" name="txtStartOn" id="txtStartOn" value="<?php echo $objEmployee->startOn; ?>">
                                <span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtEndOn">Fecha Fin</label>
                            <div class="input-group date" data-date-format="yyyy-mm-dd">
                                <input size="16" class="form-control" type="text" autocomplete="off" name="txtEndOn" id="txtEndOn" value="<?php echo $objEmployee->endOn; ?>">
                                <span class="input-group-addon"><i class="icon16 i-calendar-4"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card is-required emp-c-teal" id="profile">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-home"></i></span> Dónde vive</p>

                        <div class="form-group">
                            <label class="pv2-label" for="txtCountryID">Pais <span class="pv2-req">*</span></label>
                            <select name="txtCountryID" id="txtCountryID" class="form-control">
                                <option></option>
                                <?php
                                if($objListCountry)
                                foreach($objListCountry as $ws){
                                    if($ws->catalogItemID == $objEmployee->countryID)
                                        echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                        echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtStateID">Departamento del pais <span class="pv2-req">*</span></label>
                            <select name="txtStateID" id="txtStateID" class="form-control">
                                <option></option>
                                <?php
                                if($objListState)
                                foreach($objListState as $ws){
                                    if($ws->catalogItemID == $objEmployee->stateID)
                                        echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                        echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtCityID">Municipio <span class="pv2-req">*</span></label>
                            <select name="txtCityID" id="txtCityID" class="form-control" data-pm-buscar="1">
                                <option></option>
                                <?php
                                if($objListCity)
                                foreach($objListCity as $ws){
                                    if($ws->catalogItemID == $objEmployee->cityID)
                                        echo "<option value='".$ws->catalogItemID."' selected >".$ws->name."</option>";
                                    else
                                        echo "<option value='".$ws->catalogItemID."'  >".$ws->name."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group" id="dropdown">
                            <label class="pv2-label" for="txtAddress">Direccion</label>
                            <textarea class="form-control" id="txtAddress" name="txtAddress" rows="3"><?php echo $objEmployee->address; ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card emp-c-green">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-coins"></i></span> Pago y vacaciones</p>

                        <?php echo view('app_rrhh_employee/emp_salario_mensual'); ?>
                        <div class="form-group">
                            <label class="pv2-label" for="txtHourCost">Costo/H</label>
                            <input class="form-control pv2-num afx-monto" type="text" inputmode="decimal" autocomplete="off" name="txtHourCost" id="txtHourCost" value="<?php echo $objEmployee->hourCost; ?>">
                            <?php echo $empVigHistorial($empHistCosto, "Historial de costo por hora"); ?>
                        </div>
                        <!-- Aparece solo si cambia el costo por hora, tambien desde el salario neto (empVigRevisar) -->
                        <div class="form-group emp-vig" data-emp-vig="txtHourCost" data-original="<?php echo $objEmployee->hourCost; ?>" data-nombre="costo por hora" data-hoy="<?php echo $empHoy; ?>" data-fechas="<?php echo $empVigFechas($empHistCosto); ?>" style="display:none">
                            <label class="pv2-label" for="txtHourCostValidFrom">El nuevo costo por hora rige desde <span class="pv2-req">*</span></label>
                            <input class="form-control emp-vig-fecha" type="date" autocomplete="off" name="txtHourCostValidFrom" id="txtHourCostValidFrom" max="<?php echo $empHoy; ?>" value="<?php echo $empHoy; ?>">
                            <span class="pv2-help">Los días anteriores conservan el costo anterior. Para deshacer el cambio, vuelva a escribir el costo anterior con la misma fecha.</span>
                            <div class="emp-horario-aviso is-warn emp-vig-aviso" role="alert" style="display:none"></div>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtVacationBalanceDay">Vacaciones Acumuladas</label>
                            <input class="form-control" readonly type="number" autocomplete="off" name="txtVacationBalanceDay" id="txtVacationBalanceDay" value="<?php echo $objEmployee->vacationBalanceDay; ?>">
                        </div>
                    </div>

                    <?php
                    //Resumen de solo lectura del horario que aplica (getScheduleSummary); se edita en Configuración de horarios
                    $empResumen      = (isset($scheduleSummary) && is_array($scheduleSummary)) ? $scheduleSummary : null;
                    $empOrigenes     = array(
                        "EMPLOYEE"   => array("texto" => "Propio", "clase" => "is-propio", "ayuda" => "El colaborador tiene un horario propio."),
                        "DEPARTMENT" => array("texto" => "Departamento", "clase" => "is-depto", "ayuda" => "Usa el horario de su departamento."),
                        "GENERAL"    => array("texto" => "General", "clase" => "is-general", "ayuda" => "Su departamento no tiene horario propio: usa el horario GENERAL de la empresa.")
                    );
                    $empOrigen       = ($empResumen && isset($empResumen["appliedSource"]) && isset($empOrigenes[$empResumen["appliedSource"]])) ? $empOrigenes[$empResumen["appliedSource"]] : array("texto" => "Sin horario", "clase" => "is-none", "ayuda" => "Ni su departamento ni la empresa tienen horario en ".(int)$scheduleYear.".");
                    //Escapa el texto de los tramos y muestra cada am / pm como etiqueta de color (.pm-ampm en posme_v2_style)
                    $empHorasColor   = function($texto){
                        return preg_replace_callback('/(\d{2}:\d{2}) (am|pm)\b/', function($m){
                            return $m[1].'<span class="pm-ampm is-'.$m[2].'">'.($m[2] == "am" ? "A.M." : "P.M.").'</span>';
                        }, htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'));
                    };
                    $empLineas       = ($empResumen && isset($empResumen["lines"]) && is_array($empResumen["lines"])) ? $empResumen["lines"] : array();
                    $empNombresDia   = array(1 => "Lunes", 2 => "Martes", 3 => "Miércoles", 4 => "Jueves", 5 => "Viernes", 6 => "Sábado", 7 => "Domingo");
                    $empUrlHorario   = (isset($urlScheduleScreen) ? $urlScheduleScreen : base_url()."/app_rrhh_horario/index")."?tab=colaborador&entityID=".(int)$objEmployee->entityID;
                    ?>
                    <!-- Horario: se usa para calcular horas trabajadas, tardanzas y monto adeudado (RRHH > Horas trabajadas). Solo lectura -->
                    <div class="pv2-card emp-c-orange" id="cardHorario">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-clock"></i></span> Horario</p>

                        <?php if($empResumen === null){ ?>
                        <div class="emp-horario-aviso is-warn" role="alert">No se pudo cargar el resumen del horario. Ábralo desde Configuración de horarios.</div>
                        <?php } else { ?>
                        <div class="emp-horario-origen">
                            <span class="pv2-label">Origen</span>
                            <span class="emp-horario-chip <?php echo $empOrigen["clase"]; ?>"><?php echo htmlspecialchars($empOrigen["texto"], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <span class="pv2-help"><?php echo htmlspecialchars($empOrigen["ayuda"], ENT_QUOTES, 'UTF-8'); ?></span>

                        <?php if(!empty($empResumen["legacy"]) && count($empLineas) > 0){ ?>
                        <div class="emp-horario-aviso is-warn" role="alert">Horario anterior convertido a tramos: revíselo y guárdelo en Configuración de horarios.</div>
                        <?php } ?>

                        <?php if(count($empLineas) == 0){ ?>
                        <div class="emp-horario-aviso">Sin tramos de horario asignados.</div>
                        <?php } else { ?>
                        <ul class="emp-horario-lineas">
                            <?php foreach($empLineas as $empLinea){ ?>
                            <li>
                                <span class="emp-horario-dia"><?php echo htmlspecialchars(isset($empNombresDia[(int)$empLinea["dayNumber"]]) ? $empNombresDia[(int)$empLinea["dayNumber"]] : (string)$empLinea["dayName"], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="emp-horario-tramos"><?php echo $empHorasColor((string)$empLinea["text"]); ?></span>
                                <span class="emp-horario-horas"><?php echo number_format((float)$empLinea["hours"], 2); ?> h</span>
                            </li>
                            <?php } ?>
                        </ul>
                        <?php } ?>

                        <div class="emp-horario-total">
                            <span>Horas semanales</span>
                            <span class="emp-horario-total-valor"><?php echo number_format((float)$empResumen["weeklyHours"], 2); ?> h</span>
                        </div>
                        <?php if(isset($empResumen["toleranceMinutes"]) && (int)$empResumen["toleranceMinutes"] > 0){ ?>
                        <span class="pv2-help">Tolerancia: <?php echo (int)$empResumen["toleranceMinutes"]; ?> min en cada tramo.</span>
                        <?php } ?>
                        <?php } ?>

                        <div class="emp-horario-acciones">
                            <a class="btn btn-primary" id="btnEditarHorario" href="<?php echo htmlspecialchars($empUrlHorario, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><i class="icon16 i-clock"></i> Editar horario</a>
                            <span class="pv2-help">Se muestra el horario que rige hoy. Se abre Configuración de horarios en otra pestaña, donde puede cambiarlo desde una fecha y ver su historial. Si cambia el departamento, indique desde cuándo rige y guarde la ficha para ver el horario que le aplica.</span>
                        </div>
                    </div>

                    <div class="pv2-card emp-c-pink">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-tags-2"></i></span> Referencias</p>

                        <div class="form-group">
                            <label class="pv2-label" for="txtReference1"><?php echo getBahavioSession($company->type,'app_rrhh_employee','labelReference1','Referencia1',$objListCompanyPageSetting) ?></label>
                            <input class="form-control" type="text" autocomplete="off" name="txtReference1" id="txtReference1" value="<?php echo $objEmployee->reference1; ?>">
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtReference2">Referencia2</label>
                            <input class="form-control" type="text" autocomplete="off" name="txtReference2" id="txtReference2" value="<?php echo $objEmployee->reference2; ?>">
                        </div>
                    </div>

                    <!-- Reloj biometrico: datos con los que el colaborador se envia a los relojes (RRHH > Relojes biometricos). El PIN del reloj es el employeeID -->
                    <div class="pv2-card emp-c-purple" id="cardRelojBiometrico">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-vcard"></i></span> Reloj biométrico</p>

                        <div class="form-group">
                            <label class="pv2-label" for="txtBiometricPassword">PIN o contraseña del reloj</label>
                            <input class="form-control" type="text" inputmode="numeric" pattern="\d{0,8}" maxlength="8" autocomplete="off" name="txtBiometricPassword" id="txtBiometricPassword" value="<?php echo htmlspecialchars((string)(isset($objEmployee->biometricPassword) ? $objEmployee->biometricPassword : ""), ENT_QUOTES, 'UTF-8'); ?>">
                            <span class="pv2-help">Solo números, máximo 8 dígitos. Déjelo vacío si el colaborador no marca con contraseña.</span>
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtBiometricRole">Rol dentro del reloj</label>
                            <select name="txtBiometricRole" id="txtBiometricRole" class="form-control">
                                <option value="0" <?php echo (int)(isset($objEmployee->biometricRole) ? $objEmployee->biometricRole : 0) === 0 ? "selected" : ""; ?>>Normal</option>
                                <option value="14" <?php echo (int)(isset($objEmployee->biometricRole) ? $objEmployee->biometricRole : 0) === 14 ? "selected" : ""; ?>>Administrador</option>
                            </select>
                            <span class="pv2-help">Se aplica al enviar los colaboradores al reloj. Por lo general debe ser Normal.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card emp-c-cyan" id="profile-phones">
                        <div class="pv2-detail-head">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-phone"></i></span> Teléfonos</p>
                            <div class="pv2-actions">
                                <a href="#" class="btn btn-default" id="btnNewPhones"><i class="icon16 i-plus"></i> Agregar</a>
                                <a href="#" class="btn btn-danger" id="btnDeletePhones"><i class="icon16 i-remove"></i> Eliminar</a>
                            </div>
                        </div>
                        <span class="pv2-help">Marque la casilla de una fila y pulse Eliminar para quitarla.</span>
                        <div class="pv2-table-wrap">
                            <table id="tb_detail_phone" class="pv2-table">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>entityPhoneID</th>
                                        <th>entityPhoneTypeID</th>
                                        <th>Tipo</th>
                                        <th>Numero</th>
                                        <th>Primario</th>
                                    </tr>
                                </thead>
                                <tbody id="body_detail_phone">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-xs-12 col-md-6">
                    <div class="pv2-card emp-c-red" id="profile-email">
                        <div class="pv2-detail-head">
                            <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-envelop"></i></span> Correos</p>
                            <div class="pv2-actions">
                                <a href="#" class="btn btn-default" id="btnNewEmail"><i class="icon16 i-plus"></i> Agregar</a>
                                <a href="#" class="btn btn-danger" id="btnDeleteEmail"><i class="icon16 i-remove"></i> Eliminar</a>
                            </div>
                        </div>
                        <span class="pv2-help">Marque la casilla de una fila y pulse Eliminar para quitarla.</span>
                        <div class="pv2-table-wrap">
                            <table id="tb_detail_email" class="pv2-table">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>entityEmailID</th>
                                        <th>Email</th>
                                        <th>Primario</th>
                                    </tr>
                                </thead>
                                <tbody id="body_detail_email">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pv2-card emp-c-slate" id="dropdown-file">
                <div class="pv2-detail-head">
                    <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-file"></i></span> Archivos</p>
                    <a href="#" class="btn btn-default" id="btnClickArchivo"><i class="icon16 i-file"></i> Abrir archivos</a>
                </div>
            </div>
        </div>
    </form>
    <!-- /formulario -->

    <!-- barra inferior (telefono) -->
    <div class="pv2-mbar">
        <div class="pv2-mbar-info">
            <p class="pv2-mbar-label">Colaborador #<?php echo $objEmployee->employeNumber; ?></p>
        </div>
        <a href="#" class="btn btn-primary" id="btnAceptMobile"><i class="icon16 i-checkmark-4"></i> Guardar</a>
    </div>
</div>

<div id="modalMenuDitigal" style="display:none">
    <h3>DATOS DE ACCESO AL MENU DIGITAL</h3>
    <br/>
    <a href="<?php echo base_url()."/app_invoice_survery/index/key/".$objEmployee->reference1; ?> " target="_blank"
       style="color:blue; font-weight:bold; text-decoration:none; margin-right:8px;">
       Link Menu Digital
    </a>
    <button class="copiar" data-url="<?php echo base_url()."/app_invoice_survery/index/key/".$objEmployee->reference1; ?> "
       style="cursor:pointer; padding:4px 8px; border:1px solid #ccc; border-radius:4px; background:#f0f0f0;">
       📋 Copiar
    </button>

    <br><br>

    <a href="<?php echo base_url()."/core_report/show/key/CxcReport_HistorySurvery/company/".$objEmployee->reference1."/parameter1/123456/parameter2/abcdef"; ?> " target="_blank"
       style="color:blue; font-weight:bold; text-decoration:none; margin-right:8px;">
       Link Reporte
    </a>
    <button class="copiar" data-url="<?php echo base_url()."/core_report/show/key/CxcReport_HistorySurvery/company/".$objEmployee->reference1."/parameter1/123456/parameter2/abcdef"; ?> "
       style="cursor:pointer; padding:4px 8px; border:1px solid #ccc; border-radius:4px; background:#f0f0f0;">
       📋 Copiar
    </button>
    <br/>
    <br/>

</div>
<?php
    helper_getHtmlOfModalDialog("ModalMenuDigital","modalMenuDitigal","fnAceptarModalMenuDigital",true);
?>
