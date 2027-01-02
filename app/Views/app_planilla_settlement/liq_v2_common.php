<style>
    /* ==========================================================
       Liquidación - campos editables y detalle de conceptos (prefijo liq)
       Usada por: app_planilla_settlement (news y edit). Requiere pla_v2_common.
       ========================================================== */

    /* Lo que el usuario puede escribir se muestra en verde */
    .pv2 .form-control.liq-editable { background:#f0fdf4; border:2px solid #16a34a; color:#166534; font-weight:700; }
    .pv2 .form-control.liq-editable:focus { box-shadow:0 0 0 4px #dcfce7; }

    /* Cuadros del estado: más anchos para que REGISTRADO quepa en una línea */
    .pv2 .pla-tiles { grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); }

    /* Botón de detalle al lado del monto: solo aparece si hay algo pendiente */
    .pv2 .liq-campo { display:flex; gap:8px; align-items:stretch; }
    .pv2 .liq-campo .form-control { flex:1 1 auto; min-width:0; }
    .pv2 .liq-campo .liq-detalle { flex:0 0 46px; display:inline-flex; align-items:center; justify-content:center; padding:0; border:0; border-radius:10px; background:#16a34a; color:#fff; pointer-events:auto; opacity:1; cursor:pointer; }
    .pv2 .liq-campo .liq-detalle:hover, .pv2 .liq-campo .liq-detalle:focus { background:#15803d; color:#fff; }
    .pv2 .liq-campo .liq-detalle.is-oculto { display:none; }

    .pv2 .liq-aviso { margin:6px 0 0; font-size:12px; font-weight:600; color:#b45309; }

    /* Liquidación aplicada: solo consulta */
    .pv2 .liq-campos { border:0; margin:0; padding:0; min-width:0; }
    .pv2 .liq-campos[disabled] .liq-editable { background:#f4f6f8; border:1px solid #d5dae0; color:inherit; font-weight:400; }
    .pv2 .liq-campos[disabled] .pla-tile { cursor:not-allowed; pointer-events:none; }
    .pv2 .liq-campos[disabled] .pla-tile:not(.is-active) { opacity:.45; }
</style>
<script>
    /* ==========================================================
       Liquidación - salario, días pendientes y conceptos propuestos
       ========================================================== */

    var LIQ_URL       = '<?php echo base_url(); ?>/app_planilla_settlement';
    var LIQ_HORAS_MES = 240;   // el colaborador guarda su costo por hora (igual que la planilla: 120 horas por quincena)
    var liqDeuda      = 0;     // deuda total del colaborador en CxC
    var liqPeriodo    = "";    // colaborador y fechas con que se pidieron los últimos conceptos

    // Campos que el sistema propone: id del input => clave que devuelve getConceptos
    var LIQ_PROPUESTOS = {
        txtEmployeeComission:       "comision",
        txtEmployeeAdvancedPayment: "adelantos",
        txtEmployeeLoans:           "prestamos",
        txtEmployeeLateArrival:     "tardanzas"
    };

    // Salario mensual a partir del costo por hora del colaborador
    function liqSalarioMensual(costoHora){
        return pv2Num(costoHora) * LIQ_HORAS_MES;
    }

    function liqFecha(id){
        var valor = $.trim($("#" + id).val()).substring(0,10);
        return /^\d{4}-\d{2}-\d{2}$/.test(valor) && valor.substring(0,4) !== "0000" ? valor : "";
    }

    // Escribe la fecha y actualiza el calendario de escritorio, si existe
    function liqPonerFecha(id, valor){
        $("#" + id).val(valor);
        if(!pv2IsMobile() && valor !== "") $("#" + id).datepicker("update");
    }

    // Días de salario pendientes, con meses de 30 días: el último día del mes cuenta como 30
    function liqDiasPendientes(){
        var desde = liqFecha("txtEmployeePayFrom");
        var hasta = liqFecha("txtEmployeeEndDate");
        if(desde === "" || hasta === "" || desde > hasta) return 0;
        var base30 = function(fecha){
            var p      = fecha.split("-").map(Number);
            var ultimo = new Date(p[0], p[1], 0).getDate();
            return p[0] * 360 + p[1] * 30 + (p[2] === ultimo ? 30 : p[2]);
        };
        return Math.max(0, base30(hasta) - base30(desde) + 1);
    }

    // Préstamos a cobrar: toda la deuda, o lo que alcance con el dinero disponible (ingresos menos las demás deducciones).
    // Si el usuario escribió otro monto se respeta. Devuelve el monto a descontar.
    function liqPrestamos(disponible){
        var $input = $("#txtEmployeeLoans");
        var monto  = pv2Num($input.val());
        if(monto === pv2Num($input.attr("data-propuesto"))){
            monto = Math.min(liqDeuda, Math.max(0, Math.floor(disponible * 100 + 0.000001) / 100));
            $input.val(monto.toFixed(2)).attr("data-propuesto", monto.toFixed(2));
        }
        liqAvisoPrestamo(monto);
        return monto;
    }

    // Debajo del campo: cuánto debe y cuánto quedará pendiente en CxC
    function liqAvisoPrestamo(monto){
        var $campo = $("#txtEmployeeLoans").closest(".liq-campo");
        $campo.next(".liq-aviso").remove();
        if(liqDeuda - monto < 0.005) return;
        $('<p class="liq-aviso"></p>')
            .text("Deuda total " + afxFmtMonto(liqDeuda.toFixed(2)) + ". Quedará pendiente en CxC: " + afxFmtMonto((liqDeuda - monto).toFixed(2)))
            .insertAfter($campo);
    }

    // El botón de detalle se ve si el sistema encontró algo pendiente o si el campo tiene monto
    function liqMostrarDetalles(valores){
        $.each(LIQ_PROPUESTOS, function(id, clave){
            var hay = pv2Num($("#" + id).val()) > 0 || (valores && pv2Num(valores[clave]) > 0);
            $(".liq-detalle[data-concepto='" + clave + "']").toggleClass("is-oculto", !hay);
        });
    }

    // Olvida lo propuesto al colaborador anterior
    function liqReiniciar(){
        liqPeriodo = "";
        liqDeuda   = 0;
        liqAvisoPrestamo(0);
        $.each(LIQ_PROPUESTOS, function(id){ $("#" + id).val("0.00").removeAttr("data-propuesto"); });
        $("#txtEmployeePayFrom").val("").removeAttr("data-propuesto");
        liqMostrarDetalles(null);
    }

    // Pide los conceptos pendientes y los propone. Nunca pisa un valor que el usuario ya cambió.
    // conservar = true: liquidación ya guardada, solo muestra los botones y avisos sin tocar los montos.
    async function liqCargarConceptos(conservar, alTerminar){
        var empleado = $("#txtEmployeeEntityID").val();
        var fin      = liqFecha("txtEmployeeEndDate");
        var $desde   = $("#txtEmployeePayFrom");
        if(!empleado || empleado === "0" || fin === "") return;

        // Si el usuario no cambió la fecha de inicio, el sistema la vuelve a proponer
        var propia  = conservar || $desde.val() !== ($desde.attr("data-propuesto") || "");
        var inicio  = propia ? liqFecha("txtEmployeePayFrom") : "";
        var periodo = [empleado, inicio, fin].join("|");
        if(periodo === liqPeriodo) return;
        liqPeriodo  = periodo;

        var params = new URLSearchParams();
        params.append("employeeID", empleado);
        params.append("startOn",    inicio);
        params.append("endOn",      fin);

        fnWaitOpen();
        try{
            const res  = await fetch(LIQ_URL + "/getConceptos", { method:"POST", body:params });
            const json = await res.json();
            if(periodo !== liqPeriodo) return;   // ya se pidió otro colaborador u otras fechas
            if(json.error === true){ liqPeriodo = ""; fnShowNotification(json.message, "error", 15000); return; }
            if(!json.data || Object.keys(json.data).length === 0){ fnShowNotification("No hay conceptos para proponer", "error", 15000); return; }

            if(inicio === ""){
                liqPonerFecha("txtEmployeePayFrom", json.data.startOn);
                $desde.attr("data-propuesto", json.data.startOn);
            }
            liqDeuda = pv2Num(json.data.prestamos);
            if(conservar){
                // Guardada: si el préstamo es el que propuso el sistema, seguirá ajustándose a lo que alcance
                var $prestamo = $("#txtEmployeeLoans");
                var guardado  = pv2Num($prestamo.val());
                var propuesto = Math.min(liqDeuda, Math.max(0, pv2Num($("#txtEmployeeSettlement").val()) + guardado));
                $prestamo.attr("data-propuesto", Math.abs(propuesto - guardado) < 0.015 ? guardado : -1);
                liqAvisoPrestamo(guardado);
            }
            $.each(LIQ_PROPUESTOS, function(id, clave){
                if(clave === "prestamos") return;   // lo calcula liqPrestamos con lo que alcance
                var $input   = $("#" + id);
                var anterior = pv2Num($input.attr("data-propuesto"));
                $input.attr("data-propuesto", json.data[clave]);
                if(conservar || pv2Num($input.val()) !== anterior) return;
                $input.val(pv2Num(json.data[clave]).toFixed(2));
            });
            liqMostrarDetalles(json.data);
            $.each(json.data.warnings || [], function(i, aviso){ fnShowNotification(aviso, "error", 15000); });
            if(alTerminar) alTerminar();
        }
        catch(ex){
            console.info("liqCargarConceptos", ex);
            liqPeriodo = "";   // permite reintentar
            fnShowNotification("No se pudieron cargar los conceptos pendientes", "error", 15000);
        }
        finally{
            fnWaitClose();
        }
    }

    // Validación de las fechas antes de guardar
    function liqValidarFechas(){
        var error = "";
        if(liqFecha("txtEmployeeEndDate") === "") error = "Elija la fecha de fin";
        else if(liqFecha("txtEmployeePayFrom") === "") error = "Elija desde qué fecha está pendiente el salario";
        if(error !== "") fnShowNotification(error, "error", 15000);
        return error === "";
    }

    $(document).ready(function(){
        plaConstruirCuadros("txtEmployeeSettlementStatusID", "Estado");

        // Abre en otra pestaña la tabla de lo que compone el monto
        $(document).on("click", ".liq-detalle", function(e){
            e.preventDefault();
            if(!liqValidarFechas()) return;
            window.open(LIQ_URL + "/viewConcepto" +
                "/concepto/"            + $(this).attr("data-concepto") +
                "/employeeID/"          + encodeURIComponent($("#txtEmployeeEntityID").val()) +
                "/startOn/"             + liqFecha("txtEmployeePayFrom") +
                "/endOn/"               + liqFecha("txtEmployeeEndDate") +
                "/transactionMasterID/" + encodeURIComponent($("#txtTransactionMasterID").val() || "0"), "_blank");
        });
    });
</script>
