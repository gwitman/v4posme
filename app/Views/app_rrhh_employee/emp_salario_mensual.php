<?php
/* Salario mensual estimado a partir del Costo/H (solo informativo, no se guarda).
   Usada por: app_rrhh_employee news_body y edit_body. El calculo esta en emp_v2_common (empCalcularSalario). */
?>
<div class="emp-salario" id="empSalarioMensual" aria-live="polite">
    <span class="emp-salario-label">Salario mensual estimado</span>
    <span class="emp-salario-monto" id="empSalarioMonto">0.00</span>
    <span class="emp-salario-detalle" id="empSalarioDetalle">Costo/H &times; 8 h &times; 30 d&iacute;as (240 h)</span>
    <div class="emp-salario-chips">
        <span class="emp-salario-chip">Diario <b id="empSalarioDiario">0.00</b></span>
        <span class="emp-salario-chip">Quincenal <b id="empSalarioQuincenal">0.00</b></span>
    </div>
</div>
