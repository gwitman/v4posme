<script>
    var varUseMobile = '<?php echo (isset($useMobile) && $useMobile == "1") ? "1" : "0"; ?>';
</script>
<?php echo view('core_template/posme_v2_common'); ?>
<script>
    $(document).ready(function(){
        //Combo nativo en telefono; barra inferior (una sola vez: enlazarla dos veces guardaria dos veces)
        pv2MobileSelects("#txtStatusID");
        pv2BindMobileBar();

        //Regresar a la lista / nueva / cambiar plan
        $(document).on("click","#btnBack,#btnNuevo,#btnCambiarPlan",function(){
            fnWaitOpen();
        });

        //Guardar el cambio de estado (formulario clasico save/edit)
        var guardando = false;
        $(document).on("click","#btnAcept",function(e){
            e.preventDefault();
            if(guardando) return;
            if($("#txtStatusID").val() == "" || $("#txtStatusID").val() == null){
                fnShowNotification("Seleccione el estado","error");
                return;
            }
            //Fecha de la membresia obligatoria; la fecha de pago no puede ser menor que la de inicio
            var fechaInicio = $("#txtDate").val() || "";
            var fechaPago   = $("#txtDate2").val() || "";
            if(!/^\d{4}-\d{2}-\d{2}$/.test(fechaInicio)){
                fnShowNotification("Indique la fecha de la membresía","error");
                return;
            }
            //Solo se valida si el usuario cambio la fecha de pago (la heredada de otro plan puede ser anterior)
            if(fechaPago != "" && fechaPago != $("#txtDate2").data("original") && fechaPago < fechaInicio){
                fnShowNotification("La fecha de pago no puede ser menor a la fecha de la membresía","error");
                return;
            }
            guardando = true;
            fnWaitOpen();
            $("#form-new-invoice").submit();
        });

        //Eliminar: solo membresias sin facturas (las facturadas se anulan cambiando el estado)
        $(document).on("click","#btnDelete",function(e){
            e.preventDefault();
            fnShowConfirm("Confirmar..","¿Desea eliminar esta membresía?",function(){
                fnWaitOpen();
                $.ajax({
                    cache       : false,
                    dataType    : 'json',
                    type        : 'POST',
                    url         : "<?php echo base_url(); ?>/app_sales_membership/delete",
                    data        : {
                        companyID           : <?php echo (int)$objTransactionMaster->companyID; ?>,
                        transactionID       : <?php echo (int)$objTransactionMaster->transactionID; ?>,
                        transactionMasterID : <?php echo (int)$objTransactionMaster->transactionMasterID; ?>
                    },
                    success:function(data){
                        fnWaitClose();
                        if(data.error){
                            fnShowNotification(data.message,"error");
                            return;
                        }
                        window.location = "<?php echo base_url(); ?>/app_sales_membership/index";
                    },
                    error:function(xhr,data){
                        console.info("app_sales_membership delete error");
                        fnWaitClose();
                        fnShowNotification("Error de conexión con el servidor","error");
                    }
                });
            });
        });
    });
</script>
