---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
numero: 39
estado: aprobado por el dueño (2026-12-09)
fecha: 2026-12-09
autor: architect
backlog: "#25c"
---
# ADR 039 - Solicitudes de Permiso y Avisos de Emergencia

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
Estado: **pendiente de aprobación del dueño**
Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - solicitudes-permiso-colaborador|Spec #25c (aprobada 2026-12-09)]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - solicitudes-permiso-colaborador|UX #25c]] · Base legal: [[GeboArt.Dev/Proyectos/CheckIn/Aprendizaje/Aprendizaje - permisos-y-licencias-codigo-trabajo|Aprendizaje - Permisos y licencias CT]]
Relacionados: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - alertas-ausencia-presentes-evacuacion|Spec #25 alertas]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 021 - Integracion Novedades Asistencia RD Cortes Diarios TSS y API Publica|ADR 021]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 035 - Regimen Disciplinario Progresivo Amonestaciones Escritas Arts 42 y 47 CT|ADR 035]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/006-nomina|ADR 006 nómina]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 024 - Gestion de Puestos y Documentacion Operativa Adjunta|ADR 024]]

> **Precedencia.** Mandan la sección «Decisión del dueño 2026-12-09: rediseño de la emergencia» de la spec y la sección «Decisiones del dueño» de la UX. En este ADR la emergencia es un **aviso con efecto inmediato** que Gestión Humana revisa después, no una solicitud que espera aprobación.
>
> **Compuerta legal (spec P-20).** Las reglas legales vienen de un cuaderno con IA. Este ADR las codifica en un catálogo versionado y aislado. El flag de producción no se enciende hasta que un abogado colegiado las valide contra el texto del Código de Trabajo y del Reglamento 258-93 (§8, R-1).

---

## 0. Pre-flight de memoria

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` de la organización solo contiene HV-FE-001 (primitivas Baseline en la interfaz). Se aplica en §3: `<dialog>` nativo para hojas y diálogos, sin librerías nuevas.
- [Grounding Memoria]: Se descarta la alternativa «guardar los justificantes en el disco del servidor», el patrón de `documents-storage.ts` del ADR 024. Motivo: el despliegue es serverless en Netlify (ADR 037, `netlify.toml`), con un sistema de archivos efímero. Los justificantes van a Supabase Storage, como las selfies del ADR 011 y el ADR 038.
- [Grounding Memoria]: Se descarta la alternativa «cifrar los datos de salud con una clave por defecto o derivada de `SESSION_SECRET`», por el hallazgo E7 del ADR 038 registrado el 2026-12-09 (una clave escrita en el código invalida el cifrado). La clave de salud es dedicada y su ausencia **impide** registrar datos de salud. Es el mismo criterio de `NOVEDAD_ENCRYPTION_KEY` en `src/lib/employment/sensitive-details.ts`.
- [Grounding Memoria]: Se mantiene la invariante de no penalización del ADR 020 (§2.5, I-NP-1 a I-NP-8), registrada el 2026-11-11. Ningún módulo de este ADR crea `PayrollAdjustment`, `DisciplinaryNotice` ni `TerminationNovedad`.
- [Grounding Memoria]: Se mantiene el patrón de proyección única por rol para los datos de salud (`projectNovedadForRole`, ADR 020 §7.2). Aquí se replica en `projectLeaveForViewer`.
- [Seguro] Memoria del proyecto: al ensayar la migración hay que fijar `DATABASE_URL` y `DIRECT_URL` (nota `checkin-prisma-direct-url`). Toda regla de nómina se contrasta con el PDF del Código de Trabajo antes de aprobarla.

---

## 1. Contexto y estado actual (verificado en el código, rama `development`, 2026-12-09)

### 1.1 Historias cubiertas
HU-1 a HU-17 de la spec #25c, con la emergencia rediseñada por el dueño. Este ADR también decide el **centro de notificaciones compartido** que necesitan #25c (HU-14) y #25 (HU-3), y corrige el corte diario (D-2).

### 1.2 Hechos verificados

| # | Hecho | Evidencia | Certeza |
|---|---|---|---|
| E1 | `Request` tiene solo `type`, `status`, `startDate`/`endDate` (instantes), `punchId`, `reason`, `reviewedBy` (texto) y `createdAt`. No tiene `updatedAt`, ni versión, ni FK a `Company` (`companyId` es texto suelto). Índice único `[companyId, status]`. | `prisma/schema.prisma:552-567` | [Seguro] |
| E2 | `RequestStatus` = `PENDING`, `APPROVED`, `REJECTED`. `RequestType` = `LEAVE`, `VACATION`, `PUNCH_DISPUTE`. | `schema.prisma:134-144` | [Seguro] |
| E3 | Solo dos lugares del código leen `Request`: el corte diario y la sugerencia disciplinaria. Ninguna pantalla ni endpoint los crea. | `daily-cut-engine.ts:445`, `amonestaciones/sugerencia/route.ts:102` (búsqueda de `.request.` en `src/`) | [Seguro] |
| E4 | Corte diario: un `Request` aprobado que **toque** el día calendario (00:00 a 23:59) marca `JUSTIFIED_LEAVE` a quien no marcó, aunque cubra 2 de 9 horas. La tardanza se calcula sin mirar los permisos: quien entra tarde con un permiso aprobado sale `LATE`. La consulta trae también `PUNCH_DISPUTE`. Un permiso en un día sin turno añade una fila `JUSTIFIED_LEAVE`. El turno nocturno se compara con el día calendario, no con el intervalo del turno. | `daily-cut-engine.ts:68-76, 122, 144-158, 166-172, 445-460` | [Seguro] |
| E5 | El corte diario solo usa `PublishedShift`. No proyecta el horario base (`resolveEffectiveShift`, ADR 007), mientras que nómina y Turnos sí lo hacen. | `daily-cut-engine.ts:389-406` frente a `contract-schedule.ts:118` y `payroll/employee-service.ts:64` | [Seguro] el corte; [Probable] que Asistencia y el corte den cifras distintas de programados cuando hay horario base sin publicar |
| E6 | Sugerencia disciplinaria: la consulta de `Request` **no filtra por `companyId`** (el colaborador sí está acotado a la empresa). Acepta cualquier tipo y estado `APPROVED` (incluye `PUNCH_DISPUTE`), y convierte los instantes con `dateFromDb`, que da la fecha **UTC**: un permiso que termina a las 23:59 de RD (03:59 UTC) «cubre» también el día siguiente. Los permisos pendientes no se consideran. | `amonestaciones/sugerencia/route.ts:102-131` y `rd-time.ts:62` | [Seguro] |
| E7 | El centro de notificaciones muestra un arreglo fijo de 3 ejemplos y no existe ninguna tabla de notificaciones. Se monta en la barra superior. | `src/components/admin/notifications-drawer.tsx:16-41`; `src/app/admin/shell/topbar.tsx:168` | [Seguro] |
| E8 | La cola offline del portal guarda solo marcajes en `localStorage` (`checkin:queue`), con `clientId` para la idempotencia, y descarta las respuestas 4xx. | `src/app/marcar/offline-queue.ts` | [Seguro] |
| E9 | Storage: `supabase-storage.ts` sube solo al bucket de selfies (constante fija) y firma URL de Supabase con un TTL de 15 min. **Sin credenciales, guarda en memoria también en producción** (no comprueba `NODE_ENV`). | `src/lib/domain/storage/supabase-storage.ts:61-72, 103-139` | [Seguro] |
| E10 | Los documentos de Puestos (ADR 024) se guardan en `storage/company-documents` del disco local. El validador de bytes mágicos (`validateMagicBytes`) es reutilizable. | `src/lib/domain/storage/documents-storage.ts:9, 22-106` | [Seguro] |
| E11 | Cifrado de salud: AES-256-GCM con clave dedicada que falla en cerrado (`NOVEDAD_ENCRYPTION_KEY`). La bitácora sanea claves sensibles (`audit-sanitizer.ts`) y la autorización de salud es `isHealthAuthorizedUser` (HR, o ADMIN con concesión vigente). | `employment/sensitive-details.ts`; `admin/audit-sanitizer.ts:3-18`; `domain/termination/visibility.ts:14-17`; `auth/health-access.ts` | [Seguro] |
| E12 | Sesión: JWT propio (HS256, cookie `checkin_session`). `sub` = `userId` o `employeeId`. El colaborador entra al portal con rol `EMPLOYEE` aunque su usuario sea SUPERVISOR. El alcance del panel se relee de la base (`reviewScope`, con `actorEmployeeId` para impedir la autorrevisión). | `src/lib/auth/token.ts:5-11`; `src/lib/punch/review.ts:10-34` | [Seguro] |
| E13 | Los trabajos programados son GitHub Actions que llaman a `/api/internal/*` con `x-cron-secret`. El trabajo de biometría ya corre **cada hora**. | `.github/workflows/biometrics-jobs.yml:5-25`; `src/lib/auth/cron-header.ts` | [Seguro] |
| E14 | El bloqueo de nómina cerrada (`assertPeriodOpen`) usa límites UTC (`endDate + 86 399 999 ms`), no el día local de RD: queda desplazado 4 h. | `src/lib/punch/period-lock.ts:31-38` | [Seguro] |
| E15 | `HAS_HOMOLOGATED_INTERNAL_REGULATIONS` no existe en el código; no hay ningún dato del Reglamento Interior. | Búsqueda sin resultados en `src/` | [Seguro] |
| E16 | Avisos de nómina: `missingPunchWarnings` emite `MISSING_PUNCHES` e `INCOMPLETE_PUNCHES` por fecha programada; `parseWarnings` descarta cualquier otro tipo. | `src/lib/domain/payroll/attendance-warnings.ts` | [Seguro] |
| E17 | Las migraciones de `DailyBranchCut`, `JobPosition`, `PositionDocument`, `KioskOtp`, `DisciplinaryNotice` y `BiometricRecheck` **no habilitan RLS**, a diferencia de las tablas anteriores. | `prisma/migrations/20261117…` a `20261209…` (sin `ENABLE ROW LEVEL SECURITY`) | [Seguro] la omisión; [Probable] que sean legibles por la API REST de Supabase con la clave anónima. Fuera de alcance: ver §8, R-12 |
| E18 | Flags de servidor: `NOVEDADES` y `PAYROLL_PRORATION` (`CHECKIN_FLAG_*`), apagados por defecto en producción; encenderlos es una compuerta de Nivel 3. | `src/lib/flags.ts` | [Seguro] |

### 1.3 Diagnóstico
[Seguro] Hay que construir todo el flujo: no existe ninguna superficie de solicitudes. [Seguro] Los dos consumidores actuales de `Request` (corte y sugerencia disciplinaria) tienen defectos de cobertura (E4, E6) que esta feature tiene que corregir para cumplir CA-10.5, CA-13.1 y M-10. [Probable] El riesgo técnico principal no es el CRUD sino la **coherencia**: corte, Asistencia, Dashboard, alertas, nómina y disciplina tienen que usar la misma función de cobertura.

---

## 2. Decisión

### 2.1 Resumen

1. **Se amplía `Request` de tipo `LEAVE`** con columnas aditivas y se crea la tabla hija `RequestSegment` (tramos por turno). El tramo es la unidad de cobertura, de aprobación parcial y de «terminar antes». La emergencia es `LEAVE` con `isEmergency = true`.
2. **Reglas de dominio puras** en `src/lib/domain/leave/`, sin Prisma ni Next, con tests de Vitest. Una sola función de cobertura (`shiftLeaveCoverage`) y una sola de estado del día (`leaveDayStatus`) alimentan el corte, Asistencia, el Dashboard, las alertas (#25), la disciplina (ADR 035) y la nómina.
3. **El centro de notificaciones se construye aquí, en el Bloque 0**, como infraestructura genérica (`Notification` + `NotificationRecipient`). La #25 lo reutiliza con su propio `kind`. Motivo: #25c está aprobada y su HU-14 es Must; la #25 sigue pendiente de aprobación; la spec (P-16) pide construirlo una sola vez.
4. **Justificantes cifrados en la aplicación** (AES-256-GCM, clave dedicada) dentro de un bucket privado de Supabase Storage. Se descargan **por una ruta propia** con enlace firmado de 5 minutos y se audita cada apertura real, no solo la emisión del enlace.
5. **Transporte:** el portal usa Route Handlers (`/api/employee/leave/...`), que necesitan la cola offline y la subida de archivos. Las decisiones del panel usan Server Actions, con el patrón de `asistencia/actions.ts` (alcance desde la base, zod, transacción, bitácora y `refresh()`). Los adjuntos y el sondeo de notificaciones van por Route Handlers.
6. **Flag** `CHECKIN_FLAG_LEAVE_REQUESTS` (nuevo `FeatureFlag` = `LEAVE_REQUESTS`). Encenderlo en producción es una compuerta de Nivel 3 que depende de la validación legal (P-20).

```mermaid
flowchart LR
  subgraph Portal["/marcar (EMPLOYEE)"]
    F1[Solicitud programada] -->|POST /api/employee/leave/requests| API
    F2[Aviso de emergencia] -->|POST /api/employee/leave/emergencies| API
    Q[(cola offline\ncheckin:leave-queue)] -.->|al volver la red| F2
  end
  subgraph Panel["/admin/solicitudes (SUPERVISOR, HR, ADMIN)"]
    B[Bandeja] -->|Server Actions| ACT[approve / reject / review / escalate / revoke]
    P3[Registro por tercero] --> ACT
  end
  API[Route Handlers] --> DOM
  ACT --> DOM
  subgraph DOM["src/lib/domain/leave (puro)"]
    R1[catalog + working-days]
    R2[advance + emergency-window]
    R3[segments + overlaps]
    R4[coverage + day-status]
    R5[permissions + transitions + projection]
  end
  DOM --> TX[(Postgres: Request, RequestSegment,\nRequestAttachment, Notification)]
  TX --> AUD[(AuditLog saneado)]
  TX --> NOTIF[Centro de notificaciones]
  R4 --> CUT[Corte diario]
  R4 --> ATT[Asistencia y Dashboard]
  R4 --> ALR[Alertas #25]
  R4 --> DIS[Sugerencia ADR 035]
  R4 --> PAY[Nómina: avisos y horas pagadas]
  CRON[GitHub Actions cada hora] -->|/api/internal/leave/reminders| NOTIF
```

### 2.2 Ciclo de vida

```mermaid
stateDiagram-v2
  [*] --> PENDING: solicitud programada
  [*] --> PENDING: aviso de emergencia (efecto inmediato)
  PENDING --> APPROVED: aprobar / revisar con salario
  PENDING --> AWAITING_EMPLOYEE: permiso ordinario aprobado sin salario
  AWAITING_EMPLOYEE --> APPROVED: el colaborador acepta
  AWAITING_EMPLOYEE --> REJECTED: no acepta (EMPLOYEE_DECLINED_UNPAID)
  PENDING --> REJECTED: rechazar / marcar no justificada (nota 10-500)
  PENDING --> CANCELLED: el colaborador cancela / baja laboral
  APPROVED --> CANCELLED: cancela antes de empezar
  APPROVED --> APPROVED: terminar antes (recorta los tramos)
  APPROVED --> REVOKED: HR/ADMIN antes de empezar
  REJECTED --> [*]
  CANCELLED --> [*]
  REVOKED --> [*]
```

- La aprobación parcial no es un estado: la solicitud queda `APPROVED` y cada `RequestSegment` lleva `APPROVED` o `REJECTED`.
- «Pasar a Gestión Humana» no cambia el estado: fija `escalatedToHrAt` y saca la solicitud de las acciones del supervisor.
- Emergencia: `PENDING` = «Emergencia avisada · en revisión». `APPROVED` = revisada y justificada (con o sin salario, **sin** pasar por `AWAITING_EMPLOYEE`, por la decisión del dueño 3). `REJECTED` = «no justificada»: queda como información y **sigue sin contar como falta automática** (decisión del dueño 2).

### 2.3 Modelo de datos (contrato de esquema)

#### 2.3.1 Enums nuevos y ampliados

```prisma
enum RequestStatus { PENDING APPROVED REJECTED CANCELLED REVOKED AWAITING_EMPLOYEE } // +3 valores
enum LeaveCategory    { LEGAL ORDINARY CUSTOM }
enum LeaveGranularity { HOURS DAYS }
enum PayTreatment     { PAID UNPAID }
enum NoticeTiming     { WITHIN_24H LATE_FORCE_MAJEURE }      // solo emergencias
enum NoticeChannel    { SELF PHONE MESSAGE IN_PERSON OTHER_PERSON }
enum SegmentStatus    { REQUESTED APPROVED REJECTED CANCELLED }
enum SegmentCoverage  { FULL_SHIFT PARTIAL NO_SHIFT }        // foto al crear; la cobertura vigente se calcula al leer
enum AdvanceMode      { INFORMATIVE ENFORCED }
enum AdvanceUnit      { HOURS DAYS }
enum NotificationPriority { NORMAL HIGH }
```

#### 2.3.2 `Request`: columnas aditivas (todas nulas o con valor por defecto)

| Columna | Tipo | Uso |
|---|---|---|
| `number` | `Int?` | nº visible por empresa («nº 1042»). Único `(companyId, number)` si no es nulo. Contador `Company.leaveRequestSeq`. |
| `category` | `LeaveCategory?` | Nulo en las filas heredadas. |
| `leaveTypeCode` | `String?` | Código del catálogo legal (`ART54_MARRIAGE`, …), `ORDINARY` o `CUSTOM`. |
| `customTypeId` | `String?` | FK a `CustomLeaveType`. |
| `catalogVersion` | `String?` | Versión del catálogo al enviar (CA-15.4). |
| `kinship` | `String?` | Solo fallecimiento; lista cerrada validada con zod. |
| `granularity` | `LeaveGranularity?` | Por horas o por días. |
| `isEmergency` | `Boolean @default(false)` | |
| `eventAt` | `DateTime?` | Hora del hecho declarada. Obligatoria si `isEmergency` (CHECK). |
| `noticeAt` | `DateTime?` | Hora del aviso: la del servidor, la declarada por el tercero (CA-6.2) o la del dispositivo en un envío diferido (§2.6, P-UX-4). |
| `deviceNoticeAt` | `DateTime?` | Hora del teléfono en un envío diferido (dato declarado). |
| `noticeTiming` | `NoticeTiming?` | Foto al registrar. |
| `isHealth` | `Boolean @default(false)` | Marca de salud (HU-16). |
| `reason` (existe) | `String?` | Nota en claro **solo si `isHealth = false`**. |
| `sensitiveEnc` | `Bytes?` | Si `isHealth = true`: JSON cifrado con `{reason, forceMajeureNote, resolutionNote, employeeReplyNote, cancelReason}`. |
| `forceMajeureNote` | `String?` | En claro solo si no es de salud. |
| `outsideAdvance` | `Boolean @default(false)` | Etiqueta «Fuera del plazo del Reglamento Interior». |
| `policySnapshot` | `Json?` | `{advanceValue, advanceUnit, mode, regulationId, regulationArticle, catalogVersion}` (CA-3.6, CA-15.4). |
| `payTreatment` | `PayTreatment?` | Decide quien aprueba o revisa. Las licencias legales se fijan en `PAID`. |
| `registeredById` | `String?` | FK `User`; nulo = el propio colaborador. |
| `registeredChannel` | `NoticeChannel @default(SELF)` | |
| `reporterName` | `String?` | Si avisó otra persona: nombre y relación. |
| `proxyReason` | `String?` | «¿Por qué lo registras tú?» (10-300, obligatorio si `registeredById` no es nulo; P-UX-6). |
| `escalatedToHrAt` | `DateTime?` | «Pasar a Gestión Humana». |
| `resolvedById` / `resolvedAt` | `String?` / `DateTime?` | Quién resolvió o revisó. `reviewedBy` (texto) queda solo por compatibilidad y deja de escribirse. |
| `resolutionNote` | `String?` | En claro solo si no es de salud. |
| `rejectionCode` | `String?` | Código de la lista cerrada (§5.5). |
| `resolvedByRegistrar` | `Boolean @default(false)` | Excepción P-13: único autorizado de la empresa. |
| `employeeRespondedAt` | `DateTime?` | Aceptación del sin salario o respuesta a la revisión de la emergencia. |
| `cancelledAt` / `cancelledById` | `DateTime?` / `String?` | |
| `endedEarlyAt` | `DateTime?` | «Terminar antes». |
| `postCloseChange` | `Boolean @default(false)` | Cambio sobre una nómina cerrada (§2.5.3). |
| `justificationRequired` | `Boolean @default(false)` | Foto de la configuración del tipo. |
| `justificationDueAt` | `DateTime?` | Solo si la empresa fijó un plazo (CA-5.3). |
| `splitGroupId` | `String?` | Une la licencia legal con su excedente ordinario (CA-2.2). |
| `clientId` | `String?` | Idempotencia offline: único `(employeeId, clientId)`. |
| `version` | `Int @default(0)` | Concurrencia optimista (`STALE`). |
| `updatedAt` | `DateTime @default(now()) @updatedAt` | |

Relaciones nuevas: `company Company` (FK, hoy ausente: E1), `segments RequestSegment[]`, `attachments RequestAttachment[]`.
Índices: `(companyId, status, createdAt)` para la bandeja, `(companyId, isEmergency, status)`, `(companyId, employeeId, createdAt)` y `(employeeId, clientId)` único.

#### 2.3.3 Tablas nuevas

```prisma
model RequestSegment {            // tramo de un permiso dentro de un turno (o sin turno)
  id String @id @default(cuid())
  companyId String;  requestId String;  employeeId String
  shiftDate DateTime? @db.Date    // fecha local de INICIO del turno al que pertenece (ADR 003); null si NO_SHIFT
  startAt DateTime;  endAt DateTime   // CHECK endAt > startAt
  coverage SegmentCoverage;  scheduledMinutes Int @default(0)   // foto al crear
  countsAsLegalDay Boolean @default(false)
  status SegmentStatus @default(REQUESTED)
  @@index([companyId, employeeId, startAt]); @@index([companyId, shiftDate]); @@index([requestId])
}
model RequestAttachment {
  id String @id @default(cuid())
  companyId String;  requestId String;  employeeId String
  storageKey String               // companies/{c}/employees/{e}/leave/{requestId}/{id}.bin (sin nombre original)
  fileNameEnc Bytes               // nombre original cifrado (puede revelar el diagnóstico)
  mimeType String;  sizeBytes Int;  sha256 String;  keyVersion Int
  isHealth Boolean @default(false)
  uploadedById String?;  uploadedByEmployee Boolean @default(true)
  deletedAt DateTime?;  deletedById String?;  deleteNote String?   // borrado lógico, solo HR (CA-5.5)
  createdAt DateTime @default(now())
  @@index([requestId]); @@index([companyId, createdAt])
}
model CompanyLeavePolicy {        // 1:1 con Company; se crea al primer guardado (sin fila = valores por defecto)
  companyId String @id
  advanceValue Int @default(0);  advanceUnit AdvanceUnit @default(HOURS)
  advanceMode AdvanceMode @default(INFORMATIVE)
  maxOrdinaryDays Int @default(15)          // P-8
  version Int @default(0);  updatedById String?;  updatedAt DateTime @updatedAt;  changeNote String?
}
model InternalRegulation {        // fuente única del Reglamento Interior (P-UX-9); la plantilla legal lo leerá de aquí
  id String @id @default(cuid());  companyId String
  depositedAt DateTime @db.Date   // depósito en el Ministerio de Trabajo (Art. 133)
  leaveArticle String?;  documentKey String?   // PDF opcional, cifrado en el mismo bucket privado
  supersededAt DateTime?;  createdById String;  createdAt DateTime @default(now())
  @@index([companyId, supersededAt])
}
model LeaveTypeSetting {          // requisitos por tipo legal (no altera duración ni salario: CA-2.4)
  companyId String;  leaveTypeCode String
  attachmentRequired Boolean @default(false);  attachmentDueDays Int?
  @@id([companyId, leaveTypeCode])
}
model CustomLeaveType {           // tipos propios, siempre permiso ordinario (P-11)
  id String @id @default(cuid());  companyId String
  name String;  nameKey String?   // lower(trim(name)) si está activo; único por empresa
  description String?;  attachmentRequired Boolean @default(false);  attachmentDueDays Int?
  active Boolean @default(true);  createdById String;  createdAt DateTime @default(now())
  @@unique([companyId, nameKey])
}
model Notification {              // centro de notificaciones compartido (#25c y #25)
  id String @id @default(cuid());  companyId String
  kind String                     // catálogo cerrado en código: LEAVE_*, ABSENCE_ALERT (#25), …
  priority NotificationPriority @default(NORMAL)
  title String;  body String      // nunca datos de salud ni motivos (CA-14.3)
  entity String?;  entityId String?;  href String?
  dedupeKey String?               // único por empresa: recordatorios idempotentes
  createdAt DateTime @default(now())
  @@unique([companyId, dedupeKey]); @@index([companyId, createdAt])
}
model NotificationRecipient {
  id String @id @default(cuid());  companyId String;  notificationId String
  userId String?;  employeeId String?   // CHECK: exactamente uno (sesiones de panel o de portal, E12)
  readAt DateTime?
  @@unique([notificationId, userId]); @@unique([notificationId, employeeId])
  @@index([userId, readAt]); @@index([employeeId, readAt])
}
```

Otras columnas aditivas:
- `Company.leaveRequestSeq Int @default(0)`.
- `Employee.healthConsentAt DateTime?` y `Employee.healthConsentVersion String?` (CA-16.2, mismo patrón que `biometricConsent*`).
- `DailyBranchCut.totalOnLeave Int @default(0)` y `DailyBranchCut.totalEmergencyNotices Int @default(0)`.
- `PayrollItem.paidLeaveHours Decimal(8,2) @default(0)` y `PayrollItem.unpaidLeaveHours Decimal(8,2) @default(0)` (informativas).

#### 2.3.4 Catálogo legal y tipos propios
- [Seguro] El catálogo legal es **código del sistema**, no datos: `src/lib/domain/leave/legal-catalog.ts`, con `LEAVE_CATALOG_VERSION = "2026-12"`. Cada entrada lleva `code`, etiqueta, unidad (`WORKING_DAYS`, `WEEKS`, `DAILY_BREAKS`, `HALF_DAY_PER_MONTH`, `HALF_DAYS_PER_WEEK`, `CASE_BY_CASE`), cantidad, `paid`, base legal, prioridad MoSCoW, `kinshipOptions` y `availability` (por ejemplo, el preaviso exige el flag `NOVEDADES` y un desahucio vigente). La empresa no puede editarlo (CA-2.4). Si un abogado cambia una regla, se sube la versión y las solicitudes antiguas conservan la suya.
- Los tipos propios (`CustomLeaveType`) son siempre permiso ordinario. Solo eligen nombre, descripción y si exigen justificante.

#### 2.3.5 Migración aditiva (4 archivos, en este orden)

| Archivo | Contenido | Nota |
|---|---|---|
| `20261210000000_leave_enums` | `ALTER TYPE "RequestStatus" ADD VALUE` ×3 y `CREATE TYPE` de los enums nuevos | Va sola: Postgres no permite usar un valor de enum en la misma transacción en que se añade. |
| `20261210000100_leave_model` | `ALTER TABLE` aditivos; `CREATE TABLE` de las 8 tablas; índices; CHECK (`endAt > startAt`; emergencia ⇒ `eventAt`; destinatario exactamente uno; `proxyReason` si hay `registeredById`); FK `Request.companyId → Company` como `NOT VALID`; **`ENABLE ROW LEVEL SECURITY` en todas las tablas nuevas** | Sin `DROP` ni `RENAME`. |
| `20261210000200_leave_backfill` | Un `RequestSegment` por cada `Request` `LEAVE`/`VACATION` existente (`[startDate, endDate]`, estado reflejado: `APPROVED → APPROVED`, `PENDING → REQUESTED`, `REJECTED → REJECTED`, cobertura `PARTIAL`, que se recalcula al leer); `category = NULL` (heredada) | Idempotente (`WHERE NOT EXISTS`). |
| `20261210000300_leave_validate_fk` | `VALIDATE CONSTRAINT` de la FK a `Company` | Si hay filas huérfanas, falla sin bloquear la tabla. Antes se ejecuta un informe de huérfanas. |

[Seguro] Ninguna columna existente cambia de tipo ni se elimina. [Probable] El backfill afecta a pocas filas (no hay ninguna superficie que cree solicitudes: E3). **Aplicar la migración en staging o en producción requiere la autorización del dueño** (regla del proyecto), con `DATABASE_URL` y `DIRECT_URL` fijadas.

### 2.4 Reglas de dominio (funciones puras con tests)

Ubicación: `src/lib/domain/leave/`. Sin Prisma, sin Next, sin `Date.now()` implícito (siempre reciben `now`). Zona fija de RD (`rd-time.ts`). Firmas de contrato:

```ts
interface ShiftDay {            // lo resuelve un adaptador con resolveEffectiveShift (ADR 007)
  date: LocalDate;              // fecha local de inicio del turno
  shift: { startAt: Date; endAt: Date; breakMin: number; toleranceMin: number; origin: "manual" | "exception" | "contract" } | null;
  freeDay: boolean;             // isFreeDay publicado o día fuera del horario base
  holiday: boolean;             // fecha en Holiday
}
type DayResolver = (date: LocalDate) => ShiftDay;
```

#### R-1 · Días laborables y fecha de inicio de las licencias (`working-days.ts`)
`computeLegalLeaveSpan({ eventAt, workingDays, resolve, maxScanDays = 60 }) → { startDate, endDate, counted: LocalDate[], skipped: {date, reason: "NO_SHIFT" | "FREE_DAY" | "HOLIDAY"}[], eventDayRemainder: {startAt, endAt} | null } | { error: "NO_WORKING_DAY_IN_RANGE" }`

- **Día laborable** = fecha con turno efectivo que no es libre. Un **feriado** cuenta solo si su turno es manual o publicado (`origin ≠ "contract"`); un feriado con turno solo proyectado desde el horario base no cuenta (spec §7; Principio VIII). [Seguro] según la spec P-5, resuelta.
- **Inicio (Art. 55 + Principio VIII):** se toma el turno cuya fecha de inicio es la fecha local del hecho.
  - Si el hecho es **anterior al inicio** de ese turno: la licencia empieza ese día.
  - Si es **posterior al fin** de ese turno, o el día no es laborable: empieza el primer día laborable siguiente.
  - Si ocurre **durante** el turno: el resto del turno de ese día queda cubierto con salario como `eventDayRemainder` **sin consumir** un día de licencia, y el cómputo empieza el siguiente día laborable. Es la lectura más favorable. Pendiente de confirmar: pregunta Q-1.
- **Turno nocturno:** el turno pertenece a su fecha de inicio (ADR 003). Un hecho a las 01:00 del miércoles cae **durante** el turno del martes de 22:00 a 06:00.
- Se cuentan `workingDays` laborables desde el inicio. `endDate` es la fecha del último día contado. Si en `maxScanDays` no aparecen suficientes días laborables, devuelve el error (por ejemplo, un colaborador sin horario base).

Tests mínimos (`working-days.test.ts`), con un turno de lunes a viernes de 08:00 a 17:00:

| Caso | Entrada | Esperado |
|---|---|---|
| Hecho antes de la jornada | Fallecimiento, jueves 06:00 | J, V, L |
| Hecho después de la jornada | Jueves 19:00 | V, L, M |
| Hecho en día libre | Sábado 10:00 | L, M, X |
| Feriado sin turno publicado | Lunes feriado proyectado, hecho viernes 06:00 | V, M, X (salta L como `HOLIDAY`) |
| Feriado con turno publicado | Ídem, pero lunes publicado | V, L, M |
| Hecho durante la jornada | Jueves 11:00 | `eventDayRemainder` = jueves 11:00-17:00; V, L, M |
| Nocturno | Turno de L a V de 22:00 a 06:00; hecho miércoles 01:00 | Durante el turno del martes: resto hasta 06:00; cuenta X, J, V |
| Matrimonio 5 días | Boda sábado | L a V siguientes |
| Sin horario | Sin turnos en 60 días | `NO_WORKING_DAY_IN_RANGE` |

#### R-2 · Anticipación, informativa o exigida (`advance.ts`)
`evaluateAdvance({ category, isEmergency, submittedAt, startsAt, policy: { value, unit, mode }, regulationDeposited }) → { applies: boolean; requiredHours: number; outside: boolean; outcome: "OK" | "FLAG_OUTSIDE" | "BLOCK_SUGGEST_EMERGENCY" }`

- `applies = false` para `LEGAL` y para toda emergencia (I-PE-2, I-PE-3, R-L-9). El resultado nunca es `BLOCK_*` en esos casos.
- `requiredHours = unit === DAYS ? value × 24 : value`; con `value = 0`, `outside = false`.
- `ENFORCED` sin un Reglamento depositado vigente se degrada **en el dominio** a `INFORMATIVE` (defensa en profundidad, Art. 133), aunque la configuración ya lo impide.
- Tests: plazo 72 h + `ENFORCED` + licencia legal ⇒ `OK`; ídem + emergencia ⇒ `OK`; ordinario a 10 h ⇒ `BLOCK_SUGGEST_EMERGENCY`; `INFORMATIVE` ⇒ `FLAG_OUTSIDE`; `ENFORCED` sin depósito ⇒ `FLAG_OUTSIDE`; `value = 0` ⇒ `OK` (M-1).

#### R-3 · Ventana de 24 h y fuerza mayor (`emergency-window.ts`)
`classifyEmergencyNotice({ eventAt, noticeAt, receivedAt, deviceNoticeAt?, deferred, registrar: "SELF" | "SUPERVISOR" | "HR" | "ADMIN", now }) → { timing: "WITHIN_24H" | "LATE_FORCE_MAJEURE"; effectiveNoticeAt: Date; requiresForceMajeureNote: boolean; allowed: true } | { allowed: false; code: "EVENT_IN_FUTURE" | "LATE_LIMIT_SELF" | "NOTICE_BEFORE_EVENT_INVALID" }`

- `effectiveNoticeAt`:
  - por el propio colaborador: `receivedAt` del servidor;
  - en un envío diferido: `deviceNoticeAt`, solo si `eventAt ≤ deviceNoticeAt ≤ receivedAt` y `receivedAt − deviceNoticeAt ≤ 72 h`; si no, `receivedAt` (P-UX-4);
  - por un tercero: el `noticeAt` declarado, con `noticeAt ≤ receivedAt` (CA-6.2).
- `WITHIN_24H` si `effectiveNoticeAt − eventAt ≤ 86 400 s` exactos (24 h de reloj, no días calendario).
- `LATE_FORCE_MAJEURE` exige la nota de fuerza mayor (10-500), pero **nunca bloquea** (I-PE-3).
- Límite P-12: si `now − eventAt > 30 días` y `registrar ∈ {SELF, SUPERVISOR}` ⇒ `LATE_LIMIT_SELF`. HR y ADMIN no tienen límite.
- `eventAt > now + 5 min` (holgura de reloj) ⇒ `EVENT_IN_FUTURE`.
- Tests: 23 h 59 min ⇒ dentro; 24 h 00 min 01 s ⇒ tardío con nota; diferido con el teléfono dentro de 24 h y el servidor a 30 h ⇒ dentro, con la etiqueta «registrado sin conexión»; el teléfono adelantado más allá de `receivedAt` ⇒ se usa `receivedAt`; 31 días por el propio colaborador ⇒ `LATE_LIMIT_SELF`; 31 días por HR ⇒ permitido.

#### R-4 · Tramos, solapes, feriados y turnos nocturnos (`segments.ts`, `overlaps.ts`)
`buildSegments({ granularity, range: {startAt, endAt}, resolve, category }) → SegmentDraft[]`
- Parte el rango por **intervalo de turno efectivo**, no por día calendario. Un rango de 22:00 a 02:00 que toca el turno nocturno queda como **un solo** tramo con `shiftDate` = fecha de inicio del turno.
- Los días completos generan un tramo `FULL_SHIFT` por turno. Las fechas sin turno generan `NO_SHIFT` (solo se guardan en licencias legales; en ordinarios se descartan y la vista previa los marca «Libre / Feriado · no cuenta»).
- Ordinario cuyo rango no toca ningún turno ⇒ `NO_SHIFT_IN_RANGE` (spec §7).
- Validaciones: fin > inicio; por horas, ≤ 24 h (CA-1.4); por días, ≤ `maxOrdinaryDays` para el ordinario (P-8; más tiempo solo lo registra HR).

`detectOverlaps({ draft, existing: {requestId, number, type, category, status, segments}[] }) → { block: {code: "OWN_OVERLAP" | "ON_VACATION", number?}[]; trimmed: SegmentDraft[]; info: ("APPROVED_PARTIAL_OVERLAP" | "PUNCHES_IN_RANGE")[] }`
- Solape con una solicitud propia `PENDING`, `APPROVED` o `AWAITING_EMPLOYEE` ⇒ `OWN_OVERLAP`, con estas excepciones:
  - **licencia legal sobre licencia legal en curso:** se recorta lo ya cubierto y no se cuenta dos veces;
  - **emergencia sobre un permiso aprobado:** se recorta la parte cubierta y se informa; si queda vacía ⇒ `OWN_OVERLAP`.
- `VACATION` aprobada ⇒ `ON_VACATION`. La maternidad seguida de vacaciones es adyacente, no solapada (Art. 238).
- Dos permisos por horas sin solaparse en el mismo turno se admiten y se suman.
- Serialización: `pg_advisory_xact_lock(hashtext('leave:' || employeeId))` dentro de la transacción de creación. Se descarta la restricción de exclusión de Postgres porque las excepciones legales no se pueden expresar en un `EXCLUDE`.

`splitLegalExcess({ legalSpan, requestedEnd }) → { legal: SegmentDraft[]; ordinaryExcess: SegmentDraft[] }` (CA-2.2). Se crean **dos** `Request` con el mismo `splitGroupId`.

#### R-5 · Cobertura por turno y estado del día (`coverage.ts`, `day-status.ts`): fuente única
`shiftLeaveCoverage(shift, segments) → { approvedMinutes; full: boolean; coversStart: boolean; coversEnd: boolean; adjustedStartAt: Date; adjustedEndAt: Date; emergency: "NONE" | "UNREVIEWED" | "JUSTIFIED" | "NOT_JUSTIFIED"; pendingOrdinary: boolean; leaveLabel: string | null }`
- Se calcula sobre la **unión** de los tramos `APPROVED` que intersectan `[startAt, endAt]` del turno, descontando el descanso solo si queda dentro del tramo.
- `full` si la unión cubre todo el intervalo del turno.
- `adjustedStartAt` = fin del tramo aprobado que cubre el inicio; `adjustedEndAt` = inicio del tramo que cubre el final.

`leaveDayStatus({ shift, coverage, entryAt, exitAt, now }) → { kind: "ON_TIME" | "LATE" | "ABSENT" | "NO_ENTRY_YET" | "ON_LEAVE" | "EMERGENCY_NOTICE" | "PARTIAL_LEAVE_ABSENT"; lateMin: number; earlyExitExcused: boolean; leaveMinutes: number; workedDuringLeave: boolean; labels: string[] }`

| Situación | Estado |
|---|---|
| `full` y sin entrada | `ON_LEAVE` (etiqueta = nombre de la licencia o «Permiso») |
| Emergencia (`UNREVIEWED`, `JUSTIFIED` o `NOT_JUSTIFIED`) que cubre el inicio y sin entrada | `EMERGENCY_NOTICE` («Emergencia avisada», «… · no justificada»). **No** es `ABSENT` (decisión del dueño 2). Si la emergencia está `JUSTIFIED` y cubre el turno completo, gana `ON_LEAVE`. |
| Parcial al inicio y con entrada | Tardanza = `max(0, entrada − (adjustedStartAt + tolerancia))` (CA-10.2) |
| Parcial al final | La salida desde `adjustedEndAt` no es salida temprana |
| Parcial y sin entrada | `PARTIAL_LEAVE_ABSENT` (cuenta como ausencia; muestra «Permiso: N h») |
| Marcajes dentro de un tramo aprobado | Horas trabajadas como trabajadas; `workedDuringLeave = true` (CA-10.4) |
| Ordinario pendiente | No cambia el estado; añade la etiqueta «Solicitud de permiso pendiente» (CA-10.3) |

Tests de tabla (`day-status.cases.ts`, mismo patrón que `shift-status.cases.ts`): permiso de 2 h en un turno de 9 h sin entrada ⇒ `PARTIAL_LEAVE_ABSENT` (hoy sería `JUSTIFIED_LEAVE`, E4); permiso de 08:00 a 10:00 con entrada a las 10:05 y tolerancia de 10 ⇒ `ON_TIME`; ídem con entrada a las 10:15 ⇒ `LATE` de 5 min; dos permisos de 08:00-12:00 y 13:00-17:00 con descanso de 12 a 13 ⇒ `full`; nocturno de 22:00 a 06:00 con permiso de 02:00 a 04:00 ⇒ cobertura del turno del día anterior; emergencia no justificada ⇒ `EMERGENCY_NOTICE`; cancelación posterior ⇒ el tramo `CANCELLED` deja de contar.

#### R-6 · Permiso parcial frente a día completo en el corte diario
Se resuelve con R-5 (§2.5.2). Invariante: **ninguna** consulta de efectos vuelve a usar `Request.startDate/endDate`; todas leen `RequestSegment`.

#### R-7 · Autorización (`permissions.ts`) y transiciones (`transitions.ts`)
`canPerform(actor, request, action, ctx) → { ok: true; flags?: ["RESOLVED_BY_REGISTRAR"] } | { ok: false; code }`, con la matriz de §5.6. `nextState(request, action, ctx) → { status; segmentOps } | { code: "INVALID_TRANSITION" | "NOT_STARTED_REQUIRED" | "IN_COURSE_REQUIRED" | "PERIOD_CLOSED" }`. `ctx` lleva `now`, si el permiso empezó o terminó y si algún tramo cae en una nómina `CLOSED` (calculado con fechas **locales** de RD y no con la lógica UTC de E14).

#### R-8 · Proyección por rol (`projection.ts`): Ley 172-13
`projectLeaveForViewer(request, viewer: { role; healthAuthorized; employeeId?; userId?; branchId? }) → LeaveView | null`. Es la **única** función que decide qué texto ve cada rol (§6.2). La usan la bandeja, el detalle, el reporte, el CSV, las notificaciones y la bitácora.

#### R-9 · Efecto en nómina (`payroll-effect.ts`)
`payrollLeaveEffect({ salaryType, days: {date, shift, coverage, payTreatment, category}[] }) → { suppressWarningDates: LocalDate[]; paidLeaveHours: number; unpaidLeaveHours: number; warnings: AttendanceWarning[] }` (§2.5.4).

### 2.5 Efectos

#### 2.5.1 Alertas de ausencia (#25)
- [Seguro] La #25 no está construida. Este ADR entrega la función pura `alertEligibility(shift, coverage, thresholdMin) → { expected: boolean; evaluateAt: Date; label: "Sin marcar entrada" | "Solicitud de permiso pendiente" | "Avisó emergencia" | null; excludedAs: "PERMISO" | "VACACIONES" | "EMERGENCIA" | null }`, que el ADR de la #25 debe consumir sin redefinir las reglas:
  - un permiso aprobado que cubre el inicio ⇒ `expected = false`, «No esperados hoy: Permiso» (CA-11.1);
  - una emergencia **registrada en cualquier estado salvo `CANCELLED`** que cubre el inicio ⇒ se suprime la alerta (decisión del dueño 2);
  - un ordinario pendiente ⇒ se alerta con la etiqueta (CA-11.2);
  - un parcial aprobado al inicio ⇒ `evaluateAt = adjustedStartAt + X` (CA-11.4, Should).
- CA-11.5 (reflejar en ≤ 2 min): las vistas se calculan al leer; el centro de notificaciones sondea cada 30 s (§2.6).

#### 2.5.2 Corte diario (ADR 021): corrección de D-2 y E4
- `calculateDailyCut` recibe `leaveSegments` (con categoría, estado y si es emergencia) en lugar de `approvedRequests`. Clasifica con `leaveDayStatus`.
- Estados nuevos de `CollaboratorCutStatus`: `EMERGENCY_NOTICE` y `PARTIAL_LEAVE_ABSENT`.
- Métricas:
  - `totalAbsences` cuenta `ABSENT` + `PARTIAL_LEAVE_ABSENT`;
  - `totalOnLeave` cuenta `ON_LEAVE`;
  - `totalEmergencyNotices` cuenta `EMERGENCY_NOTICE`.
- Se elimina `PUNCH_DISPUTE` de la consulta.
- Un permiso en un día sin turno ya no añade fila.
- La intersección se hace con el intervalo del turno, lo que corrige el turno nocturno.
- La tardanza usa `adjustedStartAt`.
- **Fuente de turnos (E5):** para que CA-10.5 dé 0 diferencias, el corte pasa a usar el turno efectivo (`resolveEffectiveShift`: publicado, si no proyectado). Cambia los programados de empresas que solo usan el horario base: pregunta Q-6.
- Los cortes ya generados son inmutables (`existingCut && !forceRecalculate`); no se recalculan. Las columnas nuevas quedan en 0 en las filas antiguas.
- El PDF y el correo del corte muestran «Permiso» y «Emergencia avisada» sin el motivo.

#### 2.5.3 Nómina (sin descuentos automáticos)
- `computeEmployeeService` recibe `leaveDays` y aplica `payrollLeaveEffect`:
  - **Asalariados** (`MONTHLY`, `BIWEEKLY`, `WEEKLY`): cobran el nominal (I-NP-2). Los días `full` aprobados **no** generan `MISSING_PUNCHES` ni `INCOMPLETE_PUNCHES` (CA-12.1).
  - **`HOURLY` y `DAILY`:** las horas programadas cubiertas por una licencia legal aprobada, o por un permiso ordinario o una emergencia aprobados **con salario**, se pagan como horas ordinarias sin recargo (CA-12.2; P-4b). Se suman a `regularHours` y se informan en `paidLeaveHours`. Es una «suma», permitida por el ADR 020.
  - **Sin salario:** no se resta nada. Se añade el aviso nuevo `UNPAID_LEAVE` («Permiso sin salario: N días o N h») y `unpaidLeaveHours`. Ningún ajuste se prellena (I-NP-6).
  - **Emergencia sin revisar** que cubre el día: se reemplaza `MISSING_PUNCHES` por el aviso nuevo `LEAVE_PENDING_REVIEW`.
- `AttendanceWarningKind` suma `UNPAID_LEAVE` y `LEAVE_PENDING_REVIEW`, y `parseWarnings` los acepta (E16).
- Cierre de periodo: el diálogo muestra «N solicitudes de permiso sin resolver en este periodo» con un enlace (CA-12.5). No bloquea (P-15).
- **Nómina cerrada (CA-12.6):** ninguna acción modifica un periodo `CLOSED`. Una acción de HR o ADMIN sobre un tramo cerrado exige nota, marca `postCloseChange = true` y emite la notificación `LEAVE_CHANGED_AFTER_CLOSE` a HR: «Cambio posterior al cierre: requiere ajuste manual en la próxima nómina». El portal devuelve `PERIOD_CLOSED`.
- `IN_REVIEW` o `REOPENED`: el cambio se ve al recalcular. Se añade el aviso «Cambió un permiso después del cálculo» comparando `Request.updatedAt` con `PayrollItem.updatedAt`.
- Volante y sábana: horas o días de permiso por tipo, como dato informativo (CA-12.4).

#### 2.5.4 Régimen disciplinario (ADR 035)
- `sugerencia/route.ts` se reescribe sobre `RequestSegment` + `shiftLeaveCoverage` y corrige E6: filtra por `companyId`, excluye `PUNCH_DISPUTE` y usa intervalos en lugar de fechas UTC.
  - Día `full` aprobado ⇒ no es inasistencia.
  - Parcial ⇒ la tardanza se mide desde `adjustedStartAt`.
  - Ordinario `PENDING` o `AWAITING_EMPLOYEE` ⇒ «Con aviso pendiente de resolución» y no cuenta (CA-13.2).
  - **Emergencia en cualquier estado salvo `CANCELLED`** ⇒ no cuenta como inasistencia automática (decisión del dueño 2). Se muestra «Emergencia avisada · [estado]».
- `POST /amonestaciones` (creación manual): si alguna `factualDate` tiene un permiso o una emergencia, la respuesta 201 incluye `warnings: [{date, leaveStatus}]` y la UI muestra «Esta fecha tiene un permiso [estado]» (CA-13.4). **No bloquea**: la decisión es humana (Art. 42).
- I-PE-1: test de arquitectura. Ningún archivo de `src/lib/domain/leave/` ni de las rutas de solicitudes importa `disciplinaryNotice`, `payrollAdjustment` ni `terminationNovedad`.

#### 2.5.5 Auditoría
- Se escribe con `writeAudit` (en la misma transacción) y `entity = "Request"`. Acciones:
  - `leave.request.create`, `leave.request.createOnBehalf`, `leave.emergency.create`;
  - `leave.attachment.add`, `leave.attachment.view`, `leave.attachment.download`, `leave.attachment.delete`;
  - `leave.request.approve`, `leave.request.approvePartial`, `leave.request.reject`, `leave.request.escalate`, `leave.emergency.review`;
  - `leave.request.acceptUnpaid`, `leave.request.declineUnpaid`, `leave.request.employeeReply`;
  - `leave.request.cancel`, `leave.request.endEarly`, `leave.request.revoke`, `leave.request.autoCancelTermination`;
  - `leave.policy.update`, `leave.regulation.declare`, `leave.typeSetting.update`, `leave.customType.create`, `leave.customType.update`, `leave.customType.deactivate`;
  - `employee.healthConsent`.
- Cada entrada guarda el estado anterior y el nuevo, y la versión.
- `sanitizeLeaveForAudit` (en `projection.ts`): si `isHealth`, quita `reason`, todas las notas y los nombres de archivo, y escribe `reason: "RESTRICTED_HEALTH"` (CA-15.3). Se añaden a `SENSITIVE_KEYS` las claves `sensitiveenc`, `filenameenc` y `reasonenc`.
- El historial del detalle (C5 y A2) se lee de `AuditLog` (índice `[companyId, entity, entityId, createdAt]`, que ya existe) a través de `projectLeaveForViewer`. No se crea otra tabla de eventos.
- Bajas: al registrar una Novedad con fecha efectiva E, la misma transacción de `employment/tx.ts` cancela los `PENDING` posteriores a E con la nota «Fin de la relación laboral» (actor: quien registra la Novedad). Esto no crea Novedades (I-NP-4 intacta).

### 2.6 Notificaciones dentro de la app y recordatorio de 24 h

**Decisión:** el centro se construye en esta feature (Bloque 0) como infraestructura compartida. La #25 añadirá el `kind` `ABSENCE_ALERT` sin tocar las tablas. `notifications-drawer.tsx` deja de usar los datos de ejemplo.

- **Entrega:** se escribe en la misma transacción que el evento (`createNotification(tx, {...recipients})`). Así el aviso existe si y solo si el cambio se confirmó.
- **Lectura en ≤ 1 min (CA-14.1):** el cliente sondea `GET /api/notifications/unread-count` cada 30 s, solo con la pestaña visible (Page Visibility API), y carga la lista al abrir el drawer. [Probable] Con 30 s de sondeo y una consulta indexada por `(userId, readAt)`, la carga es despreciable para el volumen actual.
- **Contador = lista (CA-14.2):** las dos consultas usan el mismo filtro (destinatario = yo, de mi empresa).
- **Marcar como leídas:** una, varias o todas (Pendientes §2.10). Solo afecta a la fila del destinatario.
- **Destinatarios** (resueltos por `resolveLeaveRecipients`, función pura sobre los usuarios activos):

| Evento (`kind`) | Destinatarios | Prioridad |
|---|---|---|
| `LEAVE_NEW` | SUPERVISOR activo de la sucursal del colaborador; si no hay, HR y ADMIN | NORMAL |
| `LEAVE_EMERGENCY` | SUPERVISOR de la sucursal **y** HR y ADMIN (son quienes la revisan, decisión del dueño 1) | HIGH, fijada arriba |
| `LEAVE_RESOLVED` (aprobada, rechazada, sin salario pendiente de aceptación, revisada, revocada) | El colaborador (destinatario `employeeId`) | NORMAL |
| `LEAVE_CANCELLED` / `LEAVE_ENDED_EARLY` | Quien la aprobó y el SUPERVISOR | NORMAL |
| `LEAVE_STALE_24H` | HR y ADMIN | NORMAL |
| `LEAVE_JUSTIFICATION_DUE` | HR | NORMAL |
| `LEAVE_CHANGED_AFTER_CLOSE` | HR | HIGH |
| `LEAVE_EMPLOYEE_REPLY` | Quien revisó | NORMAL |

- **Texto:** los de la UX §5.5. **Nunca** incluye el motivo, la nota de un caso de salud ni el nombre de un archivo (CA-14.3); lo verifica un test sobre `buildNotificationText`.
- **Recordatorio a las 24 h (P-14 resuelta):** `POST /api/internal/leave/reminders` (con `x-cron-secret`) se añade como **un paso más del trabajo horario que ya existe** en `biometrics-jobs.yml`; no hace falta un workflow nuevo ni minutos extra. Selecciona `PENDING` (programadas, emergencias sin revisar y escaladas) con `createdAt ≤ now − 24 h` y crea `LEAVE_STALE_24H` con `dedupeKey = "leave-stale:{id}"` (idempotente). También procesa los `justificationDueAt` vencidos (`dedupeKey = "leave-just:{id}"`).
  - [Seguro] Con una cadencia horaria el aviso llega entre las 24 h y las 25 h (más el retraso propio de GitHub Actions). La etiqueta «Sin resolver · N h» de la bandeja, en cambio, se calcula al leer y es exacta. Pregunta Q-7.
- **Envío offline de emergencias (respuesta a P-UX-4):**
  - Nueva cola `checkin:leave-queue` en `src/app/marcar/leave-queue.ts`, separada de los marcajes, con la misma mecánica de `offline-queue.ts` (`clientId`, reenvío al volver la red, 4xx no se reintenta). **Solo para emergencias y sin adjuntos**: los archivos binarios no van a `localStorage`.
  - La hora del teléfono se guarda como `deviceNoticeAt` (dato declarado) y se aplica R-3.
  - Las solicitudes **programadas** no se encolan: necesitan la validación del servidor (solapes, plazo, vista previa). Sin conexión, el formulario conserva el borrador en `sessionStorage` y el botón queda deshabilitado con «Necesitas conexión para enviar». Se aparta de la celda «Sin conexión» de C2 en la UX: pregunta Q-5.

### 2.7 Respuestas a las dudas técnicas de la UX

| # | Respuesta |
|---|---|
| **P-UX-4** | Se extiende el patrón con una cola propia (`leave-queue.ts`) solo para emergencias. Para las 24 h cuenta `deviceNoticeAt` si es coherente (≥ hecho, ≤ recepción y ≤ 72 h antes de la recepción); si no, la hora del servidor. Se guardan las dos horas y se etiqueta «Registrado sin conexión a las HH:MM (hora del teléfono)». Como la ventana de 24 h nunca bloquea (I-PE-3), una hora manipulada solo cambia una etiqueta. [Probable] Riesgo bajo. |
| **P-UX-6** | No basta con el canal: se añade `proxyReason` obligatorio (10-300), «¿Por qué lo registras tú?», que cumple «quién lo registró y por qué» de la decisión del dueño. Si el canal es «Otra persona», `reporterName` también es obligatorio. |
| **P-UX-9** | [Seguro] No existe (E15). Se crea `InternalRegulation` como **fuente única**. La spec de plantillas legales debe derivar `HAS_HOMOLOGATED_INTERNAL_REGULATIONS` = «existe un `InternalRegulation` vigente con `depositedAt`», sin crear su propio dato. La casilla de A5 escribe ahí. |
| **P-UX-10** | Las pantallas nuevas del portal **heredan el fondo oscuro actual** y usan tarjetas con tokens, como `my-shifts.tsx`. Para que las subrutas lo hereden, el contenedor de fondo de `src/app/marcar/page.tsx` se extrae a `src/app/marcar/layout.tsx` **sin cambiar sus clases**. Migrar el portal a tokens es otro devfix, para no mezclar riesgos. |
| **P-UX-13** | Se confirman `/marcar/permisos` (Mis solicitudes), `/marcar/permisos/nueva`, `/marcar/permisos/[id]`, `/marcar/emergencia`, `/admin/solicitudes` (bandeja; el detalle se abre en un drawer con `?id=` en la URL), la pestaña `permisos` en `/admin/configuracion` y `/admin/reportes/permisos` (Should). Icono `CalendarCheck2` en `icons.ts`. |
| **P-UX-14** | El `MASTER.md` canónico es `<vault>/GeboArt.Dev/Proyectos/CheckIn/MASTER.md`. No se duplica. Se recomienda corregir la línea de `CLAUDE.md` del repositorio que resuelve `design-system/` bajo `Documentacion/` (exige la autorización del dueño, porque es configuración). Mientras tanto, frontend usa la ruta canónica. |

---

## 3. Decisión de stack visual y UI

- **Librería de componentes:** ninguna nueva. Se usa el design system propio de `src/components/ui/` y `MASTER.md` (Tailwind v4 con tokens `@theme inline`), como recomienda la UX §2. Se descartan FlyonUI, Shadcn y Mantine porque introducirían un segundo sistema visual en un proyecto que ya tiene tokens y pruebas de contraste (`contrast.test.ts`).
- **Primitivas Baseline (HV-FE-001):** las hojas inferiores, los diálogos de decisión y el consentimiento usan `<dialog>` nativo (`showModal()`, Escape y retorno del foco), con el patrón de `bottom-nav.tsx` y `biometric-consent-dialog.tsx`. Los formularios usan `input type="date|time|file"` con `capture` para la cámara. El sondeo usa `document.visibilityState`. Ninguna librería de modales, popovers ni fechas.
- **Iconografía:** `lucide-react` (ya instalado), con los iconos de la UX §2: `CalendarCheck2`, `CalendarPlus`, `LifeBuoy`, `Scale`, `Clock`, `CalendarRange`, `Paperclip`, `ShieldCheck`, `Lock`, `History`, `Hourglass`, `CircleCheck`, `CircleSlash`, `Undo2`, `LogIn`, `UserRound`, `WifiOff`, `Camera`, `FileUp`, `MessageCircleQuestion` y `ListChecks`.
- **Gráficos:** `recharts` (ya instalado, ADR 036), solo en el reporte HU-17 (barra apilada por tipo, con tabla accesible equivalente). La bandeja no lleva gráficos.
- **Layout shell:** el App Shell del panel que ya existe (sidebar de 240 px y topbar con el selector claro/oscuro), con un ítem nuevo **Solicitudes** y contador. Bandeja con `KpiCard` en una rejilla de 3 o 4 columnas (Bento) que pasa a 1 columna en móvil. El portal es móvil primero, con `max-w-md`.
- **Emergencia en ámbar (`warning`), nunca en rojo**; «No aprobada» en `neutral` (decisiones del dueño P-UX-3 y P-UX-5).
- **Autorización de dependencias:** no se autoriza ninguna dependencia nueva de UI ni de gráficos. `frontend-dev` puede usar `lucide-react` y `recharts`, que ya están instalados. `backend-dev` no necesita paquetes nuevos: `node:crypto`, `zod` y `fetch` a Supabase Storage.

---

## 4. Alternativas descartadas

### 4.1 Una entidad nueva `LeaveRequest` separada de `Request`
**Descartada.** La spec (D-1) pide ampliar `Request`, y los dos consumidores existentes (E3) ya leen `Request` `LEAVE`. Una entidad paralela duplicaría el filtro de cobertura en cada consumidor y rompería CA-10.5 en cuanto alguien olvidara una de las dos tablas.

### 4.2 Guardar solo `startDate/endDate` en `Request`, sin tramos
**Descartada.** No puede representar la aprobación parcial de días no contiguos (CA-7.6), ni «terminar antes» conservando lo transcurrido (CA-8.3), ni el turno nocturno (un rango calendario no es un turno). Es la causa raíz de E4.

### 4.3 Emergencia como `RequestType` nuevo (`EMERGENCY`)
**Descartada.** Los consumidores filtran por `type IN (LEAVE, VACATION)`; un tipo nuevo obligaría a tocar cada filtro y, si se olvida uno, el sistema volvería a marcar «Ausente» a quien avisó. Con `LEAVE` + `isEmergency`, la emergencia participa por defecto en la cobertura.

### 4.4 Supabase Realtime para las notificaciones
**Descartada.** La sesión es un JWT propio, no de Supabase Auth (E12): Realtime no puede aplicar RLS por usuario sin emitir tokens de Supabase, lo que abre una segunda superficie de autenticación. El sondeo cada 30 s cumple CA-14.1 (≤ 1 min) sin infraestructura nueva.

### 4.5 URL firmadas de Supabase para los justificantes
**Descartada** como mecanismo de entrega:
1. Con cifrado en la aplicación, la URL de Supabase entregaría el texto cifrado.
2. Solo se puede auditar la emisión del enlace, no la apertura (CA-15.2).
3. Una URL de Supabase es reutilizable por cualquiera que la reciba durante su vigencia.

La ruta propia exige además la sesión del mismo usuario.

### 4.6 Cifrado solo «en reposo» del proveedor (sin cifrado en la aplicación)
**Descartada** para datos de salud. R-172-3 y el patrón del ADR 020 (§7.2) exigen que un acceso a la base o al bucket con credenciales de servicio no exponga el contenido. El cifrado del proveedor no protege frente a esa vía.

### 4.7 Netlify Scheduled Functions para el recordatorio
**Descartada** en esta iteración. El proyecto ya ejecuta sus trabajos con GitHub Actions y `x-cron-secret` (E13). Un segundo mecanismo dividiría la operación. Añadir el paso al trabajo horario no tiene coste extra (Nivel 3: sin gasto nuevo).

### 4.8 Bloquear el cierre de nómina con solicitudes pendientes
**Descartada** por la spec P-15: solo un aviso.

---

## 5. Contratos

### 5.1 Convenciones
- Respuesta de éxito: `{ "ok": true, "data": … }`. Error: `{ "ok": false, "code": "<CÓDIGO>", "message": "<texto neutro, I-PE-4>", "field"?: "<campo>", "details"?: {…} }`.
- Las fechas y horas son ISO 8601 con zona. Las fechas locales son `YYYY-MM-DD` (RD).
- Todo el alcance (empresa, sucursal, rol, concesión HR) se **relee de la base** en cada petición; el JWT solo identifica.
- Las Server Actions del panel reciben el mismo objeto validado con zod (espejo del JSON-Schema) y devuelven el mismo sobre, más `fieldErrors`.

### 5.2 Catálogo de errores

| Código | HTTP | Cuándo |
|---|---|---|
| `UNAUTHORIZED` | 401 | Sin sesión o con un rol no admitido en la ruta |
| `FORBIDDEN` | 403 | Fuera de alcance (otra empresa o sucursal), SUPER_ADMIN |
| `NO_BRANCH` | 403 | Supervisor sin sucursal (PR-1) |
| `FEATURE_DISABLED` | 404 | Flag `LEAVE_REQUESTS` apagado |
| `NOT_EMPLOYED` | 403 | Sin relación laboral en las fechas (fechas posteriores a la baja) |
| `NOT_FOUND` | 404 | Solicitud o adjunto inexistente **o fuera de alcance** (no se revela la existencia) |
| `VALIDATION_FAILED` | 400 | Esquema inválido; `field` indica el campo |
| `NO_SHIFT_IN_RANGE` | 422 | Ordinario sin turno en todo el tramo |
| `RANGE_TOO_LONG` | 422 | > 24 h por horas o > `maxOrdinaryDays` |
| `OWN_OVERLAP` | 409 | Solape con una solicitud propia; `details.number` |
| `ON_VACATION` | 409 | Solape con vacaciones aprobadas |
| `ADVANCE_REQUIRED` | 422 | Solo ordinario programado con el modo `ENFORCED`; `details: {requiredHours, article, suggestEmergency: true}` |
| `LATE_LIMIT_SELF` | 422 | Emergencia de más de 30 días registrada por el colaborador o el supervisor |
| `EVENT_IN_FUTURE` | 422 | Hora del hecho en el futuro |
| `FORCE_MAJEURE_NOTE_REQUIRED` | 422 | Aviso tardío sin explicación |
| `OWN_REQUEST` | 403 | Intentar resolver la propia (I-PE-6) |
| `REGISTERED_BY_YOU` | 403 | Resolver lo que uno registró, salvo P-13 |
| `HR_ONLY` | 403 | Rechazar o revocar una licencia legal sin ser HR ni ADMIN con concesión |
| `EMERGENCY_REVIEW_HR_ADMIN` | 403 | Un supervisor intenta revisar una emergencia |
| `HEALTH_RESTRICTED` | 403 | Contenido de salud sin autorización |
| `INVALID_TRANSITION` | 409 | La acción no aplica al estado o al momento |
| `STALE` | 409 | `version` distinta: alguien cambió la solicitud; `details: {status, resolvedBy, resolvedAt}` |
| `PERIOD_CLOSED` | 409 | Acción del portal sobre un tramo de una nómina cerrada |
| `CLOSED_PERIOD_NOTE_REQUIRED` | 422 | Acción de HR o ADMIN sobre una nómina cerrada sin nota |
| `FILE_TOO_LARGE` | 413 | > 5 MB |
| `FILE_TYPE_NOT_ALLOWED` | 415 | El tipo real no es JPG, PNG ni PDF (bytes mágicos) |
| `TOO_MANY_FILES` | 422 | > 3 adjuntos activos |
| `HEALTH_CONSENT_REQUIRED` | 428 | Adjunto de salud sin consentimiento vigente |
| `LINK_EXPIRED` | 410 | Enlace temporal vencido o de otro usuario |
| `RATE_LIMITED` | 429 | > 20 creaciones por colaborador al día, o > 60 enlaces de adjunto por usuario y hora |
| `HEALTH_KEY_MISSING` | 503 | Falta la clave de cifrado de salud: no se registra **ningún** dato de salud |
| `STORAGE_UNAVAILABLE` | 503 | Storage no configurado en producción (se prohíbe el almacenamiento en memoria, E9) |

### 5.3 Portal (rol `EMPLOYEE`, Route Handlers)

#### 5.3.1 `GET /api/employee/leave/context`
Datos de C1 y del paso 1 de C2: tipos disponibles, configuración vigente, hora del servidor y turno en curso.
```json
{ "ok": true, "data": {
  "serverNow": "2026-12-09T11:40:00-04:00",
  "catalogVersion": "2026-12",
  "types": [ { "code": "ART54_BEREAVEMENT", "category": "LEGAL", "label": "Fallecimiento de un familiar", "amount": 3, "unit": "WORKING_DAYS", "paid": true, "legalBase": "Art. 54 CT", "kinshipOptions": ["GRANDPARENT","FATHER","MOTHER","CHILD","SPOUSE_OR_PARTNER"], "attachmentRequired": false } ],
  "policy": { "advanceHours": 48, "mode": "INFORMATIVE", "regulationArticle": "art. 12", "maxOrdinaryDays": 15 },
  "currentShift": { "date": "2026-12-09", "startAt": "…", "endAt": "…" },
  "counts": { "inProgress": 2, "awaitingMyAnswer": 1 },
  "healthConsent": { "given": false, "version": "salud-v1" }
} }
```

#### 5.3.2 `POST /api/employee/leave/preview` (sin escrituras)
```json
{ "$schema": "http://json-schema.org/draft-07/schema#", "title": "LeavePreviewRequest", "type": "object",
  "required": ["leaveTypeCode", "granularity"],
  "properties": {
    "leaveTypeCode": { "type": "string", "maxLength": 40 },
    "customTypeId": { "type": "string", "maxLength": 40 },
    "kinship": { "enum": ["GRANDPARENT","FATHER","MOTHER","CHILD","SPOUSE_OR_PARTNER"] },
    "granularity": { "enum": ["HOURS","DAYS"] },
    "date": { "type": "string", "format": "date" },
    "fromTime": { "type": "string", "pattern": "^([01]\\d|2[0-3]):[0-5]\\d$" },
    "toTime": { "type": "string", "pattern": "^([01]\\d|2[0-3]):[0-5]\\d$" },
    "startDate": { "type": "string", "format": "date" },
    "endDate": { "type": "string", "format": "date" },
    "eventAt": { "type": "string", "format": "date-time" },
    "isEmergency": { "type": "boolean", "default": false }
  }, "additionalProperties": false }
```
Respuesta 200:
```json
{ "ok": true, "data": {
  "shifts": [ { "date": "2026-12-15", "startAt": "…", "endAt": "…", "coveredMinutes": 540, "coverage": "FULL_SHIFT" },
              { "date": "2026-12-17", "status": "FREE_DAY", "counts": false } ],
  "totals": { "shifts": 2, "minutes": 1080 },
  "legalSpan": { "startDate": "2026-12-15", "endDate": "2026-12-17", "countedDays": 3, "eventDayRemainder": null },
  "split": { "legalDays": 3, "ordinaryExcessDays": 2 },
  "advance": { "applies": true, "outside": true, "requiredHours": 48, "outcome": "FLAG_OUTSIDE" },
  "notice": { "timing": "WITHIN_24H", "requiresForceMajeureNote": false },
  "overlaps": { "block": [], "info": ["PUNCHES_IN_RANGE"] },
  "closedPeriod": false
} }
```
Errores: 400 `VALIDATION_FAILED`, 422 `NO_SHIFT_IN_RANGE`, `RANGE_TOO_LONG` y `NO_WORKING_DAY_IN_RANGE`, 404 `FEATURE_DISABLED`.

#### 5.3.3 `POST /api/employee/leave/requests` (solicitud programada)
```json
{ "$schema": "http://json-schema.org/draft-07/schema#", "title": "CreateLeaveRequest", "type": "object",
  "required": ["leaveTypeCode", "granularity", "note"],
  "properties": {
    "leaveTypeCode": { "type": "string", "maxLength": 40 },
    "customTypeId": { "type": "string", "maxLength": 40 },
    "kinship": { "enum": ["GRANDPARENT","FATHER","MOTHER","CHILD","SPOUSE_OR_PARTNER"] },
    "granularity": { "enum": ["HOURS","DAYS"] },
    "date": { "type": "string", "format": "date" }, "fromTime": { "type": "string" }, "toTime": { "type": "string" },
    "startDate": { "type": "string", "format": "date" }, "endDate": { "type": "string", "format": "date" },
    "startNow": { "type": "boolean", "default": false },
    "note": { "type": "string", "minLength": 10, "maxLength": 500 },
    "isHealth": { "type": "boolean", "default": false },
    "clientId": { "type": "string", "maxLength": 64 }
  }, "additionalProperties": false }
```
- No acepta `payTreatment` (decisión del dueño P-UX-1).
- `startNow` = «Desde ahora» dentro del turno (CA-1.7): el servidor fija el inicio con su propia hora.
- Respuesta 201:
```json
{ "ok": true, "data": { "requests": [ { "id": "ck…", "number": 1042, "status": "PENDING", "category": "LEGAL", "createdAt": "…", "labels": ["OUTSIDE_ADVANCE"] } ], "splitGroupId": "ck…" } }
```
  `requests` trae 2 elementos si hubo excedente (CA-2.2).
- Errores: 400, 403 `NOT_EMPLOYED`, 409 `OWN_OVERLAP` y `ON_VACATION`, 422 `ADVANCE_REQUIRED`, `NO_SHIFT_IN_RANGE` y `RANGE_TOO_LONG`, 429, 503 `HEALTH_KEY_MISSING` (si `isHealth`).

#### 5.3.4 `POST /api/employee/leave/emergencies` (aviso de emergencia)
```json
{ "$schema": "http://json-schema.org/draft-07/schema#", "title": "CreateEmergencyNotice", "type": "object",
  "required": ["scenario", "eventAt", "range", "note", "clientId"],
  "properties": {
    "scenario": { "enum": ["CANNOT_ATTEND_TODAY","MUST_LEAVE_NOW","PAST_DAY"] },
    "eventAt": { "type": "string", "format": "date-time" },
    "range": { "type": "object", "required": ["granularity"], "properties": {
      "granularity": { "enum": ["HOURS","DAYS"] },
      "useCurrentShift": { "type": "boolean" },
      "date": { "type": "string", "format": "date" }, "fromTime": { "type": "string" }, "toTime": { "type": "string" },
      "startDate": { "type": "string", "format": "date" }, "endDate": { "type": "string", "format": "date" } } },
    "note": { "type": "string", "minLength": 10, "maxLength": 500 },
    "forceMajeureNote": { "type": "string", "minLength": 10, "maxLength": 500 },
    "isHealth": { "type": "boolean", "default": false },
    "clientId": { "type": "string", "minLength": 8, "maxLength": 64 },
    "deferred": { "type": "boolean", "default": false },
    "deviceNoticeAt": { "type": "string", "format": "date-time" }
  }, "additionalProperties": false }
```
- Idempotente por `(employeeId, clientId)`: un reenvío devuelve 200 con la misma solicitud.
- Nunca devuelve `ADVANCE_REQUIRED` (I-PE-3).
- Respuesta 201:
```json
{ "ok": true, "data": { "id": "ck…", "number": 1043, "status": "PENDING", "isEmergency": true, "noticeTiming": "WITHIN_24H", "effectiveNoticeAt": "…", "registeredOffline": false } }
```
- Errores: 400, 422 `FORCE_MAJEURE_NOTE_REQUIRED`, `LATE_LIMIT_SELF` y `EVENT_IN_FUTURE`, 409 `OWN_OVERLAP` (solo si el tramo queda vacío tras el recorte), 503 `HEALTH_KEY_MISSING`.

#### 5.3.5 `GET /api/employee/leave/requests?status=ALL|IN_PROGRESS|RESOLVED|CANCELLED&year=2026&cursor=`
Últimos 12 meses (CA-9.1), 20 por página. Cada elemento es la proyección del colaborador: tipo, tramo, estado, etiquetas, nota de resolución, quién resolvió y cuándo, «Registrada por» y adjuntos (nombre descifrado solo para él).

#### 5.3.6 `GET /api/employee/leave/requests/{id}`
Detalle e historial (proyección de `AuditLog`), con `actions` permitidas según `nextState` (`["CANCEL","ADD_ATTACHMENT"]`, …) y `closedPeriod`. 404 si no es suya.

#### 5.3.7 Acciones del colaborador sobre su solicitud

| Ruta | Body (JSON-Schema resumido) | Éxito | Errores |
|---|---|---|---|
| `POST …/requests/{id}/cancel` | `{ version: integer ≥ 0, reason?: string ≤ 500 }` | 200 `{status:"CANCELLED"}` | 409 `INVALID_TRANSITION`, `STALE` y `PERIOD_CLOSED` |
| `POST …/requests/{id}/end-early` | `{ version, returnAt: date-time }` (≥ ahora − 15 min y ≤ fin del tramo) | 200 `{status:"APPROVED", endedEarlyAt}` | 409 `INVALID_TRANSITION` (no está en curso), `STALE` y `PERIOD_CLOSED`; 400 |
| `POST …/requests/{id}/unpaid-response` | `{ version, accept: boolean }` | 200 `{status:"APPROVED"|"REJECTED"}` | 409 `INVALID_TRANSITION` (no está `AWAITING_EMPLOYEE`) y `STALE` |
| `POST …/requests/{id}/reply` | `{ note: string 10-500 }` (respuesta a la revisión de una emergencia, decisión del dueño 3) | 201 | 409 `INVALID_TRANSITION` |

#### 5.3.8 `POST /api/employee/leave/requests/{id}/attachments` (`multipart/form-data`)
- Campos: `file` (binario, ≤ 5 MB) e `isHealth` (`"true"|"false"`).
- Validación: tamaño, tipo declarado ∈ {`image/jpeg`, `image/png`, `application/pdf`} y bytes mágicos (`validateMagicBytes`, que se extrae a `src/lib/domain/storage/file-validation.ts`), hasta 3 activos. Si `isHealth` y no hay consentimiento vigente ⇒ 428.
- Respuesta 201: `{ "ok": true, "data": { "id": "ck…", "mimeType": "application/pdf", "sizeBytes": 348160, "isHealth": true } }`.
- Errores: 413, 415, 422 `TOO_MANY_FILES`, 428, 409 `INVALID_TRANSITION` (rechazada, cancelada o revocada), 503.

#### 5.3.9 `POST /api/employee/health-consent`
`{ accepted: true }` ⇒ fija `healthConsentAt` y `healthConsentVersion` (la versión la fija el servidor, como en el ADR 038 T-B07). Responde 200 `{consentedAt, version}`.

### 5.4 Panel (SUPERVISOR, HR, ADMIN)

#### 5.4.1 Lectura (Server Components; alcance desde la base)
- `listLeaveInbox({ tab: "TO_RESOLVE" | "EMERGENCIES" | "RESOLVED" | "ALL", branchId?, type?, status?, from?, to?, q?, tags?: ("STALE" | "OUTSIDE_ADVANCE" | "LATE_NOTICE" | "JUSTIFICATION_PENDING")[], page })` → filas proyectadas con `ageHours`, `isOwn`, `registeredByMe`, `canAct`, contadores por pestaña y los KPI. Los filtros viven en la URL. «Por resolver» se ordena de la más antigua a la más reciente.
- `getLeaveDetail(id)` → la proyección A2 completa: hora del hecho y del aviso, canal, nota visible o «Motivo reservado (salud)», adjuntos (sin enlace; se pide bajo demanda), efectos, marcajes en el tramo, cambio de turno posterior y estado de la nómina.
- Búsqueda por nombre o cédula: `q` con un mínimo de 2 caracteres y búsqueda parametrizada (sin SQL concatenado).

#### 5.4.2 Server Actions (`src/app/admin/solicitudes/actions.ts`)

| Acción | Entrada (zod espejo del JSON-Schema) | Reglas |
|---|---|---|
| `approveLeave` | `{ requestId, version, payTreatment?: "PAID" \| "UNPAID", note?: ≤ 500, partial?: { approvedSegmentIds: string[] (≥ 1), note: 10-500 } }` | `payTreatment` es obligatorio en ordinario y custom, y **sin valor por defecto** (P-3); en una licencia legal se ignora y queda `PAID`. Ordinario + `UNPAID` ⇒ `AWAITING_EMPLOYEE` (Q-2). Con nómina cerrada: solo HR y ADMIN, y nota obligatoria. |
| `rejectLeave` | `{ requestId, version, rejectionCode, note: 10-500 }` | Lista cerrada por categoría (§5.5). Licencia legal: solo los autorizados para salud (HR o ADMIN con concesión). |
| `escalateLeaveToHr` | `{ requestId, version, note?: ≤ 500 }` | Solo SUPERVISOR y solo en una licencia legal. |
| `reviewEmergency` | `{ requestId, version, outcome: "JUSTIFIED" \| "NOT_JUSTIFIED", payTreatment?: "PAID" \| "UNPAID", rejectionCode?: "FACT_NOT_JUSTIFYING" \| "FALSE_OR_INCOMPLETE", note }` | Solo HR y ADMIN. `JUSTIFIED` exige `payTreatment` (sin valor por defecto; sin aceptación). `NOT_JUSTIFIED` exige código y nota de 10 a 500. No existen los códigos «fuera de plazo» ni «registrada tarde» (CA-7.5). |
| `revokeLeave` | `{ requestId, version, rejectionCode, note: 10-500 }` | HR y ADMIN, antes del inicio. En una licencia legal, solo con `LEGAL_ASSUMPTION_NOT_MET` (CA-7.7). |
| `bulkApproveLeave` | `{ items: {requestId, version}[] (1-50), payTreatment?, note?: ≤ 500 }` | Solo aprobar. Excluye las emergencias. Cada elemento se evalúa con `canPerform` y deja su propia entrada en la bitácora. Devuelve `{ approved: n, failed: [{requestId, code}] }`. |
| `registerEmergencyOnBehalf` | `{ employeeId, channel: "PHONE" \| "MESSAGE" \| "IN_PERSON" \| "OTHER_PERSON", reporterName?: 3-120, proxyReason: 10-300, noticeAt, eventAt, range, note: 10-500, forceMajeureNote?, isHealth }` | SUPERVISOR (solo su sucursal), HR y ADMIN. P-12: más de 30 días solo HR y ADMIN. |
| `registerRequestOnBehalf` | Como `CreateLeaveRequest` + `employeeId`, `channel`, `proxyReason` | HU-6 (Should). |
| `deleteAttachment` | `{ attachmentId, note: 10-500 }` | Solo los autorizados para salud. Borrado lógico, más el borrado del objeto tras 30 días con un trabajo aparte (Q-10). |
| `saveLeavePolicy` | `{ version, advanceValue: 0-720, advanceUnit, advanceMode, maxOrdinaryDays: 1-90, changeNote: 10-500 }` | HR y ADMIN (CA-3.7). `ENFORCED` exige un `InternalRegulation` vigente; si no, `REGULATION_REQUIRED` (422). |
| `declareInternalRegulation` | `{ depositedAt: date ≤ hoy, leaveArticle?: ≤ 40, document?: PDF ≤ 5 MB (Route Handler aparte), note: 10-500 }` | HR y ADMIN. La declaración anterior queda como `supersededAt`. |
| `saveLeaveTypeSettings` / `upsertCustomLeaveType` / `deactivateCustomLeaveType` | Filas por tipo: `{ attachmentRequired, attachmentDueDays?: 1-60 }`; tipo propio: `{ name: 3-60, description?: ≤ 200, attachmentRequired }` | HR y ADMIN. El catálogo legal no se puede editar. |

Todas devuelven `{ ok, code?, message, fieldErrors?, conflict? }` y llaman a `refresh()` tras confirmar. Las transiciones son un `UPDATE … WHERE id = ? AND version = ?` y 0 filas ⇒ `STALE`, con el patrón de `review-tx.ts`.

#### 5.4.3 Adjuntos (Route Handlers, panel y portal)
- `POST /api/leave/attachments/{id}/link` → `{ url: "/api/leave/attachments/{id}/content?exp=…&sig=…", expiresAt }`.
  - `sig = HMAC-SHA256(attachmentId | viewerKey | exp)`, con una subclave HKDF etiquetada `leave-attachment-link-v1`. `viewerKey` = `userId` o `employeeId` de la sesión. TTL de 300 s (CA-16.3).
  - Queda en la bitácora como `leave.attachment.view`.
- `GET /api/leave/attachments/{id}/content?exp&sig` → exige **la misma sesión** que firmó, vuelve a comprobar el acceso (R-8) y descifra en memoria.
  - Responde con `Content-Type` real y `Content-Disposition: inline` (imágenes) o `attachment` (PDF), `Cache-Control: no-store, private`, `X-Content-Type-Options: nosniff` y `Content-Security-Policy: sandbox`.
  - Queda en la bitácora como `leave.attachment.download`.
- Errores: 404 (sin acceso o inexistente), 410 `LINK_EXPIRED`, 403 `HEALTH_RESTRICTED` y 429.

### 5.5 Códigos de rechazo (listas cerradas, nota obligatoria de 10 a 500)

| Categoría | Códigos |
|---|---|
| Ordinario / custom (P-UX-8) | `SERVICE_NEEDS` «Necesidades del servicio», `DATES_UNAVAILABLE` «Fechas no disponibles», `OTHER` «Otro» |
| Licencia legal (solo autorizados para salud) | `LEGAL_ASSUMPTION_NOT_MET`, `DUPLICATE`, `OTHER` |
| Emergencia («no justificada») | `FACT_NOT_JUSTIFYING`, `FALSE_OR_INCOMPLETE` |
| Del sistema | `EMPLOYEE_DECLINED_UNPAID`, `TERMINATION` (cancelación) |

### 5.6 Matriz de permisos (la aplica `canPerform`; probada con 2 empresas, 2 sucursales y un usuario por rol)

| Acción | EMPLOYEE (propio) | SUPERVISOR | HR | ADMIN | ADMIN + concesión HR | SUPER_ADMIN |
|---|---|---|---|---|---|---|
| Crear, ver y cancelar las suyas (en el portal) | Sí | Como EMPLOYEE | Como EMPLOYEE | Como EMPLOYEE | Como EMPLOYEE | No |
| Registrar por un tercero | No | Su sucursal (≤ 30 días) | Empresa | Empresa | Empresa | No |
| Ver la bandeja | No | Su sucursal (sin sucursal ⇒ vacío) | Empresa | Empresa | Empresa | No |
| Aprobar ordinario o custom | No | Su sucursal | Sí | Sí | Sí | No |
| Rechazar ordinario o custom | No | Su sucursal | Sí | Sí | Sí | No |
| Aprobar licencia legal | No | Su sucursal | Sí | Sí | Sí | No |
| Rechazar o revocar licencia legal | No | No (solo «Pasar a GH») | Sí | **No** | Sí | No |
| Ver emergencias | — | Su sucursal | Sí | Sí | Sí | No |
| Revisar emergencias | No | **No** | Sí | Sí | Sí | No |
| Revocar (antes del inicio) | No | No | Sí | Sí | Sí | No |
| Ver la nota o los adjuntos de salud | Solo los suyos | No («Motivo reservado») | Sí | No | Sí | No |
| Acción sobre una nómina cerrada | No (`PERIOD_CLOSED`) | No | Con nota | Con nota | Con nota | No |
| Configurar permisos | No | No | Sí | Sí | Sí | No |

Reglas transversales:
- **Nadie resuelve lo suyo:** `request.employeeId === actor.employeeId` ⇒ `OWN_REQUEST`, aunque sea HR (I-PE-6).
- **Quien registra no resuelve:** `request.registeredById === actor.userId` ⇒ `REGISTERED_BY_YOU`. Excepción P-13: si el actor es el **único** usuario activo de la empresa con permiso para esa acción, se permite con `resolvedByRegistrar = true` y la etiqueta en la bitácora. No aplica a lo propio.
- PR-3: si la sucursal no tiene supervisor activo, resuelven HR y ADMIN (ya están en la matriz).
- Cambio de sucursal: el alcance usa la sucursal **actual** del colaborador.

---

## 6. Seguridad

### 6.1 Autenticación, autorización y validación
- La sesión se lee en cada Route Handler y Server Action. Rol, sucursal, concesión HR y `employeeId` del actor se **releen de la base** (patrón `reviewScope`). Toda consulta lleva `companyId`, y las de supervisor llevan `employee.branchId` (OWASP A01).
- Validación con zod en el servidor para todo lo que entra, incluidos los límites de 10 a 500 caracteres, 5 MB, 3 archivos y los rangos, aunque el cliente ya los compruebe (UX §12, Server Actions con validación en el servidor).
- Ni el colaborador ni el panel fijan la hora de envío: la pone el servidor (spec §7, «Hora del dispositivo»). La hora del hecho y la del aviso de un tercero son datos **declarados** y se etiquetan así.
- Idempotencia offline (`clientId`), concurrencia optimista (`version`) y bloqueo consultivo por colaborador en la creación.
- Límites de frecuencia: 20 creaciones por colaborador al día y 60 enlaces de adjunto por usuario y hora, contados en la base (sin dependencia nueva).
- CSV del reporte: neutralización de fórmulas (`=`, `+`, `-`, `@`), como en los reportes DGT (CA-17.3).
- RLS habilitada en todas las tablas nuevas (la aplicación opera con su rol de servicio; RLS cierra el acceso por la API REST de Supabase).

### 6.2 Justificantes y datos de salud (Ley 172-13)
- **Quién ve el contenido:** el propio colaborador, HR y ADMIN con concesión vigente (`isHealthAuthorizedUser`). El supervisor y el ADMIN sin concesión ven «Motivo reservado (salud)» y «Justificante entregado: sí o no», y pueden decidir sobre el **tiempo** (P-19). SUPER_ADMIN no ve nada.
- **Qué se considera de salud:** si `isHealth`, se cifran **todos** los textos libres de la solicitud (`sensitiveEnc`) y los nombres de archivo (`fileNameEnc`). El tipo de licencia legal no se considera dato de salud. La maternidad sí lo es por defecto: se proyecta como «Licencia (datos reservados)» al supervisor (Q-8).
- **Cifrado:** AES-256-GCM con `node:crypto`, con prefijo de versión de clave (patrón ADR 038). La clave dedicada es `HEALTH_DATA_ENCRYPTION_KEY` (64 hex), en los GitHub Environments y en Netlify como secreto, **nunca** en el código, en `.env.example` con valor ni en la bitácora. Sin la clave ⇒ `HEALTH_KEY_MISSING` y no se registra el dato de salud; la solicitud se puede enviar marcando que no es de salud. Los adjuntos que no son de salud también se cifran con la misma clave, para tener un único camino de código.
- **Storage:** bucket privado `leave-attachments` en Supabase, accedido solo desde el servidor con la clave de servicio. Clave de objeto sin nombre original. `supabase-storage.ts` se generaliza a `uploadObject`, `downloadObject` y `deleteObject` por bucket. **En producción, sin configuración ⇒ 503**; el almacén en memoria queda solo para tests y desarrollo (corrige E9 para este bucket).
- **Enlaces temporales:** firmados por la aplicación, de 5 minutos, ligados a la sesión, generados **al pulsar Ver** (UX §8) y auditados en la emisión y en la descarga (CA-15.2).
- **Consentimiento:** la primera vez que se adjunta un justificante de salud se exige `healthConsentAt` con la versión vigente (`HEALTH_CONSENT_VERSION`, fijada por el servidor). Sin consentimiento, la solicitud se envía sin el adjunto (CA-16.2).
- **Notificaciones y bitácora:** nunca llevan contenido de salud (§2.5.5, §2.6).
- **Conservación (P-17):** no se borra nada en esta iteración. El borrado lógico de HR oculta el adjunto; la purga física queda pendiente de la decisión con el abogado (Q-10).
- **Prueba de alcance CA-16.4:** suite de integración con 2 empresas, 2 sucursales y un usuario por rol, que intenta leer notas y adjuntos por la UI, por petición directa y con enlaces de otro usuario. Resultado esperado: 0 accesos.

### 6.3 Secretos y gobernanza de Nivel 3
- Secretos nuevos: `HEALTH_DATA_ENCRYPTION_KEY`. Se reutilizan `CRON_SECRET`, `SUPABASE_SERVICE_ROLE_KEY` y `SESSION_SECRET` (la subclave HKDF del enlace se deriva de este último solo para firmar, no para cifrar).
- Compuertas del dueño:
  1. aplicar la migración en staging y en producción;
  2. crear el bucket y el secreto en producción;
  3. encender `CHECKIN_FLAG_LEAVE_REQUESTS` en producción, después de la validación legal (P-20);
  4. hacer commit y despliegue.
- Gasto: $0 previsto. Sin servicios nuevos; el recordatorio usa el trabajo horario existente. [Probable] El almacenamiento de justificantes cabe en el plan actual de Supabase con el volumen de las empresas piloto.

---

## 7. Plan de implementación

Orden por bloques, cada uno con sus tests en verde antes del siguiente. Todo detrás del flag `LEAVE_REQUESTS`.

### Bloque 0 · Centro de notificaciones compartido
**backend-dev**
- [ ] B0-1: `Notification` y `NotificationRecipient` en la migración (`20261210000100`), con CHECK de destinatario y RLS.
- [ ] B0-2: `src/lib/notifications/` con `createNotification(tx, input)`, `resolveRecipients` (puro), `listForViewer`, `unreadCount` y `markRead({ids} | {all: true})`. Tests de contador = lista y de aislamiento entre empresas y usuarios.
- [ ] B0-3: Route Handlers `GET /api/notifications`, `GET /api/notifications/unread-count` (`no-store`) y `POST /api/notifications/read`, para las sesiones de panel y de portal.

**frontend-dev**
- [ ] F0-1: `notifications-drawer.tsx` con datos reales, «Marcar como leída / seleccionadas / todas», estados vacío y error, prioritarias arriba.
- [ ] F0-2: Contador en `topbar.tsx` con sondeo de 30 s solo con la pestaña visible. Campana y lista en el portal. Anuncio con `role="status"`.

### Bloque 1 · Modelo y dominio puro
**backend-dev**
- [ ] B1-1: Las 4 migraciones de §2.3.5, el esquema Prisma y el informe previo de huérfanas de `Request.companyId`. Ensayo local con `DATABASE_URL` y `DIRECT_URL`.
- [ ] B1-2: `legal-catalog.ts` (versión `2026-12`) y `catalog.test.ts`, que comprueba que no hay duración editable y que todas las licencias legales son `paid`.
- [ ] B1-3: `working-days.ts` (R-1) con la tabla de tests de §2.4.
- [ ] B1-4: `advance.ts` (R-2) y `emergency-window.ts` (R-3) con sus tests, incluidas las fronteras de 24 h ± 1 s y el límite de 30 días.
- [ ] B1-5: `segments.ts`, `overlaps.ts` y `split.ts` (R-4): nocturno, feriado y solapes.
- [ ] B1-6: `coverage.ts` y `day-status.ts` (R-5), con `day-status.cases.ts` compartido con QA.
- [ ] B1-7: `permissions.ts`, `transitions.ts` y `projection.ts` (R-7, R-8). Test de la matriz de §5.6 celda por celda y test de que ninguna proyección sin autorización contiene texto de salud.
- [ ] B1-8: `payroll-effect.ts` (R-9) y `alert-eligibility.ts` (§2.5.1).
- [ ] B1-9: Adaptador `loadShiftDays(companyId, employeeIds, from, to)`, con `resolveEffectiveShift` + `Holiday`, que produce `ShiftDay[]`.
- [ ] B1-10: Flag `LEAVE_REQUESTS` en `flags.ts`.

### Bloque 2 · API y almacenamiento
**backend-dev**
- [ ] B2-1: `src/lib/leave/tx.ts`: creación (bloqueo consultivo, numeración, tramos, notificaciones y bitácora en una transacción) y transiciones con `version`.
- [ ] B2-2: Route Handlers del portal (§5.3) y `health-consent`.
- [ ] B2-3: Server Actions del panel (§5.4.2), con alcance desde la base y `refresh()`.
- [ ] B2-4: Cifrado de salud (`src/lib/leave/health-crypto.ts`), generalización de `supabase-storage.ts` por bucket con 503 en producción, `file-validation.ts` extraído y rutas de enlace y contenido (§5.4.3).
- [ ] B2-5: `POST /api/internal/leave/reminders` y el paso nuevo en `.github/workflows/biometrics-jobs.yml` (trabajo horario). Idempotencia por `dedupeKey`.
- [ ] B2-6: Hook de baja en `employment/tx.ts` (cancelar las pendientes posteriores a E).
- [ ] B2-7: `HEALTH_DATA_ENCRYPTION_KEY` documentada en `.env.example` **sin valor** y en `deploy.yml` como secreto requerido solo con el flag encendido.

### Bloque 3 · Efectos
**backend-dev**
- [ ] B3-1: Corte diario (§2.5.2): `calculateDailyCut` con tramos y `leaveDayStatus`, estados y métricas nuevas, fuente de turno efectivo (si Q-6 = sí), PDF y correo. Actualizar `daily-cut-engine.test.ts` con los casos de E4.
- [ ] B3-2: Nómina (§2.5.3): `computeEmployeeService` con `leaveDays`, avisos nuevos, `paidLeaveHours` y `unpaidLeaveHours`, aviso en el diálogo de cierre y aviso de cambio tras el cálculo. Tests: asalariado sin cambio de importe; `HOURLY` con licencia legal suma horas ordinarias; sin salario sin resta.
- [ ] B3-3: Disciplina (§2.5.4): reescribir `sugerencia/route.ts` (corrige E6) y añadir `warnings` en la creación de amonestaciones. Test de arquitectura de I-PE-1.
- [ ] B3-4: Asistencia y Dashboard: `shiftStatus` y los resúmenes de `lib/shifts/summaries.ts` aceptan la cobertura opcional; KPI «Con permiso hoy»; filtro «Con permiso» en el reporte de asistencia y en la sábana (CA-10.6), sin motivo.

**frontend-dev**
- [ ] F3-1: Etiquetas de la UX §5.4 en Asistencia, Dashboard, expediente, diálogo de amonestación, cierre de nómina y corte (cajón `daily-cut-breakdown-drawer.tsx`).

### Bloque 4 · Portal del colaborador
**frontend-dev**
- [ ] F4-1: `src/app/marcar/layout.tsx` con el contenedor de fondo extraído sin cambiar sus clases (P-UX-10). Verificar que `portal-shell.test.tsx` sigue en verde.
- [ ] F4-2: C1 (tarjeta Permisos debajo de `LivePunchCard`) y las etiquetas en `my-shifts.tsx` (CA-9.3).
- [ ] F4-3: C2 (asistente de 3 pasos) con `ShiftCoveragePreview` reutilizable, consentimiento de salud con `<dialog>` y subida con progreso.
- [ ] F4-4: C3 (emergencia en 3 pasos) con frases rápidas editables (decisión del dueño P-UX-2), campo condicional de fuerza mayor y `leave-queue.ts` con sus tests (patrón de `offline-queue.test.ts`).
- [ ] F4-5: C4 y C5 (Mis solicitudes y detalle) con las hojas de cancelar, terminar antes, aceptar sin salario, responder y adjuntar, y los estados de la UX §6.

### Bloque 5 · Panel
**frontend-dev**
- [ ] F5-1: Ítem **Solicitudes** en la sidebar con contador, icono `CalendarCheck2` en `icons.ts`.
- [ ] F5-2: A1 (bandeja) con KPI, banda de emergencias, pestañas, filtros en la URL, tabla con tarjetas por debajo de 640 px y lote, siguiendo el patrón de `review-list.tsx` (foco a la fila siguiente y `Announcer`).
- [ ] F5-3: A2 (drawer de detalle) con bloque reservado de salud y «Ver (enlace de 5 min)» bajo demanda.
- [ ] F5-4: A3 (diálogos de decisión) con salario sin valor por defecto, aprobación parcial por turno y motivos de lista cerrada.
- [ ] F5-5: A4 (registro por tercero) con combobox accesible y `proxyReason`.
- [ ] F5-6: A5 (pestaña de Configuración «Permisos y licencias») con Exigido deshabilitado sin Reglamento, nota del cambio y último cambio.

### Bloque 6 · Reporte (Should)
- [ ] B6-1 (backend-dev): consulta del reporte HU-17 y exportación CSV neutralizada.
- [ ] F6-1 (frontend-dev): A6 con la barra apilada de `recharts` y su tabla equivalente.

### Calidad (`qa-engineer`)
- [ ] Q-1: Ejecutar las suites puras (R-1 a R-9) y la de cobertura compartida. Añadir casos frontera de nocturnos, feriados y DST no aplica (RD sin horario de verano).
- [ ] Q-2: CA-3.5 / M-1. Con plazo de 72 h y modo Exigido, ninguna licencia legal ni emergencia queda bloqueada.
- [ ] Q-3: CA-10.5 / M-3. Para la misma fecha y sucursal, corte, Asistencia, Dashboard y `alertEligibility` dan el mismo número de colaboradores con permiso: 0 diferencias.
- [ ] Q-4: I-PE-1 / M-8. 0 filas nuevas en `PayrollAdjustment`, `DisciplinaryNotice` y `TerminationNovedad` tras la suite.
- [ ] Q-5: CA-16.4 / M-9. Prueba de alcance de salud por la UI, por petición directa y con enlaces cruzados; verificar la bitácora de cada apertura.
- [ ] Q-6: CA-14.2. Contador = lista, y marcar como leída afecta solo al usuario que la lee.
- [ ] Q-7: Offline. Emergencia en modo avión, reenvío, idempotencia por `clientId` y etiqueta de hora del teléfono.
- [ ] Q-8: Accesibilidad WCAG 2.1 AA según la checklist de la UX §8, a 360 px y con zoom al 200 %.
- [ ] Q-9: `npx modern-web-guidance@latest legacy-scan .` sin patrones obsoletos sin justificar.
- [ ] Q-10: README (versión menor 0.5.0, `package.json`), tabla de funciones y hooks nuevos, y nota de versión para el usuario final con el skill `release-notes`.

### Revisión (`code-reviewer`)
- Comprobar la proyección única de salud, la ausencia de imports prohibidos (I-PE-1), RLS en las tablas nuevas y que ningún efecto lee `Request.startDate/endDate`.

---

## 8. Riesgos y consecuencias

### 8.1 Positivas
- [Seguro] Corrige tres defectos de los consumidores actuales: E4 (corte), E6 (sugerencia disciplinaria sin filtro de empresa y con fechas UTC) y la omisión de `PUNCH_DISPUTE`.
- [Probable] Una sola función de cobertura evita que el corte, las alertas y la disciplina vuelvan a divergir; la #25 hereda las reglas sin redefinirlas.
- [Seguro] El centro de notificaciones real sustituye los datos de ejemplo y queda listo para la #25 y la #14.
- [Probable] Deja evidencia fechada y auditada de los avisos del Art. 58, útil ante una inspección o una demanda.

### 8.2 Riesgos y mitigaciones

| # | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-1 | Las reglas legales vienen de un cuaderno con IA; un error de cómputo concede o niega días de licencia. | Alto (legal) | Catálogo versionado y aislado; flag apagado en producción hasta la validación del abogado (P-20); Principio VIII en caso de duda. |
| R-2 | Cambiar la fuente de turnos del corte (E5) altera los totales históricos que se comparan con los nuevos. | Medio | Los cortes ya generados no se recalculan; nota en la nota de versión; decisión Q-6. |
| R-3 | Respuestas de funciones de Netlify limitadas a unos 6 MB. | Medio | Máximo de 5 MB por archivo (spec); la descarga envía el binario descifrado, sin base64. [Probable] cabe. |
| R-4 | El recordatorio llega entre las 24 h y las 25 h (más el retraso de GitHub Actions). | Bajo | La etiqueta «Sin resolver · N h» se calcula al leer; Q-7. |
| R-5 | Una hora del teléfono manipulada en una emergencia offline. | Bajo | Solo cambia una etiqueta (nunca bloquea); límite de 72 h; se guardan las dos horas. |
| R-6 | Pérdida de `HEALTH_DATA_ENCRYPTION_KEY`. | Alto | Clave con versión, guardada en dos GitHub Environments y en Netlify; procedimiento de rotación igual al del ADR 038. Sin la clave, se falla en cerrado. |
| R-7 | Un `AWAITING_EMPLOYEE` sin respuesta deja un día ni cubierto ni rechazado. | Bajo | Se trata como pendiente en los efectos; aparece en la bandeja de HR como «Espera respuesta»; el recordatorio de 24 h lo incluye. |
| R-8 | La carga del sondeo con muchos usuarios simultáneos. | Bajo | Consulta indexada por `(userId, readAt)`; 30 s solo con la pestaña visible; se puede pasar a 60 s sin romper CA-14.1. |
| R-9 | El límite UTC de `assertPeriodOpen` (E14) aplicado a los permisos. | Medio | Las solicitudes usan su propio cálculo con fechas locales sobre `shiftDate`. Se recomienda corregir E14 en un devfix aparte para los marcajes. |
| R-10 | Lactancia y maternidad (Should) necesitan recurrencia y un cálculo de pago que no existe. | Medio | Se entregan tras los Must (Q-9). En esta iteración la maternidad solo se registra y tiene efecto en la asistencia (P-6). |
| R-11 | Volumen de código: 6 bloques y 4 migraciones. | Medio | Entrega por bloques con QA intermedio; el Bloque 0 se puede desplegar solo. |
| R-12 | (Colateral, fuera de alcance) Tablas sin RLS (E17). | Alto (seguridad) | Se recomienda un devfix inmediato que habilite RLS en las 6 tablas; este ADR no lo hereda en las tablas nuevas. |
| R-13 | (Colateral) Los PDF del corte (`storage/cortes`) y los documentos de Puestos (`storage/company-documents`) se escriben en el disco efímero de Netlify. | Medio | Fuera de alcance; se recomienda llevarlos a Supabase Storage con el mismo `uploadObject` que crea este ADR. |

### 8.3 Consecuencias negativas aceptadas
- Más tablas y columnas en `Request`. Se acepta para no crear una entidad paralela.
- El historial del detalle depende de `AuditLog`; si un día se purga la bitácora, se pierde la línea de tiempo visible (la bitácora es inmutable por diseño).
- Las solicitudes programadas no funcionan sin conexión (Q-5).

---

## 9. Preguntas para el dueño (con recomendación)

| # | Pregunta | Recomendación del architect |
|---|---|---|
| Q-1 | Si el hecho ocurre **durante** la jornada (por ejemplo, fallecimiento a las 11:00), ¿la licencia del Art. 54 empieza ese día o el siguiente? | El resto de ese turno se cubre con salario **sin consumir** un día, y los 3 días se cuentan desde el siguiente día laborable. Es lo más favorable (Principio VIII). Confirmar con el abogado. |
| Q-2 | Como el colaborador ya no elige si pide con o sin salario, ¿**todo** permiso ordinario aprobado «sin salario» pasa por su aceptación (CA-7.3)? | Sí. La suspensión sin salario es un mutuo acuerdo (Arts. 50 y 51.1). La emergencia queda fuera, por su decisión 3. |
| Q-3 | Una emergencia «no justificada», ¿se muestra en Asistencia y en el corte como «Emergencia avisada · no justificada» y fuera de «Ausentes»? | Sí, con la métrica aparte `totalEmergencyNotices`. Es coherente con su decisión 2 (solo información, sin falta automática). |
| Q-4 | ¿Se construye aquí el centro de notificaciones compartido y la #25 lo reutiliza? | Sí, como Bloque 0 desplegable solo. La #25 añade su tipo de aviso sin crear otra tabla. |
| Q-5 | Sin conexión, ¿solo se encolan las **emergencias** y las solicitudes programadas esperan a tener señal? (Se aparta de la celda «Sin conexión» de C2 en la UX.) | Sí. La programada necesita la validación del servidor (solapes, plazo, turnos); la emergencia nunca se bloquea y no la necesita. |
| Q-6 | Para que el corte coincida con Asistencia, ¿el corte pasa a usar el turno efectivo (publicado y, si no, el horario base proyectado) en lugar de solo los turnos publicados? | Sí, desde la activación del flag y sin recalcular cortes pasados. Cambiarán los «programados» de las empresas que no publican turnos. |
| Q-7 | ¿Se acepta que el recordatorio de 24 h llegue entre las 24 h y las 25 h, con el trabajo horario existente y sin coste? | Sí. La etiqueta «Sin resolver · N h» de la bandeja es exacta. Una cadencia de 15 min costaría minutos de GitHub Actions (Nivel 3). |
| Q-8 | ¿La maternidad se trata como dato de salud (el supervisor ve «Licencia (datos reservados)»)? | Sí, por la Ley 172-13: revela un embarazo. El resto de las licencias legales muestran su tipo. |
| Q-9 | ¿Se entregan primero los Must y después lactancia (licencia recurrente, P-21), maternidad, pediatría y preaviso (Should)? | Sí. Bloques 0 a 5 con los tipos Must; los Should en una segunda entrega sobre el mismo modelo. |
| Q-10 | Conservación de justificantes y notificaciones (P-17). | Sin purga en esta iteración. El borrado lógico de HR solo oculta. Definir los plazos con el abogado antes de automatizar un borrado (acción destructiva, Nivel 3). |
| Q-11 | ¿Se crea el secreto `HEALTH_DATA_ENCRYPTION_KEY`, separado de `NOVEDAD_ENCRYPTION_KEY`? | Sí. Separar las claves limita el daño de una filtración; el coste operativo es una variable más. |
| Q-12 | ¿Se adoptan las recomendaciones del PO con efecto técnico: P-4b (horas de permiso ordinario con salario se pagan como ordinarias a `HOURLY` y `DAILY`), P-8 (15 días), P-12 (30 días), P-13 (único administrador con etiqueta) y P-15 (sin bloquear el cierre)? | Sí, tal como están en la spec. |
| Q-13 | Hallazgos colaterales: tablas sin RLS (E17) y archivos en el disco efímero (R-13). ¿Se autoriza un devfix aparte? | Sí, el de RLS con prioridad alta y antes de este despliegue. |

---

ADR listo para aprobación del dueño


## Aprobación del dueño (2026-12-09)
- **ADR aprobado.** Se aceptan las recomendaciones del arquitecto de Q-1 a Q-13.
- **Q-13:** se autoriza un devfix aparte para habilitar RLS en las 6 tablas que no la tienen. Va antes de este desarrollo.
- **Validación legal:** el dueño indica que todo punto marcado «confirmar con el abogado» se consulta en el cuaderno NotebookLM del Código de Trabajo. Los resultados se registran en Aprendizaje/Aprendizaje - permisos-y-licencias-codigo-trabajo.md.

## Validación legal con el cuaderno del Código de Trabajo (2026-12-09)
Los detalles están en [[GeboArt.Dev/Proyectos/CheckIn/Aprendizaje/Aprendizaje - permisos-y-licencias-codigo-trabajo|Aprendizaje, tercera consulta]].

- **Q-1 confirmada.** La licencia empieza el día laborable siguiente y el día del hecho se paga completo (Arts. 55, 192 y Principio VIII).
- **Q-2 confirmada.** El permiso sin salario requiere mutuo consentimiento (Art. 51.1). Una licencia legal nunca puede pasar a sin salario (Principio V; Art. 38).
- **Q-10 resuelta.**
  - Conservación por defecto: **5 años desde la terminación del contrato** (criterio prudencial alineado con el Art. 89 del Reglamento; prescripción en Arts. 701-704).
  - El borrado automático solo se activa después de ese plazo.
- **Justificante médico.** No es obligatorio por ley en una ausencia común (Arts. 51.6, 58 y 541). Por defecto es **opcional**; la empresa puede exigirlo en su Reglamento Interior.
- **Aviso tardío sin fuerza mayor.** Cuenta para el Art. 88.11. El sistema solo informa a Gestión Humana y nunca sanciona ni despide de forma automática (ADR 020).
- **Compuerta legal.** El flag de producción ya no espera al abogado para las reglas del Código de Trabajo. Los puntos de la Ley 172-13 (datos de salud) no están en el cuaderno y siguen pendientes de una fuente.

- **Ley 172-13 (salud):** dato sensible; requiere consentimiento expreso y por escrito (Art. 76) y nadie puede ser obligado a darlo (Art. 75). Derechos del titular: acceso en 5 días hábiles y rectificación o supresión en 10 (Arts. 8 y 10). Ver [[GeboArt.Dev/Proyectos/CheckIn/Aprendizaje/Aprendizaje - ley-172-13-datos-personales|Aprendizaje Ley 172-13]].
