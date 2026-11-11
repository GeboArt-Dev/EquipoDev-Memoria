---
tags: [checkin, dev, etapa-2]
fecha: 2026-11-10
---
# Dev - Etapa 2: tablas, modales y lotes

Inicio: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[Spec - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes]]

## Matriz de criterios
| Criterio | Estado | Archivos |
|---|---|---|
| CA-2.1.1 Renombrado y ruta /admin/colaboradores (empleados sirve la misma vista) | Hecho | `src/lib/admin/modules.ts`, `sidebar.tsx`, `command-palette.tsx`, `colaboradores/page.tsx`, `empleados/page.tsx`, enlaces en `admin/page.tsx` y `turnos/empty.tsx` |
| CA-2.1.2 Tabla inicial + CTA Agregar en modal (Colaboradores, Sucursales) | Hecho | `empleados/collaborators-table.tsx`, `sucursales/branches-table.tsx` |
| CA-2.1.3 Editar en modal; Eliminar con confirmación, integridad y AuditLog | Hecho | `empleados/actions.ts` (deleteEmployee: físico o baja lógica), `sucursales/actions.ts` (deleteBranch: físico o desactivación) |
| CA-2.2.1 Tabla por defecto en /admin/turnos, buscador, filtros Sucursal/Horario/Estado, selector Tabla/Calendario | Hecho | `turnos/board.tsx`, `collaborators-shifts-table.tsx`, `lib/shifts/queries.ts`, `week-view.ts` |
| CA-2.2.2 Hover de fila y CTAs Ver/Editar en modal | Hecho | `collaborators-shifts-table.tsx`, `collaborator-shift-modal.tsx` |
| CA-2.2.3 Checkboxes + lote (turno, día libre, sucursal) transaccional y auditado | Hecho | `bulk-shift-dialog.tsx`, `turnos/actions.ts` (bulkProcessShifts), `lib/admin/shift-validation.ts` |
| Alcance: cambio de estado en lote | Pendiente | No implementado; los CA solo exigen sucursal |

## Cambios de esta sesión
Corregidos 3 errores de tsc y la suite fallida (`board-table.test.tsx`: mock de `server-only`, tipo `ContractStatus`; `bulk-shift-dialog.tsx`: mensaje por defecto). Enlaces residuales a /admin/empleados actualizados. 3 tests nuevos de bulk (aislamiento multi-tenant, validación de entrada, ASSIGN_CONTRACT_SCHEDULE).

## Resultados
- vitest: 112 archivos, 1644 tests pasando, 0 fallos.
- tsc --noEmit: 0 errores.
- eslint: 4 errores y 30 warnings, todos preexistentes y ajenos (asistencia/page.tsx, marcar/geo-radar.tsx, command-palette.tsx efectos setState en líneas no tocadas).
- Sin migraciones Prisma requeridas. Sin commit.

## Pendientes
- Estado Activo/Inactivo en lote (alcance de Spec, sin CA).
- Deuda lint preexistente en command-palette (react-hooks/set-state-in-effect).

## Remediación QA-E2-01
- `deleteBranch` (`sucursales/actions.ts`): ya no hay rama de "desactivación" (Branch no tiene `active`). Cuenta todas las relaciones reales del schema (employees, punches, devices, deviceEnrollmentTokens) más `User.branchId` (alcance de supervisor, sin relación Prisma, filtrado por companyId). Shifts no tienen relación con Branch.
- Con historial: no modifica nada, no desvincula colaboradores, no audita; devuelve error con conteos y la instrucción de reasignar. Sin historial: borrado físico y `branch.delete` en transacción.
- UI (`branches-table.tsx`): el texto del modal describe el bloqueo; el error se muestra en el diálogo. Eliminado `deactivated` del estado.
- Tests: mocks sin `active`; el `it.fails` pasó a `it` normal; nuevos casos de bloqueo por supervisores y por marcajes/dispositivos.
- QA-E2-02: `colaboradores/page.tsx` reexporta page y metadata; eliminado `id: undefined` en empleados/page.tsx.
- Resultados: vitest 115 archivos / 1675 tests OK; tsc 0 errores; lint 4 errores y 30 warnings preexistentes; `next build` OK. Sin migración.

## Remediación CR ronda 1
Resultados: vitest 115 archivos / 1721 tests OK; tsc 0 errores; lint 0 errores (los 4 preexistentes se resolvieron en [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - lint-errores-preexistentes|Fix lint]]) (ajenos) y 29 warnings (antes 30; M5 desaparece, sin warnings nuevos); `next build` OK. Sin migración, sin commit.

| Hallazgo | Fix | Test |
|---|---|---|
| B1 PII/salario en directorio | `queries.ts` select y `CollaboratorShiftRow` sin email, sex, birthDate, salary*, hireDate; el modal ya no edita email | `queries.test.ts` (B1) |
| B2 quickSave sin zod | `quickSaveCollaboratorInput` `.strict()` (reutiliza `employeeSchema.shape`), `lockEmployees`, baja vía helper | `actions.test.ts` quickSave (8 entradas inválidas, baja, tenant) |
| B3 baja duplicada | `lib/shifts/deactivate-employee.ts` (`deactivateEmployeeTx`) usado en setEmployeeActive, deleteEmployee y quickSave | `empleados/actions.test.ts`, `actions.test.ts` |
| B4 conteo de relaciones | `deleteEmployee` cuenta punches, assignments, publishedShifts, requests, payrollItems, payrollAdjustments dentro del `$transaction` tras `lockEmployees`; borrado con `deleteMany` por companyId | `empleados/actions.test.ts` (it.each por relación), qa-etapa2 |
| B5 publishInstantly | `applyBatchCells` llama `publishInstantly` | `actions.test.ts` (B5 x3, incluye supervisor) |
| B6 PAST_WEEK/activos | Rechazo si `addDays(monday,6) < today`; solo activos, omitidos reportados | `actions.test.ts` (B6 x3) |
| I1 N+1 | `findMany` + `deleteMany` + `createManyAndReturn` | `actions.test.ts` (1 sola llamada) |
| I2 solapes y before | `decideAssign` con vecinos; todo o nada; `before` en bitácora | `actions.test.ts` (I2 x2) |
| I3 bitácora | `auditMany` una entrada por celda/colaborador. `daysOfWeek` del horario contractual se elimina: el modelo no guarda días por colaborador (salen de la plantilla) | `actions.test.ts` |
| I4 directorio | `DIRECTORY_LIMIT=500` (+1 para detectar), `directoryTruncated` y aviso en la tabla; turnos por empleado (no por sucursal seleccionada); sin `.catch` | `queries.test.ts`, `board-table.test.tsx` |
| I5 táctiles | `[@media(hover:hover)_and_(pointer:fine)]` en lugar de `sm:` | `board-table.test.tsx` |
| I6 Eliminar sucursal | Solo ADMIN/SUPER_ADMIN (`canDelete`), igual que `deleteBranch`; HR edita pero no elimina. `deleteEmployee` sí permite HR (gestiona personal) | `branches-table.test.tsx` |
| I7 auditoría/revalidate | before/after con email omitido por B1, fieldWorker y fechas de contrato; `revalidateAdminViews()` fuera de la TX | `actions.test.ts` (I7) |
| M1 | Editar solo con `canManageTemplates` | `board-table.test.tsx` |
| M2 | `lib/admin/revalidate.ts` único, sin try/catch | todos los de acciones |
| M3 | Guardas `"x" in tx` eliminadas | suites de acciones |
| M4 | Sin códigos de respaldo EMP-n | `queries.test.ts`, `board-table.test.tsx` |
| M5 | `branchDefaults` eliminado | lint |

Pendiente: paginación del directorio en servidor (hoy tope 500 con aviso); cambio de estado en lote (decisión del dueño).

## Remediación CR ronda 2
Resultados: vitest 115 archivos / 1735 tests OK; tsc 0 errores; lint 0 errores y 29 warnings (los mismos de antes, ninguno nuevo); `next build` OK. Sin commit, migración ni stash.

| Hallazgo | Fix | Test |
|---|---|---|
| N1 (bloqueante) contrato reiniciado al guardar | Modal inicializa `templateId` con `contract?.templateId ?? ""`. `quickSave` toca el contrato solo si cambian plantilla o fin respecto al estado actual; si cambia y `addDays(monday,6) < today` devuelve PAST_WEEK; quitar plantilla limpia el contrato; cambio de plantilla fija `scheduleStartDate` al lunes | `actions.test.ts`: nombre no cambia scheduleStartDate, sin contrato no crea contrato, lunes pasado + cambio = PAST_WEEK (plantilla y fin), semana vigente, limpiar |
| N2 fin de contrato | `refineContractEnd` (obligatorio si no indefinido, >= lunes) en quickSave y lote; el lote además valida contra el lunes por defecto | `actions.test.ts` (N2 x4) |
| N3 esquema del lote | ASSIGN_CONTRACT_SCHEDULE sin `daysOfWeek` ni `branch`, `.strict()`; el diálogo ya no envía `daysOfWeek` | `actions.test.ts` (N3 x3) |
| N4 baja duplicada | `deactivateEmployeeTx` filtra `active: true`: baja repetida no audita ni toca turnos | `empleados/actions.test.ts` (N4) |

## Remediación CR ronda 3
Resultados: vitest 115 archivos / 1744 tests OK; tsc 0 errores; lint 0 errores y 29 warnings (sin nuevos); `next build` OK. Sin commit, migración ni stash. R3-M1 (concurrencia optimista) queda en Pendientes.

| Hallazgo | Fix | Test |
|---|---|---|
| R3-I1 contrato vencido bloquea edición | Se quitó el superRefine del esquema de quickSave; el servidor exige término y término >= lunes solo si cambian plantilla o fin | `actions.test.ts`: vencido + nombre = ok sin tocar contrato; N2 ahora server-side |
| R3-I2 quitar contrato borra historial | Quitar = cerrar vigencia (`contractEndDate = lunes - 1`), conserva plantilla e inicio; si el contrato empieza en la semana visible o después (`closeDate < inicio`) no hay historial proyectado y se limpia; un fin previo no se extiende; PAST_WEEK si la semana es pasada. `isDateInContract`/`resolveEffectiveShift` ya respetan `contractEndDate` (los reportes los usan). El modal pide confirmación con `Dialog` (no `confirm()`) | `actions.test.ts` (4 casos), `contract-schedule.test.ts` (proyección histórica), `board-table.test.tsx` (confirmación obligatoria y texto) |
| R3-M2 fin < inicio actual | Si solo cambia el fin, se valida `endRequested >= scheduleStartDate` | `actions.test.ts` |

## Remediación CR ronda 4
Resultados: vitest 115 archivos / 1753 tests OK; tsc 0 errores; lint 0 errores y 29 warnings (sin nuevos); `next build` OK. Sin commit, migración ni cambios de schema. El versionado del contrato sigue en Pendientes.

| Hallazgo | Fix | Test |
|---|---|---|
| R4-I1 reabrir contrato cerrado reproyecta el hueco | Si el fin actual es <= lunes-1 y cambia el fin (indefinido o ampliación), se trata como contrato nuevo: `scheduleStartDate = lunes`, con PAST_WEEK. Costo conocido: el historial previo al cierre deja de proyectarse al reabrir (se resuelve con el versionado pendiente) | `actions.test.ts` (indefinido, ampliar, PAST_WEEK) validado con `isDateInContract` y `resolveEffectiveShift` |
| R4-I2 contrato cerrado se ve como vigente | `queries.ts` usa `evaluateContractStatus`: expirado => "Horario cerrado el dd/mm", sin `primaryTemplateId` ni `contractSchedule`; tabla: `rowHasSchedule` lo clasifica "Sin horario" en filtros, sin "Plantilla fija"; modal no preselecciona plantilla; el servidor no trata "quitar" un contrato ya cerrado como cambio (sin PAST_WEEK ni escritura) | `queries.test.ts`, `board-table.test.tsx`, `actions.test.ts` |
| R4-M1 fin precargado anterior al lunes | `shouldResetContractEnd`: al cambiar plantilla reinicia a indefinido y fin vacío | `board-table.test.tsx` |

## Ajuste final: contratos no reabribles
Decisión del dueño (ver Decision - baja-colaborador-solo-por-novedad, "Ampliación"). Versión 0.1.0 → 0.2.0 (package.json, package-lock.json, README del repo y README canónico del vault con entrada 0.2.0 y limitaciones).
- `quickSaveCollaboratorAndSchedule`: con contrato cerrado, cambiar solo el fin (ampliar o indefinido sin elegir plantilla) devuelve `CONTRACT_CLOSED` ("El horario contractual está cerrado y no puede reabrirse. Asigna un nuevo horario...") sin escrituras. Elegir cualquier plantilla, incluida la misma, es contrato nuevo: `scheduleStartDate = lunes` y PAST_WEEK en semana pasada.
- Modal: con contrato cerrado y sin plantilla elegida los controles de vigencia no se muestran (se habilitan al elegir plantilla) y aparece texto de ayuda.
- `saveContractSchedule` y ASSIGN_CONTRACT_SCHEDULE del lote solo asignan una plantilla con `scheduleStartDate = lunes` y PAST_WEEK, es decir, siempre crean contrato nuevo y no prorrogan uno cerrado: sin cambios.
- Tests: `actions.test.ts` (reabrir indefinido y ampliar = CONTRACT_CLOSED sin escrituras; misma u otra plantilla = contrato nuevo validado con `isDateInContract`/`resolveEffectiveShift`; PAST_WEEK).
