---
tags: [checkin, adr, asistencia-rd, cortes, tss, api-publica, webhooks]
tipo: adr
proyecto: CheckIn
numero: "021"
estado: propuesto
aprobado_por: "Dueño (Spec aprobada 2026-11-17)"
fecha: 2026-11-17
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Novedades-AsistenciaRD-Cortes-TSS-y-API]]"
---

# ADR 021: Corte General Diario Automatizado por Sucursal con Generación de PDF y Despacho por Correo

- **Estado**: Propuesto (Base funcional aprobada por el dueño en Spec 2026-11-17)
- **Fecha**: 2026-11-17
- **Proyecto**: [[CheckIn]]
- **Dominio**: Backend, Motor de Agregación, Pipeline PDF, Notificaciones Transaccionales, Vista Administrativa

---

## 1. Contexto y Diagnóstico Epistémico

[Seguro] La operación diaria en empresas dominicanas con múltiples sucursales (farmacias, retail, gastronomía, logística) requiere que la gerencia general, recursos humanos y contabilidad dispongan de una foto fija inmutable del cierre de jornada sin ingresar manualmente a la plataforma a altas horas de la noche.  
[Seguro] La plataforma cuenta actualmente con las utilidades de tiempo `America/Santo_Domingo` (UTC-4 fijo) en `src/lib/domain/rd-time.ts`, motor de conciliación de turnos en `src/lib/shifts/queries.ts`, cálculo de jornada nocturna (21:00–07:00) en `src/lib/domain/hours.ts`, y redondeo legal a favor del trabajador en `src/lib/domain/worked-time.ts`.  
[Probable] La consolidación automatizada de la jornada a las 23:59 AST o a la hora pactada de cierre de sucursal erradicará el 95% de las inconsistencias y reclamos de asistencia en el cierre quincenal de nómina, ya que cualquier desvío (ausencia no justificada, olvido de salida, tardanza excesiva) queda documentado y despachado por correo en menos de 10 minutos post-cierre.  
[Especulando] La persistencia de métricas agregadas por sucursal en `DailyBranchCut` permitirá en etapas posteriores realizar análisis predictivo de ausentismo correlacionado con factores climáticos y picos comerciales sin incurrir en lecturas pesadas sobre la tabla transaccional `Punch`.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura desacoplada en cuatro fases para el procesamiento del Corte Diario de Sucursal, con persistencia inmutable en base de datos (`DailyBranchCut`), generación asíncrona de PDF estructurado mediante motor vectorizado ligero (`pdfkit`) y despacho transaccional vía servicio de correo (`Resend` con fallback a SMTP).

```mermaid
flowchart TD
    subgraph Disparadores ["1. Disparadores del Corte"]
        CRON["Cron Externo / Serverless Job\nPOST /api/cron/daily-cut\n(Bearer CRON_SECRET)"]
        UI_MANUAL["Admin UI / Server Action\nPOST generateDailyCutAction\n(Rol: ADMIN / HR / SUPER_ADMIN)"]
    end

    subgraph Core ["2. Motor de Agregación (daily-cut-engine.ts)"]
        RESOLVE["Resolución de Ventana Local\nAmerica/Santo_Domingo (00:00 - 23:59 AST)"]
        FETCH["Extracción Atómica:\n- Colaboradores activos sucursal\n- PublishedShift (Turnos del día)\n- Punch (Marcajes aprobados)\n- Request (Permisos/Licencias)"]
        CALC["Conciliación y Cálculo:\n- Scheduled vs Attended vs Late vs Absent\n- Horas Ordinarias, Extras (35%/100%), Nocturnas"]
        SAVE_DB["Persistencia Transaccional:\nDailyBranchCut (UPSERT idempotente)"]
    end

    subgraph Artefacto ["3. Pipeline PDF (daily-cut-pdf.ts)"]
        PDF_BUILD["Render de PDF Vectorizado (pdfkit):\n- Membrete y Logo Company\n- Resumen Bento KPIs de Sucursal\n- Tabla Desglosada por Colaborador\n- Hash Criptográfico SHA-256"]
        PDF_STORE["Persistencia de Archivo:\nStorage Local / S3 / Supabase Storage\n(Genera pdfStoragePath)"]
    end

    subgraph Notificacion ["4. Despacho Transaccional (daily-cut-mailer.ts)"]
        RESOLVE_EMAILS["Resolución Destinatarios:\nbranch.dailyCutEmails || company.email"]
        DISPATCH["Envío de Correo (Resend / SMTP):\n- Plantilla HTML con Resumen\n- PDF Adjunto (Buffer / Base64)"]
        AUDIT_SENT["Actualización de Estado:\nemailSentAt = now()"]
    end

    CRON --> RESOLVE
    UI_MANUAL --> RESOLVE
    RESOLVE --> FETCH --> CALC --> SAVE_DB
    SAVE_DB --> PDF_BUILD --> PDF_STORE
    PDF_STORE --> RESOLVE_EMAILS --> DISPATCH --> AUDIT_SENT
```

### Componentes Afectados y Archivos a Crear / Modificar:

1. **Base de Datos (`prisma/schema.prisma`)**:
   - Modelo `DailyBranchCut` vinculado con `Company` y `Branch`.
   - Campos de configuración en `Branch`: `dailyCutEmails`, `dailyCutTime`, `dailyCutEnabled`.
2. **Capa de Dominio (`src/lib/daily-cut/`)**:
   - `src/lib/daily-cut/types.ts`: Tipos del corte, métricas agregadas y desglose de colaborador.
   - `src/lib/daily-cut/engine.ts`: Motor puro de cálculo y agregación de marcajes vs turnos en fecha AST.
   - `src/lib/daily-cut/pdf.ts`: Generador del documento PDF formal con membrete y tabla de colaboradores.
   - `src/lib/daily-cut/mailer.ts`: Servicio de construcción de correo HTML y despacho con adjunto.
3. **Server Actions y Rutas de API (`src/app/admin/cortes/`, `src/app/api/`)**:
   - `src/app/admin/cortes/actions.ts`: Server Actions (`generateDailyCutAction`, `resendDailyCutEmailAction`, `updateBranchCutConfigAction`).
   - `src/app/api/cron/daily-cut/route.ts`: Endpoint HTTP para activación programada automatizada.
   - `src/app/api/admin/cortes/[id]/pdf/route.ts`: Endpoint de streaming seguro del PDF generado.
4. **Vistas e Interfaz (`src/app/admin/cortes/`)**:
   - `src/app/admin/cortes/page.tsx`: Vista principal de cortes con Bento KPIs y tabla histórica.
   - `src/app/admin/cortes/components/cut-detail-drawer.tsx`: Drawer lateral para ver desglose por colaborador.
   - `src/app/admin/cortes/components/branch-cut-config-modal.tsx`: Modal para configurar correos y hora de corte.

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

- **Librería de Componentes UI**: FlyonUI / Tailwind CSS v4 nativo del proyecto CheckIn, aplicando paleta institucional (`bg-bg`, `text-fg`, bordes suaves, badges semánticos esmeralda, ámbar, rojo y cobalto).
- **Iconografía Vectorial**: `lucide-react` (iconos autorizados: `FileText`, `Mail`, `Download`, `RefreshCw`, `Building2`, `Calendar`, `CheckCircle2`, `AlertTriangle`, `XCircle`, `Clock`, `Send`).
- **Layout Shell**:
  - Vista integrada en el App Shell existente (`lg:pl-[260px]`).
  - Cabecera con selector contextual de sucursal y selector de fecha.
  - Bento Grid responsivo de 4 tarjetas resumen para la jornada seleccionada:
    1. *Asistencia*: Tasa porcentual y ratio Asistidos / Programados.
    2. *Puntualidad*: Cantidad de colaboradores a tiempo vs con tardanza.
    3. *Ausentismo*: Total de ausencias (justificadas e injustificadas).
    4. *Cómputo Horas*: Total horas regulares, horas extra (35% y 100%) y horas nocturnas.
  - Tabla de alta densidad con avatares deterministas para cortes históricos y botón de descarga directa de PDF.
- **Autorización Explícita de Dependencias**:
  - Se autoriza a `backend-dev` a instalar:
    - `pdfkit` y `@types/pdfkit` para la generación vectorizada de documentos PDF server-side sin dependencias de navegadores externos.
    - `resend` (o uso del transporte de correo configurado) para la emisión de emails transaccionales con adjunto.

---

## 4. Alternativas Descartadas

### 4.1. Generación On-the-Fly de Cortes sin Persistencia en Base de Datos
- **Motivo de Descarte**: Calcular en tiempo real la asistencia histórica de una sucursal cada vez que un usuario solicita el reporte requiere escanear miles de registros de marcajes (`Punch`) y turnos (`PublishedShift`). Esto genera sobrecarga en la base de datos de producción y destruye la garantía de **inmutabilidad legal**: si un marcaje posterior es corregido o aprobado con retraso, el corte histórico cambiaría, invalidando el registro contable entregado al cliente.

### 4.2. Generación de PDF con Navegador Headless (Puppeteer / Playwright)
- **Motivo de Descarte**: Chromium headless requiere binarios superiores a 150 MB, incompatible con los límites de empaquetado de Netlify Functions y AWS Lambda (50 MB zip). Además, introduce un cold start de 6 a 12 segundos y alto consumo de memoria RAM (> 1 GB por instancia), frente a los < 150 ms y < 30 MB de `pdfkit`.

### 4.3. Despacho Directo por WhatsApp en Lugar de PDF por Correo
- **Motivo de Descarte**: Aunque el Aprendizaje Histórico H2 valida a WhatsApp como canal de alta apertura para colaboradores operativos, los receptores del Corte Diario son **Gerentes de Operaciones, Directores de RRHH y Contadores**, cuyo flujo de conciliación documental exige un PDF con membrete corporativo archivable para auditoría fiscal y laboral.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Esquema Prisma (`prisma/schema.prisma`)

```prisma
// Corte diario inmutable por sucursal y fecha
model DailyBranchCut {
  id               String    @id @default(cuid())
  companyId        String
  company          Company   @relation(fields: [companyId], references: [id], onDelete: Cascade)
  branchId         String
  branch           Branch    @relation(fields: [branchId], references: [id], onDelete: Cascade)
  cutDate          DateTime  @db.Date // Fecha local (AST) del corte YYYY-MM-DD (medianoche UTC)
  generatedAt      DateTime  @default(now())
  
  // Métricas de personal
  totalScheduled   Int       @default(0) // Colaboradores con turno programado en la fecha
  totalAttended    Int       @default(0) // Colaboradores con marcaje de entrada aprobado
  totalLate        Int       @default(0) // Colaboradores con entrada posterior a la tolerancia
  totalAbsences    Int       @default(0) // Programados sin marcaje ni permiso justificado
  
  // Cómputo de horas agregadas
  regularHours     Decimal   @default(0) @db.Decimal(10, 2)
  overtimeHours35  Decimal   @default(0) @db.Decimal(10, 2)
  overtimeHours100 Decimal   @default(0) @db.Decimal(10, 2)
  nightHours       Decimal   @default(0) @db.Decimal(10, 2)
  
  // Snapshot estructurado del personal (JSON para render instantáneo)
  breakdownJson    Json?     // Array de CollaboratorCutItem
  
  // Almacenamiento y despacho
  pdfStoragePath   String?   // Ruta de almacenamiento del archivo PDF
  pdfFileHash      String?   // SHA-256 del contenido binario para no-repudio
  emailSentAt      DateTime? // Instante en que se despachó el correo satisfactoriamente
  recipients       String[]  // Correos a los que se envió la notificación
  errorLog         String?   // Detalle de fallo en generación o envío si aplicó

  @@unique([branchId, cutDate])
  @@index([companyId, cutDate])
  @@index([branchId, cutDate])
}
```

Campos a incorporar en el modelo `Branch`:
```prisma
  // En model Branch:
  dailyCutEnabled  Boolean   @default(true)
  dailyCutTime     String    @default("23:59") // Hora local AST para ejecución automática "HH:mm"
  dailyCutEmails   String[]  @default([])      // Lista de destinatarios específicos de la sucursal
  dailyCuts        DailyBranchCut[]
```

### 5.2. Tipado del Desglose de Colaborador (`CollaboratorCutItem`)

```typescript
export interface CollaboratorCutItem {
  employeeId: string;
  code: string;
  cedula: string;
  name: string;
  jobTitle: string | null;
  scheduledShift: {
    start: string; // "08:00"
    end: string;   // "17:00"
    breakMin: number;
  } | null;
  actualPunch: {
    clockIn: string | null;  // "08:04 AST"
    clockOut: string | null; // "17:02 AST"
    minutesLate: number;
  } | null;
  status: "ON_TIME" | "LATE" | "ABSENT" | "JUSTIFIED_LEAVE" | "UNSCHEDULED_WORK";
  regularHours: number;
  overtime35: number;
  overtime100: number;
  nightHours: number;
}
```

---

### 5.3. Endpoint de Activación Automatizada: `POST /api/cron/daily-cut`

Invocado periódicamente (cada hora o a las 23:59 AST) por un orquestador cron externo o Netlify Scheduled Function.

#### Headers Requeridos:
- `Authorization: Bearer <CRON_SECRET>`
- `Content-Type: application/json`

#### Request Body (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CronDailyCutRequest",
  "type": "object",
  "properties": {
    "targetDate": {
      "type": "string",
      "format": "date",
      "description": "Fecha YYYY-MM-DD opcional para forzar reprocesamiento histórico. Si se omite, toma todayInSantoDomingo()."
    },
    "companyId": {
      "type": "string",
      "description": "ID opcional de empresa específica para limitar la corrida."
    },
    "branchId": {
      "type": "string",
      "description": "ID opcional de sucursal específica."
    }
  },
  "additionalProperties": false
}
```

#### Response 200 OK (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CronDailyCutResponse",
  "type": "object",
  "required": ["success", "processed", "results"],
  "properties": {
    "success": { "type": "boolean" },
    "processed": { "type": "integer" },
    "results": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["branchId", "branchName", "cutDate", "status"],
        "properties": {
          "branchId": { "type": "string" },
          "branchName": { "type": "string" },
          "cutDate": { "type": "string" },
          "cutId": { "type": "string" },
          "status": { "type": "string", "enum": ["GENERATED_AND_SENT", "GENERATED_EMAIL_FAILED", "SKIPPED_NOT_ENABLED", "ERROR"] },
          "error": { "type": "string" }
        }
      }
    }
  }
}
```

#### Response 401 Unauthorized (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CronDailyCutUnauthorized",
  "type": "object",
  "required": ["error", "code"],
  "properties": {
    "error": { "type": "string" },
    "code": { "type": "string", "enum": ["UNAUTHORIZED_CRON_SECRET"] }
  }
}
```

---

### 5.4. Contratos de Server Actions

#### 5.4.1. Generación Manual: `generateDailyCutAction`

```typescript
export interface GenerateDailyCutInput {
  branchId: string;
  cutDate: string; // "YYYY-MM-DD"
  forceRecalculate?: boolean;
}

export type GenerateDailyCutResult =
  | { success: true; cutId: string; message: string }
  | { success: false; error: string; code: "INVALID_DATE" | "BRANCH_NOT_FOUND" | "UNAUTHORIZED" | "CALCULATION_FAILED" };
```

#### 5.4.2. Reenvío de Correo: `resendDailyCutEmailAction`

```typescript
export interface ResendDailyCutEmailInput {
  cutId: string;
  customRecipients?: string[];
}

export type ResendDailyCutEmailResult =
  | { success: true; sentTo: string[]; sentAt: string }
  | { success: false; error: string; code: "CUT_NOT_FOUND" | "NO_RECIPIENTS" | "EMAIL_DISPATCH_FAILED" };
```

#### 5.4.3. Descarga / Streaming de PDF: `GET /api/admin/cortes/[id]/pdf`

- **Método**: `GET`
- **Cabeceras de Respuesta**:
  - `Content-Type: application/pdf`
  - `Content-Disposition: inline; filename="Corte-Asistencia-{branchSlug}-{cutDate}.pdf"`
  - `Cache-Control: private, max-age=3600`
- **Seguridad**: Valida sesión activa (`requireRole(...ADMIN_ROLES)`). Comprueba que el usuario pertenezca a la empresa (`s.companyId === cut.companyId`) y, en caso de supervisores, que coincida la sucursal (`s.branchId === cut.branchId`).

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Estricto**:
   - Todo query hacia `DailyBranchCut` incluye obligatoriamente `where: { companyId: s.companyId }`.
   - Se prohíbe admitir `companyId` proveniente del payload de los clientes en Server Actions; se toma exclusivamente de la sesión firmada criptográficamente (`getSession()`).
2. **Protección del Disparador Cron**:
   - El endpoint `/api/cron/daily-cut` valida la cabecera `Authorization: Bearer <CRON_SECRET>` utilizando comparación de cadenas en tiempo constante (`crypto.timingSafeEqual`) para mitigar ataques de temporización (*timing attacks*).
3. **Compuerta de Gobernanza Nivel 3 (Modificación de Cortes Históricos)**:
   - Todo recálculo manual sobre una fecha anterior ya consolidada requiere confirmación con justificación textual en pantalla.
   - La acción emite un registro inmutable en `AuditLog`:
     - `action: "DAILY_CUT_RECALCULATED"`
     - `targetId: cut.id`
     - `details: { reason: input.reason, previousMetrics: {...}, newMetrics: {...} }`
4. **Protección de Datos Personales (Ley 172-13)**:
   - El reporte PDF contiene únicamente datos laborales pertinentes (Cédula truncada `***-****123-4`, nombre, cargo y horas). Queda terminantemente prohibido incluir hashes biométricos, plantillas faciales o enlaces a selfies en el PDF ni en el correo.

---

## 7. Plan de Implementación Desacoplado por Roles

### Asignaciones Atómicas:

#### Tareas Backend y Base de Datos (`backend-dev`):
- [ ] **B1**: Crear la migración Prisma declarativa aditiva `add_daily_branch_cut` incorporando el modelo `DailyBranchCut` y campos de sucursal en `prisma/schema.prisma`.
- [ ] **B2**: Implementar el motor puro de cálculo en `src/lib/daily-cut/engine.ts` reutilizando `rd-time.ts`, `hours.ts` y `worked-time.ts` para reconciliar asistencia, tardanzas y horas trabajadas.
- [ ] **B3**: Implementar el generador de PDF con `pdfkit` en `src/lib/daily-cut/pdf.ts`, con membrete corporativo, métricas Bento y tabla de colaboradores.
- [ ] **B4**: Implementar el despachador de correo con `Resend` en `src/lib/daily-cut/mailer.ts` con plantilla HTML y adjunto.
- [ ] **B5**: Crear los Server Actions en `src/app/admin/cortes/actions.ts` y el endpoint `POST /api/cron/daily-cut`.
- [ ] **B6**: Crear el endpoint autenticado para streaming de PDF en `src/app/api/admin/cortes/[id]/pdf/route.ts`.

#### Tareas Frontend e Interfaz (`frontend-dev`):
- [ ] **F1**: Registrar el módulo `/admin/cortes` en `src/lib/admin/modules.ts` y menú lateral de navegación.
- [ ] **F2**: Diseñar la página `/admin/cortes/page.tsx` con arquitectura Bento Grid (4 tarjetas KPI superiores, filtros de fecha/sucursal y tabla histórica).
- [ ] **F3**: Implementar el componente accesible `CutDetailDrawer` (`src/app/admin/cortes/components/cut-detail-drawer.tsx`) para inspeccionar el desglose individual.
- [ ] **F4**: Implementar el modal de configuración de sucursal (`BranchCutConfigModal`) para gestionar correos receptores y horario de corte.

#### Tareas Calidad y Pruebas (`qa-engineer`):
- [ ] **Q1**: Test unitario del motor `engine.ts` cubriendo casos de colaboradores puntuales, tardanzas con tolerancia, ausencias injustificadas y turnos nocturnos.
- [ ] **Q2**: Test de integración de generación del PDF asegurando que no lance excepciones con nombres largos, caracteres especiales o sucursales vacías.
- [ ] **Q3**: Test del servicio de despacho de correos verificando el manejo de fallos SMTP/Resend sin abortar la transacción de base de datos.
- [ ] **Q4**: Test E2E de permisos multi-tenant: verificar que un supervisor de la Sucursal A no pueda consultar ni disparar cortes de la Sucursal B ni acceder a otra empresa.

#### Tareas Auditoría de Código (`code-reviewer`):
- [ ] **CR1**: Verificar no-regresión de la suite completa de tests de CheckIn (> 1,580 tests verdes).
- [ ] **CR2**: Validar que la migración Prisma sea 100% aditiva, segura para Postgres y compatible con shadow database.
- [ ] **CR3**: Confirmar ausencia total de rutas hardcodeadas y pleno cumplimiento de los contratos tipados.

---

## 8. Riesgos y Consecuencias

### 8.1. Impactos Positivos
- **Cierre Diario Automático**: La gerencia y contabilidad disponen cada mañana del informe consolidado de la noche anterior sin requerir intervención humana.
- **Auditoría Laboral Sólida**: Respaldo fehaciente ante el Ministerio de Trabajo y la TSS en caso de controversias sobre horas extras o inasistencias.
- **Optimización de Nómina**: Detecta anomalías día a día en lugar de acumular discrepancias complejas al cierre quincenal.

### 8.2. Riesgos Identificados y Mitigaciones
- **Riesgo 1**: *Fallo temporal en el proveedor de correo transaccional (Resend / SMTP)*.  
  - *Mitigación*: El PDF y los datos del corte se persisten primero en Postgres; el fallo de envío se almacena en `errorLog` y se habilita un botón visible "Reintentar Envío" en `/admin/cortes`.
- **Riesgo 2**: *Marcajes tardíos sincronizados offline al día siguiente*.  
  - *Mitigación*: Si ingresa un marcaje diferido (`deferred: true`) perteneciente a una fecha con corte cerrado, el sistema marca el corte como "Requiere Recálculo" con una alerta informativa en la UI administrativa.
- **Riesgo 3**: *Límite de tiempo de ejecución (Timeout) en funciones serverless al generar múltiples PDFs*.  
  - *Mitigación*: El cron procesa las sucursales secuencialmente o en lotes pequeños (chunks de 5 sucursales), manteniendo la generación de cada PDF por debajo de 250 ms con `pdfkit`.
