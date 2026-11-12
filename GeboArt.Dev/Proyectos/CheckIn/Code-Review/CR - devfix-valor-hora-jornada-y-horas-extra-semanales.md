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
