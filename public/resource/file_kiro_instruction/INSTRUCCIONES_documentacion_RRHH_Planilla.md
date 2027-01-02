# RRHH y Planilla en v4posme — guía para desarrolladores

Actualizado: 2026-12-18. Fuente de verdad: el código. Si algo de aquí no coincide, gana el código y se corrige este archivo.

Este documento explica cómo están hechos los módulos de **Recursos Humanos (RRHH)** y **Planilla**, cómo se conectan entre sí y qué reglas aplica el cálculo de horas. Lo usa el agente `posme-rrhh` (`.claude/agents/posme-rrhh.md`) como mapa del dominio.

---

## 1. Mapa de módulos

| Menú | Controlador | Componente / tabla | Tipo de pantalla | Qué hace |
|---|---|---|---|---|
| RRHH > COLABORADORES | `app_rrhh_employee` | `tb_employee` (+ `tb_naturales`, `tb_entity`) | Clásica (lista/nuevo/editar) | Ficha: datos, departamento, costo por hora, horario propio, saldo de vacaciones |
| RRHH > ASIS. COL | `app_rrhh_asistencia` | `tb_transaction_master` componente `tb_transaction_master_rrhh_asistencia` (87) | Clásica | Marcas manuales (una fila por marca) |
| RRHH > RELOJES BIOMETRICOS | `app_rrhh_iaclock` | `tb_rrhh_iaclock_device`, `_log`, `_command`, `_template` | Vue de una página | Relojes ZKTeco (protocolo ADMS/iclock): reciben marcas y crean asistencia |
| RRHH > CONFIGURACION DE HORARIOS | `app_rrhh_horario` | `tb_rrhh_schedule_department`, `tb_rrhh_holiday` | Vue | Horario por departamento y año, feriados nacionales y locales |
| RRHH > (Horas) | `app_rrhh_horas` | lee asistencia + horarios + feriados + permisos | Vue (JSON) | Cálculo de horas trabajadas, faltantes, extra, permisos y montos |
| RRHH > TASK | `app_rrhh_task` | componente `tb_transaction_master_task` | Clásica + Kanban | Tareas del colaborador (no entra al cálculo) |
| RRHH > GPS | `app_rrhh_gps` | — | Vista | Ubicación (no entra al cálculo) |
| PLANILLA > INICIO | `app_planilla_dashboards` | lee lo mismo que `app_rrhh_horas` (vía `core_web_rrhh_horas_datos`) + permisos del componente `tb_transaction_master_leave` por rango o `createdOn` (`Rrhh_Leave_Model::get_rowByCompanyAndRange`); métricas en `core_web_rrhh_dashboard` | Vue (JSON) | Dashboard del mes: tardanzas y salidas tempranas por día, horas extra, permisos, horas trabajadas promedio, ausencias, % asistencia y % puntualidad (sin montos; máx. 300 colaboradores) |
| PLANILLA > PERMISO | `app_planilla_leave` | componente `tb_transaction_master_leave` (111) | Clásica | Permisos y vacaciones del colaborador |
| PLANILLA > ADELANTOS | `app_planilla_adelantos` | componente `tb_transaction_master_rrhh_adelantos` (74) + detalle | Clásica | Adelantos de salario por colaborador y ciclo |
| PLANILLA > P. PLANILLA | `app_planilla_employee_pay` | `tb_employee_calendar_pay` + `_detail` → componente `tb_transaction_master_rrhh_payroll` (75) | Clásica | Planilla de pago por ciclo/quincena |
| PLANILLA > LIQUIDACION | `app_planilla_settlement` | componente `tb_transaction_master_settlement` | Clásica | Liquidación al finalizar la relación laboral |

Los componentes son de `tb_component` y sus IDs son los de la BD local `posme`. En otras compañías confírmalos con `SELECT componentID, name FROM tb_component WHERE name LIKE '%rrhh%' OR name LIKE '%leave%'`.

---

## 2. Flujo de integración

```
 Reloj ZKTeco ──(ADMS /iclock)──► app_rrhh_iaclock ──► tb_rrhh_iaclock_log
                                                   └──► tb_transaction_master (87)  reference1 = IACLOCK
 Marca manual ──────────────────► app_rrhh_asistencia ─► tb_transaction_master (87)  reference1 = MANUAL

 Horario del colaborador ─┐  tb_employee.schedule* (propio) / tb_rrhh_schedule_department (depto / GENERAL)
 Feriados ────────────────┤  tb_rrhh_holiday (stateID 0 = nacional, >0 = departamento del país)
 Permisos APLICADOS ──────┤  tb_transaction_master (111) + tipo tb_catalog_item (ratio, reference1)
 Marcas ──────────────────┘
          │
          ▼
 app_rrhh_horas → core_web_rrhh_horas::calcular()  (librería pura)
          │   detalle por día + resumen: horas, tardanza, salida temprana, extra, permisos, montos
          ▼
 (hoy MANUAL) el usuario usa el resultado para llenar la planilla:
 app_planilla_employee_pay → tb_employee_calendar_pay_detail (salario, bono, deducción llegada tarde, INSS, IR…)
          │  al aplicar: CALL pr_planilla_create_transaction → tb_transaction_master (75) + detalle + conceptos contables
          │                 y core_web_planilla->aplicar → adelantos, abono en CxC y vacaciones (tb_employee_calendar_pay_apply)
 app_planilla_adelantos ──► saldo pendiente que la planilla propone y descuenta al aplicarse
```

**Importante:** la deducción por llegada tarde (`amountLate`) se propone sola en P. PLANILLA desde 2027-01-02. Las horas extra se siguen pasando a mano. Es la integración natural que falta (ver §9).

---

## 3. Modelo de datos

### 3.1 Colaborador: `tb_employee`
Clave `companyID` + `entityID` (también `employeeID`). Nombre en `tb_naturales`. Campos que usa RRHH:

| Campo | Uso |
|---|---|
| `hourCost` | Costo por hora: base de montos trabajados, adeudados, de permisos y de extra |
| `departamentID` | Departamento de la **empresa** (catálogo `tb_employee.departamentID`) → horario de `tb_rrhh_schedule_department` |
| `stateID` | Departamento del **país** (ubicación) → feriados locales `tb_rrhh_holiday.stateID`. No confundir con `departamentID` |
| `scheduleSource` | 1 = horario del departamento, 2 = horario propio |
| `scheduleStartTime`, `scheduleEndTime`, `scheduleToleranceMinutes`, `scheduleLunchMinutes`, `scheduleWorkDays` (1=lunes..7=domingo) | Horario propio |
| `vacationBalanceDay` | Saldo de días de vacaciones; lo descuenta `app_planilla_leave` al aplicar vacaciones |
| `amountSaving`, `comissionPorcentage` | Planilla (ahorro, comisión) |

Modelo: `Employee_Model` (`get_rowByEntityID` trae nombre, horario y saldo).

### 3.2 Horarios y feriados
- `tb_rrhh_schedule_department`: uno por `companyID` + `departamentID` + `scheduleYear` (`departamentID 0` = GENERAL). Tiene inicio y fin, tolerancia de entrada y de salida, almuerzo, horas por día (`hoursMon..hoursSun`), `maxExtraHoursWeek` (0 = sin tope), `extraHourCost` (0 = `hourCost × extraHourFactor`) y `extraHourFactor`. Modelo `Rrhh_Schedule_Department_Model`.
- `tb_rrhh_holiday`: `companyID` + `stateID` + `holidayDate`; `stateID 0` = nacional. Modelo `Rrhh_Holiday_Model::get_rowByRange`.
- Se configuran en `app_rrhh_horario` (incluye replicar un año completo).

### 3.3 Asistencia (componente 87)
Una fila de `tb_transaction_master` por marca:

| Campo | Valor |
|---|---|
| `entityID` | Colaborador |
| `transactionOn` | Fecha y hora de la marca |
| `reference1` | `MANUAL` o `IACLOCK` |
| `reference2` | Tipo de marca: `ENTRADA`, `SALIDA_BREAK`, `ENTRADA_BREAK`, `SALIDA` (catálogo "TIPO DE MARCA DE ASISTENCIA"; el `name` es el código) |
| `priorityID` | Catálogo "PRIORIDAD DE ASISTENCIA" |
| `statusID` | Workflow (REGISTRADO / APLICADO) |

Contador `ASC` (`tb_counter`). Lectura: `Rrhh_Asistencia_Model::get_rowByEntityAndRange`. El reloj guarda además el crudo en `tb_rrhh_iaclock_log`. PIN del reloj = `tb_employee.employeeID`.

### 3.4 Permisos (componente 111)
Una fila de `tb_transaction_master` por permiso (pantalla `app_planilla_leave`):

| Campo | Valor |
|---|---|
| `entityID` | Colaborador |
| `transactionOn` / `transactionOn2` | Inicio y fin (fecha + hora). **00:00 y 00:00 = días completos, con la fecha de fin incluida** |
| `areaID` | Tipo de permiso. Ojo: el catálogo cuelga del subelemento `classID` ("Clasificación del Permiso") pero se guarda en `areaID` |
| `amount` | Días (lo digita el usuario; se usa para el saldo de vacaciones) |
| `nextVisit` | Fecha de integración (regreso) |
| `note` | Motivo |
| `statusID` | Workflow 60: 150 REGISTRADO = **solicitado** (no cuenta), 151 APLICADO = **aprobado** (cuenta) |

Rechazar = eliminar (soft delete, solo en REGISTRADO). Contador `PDV`.

**Comportamiento por tipo, configurable en el catálogo:**
- `tb_catalog_item.ratio` = fracción pagada (1 = con goce, 0 = sin goce, 0.5 = mitad).
- `tb_catalog_item.reference1 = 'VACACIONES'` = descuenta del saldo de vacaciones.

Script de alta: `rrhh_permisos_configurar_tipos.sql`. Sin ese script todos los tipos tienen ratio 1.

Lectura para el cálculo: `Rrhh_Leave_Model::get_rowAppliedByEntityAndRange` (solo estados con `tb_workflow_stage.aplicable = 1`, `isActive = 1`).

### 3.5 Planilla
- `tb_employee_calendar_pay`: cabecera (ciclo contable `accountingCycleID`, `typeID`, quincena `weekID`, moneda, estado, número).
- `tb_employee_calendar_pay_detail`, columnas **reales** en la BD: `plus_salary`, `plus_commission`, `plus_bonus`, `minus_adelantos`, `minus_deduction_for_loans`, `minus_deduction_for_late_arrival`, `minus_inss`, `inss_patronal`, `minus_ir`, `saving`, `equal_neto`.
- Al pasar la planilla a un estado aplicable, `app_planilla_employee_pay` ejecuta `CALL pr_planilla_create_transaction(companyID, calendarID)`. Ese procedimiento crea la transacción de nómina (componente 75, transacción 28) con un detalle por colaborador y llama a `pr_concept_helper_calendarpay` (contabilidad).
- Adelantos: `app_planilla_adelantos` guarda `reference1` = tipo, `reference2` = ciclo y un detalle por colaborador (`componentItemID` = employeeID). Saldo en `unitaryAmount` y pagado (1/0) en `reference2` del detalle. Desde 2027-01-02 ya no llama a `pr_planilla_update_adelanto` ni `pr_planilla_remove_adelanto`: el adelanto se descuenta solo al aplicar la planilla.
- Conceptos de la planilla (`core_web_planilla`): propone comisión, adelantos, préstamos y tardanzas según `startOn`/`endOn`. Al aplicar rebaja adelantos, crea el abono en CxC (`core_web_share`, causal `ABONO POR PLANILLA`, fuera del cierre de caja; cliente vinculado por cédula) y suma vacaciones (`RRHH_VACACIONES_DIAS_MES`). Cada movimiento queda en `tb_employee_calendar_pay_apply`.
- Liquidación (`app_planilla_settlement`): `transactionOn2` = fecha de inicio laboral, `nextVisit` = fecha de fin, `reference1` = años trabajados, `reference2` = comisión, `reference3` = fecha desde la que está pendiente el salario (desde 2027-01-02) y `amount` = monto a liquidar. `tax1` = salario mensual (`hourCost` × 240). Al aplicar usa `core_web_planilla->aplicarLiquidacion`: rebaja adelantos, abona préstamos en CxC (propone la deuda total hasta donde alcance), deja `vacationBalanceDay` en 0 y pone `tb_employee.endOn`; los movimientos quedan en `tb_employee_calendar_pay_apply` con `calendarID` = 0 y `calendarDetailID` = transactionMasterID de la liquidación.

---

## 4. Cálculo de horas: `core_web_rrhh_horas`

Librería **pura**: no lee la BD ni la sesión. Todo entra por parámetro, por eso se prueba con PHPUnit sin BD (`tests/unit/RrhhHorasPureTest.php`).

```php
$resultado = $this->core_web_rrhh_horas->calcular(
    $marcas,      // [['markOn' => 'Y-m-d H:i:s', 'markType' => 'ENTRADA'], ...]
    $horario,     // plano (propio) o ['byYear' => [2026 => [...]], 'default' => [...]]
    $startOn, $endOn,          // 'Y-m-d'
    $hourCost,
    date('Y-m-d'),             // hoy: los días posteriores salen FUTURO
    $feriados,    // ['Y-m-d' => nombre]
    $permisos     // [['start','end','name','number','paidRatio','isVacation'], ...]
);
// => ['schedule', 'schedules', 'summary', 'days']
```

El controlador `app_rrhh_horas` arma las entradas:
- `horasResolverHorario`: precedencia de horarios (§4.1).
- `horasResolverFeriados`: nacionales y los locales del `stateID`; si coinciden, prevalece el local.
- `horasResolverPermisos`: permisos APLICADOS del colaborador, con ratio y `VACACIONES` del catálogo.

Endpoints (POST JSON): `getEmployees`, `getHoras` (un colaborador) y `getHorasTodos` (todos).

### 4.1 Precedencia del horario (por año)
1. `scheduleSource = 2` con horario propio válido → **propio** (con `forgiveTolerance`; tolerancia de salida 0; sin tope ni factor de extra).
2. Horario del **departamento** de ese año.
3. Horario **GENERAL** (`departamentID 0`) de ese año.
4. Horario propio, si existe.
5. Sin horario → `SIN_HORARIO` (solo horas brutas).

Los horarios del departamento se pasan con `minutesByDay` (horas por día × 60). Si el minutaje de un día **coincide** con fin − inicio − almuerzo, el día tiene almuerzo. Si **no coincide**, es **jornada corrida** `[inicio, inicio + minutos]` sin almuerzo. Ejemplo: en el GENERAL de 08:00 a 17:00 con 9 h, el sábado de 3 h va de 08:00 a 11:00.

### 4.2 Reglas del día (en orden)
1. **Entrada y salida:** la entrada es la primera ENTRADA* sin BREAK y la salida la última SALIDA* sin BREAK posterior. Si ninguna marca trae tipo, se usan la primera y la última. Sin pareja → `INCOMPLETO`.
2. **Pausas:** cada SALIDA* (BREAK o no) seguida de una ENTRADA* entre la entrada y la salida. Una salida sin regreso se ignora. Las pausas no cuentan como presencia.
3. **Tolerancia** (`forgiveTolerance`, horarios de departamento y propio): llegar dentro de inicio + tolerancia o salir dentro de fin − tolerancia se trata como puntual.
4. **Almuerzo:**
   - Con almuerzo: la franja se ubica a la mitad del horario, `inicio + (fin − inicio − almuerzo) / 2`. Se descuenta `max(0, minutos presentes en la franja − pausas del día)`. Si sale antes de la franja no pierde almuerzo; si regresa antes no gana extra; si se pasa, el exceso se descuenta.
   - Jornada corrida: las pausas hasta `lunchMin` se pagan.
5. **Trabajadas:** presencia dentro del horario − cargo de almuerzo, con tope en las esperadas.
6. **Extra:** presencia real antes del inicio y después del fin. Con tolerancia: si no pasa de la tolerancia vale 0, y si la pasa cuenta completa. En feriado o día no laborable todo es extra.
7. **Tope semanal** (semana ISO): lo que pasa de `maxExtraMinWeek` va a `hoursExtraOverCap` y no se paga.
8. **Tardanza:** si la entrada pasa de la entrada esperada + tolerancia, se cuentan los minutos desde el inicio que no cubre un permiso. Un permiso al inicio corre la entrada esperada. Tiene como tope la duración del horario (si entra después del fin, la tardanza es la jornada completa).
9. **Salida temprana:** lo mismo hacia el final.
10. **Minutos fuera** (`minutesOut`): pausas no cubiertas por permiso que pasan de la pausa permitida.
11. **Permisos:** los minutos del horario cubiertos por un permiso y en que no estuvo se restan de la deuda. Se reparten en `leavePaid` / `leaveUnpaid` según `paidRatio`, con tope en lo que falta (el almuerzo no se paga). Si cubren toda la jornada: estado `PERMISO`, o `VACACIONES` si todo es de vacaciones.
12. **Compensación** (parámetro `RRHH_HORAS_COMPENSAR_TIEMPO = true`, clave `compensateTime`): después de los permisos, lo que aún falta (tardanza, almuerzo largo, salida temprana) se repone el mismo día, primero con el almuerzo no tomado (solo si marcó una pausa dentro de la franja del almuerzo; sin marcas de almuerzo se asume que lo tomó completo), luego con el tiempo después del fin y por último con el de antes del inicio. Lo usado deja de ser extra (la tolerancia de extra se aplica sobre lo que sobra). La tardanza y la salida temprana se siguen informando (`minutesCompensated`). No compensa entre días distintos.
13. **Estado:** `TARDE` > `SALIDA_TEMPRANA` > `COMPLETO`. Otros: `AUSENTE` (sin marcas), `INCOMPLETO`, `LIBRE` (no laborable), `FERIADO`, `FUTURO` (> hoy) y `SIN_HORARIO`.

### 4.3 Montos del resumen
| Campo | Fórmula |
|---|---|
| `amountWorked` | horas trabajadas × `hourCost` |
| `amountOwed` | horas faltantes × `hourCost` (lo que no se paga por faltar) |
| `amountLeavePaid` | horas de permiso con goce × `hourCost` |
| `amountLeaveUnpaid` | horas de permiso sin goce × `hourCost` (no se paga, pero no es falta) |
| `amountExtra` | horas extra pagables × costo de hora extra (`extraHourCost` o `hourCost × extraHourFactor`) |
| `amountTotal` | `amountWorked + amountLeavePaid + amountExtra` |

Contadores: `daysWorkable`, `daysWorked`, `daysAbsent`, `daysIncomplete`, `daysLate`, `daysEarlyLeave`, `daysHoliday`, `daysLeave` y `daysVacation`.

---

## 5. Permisos y vacaciones: flujo de punta a punta
1. RRHH registra el permiso en PLANILLA > PERMISO, en estado REGISTRADO (solicitado). El cálculo no lo ve.
2. Si se aprueba, pasa a APLICADO. Desde ese momento, Horas lo usa en los días que cubre.
3. Si el tipo es de vacaciones (`reference1 = 'VACACIONES'`), al pasar a APLICADO `app_planilla_leave::leaveDiscountVacation` valida y descuenta `amount` días de `vacationBalanceDay`. Si no alcanza, muestra un error. Un APLICADO ya no se edita ni se elimina, así que el saldo no se devuelve.
4. Para rechazar un permiso, se elimina mientras está REGISTRADO.

---

## 6. Configuración por compañía (scripts manuales)
| Script | Para qué |
|---|---|
| `public/resource/file_sql/rrhh_horas_install.sql` | Pantalla de horas |
| `rrhh_horario_install.sql`, `rrhh_horario_ajuste_feriado_state.sql` | Horarios y feriados |
| `rrhh_asistencia_catalogo_prioridad_tipo.sql` | Catálogos de asistencia |
| `public/resource/file_sql/rrhh_iaclock_install.sql` | Relojes biométricos |
| `rrhh_permisos_configurar_tipos.sql` (raíz) | `ratio` y `reference1` de los tipos de permiso. Usa catalogItemID de la BD local: en otra compañía, verifica los IDs |

Regla de la casa: los scripts los ejecuta el usuario a mano, paso a paso. Los asistentes solo leen la BD con `.posme_claude.cnf`.

---

## 7. Cómo probar
- **Unitarias del cálculo:** `C:/xampp/php/php.exe vendor/bin/phpunit tests/unit/RrhhHoras*` y `tests/unit/RrhhHorario*`.
- **Contrato de la vista:** `npx jest tests/rrhh-ui`.
- **Batería de datos reales (diciembre 2026):**
  - `rrhh_bateria_asistencia_diciembre_2026.sql` crea marcas, permisos y saldos. Se puede volver a ejecutar: el paso 0 limpia la ejecución anterior.
  - `rrhh_bateria_asistencia_diciembre_2026_resultados.md` es la hoja de respuestas: lo que debe mostrar RRHH > Horas, día por día.
  - El generador vive fuera del repo. Si cambian las reglas, hay que regenerar los dos archivos con la librería nueva.

---

## 8. Convenciones del dominio
- "Departamento" es ambiguo: `departamentID` = de la empresa (horario), `stateID` = del país (feriados locales). Pregunta cuál cuando no esté claro.
- Las marcas, los permisos, los adelantos y la nómina son filas de `tb_transaction_master`, distinguidas por `componentID`. Siempre filtra por `companyID`, `componentID` e `isActive = 1`.
- La librería de horas se mantiene pura: si necesitas un dato de la BD, lo resuelve el controlador y lo pasa por parámetro.
- Las reglas de pago configurables van en catálogo o en parámetro, nunca con `if` por cliente.

---

## 9. Pendientes y hallazgos conocidos (2026-12-17)
1. **Procedimientos de planilla (corregido 2026-12-17).** `pr_planilla_create_transaction`, `pr_planilla_update_adelanto` y `pr_planilla_remove_adelanto` usaban `salary`, `commission` y `adelantos`, columnas que ya no existen. Ahora usan `plus_salary`, `plus_commission` y `minus_adelantos`. Además, los adelantos ajustan `equal_neto` y la búsqueda de la línea lleva `LIMIT 1`. Script: `rrhh_planilla_corregir_procedimientos.sql` (raíz). Ya están actualizados `script_sincronization_procedure_vista_funciones.sql` y `posme_bd_structure.sql`.
2. **Horas no alimenta la planilla.** `minus_deduction_for_late_arrival` y las extras se digitan a mano. Lo natural es precargar desde `core_web_rrhh_horas` (`amountOwed`, `amountLeaveUnpaid`, `amountExtra`) al agregar un colaborador a la planilla del rango del ciclo.
3. `app_planilla_leave`:
   - `statusIDChangeOn` usa `H:m:s` (mes en lugar de minutos).
   - Si falla al guardar, redirige a `app_planilla_settlement/add`.
   - El tipo se lee de `classID` pero se guarda en `areaID`.
4. `rrhh_permisos_configurar_tipos.sql` crea el parámetro `RRHH_HORAS_COMPENSAR_TIEMPO` solo para la compañía 2; en otras compañías hay que darlo de alta (sin él no se compensa).

---

## 10. Agente especialista `posme-rrhh`
Definido en `.claude/agents/posme-rrhh.md`. Conoce este documento y el territorio de RRHH y planilla.

**Cuándo usarlo**
- Dudas sobre cómo calcula algo la pantalla Horas: "¿por qué el 10-dic salió 4 h?".
- Diseñar o revisar cambios en asistencia, horarios, feriados, permisos, vacaciones, adelantos, planilla o liquidación.
- Preparar o revisar baterías de datos y su hoja de respuestas.
- Diagnosticar un colaborador con consultas de solo lectura.

**Cómo pedirle algo**
- Directo en la conversación: "usa el agente posme-rrhh para explicar por qué Cisneros salió AUSENTE el 12-dic".
- Dentro de `/cambio`: el maestro lo lanza con `ANALIZAR:` o `IMPLEMENTAR (aprobado):` cuando el cambio toca RRHH o planilla.
- Sin `IMPLEMENTAR (aprobado)` solo analiza y propone. Con esa frase aplica exactamente lo aprobado.

**Qué devuelve:** archivos y métodos afectados, la regla de negocio involucrada (citando §4 o §5), el cambio propuesto o hecho, los scripts SQL pendientes (que no ejecuta) y los riesgos para la planilla.
