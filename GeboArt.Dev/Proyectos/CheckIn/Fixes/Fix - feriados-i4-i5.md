---
tags: [checkin, fix, nomina, legal]
fecha: 2026-11-12
---
# Fix - feriados I-4 e I-5 (v0.2.4)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Base: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales|Fix 0.2.3]] (Rondas 4 a 6) · CR: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-valor-hora-jornada-y-horas-extra-semanales|CR 0.2.3, ronda 4 (I-4, I-5)]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-valor-hora-jornada-y-horas-extra-semanales|QA, ronda 5 (A5-1, H5-1)]] · Decisión rectora: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión]]

El dueño confirmó I-4 e I-5 como bien formulados y jurídicamente viables (dictamen de apoyo de NotebookLM aceptado, sin firma de abogado colegiado) y autorizó corregirlos. Sin migración, sin cambios de BD.

## Fuente legal (PDF del dueño, `codigo_de_trabajo.pdf`, texto extraído con éxito)
- **Art. 163:** descanso semanal de 36 h; a falta de convenio, desde el sábado a mediodía.
- **Art. 165:** "Los días declarados no laborables por la Constitución o las leyes, son de descanso remunerado para el trabajador, salvo que coincidan con el día de descanso semanal."
- **Art. 203:** extra con aumento no menor del 35 % sobre la hora normal hasta 68 h semanales, y del 100 % por encima. **Art. 204:** nocturna +15 %. **Art. 205:** servicio en día no laborable: "el salario a que tiene derecho aumentado en un cien por ciento".
- Lectura aplicada (interpretación, para validar con abogado colegiado): los aumentos de los Arts. 203 y 205 se suman (extra 35 % + feriado 100 % = 2.35), y el 15 % nocturno del Art. 204 se aplica sobre la hora ya incrementada (2.35 x 1.15 = 2.7025), igual que la Decisión ya hacía con 1.35 x 1.15 y 2.00 x 1.15.

## I-4: regla elegida
**Feriado remunerado proporcional (Art. 165).** Para cada feriado dentro del periodo y del contrato (extremos inclusive), no domingo (Art. 163) y sin turno iniciado ese día (el feriado trabajado ya tiene su propio jornal):
- Sin horas dentro del feriado: jornal completo (`paidHolidayDays`, como en la 0.2.3).
- Solo con la cola de un turno iniciado el día anterior (`holidayTailHours` = horas dentro del feriado): se paga el resto, `holidayRestHours = max(jornada - cola, 0)` a valor hora (DAILY y HOURLY). La base de las horas de cola ya la cobra el jornal del día de inicio (o `holidayExcess`/extra), así que el resto no las paga de nuevo: sin doble base, y las horas de cola siguen llevando su recargo de feriado (1.00 diurno / 1.30 nocturno).
- Cola mayor o igual a la jornada: resto 0 ("trabajó la jornada completa dentro del feriado"). Es continua: no hay salto entre 7.9 h y 8 h como tendría la regla binaria.
- MONTHLY, BIWEEKLY y WEEKLY: el salario fijo ya incluye el feriado; no cambia.
- Un periodo que empieza en el feriado con el turno iniciado en el periodo anterior paga el resto en el periodo nuevo; el periodo anterior paga el jornal del día de inicio (suma igual a un solo periodo).

Ejemplos (VHN 100: DAILY 800 o HOURLY 100; lunes 9 feriado):
| Caso | 0.2.3 | 0.2.4 |
|---|---|---|
| dom 18:00 a lun 02:00 (6 h dom + 2 h feriado nocturnas, cola 2 h) | 1 105 = 800 + 45 + 260 | **1 705** = 800 + resto 600 + 45 + 260 |
| dom 16:00 a 24:00, lunes sin trabajar (referencia) | 1 645 | 1 645 |
| dom 22:00 a lun 06:00 (cola 6 h) | 1 610 | **1 810** = 800 + resto 200 + 30 + 780 |
| MONTHLY 23 830 (VHN 125), dom 18:00-lun 02:00 | 24 211.25 | 24 211.25 (sin cambio) |
Garantía de favorabilidad (principio VIII): el turno con cola cobra más que el mismo turno que no toca el feriado (1 705 >= 1 645).

## I-5: regla elegida
Las horas de feriado (día calendario exacto) se clasifican como cualquier otra hora, en orden cronológico dentro de la semana del día de inicio:
1. Consumen la jornada diaria del día de inicio y el tope semanal ordinario; cuentan en el total semanal que mide la escala de 68 h.
2. Si resultan extra (exceden la jornada o el tope), pagan la extra completa (1.35 hasta 68 h; 2.00 sobre 68 h), que ya incluye la base, y además el recargo de feriado de 1.00 (diurno). Nocturno: la extra nocturna (1.5525 o 2.30) más 1.15 de recargo de feriado, es decir 2.7025 y 3.45 en total.
3. Si son ordinarias, no cambia: base (jornal, salario o base HOURLY) + 1.00 de recargo (1.30 nocturno).
Sin doble conteo: `PeriodHours.holidayExtra` y `holidayExtraNight` identifican las horas de feriado que ya están en `overtime35/100`; `total` = ordinarias + extra + (feriado - holidayExtra); HOURLY paga a la base solo las horas de feriado ordinarias; el recargo de feriado de las extra nocturnas es 1.15 porque el plus nocturno de la extra (0.2025 o 0.30) va en `nightAmount`. Reemplaza `holidayExcess` (H5-1, que pagaba base + recargo, 2.00, a esas horas).

Ejemplos (VHN 100):
| Caso | 0.2.3 | 0.2.4 |
|---|---|---|
| lun feriado 14:00 a mar 06:00 (16 h), DAILY 800 y HOURLY 100 | 3 021.50 | **3 102** (2 h nocturnas de feriado sobre la jornada: 2.30 -> 2.7025 = +80.50) |
| lun feriado 08:00-20:00 (12 h), DAILY 800 y HOURLY 100 | 2 400 | **2 540** (4 h extra: 2.00 -> 2.35 = +140) |
| lun feriado 08:00-20:00, MONTHLY 23 830 (VHN 125) | 25 830 = 23 830 + base del exceso 500 + 1 500 | **26 005** = 23 830 + 675 + 1 500 |
| lun feriado + mar-vie 8 h + sáb 8 h (48 h), DAILY 800 | 5 600 (4 800 + 800, sin extra) | **6 140** (el sábado: 4 ord + 4 al 35 % = +540) |
| dom 14:00 a lun 06:00, lunes feriado: 6 h de feriado tras 10 h del domingo | feriado 6 h a 2.30 | 6 h a 2.7025 (extra sobre la jornada del domingo) |
| lun-sáb 12 h + domingo feriado 4 h, HOURLY 100 | domingo 4 h a 2.00 | domingo 4 h a 3.00 (>68 h): total semanal 9 640 |

## Código
- `src/lib/domain/hours.ts`: `summarizePeriodHours` ya no salta las horas de feriado; añade `holidayExtra`, `holidayExtraNight`, `holidayTailHours`; elimina `holidayExcess`.
- `src/lib/payroll/period-hours.ts`: `paidHolidayDays` y `holidayRestHours` usan `workedDates` (día de inicio) y la cola; `employeePeriodHours` devuelve `holidayRestHours`; `payrollHoursInput` entrega `holidayExtraHours`, `holidayExtraNightHours`, `holidayRestHours`.
- `src/lib/domain/payroll-engine.ts`: `calculateHolidayPay(..., extraNightHours)`, `periodBaseBeforeHoliday`, `fixedHolidayBaseAmount` (sustituye `fixedHolidayExcessAmount`), `holidayRestHours`, `holidayExtraHours`.
- `src/app/admin/nomina/actions.ts`: la propuesta de feriado usa `extraNightHours`; `saveAdjustmentAction` deriva `fixedHolidayBaseAmount = max(regularAmount guardado - base del periodo, 0)` para todas las modalidades (HOURLY incluida).
- `src/lib/domain/reports-engine.ts`: `buildHoursReport` pasa `extraNightHours`; mismas horas e importes que la nómina. Las horas extra de feriado aparecen en las columnas de extra y de feriado; `totalHours` no las duplica.
- Sin migración; `PayrollItem` no cambia. Las horas de feriado guardadas en `holidayHours` siguen siendo todas las de feriado.

## Tests
- Nuevo `src/lib/domain/holiday-i4-i5.test.ts` (17): cola 2 h (DAILY, HOURLY, MONTHLY), comparación con la víspera sin cola, cola mayor a la jornada, jornada de 6 h, reevaluar por novedades, feriado con 12 h, tope semanal, escala de 68 h con domingo feriado, extra nocturna de feriado 2.7025, reportes = nómina. `paid-holiday-days.test.ts` (+7: `holidayRestHours`). `devfix-023.test.ts`: saveAdjustment DAILY y HOURLY (I-4) y Recalcular DAILY con víspera.
- Actualizados por el criterio nuevo (no regresión): `tests/qa-devfix-023-r5.test.ts` (R5-1, R5-4, R5-5), `holiday-crossing.test.ts`, `overtime-weekly.test.ts` (feriado cuenta en tope y escala), `tests/qa-devfix-023.test.ts` C3, `period-boundary-daily.test.ts`, `reports-engine.test.ts` y `tests/qa-reportes.test.ts` (extra 10 h y recargos 4 820), `tests/qa-devfix-023-r3.test.ts` R3-3 (el item guardado incluye `regularAmount`).
- Resultados: `npx vitest run` 135 archivos y 2 088 tests en verde (2 omitidos); `npm run test:flight` 5 en verde; `tsc --noEmit` sin errores; `eslint` 0 errores y 29 avisos preexistentes.

## Observaciones para el dueño
1. DAILY con exceso semanal (preexistente, más frecuente ahora por I-5): el jornal paga 8 h por día laborado y las horas que pasan del tope semanal se pagan además al 1.35, de modo que esas horas cobran base (en el jornal) + 1.35. HOURLY y asalariados no tienen ese doble efecto. Pendiente de decisión.
2. El 15 % nocturno sobre feriado + extra (2.7025) es una extrapolación de la convención de la Decisión (1.35 x 1.15, 2.00 x 1.15); validar con abogado colegiado.
3. Recalcular los periodos abiertos ya calculados; M-5 y M-7 (volante) siguen pendientes.
