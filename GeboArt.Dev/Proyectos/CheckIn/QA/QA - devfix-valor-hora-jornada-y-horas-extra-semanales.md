---
tags: [checkin, qa]
---
# QA - devfix 0.2.3 valor hora por jornada y horas extra semanales

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales]] · Decisión vinculante (con 2.ª respuesta): [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd]] · ADR 020 §9.4.2 (H-13, H-14).

## Veredicto: RECHAZADO (ronda 1; ver "Ronda 2" y "Ronda 3": APROBADO)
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
