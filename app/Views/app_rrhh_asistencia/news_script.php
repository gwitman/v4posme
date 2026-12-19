<!-- ./ page heading -->
<script>
    var varUseMobile = '<?php echo isset($useMobile) ? $useMobile : "0"; ?>';

    $(document).ready(function(){
        //Fecha: si el controlador no envio una, se usa hoy
        pv2InitDate("txtDateOnly", $.trim($("#txtDateOnly").val()) == "");
        //Hora: si el controlador no envio una, se precarga la hora actual
        if($.trim($("#txtTime").val()) == "")
            $("#txtTime").val(moment().format("HH:mm"));
        praUpdateDate();
        afxBindCommon();

        //Mantener sincronizado el campo oculto txtDate
        $(document).on("change input changeDate","#txtDateOnly,#txtTime",function(){
            praUpdateDate();
        });

        //Tarjeta del colaborador: se pinta al abrir y se actualiza cuando cambia el texto (Buscar, Limpiar o huella)
        praWatchPerson();
        setInterval(praWatchPerson, 300);

        //Lector de huella: solo en PC
        if(!pv2IsMobile()){
            $("#boxHuella").show();
        }

        //Regresar a la lista
        $(document).on("click","#btnBack",function(){
            fnWaitOpen();
        });

        //Evento Agregar el Usuario
        $(document).on("click","#btnAcept",function(e){
            e.preventDefault();
            fnEnviarFormulario();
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

    //En telefono no se activa el sensor ni se escucha la lectura
    if(!pv2IsMobile()){
        fnActiveSensorRead();
        fnHuellaLeida();
    }

    //Evento que verifica si ya se lello la huella
    function fnHuellaLeida()
    {
        if (typeof (EventSource) !== 'undefined')
        {
            var source          = new EventSource( '<?php echo base_url(); ?>' + '/app_api_fingerprint/web_ssejs');
            source.onmessage    = function (event)
            {
                const data = JSON.parse(event.data);

                if(data != null)
                {
                    if (data.image !== null) {

                        if (data.user_id != null)
                        {
                            //jQuery("#" + localStorage.getItem("srnPc")).attr("src", "data:image/png;base64," + data.image);
                            $("#txtCustomerID").val(data.user_id);
                            $("#txtCustomerDescription").val(data.name);

                            $.ajax({
                                cache       : false,
                                dataType    : 'json',
                                type        : 'POST',
                                url         : "<?php echo base_url(); ?>/app_invoice_api/getLineByCustomer",
                                data        : {entityID : $("#txtCustomerID").val()  },
                                success     : fnCompleteGetCustomerCreditLine,
                                error:function(xhr,data){
                                    console.info("complete data error");
                                    fnShowNotification("Error 505","error");
                                }
                            });
                        }
                        else
                        {
                            console.info("complete data error");
                            fnShowNotification("El usuairo no existe","error");
                        }
                    }
                }
            };
        }
        else
        {
            console.info("complete data error");
            fnShowNotification("Error 505","error");
        }
    }

    //Preparar el lector
    function fnActiveSensorRead()
    {
        $.ajax({
            cache       : false,
            dataType    : 'json',
            type        : 'POST',
            url         : "<?php echo base_url(); ?>/app_api_fingerprint/web_active_sensor_read",
            data        : { customerID : 0  },
            success     : function()
            {
            },
            error:function(xhr,data)
            {
                console.info("complete data error");
                fnShowNotification("Error 505","error");
            }
        });
    }

    //Elegir el colaborador solo llena la tarjeta; la asistencia se guarda con el boton Guardar
    function fnColaboradorElegido(objResponse){
        console.info("CALL onCompleteCustomer");

        //Sin fila seleccionada en la busqueda no se cambia el colaborador
        if(!objResponse || !objResponse.length || !objResponse[0]){
            return;
        }

        $("#txtCustomerID").val(objResponse[0][2]);
        $("#txtCustomerDescription").val(objResponse[0][2] + " " + objResponse[0][4] + " / " + objResponse[0][5]);
    }

    function fnEnviarFormulario(){
        $("#form-new-invoice").attr("method","POST");
        $("#form-new-invoice").attr("action","<?php echo base_url(); ?>/app_rrhh_asistencia/save/new");

        if(validateForm())
        {
            fnWaitOpen();
            $("#form-new-invoice").submit();
        }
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
