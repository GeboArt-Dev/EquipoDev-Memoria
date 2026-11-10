---
tipo: spec
proyecto: CheckIn
etapa: 1
estado: aprobado
fecha: 2026-11-10
tags: [checkin, spec, etapa-1, cedula, colaborador, auditoria, nomina]
---

# Spec — Etapa 1: Cimientos de Dominio, Ficha de Colaborador, Algoritmo Oficial de Cédula RD y Auditoría Obligatoria (Puntos 3, 7 y 8)

Referencia de Planificación: [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Hoja-de-Ruta-11-Requerimientos-Dueno|Hoja de Ruta — 11 Requerimientos del Dueño]] · Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019]]

---

## 1. Alcance de la Etapa 1

Esta primera etapa establece los cimientos de datos, validación gubernamental y trazabilidad de auditoría requeridos por las etapas subsiguientes:
1. **Punto 8 — Validación Real de Cédula Dominicana (Algoritmo Oficial Módulo 10 JCE)**:
   - Basado en las dos fuentes entregadas por el dueño:
     - `https://github.com/itsalb3rt/validacion_cedulas_dominicana_JAVA/`
     - Algoritmo de pesos `[1, 2, 1, 2, 1, 2, 1, 2, 1, 2]` sobre los primeros 10 dígitos, suma de dígitos individuales cuando `producto >= 10`, cálculo de decena superior y comparación contra el dígito verificador en posición 10 (`c[10]`), incluyendo el manejo exacto cuando `result % 10 === 0` (dígito verificador `0`) y el rechazo de secuencias inválidas (`00000000000` o dígitos todos iguales).
   - Restricción de entrada numérica en el cliente (`soloNumeros` / `inputMode="numeric"`).
2. **Punto 7 — Nuevos Campos en el Registro de un Colaborador**:
   - **Correo electrónico (`email`)**: Opcional (`String?`), validado en formato email si se provee.
   - **Fecha de nacimiento (`birthDate`)**: `DateTime? @db.Date` en base de datos, capturada en el formulario de colaborador.
   - **Sexo (`sex`)**: Enum `BiologicalSex { M, F }` (`Masculino` / `Femenino`), capturado en el formulario y persistido en `Employee` (alimentará también el saludo de voz en la Etapa 5).
   - **Tipo de salario según las periodicidades definidas por la empresa**:
     - Ampliar `SalaryType` en Prisma (`HOURLY`, `WEEKLY`, `BIWEEKLY`, `MONTHLY`) y agregar `allowedPayFrequencies` o sincronizar las opciones con las periodicidades definidas por la empresa (`Company.payFrequency`), actualizando `payroll-engine.ts` (`calculateBasePeriodAmount` y `calculateHourlyRate`) para soportar todas las periodicidades sin regresiones.
3. **Punto 3 — Nota Obligatoria en Aprobaciones y Rechazos de Marcajes + Reporte de Auditoría**:
   - Hacer **obligatoria la nota (`note` de 5 a 500 caracteres)** tanto en la aprobación individual (`approveSchema`) como en la aprobación masiva (`bulkApproveSchema`), igualando la exigencia que ya tiene el rechazo (`rejectSchema`).
   - En la UI de `/admin/asistencia`, exigir siempre la nota al aprobar (individual o en lote) y guardar `reviewNote` en `Punch` y `after.note` en `AuditLog`.
   - En el **Reporte de Auditoría** (`/admin/reportes?category=audit`, `audit-view.tsx` y exportación CSV), mostrar explícitamente la columna **Nota / Justificación** para que quede visible sin tener que abrir el modal de Diff.

---

## 2. Historias de Usuario y Criterios de Aceptación

### HU-1.1: Validación Algorítmica Oficial de Cédula Dominicana (Punto 8)
- **CA-1.1.1**: Existe el módulo puro `src/lib/domain/cedula-rd.ts` con `validateDominicanCedula(raw: string): boolean` y `formatDominicanCedula(raw: string): string` implementando el algoritmo de pesos `[1, 2, 1, 2, 1, 2, 1, 2, 1, 2]` suministrado por el dueño.
- **CA-1.1.2**: Cédulas con menos o más de 11 dígitos, caracteres no numéricos, todos ceros (`00000000000`), dígitos repetidos (`11111111111`) o cuyo dígito verificador `c[10]` no coincida con `(10 - (suma % 10)) % 10` son rechazadas tanto en `src/lib/admin/validation.ts` (`cedula`) como en el cliente.
- **CA-1.1.3**: El input de cédula en el formulario de colaborador restringe la entrada a solo números (filtrando teclas no numéricas en vivo tal como en `soloNumeros`).

### HU-1.2: Campos de Correo (Opcional), Fecha de Nacimiento, Sexo y Periodicidades Salariales (Punto 7)
- **CA-1.2.1**: `prisma/schema.prisma` incorpora en `Employee`: `email String?`, `birthDate DateTime? @db.Date`, `sex BiologicalSex?` (`enum BiologicalSex { M F }`), y amplía `SalaryType` con `WEEKLY` y `BIWEEKLY` (además de `MONTHLY` y `HOURLY`).
- **CA-1.2.2**: `payroll-engine.ts` calcula correctamente `calculateBasePeriodAmount` y `calculateHourlyRate` para `HOURLY`, `WEEKLY` (`5.5 * 8 = 44h` semanales en RD), `BIWEEKLY` (`23.83 * 8 / 2`) y `MONTHLY` (`23.83 * 8`).
- **CA-1.2.3**: El formulario de creación y edición de colaborador (`employee-form.tsx` y `employee-row.tsx`) permite ingresar `Correo electrónico (opcional)`, `Fecha de nacimiento`, `Sexo (Masculino / Femenino)` y elegir el `Tipo de salario` acorde a las periodicidades de la empresa (preseleccionando por defecto la periodicidad configurada en la empresa).

### HU-1.3: Nota Obligatoria en Aprobaciones/Rechazos y Trazabilidad en Reporte de Auditoría (Punto 3)
- **CA-1.3.1**: `approveSchema` y `bulkApproveSchema` en `src/lib/admin/review-validation.ts` exigen `note` obligatorio de 5 a 500 caracteres (igual que `rejectSchema` y `changeSchema`).
- **CA-1.3.2**: En `/admin/asistencia`, el botón "Aprobar" en `row-actions.tsx` abre un diálogo/formulario solicitando la nota obligatoria (en lugar de aprobar en 1 clic sin nota), `punch-detail.tsx` exige la nota obligatoria al aprobar, y `bulk-confirm.tsx` exige la nota obligatoria antes de aprobar en lote.
- **CA-1.3.3**: `runReview` y `runBulk` en `src/lib/punch/run-review.ts` persisten siempre `reviewNote: note` en `Punch` y `after: { status: "APPROVED", note, ... }` en `AuditLog`.
- **CA-1.3.4**: El reporte de auditoría en `src/app/admin/reportes/components/audit-view.tsx` (y su exportación en `report-queries.ts` / CSV) muestra en una columna dedicada la **Nota / Motivo** registrada en aprobaciones, rechazos y cambios de decisión.
