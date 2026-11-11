---
tags: [checkin, fix]
---
# Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021 (v0.2.2)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Base: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - kiosco-dispositivo-y-nomina-bajas]] (0.2.1, no revertido). CR origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-kiosco-dispositivo-y-nomina-bajas]].

## RCA
- **Descuentos por tardanza:** el módulo de nómina se diseñó con una deducción minuto a minuto. Tres puntos la implementaban: (1) `createPayrollPeriod` proponía `LATE_DEDUCTION` (PROPOSED) al comparar marcajes con turnos publicados; (2) `generatePayrollCalculation` y `saveAdjustmentAction` sumaban los `LATE_DEDUCTION` APPROVED a `lateDeduction` y a las deducciones; (3) `evaluatePayrollItem` calculaba el descuento por sí mismo si `approvedLateDeduction` era `undefined`. La UI ofrecía "Aplicar descuento" y "Condonar". Contradice el requisito legal del dueño (Arts. 42, 132, 192 y 201 CT): el sistema solo registra tiempo trabajado.
- **I-1:** `requiresManualAdjustment` se calculaba con el estado actual del colaborador, también en periodos CLOSED.
- **I-2:** desvincular solo borraba la cookie; el Device quedaba ACTIVE.
- **M-1:** código inexistente o sin `pinHash` respondía sin ejecutar scrypt (diferencia de tiempo medible).

## Parche
- `payroll-engine.ts`: eliminados `calculateLateDeduction`, `calculateMinuteRate` y la entrada `approvedLateDeduction`. `lateDeduction` es siempre 0; `approvedLateMinutes` se conserva como dato informativo (`lateMinutes`).
- `nomina/actions.ts`: sin propuestas LATE_DEDUCTION al crear (se retira también la consulta de turnos publicados); al recalcular y al guardar una novedad, los `LATE_DEDUCTION` legados solo aportan minutos informativos, nunca monto ni "otras deducciones". `closePayrollPeriodAction` no cierra un periodo abierto con items cuyo `lateDeduction > 0` (cálculo anterior): pide recalcular.
- `payroll-validation.ts`: `LATE_DEDUCTION` sale de `ADJUSTMENT_TYPES`; guardar uno nuevo falla con "Tipo de novedad inválido".
- `adjustments-dialog.tsx`: la pestaña Tardanzas es solo informativa (minutos, sin montos ni decisiones, badge "Informativo, sin efecto en nómina").
- `payroll-queries.ts` (I-1): `requiresManualAdjustment: period.status !== "CLOSED" && !i.employee.active`.
- `kiosk/deactivate/route.ts` (I-2): tras validar la clave y antes de destruir la sesión, `device.updateMany({ id, companyId, branchId (de la sesión firmada), type KIOSK }, { status REVOKED, revokedAt })`. `activate` NO se cambia: sigue creando un Device por activación (reutilizarlos exige una clave de identidad del terminal que hoy no existe; no es trivial ni seguro). Queda documentado como riesgo.
- `kiosk/punch/route.ts` (M-1): `verifySecret` contra un hash ficticio constante con formato y costo reales.
- README canónico y del repo con 0.2.1 y 0.2.2; se corrigen sus textos que describían tardanzas minuto a minuto y se retiran las filas de `calculateMinuteRate`/`calculateLateDeduction`. Versión 0.2.2 en `package.json` y `package-lock.json`.

## Qué se mantiene (pagar por tiempo trabajado)
Salario HOURLY paga horas trabajadas; extras, nocturnidad, feriado y TSS/ISR/préstamos/adelantos no se tocan. El reporte de asistencia con minutos de tardanza (`reports-engine`) es informativo y sin efecto monetario.

## Datos históricos
- Ningún registro modificado ni borrado; sin cambios de `schema.prisma` ni migraciones. El enum `AdjustmentType` conserva `LATE_DEDUCTION`, sin uso: retirar en una migración futura.
- Nóminas CLOSED: se muestran tal como se cerraron (items, totales, volante y reportes leen los valores almacenados).
- Periodos abiertos: los items guardados siguen con su `lateDeduction` hasta recalcular; al recalcular (o al guardar una novedad del colaborador) pasa a 0 y el neto sube. No se puede cerrar un periodo con descuento almacenado sin recalcular.
- `PayrollAdjustment` LATE_DEDUCTION existentes (PROPOSED/APPROVED/CONDONED) en periodos abiertos: permanecen como filas inertes, visibles como "Informativo" sin monto efectivo; ya no se pueden editar. Hacen falta datos de producción para decidir si se archivan o se dejan: cuántos periodos abiertos tienen APPROVED y si ya se pagó alguno con descuento.

## Tests
Antes: 117 archivos, 1778 tests. Después: 118 archivos, 1785 tests, todo en verde. `tsc --noEmit` sin errores. `eslint .`: 0 errores, 29 warnings (iguales a la base).
Nuevos o reescritos: motor nunca resta por tardanza (undefined, con minutos, con valor legado; `payroll-engine.test.ts`, `qa-nomina.test.ts`); `tests/qa-devfix-022.test.ts` (crear sin propuestas, recalcular ignora legados, bloqueo de cierre, I-1 por estado); validación rechaza `LATE_DEDUCTION`; `actions.test.ts` (rechazo y legado sin monto); deactivate revoca con el alcance de la sesión y antes de destruir la cookie, y no revoca con clave inválida; M-1 verifySecret con hash ficticio idéntico en inexistente y sin pinHash (sustituye la medición de timing de 0.2.1). Eliminados los tests del descuento minuto a minuto.

## Decisiones para el dueño
1. Destino de los LATE_DEDUCTION históricos de periodos abiertos (archivar o dejar inertes) y revisión de periodos ya pagados con descuento.
2. Salario fijo (MONTHLY/BIWEEKLY/WEEKLY): el motor paga el salario completo aunque falten marcajes; una falta injustificada equivale a 0 horas, pero hoy no reduce el pago fijo. Es lo contrario de una multa, pero conviene confirmar la regla con el contador junto con M-3 y la fórmula de ADR 020 §4.6.
3. `activate` sigue creando un Device por activación (inventario con terminales huérfanos ACTIVE).
4. I-3 (códigos de error y re-emparejamiento masivo) queda para el addendum del arquitecto; M-3 y M-4 fuera de alcance.

## Ronda 2 (rechazo QA por B1)
- **B1 (volante):** `payslip-document.tsx` ya no calcula tarifa por minuto ni cita el Art. 185/201. El renglón en Deducciones aparece solo si `item.lateDeduction > 0` (legado CLOSED), con la etiqueta "Descuento registrado en el cierre (histórico)" y sin tarifa ni artículo; con 0 no se muestra. Los minutos de tardanza no se imprimen en el volante.
- **B2:** `getPeriodAlerts` excluye `LATE_DEDUCTION` de las novedades por validar (alerta del detalle) y el diálogo de cierre tampoco los cuenta. Se reescribieron los textos del aviso de cierre, de la alerta del detalle y la ficha comercial de `modules.ts`, que prometían o mencionaban descuentos por tardanza.
- Eliminado el campo inerte `ratePerMinute` del mapeo de propuestas en `actions.ts`.
- Tests: `it.fails` del volante pasa a `it`; nuevo caso de volante histórico con `lateDeduction > 0`; test de `getPeriodAlerts` (B2); la lista permitida de `LATE_DEDUCTION` incluye `close-period-dialog.tsx` (solo lectura del filtro legado).
- Resultado: 119 archivos, 1824 tests en verde; `tsc` sin errores; lint 0 errores y 29 warnings (iguales a la base).

## Ronda 3 (CR CAMBIOS REQUERIDOS; dueño: no hay BD de producción, no se conserva legado)
- **B-1, I-2, M-1, M-3:** `lateDeduction` ya no se muestra en ningún estado: se quitó de volante (admin y colaborador), drawer, detalle del periodo, exportación CSV de nómina y reportes de nómina (columna y campo). Al leer, `getPeriodDetail`/`getPayslipDetail`/reportes ignoran el campo heredado (`neto = almacenado + lateDeduction`, deducciones restan el mismo monto), sin modificar datos. Las filas `PayrollAdjustment` LATE_DEDUCTION se excluyen de las consultas, el diálogo de novedades no tiene pestaña de tardanzas y `saveAdjustmentAction` con `adjustmentId` rechaza un LATE_DEDUCTION ("Ajuste no encontrado"). Se eliminó el bloqueo de cierre por `lateDeduction > 0`. Los minutos de tardanza siguen solo en reportes informativos de asistencia.
- **I-1 (bug real, cubre M-3 del CR 0.2.1):** `payrollEmployeesWhere` acepta los empleados que ya tienen item; `generatePayrollCalculation` los recalcula aunque ya no cumplan el filtro de bajas, de modo que items y totales quedan coherentes.
- **M-4:** README canónico (línea 217) y entradas 0.2.2 de ambos README actualizadas. **M-2** anotado en Pendientes (guardar `requiresManualAdjustment` en `PayrollItem`; retirar enum y columnas en M1 de la 3A). Sin cambios de schema ni migraciones.
- Tests: se simplificaron los de "renglón histórico"; nuevos: guarda I-2, cierre sin consulta de lateDeduction, I-1 con baja sin marcajes e item heredado, lectura que ignora el campo, volante sin descuento. Resultado: 119 archivos, 1826 tests en verde; `tsc` sin errores; lint 0 errores y 29 warnings (base).

## Ronda 4 (CR ronda 2, B-R2-1)
- **Causa:** `getPayslipDetail` hacía `{ ...item }` y dejaba `lateDeduction` como `Prisma.Decimal` en las props de `PayslipDocument` ("use client"); React 19 / Next 16 no lo serializa y el volante (admin y colaborador) fallaba.
- **Fix:** `lateDeduction` se desestructura antes del spread (`itemRest`) y solo se usa para el cálculo de lectura. Auditado: `PayrollItem` tiene 26 campos Decimal, todos convertidos salvo `lateDeduction`; los ajustes (`...a`) convierten `amount` y `ratePerMinute`, sin otro Decimal. Los `Date` (hireDate, closedAt) se serializan bien.
- **Otros spreads en `src/`:** solo `asistencia/page.tsx:178`, `turnos/actions.ts:38` y `punch/review-queries.ts:114`, no tocados en esta versión; los modelos implicados (Punch, turnos) no tienen campos Decimal, sin hallazgos.
- **Tests:** `tests/qa-devfix-022-decimal.test.ts` usa `Prisma.Decimal` reales en `getPayslipDetail` y `getPeriodDetail`, recorre el resultado a cualquier nivel y falla ante un Decimal o la clave `lateDeduction`/`lateDeductionTotal` (verificado: falla con el spread antiguo).
- **M-R3-1:** `npm test` ahora ejecuta `vitest run && npm run test:flight` (config `vitest.flight.config.mts`); `vitest.config.ts` excluye `tests/qa-devfix-022-flight.test.ts` con `configDefaults.exclude`. Principal: 121 archivos / 1841 tests sin omitidos; flight: 1 archivo / 3 tests; CI (`npm test`) no requiere cambios.
