# ADR 007: Asignación de turnos por contrato y horario base del colaborador

Fecha: 2026-10-16 · Estado: Propuesto para aprobación del dueño · Autor: Arquitecto de Software  
Spec: `docs/specs/turnos-recurrencia.md` · UX: `docs/ux/turnos-recurrencia.md`  
Design system: `design-system/checkin/MASTER.md` + `design-system/checkin/pages/turnos.md`  
Stack: Next.js 16.4 + React 19.3 + Tailwind CSS v4 + Prisma 6 + PostgreSQL (Supabase)  
Amplía y sustituye la estrategia de persistencia masiva de: `docs/adr/003-turnos.md` y `docs/adr/005-turnos-fase-2.md`

---

## 1. Contexto

Historias de usuario cubiertas de `docs/specs/turnos-recurrencia.md`:

| Historia | Prioridad | Cobertura técnica en este ADR |
|---|---|---|
| **H1 Asignación al contrato base** | Must | Ampliación del modelo `Employee` con `shiftTemplateId`, `scheduleStartDate`, `contractEndDate`. Server Action `saveContractSchedule` atómica con bloqueo consultivo y auditoría. |
| **H2 Proyección automática en calendario** | Must | Algoritmo puro de proyección en memoria (`mergeContractShifts`) en tiempo de consulta. Cero filas de base de datos creadas para semanas futuras regulares. |
| **H3 Excepciones operativas prioritarias** | Must | Precedencia estricta en dominio puro: celda manual puntual (`ShiftAssignment` / `PublishedShift`) sobreescribe proyección base. Días libres forzados soportados mediante `isFreeDay: true`. |
| **H4 Coherencia en `/marcar` y asistencia** | Must | Resolución unificada en `loadMyShifts` y KPIs de asistencia: "Tu turno de hoy" consume el horario efectivo evaluando excepción puntual > contrato base > sin turno. |
| **H5 Visualización en `/admin/empleados`** | Must | Exposición directa en ficha/fila de colaborador con nombre de plantilla, días contratados y vigencia (indefinida o fecha de término). |
| **H6 Segregación por rol y sucursal** | Should | Validación en backend: supervisores restringidos estrictamente a colaboradores activos de su sucursal asignada (`decideBulkScope`). |
| **H7 Reversión de excepción a turno contractual** | Could | Server Action `revertToContractShift`: eliminación de la sobreescritura manual para que la celda vuelva a reflejar reactivamente la proyección base. |
| **H8 Casos fuera de alcance** | Won't | Sin ciclos rotativos dinámicos 4x2/6x1 ni esquemas bisemanales alternos en esta fase. |

### Diagnóstico de la arquitectura actual:
- `[Seguro]` El modelo actual materializa turnos semana a semana en `ShiftAssignment` (borrador) y `PublishedShift` (publicado). Multiplicar registros físicos a 12 o 52 semanas degrada el almacenamiento, introduce riesgos de desincronización por rotación/bajas y sobrecarga las transacciones.
- `[Seguro]` La relación multi-tenant por `companyId` y el aislamiento por sucursal en `src/lib/shifts/scope.ts` imponen que la asignación contractual mantenga serialización estricta mediante `lockEmployees`.
- `[Seguro]` La pantalla `/marcar` consume exclusivamente turnos publicados (`loadMyShifts`). Para colaboradores con horario contractual, el sistema debe proyectar su turno del día en memoria sin obligar a publicar manualmente semanas completas no modificadas.

---

## 2. Decisión

### 2.1 Resumen de la solución arquitectónica
1. **Modelo de Horario Contractual Base en `Employee`**:
   - Se incorporan en `Employee` los campos `shiftTemplateId String?`, `scheduleStartDate DateTime? @db.Date` y `contractEndDate DateTime? @db.Date`, con clave foránea opcional a `ShiftTemplate` (`onDelete: SetNull`) (`[Seguro]`).
   - `contractEndDate: null` representa formal e inequívocamente "Por tiempo indefinido" (`[Seguro]`).
2. **Precedencia y Resolución en Dominio Puro (`mergeContractShifts`)**:
   - La grilla semanal, la vista móvil y la pantalla `/marcar` resuelven los turnos efectivos aplicando una función pura de ordenación y mezcla sin efectos secundarios (`[Seguro]`):
     1. **Prioridad 1 (Excepción manual puntual)**: Si existe registro en `ShiftAssignment` (para planificación) o `PublishedShift` (para marcaje/asistencia) en esa fecha para el empleado:
        - Si `isFreeDay === true`: La celda es forzada como "Libre puntual" (`origin: "exception"`), anulando la jornada contractual.
        - Si `isFreeDay === false`: Prevalece el turno asignado puntualmente (`origin: "exception"` o `"manual"`).
     2. **Prioridad 2 (Horario contractual base proyectado)**: Si no existe registro manual en la fecha y:
        - `d >= scheduleStartDate` AND `(contractEndDate === null || d <= contractEndDate)` AND `template.weekdays.includes(weekdayIndex(d))`:
        - Se proyecta al vuelo el turno contractual con `origin: "contract"`, heredando inicio, fin, descanso y tolerancia vigente (`[Seguro]`).
     3. **Prioridad 3 (Día libre regular)**: Si no se cumple ninguna de las anteriores, la celda queda vacía (`Libre`).
3. **Manejo de "Dar libre" sobre día de contrato**:
   - Se añade la columna `isFreeDay Boolean @default(false)` y se vuelve `templateId String?` en `ShiftAssignment` y `PublishedShift` (`[Seguro]`).
   - Al pulsar "Dar libre" o "Quitar turno" en un día amparado por contrato base, el sistema no borra la fila, sino que inserta/actualiza una excepción con `isFreeDay: true`. De este modo, la celda no vuelve a rellenarse automáticamente con el contrato (`[Seguro]`).
4. **Acción de reversión a contrato (`revertToContractShift`)**:
   - Elimina la fila de excepción puntual (`isFreeDay: true` o turno puntual) en `ShiftAssignment`. Al desaparecer la excepción física, el evaluador puro retoma de inmediato la proyección base (`[Seguro]`).
5. **Transacciones y mutaciones de contrato (`saveContractSchedule`)**:
   - Actualización atómica en lote para los empleados seleccionados con `lockEmployees`, validación de pertenencia a empresa/sucursal y registro en `auditMany` (`[Seguro]`).

### 2.2 Diagrama de Precedencia y Flujo de Datos

```mermaid
flowchart TD
    Req[Consulta de fecha D para Empleado E] --> CheckManual{¿Existe registro en<br/>ShiftAssignment / Published?}
    
    CheckManual -- Sí --> CheckFree{¿isFreeDay === true?}
    CheckFree -- Sí --> ResFreeExc[Estado: Libre puntual<br/>origin: 'exception']
    CheckFree -- No --> ResShiftExc[Turno puntual manual<br/>origin: 'exception']
    
    CheckManual -- No --> CheckContract{¿Tiene plantilla contratada<br/>y D en vigencia de contrato?}
    CheckContract -- No --> ResEmpty[Estado: Libre regular<br/>Sin turno]
    
    CheckContract -- Sí --> CheckDay{¿D coincide con<br/>template.weekdays?}
    CheckDay -- Sí --> ResContract[Turno proyectado por contrato<br/>origin: 'contract']
    CheckDay -- No --> ResRest[Descanso contractual regular<br/>Estado: Libre]
```

### 2.3 Componentes afectados y archivos a crear/modificar

#### Archivos a modificar:
- `prisma/schema.prisma`:
  - `model Employee`: campos `shiftTemplateId`, `scheduleStartDate`, `contractEndDate` y relación `shiftTemplate`.
  - `model ShiftAssignment`: `templateId String?`, `isFreeDay Boolean @default(false)`.
  - `model PublishedShift`: `templateId String?`, `isFreeDay Boolean @default(false)`.
- `prisma/migrations/<timestamp>_contract_schedule/migration.sql`: Migración DDL SQL con valores por defecto seguros.
- `src/lib/shifts/week-view.ts`: Adaptación de interfaces `WeekCell`, `DraftShiftView` para admitir `origin: "contract" | "exception" | "manual"` y metadatos de excepción.
- `src/lib/shifts/queries.ts`:
  - En `loadWeek`: lectura de datos contractuales de empleados de la sucursal y aplicación de `mergeContractShifts`.
  - En `loadMyShifts`: lectura de horario contractual del empleado y cálculo de "Tu turno de hoy" proyectado.
  - En `todayShiftKpis`: contabilización de empleados con contrato vigente para turnos de hoy.
- `src/app/admin/turnos/actions.ts`:
  - Nuevo Server Action: `saveContractSchedule`.
  - Nuevo Server Action: `revertToContractShift`.
  - Adaptación de `removeShift`: si la fecha coincide con contrato base vigente, persiste `isFreeDay: true` en lugar de `deleteMany`.
- `src/lib/admin/shift-validation.ts`: Esquemas Zod `saveContractScheduleInput` y `revertContractShiftInput`.
- `src/app/admin/turnos/dialogs/apply-template.tsx`: Rediseño D3 mobile-first conforme a UX (checkbox "Por tiempo indefinido" activo, selector condicional de fecha término, micro-copia contractual).
- `src/app/admin/turnos/cell-menu.tsx`: Inclusión de insignia de origen (`FileText` / `PencilLine`) y botón "Restablecer a turno contractual".
- `src/app/admin/empleados/page.tsx` y `src/app/admin/empleados/employee-row.tsx`: Visualización de horario contractual y vigencia en la nómina.
- `src/lib/ui/shift-text.ts`: Formateadores de texto para vigencia y confirmación de contratos.
- `README.md`: Actualización de la arquitectura y estado del módulo.

#### Archivos a crear:
- `src/lib/domain/contract-schedule.ts`: Lógica pura de proyección y mezcla (`mergeContractShifts`, `resolveEffectiveShift`, `isDateInContract`).
- `src/lib/domain/contract-schedule.test.ts`: Pruebas exhaustivas unitarias de dominio puro.

---

## 3. Alternativas descartadas

| Alternativa descartada | Justificación técnica de descarte |
|---|---|
| **A. Materialización física masiva a 12 o 52 semanas (`createMany` repetido)** | `[Seguro]` Descartada por ineficiencia e inflexibilidad. Genera miles de filas redundantes en Postgres para personal fijo; si el empleado renuncia o cambia de horario, requiere complejas operaciones de borrado en cascada y recreación. |
| **B. Eliminación física simple para días libres sin bandera (`deleteMany`)** | `[Seguro]` Descartada porque rompe la idempotencia del contrato base: si el supervisor da libre un viernes y la fila simplemente se borra, la proyección en tiempo de consulta volvería a pintar el turno base del viernes, impidiendo dar días libres puntuales. |
| **C. Tabla separada de contratos de turnos (`EmployeeScheduleContract`)** | `[Seguro]` Descartada por sobreingeniería innecesaria en esta fase (YAGNI). Dado que la spec descarta contratos múltiples simultáneos (H8), almacenar las 3 columnas directamente en `Employee` simplifica consultas, claves foráneas y evita joins adicionales en alta concurrencia. |
| **D. Cron job nocturno generador de turnos del día** | `[Seguro]` Descartada por introducir dependencias de infraestructura y riesgo de falla silenciosa (si el cron falla, `/marcar` amanece sin turnos). La resolución al vuelo en memoria es determinista y no depende de procesos asíncronos. |

---

## 4. Contratos

### 4.1 Esquema de Base de Datos (Prisma DDL)

```prisma
model Employee {
  // ... campos preexistentes
  shiftTemplateId    String?
  shiftTemplate      ShiftTemplate? @relation(fields: [shiftTemplateId], references: [id], onDelete: SetNull)
  scheduleStartDate  DateTime?      @db.Date
  contractEndDate    DateTime?      @db.Date

  @@index([companyId, shiftTemplateId])
}

model ShiftAssignment {
  // ... campos preexistentes
  templateId   String?        // Opcional: nulo cuando isFreeDay es true
  template     ShiftTemplate? @relation(fields: [templateId], references: [id])
  isFreeDay    Boolean        @default(false)
  
  // @@unique([employeeId, date]) permanece intacto
}

model PublishedShift {
  // ... campos preexistentes
  templateId   String?
  template     ShiftTemplate? @relation(fields: [templateId], references: [id])
  isFreeDay    Boolean        @default(false)
  
  // @@unique([employeeId, date]) permanece intacto
}
```

### 4.2 Dominio Puro (`src/lib/domain/contract-schedule.ts`)

```ts
export interface ContractConfig {
  templateId: string;
  templateName: string;
  startTime: string;
  endTime: string;
  breakMin: number;
  weekdays: number[];
  scheduleStartDate: LocalDate;
  contractEndDate: LocalDate | null; // null = indefinido
}

export interface EffectiveShift {
  id?: string;
  employeeId: string;
  date: LocalDate;
  templateId?: string;
  templateName?: string;
  startAt?: Date;
  endAt?: Date;
  breakMin: number;
  toleranceMin: number;
  roundingMin: number;
  isFreeDay: boolean;
  origin: "contract" | "exception" | "manual";
}

/**
 * Función pura de resolución de precedencia:
 * Excepción manual > Contrato proyectado > Libre regular.
 */
export function resolveEffectiveShift(
  date: LocalDate,
  manualShift: StoredShift | null,
  contract: ContractConfig | null,
  companySettings: { toleranceMin: number; roundingMin: number }
): EffectiveShift | null;

/**
 * Mezcla la lista de turnos manuales de la semana con los contratos base de los empleados activos.
 */
export function mergeContractShifts(params: {
  days: LocalDate[];
  employees: { id: string; contract: ContractConfig | null }[];
  manualShifts: StoredShift[];
  companySettings: { toleranceMin: number; roundingMin: number };
}): Map<`${string}|${LocalDate}`, EffectiveShift>;
```

### 4.3 Validación Zod (`src/lib/admin/shift-validation.ts`)

```ts
export const saveContractScheduleInput = z
  .object({
    branch: branchRef,
    monday: localDateSchema,
    templateId: id,
    employeeIds: z
      .array(id)
      .min(1, "Selecciona al menos un empleado")
      .max(200, "Máximo 200 empleados por lote"),
    isIndefinite: z.boolean().default(true),
    contractEndDate: localDateSchema.optional().nullable(),
  })
  .strict()
  .superRefine((data, ctx) => {
    if (!data.isIndefinite) {
      if (!data.contractEndDate) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ["contractEndDate"],
          message: "Indica la fecha de término de contrato",
        });
        return;
      }
      if (data.contractEndDate < data.monday) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ["contractEndDate"],
          message: "La fecha de término de contrato debe ser igual o posterior al inicio de la semana seleccionada",
        });
      }
    }
  });

export const revertContractShiftInput = z
  .object({
    employeeId: id,
    date: localDateSchema,
  })
  .strict();
```

### 4.4 Server Actions (`src/app/admin/turnos/actions.ts`)

#### A. `saveContractSchedule(raw: unknown): Promise<BulkResult>`
- **Objetivo**: Asignar el horario contractual base a uno o varios colaboradores con vigencia a partir del lunes de la semana consultada.
- **Flujo**:
  1. `guard()`: Autenticación y verificación de sesión con empresa.
  2. `decideBulkScope`: Verificación de que todos los `employeeIds` pertenezcan a la sucursal asignada del supervisor (o a la empresa si es gestor).
  3. Transacción `db.$transaction`:
     - `lockEmployees(tx, scope.companyId, input.employeeIds)`.
     - Actualización en lote:
       ```ts
       await tx.employee.updateMany({
         where: { id: { in: input.employeeIds }, companyId: scope.companyId },
         data: {
           shiftTemplateId: template.id,
           scheduleStartDate: dateToDb(input.monday),
           contractEndDate: input.isIndefinite || !input.contractEndDate ? null : dateToDb(input.contractEndDate),
         },
       });
       ```
     - Registro consolidado en bitácora inmutable: `auditMany(tx, ...)`.
  4. `refresh()` y retorno de `{ ok: true, created: input.employeeIds.length, ... }`.

#### B. `revertToContractShift(raw: unknown): Promise<ShiftActionResult>`
- **Objetivo**: Eliminar la sobreescritura manual puntual (turno o día libre forzado) restaurando la proyección de contrato.
- **Flujo**:
  1. `guard()` y validación Zod con `revertContractShiftInput`.
  2. Validación de permisos sobre la fecha (`canEditDate`).
  3. Transacción `db.$transaction`:
     - `lockEmployees(tx, scope.companyId, [input.employeeId])`.
     - `tx.shiftAssignment.deleteMany({ where: { companyId: scope.companyId, employeeId: input.employeeId, date: dateToDb(input.date) } })`.
     - Si la fecha requería publicación inmediata (gestor en fecha pasada), sincroniza con `syncPublished` o elimina en `PublishedShift`.
     - Auditoría: `"shift.revertContract"`.
  4. `refresh()` y retorno de `{ ok: true, message: "Turno restablecido al horario de contrato" }`.

---

## 5. Seguridad

- **Autenticación**: Validación de token JWT en cookie `httpOnly` firmada vía `jose` en cada Server Action (`[Seguro]`).
- **Aislamiento Multi-Tenant**: Inclusión forzada y no parametrizable de `companyId: scope.companyId` en todas las consultas y mutaciones de Prisma (`[Seguro]`).
- **Autorización y Segregación de Sucursales (H6)**:
  - Supervisores limitados estrictamente a empleados de su `branchId` (`[Seguro]`). Si un supervisor envía un `employeeId` foráneo, la llamada aborta de inmediato con código de error `FORBIDDEN`.
  - Solo roles gestores (`ADMIN`, `HR`, `SUPER_ADMIN`) pueden aplicar contratos a colaboradores de cualquier sucursal o colaboradores sin sucursal asignada (`[Seguro]`).
- **Concurrencia e Integridad Transaccional**:
  - Bloqueo consultivo `pg_advisory_xact_lock` ordenado por ID de empleado antes de modificar su contrato o sus turnos manuales (`[Seguro]`).
- **Validación de Entradas**: Validación con esquemas Zod estrictos (`.strict()`), impidiendo inyección de propiedades y validando que `contractEndDate >= monday`.
- **Trazabilidad y Auditoría**: Todo cambio de contrato horario o reversión de turno queda auditado en `AuditLog` asociando `actorId`, fechas de vigencia y plantilla asignada (`[Seguro]`).

---

## 6. Plan de implementación estructurado

```mermaid
flowchart TD
    B1[B1: Prisma Schema y Migración SQL] --> B2[B2: Dominio Puro contract-schedule.ts]
    B2 --> B3[B3: Server Actions saveContractSchedule y revert]
    B3 --> B4[B4: Integración en queries.ts y /marcar]
    B4 --> F1[F1: Rediseño D3 apply-template.tsx]
    B4 --> F2[F2: Menú M1 y Distintivos en Calendario]
    B4 --> F3[F3: Ficha de Horario en /admin/empleados]
    F1 & F2 & F3 --> Q1[Q1: Pruebas Vitest de Dominio y Acciones]
    Q1 --> Q2[Q2: Pruebas de Accesibilidad y Responsive]
    Q2 --> Q3[Q3: Documentación y Actualización de README]
```

### 6.1 Backend y DevOps (`backend-dev`)

| # | Tarea | Componentes / Archivos | Criterios de Aceptación / Pruebas |
|---|---|---|---|
| **B1** | Schema Prisma y migración SQL de contrato base | `prisma/schema.prisma`, `prisma/migrations/` | Añadir campos a `Employee` (`shiftTemplateId`, `scheduleStartDate`, `contractEndDate`). Añadir `isFreeDay` y `templateId` opcional en `ShiftAssignment` y `PublishedShift`. Ejecutar migración idempotente. |
| **B2** | Dominio puro de proyección y precedencia | `src/lib/domain/contract-schedule.ts`, `contract-schedule.test.ts` | Implementar `resolveEffectiveShift` y `mergeContractShifts`. Cubrir escenarios: contrato indefinido, contrato con término vencido, excepción puntual de turno, excepción de día libre forzado (`isFreeDay: true`) y fecha anterior al contrato. 100% de cobertura en vitest. |
| **B3** | Esquemas Zod y Server Actions de contrato | `src/lib/admin/shift-validation.ts`, `src/app/admin/turnos/actions.ts` | Implementar `saveContractSchedule` y `revertToContractShift`. Modificar `removeShift` para persistir `isFreeDay: true` si hay contrato vigente. Bloqueos consultivos `lockEmployees` y auditoría en `AuditLog`. |
| **B4** | Integración en cargadores de lectura | `src/lib/shifts/queries.ts`, `src/lib/shifts/week-view.ts` | Modificar `loadWeek`, `loadMyShifts` y `todayShiftKpis` para inyectar los turnos proyectados por contrato base sin alterar la capa de borrador físico no modificado. |

### 6.2 Frontend y Accesibilidad (`frontend-dev`)

| # | Tarea | Componentes / Archivos | Criterios de Aceptación / Pruebas |
|---|---|---|---|
| **F1** | Rediseño accesible de Diálogo D3 ("Aplicar plantilla") | `src/app/admin/turnos/dialogs/apply-template.tsx` | Hoja modal inferior táctil en móvil (`< 640px`) y modal centrado en escritorio. Checkbox accesible "Por tiempo indefinido" (activo por defecto) con píldora "Continuo". Selector nativo `<input type="date">` condicional con atributo `min`. Micro-copia explicativa contractual. Objetivos táctiles ≥ 44 px. |
| **F2** | Menú de Celda M1 y Distintivos en Calendario | `src/app/admin/turnos/cell-menu.tsx`, `src/app/admin/turnos/shift-chip.tsx` | Distinción visual sutil en grilla: ficha regular para contrato base y distintivo compacto (`PencilLine`) para excepción manual. En M1: botón con ícono `RotateCcw` "Restablecer a turno contractual" visible solo si existe excepción. |
| **F3** | Visualización de horario contractual en Nómina | `src/app/admin/empleados/page.tsx`, `src/app/admin/empleados/employee-row.tsx` | En fila de colaborador: bloque con ícono `CalendarClock`, nombre de plantilla, días contratados y vigencia ("Desde DD/MM/AAAA (Tiempo indefinido)" o "hasta DD/MM/AAAA"). Badge warning si el contrato finalizó. |

### 6.3 QA, Accesibilidad y Documentación (`qa-engineer`)

| # | Tarea | Componentes / Archivos | Criterios de Aceptación / Pruebas |
|---|---|---|---|
| **Q1** | Validación de criterios de aceptación Gherkin | Suites Vitest: `contract-schedule.test.ts`, `shift-validation.test.ts`, `actions.test.ts` | Verificar escenarios de H1 a H7: asignación indefinida, con término, validación de término menor a inicio, proyección automática futura, excepciones prioritarias, reversión y visualización en `/marcar`. |
| **Q2** | Auditoría WCAG 2.1 AA y Responsive | Pruebas de contraste, teclado y lectores de pantalla | Atrapamiento de foco en D3, navegación con Tab/Espacio/Escape, etiquetas `aria-describedby` en errores condicionales, contraste de texto ≥ 4.5:1 y elementos no textuales ≥ 3:1. |
| **Q3** | Actualización de README y documentación técnica | `README.md`, `docs/qa/turnos-recurrencia.md` | Actualizar tabla "Estructura" y lista "Estado" en `README.md`. Emisión de reporte formal de aseguramiento de calidad. |

---

## 7. Supuestos, salvaguardas y riesgos

### Supuestos clave:
- `[Seguro]` Un empleado tiene un único contrato de turno base a la vez; si se le asigna una nueva plantilla desde una fecha, reemplaza los campos del colaborador a partir de esa fecha.
- `[Seguro]` Las excepciones manuales preexistentes se preservan al actualizar el contrato base, pues fueron pactadas como acuerdos puntuales individuales.

### Consecuencias Positivas:
- `[Seguro]` **Cero redundancia de datos**: 0 filas generadas en Postgres para turnos regulares futuros no alterados.
- `[Seguro]` **Rendimiento superior**: Carga de cualquier semana futura (incluso 52 semanas adelante) en menos de 50 ms al evaluar la proyección pura en memoria.
- `[Seguro]` **Simplicidad operativa**: Supervisores ya no tienen que duplicar semanas cada domingo por la noche.

### Riesgos y Salvaguardas:
- `[Probable]` **Riesgo: Eliminación accidental de día libre sobre contrato**:
  - *Problema*: Si un supervisor desea dar libre a un colaborador y pulsa "Quitar turno", una simple eliminación borraría la fila y haría que el sistema proyecte nuevamente el horario de contrato.
  - *Salvaguarda*: `removeShift` verifica si la celda cae en vigencia de contrato base. Si cae en contrato, guarda una excepción explícita con `isFreeDay: true`. Si no tiene contrato base, ejecuta `deleteMany`.
- `[Probable]` **Riesgo: Contrato vencido con colaborador en servicio**:
  - *Problema*: Llegada de la fecha de término sin renovación formal deja al colaborador sin turno en `/marcar`.
  - *Salvaguarda*: El sistema no bloquea el marcaje en `/marcar` (los botones de entrada y salida siempre operan de forma tolerante a fallos); el marcaje se registra como `SIN_TURNO` y la ficha en `/admin/empleados` advierte visualmente mediante badge de alerta la necesidad de renovar.

---

ADR listo para aprobación del dueño.
