---
tipo: code-review
proyecto: CheckIn
etapa: 2
veredicto: APROBADO
fecha: 2026-11-10
tags: [checkin, code-review, etapa-2]
---

# CR — Etapa 2: Tablas, Modales y Procesamiento por Lote (Ronda 1)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|Spec Etapa 2]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|QA Etapa 2]] · Dev: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Dev - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|Dev Etapa 2]]

> Persistido por el orquestador, porque el rol code-reviewer es de solo lectura.

**Veredicto: CAMBIOS REQUERIDOS.** Hay 6 bloqueantes, 7 importantes y 5 menores. vitest da 115 archivos / 1675 tests en verde y tsc 0 errores, pero ningún test cubre los fallos siguientes.

## Bloqueantes

- **B1 `src/lib/shifts/queries.ts:326-345,217-230`.** El directorio de `/admin/turnos` envía al cliente `salaryAmount`, `salaryType`, `birthDate`, `sex`, `email` y `hireDate`. También lo recibe el SUPERVISOR, que no tiene acceso al módulo Colaboradores, así que se exponen datos salariales y PII.
  - Fix: quitar esos campos del `select` y de `CollaboratorShiftRow`.
- **B2 `src/app/admin/turnos/actions.ts:1195-1292`.** `quickSaveCollaboratorAndSchedule` no valida con zod: los nombres no tienen límite, el email no tiene formato y `sex`, `birthDate`, `monday` y `contractEndDate` pasan crudos. Si `firstName` no es string, `.trim()` lanza. Además, `active:false` (L1261) no pasa por `planDeactivation`, de modo que quedan turnos futuros. Tampoco usa `lockEmployees`.
  - Fix: esquema zod `.strict()` que reutilice `employeeUpdateSchema`, y llevar la baja a un helper compartido.
- **B3 `src/app/admin/empleados/actions.ts:205-206`.** La baja lógica de `deleteEmployee` omite la limpieza de turnos y su auditoría, que `setEmployeeActive` sí hace (L80-114).
  - Fix: extraer `deactivateEmployeeTx` y reutilizarlo en ambos sitios.
- **B4 `src/app/admin/empleados/actions.ts:154-170,187`.** El borrado físico no cuenta `requests` ni `payrollAdjustments`, que tienen Cascade. Además, el conteo ocurre fuera de la transacción, por lo que hay condición de carrera y riesgo de perder registros legales y de nómina.
  - Fix: contar todas las relaciones Cascade dentro del `$transaction`, después de `lockEmployees`.
- **B5 `src/app/admin/turnos/actions.ts:984-1166`.** En ASSIGN_WEEK_SHIFT y ASSIGN_FREE_DAY, las fechas pasadas de ADMIN/HR quedan en borrador y no se llama a `publishInstantly` (ADR 005, P20).
  - Fix: llamar a `publishInstantly(tx, scope, today, cells)`.
- **B6 `src/app/admin/turnos/actions.ts:859-926`.** ASSIGN_CONTRACT_SCHEDULE no tiene el control `PAST_WEEK` (sí lo tiene `bulkEnv`, L515), así que puede reescribir periodos ya cerrados. Además actualiza colaboradores inactivos.
  - Fix: rechazar si `addDays(monday,6) < today` y filtrar por `active`.

## Importantes

- **I1 `turnos/actions.ts:1017,1107`.** Hay un patrón N+1 secuencial: hasta unas 1400 consultas dentro de una TX de 15 s. Cambiar a `findMany` + `createMany`/`updateMany`.
- **I2 `turnos/actions.ts:1006-1050`.** El lote no valida solapes con los días vecinos (`decideAssign`) ni guarda el `before` de lo que reemplaza.
- **I3 La auditoría no refleja lo que ocurre:**
  - L913 registra `daysOfWeek`, pero no se aplica (`bulk-shift-dialog.tsx:132` siempre envía [1..5]).
  - L965 y L1055 crean una sola entrada con `entityId` igual a `employeeIds[0]` o a la plantilla.
  - Fix: `auditMany`, con una entrada por entidad.
- **I4 `queries.ts:305-372`.**
  - El directorio no tiene límite ni paginación.
  - El resumen solo usa los turnos de la sucursal seleccionada, así que aparece un "Sin turnos" falso.
  - `.catch(()=>[])` oculta los errores.
- **I5 `collaborators-shifts-table.tsx:455`.** Con `sm:opacity-0`, los CTAs quedan invisibles en tablets táctiles.
  - Fix: `pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100`.
- **I6 `sucursales/branches-table.tsx:267`.** HR ve "Eliminar", pero `deleteBranch` exige ADMIN y redirige a `/login`.
  - Fix: ocultar por rol o alinear con `deleteEmployee`.
- **I7 `turnos/actions.ts:1266-1290`.** El `before`/`after` de la auditoría omite email, fieldWorker y las fechas de contrato. Además, `safeRevalidateTurnos` se ejecuta dentro de la TX, antes del commit.

## Menores

- **M1** Se muestra "Editar" al SUPERVISOR, y el modal se abre con todos los campos deshabilitados (`collaborators-shifts-table.tsx:466`).
- **M2** `safeRevalidate` está triplicado, y su try/catch silencia errores reales.
- **M3** Hay guardas `"x" in tx` pensadas para tests en código de producción (`empleados/actions.ts:188`, `turnos/actions.ts:~800`).
- **M4** Códigos falsos de respaldo: "EMP-001" en `queries.ts:217` y `EMP-n` en `collaborators-shifts-table.tsx:56`.
- **M5** `branchDefaults` no se usa (`branches-table.tsx:181`) y genera un warning nuevo de lint.

## Lint (aparte)

Hay 4 errores preexistentes: `asistencia/page.tsx:80:37`, `marcar/geo-radar.tsx:38:7` y `command-palette.tsx:130:5,135:7`. Ninguno es del diff de la Etapa 2.

## Fuera de alcance declarado

El cambio de estado Activo/Inactivo en lote está pendiente de decisión del dueño.

## Siguiente paso

Volver al paso 5 (dev) para corregir B1-B6, I1-I7 y M1-M5. Después, re-QA y re-CR.

---

## Ronda 2 (re-review independiente, 2026-11-10)

**Alcance:** la remediación de la ronda 1 y el devfix de lint ([[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - lint-errores-preexistentes|Fix lint]]).

**Verificación del reviewer:**
- vitest: 115 archivos, 1721 tests en verde.
- tsc: 0 errores.
- lint: 0 errores y 29 warnings.

**Hallazgos de la ronda 1:** los 18 (B1-B6, I1-I7, M1-M5) están **corregidos**.
- I4 queda con un tope de 500 colaboradores y aviso, por decisión del dueño.
- B6 quedó corregido en el lote, pero la misma regla falta en quickSave (ver N1).

**Devfix de lint:** el comportamiento se conserva en asistencia, en geo-radar (hidratación correcta con `useSyncExternalStore`) y en command-palette (foco, reset y teclado).

### Hallazgos nuevos

- **N1 (Bloqueante)**
  - **Dónde:** `turnos/actions.ts:1084-1095` y `collaborator-shift-modal.tsx:63-65,99-100`.
  - **Defecto:** el modal siempre envía `templateId` (`contract?.templateId ?? primaryTemplateId`) y `monday = view.monday`. Por eso cada guardado reescribe el contrato:
    - reinicia `scheduleStartDate` a la semana visible, que puede ser una semana pasada, porque quickSave no controla `PAST_WEEK`;
    - asigna un contrato en silencio a colaboradores que solo tenían turnos manuales.
  - **Fix:**
    - en el modal, inicializar con `contract?.templateId ?? ""`;
    - en el servidor, tocar el contrato solo si cambia;
    - aplicar `PAST_WEEK` cuando cambie;
    - añadir 3 tests de regresión.
- **N2 (Importante)**
  - **Dónde:** `shift-validation.ts:196-204,214-227`.
  - **Defecto:** no se exige `contractEndDate` cuando `isIndefinite:false`, ni se valida que `contractEndDate >= monday`.
  - **Fix:** reutilizar el `superRefine` de `saveContractScheduleInput` (`:125-135`).
- **N3 (Menor)**
  - **Dónde:** `shift-validation.ts:199-201`.
  - **Defecto:** el esquema del lote acepta `daysOfWeek` y `branch`, que luego se ignoran.
  - **Fix:** eliminarlos del esquema y declararlo `.strict()`.
- **N4 (Menor)**
  - **Dónde:** `deactivate-employee.ts:24-26`.
  - **Defecto:** se audita `employee.deactivate` también cuando el colaborador ya estaba inactivo, lo que deja un registro redundante.
  - **Fix:** filtrar `active: true`.

**Veredicto ronda 2: CAMBIOS REQUERIDOS** (N1 bloqueante).

---

## Ronda 3 (re-review independiente, 2026-11-10)

**Verificación del reviewer:** vitest 115/1735 en verde · tsc 0 · lint 0 errores / 29 warnings.

**Estado de los hallazgos de la ronda 2:** los cuatro quedan corregidos.
- **N1** (`turnos/actions.ts:1087-1110`): el contrato solo se modifica si cambian la plantilla o la fecha de término. Si se modifica en una semana pasada, devuelve PAST_WEEK.
- **N2**: corregido, pero el arreglo introduce R3-I1.
- **N3**: el esquema del lote ahora es `.strict()`.
- **N4**: se filtra `active: true`.

### Hallazgos nuevos

- **R3-I1 (Importante, regresión de N2)**
  - **Dónde:** `shift-validation.ts:241-242` y `collaborator-shift-modal.tsx:99-102`.
  - **Problema:** `refineContractEnd` se aplica en cada quickSave, aunque el contrato no cambie. Si el colaborador tiene el contrato vencido, se rechaza cualquier edición desde Turnos con un mensaje engañoso.
  - **Fix:** aplicar las reglas en el servidor solo cuando `templateChanged || endChanged`, y añadir un test.
- **R3-I2 (Importante, reclasificado desde el riesgo Bajo de QA)**
  - **Dónde:** `turnos/actions.ts:1096-1099`.
  - **Problema:** quitar el contrato pone en null la plantilla, el inicio y el término. Como el horario contractual se proyecta en vivo (`resolveEffectiveShift`, `report-queries.ts:229`, `reports-engine.ts:200-210`), eso borra de forma retroactiva los turnos programados en los reportes de asistencia, puntualidad y tardanzas. Nómina no se ve afectada.
  - **Fix:** cerrar la vigencia con `contractEndDate = monday - 1` aplicando PAST_WEEK, conservar la plantilla y el inicio, y pedir confirmación en el modal.
- **R3-M1 (Menor)**
  - **Dónde:** `turnos/actions.ts:1071-1110`.
  - **Problema:** no hay concurrencia optimista; se puede pisar un cambio de contrato hecho en otra sesión.
  - **Fix:** enviar la plantilla y el término esperados y devolver `STALE` si ya no coinciden.
- **R3-M2 (Menor)**
  - **Dónde:** `turnos/actions.ts:1094,1109`.
  - **Problema:** si solo cambia el término, puede quedar antes de `scheduleStartDate`.
  - **Fix:** validar `endRequested >= scheduleStartDate`.

**Veredicto ronda 3: APROBADO** (0 bloqueantes).

**Decisión del orquestador (calidad sobre rapidez):** corregir R3-I1, R3-I2 y R3-M2 antes del commit, con una pasada de QA y CR. R3-M1 va a Pendientes.

---

## Ronda 4 (re-review final, 2026-11-10)

**Verificación:** vitest 115 archivos / 1744 tests en verde · tsc 0 errores · lint 0 errores.

**Hallazgos de la ronda 3:** R3-I1, R3-I2 y R3-M2 quedan **corregidos**. La interacción con `deactivateEmployeeTx` es correcta. Cambiar de plantilla tras un cierre pierde el tramo anterior, pero es una limitación que ya existía en el ADR 007, no una regresión.

### Hallazgos nuevos
- **R4-I1 (Importante):**
  - **Dónde:** `turnos/actions.ts:1110,1125`.
  - **Defecto:** al reabrir un contrato cerrado (marcarlo indefinido o ampliar su fin en una semana posterior) se conserva el `scheduleStartDate` original. El hueco entre la fecha de fin original + 1 y el lunes − 1 vuelve a proyectarse hacia atrás en los reportes.
  - **Fix:** si `currentEnd < lunes − 1`, tratarlo como contrato nuevo (`scheduleStartDate = lunes`). Añadir tests.
- **R4-I2 (Importante):**
  - **Dónde:** `queries.ts:179-182` y `collaborator-shift-modal.tsx`.
  - **Defecto:** un contrato cerrado o vencido sigue apareciendo como horario vigente en la tabla, en los filtros y en la preselección del modal.
  - **Fix:** tener en cuenta `evaluateContractStatus(...).kind === "expired"`, mostrar "Horario cerrado el dd/mm" y no preseleccionar la plantilla.
- **R4-M1 (Menor):**
  - **Dónde:** `collaborator-shift-modal.tsx:98-101`.
  - **Defecto:** al cambiar de plantilla tras un cierre, el modal arrastra `isIndefinite=false` con el fin antiguo, y el servidor lo rechaza.
  - **Fix:** reiniciar ambos campos.

**Veredicto ronda 4: APROBADO** (0 bloqueantes). El orquestador decide corregir R4-I1, R4-I2 y R4-M1 antes del commit.

---

## Ronda 5 (re-review final, 2026-11-10)

**Verificación:** vitest 115 archivos / 1753 tests · tsc 0 · lint 0 errores / 29 warnings. QA ronda 5 APROBADO en paralelo.

**Hallazgos de la ronda 4:** R4-I1, R4-I2 y R4-M1 quedan **corregidos**:
- **R4-I1:** `alreadyClosed` y reapertura con inicio = lunes (`actions.ts:1097-1129`).
- **R4-I2:** "Horario cerrado el dd/mm", `rowHasSchedule` y el modal sin preselección.
- **R4-M1:** `shouldResetContractEnd`.

**Reapertura sin versionado.** Se recomienda **(a), el comportamiento actual**. Al reabrir, el tramo anterior al cierre deja de proyectarse en los reportes, pero esa pérdida ya existía en HEAD con `saveContractSchedule`, así que no es nueva. Se descartaron las alternativas:
- **(b) Rechazar la reapertura:** no evita la pérdida y añade fricción.
- **(c) Rellenar el hueco:** inventa ausencias y tardanzas, por lo que es la peor opción.

Queda como **limitación conocida**, a resolver con el versionado de contratos (`EmployeeContractPeriod`, en Pendientes).

**Hallazgo nuevo**
- **R5-M1 (Menor):** cerrar un contrato en la semana actual borra la proyección de los días ya transcurridos de esa semana (`actions.ts:1097,1111`). Fix sugerido: `closeDate = max(lunes-1, hoy-1)`. Pasa a Pendientes.

**Veredicto final: APROBADO, LISTO PARA MERGE.** 0 bloqueantes y 0 importantes.

### Resumen del ciclo
5 rondas de QA y 5 de CR. Todos los hallazgos B1-B6, I1-I7, M1-M5, N1-N4, R3-* (excepto R3-M1) y R4-* quedaron corregidos. R3-M1 (concurrencia optimista) y R5-M1 quedan en Pendientes, junto con el versionado de contratos como mejora de arquitectura.

---

## Ronda 6 (ajuste final del dueño: los contratos no se reabren, 2026-11-10)

**Verificación:** vitest 115 archivos / 1755 tests · tsc 0 · lint 0 errores. QA ronda 6 en paralelo: APROBADO.

**Lo comprobado:**
- Ninguna ruta reabre ni prorroga un contrato cerrado:
  - quickSave: con contrato cerrado y sin plantilla devuelve `CONTRACT_CLOSED` (`actions.ts:1120`); elegir una plantilla abre un contrato nuevo desde el lunes, con PAST_WEEK.
  - `saveContractSchedule` (L692) y el lote (L878) siempre abren contrato nuevo.
- El mensaje es estático y no incluye PII.
- La versión 0.2.0 es coherente en `package.json`, `package-lock.json`, el README del repo y el README canónico. No hay secretos.

**Hallazgos:** ningún bloqueante ni importante.
- **Menor:** R5-M1 (granularidad semanal en el cierre y la prórroga dentro de la semana en curso) ampliado. Pasa a Pendientes.
- **Observación de QA:** faltan filas de las funciones nuevas en la tabla de referencia técnica del README. Es menor.

**Veredicto final: APROBADO, listo para merge.**
