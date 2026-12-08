---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "031"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
p1_backlog: 1
normativa_laboral: "Art. 159 del Codigo de Trabajo de la Republica Dominicana (Ley 16-92); Art. 27 del Reglamento de Aplicacion 258-93; Arts. 147, 148, 149, 150, 155, 157, 675 y 679 del Codigo de Trabajo"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Cartel-Oficial-Horario-Sucursal-Art159]]"
---

# ADR 031: Cartel Oficial de Horario de Trabajo en Sucursal (Art. 159 del Código de Trabajo y Art. 27 del Reglamento 258-93)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P1]]
- **Dominio**: Cumplimiento Laboral Dominicano, Derecho Colectivo e Inspección del Trabajo, Ministerio de Trabajo RD (DGT), Generación Vectorial PDF de Doble Ejemplar (PDFKit), Hash SHA-256 de Integridad, Primitivas Baseline Web (`<dialog>`)
- **Especificación Funcional**: [[Spec - Cartel-Oficial-Horario-Sucursal-Art159]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Artículo 159 del Código de Trabajo de la República Dominicana (Ley 16-92) impone como deber patronal irrenunciable que en cada establecimiento físico donde se presten servicios laborales debe fijarse permanentemente en lugar visible un cartel comprensivo de los horarios de trabajo en vigor, el cual debe individualizar:
  1. Horas de inicio y término de la jornada de cada trabajador o cuadrilla de trabajo.
  2. Períodos de descanso intermedio dentro de la jornada diaria (Art. 157 CT).
  3. Días de descanso semanal continuo e ininterrumpido (mínimo legal de 36 horas continuas, Art. 155 CT).
- `[Seguro]` El Artículo 27 del Reglamento de Aplicación No. 258-93 del Código de Trabajo establece formalmente que el cartel de horario debe redactarse en dos (2) ejemplares oficiales:
  - **Ejemplar No. 1 (Original)**: Destinado a ser fijado en lugar público, visible y de fácil acceso del centro de trabajo para conocimiento de los colaboradores e inspección de los Oficiales del Trabajo.
  - **Ejemplar No. 2 (Duplicado)**: Destinado a ser depositado formalmente ante la Dirección General de Trabajo (DGT) o la Representación Local de Trabajo correspondiente, a los fines de su visado, registro ministerial y sellado de ley.
- `[Seguro]` La omisión de fijación física del cartel en la sucursal o su falta de depósito en el Ministerio de Trabajo constituye una infracción patronal tipificada en los Artículos 675 y 679 del Código de Trabajo, sancionada por los Tribunales de Trabajo con multas de uno (1) a tres (3) salarios mínimos del sector por cada sucursal infractora, además de despojar a la empresa de una presunción documental formal oponible frente a reclamos litigiosos de horas extras.
- `[Seguro]` En la base de datos de CheckIn, la relación entre sucursales (`Branch`), empresas (`Company`), plantillas de turnos (`ShiftTemplate`), asignaciones de turnos (`ShiftAssignment` / `PublishedShift`), colaboradores vinculados (`Employee`) y puestos (`JobPosition`) contiene los datos de horarios (`startTime`, `endTime`, `breakMin`, `weekdays`), nombres, cédulas y cargos necesarios para confeccionar el cartel de manera determinista y automatizada.
- `[Probable]` La entidad `Branch` en el esquema actual de Prisma carece de un atributo textual explícito `address` (posee latitud, longitud y radio de geocerca). Dado que la dirección física exacta del establecimiento es un campo legalmente imperativo en el cartel ministerial según el Art. 27 del Reglamento 258-93, la arquitectura debe incorporar una cascada de resolución con fallback a `Company.address` y un mecanismo de sobreescritura/confirmación interactiva previa en el modal (`branchAddressOverride`).
- `[Probable]` La determinación del tipo de jornada dominicana puede resolverse de forma matemática a partir de las horas de inicio y fin registradas en la plantilla de turnos:
  - **Jornada Diurna (Art. 148 CT)**: Período entre las 07:00 y las 21:00 horas. Límite: 8 horas/día y 44 horas/semana.
  - **Jornada Nocturna (Art. 148 CT)**: Período entre las 21:00 y las 07:00 horas. Límite: 8 horas/día y 44 horas/semana con recargo legal obligatorio del 15%.
  - **Jornada Mixta (Art. 149 CT)**: Aquella que comprende horas diurnas y nocturnas, con menos de 3 horas nocturnas (si son 3 o más horas nocturnas, la jornada completa se reputa legalmente nocturna). Límite: 10 horas/día y 44 horas/semana ordinarias.
- `[Especulando]` Centralizar la generación del Cartel Oficial de Horario tanto en el catálogo de sucursales (`/admin/sucursales`) como en la gestión de turnos (`/admin/turnos`) mediante un modal interactivo accesible y streaming en memoria del PDF de doble ejemplar reducirá a 0 las actas de infracción ministerial de los clientes de CheckIn por concepto del Art. 159 CT.

---

## 2. Decisión Arquitectónica

Se aprueba el diseño y construcción del subsistema técnico para la emisión del **Cartel Oficial de Horario de Trabajo en Sucursal (Art. 159 CT y Art. 27 Regl. 258-93)**. La arquitectura se desacopla en cuatro capas:

1. **Capa de Dominio Puro DGT (`src/lib/domain/dgt/`)**:
   - `schedule-poster-types.ts`: Definición exhaustiva de contratos e interfaces para los datos del cartel (`SchedulePosterData`), matriz de turnos (`ShiftScheduleItem`), colaboradores asignados (`CollaboratorSummaryItem`), configuración de sucursal y alertas preventivas.
   - `schedule-poster-engine.ts`: Extractor determinista desde Prisma/DB, clasificador de jornada dominicana (Diurna, Nocturna, Mixta), evaluador de cumplimiento preventivo (Art. 147, 149, 155 y 157 CT) y calculador de huella criptográfica SHA-256.
   - `schedule-poster-pdf.ts`: Compilador vectorial in-memory mediante PDFKit para generar un documento PDF de alta fidelidad formal en tamaño Letter (u Oficio/Legal), conteniendo exactamente dos ejemplares claramente rotulados:
     * **Página 1**: `EJEMPLAR No. 1: ORIGINAL — PARA FIJAR EN LUGAR VISIBLE DEL ESTABLECIMIENTO (ART. 159 CÓDIGO DE TRABAJO)`.
     * **Página 2**: `EJEMPLAR No. 2: DUPLICADO — PARA DEPÓSITO Y SELLADO EN LA DIRECCIÓN GENERAL DE TRABAJO (ART. 27 REGL. 258-93)`.
     * Membrete institucional oficial: `REPÚBLICA DOMINICANA - MINISTERIO DE TRABAJO - DIRECCIÓN GENERAL DE TRABAJO (DGT)`.
     * Encabezado patronal con Razón Social, RNC, No. Registro DGT, Nombre de la Sucursal y Domicilio Físico.
     * Tabla estructurada de horarios por turno: Jornada, Horario entrada/salida, Pausa de descanso, Días laborables, Descanso semanal legal (36h), Horas semanales ordinarias y Nómina/Cargos asignados.
     * Casillas simétricas inferiores de formalización legal: Casilla Izquierda patronal (firma, cargo, sello) y Casilla Derecha DGT (Recepción ministerial, expediente, inspector, sello oficial).
     * Huella digital criptográfica SHA-256 y marca temporal en zona horaria `America/Santo_Domingo`.

2. **Capa de Handlers HTTP y Acciones de Servidor**:
   - `GET /api/admin/sucursales/[id]/cartel-horario/pdf`: Route Handler de streaming directo de PDF (`application/pdf`) con validación de sesión de gestión (`requireManager()`), aislamiento estricto multi-tenant por `companyId`, cabeceras `Content-Disposition: inline; filename="Cartel-Horario-[sucursal].pdf"`, y registro inmutable en `AuditLog`.
   - `getBranchPosterPreviewAction(branchId: string)`: Server Action para consultar el estado de la sucursal, turnos asociados, total de colaboradores y advertencias preventivas para desplegar en el modal interactivo antes de emitir.

3. **Capa de Presentación Web Baseline**:
   - `SchedulePosterModal`: Modal accesible fundamentado en el elemento nativo HTML `<dialog>` (Baseline Widely Available bajo `[HV-FE-001]`), con estilos por Container Queries (`@container`), resumen de sucursal, selector de formato de hoja (Carta / Oficio), selector de modo de nómina (Nominal vs. Por Puestos/Cargos), campo editable de dirección física y representación de alertas regulatorias preventivas.
   - Puntos de entrada en UI:
     * En `/admin/sucursales`: Acción en menú de cada sucursal activa: *"Descargar Cartel de Horario (Art. 159 CT)"*.
     * En `/admin/turnos`: Botón de acción en la cabecera operativa: *"Cartel Oficial de Horario"*, con selector de sucursal.

4. **Capa de Persistencia y Auditoría (Prisma / PostgreSQL)**:
   - Lectura de entidades `Company`, `Branch`, `ShiftTemplate`, `Employee`, `JobPosition` y `BaseScheduleSegment`.
   - Registro de no-repudio y trazabilidad en la tabla `AuditLog`.

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación Baseline Web (Next.js Client Components)"]
        SUC_PAGE["/admin/sucursales (BranchesTable)\nAcción: 'Cartel de Horario (Art. 159 CT)'"]
        TURNOS_PAGE["/admin/turnos (Board Header)\nBotón: 'Cartel Oficial de Horario'"]
        MODAL["SchedulePosterModal (<dialog> Nativo Baseline)\n- Resumen de Sucursal y Dirección Física Editable\n- Selector Formato: Carta (Letter) / Oficio (Legal)\n- Selector Nómina: Nominal (Cédulas) / Por Cargos\n- Visualización de Alertas Regulatorias (Arts. 147, 155, 157)\n- Botón 'Generar y Descargar Cartel (PDF)'"]
    end

    subgraph ServerLayer ["2. Capa de Acciones y Handlers HTTP (Next.js App Router)"]
        SA_PREVIEW["Server Action: getBranchPosterPreviewAction(branchId)\n- Autenticación con requireManager()\n- Validación de sucursal y pertenencia multi-tenant\n- Extracción de turnos, colaboradores y auditoría legal"]
        ROUTE_PDF["GET /api/admin/sucursales/[id]/cartel-horario/pdf\n- Streaming application/pdf (inline)\n- Filename: Cartel-Horario-[sucursal].pdf\n- Cache-Control: no-store"]
    end

    subgraph Domain ["3. Capa de Dominio Puro DGT (Determinista en src/lib/domain/dgt/)"]
        D_TYPES["schedule-poster-types.ts\n- SchedulePosterData, ShiftScheduleItem\n- CollaboratorSummaryItem, LegalComplianceAlert"]
        D_ENGINE["schedule-poster-engine.ts\n- Clasificación Jornada: Diurna, Nocturna, Mixta (Arts. 148-150)\n- Auditoría preventiva: Topes 44h semanales, descansos 36h y 1.5h\n- Consolidación y Hash SHA-256 de Integridad"]
        D_PDF["schedule-poster-pdf.ts (PDFKit Vectorial)\n- Ejemplar 1: ORIGINAL (Fijación en Sucursal)\n- Ejemplar 2: DUPLICADO (Depósito y Sellado DGT)\n- Membrete Oficial DGT, Matriz de Horarios, Casillas de Firma"]
    end

    subgraph DB ["4. Capa de Persistencia y Auditoría (PostgreSQL / Prisma)"]
        COMPANY[("Company\n- id, name, rnc, address")]
        BRANCH[("Branch\n- id, companyId, name")]
        SHIFT[("ShiftTemplate\n- name, startTime, endTime, breakMin, weekdays")]
        EMPLOYEE[("Employee\n- cedula, firstName, lastName, jobPosition, active")]
        AUDIT[("AuditLog\n- Inserción SCHEDULE_POSTER_GENERATED")]
    end

    SUC_PAGE --> MODAL
    TURNOS_PAGE --> MODAL
    MODAL --> SA_PREVIEW
    MODAL --> ROUTE_PDF

    SA_PREVIEW --> D_ENGINE
    ROUTE_PDF --> D_ENGINE
    ROUTE_PDF --> D_PDF

    D_ENGINE --> D_TYPES
    D_PDF --> D_TYPES

    SA_PREVIEW --> BRANCH
    SA_PREVIEW --> COMPANY
    SA_PREVIEW --> SHIFT
    SA_PREVIEW --> EMPLOYEE

    ROUTE_PDF --> BRANCH
    ROUTE_PDF --> COMPANY
    ROUTE_PDF --> SHIFT
    ROUTE_PDF --> EMPLOYEE
    ROUTE_PDF --> AUDIT
```

### 2.1 Flujo Secuencial de Previsualización y Emisión del Cartel Oficial

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrador / Encargado RRHH
    participant UI as UI (/admin/sucursales o /admin/turnos)
    participant Modal as SchedulePosterModal (<dialog>)
    participant SA as Server Action (getBranchPosterPreviewAction)
    participant Engine as schedule-poster-engine.ts
    participant DB as Prisma / PostgreSQL
    participant RoutePDF as GET /api/admin/sucursales/[id]/cartel-horario/pdf
    participant PDFEng as schedule-poster-pdf.ts

    Admin->>UI: Clic en "Cartel de Horario (Art. 159 CT)"
    UI->>Modal: modal.showModal() con branchId preseleccionado
    Modal->>SA: getBranchPosterPreviewAction(branchId)
    Note over SA: requireManager(): verifica session.companyId
    SA->>DB: Consulta Branch, Company, ShiftTemplates y Employees activos
    DB-->>SA: Entidades relacionales del tenant
    SA->>Engine: buildSchedulePosterData(branch, company, shifts, employees)
    Note over Engine: Evalúa topes de 44h (Art. 147), descansos (Art. 155, 157) y clasifica jornadas (< 40 ms)
    Engine-->>SA: SchedulePosterPreviewResponse (datos + alertas)
    SA-->>Modal: Payload serializable de previsualización
    Modal->>Modal: Renderiza resumen, advertencias de ley y campos configurables

    Admin->>Modal: Configura representante patronal y pulsa "Generar y Descargar Cartel (PDF)"
    Modal->>RoutePDF: Abre enlace de descarga con parámetros (format, mode, rep, address)
    RoutePDF->>DB: Re-consulta entidades patronales forzando aislamiento tenant
    RoutePDF->>Engine: buildSchedulePosterData(...) con overrides validados
    Engine-->>RoutePDF: Payload consolidado + Hash SHA-256
    RoutePDF->>PDFEng: generateSchedulePosterPdf(posterData)
    Note over PDFEng: Compila 2 páginas vectoriales (Original + Duplicado) con casillas DGT (< 70 ms)
    PDFEng-->>RoutePDF: Buffer PDF binario
    RoutePDF->>DB: Inserción inmutable en AuditLog (SCHEDULE_POSTER_GENERATED)
    RoutePDF-->>Admin: Stream binario application/pdf (Cartel-Horario-[sucursal].pdf)
```

---

## 3. Decisión de Stack Visual, UI y Estándares Baseline

En concordancia con el aprendizaje validado `[HV-FE-001]` y la guía técnica de UI de CheckIn:

1. **Librería de Componentes y Primitivas Baseline**:
   - Adopción estricta del elemento nativo `<dialog>` de HTML5 (Baseline Widely Available) para el modal de configuración y emisión. Se eliminan librerías de modal externas o dependencias JavaScript accesorias.
   - Cierre nativo mediante la tecla `Escape` y Backdrop estilizado con el pseudoelemento estándar `dialog::backdrop` (`background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);`).
   - Bloqueo de scroll y gestión de foco asistido por el navegador mediante `.showModal()` y `.close()`.
2. **Layout y Estructura Visual**:
   - Tarjeta resumen de sucursal con arquitectura Bento Grid responsiva basada en **CSS Container Queries (`@container`)**, permitiendo que la previsualización se adapte con total fluidez tanto en monitores de escritorio como en tablets operativas de sucursal.
   - Paleta de diseño basada en la identidad institucional y corporativa de CheckIn: Azul slate primario (`#0F172A`), azul institucional (`#0284C7`), bordes sutiles (`#E2E8F0` / dark: `#334155`) y alertas de cumplimiento laboral en ámbar preventivo (`#D97706`).
3. **Iconografía Vectorial**:
   - Paquete oficial: `lucide-react` (autorizado en el proyecto). Iconos a emplear: `FileText` (documento), `Download` (descarga), `AlertTriangle` (alerta de tope de jornada), `CheckCircle2` (cumplimiento validado), `Building2` (sucursal), `Clock` (horario), `Users` (colaboradores) y `Printer` (impresión física).
4. **Visualización y Reportes**:
   - No se requieren librerías de gráficos estadísticos (ApexCharts o Recharts) para esta funcionalidad, manteniendo el bundle ultraligero. La visualización se realiza mediante matriz de datos tipográfica con CSS Grid y chips de estado legal (`Diurna`, `Nocturna`, `Mixta`).
5. **Autorización Expresa de Dependencias**:
   - Se autoriza a `frontend-dev` y `backend-dev` a utilizar los paquetes ya presentes en el proyecto: `pdfkit` (compilación vectorial), `lucide-react` (iconos) y `@prisma/client`. Queda expresamente prohibida la instalación de nuevos paquetes npm para modales o visualización.

---

## 4. Alternativas Descartadas

### 4.1. Generación de PDF en el Navegador del Cliente (html2canvas / jsPDF)
- **Motivo de Descarte**: El renderizado client-side genera documentos rasterizados de baja resolución tipográfica, eleva el tamaño del archivo a más de 3 MB por documento, produce variaciones visuales inadmisibles entre distintos navegadores (Chrome vs. Safari vs. Firefox) y carece de firma criptográfica unificada en el servidor. El Ministerio de Trabajo exige documentos vectoriales de máxima nitidez para sellado húmedo físico.

### 4.2. Renderizado vía Headless Browser en Servidor (Puppeteer / Chromium Serverless)
- **Motivo de Descarte**: Desplegar una instancia de Chromium en funciones serverless de Netlify / AWS Lambda incrementa el tamaño del bundle en más de 150 MB, genera latencias de arranque en frío (cold start) superiores a 3,000 ms y eleva el riesgo de seguridad SSRF. En contraste, `pdfkit` compila el documento en memoria en menos de 70 ms con consumo despreciable de CPU y memoria (< 15 MB).

### 4.3. Generación de un Solo Ejemplar con Instrucción de Fotocopiado
- **Motivo de Descarte**: Viola explícitamente el mandato del Art. 27 del Reglamento 258-93, el cual ordena que el empleador elabore y tramite dos ejemplares debidamente individualizados en origen (Original de exhibición y Duplicado de archivo ministerial). La emisión de páginas no rotuladas o fotocopias desprovistas de membrete dual es causa habitual de objeción por parte de los inspectores de la DGT.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Route Handler de Descarga de Cartel PDF

- **Ruta**: `GET /api/admin/sucursales/[id]/cartel-horario/pdf`
- **Autenticación**: Sesión de gestión requerida (`requireManager()`). Roles autorizados: `SUPER_ADMIN`, `ADMIN`, `HR`.
- **Query Parameters**:
  | Parámetro | Tipo | Requerido | Descripción / Valores |
  |---|---|---|---|
  | `format` | `string` | No | Formato de página: `'letter'` (por defecto) o `'legal'`. |
  | `mode` | `string` | No | Modalidad de nómina: `'nominal'` (listado nominal con cédulas) o `'positions'` (agrupado por cantidad de puestos/cargos). Por defecto `'nominal'`. |
  | `employerRepresentative` | `string` | No | Nombre del representante legal firmante por la empresa. |
  | `employerTitle` | `string` | No | Cargo o posición del representante legal firmante. |
  | `branchAddressOverride` | `string` | No | Sobreescritura opcional de la dirección física del establecimiento si difiere de la sede central. |

#### Respuestas HTTP:

- **200 OK (Stream Binario)**:
  - `Content-Type`: `application/pdf`
  - `Content-Disposition`: `inline; filename="Cartel-Horario-[slug-sucursal].pdf"`
  - `Cache-Control`: `no-store, max-age=0`
  - `X-Document-SHA256`: `[hash hexadecimal de 64 caracteres]`

- **400 Bad Request (JSON)**:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["error"],
  "properties": {
    "error": { "type": "string" },
    "code": { "type": "string", "enum": ["INVALID_BRANCH_ID", "INVALID_FORMAT", "INVALID_MODE", "MISSING_PHYSICAL_ADDRESS"] }
  }
}
```

- **401 Unauthorized / 403 Forbidden (JSON)**:
```json
{
  "error": "No autorizado para emitir carteles oficiales de horario"
}
```

- **404 Not Found (JSON)**:
```json
{
  "error": "Sucursal no encontrada o no pertenece a la empresa autenticada"
}
```

- **500 Internal Server Error (JSON)**:
```json
{
  "error": "Error interno al compilar el documento oficial del cartel de horario"
}
```

---

### 5.2. Server Action de Previsualización: `getBranchPosterPreviewAction(branchId)`

#### Request: `(branchId: string)`

#### Response Payload (JSON-Schema):

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "SchedulePosterPreviewResponse",
  "type": "object",
  "required": ["success", "data"],
  "properties": {
    "success": { "type": "boolean" },
    "data": {
      "type": "object",
      "required": [
        "branchId",
        "branchName",
        "companyName",
        "companyRnc",
        "dgtRegistrationNumber",
        "resolvedAddress",
        "hasAddressOverride",
        "totalEmployees",
        "activeShiftsCount",
        "shifts",
        "complianceAlerts"
      ],
      "properties": {
        "branchId": { "type": "string" },
        "branchName": { "type": "string" },
        "companyName": { "type": "string" },
        "companyRnc": { "type": "string" },
        "dgtRegistrationNumber": { "type": "string" },
        "resolvedAddress": { "type": "string" },
        "hasAddressOverride": { "type": "boolean" },
        "defaultRepresentativeName": { "type": "string" },
        "defaultRepresentativeTitle": { "type": "string" },
        "totalEmployees": { "type": "integer", "minimum": 0 },
        "activeShiftsCount": { "type": "integer", "minimum": 0 },
        "shifts": {
          "type": "array",
          "items": {
            "type": "object",
            "required": [
              "templateId",
              "templateName",
              "journeyType",
              "startTime",
              "endTime",
              "breakMin",
              "workingDaysEs",
              "weeklyRestDayEs",
              "weeklyHours",
              "assignedEmployeesCount"
            ],
            "properties": {
              "templateId": { "type": "string" },
              "templateName": { "type": "string" },
              "journeyType": { "type": "string", "enum": ["DIURNA", "NOCTURNA", "MIXTA"] },
              "startTime": { "type": "string", "pattern": "^(0[0-9]|1[0-9]|2[0-3]):[0-5][0-9]$" },
              "endTime": { "type": "string", "pattern": "^(0[0-9]|1[0-9]|2[0-3]):[0-5][0-9]$" },
              "breakMin": { "type": "integer", "minimum": 0 },
              "workingDaysEs": { "type": "string" },
              "weeklyRestDayEs": { "type": "string" },
              "weeklyHours": { "type": "number", "minimum": 0 },
              "assignedEmployeesCount": { "type": "integer", "minimum": 0 }
            }
          }
        },
        "complianceAlerts": {
          "type": "array",
          "items": {
            "type": "object",
            "required": ["code", "severity", "message", "legalBasis"],
            "properties": {
              "code": { "type": "string" },
              "severity": { "type": "string", "enum": ["INFO", "WARNING", "BLOCKING"] },
              "message": { "type": "string" },
              "legalBasis": { "type": "string" }
            }
          }
        }
      }
    }
  }
}
```

---

### 5.3. Tipado en Capa de Dominio (`src/lib/domain/dgt/schedule-poster-types.ts`)

```typescript
export type DominicanJourneyType = 'DIURNA' | 'NOCTURNA' | 'MIXTA';

export type PosterPageFormat = 'letter' | 'legal';
export type PosterRosterMode = 'nominal' | 'positions';

export interface CollaboratorSummaryItem {
  id: string;
  cedula: string;
  fullName: string;
  jobTitle: string;
}

export interface ShiftScheduleItem {
  templateId: string;
  templateName: string;
  journeyType: DominicanJourneyType;
  startTime: string; // "HH:mm" (ej. "08:00")
  endTime: string;   // "HH:mm" (ej. "17:00")
  breakMin: number;  // minutos de descanso intermedio
  workingDaysEs: string; // ej. "Lunes a Viernes"
  weeklyRestDayEs: string; // ej. "Sábado y Domingo" o "Domingo (36h continuas)"
  weeklyHours: number; // total de horas ordinarias efectivas semanales
  assignedCount: number;
  collaborators: CollaboratorSummaryItem[];
  positionsCount: Record<string, number>; // { "Cajero": 3, "Farmacéutico": 2 }
}

export interface SchedulePosterAlert {
  code: string;
  severity: 'INFO' | 'WARNING' | 'BLOCKING';
  message: string;
  legalBasis: string;
}

export interface SchedulePosterData {
  companyId: string;
  companyName: string;
  companyRnc: string;
  dgtRegistrationNumber: string;
  branchId: string;
  branchName: string;
  branchAddress: string;
  emissionDate: Date;
  pageFormat: PosterPageFormat;
  rosterMode: PosterRosterMode;
  employerRepresentative: {
    fullName: string;
    jobTitle: string;
  };
  shifts: ShiftScheduleItem[];
  totalCollaborators: number;
  alerts: SchedulePosterAlert[];
  sha256Hash?: string;
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Hermético**:
   - Toda consulta a la base de datos vincula estrictamente `companyId: session.companyId`.
   - Se valida de manera forzosa que `branch.companyId === session.companyId`. Si un usuario intenta consultar una sucursal inexistente o correspondiente a otra organización, el sistema retorna código HTTP 404 unificado, previniendo vectores de enumeración de recursos o Information Disclosure.
2. **Control de Acceso Basado en Roles (RBAC)**:
   - Acceso restringido exclusivamente a roles directivos y de talento humano (`SUPER_ADMIN`, `ADMIN`, `HR`).
   - Los roles no autorizados (`EMPLOYEE`, `SUPERVISOR` sin permisos de RRHH) son interceptados por `requireManager()` produciendo redirección automática o código HTTP 403.
3. **Neutralización contra Inyecciones y Manipulación de Textos**:
   - Los campos de texto libre introducidos por el usuario (`branchAddressOverride`, `employerRepresentative`, `employerTitle`) son sanitizados contra ataques XSS y normalizados tipográficamente antes de su procesamiento en el motor vectorial de PDFKit.
4. **Trazabilidad Inmutable en AuditLog**:
   - Cada evento de emisión y descarga del Cartel Oficial de Horario genera una inserción inmutable en `AuditLog` con la acción `SCHEDULE_POSTER_GENERATED`, registrando:
     * `companyId` y `actorId` del usuario que ejecutó la descarga.
     * `branchId` y `branchName` de la sucursal certificada.
     * Huella digital SHA-256 generada para el documento binario emitido.
     * Parámetros de emisión (formato de hoja, modalidad de nómina, cantidad de colaboradores adscritos).
5. **Gobernanza Nivel 3**:
   - El subsistema opera enteramente con recursos locales en memoria de la infraestructura existente, generando un coste recurrente de $0 USD.
   - Las operaciones de descarga son estrictamente de solo lectura y auditoría, sin mutaciones destructivas en el esquema relacional de la base de datos de producción.

---

## 7. Plan de Implementación Técnica

### Tareas Asignadas a `backend-dev`:

- [ ] **Tarea 1 (Tipos y Contratos de Dominio)**: Implementar el archivo `src/lib/domain/dgt/schedule-poster-types.ts` con todos los contratos e interfaces tipadas para el cartel de horario, jornadas y colaboradores.
- [ ] **Tarea 2 (Motor de Dominio y Validación Legal)**: Implementar el extractor y motor analítico `src/lib/domain/dgt/schedule-poster-engine.ts`:
  * Consulta optimizada a Prisma de `Branch`, `Company`, `ShiftTemplate` y `Employee`.
  * Algoritmo determinista de clasificación de jornadas (Diurna, Nocturna, Mixta) según Arts. 148, 149 y 150 CT.
  * Evaluador de alertas de cumplimiento preventivo:
    - Advertencia si horas semanales ordinarias > 44h (Art. 147 CT).
    - Alerta si turno continuo > 5 horas con `breakMin < 90` o `0` (Art. 157 CT).
    - Advertencia si descanso semanal < 36 horas continuas (Art. 155 CT).
  * Función de hashing SHA-256 de los datos consolidados.
- [ ] **Tarea 3 (Compilador Vectorial PDFKit)**: Implementar `src/lib/domain/dgt/schedule-poster-pdf.ts`:
  * Generación de doble ejemplar rotulado: Original (para fijación) y Duplicado (para depósito DGT).
  * Membrete formal oficial de la Dirección General de Trabajo (DGT).
  * Matriz estructurada de turnos, horarios y nómina nominal o resumen de puestos.
  * Casillas simétricas inferiores para firma patronal y sello de visado oficial DGT.
  * Impresión de huella SHA-256 y marca temporal en la base de cada página.
- [ ] **Tarea 4 (Route Handler de Streaming)**: Crear el endpoint `src/app/api/admin/sucursales/[id]/cartel-horario/pdf/route.ts` con control de sesión `requireManager()`, validación multi-tenant, streaming PDF binario y registro en `AuditLog`.
- [ ] **Tarea 5 (Server Action de Previsualización)**: Implementar `getBranchPosterPreviewAction(branchId)` en `src/app/admin/sucursales/actions.ts` para nutrir de forma reactiva el modal de previsualización.

### Tareas Asignadas a `frontend-dev`:

- [ ] **Tarea 6 (Modal Accesible Baseline `<dialog>`)**: Crear `src/components/admin/schedule-poster/schedule-poster-modal.tsx`:
  * Implementación basada en el elemento HTML `<dialog>` estándar (Baseline Widely Available) y estilos con CSS Container Queries (`@container`).
  * Tarjeta Bento Grid con resumen de sucursal, alertas preventivas, selector de formato (Carta/Oficio) y selector de nómina.
  * Campo editable para dirección física con detección de faltantes.
  * Botón disparador de descarga hacia el Route Handler HTTP.
- [ ] **Tarea 7 (Integración en Catálogo de Sucursales)**: Modificar `src/app/admin/sucursales/branches-table.tsx` para incorporar la acción "Cartel de Horario (Art. 159 CT)" en el menú contextual de cada fila de sucursal activa.
- [ ] **Tarea 8 (Integración en Tablero de Turnos)**: Incorporar el botón de acción secundaria "Cartel Oficial de Horario" en la barra superior de `src/app/admin/turnos/page.tsx` o `Board`, permitiendo abrir el modal con selector de sucursal.

### Tareas Asignadas a `qa-engineer`:

- [ ] **Tarea 9 (Pruebas Unitarias de Dominio)**: Crear la suite de pruebas unitarias `tests/domain/dgt/schedule-poster-engine.test.ts` verificando:
  * Clasificación precisa de jornadas diurnas, nocturnas y mixtas.
  * Cómputo exacto de horas ordinarias semanales efectivas.
  * Detección de alertas de cumplimiento para turnos que exceden 44h semanales o carecen de descanso intermedio.
- [ ] **Tarea 10 (Pruebas de Integración y Seguridad)**: Crear `tests/api/schedule-poster-pdf.test.ts` para verificar:
  * Rechazo HTTP 401 para solicitudes sin sesión.
  * Rechazo HTTP 403 para usuarios con rol `EMPLOYEE`.
  * Rechazo HTTP 404 para solicitudes dirigidas a sucursales de otras empresas (Cross-Tenant Isolation).
  * Integridad de cabeceras HTTP (`application/pdf`, `inline`) y creación exitosa del registro en `AuditLog`.
- [ ] **Tarea 11 (Auditoría de Rendimiento y Escaneo Baseline)**:
  * Medir el tiempo de compilación del PDF en memoria asegurando que sea inferior a 80 ms para sucursales con 100 colaboradores.
  * Ejecutar el escaneo estricto `npx modern-web-guidance@latest legacy-scan .` en el frontend, garantizando cero patrones web obsoletos y 100% de apego a primitivas Baseline.

---

## 8. Riesgos y Consecuencias

| Riesgo Técnico Identificado | Impacto | Mitigación Arquitectónica |
|---|---|---|
| Sucursal física sin dirección registrada en la base de datos | Alto | Detección preventiva en `schedule-poster-engine.ts`. El modal muestra el campo "Dirección física" como requerido, inhabilitando la descarga hasta que el usuario suministre una dirección válida de al menos 10 caracteres (`branchAddressOverride`). |
| Sucursal grande con más de 10 turnos o más de 100 colaboradores que desbordan una página por ejemplar | Medio | Paginación dinámica en `pdfkit` que mantiene el membrete institucional en páginas secundarias y traslada de forma garantizada las casillas de firma y sello ministerial a la última página de cada ejemplar, o permite al usuario alternar al modo `'positions'` (resumen por cargos) admitido por la DGT. |
| Jornadas con horarios especiales o turnos rotativos complejos | Medio | El extractor consolida las plantillas vigentes vinculadas a la sucursal y a sus colaboradores adscritos; si un turno posee configuraciones atípicas, el sistema emite una alerta preventiva `INFO` o `WARNING` sin bloquear la emisión legal. |
| Inconsistencia de huso horario en marcas de tiempo | Bajo | Forzado estricto de zona horaria `America/Santo_Domingo` (AST, UTC-4) en el formateador de fechas del PDF y en el cómputo de la huella digital SHA-256. |
