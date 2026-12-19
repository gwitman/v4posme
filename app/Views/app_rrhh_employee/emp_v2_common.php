<style>
    /* ==========================================================
       Colaboradores - complementos del estandar pv2 (prefijo emp)
       Usada por: app_rrhh_employee news y edit.
       Requiere: posme_v2_style, posme_v2_common, afx_v2_common y pla_v2_common.
       ========================================================== */

    /* ----------------------------------------------------------
       Color por seccion (.emp-form = nuevo y editar colaborador).
       Cada tarjeta define --emp-c (color) y --emp-c-bg (fondo suave); el resto lo toma de ahi.
       ---------------------------------------------------------- */
    .emp-form .emp-c-indigo { --emp-c:#3949ab; --emp-c-bg:#eef0fb; }
    .emp-form .emp-c-purple { --emp-c:#7b1fa2; --emp-c-bg:#f5ebfa; }
    .emp-form .emp-c-teal   { --emp-c:#00897b; --emp-c-bg:#e6f5f3; }
    .emp-form .emp-c-green  { --emp-c:#2e7d32; --emp-c-bg:#ebf6ec; }
    .emp-form .emp-c-orange { --emp-c:#ef6c00; --emp-c-bg:#fff3e6; }
    .emp-form .emp-c-pink   { --emp-c:#c2185b; --emp-c-bg:#fdeaf1; }
    .emp-form .emp-c-cyan   { --emp-c:#0288d1; --emp-c-bg:#e6f4fb; }
    .emp-form .emp-c-red    { --emp-c:#d84315; --emp-c-bg:#fdeee8; }
    .emp-form .emp-c-slate  { --emp-c:#455a64; --emp-c-bg:#eef2f4; }

    /* Encabezado: degradado de marca con el codigo destacado */
    .emp-form .pv2-header { background:linear-gradient(120deg, #283593 0%, #5e35b1 40%, #8e24aa 70%, #c2185b 100%); box-shadow:0 8px 22px rgba(94,53,177,.28); border-radius:16px; padding:18px 20px; }
    .emp-form .pv2-header-icon { background:rgba(255,255,255,.22); box-shadow:inset 0 0 0 2px rgba(255,255,255,.35); border-radius:50%; }
    .emp-form .pv2-header-title { font-size:20px; letter-spacing:.3px; }
    .emp-form .pv2-header .invoice-num { display:inline-block; margin-left:4px; padding:1px 10px; border-radius:20px; background:rgba(255,255,255,.22); }
    .emp-form .pv2-header .pv2-actions .btn { font-weight:700; border-radius:10px; box-shadow:0 2px 6px rgba(15,23,42,.18); }
    .emp-form .pv2-header .pv2-actions #btnAcept { background:#43a047; border-color:#43a047; color:#fff; }
    .emp-form .pv2-header .pv2-actions #btnAcept:hover { background:#388e3c; }
    .emp-form .pv2-header .pv2-actions #btnDelete { background:#e53935; color:#fff; }
    .emp-form #btnAceptMobile { background:#43a047; border-color:#43a047; font-weight:700; }

    /* Tarjetas: franja superior, titulo con fondo suave e icono solido del color de la seccion */
    .emp-form .pv2-card[class*="emp-c-"] { position:relative; overflow:hidden; border:1px solid #e6e8f0; border-top:4px solid var(--emp-c); border-radius:14px; padding:0 16px 14px; box-shadow:0 4px 14px rgba(15,23,42,.06); transition:box-shadow .2s ease, transform .2s ease; }
    .emp-form .pv2-card[class*="emp-c-"]:hover { box-shadow:0 8px 22px rgba(15,23,42,.10); }
    .emp-form .pv2-card.is-required[class*="emp-c-"] { border-left:1px solid #e6e8f0; }
    /* La validacion sigue mandando: tarjeta con error en rojo */
    .emp-form .pv2-card.has-error[class*="emp-c-"] { border-color:var(--pv2-bad); box-shadow:0 0 0 3px rgba(198,40,40,.15); }
    .emp-form .pv2-card[class*="emp-c-"] > .pv2-detail-head:last-child { margin-bottom:-14px; border-bottom:0; }
    .emp-form .pv2-card[class*="emp-c-"] .pv2-card-title { margin:0 -16px 14px; padding:11px 16px; background:linear-gradient(90deg, var(--emp-c-bg) 0%, #fff 100%); border-bottom:1px solid #eef0f4; color:var(--emp-c); font-size:14px; font-weight:800; text-transform:uppercase; letter-spacing:.4px; }
    .emp-form .pv2-card[class*="emp-c-"] .pv2-card-title .pv2-ico { width:32px; height:32px; flex:0 0 32px; border-radius:10px; background:var(--emp-c); color:#fff; box-shadow:0 3px 8px rgba(15,23,42,.18); }
    .emp-form .pv2-card[class*="emp-c-"] .pv2-card-title .pv2-ico i { color:#fff; }
    /* Telefonos y correos: el titulo va dentro de la barra con los botones */
    .emp-form .pv2-card[class*="emp-c-"] .pv2-detail-head { margin:0 -16px 14px; padding:8px 16px; background:linear-gradient(90deg, var(--emp-c-bg) 0%, #fff 100%); border-bottom:1px solid #eef0f4; }
    .emp-form .pv2-card[class*="emp-c-"] .pv2-detail-head .pv2-card-title { margin:0; padding:0; background:none; border:0; }
    .emp-form .pv2-card[class*="emp-c-"] .pv2-table thead th { background:var(--emp-c); }

    /* Campos: etiqueta mas legible y foco del color de la seccion */
    .emp-form .pv2-card[class*="emp-c-"] .pv2-label { color:#374151; font-weight:700; }
    .emp-form .pv2-card[class*="emp-c-"] .form-control { border-color:#d8dce6; background:#fcfcfe; }
    .emp-form .pv2-card[class*="emp-c-"] .form-control:hover { border-color:#b8bfd0; }
    .emp-form .pv2-card[class*="emp-c-"] .form-control:focus { border-color:var(--emp-c); background:#fff; box-shadow:0 0 0 3px var(--emp-c-bg); }
    .emp-form .pv2-card[class*="emp-c-"] .form-control[readonly] { background:var(--emp-c-bg); color:var(--emp-c); font-weight:700; }
    .emp-form .pv2-card[class*="emp-c-"] .btn-primary { background:var(--emp-c); border-color:var(--emp-c); }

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
    /* Salario neto mensual: campo con simbolo de moneda y tarjeta visual del Costo/H */
    .pv2 .emp-salario-input { position:relative; }
    .pv2 .emp-salario-input-ico { position:absolute; left:0; top:0; bottom:0; width:40px; display:flex; align-items:center; justify-content:center; border-radius:8px 0 0 8px; background:linear-gradient(135deg, #00897b 0%, #26a69a 100%); color:#fff; font-weight:800; pointer-events:none; }
    .pv2 .emp-salario-input .form-control { padding-left:50px; font-size:18px; font-weight:700; color:#00695c; border-color:#80cbc4; }
    .pv2 .emp-salario-input .form-control:focus { border-color:#00897b; box-shadow:0 0 0 3px rgba(0,137,123,.2); }
    .pv2 .emp-salario-ayuda { display:block; margin-top:4px; font-size:12px; color:var(--pv2-muted); }
    .pv2 .emp-salario { border-radius:14px; padding:16px; margin:0 0 15px; background:linear-gradient(135deg, #3949ab 0%, #7b1fa2 55%, #c2185b 100%); color:#fff; box-shadow:0 6px 16px rgba(123,31,162,.28); overflow-wrap:anywhere; transition:background .25s ease, box-shadow .25s ease; }
    .pv2 .emp-salario.is-vacio { background:var(--pv2-soft); color:var(--pv2-muted); box-shadow:none; border:1px dashed var(--pv2-border); }
    .pv2 .emp-salario-top { display:flex; align-items:center; gap:12px; }
    .pv2 .emp-salario-badge { flex:0 0 auto; display:inline-flex; align-items:center; justify-content:center; width:48px; height:48px; border-radius:50%; background:rgba(255,255,255,.2); }
    .pv2 .emp-salario.is-vacio .emp-salario-badge { background:#fff; border:1px solid var(--pv2-border); }
    .pv2 .emp-salario-label { display:block; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; opacity:.9; }
    .pv2 .emp-salario-monto { display:block; font-size:32px; font-weight:800; line-height:1.15; margin:2px 0; }
    .pv2 .emp-salario-detalle { display:block; font-size:12px; opacity:.85; margin-top:6px; }
    .pv2 .emp-salario-chips { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:6px; margin-top:12px; }
    .pv2 .emp-salario-chip { display:block; font-size:12px; padding:6px 10px; border-radius:10px; background:rgba(255,255,255,.16); border-left:4px solid rgba(255,255,255,.6); }
    .pv2 .emp-salario-chip b { display:block; font-size:15px; }
    .pv2 .emp-chip-mes      { border-left-color:#80deea; }
    .pv2 .emp-chip-quincena { border-left-color:#a5d6a7; }
    .pv2 .emp-chip-semana   { border-left-color:#ffe082; }
    .pv2 .emp-chip-dia      { border-left-color:#ffab91; }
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

    //Horas del mes que usa la calculadora: 30 dias x 8 h
    var EMP_HORAS_MES = 240;

    //Pinta la tarjeta a partir del Costo/H. Mensual = Costo/H x 240; quincenal = mensual / 2;
    //semanal = Costo/H x 8 h x 7 dias; diario = Costo/H x 8 h
    function empCalcularSalario(){
        if($("#empSalarioMensual").length == 0) return;
        var costoHora = pv2Num($("#txtHourCost").val());
        var diario    = costoHora * 8;
        var mensual   = costoHora * EMP_HORAS_MES;
        $("#empSalarioMonto").text(pv2Fmt(costoHora));
        $("#empSalarioMes").text(pv2Fmt(mensual));
        $("#empSalarioQuincenal").text(pv2Fmt(mensual / 2));
        $("#empSalarioSemanal").text(pv2Fmt(diario * 7));
        $("#empSalarioDiario").text(pv2Fmt(diario));
        $("#empSalarioMensual").toggleClass("is-vacio", costoHora <= 0);
    }

    //Se escribe el salario neto: Costo/H = salario / 240, a 4 decimales (precision de tb_employee.hourCost).
    //El salario no se envia (el campo no tiene name); solo se guarda el Costo/H
    function empSalarioACostoHora(){
        var salario = pv2Num($("#txtEmpSalarioNeto").val());
        if(salario <= 0){
            $("#txtHourCost").val("");
        }
        else{
            var costoHora = Math.round((salario / EMP_HORAS_MES) * 10000) / 10000;
            $("#txtHourCost").val(afxFmtMonto(costoHora.toFixed(4)));
        }
        empCalcularSalario();
    }

    //Se escribe el Costo/H: el salario neto se recalcula al reves (Costo/H x 240)
    function empCostoHoraASalario(){
        var costoHora = pv2Num($("#txtHourCost").val());
        $("#txtEmpSalarioNeto").val(costoHora > 0 ? pv2Fmt(costoHora * EMP_HORAS_MES) : "");
        empCalcularSalario();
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

        //Salario neto <-> Costo/H: cada campo recalcula al otro mientras se escribe
        $(document).on("input","#txtEmpSalarioNeto",empSalarioACostoHora);
        $(document).on("input","#txtHourCost",empCostoHoraASalario);
        empCostoHoraASalario();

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
