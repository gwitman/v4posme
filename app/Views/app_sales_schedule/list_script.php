<script>
    $(document).ready(function(){
        //Elegir otra vista de la lista
        $(document).on("click","#btnView",function(){
            window.open("<?php echo base_url(); ?>/core_view/chooseview/"+componentID,"MsgWindow","width=900,height=450");
            window.fn_aceptCallback = fn_aceptCallback;
        });

        //Abrir el cronograma seleccionado
        $(document).on("click","#btnEdit",function(){
            if(objRowTableListView != undefined){
                fnWaitOpen();
                var data        = objTableListView.fnGetData(objRowTableListView);
                window.location = "<?php echo base_url(); ?>/app_sales_schedule/edit/companyID/"+data[0]+"/transactionID/"+data[1]+"/transactionMasterID/"+data[2];
            }
            else{
                fnShowNotification("Seleccionar el Registro...","error");
            }
        });

        //Abrir el expediente (pantalla de seleccion de entidad)
        $(document).on("click","#btnRecord",function(e){
            e.preventDefault();
            fnWaitOpen();
            window.location = "<?php echo base_url(); ?>/app_sales_schedule/record";
        });

        //Buscar un cronograma por numero
        $(document).on("click","#btnSearchTransaction",function(){
            if($.trim($("#txtSearchTransaction").val()) == ""){
                fnShowNotification("Escriba el número del cronograma","error");
                return;
            }
            fnWaitOpen();
            $.ajax({
                cache       : false,
                dataType    : 'json',
                type        : 'POST',
                url         : "<?php echo base_url(); ?>/app_sales_schedule/searchTransactionMaster",
                data        : {transactionNumber : $("#txtSearchTransaction").val() },
                success:function(data){
                    fnWaitClose();
                    if(data.error){
                        fnShowNotification(data.message,"error");
                        return;
                    }
                    window.location = "<?php echo base_url(); ?>/app_sales_schedule/edit/companyID/"+data.companyID+"/transactionID/"+data.transactionID+"/transactionMasterID/"+data.transactionMasterID;
                },
                error:function(xhr,data){
                    console.info("app_sales_schedule searchTransactionMaster error");
                    fnWaitClose();
                    fnShowNotification("Error de conexión con el servidor","error");
                }
            });
        });

        //Eliminar (solo cronogramas en estado eliminable)
        $(document).on("click","#btnEliminar",function(){
            if(objRowTableListView != undefined){
                var data = objTableListView.fnGetData(objRowTableListView);
                fnShowConfirm("Confirmar..","¿Desea eliminar este cronograma?",function(){
                    fnWaitOpen();
                    $.ajax({
                        cache       : false,
                        dataType    : 'json',
                        type        : 'POST',
                        url         : "<?php echo base_url(); ?>/app_sales_schedule/delete",
                        data        : {companyID : data[0], transactionID : data[1], transactionMasterID : data[2] },
                        success:function(data){
                            fnWaitClose();
                            if(data.error){
                                fnShowNotification(data.message,"error");
                                return;
                            }
                            fnShowNotification("Cronograma eliminado","success");
                            objTableListView.fnDeleteRow(objRowTableListView);
                        },
                        error:function(xhr,data){
                            console.info("app_sales_schedule delete error");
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

        //Nuevo cronograma
        $(document).on("click","#btnNuevo",function(){
            fnWaitOpen();
            window.location = "<?php echo base_url(); ?>/app_sales_schedule/news";
        });
    });

    function fn_aceptCallback(data){
        var dataViewID  = data[0];
        window.location = "../../app_sales_schedule/index/"+dataViewID;
    }
</script>
