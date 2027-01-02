<style>
    /* ==========================================================
       Planilla - fechas, conceptos propuestos y tarjeta de resumen (prefijo pla)
       Usada por: app_planilla_employee_pay (news y edit). Requiere pla_v2_detalle.
       ========================================================== */
    .pv2 .pla-fechas { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:0 12px; }
    @media (max-width:991px) { .pv2 .pla-fechas { grid-template-columns:minmax(0,1fr); } }

    /* Botón de detalle al lado del monto en el modal */
    #plaEditorModal .pla-campo.con-detalle .pla-input { margin-right:48px; }
    #plaEditorModal .pla-btn-detalle { position:absolute; right:-48px; top:0; width:42px; height:100%; padding:0; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; }

    /* Resumen por colaborador */
    .pv2 .pla-resumen-wrap { margin-bottom:14px; }
    .pv2 .pla-resumen th, .pv2 .pla-resumen td { white-space:nowrap; }
    .pv2 .pla-resumen .pla-right { text-align:right; font-variant-numeric:tabular-nums; }
    .pv2 .pla-resumen td.is-ded { color:var(--pv2-bad, #c62828); }
    .pv2 .pla-resumen td.is-neto { font-weight:800; }
    .pv2 .pla-resumen tr.pla-resumen-total td { font-weight:800; border-top:2px solid var(--pv2-border, #e3e6ea); background:var(--pv2-accent-bg, #eef0fb); }
    @media (max-width:767px) {
        .pv2 .pla-resumen th, .pv2 .pla-resumen td { white-space:normal; }
    }
</style>
<script>
    /* ==========================================================
       Planilla - fechas del periodo, valores propuestos y resumen
       ========================================================== */

    var PLA_URL            = '<?php echo base_url(); ?>/app_planilla_employee_pay';
    var PLA_HORAS_QUINCENA = 120;   // el colaborador guarda su costo por hora: salario mensual / 240
    var plaPeriodoCargado  = "";    // periodo con el que se pidieron los últimos valores

    // Campos de la fila que el sistema propone: id del input => clave que devuelve getConceptos
    var PLA_PROPUESTOS = {
        txtComision:                "comision",
        txtAdelantos:               "adelantos",
        txtDeduccionesPrestamo:     "prestamos",
        txtDeduccionesLlegadaTarde: "tardanzas"
    };

    // Salario de la quincena a partir del costo por hora del colaborador
    function plaSalarioQuincenal(costoHora){
        return pv2Num(costoHora) * PLA_HORAS_QUINCENA;
    }

    function plaFecha(id){
        return $.trim($("#" + id).val()).substring(0,10);
    }

    // Escribe la fecha y actualiza el calendario de escritorio, si existe
    function plaPonerFecha(id, valor){
        $("#" + id).val(valor);
        if(!pv2IsMobile()) $("#" + id).datepicker("update");
    }

    // Devuelve el texto del problema de las fechas del periodo, o "" si están bien
    function plaErrorPeriodo(){
        var inicio = plaFecha("txtStartOn");
        var fin    = plaFecha("txtEndOn");
        var patron = /^\d{4}-\d{2}-\d{2}$/;
        if(!patron.test(inicio) || !patron.test(fin)) return "Elija la fecha de inicio y la fecha de fin de la planilla";
        if(inicio > fin) return "La fecha de inicio no puede ser mayor que la fecha de fin";
        return "";
    }

    // Validación antes de guardar
    function plaValidarFechas(){
        var error = plaErrorPeriodo();
        if(error === "" && !/^\d{4}-\d{2}-\d{2}$/.test(plaFecha("txtRegisterOn"))) error = "Elija la fecha de registro";
        if(error !== "") fnShowNotification(error, "error", 15000);
        return error === "";
    }

    // Propone inicio y fin según el ciclo y la quincena: 1 al 15, 16 a fin de mes, o el mes completo
    function plaProponerPeriodo(){
        var ciclo = $.trim($("#txtCycleID option:selected").text()).substring(0,7);
        if(!/^\d{4}-\d{2}$/.test(ciclo)) return;

        var partes    = ciclo.split("-");
        var ultimoDia = new Date(parseInt(partes[0],10), parseInt(partes[1],10), 0).getDate();
        var quincena  = parseInt($("#txtWeekID option:selected").attr("data-secuencia"),10) || 0;
        plaPonerFecha("txtStartOn", ciclo + (quincena === 2 ? "-16" : "-01"));
        plaPonerFecha("txtEndOn",   ciclo + "-" + (quincena === 1 ? "15" : ultimoDia));
        plaPeriodoCambiado();
    }

    // Al cambiar el periodo se vuelven a pedir los valores propuestos
    function plaPeriodoCambiado(){
        var periodo = plaFecha("txtStartOn") + "|" + plaFecha("txtEndOn") + "|" + $("#txtCurrencyID").val();
        if(periodo === plaPeriodoCargado || plaErrorPeriodo() !== "") return;
        plaPeriodoCargado = periodo;
        plaCargarConceptos($("#body_tb_transaction_master_detail tr"));
    }

    // Pide los valores propuestos de las filas indicadas.
    // Solo llena colaboradores aún no guardados y nunca pisa un monto que el usuario ya cambió.
    async function plaCargarConceptos($filas){
        if($filas.length === 0) return;
        var error = plaErrorPeriodo();
        if(error !== ""){
            fnShowNotification(error + " para proponer comisión, adelantos, préstamos y llegadas tarde", "error", 15000);
            return;
        }

        var params = new URLSearchParams();
        params.append("startOn",    plaFecha("txtStartOn"));
        params.append("endOn",      plaFecha("txtEndOn"));
        params.append("currencyID", $("#txtCurrencyID").val());
        $filas.each(function(){ params.append("employeeID[]", $(this).find("#txtEmployeeID").val()); });

        plaEsperaAbrir();
        try{
            const res  = await fetch(PLA_URL + "/getConceptos", { method:"POST", body:params });
            const json = await res.json();
            if(json.error === true){ plaPeriodoCargado = ""; fnShowNotification(json.message, "error", 15000); return; }
            if(!json.data || Object.keys(json.data).length === 0){ fnShowNotification("No hay valores para proponer", "error", 15000); return; }

            $filas.each(function(){
                var $fila   = $(this);
                var valores = json.data[$fila.find("#txtEmployeeID").val()];
                if(!valores) return;

                $fila.find("#txtVacationBalanceDay").val((pv2Num(valores.vacationBalance) + pv2Num(valores.vacationDays)).toFixed(2));
                if($fila.find("#txtCalendarDetailID").val() == "0"){
                    $.each(PLA_PROPUESTOS, function(id, clave){
                        var $input   = $fila.find("#" + id);
                        var anterior = pv2Num($input.attr("data-propuesto"));
                        if(pv2Num($input.val()) !== anterior) return;   // el usuario ya lo cambió
                        $input.attr("data-propuesto", valores[clave]).val(afxFmtMonto(pv2Num(valores[clave]).toFixed(2)));
                    });
                }
                $.each(valores.warnings || [], function(i, aviso){
                    fnShowNotification($.trim($fila.find("#txtEmployeeName").text()) + " - " + aviso, "error", 15000);
                });
            });
            updateSummary();
        }
        catch(ex){
            console.info("plaCargarConceptos", ex);
            plaPeriodoCargado = "";   // permite reintentar con el mismo periodo
            fnShowNotification("No se pudieron cargar los valores propuestos", "error", 15000);
        }
        finally{
            plaEsperaCerrar();
        }
    }

    // Abre en otra pestaña la tabla de lo que compone el monto
    function plaVerDetalle(concepto, $fila){
        var error = plaErrorPeriodo();
        if(error !== ""){ fnShowNotification(error, "error", 15000); return; }
        var url = PLA_URL + "/viewConcepto" +
            "/concepto/"   + concepto +
            "/employeeID/" + encodeURIComponent($fila.find("#txtEmployeeID").val()) +
            "/startOn/"    + plaFecha("txtStartOn") +
            "/endOn/"      + plaFecha("txtEndOn") +
            "/currencyID/" + encodeURIComponent($("#txtCurrencyID").val()) +
            "/calendarID/" + encodeURIComponent($("#txtCalendarPayID").val() || "0");
        window.open(url, "_blank");
    }

    // Tarjeta de resumen: todos los conceptos por colaborador y el total general
    function plaPintarResumen(){
        var $destino = $("#plaResumen");
        if($destino.length === 0) return;

        var columnas = PLA_CAMPOS.filter(function(c){ return c.grupo !== "info"; });
        columnas     = columnas.concat([{ id:"txtNeto", label:"Salario neto", grupo:"neto" }], PLA_CAMPOS.filter(function(c){ return c.grupo === "info"; }));
        var totales  = {};
        var $cuerpo  = $("<tbody></tbody>");

        // Una fila de la tabla; "valores" trae un número por columna
        var agregarFila = function(nombre, valores, clase){
            var $tr = $('<tr class="row_razon"></tr>').addClass(clase);
            $tr.append($('<td data-label="Colaborador"></td>').text(nombre));
            $.each(columnas, function(i, c){
                // Las vacaciones son días de cada persona: no se suman en el total
                var texto = (c.dias && clase) ? "" : afxFmtMonto(valores[c.id].toFixed(2));
                $tr.append($('<td class="pla-right"></td>').attr("data-label", c.label).addClass("is-" + c.grupo).text(texto));
            });
            $cuerpo.append($tr);
        };

        $("#body_tb_transaction_master_detail tr").each(function(){
            var $fila   = $(this);
            var valores = {};
            $.each(columnas, function(i, c){
                valores[c.id] = pv2Num($fila.find("#" + c.id).val());
                totales[c.id] = (totales[c.id] || 0) + valores[c.id];
            });
            agregarFila($.trim($fila.find("#txtEmployeeName").text()), valores, "");
        });

        $destino.empty();
        if($cuerpo.children().length === 0) return;
        agregarFila("TOTAL GENERAL " + plaMoneda(), totales, "pla-resumen-total");

        var $cabecera = $("<tr></tr>").append("<th>Colaborador</th>");
        $.each(columnas, function(i, c){ $cabecera.append($('<th class="pla-right"></th>').text(c.label)); });
        $destino.append($('<table class="pv2-table pla-resumen"></table>').append($("<thead></thead>").append($cabecera), $cuerpo));
    }

    $(document).ready(function(){
        plaInitDate("txtRegisterOn");
        plaInitDate("txtStartOn");
        plaInitDate("txtEndOn");

        // Planilla nueva: se propone el periodo del ciclo elegido. En una guardada solo se recuerda el actual
        if($("#txtCalendarPayID").length === 0) plaProponerPeriodo();
        else plaPeriodoCargado = plaFecha("txtStartOn") + "|" + plaFecha("txtEndOn") + "|" + $("#txtCurrencyID").val();

        $(document).on("change", "#txtCycleID, #txtWeekID", plaProponerPeriodo);
        $(document).on("change changeDate", "#txtStartOn, #txtEndOn", function(){ setTimeout(plaPeriodoCambiado, 0); });
        $(document).on("change", "#txtCurrencyID", plaPeriodoCambiado);
        $(document).on("click", "#plaEditorModal .pla-btn-detalle", function(){
            if(plaFilaEditando) plaVerDetalle($(this).attr("data-concepto"), plaFilaEditando);
        });
        plaPintarResumen();
    });
</script>
