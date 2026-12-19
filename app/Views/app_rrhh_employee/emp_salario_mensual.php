<?php
/* Salario neto mensual -> Costo/H del colaborador (calculadora visual).
   El salario neto no se guarda: solo llena el campo Costo/H (txtHourCost), que es el que se envia.
   Base: 30 dias x 8 h = 240 h al mes. Si se escribe el Costo/H, el salario se recalcula al reves.
   Usada por: app_rrhh_employee news_body y edit_body. El calculo esta en emp_v2_common (empCalcularSalario). */
?>
<div class="form-group">
    <label class="pv2-label" for="txtEmpSalarioNeto"><i class="icon16 i-coins"></i> Salario neto mensual</label>
    <div class="emp-salario-input">
        <span class="emp-salario-input-ico" aria-hidden="true">$</span>
        <input class="form-control pv2-num afx-monto afx-sin-negativo" type="text" inputmode="decimal" autocomplete="off" id="txtEmpSalarioNeto" placeholder="Ej. 12,000.00" aria-describedby="empSalarioDetalle">
    </div>
    <span class="emp-salario-ayuda">Escriba el salario neto del mes y el sistema calcula el Costo/H.</span>
</div>

<div class="emp-salario is-vacio" id="empSalarioMensual" aria-live="polite">
    <div class="emp-salario-top">
        <span class="emp-salario-badge"><i class="icon16 i-clock"></i></span>
        <div>
            <span class="emp-salario-label">Costo por hora</span>
            <span class="emp-salario-monto" id="empSalarioMonto">0.00</span>
        </div>
    </div>
    <span class="emp-salario-detalle" id="empSalarioDetalle">Salario neto &divide; 30 d&iacute;as &divide; 8 h (240 h al mes)</span>
    <div class="emp-salario-chips">
        <span class="emp-salario-chip emp-chip-mes">Mensual <b id="empSalarioMes">0.00</b></span>
        <span class="emp-salario-chip emp-chip-quincena">Quincenal <b id="empSalarioQuincenal">0.00</b></span>
        <span class="emp-salario-chip emp-chip-semana">Semanal <b id="empSalarioSemanal">0.00</b></span>
        <span class="emp-salario-chip emp-chip-dia">Diario <b id="empSalarioDiario">0.00</b></span>
    </div>
</div>
