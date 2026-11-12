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

## Ronda 2 (tras RECHAZO de QA: B-1, media)
- **B-1:** `jornadaField` (`src/lib/admin/validation.ts`) validaba `.gt(0)` antes de redondear a 2 decimales, así que "0.004" pasaba y se guardaba 0 en `dailyNormalHours` y `weeklyOrdinaryCap`. Se añadió `.refine(n => n > 0)` después del `transform`. La comparación diaria <= semanal de `saveEmployeeAction` ya usaba los valores redondeados (`parsed.data`), sin cambio.
- **`employeeJornada`** (`src/lib/payroll/period-hours.ts`): ya no oculta un 0 guardado. El fallback 8/44 aplica solo si el dato falta (undefined/null); un valor 0, negativo o no numérico lanza un error explícito para no calcular nómina con una jornada falsa.
- Test nuevo: `src/lib/admin/jornada-validation.test.ts` (5 tests: control de base válida, rechazo de 0.004 en ambos campos, 0.005 -> 0.01, vacío -> 44, `employeeJornada` con 0 y con dato ausente). `tests/qa-devfix-023.test.ts` (C7) sin modificar y en verde.
- Resultados: `npm test` 126 archivos / 1 940 tests en verde; `npm run test:flight` 3 en verde; `tsc --noEmit` sin errores; `eslint` 0 errores y 29 avisos preexistentes.

## Ronda 3 (tras CAMBIOS REQUERIDOS del CR: B-1, I-1, I-2, M-1 y modalidad DAILY decidida por el dueño)
Notas relacionadas: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-valor-hora-jornada-y-horas-extra-semanales|CR 0.2.3]] · Decisión, 3.ª respuesta: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión]].

### B-1 (bloqueante): contexto semanal en periodos que empiezan en lunes
- `payrollWindow` (`src/lib/payroll/period-hours.ts`): `holidaysFrom = weekStart(addDays(startDate, -1))` y `contextFrom` = día previo a ese lunes. Un periodo que empieza en lunes carga la semana completa del domingo anterior (marcajes y feriados). Si empieza en otro día, el resultado no cambia.
- `report-queries.ts`: `contextWeekStart = weekStart(addDays(from, -1))`; marcajes desde el día previo a ese lunes y feriados desde ese lunes.
- Test de regresión (datos del CR): 6 × 8 h de lunes a sábado (2026-11-02 a 11-07) y domingo 20:00-02:00; periodos 10-26..11-08 y 11-09..11-22. A: 44 ord + 8 al 35 % (3 nocturnas); B: 2 al 35 % nocturnas. A + B = 44 ord y 10 al 35 %, 5 nocturnas. Variante con feriado el lunes 11-02: el feriado de la semana previa también se carga (A + B = 44 ord y 2 extra). Reporte: `src/lib/reports/report-queries-boundary.test.ts` verifica el `where` de marcajes y feriados y que el rango B da 0 ord y 2 extra.

### I-1: HOURLY y feriado
- `evaluatePayrollItem`: para HOURLY, `regularAmount = (regularHours + holidayHours) × VHN`; la base 1.00 de las horas de feriado se paga siempre. `holidayPayable` devuelve siempre `hp.surcharge` (HOURLY ya no recibe `total`), así que la novedad propuesta lleva solo el recargo, igual que con los asalariados. `payrollHoursInput` entrega ahora `holidayHours` (antes se forzaba 0) y crear/recalcular ya no lo anulan; al crear se pasa `approvedHolidayAmount: 0` para que el recargo solo entre al aprobar la novedad.
- Efecto en datos: el item guarda `holidayHours` reales (antes 0). El reporte de horas muestra el feriado de HOURLY como recargo, no como pago completo.
- Tests: HOURLY con 8 h de feriado sin aprobar cobra 1 600 (1.00 × 200 × 8); con la novedad aprobada (recargo 1 600), 3 200 (2.00). Recalcular HOURLY con propuesta pendiente: `regularAmount` 1 600 y `holidayAmount` 0.

### I-2: jornada en `saveAdjustmentAction`
- Decisión: **guardar en `PayrollItem`** (columnas aditivas `dailyNormalHours` Decimal(4,2) default 8 y `workedDays` Int default 0), no derivarla. Derivarla de `hourlyRate` y `baseSalary` no es fiable: `hourlyRate` está redondeado a centavos (la jornada saldría con error) y no sirve para HOURLY; además DAILY necesita los días laborados, que no se pueden reconstruir. Guardar es simple, exacto y deja trazabilidad del cálculo.
- `saveAdjustmentAction` usa `dailyNormalHours`, `workedDays` y `holidayHours` del item existente; solo si el item aún no existe usa la jornada actual del colaborador. `EvaluatedPayrollItem` expone los dos campos y se persisten al crear, recalcular y guardar novedades; `getPayslip` convierte `dailyNormalHours` con `Number` (no llega Decimal a cliente).
- Test: item calculado con 6 h y colaborador editado a 10 h: el VHN y la extra siguen con 6 h (hourlyRate 209.82) y se conserva `nightAmount`.

### M-1
- `README.md` línea 5: el enlace "Inicio" apunta a `.../CheckIn/CheckIn.md`.

### Modalidad DAILY (decisión del dueño, 3.ª respuesta)
- **Modelo:** `SalaryType.DAILY`. Migración aditiva `prisma/migrations/20261112030000_salary_daily_item_jornada`: `ALTER TYPE "SalaryType" ADD VALUE IF NOT EXISTS 'DAILY'` y dos `ADD COLUMN ... NOT NULL DEFAULT` en `PayrollItem`. Sin cambios destructivos.
- **Motor:** `DAY_FACTOR.DAILY = 1` (salario diario = S; VHN = S / H_jornada) en `exactDailySalary`, `exactHourlyRate`, `calculateHourlyRate` y `calculateDailySalary`. `calculateBasePeriodAmount(..., workedDays)`: DAILY = `r2(S × días laborados)`, independiente de la frecuencia del periodo. Extra, nocturnas y feriado usan el VHN de S / H_jornada.
- **Días laborados (criterio PENDIENTE DE CONFIRMAR con el dueño):** el modelo no guarda asistencia por día ni turno pactado por contrato en el periodo, así que se cuenta con los marcajes aprobados: `PeriodHours.workedDays` = días locales distintos en que **empezó** un turno dentro del periodo, feriados incluidos. Un turno que cruza la medianoche cuenta una vez (día de inicio) y no se repite en el periodo siguiente; los días de contexto no cuentan. Consecuencias a validar: un día con pocas horas paga el jornal completo; un día sin marcaje no se paga aunque hubiera turno programado; el feriado no trabajado no se paga (no se inventó ninguna regla legal sobre feriados o descansos no laborados del jornalero). El feriado trabajado paga el jornal y el recargo (+1.00 diurno o +1.30 nocturno) por la novedad.
- **Integración (tsc y grep sin omisiones):** `SalaryType` del motor, zod `employeeSchema.salaryType`, `SalaryTypeOption` y `SALARY_TYPE_LABEL` del formulario con la opción "Diario (jornal)" (alta, edición y modal), `SALARY_TYPE_LABEL` compartido del motor, volante (`payslip-document.tsx`: modalidad junto al salario y "N días × S" en el ordinario), detalle del periodo (`period-detail-view.tsx`: días y "por día"), lista de items (`workedDays`), reporte de costos (`PayrollCostItemRow.salaryType`) y CSV de costos (columna nueva "Modalidad de Pago" tras "Estado"). El reporte de horas recibe DAILY por el motor. No hay otros `switch` ni mapas sobre `SalaryType` (verificado con `tsc --noEmit` y grep de `SalaryType|HOURLY|DAY_FACTOR`).
- Tests nuevos (`src/lib/payroll/period-boundary-daily.test.ts`, `devfix-023.test.ts`, `jornada-validation.test.ts`, `employee-form.test.tsx`): VHN con jornada de 8, 6 y 10 h y jornada 0 como error; base por días (11 × 1 200 = 13 200, independiente de la frecuencia); extra al 35 % y 100 %; item completo (base 14 400, extra 810, plus nocturno 60.75); conteo de días (mismo día una vez, cruce de medianoche, feriado); crear periodo DAILY con jornada de 6 h; saveAdjustment conserva base y jornada; zod acepta DAILY.

### Migraciones: validación en BD temporal
- BD temporales `checkin_tmp_r3` y `checkin_tmp_r3_shadow` en el Postgres local, creadas desde cero y borradas al terminar (0 restantes). No se tocaron `checkin` ni `checkin_staging`.
- `migrate deploy` desde cero aplica todas las migraciones, incluidas `20261112014256_employee_jornada_normal` y `20261112030000_salary_daily_item_jornada`; la segunda ejecución no tiene pendientes.
- `migrate diff --from-url <BD temporal> --to-schema-datamodel prisma/schema.prisma --exit-code`: sin diferencias. `migrate diff --from-migrations ... --shadow-database-url`: sin diferencias. El enum queda con MONTHLY, HOURLY, BIWEEKLY, WEEKLY y DAILY, y las columnas nuevas con default 8 y 0.

### Resultados
- `npm test`: 128 archivos y 1 957 tests en verde (Vitest) más 3 de flight en verde.
- `npx tsc --noEmit`: sin errores. `npx eslint`: 0 errores y 29 avisos preexistentes.
- Tests existentes ajustados por la estructura nueva (no regresión): `tests/qa-devfix-022-qa.test.tsx` C2 verifica y excluye `dailyNormalHours` y `workedDays` del item; `overtime-weekly.test.ts` (DAY_FACTOR con DAILY y feriado de HOURLY como recargo); `actions.test.ts` y `devfix-023.test.ts` (items con jornada guardada; feriado con `holidayHours` reales).
- Pendiente: nueva ronda de QA y CR; confirmar con el dueño el criterio de días laborados de DAILY.
