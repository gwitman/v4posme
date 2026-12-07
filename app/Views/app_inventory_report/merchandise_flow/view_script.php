                <!-- ./ page heading -->
                <script>
                    $(document).ready(function(){
                        $('#txtStartOn').datepicker({format:"yyyy-mm-dd"});
                        $('#txtStartOn').val(moment().format("YYYY-MM-DD"));
                        $("#txtStartOn").datepicker("update");
                        $('#txtEndOn').datepicker({format:"yyyy-mm-dd"});
                        $('#txtEndOn').val(moment().format("YYYY-MM-DD"));
                        $("#txtEndOn").datepicker("update");

                        //Hora en formato HH:mm:00 a partir del control de hora (hora, minuto, AM/PM)
                        function fnGetHora(prefijo){
                            var hora    = $("#"+prefijo+"_hora").val();
                            var minuto  = $("#"+prefijo+"_minuto").val();
                            var zona    = $("#"+prefijo+"_zona").val();
                            //12 PM = 12 (no 24) y 12 AM = 00: una hora 24 vuelve invalida la fecha y el reporte sale sin movimientos
                            hora        = parseInt(hora,10) % 12 + (zona == "PM" ? 12 : 0);
                            return ("0"+hora).slice(-2)+":"+minuto+":00";
                        }

                        //IDs marcados en el panel separados por guion; "0" = todas las transacciones
                        function fnGetListTransaction(selector){
                            var lista = $(selector).find(".mf-chip input:checked").map(function(){ return this.value; }).get();
                            return lista.length == 0 ? "0" : lista.join("-");
                        }

                        //Actualiza el estilo de los chips y el contador de seleccionadas del panel
                        function fnRefreshPanel($panel){
                            var total    = $panel.find(".mf-chip").length;
                            var marcadas = 0;
                            $panel.find(".mf-chip").each(function(){
                                var on = $(this).find("input").prop("checked");
                                $(this).toggleClass("is-on", on);
                                if(on) marcadas++;
                            });
                            $panel.find(".mf-count").text(marcadas == 0 ? "Todas" : marcadas + " de " + total);
                        }

                        //El tema (app.js) aplica uniform a todos los checkbox y su dibujo no se
                        //actualiza al marcar/desmarcar por codigo: se quita en las casillas de los chips
                        function fnRestoreUniform(){
                            if($.uniform && $.uniform.restore) $.uniform.restore(".mf-chip input");
                            $(".mf-panel").each(function(){ fnRefreshPanel($(this)); });
                        }
                        fnRestoreUniform();
                        setTimeout(fnRestoreUniform, 0);

                        //Marcar / desmarcar un chip
                        $(document).on("change", ".mf-chip input", function(){
                            fnRefreshPanel($(this).closest(".mf-panel"));
                        });

                        //Texto en minusculas y sin acentos para la busqueda
                        function fnNormalizar(texto){
                            return String(texto || "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
                        }

                        //Buscar dentro del panel
                        $(document).on("input", ".mf-search", function(){
                            var $panel  = $(this).closest(".mf-panel");
                            var filtro  = fnNormalizar($(this).val());
                            var visible = 0;
                            $panel.find(".mf-chip").each(function(){
                                var ok      = fnNormalizar($(this).attr("data-name")).indexOf(filtro) >= 0;
                                this.hidden = !ok;
                                if(ok) visible++;
                            });
                            $panel.find(".mf-empty").prop("hidden", visible > 0);
                        });

                        //Todas: marca las visibles (respeta la busqueda); Limpiar: desmarca todo
                        $(document).on("click", ".mf-all", function(){
                            var $panel = $(this).closest(".mf-panel");
                            $panel.find(".mf-chip:not([hidden]) input").prop("checked", true);
                            fnRefreshPanel($panel);
                        });
                        $(document).on("click", ".mf-clear", function(){
                            var $panel = $(this).closest(".mf-panel");
                            $panel.find(".mf-chip input").prop("checked", false);
                            fnRefreshPanel($panel);
                        });

                        $(document).on("click","#print-btn-report",function(){
                            var startOn             = $("#txtStartOn").val();
                            var endOn               = $("#txtEndOn").val();
                            var warehouseID         = $("#txtWarehouseID").val();
                            var horaInicial         = fnGetHora("txtHoraInicial");
                            var horaFinal           = fnGetHora("txtHoraFinal");
                            var transactionIDInput  = fnGetListTransaction("#txtTransactionIDInput");
                            var transactionIDOutput = fnGetListTransaction("#txtTransactionIDOutput");

                            if(!( startOn == "" || endOn == "" ) ){
                                fnWaitOpen();
                                window.location = "<?php echo base_url(); ?>/app_inventory_report/merchandise_flow/viewReport/true/startOn/"+startOn+
                                "/endOn/"+endOn+"/warehouseID/"+warehouseID+
                                "/horaInicial/"+horaInicial+"/horaFinal/"+horaFinal+
                                "/transactionIDInput/"+transactionIDInput+"/transactionIDOutput/"+transactionIDOutput;
                            }
                            else{
                                fnShowNotification("Completar los Parametros","error");
                            }
                        });
                    });
                </script>
