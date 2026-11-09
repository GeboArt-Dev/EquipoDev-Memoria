# ADR 004: Aprobar o rechazar marcajes pendientes

Fecha: 2026-10-13 · Estado: aprobado por el dueño (2026-10-13; R1-R3 con ★) · Autor: Arquitecto
Spec: `docs/specs/aprobacion-marcajes.md` (aprobada por el dueño el 2026-10-13: todas las ★, más la regla "una pre-nómina cerrada es inmutable") · UX: `docs/ux/aprobacion-marcajes.md` (se adoptan las ★ de su sección 10, incluida la vista "Revisados"; el dueño las revisa junto con este ADR) · Design system: `design-system/checkin/MASTER.md` + `pages/aprobacion-marcajes.md`
Depende de: ADR 003 Turnos (PR #9, rama `claude/project-thread-dq36rv`, sin fusionar). Este trabajo se implementa **sobre** Turnos (ver 2.6).

## 1. Contexto

| Historia | Prioridad | Cobertura en este ADR |
|---|---|---|
| H1 Lista de pendientes | Must | Vista `?vista=pendientes` de `/admin/asistencia`, 50 por página, del más antiguo al más reciente, sin límite de fecha; Dashboard con el mismo conteo (P6 ★). |
| H2 Aprobar | Must | `approvePunch` (un clic, nota opcional desde el Detalle). |
| H3 Rechazar con motivo | Must | `rejectPunch` (motivo 5-500). Los cálculos que ya excluyen `REJECTED` lo reflejan solos. |
| H4 Permisos, alcance, bitácora | Must | `reviewScope()` leído de la base + reglas puras `decideReview` + `updateMany` condicional + `audit()` en la misma transacción. Corrige el fallo del supervisor sin sucursal. |
| H5 Trazabilidad visible | Must | Columnas de decisión en `Punch`, línea "Aprobado por …" en "Todos", Detalle (D2) e historial desde `AuditLog`; vista "Revisados" (últimos 7 días, UX pregunta 2 ★). |
| H6 Aprobación masiva | Should | `approvePunches` (≤ 50, una entrada de bitácora por marcaje, omitidos "ya revisado"). |
| H7 Cambiar decisión | Should | `changePunchDecision` solo ADMIN/HR/SUPER_ADMIN, motivo obligatorio, control de concurrencia por `reviewedAt` esperado. |
| H8 Filtros | Could | **Fuera** de esta entrega (la UX no los diseña). Los parámetros de URL quedan preparados para añadirlos. |
| H9 El empleado ve la decisión | Could | Tarea opcional al final (F8): estado y motivo del rechazo en `/marcar`, sin revisor ni nota de aprobación. |
| H10 | Won't | Sin selfie, rostro, mapa, edición de hora, disputas, notificaciones ni reglas automáticas. |

Regla del dueño: **una pre-nómina cerrada es inmutable**. La pre-nómina no existe; este ADR deja un punto de extensión único (`assertPeriodOpen`, 2.5) por el que pasan todas las decisiones.

Estado actual revisado:
- `Punch` ya tiene `status` (`APPROVED`/`PENDING`/`REJECTED`), `flags`, `distanceM`, `accuracyM`, `receivedAt`, `deferred`, `source`, `branchId` (sucursal del marcaje). Falta registrar quién decidió, cuándo y por qué.
- `evaluatePunch` solo produce `APPROVED` o `PENDING`; hoy no hay filas `REJECTED`.
- Ya excluyen `REJECTED`: `deriveWorkStatus` ("Presentes ahora", "En vivo"), la consulta del Dashboard, `dailyAttendance` (serie de 14 días) y la asociación de entradas de Turnos (`EntryLite` nunca `REJECTED`). H3 "Efecto del rechazo" no necesita cambios de cálculo, solo pruebas que lo fijen.
- `POST /api/punches` es idempotente por `(employeeId, clientId)`: un reenvío devuelve el marcaje existente sin tocar su estado (caso borde "reenviado por la cola offline" ya cubierto).
- `User` no tiene nombre: el panel muestra el nombre del empleado vinculado o el correo (`src/app/admin/layout.tsx`). Se reutiliza ese criterio para "Aprobado por …".
- `AuditLog` solo tiene índice `[companyId, createdAt]`; leer el historial de un marcaje necesita otro índice.

**Hallazgos del diseñador y del arquitecto (se corrigen aquí):**
1. **Seguridad** (`src/app/admin/asistencia/page.tsx`, línea 27): un SUPERVISOR sin `branchId` no queda filtrado y ve los marcajes de toda la empresa. Además, **un SUPER_ADMIN sin empresa** (`companyId = null`) produce `companyId: undefined` en el `where`, es decir, **marcajes de todas las empresas**. Ambos casos pasan a estado vacío sin consulta (tarea B5, prioritaria).
2. `punchStatusView(status, { deferred: true })` sustituye "Pendiente de aprobación" por "Sin conexión". El único uso es `src/app/marcar/status-card.tsx` para marcajes **todavía en la cola del dispositivo** (no enviados), que es un concepto distinto de "Diferido" (enviado después, ya en el servidor). Se separan (2.4).
3. `formatTime` da "7:58 a.m."; la convención es "07:58 a. m.". **ADR 003 (tarea F2) ya hace este cambio** en `src/lib/ui/time.ts` y sus pruebas; aquí no se vuelve a tocar ese archivo (evita conflicto) y los formatos nuevos van en un archivo aparte (2.4).
4. Íconos: `node_modules` no está instalado; `package.json` fija `lucide-react ^1.55.0`. `ClockAlert` (`clock-alert`) y `LocateOff` (`locate-off`) figuran en el catálogo vigente de lucide.dev, así que se esperan en 1.55. Se verifican en F1 con `tsc`; si alguno faltara: `ClockAlert` → `TriangleAlert` (alternativa que ya da la UX) y `LocateOff` → `MapPinOff` (ya usado en `attention-list.tsx`).

## 2. Decisión

### 2.1 Resumen

1. **La decisión vigente vive en `Punch`** (`status` + 3 columnas nuevas: `reviewedById`, `reviewedAt`, `reviewNote`). `reviewedAt = null` con `APPROVED` significa "aprobado al recibirlo" (H5 "se distingue"). No se toca `occurredAt`, `type`, `branchId` ni la ubicación (H2 "La hora no cambia", P5 ★).
2. **El historial de decisiones es la bitácora** (`AuditLog`, solo inserción): una entrada por aprobación, rechazo o cambio, con estado anterior, nuevo y motivo/nota. El Detalle (D2) lee el historial de ahí con un índice nuevo. No se crea una tabla de historial paralela.
3. **"Gana el primero"**: toda decisión es un `updateMany` condicional (`status = 'PENDING'`, o para H7 `status = <actual> AND reviewedAt = <esperado>`) que además repite el alcance (`companyId`, sucursal del supervisor, no propio). `count = 0` ⇒ nada cambió; se relee el marcaje y una función pura clasifica el error (ya revisado con revisor y fecha, inexistente/fuera de alcance, propio). Postgres en READ COMMITTED reevalúa el `WHERE` tras esperar el bloqueo de fila, así que el segundo revisor siempre obtiene `count = 0`.
4. **Alcance leído de la base** (`reviewScope()`), igual que `shiftScope()` de ADR 003: rol, `branchId` y empleado vinculado del `User` actual, no del JWT (12 h). La misma función alimenta la vista, las acciones y el KPI del Dashboard, de modo que el número del KPI y el total de la vista coinciden para el mismo usuario.
5. **Reglas puras** en `src/lib/punch/review.ts` (sin Prisma ni Next): permisos por rol, transiciones válidas, filtro de alcance como objeto plano, clasificación de conflictos y partición de la aprobación masiva. Las server actions solo orquestan.
6. **Escritura con Server Actions** en `src/app/admin/asistencia/actions.ts` con el patrón `FormState` (formularios con `useActionState`), ampliado con código de error tipado. Cada acción: `reviewScope()` → zod → transacción (`assertPeriodOpen` → `updateMany` condicional → `audit`/`auditMany`) → `refresh()`.
7. **Lectura**: server component con `searchParams` (`?vista=todos|pendientes|revisados&pagina=N`) dentro de `<Suspense>`; consultas en `src/lib/punch/review-queries.ts` (`server-only`). El Detalle (D2) se carga bajo demanda con una server action de lectura (`getPunchDetail`), porque es un diálogo cliente que se abre desde cualquiera de las tres vistas.
8. **Sin librerías nuevas.** Lista de pendientes como componente cliente propio (tabla ≥ 640 px y tarjetas debajo) en lugar de generalizar `DataTable`.

### 2.2 Vistas de Asistencia

| Vista | URL | Contenido | Orden | Límite |
|---|---|---|---|---|
| Todos | `/admin/asistencia` (o `?vista=todos`) | Marcajes de las últimas 24 h, como hoy, + línea de decisión, "Diferido", "Detalle" y la columna "Turno" de ADR 003 | `occurredAt desc` | 50 (como hoy) |
| Pendientes | `?vista=pendientes&pagina=N` | `status = PENDING` en el alcance, sin límite de fecha | `occurredAt asc, id asc` | 50 por página, `skip/take` |
| Revisados | `?vista=revisados&pagina=N` | `reviewedAt >= now − 7 días` (decisiones humanas, incluidos cambios) | `reviewedAt desc, id desc` | 50 por página |

`vista` desconocida ⇒ "todos"; `pagina` no entera o < 1 ⇒ 1; página mayor que el total ⇒ se muestra "Esta página ya no tiene pendientes" (UX 4.1), sin redirigir. El selector de vista muestra el total de pendientes en las tres vistas.

### 2.3 Detalle, rechazo dentro del Detalle y aprobación masiva

- **D2 → Rechazar**: se reemplaza el contenido de D2 por el formulario de D1 **dentro del mismo `<dialog>`** (UX dejó la elección al arquitecto). Evita diálogos anidados y conserva el foco atrapado; "Cancelar" vuelve al contenido del detalle con el foco en "Rechazar".
- **Masiva (H6)**: por marcaje, no todo o nada (UX pregunta 7 ★). Si algún id está fuera de alcance, es propio o no existe, la petición entera se rechaza con `NOT_FOUND`/`OWN_PUNCH` (solo ocurre con peticiones manipuladas o listas muy desactualizadas: la UI no permite seleccionar propios). Los que ya no están pendientes se omiten como "ya revisado".

### 2.4 Presentación y formatos

- `punchStatusView(status)` deja de aceptar `{ deferred }` y devuelve siempre el estado. Se añaden `deferredView()` → `info` "Diferido" (`CloudOff`) para marcajes sincronizados después, y `queuedPunchView()` → `info` "Sin conexión" para la cola local de `/marcar` (sustituye la llamada de `status-card.tsx`). Estado y "Diferido" se muestran como dos badges (UX pregunta 3 ★).
- `src/lib/ui/date-format.ts` (nuevo): `formatDayDate(d)` → "lun 12/10/2026", `formatShortDayDate(d)` → "lun 12/10", `formatDateTimeShort(d)` → "13/10, 03:42 p. m."; todos sobre `formatTime` (ya corregido por ADR 003) y America/Santo_Domingo.
- `src/lib/ui/review-presentation.ts` (nuevo, puro): evidencia por bandera, ícono por bandera, origen (`MOBILE` "Celular", `KIOSK` "Kiosco", `SUPERVISOR` "Registrado por supervisor", UX pregunta 8 ★), línea de decisión, textos de anuncio, resumen masivo, paginación y mensajes de error.

### 2.5 Punto de extensión: pre-nómina cerrada

```ts
// src/lib/punch/period-lock.ts (server-only)
/** Lanza ReviewError("PERIOD_CLOSED") si algún marcaje cae en un periodo de pre-nómina cerrado.
 *  Hoy no hay pre-nómina: no consulta nada y no lanza. */
export async function assertPeriodOpen(tx: Prisma.TransactionClient, companyId: string, occurredAt: Date[]): Promise<void>
```
- Se llama **dentro de la transacción y antes del `updateMany`** en `approvePunch`, `rejectPunch`, `approvePunches` y `changePunchDecision`. Es la única vía de escritura del estado de un marcaje después de crearlo.
- La función pura `decideReview` ya recibe `periodClosed: boolean` y devuelve `PERIOD_CLOSED` con prioridad sobre cualquier otra regla, con pruebas; el código de error, el mensaje ("El periodo de este marcaje ya está cerrado en la pre-nómina; no se puede cambiar.") y el estado de UI ya existen.
- Contrato para la spec de pre-nómina: (a) implementar `assertPeriodOpen` consultando sus periodos cerrados; (b) para evitar la carrera "cierro mientras alguien aprueba", el cierre y las decisiones deben serializarse por empresa: `assertPeriodOpen` tomará `pg_advisory_xact_lock_shared(hashtext('payroll:' || companyId))` y el cierre `pg_advisory_xact_lock(...)` exclusivo en su transacción; (c) los botones se ocultan con un `locked: boolean` que `review-queries.ts` ya incluye en cada fila (hoy siempre `false`). La pregunta 11 de la spec (pendientes al cerrar) queda para esa spec.

### 2.6 Convivencia con Turnos (PR #9)

Este trabajo **se empieza desde la rama de Turnos o desde `main` después de fusionar #9**, no desde el `main` actual. Motivos y reglas:

| Archivo | Lo toca Turnos | Regla en este ADR |
|---|---|---|
| `prisma/schema.prisma` | `Company`, `ShiftTemplate`, `ShiftAssignment` | Aquí solo `Punch`, `User` y `AuditLog`: bloques distintos. |
| `prisma/migrations/` | `20261013120000_turnos` | Aquí `20261013200000_aprobacion_marcajes`, **generada con el schema de Turnos ya aplicado** (si no, `migrate dev` mezclaría cambios o detectaría drift). Si Turnos cambia su marca de tiempo al rebasar, la nuestra debe seguir siendo posterior. |
| `src/lib/ui/time.ts` (+ test) | `formatTime` → "07:00 a. m." | No se toca. Formatos nuevos en `date-format.ts`. |
| `src/lib/admin/audit.ts` | Añade `auditMany` | Se reutiliza `auditMany`; no se redefine. |
| `src/app/admin/asistencia/page.tsx`, `punch-table.tsx` | Columna "Turno" (`entryShiftLabels`) | Se reestructura la página sobre la versión de Turnos y se conserva su columna en "Todos". |
| `src/app/admin/page.tsx` | KPIs de tardanzas y ausencias | Solo se cambian la consulta de pendientes, el `KpiCard` "Por aprobar" y las props de `AttentionList`. |
| `src/lib/ui/dates.ts` | Reexporta `todayInSantoDomingo` desde `rd-time.ts` | Se importa siempre desde `@/lib/ui/dates` (estable en ambos casos). |
| `prisma/seed.ts` | Plantillas y turnos demo | Bloque nuevo al final, en función propia `seedPendingPunches()`. |
| `README.md` | Estructura y Estado | Se actualiza al final (F9), tras el rebase. |

`reviewScope()` duplica en parte `shiftScope()`. Se acepta para no acoplar el PR a la API interna de Turnos; la unificación en un `adminScope()` común queda como deuda anotada (riesgos).

### 2.7 Archivos

Crear:
```
prisma/migrations/20261013200000_aprobacion_marcajes/migration.sql   # 4.1 (incluye CHECK manuales)
src/lib/punch/review.ts               # puro: tipos, decideReview, scopeWhere, classifyConflict, partitionBulk, parseReviewHistory
src/lib/punch/review.test.ts
src/lib/punch/review-errors.ts        # puro: ReviewErrorCode, mensajes, ReviewFormState, ReviewError
src/lib/punch/review-scope.ts         # server-only: reviewScope()
src/lib/punch/review-queries.ts       # server-only: countPending, listPending, listRecent, listReviewed, loadPunchDetail, pendingForDashboard
src/lib/punch/period-lock.ts          # server-only: assertPeriodOpen (no-op hasta pre-nómina)
src/lib/admin/review-validation.ts    # zod: motivo, nota, ids, parámetros de URL
src/lib/admin/review-validation.test.ts
src/lib/ui/date-format.ts (+ .test.ts)
src/lib/ui/review-presentation.ts (+ .test.ts)
src/app/admin/asistencia/actions.ts   # "use server": approvePunch, rejectPunch, approvePunches, changePunchDecision, getPunchDetail
src/app/admin/asistencia/view-tabs.tsx        # selector Todos / Pendientes / Revisados (Link, aria-current)
src/app/admin/asistencia/review-list.tsx      # client: tabla + tarjetas de pendientes, casillas, barra de selección, foco tras decidir
src/app/admin/asistencia/reject-form.tsx      # client: D1 (también embebido en D2)
src/app/admin/asistencia/punch-detail.tsx     # client: D2 (detalle, nota, cambiar decisión, historial)
src/app/admin/asistencia/bulk-confirm.tsx     # client: D3
src/app/admin/asistencia/pagination.tsx
src/app/admin/asistencia/announcer.tsx        # único role="status" de la página
src/components/ui/dialog.tsx                  # <dialog> modal reutilizable (centrado ≥640 px, hoja inferior <640 px)
```
Modificar:
```
prisma/schema.prisma                  # 4.1
prisma/seed.ts                        # seedPendingPunches(): 6 pendientes demo (geocerca, sin ubicación, QR, desfase, diferido antiguo, uno de 20 días) + 1 de otra sucursal
src/lib/ui/status-presentation.ts (+ test)   # 2.4
src/app/marcar/status-card.tsx        # queuedPunchView()
src/components/ui/field.tsx           # Textarea con la misma clase de control que Input
src/lib/admin/dashboard.ts (+ test)   # computeDashboard deja de calcular pending/attention (pasan a review-queries)
src/app/admin/page.tsx                # KPI "Por aprobar" con countPending, href ?vista=pendientes, hint "Marcajes por revisar"/"Todo al día"
src/app/admin/dashboard/attention-list.tsx   # enlaces por elemento, orden ascendente, subtítulo y pie de la UX
src/app/admin/asistencia/page.tsx     # vistas, estados vacíos de alcance (fallo de seguridad), Suspense
src/app/admin/asistencia/punch-table.tsx     # vista "Todos"/"Revisados": badges estado + Diferido + motivos + línea de decisión + Detalle
src/app/marcar/page.tsx               # (F8, Could) H9
README.md                             # Estructura y Estado
```
`src/proxy.ts` no cambia (deja pasar `/admin/*` a SUPERVISOR y bloquea a EMPLOYEE).

## 3. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| Tabla `PunchReview` (una fila por decisión) además de la bitácora | Duplica exactamente lo que `AuditLog` ya guarda (autor, fecha, estado anterior y nuevo, motivo) y que la spec exige igualmente en la bitácora. Dos fuentes que pueden divergir. Con un índice, leer el historial de la bitácora basta para D2. Se reconsidera si las disputas (spec propia) necesitan consultas analíticas sobre decisiones. |
| Guardar solo el estado y reconstruir revisor/fecha desde la bitácora en cada lista | La vista "Todos" y "Revisados" necesitarían un `JOIN` a `AuditLog` (JSON) por fila; la línea "Aprobado por …" y el orden por fecha de decisión salen directos de columnas indexadas. |
| Bloqueo pesimista (`SELECT … FOR UPDATE`) o transacción `SERIALIZABLE` | El `updateMany` condicional ya es atómico y resuelve "gana el primero" en una sola sentencia, sin reintentos ni bloqueos largos con el pooler en modo transacción. |
| Versión numérica (`reviewVersion`) para H7 | `reviewedAt` esperado cumple la misma función (cambia en cada decisión, precisión de ms) sin columna extra. |
| Route Handlers REST (`/api/admin/punches/:id/approve`) | El panel usa Server Actions + `refresh()` (ADR 003 lo descartó por la misma razón): duplicaría autorización y validación. `/api/punches` sigue siendo REST solo por la cola offline. |
| Generalizar `DataTable` con selección y acciones | `DataTable` es de servidor con celdas como funciones y la usa Turnos para su columna; la selección y el foco tras decidir requieren estado cliente. Un componente propio evita romper ambos usos y el conflicto con #9. |
| Rechazo masivo con motivo común | Descartado por la spec (P4 ★). |
| Leer rol y sucursal del JWT como el resto del panel | Un supervisor reasignado conservaría hasta 12 h el acceso a su sucursal anterior; la métrica exige 0 decisiones fuera de alcance. +1 consulta por clave primaria por petición. |
| Snapshot del nombre del revisor en `Punch` | El nombre se resuelve al leer (empleado vinculado o correo), como el resto del panel; no se duplica un dato personal. Ver riesgos. |

## 4. Contratos

### 4.1 Modelo de datos y migración

```prisma
model User {
  // ...campos existentes
  reviewedPunches Punch[] @relation("PunchReviewer")
}

model Punch {
  // ...campos existentes, sin cambios de significado
  reviewedById String?   // revisor de la última decisión humana; null = sin decisión humana
  reviewedBy   User?     @relation("PunchReviewer", fields: [reviewedById], references: [id], onDelete: SetNull)
  reviewedAt   DateTime? // instante de la última decisión humana (UTC, mismo criterio que occurredAt)
  reviewNote   String?   // motivo del rechazo, nota de aprobación o motivo del último cambio (≤ 500)

  @@index([companyId, status, occurredAt]) // vista Pendientes y KPI (orden ascendente)
  @@index([companyId, reviewedAt])         // vista Revisados
}

model AuditLog {
  // ...sin cambios de columnas
  @@index([companyId, entity, entityId, createdAt]) // historial de un marcaje (D2)
}
```

Migración `20261013200000_aprobacion_marcajes` (generada con `prisma migrate dev --create-only` sobre el schema de Turnos y completada a mano):
1. `ALTER TABLE "Punch" ADD COLUMN "reviewedById" TEXT, ADD COLUMN "reviewedAt" TIMESTAMP(3), ADD COLUMN "reviewNote" TEXT;` FK `Punch_reviewedById_fkey → "User"("id") ON DELETE SET NULL ON UPDATE CASCADE`.
2. Índices `Punch_companyId_status_occurredAt_idx`, `Punch_companyId_reviewedAt_idx`, `AuditLog_companyId_entity_entityId_createdAt_idx`.
3. SQL manual (Prisma no gestiona CHECK y no genera drift):
   ```sql
   ALTER TABLE "Punch" ADD CONSTRAINT "Punch_pending_unreviewed_chk" CHECK ("status" <> 'PENDING' OR "reviewedAt" IS NULL);
   ALTER TABLE "Punch" ADD CONSTRAINT "Punch_reviewNote_len_chk" CHECK ("reviewNote" IS NULL OR char_length("reviewNote") <= 500);
   ```
4. Sin backfill: todas las filas existentes quedan con decisión humana nula (los `APPROVED` actuales se aprobaron al recibirlos; no hay `REJECTED`).
5. Sin tablas nuevas: RLS ya está activo en `Punch`, `User` y `AuditLog`.

### 4.2 Reglas puras (`src/lib/punch/review.ts`)

```ts
type Role = "SUPER_ADMIN" | "ADMIN" | "HR" | "SUPERVISOR" | "EMPLOYEE";
type ReviewAction = "APPROVE" | "REJECT" | "CHANGE";

interface ReviewScope {               // lo construye reviewScope() desde la base
  companyId: string;
  actorId: string;                    // User.id
  role: Role;
  branchId: string | null;            // solo relevante para SUPERVISOR
  actorEmployeeId: string | null;     // Employee vinculado al usuario (marcaje propio)
}
type ScopeState = { kind: "OK"; scope: ReviewScope } | { kind: "NO_COMPANY" } | { kind: "NO_BRANCH" } | { kind: "FORBIDDEN" };
resolveScope(user: { role; companyId: string | null; branchId: string | null; employeeId: string | null } | null, actorId): ScopeState
//   null o EMPLOYEE → FORBIDDEN; sin companyId → NO_COMPANY; SUPERVISOR sin branchId → NO_BRANCH

/** Filtro de alcance como objeto plano (compatible con Prisma.PunchWhereInput). Nunca omite companyId. */
scopeWhere(scope: ReviewScope): { companyId: string; branchId?: string }
//   SUPERVISOR → { companyId, branchId }; resto → { companyId } (incluye marcajes sin sucursal)

const canChangeDecision = (role: Role) => role === "SUPER_ADMIN" || role === "ADMIN" || role === "HR";

interface PunchForReview {
  companyId: string; branchId: string | null; employeeId: string;
  status: "APPROVED" | "PENDING" | "REJECTED"; reviewedAt: Date | null;
  reviewer: { name: string } | null;
}
type Decision =
  | { ok: true }
  | { ok: false; code: "NOT_FOUND" | "FORBIDDEN" | "OWN_PUNCH" | "ALREADY_REVIEWED" | "NOT_REVIEWED" | "STALE" | "PERIOD_CLOSED" };

decideReview(scope: ReviewScope, punch: PunchForReview | null, action: ReviewAction,
             opts: { periodClosed: boolean; to?: "APPROVED" | "REJECTED"; expectedReviewedAt?: Date }): Decision
//   Orden de evaluación (fijado por pruebas):
//   1. punch null, otra empresa, o SUPERVISOR con punch.branchId ≠ scope.branchId (incluye null) → NOT_FOUND
//   2. CHANGE y !canChangeDecision(role) → FORBIDDEN
//   3. punch.employeeId === scope.actorEmployeeId → OWN_PUNCH
//   4. periodClosed → PERIOD_CLOSED
//   5. APPROVE/REJECT y status ≠ PENDING → ALREADY_REVIEWED
//   6. CHANGE y reviewedAt null (pendiente o aprobado al recibirlo) → NOT_REVIEWED
//      CHANGE y to === status → STALE (cambio hacia el mismo estado; la UI nunca lo envía)
//      CHANGE y reviewedAt ≠ expectedReviewedAt → STALE (otro cambió antes)

/** Tras un updateMany con count = 0: relee y explica por qué (mismo orden que decideReview). */
classifyConflict(scope, punchReleido: PunchForReview | null, action, opts): Exclude<Decision, { ok: true }>

/** H6: ids pedidos vs. filas leídas en alcance y filas actualizadas. */
partitionBulk(requested: string[], inScope: { id; employeeId }[], updated: string[], actorEmployeeId: string | null):
  { ok: false; code: "NOT_FOUND" | "OWN_PUNCH" } | { ok: true; approved: string[]; skippedAlreadyReviewed: string[] }

/** Historial de D2 a partir de entradas de bitácora (ignora acciones ajenas y JSON mal formado). */
parseReviewHistory(entries: { action; actorName; createdAt; before: unknown; after: unknown }[]):
  { at: Date; by: string; from: Status; to: Status; text: string | null; kind: "note" | "reason" }[]
```

### 4.3 Validación (`src/lib/admin/review-validation.ts`, zod 4)

| Esquema | Reglas y mensajes exactos |
|---|---|
| `punchId` | `z.string().min(1).max(40)` |
| `rejectSchema` | `{ punchId, reason }`; `reason`: `trim`, 5-500 caracteres (por `[...str].length`, no bytes), mensaje en `fieldErrors.reason`: "Escribe el motivo del rechazo (5 a 500 caracteres)" |
| `approveSchema` | `{ punchId, note? }`; `note`: `trim`, vacío → `undefined`, ≤ 500: "La nota no puede pasar de 500 caracteres" |
| `changeSchema` | `{ punchId, to: "APPROVED" \| "REJECTED", reason, expectedReviewedAt: z.iso.datetime() }`; `reason` 5-500: "Escribe el motivo del cambio (5 a 500 caracteres)" |
| `bulkApproveSchema` | `punchIds`: 1-50, únicos (`FormData.getAll("punchId")`): "Selecciona entre 1 y 50 marcajes" |
| `viewParams` | `vista` ∈ `todos \| pendientes \| revisados` (inválido → `todos`), `pagina` entero 1-100 000 (inválido → 1). Nunca error. |

### 4.4 Server Actions (`src/app/admin/asistencia/actions.ts`, `"use server"`)

Tipos (`src/lib/punch/review-errors.ts`):
```ts
type ReviewErrorCode = "INVALID" | "FORBIDDEN" | "NO_BRANCH" | "NOT_FOUND" | "OWN_PUNCH"
                     | "ALREADY_REVIEWED" | "NOT_REVIEWED" | "STALE" | "PERIOD_CLOSED";

/** Amplía FormState (src/app/admin/ui.ts) sin modificar ese archivo. */
type ReviewFormState = FormState & {
  code?: ReviewErrorCode;
  fieldErrors?: { reason?: string; note?: string };
  conflict?: { reviewerName: string | null; reviewedAt: string };   // ALREADY_REVIEWED / STALE
  result?: { punchId: string; status: "APPROVED" | "REJECTED"; reviewedAt: string; pendingTotal: number };
  bulk?: { approved: number; skipped: number; pendingTotal: number };
};
```
`ok` lleva la frase completa del anuncio y `error` el texto del Alert. Los valores escritos (`reason`, `note`) se devuelven en `values` cuando hay error para que el texto **se conserve** (UX F3).

| Acción | Entrada (`FormData`) | Quién | Pasos | Bitácora (una entrada por marcaje) |
|---|---|---|---|---|
| `approvePunch(_, form)` | `punchId`, `note?` | SUPER_ADMIN (con empresa), ADMIN, HR; SUPERVISOR en la sucursal del marcaje | `reviewScope()` → `approveSchema` → tx: `findFirst({ id, companyId })` → `decideReview` (con `assertPeriodOpen`) → `updateMany({ where: { id, ...scopeWhere, status: "PENDING", employeeId: { not: actorEmployeeId } }, data: { status: "APPROVED", reviewedById, reviewedAt: now, reviewNote: note ?? null } })` → `count = 0` ⇒ `classifyConflict` → `audit` → fuera de tx: `countPending` → `refresh()` | `punch.approve` · `before: { status: "PENDING" }` · `after: { status: "APPROVED", note? }` |
| `rejectPunch(_, form)` | `punchId`, `reason` | ídem | ídem con `rejectSchema` y `status: "REJECTED"`, `reviewNote: reason` | `punch.reject` · `after: { status: "REJECTED", reason }` |
| `approvePunches(_, form)` | `punchId` × 1-50 | ídem | tx: `findMany({ id in ids, ...scopeWhere })` → `assertPeriodOpen` → `updateManyAndReturn({ where: { id in ids, ...scopeWhere, status: "PENDING", employeeId not actor } })` → `partitionBulk` (si `ok: false`, `throw` para rollback y devolver el error) → `auditMany` | `punch.approve` con `after.bulk: true`, una por aprobado; los omitidos no generan entrada |
| `changePunchDecision(_, form)` | `punchId`, `to`, `reason`, `expectedReviewedAt` | SUPER_ADMIN, ADMIN, HR (SUPERVISOR → `FORBIDDEN`) | tx: `findFirst` → `decideReview(CHANGE)` → `updateMany({ where: { id, companyId, status: from, reviewedAt: expected, employeeId not actor }, data: { status: to, reviewedById, reviewedAt: now, reviewNote: reason } })` → `count = 0` ⇒ `classifyConflict` → `audit` | `punch.decision.change` · `before: { status: from, reviewedById, reviewedAt, note }` · `after: { status: to, reason }` |
| `getPunchDetail(punchId: string)` | id | quien ve la vista | `reviewScope()` → `loadPunchDetail(scope, id)`; fuera de alcance = `NOT_FOUND` | — (lectura) |

Mensajes por código (texto del Alert):

| Código | Mensaje |
|---|---|
| `INVALID` | El de `fieldErrors` (junto al campo); sin campo: "Datos inválidos" |
| `FORBIDDEN` | "No tienes permiso para esta acción." |
| `NO_BRANCH` | "No tienes sucursal asignada; pide a un administrador que te asigne una" |
| `NOT_FOUND` | "Este marcaje no existe o no tienes acceso." (igual para otra empresa, otra sucursal e inexistente) |
| `OWN_PUNCH` | "No puedes revisar tus propios marcajes." |
| `ALREADY_REVIEWED` | "Este marcaje ya fue revisado por {nombre} el {13/10, 03:42 p. m.}." · aprobado al recibirlo: "Este marcaje ya fue aprobado automáticamente al recibirlo." |
| `STALE` | Igual que `ALREADY_REVIEWED` con la decisión vigente (H7 conflicto) |
| `NOT_REVIEWED` | "Este marcaje no tiene una decisión que cambiar." |
| `PERIOD_CLOSED` | "El periodo de este marcaje ya está cerrado en la pre-nómina; no se puede cambiar." |

Errores inesperados (red, base) se propagan: el cliente muestra "No se pudo guardar la decisión. Revisa tu conexión e inténtalo de nuevo." (UX F2).

### 4.5 Lectura (`src/lib/punch/review-queries.ts`, `server-only`)

Ninguna función acepta `companyId` del cliente: todas reciben `ReviewScope`.

```ts
interface ReviewRow {
  id: string;
  employee: { name: string; active: boolean };
  own: boolean;                               // punch.employeeId === scope.actorEmployeeId
  branchName: string | null;                  // sucursal DEL MARCAJE
  type: PunchTypeCode;
  occurredAt: string; receivedAt: string;     // ISO
  source: "MOBILE" | "KIOSK" | "SUPERVISOR";
  deferred: boolean;
  flags: string[];
  distanceM: number | null; accuracyM: number | null;
  status: "APPROVED" | "PENDING" | "REJECTED";
  decision: null | { by: string | null; at: string; note: string | null }; // null = sin decisión humana; by null = usuario borrado
  locked: boolean;                            // pre-nómina cerrada (hoy siempre false)
}
countPending(scope): Promise<number>                                   // mismo where que listPending
listPending(scope, page): Promise<{ rows: ReviewRow[]; total: number; page: number; pages: number }>
listRecent(scope, now): Promise<ReviewRow[]>                           // 24 h, 50, desc ("Todos")
listReviewed(scope, page, now): Promise<{ rows; total; page; pages }>  // reviewedAt >= now − 7 d
pendingForDashboard(scope, limit = 4): Promise<{ total: number; rows: ReviewRow[] }> // mismo orden que la vista
loadPunchDetail(scope, id): Promise<null | ReviewRow & {
  canDecide: boolean; canChange: boolean;
  history: { at: string; by: string; from; to; text: string | null; kind: "note" | "reason" }[];
}>
```
- `where` de pendientes: `{ ...scopeWhere(scope), status: "PENDING" }`. Sin filtro por empleado activo (caso borde "dado de baja": siguen visibles y decidibles).
- `select` mínimo + `employee { firstName, lastName, active }`, `branch { name }`, `reviewedBy { email, employee { firstName, lastName } }`. Nombre del revisor = empleado vinculado o correo (mismo criterio que `layout.tsx`).
- `count` y `findMany` en `Promise.all`. Historial: `auditLog.findMany({ where: { companyId, entity: "Punch", entityId: id, action: { startsWith: "punch." } }, orderBy: { createdAt: "asc" } })` + nombres de actores en una segunda consulta `user.findMany({ id in actorIds, companyId })`.
- La nota de aprobación y el motivo solo salen hacia el panel. `/marcar` (H9) recibe `reviewNote` **solo** si `status = REJECTED`, resuelto en el servidor.

### 4.6 Páginas

| Ruta | Guardia | Estados de alcance |
|---|---|---|
| `/admin/asistencia?vista=&pagina=` | `requireRole(...ADMIN_ROLES)` + `reviewScope()` dentro de `<Suspense>` | `NO_COMPANY` → EmptyState "Asistencia muestra los datos de una empresa. Entra con un usuario de la empresa." (sin consulta). `NO_BRANCH` → EmptyState `Store` "No tienes sucursal asignada; pide a un administrador que te asigne una" sin selector ni contador, **en las tres vistas**. |
| `/admin` (Dashboard) | existente | KPI "Por aprobar" = `countPending(scope)`; `AttentionList` = `pendingForDashboard`. El Dashboard ya tenía el estado vacío del supervisor sin sucursal; usa `reviewScope()` solo para el bloque de pendientes. |
| `/marcar` (F8, Could) | `requireRole("EMPLOYEE")` | "Pendiente de revisión" / "Aprobado" / "Rechazado: {motivo}". |

## 5. Seguridad

- **Autenticación**: sesión JWT existente; `requireRole(...ADMIN_ROLES)` en página y en cada acción (EMPLOYEE redirige a `/login`). El proxy es solo optimista.
- **Autorización (servidor, no presentación)**:

| Acción | SUPER_ADMIN* / ADMIN | HR | SUPERVISOR | EMPLOYEE |
|---|---|---|---|---|
| Ver Pendientes / Todos / Revisados / Detalle | Toda la empresa (incl. sin sucursal) | Toda la empresa | Solo `Punch.branchId = User.branchId` (de la base) | No |
| Aprobar / rechazar / masivo | Sí | Sí | Solo su sucursal | No |
| Marcaje propio | No | No | No | No |
| Cambiar decisión | Sí | Sí | No (`FORBIDDEN`) | No |
| Sin sucursal (supervisor) / sin empresa (*SUPER_ADMIN de plataforma) | Estado vacío, acciones `NO_COMPANY`→`FORBIDDEN` | — | Estado vacío, acciones `NO_BRANCH` | — |

- **Doble barrera**: la regla pura (`decideReview`) explica el error y el `WHERE` del `updateMany` repite `companyId`, sucursal, `status` esperado y "no propio". Aunque la lectura previa estuviera desactualizada, la escritura no puede salir del alcance.
- **Multi-tenant**: todo id del cliente se resuelve con `companyId` de `reviewScope()`. Otra empresa, otra sucursal e inexistente devuelven el mismo `NOT_FOUND` (no se revela existencia). Los actores del historial se buscan con `companyId`.
- **Marcaje propio**: `actorEmployeeId = Employee.id where userId = User.id and companyId` (leído en `reviewScope`).
- **Validación**: zod en todas las entradas, incluidos ids repetidos y tamaño (≤ 50 ids, ≤ 500 caracteres). `searchParams` saneados sin error.
- **Bitácora**: exactamente una entrada por decisión o cambio, en la misma transacción; masiva = una por marcaje aprobado. Contiene ids, estados, motivo o nota y `bulk`; nunca PIN, hashes, coordenadas, selfie ni datos biométricos. Los motivos son texto libre del revisor: la ayuda de D1 ya advierte que queda registrado.
- **Concurrencia**: `updateMany` condicional ("gana el primero"); `reviewedAt` esperado para H7; `CHECK` de base impide un `PENDING` con decisión.
- **Pre-nómina cerrada**: `assertPeriodOpen` en todas las rutas de escritura (2.5).
- **XSS**: motivos y notas se renderizan como texto de React (sin `dangerouslySetInnerHTML`).
- **CSRF**: Server Actions verifican `Origin`; cookie `sameSite=lax`.

## 6. Rendimiento

- Pendientes (200 en alcance): `count` + `findMany take 50` en paralelo por `Punch[companyId, status, occurredAt]`, con 3 relaciones por `select`. Objetivo ≤ 2 s p95 en staging [Probable: dos consultas indexadas de < 50 ms; se mide en F9].
- Revisados: `Punch[companyId, reviewedAt]`. Historial: `AuditLog[companyId, entity, entityId, createdAt]`.
- Masiva: 1 `findMany`, 1 `updateManyAndReturn`, 1 `createMany` de bitácora por petición, ≤ 50 filas.
- Dashboard: sustituye la carga de pendientes de 7 días (filas completas) por un `count` + 4 filas.

## 7. Plan de implementación

Rama: partir de Turnos (`origin/claude/project-thread-dq36rv`) o de `main` tras fusionar #9 (2.6). Cada tarea cierra con la secuencia de CI: `prisma generate` → `next typegen` → `tsc --noEmit` → `lint` → `test` → `build`. Las pruebas no tocan la base.

### Backend (`backend-dev`)

| # | Tarea | Depende de | Pruebas |
|---|---|---|---|
| B1 | Schema + migración `20261013200000_aprobacion_marcajes` (4.1) con CHECK manuales; `seedPendingPunches()` en `prisma/seed.ts`. | Turnos en la base de la rama | `prisma migrate diff --from-migrations --to-schema-datamodel` vacío; migración aplicada sobre una base local con el seed de Turnos. |
| B2 | `review-errors.ts` + `review-validation.ts`. | — | `review-validation.test.ts`: motivo vacío, solo espacios, 4, 5, 500 y 501 caracteres (con emojis y tildes contados como 1); nota vacía → `undefined`, 501 inválida; 0, 1, 50, 51 ids y repetidos; `expectedReviewedAt` no ISO; `viewParams` con `vista=xyz`, `pagina=0`, `-1`, `2.5`, `abc` → valores por defecto. |
| B3 | `review.ts` puro: `resolveScope`, `scopeWhere`, `decideReview`, `classifyConflict`, `partitionBulk`, `parseReviewHistory`. | — | `review.test.ts`: matriz completa rol × acción × (misma/otra empresa, misma/otra/sin sucursal, propio, PENDING/APPROVED humano/APPROVED automático/REJECTED, periodo cerrado); orden de prioridad (otra sucursal + propio → `NOT_FOUND`; propio + periodo cerrado → `OWN_PUNCH`); `scopeWhere` siempre con `companyId` y con `branchId` solo para SUPERVISOR; `resolveScope` (EMPLOYEE, sin empresa, supervisor sin sucursal); `classifyConflict` con revisor y sin revisor (automático); H7 `STALE` y `NOT_REVIEWED`; `partitionBulk` (15 → 14 + 1 omitido, id ajeno → `NOT_FOUND`, propio → `OWN_PUNCH`); `parseReviewHistory` con JSON inválido y acciones ajenas. |
| B4 | `review-scope.ts` (`reviewScope()`: 1 consulta `user.findFirst({ id: s.sub }, select role, companyId, branchId, employee.id)` + `resolveScope`), `period-lock.ts` (no-op documentado), `review-queries.ts`. El mapeo filas → `ReviewRow` va en una función pura `toReviewRow(row, scope)` dentro de `review.ts`. | B1, B3 | `toReviewRow`: `own`, nombre del revisor (empleado / correo / null), `decision` null si `reviewedAt` null, `locked` false. |
| B5 | **Corrección de seguridad** en `src/app/admin/asistencia/page.tsx`: usar `reviewScope()`; `NO_BRANCH` y `NO_COMPANY` devuelven estado vacío sin consultar. Puede salir sola en un PR pequeño antes del resto. | B3, B4 | Cubierto por `resolveScope`/`scopeWhere` en B3; QA manual con supervisor sin sucursal y SUPER_ADMIN sin empresa. |
| B6 | Acciones `approvePunch`, `rejectPunch`, `changePunchDecision`, `getPunchDetail`. | B2, B4 | Lógica ya probada en B3; prueba de que cada acción llama a `assertPeriodOpen` antes de escribir (inyectando una implementación que lanza) mediante una función orquestadora pura `runReview(deps, input)` con dependencias inyectadas (tx simulada en memoria): `count = 0` → conflicto clasificado; `audit` llamado exactamente 1 vez solo si `count = 1`. |
| B7 | `approvePunches` (masiva) con `auditMany`. | B6 | `runBulk(deps, ids)` con tx simulada: rollback si `partitionBulk` falla, `auditMany` con N entradas, omitidos sin entrada. |
| B8 | Dashboard: `computeDashboard` sin `pending`/`attention`; `page.tsx` usa `pendingForDashboard`. | B4 | `dashboard.test.ts` actualizado; pruebas de H3 "Efecto del rechazo": una entrada `REJECTED` no cuenta en presentes, "En vivo" ni `notPunchedToday` (y en `work-status.test.ts`). |

### Frontend (`frontend-dev`)

| # | Tarea | Depende de | Pruebas |
|---|---|---|---|
| F1 | `status-presentation.ts`: `punchStatusView` sin `deferred`, `deferredView`, `queuedPunchView`; `status-card.tsx` usa `queuedPunchView`. `date-format.ts`. Verificar `ClockAlert` y `LocateOff` tras `npm install` (si faltan, alternativas de 1.4). `Textarea` en `field.tsx`. | — (formatTime viene de Turnos) | `status-presentation.test.ts`: PENDING sigue "Pendiente de aprobación" aunque sea diferido; `deferredView` "Diferido"; `queuedPunchView` "Sin conexión". `date-format.test.ts`: "lun 12/10/2026", "13/10, 03:42 p. m.", medianoche y mediodía, cambio de día por UTC-4 (02:30 UTC = día anterior). |
| F2 | `review-presentation.ts`: evidencia, íconos, origen, línea de decisión, anuncios, resumen masivo, paginación, mensajes. | B3, F1 | "a 450 m · precisión ±30 m", "a 450 m · precisión desconocida", sin distancia → sin línea; "Dispositivo: 07:58 a. m. (12/10) · Recibido: 09:14 a. m. (13/10)" para los 3 motivos de hora; bandera desconocida → "Alerta de verificación" con `TriangleAlert`; `SUPERVISOR` → "Registrado por supervisor"; "Aprobado por Carlos Méndez · 13/10, 03:42 p. m." vs automático (sin línea); "15 aprobados", "1 aprobado", "14 aprobados, 1 omitido (ya revisado)", "13 aprobados, 2 omitidos (ya revisados)"; "Mostrando 51-100 de 200", "Página 2 de 4"; anuncio "… Quedan 11 pendientes." / "No quedan pendientes."; nombres accesibles "Aprobar marcaje de Ana Pérez, Entrada del lunes 12/10 a las 07:58 a. m.". |
| F3 | `dialog.tsx` (centrado / hoja inferior, Escape, foco de regreso) y `announcer.tsx`. | — | Prueba pura del destino de foco tras decidir `nextFocusTarget(ids, decidedId)` (siguiente, anterior si era la última, vacío). |
| F4 | Página: `view-tabs.tsx`, vista Pendientes (`review-list.tsx`: tabla ≥ 640 px y tarjetas, propio con `Lock`, "Inactivo", esqueletos), `pagination.tsx`, estados vacíos de la UX 4.1. Aprobar con un clic (`useActionState` por fila), conflicto con Alert enfocado + `refresh`. | B5, B6, F2, F3 | QA manual de todos los estados de 4.1. |
| F5 | D1 `reject-form.tsx` (contador "12 / 500", validación al enviar y luego al escribir/salir, texto conservado ante error) y D2 `punch-detail.tsx` (carga con `getPunchDetail`, nota opcional, Rechazar embebido, historial, "Cambiar a …" solo si `canChange`). | F4 | Prueba pura del contador y del texto "Sobran 8 caracteres". |
| F6 | H6: casillas, "Seleccionar los 50 de esta página", barra de selección, D3, resumen. | F4, B7 | Prueba pura de la selección (propios excluidos, tope 50, limpiar tras éxito). |
| F7 | Vistas "Todos" y "Revisados" en `punch-table.tsx` (conservando la columna "Turno" de Turnos): badges estado + Diferido, motivos originales, línea de decisión, "Detalle". Dashboard: `KpiCard` "Por aprobar" (`href`, hints) y `attention-list.tsx` (enlaces, orden ascendente, pie "Ver los N pendientes"). | B8, F2, F5 | `dashboard`: el total del KPI y el de la vista salen de `countPending` (misma función). |
| F8 | (Could, H9) `/marcar`: "Pendiente de revisión", "Aprobado", "Rechazado: {motivo}"; ayuda de D1 añade "El empleado verá este motivo." | B4, F1 | Prueba pura del texto por estado; la nota de aprobación nunca aparece. |
| F9 | QA y cierre: axe a 360 y 1280 en claro y oscuro con D1/D2/D3 abiertos, zoom 200 %, prueba de 3 personas (10 pendientes ≤ 3 min), p95 en staging con 200 pendientes, prueba manual de dos revisores simultáneos, README (Estructura y Estado). | Todas | Informe en `docs/qa/aprobacion-marcajes.md`. |

Orden: B1, B2, B3, F1, F3 en paralelo → B4 → **B5 (PR de seguridad, puede adelantarse)** → B6, F2 → B7, B8, F4 → F5, F6, F7 → F8 → F9. La migración va en el primer PR (se aplica a staging en el preview).

## 8. Riesgos y consecuencias

- **Dependencia de Turnos**: si #9 se retrasa o cambia `formatTime`, `auditMany` o la página de Asistencia, este trabajo debe rebasarse. Mitigación: B5 (seguridad) y B2/B3/F1-F3 (puros) no dependen de Turnos; si #9 se cancela, B1 añade `auditMany` y F1 hace el cambio de `formatTime` con el mismo texto de ADR 003.
- **Historial en la bitácora**: D2 depende del formato JSON de `AuditLog.before/after`. Se fija con `parseReviewHistory` y sus pruebas; un cambio de formato futuro debe mantener la lectura de las entradas antiguas.
- **Nombre del revisor**: los usuarios sin empleado vinculado aparecen con su correo ("Aprobado por admin@demo.do · …"), no con nombre. Si el dueño quiere nombre siempre, hace falta un campo `name` en `User` (fuera de alcance; ver pregunta R2).
- **Usuario revisor borrado**: `onDelete: SetNull` deja la decisión con "Aprobado por un usuario eliminado"; la bitácora conserva el `actorId`.
- **`reviewScope` lee de la base** (+1 consulta por petición) y duplica parte de `shiftScope`; unificar en `adminScope()` cuando ambos estén fusionados. El resto del Dashboard sigue usando el `branchId` del JWT: solo el bloque de pendientes queda consistente con la vista al instante.
- **Pre-nómina**: hasta que exista, cualquier marcaje se puede decidir sin límite de antigüedad (P9 ✔). Si la spec de pre-nómina no implementa `assertPeriodOpen` con el bloqueo de 2.5, la regla de inmutabilidad no se cumple en servidor.
- **Paginación por `skip`**: al decidir, las filas se corren entre páginas; aceptable con ≤ 50 por página y orden estable (`occurredAt, id`). La UX ya cubre "Esta página ya no tiene pendientes".
- **Cambio de semántica de `punchStatusView`**: quien pasara `{ deferred }` deja de compilar (solo `status-card.tsx`), lo que obliga a revisar el uso. Intencional.
- **Cambio del KPI "Por aprobar"**: pasa de 7 días a sin límite y deja de excluir empleados inactivos; el número subirá en empresas con pendientes antiguos (efecto buscado por P6 ★).

## 9. Preguntas abiertas para el dueño (★ = recomendación; el diseño usa la ★)

- **R1. ¿Se puede "cambiar la decisión" de un marcaje aprobado automáticamente al recibirlo?** La spec habla de "una decisión tomada por error" y H4 dice "solo pendientes". ★ No: H7 solo aplica a decisiones humanas (`NOT_REVIEWED`); rechazar un marcaje sin banderas sería "editar marcajes", otra feature. · Sí, ADMIN/HR pueden rechazar cualquier aprobado con motivo.
- **R2. Revisor sin empleado vinculado.** ★ Mostrar su correo. · Añadir nombre al usuario administrador (cambio de esquema y de alta de usuarios).
- **R3. Vista "Revisados"** (UX pregunta 2 ★, ya incluida): confirmar que se acepta pese a que la spec dejó fuera la pestaña "Rechazados" de Stitch.

ADR listo para aprobación del dueño
