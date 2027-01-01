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

    /* Horario (solo lectura): origen, tramos por dia, horas semanales y boton a Configuracion de horarios */
    .pv2 .emp-horario-origen { display:flex; align-items:center; gap:8px; margin-bottom:4px; }
    .pv2 .emp-horario-origen .pv2-label { margin:0; }
    .pv2 .emp-horario-chip { display:inline-block; font-size:12px; font-weight:700; padding:2px 12px; border-radius:20px; border:1px solid var(--pv2-border); background:var(--pv2-soft); color:var(--pv2-muted); }
    .pv2 .emp-horario-chip.is-propio { background:#fff3e6; border-color:#fed7aa; color:#b45309; }
    .pv2 .emp-horario-chip.is-depto { background:var(--pv2-ok-bg); border-color:#c8e6c9; color:var(--pv2-ok); }
    .pv2 .emp-horario-chip.is-general { background:var(--pv2-info-bg); border-color:#bbdefb; color:var(--pv2-info); }
    .pv2 .emp-horario-chip.is-none { background:var(--pv2-bad-bg); border-color:#f5c2c2; color:var(--pv2-bad); }
    .pv2 .emp-horario-aviso { border-radius:10px; padding:10px 12px; margin:8px 0; font-size:13px; border:1px solid var(--pv2-border); background:var(--pv2-soft); color:var(--pv2-muted); overflow-wrap:anywhere; }
    .pv2 .emp-horario-aviso.is-warn { background:var(--pv2-warn-bg); border-color:#f3dfae; color:var(--pv2-warn); font-weight:600; }
    .pv2 .emp-horario-aviso.is-info { background:var(--pv2-info-bg); border-color:#bbdefb; color:var(--pv2-info); font-weight:600; }
    .pv2 .emp-horario-lineas { list-style:none; margin:8px 0; padding:0; }
    .pv2 .emp-horario-lineas li { display:flex; align-items:baseline; gap:8px; padding:6px 0; border-bottom:1px dashed var(--pv2-border); font-size:13px; }
    .pv2 .emp-horario-lineas li:last-child { border-bottom:0; }
    .pv2 .emp-horario-dia { flex:0 0 86px; font-weight:700; color:#374151; }
    .pv2 .emp-horario-tramos { flex:1 1 auto; min-width:0; overflow-wrap:anywhere; }
    .pv2 .emp-horario-horas { flex:0 0 auto; font-weight:700; font-variant-numeric:tabular-nums; }
    .pv2 .emp-horario-total { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:8px 12px; margin:4px 0; border-radius:10px; background:#fff3e6; font-weight:700; color:#374151; }
    .pv2 .emp-horario-total-valor { font-size:16px; color:#ef6c00; font-variant-numeric:tabular-nums; }
    .pv2 .emp-horario-acciones { margin-top:10px; }
    .pv2 .emp-horario-acciones .btn { min-height:44px; display:inline-flex; align-items:center; gap:6px; }
    /* Vigencia del departamento y del costo por hora: fecha del cambio e historial de solo lectura */
    .pv2 .emp-vig { padding:10px 12px; border:1px solid #f3dfae; border-left:4px solid var(--pv2-warn); border-radius:10px; background:#fffdf7; }
    .pv2 .emp-vig .form-control { max-width:260px; }
    .pv2 .emp-vig-hist { margin-top:8px; }
    .pv2 .emp-vig-hist ul { list-style:none; margin:0; padding:0; max-height:150px; overflow-y:auto; }
    .pv2 .emp-vig-hist li { display:flex; flex-wrap:wrap; justify-content:space-between; gap:2px 10px; padding:4px 0; border-bottom:1px dashed var(--pv2-border); font-size:12px; overflow-wrap:anywhere; }
    .pv2 .emp-vig-hist li:last-child { border-bottom:0; }
    @media (max-width:767px) {
        .pv2 .emp-vig .form-control { max-width:none; min-height:44px; }
    }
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
        .pv2 .emp-horario-lineas li { flex-wrap:wrap; }
        .pv2 .emp-horario-dia { flex:1 1 auto; }
        .pv2 .emp-horario-tramos { flex:1 1 100%; order:3; }
        .pv2 .emp-horario-acciones .btn { width:100%; justify-content:center; }
    }

    /* ----------------------------------------------------------
       Escritorio (ancho >= 992px): barra lateral de secciones.
       La arma empInitNav y la activa con .emp-nav-on; se ve una seccion a la vez
       (.emp-nav-una) o todas con "Ver todo". En telefono no se activa: queda el scroll.
       ---------------------------------------------------------- */
    .emp-form .emp-nav { display:none; }
    .emp-form.emp-nav-on #form-new-rrhh-employee { display:flex; align-items:flex-start; gap:16px; }
    .emp-form.emp-nav-on .emp-nav { display:flex; flex-direction:column; gap:4px; flex:0 0 240px; position:sticky; top:12px; padding:10px; background:#fff; border:1px solid #e6e8f0; border-radius:14px; box-shadow:0 4px 14px rgba(15,23,42,.06); }
    .emp-form.emp-nav-on .printArea { flex:1 1 auto; min-width:0; }
    .emp-form.emp-nav-on .emp-nav-oculta { display:none !important; }
    .emp-form.emp-nav-on.emp-nav-una .printArea .row > [class*="col-"] { width:100%; float:none; }
    .emp-form .emp-nav-item { display:flex; align-items:center; gap:10px; width:100%; min-height:44px; padding:7px 10px; border:0; border-left:4px solid transparent; border-radius:10px; background:transparent; color:#374151; font-size:13px; font-weight:700; text-align:left; cursor:pointer; transition:background .15s ease; }
    .emp-form .emp-nav-item .pv2-ico { width:30px; height:30px; flex:0 0 30px; border-radius:9px; display:inline-flex; align-items:center; justify-content:center; background:var(--emp-c, #455a64); box-shadow:0 2px 6px rgba(15,23,42,.15); }
    .emp-form .emp-nav-item .pv2-ico i { color:#fff; }
    .emp-form .emp-nav-item .emp-nav-txt { flex:1 1 auto; min-width:0; overflow-wrap:anywhere; }
    .emp-form .emp-nav-item:hover { background:var(--emp-c-bg, #eef2f4); }
    .emp-form .emp-nav-item.is-active { background:var(--emp-c-bg, #eef2f4); color:var(--emp-c, #455a64); border-left-color:var(--emp-c, #455a64); }
    .emp-form .emp-nav-item.emp-nav-todo { margin-top:6px; border-top:1px solid #eef0f4; border-radius:0 0 10px 10px; padding-top:10px; }
    /* Seccion con error de validacion: punto rojo en su boton */
    .emp-form .emp-nav-item.is-error { color:var(--pv2-bad); }
    .emp-form .emp-nav-item.is-error::after { content:"!"; flex:0 0 20px; height:20px; border-radius:50%; background:var(--pv2-bad); color:#fff; font-size:12px; line-height:20px; text-align:center; }
</style>
<script>
    /* ==========================================================
       Colaboradores - interfaz compartida entre nuevo y editar.
       No contiene logica de negocio.
       ========================================================== */
    var objTableEmail = {};
    var objTablePhone = {};
    var site_url      = "<?php echo base_url(); ?>";

    //Escapa un texto para mostrarlo o dejarlo en el value de un campo oculto
    function empEsc(value){
        return $("<div>").text(value === null || value === undefined ? "" : value).html().replace(/"/g,"&quot;");
    }

    //Solo casillas: los combos nativos del telefono no deben envolverse con uniform
    function refreschChecked(){
        $("[type='checkbox']").not(".toggle, .multiselect, .emp-dia").uniform();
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

    /* ----------------------------------------------------------
       Vigencia del departamento y del costo por hora (solo en editar: bloques .emp-vig)
       ---------------------------------------------------------- */
    //Valor comparable del campo: el costo como numero a 4 decimales; el departamento por su ID (vacio = 0)
    function empVigNumero($bloque, valor){
        return $bloque.attr("data-emp-vig") === "txtHourCost" ? Math.round(pv2Num(valor) * 10000) : pv2Num(valor);
    }

    //Error de la fecha de un bloque o "". Las fechas yyyy-MM-dd se comparan como texto
    function empVigError($bloque){
        var fecha = String($bloque.find(".emp-vig-fecha").val() || "");
        if(!/^\d{4}-\d{2}-\d{2}$/.test(fecha) || fecha < "1900-01-01") return "Indique desde qué fecha rige el nuevo " + $bloque.attr("data-nombre");
        if(fecha > $bloque.attr("data-hoy")) return "La fecha desde la que rige el nuevo " + $bloque.attr("data-nombre") + " no puede ser futura";
        return "";
    }

    //Muestra la fecha solo si el valor cambio respecto al guardado; si vuelve al original la oculta y no se envia
    function empVigRevisar($bloque){
        var valor  = $("[name='" + $bloque.attr("data-emp-vig") + "']").val();
        var cambio = empVigNumero($bloque, valor) !== empVigNumero($bloque, $bloque.attr("data-original"));
        var $fecha = $bloque.find(".emp-vig-fecha");
        if(!cambio) $fecha.val($bloque.attr("data-hoy"));
        $fecha.prop("disabled", !cambio);
        $bloque.toggleClass("is-activo", cambio).toggle(cambio);
        empVigAvisos($bloque);
    }

    //Avisos: fecha pasada (recalculo) y registros posteriores que se reemplazan
    function empVigAvisos($bloque){
        var hoy        = $bloque.attr("data-hoy");
        var fecha      = String($bloque.find(".emp-vig-fecha").val() || "");
        var avisos     = [];
        var posteriores = [];
        if(empVigError($bloque) === ""){
            posteriores = $.grep(String($bloque.attr("data-fechas") || "").split(","), function(f){ return f !== "" && f > fecha; });
            if(fecha < hoy) avisos.push("La fecha ya pasó: se recalculan las horas y los montos de los días del " + fecha + " a hoy.");
            if(posteriores.length > 0) avisos.push("El historial tiene cambios posteriores a esa fecha (" + posteriores.join(", ") + "): se reemplazan con este valor.");
        }
        else if(fecha !== "") avisos.push(empVigError($bloque) + ".");
        $bloque.find(".emp-vig-aviso").text(avisos.join(" ")).toggle(avisos.length > 0);
    }

    //Enlaza los campos (data-original trae lo guardado). En nuevo no hay bloques: no hace nada
    function empVigIniciar(){
        $(".emp-vig").each(function(){
            var $bloque = $(this);
            empVigRevisar($bloque);
            $bloque.on("input change", ".emp-vig-fecha", function(){ empVigAvisos($bloque); });
        });
        //El salario neto tambien cambia el costo; va despues de los calculos de empInitForm
        $(document).on("input change", "#txtDepartamentID, #txtHourCost, #txtEmpSalarioNeto", function(){
            $(".emp-vig").each(function(){ empVigRevisar($(this)); });
        });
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
            //Barra lateral de escritorio: marca la seccion que tiene el error
            var clave   = $(selector).closest(".emp-nav-sec").attr("data-emp-nav");
            if(clave) $(".emp-nav-item[data-emp-nav='" + clave + "']").addClass("is-error");
        }

        $(".emp-nav-item").removeClass("is-error");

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
        //El horario ya no se edita en la ficha: se asigna en RRHH > Configuracion de horarios
        //Contraseña del reloj biometrico: vacia o solo numeros, maximo 8 digitos
        if($("#txtBiometricPassword").length && !/^\d{0,8}$/.test($.trim($("#txtBiometricPassword").val()))) marcar("#txtBiometricPassword","La contraseña del reloj debe tener solo numeros (maximo 8 digitos)");

        //Vigencia del departamento y del costo por hora: solo si el valor cambio
        $(".emp-vig.is-activo").each(function(){
            var mensaje = empVigError($(this));
            if(mensaje !== "") marcar("[data-emp-vig='" + $(this).attr("data-emp-vig") + "'] .emp-vig-fecha", mensaje);
        });

        //Lleva al primer campo con error; en combos se lleva a su grupo
        if(primerCampo){
            empNavIrACampo(primerCampo);
            pv2FocusField($(primerCampo).is("select") ? $(primerCampo).closest(".form-group") : primerCampo);
        }

        return result;
    }

    /* ----------------------------------------------------------
       Barra lateral de secciones (solo escritorio)
       ---------------------------------------------------------- */
    var EMP_NAV_ANCHO_MIN = 992;   //desde este ancho de ventana se usa la barra lateral
    var empNavSeccion     = "s0";  //seccion visible; "todo" = todas las tarjetas

    /**
     * Muestra una seccion de la ficha y oculta las demas (solo con la barra activa).
     * @param string clave  data-emp-nav de la tarjeta, o "todo"
     * @return void
     */
    function empNavMostrar(clave){
        var $form   = $("#form-new-rrhh-employee");
        var $cards  = $form.find(".emp-nav-sec");
        empNavSeccion = clave;

        if(clave === "todo") $cards.removeClass("emp-nav-oculta");
        else $cards.addClass("emp-nav-oculta").filter("[data-emp-nav='" + clave + "']").removeClass("emp-nav-oculta");

        //Columnas que se quedan sin tarjeta visible no ocupan espacio
        $form.find(".printArea .row > [class*='col-']").each(function(){
            var $col = $(this);
            $col.toggleClass("emp-nav-oculta", $col.find(".emp-nav-sec").length > 0 && $col.find(".emp-nav-sec:not(.emp-nav-oculta)").length == 0);
        });

        $(".emp-form").toggleClass("emp-nav-una", clave !== "todo");
        $(".emp-nav-item").removeClass("is-active").filter("[data-emp-nav='" + clave + "']").addClass("is-active");
        empNavAjustarTablas();
    }

    /* Las tablas de telefonos y correos recalculan columnas al volverse visibles */
    function empNavAjustarTablas(){
        $.each([objTablePhone, objTableEmail], function(i, objTable){
            if(objTable && typeof objTable.fnAdjustColumnSizing === "function") objTable.fnAdjustColumnSizing(false);
        });
    }

    /* Si el campo esta en una seccion oculta, la abre antes de llevar el foco */
    function empNavIrACampo(selector){
        if(!$(".emp-form").hasClass("emp-nav-on")) return;
        var $sec = $(selector).first().closest(".emp-nav-sec");
        if($sec.length && $sec.hasClass("emp-nav-oculta")) empNavMostrar($sec.attr("data-emp-nav"));
    }

    /* Activa o quita la barra segun el ancho de la ventana */
    function empNavSegunAncho(){
        var activar = window.innerWidth >= EMP_NAV_ANCHO_MIN;
        if(activar == $(".emp-form").hasClass("emp-nav-on")) return;
        $(".emp-form").toggleClass("emp-nav-on", activar);
        empNavAjustarTablas();
    }

    /**
     * Arma la barra lateral con un boton por tarjeta (icono y titulo de la tarjeta).
     * En telefono (pv2-mobile) no se arma: la ficha sigue con scroll.
     * @return void
     */
    function empInitNav(){
        var $raiz   = $(".emp-form");
        var $cards  = $("#form-new-rrhh-employee .printArea .pv2-card[class*='emp-c-']");
        if($raiz.length == 0 || $raiz.hasClass("pv2-mobile") || $cards.length < 2) return;

        var $nav    = $('<nav class="emp-nav" aria-label="Secciones del colaborador"></nav>');
        $cards.each(function(i){
            var $card   = $(this);
            var clave   = "s" + i;
            var color   = (this.className.match(/emp-c-[a-z]+/) || [""])[0];
            var $titulo = $card.find(".pv2-card-title").first();
            var $btn    = $('<button type="button" class="emp-nav-item"></button>').addClass(color).attr("data-emp-nav", clave).attr("title", $.trim($titulo.text()));

            $card.addClass("emp-nav-sec").attr("data-emp-nav", clave);
            $btn.append($titulo.find(".pv2-ico").first().clone());
            $btn.append($('<span class="emp-nav-txt"></span>').text($.trim($titulo.text())));
            $nav.append($btn);
        });
        $nav.append('<button type="button" class="emp-nav-item emp-nav-todo emp-c-slate" data-emp-nav="todo" title="Ver todas las secciones"><span class="pv2-ico"><i class="icon16 i-list-2"></i></span><span class="emp-nav-txt">Ver todo</span></button>');
        $("#form-new-rrhh-employee").prepend($nav);

        //Clic en una seccion: la muestra y sube al inicio de la ficha si quedo fuera de vista
        $(document).on("click", ".emp-nav-item", function(){
            empNavMostrar($(this).attr("data-emp-nav"));
            var top = $("#form-new-rrhh-employee").offset().top - 12;
            if($(window).scrollTop() > top) $("html, body").animate({ scrollTop: top }, 150);
        });

        empNavMostrar(empNavSeccion);
        empNavSegunAncho();
        $(window).on("resize", empNavSegunAncho);
    }

    /* Enlaza lo comun de nuevo y editar. config: saveUrl, searchParentUrl, emailRows, phoneRows, scheduleYear (ya no se usa: el horario es de solo lectura) */
    function empInitForm(config){
        empInitTables(config.emailRows, config.phoneRows);
        empInitNav();
        afxBindCommon();

        //Salario neto <-> Costo/H: cada campo recalcula al otro mientras se escribe
        $(document).on("input","#txtEmpSalarioNeto",empSalarioACostoHora);
        $(document).on("input","#txtHourCost",empCostoHoraASalario);
        empCostoHoraASalario();
        empVigIniciar();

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
