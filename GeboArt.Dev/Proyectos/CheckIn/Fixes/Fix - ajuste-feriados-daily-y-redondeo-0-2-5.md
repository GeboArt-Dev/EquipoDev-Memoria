---
tags: [checkin, fix, nomina, legal]
fecha: 2026-11-12
---
# Fix - ajuste de feriados, DAILY con exceso semanal y redondeo (v0.2.5)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Base: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - feriados-i4-i5|Fix 0.2.4]] · CR 0.2.4: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-feriados-i4-i5|CR]] (I-6, I-7, I-NP-7) · Decisión rectora: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión]] · Decisión del dueño: [[GeboArt.Dev/Proyectos/CheckIn/Pendientes]] (3.2, 2026-11-12)

Decisión del dueño de 2026-11-12 basada en el dictamen de apoyo (NotebookLM, aceptado por el dueño, sin firma de abogado colegiado). Sin migración y sin cambios de BD. SURCHARGE_CALCULATION_MODE no se implementa (ya no aplica). La 0.2.4 quedó commiteada (`e10c0fb`); esta es la 0.2.5, sin commit.

## Fuente legal (PDF del dueño, `codigo_de_trabajo.pdf`)
- **Art. 192:** el salario retribuye "el trabajo realizado": todo el tiempo servido se paga.
- **Art. 201:** solo son descontables los conceptos que enumera; recortar minutos trabajados por redondeo equivale a un descuento no autorizado.
- **Art. 203:** extra "por cada hora o fracción de hora trabajada en exceso de la jornada y hasta sesenta y ocho horas por semana, con un aumento no menor del treinta y cinco por ciento sobre el valor de la hora normal" (100 % por encima). Las fracciones cuentan.
- **Art. 204:** nocturna, aumento no menor del 15 % sobre la hora normal. **Art. 205:** servicio en día no laborable, "el salario a que tiene derecho aumentado en un ciento por ciento".
- Los Arts. 203, 204 y 205 fijan pisos; el principio VIII (lo más favorable al trabajador) decide las dudas.

## (a) Se revierte I-5; se mantiene I-4
Regla vigente de nuevo (como la 0.2.3, más I-4):
- Las horas de feriado (día calendario exacto) pagan tarifa plana: 2.00 diurno y 2.30 nocturno (2.00 × 1.15). No cuentan para el tope semanal ni para la escala de 68 h, y su exceso sobre la jornada no acumula el 35 % del Art. 203.
- Las horas de feriado que exceden la jornada del día de inicio del turno cobran base + recargo completo (H5-1), con paridad entre DAILY, HOURLY y asalariados: `PeriodHours.holidayExcess` (en `evaluatePayrollItem`, HOURLY paga a la base todas las horas de feriado; DAILY y asalariados, solo las de `holidayExcessHours`; nunca se paga menos que la base).
- I-4 intacto: feriado remunerado proporcional `max(jornada - horas de cola, 0)` (`holidayRestHours`, `holidayTailHours`). I-NP-1..7 y el corte por día calendario sin cambio.
- Eliminado: `PeriodHours.holidayExtra`, `holidayExtraNight`, `calculateHolidayPay(..., { extraNightHours })` y `EmployeePayrollInput.holidayExtraHours/holidayExtraNightHours`.
- Items guardados: `saveAdjustmentAction` sigue derivando `fixedHolidayBaseAmount = max(regularAmount guardado - base del periodo, 0)`, que cubre las horas de feriado de HOURLY, la base del exceso (0.2.3) y el resto I-4 (0.2.4); no se rompe ningún item ya guardado. Además conserva `overtime35Amount` y `overtime100Amount` guardados (`fixedOvertimeAmounts`), porque las horas cubiertas del punto (b) no se guardan.

Cambios de monto frente a la 0.2.4 (VHN 100: DAILY 800 o HOURLY 100; VHN 125: MONTHLY 23 830):
| Caso | 0.2.4 | 0.2.5 |
|---|---|---|
| lun feriado 08:00-20:00 (12 h), DAILY y HOURLY | 2 540 | **2 400** = 800 + base de 4 h fuera de jornada 400 + recargo 1 200 |
| lun feriado 08:00-20:00, MONTHLY 23 830 | 26 005 | **25 830** = 23 830 + 500 + 1 500 |
| lun feriado 14:00 a mar 06:00 (16 h), DAILY y HOURLY | 3 102 | **3 021.50** (las 2 h nocturnas sobre la jornada: 2.30, no 2.7025) |
| lun feriado 8 h + mar-sáb 8 h, DAILY 800 | 6 140 | **5 600** = 4 800 + 800 (el sábado ya no es extra) |
| lun-sáb 12 h + domingo feriado 4 h, HOURLY 100 | 9 640 | **9 240** (el domingo no cuenta para las 68 h: 4 h al 100 % menos) |
| dom 14:00 a lun 06:00 (lunes feriado), DAILY 800 | 6 h a 2.7025 | 6 h a 2.00 / 2.30 (base + recargo) |
Sin cambio: I-4 (dom 18:00-lun 02:00 con lunes feriado, DAILY 800: 1 705).

## (b) I-7: DAILY con exceso semanal
Causa: el jornal paga `jornada` horas por día laborado (base 1.00), pero las horas extra por tope semanal que caen dentro de esa jornada (p. ej. el sábado de 8 h con 40 h previas) se pagaban además al 1.35 completo: base dos veces (HOURLY y asalariados no tienen ese efecto, porque su base no las cubre).
Corrección: `PeriodHours.overtimeCovered` = horas que están en la jornada del día (`ordByDay - ord`) pero son extra por el tope semanal. Para DAILY, `calculateOvertimePay(rate, h35, h100, covered)` descuenta 1.00 × VHN por hora cubierta: queda el recargo (0.35 hasta la hora 68; 1.00 por encima). El total no depende de qué tramo se asigne (siempre -1.00); en columnas se descuenta primero del 35 %. Las horas extra por exceso diario (más allá de la jornada) no están en el jornal y siguen a 1.35 / 2.00.

**Lectura adoptada del dictamen** ("2 h extra a VHN 100 = 270 de recargo sobre 800 de jornal"): 270 = 2 h × 135 es el pago completo de horas que NO están dentro del jornal (exceso diario: lunes de 10 h = 800 + 270 = 1 070, igual que HOURLY 8 × 100 + 2 × 135 = 1 070; sin cambio). Si las 2 h estuvieran dentro del jornal (exceso semanal), pagar otros 270 duplicaría la base (200); lo coherente con el Art. 203 ("aumento no menor del 35 % sobre el valor de la hora normal") y con la paridad con HOURLY es 2 × 35 = 70. El dictamen no distingue los dos casos; se aplica el segundo solo a las horas cubiertas. Si el dueño prefiere leer "270 de recargo" literalmente en el exceso semanal, es el modo anterior (sobrepago de 1.00 por hora).

Antes / después (DAILY 800, VHN 100, semana lun-sáb):
| Caso | 0.2.4 | 0.2.5 | HOURLY 100 |
|---|---|---|---|
| lun-vie 8 h + sáb 8 h (4 h por tope semanal, cubiertas) | 5 340 = 4 800 + 540 | **4 940** = 4 800 + 140 | 4 940 |
| solo el sábado (CR: 800 + 540 frente a 400 + 540) | 1 340 | **940** | 940 |
| lun-vie 8 h + sáb 6 h (2 h cubiertas) | 5 070 | **4 870** | 4 670 (200 = jornal íntegro del sábado, Art. 193) |
| lunes 10 h (exceso diario, no cubierto) | 1 070 | 1 070 | 1 070 |
| lun-sáb 12 h (24 h al 35 %, 4 al 100 %, 4 cubiertas) | 8 840 | **8 440** | 8 440 |
| lun-vie 13 h + sáb 8 h (4 cubiertas en el tramo del 100 %) | 8 975 | **8 575** | 8 575 |
Solo DAILY: asalariados y HOURLY sin cambio. `buildHoursReport` aplica lo mismo.

## (c) Redondeo (I-NP-7)
- Eliminado `roundTo` (`hours.ts:14`, al minuto más cercano: salida 17:02 con 5 min pasaba a 17:00 y quitaba 2 min al colaborador).
- Nuevo criterio, siempre a favor del colaborador: `roundDown` para la entrada y el fin de descanso, `roundUp` para la salida y el inicio de descanso, al múltiplo de `Company.roundingMin` (0, 5, 10 o 15). Con 0, minuto y segundo exactos.
- Un tramo no empieza antes de que termine el anterior (sin contar dos veces el mismo tiempo cuando el fin de descanso baja y el inicio sube).
- Usos: `workIntervals` (nómina `period-hours.ts`, `payroll-queries.ts`, reportes `reports-engine.ts`) y `workedMinutes` (horas trabajadas de turnos, `worked-time.ts`). La configuración de redondeo de la empresa se conserva (opciones 0, 5, 10, 15); cambian los textos de Ajustes de asistencia y del diálogo de ajustes de turnos. La tolerancia de puntualidad (`lateMinutes`) sigue siendo solo informativa y no altera horas ni pago.
- Ejemplos: 08:07 a 17:02 con 15 min: 9 h (0.2.4) -> **9.25 h** (08:00 a 17:15); con 5 min: 08:05 a 17:05 = 9 h exactas de 8.92 h reales; en turnos, 06:53 a 15:07 con descanso 12:00-13:00 y 15 min: 420 -> **450 min**.
- Consecuencia: el redondeo puede pagar hasta `roundingMin - 1` min más por marca; esa es su lectura a favor del colaborador. Para pagar al minuto exacto basta con dejar la regla en 0.

## Código
`src/lib/domain/hours.ts` (`roundDown`, `roundUp`, `workIntervals`, `summarizePeriodHours`: feriado plano, `holidayExcess`, `overtimeCovered`), `src/lib/domain/worked-time.ts`, `src/lib/domain/payroll-engine.ts` (`calculateOvertimePay` con `coveredHours`, `calculateHolidayPay` sin `extraNightHours`, `evaluatePayrollItem`: `holidayExcessHours`, `overtimeCoveredHours`, `fixedOvertimeAmounts`), `src/lib/payroll/period-hours.ts` (`payrollHoursInput`), `src/lib/domain/reports-engine.ts`, `src/app/admin/nomina/actions.ts`, `src/lib/ui/shift-presentation.ts` y `src/app/admin/configuracion/components/attendance-tab.tsx` (textos).

## Tests
- Nuevos: `src/lib/domain/daily-overtime-covered.test.ts` (I-7, ejemplos A-G calculados a mano, reportes, reevaluación) y `src/lib/domain/rounding-favorable.test.ts` (nunca se recorta tiempo para toda combinación de minuto, segundo y opción 0/5/10/15; descansos sin doble conteo; nómina, reportes, turnos; tolerancia informativa).
- Actualizados por la reversión de I-5, con valores calculados a mano: `holiday-i4-i5.test.ts`, `tests/qa-devfix-024.test.ts`, `tests/qa-devfix-023-r5.test.ts`, `holiday-crossing.test.ts`; vueltos a su versión 0.2.3 (I-5 puro): `overtime-weekly.test.ts`, `reports-engine.test.ts`, `tests/qa-reportes.test.ts`, `tests/qa-devfix-023.test.ts` (C3), `period-boundary-daily.test.ts`. Por el redondeo: `worked-time.cases.ts` (casos 1, 3, 6-9, 12, 16, 17, 19, 20), `domain.test.ts`, `devfix-023.test.ts` (H-14d), `week-view.test.ts`, `shift-presentation(.test).ts`.
- Resultados: `npx vitest run` 138 archivos y 2 138 tests en verde (2 omitidos); `npm run test:flight` 5 en verde; `tsc --noEmit` sin errores; `eslint` 0 errores y 29 avisos preexistentes.

## Ambigüedades y pendientes
1. Lectura del dictamen sobre los 270 (arriba): adoptado recargo solo sobre las horas cubiertas por el jornal; confirmar con abogado colegiado.
2. Redondeo direccional frente a "minuto exacto": se conservó la regla de la empresa pero siempre a favor del colaborador; el dueño puede dejarla en 0.
3. I-6 (lectura multiplicativa del Art. 205) queda cerrado por la decisión del 2026-11-12 (tarifa plana 2.00 / 2.30).
4. Recalcular los periodos abiertos ya calculados con la 0.2.3 o la 0.2.4; M-5 y M-7 (volante sin desglose de feriados) siguen pendientes.
5. El commit `e10c0fb` de la 0.2.4 lleva el trailer `Co-Authored-By` que pidió el orquestador; la decisión vigente del dueño ("sin atribución a Claude en git") dice reescribirlo antes del push.
