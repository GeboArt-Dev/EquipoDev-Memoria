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

## Ronda 4 (tras CR ronda 2: B-2 e I-3)

### B-2 (bloqueante): feriado no trabajado remunerado, Art. 165 CT
- Fuente: PDF del Código de Trabajo del dueño, Art. 165: "Los días declarados no laborables por la Constitución o las leyes, son de descanso remunerado para el trabajador, salvo que coincidan con el día de descanso semanal."
- `paidHolidayDays` (`src/lib/payroll/period-hours.ts`): feriados con fecha dentro de [inicio, fin] del periodo y de [hireDate, contractEndDate] (ambos inclusive), no domingo (descanso supletorio, Art. 163) y sin turno iniciado ese día (`PeriodHours.workedDates`, nuevo). Sábado cuenta completo (principio VIII). `employeePeriodHours` lo devuelve junto con las horas.
- Motor: DAILY base = (workedDays + paidHolidayDays) × S (`calculateBasePeriodAmount`, parámetro nuevo); HOURLY `regularAmount += paidHolidayDays × VHN × jornada`. Feriado trabajado: ya está en workedDays (un jornal) y el recargo va por la novedad; no hay base doble. MONTHLY, BIWEEKLY y WEEKLY sin cambio.
- Persistencia: `PayrollItem.paidHolidayDays Int @default(0)`, migración aditiva nueva `20261112040000_payroll_item_paid_holiday_days` (solo `ADD COLUMN`; no se editaron las anteriores; NO aplicada a ninguna BD, solo `prisma generate`). Se guarda al crear, recalcular y en `saveAdjustmentAction` (que lo conserva del item). El select de colaboradores incluye `hireDate` y `contractEndDate`. Volante y detalle de periodo muestran workedDays + paidHolidayDays.
- Respeta I-NP-1..7: solo suma pago; no hay descuentos ni penalizaciones.
- Tests: `src/lib/payroll/paid-holiday-days.test.ts` (lunes = 1 jornal; domingo = 0; sábado = 1; trabajado = jornal + recargo sin doble base; HOURLY con jornadas de 8 y 6 h; MONTHLY sin cambio; alta y baja el mismo día del feriado y fuera de contrato; feriados fuera del periodo; alta a mitad de periodo de extremo a extremo). `tests/qa-devfix-022-qa.test.tsx` C2 excluye también `paidHolidayDays`.
- Riesgo: un turno que empieza el día anterior y cruza a un feriado no marca el feriado como trabajado, y se paga el jornal del feriado además del recargo de sus horas; criterio favorable al trabajador, a confirmar con el dueño. Los periodos ya calculados no se recalculan solos: hay que usar Recalcular.

### I-3
- `vitest.flight.config.mts` incluye `tests/qa-devfix-023-flight.test.ts`.

### Resultados
- `npx vitest run`: 131 archivos, 1 998 tests en verde, 2 omitidos. `npm run test:flight`: 2 archivos, 5 tests en verde. `tsc --noEmit`: sin errores. `eslint`: 0 errores, 29 avisos preexistentes.

## Ronda 5: turno nocturno que cruza a o desde un feriado (decisión del dueño, 2026-11-12)
Cierra el riesgo pendiente del CR ronda 3 y del test r4 "RIESGO". Fuente legal contrastada con el PDF del Código de Trabajo: Art. 205 ("día declarado legalmente no laborable", salario aumentado 100 %), Art. 204 (nocturna +15 %), Art. 203 (extra 35 % hasta 68 h y 100 % después) y Art. 165 (feriado remunerado salvo descanso semanal).

### Regla
- El feriado se cuenta por **día calendario civil exacto** (00:00 a 23:59, America/Santo_Domingo, `rd-time.ts`), por tramos de horas. Solo las horas dentro del día feriado llevan 2.00 (nocturnas 2.30 = 2.00 × 1.15); las horas fuera son día ordinario.
- El **límite diario de 8 h** (jornada normal) sigue imputándose a la **fecha de inicio** del turno.
- Un día feriado con horas trabajadas dentro de él **cuenta como trabajado**: no genera `paidHolidayDays` (sin doble base). Sin horas dentro y sin ser domingo, sigue generando `paidHolidayDays` (Art. 165).
- No se paga el jornal completo con recargo por tocar el feriado: el recargo es solo por las horas dentro del feriado. I-NP-1..7 intactos (solo suma).

### Cambios
- `src/lib/domain/hours.ts`: `PeriodHours.hoursDates` (días calendario con horas dentro de la ventana, por tramo). Las horas del tramo feriado ahora consumen la jornada diaria de la fecha de inicio (`byDay`), de modo que lo que excede las 8 h del turno sigue siendo extra aunque parte del turno sea feriado. El conteo semanal y la escala de 68 h siguen excluyendo las horas de feriado (sin cambio).
- `src/lib/payroll/period-hours.ts`: `paidHolidayDays` usa `hoursDates` (antes `workedDates`, que es el día de inicio). `payrollHoursInput` entrega `holidayNightHours`.
- `src/lib/domain/payroll-engine.ts`: `holidayNightHours` opcional; el recargo propuesto por el motor ya distingue 2.30 nocturno (antes solo lo hacía la acción de crear periodo).
- Sin migración. `workedDays`/`workedDates` no cambian (día de inicio).

### Cómo queda el jornal
| Caso | DAILY (S = 1 000, VHN 125) | HOURLY (125/h) |
|---|---|---|
| Víspera dom 22:00 a lun 06:00, lunes feriado | 1 jornal (domingo, día de inicio) + plus nocturno 2 h (37.50) + recargo feriado nocturno 6 h × 125 × 1.30 (975); el lunes no paga jornal adicional | 8 h a la base (1 000) + 37.50 + 975 |
| Feriado a siguiente: lun feriado 22:00 a mar 06:00 | 1 jornal (lunes) + plus nocturno 6 h (112.50) + recargo 2 h × 125 × 1.30 (325); martes sin jornal adicional | 8 h a la base + 112.50 + 325 |
| Turno completo dentro del feriado | 1 jornal + recargo 1.00 × VHN por hora | horas a la base + recargo |
| Turno que no toca el feriado | feriado remunerado: 1 jornal adicional (Art. 165) | VHN × jornada adicional |

### Ambigüedades residuales para el dueño
1. DAILY paga un solo jornal por turno, el del día de inicio. En la víspera, el lunes feriado queda cubierto por el jornal del domingo y solo recibe recargo; si el dueño prefiere un jornal por cada día calendario tocado, hay que cambiar `workedDays`.
2. Si el periodo empieza en el feriado y el turno empezó en el periodo anterior, el jornal lo paga el periodo anterior y este solo paga el recargo.
3. Las horas del tramo feriado consumen la jornada diaria del día de inicio (turno de 16 h con 10 h de feriado: las 6 h posteriores son extra al 35 %). Es el criterio literal "límite por fecha de inicio" y favorable al trabajador; si el dueño prefiere que el feriado no consuma jornada, se retira una línea.
4. El tramo feriado paga 2.00 y no escala a extra por sí mismo (decisión previa: el feriado no entra en el conteo ordinario/extra).

### Tests
- Nuevo `src/lib/domain/holiday-crossing.test.ts` (14): víspera, feriado a siguiente, turno dentro, turno que no toca el feriado, feriado tocado solo por la salida, límite de 8 h por fecha de inicio, DAILY y HOURLY con importes a mano, I-NP.
- Actualizados: `tests/qa-devfix-023-r4.test.ts` ("RIESGO" -> criterio nuevo) y `src/lib/payroll/paid-holiday-days.test.ts` (parámetro `hoursDates`).
- Resultados: `npx vitest run` 133 archivos y 2 030 tests en verde (2 omitidos); `npm run test:flight` 5 en verde; `tsc --noEmit` sin errores; `eslint` 0 errores y 29 avisos preexistentes.

### Entorno staging (`.env.staging`)
Opción A del dueño: `.env.staging` apunta a la BD local `checkin_staging` (Postgres 16, localhost:5432) con `DATABASE_URL` y `DIRECT_URL` iguales; usuario y clave tomados del `.env` de desarrollo sin copiarlos a ningún documento; sin referencias a Supabase. `.env*` está en `.gitignore` (solo `.env.example` se versiona). No se ejecutó nada contra ninguna BD; las migraciones `20261112030000` y `20261112040000` siguen sin aplicar a `checkin_staging`.

## Ronda 6: H5-1, horas de feriado fuera de la jornada (pago a menos pre-existente)
Fuente legal contrastada (PDF del dueño): Art. 203 (extra 35 % / 100 %), Art. 204 (nocturna +15 %), Art. 205 (día no laborable: salario aumentado 100 %) y Art. 165 (feriado remunerado). Una hora trabajada siempre cobra su salario (base) y el aumento correspondiente; no existe hora trabajada que cobre solo el aumento.

### Causa
En `summarizePeriodHours` las horas del tramo feriado consumen la jornada de la fecha de inicio (Ronda 5, ambigüedad 3), pero lo que excede esa jornada no era ordinario ni extra. DAILY y asalariados cubren con la base solo `dailyNormalHours`, así que esas horas cobraban solo el recargo (1.00/1.30); HOURLY ya las pagaba a la base (`holidayHours × VHN`).

### Cambio
- `src/lib/domain/hours.ts`: `PeriodHours.holidayExcess` = horas de feriado por encima de lo que queda de la jornada del día de inicio (dentro de la ventana). No cambia las demás horas ni la regla de 8 h por fecha de inicio.
- `src/lib/domain/payroll-engine.ts`: `holidayExcessHours` y `fixedHolidayExcessAmount`; para no-HOURLY, `regularAmount += holidayExcessHours × VHN` (exacto). HOURLY no cambia (ya cobra todas las horas de feriado a la base: sin doble conteo). El recargo sigue por la novedad (1.00 / 1.30).
- `src/lib/payroll/period-hours.ts`: `payrollHoursInput` entrega `holidayExcessHours`.
- `src/app/admin/nomina/actions.ts`: `saveAdjustmentAction` no tiene columna con las horas; deriva la base del exceso como `regularAmount guardado - base del periodo` y la pasa como `fixedHolidayExcessAmount`. Sin migración.
- Reportes de horas: sin cambio (muestran recargos; la base del exceso no es recargo).

### Montos
| Caso | Antes | Ahora |
|---|---|---|
| lun feriado 14:00 a mar 06:00 (16 h), DAILY 800 | 2 821.50 | **3 021.50** (= HOURLY 100) |
| mismo turno, HOURLY 100 | 3 021.50 | 3 021.50 |
| mismo turno, MONTHLY 23 830 (VHN 125) | base + extra... sin las 2 h | base + 2 × 125 = +250 |
| feriado 08:00-18:00 (10 h), DAILY 800 | 1 800 | **2 000** (= HOURLY) |
Turnos dentro de la jornada (víspera, salida, 8 h en feriado): sin cambio. I-NP-1..7 intactos (solo suma; sin descuentos). Los periodos ya calculados no cambian hasta Recalcular.

### Tests
- `tests/qa-devfix-023-r5.test.ts` R5-4: H5-1 actualizado a 3 021.50 y casos nuevos (paridad DAILY/HOURLY/MONTHLY, 10 h en feriado, sin exceso dentro de jornada, base fija). `src/app/admin/nomina/devfix-023.test.ts`: `saveAdjustmentAction` conserva la base del exceso.
- `npx vitest run` 134 archivos y 2 060 tests en verde (2 omitidos); `npm run test:flight` 5 en verde; `tsc --noEmit` sin errores; `eslint` 0 errores y 29 avisos preexistentes.
