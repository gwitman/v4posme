<style>
    /* ==========================================================
       Colaboradores - complementos del estandar pv2 (prefijo emp)
       Usada por: app_rrhh_employee news y edit.
       Requiere: posme_v2_style, posme_v2_common, afx_v2_common y pla_v2_common.
       ========================================================== */

    /* Telefonos y correos siguen siendo tabla en telefono: el encabezado explica Tipo y Primario */
    @media (max-width:767px) {
        .pv2 #tb_detail_phone, .pv2 #tb_detail_email { display:table; }
        .pv2 #tb_detail_phone thead, .pv2 #tb_detail_email thead { display:table-header-group; }
        .pv2 #tb_detail_phone tbody, .pv2 #tb_detail_email tbody { display:table-row-group; }
        .pv2 #tb_detail_phone td, .pv2 #tb_detail_email td { word-break:break-word; }
    }

    /* Horario: entrada, salida, tolerancia y almuerzo en dos columnas; una en telefono */
    .pv2 .emp-horario-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0 12px; }
    .pv2 .emp-horario-grid .form-control { width:100%; }
    /* Dias laborables: casillas nativas con aspecto de chip (sin uniform) */
    .pv2 .emp-dias { display:flex; flex-wrap:wrap; gap:6px; }
    .pv2 .emp-dia-chip { position:relative; display:inline-flex; margin:0; cursor:pointer; font-weight:600; }
    .pv2 .emp-dia-chip input { position:absolute; opacity:0; width:1px; height:1px; margin:0; }
    .pv2 .emp-dia-chip span { display:inline-flex; align-items:center; justify-content:center; min-width:52px; min-height:40px; padding:0 12px; border:1px solid var(--pv2-border); border-radius:20px; background:#fff; color:var(--pv2-muted); font-size:13px; transition:background-color .15s ease, border-color .15s ease, color .15s ease; }
    .pv2 .emp-dia-chip:hover span { border-color:var(--pv2-accent); }
    .pv2 .emp-dia-chip input:checked + span { background:var(--pv2-accent-bg); border-color:var(--pv2-accent); color:var(--pv2-accent); }
    .pv2 .emp-dia-chip input:focus-visible + span { box-shadow:0 0 0 3px rgba(57,73,171,.25); }
    /* Vista previa del horario del departamento */
    .pv2 .emp-depto-info { border-radius:10px; padding:10px 12px; margin-bottom:12px; font-size:13px; border:1px solid var(--pv2-border); background:var(--pv2-soft); color:var(--pv2-muted); overflow-wrap:anywhere; }
    .pv2 .emp-depto-info.is-ok { background:var(--pv2-ok-bg); border-color:#c8e6c9; color:#1f2933; }
    .pv2 .emp-depto-info.is-warn { background:var(--pv2-warn-bg); border-color:#f3dfae; color:var(--pv2-warn); }
    .pv2 .emp-depto-info.is-error { background:var(--pv2-bad-bg); border-color:#f5c2c2; color:var(--pv2-bad); }
    .pv2 .emp-depto-title { display:block; font-weight:700; margin-bottom:6px; }
    .pv2 .emp-depto-info.is-ok .emp-depto-title { color:var(--pv2-ok); }
    .pv2 .emp-depto-chips { display:flex; flex-wrap:wrap; gap:4px; }
    .pv2 .emp-depto-chip { display:inline-block; font-size:12px; font-weight:600; padding:2px 10px; border-radius:20px; background:#fff; border:1px solid var(--pv2-border); color:#1f2933; }
    /* Salario mensual estimado: tarjeta destacada bajo el Costo/H */
    .pv2 .emp-salario { border-radius:12px; padding:14px 16px; margin:0 0 15px; background:linear-gradient(135deg, #3949ab 0%, #5c6bc0 100%); color:#fff; box-shadow:0 4px 12px rgba(57,73,171,.25); overflow-wrap:anywhere; }
    .pv2 .emp-salario.is-vacio { background:var(--pv2-soft); color:var(--pv2-muted); box-shadow:none; border:1px dashed var(--pv2-border); }
    .pv2 .emp-salario-label { display:block; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; opacity:.9; }
    .pv2 .emp-salario-monto { display:block; font-size:30px; font-weight:800; line-height:1.2; margin:4px 0; }
    .pv2 .emp-salario-detalle { display:block; font-size:12px; opacity:.85; }
    .pv2 .emp-salario-chips { display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; }
    .pv2 .emp-salario-chip { display:inline-block; font-size:12px; padding:3px 10px; border-radius:20px; background:rgba(255,255,255,.18); }
    .pv2 .emp-salario.is-vacio .emp-salario-chip { background:#fff; border:1px solid var(--pv2-border); }
    @media (max-width:767px) {
        .pv2 .emp-salario-monto { font-size:26px; }
        .pv2 .emp-horario-grid { grid-template-columns:1fr 1fr; }
        .pv2 .emp-dia-chip span { min-width:44px; min-height:44px; }
    }
    @media (max-width:380px) {
        .pv2 .emp-horario-grid { grid-template-columns:1fr; }
    }
</style>
<script>
    /* ==========================================================
       Colaboradores - interfaz compartida entre nuevo y editar.
       No contiene logica de negocio.
       ========================================================== */
    var objTableEmail = {};
    var objTablePhone = {};
    var site_url      = "<?php echo base_url(); ?>";
    var empAnioHorario      = new Date().getFullYear();
    var empSecHorarioDepto  = 0;

    //Escapa un texto para mostrarlo o dejarlo en el value de un campo oculto
    function empEsc(value){
        return $("<div>").text(value === null || value === undefined ? "" : value).html().replace(/"/g,"&quot;");
    }

    //Solo casillas: los combos nativos del telefono no deben envolverse con uniform
    function refreschChecked(){
        $("[type='checkbox']").not(".toggle, .multiselect, .emp-dia").uniform();
    }

    //Los dias laborables son casillas nativas con estilo de chip: se quita uniform si el tema lo aplico al cargar
    function empRestaurarDias(){
        try{
            if($.uniform && $.uniform.restore) $.uniform.restore($(".emp-dia"));
        }
        catch(ex){
            console.info("empRestaurarDias uniform", ex);
        }
    }

    //Valida el horario del colaborador. Devuelve el mensaje de error o "" si es valido
    function empValidarHorario(){
        var entrada    = $.trim($("#txtScheduleStart").val() || "");
        var salida     = $.trim($("#txtScheduleEnd").val() || "");
        var tolerancia = $.trim($("#txtScheduleTolerance").val() || "");
        var almuerzo   = $.trim($("#txtScheduleLunch").val() || "");

        //Sin la tarjeta de horario no hay nada que validar
        if($("#cardHorario").length == 0) return "";

        //Horario del departamento: se exige el departamento y no se valida el horario propio
        if(empOrigenHorario() == "1"){
            if(!$("#txtDepartamentID").val()) return "Seleccione el departamento de la empresa: el colaborador usa el horario de su departamento";
            return "";
        }

        //Entrada y salida van juntas
        if(entrada != "" && salida == "") return "Indique la hora de salida del horario";
        if(salida != "" && entrada == "") return "Indique la hora de entrada del horario";

        //La salida debe ser posterior a la entrada (comparacion HH:MM en texto)
        if(entrada != "" && salida.substring(0,5) <= entrada.substring(0,5))
            return "La hora de salida debe ser mayor que la de entrada (los turnos que pasan la medianoche no se soportan)";

        //Tolerancia y almuerzo: enteros de 0 a 240; vacio se toma como 0
        if(tolerancia != "" && (!/^\d+$/.test(tolerancia) || parseInt(tolerancia, 10) > 240))
            return "La tolerancia debe ser un número entero entre 0 y 240 minutos";
        if(almuerzo != "" && (!/^\d+$/.test(almuerzo) || parseInt(almuerzo, 10) > 240))
            return "El almuerzo debe ser un número entero entre 0 y 240 minutos";

        //Con horario, al menos un dia laborable
        if(entrada != "" && $(".emp-dia:checked").length == 0)
            return "Marque al menos un día laborable del horario";

        return "";
    }

    //Origen del horario elegido: "1" = horario del departamento, "2" = horario propio
    function empOrigenHorario(){
        if($("#txtScheduleSource").length == 0) return "2";
        return String($("#txtScheduleSource").val() || "1");
    }

    //Muestra la vista previa del departamento o los campos del horario propio segun el origen
    function empMostrarOrigenHorario(){
        var esDepartamento = empOrigenHorario() == "1";
        $("#empHorarioDepto").toggle(esDepartamento);
        $("#empHorarioPropio").toggle(!esDepartamento);
        if(esDepartamento) empCargarHorarioDepto();
    }

    //Pinta la vista previa con texto seguro (sin html). tipo: ok | warn | error | info
    function empPintarHorarioDepto(tipo, titulo, chips){
        var $info = $("#empHorarioDeptoInfo");
        $info.removeClass("is-ok is-warn is-error is-info").addClass("is-" + tipo).empty();
        $("<span class='emp-depto-title'></span>").text(titulo).appendTo($info);
        if(chips && chips.length > 0){
            var $chips = $("<div class='emp-depto-chips'></div>").appendTo($info);
            $.each(chips, function(i, texto){
                $("<span class='emp-depto-chip'></span>").text(texto).appendTo($chips);
            });
        }
    }

    //Consulta el horario del departamento elegido para el año en curso (si no tiene, el servidor devuelve el GENERAL)
    async function empCargarHorarioDepto(){
        if($("#empHorarioDeptoInfo").length == 0 || empOrigenHorario() != "1") return;

        var departamentID = parseInt($("#txtDepartamentID").val(), 10);
        var anio          = empAnioHorario;
        if(!departamentID){
            empPintarHorarioDepto("warn", "Seleccione el departamento de la empresa para usar su horario.", []);
            return;
        }

        var mia = ++empSecHorarioDepto;
        empPintarHorarioDepto("info", "Consultando el horario del departamento...", []);

        var json = null;
        try{
            var res = await fetch(site_url + "/app_rrhh_horario/getDepartmentSchedule", {
                method  : "POST",
                headers : { "Content-Type" : "application/json", "X-Requested-With" : "XMLHttpRequest" },
                body    : JSON.stringify({ departamentID : departamentID, year : anio })
            });
            json = await res.json();
        }
        catch(ex){
            console.info("empCargarHorarioDepto", ex);
            json = { error : true, message : "No se pudo consultar el horario del departamento. Verifique su conexión o recargue la página." };
        }
        //Solo vale la respuesta de la ultima consulta
        if(mia != empSecHorarioDepto) return;

        //Caso error
        if(!json || json.error === true){
            empPintarHorarioDepto("error", (json && json.message) ? json.message : "No se pudo consultar el horario del departamento.", []);
            return;
        }

        //Caso sin datos: ni el departamento ni la empresa tienen horario en el año
        var datos = json.data || {};
        var s     = datos.schedule;
        if(!s){
            empPintarHorarioDepto("warn", "El departamento no tiene horario en " + anio + " y la empresa no tiene horario general. Configúrelo en RRHH > Configuración de horarios o elija Horario propio.", []);
            return;
        }

        //Caso con datos
        var nombresDia = { 1 : "Lun", 2 : "Mar", 3 : "Mié", 4 : "Jue", 5 : "Vie", 6 : "Sáb", 7 : "Dom" };
        var porDia     = s.hoursByDay || {};
        var dias       = [];
        $.each([1, 2, 3, 4, 5, 6, 7], function(i, d){
            var horas = pv2Num(porDia[d] !== undefined ? porDia[d] : porDia[String(d)]);
            if(horas > 0) dias.push(nombresDia[d] + " " + pv2Fmt(horas));
        });
        var chips = [
            String(s.startTime || "").substring(0, 5) + " a " + String(s.endTime || "").substring(0, 5),
            "Almuerzo " + Math.round(pv2Num(s.lunchMinutes)) + " min",
            "Tolerancia entrada " + Math.round(pv2Num(s.toleranceInMinutes)) + " min",
            "Tolerancia salida " + Math.round(pv2Num(s.toleranceOutMinutes)) + " min",
            pv2Fmt(s.weeklyHours) + " h por semana",
            dias.length > 0 ? dias.join(" · ") : "Sin días laborables",
            pv2Num(s.maxExtraHoursWeek) > 0 ? ("Máx. " + pv2Fmt(s.maxExtraHoursWeek) + " h extra por semana") : "Horas extra sin tope"
        ];
        if(datos.source == "GENERAL")
            empPintarHorarioDepto("warn", "El departamento no tiene horario propio en " + anio + ": se usa el horario GENERAL de la empresa.", chips);
        else
            empPintarHorarioDepto("ok", "Horario del departamento en " + anio, chips);
    }

    //Salario mensual estimado = Costo/H x 8 h x 30 dias (240 h). Diario = Costo/H x 8; quincenal = mensual / 2.
    //Solo informativo: no altera el valor del campo ni se envia al servidor
    function empCalcularSalario(){
        if($("#empSalarioMensual").length == 0) return;
        var costoHora = pv2Num($("#txtHourCost").val());
        var diario    = costoHora * 8;
        var mensual   = diario * 30;
        $("#empSalarioMonto").text(pv2Fmt(mensual));
        $("#empSalarioDiario").text(pv2Fmt(diario));
        $("#empSalarioQuincenal").text(pv2Fmt(mensual / 2));
        $("#empSalarioMensual").toggleClass("is-vacio", costoHora <= 0);
    }

    function empCheckRender(cssClass){
        return function(data, type, full){
            return '<input type="checkbox" class="' + cssClass + '"' + (data == false ? '' : ' checked="checked"') + ' value="0">';
        };
    }

    //Columna oculta con el valor para el servidor
    function empHiddenRender(nameField){
        return function(data, type, full){
            return '<input type="hidden" value="' + empEsc(data) + '" name="' + nameField + '" />';
        };
    }

    //Columna visible: conserva el campo oculto y muestra el texto
    function empTextRender(nameField){
        return function(data, type, full){
            return '<input type="hidden" value="' + empEsc(data) + '" name="' + nameField + '" />' + empEsc(data);
        };
    }

    function empPrimaryRender(nameField){
        return function(data, type, full){
            return '<input type="hidden" value="' + empEsc(data) + '" name="' + nameField + '" />' + (data == true ? "SI" : "NO");
        };
    }

    function empInitTables(emailRows, phoneRows){
        objTableEmail = $("#tb_detail_email").dataTable({
            "bPaginate"     : false,
            "bFilter"       : false,
            "bSort"         : false,
            "bInfo"         : false,
            "bAutoWidth"    : false,
            "aaData"        : emailRows,
            "aoColumnDefs"  : [
                { "aTargets" : [ 0 ], "mRender" : empCheckRender("classCheckedDetailEmail") },
                { "aTargets" : [ 1 ], "bVisible" : true, "sClass" : "hidden", "bSearchable" : false, "mRender" : empHiddenRender("txtEntityEmailID[]") },
                { "aTargets" : [ 2 ], "mRender" : empTextRender("txtEntityEmail[]") },
                { "aTargets" : [ 3 ], "mRender" : empPrimaryRender("txtEmailIsPrimary[]") }
            ]
        });

        objTablePhone = $("#tb_detail_phone").dataTable({
            "bPaginate"     : false,
            "bFilter"       : false,
            "bSort"         : false,
            "bInfo"         : false,
            "bAutoWidth"    : false,
            "aaData"        : phoneRows,
            "aoColumnDefs"  : [
                { "aTargets" : [ 0 ], "mRender" : empCheckRender("classCheckedDetailPhone") },
                { "aTargets" : [ 1 ], "bVisible" : true, "sClass" : "hidden", "bSearchable" : false, "mRender" : empHiddenRender("txtEntityPhoneID[]") },
                { "aTargets" : [ 2 ], "bVisible" : true, "sClass" : "hidden", "bSearchable" : false, "mRender" : empHiddenRender("txtEntityPhoneTypeID[]") },
                { "aTargets" : [ 3 ], "mRender" : empTextRender("txtEntityPhoneTypeDescription[]") },
                { "aTargets" : [ 4 ], "mRender" : empTextRender("txtEntityPhoneNumber[]") },
                { "aTargets" : [ 5 ], "mRender" : empPrimaryRender("txtEntityPhoneIsPrimary[]") }
            ]
        });
        refreschChecked();
    }

    //Quita las filas marcadas de una tabla
    function empDeleteChecked(objTable){
        var listRow = objTable.fnGetData();
        var length  = listRow.length;
        var i       = 0;
        var j       = 0;
        while (i < length){
            if(listRow[i][0] == true){
                objTable.fnDeleteRow(j, null, true);
                j--;
            }
            i++;
            j++;
        }
    }

    //Marca o desmarca la fila de la casilla
    function empToggleRow(objTable, checkbox){
        var objrow_ = $(checkbox).closest("tr")[0];
        var objind_ = objTable.fnGetPosition(objrow_);
        var objdat_ = objTable.fnGetData(objind_);
        objTable.fnUpdate(!objdat_[0], objind_, 0);
        refreschChecked();
    }

    //Recarga combos dependientes
    function empLoadCatalog(url, catalogItemID, targetSelector, emptySelector){
        fnWaitOpen();
        $.ajax({
            cache       : false,
            dataType    : 'json',
            type        : 'POST',
            data        : { catalogItemID : catalogItemID },
            url         : url,
            success:function(data){
                fnWaitClose();

                $(targetSelector).html("");
                $(targetSelector).append("<option value=''>N/D</option>");
                afxInitSelect2(targetSelector);

                if(emptySelector){
                    $(emptySelector).html("");
                    afxInitSelect2(emptySelector);
                }

                if(data.catalogItems == null)
                return;

                $.each(data.catalogItems,function(i,obj){
                    $(targetSelector).append("<option value='"+obj.catalogItemID+"'>"+obj.name+"</option>");
                });
            },
            error:function(xhr,data){
                fnShowNotification(data.message,"error");
                fnWaitClose();
            }
        });
    }

    function fnJefeElegido(objResponse){
        console.info("CALL onCompleteEmployee");

        $("#txtParentEmployeeID").val(objResponse[0][2]);
        $("#txtParentDescription").val(objResponse[0][3] + " / " + objResponse[0][4]);
    }

    function fnNuevoEmail(data){
        console.info("call parentNewEmail");
        objTableEmail.fnAddData([false,0,data.txtEmail,data.txtIsPrimary]);
        refreschChecked();
    }

    function fnNuevoTelefono(data){
        console.info("call parentNewPhone");
        objTablePhone.fnAddData([false,0,data.txtEntityPhoneTypeID,data.txtEntityPhoneTypeDescription,data.txtEntityPhoneNumber,data.txtIsPrimary]);
        refreschChecked();
    }

    function validateForm(){
        var result              = true;
        var timerNotification   = 15000;
        var primerCampo         = null;

        function marcar(selector, mensaje){
            fnShowNotification(mensaje,"error",timerNotification);
            result      = false;
            primerCampo = primerCampo || selector;
        }

        //Pais
        if(!$("#txtCountryID").val()) marcar("#txtCountryID","Seleccionar el Pais");
        //Departamento
        if(!$("#txtStateID").val()) marcar("#txtStateID","Seleccionar el Departamento");
        //Municipio
        if(!$("#txtCityID").val()) marcar("#txtCityID","Seleccionar el Municipio");
        //Identificacion
        if($("#txtIdentification").val() == "") marcar("#txtIdentification","Escribir la Identificacion");
        //Nombre
        if(($("#txtFirstName").val() + $("#txtLastName").val()) == "") marcar("#txtFirstName","Escribir el Nombre");
        //Horario
        var errorHorario = empValidarHorario();
        if(errorHorario != "") marcar(empOrigenHorario() == "1" ? "#txtDepartamentID" : "#cardHorario", errorHorario);

        //Lleva al primer campo con error; en combos se lleva a su grupo
        if(primerCampo){
            pv2FocusField($(primerCampo).is("select") ? $(primerCampo).closest(".form-group") : primerCampo);
        }

        return result;
    }

    /* Enlaza lo comun de nuevo y editar. config: saveUrl, searchParentUrl, emailRows, phoneRows, scheduleYear */
    function empInitForm(config){
        empInitTables(config.emailRows, config.phoneRows);
        empRestaurarDias();
        afxBindCommon();

        //Origen del horario: vista previa del departamento o campos del horario propio
        empAnioHorario = parseInt(config.scheduleYear, 10) || new Date().getFullYear();
        $(document).on("change","#txtScheduleSource",empMostrarOrigenHorario);
        $(document).on("change","#txtDepartamentID",empCargarHorarioDepto);
        empMostrarOrigenHorario();

        //Salario mensual: se recalcula mientras se escribe el Costo/H
        $(document).on("input change","#txtHourCost",empCalcularSalario);
        empCalcularSalario();

        $(document).on("click","#btnBack",function(){
            fnWaitOpen();
        });

        $(document).on("click","#btnAcept",function(e){
            e.preventDefault();
            if(validateForm()){
                fnWaitOpen();
                //El servidor recibe numero puro; un costo vacio sigue vacio
                afxLimpiarMontos("#form-new-rrhh-employee");
                $("#form-new-rrhh-employee")
                    .attr("method","POST")
                    .attr("action",config.saveUrl)
                    .submit();
            }
        });

        $("#txtCountryID").change(function(){
            empLoadCatalog(site_url + "/app_catalog_api/getCatalogItemByState", $(this).val(), "#txtStateID", "#txtCityID");
        });

        $("#txtStateID").change(function(){
            empLoadCatalog(site_url + "/app_catalog_api/getCatalogItemByCity", $(this).val(), "#txtCityID", null);
        });

        $(document).on("click","#btnNewEmail",function(e){
            e.preventDefault();
            pv2OpenSearch(site_url + "/app_rrhh_employee/add_email", "Agregar correo", "parentNewEmail", fnNuevoEmail, "width=650,height=500");
        });
        $(document).on("click","#btnDeleteEmail",function(e){
            e.preventDefault();
            empDeleteChecked(objTableEmail);
        });
        $(document).on("click",".classCheckedDetailEmail",function(){
            empToggleRow(objTableEmail, this);
        });

        $(document).on("click","#btnNewPhones",function(e){
            e.preventDefault();
            pv2OpenSearch(site_url + "/app_rrhh_employee/add_phone", "Agregar teléfono", "parentNewPhone", fnNuevoTelefono, "width=650,height=500");
        });
        $(document).on("click","#btnDeletePhones",function(e){
            e.preventDefault();
            empDeleteChecked(objTablePhone);
        });
        $(document).on("click",".classCheckedDetailPhone",function(){
            empToggleRow(objTablePhone, this);
        });

        $(document).on("click","#btnSearchEmployeeParent",function(){
            pv2OpenSearch(config.searchParentUrl, "Buscar jefe inmediato", "onCompleteEmployee", fnJefeElegido, "width=900,height=450");
        });
        $(document).on("click","#btnClearEmployeeParent",function(){
            $("#txtParentEmployeeID").val("");
            $("#txtParentDescription").val("");
        });
    }
</script>
