---
tipo: qa
proyecto: CheckIn
etapa: 1
feature: etapa-1-cimientos-colaborador-cedula-auditoria
fecha: 2026-11-10
estado: aprobado
veredicto: APROBADO
tags: [CheckIn, qa, etapa-1, cedula, colaborador, auditoria, nomina]
---

# QA — Etapa 1: Cimientos de Dominio, Ficha de Colaborador, Algoritmo Oficial de Cédula RD y Auditoría Obligatoria (Puntos 3, 7 y 8)

Enlace al proyecto: [[CheckIn]] · Especificación: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-1-cimientos-colaborador-cedula-auditoria|Spec - etapa-1-cimientos-colaborador-cedula-auditoria]] · Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019]]

---

## 1. Tabla de Verificación de Criterios de Aceptación (Gherkin / CA)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| **CA-1.1.1**: Existe el módulo puro `src/lib/domain/cedula-rd.ts` con `validateDominicanCedula`, `formatDominicanCedula` y `computeDominicanCedulaCheckDigit` implementando el algoritmo de pesos `[1, 2, 1, 2, 1, 2, 1, 2, 1, 2]`, suma de dígitos cuando `producto >= 10` y `(10 - (result % 10)) % 10`. | `src/lib/domain/cedula-rd.test.ts` (`utiliza exactamente el vector de pesos oficial [1, 2, 1, 2, 1, 2, 1, 2, 1, 2]`, `valida cédulas dominicanas reales y sintéticas`, `maneja correctamente el caso donde la suma ponderada es múltiplo exacto de 10`, `suma los dígitos individuales cuando el producto >= 10`) | **OK** |
| **CA-1.1.2**: Cédulas con longitud $\neq 11$, caracteres no numéricos, todos ceros (`00000000000`), dígitos repetidos (`11111111111`..`99999999999`) o dígito verificador inválido son rechazadas tanto en `src/lib/admin/validation.ts` (`cedula`) como en el cliente (`EmployeeForm`). | `src/lib/domain/cedula-rd.test.ts`, `src/lib/admin/validation.test.ts` (`rechaza dígito verificador inválido o secuencias repetitivas`), `src/app/admin/empleados/employee-form.test.tsx` (`muestra alerta de error en el cliente si la cédula de 11 dígitos no pasa validateDominicanCedula`) | **OK** |
| **CA-1.1.3**: El input de cédula en `src/app/admin/empleados/employee-form.tsx` restringe la entrada a solo números (`inputMode="numeric"`, `maxLength={11}`, `soloNumeros`, `onlyDigitsKeyFilter`). | `src/lib/domain/cedula-rd.test.ts` (`sanitiza inputs numéricos (soloNumeros) y filtra teclas (onlyDigitsKeyFilter)`), `src/app/admin/empleados/employee-form.test.tsx` | **OK** |
| **CA-1.2.1**: `prisma/schema.prisma` incorpora en `Employee`: `email String?`, `birthDate DateTime? @db.Date`, `sex BiologicalSex?` (`enum BiologicalSex { M F }`), y amplía `SalaryType` con `WEEKLY`, `BIWEEKLY`, `MONTHLY` y `HOURLY`. | Inspección estática de `prisma/schema.prisma` + `npx tsc --noEmit` + `src/lib/admin/validation.test.ts` | **OK** |
| **CA-1.2.2**: `src/lib/domain/payroll-engine.ts` calcula `calculateBasePeriodAmount`, `calculateHourlyRate`, `calculateDailySalary` y `calculateMinuteRate` para `HOURLY`, `WEEKLY` (`5.5 * 8 = 44h`), `BIWEEKLY` (`190.64 / 2 = 95.32h`) y `MONTHLY` (`23.83 * 8 = 190.64h`). | `src/lib/domain/payroll-engine.test.ts` (`calcula salario base del periodo según periodicidad y tipo de salario`, `calcula tarifa horaria, salario diario y tarifa minuto para WEEKLY (44h / 5.5 días) y BIWEEKLY`) | **OK** |
| **CA-1.2.3**: `employee-form.tsx`, `employee-row.tsx` y `empleados/actions.ts` permiten ingresar y persistir `Correo electrónico (opcional)`, `Fecha de nacimiento`, `Sexo (Masculino / Femenino)` y `Tipo de salario` preseleccionando la periodicidad de la empresa (`company.payFrequency`). | `src/app/admin/empleados/employee-form.test.tsx` (`renderiza el campo de cédula... y los nuevos campos del colaborador`, `renderiza en EmployeeRow la cédula formateada, periodicidad salarial, correo y sexo`) + `src/lib/admin/validation.test.ts` | **OK** |
| **CA-1.3.1**: `approveSchema` y `bulkApproveSchema` en `src/lib/admin/review-validation.ts` exigen `note` obligatorio de 5 a 500 caracteres Unicode (igual que `rejectSchema` y `changeSchema`). | `src/lib/admin/review-validation.test.ts` (`approveSchema (Punto 3: nota obligatoria de 5 a 500 caracteres)`, `bulkApproveSchema (Punto 3: nota obligatoria en lote)`) | **OK** |
| **CA-1.3.2**: En `/admin/asistencia`, `row-actions.tsx` abre diálogo con `ApproveForm` solicitando la nota obligatoria, `punch-detail.tsx` (`ApproveBox`) exige nota obligatoria y `bulk-confirm.tsx` exige nota obligatoria antes de aprobar en lote. | `src/app/admin/asistencia/approval-note.test.tsx` (4 pruebas de renderizado y validación de atributos `required`, `minLength="5"`, `maxLength="500"` y chips rápidos) | **OK** |
| **CA-1.3.3**: `runReview` y `runBulk` en `src/lib/punch/run-review.ts` persisten siempre `reviewNote` en `Punch` y `after: { status: "APPROVED", note, ... }` en `AuditLog`. | `src/lib/punch/run-review.test.ts` (`aprobar: asserta el periodo antes de escribir, actualiza y audita exactamente una vez`, `15 pendientes: 15 aprobados con reviewNote y 15 entradas de bitácora con note y bulk`) | **OK** |
| **CA-1.3.4**: El reporte de auditoría en `src/app/admin/reportes/components/audit-view.tsx` y su exportación CSV en `src/app/admin/reportes/actions.ts` + `src/lib/domain/reports-engine.ts` (`extractAuditNote`) muestran la columna dedicada `Nota / Justificación`. | `src/app/admin/reportes/components/audit-view.test.tsx`, `src/lib/domain/reports-engine.test.ts`, `src/app/admin/reportes/actions.test.ts` (`exporta bitácora de auditoría sanitizada`) | **OK** |

---

## 2. Verificación de Calidad Visual (Visual Definition of Done) y Accesibilidad

- **Arquitectura de Layout y Componentes**:
  - `src/app/admin/empleados/page.tsx` mantiene su Bento Grid superior de 4 tarjetas (`BentoCard`) y formulario estructurado en 2 columnas responsivas (`sm:grid-cols-2`).
  - `src/app/admin/empleados/employee-form.tsx` presenta retroalimentación reactiva en vivo para la cédula dominicana (`Cédula válida: XXX-XXXXXXX-X` o mensaje de error JCE) sin provocar saltos de layout (CLS = 0).
  - `src/app/admin/asistencia/reject-form.tsx`, `punch-detail.tsx` y `bulk-confirm.tsx` integran chips de motivo rápido (`APPROVE_QUICK_CHIPS`) accesibles por teclado (`focus-visible:outline-ring`), contador tabular de caracteres (`tabular-nums`) y estados `loading`/`disabled`.
  - `src/app/admin/reportes/components/audit-view.tsx` incluye la columna **Nota / Justificación** tanto en la vista móvil de tarjetas (`< 640px`, mostrando `"Sin nota"` en cursiva cuando no aplica) como en la tabla densa de escritorio (`>= 640px`, con `line-clamp-2` y `title` completo).
- **Accesibilidad WCAG 2.1 AA**:
  - Todos los campos nuevos en `EmployeeForm` (`email`, `birthDate`, `sex`, `salaryType`) están asociados a etiquetas `<Field>` accesibles.
  - Los formularios de nota de aprobación (`ApproveForm`, `ApproveBox`, `BulkConfirm`) gestionan foco automático (`data-autofocus` / `areaRef.current?.focus()`) ante intentos de envío inválidos.

---

## 3. Ejecución de Herramientas de Verificación

| Comando | Resultado | Detalle |
|---|---|---|
| `npx tsc --noEmit` | **PASS (0 errores)** | Tipado estricto verificado en todo el proyecto. |
| `npx vitest run` | **PASS (107 suites, 1,619 tests)** | 100% de las suites unitarias y de integración en verde en 8.96 s. |
| `npm run build` | **PASS (exit code 0)** | Compilación de producción Next.js 16.4.5 (Turbopack) exitosa (37 rutas generadas). |

---

## 4. Bugs Encontrados

Ninguno. Todos los criterios de aceptación de las historias **HU-1.1**, **HU-1.2** y **HU-1.3** cumplen al 100% con la especificación funcional y técnica.

---

## 5. Veredicto Final

**APROBADO**
