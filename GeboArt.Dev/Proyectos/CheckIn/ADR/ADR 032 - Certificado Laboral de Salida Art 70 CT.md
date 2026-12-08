---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "032"
estado: propuesto
aprobado_por: "Pendiente de aprobación del Dueño"
fecha: 2026-11-18
p1_backlog: 1
normativa_laboral: "Art. 70 del Código de Trabajo de la República Dominicana (Ley 16-92); Principio de Pureza Fáctica e Inmutabilidad Documental; Arts. 712 Código Civil RD y Responsabilidad Civil Patronal"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Certificado-Laboral-Salida-Art70]]"
---

# ADR 032: Certificado Laboral de Salida (Art. 70 del Código de Trabajo)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P1]]
- **Dominio**: Cumplimiento Laboral Dominicano, Desvinculación y Terminación de Contratos, Ministerio de Trabajo RD (DGT), Pureza Fáctica de Certificaciones Laborales, Generación Vectorial PDF (PDFKit), Hash SHA-256 de Integridad, Primitivas Baseline Web (`<dialog>`, `@container`)
- **Especificación Funcional**: [[Spec - Certificado-Laboral-Salida-Art70]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Artículo 70 del Código de Trabajo de la República Dominicana (Ley No. 16-92) consagra un mandato patronal imperativo de orden público: a la terminación de todo contrato de trabajo, por cualquier causa que sea, el empleador está obligado a expedir al trabajador que lo solicite una certificación que exprese **únicamente**:
  1. La fecha de su entrada (inicio de la relación laboral).
  2. La fecha de su salida (cese efectivo del servicio).
  3. La clase de trabajo ejecutado (cargo, ocupación o puesto desempeñado).
  4. El salario devengado en el último período de pago (monto ordinario pactado).
- `[Seguro]` **Regla de Oro de Pureza Fáctica (Invariante Absoluto)**: El adverbio legal *"únicamente"* establecido en el texto del Art. 70 CT constituye una prohibición taxativa y absoluta contra la inclusión de causales de terminación (desahucio Art. 75, despido justificado Art. 88, dimisión Art. 96 o mutuo acuerdo), faltas disciplinarias, sanciones, juicios de valor o calificativos subjetivos (sean positivos como "empleado ejemplar" o lesivos como "deficiente rendimiento"). La jurisprudencia laboral dominicana y los tribunales de trabajo sancionan severamente la inserción de motivos de terminación en este certificado, equiparándola a difamación, lista negra patronal (*blacklisting*) y violación de derechos fundamentales del trabajador, generando responsabilidad civil patronal bajo el Art. 712 del Código Civil y los principios fundamentales del Código de Trabajo.
- `[Seguro]` En la plataforma CheckIn, los datos contractuales y de terminación residen de forma desacoplada y versionada a partir de la Etapa 3A (ADR 020):
  - `Employee`: Datos fácticos de identidad (`cedula`, `firstName`, `lastName`), fecha inicial de ingreso (`hireDate`), cargo (`jobTitle`, `jobPositionId` vinculado a `JobPosition.title`), tipo salarial (`salaryType`) y monto ordinario registrado (`salaryAmount`).
  - `ServicePeriod`: Períodos de vinculación laboral con fecha cierta de inicio (`startDate`), fecha efectiva de cese (`endDate`) y enlace al evento de salida (`closingNovedadId`).
  - `TerminationNovedad`: Registro formal del cese que consolida la fecha efectiva (`effectiveDate`), el estado de la novedad y la confirmación procesal del egreso.
  - `Company`: Información patronal de identidad societaria (`name`, `rnc`, `address`, `phone`, `email`).
- `[Probable]` Al tramitar desvinculaciones, los encargados de Recursos Humanos y administradores suelen redactar constancias laborales de forma manual en procesadores de texto, incurriendo en demoras operativas (15 a 25 minutos por constancia) y en riesgos legales críticos al filtrar inadvertidamente la causal de despido o redactar textos heterogéneos que generan contingencias judiciales.
- `[Probable]` La generación fáctica automatizada en 1 clic desde la ficha del colaborador (`/admin/colaboradores/[id]`) y desde la tabla de novedades de egreso (`/admin/novedades`) erradica el 100% de la ambigüedad documental, garantizando uniformidad corporativa y blindaje probatorio ante litigios o inspecciones del Ministerio de Trabajo.
- `[Especulando]` Disponer de una huella criptográfica SHA-256 visible en el documento y verificable en backend permitirá a nuevos empleadores y entidades bancarias validar la autenticidad del documento sin necesidad de llamadas telefónicas de verificación a la empresa emisora.

---

## 2. Decisión Arquitectónica

Se aprueba el diseño y la implementación del subsistema para la emisión del **Certificado Laboral de Salida (Art. 70 CT)**. La arquitectura se estructura en cuatro capas desacopladas con estricto apego al principio de pureza fáctica:

1. **Capa de Dominio Fáctico DGT (`src/lib/domain/dgt/`)**:
   - `exit-certificate-types.ts`: Tipado estricto e inmutable de los datos certificados (`ExitCertificateData`), el resumen fáctico de validación previa (`ExitCertificatePreviewResponse`), y el descriptor del representante firmante.
   - `exit-certificate-engine.ts`:
     * Extractor y validador de datos fácticos a partir de `Employee`, `ServicePeriod`, `EmploymentContract`, `TerminationNovedad` y `Company`.
     * Filtro depurador estricto: rechaza de raíz cualquier campo relativo a causas de cese (`type`, `note`, `causeCode`, `priorState`).
     * Normalizador de fechas dominicanas en formato numérico (DD/MM/AAAA) y texto extendido en español dominicano (ej. *"15 de enero de 2022"*).
     * Conversor determinista de cifras monetarias a letras en mayúsculas para moneda nacional dominicana (RD$), con expresión exacta de centavos y periodicidad (ej. *"CUARENTA Y CINCO MIL PESOS CON 00/100 MONEDA NACIONAL"*).
     * Generador de huella criptográfica SHA-256 calculada sobre el payload canónico fáctico.
   - `exit-certificate-pdf.ts`:
     * Compilador vectorial de alto rendimiento in-memory con `pdfkit` que genera exactamente una (1) página en tamaño Carta vertical (Letter: 8.5 x 11 pulgadas).
     * Membrete institucional corporativo con Razón Social, Nombre Comercial, RNC dominicano y domicilio físico de la empresa.
     * Título formal centrado: `CERTIFICADO LABORAL DE SALIDA`. Subtítulo: `(Expedido en estricto cumplimiento del Artículo 70 del Código de Trabajo de la República Dominicana)`.
     * Cuerpo jurídico en tres (3) párrafos formales con certificación taxativa de los cuatro (4) literales de ley.
     * Leyenda legal estandarizada de descargo: *"La presente certificación se expide a solicitud de la parte interesada, en estricto cumplimiento y bajo los términos fácticos taxativamente ordenados por el Artículo 70 del Código de Trabajo de la República Dominicana, sin que constituya juicio de valor, apreciación subjetiva ni mención perjudicial alguna."*
     * Casilla formal para firma y sello de la Dirección de Gestión Humana / Representante Autorizado.
     * Pie de página con huella digital SHA-256 y marca temporal en zona horaria `America/Santo_Domingo`.

2. **Capa de Handlers HTTP y Acciones de Servidor (Next.js App Router)**:
   - `GET /api/admin/empleados/[id]/certificado-salida/preview`: Route Handler que valida la sesión (`requireManager()`), asegura el aislamiento multi-tenant (`companyId`), invoca al extractor fáctico y retorna el JSON consolidado para nutrir el modal de confirmación.
   - `GET /api/admin/empleados/[id]/certificado-salida/pdf`: Route Handler que genera y transmite el archivo PDF binario en streaming (`application/pdf`), admitiendo personalización opcional del nombre y cargo del firmante vía query params (`signerName`, `signerTitle`, `issueDateOverride`), e inserta el evento de auditoría en `AuditLog`.

3. **Capa de Presentación Web Baseline (Next.js Client Components)**:
   - `ExitCertificateModal.tsx`: Componente interactivo sustentado en el elemento nativo HTML5 `<dialog>` (Baseline Widely Available), estilización mediante CSS Container Queries (`@container`), resumen fáctico de los 4 literales obligatorios, selector/editor del firmante, y botón CTA accesible de descarga de PDF.
   - Puntos de entrada en UI:
     * Botón secundario en la cabecera de la ficha del colaborador `/admin/colaboradores/[id]` (habilitado para colaboradores inactivos o con terminación procesada).
     * Acción directa en la tabla de novedades `/admin/novedades` en las filas de tipo desvinculación/terminación.

4. **Capa de Persistencia y Trazabilidad (Prisma / PostgreSQL)**:
   - Consultas de solo lectura sobre `Employee`, `JobPosition`, `ServicePeriod`, `EmploymentContract`, `TerminationNovedad` y `Company`.
   - Inserción inmutable de auditoría legal en la tabla `AuditLog` con la acción `EXIT_CERTIFICATE_ART70_GENERATED`.

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación Baseline Web (Client Components)"]
        EMP_PAGE["/admin/colaboradores/[id]\nBotón: 'Certificado Art. 70 CT'"]
        NOV_PAGE["/admin/novedades (Tabla Novedades)\nAcción de Fila: 'Certificado Art. 70 CT'"]
        MODAL["ExitCertificateModal (<dialog> Nativo Baseline)\n- Previsualización Fáctica de los 4 Literales Art. 70\n- Campos Firmante: Nombre y Cargo\n- Advertencia de Bloqueo si salario <= 0\n- Botón CTA: 'Descargar Certificado PDF'"]
    end

    subgraph ServerLayer ["2. Capa de Handlers HTTP (Next.js App Router)"]
        ROUTE_PREVIEW["GET /api/admin/empleados/[id]/certificado-salida/preview\n- requireManager() + companyId isolation\n- Valida estado del colaborador y extrae datos"]
        ROUTE_PDF["GET /api/admin/empleados/[id]/certificado-salida/pdf\n- Query params: signerName, signerTitle\n- Streaming application/pdf inline\n- Content-Disposition: Certificado_Art70_[cedula]_[fecha].pdf"]
    end

    subgraph Domain ["3. Capa de Dominio Fáctico DGT (src/lib/domain/dgt/)"]
        D_TYPES["exit-certificate-types.ts\n- ExitCertificateData, ExitCertificatePreviewResponse"]
        D_ENGINE["exit-certificate-engine.ts\n- Extractor fáctico y filtro anti-causales\n- Normalizador Fechas (DD/MM/AAAA y texto)\n- Conversor salario números a letras DOP\n- Hash SHA-256 de integridad"]
        D_PDF["exit-certificate-pdf.ts (PDFKit Vectorial)\n- Documento 1 página Letter vertical\n- Membrete formal RNC y domicilio\n- Leyenda legal taxativa Art. 70 CT\n- Casilla firma RRHH y huella SHA-256"]
    end

    subgraph DB ["4. Capa de Persistencia y Auditoría (Prisma / PostgreSQL)"]
        EMPLOYEE[("Employee\n- cedula, names, hireDate, salaryAmount, jobTitle")]
        JOB_POS[("JobPosition\n- title")]
        SERVICE_PER[("ServicePeriod\n- startDate, endDate")]
        NOV_TERM[("TerminationNovedad\n- effectiveDate")]
        COMPANY[("Company\n- name, rnc, address, phone")]
        AUDIT[("AuditLog\n- Inserción EXIT_CERTIFICATE_ART70_GENERATED")]
    end

    EMP_PAGE --> MODAL
    NOV_PAGE --> MODAL
    MODAL --> ROUTE_PREVIEW
    MODAL --> ROUTE_PDF

    ROUTE_PREVIEW --> D_ENGINE
    ROUTE_PDF --> D_ENGINE
    ROUTE_PDF --> D_PDF

    D_ENGINE --> D_TYPES
    D_PDF --> D_TYPES

    ROUTE_PREVIEW --> EMPLOYEE
    ROUTE_PREVIEW --> JOB_POS
    ROUTE_PREVIEW --> SERVICE_PER
    ROUTE_PREVIEW --> NOV_TERM
    ROUTE_PREVIEW --> COMPANY

    ROUTE_PDF --> EMPLOYEE
    ROUTE_PDF --> JOB_POS
    ROUTE_PDF --> SERVICE_PER
    ROUTE_PDF --> NOV_TERM
    ROUTE_PDF --> COMPANY
    ROUTE_PDF --> AUDIT
```

### 2.1 Flujo Secuencial de Previsualización y Descarga Fáctica

```mermaid
sequenceDiagram
    autonumber
    actor HR as Encargado RRHH / Administrador
    participant UI as Vista Ficha / Novedades
    participant Modal as ExitCertificateModal (<dialog>)
    participant RoutePrev as GET .../certificado-salida/preview
    participant Engine as exit-certificate-engine.ts
    participant DB as Prisma / PostgreSQL
    participant RoutePdf as GET .../certificado-salida/pdf
    participant PDFEng as exit-certificate-pdf.ts

    HR->>UI: Clic en "Certificado Art. 70 CT"
    UI->>Modal: modal.showModal() para employeeId
    Modal->>RoutePrev: Fetch preview data (employeeId)
    RoutePrev->>DB: Consulta Employee, Company, ServicePeriod, TerminationNovedad
    DB-->>RoutePrev: Registros del tenant (aislamiento companyId)
    RoutePrev->>Engine: extractExitCertificateData(...)
    Note over Engine: Normaliza fechas, convierte salario a letras,<br/>bloquea causales y calcula SHA-256 (< 15 ms)
    Engine-->>RoutePrev: ExitCertificatePreviewResponse
    RoutePrev-->>Modal: JSON fáctico validado
    Modal->>Modal: Renderiza los 4 literales y precarga firmante de RRHH

    HR->>Modal: Confirma datos y pulsa "Descargar Certificado PDF"
    Modal->>RoutePdf: Abre ventana / descarga con parámetros de firmante
    RoutePdf->>DB: Revalida sesión y extrae entidades del tenant
    RoutePdf->>Engine: extractExitCertificateData(...) con firmante override
    Engine-->>RoutePdf: ExitCertificateData validado
    RoutePdf->>PDFEng: generateExitCertificatePdf(certData)
    Note over PDFEng: Compila 1 página vectorial Letter con membrete y SHA-256 (< 40 ms)
    PDFEng-->>RoutePdf: Buffer binario PDF
    RoutePdf->>DB: Inserta en AuditLog (EXIT_CERTIFICATE_ART70_GENERATED)
    RoutePdf-->>HR: Stream binario application/pdf (descarga automática)
```

---

## 3. Decisión de Stack Visual, UI y Estándares Baseline

En concordancia estricta con el aprendizaje validado `[HV-FE-001]` y la guía técnica oficial de CheckIn:

1. **Librería de Componentes y Primitivas Baseline**:
   - Adopción estricta del elemento nativo `<dialog>` de HTML5 (Baseline Widely Available) para el modal de previsualización y confirmación (`ExitCertificateModal.tsx`). Prohibido incorporar librerías externas o dependencias accesorias (Radix, HeadlessUI, FloatingUI).
   - Comportamiento de teclado accesible nativo: cierre con `Escape`, captura de foco dentro del diálogo y restablecimiento del foco al elemento disparador al cerrarse.
   - Apertura y cierre programáticos mediante `HTMLDialogElement.showModal()` y `HTMLDialogElement.close()`.
   - Estilización del telón de fondo mediante el pseudoelemento estándar `dialog::backdrop` (`background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px);`).
2. **Layout Responsivo y Contenedores**:
   - Maquetación interna del modal fundamentada en **CSS Container Queries (`@container`)**, garantizando adaptabilidad automática de 1 a 2 columnas entre vistas móviles estrechas (< 480px) y ventanas de escritorio.
   - Cero prefijos `dark:`. La interfaz utiliza tokens semánticos corporativos compatibles con la identidad visual institucional de CheckIn.
   - Anillos de foco visible accesibles: `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand`.
3. **Iconografía Vectorial**:
   - Paquete oficial: `lucide-react` (previamente autorizado en el árbol de dependencias).
   - Iconos autorizados: `FileCheck` (certificado de salida), `Download` (descarga PDF), `Calendar` (fechas de inicio y salida), `Briefcase` (cargo desempeñado), `DollarSign` (salario ordinario devengado), `AlertCircle` (bloqueo por salario nulo) y `UserCheck` (firmante patronal).
4. **Contrato de Rendimiento y Latency Budget**:
   - Compilación y streaming del documento PDF en memoria en menos de **80 ms** en servidor (percentil 95), con un tamaño total de archivo menor a 65 KB por certificado.
   - Previsualización en modal con respuesta JSON menor a **50 ms**.
5. **Autorización Expresa de Dependencias**:
   - Se autoriza a `backend-dev` y `frontend-dev` a utilizar los paquetes del entorno actual: `pdfkit` (generación PDF), `lucide-react` (iconografía) y `@prisma/client`. Queda expresamente prohibida la instalación de nuevos paquetes en `package.json`.

---

## 4. Alternativas Descartadas

### 4.1. Inclusión Opcional de Causales de Terminación Mediante Checkbox
- **Motivo de Descarte**: `[Seguro]` Viola directamente el Artículo 70 del Código de Trabajo, el cual restringe el contenido exclusivamente a los 4 literales fácticos. Permitir que el usuario seleccione la causal ("Despido justificado Art. 88", "Desahucio patronal", etc.) crearía una brecha de vulnerabilidad jurídica de alto impacto, exponiendo a las empresas usuarias a demandas por difamación laboral y prácticas lesivas.

### 4.2. Renderizado de PDF en Cliente mediante `html2canvas` y `jsPDF`
- **Motivo de Descarte**: `[Seguro]` Genera archivos rasterizados de baja nitidez tipográfica, distorsiona los saltos de página y los membretes según la resolución de pantalla del dispositivo, eleva el tamaño del archivo a > 2.5 MB y carece de firma criptográfica unificada en el servidor. La DGT y las instituciones financieras exigen documentos PDF vectoriales formales con fidelidad milimétrica.

### 4.3. Motor de PDF Basado en Chromium Serverless (Puppeteer / Playwright)
- **Motivo de Descarte**: `[Seguro]` Incrementa la huella del paquete en más de 120 MB en el entorno serverless, genera latencias de arranque en frío (*cold start*) superiores a 2,500 ms y añade vectores de vulnerabilidad SSRF innecesarios. En contrapartida, `pdfkit` ejecuta la compilación en memoria en < 40 ms con consumo mínimo de RAM (< 12 MB).

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Route Handler de Previsualización: `GET /api/admin/empleados/[id]/certificado-salida/preview`

- **Método**: `GET`
- **Ruta**: `/api/admin/empleados/[id]/certificado-salida/preview`
- **Autenticación**: Sesión requerida (`requireManager()`). Roles: `SUPER_ADMIN`, `ADMIN`, `HR`.
- **Aislamiento Multi-Tenant**: Valida forzosamente que `employee.companyId === session.companyId`.

#### JSON-Schema de Respuesta Exitosa (200 OK):

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "ExitCertificatePreviewResponse",
  "type": "object",
  "required": ["success", "data"],
  "properties": {
    "success": { "type": "boolean" },
    "data": {
      "type": "object",
      "required": [
        "employeeId",
        "employeeCode",
        "employeeCedula",
        "employeeFullName",
        "jobTitle",
        "entryDate",
        "entryDateFormatted",
        "entryDateText",
        "exitDate",
        "exitDateFormatted",
        "exitDateText",
        "lastOrdinarySalary",
        "salaryType",
        "salaryFormattedDop",
        "salaryWordsDop",
        "isTerminated",
        "hasPendingNotice",
        "companyName",
        "companyRnc",
        "companyAddress",
        "defaultSignerName",
        "defaultSignerTitle",
        "canEmit",
        "blockingReasons",
        "sha256Hash"
      ],
      "properties": {
        "employeeId": { "type": "string" },
        "employeeCode": { "type": "string" },
        "employeeCedula": { "type": "string", "pattern": "^\\d{3}-\\d{7}-\\d{1}$" },
        "employeeFullName": { "type": "string" },
        "jobTitle": { "type": "string" },
        "entryDate": { "type": "string", "format": "date-time" },
        "entryDateFormatted": { "type": "string", "example": "15/03/2021" },
        "entryDateText": { "type": "string", "example": "15 de marzo de 2021" },
        "exitDate": { "type": "string", "format": "date-time" },
        "exitDateFormatted": { "type": "string", "example": "30/11/2024" },
        "exitDateText": { "type": "string", "example": "30 de noviembre de 2024" },
        "lastOrdinarySalary": { "type": "number", "minimum": 0 },
        "salaryType": { "type": "string", "enum": ["MONTHLY", "BIWEEKLY", "WEEKLY", "DAILY", "HOURLY"] },
        "salaryFormattedDop": { "type": "string", "example": "RD$ 45,000.00" },
        "salaryWordsDop": { "type": "string", "example": "CUARENTA Y CINCO MIL PESOS CON 00/100 MONEDA NACIONAL (MENSUAL)" },
        "isTerminated": { "type": "boolean" },
        "hasPendingNotice": { "type": "boolean" },
        "companyName": { "type": "string" },
        "companyRnc": { "type": "string" },
        "companyAddress": { "type": "string" },
        "defaultSignerName": { "type": "string" },
        "defaultSignerTitle": { "type": "string" },
        "canEmit": { "type": "boolean" },
        "blockingReasons": {
          "type": "array",
          "items": { "type": "string" }
        },
        "sha256Hash": { "type": "string", "pattern": "^[a-f0-9]{64}$" }
      }
    }
  }
}
```

#### Respuestas de Error:
- **400 Bad Request**: `{"error": "ID de colaborador inválido o incompleto", "code": "INVALID_EMPLOYEE_ID"}`
- **401 Unauthorized**: `{"error": "Sesión no autenticada", "code": "UNAUTHORIZED"}`
- **403 Forbidden**: `{"error": "No posee privilegios de administración o RRHH", "code": "FORBIDDEN"}`
- **404 Not Found**: `{"error": "Colaborador no encontrado en la empresa", "code": "NOT_FOUND"}`

---

### 5.2. Route Handler de Descarga PDF: `GET /api/admin/empleados/[id]/certificado-salida/pdf`

- **Método**: `GET`
- **Ruta**: `/api/admin/empleados/[id]/certificado-salida/pdf`
- **Autenticación**: Sesión de administración (`requireManager()`).
- **Query Parameters**:
  | Parámetro | Tipo | Requerido | Descripción |
  |---|---|---|---|
  | `signerName` | `string` | No | Nombre del representante de RRHH / patronal firmante. Por defecto: nombre del usuario en sesión o *"Representante de Gestión Humana"*. |
  | `signerTitle` | `string` | No | Cargo del firmante. Por defecto: *"Encargado de Gestión Humana"*. |
  | `issueDateOverride` | `string` | No | Fecha opcional de expedición (ISO-8601). Por defecto: fecha y hora actual en Santo Domingo (UTC-4). |

#### Respuestas HTTP:
- **200 OK (Stream Binario)**:
  - `Content-Type`: `application/pdf`
  - `Content-Disposition`: `inline; filename="Certificado_Art70_[Cedula]_[FechaSalida].pdf"`
  - `Cache-Control`: `no-store, max-age=0`
  - `X-Document-SHA256`: `[hash SHA-256 de 64 caracteres]`
- **400 Bad Request**:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["error", "code"],
  "properties": {
    "error": { "type": "string" },
    "code": { "type": "string", "enum": ["ZERO_SALARY_BLOCKING", "ACTIVE_EMPLOYEE_WITHOUT_TERMINATION", "INVALID_DATA"] }
  }
}
```
- **404 Not Found**: `{"error": "Colaborador no encontrado", "code": "EMPLOYEE_NOT_FOUND"}`

---

### 5.3. Tipado en Capa de Dominio (`src/lib/domain/dgt/exit-certificate-types.ts`)

```typescript
export interface ExitCertificateSigner {
  name: string;
  title: string;
}

export interface ExitCertificateFactualData {
  // Datos Patronales
  companyId: string;
  companyName: string;
  companyRnc: string;
  companyAddress: string;
  companyPhone?: string;

  // Datos del Colaborador (Literal 1 al 4 Art. 70 CT)
  employeeId: string;
  employeeCode: string;
  employeeCedula: string;
  employeeFullName: string;

  // 1. Fecha de Entrada
  hireDate: Date;
  hireDateFormatted: string; // "DD/MM/AAAA"
  hireDateText: string;      // "15 de marzo de 2021"

  // 2. Fecha de Salida
  terminationDate: Date;
  terminationDateFormatted: string; // "DD/MM/AAAA"
  terminationDateText: string;      // "30 de noviembre de 2024"

  // 3. Clase de Trabajo Ejecutado
  jobTitle: string;

  // 4. Salario Devengado en el Último Período
  lastSalaryAmount: number;
  salaryType: 'MONTHLY' | 'BIWEEKLY' | 'WEEKLY' | 'DAILY' | 'HOURLY';
  salaryFormattedDop: string; // "RD$ 45,000.00"
  salaryWordsDop: string;     // "CUARENTA Y CINCO MIL PESOS CON 00/100 MONEDA NACIONAL (MENSUAL)"

  // Control de Expedición
  issueDate: Date;
  issueDateFormatted: string;
  issueDateText: string;
  signer: ExitCertificateSigner;

  // Integridad Criptográfica
  sha256Hash: string;
}

export interface ExitCertificatePreviewResponse {
  success: boolean;
  data?: {
    employeeId: string;
    employeeCode: string;
    employeeCedula: string;
    employeeFullName: string;
    jobTitle: string;
    entryDate: string;
    entryDateFormatted: string;
    entryDateText: string;
    exitDate: string;
    exitDateFormatted: string;
    exitDateText: string;
    lastOrdinarySalary: number;
    salaryType: string;
    salaryFormattedDop: string;
    salaryWordsDop: string;
    isTerminated: boolean;
    hasPendingNotice: boolean;
    companyName: string;
    companyRnc: string;
    companyAddress: string;
    defaultSignerName: string;
    defaultSignerTitle: string;
    canEmit: boolean;
    blockingReasons: string[];
    sha256Hash: string;
  };
  error?: string;
  code?: string;
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Estricto**:
   - Todas las consultas a `Employee`, `ServicePeriod`, `EmploymentContract` y `TerminationNovedad` aplican de forma obligatoria la cláusula `where: { id: employeeId, companyId: session.companyId }`.
   - Si el colaborador pertenece a otra organización o no existe, el endpoint responde `404 Not Found` idéntico, previniendo fugas de información e intentos de escaneo de IDs entre empresas.
2. **Control de Acceso Basado en Roles (RBAC)**:
   - Restringido exclusivamente a directivos y gestores de capital humano (`SUPER_ADMIN`, `ADMIN`, `HR`).
   - Los colaboradores (`EMPLOYEE`) o supervisores sin permisos de RRHH reciben `403 Forbidden` inmediato y no pueden descargar certificados de terceros.
3. **Invariante Criptográfico y No-Repudio Legal**:
   - Cada documento emitido calcula un digest SHA-256 sobre la tupla canónica `{ companyRnc, employeeCedula, hireDate, exitDate, jobTitle, salaryAmount, issueDate }`.
   - Este hash se imprime en la base del documento PDF y se almacena en el registro auditable de la base de datos.
4. **Trazabilidad Inmutable en `AuditLog`**:
   - Se inserta un evento inmutable con:
     * `action`: `"EXIT_CERTIFICATE_ART70_GENERATED"`.
     * `actorId`: ID del usuario administrador que solicitó el certificado.
     * `companyId`: Tenant emisor.
     * `details`: `{ employeeId, cedula, signerName, signerTitle, sha256Hash, timestamp }`.
5. **Gobernanza Financiera Nivel 3**:
   - La funcionalidad opera 100% con recursos en memoria del runtime de Next.js, sin servicios externos de pago (Coste marginal: $0.00 USD).

---

## 7. Plan de Implementación Técnica

### Tareas Asignadas a `backend-dev`:

- [ ] **Tarea 1 (Tipos y Contratos de Dominio)**: Crear `src/lib/domain/dgt/exit-certificate-types.ts` con todas las interfaces de datos fácticos, firmantes y payloads de previsualización.
- [ ] **Tarea 2 (Motor de Extracción Fáctica y Conversión Numérica)**: Crear `src/lib/domain/dgt/exit-certificate-engine.ts`:
  * Extractor de datos a partir de Prisma (`Employee`, `ServicePeriod`, `TerminationNovedad`, `Company`).
  * Invariante legal de pureza fáctica: exclusión de causales de terminación o motivos de baja.
  * Formateo de fechas en DD/MM/AAAA y texto dominicano en zona horaria `America/Santo_Domingo`.
  * Algoritmo determinista de conversión de números a letras para pesos dominicanos (`numberToDominicanWords`).
  * Cálculo de huella criptográfica SHA-256.
- [ ] **Tarea 3 (Compilador Vectorial PDFKit)**: Crear `src/lib/domain/dgt/exit-certificate-pdf.ts`:
  * Generación en memoria de 1 página Letter vertical de alta fidelidad formal.
  * Membrete corporativo patronal, título ministerial del Art. 70 CT, cuerpo formal con los 4 literales obligatorios.
  * Leyenda legal estandarizada de descargo, casillas de firma de RRHH y huella SHA-256.
- [ ] **Tarea 4 (Route Handler de Previsualización)**: Crear `src/app/api/admin/empleados/[id]/certificado-salida/preview/route.ts` con autenticación `requireManager()` y aislamiento multi-tenant.
- [ ] **Tarea 5 (Route Handler de Streaming PDF)**: Crear `src/app/api/admin/empleados/[id]/certificado-salida/pdf/route.ts` con soporte para parámetros de firmante, streaming `application/pdf`, cabecera `Content-Disposition` y registro en `AuditLog`.

### Tareas Asignadas a `frontend-dev`:

- [ ] **Tarea 6 (Modal Accesible `<dialog>` Baseline)**: Crear `src/components/admin/exit-certificate/ExitCertificateModal.tsx`:
  * Primitiva nativa `<dialog>` HTML5 con `.showModal()` y backdrop estilizado.
  * Bento Layout con CSS Container Queries (`@container`) responsivo.
  * Resumen de los 4 literales legales con chips de verificación.
  * Campos configurables para "Nombre del Firmante" y "Cargo del Firmante".
  * Alerta de bloqueo si `salaryAmount <= 0` con inhabilitación del botón CTA.
  * Foco accesible con `focus-visible:ring-2 focus-visible:ring-brand`.
- [ ] **Tarea 7 (Integración en Ficha del Colaborador)**: Modificar `src/app/admin/colaboradores/[id]/page.tsx` para incorporar el botón "Certificado Art. 70 CT" en la cabecera de acciones, visible para empleados inactivos o con terminación procesada.
- [ ] **Tarea 8 (Integración en Tabla de Novedades de Terminación)**: Modificar `src/app/admin/novedades/page.tsx` (o tabla de novedades) para agregar la acción "Certificado Art. 70 CT" en las filas de terminación laboral.

### Tareas Asignadas a `qa-engineer`:

- [ ] **Tarea 9 (Pruebas Unitarias de Motor y Pureza Fáctica)**: Crear `tests/domain/dgt/exit-certificate-engine.test.ts`:
  * Verificar que el payload generado carezca estrictamente de propiedades como `cause`, `reason`, `disciplinaryNote`, `terminationType`.
  * Validar la conversión exacta de montos a letras en español (ej. RD$ 1,500.50 ➔ "MIL QUINIENTOS PESOS CON 50/100 MONEDA NACIONAL").
  * Validar el formateo fáctico de fechas en Santo Domingo (UTC-4).
- [ ] **Tarea 10 (Pruebas de Integración y Seguridad)**: Crear `tests/api/exit-certificate-api.test.ts`:
  * Validar bloqueo 401 para usuarios no autenticados y 403 para rol `EMPLOYEE`.
  * Validar bloqueo 404 para colaboradores de otras empresas (Cross-Tenant Isolation).
  * Validar streaming correcto de PDF con `Content-Type: application/pdf` y generación de inserción en `AuditLog`.
- [ ] **Tarea 11 (Auditoría de Rendimiento y Baseline)**:
  * Medir latencia de compilación PDF verificando que sea inferior a 80 ms.
  * Ejecutar escaneo Baseline en frontend garantizando cero librerías obsoletas de modales.

---

## 8. Riesgos y Consecuencias

| Riesgo Técnico / Legal Identificado | Severidad | Mitigación Arquitectónica |
|---|---|---|
| **Intento de filtración de causal de despido en el documento** | Crítica (Legal) | Invariante estricto en la capa de dominio: `exit-certificate-engine.ts` no acepta ni proyecta ningún atributo de la causal de terminación, garantizando impunidad procesal. |
| **Colaborador con salario en cero o nulo en el sistema** | Alta | Detección preventiva en preview: `canEmit = false` y advertencia visual bloqueante en el modal indicando que debe regularizarse el salario antes de emitir la certificación oficial. |
| **Colaborador activo sin fecha de salida efectiva** | Alta | La interfaz deshabilita la emisión y el backend retorna error `400 ACTIVE_EMPLOYEE_WITHOUT_TERMINATION` si se intenta emitir el certificado sin fecha de término registrada. |
| **Diferencias de huso horario en fechas de ingreso/egreso** | Media | Todas las fechas se normalizan de forma forzada bajo el huso horario oficial dominicano `America/Santo_Domingo` (UTC-4), evitando discrepancias de un día por desfase UTC. |
| **Desbordamiento de texto en cargos muy largos** | Baja | `exit-certificate-pdf.ts` utiliza un layout con cálculo automático de alto de línea y tipografía escalable para albergar denominaciones de puestos extensas dentro de una única página Letter. |
