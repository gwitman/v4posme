<style>
    /* ==========================================================
       Planilla - detalle de colaboradores (prefijo pla)
       Grid compacto (colaborador, código, salario neto) y modal de edición.
       Usada por: app_planilla_employee_pay (news y edit).
       Los inputs del detalle siguen dentro de cada fila (celda .pla-campos oculta),
       así el formulario envía exactamente los mismos campos que antes.
       ========================================================== */

    .pv2 .pla-table-compacta td.pla-campos,
    .pv2 .pla-table-compacta th.pla-campos { display:none !important; }

    .pv2 .pla-table-compacta td { padding:10px 12px; }
    .pv2 .pla-table-compacta .pla-right { text-align:right; }
    .pv2 .pla-table-compacta .pla-center { text-align:center; }
    .pv2 .pla-table-compacta tbody tr.row_razon { transition:background-color 150ms ease; }
    .pv2 .pla-table-compacta tbody tr.row_razon:hover td { background:var(--pv2-accent-bg); }

    /* Colaborador: avatar con iniciales + nombre */
    .pla-emp { display:flex; align-items:center; gap:10px; min-width:0; cursor:pointer; }
    .pla-avatar { width:36px; height:36px; flex:0 0 36px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:13px; font-weight:700; color:#fff; background:linear-gradient(135deg, var(--pv2-accent, #3949ab) 0%, var(--pv2-accent-2, #00897b) 100%); box-shadow:0 2px 6px rgba(57,73,171,.25); text-transform:uppercase; }
    .pla-emp-nombre { font-weight:700; color:#1f2933; overflow:hidden; text-overflow:ellipsis; }
    .pla-codigo { display:inline-block; padding:3px 10px; border-radius:20px; background:var(--pv2-soft, #f6f7f9); border:1px solid var(--pv2-border, #e3e6ea); font-size:12px; font-weight:600; color:var(--pv2-muted, #6b7280); font-variant-numeric:tabular-nums; }

    /* Salario neto con moneda */
    .pla-total { display:inline-flex; align-items:baseline; gap:4px; font-weight:800; font-size:15px; color:var(--pv2-ok, #2e7d32); font-variant-numeric:tabular-nums; white-space:nowrap; }
    .pla-total .pla-moneda { font-size:11px; font-weight:700; color:var(--pv2-muted, #6b7280); }
    .pla-total.is-negative { color:var(--pv2-bad, #c62828); }

    .pla-btn-editar { border-radius:8px; font-weight:600; display:inline-flex; align-items:center; gap:4px; }

    /* Teléfono: la fila ya es tarjeta (posme_v2_style); se ajusta la nuestra */
    @media (max-width:767px) {
        .pv2 .pla-table-compacta tr.row_razon td.pla-col-emp:before { display:none; }
        .pv2 .pla-table-compacta tr.row_razon td.pla-col-emp { padding-bottom:6px; }
        .pv2 .pla-table-compacta tr.row_razon td.pla-col-accion:before { display:none; }
        .pv2 .pla-table-compacta tr.row_razon td.pla-col-accion { display:block; padding-top:8px; }
        .pv2 .pla-table-compacta tr.row_razon td.pla-col-accion .pla-btn-editar { width:100%; justify-content:center; height:42px; }
    }

    /* ---------------- Modal de edición ---------------- */
    #plaEditorModal .modal-dialog { width:92%; max-width:1200px; margin:30px auto; padding:0 12px; }
    #plaEditorModal .modal-content { border:0; border-radius:18px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(16,24,40,.45); }
    #plaEditorModal .pla-modal-hero { position:relative; overflow:hidden; display:flex; align-items:center; gap:14px; padding:20px 22px; color:#fff; background:linear-gradient(120deg, var(--pv2-accent) 0%, #4b56c2 50%, var(--pv2-accent-2) 100%); }
    #plaEditorModal .pla-modal-hero:before { content:""; position:absolute; width:220px; height:220px; right:-60px; top:-110px; border-radius:50%; background:rgba(255,255,255,.09); pointer-events:none; }
    #plaEditorModal .pla-modal-hero > * { position:relative; z-index:1; }
    #plaEditorModal .pla-avatar-lg { width:56px; height:56px; flex:0 0 56px; font-size:19px; background:rgba(255,255,255,.18); border:1px solid rgba(255,255,255,.35); box-shadow:none; }
    #plaEditorModal .pla-modal-info { flex:1 1 auto; min-width:0; }
    #plaEditorModal .pla-modal-eyebrow { margin:0; font-size:11px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; color:rgba(255,255,255,.85); }
    #plaEditorModal .pla-modal-nombre { margin:2px 0 4px; font-size:21px; font-weight:800; color:#fff; line-height:1.2; overflow:hidden; text-overflow:ellipsis; }
    #plaEditorModal .pla-modal-codigo { display:inline-block; padding:2px 10px; border-radius:20px; background:rgba(0,0,0,.18); font-size:12px; font-weight:600; }
    #plaEditorModal .pla-modal-cerrar { flex:0 0 auto; width:36px; height:36px; border:0; border-radius:50%; background:rgba(255,255,255,.18); color:#fff; font-size:22px; line-height:1; cursor:pointer; }
    #plaEditorModal .pla-modal-cerrar:hover, #plaEditorModal .pla-modal-cerrar:focus { background:rgba(255,255,255,.3); outline:0; }

    #plaEditorModal .modal-body { padding:18px 22px 6px; background:#f8fafc; }

    /* Tarjeta de salario neto */
    #plaEditorModal .pla-neto-card { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:14px 18px; margin-bottom:16px; border-radius:14px; background:#fff; border:1px solid var(--pv2-border); border-left:5px solid var(--pv2-ok); box-shadow:0 1px 3px rgba(16,24,40,.06); }
    #plaEditorModal .pla-neto-card.is-negative { border-left-color:var(--pv2-bad); }
    #plaEditorModal .pla-neto-label { display:block; font-size:11px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; color:var(--pv2-muted); }
    #plaEditorModal .pla-neto-valor { display:block; font-size:28px; font-weight:800; line-height:1.15; color:var(--pv2-ok); font-variant-numeric:tabular-nums; }
    #plaEditorModal .pla-neto-card.is-negative .pla-neto-valor { color:var(--pv2-bad); }
    #plaEditorModal .pla-neto-valor small { font-size:14px; color:var(--pv2-muted); margin-right:4px; }
    #plaEditorModal .pla-formula { display:flex; gap:8px; flex-wrap:wrap; }
    #plaEditorModal .pla-formula-chip { display:inline-flex; flex-direction:column; padding:6px 12px; border-radius:10px; font-size:11px; font-weight:600; font-variant-numeric:tabular-nums; }
    #plaEditorModal .pla-formula-chip b { font-size:14px; }
    #plaEditorModal .pla-formula-chip.is-ing { background:var(--pv2-ok-bg); color:var(--pv2-ok); }
    #plaEditorModal .pla-formula-chip.is-ded { background:var(--pv2-bad-bg); color:var(--pv2-bad); }

    /* Grupos de campos */
    #plaEditorModal .pla-grupo { background:#fff; border:1px solid var(--pv2-border); border-radius:14px; padding:14px 16px 4px; margin-bottom:14px; }
    #plaEditorModal .pla-grupo-titulo { display:flex; align-items:center; gap:8px; margin:0 0 12px; font-size:13px; font-weight:800; color:#1f2933; }
    #plaEditorModal .pla-grupo-titulo .pla-grupo-ico { width:26px; height:26px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; font-size:15px; font-weight:800; }
    #plaEditorModal .pla-grupo-ing .pla-grupo-ico  { background:var(--pv2-ok-bg);     color:var(--pv2-ok); }
    #plaEditorModal .pla-grupo-ded .pla-grupo-ico  { background:var(--pv2-bad-bg);    color:var(--pv2-bad); }
    #plaEditorModal .pla-grupo-info .pla-grupo-ico { background:var(--pv2-accent-bg); color:var(--pv2-accent); }
    #plaEditorModal .pla-grid { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:0 14px; }
    /* Con el modal ancho caben 4 campos por fila en pantallas grandes */
    @media (min-width:1100px) { #plaEditorModal .pla-grid { grid-template-columns:repeat(4, minmax(0,1fr)); } }
    #plaEditorModal .pla-campo { margin-bottom:12px; min-width:0; }
    #plaEditorModal .pla-input { position:relative; }
    #plaEditorModal .pla-input-moneda { position:absolute; left:10px; top:50%; transform:translateY(-50%); font-size:12px; font-weight:700; color:var(--pv2-muted); pointer-events:none; }
    #plaEditorModal .pla-input .form-control { height:40px; padding-left:38px; text-align:right; font-weight:600; border-radius:10px; font-variant-numeric:tabular-nums; }
    #plaEditorModal .pla-input.sin-moneda .form-control { padding-left:12px; }
    #plaEditorModal .pla-input.sin-moneda .pla-input-moneda { display:none; }
    #plaEditorModal .pla-input .form-control[readonly] { color:var(--pv2-muted); }
    #plaEditorModal .pla-auto { display:inline-block; margin-left:4px; padding:0 6px; border-radius:6px; background:var(--pv2-accent-bg); color:var(--pv2-accent); font-size:10px; font-weight:700; text-transform:uppercase; }
    #plaEditorModal .pla-nota { margin:0 0 12px; font-size:12px; color:var(--pv2-muted); }

    #plaEditorModal .modal-footer { display:flex; justify-content:flex-end; gap:10px; padding:14px 22px; background:#fff; border-top:1px solid var(--pv2-border); }
    #plaEditorModal .modal-footer .btn { min-width:130px; height:42px; border-radius:10px; font-weight:700; }

    @media (max-width:767px) {
        #plaEditorModal .modal-dialog { width:auto; margin:0; padding:0; max-width:none; min-height:100%; }
        #plaEditorModal .modal-content { border-radius:0; min-height:100vh; }
        #plaEditorModal .pla-grid { grid-template-columns:repeat(2, minmax(0,1fr)); }
        #plaEditorModal .pla-input .form-control { height:46px; font-size:17px; }
        #plaEditorModal .modal-footer { position:sticky; bottom:0; }
        #plaEditorModal .modal-footer .btn { flex:1 1 0; min-width:0; height:48px; }
    }
    @media (max-width:420px) {
        #plaEditorModal .pla-grid { grid-template-columns:minmax(0,1fr); }
    }

    /* ---------------- Tarjetas con color (se asignan por orden en plaPintarTarjetas) ---------------- */
    .pv2 .pv2-card.pla-card { --pla-c:#3949ab; --pla-c-bg:#eef0fb; border:0; border-top:5px solid var(--pla-c); border-radius:16px; padding:16px 18px; background:linear-gradient(180deg, var(--pla-c-bg) 0, #fff 64px); box-shadow:0 8px 22px -12px rgba(16,24,40,.35); transition:box-shadow 150ms ease, transform 150ms ease; }
    .pv2 .pv2-card.pla-card:hover { box-shadow:0 12px 28px -12px rgba(16,24,40,.42); }
    .pv2 .pla-card .pv2-card-title { font-size:15px; font-weight:800; color:var(--pla-c); }
    .pv2 .pla-card .pv2-card-title .pv2-ico { width:34px; height:34px; flex:0 0 34px; border-radius:10px; background:var(--pla-c); color:#fff; box-shadow:0 4px 10px -4px var(--pla-c); }
    .pv2 .pla-card .pv2-card-title .pv2-ico i { color:#fff; }
    .pv2 .pla-card .form-control { border-radius:10px; }
    .pv2 .pla-card-c0 { --pla-c:#2563eb; --pla-c-bg:#eff6ff; }
    .pv2 .pla-card-c1 { --pla-c:#9333ea; --pla-c-bg:#faf5ff; }
    .pv2 .pla-card-c2 { --pla-c:#ea580c; --pla-c-bg:#fff7ed; }
    .pv2 .pla-card-c3 { --pla-c:#0d9488; --pla-c-bg:#f0fdfa; }
    .pv2 .pla-card-c4 { --pla-c:#16a34a; --pla-c-bg:#f0fdf4; }

    /* ---------------- Combos como cuadros seleccionables (quincena) ----------------
       El combo original queda oculto: es el que se envía al servidor y el que dispara "change" */
    .pv2 .pla-tiles-source { display:none !important; }
    .pla-tiles { display:grid; grid-template-columns:repeat(auto-fill, minmax(120px, 1fr)); gap:10px; }
    .pla-tile { --pla-t:#2563eb; --pla-t-bg:#eff6ff; position:relative; border:2px solid var(--pla-t); background:var(--pla-t-bg); border-radius:16px; padding:12px 10px; min-height:76px; display:flex; align-items:center; justify-content:center; text-align:center; cursor:pointer; transition:all .15s ease; }
    .pla-tile:hover, .pla-tile:focus { box-shadow:0 0 0 4px var(--pla-t-bg), 0 6px 14px -6px var(--pla-t); transform:translateY(-1px); outline:0; }
    .pla-tile-name { font-weight:800; font-size:15px; line-height:1.2; color:var(--pla-t); text-transform:uppercase; word-break:break-word; }
    .pla-tile.is-active { background:var(--pla-t); box-shadow:0 8px 18px -8px var(--pla-t); }
    .pla-tile.is-active .pla-tile-name { color:#fff; }
    .pla-tile.is-active:after { content:"\2713"; position:absolute; top:6px; right:8px; width:20px; height:20px; border-radius:50%; background:rgba(255,255,255,.25); color:#fff; font-size:12px; font-weight:800; line-height:20px; text-align:center; }
    .pla-tile-c0 { --pla-t:#2563eb; --pla-t-bg:#eff6ff; }
    .pla-tile-c1 { --pla-t:#16a34a; --pla-t-bg:#f0fdf4; }
    .pla-tile-c2 { --pla-t:#ea580c; --pla-t-bg:#fff7ed; }
    .pla-tile-c3 { --pla-t:#9333ea; --pla-t-bg:#faf5ff; }
    .pla-tile-c4 { --pla-t:#db2777; --pla-t-bg:#fdf2f8; }
    .pla-tile-c5 { --pla-t:#0d9488; --pla-t-bg:#f0fdfa; }
    @media (max-width:767px) {
        .pla-tiles { grid-template-columns:repeat(auto-fill, minmax(100px, 1fr)); }
        .pla-tile { min-height:64px; }
    }
</style>
<script>
    /* ==========================================================
       Planilla - grid compacto y modal de edición de un colaborador
       No duplica cálculos: los valores del modal se escriben en los inputs
       de la fila y se llama a updateSummary() de la pantalla (news/edit).
       ========================================================== */

    // Campos de la fila que se muestran en el modal. grupo: ing = ingreso, ded = deducción, info = informativo
    // concepto: lleva un botón que abre en otra pestaña el detalle del monto (pla_v2_conceptos)
    var PLA_CAMPOS = [
        { id:"txtSalario",                 label:"Salario quincenal",          grupo:"ing"  },
        { id:"txtComision",                label:"Comisión",                   grupo:"ing", concepto:"comision" },
        { id:"txtBonoQuincenal",           label:"Bono quincenal",             grupo:"ing"  },
        { id:"txtAdelantos",               label:"Adelantos",                  grupo:"ded", concepto:"adelantos" },
        { id:"txtDeduccionesPrestamo",     label:"Deducción por préstamos",    grupo:"ded", concepto:"prestamos" },
        { id:"txtDeduccionesLlegadaTarde", label:"Deducción por llegada tarde",grupo:"ded", concepto:"tardanzas" },
        { id:"txtAhorro",                  label:"Ahorro",                     grupo:"ded"  },
        { id:"txtINSS",                    label:"INSS laboral (7%)",          grupo:"ded"  },
        { id:"txtIR",                      label:"IR",                         grupo:"ded"  },
        { id:"txtINSSPatronal",            label:"INSS patronal (21.5%)",      grupo:"info" },
        { id:"txtVacationBalanceDay",      label:"Vacaciones acumuladas (días)",grupo:"info", dias:true }
    ];

    var plaFilaEditando = null;   // fila (tr) abierta en el modal
    var plaSnapshot     = [];     // valores antes de abrir el modal, para Cancelar
    var plaAplicado     = false;

    // Símbolo de la moneda seleccionada en la planilla
    function plaMoneda(){
        return $.trim($("#txtCurrencyID option:selected").text());
    }

    // Iniciales del colaborador para el avatar (máximo 2 letras)
    function plaIniciales(nombre){
        var partes = $.trim(nombre || "").split(/\s+/).filter(function(p){ return p !== ""; });
        if(partes.length === 0) return "?";
        var ini = partes[0].charAt(0) + (partes.length > 1 ? partes[1].charAt(0) : "");
        return ini.toUpperCase();
    }

    // Repinta avatar, moneda y salario neto de cada fila del grid
    function plaRefrescarFilas(){
        var moneda = plaMoneda();
        $("#body_tb_transaction_master_detail tr").each(function(){
            var $fila  = $(this);
            var neto   = pv2Num($fila.find("#txtNeto").val());
            $fila.find(".pla-avatar").text(plaIniciales($fila.find("#txtEmployeeName").text()));
            $fila.find(".pla-moneda").text(moneda);
            $fila.find(".pla-total-valor").text(afxFmtMonto(neto.toFixed(2)));
            $fila.find(".pla-total").toggleClass("is-negative", neto < 0);
        });
        if(typeof plaPintarResumen === "function") plaPintarResumen();
    }

    // Crea el modal una sola vez
    function plaEnsureEditor(){
        var $modal = $("#plaEditorModal");
        if($modal.length > 0) return $modal;

        $modal = $(
            '<div class="modal fade" tabindex="-1" id="plaEditorModal" role="dialog" aria-labelledby="plaEditorTitulo">' +
                '<div class="modal-dialog" role="document">' +
                    '<div class="modal-content pv2">' +
                        '<div class="pla-modal-hero">' +
                            '<span class="pla-avatar pla-avatar-lg"></span>' +
                            '<div class="pla-modal-info">' +
                                '<p class="pla-modal-eyebrow">Detalle de pago del colaborador</p>' +
                                '<h4 class="pla-modal-nombre" id="plaEditorTitulo"></h4>' +
                                '<span class="pla-modal-codigo"></span>' +
                            '</div>' +
                            '<button type="button" class="pla-modal-cerrar" data-dismiss="modal" aria-label="Cerrar">&times;</button>' +
                        '</div>' +
                        '<div class="modal-body">' +
                            '<div class="pla-neto-card">' +
                                '<div><span class="pla-neto-label">Salario neto a pagar</span><span class="pla-neto-valor"><small class="pla-neto-moneda"></small><span class="pla-neto-monto">0.00</span></span></div>' +
                                '<div class="pla-formula">' +
                                    '<span class="pla-formula-chip is-ing">Ingresos<b class="pla-sum-ing">0.00</b></span>' +
                                    '<span class="pla-formula-chip is-ded">Deducciones<b class="pla-sum-ded">0.00</b></span>' +
                                '</div>' +
                            '</div>' +
                            '<div class="pla-grupo pla-grupo-ing"><p class="pla-grupo-titulo"><span class="pla-grupo-ico">+</span> Ingresos</p><div class="pla-grid" data-grupo="ing"></div></div>' +
                            '<div class="pla-grupo pla-grupo-ded"><p class="pla-grupo-titulo"><span class="pla-grupo-ico">&minus;</span> Deducciones</p><div class="pla-grid" data-grupo="ded"></div></div>' +
                            '<div class="pla-grupo pla-grupo-info"><p class="pla-grupo-titulo"><span class="pla-grupo-ico">i</span> Otros datos</p><div class="pla-grid" data-grupo="info"></div></div>' +
                            '<p class="pla-nota">Los campos marcados como <span class="pla-auto">auto</span> se calculan solos: INSS laboral 7%, IR según la tarifa progresiva e INSS patronal 21.5%. El INSS patronal no se descuenta del salario.</p>' +
                        '</div>' +
                        '<div class="modal-footer">' +
                            '<button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>' +
                            '<button type="button" class="btn btn-primary" id="plaEditorAplicar"><i class="icon16 i-checkmark-4"></i> Aplicar cambios</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );

        // Un input por campo, agrupado por ingreso / deducción / informativo
        $.each(PLA_CAMPOS, function(i, campo){
            var $campo = $(
                '<div class="pla-campo">' +
                    '<label class="pv2-label"></label>' +
                    '<div class="pla-input"><span class="pla-input-moneda"></span><input type="text" class="form-control pv2-num" inputmode="decimal" autocomplete="off"></div>' +
                '</div>'
            );
            var idInput = "plaEd_" + campo.id;
            $campo.find("label").attr("for", idInput).text(campo.label);
            $campo.find("input").attr({ id:idInput, "data-campo":campo.id });
            if(campo.dias) $campo.find(".pla-input").addClass("sin-moneda");
            else           $campo.find("input").addClass("afx-monto");
            if(campo.concepto){
                $campo.addClass("con-detalle").find(".pla-input").append(
                    $('<button type="button" class="btn btn-default pla-btn-detalle"><i class="icon16 i-list-2"></i></button>')
                        .attr({ "data-concepto":campo.concepto, title:"Ver detalle de " + campo.label, "aria-label":"Ver detalle de " + campo.label })
                );
            }
            $modal.find('.pla-grid[data-grupo="' + campo.grupo + '"]').append($campo);
        });

        $("body").append($modal);

        // Mientras se escribe: el valor pasa a la fila y se recalcula con updateSummary de la pantalla
        $modal.on("input change", "input[data-campo]", function(){
            if(!plaFilaEditando || this.readOnly) return;
            plaFilaEditando.find("#" + $(this).attr("data-campo")).val(this.value);
            if(typeof updateSummary === "function") updateSummary();
            plaSincronizarEditor(this);
        });

        // Aplicar: se conservan los cambios ya escritos en la fila
        $modal.on("click", "#plaEditorAplicar", function(){
            plaAplicado = true;
            $modal.find("input[data-campo]").each(function(){
                if(!this.readOnly) plaFilaEditando.find("#" + $(this).attr("data-campo")).val(afxFmtMonto(this.value) || "0.00");
            });
            $modal.modal("hide");
        });

        // Cerrar sin aplicar: se restauran los valores que había antes de abrir.
        // Con muchos colaboradores repintar el grid tarda: se muestra la pantalla de espera
        $modal.on("hidden.bs.modal", function(){
            plaEsperaAbrir();
            setTimeout(function(){
                try{
                    if(!plaAplicado){
                        $.each(plaSnapshot, function(i, item){ item.el.value = item.valor; });
                    }
                    plaFilaEditando = null;
                    plaSnapshot     = [];
                    plaRefrescarFilas();
                }
                finally{
                    plaEsperaCerrar();
                }
            }, 30);
        });

        $modal.on("shown.bs.modal", function(){
            plaEsperaCerrar();
            var $primero = $modal.find("input[data-campo]").not("[readonly]").first();
            if($primero.length && !pv2IsMobile()) $primero.trigger("focus").trigger("select");
        });

        return $modal;
    }

    // Copia los valores de la fila al modal (excepto el campo que se está escribiendo) y repinta el resumen
    function plaSincronizarEditor(inputActivo){
        if(!plaFilaEditando) return;
        var $modal  = $("#plaEditorModal");
        var moneda  = plaMoneda();
        var ing     = 0;
        var ded     = 0;

        $.each(PLA_CAMPOS, function(i, campo){
            var $origen = plaFilaEditando.find("#" + campo.id);
            var $input  = $modal.find("#plaEd_" + campo.id);
            var valor   = pv2Num($origen.val());

            if($input[0] !== inputActivo){
                $input.val(campo.dias ? $origen.val() : afxFmtMonto(valor.toFixed(2)));
            }
            if(campo.grupo === "ing") ing += valor;
            if(campo.grupo === "ded") ded += valor;
        });

        var neto = pv2Num(plaFilaEditando.find("#txtNeto").val());
        $modal.find(".pla-input-moneda").text(moneda);
        $modal.find(".pla-neto-moneda").text(moneda);
        $modal.find(".pla-neto-monto").text(afxFmtMonto(neto.toFixed(2)));
        $modal.find(".pla-sum-ing").text(moneda + " " + afxFmtMonto(ing.toFixed(2)));
        $modal.find(".pla-sum-ded").text(moneda + " " + afxFmtMonto(ded.toFixed(2)));
        $modal.find(".pla-neto-card").toggleClass("is-negative", neto < 0);
    }

    // Pantalla de espera negra del sistema (genyx-fn.js), si está disponible
    function plaEsperaAbrir(){
        if(typeof fnWaitOpen === "function") fnWaitOpen();
    }
    function plaEsperaCerrar(){
        if(typeof fnWaitClose === "function") fnWaitClose();
    }

    // Abre el modal: primero muestra la espera y deja que el navegador la pinte
    // antes de copiar los datos de la fila (con muchos colaboradores tarda y parecía congelado)
    function plaAbrirEditor($fila){
        plaEsperaAbrir();
        setTimeout(function(){
            try{
                plaPrepararEditor($fila);
            }
            catch(ex){
                console.info("plaAbrirEditor", ex);
                plaEsperaCerrar();
            }
        }, 30);
    }

    // Copia los datos de la fila al modal y lo muestra (la espera se cierra en shown.bs.modal)
    function plaPrepararEditor($fila){
        var $modal = plaEnsureEditor();

        plaFilaEditando = $fila;
        plaAplicado     = false;
        plaSnapshot     = [];
        // Se guarda todo el detalle y el total: updateSummary recalcula todas las filas
        $("#body_tb_transaction_master_detail input, #txtTotal").each(function(){
            plaSnapshot.push({ el:this, valor:this.value });
        });

        var nombre = $.trim($fila.find("#txtEmployeeName").text());
        $modal.find(".pla-avatar").text(plaIniciales(nombre));
        $modal.find(".pla-modal-nombre").text(nombre || "Colaborador");
        $modal.find(".pla-modal-codigo").text("Código " + ($.trim($fila.find("#txtEmployeeCode").text()) || "—"));

        // Los campos de solo lectura de la fila también lo son en el modal
        $.each(PLA_CAMPOS, function(i, campo){
            var $origen = $fila.find("#" + campo.id);
            var $input  = $modal.find("#plaEd_" + campo.id);
            var soloLectura = $origen.length === 0 || $origen.prop("readonly");
            $input.prop("readonly", soloLectura);
            $input.closest(".pla-campo").find(".pla-auto").remove();
            if(soloLectura) $input.closest(".pla-campo").find("label").append(' <span class="pla-auto">auto</span>');
        });

        plaSincronizarEditor(null);
        $modal.modal("show");
    }

    // Da color a las tarjetas del formulario según su orden (azul, morado, naranja, verde azulado, verde)
    function plaPintarTarjetas(){
        $("#form-new-invoice .pv2-card").each(function(i, card){
            $(card).addClass("pla-card pla-card-c" + (i % 5));
        });
    }

    // Convierte un combo en cuadros grandes de color (uno por opción).
    // El combo sigue existiendo oculto: se envía al servidor y dispara "change",
    // así toda la lógica que usa $("#idCombo") funciona igual.
    function plaConstruirCuadros(idCombo, etiqueta){
        var $select = $("#" + idCombo);
        if($select.length === 0 || $select.data("plaTiles")) return;

        var $tiles = $('<div class="pla-tiles" role="radiogroup"></div>').attr("aria-label", etiqueta);
        var indice = 0;
        $select.find("option").each(function(i, opt){
            if($.trim(opt.value) === "") return;   // la opción vacía no se muestra
            var $tile = $('<button type="button" class="pla-tile" role="radio"></button>');
            $tile.addClass("pla-tile-c" + (indice % 6));
            $tile.attr("data-value", opt.value);
            $tile.append($('<span class="pla-tile-name"></span>').text($.trim($(opt).text())));
            $tiles.append($tile);
            indice++;
        });
        if(indice === 0) return;

        // Si el tema envolvió el combo con uniform (div.selector), se oculta el envoltorio completo
        var $anchor = $select.parent().is("div.selector") ? $select.parent() : $select;
        $anchor.addClass("pla-tiles-source");
        $select.data("plaTiles", true).addClass("pla-tiles-source");
        $anchor.after($tiles);

        var sincronizar = function(){
            var valor = String($select.val());
            $tiles.find(".pla-tile").each(function(i, obj){
                var activo = String($(obj).attr("data-value")) === valor;
                $(obj).toggleClass("is-active", activo).attr("aria-checked", activo ? "true" : "false");
            });
        };
        sincronizar();

        // Tocar un cuadro = elegir esa opción en el combo y avisar el cambio
        $tiles.on("click", ".pla-tile", function(){
            var valor = String($(this).attr("data-value"));
            if(String($select.val()) === valor) return;
            $select.val(valor).trigger("change");
        });
        // Si el combo cambia por código, los cuadros se actualizan
        $select.on("change", sincronizar);
    }

    $(document).ready(function(){
        plaPintarTarjetas();
        plaConstruirCuadros("txtWeekID", "Quincena");
        plaRefrescarFilas();

        // Editar desde el botón o tocando el nombre del colaborador
        $(document).on("click", "#body_tb_transaction_master_detail .pla-btn-editar, #body_tb_transaction_master_detail .pla-emp", function(e){
            e.preventDefault();
            plaAbrirEditor($(this).closest("tr"));
        });

        // La moneda del total cambia con la planilla
        $(document).on("change", "#txtCurrencyID", plaRefrescarFilas);
    });
</script>
