<!-- ./ page heading -->
<script>
    var varUseMobile = '<?php echo isset($useMobile) ? $useMobile : "0"; ?>';

    $(document).ready(function(){
        pv2InitDate("txtDateOnly", false);
        praUpdateDate();
        afxBindCommon();

        //Mantener sincronizado el campo oculto txtDate
        $(document).on("change input changeDate","#txtDateOnly,#txtTime",function(){
            praUpdateDate();
        });

        //Tarjeta del colaborador: se pinta al abrir y se actualiza cuando cambia el texto (Buscar o Limpiar)
        praWatchPerson();
        setInterval(praWatchPerson, 300);

        //Regresar a la lista
        $(document).on("click","#btnBack",function(){
            fnWaitOpen();
        });

        //Evento Agregar el Usuario
        $(document).on("click","#btnAcept",function(e){
            e.preventDefault();
            $("#form-new-invoice").attr("method","POST");
            $("#form-new-invoice").attr("action","<?php echo base_url(); ?>/app_rrhh_asistencia/save/edit");

            if(validateForm()){
                fnWaitOpen();
                $("#form-new-invoice").submit();
            }
        });

        $(document).on("click","#btnDelete",function(e){
            e.preventDefault();
            fnShowConfirm("Confirmar..","Desea eliminar este Registro...",function(){
                fnWaitOpen();
                $.ajax({
                    cache       : false,
                    dataType    : 'json',
                    type        : 'POST',
                    url         : "<?php echo base_url(); ?>/app_rrhh_asistencia/delete",
                    data        : {companyID : <?php echo $objTransactionMaster->companyID;?>, transactionID : <?php echo $objTransactionMaster->transactionID;?>,transactionMasterID : <?php echo $objTransactionMaster->transactionMasterID; ?>  },
                    success:function(data){
                        console.info("complete delete success");
                        fnWaitClose();
                        if(data.error){
                            fnShowNotification(data.message,"error");
                        }
                        else{
                            window.location = "<?php echo base_url(); ?>/app_rrhh_asistencia/index";
                        }
                    },
                    error:function(xhr,data){
                        console.info("complete delete error");
                        fnWaitClose();
                        fnShowNotification("Error 505","error");
                    }
                });
            });
        });

        $(document).on("click","#btnClearCustomer",function(){
            $("#txtCustomerID").val("");
            $("#txtCustomerDescription").val("");
        });

        $(document).on("click","#btnSearchCustomer",function(){
            var url_request = "<?php echo base_url(); ?>/core_view/showviewbyname/<?php echo $objComponentCustomer->componentID; ?>/onCompleteCustomer/SELECCIONAR_EMPLOYEE/true/empty/false/not_redirect_when_empty";
            pv2OpenSearch(url_request, "Buscar colaborador", "onCompleteCustomer", fnColaboradorElegido, "width=900,height=450");
        });
    });

    function fnColaboradorElegido(objResponse){
        console.info("CALL onCompleteCustomer");

        $("#txtCustomerID").val(objResponse[0][2]);
        $("#txtCustomerDescription").val(objResponse[0][2] + " " + objResponse[0][4] + " / " + objResponse[0][5]);
    }

    function validateForm(){
        var result              = true;
        var timerNotification   = 15000;
        var colaboradorID       = $("#txtCustomerID").val();
        var fecha               = $.trim($("#txtDateOnly").val());
        var hora                = $.trim($("#txtTime").val());

        //Validar Fecha (YYYY-MM-DD)
        if(fecha == "" || !/^\d{4}-\d{2}-\d{2}$/.test(fecha) || !moment(fecha, "YYYY-MM-DD", true).isValid()){
            fnShowNotification("Establecer Fecha al Documento","error",timerNotification);
            result = false;
        }

        //Validar Hora (HH:MM o HH:MM:SS)
        if(hora == "" || !/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/.test(hora)){
            fnShowNotification("Establecer la hora de la asistencia","error",timerNotification);
            result = false;
        }

        //Validar Tipo (codigo del catalogo de tipos de marca)
        var tipo = $.trim($("#txtPunchType").val() || "");
        if(tipo == ""){
            fnShowNotification("Seleccione el tipo de marca","error",timerNotification);
            result = false;
        }

        //Campo oculto que recibe el controlador
        praUpdateDate();

        if( !colaboradorID || colaboradorID == "0" || colaboradorID == "13" ){
            fnShowNotification("Seleccione el colaborador","error",timerNotification);
            result = false;
        }

        return result;
    }

    //Combina fecha y hora en el campo oculto txtDate con formato 'Y-m-d H:i:s'
    function praUpdateDate(){
        var fecha = $.trim($("#txtDateOnly").val()).substring(0,10);
        var hora  = $.trim($("#txtTime").val());

        //Sin fecha u hora el campo queda vacio y la validacion lo reporta
        if(fecha == "" || hora == ""){
            $("#txtDate").val("");
            return;
        }

        //El input time entrega HH:MM cuando los segundos son 00
        if(hora.length == 5) hora = hora + ":00";
        $("#txtDate").val(fecha + " " + hora.substring(0,8));
    }

    /* ---------------- Tarjeta del colaborador (solo interfaz) ---------------- */
    var praUltimoColaborador = null;

    //Detecta cambios en txtCustomerDescription (los .val() de jQuery no disparan eventos)
    function praWatchPerson(){
        var actual = $("#txtCustomerDescription").val();
        if(actual === praUltimoColaborador) return;
        praUltimoColaborador = actual;
        praRefreshPerson();
    }

    //Arma avatar (iniciales), nombre y codigo desde el texto del colaborador.
    //Formatos posibles: "CODIGO NOMBRE APELLIDO" o "ID NOMBRE / APELLIDO"
    function praRefreshPerson(){
        var texto   = $.trim($("#txtCustomerDescription").val() || "");
        var $person = $("#praPerson");

        //Sin colaborador
        if(texto == ""){
            $person.addClass("is-empty");
            $("#praAvatar").text("?");
            $("#praPersonName").text("Sin colaborador seleccionado");
            $("#praPersonCode").text("");
            return;
        }

        var partes = texto.split(/\s+/);
        var codigo = "";

        //El primer bloque es el codigo cuando trae digitos
        if(partes.length > 1 && /\d/.test(partes[0]))
            codigo = partes.shift();

        //Iniciales: primera palabra y la que sigue a "/" (apellido); si no hay "/", la segunda palabra
        var palabras     = [];
        var despuesBarra = -1;
        $.each(partes, function(i, p){
            if(p == "/"){ despuesBarra = palabras.length; return; }
            if(/[A-Za-zÀ-ɏ]/.test(p)) palabras.push(p);
        });
        var segunda   = (despuesBarra > 0 && despuesBarra < palabras.length) ? palabras[despuesBarra] : (palabras.length > 1 ? palabras[1] : "");
        var iniciales = palabras.length == 0 ? "#" : (palabras[0].charAt(0) + segunda.charAt(0)).toUpperCase();
        var nombre    = $.grep(partes, function(p){ return p != "/"; }).join(" ");

        $person.removeClass("is-empty");
        $("#praAvatar").text(iniciales);
        $("#praPersonName").text(nombre == "" ? texto : nombre);
        $("#praPersonCode").text(codigo == "" ? "" : "Código " + codigo);
    }
</script>
