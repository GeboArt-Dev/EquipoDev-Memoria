---
tags: [checkin, qa]
---
# QA - devfix-eliminar-descuentos-tardanza-y-hallazgos-cr-021 (v0.2.2)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021]]. CR origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-kiosco-dispositivo-y-nomina-bajas]]. QA previo: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-kiosco-dispositivo-y-nomina-bajas]].

Tests nuevos (QA): `tests/qa-devfix-022-qa.test.tsx` (37 tests; rutas reales, JWT real firmado, scrypt real, render de componentes) y `tests/fixtures/payroll-engine.baseline-pre-022.ts` (motor de HEAD congelado, solo para regresión de importes).

## Ejecución
- Suite completa: 119 archivos, 1822 tests, todo en verde (dev: 118/1785; +1 archivo, +37 QA). Uno de los 37 es `it.fails` que documenta el hallazgo B1 (pasa mientras el defecto exista; se pone rojo al corregirlo y entonces se cambia a `it`).
- `tsc --noEmit`: 0 errores. `eslint .`: 0 errores, 29 warnings (igual a la base).

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| C1 Motor con `approvedLateDeduction` undefined y `lateMinutes` 240: lateDeduction 0, neto = neto sin tardanza | C1 motor (x3, incl. valor legado 999 forzado) | OK |
| C1 HOURLY con tardanza: solo horas trabajadas | C1 motor HOURLY | OK |
| C1 Búsqueda en src/: sin `calculateLateDeduction`, `calculateMinuteRate`, `approvedLateDeduction`; `LATE_DEDUCTION` solo en lectura legada | C1 estática (x3) | OK |
| C1 Crear periodo con tardanza de 90 min: 0 propuestas, lateDeduction 0 | C1 crear | OK |
| C1 Recalcular con LATE_DEDUCTION PROPOSED y APPROVED legados: monto 0, neto y deducciones iguales a un caso sin legado, sin propuestas nuevas | C1 recalcular | OK |
| C1 No se puede crear LATE_DEDUCTION nuevo | C1 saveAdjustmentAction rechaza | OK |
| C1 UI: sin Aplicar/Condonar/Guardar/radio ni montos; selector sin tardanza; desglose sin línea de deducción | C1 UI (x3) | OK |
| C1 Cierre bloqueado con `lateDeduction > 0` almacenado | C1 cierre | OK |
| C1 CLOSED se muestra con valores almacenados (777 se conserva; sin consultar empleados, marcajes ni upsert) | C1 cierre/CLOSED | OK |
| C1 Volante sin tarifa por minuto ni línea "Tardanza aprobada" cuando el descuento es 0 | C1 UI HALLAZGO (it.fails) | FALLA (B1) |
| C2 Sin tardanzas: item completo idéntico (toEqual) al motor previo; 7 combinaciones MONTHLY/BIWEEKLY/WEEKLY/HOURLY con extras, nocturnas, feriado y otras | C2 sin tardanzas (x7) | OK |
| C2 Con tardanzas: bruto, AFP, SFS, ISR y otras deducciones idénticos; neto = previo + descuento eliminado | C2 con tardanza (x7) | OK |
| I-1 Badge: CLOSED no; DRAFT, IN_REVIEW, REOPENED sí (query + render de `PeriodDetailView`; cierra el hallazgo B del QA 0.2.1) | C3 (x4) | OK |
| I-2 deactivate con clave válida revoca solo el Device de la sesión con `{id, companyId, branchId, type KIOSK}`; orden revocar -> destruir cookie | C4 clave válida | OK |
| I-2 Clave inválida: 401, sin revocar, sin destruir sesión | C4 clave inválida | OK |
| I-2 e2e: JWT real del Device revocado reinyectado -> punch 401 `KIOSK_DEVICE_REVOKED`, sin marcaje; otro terminal de la sucursal sigue activo | C4 e2e | OK |
| M-1 Inexistente y sin pinHash ejecutan `verifySecret` (12/12) con el mismo hash ficticio | C5 | OK |
| M-1 Timing | C5 | OK (ver abajo) |
| H-4, H-5, H-6 de 0.2.1 sin regresión | `qa-devfix-021.test.ts` (11) + `qa-kiosk-api`, `qa-devices-api` | OK |

## Timing M-1 (mediana de 12 llamadas reales con scrypt)
| Caso | 0.2.1 | 0.2.2 |
|---|---|---|
| Código inexistente | ~0,2 ms | 38,4 ms |
| Empleado sin pinHash | (sin medir) | 37,3 ms |
| PIN incorrecto (hash real) | ~37 ms | 36,6 ms |

Diferencia entre ramas menor de 2 ms: el canal de enumeración por tiempo queda cerrado. El rate limit de 3 intentos/60 s se mantiene.

## Clasificación de la búsqueda exhaustiva (late, tardanza, penal, multa, descuento, deduction, minuteRate, sanción)
- **Legítimas:** TSS (`TssDeductions`, AFP/SFS), ISR, `otherDeductions` (préstamos, adelantos, otras autorizadas), `totalDeductions`/`deductionsTotal` (suma de las anteriores), `lateToleranceMin` (configuración de asistencia), `lateMinutes()` en `hours.ts` y `shifts.ts` (estado del turno y reportes), `reports-engine` y `attendance-view` (minutos informativos, sin monto), `payroll-dashboard` (KPI bruto - neto), HOURLY (paga horas trabajadas), exportes con columna "Tardanza Descuento"/`lateDeduction` (valor almacenado; en nóminas nuevas es 0).
- **Legado de solo lectura (aceptable):** `lateDeduction` almacenado en items CLOSED y abiertos sin recalcular; `LATE_DEDUCTION` legado (solo minutos informativos); línea de desglose con `lateDeduction > 0`.
- **Penalización o rastro de ella:** `payslip-document.tsx` 101 y 363-372 (B1). Ninguna otra coincidencia calcula, propone, aplica ni suma montos por tardanza o falta.

## Bugs
**B1 (Media, incumple el criterio 1 del dueño): el volante calcula y muestra una tarifa por minuto de tardanza.**
- Ubicación: `src/components/payroll/payslip-document.tsx` línea 101 (`const minuteRate = item.hourlyRate / 60`) y líneas 363-372.
- Pasos: calcular una nómina con un colaborador con 90 min de tardanza (lateDeduction = 0) y abrir su volante (`/admin/nomina/[id]/volante/...`).
- Esperado: sin referencia a tarifa por minuto ni línea de tardanza como deducción (el sistema solo registra tiempo trabajado).
- Obtenido: renglón "Tardanza aprobada (90 min @ RD$ x/min) | Art. 185/201 | -RD$ 0.00" dentro de Deducciones, en un documento entregable al trabajador. Es una tarifa por minuto calculada en UI y un renglón que sugiere deducción por tardanza; el dev no lo listó en el parche.
- Corrección sugerida (dev): mostrar el renglón solo si `item.lateDeduction > 0` (nómina legada ya cerrada, valor almacenado), eliminar `minuteRate` y la cita de artículo; para minutos con descuento 0, a lo sumo una nota informativa sin tarifa ni monto.
- Test: `qa-devfix-022-qa.test.tsx` "HALLAZGO volante" (`it.fails`).

**B2 (Baja, UX): `unreviewedAdjustmentsCount` sigue contando LATE_DEDUCTION PROPOSED legados.** `payroll-queries.ts` ~357. La alerta "novedad(es) por validar... hasta que sean formalizados" (`period-detail-view.tsx` 227) y el aviso de `close-period-dialog.tsx` 115 sugieren una formalización que ya no existe y los legados no se pueden resolver, así que el contador no baja nunca. No bloquea el cierre (`hasBlockingAlerts` es false). Sugerencia: excluir `LATE_DEDUCTION` del conteo y reescribir el texto.

**Observaciones (sin bug):** `ratePerMinute` sigue en el tipo y mapeo de propuestas de `createPayrollPeriod` (el tipo ya solo admite HOLIDAY_OVERTIME; código inerte). `activate` sigue creando un Device por activación (riesgo C del QA 0.2.1, documentado por el dev). El enum `LATE_DEDUCTION` permanece en el esquema (retiro futuro por migración).

## Veredicto ronda 1: RECHAZADO (por B1)
Todo el comportamiento de nómina, I-1, I-2, M-1 y H-4/H-5/H-6 está verificado. Se rechaza únicamente por B1: el invariante legal del dueño no admite ninguna ruta que calcule una tarifa por minuto de tardanza ni la presente como deducción, y el volante lo hace. La corrección es acotada (un componente); tras ella basta re-ejecutar `qa-devfix-022-qa` (cambiar `it.fails` a `it`). README no actualizado por el QA hasta el APROBADO.

## Ronda 2
- B1 corregido: `payslip-document.tsx` sin `minuteRate` ni cita de artículo; con `lateDeduction` 0 no hay renglón; con `lateDeduction > 0` (CLOSED legado) aparece "Descuento registrado en el cierre (histórico)" con el valor almacenado y sin tarifa. El `it.fails` pasó a `it` y está en verde.
- B2 corregido: `getPeriodAlerts` filtra `type: { not: "LATE_DEDUCTION" }`; el diálogo de cierre no los cuenta; los textos de cierre y alerta hablan solo de recargos (feriados). Queda un texto menor "novedad pendiente por formalizar" en `period-detail-view.tsx` 411, aplicable ahora solo a feriados (aceptable).
- `modules.ts`: "Horas extra y reporte informativo de tardanzas" (sin promesa de descuento). OK.
- `ratePerMinute` eliminado del mapeo de propuestas en `actions.ts`; las referencias restantes son solo lectura de la columna legada (`payroll-queries.ts`, tipo del volante).
- Sin regresiones en C1-C5 ni H-4/H-5/H-6. Suite: 119 archivos, 1824 tests en verde; `tsc` 0 errores; `eslint` 0 errores, 29 warnings (igual a la base).

## Veredicto ronda 2: APROBADO (superado por la ronda 3)

## Ronda 3 (CR CAMBIOS REQUERIDOS; dueño: no hay BD de producción)
Tests nuevos: `tests/qa-devfix-022-r3.test.tsx` (12 tests). Las pruebas `qa-devfix-022-qa` fueron adaptadas por el dev al nuevo comportamiento (revisadas: siguen cubriendo el criterio).
- (a) `lateDeduction` invisible: `getPeriodDetail` en DRAFT, IN_REVIEW, REOPENED y CLOSED y `getPayslipDetail` no exponen el campo; neto = almacenado + heredado y deducciones = almacenado - heredado, con bruto - deducciones = neto por item y suma de items = totales del periodo. Volante y detalle renderizados sin tardanza, tarifa ni monto. Ningún componente, CSV (`export-dialog`) ni `reportes/actions` referencia `lateDeduction`; en src/ solo aparece en motor, acciones, `payroll-queries`, `report-queries` y `reports-engine` (tipo opcional ignorado). Reporte de nómina: neto corregido y deducciones por componentes, coherentes. OK.
- (b) I-2: `saveAdjustmentAction` con `adjustmentId` de un LATE_DEDUCTION devuelve error sin update ni upsert; las 3 consultas de ajustes (detalle, alertas, volante) excluyen el tipo. OK.
- (c) Cierre: sin consulta de `lateDeduction`; cierra con items heredados. OK.
- (d) I-1: baja sin marcajes con item heredado se recalcula con late 0; grossTotal, netTotal y deductionsTotal igualan la suma de items. OK.
- (e) Regresión: el fixture de importes sigue válido (el motor no cambió en ronda 3: la ronda modifica solo la lectura y las acciones); C1-C5, H-4, H-5 y H-6 en verde.
- Observación menor (no bloquea): `getPayslipDetail` devuelve `...item`, así que el objeto serializado al cliente aún lleva `lateDeduction` heredado (no se renderiza). Conviene excluirlo en una limpieza futura junto con el retiro de columnas.
- Ejecución: 120 archivos, 1838 tests en verde; `tsc` 0 errores; `eslint` 0 errores, 29 warnings (base).

## Veredicto ronda 3: APROBADO (superado por la ronda 4)

## Ronda 4 (B-R2-1: Decimal hacia componente cliente)
- (a) Serialización real: `tests/qa-devfix-022-flight.test.ts` pasa `getPayslipDetail` y `getPeriodDetail`, con Decimals de Prisma reales en las 25 columnas del item, totales y ajustes, por el serializador Flight de RSC (`react-server-dom-webpack/server.edge` de Next). Resultado: sin error "Only plain objects", sin `Decimal` y sin la clave `lateDeduction` en el flujo. Control positivo: un `Decimal` crudo como prop sí produce el error de Flight. Requiere la condición `react-server`: `npx vitest run -c vitest.flight.config.mts` (3/3 en verde); con la config por defecto los 3 tests se omiten solos. Limitación: no es un render de la página real con el App Router, sino el mismo serializador con las lecturas reales.
- (b) `tests/qa-devfix-022-decimal.test.ts` no es vacuo: usa `Prisma.Decimal` reales, su fixture cubre las 25 columnas Decimal de `PayrollItem` del schema (incluida `lateDeduction`), recorre todos los niveles e incluye un test que comprueba que el detector encuentra un Decimal y la clave prohibida.
- (c) Sin regresiones de la ronda 3 ni de C1-C5, H-4, H-5, H-6.
- Ejecución: 122 archivos, 1841 tests en verde y 3 omitidos (los de Flight en la config por defecto); `tsc` 0 errores; `eslint` 0 errores, 29 warnings (base).

## Veredicto final (ronda 4): **APROBADO**
