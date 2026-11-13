# ADR 003: Turnos y calendario

Fecha: 2026-10-13 · Estado: aprobado por el dueño el 2026-10-13 (todas las ★) · Autor: Arquitecto
Spec: `docs/specs/turnos.md` (aprobada el 2026-10-12, todas las ★) · UX: `docs/ux/turnos.md` (se asumen las ★ de su sección 10) · Design system: `design-system/checkin/MASTER.md` + `pages/turnos.md`

## 1. Contexto

Historias que cubre este ADR:

| Historia | Cobertura |
|---|---|
| H1 Plantillas (Must) | Pantalla `/admin/turnos/plantillas`, acciones de crear, editar, archivar y reactivar (UX P9 ★), con unicidad de nombre y propagación de cambios "de hoy en adelante" (P7). |
| H2 Calendario semanal (Must) | `/admin/turnos?semana=&sucursal=&dia=`, cargador único de la semana, grilla de escritorio y vista por día en móvil. |
| H3 Asignar, cambiar, quitar (Must) | Server Actions tipadas con validación de "un turno por día", solape, empleado inactivo, fechas pasadas por rol y bitácora. |
| H4 Turnos que cruzan medianoche (Must) | El turno guarda su inicio y fin reales (instantes); pertenece a su fecha local de inicio. |
| H5 Tolerancia (Must) | `Company.lateToleranceMin` (ya existe) + acción y diálogo D4; copia por turno (ver 2.3). |
| H6 Estado contra el marcaje (Must) | Función pura `shiftStatus` + `associateEntries` en `src/lib/domain/shifts.ts`, con los 50 casos documentados como tabla de pruebas. |
| H7 Permisos y bitácora (Must) | `shiftScope()` (alcance por empresa, sucursal y rol, leído de la base) + `audit()` en la misma transacción. |
| H8 Copiar semana, H9 Aplicar plantilla (Should) | Planificadores puros + una transacción todo o nada (UX P5 ★), omitiendo días pasados (UX P6 ★). |
| H10 Arrastrar (Should) | HTML5 drag and drop nativo + "Mover a…/Copiar a…" + modo destino por teclado. Mover = actualizar la misma fila. |
| H11 Horas y aviso de 44 h (Should) | `weekTotals` puro con `LABOR.maxWeeklyHours`. Solo aviso (P16). |
| H12 Empleado ve sus turnos (Should) | Bloque en `/marcar` con `currentShift` y dos semanas. |
| H13 Dashboard y Asistencia (Should) | Dos KPIs nuevos y columna "Turno", con las mismas funciones de H6. |
| H14, H15, H17 | Fuera (P11, P12, P13 ★). El modelo no lo impide: H15 usa la misma asociación de marcajes; H17 ya tiene `Company.roundingMin`. |
| H16 Feriados (Could) | Fuera de esta entrega (no hay alta de feriados; la UX no lo diseña). `Holiday` ya existe para cuando se haga. |

Estado actual revisado:
- `ShiftTemplate` y `ShiftAssignment` existen desde la migración inicial y no se usan en código. Faltan: archivado, unicidad de nombre, copia del horario en el turno (P7), FK de `ShiftAssignment.companyId` a `Company` y relación inversa.
- `Company.lateToleranceMin` (por defecto 10) y `Company.roundingMin` ya existen.
- `lateMinutes()` en `src/lib/domain/hours.ts` ya cuenta desde la hora de inicio con `floor` de minutos y `> tolerancia`: 07:10:59 da 0 y 07:11:00 da 11, que es exactamente el criterio de borde de H5. Se reutiliza tal cual.
- `Punch.occurredAt` es `TIMESTAMP(3)` sin zona con valores UTC (ver `dashboard-queries.ts`). Se sigue esa convención para los instantes nuevos.
- `src/lib/admin/modules.ts` tiene Turnos con roles `MANAGERS` y `status: "soon"`; la spec pide que también lo vea el supervisor.
- `requireManager()` y el resto del panel leen `branchId` del JWT (dura 12 h). Para turnos se lee de la base (ver 5).
- `formatTime()` devuelve "7:00 a.m."; la spec y la UX (P1 ★) piden "07:00 a. m.".

## 2. Decisión

### 2.1 Resumen

1. **El turno asignado guarda su horario real**: `startAt` y `endAt` (instantes UTC calculados con la fecha local de inicio y las horas de la plantilla, UTC-4 fijo), `breakMin` y `toleranceMin`. La plantilla es un molde: al editarla se recalculan en SQL los turnos con `date >= hoy`; los pasados no se tocan (P7). Así el estado, el solape, las horas y el turno nocturno salen de dos instantes, sin aritmética de zona horaria repartida por el código.
2. **El estado de asistencia no se guarda; se calcula al leer** con funciones puras a partir de los turnos y de las entradas no rechazadas. Un rechazo o una aprobación posterior se reflejan solos al recargar (H6 "se recalcula"). La tabla de resumen diario prevista en ADR 002 (etapa 2) queda para pre-nómina.
3. **Lectura**: un cargador por pantalla (`loadWeek`, `loadTemplates`, `loadMyShifts`, `todayShiftKpis`, `entryShiftLabels`) en `src/lib/shifts/queries.ts` (`server-only`), con consultas en paralelo y acotadas por fecha. La página es un server component; los datos de sesión y `searchParams` se leen dentro de `<Suspense>` (cacheComponents).
4. **Escritura**: Server Actions en `src/app/admin/turnos/actions.ts` y `src/app/admin/turnos/plantillas/actions.ts`. Las acciones de la grilla reciben objetos tipados (no `FormData`), validados con zod, y devuelven un resultado con código de error tipado. Los formularios (plantilla, tolerancia) siguen el patrón `FormState` existente, ampliado con errores por campo. Toda acción termina con `refresh()`.
5. **Concurrencia**: unicidad `(employeeId, date)` en la base para "un turno por día" + `pg_advisory_xact_lock` por empleado dentro de la transacción para que dos asignaciones simultáneas en días contiguos no se solapen.
6. **Sin librerías nuevas**: arrastre con la API nativa HTML5, diálogos con `<dialog>`, fechas con utilidades propias sobre UTC-4 fijo (no se necesita `date-fns-tz`, ya instalado, para esto).

### 2.2 Zona horaria y fechas

- Todo el dominio trabaja con **fechas locales como texto `YYYY-MM-DD`** y **instantes `Date`**. Conversión con desplazamiento fijo de −4 h (RD no tiene horario de verano; mismo criterio que `hours.ts`). Se centraliza en `src/lib/domain/rd-time.ts` y `hours.ts` pasa a importar de ahí la constante.
- `ShiftAssignment.date` (`@db.Date`) se lee como `toISOString().slice(0, 10)` y se escribe como `new Date("YYYY-MM-DDT00:00:00Z")`.
- "Hoy" = `todayInSantoDomingo(now)` (ya existe en `src/lib/ui/dates.ts`; se mueve a `rd-time.ts` y `dates.ts` lo reexporta).
- Semana = lunes a domingo (P1). `?semana=` acepta cualquier fecha válida y se normaliza a su lunes; inválida o fuera de 2020-2100 = semana actual.
- Turno nocturno: `endTime <= startTime` ⇒ `endAt` cae el día siguiente. `startTime == endTime` no es válido (spec H1), así que la duración está en (0, 24 h).

### 2.3 Tolerancia por turno

`Company.lateToleranceMin` es el valor vigente. Cada turno guarda `toleranceMin` al crearse. Al cambiar la tolerancia, en la misma transacción se actualizan los turnos de la empresa **que todavía no empiezan** (`startAt > now`). Resultado: "se aplica a los estados calculados desde ese momento" sin cambiar tardanzas ya vistas, igual que P7 con las plantillas. Es una interpretación de la spec: ver pregunta abierta A1.

### 2.4 Componentes y archivos

Crear:
```
prisma/migrations/20261013120000_turnos/migration.sql   # ver 4.1 (incluye SQL manual: CHECK, backfill)
src/lib/domain/rd-time.ts            # fechas locales RD: localDate, toInstant, addDays, weekStart, weekDays, weekdayIndex
src/lib/domain/rd-time.test.ts
src/lib/domain/shifts.ts             # plantilla→horas, instantes del turno, solape, asociación de entradas, estado, totales, turno actual
src/lib/domain/shifts.test.ts
src/lib/domain/shift-status.cases.ts # los 50 casos documentados (tabla) usados por shifts.test.ts
src/lib/domain/shift-plan.ts         # planificadores puros de copiar semana y aplicar plantilla
src/lib/domain/shift-plan.test.ts
src/lib/admin/shift-validation.ts    # zod: plantilla, tolerancia, entradas de acciones, parámetros de URL
src/lib/admin/shift-validation.test.ts
src/lib/shifts/scope.ts              # server-only: shiftScope(), assertEmployeeInScope(), lockEmployees()
src/lib/shifts/permissions.ts        # puro: canEditDate, canSeeBranch, canManageTemplates (testeable)
src/lib/shifts/permissions.test.ts
src/lib/shifts/queries.ts            # server-only: loadWeek, loadTemplates, loadMyShifts, todayShiftKpis, entryShiftLabels
src/lib/shifts/errors.ts             # códigos y textos de error (puro)
src/lib/ui/shift-presentation.ts     # shiftStatusView, entryMarkView, formatShiftRange (texto/tono/ícono únicos)
src/lib/ui/shift-presentation.test.ts
src/app/admin/turnos/page.tsx        # reemplaza ComingSoon
src/app/admin/turnos/actions.ts      # asignar, cambiar, quitar, mover, copiar, copiar semana, aplicar plantilla, tolerancia
src/app/admin/turnos/week-grid.tsx           # client: grilla ≥1024 px, foco itinerante, DnD nativo, modo destino
src/app/admin/turnos/day-view.tsx            # client: pestañas de día + lista (<1024 px)
src/app/admin/turnos/shift-chip.tsx          # ficha de turno y celda "Libre"
src/app/admin/turnos/cell-menu.tsx           # M1
src/app/admin/turnos/dialogs/{move-copy,copy-week,apply-template,settings,bulk-summary}.tsx  # D1-D5
src/app/admin/turnos/toolbar.tsx             # sucursal + navegación de semana (Link con searchParams)
src/app/admin/turnos/announcer.tsx           # único role="status" de la página
src/app/admin/turnos/plantillas/page.tsx
src/app/admin/turnos/plantillas/actions.ts
src/app/admin/turnos/plantillas/template-form.tsx
src/app/admin/turnos/plantillas/template-list.tsx
src/app/marcar/my-shifts.tsx                 # bloque "Tu turno de hoy" + <details> "Ver mis turnos"
```
Modificar:
```
prisma/schema.prisma                 # ver 4.1
prisma/seed.ts                       # 3 plantillas demo (Matutino, Vespertino, Cierre 22-06) y una semana asignada
src/lib/domain/hours.ts              # importa RD_OFFSET_MS de rd-time.ts (sin cambio de comportamiento)
src/lib/ui/dates.ts                  # reexporta todayInSantoDomingo desde rd-time.ts
src/lib/ui/time.ts (+ time.test.ts)  # formatTime → "07:00 a. m." (UX P1 ★); afecta Dashboard y Asistencia
src/lib/ui/contrast.test.ts          # 4 pares nuevos del override de Turnos
src/lib/admin/modules.ts (+ test)    # Turnos: live, roles ALL_ADMIN, mobilePrimary (sustituye a Sucursales, UX P2 ★)
src/app/admin/shell/bottom-nav.tsx   # solo si el reparto de "Más" no sale ya de mobilePrimary
src/app/admin/empleados/actions.ts   # setEmployeeActive(false): quitar turnos desde mañana con bitácora (P14)
src/app/admin/page.tsx               # KPIs "Tardanzas hoy" y "Ausencias hoy" (rejilla 2/3/4)
src/app/admin/asistencia/page.tsx + punch-table.tsx  # columna "Turno"
src/app/marcar/page.tsx              # inserta <MyShifts/> dentro del Suspense existente
README.md                            # tabla "Estructura" y lista "Estado"
```
`src/proxy.ts` no cambia: ya deja pasar `/admin/*` a SUPERVISOR y bloquea a EMPLOYEE. `/admin/turnos/plantillas` se protege en la página con `requireManager()` (redirige al supervisor a `/admin`; la UX dice "Redirige").

### 2.5 Decisiones de interfaz que la UX dejó al arquitecto

- **M1**: `<dialog>` modal en todas las anchuras (foco atrapado y Escape nativos, mismo patrón que la hoja "Más"). En escritorio se posiciona junto a la celda con `getBoundingClientRect` (320 px); en móvil, hoja inferior. Las plantillas son **una lista de botones** (no `listbox`), cada uno ≥ 44 px.
- **Grilla**: `<table>` con patrón ARIA grid y foco itinerante (`tabindex` 0 en una celda, −1 en el resto) gestionado en `week-grid.tsx`.
- **Arrastre**: `draggable` + `dragstart/dragover/drop` nativos, solo con `(pointer: fine)` y ≥ 1024 px. La tecla de copia se lee de `ctrlKey`/`altKey` en `dragover`/`drop` y `dataTransfer.dropEffect`. El modo destino por teclado (`M`/`C`, flechas, Enter, Escape) es estado React en la grilla y llama a las mismas acciones que D1.
- **Optimismo**: `useOptimistic` para la celda ("Guardando…"); si la acción falla, React revierte solo al terminar la transición y se muestra el `Alert`.
- **Cambio de semana o sucursal**: `<Link>` con los nuevos `searchParams` dentro de `useTransition` (`router.push`), para mantener la grilla anterior con `aria-busy` mientras llega la nueva (UX 4.1).
- **Estado en tiempo real**: los estados se calculan con la hora del servidor al cargar. No se refrescan solos (sin sondeo); "Reintentar"/navegar o cualquier acción recargan. Ver riesgos.

## 3. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| Calcular el horario del turno desde la plantilla en cada lectura (sin copia en el turno) | Rompe P7: editar la plantilla cambiaría horarios y tardanzas pasadas. Versionar plantillas (tabla de versiones con vigencia) cumple, pero es más complejo que copiar 4 columnas. |
| Guardar el estado de asistencia (tabla `ShiftAttendance` actualizada al marcar, aprobar o rechazar) | Hay que mantenerla en 4 sitios (marcaje, cola diferida, aprobación, rechazo, edición de turno, cambio de tolerancia) y sigue dependiendo de `now` para "Sin entrada"/"Ausente". Calcular al leer cuesta < 1 k filas por semana y sucursal. Se reconsidera con pre-nómina (ADR 002, etapa 2). |
| Guardar `startTime`/`endTime` como texto en el turno en vez de instantes | Obliga a recomponer instantes en cada consulta y en SQL para el solape. Los instantes permiten la condición de solape directa (`startAt < :end AND endAt > :start`). |
| `branchId` copiado en `ShiftAssignment` | P15 dice que el turno sigue al empleado al cambiar de sucursal; la grilla se arma con la sucursal actual del empleado. Una copia de sucursal solo serviría para reportes históricos que no están en la spec. |
| Índice único parcial `(companyId, lower(name)) WHERE archivedAt IS NULL` | Prisma 6 no lo expresa en el schema y generaría drift en la siguiente migración (mismo problema anotado en ADR 002). Se usa una columna `nameKey` nula al archivar con `@@unique([companyId, nameKey])` (Postgres admite varios NULL). |
| `@dnd-kit` u otra librería de arrastre | Añade dependencia para un único uso; la accesibilidad por teclado y un solo puntero ya se resuelven con D1 y el modo destino propios. La API nativa basta para escritorio con puntero. |
| Route Handlers REST (`/api/shifts`) para la grilla | El panel ya usa Server Actions + `refresh()`; un segundo estilo de API duplica autorización y validación. Solo `/api/punches` sigue siendo REST por la cola offline. |
| Transacción `SERIALIZABLE` para evitar solapes concurrentes | Con el pooler en modo transacción funciona, pero provoca reintentos por falsos conflictos en acciones masivas. El bloqueo consultivo por empleado es más estrecho y no necesita reintentos. |
| Acción masiva parcial (aplicar lo posible ante un error) | UX P5 ★: todo o nada. Más simple de explicar y de probar. |

## 4. Contratos

### 4.1 Modelo de datos y migración

```prisma
model Company {
  // ...campos existentes; lateToleranceMin ya existe (0-60 validado en la app)
  assignments ShiftAssignment[]   // nueva relación inversa
}

model ShiftTemplate {
  id         String       @id @default(cuid())
  companyId  String
  company    Company      @relation(fields: [companyId], references: [id], onDelete: Cascade)
  name       String
  nameKey    String?      // lower(trim(name)) si está activa; null si está archivada
  kind       ScheduleKind @default(FIXED) // sin uso en esta entrega
  startTime  String       // "HH:mm" hora local
  endTime    String       // si endTime <= startTime, cruza medianoche
  breakMin   Int          @default(60)
  weekdays   Int[]        // 0=domingo..6=sábado (se conserva la convención existente)
  archivedAt DateTime?
  createdAt  DateTime     @default(now())
  updatedAt  DateTime     @updatedAt

  assignments ShiftAssignment[]

  @@unique([companyId, nameKey])
  @@index([companyId])
}

model ShiftAssignment {
  id           String        @id @default(cuid())
  companyId    String
  company      Company       @relation(fields: [companyId], references: [id], onDelete: Cascade) // FK nueva
  employeeId   String
  employee     Employee      @relation(fields: [employeeId], references: [id], onDelete: Cascade)
  templateId   String
  template     ShiftTemplate @relation(fields: [templateId], references: [id]) // RESTRICT: nunca se borra una plantilla con turnos
  date         DateTime      @db.Date // fecha local de inicio
  startAt      DateTime      // instante de inicio (UTC, mismo criterio que Punch.occurredAt)
  endAt        DateTime      // instante de fin; al día siguiente si cruza medianoche
  breakMin     Int
  toleranceMin Int           // tolerancia vigente al crear el turno o al cambiarla antes de que empiece
  createdAt    DateTime      @default(now())
  updatedAt    DateTime      @updatedAt

  @@unique([employeeId, date])       // un turno por empleado y día (ya existe)
  @@index([companyId, date])         // ya existe: Dashboard de hoy y semana completa de la empresa
  @@index([templateId, date])        // nuevo: propagar la edición de una plantilla de hoy en adelante
}
```

Migración `20261013120000_turnos` (generada con `prisma migrate dev --create-only` y completada a mano):
1. `ShiftTemplate`: añadir `nameKey`, `archivedAt`, `createdAt` (default now), `updatedAt` (default now para filas existentes). Backfill `nameKey = lower(btrim(name))`. Si hubiera duplicados por mayúsculas en datos existentes, el backfill deja `nameKey = lower(btrim(name)) || '#' || id` en los repetidos (no debería haber: no hay UI que cree plantillas).
2. `ShiftAssignment`: añadir `startAt`, `endAt`, `breakMin`, `toleranceMin`, `createdAt`, `updatedAt` como NULL; backfill desde la plantilla y `Company.lateToleranceMin`:
   ```sql
   -- Ilustrativo. date + hora local de Santo Domingo → instante UTC guardado sin zona.
   UPDATE "ShiftAssignment" a SET
     "startAt" = (a."date" + t."startTime"::time) AT TIME ZONE 'America/Santo_Domingo' AT TIME ZONE 'UTC',
     "endAt"   = (a."date" + t."endTime"::time + CASE WHEN t."endTime" <= t."startTime" THEN interval '1 day' ELSE interval '0' END)
                 AT TIME ZONE 'America/Santo_Domingo' AT TIME ZONE 'UTC',
     "breakMin" = t."breakMin", "toleranceMin" = c."lateToleranceMin"
   FROM "ShiftTemplate" t, "Company" c WHERE t."id" = a."templateId" AND c."id" = a."companyId";
   ```
   Luego `SET NOT NULL`.
3. FK `ShiftAssignment.companyId → Company(id) ON DELETE CASCADE`.
4. Índices `ShiftTemplate_companyId_nameKey_key` (único) y `ShiftAssignment_templateId_date_idx`.
5. SQL manual (Prisma no gestiona CHECK y no genera drift con ellos):
6. Saneamiento previo a los CHECK (decisión de la revisión; los datos anteriores no tenían restricciones):
   - `Company.lateToleranceMin` se acota a 0..60 (`LEAST/GREATEST`); `ShiftTemplate.breakMin` negativo pasa a 0.
   - Horas `H:mm` (p. ej. `7:00`) se normalizan a `HH:mm`. Si queda alguna hora que no case con `HH:mm`, un bloque `DO` lanza `RAISE EXCEPTION` listando las plantillas: no se adivina, se corrige a mano y se reintenta (la migración es transaccional, no deja nada a medias).
   - Plantillas con inicio = fin (turno de 24 h, ya no válido) se archivan (`archivedAt`, `nameKey` nulo) y se borran sus turnos de hoy en adelante; los pasados se conservan con fin = inicio + 23 h 59 min para no perder historial.
   - Turnos con `companyId` sin empresa se borran antes de crear la FK; el backfill usa `INNER JOIN` con plantilla y empresa y se borra cualquier turno que quede sin horario antes de `SET NOT NULL`.
   - Todo es SQL de datos: no cambia el schema, así que `migrate diff` sigue vacío.
7. Concurrencia de tolerancia: `saveTolerance` y la lectura de tolerancia al asignar toman `pg_advisory_xact_lock(hashtext('tolerance:<companyId>'))` dentro de su transacción; una asignación concurrente nunca guarda la tolerancia vieja. Orden de bloqueos: empleado y luego empresa (`saveTolerance` solo toma el de empresa), sin ciclos.
   `CHECK ("endAt" > "startAt" AND "endAt" - "startAt" < interval '24 hours')`, `CHECK ("breakMin" >= 0)`, `CHECK ("toleranceMin" BETWEEN 0 AND 60)` en `ShiftAssignment`; `CHECK ("breakMin" >= 0)` en `ShiftTemplate`; `CHECK ("lateToleranceMin" BETWEEN 0 AND 60)` en `Company`.
6. RLS: no hay tablas nuevas; las dos tablas ya tienen RLS activo.

La bitácora usa `AuditLog` sin cambios. Se añade `auditMany(tx, entries[])` en `src/lib/admin/audit.ts` (un `createMany`) para las acciones masivas.

### 4.2 Lógica de dominio pura (`src/lib/domain/`)

Sin Prisma ni Next. Firmas ilustrativas:

```ts
// rd-time.ts
type LocalDate = string;                                     // "YYYY-MM-DD" en America/Santo_Domingo
localDate(instant: Date): LocalDate
toInstant(date: LocalDate, hhmm: string): Date               // hora local → instante (UTC-4 fijo)
addDays(date: LocalDate, n: number): LocalDate
weekStart(date: LocalDate): LocalDate                        // lunes
weekDays(monday: LocalDate): LocalDate[]                     // 7 fechas lun..dom
weekdayIndex(date: LocalDate): 0|1|2|3|4|5|6                 // 0=domingo (convención de ShiftTemplate.weekdays)

// shifts.ts
parseHHmm(s: string): number | null                          // minutos desde medianoche; null si no es HH:mm 00:00-23:59
templateSpan(start: string, end: string): { durationMin: number; overnight: boolean }
scheduledMinutes(t: { startTime; endTime; breakMin }): number // duración − descanso
shiftInstants(date: LocalDate, t: { startTime; endTime }): { startAt: Date; endAt: Date; overnight: boolean }

interface ShiftLite { id: string; employeeId: string; date: LocalDate; startAt: Date; endAt: Date; breakMin: number; toleranceMin: number }
interface EntryLite { id: string; employeeId: string; at: Date; status: "APPROVED" | "PENDING"; deferred: boolean } // nunca REJECTED

findOverlap(candidate: { startAt; endAt }, others: ShiftLite[], ignoreId?: string): ShiftLite | null
//   solapa si other.startAt < candidate.endAt && other.endAt > candidate.startAt (tocarse no solapa: 06:00-06:00 es válido)

ENTRY_WINDOW_BEFORE_MIN = 120                                // P3
associateEntries(shifts: ShiftLite[], entries: EntryLite[], now: Date): Map<shiftId, EntryLite>
//   por empleado, turnos en orden de startAt; cada turno toma la primera entrada NO usada con
//   startAt − 2 h <= at < endAt y at <= now. Una entrada se asocia como máximo a un turno
//   (cubre el nocturno del viernes + turno temprano del sábado).

type ShiftStatus =
  | { kind: "FUTURE" }                                       // fecha > hoy: no se muestra estado
  | { kind: "SCHEDULED" }                                    // no empieza, o dentro de la tolerancia sin entrada
  | { kind: "ON_TIME"; entry: EntryLite }
  | { kind: "LATE"; lateMin: number; entry: EntryLite }      // lateMin = lateMinutes(startAt, entry.at, toleranceMin) de hours.ts
  | { kind: "NO_ENTRY" }                                     // now >= startAt + (tol+1) min y now < endAt
  | { kind: "ABSENT" };                                      // now >= endAt sin entrada
shiftStatus(shift: ShiftLite, entry: EntryLite | undefined, now: Date, today: LocalDate): ShiftStatus

weekTotals(shifts: ShiftLite[], employees: string[], limitH = LABOR.maxWeeklyHours):
  { byEmployee: Record<id, { minutes: number; overLimitMin: number }>; byDay: Record<LocalDate, { people: number; minutes: number }> }
//   cada turno cuenta completo en su fecha de inicio (domingo nocturno → semana del domingo)

currentShift(shifts: ShiftLite[], now: Date): { shift: ShiftLite; endsToday: boolean } | null
//   turno de hoy, o el de ayer si cruza medianoche y now < endAt (H12 "termina hoy 06:00 a. m.")

entryLabel(entryId: string, associations: Map<shiftId, EntryLite>, statuses: Map<shiftId, ShiftStatus>):
  { kind: "ON_TIME" } | { kind: "LATE"; lateMin } | { kind: "NO_SHIFT" } | { kind: "EXTRA" } // EXTRA: ver pregunta A4

freeDayFirstEntry(date: LocalDate, entries: EntryLite[], associated: Set<entryId>): EntryLite | null // "Libre · marcó 09:02 a. m."

// shift-plan.ts (H8, H9): no tocan la base, devuelven el plan
type SkipReason = "TAKEN" | "INACTIVE_OR_OTHER_BRANCH" | "ARCHIVED_TEMPLATE" | "OVERLAP" | "PAST_DAY";
planCopyWeek(input: { source: ShiftLite[] & {templateId}; targetMonday; today; activeInScope: Set<employeeId>;
                     activeTemplates: Map<id, Template>; existing: ShiftLite[] /* destino ±1 día */ }):
  { create: { employeeId; date; templateId }[]; skipped: { employeeId; date; reason: SkipReason }[] }
planApplyTemplate(input: { template; employeeIds; monday; today; activeInScope; existing }): mismo resultado
//   los planificadores validan solape también contra los turnos que ellos mismos van creando
```

Reglas de borde que fijan las pruebas:
- Ventana de asociación `[startAt − 2 h, endAt)`: una entrada exactamente en `endAt` no cuenta (consistente con "Ausente a partir de las 06:00").
- Entradas con `at > now` (relojes adelantados) se ignoran hasta que llegue su hora.
- `NO_ENTRY` empieza en `startAt + (toleranceMin + 1) min` (22:11 con tolerancia 10), coherente con `lateMinutes`.
- Turno de hoy que todavía no empieza: `SCHEDULED`. Fecha futura: `FUTURE` (sin estado).
- La marca "Pendiente"/"Diferido" sale de `entry.status`/`entry.deferred`; no cambia el estado.

`src/lib/domain/shift-status.cases.ts` contiene los 50 casos de la métrica (10 nocturnos) como datos `{ nombre, turno, entradas, now, esperado }`; `shifts.test.ts` los recorre con `it.each`. Es la evidencia del criterio "Coherencia con el motor de reglas".

### 4.3 Validación (`src/lib/admin/shift-validation.ts`, zod 4)

| Esquema | Reglas y mensajes |
|---|---|
| `templateSchema` | `name`: trim, 1-40, "Escribe un nombre". `startTime`/`endTime`: `^([01]\d|2[0-3]):[0-5]\d$`, "Usa el formato HH:mm entre 00:00 y 23:59". `refine` inicio ≠ fin en `endTime`: "La hora de fin no puede ser igual a la de inicio". `breakMin`: entero ≥ 0 "El descanso no puede ser negativo" y `< duración` "El descanso debe ser menor que la duración del turno". `weekdays`: 0-6 sin repetir (puede ir vacío). Devuelve **todos** los errores por campo (`fieldErrors`). |
| `toleranceSchema` | entero 0-60: "Escribe un número entero entre 0 y 60". |
| `weekParams` | `semana` `YYYY-MM-DD` opcional → lunes; `sucursal` cuid o `"sin"`; `dia` 0-6 opcional. Lo inválido cae al valor por defecto (no error). |
| `assignInput` | `{ employeeId: id, date: LocalDate, templateId: id }` |
| `changeInput` | `{ shiftId: id, templateId: id }` |
| `removeInput` | `{ shiftId: id }` |
| `moveCopyInput` | `{ shiftId: id, toEmployeeId: id, toDate: LocalDate, mode: "move" \| "copy" }` |
| `copyWeekInput` | `{ branch: id \| "sin", monday: LocalDate }` |
| `applyTemplateInput` | `{ branch: id \| "sin", monday: LocalDate, templateId: id, employeeIds: id[] (1-200, únicos) }` |

`id` = `z.string().min(1).max(40)`; `LocalDate` = `z.iso.date()` con año 2020-2100.

### 4.4 Server Actions

Tipos compartidos (`src/lib/shifts/errors.ts`):
```ts
type ShiftErrorCode =
  | "INVALID"        // "Datos inválidos"
  | "FORBIDDEN"      // "No tienes permiso para esta acción"
  | "NOT_FOUND"      // "El turno ya no existe" (refresca la grilla)
  | "TAKEN"          // "{Nombre} ya tiene turno ese día"
  | "OVERLAP"        // "Se cruza con el turno del {lunes} (termina 06:00 a. m.)" | "... (empieza 05:00 a. m.)"
  | "INACTIVE"       // "El empleado está inactivo"
  | "PAST_DATE"      // "Solo administración o RRHH pueden cambiar días pasados."
  | "PAST_WEEK"      // "No se puede copiar sobre una semana que ya pasó"
  | "ARCHIVED"       // "La plantilla está archivada"
  | "STALE";         // acción masiva: "La semana cambió mientras se aplicaba. Revisa y vuelve a intentarlo."
type ShiftActionResult =
  | { ok: true; message: string; weekHours?: { employeeId: string; minutes: number; overLimitMin: number } }
  | { ok: false; code: ShiftErrorCode; message: string; overlap?: { shiftId: string; date: LocalDate; employeeId: string } };
type BulkResult =
  | { ok: true; created: number; skipped: { employeeId: string; name: string; date: LocalDate; reason: SkipReason }[] }
  | { ok: false; code: ShiftErrorCode; message: string };
type FieldFormState = FormState & { fieldErrors?: Partial<Record<string, string>> }; // amplía ui.ts
```
`overlap` alimenta el enlace "Ver turno del lunes". `weekHours` alimenta el anuncio de 44 h sin recargar todo.

`src/app/admin/turnos/actions.ts` (todas: `shiftScope()` → zod → transacción con `lockEmployees` → validaciones → escritura → `audit` → `refresh()`):

| Acción | Quién | Validaciones (en orden) | Bitácora |
|---|---|---|---|
| `assignShift(assignInput)` | ADMIN, HR, SUPER_ADMIN; SUPERVISOR en su sucursal | empleado de la empresa (y de la sucursal si SUPERVISOR) → activo → fecha editable por rol → plantilla de la empresa y no archivada → no existe turno ese día (`TAKEN`; también P2002) → sin solape con turnos del empleado entre `date−1` y `date+1` | `shift.assign` `after` |
| `changeShift(changeInput)` | ídem | turno de la empresa/sucursal → fecha editable → plantilla activa → solape (ignorando el propio) | `shift.update` `before/after` |
| `removeShift(removeInput)` | ídem | turno de la empresa/sucursal → fecha editable | `shift.remove` `before` |
| `moveOrCopyShift(moveCopyInput)` | ídem | origen como en `change`; destino como en `assign` (empleado, activo, fecha editable, `TAKEN`, solape ignorando el origen si es mover). Mover = `update` de `employeeId/date/startAt/endAt` en la misma fila (conserva el horario copiado y la tolerancia). Copiar = `create` con el horario del origen, recalculado para la fecha destino desde las horas locales de origen | mover: `shift.move` `before/after` (una entrada); copiar: `shift.assign` `after` con `copiedFrom` |
| `copyPreviousWeek(copyWeekInput)` | ídem | sucursal en alcance; `monday + 6 < hoy` → `PAST_WEEK`; carga semana origen, activos en alcance, plantillas, existentes; `planCopyWeek`; transacción: lock de empleados afectados (ordenados), `createManyAndReturn`, `auditMany`. P2002 o solape detectado tras el lock → rollback y `STALE` | una `shift.assign` por turno (`bulk: "copy-week"`) |
| `applyTemplateToEmployees(applyTemplateInput)` | ídem | ídem con `planApplyTemplate`; cada `employeeId` debe estar en alcance o la acción entera es `FORBIDDEN` | una `shift.assign` por turno (`bulk: "apply-template"`) |
| `saveTolerance(_, FormData)` → `FieldFormState` | ADMIN, HR, SUPER_ADMIN (`requireManager`) | `toleranceSchema` | `company.lateTolerance` `before/after` (una entrada; la actualización de `toleranceMin` de los turnos no empezados no genera entradas por turno) |

Fecha editable: `date >= hoy` para todos; `date < hoy` solo `canEditPast` (ADMIN, HR, SUPER_ADMIN). En mover, aplica al origen y al destino.

`src/app/admin/turnos/plantillas/actions.ts` (`requireManager()`; `FieldFormState`):

| Acción | Detalle | Bitácora |
|---|---|---|
| `saveTemplate(_, FormData)` | Crear o editar (`id` opcional, siempre `where: { id, companyId }`). `nameKey = lower(trim(name))`; P2002 → "Ya existe una plantilla con ese nombre" en `fieldErrors.name`. En edición con cambio de horario o descanso: dentro de la transacción, `UPDATE "ShiftAssignment"` en SQL (como el backfill) para `templateId = :id AND date >= :hoy`, después comprobar solapes de esos empleados entre `hoy−1` y el último turno afectado + 1; si hay alguno, rollback y error general con la lista (pregunta A2). | `shiftTemplate.create` / `shiftTemplate.update` (`before/after`, `after.affectedFrom = hoy`, `after.affectedCount`) |
| `archiveTemplate(id)` | `archivedAt = now`, `nameKey = null`. Los turnos se conservan. | `shiftTemplate.archive` |
| `reactivateTemplate(id)` | `archivedAt = null`, `nameKey` recalculado; P2002 → "Ya existe una plantilla activa con ese nombre". | `shiftTemplate.reactivate` |

No hay borrado de plantillas (P7 ★). La FK `RESTRICT` lo respalda.

`src/app/admin/empleados/actions.ts` → `setEmployeeActive(id, false)`: en la misma transacción, `findMany` de turnos con `date > hoy`, `deleteMany`, `auditMany` con `shift.remove` (`reason: "employee.deactivate"`) por cada uno (P14). Reactivar no restaura nada.

### 4.5 Consultas de lectura (`src/lib/shifts/queries.ts`)

Todas reciben un `ShiftScope` ya resuelto; ninguna acepta `companyId` del cliente.

```ts
loadWeek(scope, { branch: string | "sin" | null, monday: LocalDate }, now): WeekView
interface WeekView {
  today: LocalDate; monday: LocalDate; days: LocalDate[];
  branches: { id; name }[]; hasUnassigned: boolean; selected: { id: string | "sin"; name: string } | null;
  empty: null | "NO_BRANCHES" | "NO_EMPLOYEES" | "SUPERVISOR_NO_BRANCH" | "NO_COMPANY";
  toleranceMin: number; weeklyLimitH: number; canEditPast: boolean; canManageTemplates: boolean;
  templates: { id; name; startTime; endTime; breakMin; scheduledMin; overnight; weekdays }[]; // solo activas
  employees: { id; firstName; lastName; initials; active: boolean; weekMin: number; overLimitMin: number }[]; // por apellido
  cells: Record<`${employeeId}|${LocalDate}`, {
    shift?: { id; templateId; templateName; templateArchived; startAt: string; endAt: string; scheduledMin; overnight;
              status: ShiftStatus["kind"]; lateMin?: number; entryAt?: string; entryPending?: boolean; entryDeferred?: boolean };
    freePunchAt?: string;                    // "Libre · marcó …"
    carryOver?: { fromDate: LocalDate; endAt: string }; // "Hasta 06:00 a. m.: turno del lunes"
  }>;
  dayTotals: Record<LocalDate, { people: number; minutes: number }>;
  previousWeekHasShifts: boolean;
}
loadTemplates(companyId, { includeArchived }): { …plantilla; scheduledMin; overnight; archived; hasAssignments }[]
loadMyShifts(companyId, employeeId, now): { current: …|null; thisWeek: Day[]; nextWeek: Day[] }   // solo las del empleado
todayShiftKpis(scope, now): { scheduledToday: number; late: number; absent: number; noEntry: number; toleranceMin }
entryShiftLabels(companyId, punches: { id; employeeId; occurredAt; type; status }[], now): Map<punchId, EntryLabel>
```

Consultas de `loadWeek` (en `Promise.all`, todas con `companyId`):
1. Sucursales (`id, name`, orden por nombre) — solo si `scope.branchId == null`; existe empleado activo sin sucursal (`findFirst`).
2. Empleados de la sucursal elegida: `active = true` **o** con turno en la semana (para mostrar "Inactivo" en semanas pasadas). Índice `[companyId, branchId]`.
3. Turnos con `date ∈ [lunes−1, domingo]` y `employee.branchId = X` (o `null` para "Sin sucursal"), con `template { name, archivedAt }`. Índice `[companyId, date]`; ≤ 400 filas para 50 empleados.
4. Entradas `type = CLOCK_IN`, `status <> REJECTED`, `employeeId IN (…)`, `occurredAt ∈ [lunes−1 00:00 − 2 h, min(now, domingo + 2 días 00:00))`, `select` mínimo. Índice `[companyId, type, occurredAt]` (ya existe).
5. Plantillas activas. 6. `Company.lateToleranceMin`. 7. `findFirst` de un turno en la semana anterior (habilita "Copiar semana anterior").

Las fechas y estados se calculan en Node con las funciones puras y se envían ya resueltos; el cliente solo formatea. Los `Date` viajan como ISO para el componente cliente.

`todayShiftKpis`: turnos con `date = hoy` (+ el de ayer para la exclusividad de entradas) y entradas desde `hoy 00:00 − 26 h`; el supervisor filtra por `employee.branchId` (mismo criterio que el resto del Dashboard). `entryShiftLabels`: turnos de los empleados presentes en la lista con `date ∈ [min(fecha)−1, max(fecha)]` y todas sus entradas no rechazadas en ese rango (no solo las 50 visibles), para que la asociación sea la misma que en el calendario.

### 4.6 Páginas

| Ruta | Guardia | Notas |
|---|---|---|
| `/admin/turnos?semana=YYYY-MM-DD&sucursal=<id\|sin>&dia=0-6` | `requireRole(...ADMIN_ROLES)` dentro de `<Suspense>` | Sucursal fuera de alcance (supervisor u otra empresa) → se ignora y se usa la permitida (no se filtra nada ajeno); `sin` solo para gestores. Esqueleto como fallback del `Suspense`. |
| `/admin/turnos/plantillas` | `requireManager()` | Supervisor → `/admin`. |
| `/marcar` | `requireRole("EMPLOYEE")` (existente) | `<MyShifts>` en su propio `<Suspense>` + `ErrorBoundary`-equivalente: si falla, "No pudimos cargar tus turnos." y el marcaje no se afecta. |
| `/admin`, `/admin/asistencia` | existentes | KPIs y columna nuevos; si `todayShiftKpis` falla → "No disponible" (try/catch en el componente del bloque). |

## 5. Seguridad

- **Autenticación**: sesión JWT existente. Cada página, consulta y acción llama a `requireRole`/`requireManager` (el proxy solo es optimista).
- **Alcance (`shiftScope()`)**: devuelve `{ companyId, actorId, role, branchId, canEditPast, canManageTemplates }`. Rechaza sesión sin `companyId` (SUPER_ADMIN de plataforma → estado vacío "NO_COMPANY"). **Lee `User.branchId` y `User.role` de la base** (`where: { id: s.sub, companyId }`) en vez de confiar en el JWT, porque un cambio de sucursal del supervisor tardaría hasta 12 h en reflejarse y la métrica exige 0 accesos a otra sucursal. Una consulta por petición, por clave primaria.
- **Multi-tenant**: toda consulta y escritura incluye `companyId` del alcance, también al resolver IDs del cliente (`employeeId`, `templateId`, `shiftId`, `branch`). Escrituras con `updateMany/deleteMany where { id, companyId }` o lectura previa con `findFirst({ id, companyId })` dentro de la transacción. Una plantilla de otra empresa enviada a mano da `NOT_FOUND`, sin revelar su existencia.
- **Supervisor**: solo empleados con `branchId = scope.branchId` (sucursal actual del empleado); sin sucursal → `FORBIDDEN` en acciones y estado vacío en lectura; nunca "Sin sucursal"; no puede editar fechas `< hoy` (origen y destino), ni plantillas, ni tolerancia. Acciones masivas con algún empleado fuera de alcance → se rechaza entera.
- **EMPLOYEE**: no entra a `/admin` (proxy + `requireRole`). `loadMyShifts` filtra por `employeeId` de la sesión; no recibe parámetros del cliente.
- **Validación**: zod en todas las entradas (también en acciones con objetos, que pueden invocarse con cualquier payload). Límites de tamaño (`employeeIds` ≤ 200, textos ≤ 40). Fechas restringidas a 2020-2100.
- **Bitácora**: exactamente una entrada por cambio de plantilla, de turno y de tolerancia, en la misma transacción (`audit`/`auditMany`); masivas, una por turno creado. Datos registrados: ids, fecha, plantilla, horas, tolerancia; ningún dato sensible (sin cédula, salario ni PIN).
- **Concurrencia**: `pg_advisory_xact_lock(hashtext(companyId || ':' || employeeId))` por empleado (en orden lexicográfico para evitar interbloqueos en masivas) antes de comprobar solapes; `@@unique([employeeId, date])` como última barrera (`P2002` → `TAKEN`/`STALE`). Funciona con el pooler en modo transacción porque el bloqueo vive dentro de la transacción interactiva.
- **CSRF**: Server Actions de Next verifican `Origin`; las cookies son `sameSite=lax`.
- **Datos sensibles**: ninguno nuevo. El empleado no ve su tardanza (UX P10 ★).

## 6. Rendimiento

- Objetivo H2: 50 empleados × 7 turnos en ≤ 2 s p95. Estimación: 7 consultas en paralelo, la mayor ≤ 400 turnos y ≤ ~700 entradas, todas por índice; cómputo en Node lineal y < 5 ms [Probable: a medir en staging con el seed de 50 empleados, tarea F10].
- Índices usados: `ShiftAssignment[companyId, date]` (semana y Dashboard), `ShiftAssignment[employeeId, date]` único (solape y "un turno por día"), `ShiftAssignment[templateId, date]` (nuevo, propagación), `Punch[companyId, type, occurredAt]` (entradas de la semana), `Employee[companyId, branchId]`.
- Sin N+1: nombres de plantilla vía `include`/`select` en la consulta de turnos; asociación y estados en memoria.
- Payload al cliente: celdas en un mapa plano con ISO strings; ~50 × 7 celdas ≈ 30-40 kB sin comprimir.
- Acciones de una celda: 1 transacción con 3-5 consultas. Masivas: `createManyAndReturn` + `auditLog.createMany`; 350 filas dentro del timeout por defecto (5 s) [Probable]. Si se acerca, se sube `timeout` de la transacción a 15 s.

## 7. Plan de implementación

Cada tarea cierra con la secuencia de CI (`prisma generate` → `next typegen` → `tsc --noEmit` → `lint` → `test` → `build`). Las pruebas no tocan la base (como hoy): la lógica testeable vive en funciones puras.

### Backend (`backend-dev`)

| # | Tarea | Depende de | Pruebas |
|---|---|---|---|
| B1 | Schema + migración `20261013120000_turnos` (4.1) con backfill y CHECK; `auditMany`; seed con 3 plantillas (incluida "Cierre" 22:00-06:00, 30 min) y una semana para la sucursal demo, más un script de seed opcional de 50 empleados para la prueba de rendimiento. | — | `prisma migrate diff --from-migrations --to-schema-datamodel` vacío (sin drift); migración aplicada sobre una copia del seed local con turnos existentes. |
| B2 | `rd-time.ts` (mover `todayInSantoDomingo`, `RD_OFFSET_MS`) sin cambiar comportamiento de `hours.ts` ni `dates.ts`. | — | `rd-time.test.ts`: lunes de cualquier fecha, domingo → lunes anterior, 23:30 local del lunes = lunes aunque en UTC sea martes, `toInstant` + `localDate` ida y vuelta, cambio de año; pruebas existentes de `hours`/`dates` siguen verdes. |
| B3 | `shifts.ts` + `shift-status.cases.ts` (50 casos, 10 nocturnos). | B2 | `templateSpan`/`scheduledMinutes` (7 h Matutino, 7.5 h Cierre); solape (22-06 vs 05:00 rechaza, vs 06:00 acepta; turno del día siguiente); `associateEntries` (04:30 fuera, 06:50 dentro; exclusividad nocturno vs temprano; rechazados nunca llegan; entrada futura ignorada); `shiftStatus` con los 50 casos (borde 07:10:59/07:11:00; 00:15 → Tardanza 135; Sin entrada 22:11-05:59; Ausente desde 06:00; pendiente y diferido); `weekTotals` (domingo nocturno en su semana, 46 h → 2 h sobre el límite); `currentShift` (02:00 con nocturno de ayer). |
| B4 | `shift-plan.ts` (copiar semana, aplicar plantilla). | B3 | Cada motivo de omisión; no sobrescribe; solape con turnos creados en el mismo plan y con el domingo anterior/lunes siguiente; días pasados omitidos; plantilla sin días sugeridos → 0 creados. |
| B5 | `shift-validation.ts` + `errors.ts`. | — | Todos los mensajes de H1/H5; HH:mm 24:00 y 7:00 inválidos; descanso = duración inválido; tolerancia 60 válida, 61/−1/5.5 inválidas; `weekParams` normaliza a lunes y cae a la semana actual si es inválido. |
| B6 | `permissions.ts` (puro) + `scope.ts` (`shiftScope`, `assertEmployeeInScope`, `lockEmployees`). | B1 | `permissions.test.ts`: matriz H7 completa por rol (ver, plantillas, hoy/futuro, pasado, tolerancia, "Sin sucursal"), supervisor sin sucursal. |
| B7 | `queries.ts`: `loadWeek`, `loadTemplates`, `loadMyShifts`, `todayShiftKpis`, `entryShiftLabels`. La parte que arma `WeekView` a partir de filas va en una función pura `buildWeekView(rows, now)` en `src/lib/shifts/week-view.ts`. | B1, B3, B6 | `week-view.test.ts`: orden por apellido, inactivo solo con turnos, `carryOver` del domingo anterior, "Libre · marcó", totales por día, estados vacíos. |
| B8 | Acciones de plantillas (crear, editar con propagación, archivar, reactivar). | B1, B3, B5, B6 | Pruebas del cálculo de la sentencia de propagación aislado en función pura (fechas afectadas, nuevos instantes) y de la detección de solapes resultantes; QA manual con bitácora. |
| B9 | Acciones de turnos: asignar, cambiar, quitar, mover, copiar; `saveTolerance` (actualiza `toleranceMin` de turnos no empezados). | B1, B3, B5, B6 | La lógica de decisión se extrae a `decideAssign/decideMove` puras (entrada: estado leído; salida: operación o error) con pruebas de cada código de error y de la regla de fechas pasadas por rol. |
| B10 | Acciones masivas `copyPreviousWeek`, `applyTemplateToEmployees` (todo o nada). | B4, B9 | Planificador ya probado en B4; prueba de que un empleado fuera de alcance rechaza la acción entera (función pura de validación de alcance). |
| B11 | `setEmployeeActive(false)` quita turnos desde mañana con bitácora. | B1 | Función pura `shiftsToRemoveOnDeactivate(shifts, today)` (hoy se conserva, mañana se quita). |

### Frontend (`frontend-dev`)

| # | Tarea | Depende de | Pruebas |
|---|---|---|---|
| F1 | `modules.ts`: Turnos `live`, roles `ALL_ADMIN`, en la barra inferior en lugar de Sucursales (Sucursales a "Más"). | — | `modules.test.ts`: supervisor ve Turnos; barra inferior por rol (gestor: Dashboard, Asistencia, Empleados, Turnos; supervisor: Dashboard, Asistencia, Turnos). |
| F2 | `formatTime` → "07:00 a. m."; `shift-presentation.ts` (`shiftStatusView`, `entryMarkView`, `formatShiftRange` con "+1 día", texto de horas "7.5 h", texto de 44 h); pares de contraste nuevos. | B3 (tipos) | `time.test.ts` actualizado (00:15, 12:00, 23:59); `shift-presentation.test.ts` (texto, tono e ícono de los 8 estados de la UX; "Tardanza 135 min"); `contrast.test.ts` con los 4 pares. |
| F3 | `/admin/turnos/plantillas`: formulario con vista previa en vivo (usa `templateSpan` en cliente), errores por campo + resumen enfocable, lista con archivadas, editar, archivar, reactivar. | B7, B8, F2 | QA manual + axe a 360/1280 claro/oscuro. |
| F4 | `/admin/turnos` solo lectura: `Suspense` + esqueleto, toolbar (sucursal, semana, "Hoy"), estados vacíos por rol, grilla de escritorio (tabla ARIA grid, foco itinerante, columna fija, pie de totales, leyenda) y vista por día móvil (`tablist`, `dia` en la URL). | B7, F1, F2 | Prueba de la función pura de navegación del foco (`nextCell(pos, key)`); QA de los 6 estados vacíos. |
| F5 | M1 (asignar, cambiar, quitar con confirmación, detalle con estado y entrada; solo lectura del supervisor en el pasado), `useOptimistic`, anunciador, errores con "Ver turno del lunes", D4 tolerancia. | F4, B9 | Prueba de la función pura que arma el nombre accesible de la celda y los textos de anuncio (44 h incluido). |
| F6 | D1 "Mover a…/Copiar a…", modo destino por teclado (`M`/`C`), arrastre nativo con tecla de copia y rótulos "Mover aquí"/"Copiar aquí"/"No disponible". | F5 | Prueba pura de `dropTargetState(celda, rol, hoy)` (pasado para supervisor, fila inactiva, celda ocupada). |
| F7 | D2 copiar semana, D3 aplicar plantilla, D5 resumen agrupado por motivo; botones deshabilitados con motivo visible. | F5, B10 | Prueba pura de agrupación de omisiones y del motivo de deshabilitado. |
| F8 | `/marcar`: tarjeta "Tu turno de hoy"/nocturno en curso + `<details>` dos semanas; error aislado. Comprobar que a 360 × 640 los botones de marcaje siguen sin desplazamiento (ADR 001). | B7, F2 | Prueba pura del texto de la tarjeta (hoy, sin turno, "termina hoy 06:00 a. m."). |
| F9 | Dashboard: KPIs "Tardanzas hoy" y "Ausencias hoy" con "Sin turnos programados hoy" y "No disponible"; rejilla 2/3/4. Asistencia: columna "Turno" en tabla y tarjeta. | B7, F2 | `dashboard.test.ts` ampliado si se añade lógica; prueba de la etiqueta por fila (Entrada vs Salida "—"). |
| F10 | QA y cierre: axe a 360 y 1280 en claro y oscuro, zoom 200 %, medición p95 en staging con 50 empleados, README (Estructura y Estado). | Todas | Informe en `docs/qa/turnos.md`. |

Orden sugerido: B1, B2, B5, F1 en paralelo → B3, B6 → B4, B7, F2 → B8, B9, F3, F4 → B10, B11, F5 → F6, F7, F8, F9 → F10. Un PR por bloque (migración primero, porque se aplica a staging en el PR).

## 8. Riesgos y consecuencias

- **Estados que envejecen en pantalla**: "Programado" pasa a "Sin entrada" con el tiempo y la grilla no se refresca sola. Mitigación: cualquier acción o navegación recarga; si molesta en uso real, un `router.refresh()` cada 60 s solo con la semana actual visible.
- **Copia del horario en el turno**: dos fuentes (plantilla y turno). Se acepta a cambio de P7; la única vía de cambio es la propagación de B8, cubierta por pruebas y bitácora.
- **Propagación con solapes**: editar una plantilla puede volver inválidos turnos futuros; se rechaza la edición entera (pregunta A2). Puede frustrar a quien edita plantillas muy usadas.
- **Supervisor y empleado que cambió de sucursal**: el supervisor de la sucursal nueva ve también los turnos pasados de ese empleado (la grilla se arma por sucursal actual). ADR 002 filtra marcajes por la sucursal del marcaje; aquí no se puede sin `branchId` en el turno. Aceptado por P15; si se quiere el corte histórico, añadir `branchId` en el turno más adelante.
- **`shiftScope` lee de la base en cada petición**: +1 consulta por clave primaria; resuelve la sucursal desactualizada del JWT solo para Turnos. El resto del panel sigue usando el JWT (deuda anotada).
- **`formatTime` global**: cambia "7:00 a.m." por "07:00 a. m." en Dashboard y Asistencia; se actualizan sus pruebas y capturas.
- **Rendimiento del cálculo al leer**: crece con empleados por sucursal, no con el historial. Para pre-nómina (rangos de 15-31 días y toda la empresa) puede convenir la tabla de resumen diario de ADR 002.
- **Pendiente de validar con el contador**: 44 h (`LABOR.maxWeeklyHours`) sigue provisional; solo avisa.
- **Arrastre nativo**: el comportamiento de `dropEffect` y de la tecla de copia varía entre navegadores; la ruta garantizada es D1 y el teclado.

## 9. Preguntas abiertas (★ = recomendación; el diseño usa la ★)

- **A1. Tolerancia y turnos pasados.** La spec dice "se aplica a los estados calculados desde ese momento", que también puede leerse como recalcular todo con el valor nuevo. ★ Se aplica a los turnos que aún no empiezan; los ya empezados o pasados conservan la tolerancia con la que se evaluaron (coherente con P7 y estable para pre-nómina). · Recalcular todos con el valor vigente (más simple: sin columna `toleranceMin`; cambian tardanzas ya vistas).
- **A2. Editar una plantilla cuyo nuevo horario crearía solapes en turnos futuros.** La spec no lo cubre. ★ Rechazar la edición y listar los turnos en conflicto (empleado y día) para que se ajusten antes. · Guardar y dejar los turnos solapados marcados para revisión.
- **A3. "Ausencias hoy" en el Dashboard.** Según H6, "Ausente" solo existe cuando el turno terminó; durante el día casi siempre sería 0. ★ Contar "Sin entrada" + "Ausente" en ese KPI, con el hint "N aún sin entrada" (sirve para "actuar el mismo día"). · Solo "Ausente", literal.
- **A4. Segunda entrada dentro del mismo turno en Asistencia** (salió y volvió a marcar entrada). La spec solo prevé "Puntual", "Tardanza N min" o "Sin turno". ★ Mostrar "—" con nombre accesible "Entrada adicional del turno" (no es "Sin turno" ni repite la tardanza). · Repetir el estado del turno.
- **A5. Mensaje de solape con el turno del día siguiente** (p. ej., asignar el lunes 22:00-06:00 cuando el martes empieza a las 05:00). La spec solo da el texto del día anterior. ★ "Se cruza con el turno del martes (empieza 05:00 a. m.)". · Un único texto genérico.

ADR listo para aprobación del dueño
