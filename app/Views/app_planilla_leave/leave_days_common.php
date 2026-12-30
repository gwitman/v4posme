<script>
    /* Dias del permiso, compartido por nuevo y editar. El calculo (horario del colaborador) lo hace el servidor. */
    var leaveDaysRequest = 0;       //Numero de la ultima consulta: descarta respuestas atrasadas
    var leaveDaysPending = false;   //Hay una consulta en curso

    //Verdadero si falta la hora de fin y si hay hora de inicio (o al reves)
    function leaveMissingTime()
    {
        var startTime   = $("#txtEmployeeLeaveStartTime").val() || "";
        var endTime     = $("#txtEmployeeLeaveEndTime").val() || "";
        var withStart   = startTime != "" && startTime != "00:00";
        var withEnd     = endTime != "" && endTime != "00:00";
        return (withStart && endTime == "") || (withEnd && startTime == "");
    }

    //Consulta los dias al servidor y los muestra con dos decimales
    function leaveRefreshDays()
    {
        var request         = ++leaveDaysRequest;
        leaveDaysPending    = false;

        if ($("#txtEmployeeLeaveStartDate").val() == "" || $("#txtEmployeeLeaveEndDate").val() == "" || leaveMissingTime())
        {
            $("#txtEmployeeVacationDays").val((0).toFixed(2));
            return;
        }

        leaveDaysPending = true;
        $.ajax({
            cache       : false,
            dataType    : "json",
            type        : "POST",
            url         : "<?php echo base_url(); ?>/app_planilla_leave/calculateDays",
            data        : {
                txtEmployeeEntityID       : $("#txtEmployeeEntityID").val(),
                txtEmployeeLeaveStartDate : $("#txtEmployeeLeaveStartDate").val(),
                txtEmployeeLeaveStartTime : $("#txtEmployeeLeaveStartTime").val(),
                txtEmployeeLeaveEndDate   : $("#txtEmployeeLeaveEndDate").val(),
                txtEmployeeLeaveEndTime   : $("#txtEmployeeLeaveEndTime").val()
            },
            success     : function(data){
                if (request != leaveDaysRequest)
                    return;
                leaveDaysPending = false;
                if (data.error)
                {
                    fnShowNotification(data.message, "error");
                    return;
                }
                $("#txtEmployeeVacationDays").val(Number(data.days).toFixed(2));
            },
            error       : function(){
                if (request != leaveDaysRequest)
                    return;
                leaveDaysPending = false;
                fnShowNotification("No se pudieron calcular los días del permiso", "error");
            }
        });
    }
</script>
