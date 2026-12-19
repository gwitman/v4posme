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
                        </div>
                        <div class="form-group">
                            <label class="pv2-label" for="txtVacationBalanceDay">Vacaciones Acumuladas</label>
                            <input class="form-control" readonly type="number" autocomplete="off" name="txtVacationBalanceDay" id="txtVacationBalanceDay" value="<?php echo $objEmployee->vacationBalanceDay; ?>">
                        </div>
                    </div>

                    <?php
                    //Horario guardado: horas 'HH:MM:SS' se muestran como 'HH:MM'; sin horario se sugieren Lun-Vie
                    $empHoraEntrada = isset($objEmployee->scheduleStartTime) && $objEmployee->scheduleStartTime != null ? substr((string)$objEmployee->scheduleStartTime, 0, 5) : "";
                    $empHoraSalida  = isset($objEmployee->scheduleEndTime) && $objEmployee->scheduleEndTime != null ? substr((string)$objEmployee->scheduleEndTime, 0, 5) : "";
                    $empTolerancia  = isset($objEmployee->scheduleToleranceMinutes) && $objEmployee->scheduleToleranceMinutes !== null && $objEmployee->scheduleToleranceMinutes !== "" ? (int)$objEmployee->scheduleToleranceMinutes : 0;
                    $empAlmuerzo    = isset($objEmployee->scheduleLunchMinutes) && $objEmployee->scheduleLunchMinutes !== null && $objEmployee->scheduleLunchMinutes !== "" ? (int)$objEmployee->scheduleLunchMinutes : 0;
                    $empDiasTexto   = isset($objEmployee->scheduleWorkDays) ? trim((string)$objEmployee->scheduleWorkDays) : "";
                    $empDiasGuardados = array();
                    if($empDiasTexto != ""){
                        foreach(explode(",", $empDiasTexto) as $empDiaValor){
                            $empDiasGuardados[] = (int)trim($empDiaValor);
                        }
                    }
                    else if($empHoraEntrada == "" && $empHoraSalida == ""){
                        $empDiasGuardados = array(1, 2, 3, 4, 5);
                    }
                    //Origen del horario: 1 = del departamento, 2 = propio (lo calcula edit() desde tb_employee.scheduleSource). Sin el dato se conserva el comportamiento anterior
                    if(isset($scheduleSource) && $scheduleSource !== null && $scheduleSource !== "")
                        $empOrigenHorario = (int)$scheduleSource == 2 ? 2 : 1;
                    else if(isset($objEmployee->scheduleSource) && $objEmployee->scheduleSource !== null && $objEmployee->scheduleSource !== "")
                        $empOrigenHorario = (int)$objEmployee->scheduleSource == 2 ? 2 : 1;
                    else
                        $empOrigenHorario = ($empHoraEntrada != "" && $empHoraSalida != "") ? 2 : 1;
                    ?>
                    <!-- Horario: se usa para calcular horas trabajadas, tardanzas y monto adeudado (RRHH > Horas trabajadas) -->
                    <div class="pv2-card emp-c-orange" id="cardHorario">
                        <p class="pv2-card-title"><span class="pv2-ico"><i class="icon16 i-clock"></i></span> Horario</p>

                        <div class="form-group">
                            <label class="pv2-label" for="txtScheduleSource">Origen del horario</label>
                            <select name="txtScheduleSource" id="txtScheduleSource" class="form-control">
                                <option value="1"<?php echo $empOrigenHorario == 1 ? " selected" : ""; ?>>Horario del departamento</option>
                                <option value="2"<?php echo $empOrigenHorario == 2 ? " selected" : ""; ?>>Horario propio</option>
                            </select>
                            <span class="pv2-help">El horario del departamento se configura en RRHH &gt; Configuración de horarios.</span>
                        </div>

                        <!-- Vista previa del horario del departamento (app_rrhh_horario/getDepartmentSchedule) -->
                        <div id="empHorarioDepto" class="emp-depto"<?php echo $empOrigenHorario == 2 ? ' style="display:none"' : ''; ?>>
                            <div id="empHorarioDeptoInfo" class="emp-depto-info" aria-live="polite">Seleccione el departamento para ver su horario.</div>
                        </div>

                        <div id="empHorarioPropio"<?php echo $empOrigenHorario == 1 ? ' style="display:none"' : ''; ?>>
                        <div class="emp-horario-grid">
                            <div class="form-group">
                                <label class="pv2-label" for="txtScheduleStart">Hora de entrada</label>
                                <input class="form-control" type="time" step="60" autocomplete="off" name="txtScheduleStart" id="txtScheduleStart" value="<?php echo htmlspecialchars($empHoraEntrada, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label class="pv2-label" for="txtScheduleEnd">Hora de salida</label>
                                <input class="form-control" type="time" step="60" autocomplete="off" name="txtScheduleEnd" id="txtScheduleEnd" value="<?php echo htmlspecialchars($empHoraSalida, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label class="pv2-label" for="txtScheduleTolerance">Tolerancia (min)</label>
                                <input class="form-control" type="number" min="0" max="240" step="1" inputmode="numeric" autocomplete="off" name="txtScheduleTolerance" id="txtScheduleTolerance" value="<?php echo $empTolerancia; ?>">
                            </div>
                            <div class="form-group">
                                <label class="pv2-label" for="txtScheduleLunch">Almuerzo (min)</label>
                                <input class="form-control" type="number" min="0" max="240" step="1" inputmode="numeric" autocomplete="off" name="txtScheduleLunch" id="txtScheduleLunch" value="<?php echo $empAlmuerzo; ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <span class="pv2-label" id="lblScheduleDays">Días laborables</span>
                            <div class="emp-dias" role="group" aria-labelledby="lblScheduleDays">
                                <?php
                                $empDiasSemana = array(1 => "Lun", 2 => "Mar", 3 => "Mié", 4 => "Jue", 5 => "Vie", 6 => "Sáb", 7 => "Dom");
                                foreach($empDiasSemana as $empDiaNumero => $empDiaNombre){
                                    $empDiaMarcado = in_array($empDiaNumero, $empDiasGuardados, true) ? " checked" : "";
                                    echo "<label class='emp-dia-chip'><input type='checkbox' class='emp-dia' name='txtScheduleDays[]' value='".$empDiaNumero."'".$empDiaMarcado."><span>".$empDiaNombre."</span></label>";
                                }
                                ?>
                            </div>
                            <span class="pv2-help">Deje la entrada y la salida vacías si el colaborador no tiene horario fijo. Los turnos que pasan la medianoche no se soportan.</span>
                        </div>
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
