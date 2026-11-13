---
tags: [checkin, code-review]
fecha: 2026-11-11
autor: code-reviewer
---
# CR - devfix 0.2.3 valor hora por jornada y horas extra semanales

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-valor-hora-jornada-y-horas-extra-semanales]] · Decisión: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd]] · ADR 020 §9.4.2 y §9.4.5 (H-13, H-14) · CR previo: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-eliminar-descuentos-tardanza-y-hallazgos-cr-021]]

(Nota persistida por el orquestador: el code-reviewer trabaja en solo lectura.)

## Ronda 1

**Veredicto: CAMBIOS REQUERIDOS** (1 bloqueante, 2 importantes, 4 menores).

### Alcance
Diff sin commitear respecto a HEAD (`development`), incluidos los archivos sin seguimiento: migración `20261112014256_employee_jornada_normal`, `src/lib/domain/{hours,rd-rules,rd-time,payroll,payroll-engine,reports-engine}.ts`, `src/lib/payroll/period-hours.ts`, `payroll-queries.ts`, `report-queries.ts`, `nomina/actions.ts`, `nomina/[id]/period-detail-view.tsx`, `empleados/*`, `validation.ts`, tests, README y `package.json`/`package-lock.json`.

### Verificación ejecutada
- `npx vitest run`: 126 archivos, 1 940 tests en verde. `npm run test:flight`: 3 en verde.
- `npx tsc --noEmit`: sin errores. `npx eslint`: 0 errores, 29 avisos preexistentes.
- Script de borde propio, fuera del repo, que ejecuta `summarizePeriodHours` con la ventana de `payrollWindow`; reproduce B-1.

### Bloqueantes
- **B-1** `src/lib/payroll/period-hours.ts:26-30` y `src/lib/reports/report-queries.ts:317`. **Una semana repartida entre dos periodos pierde el contador semanal cuando el periodo empieza en lunes.**
  - Causa: `contextFrom = weekStart(startDate) - 1 día`. Si `startDate` es lunes, solo se carga el domingo anterior. Un turno que empieza el domingo y cruza la medianoche pertenece a la semana anterior (`workday` = domingo); sus horas posteriores a la medianoche las paga el periodo nuevo, pero se clasifican sin las horas de lunes a sábado de esa semana.
  - Reproducción: 6 × 8 h de lunes a sábado (2026-11-02 a 11-07) y domingo 20:00 a 02:00. Periodos 10-26..11-08 y 11-09..11-22. A: 44 ord + 8 al 35 %; B: 2 ord nocturnas. Total 46 ord + 8 extra, cuando la semana real es 44 ord + 10 extra. Se pagan 2 h extra nocturnas al 1.15 en lugar de al 1.5525.
  - Impacto: pago de menos al trabajador (Art. 203.1 CT) en toda nómina semanal con turnos nocturnos del domingo (serenos, guardianes) y en reportes que empiezan en lunes. Contradice la promesa del Fix de que no se pierden horas entre periodos.
  - Solución: en `payrollWindow`, `const holidaysFrom = weekStart(addDays(startDate, -1));` y `contextFrom = toInstant(addDays(holidaysFrom, -1), "00:00")`. En `report-queries.ts:317`, `const contextStartDate = addDays(weekStart(addDays(computedRange.from, -1)), -1);` y feriados con `gte: dateToDb(weekStart(addDays(computedRange.from, -1)))`. Test de regresión con estos datos: A + B = 44 ord y 10 al 35 %, de ellas 5 nocturnas.

### Importantes
- **I-1** `src/app/admin/nomina/actions.ts:186,201,420` y `src/lib/domain/payroll-engine.ts:354`. **HOURLY: las horas de feriado trabajadas quedan sin pagar si no se aprueba la propuesta.** Las horas de feriado salen de `regularHours` (correcto para el conteo), pero su pago completo, `holidayPayable` → `hp.total` (2.00 o 2.30), solo existe como novedad `HOLIDAY_OVERTIME` en PROPOSED, y crear o recalcular pasa `holidayHours: 0`. Sin aprobación, el trabajador por hora cobra 0 por esas horas; en la 0.2.2 se pagaban al menos como ordinarias. La Decisión dice que el feriado lleva ×2.00 automático.
  - Solución: para HOURLY, pagar siempre la base `rate × ph.holiday` y dejar en la novedad solo el plus (`hp.surcharge`), como con los asalariados; o que una propuesta de feriado pendiente bloquee el cierre. Test: HOURLY con feriado trabajado y propuesta sin aprobar cobra al menos 1.00 × VHN.
- **I-2** `src/app/admin/nomina/actions.ts:680-682`. `saveAdjustmentAction` usa la `dailyNormalHours` **actual** del colaborador, mientras que horas, base y plus nocturno (`fixedNightAmount`) salen del item ya calculado. Si la jornada se editó después del cálculo, las extra se recalculan con otro VHN y el plus nocturno conserva el anterior.
  - Solución: guardar la jornada usada en el `PayrollItem` (o derivarla de `hourlyRate` y `baseSalary` del item) y usarla aquí; o marcar el item para recálculo completo si no coincide.

### Menores
- **M-1** `README.md:5`: el enlace "Inicio" apunta a `.../CheckIn/Inicio.md`, que no existe. Apuntarlo a `CheckIn.md`. Ya estaba antes de este cambio.
- **M-2** `CheckIn.md:191` (vault): la etiqueta del enlace a QA sigue diciendo "RECHAZADO ronda 1". Actualizarla y enlazar este CR.
- **M-3** ADR 020:1368 nombra este CR `CR - devfix-valor-hora-y-horas-extra-por-semana`. Alinear el nombre.
- **M-4** La migración usa `ADD COLUMN` sin `IF NOT EXISTS`. Aditiva, `NOT NULL DEFAULT`, LF y estándar de Prisma: se acepta. Solo se anota que reaplicarla a mano fallaría.

### Puntos verificados conformes
- **VHN:** `exactHourlyRate` = S / (factor × jornada), `DAY_FACTOR` 23.83, 11.91 y 5.5. Sin redondeo intermedio (`r2` solo en importes finales y en el `hourlyRate` mostrado). Lanza error si la jornada es <= 0.
- **Capas sin doble conteo** (`hours.ts:160-185`): ordinarias = min(restante del día, restante del tope semanal); el resto es extra.
- **Escala de 68 h:** sobre `worked`, el total semanal sin feriados.
- **Nocturna:** `splitSegments` corta a las 00:00, 07:00 y 21:00 locales.
- **Multiplicadores:** 1.15, 1.35, 1.5525, 2.00 y 2.30.
- **Feriados:** fuera de los contadores, fecha por `seg.day` local.
- **Descanso:** `restWindowWork` solo genera alerta (sábado 12:00 a domingo 24:00 locales, sin feriados).
- **Hora local:** límites de periodo, alertas de marcajes pendientes y reporte de horas.
- **Borde de periodo:** sin doble pago; fuera de B-1 no se pierden horas.
- **`roundingMin`:** igual al crear y al recalcular (`employeePeriodHours`).
- **Seguridad:** todas las consultas nuevas filtran por `companyId`.
- **Validación:** zod rechaza < 0.005 tras redondear, máximos 10/60, diaria <= semanal; `employeeJornada` falla ante valores inválidos.
- **Serialización:** ningún `Prisma.Decimal` llega a componentes cliente (`empleados/page.tsx` usa `.toString()`).
- **Versión 0.2.3:** coherente en `package.json`, `package-lock.json`, README del repo y README canónico.

**CAMBIOS REQUERIDOS.** Corregir B-1 con su test de regresión; se recomienda I-1 en la misma ronda. Después, nueva ronda de QA y CR.

## Ronda 2 (2026-11-12)
**Veredicto: CAMBIOS REQUERIDOS** (1 bloqueante, 1 importante, 1 menor).
### Verificación ejecutada
- `npx vitest run`: 130 archivos, 1 985 en verde, 2 omitidos (Flight 0.2.3). `npm run test:flight`: 3 en verde. `tsc --noEmit`: 0 errores. `eslint`: 0 errores, 29 avisos preexistentes.
- Art. 165 CT contrastado con el PDF del dueño.
### Hallazgos de la ronda 1
- B-1 cerrado (`period-hours.ts:28`, `report-queries.ts:318-342`; test qa-r3 R3-1). I-1 cerrado (`payroll-engine.ts:377-379`, `holidayPayable` = recargo). I-2 cerrado (`PayrollItem.dailyNormalHours/workedDays`, `nomina/actions.ts:645-694`). M-1 y M-3 cerrados. M-2 parcial. M-4 aceptado; la migración `20261112030000_salary_daily_item_jornada` también es aditiva.
### Bloqueantes
- **B-2** `hours.ts:166` / `payroll-engine.ts:155`: el feriado no trabajado no se paga a DAILY (ni el salario diario a HOURLY). Viola el Art. 165 CT y la "Regla corregida" de la [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión]]. Solución: `paidHolidayDays` (feriados del periodo y del contrato vigente, no domingo, no trabajados); DAILY base = (workedDays + paidHolidayDays) × S; HOURLY + paidHolidayDays × VHN × jornada; columna aditiva `paidHolidayDays Int @default(0)` en `PayrollItem`; tests: lunes = 1 jornal, domingo = 0, trabajado sin doble base.
### Importantes
- **I-3** `vitest.flight.config.mts:6`: añadir `tests/qa-devfix-023-flight.test.ts` al `include`.
### Menores
- **M-2** CheckIn.md: etiquetas de QA (ronda 3) y CR (ronda 2) actualizadas por el orquestador.
**CAMBIOS REQUERIDOS.** Después: QA ronda 4 (con `migrate deploy` en BD desechable) y CR ronda 3.

## Ronda 3 (2026-11-12)
**Veredicto: APROBADO** (0 bloqueantes, 0 importantes, 2 menores).
### Verificación ejecutada
- `npx vitest run`: 132 archivos y 2 016 tests en verde, 2 omitidos. `npm run test:flight`: 2 archivos y 5 tests en verde. `tsc --noEmit`: 0 errores. `eslint`: 0 errores y 29 avisos preexistentes.
- Art. 163, 164 y 165 CT contrastados con el PDF del dueño.
### Hallazgos de la ronda 2
- **B-2 cerrado.** `paidHolidayDays` (`period-hours.ts`): feriado dentro del periodo y del contrato (inclusive), no domingo, no trabajado; sábado completo. Motor: DAILY = (workedDays + paidHolidayDays) × S; HOURLY suma paidHolidayDays × VHN × jornada; MONTHLY/BIWEEKLY/WEEKLY sin cambio; cumple I-NP-1..7.
- Persistencia al crear, recalcular y `saveAdjustmentAction`; consultas filtradas por `companyId`. Migración `20261112040000_payroll_item_paid_holiday_days` aditiva.
- **I-3 cerrado** (`vitest.flight.config.mts`). Sin regresiones en B-1, I-1 e I-2.
### Riesgo pendiente del dueño (no bloqueante)
- Turno del día anterior que cruza a un feriado: no marca el feriado como trabajado; se paga jornal más recargo (favorable al trabajador). Test r4 "RIESGO".
### Menores
- **M-5** Volante y detalle del periodo: mostrar "N feriado(s) remunerado(s) (Art. 165)" (`payslip-document.tsx:246-248`, `period-detail-view.tsx:407,537`).
- **M-6** HOURLY/DAILY sin marcajes en el periodo (licencia/suspensión) cobran el feriado; favorable (VIII); pendiente para la 3A.
**APROBADO.** Pendiente: decisión del dueño sobre el cruce a un feriado y Recalcular los periodos abiertos ya calculados.

## Ronda 4 (2026-11-12)
**Veredicto: APROBADO** (0 bloqueantes, 2 importantes de criterio legal, 2 menores).
### Verificación ejecutada
- `npx vitest run`: 134 archivos y 2 060 tests en verde, 2 omitidos. `npm run test:flight`: 5 en verde. `tsc --noEmit`: 0 errores. `eslint`: 0 errores y 29 avisos preexistentes.
- Arts. 163-165 y 203-205 CT contrastados con el PDF del dueño. `.env.staging` ignorado por git (`.gitignore:34 .env*`); solo `.env.example` versionado; sin credenciales en el diff.
### Alcance revisado (Fix Rondas 5 y 6)
- Feriado por día calendario (`hours.ts`): `hoursDates` por tramo; el tramo feriado consume la jornada del día de inicio y queda fuera del tope semanal y de la escala de 68 h. `paidHolidayDays` usa `hoursDates`. `holidayNightHours` llega al motor (2.30) sin duplicarse en `nightHours`.
- H5-1: `holidayExcess`; no-HOURLY suma `excess × VHN`; HOURLY ya pagaba la base, sin doble conteo; `saveAdjustmentAction` deriva la base del exceso al centavo. Paridad DAILY/HOURLY/MONTHLY comprobada (3 021.50 y 2 000).
- Bordes: periodo que empieza en feriado con turno previo (A + B = 1 610), salida de feriado, domingo feriado (Art. 163), offset fijo -04:00. Seguridad: consultas por `companyId`. I-NP-1..7 intactos. Sin regresión en B-1, I-1, I-2 ni B-2.
### Importantes (criterio del dueño, no bloquean)
- **I-4** Feriado tocado solo por la cola del turno anterior pierde el jornal del Art. 165 (dom 18:00-lun 02:00 cobra 540 menos que dom 16:00-24:00). Validar con el abogado (A5-1).
- **I-5** Las horas de feriado no cuentan para la escala de 68 h (Art. 203.2) y el exceso de feriado no acumula el 35 % (Art. 203.1). Confirmar con el abogado.
### Menores
- **M-5** Volante sin "N feriado(s) remunerado(s) (Art. 165)". **M-7** Volante DAILY/HOURLY no refleja la base del exceso de feriado ni los feriados remunerados.
**APROBADO.** Nada impide el commit. Pendiente: decisión del dueño sobre I-4 e I-5; Recalcular los periodos abiertos ya calculados.
