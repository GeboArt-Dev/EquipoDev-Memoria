---
tipo: implementacion
proyecto: CheckIn
etapa: 3A
version: 0.3.0
fecha: 2026-11-12
tags: [checkin, dev, etapa-3a]
---
# Dev: Etapa 3A backend (hito 1, v0.3.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]]

Estado: **hito parcial, sin commits.** vitest 2179 en verde (7 omitidos: integración sin `CHECKIN_TEST_DB_URL`), test:flight 5/5, tsc 0 errores, eslint 0 errores. Migraciones validadas en BD desechable `checkin_3a_tmp` (ya borrada): `migrate deploy` desde cero (16 migraciones), `migrate diff` vacío, integración 5/5 contra Postgres real. No se tocó `checkin` ni `checkin_staging`.

## Hecho
- **B1/M1** `20261113000000_e3a_columns`: columnas aditivas; retiro del legado (DELETE de ajustes LATE_DEDUCTION, enum recreado, DROP `lateDeduction`, `lateMinutes`, `lateDeductionTotal`); CHECK de concesión HR.
- **B2/M2** `20261113010000_e3a_employment_model`: 6 tablas, `btree_gist`, EXCLUDE sin solapes, trigger de inmutabilidad con override por Novedad, contención diferida, CHECK de SALUD cifrada y de actor humano, RLS.
- **M3** `20261113020000_e3a_backfill`: periodos, tramos y bajas LEGACY, idempotente, con verificación. **Sin probar con el oráculo** (B4 pendiente).
- **B3** dominio puro: `domain/termination/{catalog,legal-rules,ordinals,visibility}`, `domain/employment/{periods,schedule-segments}`, `domain/payroll/{proration,attendance-warnings,employee-service}`. Ordinales Art. 88 (19) y 97 (14) contrastados con el PDF.
- **B13** `src/lib/flags.ts` + `.env.example` (`CHECKIN_FLAG_NOVEDADES`, `CHECKIN_FLAG_PAYROLL_PRORATION`, `NOVEDAD_ENCRYPTION_KEY`, `CRON_SECRET` sin valores).
- **B14** retiro del legado en motor, acciones, consultas, reportes y UI; test de arquitectura implícito (0 apariciones en `src/`); se eliminaron `qa-devfix-022-r3` y `qa-devfix-022` (solo cubrían el legado) y se adaptaron los demás.
- **B15/B16** prorrateo (23.83/11.91/5.5, `PRORATION_RULES_VERSION`, snapshot en `PayrollItem`, `regularAmountOverride`), avisos persistidos, `warningsSummary` en `getPeriodDetail`, cierre con `acknowledgeAttendanceWarnings` + `warningsNote` (`payroll.close.warnings_ack`). Q8 ejemplos 1 a 12 en `domain/payroll/proration.test.ts`. En el modo transitorio (colaborador sin periodos) no se prorratea.
- **B5 parcial:** la nómina incluye por solape de `ServicePeriod` (transición: sin periodos, criterio 0.2.1) y lee `partialPeriod` (M-2 del CR 0.2.5 resuelto).
- **M-1** `hours.ts`: centésimas de hora hacia arriba (`ceilHours2`), tests `hours-ceil.test.ts`.
- **B6** `employment/tx.ts` (registrar con efectos completos, excepción 82.2, anular "nunca existió") y `tx-lifecycle.ts` (contrato incl. Art. 73, horario base, propagación de plantilla, reingreso con biometría, complemento, clasificación de bajas, lotes de Novedad/anulación/reingreso), `reconcile.ts`, `locks.ts` (CAS `employmentVersion`), `sensitive-details.ts` (AES-256-GCM), `errors.ts`.
- **B10** `branches/lifecycle.ts` (desactivar/reactivar, invariante última activa, suspensión de quioscos).
- **B17** `auth/health-access.ts` (concesión/retiro HR auditados, `isHealthAuthorized`).

## Contratos para frontend (funciones tipadas, aún sin server actions)
`registerTerminationTx`, `annulTerminationTx`, `registerTerminationBatchTx`, `annulTerminationsTx`, `rehireTx`, `rehireBatchTx`, `createContractTx`, `changeBaseScheduleTx`, `updateTerminationComplementTx`, `completeLegacyTerminationTx`, `deactivateBranchTx`, `reactivateBranchTx`, `grantSelfHrTx`, `revokeSelfHrTx` reciben `(tx, actor, input)` y lanzan `EmploymentError` (`toFailure` lo traduce a `{ ok:false, code, message, field?, employeeId? }`). Toda vista de Novedades debe pasar por `projectNovedadForRole`. `PeriodDetail.items[]` expone `requiresManualAdjustment` (=partialPeriod), `attendanceWarnings`, `prorationApplied`, `periodNominalAmount`, `ordinaryDaysWorked`, `dayFactor`.

## Pendiente (en orden)
1. **Server actions** con zod `.strict()` y relectura de rol/HR en BD (`employment-actions.ts`, configuración de modo de contrato, usuarios/concesión HR, sucursales) más `previewTermination*`, `previewAnnulment`, `previewRehire` (los cálculos legales de la vista previa existen en `legal-rules`).
2. **B9** guardas `NO_EMPLOYMENT`/`BRANCH_INACTIVE`/`DEVICE_SUSPENDED` en `/api/punches`, quiosco, devices y login (la BD ya tiene `Device.suspendedAt`).
3. **B8** reemplazar `setEmployeeActive`/`deleteEmployee` (USE_NOVEDAD), `saveEmployee` creando el periodo, quickSave/ASSIGN_CONTRACT_SCHEDULE y edición/archivo de plantilla hacia `changeBaseScheduleTx`/`propagateTemplateChangeTx`; test de arquitectura. **Riesgo mientras tanto:** las escrituras actuales a `Employee.active` y a la plantilla no actualizan periodos ni tramos.
4. **B5** proyección por tramos (`resolveEffectiveShift`, reportes, Turnos) y **B4** oráculo de 0 diferencias sobre `seed-e3a`; luego **B18/M4** (DROP de campos del ADR 007).
5. **B11** ruta `/api/internal/employment/reconcile` y workflow del cron; **B12** reporte de Novedades, CSV y consultas 3B (alertas Art. 73, plazos).
6. Seed con `ServicePeriod`; prueba de rendimiento del lote de 200 (hoy el lote reutiliza el camino individual: no medido); documentar `Q9` completo sobre superficies una vez existan; CR-A.
7. `PayrollAdjustment.minutes` y `ratePerMinute` siguen en el esquema (el ADR no los retira); decidir.

## Hito 2 (cerrado; vitest 2201 en verde, 11 de integración omitidos sin BD; con BD desechable 24/24; test:flight 5/5; tsc 0; eslint 0 errores)
Verificación con BD desechable `checkin_3a_tmp` (borrada): `migrate deploy` desde cero, `migrate diff` vacío, oráculo M3 con 0 diferencias sobre 50 colaboradores y 14 meses, M3 idempotente, lote de 200 en **2.2 s** (flag apagado, todo o nada verificado). Corregido un defecto real hallado por la integración: `reconcile` pasaba la fecha como instante y el cast `::date` dependía de la zona de la sesión (ahora viaja como texto).

**Hecho**
- **B8** (puente transitorio `employment/legacy-bridge.ts`): alta abre `ServicePeriod`; `setEmployeeActive` y baja con historial van por Novedad `UNCLASSIFIED` (flag apagado) o `USE_NOVEDAD` (flag encendido); reactivar = reingreso; quickSave, `saveContractSchedule` y `ASSIGN_CONTRACT_SCHEDULE` reflejan el horario en tramos; editar o archivar plantilla usa `propagateTemplateChangeTx`. Test de arquitectura en `tests/qa-3a-architecture.test.ts`.
- **B9**: `employment/guards.ts`; `/api/punches`, `/api/kiosk/punch`, `/api/kiosk/session`, `/api/devices/token` y `/pair`, login e invitación (detalle en el hito anterior). `NO_EMPLOYMENT` sustituye a `EMPLOYEE_INACTIVE`; BRANCH_INACTIVE y DEVICE_SUSPENDED responden 403 reversible sin borrar cookie (el JSON de `/api/kiosk/session` añade `blocked`).
- **Server actions** `src/app/admin/empleados/employment-actions.ts` + `src/lib/employment/{schemas,queries}.ts`. Todas devuelven `{ ok: true, ... } | { ok: false, code, message, field?, employeeId? }`, releen rol y concesión HR de la BD, usan zod `.strict()`:
  `previewTerminationAction`, `registerTerminationAction`, `updateTerminationComplementAction`, `completeLegacyTerminationAction`, `previewTerminationBatchAction`, `registerTerminationBatchAction`, `previewAnnulmentAction`, `annulTerminationsAction`, `previewRehireAction`, `rehireAction`, `rehireBatchAction`, `createContractAction`, `changeBaseScheduleAction` (supervisor solo su sucursal), `previewContractModeChangeAction`, `updateContractModeAction`, `listNovedadesAction`, `exportNovedadesCsvAction`, `grantSelfHrAccessAction`, `revokeSelfHrAccessAction`, `listHrGrantsAction`, `previewBranchDeactivationAction`, `deactivateBranchAction`, `reactivateBranchAction`, `reconcileOnLoadAction`.
  Entradas: las de ADR 020 §5.x (fechas locales `YYYY-MM-DD`, instantes ISO con zona, nota 5 a 500, `expectedVersion`/`expected` = `employmentVersion` del colaborador, o `version` de la Novedad para anular/complementar). `allowedTypes` de la vista previa ya filtra por flag y por HEALTH_AUTHORIZED; los cálculos legales (preaviso, plazo 48 h, Art. 86, Navidad) solo aparecen con el flag encendido.
- **B11**: `POST /api/internal/employment/reconcile` (401 sin `CRON_SECRET`, comparación en tiempo constante) y `.github/workflows/employment-reconcile.yml` (secretos `CRON_SECRET` y `APP_URL` en el Environment production; ninguno en el repo).
- **B12**: `listNovedades`, `novedadesCsv` (RFC 4180, neutraliza fórmulas, misma proyección por rol), `listCommunicationDeadlines`, `listExpiringContracts`, `listArt73Alerts`, `employeesWithoutContract`.
- **B4 (parcial)**: `employment/oracle.ts` y `scripts/e3a/regression-oracle.ts`; prueba de integración del backfill con 0 diferencias. El oráculo solo es válido justo después de M3 (después de una Novedad la proyección por tramos conserva el pasado a propósito: CA-3.3.14).
- **Seed**: `prisma/seed.ts` y `seed-perf.ts` crean `ServicePeriod`.
- **CR-A**: lista de rutas en [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Dev - preparacion-cr-a-no-penalizacion|Preparación de CR-A]].
- **Decisión `PayrollAdjustment.minutes` y `ratePerMinute`**: solo servían al legado LATE_DEDUCTION; quedan sin uso activo, sin camino nuevo que los lea o escriba y sin DROP (el ADR no lo retira). CR-A debe rechazar cualquier lector nuevo.

**Pendiente**
1. **B5 (proyección por tramos en `resolveEffectiveShift`, reportes, Turnos y `week-view`) y B18/M4 (DROP de `shiftTemplateId`, `scheduleStartDate`, `contractEndDate`)**: no hechos. M4 no se creó porque ~15 archivos aún leen esos campos; hasta entonces el puente mantiene los tramos coherentes. Orden: migrar lectores a `segmentOn`/`scheduledHoursOn`, borrar el puente y `deactivate-employee.ts`, correr el oráculo y crear M4.
2. Ajustes de la UI (frontend-dev, F1 a F12): consumir las acciones anteriores; `/api/kiosk/session` y el cliente del quiosco deben mapear `NO_EMPLOYMENT`, `BRANCH_INACTIVE` y `DEVICE_SUSPENDED`; `setEmployeeActive` lanza el mensaje de `USE_NOVEDAD` mientras el listado use el botón heredado.
3. Q9 completo por superficie (ficha, línea de tiempo, auditoría y eventos) cuando existan; hoy está cubierto en dominio, CSV y reporte.
4. Pruebas contra el pooler de Supabase del `set_config` (P-ADR-15), y medir el lote de 200 con `seed-perf`.
5. Compuertas de activación (Nivel 3, solo el dueño): validación del abogado, CR-A y ratificación del prorrateo.

## Hito 3 (B5 y M4; vitest 2199 en verde, integración 24/24 con BD desechable, test:flight 5/5, tsc 0, eslint 0 errores)
**Hecho**
- **B5**: la proyección sale solo de `BaseScheduleSegment`. `ContractConfig` gana `history` (tramos anteriores) y `contractOn(date, ...)` elige el tramo que cubre la fecha; `segmentsToContractConfig` y `segmentSelect` (en `shifts/queries.ts`) alimentan Turnos, `/marcar`, reportes y la ficha (`empleados/page.tsx`, cambio mínimo en un lector). Se retira `employeeActive` de la proyección: un inactivo conserva su historial anterior a la baja (H-1) y archivar o editar una plantilla no reescribe el pasado (H-2). Los reportes incluyen inactivos con tramos solapados al rango.
- **B8 cerrado**: `legacy-bridge.ts` ya no es transitorio; ahora es el adaptador permanente `readBaseContracts`/`writeBaseContract` (Turnos fija el horario solo en tramos), `deactivateViaNovedad` y `reactivateViaRehire`. Eliminado `src/lib/shifts/deactivate-employee.ts`; sin periodos la baja responde `NO_EMPLOYMENT_ON_DATE`. Test de arquitectura: ningún archivo de `src/` lee ni escribe `shiftTemplateId`, `scheduleStartDate` ni `contractEndDate` de Employee.
- **Oráculo**: 0 diferencias tras M3 (integración, 50 colaboradores x 14 meses). Los tests heredados de Turnos/Colaboradores/nómina se adaptaron con `src/lib/employment/legacy-bridge.mock.ts`; se retiraron las aserciones del helper de baja anterior (cubiertas en integración).
- **M4 escrita y NO aplicada**: `prisma/pending/20261113030000_e3a_drop_legacy_contract/migration.sql` (guarda que aborta si hay colaboradores con horario heredado sin tramo; luego DROP de FK, índice y 3 columnas). Probada en BD desechable: aplica y `migrate diff` contra el schema sin esos campos sale vacío.

**Runbook M4 (solo con autorización del dueño; no hay base de producción: BD nueva o `migrate reset`)**
1. `npx prisma migrate deploy` (M0 a M3) y, si hay datos de desarrollo, `npx tsx scripts/e3a/regression-oracle.ts` debe dar 0 diferencias.
2. Aplicar `prisma/pending/20261113030000_e3a_drop_legacy_contract/migration.sql` (`prisma db execute --file ... --url $DIRECT_URL`).
3. En el mismo cambio: mover la carpeta a `prisma/migrations/`, quitar `shiftTemplateId`, `scheduleStartDate`, `contractEndDate`, la relación `shiftTemplate`, el índice `[companyId, shiftTemplateId]` y `ShiftTemplate.contractEmployees` de `schema.prisma`, `prisma generate`, y `migrate diff` vacío. Quitar la excepción de `oracle.ts` en el test de arquitectura.
4. Hasta entonces las columnas existen sin uso: nada las lee ni escribe.

**Pendiente**: UI de la 3A (frontend-dev; no hay solicitudes de backend en `Dev - etapa-3a-frontend.md` al cierre); `contract-schedule.ts` conserva el tipo `ContractConfig` y la resolución pura porque la UI de Turnos los consume (retirar cuando el frontend migre a `ScheduleSegment`); prueba de `set_config` contra el pooler de Supabase; Q9 por superficie y CR-A.

## Hito 4: solicitudes de frontend (todas atendidas; vitest 2275 en verde, 15 omitidos sin BD; integración 29/29 con BD desechable; test:flight 5/5; tsc 0; eslint 0 errores)
1. **previewRehireBatchAction** (`queries.previewRehireBatch`): por fila `result APT|BLOCKED`, `reason` (NOT_FOUND, NOT_INACTIVE, REHIRE_DATE, BRANCH_INACTIVE), `minDate`, `previousBranch`, `biometric`, `revokedByodDevices`; más `branch` y `contractRequired`.
2. **listNovedadesAction**: cada fila añade `employeeCedula`, `registeredBy`, `registeredAt`, `batchNumber`, `noticeDaysLegalMin` y `annulment { annulledAt, annulledBy, note }`. Los datos de registro y anulación solo salen en filas visibles (`view.kind === "FULL"`): una Novedad de clase SALUD sin autorización no revela quién la registró ni la nota de anulación. El CSV añade Cédula y Lote.
3. **Turnos/F8**: `CollaboratorShiftRow.service` y `WeekView.employees[].service` (`EmploymentServiceView`: `employmentVersion`, `status` ACTIVE|NOTICE|INACTIVE|UPCOMING|NONE, `serviceStart`, `stillActiveUntil`, `inactiveFrom`, `periods[]` para marcar celdas sin relación laboral). `quickSaveCollaboratorAndSchedule` acepta `effectiveFrom` (día exacto, hoy o posterior) y `expectedEmploymentVersion` (`STALE` si cambió) y **rechaza** `active`, `isIndefinite` y `contractEndDate` (`.strict()`); un contrato nuevo ya no hereda el fin del anterior. Nota: el cambio de la acción vive en `src/app/admin/turnos/actions.ts` (server action) y la validación en `src/lib/admin/shift-validation.ts`.
4. **previewTermination**: `shiftsToRemove` cuenta turnos y `exceptionsToRemove` los días libres forzados posteriores a E (antes siempre 0).
5. **NO_EMPLOYMENT_MESSAGE** y el login: "... Si crees que es un error, comunícate con Recursos Humanos."
6. **Reporte de Novedades**: queda en su ruta propia; `ReportCategory` no se amplió (no es trivial: toca `reports-engine` y la UI).
7. **getContractModeInfoAction** (`lastChange { at, by, note, mode, withoutContractCount }` desde la bitácora) y `listHrGrants` ahora devuelve `note`.
8. **deleteBranch** respeta la invariante de al menos una sucursal activa (bloqueo por empresa, `LAST_ACTIVE_BRANCH`).
Archivos de acciones tocados fuera de `src/lib`: `src/app/admin/turnos/actions.ts`, `src/app/admin/sucursales/actions.ts`, `src/app/admin/empleados/employment-actions.ts` (solo server actions; sin UI).

## Hito 5: correcciones del QA 3A (RECHAZADO) en backend
- **BUG-QA-1 (CA-3.1.3)**: `saveEmployee` crea el contrato inicial con inicio en la fecha de ingreso. En modo Obligatorio sin contrato responde "Esta empresa exige contrato" y revierte todo (ningún registro). El formulario envía `contractModality` (`INDEFINITE|FIXED_TERM|WORK_OR_SERVICE`), `contractAgreedEndDate`, `contractWorkDescription` y `contractNote` (frontend debe añadir esos campos al alta). Función: `createInitialContract` en `legacy-bridge.ts`.
- **BUG-QA-2 (P12, CA-3.8.5/3.8.6)**: `assertBranch` exige sucursal activa (`BRANCH_INACTIVE`) en altas, ediciones que cambian de sucursal (conservar la actual, aunque esté inactiva, es válido), quickSave y `CHANGE_BRANCH`; el reingreso ya lo hacía. Los `it.fails` de `tests/qa-3a-gaps.integration.test.ts` pasan a `it`, con casos nuevos (alta con contrato, término fijo sin fecha, edición).
- **BUG-QA-3 (backend)**: el CSV exporta Número, Colaborador, Cédula, Código, Lote, Tipo, Causa (Art. 88 u 97 con ordinal), Quién inicia, Fecha efectiva, Fecha límite de comunicación, Depósito, Estado, Comunicación, Nota y Usuario; fórmulas neutralizadas; la clase SALUD sin autorización sale solo con el tipo genérico. Las filas de `listNovedadesAction` añaden `causeLabel`, `initiator`, `communicationDeadlineAt`, `ministryDepositAt` y `note` (nulos en filas restringidas).
- **M-1**: `vi.setConfig` con 180 s en todas las pruebas de BD; `m3-oracle.integration` ahora crea y borra su propia BD efímera (M3 verifica toda la BD y chocaba con otras pruebas en paralelo).
- **M-2**: README del repo y canónico con las funciones nuevas de la 3A. **M-3**: avisos de eslint de `src/lib` y backend limpios (quedan 28, todos en UI: `src/app/**.tsx`, `src/components/**` y sus tests).
- **O-2**: `NON_WORKING_DEADLINE_NOTICE` (legal-rules) con la copia alineada al dictamen ("se prorroga a la primera hora hábil; CheckIn solo avisa"); `previewTermination` la devuelve en `communication.nonWorkingNotice` para que la UI la use.
- **O-1 (confirmación)**: los BYOD no se suspenden; se bloquean porque `/api/punches` rechaza `BRANCH_INACTIVE` según la sucursal del colaborador, y el reingreso/alta exigen sucursal activa.
