---
tipo: qa
proyecto: CheckIn
etapa: 2
fecha: 2026-11-10
veredicto: APROBADO
tags: [checkin, qa, etapa-2]
---

# QA - Etapa 2: tablas, modales y lotes

Inicio: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[Spec - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes]] · Dev: [[Dev - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes]]

## Resultados medidos (verificados por QA)
- `npx vitest run`: 115 archivos, 1674 tests, 0 fallos (dev reportaba 112/1644; +3 archivos y +30 tests son los de QA).
- `npx tsc --noEmit`: 0 errores.
- `npm run lint`: 4 errores, 30 warnings. Confirmados preexistentes: el diff de `command-palette.tsx` contra HEAD solo cambia 3 cadenas (título, descripción, href del módulo); los errores `set-state-in-effect` (líneas ~38, 130, 135) están en efectos no tocados. `asistencia/page.tsx` y `marcar/geo-radar.tsx` no tienen diff.
- `npx next build`: compila y genera rutas correctamente (sin BD de producción).

## Matriz de criterios
| Criterio | Evidencia (código / test) | Resultado |
|---|---|---|
| CA-2.1.1 Menú, títulos y ruta `/admin/colaboradores`; `/admin/empleados` sigue sirviendo | `modules.ts` (href y matcher de rutas legado), `sidebar.tsx`, `colaboradores/page.tsx` reexporta `empleados/page`; `modules.test.ts`; build lista ambas rutas | OK |
| CA-2.1.2 Tabla inicial sin formulario fijo + CTA "+ Agregar" en modal (ambos módulos) | `collaborators-table.tsx` (L234, modal L536), `branches-table.tsx`; `collaborators-table.test.tsx`, `branches-table.test.tsx` | OK |
| CA-2.1.3 Editar en modal; Eliminar con confirmación, integridad y AuditLog | Colaboradores: `deleteEmployee` (físico sin historial / baja lógica con historial, `employee.delete`/`employee.deactivate`), tests de dev + 9 de QA. Sucursales: `deleteBranch` físico OK; rama con dependientes defectuosa (QA-E2-01) | FALLA (sucursales) |
| CA-2.2.1 Tabla por defecto, buscador, filtros Sucursal/Horario/Estado, conmutador a calendario | `board.tsx`, `collaborators-shifts-table.tsx` (aria-labels de filtros); `board-table.test.tsx` | OK |
| CA-2.2.2 Hover sombrea fila y revela CTAs Ver/Editar en modal | `collaborators-shifts-table.tsx` L387 `group hover:bg-surface-muted/70`, L455 CTAs `sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100` (accesible por teclado y visible en móvil); test del modal | OK |
| CA-2.2.3 Checkboxes individual/maestro + lote (turno, día libre, sucursal) transaccional y auditado | `bulkProcessShifts` en `$transaction`, `auditMany`/`audit`; tests dev + QA (aislamiento, payload, rollback) | OK |
| Alcance: cambio de estado en lote | No implementado (declarado por dev; sin CA) | No bloqueante |

## Tests añadidos por QA (30 tests, todos en verde)
- `src/app/admin/turnos/actions.qa-etapa2.test.ts` (15): payload malformado (null, string, número, array, objeto vacío, ids vacíos) sin tocar BD; id ajeno rechaza el lote completo en CHANGE_BRANCH, ASSIGN_FREE_DAY y ASSIGN_CONTRACT_SCHEDULE; sucursal destino de otra empresa; escritura acotada por `companyId`; fallo de auditoría propaga el error (rollback) sin éxito; máximo 201 ids.
- `src/app/admin/empleados/actions.qa-etapa2.test.ts` (10): id vacío, aislamiento por `companyId`, baja lógica por cada tipo de historial (marcajes, turnos, publicados, nómina) sin delete físico, rollback si falla la auditoría.
- `src/app/admin/sucursales/actions.qa-etapa2.test.ts` (5): id vacío, aislamiento, sin borrado físico con marcajes, y `it.fails` que documenta QA-E2-01 (pasará a fallar cuando se corrija: retirar `.fails`).

## Defectos
**QA-E2-01 (Media) - `deleteBranch` no desactiva ni protege la sucursal con historial.** `src/app/admin/sucursales/actions.ts` ~L105-150; `prisma/schema.prisma` L168 (`model Branch` sin campo `active`).
- Pasos: como ADMIN, eliminar una sucursal con colaboradores, marcajes o dispositivos.
- Esperado: la sucursal queda realmente inactiva/bloqueada o el usuario es informado sin efectos ocultos (CA-2.1.3: protección de integridad referencial).
- Obtenido: como `Branch` no tiene `active`, la rama `update({active:false})` nunca corre. Con colaboradores se les pone `branchId = null` en silencio (efecto colateral masivo sin confirmación específica) y la sucursal sigue existiendo; con solo marcajes/dispositivos no cambia nada. En ambos casos se audita `branch.deactivate` con `after.active:false` (registro falso) y se devuelve `deactivated:true`/mensaje de éxito. Además `counts.shiftAssignments` no se selecciona, así que `shiftsCount` es siempre 0 (código muerto). Los tests de dev lo ocultan porque sus mocks inventan un `active`.
- Corrección sugerida: bloquear con mensaje claro ("tiene N colaboradores / marcajes") o agregar `Branch.active` por migración (requiere autorización del dueño); no desvincular colaboradores sin confirmación explícita; auditar solo lo que realmente ocurre.

**QA-E2-02 (Baja) - Observaciones menores.** `colaboradores/page.tsx` y `empleados/page.tsx` comparten un `metadata` duplicado; `empleados/page.tsx` usa `where: { id: undefined, companyId }` en branches (inocuo, ruido). Estado Activo/Inactivo en lote pendiente (declarado).

## Calidad visual y accesibilidad (revisión estática)
Tablas con checkbox maestro e individual con `aria-label`, filtros con `aria-label`, CTAs visibles por foco, estados vacío y de carga (Spinner/Suspense) presentes. Sin verificación visual en navegador (no ejecutada).

## Veredicto: RECHAZADO
Un defecto Media (QA-E2-01) incumple la protección de integridad de CA-2.1.3 en Sucursales y genera auditoría falsa. Vuelve al paso 5 (backend-dev). El resto de criterios queda OK.

## Re-validación
- QA-E2-01: CORREGIDO. `deleteBranch` bloquea con conteos (employees, punches, devices, deviceEnrollmentTokens y `User.branchId` vía `db.user.count` acotado por companyId), sin desvincular ni auditar deactivate; sin dependencias borra y audita `branch.delete` en transacción. Verificado contra `prisma/schema.prisma`: las únicas relaciones con FK a Branch son Employee, Punch, Device (SetNull) y DeviceEnrollmentToken (Cascade), todas contadas; `User.branchId` (sin relación declarada) se cuenta aparte; `ShiftAssignment` no tiene relación con Branch (confirmado). `deactivated` ya no aparece en el código.
- QA-E2-02: CORREGIDO. `colaboradores/page.tsx` reexporta `default, metadata`; `id: undefined` eliminado.
- Ejecución independiente: vitest 115 archivos / 1675 tests OK; tsc 0 errores; lint 4 errores y 30 warnings (mismos preexistentes); next build compila OK.
- Nota menor: `onDelete: Cascade` de DeviceEnrollmentToken queda moot porque ahora se bloquea antes.

### Veredicto final: APROBADO

## Re-validación ronda 2 (remediación CR B1-B6, I1-I7, M1-M5)
Ejecución propia: vitest 115 archivos / 1721 tests OK; tsc 0 errores; lint 0 errores y 29 warnings (los 4 errores preexistentes ya no aparecen: los corrigió el otro agente en paralelo); next build compila OK.
Integridad del árbol: `git stash list` solo contiene 2 stashes antiguos ajenos a esta sesión (WIP ADR 014 y GitHub Desktop); el del dev quedó popeado. Sin marcadores de conflicto (`grep '^<<<<<<<\|^>>>>>>>' src` vacío). `git status` coincide con el alcance de la Etapa 2 más los nuevos `lib/shifts/deactivate-employee.ts` y `lib/admin/revalidate.ts`.
Cobertura previa: mis 3 archivos `actions.qa-etapa2.test.ts` siguen íntegros y pasan (33 tests); los tests reescritos de lote y deleteEmployee conservan aislamiento multi-tenant, validación, rollback y auditoría de CA-2.1.3/2.2.3.

| Punto | Evidencia independiente | Resultado |
|---|---|---|
| B1 PII/salario | El `select` del directorio (`queries.ts` ~L318-327) solo trae code, cedula, nombres, branch, fieldWorker y contrato; `CollaboratorShiftRow` (`week-view.ts` L59) no tiene email/sex/birthDate/salary/hireDate; el modal y la tabla no los referencian; test B1 | OK |
| B4 conteo Cascade | En el schema, Employee tiene Cascade con ShiftAssignment, PublishedShift, Punch, Request, PayrollItem, PayrollAdjustment y EmployeeInvitation. `deleteEmployee` cuenta las 6 primeras dentro del `$transaction` tras `lockEmployees` y borra explícitamente las invitaciones; Device es SetNull | OK |
| B5 publishInstantly | `applyBatchCells` llama `publishInstantly`, que usa `instantCells` (solo ADMIN/HR/SUPER_ADMIN, nunca SUPERVISOR); tests B5 x3 incluido supervisor (`processed 0`, sin `syncPublished`) | OK |
| B6 PAST_WEEK / inactivos | `actions.ts` L850 rechaza `addDays(monday,6) < today`; solo activos, omitidos no se actualizan ni auditan; 3 tests | OK |
| I2 solape | `decideAssign` con vecinos; test: OVERLAP sin `createManyAndReturn`, `deleteMany` ni `auditMany` | OK |
| I3 auditoría | `auditMany` una entrada por celda (ShiftAssignment) o por colaborador, con before/after | OK |
| I4 tope 500 | `take: DIRECTORY_LIMIT+1`, `directoryTruncated`, aviso en la tabla; turnos consultados por `employeeId` del propio colaborador (resumen correcto entre sucursales); sin `.catch` | OK |

Observación menor (no bloqueante): la cédula sí llega al cliente en el directorio, pero la Spec la exige como columna de la tabla.

### Veredicto ronda 2: APROBADO

## Re-validación ronda 3 (CR N1-N4)
Ejecución propia: vitest 115 archivos / 1735 tests OK; tsc 0 errores; lint 0 errores y 29 warnings; next build OK. `git stash list` solo tiene los 2 stashes antiguos ajenos; sin marcadores de conflicto.

| Hallazgo | Evidencia | Resultado |
|---|---|---|
| N1 solo nombre no toca contrato | `quickSaveCollaboratorAndSchedule` compara plantilla y fin pedidos contra los actuales (`templateChanged`/`endChanged`); si no cambian, reescribe los valores existentes. Modal inicia con `contract?.templateId ?? ""`. Test: nombre con contrato y lunes pasado conserva `scheduleStartDate` | OK |
| N1 sin contrato + turnos manuales | Con `""` y contrato nulo no hay cambio; `endChanged` exige plantilla. Test dedicado | OK |
| N1 semana pasada | Cambio de plantilla o de fin con `addDays(monday,6) < hoy` devuelve PAST_WEEK antes de cualquier escritura; 2 tests | OK |
| N2 | `refineContractEnd` en quickSave y en el lote (fin obligatorio si no es indefinido y no anterior al lunes) | OK |
| N3 | Lote ASSIGN_CONTRACT_SCHEDULE `.strict()`; rechaza `daysOfWeek`, `branch` y campos desconocidos (tests) | OK |
| N4 | `deactivateEmployeeTx` usa `updateMany({active:true})` y devuelve false si ya estaba inactivo: sin bitácora ni borrado de turnos, sin error. `setEmployeeActive(id,false)` sobre inactivo es no-op limpio (test); reactivar sigue auditando `employee.activate`. `deleteEmployee` de un inactivo con historial no falla (el helper es no-op y devuelve el mensaje de baja protegida) | OK |

Riesgo documentado (no bloqueante, Bajo): quitar el contrato es una acción de un solo paso. En el modal basta elegir "Sin horario contractual fijo" y guardar; sin confirmación, y la limpieza no pasa por PAST_WEEK (ni siquiera en semana pasada). No ocurre por defecto cuando hay contrato (el select inicia con la plantilla vigente), pero sí puede darse (a) por selección involuntaria, (b) si el contrato cambió en otra sesión tras cargar el directorio (el modal envía "" frente a una plantilla actual en BD y la limpia en silencio, sin control de concurrencia) y (c) si hay datos inconsistentes (`shiftTemplateId` sin `scheduleStartDate`: `toContractConfig` devuelve null y el modal lo trata como sin contrato). Mitigación sugerida: confirmación al quitar o enviar la plantilla esperada para detectar cambios.

### Veredicto ronda 3: APROBADO

## Re-validación ronda 4 (CR R3-I1, R3-I2, R3-M2)
Ejecución propia: vitest 115 archivos / 1744 tests OK; tsc 0 errores; lint 0 errores y 29 warnings; next build OK. 2 stashes antiguos ajenos; sin marcadores de conflicto.

| Punto | Evidencia | Resultado |
|---|---|---|
| R3-I1 contrato vencido editable | `quickSaveCollaboratorInput` ya no lleva `superRefine`; las reglas de fin se aplican en el servidor solo cuando el contrato cambia. Un fin igual al actual no cuenta como cambio, así que cambiar el nombre no toca el contrato. Test "contrato vencido + cambio de nombre" | OK |
| R3-I2 quitar = cerrar vigencia | `actions.ts` `closeDate = lunes - 1`; conserva plantilla e inicio (test). Limpia por completo solo si `closeDate < scheduleStartDate` o no hay inicio (test). No extiende un fin anterior: solo cierra si `currentEnd === null \|\| currentEnd > closeDate` (test). Semana pasada devuelve PAST_WEEK antes de escribir (test) | OK |
| R3-I2 reportes | `report-queries.ts` L229-240 arma `ContractConfig` con `scheduleStartDate` y `contractEndDate`; `reports-engine.ts` L204 usa `resolveEffectiveShift`, que usa `isDateInContract` (inicio y fin inclusivos; tests en `contract-schedule.test.ts`). Por eso el historial hasta `lunes-1` se sigue proyectando y desde el lunes ya no | OK |
| R3-I2 confirmación | El modal exige confirmación con `Dialog` ("¿Quitar el horario contractual?") vía `needsContractRemovalConfirmation`; no usa `confirm()`; tests | OK |
| R3-M2 | Si solo cambia el fin, se rechaza un fin anterior a `scheduleStartDate`; test | OK |

Observación menor: al quitar un contrato, la semana visible solo puede ser vigente o futura (PAST_WEEK en otro caso), lo cual es coherente. El riesgo de la ronda 3 (quitar sin confirmación o por selección involuntaria) queda mitigado por el diálogo; el caso de edición concurrente sigue sin control de versión (Bajo, no bloqueante).

### Veredicto ronda 4: APROBADO

## Re-validación ronda 5 (CR R4-I1, R4-I2, R4-M1)
Ejecución propia: vitest 115 archivos / 1753 tests OK; tsc 0 errores; lint 0 errores y 29 warnings; next build OK. 2 stashes antiguos ajenos; sin marcadores de conflicto.

| Punto | Evidencia | Resultado |
|---|---|---|
| R4-I1 reabrir | `quickSave`: `alreadyClosed = fin <= lunes-1`; si se reabre (indefinido o ampliación sin cambiar plantilla) `scheduleStartDate = lunes`, con control PAST_WEEK previo y validación de fin >= lunes. El hueco entre el cierre y el lunes no se proyecta. Tests: reabrir indefinido en semana posterior, y PAST_WEEK en semana pasada | OK |
| R4-I2 vista | `queries.ts` usa `evaluateContractStatus(contract, monday)`: expirado => "Horario cerrado el dd/mm", sin `primaryTemplateId` ni `contractSchedule`; `rowHasSchedule` lo cuenta como "Sin horario" en los filtros; el modal no preselecciona plantilla; tests en queries y board-table | OK |
| R4-I2 quitar un contrato ya cerrado | Con `alreadyClosed`, "quitar" no entra a ningún cambio: sin PAST_WEEK, sin cierre falso, solo se guardan los demás campos (nombre) | OK |
| R4-M1 | `shouldResetContractEnd` reinicia a indefinido y fin vacío al cambiar plantilla; test | OK |

### Costo de R4-I1: ¿pérdida nueva o preexistente?
Es cierto: al reabrir, `scheduleStartDate` pasa a ser el lunes, así que `isDateInContract` deja de cubrir el tramo anterior (inicio original a cierre) y los reportes (`report-queries.ts` -> `resolveEffectiveShift`) ya no proyectan ese historial con el horario contractual; los marcajes y turnos manuales (ShiftAssignment) siguen intactos. No es una pérdida nueva: en HEAD, `saveContractSchedule` hace `updateMany({ shiftTemplateId, scheduleStartDate: monday, contractEndDate })` en cada asignación, también al cambiar de plantilla o reasignar la misma, y el modelo guarda un único contrato por colaborador sin versionado. La misma pérdida de proyección anterior ya ocurría con cada cambio de plantilla. Solo se acota: se aplica únicamente al reabrir un contrato ya cerrado (ampliar un contrato vigente no mueve el inicio). La solución de fondo es el versionado de contratos (pendiente en Pendientes).

### Veredicto ronda 5: APROBADO

## Re-validación ronda 6 (contratos no reabribles, versión 0.2.0)
Ejecución propia: vitest 115 archivos / 1755 tests OK; tsc 0 errores; lint 0 errores y 29 warnings; next build OK. Sin marcadores de conflicto.

| Punto | Evidencia | Resultado |
|---|---|---|
| Sin ruta para reabrir/prorrogar un contrato cerrado | `quickSave`: con `alreadyClosed` y sin plantilla elegida devuelve `CONTRACT_CLOSED` antes de escribir (tests: indefinido y ampliar fin, sin `updateMany` ni `audit`). Elegir plantilla (incluso la misma) es contrato nuevo desde el lunes, con PAST_WEEK. `saveContractSchedule` y el lote ASSIGN_CONTRACT_SCHEDULE exigen `templateId`, fijan `scheduleStartDate = lunes`, validan PAST_WEEK y escriben siempre un contrato nuevo; no existe otro escritor de `contractEndDate` en `src` | OK |
| R3-I1 ajustado (`templateId: ""`) | Contrato vencido + cambio de nombre: ok, conserva plantilla, inicio y fin, sin consultar plantillas; "quitar" un contrato ya cerrado es no-op | OK |
| README | `README.md` del repo y `Documentacion/README.md` del vault contienen la sección "Cambios 0.2.0: Etapa 2" que describe lo entregado (tablas, modales, lote, bloqueo de eliminación, contratos no reabribles, limitaciones). Coincide con el código | OK |
| Versión | `package.json` y `package-lock.json` (raíz y `packages[""]`) en 0.2.0; README cita 0.2.0 | OK |

Observaciones menores (no bloqueantes): (1) la sección del README no añade filas a la tabla "Referencia Técnica de Funciones y Hooks" para las funciones nuevas (`bulkProcessShifts`, `deactivateEmployeeTx`, `quickSaveCollaboratorAndSchedule`, `revalidateAdminViews`, `needsContractRemovalConfirmation`, `shouldResetContractEnd`); (2) `alreadyClosed` se evalúa respecto al lunes visible: un contrato que vence esta semana y se mira desde una semana futura se trata como cerrado (solo se reemplaza con plantilla), coherente con la decisión del dueño.

### Veredicto ronda 6: APROBADO
