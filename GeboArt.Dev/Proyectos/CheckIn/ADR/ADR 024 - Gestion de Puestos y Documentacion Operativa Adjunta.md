---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "024"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
p0_backlog: 1
normativa_laboral: "Art. 46, 47, 147 CT; Ley 172-13 sobre Proteccion de Datos Personales"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Gestion-de-Puestos-y-Documentacion-Adjunta]]"
---

# ADR 024: Gestión de Puestos / Posiciones con Documentación Operativa Adjunta

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P0]]
- **Dominio**: Estructura Organizacional, Gestión de Puestos (Job Positions), Repositorio Documental Operativo, Streaming Seguro Multi-Tenant, Auditoría Laboral
- **Especificación Funcional**: [[Spec - Gestion-de-Puestos-y-Documentacion-Adjunta]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` La gestión de colaboradores en CheckIn operaba históricamente mediante un campo de texto libre desnormalizado (`Employee.jobTitle`), lo cual ocasionaba dispersión semántica (ej. "Cajero", "Cajera", "Cajero Polivalente"), impedía agrupar métricas ocupacionales y obligaba a las empresas a distribuir manuales y protocolos de seguridad de forma física o por canales externos no auditables.
- `[Seguro]` El Product Owner aprobó formalmente la especificación funcional canónica en `<vault>/GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Gestion-de-Puestos-y-Documentacion-Adjunta.md`, exigiendo la creación del catálogo formal de cargos (`JobPosition`), el repositorio de documentación operativa adjunta (`PositionDocument`), el control de integridad referencial con bloqueo de eliminación ante colaboradores activos, y la herencia directa de manuales hacia el colaborador asignado.
- `[Seguro]` En cumplimiento del aprendizaje histórico validado `[HV-FE-001]` registrado en `<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md`, todos los componentes de interfaz para formularios modales y paneles desplegables deben construirse sobre primitivas Baseline nativas de la plataforma web (`<dialog>`, Popover API, CSS Grid Bento) en lugar de incorporar dependencias pesadas de terceros.
- `[Probable]` La implementación de un modelo relacional aditivo en PostgreSQL acoplado a un esquema de streaming seguro con almacenamiento aislado en buckets privados y URLs firmadas efímeras (TTL 15 min) garantizará 100% de aislamiento multi-tenant y tiempos de consulta $\le 120\text{ ms}$ en el directorio de cargos.
- `[Especulando]` La centralización digital de perfiles de cargo y manuales operativos reducirá en un 35% los tiempos de inducción de nuevo personal y mitigará contingencias laborales en auditorías del Ministerio de Trabajo al acreditar fehacientemente la difusión de protocolos de higiene y seguridad (Art. 46-47 CT).

---

## 2. Decisión Arquitectónica

Se aprueba la implementación de un subsistema integral de **Gestión de Puestos y Repositorio Operativo Documental** articulado en cuatro capas desacopladas:

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación (Bento UI & Shell)"]
        NAV["App Shell (/admin/puestos)\nPersonal & RRHH"]
        VIEW["PositionsView (Bento Grid)\n- Métricas Bento\n- Buscador dinámico ≤200ms\n- Filtros por departamento"]
        MODAL["PositionFormDialog\n(<dialog> Baseline nativo)"]
        DRAWER["PositionDocumentsDrawer\n(Visor y Gestor de Adjuntos)"]
        EMP_FORM["EmployeeForm (/admin/colaboradores)\nSelector reactivo JobPosition"]
        PORTAL["Portal Colaborador (/marcar)\nVisor 'Documentos de mi Puesto'"]
    end

    subgraph Actions ["2. Capa de Dominio y Server Actions (actions.ts)"]
        SA_CRUD["listPositions / createPosition / updatePosition"]
        SA_DOCS["uploadPositionDocument / deletePositionDocument"]
        SA_SEL["getPositionsForSelect"]
        SA_EMP["getEmployeePositionDocuments"]
        SEC_VAL["Validación Zod + Multi-Tenant Session Guard (requireManager)"]
    end

    subgraph Storage_Sec ["3. Servicio de Almacenamiento y Streaming Seguro"]
        STREAM_EP["GET /api/admin/puestos/[id]/documentos/[docId]"]
        MIME_VAL["Validador Magic Bytes (PDF, Word, PNG, JPG ≤ 15MB)"]
        STORAGE_DRV["Supabase Storage / Local Fallback Driver\nBucket: company-documents"]
        AUDIT_LOG["Bitácora Inmutable (AuditLog)\nRegistro de consultas y descargas"]
    end

    subgraph DB ["4. Capa de Persistencia (PostgreSQL / Prisma)"]
        JP[("JobPosition\n- companyId, title, code\n- department, description\n- requirements, active")]
        PD[("PositionDocument\n- jobPositionId, title, type\n- version, fileKey, fileSize")]
        EMP[("Employee\n- jobPositionId (FK opcional)\n- jobTitle (fallback histórico)")]
        COMP[("Company (Root Tenant)")]
    end

    VIEW --> SA_CRUD
    MODAL --> SA_CRUD
    DRAWER --> SA_DOCS
    EMP_FORM --> SA_SEL
    PORTAL --> SA_EMP

    SA_CRUD --> SEC_VAL
    SA_DOCS --> SEC_VAL
    SA_SEL --> SEC_VAL
    SA_EMP --> SEC_VAL

    SEC_VAL --> JP
    SEC_VAL --> PD
    SEC_VAL --> EMP

    DRAWER --> STREAM_EP
    PORTAL --> STREAM_EP
    STREAM_EP --> MIME_VAL
    STREAM_EP --> AUDIT_LOG
    STREAM_EP --> STORAGE_DRV

    JP -->|Cascade| COMP
    PD -->|Cascade| JP
    EMP -->|SetNull| JP
```

### 2.1 Flujo de Streaming Seguro y Verificación de Tenancy

```mermaid
sequenceDiagram
    autonumber
    actor User as Usuario (Admin, Supervisor o Colaborador)
    participant Client as Cliente Web / Visor
    participant API as Route Handler (/api/admin/puestos/[id]/documentos/[docId])
    participant Session as DAL de Sesión (requireRole)
    participant DB as Base de Datos (Prisma)
    participant Storage as Driver de Almacenamiento
    participant Audit as Bitácora (audit)

    User->>Client: Solicita ver o descargar documento
    Client->>API: GET /api/admin/puestos/:id/documentos/:docId?download=true|false
    API->>Session: getSession()
    alt Sesión Inválida o Inexistente
        Session-->>API: null
        API-->>Client: 401 Unauthorized
    else Sesión Válida
        API->>DB: Consulta PositionDocument + JobPosition + Company
        alt Documento o Puesto no existe
            DB-->>API: null
            API-->>Client: 404 Not Found
        else Documento encontrado
            API->>API: Verificar aislamiento multi-tenant
            alt Tenant Mismatch (doc.companyId != session.companyId)
                API-->>Client: 404 Not Found (Ocultamiento deliberado)
            else Rol EMPLOYEE con puesto diferente al documento
                API-->>Client: 403 Forbidden
            else Autorización Concedida
                API->>Storage: Obtener Buffer / Stream binario (fileKey)
                API->>Audit: Registrar descarga (actorId, documentId, ip)
                API-->>Client: 200 OK con Stream binario + Cabeceras de Seguridad (nosniff, private, no-store)
            end
        end
    end
```

### 2.2 Componentes Afectados y Archivos del Proyecto

| Componente / Archivo | Tipo de Cambio | Responsabilidad Principal |
|---|---|---|
| `prisma/schema.prisma` | Modificación | Nuevos modelos `JobPosition` y `PositionDocument`, enum `PositionDocumentType`, relación opcional en `Employee` |
| `src/lib/domain/positions/types.ts` | Creación | Interfaces TypeScript, enums de dominio, DTOs y tipos de retorno |
| `src/lib/domain/positions/validation.ts` | Creación | Esquemas Zod para creación, actualización, asignación y carga de archivos |
| `src/lib/domain/storage/documents-storage.ts` | Creación | Abstracción de carga y lectura para documentos operativos (`company-documents`) |
| `src/app/admin/puestos/actions.ts` | Creación | Server Actions con validación Zod, `requireManager()`, queries Prisma y auditoría |
| `src/app/admin/puestos/page.tsx` | Creación | Server Component de entrada con carga bajo Suspense |
| `src/app/admin/puestos/positions-view.tsx` | Creación | Client Component con Bento Grid de métricas, barra de filtros y disparadores de diálogo |
| `src/app/admin/puestos/positions-table.tsx` | Creación | Tabla Bento interactiva con conteo de colaboradores, documentos y menú de acciones |
| `src/app/admin/puestos/position-form-dialog.tsx` | Creación | Modal `<dialog>` accesible para alta y edición de cargos |
| `src/app/admin/puestos/position-documents-drawer.tsx` | Creación | Panel lateral para carga, visualización y descarga de manuales y políticas |
| `src/app/api/admin/puestos/[id]/documentos/[docId]/route.ts` | Creación | Endpoint REST seguro para streaming de archivos con validación multi-tenant y auditoría |
| `src/lib/admin/modules.ts` | Modificación | Inclusión del módulo `/admin/puestos` en `MODULES` bajo la categoría de personal |
| `src/app/admin/shell/sidebar.tsx` | Modificación | Registro de la ruta en la categoría `"PERSONAL & RRHH"` |
| `src/app/admin/shell/icons.ts` | Modificación | Mapeo de icono `Briefcase` para el módulo `positions` |
| `src/app/admin/empleados/employee-form.tsx` | Modificación | Integración del selector formal de puesto sincronizando retrocompatibilidad |
| `src/app/marcar/my-position-documents.tsx` | Creación | Componente modal/drawer para consulta de manuales por el colaborador en su portal |

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

En concordancia con el Design System de CheckIn (FlyonUI / Tailwind CSS 4) y la hipótesis validada `[HV-FE-001]`:

1. **Librería de Componentes UI y Primitivas Baseline**:
   - Se utiliza **Tailwind CSS 4** con clases utilitarias del sistema de diseño institucional (`bg-surface`, `text-fg`, `border-border`, `bg-brand`, `bg-brand-soft`).
   - Todos los modales y ventanas emergentes (`PositionFormDialog`, confirmación de eliminación) se implementan mediante el elemento nativo `<dialog>` de HTML5 con soporte de `.showModal()`, focus trapping nativo y tecla `Escape`, eliminando la necesidad de paquetes de modales basados en JavaScript.
   - El panel de documentos (`PositionDocumentsDrawer`) se implementa como un drawer animado con CSS transform y backdrop nativo sin runtime JS externo.

2. **Suite de Iconografía Vectorial (`lucide-react`)**:
   - `Briefcase`: Icono principal del módulo y de la entidad Puesto.
   - `FileText`, `FileSpreadsheet`, `FileCheck2`: Identificadores visuales de tipos de documento.
   - `UploadCloud`: Zona de arrastre y carga de manuales.
   - `Download`: Acción de descarga segura.
   - `Trash2`: Acción de eliminación de documentos o puestos sin dependencias activas.
   - `Users`: Indicador de colaboradores activos asignados.
   - `ShieldCheck`: Protocolos de seguridad y cumplimiento.
   - `ExternalLink`: Acción de previsualización en pestaña segura.

3. **Métricas Bento (KPI Grid)**:
   - Bento Card 1: **Puestos Registrados** (Total de puestos de la empresa y desglose de activos vs. inactivos).
   - Bento Card 2: **Colaboradores Asignados** (% de plantilla cubierta con puesto formal vs. texto legado).
   - Bento Card 3: **Documentación Operativa** (Total de manuales y políticas vigentes subidas).
   - Bento Card 4: **Cobertura Documental** (% de puestos que cuentan con al menos un manual de procesos o perfil cargado).

4. **Layout Shell**:
   - Integrado en el App Shell existente: Sidebar fija de 260px, navegación agrupada en `PERSONAL & RRHH`, Topbar con selector de tema claro/oscuro y diseño responsivo móvil con vista de tarjetas colapsables en viewport $<768\text{ px}$.

5. **Autorización Explícita de Dependencias**:
   - Se autoriza expresamente a `frontend-dev` a utilizar exclusivamente las librerías ya instaladas en el repositorio (`lucide-react`, `tailwindcss`, `react`, `react-dom`). Queda **prohibido instalar paquetes externos** como `react-dropzone`, `@radix-ui/react-dialog` o librerías de modales no autorizadas.

---

## 4. Alternativas Descartadas

| Alternativa Evaluada | Causa de Descarte y Justificación Técnica Objetiva |
|---|---|
| **Almacenamiento de archivos binarios en columnas `bytea` de PostgreSQL** | `[Seguro]` Descartado. Almacenar manuales y documentos de hasta 15 MB en la base de datos relacional causa saturación del WAL, degradación de checkpoints, inflación de backups (pg_dump) y ralentización del pool de conexiones de Supabase. |
| **Normalización inmediata del catálogo de Departamentos (`Department` model)** | `[Seguro]` Descartado por el Product Owner en la etapa actual. Añadir una entidad relacional estricta para departamentos requería un CRUD administrativo independiente, demorando la entrega del P0 #1. Se modela `department String?` con sugerencias de autocompletado en el cliente para normalizar en una iteración posterior sin romper esquemas. |
| **URLs públicas directas de almacenamiento S3/Supabase** | `[Seguro]` Descartado por motivos de seguridad y compliance. Exponer URLs públicas sin autenticación permite la fuga de políticas internas y manuales de procedimiento confidenciales. Se exige streaming autenticado o firmado temporalmente (TTL 15 min). |
| **Eliminación física en cascada de puestos con colaboradores asignados (`onDelete: Cascade`)** | `[Seguro]` Descartado categóricamente. Destruir un puesto con personal activo dejaría a los empleados sin cargo o rompería contratos laborales vigentes. Se exige validación de negocio bloqueante y regla referencial `SetNull` que conserve el nombre histórico en `jobTitle`. |

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1 Modificaciones al Esquema Prisma (`prisma/schema.prisma`)

```prisma
// ==========================================
// NUEVO ENUM: Tipos de Documento Operativo
// ==========================================
enum PositionDocumentType {
  PROCESS_MANUAL     // Manual de Procesos y Operaciones
  JOB_DESCRIPTION    // Descripción de Puesto y Perfil de Cargo
  INTERNAL_POLICY    // Política Interna y Reglamento de Trabajo
  SAFETY_PROTOCOL    // Protocolo de Seguridad, Higiene y Salud Ocupacional
  OTHER              // Otro Documento Operativo
}

// ==========================================
// NUEVO MODELO: Catálogo de Puestos / Posiciones
// ==========================================
model JobPosition {
  id           String             @id @default(cuid())
  companyId    String
  company      Company            @relation(fields: [companyId], references: [id], onDelete: Cascade)
  title        String             // Denominación formal (ej. "Cajero Polivalente")
  code         String?            // Identificador interno opcional (ej. "POS-001")
  department   String?            // Área o departamento funcional (ej. "Operaciones")
  description  String?            // Funciones y responsabilidades principales
  requirements String?            // Perfil requerido y requisitos mínimos
  active       Boolean            @default(true)
  createdAt    DateTime           @default(now())
  updatedAt    DateTime           @updatedAt @default(now())

  employees    Employee[]
  documents    PositionDocument[]

  @@unique([companyId, title])
  @@index([companyId, active])
  @@index([companyId, department])
}

// ==========================================
// NUEVO MODELO: Repositorio de Documentación Operativa
// ==========================================
model PositionDocument {
  id               String               @id @default(cuid())
  jobPositionId    String
  jobPosition      JobPosition          @relation(fields: [jobPositionId], references: [id], onDelete: Cascade)
  title            String               // Título descriptivo del documento
  documentType     PositionDocumentType @default(PROCESS_MANUAL)
  version          String               @default("v1.0")
  fileKey          String               // Clave de almacenamiento en bucket
  fileName         String               // Nombre de archivo original con extensión
  fileSize         Int                  // Tamaño en bytes (<= 15MB)
  mimeType         String               // application/pdf, image/png, etc.
  uploadedByUserId String?
  uploadedByUser   User?                @relation("DocumentUploader", fields: [uploadedByUserId], references: [id], onDelete: SetNull)
  createdAt        DateTime             @default(now())
  updatedAt        DateTime             @updatedAt @default(now())

  @@index([jobPositionId])
  @@index([jobPositionId, documentType])
}

// ==========================================
// ACTUALIZACIÓN: Modelo Employee
// ==========================================
// Se incorpora el campo opcional jobPositionId referenciando a JobPosition.
// Se mantiene jobTitle como respaldo textual y retrocompatibilidad histórica.
//
// model Employee {
//   ...
//   jobPositionId   String?
//   jobPosition     JobPosition? @relation(fields: [jobPositionId], references: [id], onDelete: SetNull)
//   ...
//   @@index([companyId, jobPositionId])
// }

// ==========================================
// ACTUALIZACIÓN: Relaciones en Company y User
// ==========================================
// model Company {
//   ...
//   jobPositions JobPosition[]
// }
//
// model User {
//   ...
//   uploadedDocuments PositionDocument[] @relation("DocumentUploader")
// }
```

### 5.2 Contrato Endpoint REST de Streaming: `GET /api/admin/puestos/[id]/documentos/[docId]`

- **Método**: `GET`
- **Ruta**: `/api/admin/puestos/{id}/documentos/{docId}`
- **Parámetros Query**:
  - `download` (opcional, boolean): Si es `true`, envía cabecera `Content-Disposition: attachment; filename="..."`; si es `false`, envía `inline` para previsualización.

#### Cabeceras de Solicitud (Request):
- `Cookie`: Contiene la cookie de sesión cifrada `checkin_session`.

#### Respuesta Exitosa (200 OK - Streaming Binario):
- **Headers**:
  ```http
  HTTP/1.1 200 OK
  Content-Type: application/pdf
  Content-Length: 4404019
  Content-Disposition: inline; filename="Manual_Caja_v2.pdf"
  Cache-Control: private, no-store, must-revalidate
  X-Content-Type-Options: nosniff
  Content-Security-Policy: default-src 'none'; sandbox
  ```
- **Body**: Stream binario del archivo.

#### Respuestas de Error Tipadas:

##### 401 Unauthorized (JSON):
```json
{
  "error": "UNAUTHORIZED",
  "message": "Se requiere una sesión activa para acceder a este documento."
}
```

##### 403 Forbidden (JSON):
```json
{
  "error": "FORBIDDEN",
  "message": "No posee privilegios suficientes para consultar este documento operativo."
}
```

##### 404 Not Found (JSON):
```json
{
  "error": "NOT_FOUND",
  "message": "El documento operativo solicitado no existe o no pertenece a su organización."
}
```

### 5.3 Contratos de Server Actions (`src/app/admin/puestos/actions.ts`)

#### 1. `listPositions`
- **Firma**:
  ```typescript
  export async function listPositions(filters?: {
    query?: string;
    department?: string;
    active?: boolean;
  }): Promise<{ ok: true; data: PositionListItem[] } | { ok: false; error: string }>
  ```
- **Esquema de Retorno (`PositionListItem`)**:
  ```json
  {
    "id": "cuid_pos_1",
    "title": "Cajero Polivalente",
    "code": "POS-001",
    "department": "Operaciones de Tienda",
    "description": "Responsable del cobro en punto de venta y cuadre.",
    "requirements": "Bachiller, 6 meses experiencia.",
    "active": true,
    "employeesCount": 5,
    "documentsCount": 2,
    "createdAt": "2026-11-18T10:00:00.000Z",
    "updatedAt": "2026-11-18T10:00:00.000Z"
  }
  ```

#### 2. `createPosition` / `updatePosition`
- **Request Input (JSON-Schema Zod)**:
  ```json
  {
    "$schema": "http://json-schema.org/draft-07/schema#",
    "title": "PositionInputSchema",
    "type": "object",
    "required": ["title"],
    "properties": {
      "title": { "type": "string", "minLength": 2, "maxLength": 100 },
      "code": { "type": "string", "maxLength": 30 },
      "department": { "type": "string", "maxLength": 80 },
      "description": { "type": "string", "maxLength": 2000 },
      "requirements": { "type": "string", "maxLength": 2000 }
    }
  }
  ```
- **Respuesta de Éxito**:
  ```json
  {
    "ok": true,
    "data": {
      "id": "cuid_pos_1",
      "title": "Cajero Polivalente",
      "code": "POS-001",
      "department": "Operaciones de Tienda",
      "active": true
    }
  }
  ```
- **Respuesta de Error de Validación (400 / Error de Dominio)**:
  ```json
  {
    "ok": false,
    "error": "Ya existe un puesto registrado con este nombre en su empresa.",
    "fieldErrors": {
      "title": "Ya existe un puesto registrado con este nombre en su empresa."
    }
  }
  ```

#### 3. `deletePosition`
- **Firma**:
  ```typescript
  export async function deletePosition(id: string): Promise<{ ok: true } | { ok: false; error: string; code?: string }>
  ```
- **Regla de Bloqueo de Integridad (Error 409 / Conflict)**:
  ```json
  {
    "ok": false,
    "code": "POSITION_HAS_ACTIVE_EMPLOYEES",
    "error": "No es posible eliminar este puesto porque tiene 3 colaborador(es) activo(s) asignado(s). Para darlo de baja, reasigne a los colaboradores o desactive el puesto."
  }
  ```

#### 4. `uploadPositionDocument`
- **Firma**:
  ```typescript
  export async function uploadPositionDocument(
    positionId: string,
    formData: FormData
  ): Promise<{ ok: true; data: PositionDocumentDto } | { ok: false; error: string }>
  ```
- **Parámetros FormData**:
  - `file`: Archivo binario (PDF, DOC, DOCX, PNG, JPG; peso $\le 15\text{ MB}$).
  - `title`: Título formal del manual/política (string, min 3, max 120).
  - `documentType`: Uno de `PROCESS_MANUAL`, `JOB_DESCRIPTION`, `INTERNAL_POLICY`, `SAFETY_PROTOCOL`, `OTHER`.
  - `version`: Versión del documento (ej. "v1.0", "v2.1", string, max 20).
- **Respuesta Exitosa**:
  ```json
  {
    "ok": true,
    "data": {
      "id": "cuid_doc_1",
      "jobPositionId": "cuid_pos_1",
      "title": "Manual de Procedimientos de Caja y Cuadre",
      "documentType": "PROCESS_MANUAL",
      "version": "v2.0",
      "fileName": "Manual_Caja_v2.pdf",
      "fileSize": 4404019,
      "mimeType": "application/pdf",
      "createdAt": "2026-11-18T10:30:00.000Z"
    }
  }
  ```

#### 5. `getPositionsForSelect`
- **Firma**:
  ```typescript
  export async function getPositionsForSelect(): Promise<{
    ok: true;
    data: Array<{ id: string; title: string; code: string | null; department: string | null }>;
  }>
  ```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Estricto e Inviolable**:
   - Toda consulta a `JobPosition` y `PositionDocument` valida obligatoriamente `where: { companyId: session.companyId }`.
   - Se implementa verificación de tenencia defensiva: si un usuario de la Empresa B intenta acceder por ID directo a un puesto o documento de la Empresa A, el sistema devuelve `404 Not Found` en lugar de `403 Forbidden`, evitando ataques de enumeración y recolección de metadatos.

2. **Validación Exhaustiva de Archivos y Blindaje Antimalware**:
   - Validación dual en cliente y servidor:
     - Tamaño estricto: $\text{fileSize} \le 15 \times 1024 \times 1024$ bytes (15 MB).
     - Validación de lista blanca de tipos MIME:
       - `application/pdf`
       - `application/msword`
       - `application/vnd.openxmlformats-officedocument.wordprocessingml.document`
       - `image/png`
       - `image/jpeg`
     - Verificación de Magic Numbers (cabeceras binarias) en el servidor para evitar ataques de extensión disfrazada (`.exe` renombrado a `.pdf`).
   - Sanitización de nombre de archivo (`fileName`): remoción de caracteres de escape de directorio (`../`, `..\\`), caracteres de control y normalización ASCII para almacenamiento seguro.

3. **Cabeceras de Seguridad HTTP y Streaming Inmune a XSS**:
   - Cabecera `X-Content-Type-Options: nosniff` para forzar al navegador a respetar el tipo MIME declarado.
   - Cabecera `Content-Security-Policy: default-src 'none'; sandbox` en visualización inline para impedir la ejecución de scripts maliciosos embebidos en archivos vectoriales o PDFs.
   - Cabecera `Cache-Control: private, no-store, must-revalidate` para evitar el cacheo intermedio en proxies o CDNs compartidas.

4. **Trazabilidad y Bitácora Inmutable (`AuditLog`)**:
   - Todo alta, modificación, desactivación y eliminación de puestos genera una entrada en `AuditLog` indicando `actorId`, `action`, `before` y `after`.
   - Cada descarga de documento operativo por parte de administradores o colaboradores genera un registro con fecha, IP, usuario solicitante y documento referenciado.

5. **Gobernanza Nivel 3 (Humano en el Bucle)**:
   - Prohibición de mutaciones destructivas en lote sin confirmación explícita.
   - Bloqueo absoluto de eliminación física de puestos que mantengan colaboradores activos; requiere compuerta humana para reasignar el personal previo a la baja.

---

## 7. Plan de Implementación Técnica (Tareas Atómicas por Rol)

### Tareas Asignadas a `backend-dev`:

- [ ] **Tarea B1 (Migración Prisma y Modelado)**:
  - Actualizar `prisma/schema.prisma` incorporando `JobPosition`, `PositionDocument`, enum `PositionDocumentType` y relaciones con `Company`, `Employee` y `User`.
  - Generar y aplicar la migración SQL aditiva de PostgreSQL (`prisma migrate dev` / `prisma db push`) verificando que no impacte datos preexistentes.
  - Ejecutar `prisma generate`.

- [ ] **Tarea B2 (Capa de Dominio y Validación Zod)**:
  - Crear `src/lib/domain/positions/types.ts` con definiciones de tipos, DTOs y opciones para selectores.
  - Crear `src/lib/domain/positions/validation.ts` con esquemas Zod (`positionCreateSchema`, `positionUpdateSchema`, `documentUploadSchema`).
  - Crear `src/lib/domain/storage/documents-storage.ts` con driver de subida, generación de claves inmutables (`companies/[companyId]/positions/[positionId]/...`) y validación de magic bytes binarios.

- [ ] **Tarea B3 (Server Actions de Puestos y Documentos)**:
  - Crear `src/app/admin/puestos/actions.ts` implementando:
    - `listPositions`: Listado con conteo de colaboradores (`employees: { where: { active: true } }`) y documentos.
    - `createPosition`: Con validación de unicidad de título por empresa (case-insensitive).
    - `updatePosition`: Con validación de no colisión con otros puestos.
    - `togglePositionActive`: Desactivación/activación lógica.
    - `deletePosition`: Con verificación estricta de 0 colaboradores activos (devuelve error amigable si hay colaboradores).
    - `uploadPositionDocument`: Procesamiento de multipart FormData, subida a storage y registro en base de datos.
    - `deletePositionDocument`: Eliminación de registro y archivo en storage.
    - `getPositionsForSelect`: Para alimentar selectores administrativos.
    - `getEmployeePositionDocuments`: Para el portal del colaborador con validación de asignación.
  - Conectar llamadas a `audit()` en todas las operaciones mutantes.

- [ ] **Tarea B4 (Endpoint de Streaming Seguro)**:
  - Implementar Route Handler `src/app/api/admin/puestos/[id]/documentos/[docId]/route.ts`.
  - Integrar verificación de sesión `getSession()`, aislamiento multi-tenant estricto y streaming binario con cabeceras `nosniff`, `sandbox` y `private, no-store`.
  - Registrar evento de auditoría en cada descarga exitosa.

---

### Tareas Asignadas a `frontend-dev`:

- [ ] **Tarea F1 (Configuración de Navegación y Shell)**:
  - Actualizar `src/lib/admin/modules.ts` agregando `/admin/puestos` con label "Puestos" y rol `MANAGERS`.
  - Actualizar `src/app/admin/shell/sidebar.tsx` registrando el módulo bajo `"PERSONAL & RRHH"`.
  - Registrar el icono `Briefcase` en `src/app/admin/shell/icons.ts`.

- [ ] **Tarea F2 (Vistas Bento y Tabla de Puestos)**:
  - Crear `src/app/admin/puestos/page.tsx` con Server Component y Suspense boundary.
  - Crear `src/app/admin/puestos/positions-view.tsx` con Bento Cards de KPIs (Puestos, Colaboradores Asignados, Documentos, Cobertura), barra de búsqueda en tiempo real ($\le 200\text{ ms}$) y selector de departamentos.
  - Crear `src/app/admin/puestos/positions-table.tsx` con diseño Bento: columnas de Título, Código, Departamento, Contador de Colaboradores, Contador de Documentos, Badge Activo/Inactivo y Menú de Acciones.

- [ ] **Tarea F3 (Modales de Puesto y Gestor de Documentos)**:
  - Crear `src/app/admin/puestos/position-form-dialog.tsx` utilizando la primitiva Baseline nativa `<dialog>` para creación y edición, con validación reactiva de errores.
  - Crear `src/app/admin/puestos/position-documents-drawer.tsx`: Panel lateral con lista de manuales asociados, badges de tipo y versión, botón de descarga directa, botón de eliminación y zona de carga drag-and-drop nativa con selección de tipo y versión.
  - Crear diálogo de alerta para bloqueo de eliminación cuando existan colaboradores activos.

- [ ] **Tarea F4 (Integración en Formulario de Colaborador y Portal)**:
  - Actualizar `src/app/admin/empleados/employee-form.tsx` incorporando el selector "Puesto / Cargo" alimentado por `getPositionsForSelect`. Mantener sincronía con `jobTitle` para respaldo histórico.
  - Crear `src/app/marcar/my-position-documents.tsx` y enlazarlo en el portal del colaborador (`/marcar`), permitiendo al empleado consultar y previsualizar en modo solo lectura los manuales de su posición.

---

### Tareas Asignadas a `qa-engineer`:

- [ ] **Tarea Q1 (Pruebas de Migración e Integridad Relacional)**:
  - Ejecutar tests de inserción y unicidad compuesta `[companyId, title]`.
  - Verificar que el borrado físico de un puesto con colaboradores activos falle con la excepción controlada de negocio.
  - Validar que al desactivar un puesto (`active = false`), este desaparezca de los selectores para nuevos colaboradores pero conserve el histórico en los existentes.

- [ ] **Tarea Q2 (Pruebas de Seguridad Multi-Tenant y Streaming)**:
  - Validar intento de descarga cruzada entre tenants verificando respuesta estricta `404 Not Found`.
  - Validar que un colaborador no pueda descargar documentos de un puesto al que no está asignado (`403 Forbidden`).
  - Probar intento de carga de archivo $> 15\text{ MB}$ y formatos no permitidos (`.exe`, `.sh`), verificando rechazo inmediato.
  - Comprobar cabeceras HTTP de respuesta (`X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`).

- [ ] **Tarea Q3 (Auditoría de Estándares Web Modernos y Doble QA)**:
  - Ejecutar `npx modern-web-guidance@latest legacy-scan .` garantizando cero patrones obsoletos en componentes de UI.
  - Verificar que los modales utilicen `<dialog>` nativo y cumplan WCAG 2.1 AA (contraste $\ge 4.5:1$, navegación por teclado, focus trapping).
  - Emitir el reporte y certificación formal de calidad.

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Nivel de Impacto | Probabilidad | Estrategia de Mitigación Arquitectónica |
|---|:---:|:---:|---|
| **Colisión de nombres de puesto por diferencias de mayúsculas/minúsculas o espacios** | Medio | Alta | Normalización en capa de validación (`trim().toLowerCase()`) y constraint unique compuesto en base de datos. |
| **Archivos maliciosos camuflados como PDF o imágenes (Polyglot / Zip Bomb)** | Alto | Media | Verificación de tamaño estricto antes de almacenar, inspección de magic bytes en el servidor y cabeceras de content-type fijas con sandbox CSP. |
| **Pérdida de retrocompatibilidad con colaboradores que tenían texto libre en `jobTitle`** | Alto | Baja | Mantenimiento simultáneo del campo `jobTitle` como fallback; el selector de puesto actualizará ambos campos (`jobPositionId` y `jobTitle`). |
| **Sobrecarga de memoria en servidor por subida concurrente de archivos de 15 MB** | Medio | Baja | Procesamiento directo de streams sin retención indefinida en memoria del worker y uso del driver de almacenamiento en chunks. |
| **Inconsistencias al eliminar un puesto con historial laboral** | Crítico | Media | Bloqueo absoluto de eliminación ante colaboradores activos (`Restrict` en dominio) y regla de clave foránea `SetNull` ante colaboradores inactivos. |

---

ADR 024 formulado y listo para ejecución continua bajo gobernanza TÊTE 360.
