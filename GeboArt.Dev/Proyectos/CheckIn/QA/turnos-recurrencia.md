# Informe de QA: Asignación de turnos por contrato y horario base (`turnos-recurrencia`)

Fecha: 2026-10-19 · Rol: QA Engineer · Iteración: Vuelta 1  
Documentos validados:
- Spec: `docs/specs/turnos-recurrencia.md` (H1 a H7)
- UX: `docs/ux/turnos-recurrencia.md` + `design-system/checkin/MASTER.md` + `design-system/checkin/pages/turnos.md`
- ADR: `docs/adr/007-turnos-recurrencia.md` (B1–B4, F1–F4)

---

## 1. Ejecución de Suites y Compilación

| Comando | Resultado | Detalle |
|---|---|---|
| `npm test` | **OK** | 58 archivos de prueba en verde, **1,203 tests superados** (`contract-schedule.test.ts`, `shift-validation.test.ts`, `actions.test.ts`, `week-view.test.ts`, `queries.test.ts`, `shift-text.test.ts`, `contrast.test.ts`, `tests/qa-turnos-recurrencia.test.ts`). |
| `npx next typegen && npx tsc --noEmit` | **OK** | 0 errores de tipos TypeScript. |
| `npm run lint` | **OK** | 0 errores ni advertencias de ESLint. |
| `npm run build` | **OK** | Compilación de producción en Next.js 16.4 (Turbopack) completada sin errores. |

---

## 2. Tabla de Verificación de Criterios Gherkin y Casos Límite

| Criterio Gherkin / Caso | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **H1 · Escenario 1**: Asignar plantilla por tiempo indefinido (`isIndefinite = true`, `contractEndDate = null`) desde la semana seleccionada y auditar `employee.contractSchedule`. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H1: Caso Feliz (Escenarios 1 y 4)`<br>`src/app/admin/turnos/actions.test.ts` → `asigna contrato por tiempo indefinido` | **OK** |
| **H1 · Escenario 2**: Desmarcar "Por tiempo indefinido", habilitar selector condicional de fecha y guardar `contractEndDate` inclusive. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H1: Caso Feliz (Escenario 2)`<br>`src/app/admin/turnos/actions.test.ts` → `asigna contrato con fecha de término determinada` | **OK** |
| **H1 · Escenario 3 (Caso límite)**: Fecha de término anterior al lunes de inicio (`contractEndDate < monday`) bloqueada en UI y backend con el mensaje exacto `"La fecha de término de contrato debe ser igual o posterior al inicio de la semana seleccionada"`. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H1: Caso Límite (Escenario 3)`<br>`src/lib/admin/shift-validation.test.ts` → `rechaza fecha de término anterior al lunes de inicio` | **OK** |
| **H1 · Escenario 4**: Aplicación masiva ("Seleccionar todos") a los colaboradores activos de la sucursal en una sola transacción con `lockEmployees`. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H1: Caso Feliz (Escenarios 1 y 4)` | **OK** |
| **H2 · Escenario 1**: Proyección automática en semanas futuras (hasta 52 semanas adelante, `< 50 ms`) según `weekdays` sin crear filas redundantes en BD y con `publication.pending === 0`. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H2: Caso Feliz (Escenario 1)`<br>`src/lib/shifts/week-view.test.ts` → `proyecta turnos contractuales en los días laborales` | **OK** |
| **H2 · Escenario 2 (Caso límite)**: Finalización de proyección al superar `contractEndDate` (celdas en `"Libre"`) y distintivo `"Contrato finalizado el DD/MM/AAAA"` en la fila del colaborador. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H2: Caso Límite (Escenario 2)`<br>`src/lib/domain/contract-schedule.test.ts` → `detiene la proyección el día después de contractEndDate` | **OK** |
| **H2 · Escenario 3 (Caso límite)**: Navegación a semana previa a `scheduleStartDate` no proyecta el nuevo contrato y preserva los turnos manuales de esa semana anterior. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H2: Caso Límite (Escenario 3)`<br>`src/lib/domain/contract-schedule.test.ts` → `no proyecta turnos en semanas anteriores a scheduleStartDate` | **OK** |
| **H3 · Escenario 1**: Cambio puntual de turno sobre día proyectado (`changeShift` con ID `contract:...`) crea excepción con `origin: "exception"` sin alterar los demás días ni el contrato base. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H3 y H7: Caso Feliz (H3 Escenario 1)`<br>`src/lib/shifts/week-view.test.ts` → `excepción de turno manual sobre día de contrato` | **OK** |
| **H3 · Escenario 2 (Caso límite)**: Dar libre / Quitar turno sobre día proyectado por contrato (`removeShift`) persiste `isFreeDay: true` anulando la proyección contractual y evitando evaluar ausencia. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H3 y H7: Caso Límite (H3 Escenario 2)`<br>`src/app/admin/turnos/actions.test.ts` → `removeShift sobre un turno proyectado por contrato persiste excepción isFreeDay=true` | **OK** |
| **H4 · Escenario 1**: Coherencia en `/marcar` ("Tu turno de hoy") bajo horario proyectado por contrato y evaluación de entrada dentro de tolerancia como `ON_TIME`. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H4: Caso Feliz (Escenario 1)`<br>`src/lib/shifts/queries.test.ts` → `muestra en /marcar el turno proyectado por contrato` | **OK** |
| **H4 · Escenario 2**: Coherencia en `/marcar`, KPIs del Dashboard y Asistencia cuando existe excepción puntual de cambio de turno o día libre (`isFreeDay: true`). | `tests/qa-turnos-recurrencia.test.ts` → `QA - H4: Caso Feliz (Escenario 2)`<br>`src/lib/shifts/queries.test.ts` → `respeta excepción de día libre forzado (isFreeDay=true)` | **OK** |
| **H4 · Escenario 3 (Caso límite)**: Marcaje tras vencimiento de contrato (`contractEndDate` superado) muestra sin turno programado y clasifica el marcaje como `NO_SHIFT` (sin tardanza); soporte de turnos nocturnos (`+1 día`). | `tests/qa-turnos-recurrencia.test.ts` → `QA - H4: Caso Límite (Escenario 3 y Turno Nocturno)`<br>`src/lib/domain/contract-schedule.test.ts` → `proyecta correctamente turnos nocturnos que cruzan medianoche` | **OK** |
| **H5 · Escenario 1 y 2**: Visualización del horario contractual en `/admin/empleados` con plantilla, días, rango horario y vigencia (`"Por tiempo indefinido"`, `"Hasta DD/MM/AAAA"`, alerta `"Contrato vencido"` o `"Sin turno base"`). | `tests/qa-turnos-recurrencia.test.ts` → `QA - H5: Caso Feliz` y `Caso Límite`<br>`src/lib/ui/shift-text.test.ts` → `employeeContractPresentation cubre sin contrato, indefinido, con fecha de término y vencido` | **OK** |
| **H6 · Escenario 1 (Seguridad / Alcance)**: Rol `SUPERVISOR` restringido estrictamente a empleados activos de su sucursal en UI y bloqueado con `FORBIDDEN` / `PAST_DATE` en `saveContractSchedule` y `revertToContractShift`. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H6: Caso Feliz` y `Caso Límite`<br>`src/app/admin/turnos/actions.test.ts` → `supervisor bloqueado al intentar asignar contrato a colaborador de otra sucursal` | **OK** |
| **H7 · Escenario 1**: Acción `"Restablecer a turno contractual"` en el menú de celda M1 (`revertToContractShift`) elimina la excepción puntual y restaura reactivamente la proyección del contrato base. | `tests/qa-turnos-recurrencia.test.ts` → `QA - H3 y H7: Caso Feliz (H7 / H3 Escenario 3)`<br>`src/app/admin/turnos/actions.test.ts` → `revertToContractShift elimina la excepción puntual` | **OK** |
| **UX / Design System / WCAG 2.1 AA**: Cero `dark:`, `zinc-*`, `slate-*`, `gray-*` ni hex fijos; uso de `tabular-nums`, `min-h-11` (≥ 44 px), `role="alert"`, `aria-invalid`, `aria-describedby` e insignias con ícono + texto. | `tests/qa-turnos-recurrencia.test.ts` → `QA - UX, Design System y Accesibilidad WCAG 2.1 AA`<br>`src/lib/ui/contrast.test.ts` | **OK** |

---

## 3. Bugs Encontrados

No se encontraron bugs funcionales, de seguridad, de tipos ni de accesibilidad.

---

## 4. Veredicto Final

**APROBADO**
