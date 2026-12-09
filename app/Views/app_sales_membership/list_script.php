<script>
    $(document).ready(function(){
        //Elegir otra vista de la lista
        $(document).on("click","#btnView",function(){
            window.open("<?php echo base_url(); ?>/core_view/chooseview/"+componentID,"MsgWindow","width=900,height=450");
            window.fn_aceptCallback = fn_aceptCallback;
        });

        //Abrir la membresia seleccionada
        $(document).on("click","#btnEdit",function(){
            if(objRowTableListView != undefined){
                fnWaitOpen();
                var data        = objTableListView.fnGetData(objRowTableListView);
                window.location = "<?php echo base_url(); ?>/app_sales_membership/edit/companyID/"+data[0]+"/transactionID/"+data[1]+"/transactionMasterID/"+data[2];
            }
            else{
                fnShowNotification("Seleccionar el Registro...","error");
            }
        });

        //Buscar una membresia por numero
        $(document).on("click","#btnSearchTransaction",function(){
            if($.trim($("#txtSearchTransaction").val()) == ""){
                fnShowNotification("Escriba el número de la membresía","error");
                return;
            }
            fnWaitOpen();
            $.ajax({
                cache       : false,
                dataType    : 'json',
                type        : 'POST',
                url         : "<?php echo base_url(); ?>/app_sales_membership/searchTransactionMaster",
                data        : {transactionNumber : $("#txtSearchTransaction").val() },
                success:function(data){
                    fnWaitClose();
                    if(data.error){
                        fnShowNotification(data.message,"error");
                        return;
                    }
                    window.location = "<?php echo base_url(); ?>/app_sales_membership/edit/companyID/"+data.companyID+"/transactionID/"+data.transactionID+"/transactionMasterID/"+data.transactionMasterID;
                },
                error:function(xhr,data){
                    console.info("app_sales_membership searchTransactionMaster error");
                    fnWaitClose();
                    fnShowNotification("Error de conexión con el servidor","error");
                }
            });
        });

        //Eliminar (solo membresias sin facturas; las facturadas se anulan desde la membresia)
        $(document).on("click","#btnEliminar",function(){
            if(objRowTableListView != undefined){
                var data = objTableListView.fnGetData(objRowTableListView);
                fnShowConfirm("Confirmar..","¿Desea eliminar esta membresía? Si ya tiene facturas debe anularla en lugar de eliminarla.",function(){
                    fnWaitOpen();
                    $.ajax({
                        cache       : false,
                        dataType    : 'json',
                        type        : 'POST',
                        url         : "<?php echo base_url(); ?>/app_sales_membership/delete",
                        data        : {companyID : data[0], transactionID : data[1], transactionMasterID : data[2] },
                        success:function(data){
                            fnWaitClose();
                            if(data.error){
                                fnShowNotification(data.message,"error");
                                return;
                            }
                            fnShowNotification("Membresía eliminada","success");
                            objTableListView.fnDeleteRow(objRowTableListView);
                        },
                        error:function(xhr,data){
                            console.info("app_sales_membership delete error");
                            fnWaitClose();
                            fnShowNotification("Error de conexión con el servidor","error");
                        }
                    });
                });
            }
            else{
                fnShowNotification("Seleccionar el Registro...","error");
            }
        });

        //Nueva membresia
        $(document).on("click","#btnNuevo",function(){
            fnWaitOpen();
            window.location = "<?php echo base_url(); ?>/app_sales_membership/add";
        });
    });

    function fn_aceptCallback(data){
        var dataViewID  = data[0];
        window.location = "../../app_sales_membership/index/"+dataViewID;
    }
</script>
<?php /* Ventana Enviar notificacion (WhatsApp manual) */ echo view('app_sales_membership/notification_modal'); ?>
