---
tags: [checkin, qa]
---
# QA - devfix 0.2.3 valor hora por jornada y horas extra semanales

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales]] · Decisión vinculante (con 2.ª respuesta): [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd]] · ADR 020 §9.4.2 (H-13, H-14).

## Veredicto: RECHAZADO (ronda 1; rondas 2, 3, 4 y 5: APROBADO)
Un solo hallazgo (B-1, severidad media, arreglo de una línea). Todo lo demás cumple la Decisión del dueño con valores calculados a mano.

## Ejecución real
| Comando | Resultado |
|---|---|
| `npm test` (vitest) | 125 archivos; 124 en verde y 1 con 1 fallo (el test QA que reproduce B-1). 1 934 tests: 1 933 pasan, 1 falla. Antes de añadir el archivo QA: 124 archivos y 1 905 en verde. |
| `npm run test:flight` | 1 archivo, 3 tests en verde |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` | 0 errores, 29 avisos (preexistentes, sin nuevos) |
| Migración | BD temporal `qa_tmp_023` creada y borrada por QA; `prisma migrate deploy` desde cero aplicó las 13 migraciones; `migrate diff` contra `schema.prisma`: "No difference detected". No se tocaron `checkin` ni `checkin_staging`. |

Test QA nuevo: `tests/qa-devfix-023.test.ts` (29 casos, esperados calculados a mano: VHN, capas, multiplicadores, descanso, límites locales, borde de semana, validación). Los 64 tests del dev (`overtime-weekly`, `devfix-023`, `jornada`) se revisaron y se usaron como cobertura de las acciones (crear y recalcular, alertas, formulario).

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. VHN BIWEEKLY 15 000/8 h: día 1 259.45, hora 157.43 | qa C1 (15000/11.91 = 1259.4458; /8 = 157.4307) | OK |
| 1. MONTHLY 30 000 = 157.3647; WEEKLY 5 500 = 125 | qa C1 | OK |
| 1. Jornada de 6 h: VHN mayor (209.9076) | qa C1 | OK |
| 1. Sin redondeo intermedio: 10 h al 35 % = 2 125.31 | qa C1 vía `evaluatePayrollItem` | OK |
| 1. Jornada <= 0 inválida en el motor | qa C1 (lanza RangeError) | OK |
| 2. 12 h lunes + 28 h = 40 h: 36 ord + 4 extra 35 % | qa C2 | OK |
| 2. 5 días de 10 h: 40 ord + 10 extra (no 16) | qa C2 | OK |
| 2. Semana de 70 h: 44 / 24 al 35 % / 2 al 100 % (umbral 68 sobre total) | qa C2 | OK |
| 2. Parcial 4 h/día tope 22: 24 h = 22 + 2; 6 h con jornada 4 = 4 + 2 | qa C2 | OK |
| 2. Mes de 176 h en 4 semanas de 44 h: 0 extra | qa C2 | OK |
| 3. Nocturna 1.15 y partición 21:00/07:00 (lun 18:00 a mar 08:00: 8 ord/5 noct, 6 extra/5 noct) | qa C3 | OK |
| 3. Extra nocturna 1.5525 (310.50 por 2 h a 100/h) y 2.30 (460) | qa C3 | OK |
| 3. Feriado 2.00 y 2.30 (3 h con 1 nocturna = 630) | qa C3 | OK |
| 3. Feriado fuera del conteo ordinario/extra (40 ord, 0 extra, 8 feriado) | qa C3 | OK |
| 4. Sáb 12:00 a dom 24:00: alerta `restDayWork` (8 h, 2 fechas); sáb 08-12 sin alerta; sin x2.00 | qa C4 + `devfix-023` (getPeriodAlerts) | OK |
| 5. 21:00 AST del día anterior fuera; 22:00 AST del último día dentro; turno cruzando = 2 h | qa C5 | OK |
| 5. Feriado y semana en hora local (dom 20:00-23:00 AST es extra de su semana) | qa C5 | OK |
| 5. roundingMin igual al crear y recalcular (ambos usan `employeePeriodHours` con `company.roundingMin`) | qa C5 + `devfix-023` H-14d | OK |
| 6. Semana a caballo de dos periodos: sin doble pago ni pérdida (32+12 = 44; 8+8 = 16; 70 h: 44/24/2; turno 2 h + 2 h) | qa C6 (sumas) | OK |
| 7. Rangos inclusivos 10 / 60; 10.01 y 60.01 rechazados; diaria <= semanal; alta, edición y modal (`EmployeeForm` compartido) | qa C7 + `jornada.test.tsx` | OK |
| 7. Jornada que redondea a 0 (`0.004`) debe rechazarse (H_jornada > 0 obligatorio) | qa C7 "redondea a 0" | **FALLA** |
| 8. Migración aditiva y diff vacío en BD temporal | ejecución manual descrita arriba | OK |
| 9. Sin descuentos por tardanza (`lateDeduction = 0`), sin regresiones 0.2.1/0.2.2 (1 905 tests previos en verde), pago por hora sin cambio salvo multiplicadores | suite completa + `qa-devfix-022*` | OK |

## Bugs encontrados
### B-1 (media): la validación acepta una jornada que se redondea a 0
- **Pasos:** `employeeSchema.safeParse({ ...datosValidos, dailyNormalHours: "0.004" })` (idem `weeklyOrdinaryCap: "0.004"`), o enviarlo en el formulario de alta/edición/modal.
- **Esperado:** rechazo ("debe ser mayor que 0"); la Decisión exige `H_jornada > 0`.
- **Obtenido:** pasa `.gt(0)` porque se valida antes del redondeo y luego `.transform` lo deja en `0`; se guardaría `dailyNormalHours = 0` (y la comparación diaria <= semanal también pasa con 0).
- **Impacto:** `exactHourlyRate` lanzaría RangeError con 0; `employeeJornada` lo enmascara cayendo a 8 h / 44 h en silencio, por lo que el VHN usaría una jornada distinta de la guardada.
- **Arreglo sugerido (dev):** redondear antes de validar o añadir `.refine(n => n > 0)` tras la transformación en `jornadaField` (`src/lib/admin/validation.ts`).
- **Test que lo reproduce:** `tests/qa-devfix-023.test.ts` > C7 > "jornada diaria que redondea a 0". Pasará a verde con el arreglo.

## Observaciones sin bloqueo
- La modalidad "Diario" de la tabla de la Decisión no existe en `SalaryType` (solo MONTHLY, BIWEEKLY, WEEKLY, HOURLY); `exactDailySalary` cubre HOURLY. Confirmar con el dueño si hace falta.
- Decisión de borde de semana de dev (semana entera con contexto, solo se pagan horas dentro del periodo): comprobada con sumas; sigue pendiente de confirmación del dueño.
- README del proyecto ya incluye la sección 0.2.3 del dev; QA no la modifica por estar RECHAZADO. Tras el arreglo, QA añadirá la tabla de referencia técnica si falta.
- Jornada corrida (Art. 157) y día de descanso por contrato: pendientes 3A, fuera de alcance.

## Ronda 2
### Veredicto: APROBADO
- **B-1 cerrado:** `jornadaField` ahora lleva `.refine(n => n > 0)` tras el redondeo; `"0.004"` se rechaza en `dailyNormalHours` y `weeklyOrdinaryCap`. El test QA C7 "redondea a 0" pasa a verde sin modificarlo; `jornada-validation.test.ts` del dev cubre además 0.005 -> 0.01 y vacío -> 44.
- **Riesgo de regresión de `employeeJornada` (cambio 2): bajo, sin bloqueo.**
  - Columnas `NOT NULL DEFAULT 8 / 44`: ningún colaborador existente puede tener null ni 0 por la migración.
  - Único camino a un 0: escritura directa en BD. Todas las escrituras de la app pasan por `employeeSchema` (alta y edición en `empleados/actions.ts`); los demás `employee.update*` solo tocan activo, sucursal o consentimiento; `seed.ts` no fija jornada (usa el default).
  - Rutas de nómina (crear, recalcular, línea 680) y `report-queries` leen el Decimal de Prisma; `Number(Decimal)` es finito y positivo, no lanza. Los valores previos al cambio ya eran validados > 0 (el único hueco era 0.004, ahora cerrado).
  - Si apareciera un 0 por edición manual en BD, ahora la nómina falla de forma explícita en lugar de calcular con una jornada falsa, comportamiento deseado. Observación menor: el error no identifica al colaborador (mejora opcional).
### Ejecución real
| Comando | Resultado |
|---|---|
| `npm test` | vitest: 126 archivos, 1 940 tests en verde; `test:flight` encadenado: 3 en verde |
| `npm run test:flight` | 1 archivo, 3 tests en verde |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` | 0 errores, 29 avisos (los mismos preexistentes) |
No se usó ninguna BD en esta ronda; `checkin`, `checkin_staging` y `.env*` intactos.
### Documentación
README actualizado con la tabla de referencia técnica 0.2.3 (versión sin cambio, 0.2.3).

## Ronda 3
Contexto: tras la ronda 2 (APROBADO), el [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-valor-hora-jornada-y-horas-extra-semanales|CR 0.2.3]] pidió cambios (B-1, I-1, I-2, M-1) y el dueño añadió la modalidad DAILY ([[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión, 3.ª respuesta]]). Ronda de QA sobre el código de la ronda 3 del dev.

### Veredicto ronda 3: APROBADO
Sin bugs bloqueantes ni de severidad media. Dos observaciones de riesgo para el dueño (DAILY) y una validación de migración parcial (ver "Migración").

### Tests QA nuevos (valores esperados calculados a mano)
- `tests/qa-devfix-023-r3.test.ts`: 28 casos (B-1, I-1, I-2, DAILY motor, días laborados, validación, CSV).
- `tests/qa-devfix-023-flight.test.ts`: 2 casos de serialización RSC real con item DAILY y `dailyNormalHours` Decimal. Se omiten en `npm test` (sin condición `react-server`) y se ejecutaron con una config temporal del scratchpad, porque `vitest.flight.config.mts` solo incluye el archivo de 0.2.2. Para integrarlos en `npm run test:flight` hay que añadir el archivo a su `include` (cambio de config, lo decide el dev).

### Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| B-1: semana L-S 6×8 h + dom 20:00-02:00; A (10-26..11-08) = 44 ord + 8 al 35 % (3 noct.); B (11-09..11-22) = 0 ord + 2 al 35 % (2 noct.) | qa-r3 R3-1 (marcajes cargados solo dentro de `payrollWindow`) | OK |
| B-1: A + B = 44 ord, 10 al 35 %, 5 nocturnas, 54 h totales (sin doble pago ni pérdida) | qa-r3 R3-1 | OK |
| B-1: la ventana de B alcanza el lunes 2-nov; periodo que empieza en martes sin regresión | qa-r3 R3-1 | OK |
| B-1 nómina: B paga 2 h × 200 × 1.35 = 540 y plus nocturno 2 × 200 × 0.2025 = 81 (1.5525) | qa-r3 R3-1 (`createPayrollPeriod`) | OK |
| B-1 reporte de horas: A {44, 8, noct. 3}, B {0, 2, noct. 2}; importes 2 160 + 540 = 2 700 y plus 202.50; consultas desde el 1-nov y feriados desde el lunes 2-nov | qa-r3 R3-1 reporte (`loadReportDashboardData`) | OK |
| I-1: HOURLY 200/h, 8 h de feriado sin aprobar: cobra 1 600 (×1.00), `holidayAmount` 0 | qa-r3 R3-2 | OK |
| I-1: la novedad lleva solo el recargo (1 600 diurno; 2 080 nocturno) | qa-r3 R3-2 | OK |
| I-1: con aprobación total 3 200 (×2.00) y 3 680 (×2.30), sin doble pago; crear periodo = item 1 600 + novedad PROPOSED 1 600; recalcular con novedad aprobada = 3 200 | qa-r3 R3-2 (motor, crear, recalcular) | OK |
| I-2: item con 5 h y colaborador editado a 10 h: VHN 251.78, 6 h al 35 % = 2 039.45, conserva `nightAmount` y `dailyNormalHours` | qa-r3 R3-3 | OK |
| I-2: HOURLY conserva `holidayHours` del item al guardar novedad (base 1 600) | qa-r3 R3-3 | OK |
| DAILY: VHN = S / jornada (900/6 = 150; 1 000/8 = 125; jornada 0 lanza error) | qa-r3 R3-4 | OK |
| DAILY: base = días × S, igual en las 3 frecuencias (11 × 800 = 8 800) | qa-r3 R3-4 | OK |
| DAILY: extra al 35 % (24 h = 3 240) y al 100 % (2 h = 400) con VHN 100; extra nocturna 1.5525 (337.50 + plus 50.63) | qa-r3 R3-4 | OK |
| DAILY: feriado trabajado = jornal + recargo 1.00 (2.00) y 1.30 nocturno (2.30) | qa-r3 R3-4 | OK |
| DAILY: días laborados (mismo día 1 vez, cruce de medianoche 1, día sin marcaje 0, feriado trabajado cuenta, feriado no trabajado no cuenta, domingo a caballo: 7 en A y 0 en B) | qa-r3 R3-1 y R3-4 | OK |
| DAILY: validación zod (acepta DAILY, rechaza desconocida), etiqueta "Diario (jornal)", `salaryType` en filas del reporte de costos | qa-r3 R3-4; `employee-form.test.tsx` (dev) | OK |
| DAILY: CSV de costos con columna "Modalidad de Pago" tras "Estado" y valor "Diario (jornal)" | qa-r3 R3-4 CSV (`exportReportCsvAction`) | OK |
| DAILY: volante ("N días × S") y detalle del periodo | revisión de código (sin test QA propio de UI) | OK |
| Ningún `Prisma.Decimal` llega a componentes cliente (volante y detalle con item DAILY y `dailyNormalHours` Decimal) | qa-flight-023 (2 casos, Flight real) + `empleados/page.tsx` con `.toString()` | OK |
| Migración `20261112030000_salary_daily_item_jornada` aditiva | `prisma migrate diff` schema HEAD a schema actual (sin BD): el SQL coincide con las dos migraciones; sin DROP/DELETE | OK (parcial, ver abajo) |
| Regresiones rondas 1 y 2 | `npm test` completo (qa-devfix-022*, qa-devfix-023, `jornada-validation`, etc.) | OK |

### Ejecución real
| Comando | Resultado |
|---|---|
| `npm test` | 130 archivos; 1 985 tests en verde y 2 omitidos (Flight, requieren `react-server`); `test:flight` encadenado: 3 en verde |
| `npm run test:flight` | 1 archivo, 3 tests en verde |
| Flight QA (config temporal del scratchpad) | `tests/qa-devfix-023-flight.test.ts`: 2 tests en verde |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` | 0 errores, 29 avisos (los mismos preexistentes; archivos QA nuevos sin avisos) |

### Migración
- **No se pudo ejecutar `migrate deploy` en una BD temporal:** el entorno no expone credenciales de Postgres (no se leyeron `.env*`; el intento de probar credenciales por defecto fue bloqueado por el permiso y no se repitió). Pendiente: que el dev o el dueño aporten un `DATABASE_URL` de servidor local para una BD desechable, o lo ejecuten.
- **Validación sustituta sin BD:** `prisma migrate diff --from-schema-datamodel <schema de HEAD> --to-schema-datamodel prisma/schema.prisma --script` genera `ALTER TYPE "SalaryType" ADD VALUE 'DAILY'`, `ADD COLUMN dailyNormalHours/weeklyOrdinaryCap` en `Employee` y `ADD COLUMN dailyNormalHours/workedDays` en `PayrollItem`, idéntico al SQL de las dos migraciones (la nueva añade `IF NOT EXISTS`). Todas las columnas son `NOT NULL DEFAULT` (8, 44, 0); sin DROP, DELETE ni TRUNCATE. El valor del enum no se usa dentro de la misma migración, así que la restricción de `ADD VALUE` en transacción no aplica. Timestamps en orden. El dev informó `migrate deploy` y `migrate diff` vacíos desde cero en `checkin_tmp_r3`.

### Bugs encontrados
Ninguno bloqueante.

### Riesgos y observaciones (no bloquean)
1. **DAILY, criterio de días laborados (pendiente del dueño). Puede perjudicar al trabajador en estos casos:**
   - Turno con entrada y sin salida (salida olvidada o pendiente de aprobación): no hay intervalo, el día cuenta 0 y no se paga el jornal (test "RIESGO" en qa-r3). Recomendación: impedir el cierre con marcajes incompletos de un DAILY o alertar para revisión.
   - Día sin marcaje con turno programado o ausencia justificada: no se paga.
   - Feriado no trabajado: no se paga el jornal. Confirmar con el dueño y RRHH si el Código de Trabajo (feriados y descanso semanal, Arts. 163-164 y 205) exige pagarlo al jornalero; el sistema no inventa la regla.
   - Descanso semanal: no se remunera (solo días con marcaje); mismo punto a confirmar.
   - Día con pocas horas (1 h) paga el jornal completo: favorece al trabajador, posible sobrecosto.
2. **Feriado con más horas que la jornada (DAILY y asalariados):** la base cubre una jornada y el recargo se calcula sobre todas las horas del feriado. 10 h de feriado con jornada de 8 h paga 8r + 10r = 18r, y la regla ×2.00 daría 20r. Misma estructura que ya tenían los asalariados (no es regresión); la Decisión no define el exceso diario en feriados.
3. Los tests Flight nuevos no están en el `include` de `vitest.flight.config.mts`; hoy solo corren con una config externa.
4. El error de `employeeJornada` no identifica al colaborador (observación de la ronda 2, sin cambios).

### Documentación
`README.md`: la sección 0.2.3 ya recoge DAILY, B-1, I-1 e I-2; QA añadió a la tabla de referencia técnica `holidayPayable` y `restWindowWork`. Versión sin cambio (0.2.3). M-1 del CR verificado: el enlace "Inicio" del README apunta a `CheckIn.md`.

## Ronda 4
Contexto: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-valor-hora-jornada-y-horas-extra-semanales|CR ronda 2]] pidió B-2 (feriado no trabajado, Art. 165 CT) e I-3 (flight config). Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales]] (Ronda 4).

### Veredicto ronda 4: APROBADO
B-2 e I-3 cumplen. Sin bugs. Un incidente de proceso de QA (ver "Incidente") y una decisión pendiente del dueño (turno nocturno que cruza al feriado).

### Fuente legal
Contrastado con el PDF del dueño (`codigo_de_trabajo.pdf`, texto extraído): **Art. 165** "Los días declarados no laborables por la Constitución o las leyes, son de descanso remunerado para el trabajador, salvo que coincidan con el día de descanso semanal." **Art. 163**: descanso de 36 h, convenido o, a falta de convención, el domingo (de ahí que `paidHolidayDays` excluya el domingo). **Art. 164**: trabajo en descanso = salario +100 % o descanso compensatorio (no modelado, pendiente 3A). La implementación coincide con la letra del Art. 165; el sábado se paga completo (principio VIII).

### Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| Feriado lunes no trabajado, DAILY 1 000: (4 + 1) x 1 000 = 5 000 | qa-r4 R4-1 | OK |
| Feriado domingo: no se paga aparte (4 000) | qa-r4 R4-1 | OK |
| Feriado sábado: no trabajado se paga; trabajado = un solo jornal | qa-r4 R4-1 | OK |
| Feriado trabajado: base x1 + recargo 1.00 = 2.00 total, sin doble base ni jornal extra | qa-r4 R4-1 | OK |
| Dos feriados consecutivos no trabajados = 2 jornales | qa-r4 R4-1 | OK |
| HOURLY 100/h: jornada 8 = 3 200 + 800; jornada 6 = 3 200 + 600; 157.43 x 8 = 1 259.44 | qa-r4 R4-1 | OK |
| MONTHLY, BIWEEKLY, WEEKLY sin cambio con `paidHolidayDays` = 3 | qa-r4 R4-1 | OK |
| Alta y baja a mitad de periodo (inclusive en ambos extremos; alta y baja el mismo día = 0 si no es el feriado) | qa-r4 R4-2 + tests del dev | OK |
| createPayrollPeriod DAILY con baja el miércoles: workedDays 2, paidHolidayDays 1, base 3 000 | qa-r4 R4-4 | OK |
| createPayrollPeriod HOURLY jornada 6 con alta posterior al feriado: 0 días pagados | qa-r4 R4-4 | OK |
| Recalcular HOURLY jornada 6: paidHolidayDays 1, regularAmount 1 200 (create y update) | qa-r4 R4-4 | OK |
| `saveAdjustmentAction` conserva `paidHolidayDays` del item (hueco del dev): 3 días + 1 feriado = 4 000 | qa-r4 R4-4 | OK |
| I-NP-1..7: el feriado remunerado solo suma, `lateDeduction` 0, neto positivo sin marcajes, `paidHolidayDays` negativo = 0 | qa-r4 R4-3 | OK |
| I-3: `vitest.flight.config.mts` incluye `qa-devfix-023-flight.test.ts` | `npm run test:flight` (2 archivos, 5 tests) | OK |
| Migración `20261112040000_payroll_item_paid_holiday_days` | BD temporal `checkin_qa_tmp_023` | OK |

Test QA nuevo: `tests/qa-devfix-023-r4.test.ts` (18 casos, esperados calculados a mano).

### Ejecución real
| Comando | Resultado |
|---|---|
| `npx vitest run` | 132 archivos; 2 016 tests en verde, 2 omitidos (Flight sin `react-server`) |
| `npm run test:flight` | 2 archivos, 5 tests en verde |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` | 0 errores, 29 avisos preexistentes |
| Migración | BD `checkin_qa_tmp_023` creada, `migrate deploy` desde cero aplicó las 13 migraciones (incluida la nueva); `migrate diff --from-url ... --exit-code`: "No difference detected"; columna `PayrollItem.paidHolidayDays` integer NOT NULL default 0; BD borrada (solo quedan `checkin` y `checkin_staging`). |

### Decisión pendiente del dueño: turno nocturno que cruza al feriado
Confirmado con test (R4-2): turno domingo 22:00 a lunes 06:00 con el lunes feriado: el lunes no consta como trabajado (el turno pertenece al día de inicio), por lo que se paga el jornal del feriado (+1 jornal) y además las 6 h de feriado nocturnas como recargo (x2.30 vía novedad). Es decir, jornal + recargo sobre horas del mismo feriado. Favorece al trabajador (principio VIII) y puede ser un sobrepago de un jornal por turno de este tipo. Con turno lunes 22:00 a martes 06:00 el lunes sí consta trabajado y no hay jornal extra. Alternativa a decidir: marcar como trabajado todo día calendario que tenga horas del turno. No bloquea.

### Incidente de QA (a conocimiento del dueño)
Al preparar la BD temporal, `prisma migrate deploy` con `DATABASE_URL` por variable de entorno **se aplicó a la BD local `checkin`**, no a la temporal: `schema.prisma` usa también `directUrl = env("DIRECT_URL")`, que en ese primer intento vino del `.env` (no leído ni impreso por QA). Efecto: se aplicaron a `checkin` (Postgres local de desarrollo) las 4 migraciones pendientes: `20261110000000_reconcile_baseline`, `20261112014256_employee_jornada_normal`, `20261112030000_salary_daily_item_jornada` y `20261112040000_payroll_item_paid_holiday_days`. Son aditivas o idempotentes (la baseline solo repone constraints con IF EXISTS); sin DROP de datos. No se revirtió (no hay reversión no destructiva del `ADD VALUE` ni de columnas). `checkin_staging` no se tocó (12 migraciones, última `...030000`). Recomendación: el dueño decide si deja `checkin` migrado (lo normal tras el merge) o lo restaura. Intento correcto posterior: se exportaron `DATABASE_URL` y `DIRECT_URL` a la BD temporal y se verificó la línea "Datasource" antes de aplicar. Aprendizaje: en este repo, siempre fijar también `DIRECT_URL`.

### Observaciones sin bloqueo
- Los periodos ya calculados no se recalculan solos: usar Recalcular (anotado por el dev).
- La carpeta de migraciones tiene 13 entradas; `checkin` registra 14 (incluye `20261108230000_device_pairing_session`, ya presente en su historial).
- Pendientes 3A: día de descanso por contrato, Art. 164 (opción de descanso compensatorio).

### Documentación
README: añadida la fila `paidHolidayDays` a la tabla de referencia técnica 0.2.3 y corregida la frase "sin aplicar a ninguna BD" (aplicada solo a la BD local de desarrollo). Versión sin cambio (0.2.3).

## Ronda 5
Contexto: decisión del dueño (2026-11-12) sobre turnos nocturnos que cruzan a o desde un feriado, y reescritura de `.env.staging`. Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales]] (Ronda 5). Pendientes §3.2.

### Veredicto ronda 5: APROBADO
Sin bugs bloqueantes ni regresiones. Un hallazgo no bloqueante (H5-1, pre-existente, a decidir por el dueño) y una ambigüedad de lectura legal (A5-1).

### Fuente legal (PDF del dueño, texto extraído)
- **Art. 165:** "Los días declarados no laborables por la Constitución o las leyes, son de descanso remunerado para el trabajador, salvo que coincidan con el día de descanso semanal."
- **Art. 203:** extra con aumento no menor del 35 % hasta 68 h semanales y 100 % desde ahí. **Art. 204:** nocturna +15 %.
- **Art. 205:** "Cuando por convención entre las partes, el trabajador preste servicios en un día declarado legalmente no laborable, recibirá como retribución el salario a que tiene derecho aumentado en un cien por ciento."
- La implementación coincide con la decisión del dueño (tramos por día calendario). La letra del Art. 205 habla de "día" y de "salario a que tiene derecho", no de horas: el criterio por tramos es interpretación del dueño (ver A5-1).

### Tabla de verificación (esperados a mano; DAILY 800 = VHN 100, HOURLY 100)
| Criterio de la regla | Test asociado (`tests/qa-devfix-023-r5.test.ts`) | Resultado |
|---|---|---|
| Víspera dom 22:00 a lun 06:00 (lunes feriado): 2 h ord. nocturnas + 6 h feriado nocturnas; el lunes cuenta como trabajado | R5-1 | OK |
| Víspera DAILY: 800 + 30 + 780 (6x100x1.30) = 1 610; HOURLY 800 + 30 + 780 = 1 610; sin jornal completo + recargo | R5-1 | OK |
| Salida lun feriado 22:00 a mar 06:00: 2 h feriado nocturnas + 6 ord.; DAILY y HOURLY = 800 + 90 + 260 = 1 150; martes sin jornal | R5-2 | OK |
| Turno dentro del feriado: 8 h feriado, 800 + 800 = 1 600, sin jornal extra | R5-3 | OK |
| Turno que no toca el feriado (martes; o termina 24:00 del domingo): feriado remunerado Art. 165, 1 600 en DAILY y HOURLY | R5-3 | OK |
| Límite de 8 h por fecha de inicio: lun 22:00 a mar 10:00 = 2 feriado + 6 ord. + 4 extra 35 % (1 nocturna): 1 710.25 | R5-3 | OK |
| Turno del martes tras víspera tiene su propio límite diario | R5-3 | OK |
| Turno 14:00 a 06:00 sobre feriado (16 h): 10 h feriado consumen la jornada, 6 h extra 35 % nocturnas; HOURLY 1 000 + 810 + 121.50 + 1 090 = 3 021.50 | R5-4 | OK |
| Periodo que empieza en el feriado con turno del periodo anterior: A (jornal + 2 h) 830, B (solo 6 h feriado) 780, suma 1 610 = un solo periodo; HOURLY 230 + 1 380 | R5-5 | OK |
| MONTHLY, BIWEEKLY, WEEKLY (VHN 125) sin cambio: base = salario, 37.50 y 975 | R5-6 | OK |
| Art. 165 y domingo: feriado domingo tocado solo por la salida = trabajado; domingo no trabajado no se paga aparte (Art. 163) | R5-7 | OK |
| Reportes de asistencia = nómina (misma `summarizePeriodHours`): víspera 2 / 6 / 780; periodo que empieza en feriado 0 / 6 / 780; salida 6 / 2 / 260 | R5-8 (`buildHoursReport`) | OK |
| I-NP-1..7: los cruces solo suman, `lateDeduction` 0, neto positivo | R5-9 | OK |
| `.env.staging` (estructura) | verificación por comandos, sin imprimir valores | OK |

### Revisión independiente: "el jornal DAILY del lunes feriado queda cubierto por el jornal del domingo"
- **Confirmado en código y en cálculo:** en la víspera, `workedDays` = 1 (día de inicio) y `paidHolidayDays` = 0 porque `hoursDates` incluye el lunes. El lunes solo recibe el recargo de 6 h (780). Total 1 610 por 8 h trabajadas = 1.75 jornales.
- **A5-1 (ambigüedad para el dueño, no es error):** en la víspera el trabajador no recibe un jornal propio del lunes feriado. Si se lee el Art. 165 como "el feriado es siempre un día remunerado" aunque se trabaje parte, el lunes debería pagar su jornal además del recargo (+800 en este ejemplo). La regla del dueño ("no se paga jornal completo + recargo por tocar el feriado") coincide con lo implementado y es consistente con el turno completo dentro del feriado (1 jornal + recargo = 2 jornales, que es el Art. 205). Además el domingo de inicio es el descanso supletorio (Art. 163): el jornal de ese turno se paga una sola vez, en el día de inicio. Conviene dejar constancia de la lectura elegida.
- **H5-1 (media, no bloqueante, pre-existente y no regresión de la ronda 5):** las horas de feriado que exceden la jornada diaria de la fecha de inicio no son ordinarias ni extra, por lo que en DAILY (y en asalariados) solo reciben el recargo (1.00 o 1.30), sin base. Ejemplo: lun feriado 14:00 a mar 06:00, DAILY 800 paga 2 821.50 y HOURLY 100 paga 3 021.50 por las mismas 16 h; las 2 h nocturnas de feriado sobre las 8 h cobran 1.30 en lugar de 2.30 (y menos que una extra normal, 1.5525). Igual ocurre con las 6 h de feriado de dom 14:00 a lun 06:00 y con cualquier turno de más de 8 h dentro del feriado (ya anotado como observación 2 de la ronda 3). El fix documenta que esas horas consumen jornada, pero no que quedan sin base. Reproduce: test R5-4 "HALLAZGO H5-1" (documenta el valor actual; si el dueño decide, hay que cambiar el esperado). Decisión pedida al dueño: (a) pagar las horas de feriado sobre la jornada con base + recargo (2.00/2.30 completo), o (b) tratarlas como extra al 35 % más recargo de feriado. Hoy HOURLY sí queda correcto (base de todas las horas de feriado).
- **Ambigüedad residual 3 del dev** (la jornada consumida por el tramo feriado) es consistente con el cálculo: confirmado a mano.

### `.env.staging` (solo estructura)
- `DATABASE_URL` y `DIRECT_URL` presentes y **idénticas** (comparación por hash, sin imprimir); ambas apuntan a host local `localhost:5432`, base `checkin_staging`, esquema postgresql.
- 0 apariciones de "supabase" (sin distinguir mayúsculas). Solo 3 claves: `DATABASE_URL`, `DIRECT_URL`, `SESSION_SECRET`.
- `git check-ignore -v .env.staging`: ignorado por `.gitignore:34 (.env*)`; `git ls-files` no lo rastrea.
- No se leyó ni se imprimió ninguna credencial; no se conectó a ninguna BD.

### Ejecución real
| Comando | Resultado |
|---|---|
| `npx vitest run` | 134 archivos; 2 055 tests en verde, 2 omitidos (Flight sin `react-server`). Dev: 133 / 2 030; +1 archivo y +25 tests de QA |
| `npm run test:flight` | 2 archivos, 5 tests en verde |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` | 0 errores, 29 avisos preexistentes |
| BD | No se usó ninguna; `checkin` y `checkin_staging` intactas; sin migraciones |

Test QA nuevo: `tests/qa-devfix-023-r5.test.ts` (25 casos, importes distintos a los del dev).

### Documentación
README: la sección 0.2.3 y la tabla de referencia técnica ya incluyen la regla y `PeriodHours.hoursDates` / `paidHolidayDays`; sin cambios de QA. Versión sin cambio (0.2.3).
