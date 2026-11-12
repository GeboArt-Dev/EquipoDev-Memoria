---
tags: [checkin, fix]
---
# Fix - valor hora por jornada y horas extra semanales (v0.2.3)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Decisión rectora (con las dos rondas de aclaraciones del dueño): [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión: valor hora, jornada normal y recargos RD]]. ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] §9.4.2 (H-13, H-14) y §9.4.5 (P-ADR-13, P-ADR-14). Base: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021]] (0.2.2, no revertido: sigue sin descuentos ni multas por tardanza o falta).

## RCA: motor anterior frente a la tabla de la Decisión
| Concepto | Qué multiplicaba antes | Qué debe multiplicar |
|---|---|---|
| Valor hora (VHN) | `salario / 190.64` (23.83 × 8 fijo) y, quincenal, `(S × 2) / 190.64` = factor 11.915; `r2()` antes de multiplicar; 8 h fijas | `S / (factor × horas_jornada)`, factores 23.83, 11.91 y 5.5 en `DAY_FACTOR`, sin redondeo intermedio, jornada del colaborador |
| Nocturna ordinaria | todas las horas nocturnas × VHN × 0.15 | igual: 1.15 (plus 0.15) |
| Extra al 35 % | 1.35 | 1.35 (sin cambio) |
| Extra nocturna al 35 % | 1.35 + 0.15 = 1.50 (el plus nocturno se calculaba aparte sobre la hora base) | 1.35 × 1.15 = **1.5525** (plus 0.2025 sobre la extra) |
| Extra sobre 68 h | 2.00 | 2.00 (sin cambio) |
| Extra nocturna sobre 68 h | 2.00 + 0.15 = 2.15 | 2.00 × 1.15 = **2.30** (plus 0.30) |
| Feriado | `día × h/8 × 100 %` de plus: horas diurnas y nocturnas igual, y las horas del feriado también contaban para el tope de 44 h | 2.00 diurno y **2.30 nocturno**; las horas de feriado no entran en el conteo ordinario/extra; el pagado por hora cobra el pago completo |
| Descanso semanal | sin tratamiento | sin recargo automático (decisión del dueño): alerta a Gestión Humana |
| Corte de las extra | **todo el periodo** como una sola semana (mes de 176 h: 44 ord, 24 al 35 %, 108 al 100 %; debía ser 0 extra) | por semana lunes a domingo local, en dos capas (diaria y semanal) |

## Hallazgos corregidos
- **H-14a (sobrepago grave):** `summarizeWeek` recibía todo el periodo. Ahora `summarizePeriodHours` (`src/lib/domain/hours.ts`) agrupa por semana y la usan nómina (crear y recalcular, vía `src/lib/payroll/period-hours.ts`) y `reports-engine`. Capas (Decisión, 2.ª respuesta): 1) diaria: lo que pasa de `dailyNormalHours` en el día es extra; 2) semanal: las ordinarias acumuladas sobre `weeklyOrdinaryCap` pasan a extra; 3) la escala de 68 h se mide con el total trabajado acumulado de la semana. Una hora es extra por una capa o por la otra, nunca por las dos. Tiempo parcial confirmado: el extra empieza en el tope pactado.
- **H-14b:** el periodo se acota a medianoche local de Santo Domingo (`localRange`, `payrollWindow`), no a medianoche UTC. `getPeriodAlerts` (marcajes pendientes) tenía el mismo defecto y se corrigió. Marcaje de las 21:00 AST del día anterior: fuera; de las 22:00 AST del último día: dentro.
- **H-14c:** la fecha del feriado y la semana salen de la hora local (`localDate`), no de `toISOString()`. Un turno 20:00-22:00 locales del feriado es de feriado.
- **H-14d:** el recálculo usaba `roundingMin = 0` y la creación `company.roundingMin`. Ambos pasan por `employeePeriodHours` con el valor de la empresa. Nota (I-NP-7): `roundTo` redondea al múltiplo más cercano, simétrico; no se cambió y la auditoría A-6 debe revisar si favorece o perjudica en cada caso.
- **H-13a/b/c/d/e:** `DAY_FACTOR` único (23.83, 11.91, 5.5) en `rd-rules.ts`; VHN exacto (`exactHourlyRate`) y redondeo solo en el importe final (`calculateHourlyRate` y `calculateDailySalary` redondean solo para mostrar o guardar); jornada por colaborador; `hourlyRate` duplicado eliminado de `payroll.ts`; los comentarios ya citan el Reglamento 258-93 Art. 34 (no el "Art. 138"; el fixture congelado `tests/fixtures/payroll-engine.baseline-pre-022.ts` conserva el texto original por ser línea base histórica). Ejemplo Q8 12: quincena de RD$ 15 000 da día 1 259.45 y hora 157.43; 10 h extra al 35 % = RD$ 2 125.31.

## Decisión de borde de semana (a confirmar por el dueño)
Una semana lunes-domingo que cruza el inicio o el fin del periodo se calcula **entera** con las horas de fuera como contexto (se cargan marcajes desde el día previo al lunes de la semana de inicio hasta el día siguiente al fin) y solo se pagan las horas dentro del periodo. Así el contador de 44 y 68 h es el de la semana real, no se paga dos veces ni se pierde nada entre dos periodos. Alternativa descartada: partir la semana y contar cada parte sola (subpaga extras a quien trabaja a caballo de dos periodos). Un turno que cruza medianoche es de la jornada del día en que empezó (un solo día para la capa diaria), pero el feriado se decide por el día calendario de cada tramo.

## Datos por colaborador y migración
- `Employee.dailyNormalHours` Decimal(4,2) default 8 y `Employee.weeklyOrdinaryCap` Decimal(5,2) default 44. Validación zod: diaria > 0 y <= 10; semanal > 0 y <= 60 (vacío = por defecto); la diaria no puede superar la semanal. Alta y edición en `employee-form.tsx` (también en el modal de la Etapa 2), auditoría y tests.
- Migración aditiva `prisma/migrations/20261112014256_employee_jornada_normal` (dos `ADD COLUMN ... NOT NULL DEFAULT`). Creada con `prisma migrate dev` contra una BD local temporal (`checkin_tmp_023`, ya borrada); `migrate diff` contra el schema: vacío. No se tocó la BD de `.env`.
- **Ubicación:** en el 0.2.3 vive en `Employee`. `EmploymentContract` aún no existe; M1 de la 3A (ADR 020) los migrará a `EmploymentContract` y los retirará de `Employee`.

## Descanso semanal (Art. 163 y 164): alerta, no pago
El modelo no guarda el día de descanso del colaborador. `getPeriodAlerts` devuelve `restDayWork`: colaboradores con horas entre el sábado 12:00 y el domingo 24:00 (hora local, `restWindowWork`) que no sean feriado; la vista del periodo las lista. Esas horas se pagan como ordinarias o extra por las capas; el ×2.00 solo se aplica a feriados. Pendiente 3A: día de descanso por contrato y la elección del trabajador (pago con 100 % o descanso compensatorio).

## Interpretaciones marcadas
- Exceso diario y tiempo parcial: resueltos por el dueño (2.ª respuesta); ya no están "a validar". Comentario en `summarizePeriodHours` y tests de 12 h con 40 h semanales (4 h extra) y de cap 22.
- Pendiente (no modelado): jornada corrida pactada (Art. 157) y distribución autorizada por Trabajo (Art. 162): campo por contrato en la 3A.
- `saveAdjustmentAction` reevalúa con las horas ya guardadas del item; como no se guarda el desglose nocturno por tramo, conserva `nightAmount` (`fixedNightAmount`) y usa la jornada actual del colaborador.

## Tests
- Antes (0.2.2): 121 archivos y 1 841 tests en verde, más 3 de flight.
- Después: 124 archivos y 1 905 tests en verde, más 3 de flight. `tsc --noEmit` sin errores; `eslint` 0 errores y 29 avisos preexistentes.
- Nuevos: `src/lib/domain/overtime-weekly.test.ts` (39), `src/app/admin/nomina/devfix-023.test.ts` (8), `src/app/admin/empleados/jornada.test.tsx` (17).
- Actualizados por cambio de regla (no regresión): BIWEEKLY en `payroll-engine.test.ts` (11.91), reportes de horas (feriado fuera del conteo y exceso diario), `tests/qa-devfix-022-qa.test.tsx` C2 (tolerancia de centavos frente al motor previo por el Art. 34), mocks de `holiday`, `company` y `punch` en los tests de 0.2.2.
