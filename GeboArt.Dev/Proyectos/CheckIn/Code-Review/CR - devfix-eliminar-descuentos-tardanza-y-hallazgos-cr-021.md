---
tags: [checkin, code-review]
fecha: 2026-11-11
autor: code-reviewer
---
# CR - devfix-eliminar-descuentos-tardanza-y-hallazgos-cr-021 (v0.2.2)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021]]. QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-eliminar-descuentos-tardanza-y-hallazgos-cr-021]]. CR previo: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-kiosco-dispositivo-y-nomina-bajas]].

**Veredicto (ronda 1): CAMBIOS REQUERIDOS** (1 bloqueante, 2 importantes, 4 menores).

## Verificación ejecutada
- `npx vitest run`: 119 archivos, 1824 tests en verde. `tsc --noEmit`: 0 errores. `eslint .`: 0 errores, 29 warnings (base).
- Alcance: lo que añade la v0.2.2 sobre la 0.2.1. Excluido M0.
- El fixture `tests/fixtures/payroll-engine.baseline-pre-022.ts` es fiel al motor de HEAD y no produce falso positivo en la búsqueda estática (que solo recorre `src/`).

## Bloqueantes
- **B-1** `src/components/payroll/payslip-document.tsx:362` y `src/components/payroll/collaborator-breakdown-drawer.tsx:204`: el renglón del descuento se muestra con `item.lateDeduction > 0` **en cualquier estado del periodo**. En un periodo abierto sin recalcular, el volante (también el del colaborador, en `src/app/empleado/volantes/[id]/page.tsx`) muestra "-RD$ X" con la etiqueta falsa "registrado en el cierre (histórico)" en un BORRADOR. El drawer muestra "Deducción Tardanzas Acumuladas". Esto rompe el invariante del dueño. Solución propuesta: condicionar a `isClosed`, mostrar un aviso de recálculo pendiente en los abiertos y añadir tests.

## Importantes
- **I-1** `src/app/admin/nomina/actions.ts:815-824` y `:325-327`: un item con `lateDeduction > 0` de una baja sin marcajes APPROVED queda fuera del recálculo y bloquea el cierre para siempre. Solución: el recálculo debe incluir a los colaboradores que ya tienen item en el periodo. Añadir un test.
- **I-2** `src/app/admin/nomina/actions.ts:536-555`: `saveAdjustmentAction` con `adjustmentId` permite editar o cambiar el tipo de un `LATE_DEDUCTION` heredado. Solución: impedirlo con una guarda y añadir un test.

## Menores
- **M-1** `actions.ts:815`: reabrir una nómina CLOSED con `lateDeduction > 0` obliga a recalcular y cambia importes pagados. Conviene advertirlo.
- **M-2** `payroll-queries.ts:271`: REOPENED antiguo sigue mostrando "Requiere ajuste manual". La solución definitiva es guardar el flag en `PayrollItem` (Pendientes).
- **M-3** `adjustments-dialog.tsx`: la etiqueta "Informativo, sin efecto en nómina" es inexacta en una nómina CLOSED heredada que aplicó el descuento.
- **M-4** `Documentacion/README.md:217`: dice "deducciones minuto a minuto"; hay que reescribirlo.

## Foco solicitado (resumen)
- Invariante legal: se cumple en el cálculo (el motor fija 0; sin propuestas ni sumas; la UI sin aplicar ni condonar), pero no en la presentación (B-1).
- Integridad: sin cambios de esquema ni de datos; CLOSED se lee de lo almacenado; queda el bloqueo por items huérfanos (I-1).
- Quiosco: la revocación se limita a datos de la sesión firmada; el hash ficticio es constante y de coste equivalente.
- La versión 0.2.2 es coherente en package.json, package-lock, el README del repo y el canónico (cierra I-4 del CR previo).

## Decisión del orquestador tras el CR (2026-11-11)
El dueño confirmó que **no existe BD de producción** y que los datos existentes pueden borrarse o modificarse. Por eso, B-1, I-2, M-1 y M-3 se resuelven retirando por completo la presentación y la edición del legado LATE_DEDUCTION, sin distinguir CLOSED de abierto. I-1 se corrige porque es un bug real del recálculo, independiente del legado. M-2 va a Pendientes y M-4 se corrige en el README.

---

## Ronda 2 (sobre la Ronda 3 del dev y del QA), 2026-11-11

**Veredicto: CAMBIOS REQUERIDOS** (1 bloqueante nuevo, 0 importantes, 1 menor).

### Verificación ejecutada
- `npx vitest run`: 120 archivos, 1838 tests en verde. `tsc --noEmit`: 0 errores. `eslint .`: 0 errores, 29 warnings (base).

### Estado de los hallazgos de la ronda 1
- **Resueltos:** B-1, I-1, I-2, M-1, M-3 y M-4. M-2 queda aceptado en Pendientes.
- **I-1:** `payrollEmployeesWhere(..., existingEmployeeIds)` mantiene `companyId` en el nivel superior, y los ids salen de un periodo filtrado por `id` y `companyId`. El aislamiento por empresa y por periodo se conserva.
- **Coherencia al leer:** detalle, CSV, volante y reportes calculan `neto = almacenado + heredado` y `deducciones = almacenado - heredado`, y los items cuadran con los totales del periodo.

### Bloqueantes
- **B-R2-1** `src/lib/payroll/payroll-queries.ts:450`: el `{ ...item }` de `getPayslipDetail` ya no sobrescribe `lateDeduction`, que viaja como `Prisma.Decimal` en las props de `PayslipDocument` (`"use client"`). Con React 19.3 y Next 16.4, el volante del admin y el del colaborador **fallan al renderizarse**. Además, el campo heredado llega al navegador del colaborador. Los tests no lo detectan porque las respuestas simuladas usan `number`. Solución: desestructurar `lateDeduction` antes del spread y añadir un test con `Prisma.Decimal` real que verifique que no queda ningún Decimal a ningún nivel y que la clave no existe (incluido `adjustments`). Así se cierra también la observación menor de QA.

### Menores
- **M-R2-1** `src/lib/domain/payroll-engine.ts:307, 372-376, 426, 452`: el motor sigue devolviendo `lateDeduction: 0` y `lateDeductionTotal`. Es inocuo y se retira en M1 de la 3A (consta en Pendientes).

---

## Ronda 3 (sobre la Ronda 4 del dev y del QA), 2026-11-11

**Veredicto: APROBADO** (0 bloqueantes, 0 importantes, 1 menor).

### Verificación ejecutada
- `npx vitest run`: 122 archivos, 1841 tests en verde y 3 omitidos (Flight). `npx vitest run -c vitest.flight.config.mts`: 3/3 en verde; el control positivo reproduce el error real de Decimal.
- `tsc --noEmit`: 0 errores. `eslint .`: 0 errores, 29 warnings (base).

### B-R2-1: resuelto
- `payroll-queries.ts:437` separa `lateDeduction` antes del spread. Todos los Decimal de `PayrollItem` y `PayrollAdjustment` se convierten. El valor heredado solo corrige el neto y las deducciones (`:470-471`).
- `tests/qa-devfix-022-decimal.test.ts`: usa Decimals reales, cubre todos los niveles, tiene control positivo y corre en CI.
- `tests/qa-devfix-022-flight.test.ts`: serialización RSC real, correcta.

### Menores
- **M-R3-1** `vitest.flight.config.mts` y `package.json:10`: nada ejecuta la config de Flight (CI corre `npm test`). Solución: script `test:flight`, encadenarlo en `test` y excluir el archivo de la config principal.

**APROBADO**
