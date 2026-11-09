# ADR 005: Turnos, fase 2 (borrador y publicación, salida anticipada, feriados y redondeo)

Fecha: 2026-10-13 · Estado: aprobado por el dueño el 2026-10-13 (todas las ★) · Autor: Arquitecto
Spec: `docs/specs/turnos-fase-2.md` (aprobada el 2026-10-13, todas las ★) · UX: `docs/ux/turnos-fase-2.md` (se asumen las ★ de su sección 10) · Amplía: `docs/adr/003-turnos.md` (aprobado; todo lo que no se cambia aquí sigue vigente, incluidas A1-A5)

## 1. Contexto

Historias que cubre este ADR:

| Historia | Cobertura |
|---|---|
| H14 Borrador y publicación (Must) | `ShiftAssignment` pasa a ser **el borrador**; nueva tabla `PublishedShift` con **la versión publicada**. Cambio sin publicar = diferencia por (empleado, día) calculada con una función pura. Acción `publishWeek` con huella de concurrencia, publicación inmediata de los casos de P20, bitácora de P33. |
| H15 Salida anticipada (Must) | Función pura `associateExits` + `earlyLeaveMinutes` (ventana de P23, umbral de P24) con 20 casos documentados (5 nocturnos). |
| H16 Feriados (Must) | `Holiday` ya existe (único por empresa y fecha). CRUD en `/admin/turnos/feriados`, cabecera del calendario. |
| H17 Redondeo y horas trabajadas (Must) | `Company.roundingMin` (ya existe) restringido a 0/5/10/15 + copia `roundingMin` por turno (P31, como la tolerancia). Función pura `workedMinutes` con 20 casos (5 nocturnos). |
| H19 Feriados en /marcar (Should) | `loadMyShifts` devuelve feriados de las dos semanas; lee solo `PublishedShift`. |
| H20 Salida anticipada en Asistencia (Should) | `entryShiftLabels` pasa a `punchShiftLabels` y etiqueta también las salidas. |
| H21 Descartar (Could) | Acción `discardWeek`, inversa de publicar, con la misma huella. |
| H22 Aviso de otras semanas (Could) | Una consulta SQL agregada por semana (`pendingWeeks`). |
| H23 | Nada. |

Estado actual revisado:
- `ShiftAssignment` guarda el horario real (`startAt`, `endAt`, `breakMin`, `toleranceMin`) y es la única fuente que leen el calendario, `/marcar`, el Dashboard y Asistencia (`src/lib/shifts/queries.ts`).
- El estado de asistencia se calcula al leer (`shiftStatus`, `associateEntries` en `src/lib/domain/shifts.ts`); no hay nada guardado que migrar.
- `Company.roundingMin` existe (por defecto 0) y no se usa. `roundTo()` de `src/lib/domain/hours.ts` ya redondea al múltiplo más cercano con empate hacia arriba (`Math.round` sobre el instante; como RD es UTC-4 exacto, los múltiplos de 5/10/15 min UTC coinciden con los locales).
- `Holiday` existe desde la migración inicial (FK a `Company`, `@@unique([companyId, date])`, RLS activo) y no se usa.
- Los cargadores solo leen `CLOCK_IN`; la salida y los descansos no se leen en Turnos.
- Las escrituras de turnos bloquean por empleado (`lockEmployees`) y por empresa para la tolerancia (`lockCompanyTolerance`, compartido/exclusivo).
- `requireManager()` redirige al supervisor a `/admin` (así se comporta hoy Plantillas).

## 2. Decisión

### 2.1 Resumen

1. **Dos tablas con el mismo formato**: `ShiftAssignment` es el borrador (lo que se edita y se valida; el código de edición de la fase 1 no cambia de tabla) y `PublishedShift` es la versión publicada (lo que leen `/marcar`, el estado de asistencia, los KPIs, la columna "Turno" de Asistencia, la salida anticipada y las horas trabajadas). No hay estado de borrador por fila ni banderas: **un cambio sin publicar es una celda (empleado, día) donde las dos tablas difieren** en `templateId`, `startAt`, `endAt` o `breakMin`. Así "uno por empleado y día" y "deshacer a mano deja de contar" salen solos (spec, Glosario).
2. **Publicar y descartar copian celdas**: publicar = para cada celda de la semana y sucursal (y del alcance del rol), reemplazar la fila publicada por la del borrador (o borrarla). Descartar = lo inverso. Una sola transacción, todo o nada.
3. **Publicación inmediata (P20)** con la misma función `syncPublished(cells)`: las acciones de ADMIN/HR sobre fechas `< hoy` sincronizan esas celdas en la misma transacción; la propagación de plantillas y la baja de empleados escriben en las dos tablas.
4. **Concurrencia**: el cliente envía la huella (`fingerprint`, SHA-256) del conjunto de diferencias que vio; el servidor bloquea a los empleados de la sucursal, recalcula y si la huella cambió responde `STALE` con el nuevo N sin publicar nada.
5. **Salida anticipada y horas trabajadas no se guardan**: se calculan al leer con funciones puras sobre `PublishedShift` y los marcajes no rechazados, como el estado de H6. El redondeo vive en el turno (`roundingMin`, copiado al crear y actualizado solo en turnos que no han empezado, igual que `toleranceMin`).
6. **Feriados**: CRUD simple sobre `Holiday`, sin cambios de schema. Solo informativo (P26): ninguna función de dominio los recibe.
7. **Sin librerías nuevas** (`node:crypto` para la huella).

### 2.2 Borrador y publicado: reglas

| Regla | Implementación |
|---|---|
| Qué se compara | `sameSchedule(a, b)`: mismo `templateId`, `startAt`, `endAt` y `breakMin`. `toleranceMin` y `roundingMin` no cuentan (se actualizan a la vez en las dos tablas, ver 2.4). |
| Clave de celda | `(employeeId, date)`. Un "mover" que cambia de celda son **2 cambios** (origen y destino) si los dos difieren de lo publicado; mover de vuelta los anula. Es la consecuencia directa del glosario ("uno por empleado y día"). |
| Agrupación | Semana (lunes-domingo) + sucursal **actual** del empleado (P15 y caso borde "Empleado que cambia de sucursal"). "Sin sucursal" para gestores. |
| Lo que ve el calendario | La ficha es el borrador (casos A-C de la UX). El estado de asistencia, la entrada, la salida y las horas salen de lo publicado (caso D/E: ficha del publicado con estado + "Sin publicar: …"). Un turno solo del borrador nunca tiene estado (caso F). |
| Validaciones de edición | Contra el borrador, sin cambios respecto a la fase 1 (H14 "Validaciones contra el borrador"). |
| Horas programadas (H11) y "Copiar semana anterior" | Borrador (sin cambios). |
| `/marcar`, KPIs, Asistencia, "Libre · marcó …" | Publicado. |
| Celdas de días pasados del supervisor | `splitForActor`: el supervisor solo publica/descarta celdas con `date >= hoy`; el resto se cuenta como `pastBlocked` y sigue "Sin publicar" (P22). |
| Carry-over "Hasta 06:00 a. m.: turno del lunes" | Del borrador (es información de planificación). |

### 2.3 Publicación inmediata (P20)

`syncPublished(tx, companyId, cells)` (en `src/lib/shifts/publication.ts`): `deleteMany` de `PublishedShift` en esas celdas + `createMany` desde `ShiftAssignment` de esas celdas. La usan:
- `assignShift`, `changeShift`, `removeShift`, `moveOrCopyShift` cuando `scope.canEditPast` y la fecha de la celda es `< hoy` (en mover se evalúan origen y destino por separado). Si la celda tenía un cambio pendiente de otro usuario, también queda publicado: es un cambio de ADMIN/HR en fecha pasada.
- `publishWeek` con el conjunto permitido.

Escritura directa en las dos tablas (sin `syncPublished`):
- **Propagación de plantilla** (`saveTemplate`): el `UPDATE` por fecha se aplica a `ShiftAssignment` **y** a `PublishedShift` (`templateId = :id AND date >= hoy`). Los solapes se comprueban en las dos versiones (`findPropagationConflicts` contra los vecinos del borrador y contra los del publicado); si alguno choca, rollback como en A2.
- **Baja de empleado** (`setEmployeeActive(false)`): `deleteMany` de turnos `date > hoy` en las dos tablas; la bitácora sigue registrando los del borrador (una entrada por turno, como en la fase 1) y añade `after.alsoPublished: true` si existía fila publicada.

### 2.4 Tolerancia y redondeo por turno

- `saveTolerance` pasa a `saveShiftSettings` (un formulario, D4 con dos campos). Bajo el bloqueo exclusivo de empresa (se reutiliza `lockCompanyTolerance`, renombrado `lockCompanySettings`, misma clave), actualiza `Company` y, en **las dos tablas**, `toleranceMin`/`roundingMin` de los turnos con `startAt > now` (P31, A1). Una entrada de bitácora por valor cambiado (`company.lateTolerance`, `company.rounding`).
- Las asignaciones leen tolerancia **y** redondeo con el bloqueo compartido (`companySettings(tx)`), y los copian en el turno nuevo.
- Publicar copia `toleranceMin` y `roundingMin` desde el borrador. Como el ajuste actualiza las dos tablas a la vez, el valor copiado es siempre el vigente para turnos no empezados.

### 2.5 Concurrencia de publicar y descartar

1. `publishWeek({ branch, monday, fingerprint })` → `shiftScope()` → zod → `canSeeBranch` → transacción:
2. Sucursal de la empresa (`branchInCompany`); ids de los empleados de la sucursal (activos o no) → `lockEmployees` (orden lexicográfico, igual que las ediciones, que bloquean al empleado antes de escribir; así una edición y una publicación nunca se intercalan) → `lockCompanySettings` compartido.
3. Lee borrador y publicado de la semana para esos empleados → `diffCells` → `fingerprint = sha256(fingerprintSource(diffs))` (incluye id y `updatedAt` de cada fila implicada, así "agregar y quitar otro" también invalida).
4. `decidePublish`: huella distinta → `STALE` con el N actual (texto de la spec); sin celdas permitidas → `EMPTY`; si no, `syncPublished(allowed)` + **una** entrada de bitácora.
5. `refresh()`.

`discardWeek` igual, con `restoreDraft(allowed)` y una entrada de bitácora por celda (H21). Antes de escribir se comprueba que el borrador resultante no tenga solapes con celdas que se mantienen (solo posible en un descarte parcial del supervisor o en el borde de semana): si los hay, `OVERLAP` y no se descarta nada (pregunta A7).

Nota: `saveShiftSettings` y la propagación de plantillas cambian `updatedAt` en ambas tablas (borrador y publicado), por lo que pueden provocar `STALE` en un diálogo de publicar o descartar ya abierto. Falla del lado seguro: el usuario ve el N actual y reintenta.

Rendimiento del bloqueo: hasta ~60 bloqueos consultivos por publicación; `lockEmployees` pasa a una sola sentencia (`SELECT pg_advisory_xact_lock(hashtext(k)) FROM unnest($1::text[]) WITH ORDINALITY AS t(k, o) ORDER BY o`) con las claves ya ordenadas, para no hacer 60 viajes al pooler.

### 2.6 Salida asociada, salida anticipada y horas trabajadas

- **Salida asociada** (P23): para cada turno publicado con entrada asociada `E`, la ventana es `(E.at, límite]` con `límite = min(endAt + 4 h, inicio del siguiente turno publicado del empleado − 1 ms)` y `at <= now`. Dentro de la ventana se miran los eventos `CLOCK_OUT` y `CLOCK_IN` que **no** sean la entrada asociada de otro turno. Si el último evento es `CLOCK_OUT`, esa es la salida asociada; si es `CLOCK_IN`, no hay salida (el empleado volvió a entrar: "al marcar entrada de nuevo la marca desaparece"). Rechazados nunca llegan (el cargador los excluye); pendientes y diferidos cuentan, con sus marcas.
- **Salida anticipada** (P24): `N = floor((endAt − salida) / 1 min)`; se muestra si `N > toleranceMin` del turno. Es la misma regla que `lateMinutes` (simétrica). Usa la hora real.
- **Horas trabajadas** (P28-P30): `floor((r(salida) − r(entrada) − Σ (r(finDescanso) − r(inicioDescanso))) / 1 min)`, mínimo 0, con `r = roundTo(·, shift.roundingMin)` y los descansos marcados (no rechazados) con hora real dentro de `(E.at, salida.at)`. Solo con entrada y salida asociadas; si falta la entrada, `MISSING ENTRY` ("Falta la entrada"); si hay entrada y falta la salida, `MISSING EXIT`. Las horas cuentan para la fecha de inicio del turno (el redondeo no mueve marcajes de turno: la asociación ya se hizo con la hora real).
- Pares de descanso incompletos (no los define la spec, pregunta A8 ★): inicio sin fin antes de la salida descuenta hasta la salida; fin sin inicio se ignora.
- **El tramo entre una salida intermedia y una nueva entrada NO cuenta como trabajado** (decisión del dueño 2026-10-13): `workedMinutes` suma los pares entrada→salida dentro del turno, con cada marcaje redondeado, menos los descansos. El tiempo fuera con permiso aprobado queda para la spec de Permisos; hoy no existe ese dato.

### 2.7 Componentes y archivos

Crear:
```
prisma/migrations/20261013230000_turnos_fase_2/migration.sql  # ver 4.1
src/lib/domain/shift-draft.ts           # sameSchedule, diffCells, splitForActor, fingerprintSource, decidePublish, decideDiscard
src/lib/domain/shift-draft.test.ts
src/lib/domain/shift-exit.ts            # associateExits, earlyLeaveMinutes, EXIT_WINDOW_AFTER_MIN
src/lib/domain/shift-exit.test.ts
src/lib/domain/early-exit.cases.ts      # 20 casos H15 (5 nocturnos), tabla 4.2.2
src/lib/domain/worked-time.ts           # ROUNDING_OPTIONS, normalizeRounding, workedMinutes
src/lib/domain/worked-time.test.ts
src/lib/domain/worked-time.cases.ts     # 20 casos H17 (5 nocturnos), tabla 4.2.3
src/lib/shifts/publication.ts           # server-only: loadBranchWeekCells, syncPublished, restoreDraft, pendingWeeks, weekPendingCount
src/lib/shifts/holidays.ts              # server-only: loadHolidays(companyId, year), holidaysInRange(companyId, from, to)
src/lib/admin/holiday-validation.ts     # zod de feriados y ?anio= (puro)
src/lib/admin/holiday-validation.test.ts
src/app/admin/turnos/publication-actions.ts   # publishWeek, discardWeek
src/app/admin/turnos/week-bar.tsx             # B1 (insignia, botones, alerts de resultado y de otras semanas)
src/app/admin/turnos/dialogs/{publish,discard}.tsx  # D6, D7
src/app/admin/turnos/feriados/page.tsx        # P6
src/app/admin/turnos/feriados/actions.ts      # saveHoliday, deleteHoliday
src/app/admin/turnos/feriados/holiday-manager.tsx  # lista, selector de año, D8, D9
```
Modificar:
```
prisma/schema.prisma                    # PublishedShift, roundingMin en ShiftAssignment, relaciones inversas
prisma/seed.ts                          # publicar la semana demo; 1 cambio sin publicar; feriado 25/12/2026 "Navidad"
src/lib/domain/shifts.ts                # ShiftLite + roundingMin (opcional en tipos de entrada antiguos → requerido)
src/lib/domain/shifts.test.ts           # los 50 casos de H6 se repiten con roundingMin 0/5/10/15 (mismo resultado)
src/lib/shifts/queries.ts               # loadWeek, loadMyShifts, todayShiftKpis, punchShiftLabels (ex entryShiftLabels)
src/lib/shifts/week-view.ts (+test)     # celda con borrador/publicado/asistencia, feriados, publicación, redondeo
src/lib/shifts/summaries.ts (+test)     # computeShiftKpis sin cambios de lógica; buildPunchLabels con salidas
src/lib/shifts/permissions.ts (+test)   # canPublishDate, canManageHolidays, canConfigureRounding
src/lib/shifts/scope.ts                 # lockEmployees en una sentencia
src/lib/shifts/errors.ts (+test)        # códigos EMPTY, PUBLISH_STALE; tipos PublicationResult; ShiftActionResult.pending
src/lib/shifts/template-propagation.ts (+test)  # conflictos contra vecinos del borrador y del publicado
src/lib/admin/shift-validation.ts (+test)       # roundingSchema, settingsSchema, publishInput, discardInput
src/app/admin/turnos/actions.ts         # publicación inmediata P20, bitácora con `publication`, pending en el resultado, saveShiftSettings
src/app/admin/turnos/plantillas/actions.ts      # propagación en las dos tablas
src/app/admin/empleados/actions.ts      # baja: borra en las dos tablas
src/app/admin/turnos/{board,week-grid,day-view,shift-chip,cell-menu,legend,toolbar}.tsx, dialogs/settings.tsx
src/app/admin/page.tsx                  # sin cambios de código: todayShiftKpis ya lee lo publicado
src/app/admin/asistencia/page.tsx + punch-table.tsx  # etiqueta de salidas
src/app/marcar/my-shifts.tsx            # feriados en "Ver mis turnos"
src/lib/ui/shift-presentation.ts (+test), src/lib/ui/shift-text.ts (+test)  # textos nuevos (ver 4.7)
src/lib/ui/contrast.test.ts             # pares nuevos del override (borde --warning sobre --surface y --brand-soft)
README.md                               # Estructura y Estado
```

### 2.8 Choques entre la UX y lo técnico (explícitos)

| # | UX | Problema | Decisión |
|---|---|---|---|
| C1 | 3.2: "[A] en fechas pasadas: nunca muestran la marca" | La spec (H14 "Sin cambios de días pasados para el supervisor") exige que ADMIN/HR **publiquen** cambios de días pasados que dejó un supervisor; si no ven la marca, no saben qué publican. | La marca se muestra siempre que borrador ≠ publicado, para todos los roles. Lo que es cierto es que **las ediciones propias** de ADMIN/HR en días pasados nunca la generan (se publican al instante). Frontend aplica la regla del dato, no la del rol. |
| C2 | 4.1: "Error al cargar el contador o el aviso" como estado separado | El contador sale del mismo cargador que la grilla (mismas filas); no puede fallar por separado. | Si falla `loadWeek`, se muestra el `LoadError` de siempre. Solo el aviso de otras semanas (H22, consulta aparte) puede faltar: entonces no se muestra y no se bloquea "Publicar". |
| C3 | F17: el supervisor en `/admin/turnos/feriados` "redirige a `/admin/turnos` (como Plantillas)" | Plantillas redirige a `/admin` (`requireManager`). | Feriados redirige a `/admin/turnos` como pide la UX (guardia propia, 4.6). Plantillas no se toca. |
| C4 | 3.5: selector de año fijo (anterior · en curso · siguiente) + "la lista muestra el año de la fecha guardada" | Un feriado guardado en 2029 dejaría la lista en un año no alcanzable desde el selector. | Pregunta A10 ★: la fecha de un feriado debe caer en uno de esos tres años. |
| C5 | M1 4.2 "Cálculo no disponible" | Las horas se calculan en el mismo cargador; si falla, falla la semana. | El estado solo aparece si el dato es inconsistente (p. ej. `roundingMin` fuera de rango leído de una fila antigua, que `normalizeRounding` trata como 0). En la práctica no se verá. |

## 3. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| Una sola tabla con columnas `pub*` (horario publicado) y bandera "quitado en borrador" | No representa mover un turno: la misma fila tendría que estar a la vez en la celda de origen (publicado) y en la de destino (borrador), y el índice único `(employeeId, date)` se rompe. Además cada lectura tendría que elegir columnas según el lector. |
| Columna `state` (`DRAFT`/`PUBLISHED`/`DELETED`) con dos filas por celda en la misma tabla | Rompe `@@unique([employeeId, date])` (necesitaría un índice único parcial, que Prisma 6 no expresa: el mismo problema anotado en ADR 002/003) y obliga a filtrar `state` en las ~15 consultas existentes; un olvido filtra borradores al empleado (métrica "Aislamiento del borrador": 0 casos). Con dos tablas el aislamiento es estructural. |
| Instantánea JSON por semana y sucursal (`WeekPublication { json }`) | `/marcar`, KPIs y Asistencia tendrían que leer y fusionar JSON por rango de fechas; la sucursal en la clave choca con P15 (el empleado que cambia de sucursal). |
| Contador de cambios guardado (tabla `PendingChange` o columna) | Hay que mantenerlo en cada acción, masiva, propagación y deshacer manual (que debe restar); la diferencia calculada es exacta por definición y cuesta ≤ 800 filas por semana. |
| Concurrencia comparando solo el número N | Un usuario que agrega un cambio y otro que deshace otro dejan el mismo N con contenido distinto: se publicaría algo que nadie revisó. La huella cuesta lo mismo. |
| `SERIALIZABLE` para publicar | Mismo motivo que en ADR 003: reintentos por falsos conflictos. El bloqueo por empleado ya es el que usan las ediciones. |
| Guardar salida anticipada y horas trabajadas | Mismos motivos que ADR 003 para el estado: varias vías de cambio (aprobación, rechazo, publicación, cambio de redondeo) y la spec dice "no se guardan, se calculan". |
| Recalcular horas con el redondeo vigente (sin columna en el turno) | Incumple P31 ★. |
| Validar el largo del nombre del feriado con `CHECK` en la base | Los feriados existentes "se muestran sin cambios" (spec 5); un `CHECK` haría fallar la migración si hubiera alguno de más de 60 caracteres. Se valida en la app. |

## 4. Contratos

### 4.1 Modelo de datos y migración

```prisma
model Company {
  // ...existentes; roundingMin ya existe (0 = sin redondeo), ahora con CHECK IN (0,5,10,15)
  publishedShifts PublishedShift[]
}
model Employee      { /* ... */ publishedShifts PublishedShift[] }
model ShiftTemplate { /* ... */ publishedShifts PublishedShift[] }

model ShiftAssignment {          // = BORRADOR (sin otros cambios)
  // ...campos de ADR 003
  roundingMin Int                // nuevo: redondeo vigente al crear o al cambiarlo antes de que empiece (P31)
}

model PublishedShift {           // = VERSIÓN PUBLICADA (mismo formato que el borrador)
  id           String        @id @default(cuid())
  companyId    String
  company      Company       @relation(fields: [companyId], references: [id], onDelete: Cascade)
  employeeId   String
  employee     Employee      @relation(fields: [employeeId], references: [id], onDelete: Cascade)
  templateId   String
  template     ShiftTemplate @relation(fields: [templateId], references: [id]) // RESTRICT, como el borrador
  date         DateTime      @db.Date
  startAt      DateTime
  endAt        DateTime
  breakMin     Int
  toleranceMin Int
  roundingMin  Int
  publishedAt  DateTime      @default(now())
  updatedAt    DateTime      @updatedAt

  @@unique([employeeId, date])
  @@index([companyId, date])     // /marcar, KPIs, semana
  @@index([templateId, date])    // propagación de plantilla
}

model Holiday { /* sin cambios: id, companyId (FK), date @db.Date, name; @@unique([companyId, date]) */ }
```

Migración `20261013230000_turnos_fase_2` (`prisma migrate dev --create-only` + SQL manual):
```sql
-- 1. Redondeo de empresa: fuera de {0,5,10,15} pasa a "Sin redondeo" (spec 5, "Empresas existentes").
UPDATE "Company" SET "roundingMin" = 0 WHERE "roundingMin" NOT IN (0, 5, 10, 15);
ALTER TABLE "Company" ADD CONSTRAINT "Company_roundingMin_check" CHECK ("roundingMin" IN (0, 5, 10, 15));

-- 2. Redondeo por turno en el borrador.
ALTER TABLE "ShiftAssignment" ADD COLUMN "roundingMin" INTEGER NOT NULL DEFAULT 0;
UPDATE "ShiftAssignment" a SET "roundingMin" = c."roundingMin" FROM "Company" c WHERE c."id" = a."companyId";
ALTER TABLE "ShiftAssignment" ALTER COLUMN "roundingMin" DROP DEFAULT;
ALTER TABLE "ShiftAssignment" ADD CONSTRAINT "ShiftAssignment_roundingMin_check" CHECK ("roundingMin" IN (0, 5, 10, 15));

-- 3. Versión publicada (generado por Prisma: tabla, índices y FKs) + SQL manual:
ALTER TABLE "PublishedShift" ADD CONSTRAINT "PublishedShift_duration_check" CHECK ("endAt" > "startAt" AND "endAt" - "startAt" < interval '24 hours');
ALTER TABLE "PublishedShift" ADD CONSTRAINT "PublishedShift_breakMin_check" CHECK ("breakMin" >= 0);
ALTER TABLE "PublishedShift" ADD CONSTRAINT "PublishedShift_toleranceMin_check" CHECK ("toleranceMin" BETWEEN 0 AND 60);
ALTER TABLE "PublishedShift" ADD CONSTRAINT "PublishedShift_roundingMin_check" CHECK ("roundingMin" IN (0, 5, 10, 15));
ALTER TABLE "PublishedShift" ENABLE ROW LEVEL SECURITY;   -- cierra PostgREST, como el resto (ver enable_rls)

-- 4. Backfill: todo lo que existe queda publicado → N = 0 en todas las semanas y /marcar no cambia.
INSERT INTO "PublishedShift" ("id","companyId","employeeId","templateId","date","startAt","endAt","breakMin","toleranceMin","roundingMin","publishedAt","updatedAt")
SELECT 'p' || a."id", a."companyId", a."employeeId", a."templateId", a."date", a."startAt", a."endAt", a."breakMin", a."toleranceMin", a."roundingMin", CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM "ShiftAssignment" a;
```
- Todo es transaccional; `prisma migrate diff --from-migrations --to-schema-datamodel` debe quedar vacío (los CHECK y el RLS no generan drift).
- `Holiday` no cambia; ya tiene FK, único y RLS.
- Bitácora: `AuditLog` sin cambios.

### 4.2 Lógica de dominio pura (`src/lib/domain/`)

#### 4.2.1 Firmas

```ts
// shift-draft.ts
interface CellShift { id: string; employeeId: string; date: LocalDate; templateId: string; startAt: Date; endAt: Date; breakMin: number; version: string /* updatedAt ISO */ }
interface CellDiff { employeeId: string; date: LocalDate; draft: CellShift | null; published: CellShift | null }
sameSchedule(a: CellShift, b: CellShift): boolean                 // templateId, startAt, endAt, breakMin
diffCells(draft: readonly CellShift[], published: readonly CellShift[]): CellDiff[]   // orden (date, employeeId)
splitForActor(diffs: CellDiff[], role: Role, today: LocalDate): { allowed: CellDiff[]; pastBlocked: CellDiff[] }  // usa canPublishDate
fingerprintSource(diffs: CellDiff[]): string                      // "emp|date|draftId@version|pubId@version\n…"; el hash va en publication.ts
decidePublish(i: { role; today; diffs; fingerprint: string; expected: string }):
  | { ok: false; code: "STALE"; pending: number }
  | { ok: false; code: "EMPTY"; pastBlocked: number }
  | { ok: true; cells: CellDiff[]; pastBlocked: number }
decideDiscard(i: { ...lo mismo; keptNeighbours: ShiftLite[] /* borrador que se mantiene, ±1 día */ }):
  mismo resultado | { ok: false; code: "OVERLAP"; conflicts: { employeeId; date }[] }

// shift-exit.ts
interface PunchMark { id: string; employeeId: string; type: "CLOCK_IN" | "CLOCK_OUT" | "BREAK_START" | "BREAK_END"; at: Date; status: "APPROVED" | "PENDING"; deferred: boolean }
EXIT_WINDOW_AFTER_MIN = 240
associateExits(shifts: ShiftLite[], entries: Map<shiftId, EntryLite>, punches: PunchMark[], now: Date): Map<shiftId, PunchMark>
earlyLeaveMinutes(endAt: Date, exitAt: Date, toleranceMin: number): number   // N si N > tolerancia; si no 0

// worked-time.ts
ROUNDING_OPTIONS = [0, 5, 10, 15] as const; type RoundingMin = (typeof ROUNDING_OPTIONS)[number]
normalizeRounding(n: number): RoundingMin                         // fuera de la lista → 0
type Worked = { kind: "OK"; minutes: number; roundingMin: RoundingMin } | { kind: "MISSING"; missing: "ENTRY" | "EXIT" }
workedMinutes(shift: ShiftLite /* + roundingMin */, entry: EntryLite | undefined, exit: PunchMark | undefined, punches: PunchMark[]): Worked
//   reutiliza roundTo() de hours.ts (empate hacia arriba)

// shifts.ts: ShiftLite gana roundingMin; shiftStatus, associateEntries, lateMinutes NO lo leen.
```

`src/lib/shifts/week-view.ts` (puro) combina todo; los `Date` viajan como ISO.

#### 4.2.2 Casos H15 (`early-exit.cases.ts`)
Turno "Matutino" 07:00-15:00 del lunes 19/10/2026 y "Cierre" 22:00-06:00 del viernes 16/10, tolerancia 10. Esperado = salida asociada y "Salió N min antes" (— = sin marca).

| # | Marcajes (además de la entrada indicada) | Esperado |
|---|---|---|
| 1 | E 06:55, S 14:30 | S 14:30, **30** (spec) |
| 2 | E 06:55, S 14:50:00 | S 14:50, — (N = 10) |
| 3 | E 06:55, S 14:49:01 | S 14:49:01, — (N = 10) |
| 4 | E 06:55, S 14:49:00 | **11** |
| 5 | E 07:20, S 14:00 | Tardanza 20 + **60** |
| 6 | E 06:55, S 11:00, E 11:30, S 15:05 | S 15:05, — |
| 7 | E 06:55, S 11:00 (now 12:00) | **240** |
| 8 | E 06:55, S 11:00, E 11:30 (now 13:00) | sin salida, — |
| 9 | E 06:55, S 15:00:00 | S 15:00, — (N = 0) |
| 10 | E 06:55, S 19:30 | sin salida (> fin + 4 h), — |
| 11 | E 06:55, S 19:00:00 | S 19:00 (borde incluido), — |
| 12 | E 06:55, S 14:30 pendiente | **30** + marca "Pendiente" de la salida |
| 13 | E 06:55, S 14:30 diferida | **30** + "Diferido" |
| 14 | E 06:55, S 13:00, S 14:30 rechazada | S 13:00, **120** |
| 15 | sin entrada (Ausente), S 14:00 | —, sin texto de salida |
| 16 | E 06:55, S 14:30 con now 14:00 (reloj adelantado) | sin salida, — |
| 17 | Cierre: E vie 21:55, S sáb 05:30 | celda del viernes **30**; sábado nada |
| 18 | Cierre: E 21:55, S sáb 05:50 | — (N = 10) |
| 19 | Cierre: E 21:55, S sáb 05:49 | **11** |
| 20 | Cierre + Matutino del sábado 07:00: E vie 21:58, S sáb 05:40, E sáb 06:50, S sáb 14:55 | viernes **20**; sábado — (N = 5); la entrada de las 06:50 no reabre el viernes |
| 21 | Cierre: E 21:55, S sáb 10:30 | sin salida (> 06:00 + 4 h), — |

Son 21 filas: la fila 11 es un borde adicional fuera del recuento de la métrica (16 + 5 nocturnas; la métrica toma 15 + 5 = 20 sin la 11).

#### 4.2.3 Casos H17 (`worked-time.cases.ts`)
Mismos turnos; D = descanso (inicio-fin). Todos verifican además que estado y tardanza son idénticos con 0/5/10/15.

| # | Redondeo | Marcajes | Esperado |
|---|---|---|---|
| 1 | 15 | E 06:53, D 12:00-13:00, S 15:07 | **420** "Trabajó 7 h (redondeo 15 min)" (spec) |
| 2 | 0 | ídem | **434** "Trabajó 7 h 14 min" (spec) |
| 3 | 5 | ídem | 06:55-15:05 − 60 = **430** |
| 4 | 10 | ídem | 06:50-15:10 − 60 = **440** |
| 5 | 15 | E 07:07:29, S 15:00 | 07:00 → **480** (empate, spec) |
| 6 | 15 | E 07:07:30, S 15:00 | 07:15 → **465**; estado Puntual |
| 7 | 10 | E 07:05:00, S 15:00 | 07:10 → **470** (empate hacia arriba) |
| 8 | 15 | E 07:12, S 15:00 | **465**; estado Tardanza 12 (no 15) |
| 9 | 15 | E 07:00, S 14:48 | 14:45 → **465**; "Salió 12 min antes" (hora real) |
| 10 | 0 | E 07:00, sin salida (now 16:00) | MISSING EXIT "Falta la salida" |
| 11 | 0 | sin entrada (Ausente) | MISSING ENTRY "Falta la entrada" |
| 12 | 15 | E 07:00, D 10:00-10:15, D 12:00-12:58, S 15:00 | 480 − 15 − 60 = **405** |
| 13 | 0 | E 07:00, D inicio 14:00 sin fin, S 15:00 | **420** (A8 ★) |
| 14 | 0 | E 07:00, D fin 12:00 sin inicio, S 15:00 | **480** (A8 ★) |
| 15 | 0 | E 06:55, S 11:00, E 11:30, S 15:05 | **460** (245 + 215; el tramo fuera no cuenta) |
| 16 | 15 | Cierre: E vie 21:53, S sáb 06:07 | **480** "Trabajó 8 h (redondeo 15 min)" (spec) |
| 17 | 15 | Cierre: E vie 23:53 (→ 00:00 sáb), S 06:07 | **360** en el viernes; Tardanza 113 (spec) |
| 18 | 0 | Cierre: E 21:53, S 06:07 | **494** |
| 19 | 10 | Cierre: E 21:55 (→ 22:00), D 02:00-02:30, S 06:04 (→ 06:00) | **450** |
| 20 | 5 | Cierre + Matutino del sábado: E vie 22:02, S sáb 05:58, E sáb 06:58, S sáb 15:00 | viernes **480**; sábado **480** |

Además: `shifts.test.ts` recorre los 50 casos de H6 con `roundingMin` 0, 5, 10 y 15 y exige el mismo estado (métrica "Exactitud").

### 4.3 Validación (zod 4)

| Esquema | Reglas y mensajes |
|---|---|
| `roundingSchema` (`shift-validation.ts`) | string/number → uno de `0,5,10,15`; si no: "Elige una de las opciones de redondeo". |
| `settingsSchema` | `{ toleranceMin: toleranceSchema, roundingMin: roundingSchema }`; errores por campo (`FieldFormState`). |
| `publishInput` / `discardInput` | `{ branch: id \| "sin", monday: LocalDate, fingerprint: /^[0-9a-f]{64}$/ }`, `.strict()`. `monday` se normaliza a lunes. |
| `holidaySchema` (`holiday-validation.ts`) | `id` opcional; `date`: vacío → "Elige la fecha del feriado"; no `YYYY-MM-DD` válido → "Escribe una fecha válida (DD/MM/AAAA)"; año fuera de {anterior, en curso, siguiente} → "Elige una fecha de 2025, 2026 o 2027" † (A10); `name`: trim, vacío → "Escribe el nombre del feriado", > 60 → "El nombre puede tener hasta 60 caracteres". Devuelve **todos** los errores. |
| `yearParam(raw, today)` | `?anio=` entero en {anterior, en curso, siguiente}; lo demás → año en curso (sin error). |

### 4.4 Server Actions

Tipos (en `src/lib/shifts/errors.ts`):
```ts
type ShiftActionResult =                                     // amplía el de ADR 003
  | { ok: true; message: string; weekHours?: …; pending: number /* N de la semana y sucursal de la celda */; instant?: boolean /* P20 */ }
  | { ok: false; code: ShiftErrorCode; message: string; overlap?: … };
type PublicationResult =
  | { ok: true; count: number; pastBlocked: number; message: string }  // "3 cambios publicados" | "2 cambios publicados; 1 de un día pasado solo lo puede publicar administración o RRHH"
  | { ok: false; code: "STALE"; pending: number; message: string }     // "La semana cambió: ahora hay 4 cambios sin publicar. Revisa y vuelve a publicar." (descartar: "… vuelve a descartar.")
  | { ok: false; code: "EMPTY" | "FORBIDDEN" | "INVALID" | "OVERLAP"; message: string; conflicts?: { employeeId; name; date }[] };
```

`src/app/admin/turnos/actions.ts` (cambios):

| Acción | Cambio | Bitácora |
|---|---|---|
| `assignShift`, `changeShift`, `removeShift`, `moveOrCopyShift` | Tras escribir el borrador: si `scope.canEditPast` y la fecha de la celda (origen y/o destino) `< hoy` → `syncPublished` de esas celdas e `instant: true`. Devuelven `pending` (`weekPendingCount` de la semana y sucursal actual del empleado de la celda destino, con `diffCells`). Copian `roundingMin` vigente al crear. | Como H7 + `after.publication: "draft" \| "instant"` (en `remove`, `after: { publication }`). |
| `copyPreviousWeek`, `applyTemplateToEmployees` | Sin cambios de lógica (días pasados ya se omiten); `persistPlan` copia `roundingMin`. | Ídem + `publication: "draft"`. |
| `saveShiftSettings(_, FormData)` (sustituye a `saveTolerance`) | `requireManager`; `settingsSchema`; bloqueo exclusivo; actualiza `Company` y `toleranceMin`/`roundingMin` de turnos `startAt > now` en las dos tablas. | `company.lateTolerance` y/o `company.rounding` (`before/after`), solo si cambió. |

`src/app/admin/turnos/publication-actions.ts`:

| Acción | Quién | Pasos | Bitácora |
|---|---|---|---|
| `publishWeek(publishInput)` | ADMIN, HR, SUPER_ADMIN; SUPERVISOR solo su sucursal y `date >= hoy` | 2.5. `FORBIDDEN` si `!canSeeBranch` o la sucursal no es de la empresa (sin revelar existencia). | **Una** entrada: `action "shiftWeek.publish"`, `entity "ShiftWeek"`, `entityId "<branchId\|sin>:<monday>"`, `after { branchId, branchName, monday, sunday, published, pastBlocked, cells: [{ employeeId, date }] }` (P33). |
| `discardWeek(discardInput)` | Ídem | 2.5 con `restoreDraft` y comprobación de solapes del borrador resultante. | Una por celda: `shift.discard`, `before` = borrador, `after` = publicado (o `null`). |

`src/app/admin/turnos/feriados/actions.ts` (`requireManager`; `FieldFormState`):

| Acción | Detalle | Bitácora |
|---|---|---|
| `saveHoliday(_, FormData)` | Crear o editar (`updateMany where { id, companyId }`; 0 filas → "El feriado ya no existe"). P2002 → `fieldErrors.date = "Ya hay un feriado registrado el 25/12/2026"`. Devuelve `year` para que la lista muestre el año de la fecha guardada. | `holiday.create` (`after`) / `holiday.update` (`before/after` con fecha y nombre) |
| `deleteHoliday(id)` | `findFirst({ id, companyId })` + `deleteMany({ id, companyId })`. | `holiday.delete` (`before`) |

Todas terminan con `refresh()`.

### 4.5 Consultas de lectura

`src/lib/shifts/publication.ts` (`server-only`; todas con `companyId` del alcance):
```ts
loadBranchWeekCells(tx, companyId, branchId | null, monday): { employeeIds; draft: CellShift[]; published: CellShift[] }
syncPublished(tx, companyId, cells: { employeeId; date }[]): Promise<void>   // borra y copia desde el borrador
restoreDraft(tx, companyId, diffs: CellDiff[]): Promise<{ before; after }[]>  // actualiza/crea/borra en el borrador
weekPendingCount(tx, companyId, employeeId, date): Promise<number>
pendingWeeks(companyId, branchId | null, fromMonday): Promise<{ monday: LocalDate; count: number }[]>
```
`pendingWeeks` (H22) es SQL agregado para no traer todas las semanas futuras a Node:
```sql
-- Ilustrativo. d = borrador y p = publicado de empleados con la sucursal pedida, date >= :fromMonday, mismo companyId.
SELECT date_trunc('week', COALESCE(d."date", p."date"))::date AS monday, count(*)::int AS count
FROM d FULL OUTER JOIN p ON p."employeeId" = d."employeeId" AND p."date" = d."date"
WHERE d."id" IS NULL OR p."id" IS NULL
   OR d."templateId" <> p."templateId" OR d."startAt" <> p."startAt" OR d."endAt" <> p."endAt" OR d."breakMin" <> p."breakMin"
GROUP BY 1 ORDER BY 1;
```
(`date_trunc('week')` es lunes ISO, igual que `weekStart`). La condición replica `sameSchedule`; ver riesgos.

`src/lib/shifts/queries.ts`:
```ts
loadWeek(scope, { branch, monday }, now): WeekView
interface WeekView {                       // amplía ADR 003
  ...;
  roundingMin: RoundingMin;
  canManageHolidays: boolean; canConfigure: boolean;
  holidays: Record<LocalDate, string>;      // solo las 7 fechas
  publication: { pending: number; allowed: number; pastBlocked: number; fingerprint: string };
  otherWeeks: { monday: LocalDate; count: number }[] | null;   // null = no se pudo cargar (no se muestra aviso)
  cells: Record<key, WeekCell>;
}
interface WeekCell {
  shift?: DraftShiftView;                   // borrador: id (para acciones), plantilla, horas, scheduledMin, overnight
  published?: PublishedShiftView;           // solo si difiere del borrador: para "Antes: …" / "Sin publicar: …"
  unpublished: boolean;
  attendance?: {                            // calculado con el publicado; ausente si no hay publicado o es FUTURE
    status: ShiftStatus["kind"]; lateMin?: number;
    entryAt?: string; entryPending?: boolean; entryDeferred?: boolean;
    exit?: { at: string; pending: boolean; deferred: boolean; earlyMin?: number };
    worked?: { minutes: number; roundingMin: RoundingMin } | { missing: "ENTRY" | "EXIT" };
  };
  freePunchAt?: string; carryOver?: …;      // sin cambios
}
loadMyShifts(companyId, employeeId, now): MyShifts & { holidays: Record<LocalDate, string> }   // PublishedShift
todayShiftKpis(scope, now)                  // PublishedShift (sin otro cambio)
punchShiftLabels(companyId, punches, now): Map<punchId, PunchLabel>
type PunchLabel = EntryLabel | { kind: "EARLY_EXIT"; earlyMin: number } | { kind: "EXIT_NONE" }
```

Consultas de `loadWeek` (en `Promise.all`, todas con `companyId` y el filtro de sucursal por `employee`):
1-3, 5-7 de ADR 003 (sucursales, empleados, borrador, plantillas, empresa —ahora con `roundingMin`—, semana anterior).
4'. **Marcajes** no rechazados de **todos los tipos** de esos empleados en `[lunes−1 00:00 − 2 h, min(now, domingo+2 00:00))` (sustituye a la de solo entradas; índice `[companyId, occurredAt]`).
8. **Publicado** con `date ∈ [lunes−1, domingo+1]` (el +1 da el "siguiente turno" que limita la ventana de salida del domingo) con `template.name`.
9. **Feriados** con `date ∈ [lunes, domingo]`.
10. `pendingWeeks(…, lunes de hoy)` con `.catch(() => null)`, quitando la semana vista.

`buildWeekView` (puro): asociación de entradas, salidas, estado y horas sobre el publicado; `weekTotals` sobre el borrador; `diffCells` + `splitForActor` para `publication`; la huella se calcula fuera (hash) y se inyecta.

`punchShiftLabels`: igual que hoy para entradas; para `CLOCK_OUT` carga turnos publicados `date ∈ [min−1, max]` y marcajes de todos los tipos hasta `now`, y devuelve `EARLY_EXIT` solo si la salida es la asociada de un turno y `earlyMin > 0`.

### 4.6 Páginas

| Ruta | Guardia | Notas |
|---|---|---|
| `/admin/turnos` | `shiftScope()` (sin cambios) | B1, marcas, feriados, salida, horas. |
| `/admin/turnos/feriados?anio=` | `shiftScope()`; si `!canManageHolidays(role)` → `redirect("/admin/turnos")` (C3) | `loadHolidays(companyId, year)` ordenado por fecha. Error de carga → `LoadError`. |
| `/marcar` | `requireRole("EMPLOYEE")` (sin cambios) | Feriados en "Ver mis turnos"; si fallan los feriados, la lista sale sin ellos (UX P9 ★: `holidays` se carga con su propio `.catch(() => ({}))`). |
| `/admin` | sin cambios | KPIs leen lo publicado. |
| `/admin/asistencia` | sin cambios | Columna "Turno" en salidas. |

## 5. Seguridad

- **Autenticación**: sesión JWT existente; cada página, consulta y acción repite la guardia (`shiftScope`/`requireManager`/`requireRole`).
- **Alcance**: `publishWeek`/`discardWeek` usan `shiftScope()` (rol y sucursal **leídos de la base**, como las ediciones). El supervisor: `canSeeBranch(branch)` (nunca "sin" ni otra sucursal) y `splitForActor` (solo `date >= hoy`). Sucursal de otra empresa → `FORBIDDEN` sin escribir nada (métrica "0 publicaciones de otra sucursal o empresa").
- **Feriados y redondeo**: `requireManager()` (ADMIN, HR, SUPER_ADMIN con empresa), igual que plantillas y tolerancia (pregunta A11). El supervisor ve feriados de su empresa en el calendario; nunca recibe ids de feriados (no los necesita).
- **Multi-tenant**: `companyId` del alcance en **toda** consulta y escritura, también en `PublishedShift` y `Holiday`: `updateMany/deleteMany where { id, companyId }`; `syncPublished`/`restoreDraft` filtran por `companyId` y por las celdas ya validadas. `PublishedShift` tiene FK a `Company`, `Employee` y `ShiftTemplate`; sus filas solo se crean copiando filas del borrador de la misma empresa (nunca datos del cliente).
- **EMPLOYEE**: `loadMyShifts` lee solo `PublishedShift` del `employeeId` de la sesión y `Holiday` de su `companyId`; no recibe parámetros. Nunca ve borrador, salida anticipada ni horas.
- **Validación**: zod en todas las entradas (también las acciones con objetos). Huella con formato fijo (64 hex). Nombres ≤ 60.
- **Bitácora**: en la misma transacción: ediciones con `publication`, una por publicación, una por celda descartada, una por feriado creado/editado/eliminado, una por cambio de redondeo. Sin datos sensibles.
- **Concurrencia**: bloqueos consultivos por empleado (mismo orden que las ediciones) + huella; `@@unique([employeeId, date])` en las dos tablas como última barrera.
- **RLS**: `PublishedShift` con RLS activo sin políticas (cierra PostgREST); la app sigue sin depender de RLS.

## 6. Rendimiento

- **Calendario** (≤ 2 s p95, 50 empleados): 10 consultas en paralelo; las mayores son borrador (≤ 400 filas), publicado (≤ 450) y marcajes (~4 por turno → ≤ 2 000 filas, `select` mínimo, índice `[companyId, occurredAt]`). Cómputo en Node lineal por empleado (< 10 ms). Payload: la celda añade ~150 bytes; ~60 kB sin comprimir [Probable: a medir en staging, tarea F9].
- **Publicar 350 cambios** (≤ 5 s): bloqueo de ~60 empleados en una sentencia, 2 lecturas, `deleteMany` + `createMany` de ≤ 350 filas, 1 inserción de bitácora. Estimado < 1 s; `timeout` de transacción 15 s como en ADR 003.
- **H22**: una consulta agregada por índice `[companyId, date]` de las dos tablas.
- **Acciones de celda**: +2 consultas para `pending` (borrador y publicado de la semana de la sucursal).
- **Asistencia**: `punchShiftLabels` añade salidas y descansos al rango que ya se leía (≤ 8 días para la vista "Revisados").

## 7. Plan de implementación

Cada tarea cierra con la secuencia de CI (`prisma generate` → `next typegen` → `tsc --noEmit` → `lint` → `test` → `build`). Las pruebas no tocan la base: la lógica vive en funciones puras.

### Backend (`backend-dev`)

| # | Tarea | Depende de | Pruebas |
|---|---|---|---|
| B1 | Schema + migración `20261013230000_turnos_fase_2` (4.1): `PublishedShift`, `roundingMin`, CHECK, RLS, backfill. Seed: semana demo publicada, 1 cambio sin publicar y feriado "Navidad" 25/12/2026. | — | `migrate diff` vacío; migración aplicada sobre una copia local con turnos: `count(PublishedShift) = count(ShiftAssignment)` y `pendingWeeks` vacío en todas las sucursales. |
| B2 | `shift-draft.ts` (`sameSchedule`, `diffCells`, `splitForActor`, `fingerprintSource`, `decidePublish`, `decideDiscard`). | — | Escenarios de H14: "Publicar (1)"; conteo = 3 (asignar y cambiar a Ana cuenta 1, Luis 1, quitar a Carlos 1); deshacer a mano = 0; mover = 2 y mover de vuelta = 0; tolerancia/redondeo distintos no cuentan; supervisor el miércoles: 2 permitidos + 1 bloqueado, ADMIN 3; huella cambia al agregar y quitar otro aunque N sea igual; `STALE` 3 → 4; `EMPTY`; `decideDiscard` con solape. |
| B3 | `shift-exit.ts` + `early-exit.cases.ts` (4.2.2). | — | Los 20 (+1) casos con `it.each`. |
| B4 | `worked-time.ts` + `worked-time.cases.ts` (4.2.3); `ShiftLite.roundingMin`; H6 × 4 redondeos. | B3 | Los 20 casos; los 50 de H6 con 0/5/10/15 iguales; `normalizeRounding(7) = 0`. |
| B5 | Validación: `roundingSchema`, `settingsSchema`, `publishInput`, `discardInput`, `holidaySchema`, `yearParam`; códigos y textos nuevos en `errors.ts` (`publishMessage`, `staleMessage`, plural/singular). | — | Mensajes exactos de la spec y la UX; 7 y 30 rechazados; nombre de 61 caracteres; fecha 2026-02-30; huella con mayúsculas o 63 caracteres rechazada; textos "3 cambios publicados", "2 cambios publicados; 1 de un día pasado…", "La semana cambió: ahora hay 4…". |
| B6 | `permissions.ts`: `canPublishDate`, `canManageHolidays`, `canConfigureRounding`; `lockEmployees` en una sentencia. | — | Matriz de permisos de la spec (tabla "Permisos") por rol. |
| B7 | `publication.ts` (`loadBranchWeekCells`, `syncPublished`, `restoreDraft`, `weekPendingCount`, `pendingWeeks`) + `holidays.ts`. | B1, B2 | La parte pura (qué celdas se crean, actualizan o borran en `restoreDraft`) en `planRestore(diffs)` con pruebas; el SQL de `pendingWeeks` se verifica en QA contra `diffCells` (F9). |
| B8 | Ediciones: publicación inmediata (P20), `publication` en bitácora, `pending` en el resultado, `roundingMin` al crear; `saveShiftSettings`; propagación de plantillas y baja en las dos tablas. | B1, B5, B6, B7 | Función pura `instantCells(actor, today, cells)` (ADMIN pasado → sí; hoy → no; supervisor nunca); `findPropagationConflicts` contra vecinos publicados; `shiftsToRemoveOnDeactivate` sin cambios. |
| B9 | `publishWeek` y `discardWeek`. | B2, B6, B7 | Cubierto por `decidePublish`/`decideDiscard` (B2) + prueba pura del alcance (sucursal ajena, "sin" para supervisor, otra empresa) con `canSeeBranch`. |
| B10 | Lectores: `loadWeek` + `buildWeekView` (casos A-F de la UX, feriados, `publication`, `otherWeeks`), `loadMyShifts` (publicado + feriados), `todayShiftKpis` (publicado), `punchShiftLabels`. | B2, B3, B4, B7 | `week-view.test.ts`: estado con lo publicado y "Sin publicar: Vespertino" (caso D); asignación nueva sin publicar ya empezada sin estado (caso F); H11 suma el borrador; feriado del 01/01 no marca el turno nocturno del 31/12; supervisor ve marca de día pasado con `pastBlocked`. `summaries.test.ts`: salida asociada → `EARLY_EXIT`, otras salidas `EXIT_NONE`. Prueba de que `loadMyShifts` no importa `ShiftAssignment` (revisión de código + prueba de `myDays` con datos publicados). |
| B11 | Acciones de feriados. | B5, B6 | Función pura `holidayFormErrors(zodIssues, duplicateDate?)` con todos los mensajes; QA manual de bitácora. |

### Frontend (`frontend-dev`)

| # | Tarea | Depende de | Pruebas |
|---|---|---|---|
| F1 | Presentación (`shift-presentation.ts`, `shift-text.ts`): `draftBadge`, `beforeText`, `unpublishedInline`, `pendingBadgeText` (singular/plural), `publishButtonLabel` + `aria-label`, `publishDialogText` ("Se publicarán 3 cambios de la semana del 19 al 25/10 en Piantini"), `earlyExitView` (`LogOut`, `warning`), `workedText`, `holidayText`, `holidayListItem` ("VIE 25/12/2026 · Navidad"), `punchShiftCell` con salidas. | B5 (textos), B10 (tipos) | Textos exactos de la spec; "Trabajó 7 h (redondeo 15 min)", "Trabajó 7 h 14 min", "Horas trabajadas: —"; rango de semana entre meses ("del 26/10 al 01/11"). |
| F2 | Cabecera reorganizada (UX 3.1) + B1 `week-bar.tsx` + D6 + D7 + alerts de resultado, concurrencia y otras semanas; "Más acciones" en dos grupos; botones deshabilitados con motivo; foco al `Alert`. | F1, B9, B10 | Función pura `weekBarState(publication, role)` (N = 0, supervisor solo pasado, cargando) con pruebas. |
| F3 | Marcas de celda (casos A-F) en `ShiftChip`/`ShiftChipCompact`/`FreeCell`, nombre accesible; M1: bloque publicado/borrador, línea "Salida: …", horas. Regla C1 (por dato, no por rol). | F1, B10 | Prueba pura del nombre accesible de cada caso A-F y de la celda con feriado. |
| F4 | Feriado en `th`, pestaña de día (60 px), encabezado del día y leyenda. | F1, B10 | Prueba pura de la etiqueta de pestaña ("viernes 25/12, feriado Navidad, hoy"). |
| F5 | `/admin/turnos/feriados` (P6, D8, D9), selector de año, estados. Botón "Feriados" en Turnos. | F1, B11 | Prueba pura de agrupar/ordenar por año y del contador "8/60". |
| F6 | D4 "Ajustes de turnos" con redondeo (radios segmentados, ayuda por opción) y texto de la barra de filtros. | B8 | Prueba pura del texto de ayuda por opción y de "Tolerancia: 10 min · Redondeo: 15 min · Límite semanal: 44 h (provisional)". |
| F7 | `/marcar`: feriados en "Ver mis turnos" (UX P9 ★). Verificar 360 × 640 sin desplazamiento (ADR 001). | F1, B10 | Prueba de `myDayLine` con feriado y de la lista con solo feriados. |
| F8 | Asistencia: "Salió N min antes" en filas de salida (tabla y tarjeta). | F1, B10 | `shift-presentation.test.ts` (`punchShiftCell` para `CLOCK_OUT`). |
| F9 | QA y cierre: axe 360/1280 claro/oscuro (calendario con borrador, feriado y salidas; P6; D4; D6-D9; Asistencia; `/marcar`), zoom 200 %, reflow 320; p95 en staging (50 empleados) y publicación de 350 cambios; aislamiento (empleado con borrador en `/marcar` y KPIs); `pendingWeeks` = `diffCells` en 3 semanas; README. | Todas | Informe en `docs/qa/turnos-fase-2.md`. |

Orden sugerido: B1, B2, B3, B5, B6 en paralelo → B4, B7, F1 → B8, B9, B10, B11 → F2, F3, F4, F5, F6, F7, F8 → F9. Un PR por bloque; la migración primero (se aplica a staging en el PR).

## 8. Riesgos y consecuencias

- **Dos tablas con el mismo formato**: toda vía nueva que escriba turnos debe decidir si escribe solo el borrador o las dos. Hoy son cuatro (ediciones, masivas, propagación, baja) y quedan documentadas en 2.3; cualquier otra futura (p. ej. importación) debe pasar por `syncPublished` o por el borrador.
- **Dos implementaciones de "difieren"**: `sameSchedule` (Node, botón y publicación) y el `WHERE` de `pendingWeeks` (SQL, solo el aviso de H22). Si divergen, el aviso podría mostrar otro número que el botón de esa semana. Mitigación: comentario cruzado en ambas y verificación en QA (F9).
- **Solape transitorio en lo publicado**: una publicación parcial (supervisor, o una semana publicada sin la vecina) puede dejar en lo publicado un turno nocturno del domingo anterior y un turno temprano del lunes que en el borrador ya no se cruzan. El cálculo no se rompe (cada entrada se asocia a un solo turno), pero el empleado vería ambos en `/marcar` hasta que se publique la otra celda. Pregunta A6.
- **Horas con salidas intermedias**: resuelto por el dueño (2026-10-13): el tramo fuera sin permiso aprobado no cuenta (caso 15 de 4.2.3: 460 min). Cuando exista la feature de Permisos, el tramo con permiso aprobado se registrará con su justificación.
- **Mover cuenta 2 cambios**: consecuencia del glosario. Puede sorprender ("moví un turno y dice Publicar (2)"); el diálogo y el anuncio dicen el número real.
- **Bloqueo de toda la sucursal al publicar**: durante la publicación (< 1 s) las ediciones de esa sucursal esperan. Aceptable; si crece, bloquear solo los empleados con diferencias y añadir a la huella el conjunto de empleados.
- **Empleado que cambia de sucursal mientras se publica**: no está bloqueado por la sucursal nueva; la huella detecta la diferencia en la siguiente carga, pero la publicación en curso de la sucursal anterior puede incluir o no su celda. Caso raro y sin pérdida de datos.
- **Estados que envejecen** (ADR 003): ahora también la salida y las horas; misma mitigación.
- **Feriados y redondeo usan el rol del JWT** (`requireManager`), igual que plantillas y tolerancia: un ADMIN degradado conserva el permiso hasta 12 h. Pregunta A11.
- **Ley 16-92**: la política de redondeo (P28) sigue pendiente de validar con el contador o abogado laboral; el sistema solo calcula y muestra.

## 9. Preguntas abiertas (★ = recomendación; el diseño usa la ★; solo técnicas)

- **A6. Solape transitorio en lo publicado tras una publicación parcial** (ver riesgos). ★ Permitirlo: lo publicado es una copia de celdas del borrador validado; se resuelve al publicar la celda vecina. · Excluir de la publicación las celdas que solaparían con lo publicado fuera del alcance y contarlas como "no publicadas" con un texto nuevo.
- **A7. Descartar cuando el borrador restaurado solaparía con una celda que se mantiene** (descarte parcial del supervisor o borde de semana). ★ Rechazar el descarte entero con la lista de conflictos ("No se puede descartar: el turno de Ana del lunes se cruzaría con un cambio que se mantiene", †) y no escribir nada. · Descartar las demás celdas y dejar esas sin descartar.
- **A8. Descansos incompletos en las horas trabajadas** (la spec no los define). ★ Inicio de descanso sin fin antes de la salida descuenta hasta la salida; fin sin inicio se ignora (casos 13 y 14). · Ignorar ambos (no descontar nada si el par está incompleto).
- **A9. Control de concurrencia de publicar/descartar.** ★ Huella SHA-256 de las celdas con diferencias (id y `updatedAt` de cada fila). · Comparar solo N (más simple, pero publica cambios no revisados si uno se agrega y otro se deshace).
- **A10. Años válidos para un feriado** (choque C4). ★ Solo año anterior, en curso y siguiente (los tres del selector), con el error "Elige una fecha de 2025, 2026 o 2027" †. · Cualquier año 2020-2100 y el selector se centra en el año que se ve.
- **A11. Origen del rol para feriados y redondeo.** ★ `requireManager()` (JWT), igual que plantillas y tolerancia, por coherencia. · `shiftScope()` (rol leído de la base) para estas acciones y, de paso, para plantillas y tolerancia.

ADR listo para aprobación del dueño
