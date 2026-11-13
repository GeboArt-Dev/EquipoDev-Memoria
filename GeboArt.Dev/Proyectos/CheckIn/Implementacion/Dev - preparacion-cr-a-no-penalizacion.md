---
tipo: implementacion
proyecto: CheckIn
etapa: 3A
fecha: 2026-11-12
tags: [checkin, dev, etapa-3a, no-penalizacion]
---
# Preparación de CR-A: comprobaciones de no penalización y datos de salud

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Nota Dev: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Dev - etapa-3a-backend|Dev 3A backend]] · ADR 020 §7.1.
Lista de rutas de código para que el `code-reviewer` ejecute la auditoría A-1 a A-10. Evidencia automática: `tests/qa-3a-architecture.test.ts` y `src/lib/domain/payroll/proration.test.ts`.

| # | Comprobación | Dónde mirar | Evidencia |
|---|---|---|---|
| A-1 | Sin cálculo de montos por tardanza, salida temprana o falta | `src/lib/domain/payroll-engine.ts` (`evaluatePayrollItem`: sin término de asistencia), `src/app/admin/nomina/actions.ts`, `src/lib/payroll/payroll-queries.ts`, `src/lib/domain/reports-engine.ts` (minutos solo informativos) | test de arquitectura: 0 apariciones de LATE_DEDUCTION / lateDeduction / minuteRate en `src/` y el schema; migración M1 `20261113000000_e3a_columns` |
| A-2 | Sin multiplicadores, porcentajes ni montos fijos ligados a asistencia | `src/lib/domain/rd-rules.ts` (`PAY_MULTIPLIER` es solo de horas extra, nocturnas y feriados trabajados), `src/lib/domain/payroll/proration.ts` | revisión manual |
| A-3 | La fórmula de prorrateo solo suma; omisión de marcaje no reduce el peso | `src/lib/domain/payroll/proration.ts` (`ordinaryDayWeights`: día programado pesa lo programado con o sin marcajes), `employee-service.ts` | Q8 1b, 1c y 11 en `proration.test.ts` |
| A-4 | Ninguna Novedad ni cambio de estado sin actor humano | CHECK `TerminationNovedad_actor_chk` (M2), `src/lib/employment/tx.ts` (`createdById: actor.userId`), `reconcile.ts` (solo lee periodos cerrados por una Novedad) | test de arquitectura; integración `tx.integration.test.ts` |
| A-5 | Ajustes manuales no se prellenan con asistencia ni avisos | `src/app/admin/nomina/actions.ts` (`proposedAdjustments` solo HOLIDAY_OVERTIME), `attendance-warnings.ts` (sin importes) | revisión de UI al llegar F11 |
| A-6 | Redondeo de marcajes no perjudica y es igual al crear y recalcular | `src/lib/domain/hours.ts` (`roundDown`/`roundUp`, `ceilHours2` hacia arriba), `src/lib/payroll/period-hours.ts` (misma ruta al crear y recalcular) | `hours-ceil.test.ts`, `rounding-favorable.test.ts` |
| A-7 | Datos de salud solo para HEALTH_AUTHORIZED; concesión auditada | `src/lib/domain/termination/visibility.ts` (`projectNovedadForRole`, `isHealthAuthorizedUser`), `src/lib/employment/queries.ts` (todas las salidas la usan), `sensitive-details.ts`, `src/lib/auth/health-access.ts`, audit `RESTRICTED_HEALTH` | `termination.test.ts` (matriz de roles), `employment-surface.test.ts` (CSV), integración (cifrado) |
| A-8 | Tardanzas solo en minutos en reportes de asistencia | `src/lib/domain/reports-engine.ts` (`lateMinutesGross/Net`), nómina sin columna de tardanza | revisión de UI |
| A-9 | Primacía de la realidad: asalariado cobra nominal con aviso; HOURLY con aviso y confirmación | `employee-service.ts`, `closePayrollPeriodAction` (`acknowledgeAttendanceWarnings` + `warningsNote`) | Q8 10 y 11 |
| A-10 | Valor hora y día con Art. 34 en una sola constante | `src/lib/domain/rd-rules.ts` (`DAY_FACTOR`), `payroll-engine.ts` | Q8 12 |

Hallazgos abiertos para el revisor: `PayrollAdjustment.minutes` y `ratePerMinute` siguen como columnas sin uso activo (decisión del dueño: sin DROP); cualquier lector nuevo de esas columnas debe rechazarse.
