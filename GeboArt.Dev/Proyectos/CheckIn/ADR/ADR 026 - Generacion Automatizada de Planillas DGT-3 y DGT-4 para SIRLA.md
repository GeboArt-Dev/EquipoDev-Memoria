---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "026"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
p0_backlog: 1
normativa_laboral: "Arts. 620, 621, 622, 623, 624 y 625 del Codigo de Trabajo de la Republica Dominicana (Ley 16-92); Resoluciones Ministeriales DGT-3 y DGT-4; Ley 172-13 sobre Proteccion de Datos Personales"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Planillas-DGT-3-y-DGT-4-SIRLA]]"
---

# ADR 026: Generación Automatizada de Planillas DGT-3 y DGT-4 para SIRLA (Ministerio de Trabajo RD)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P0]]
- **Dominio**: Cumplimiento Laboral Dominicano, Planillas Ministeriales DGT-3 / DGT-4, Portal SIRLA (MT), Validación Pre-vuelo (Módulo 10 JCE), Sanitización CSV RFC 4180, Resúmenes Ejecutivos en PDF con Hash SHA-256
- **Especificación Funcional**: [[Spec - Planillas-DGT-3-y-DGT-4-SIRLA]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Código de Trabajo de la República Dominicana (Ley 16-92) en sus Arts. 620 a 625, en consonancia con los Reglamentos y Resoluciones de aplicación del Ministerio de Trabajo, impone a todo empleador la obligación legal de registrar y remitir formalmente ante el Departamento General de Trabajo (DGT) las relaciones laborales vigentes de su empresa:
  - **Planilla DGT-3 (Personal Fijo)**: Declaración anual jurada que relaciona a todos los trabajadores con contrato por tiempo indefinido activos en la empresa. Su presentación es obligatoria a más tardar el **15 de enero de cada año**, así como dentro de los **primeros 15 días posteriores al inicio de operaciones** para empresas de nueva constitución.
  - **Planilla DGT-4 (Cambios Mensuales de Personal)**: Declaración jurada periódica que notifica las novedades laborales ocurridas durante el mes inmediato anterior:
    1. **Altas ('A')**: Ingreso de nuevos colaboradores.
    2. **Bajas ('B')**: Desvinculaciones laborales definitivas (desahucio, despido, dimisión, mutuo acuerdo o término pactado).
    3. **Modificaciones Salariales ('S')**: Variaciones en el salario ordinario mensual fijo.
    4. **Cambios de Puesto ('P')**: Promociones, reclasificaciones o traslados de cargo.
    Su radicación debe efectuarse indefectiblemente en los **primeros 5 días hábiles** de cada mes calendario.
- `[Seguro]` El Ministerio de Trabajo de la República Dominicana procesa estas declaraciones a través del portal digital **SIRLA (Sistema Integrado de Relaciones Laborales)** mediante carga masiva de archivos planos delimitados por comas (CSV). El portal no provee APIs REST públicas ni Webhooks para integración máquina-a-máquina directa, condicionando la interoperabilidad a la generación estricta de archivos CSV compatibles.
- `[Seguro]` El validador del portal SIRLA aplica reglas de sintaxis inflexibles: cédula dominicana de 11 dígitos sin guiones con Módulo 10 válido, nombres normalizados sin caracteres incompatibles, salarios ordinarios mensuales positivos expresados en formato decimal con punto (`XXXXXX.XX`), fechas en formato `DD/MM/YYYY`, códigos de tipo de movimiento normalizados y denominaciones de puestos coherentes. Un solo registro defectuoso rechaza el lote completo en el portal ministerial.
- `[Seguro]` La exportación de datos tabulares a formato CSV presenta el riesgo de seguridad de **Inyección de Fórmulas CSV (CSV Injection / Formula Injection)**: si un campo de texto (nombres, cargos o notas) inicia con caracteres especiales (`=`, `+`, `-`, `@`, `\t`, `\r`), suites ofimáticas como Microsoft Excel o LibreOffice Calc pueden interpretarlo como una macro ejecutable o fórmula DDE maliciosa. Se requiere sanitización determinista bajo estándar RFC 4180.
- `[Seguro]` Para propósitos de inspección laboral in situ (Art. 433 CT) y archivo probatorio patronal, las empresas requieren un Resumen Ejecutivo oficial en PDF tamaño Letter que certifique la composición de la planilla, desglose de masa salarial mensual, datos patronales (RNC, Razón Social, No. DGT), fecha exacta de corte y un sello criptográfico (Hash SHA-256) que vincule unívocamente el documento impreso con el archivo CSV presentado ante el SIRLA.
- `[Probable]` La falta de un motor de validación previa (Pre-flight Validation) en la aplicación provoca que el 35-50% de las nóminas iniciales sean rebotadas por inconsistencias menores en cédulas o salarios, consumiendo de 4 a 8 horas de rectificación manual por parte de los encargados de Gestión Humana.
- `[Especulando]` La incorporación de previsualización interactiva con badges y semáforos de integridad en CheckIn reducirá a cero las sanciones por depósito extemporáneo o defectuoso conforme al régimen de faltas de los Arts. 675 y siguientes del Código de Trabajo.

---

## 2. Decisión Arquitectónica

Se aprueba el diseño e implementación del subsistema integral de **Generación Automatizada de Planillas DGT-3 y DGT-4 para SIRLA**, estructurado bajo una arquitectura modular desacoplada de cuatro capas: Dominio Puro, Servicios de Formateo y Resumen Vectorial, Server Actions / Route Handlers de Streaming, y Capa de Presentación Baseline React.

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación (Admin UI / Baseline Modern Web)"]
        DGT_SHELL["/admin/reportes/dgt (DgtReportShell)\n- Selector de Planilla (DGT-3 / DGT-4)\n- Selector de Año Fiscal y Mes Calendario\n- Filtro opcional por Sucursal"]
        PREVIEW_TABS["SirlaPreviewTabs (View Transitions API)\n- Tabs DGT-4: Altas, Bajas, Salarios, Puestos, Todos\n- Bento Grid con métricas agregadas y masa salarial"]
        PREFLIGHT_PANEL["SirlaPreflightCard (<dialog> nativo & Container Queries)\n- Semáforo de Integridad (CRITICAL / WARNING / READY)\n- Lista de inconsistencias con enlaces a fichas de empleados"]
        ACTION_BAR["SirlaActionBar\n- Botón Descargar CSV SIRLA (disabled si errores críticos)\n- Botón Descargar Resumen PDF (Letter, SHA-256)"]
    end

    subgraph Actions ["2. Capa de Acciones y Handlers HTTP (Next.js App Router)"]
        SA_PREVIEW["actions.ts: getSirlaPreviewDataAction()\n- Extracción de datos según companyId de sesión\n- Ejecución de pre-flight validation en memoria (< 15 ms)"]
        ROUTE_CSV["GET /api/admin/reportes/dgt/[type]/csv\n- Streaming binario CSV (Content-Disposition: attachment)\n- Sanitización RFC 4180 anti CSV Injection\n- Latency budget: < 50 ms para 1,000 registros"]
        ROUTE_PDF["GET /api/admin/reportes/dgt/[type]/pdf\n- Compilación vectorial PDF (PDFKit)\n- Metadatos patronales, tabla resumen, casilla de sello, SHA-256"]
    end

    subgraph Domain ["3. Capa de Dominio Puro (Determinista e Inmutable)"]
        TYPES["sirla-types.ts\n- Interfaces de registro DGT-3 y DGT-4\n- Tipos de inconsistencias y resultados pre-vuelo"]
        VALIDATOR["sirla-validator.ts\n- Validación de Cédula (Módulo 10 JCE - cedula-rd.ts)\n- Validación de salarios no nulos (> 0) y cargos\n- Reglas de negocio temporales e integridad de bajas"]
        ENGINE["sirla-engine.ts\n- Compilador de líneas CSV SIRLA con codificación UTF-8\n- Normalización de texto (uppercase, remoción de acentos)\n- Neutralización de inyecciones de fórmulas (=, +, -, @)"]
        PDF_SUM["sirla-summary-pdf.ts\n- Motor PDFKit para constancia patronal\n- Cálculo de masa salarial agregada y hash SHA-256"]
    end

    subgraph DB ["4. Capa de Persistencia (PostgreSQL / Prisma Multi-Tenant)"]
        COMP[("Company\n- rnc, name, address, dgtRegistration")]
        EMP[("Employee\n- cedula, firstName, lastName, sex\n- hireDate, salaryAmount, salaryType\n- jobPositionId, jobTitle, branchId, active")]
        JP[("JobPosition\n- title, code, department")]
        BR[("Branch\n- name, address")]
        TN[("TerminationNovedad\n- effectiveDate, type, causeCode, status")]
        AUD[("AuditLog\n- Trazabilidad de generación y exportación")]
    end

    DGT_SHELL --> PREVIEW_TABS
    PREVIEW_TABS --> PREFLIGHT_PANEL
    PREVIEW_TABS --> ACTION_BAR

    DGT_SHELL --> SA_PREVIEW
    ACTION_BAR --> ROUTE_CSV
    ACTION_BAR --> ROUTE_PDF

    SA_PREVIEW --> VALIDATOR
    ROUTE_CSV --> ENGINE
    ROUTE_PDF --> PDF_SUM

    VALIDATOR --> TYPES
    ENGINE --> VALIDATOR
    PDF_SUM --> TYPES

    SA_PREVIEW --> COMP
    SA_PREVIEW --> EMP
    SA_PREVIEW --> JP
    SA_PREVIEW --> BR
    SA_PREVIEW --> TN
    ROUTE_CSV --> AUD
    ROUTE_PDF --> AUD
```

### 2.1 Flujo Secuencial: Carga de Vista Previa, Pre-flight Validation y Descarga Segura

```mermaid
sequenceDiagram
    autonumber
    actor HR as Encargado RRHH / Administrador
    participant UI as /admin/reportes/dgt (UI)
    participant SA as Server Action (getSirlaPreviewDataAction)
    participant Val as sirla-validator.ts
    participant DB as Prisma / PostgreSQL
    participant Route as Route Handler (/api/admin/reportes/dgt/[type]/csv)
    participant Eng as sirla-engine.ts

    HR->>UI: Selecciona Planilla (ej. DGT-3, Año 2027)
    UI->>SA: getSirlaPreviewDataAction({ type: 'DGT3', year: 2027 })
    Note over SA: multi-tenant: companyId forzado de sesión
    SA->>DB: Consulta empleados activos al corte + JobPositions + Branches
    DB-->>SA: Dataset de empleados (N registros)
    SA->>Val: validateSirlaRecords(records, 'DGT3')
    Note over Val: Validación Módulo 10, salarios > 0, puestos, jornadas (< 15 ms)
    Val-->>SA: { isValid: true/false, criticalErrors: [...], warnings: [...] }
    SA-->>UI: Payload de previsualización + estado pre-vuelo + KPIs agregados
    
    alt Hay errores críticos (isValid === false)
        UI->>UI: Despliega alerta roja en Bento Card
        UI->>UI: Botón "Descargar CSV SIRLA" deshabilitado
        HR->>UI: Clic en inconsistencia -> Enlace a ficha de colaborador
    else Validación limpia (isValid === true)
        UI->>UI: Despliega badge verde "Planilla Validada para SIRLA"
        UI->>UI: Habilita botones de descarga CSV y PDF
        HR->>UI: Clic en "Descargar Archivo SIRLA (.csv)"
        UI->>Route: GET /api/admin/reportes/dgt/dgt3/csv?year=2027
        Route->>DB: Re-consulta y auditoría de exportación
        Route->>Eng: buildSirlaCsv(records, 'DGT3', options)
        Note over Eng: Sanitización RFC 4180 anti-inyección CSV (< 50 ms)
        Eng-->>Route: String CSV compilado (UTF-8)
        Route-->>HR: Archivo descargado "DGT3_131123456_2027.csv"
    end
```

---

## 3. Decisión de Stack Visual, UI Baseline y Contratos de Rendimiento

Conforme a la directriz institucional TÊTE 360 y la lección validada `[HV-FE-001]`, la capa de interfaz se construye bajo principios de **Modern Web Guidance** priorizando primitivas nativas del navegador (Baseline: Widely Available) para garantizar máxima velocidad y cero bloatware:

### 3.1 Stack Visual y Componentes UI Autorizados

- **Librería de Componentes y Estilos**: **FlyonUI** + **Tailwind CSS v3.4+**. Provee consistencia semántica con el Design System de CheckIn ya adoptado en los ADRs 016, 019 y 024.
- **Suite de Iconografía Vectorial**: **Lucide React** (`lucide-react`), autorizada para semáforos, alertas, descargas e indicadores de estado (`FileSpreadsheet`, `FileText`, `CheckCircle2`, `AlertTriangle`, `XCircle`, `Download`, `RefreshCw`, `Building2`, `Users`, `DollarSign`).
- **Primitivas Baseline Nativas (Obligatoriedad Estricta - Sin librerías JS pesadas)**:
  1. `<dialog>` **Nativo**: Utilizado para la ventana modal de auditoría de inconsistencias (`SirlaErrorsModal`). Gestiona el foco (`inert`, `autofocus`), backdrop nativo (`::backdrop`), eventos `Escape` y accesibilidad WCAG 2.1 AA sin wrappers de terceros ni polyfills.
  2. **CSS Container Queries (`@container`)**: El panel de previsualización y las tarjetas Bento de métricas utilizan `@container (min-width: 480px)` para reconfigurar el layout de 1 a 4 columnas de forma autónoma según el espacio asignado en el dashboard.
  3. **CSS Subgrid (`grid-template-columns: subgrid`)**: La tabla de previsualización de nómina emplea Subgrid para alinear perfectamente las celdas numéricas, códigos de cédula y nombres sin necesidad de calcular anchos fijos mediante JavaScript.
  4. **View Transitions API (`document.startViewTransition`)**: Transición suave y declarativa al alternar entre las pestañas del DGT-4 (Altas, Bajas, Modificaciones Salariales, Cambios de Puesto) con fallback progresivo para navegadores antiguos.
  5. **Popovers e Indicadores**: Atributo nativo `popover="auto"` para tooltips explicativos de causas legales y reglas ministeriales.

### 3.2 Layout Shell (Bento Grid)

El módulo se ubica en `/admin/reportes/dgt` con la siguiente distribución Bento:
- **Zona Superior (Header & Selector)**: Breadcrumb navegable, selector de tipo de planilla (Toggle DGT-3 / DGT-4), selector de año fiscal / mes calendario, filtro por sucursal y botón de recálculo manual.
- **Zona de Métricas (Bento Row 1)**:
  - Tarjeta 1: Total colaboradores a reportar (con desglose M / F).
  - Tarjeta 2: Masa salarial total proyectada (RD$) y salario promedio mensual.
  - Tarjeta 3: Semáforo de Pre-flight (Verde / Ámbar / Rojo) con contador de registros válidos vs erróneos.
  - Tarjeta 4: Acciones rápidas (Descargar CSV y Descargar Resumen PDF).
- **Zona Central (Bento Row 2)**:
  - En DGT-3: Tabla paginada de personal fijo con búsqueda y filtros por sucursal / puesto.
  - En DGT-4: Barra de navegación con 5 tabs (`Todos`, `Altas (A)`, `Bajas (B)`, `Modificaciones Salariales (S)`, `Cambios de Puesto (P)`) con badges reactivos de conteo.

### 3.3 Contratos de Rendimiento y Latency Budget

- `[Seguro]` **Tiempo de Generación CSV**: La compilación y streaming del archivo CSV para una plantilla de hasta 1,000 colaboradores debe resolverse en **< 50 ms** en memoria (`sirla-engine.ts`).
- `[Seguro]` **Pre-flight Validation**: La evaluación algorítmica de integridad (incluyendo verificación Módulo 10 de cédula dominicana) sobre 1,000 registros debe completarse en **< 15 ms**.
- `[Seguro]` **Tiempo de Respuesta en UI**: El cambio de período o pestaña debe presentar el contenido interactivo en pantalla en **< 200 ms** (gracias a View Transitions y Server Actions optimizadas con selecciones directas de Prisma).
- `[Seguro]` **Generación de Resumen PDF**: Compilación vectorial con PDFKit en **< 800 ms** para hasta 20 páginas de reporte ejecutivo.

---

## 4. Alternativas Descartadas

### Alternativa 1: Exportación mediante librerías pesadas en el cliente (e.g. PapaParse / SheetJS en navegador)
- **Descripción**: Cargar todos los datos crudos en el navegador del cliente y ejecutar la conversión a CSV y la descarga a través de `PapaParse` o `XLSX` (SheetJS) con enlaces `blob:`.
- **Justificación de Descarte**: `[Grounding Memoria: HV-FE-001]`. Introducir librerías pesadas en el bundle de cliente incrementa el tiempo de bloqueo del hilo principal (INP degradado) y aumenta el tamaño de transferencia JS en más de 120 KB innecesarios. Además, realizar la sanitización de inyecciones CSV en el cliente es propenso a elusiones y dificulta la auditoría del log del servidor. Se opta por streaming nativo del servidor vía Route Handlers de Next.js.

### Alternativa 2: Exigir conexión bidireccional por API / WebService con el portal SIRLA
- **Descripción**: Consumir un endpoint SOAP o REST del Ministerio de Trabajo para radicar las planillas de forma automática sin que el usuario descargue archivos.
- **Justificación de Descarte**: `[Seguro]`. El Ministerio de Trabajo de la República Dominicana no dispone actualmente de API pública documentada ni Webhooks para la plataforma SIRLA. Intentar scraping automatizado o automatizaciones con headless browsers violaría los términos de uso ministerial, representaría un punto crítico de fragilidad ante cambios de captcha/DOM y crearía un riesgo legal grave para el empleador. El canal oficial normado es la carga del archivo CSV por el usuario en el portal SIRLA.

### Alternativa 3: Almacenamiento persistente de los archivos CSV generados en Supabase Storage
- **Descripción**: Cada vez que un usuario genera una planilla, guardar físicamente el archivo `.csv` en un bucket S3/Supabase Storage.
- **Justificación de Descarte**: Innecesario y generador de drift de datos. Puesto que los datos maestros residen de forma inmutable y auditada en la base de datos de CheckIn (`Employee`, `ServicePeriod`, `TerminationNovedad`), el archivo CSV y el reporte PDF se generan dinámicamente y bajo demanda en tiempo real. Esto garantiza que la información siempre esté actualizada y ahorra costes y complejidad de sincronización de almacenamiento.

---

## 5. Contratos Técnicos de Dominio, API y Archivos

### 5.1 Estructuras de Dominio (`src/lib/domain/dgt/sirla-types.ts`)

```typescript
// src/lib/domain/dgt/sirla-types.ts

export type SirlaPlanillaType = 'DGT3' | 'DGT4';

export type SirlaMovementType = 
  | 'A' // Alta (Nuevo ingreso)
  | 'B' // Baja (Desvinculación definitiva)
  | 'S' // Salario (Modificación salarial ordinaria)
  | 'P'; // Puesto (Cambio de cargo o promoción)

export interface SirlaEmployeeRecord {
  employeeId: string;
  code: string;
  cedula: string;
  cleanCedula: string;
  firstName: string;
  lastName: string;
  sex: 'M' | 'F';
  nationality: string; // ej. "DOMINICANA" o código ISO
  hireDate: Date;
  jobTitle: string;
  jobPositionCode?: string;
  monthlySalary: number;
  dailyHours: number;
  weeklyHours: number;
  branchName: string;
  branchId?: string;
}

export interface SirlaDgt4MovementRecord extends SirlaEmployeeRecord {
  movementType: SirlaMovementType;
  movementDate: Date;
  // Campos específicos según movementType
  previousSalary?: number;
  newSalary?: number;
  previousJobTitle?: string;
  newJobTitle?: string;
  terminationType?: string;
  legalCauseText?: string;
  novedadNumber?: number;
}

export type SirlaIssueSeverity = 'CRITICAL' | 'WARNING';

export interface SirlaValidationIssue {
  employeeId: string;
  employeeCode: string;
  employeeName: string;
  field: string;
  severity: SirlaIssueSeverity;
  code: 
    | 'INVALID_CEDULA_MOD10'
    | 'EMPTY_CEDULA'
    | 'INVALID_SALARY'
    | 'MISSING_JOB_TITLE'
    | 'INVALID_HIRE_DATE'
    | 'MISSING_MOVEMENT_DETAILS'
    | 'DEFAULT_SCHEDULE_USED'
    | 'FOREIGNER_PASSPORT_NOTICE';
  message: string;
}

export interface SirlaPreflightResult {
  isValid: boolean;
  totalRecords: number;
  validRecordsCount: number;
  criticalIssuesCount: number;
  warningIssuesCount: number;
  issues: SirlaValidationIssue[];
}

export interface SirlaAggregatedMetrics {
  totalEmployees: number;
  maleCount: number;
  femaleCount: number;
  totalMonthlyPayroll: number;
  averageSalary: number;
  // Métricas específicas DGT-4
  altasCount?: number;
  bajasCount?: number;
  salarioChangesCount?: number;
  puestoChangesCount?: number;
}

export interface SirlaPreviewDataPayload {
  planillaType: SirlaPlanillaType;
  periodLabel: string;
  year: number;
  month?: number;
  branchId?: string;
  companyInfo: {
    id: string;
    name: string;
    rnc: string;
    dgtRegistrationNumber?: string;
    address?: string;
  };
  metrics: SirlaAggregatedMetrics;
  preflight: SirlaPreflightResult;
  records: SirlaEmployeeRecord[] | SirlaDgt4MovementRecord[];
}
```

### 5.2 Formato y Layout de Columnas SIRLA (CSV Especificación Ministerial)

#### Planilla DGT-3: Personal Fijo Anual

El archivo delimitado para DGT-3 se genera con codificación **UTF-8 sin BOM**, delimitador por **comas (`,`)** (configurable a punto y coma si la empresa lo requiere en sus opciones), saltos de línea estándar `\r\n` (CRLF) y la siguiente estructura de 10 columnas:

| # | Columna | Tipo | Longitud / Formato | Regla de Negocio / Transformación | Ejemplo |
|---|---|---|---|---|---|
| 1 | `Cedula` | Numérico | 11 caracteres | 11 dígitos sin guiones ni espacios. Validación Módulo 10. | `00112345678` |
| 2 | `Nombres` | Alfanumérico | Hasta 60 caracteres | Mayúsculas, sin acentos ni diacríticos. Sanitizado contra fórmulas. | `JUAN ALBERTO` |
| 3 | `Apellidos` | Alfanumérico | Hasta 60 caracteres | Mayúsculas, sin acentos. Sanitizado contra fórmulas. | `PEREZ RODRIGUEZ` |
| 4 | `Sexo` | Carácter | 1 carácter (`M` o `F`) | Normalizado a `M` (Masculino) o `F` (Femenino). | `M` |
| 5 | `Nacionalidad` | Alfanumérico | Hasta 30 caracteres | Mayúsculas. Por defecto `DOMINICANA`. | `DOMINICANA` |
| 6 | `FechaIngreso` | Fecha | `DD/MM/YYYY` | Fecha formal de ingreso del colaborador (`hireDate`). | `15/02/2024` |
| 7 | `Cargo` | Alfanumérico | Hasta 80 caracteres | Título de la posición asignada (`JobPosition` o `jobTitle`). | `ANALISTA DE CONTABILIDAD` |
| 8 | `Salario` | Decimal | `XXXXXX.XX` | Salario ordinario mensual. Punto como separador decimal. Sin comas. | `45000.00` |
| 9 | `Horario` | Alfanumérico | Hasta 50 caracteres | Detalle del turno o jornada ordinaria (ej. "L-V 08:00-17:00"). | `L-V 08:00-17:00 S 08:00-12:00` |
| 10 | `Sucursal` | Alfanumérico | Hasta 60 caracteres | Denominación del establecimiento o centro de trabajo. | `SEDE PRINCIPAL PIANTINI` |

#### Planilla DGT-4: Cambios Mensuales en Planilla

Estructura de 12 columnas para reflejar las novedades ocurridas en el mes calendario anterior:

| # | Columna | Tipo | Formato | Descripción |
|---|---|---|---|---|
| 1 | `TipoMovimiento` | Carácter | `A`, `B`, `S`, `P` | `A`: Alta, `B`: Baja, `S`: Modificación Salarial, `P`: Cambio de Puesto. |
| 2 | `FechaMovimiento` | Fecha | `DD/MM/YYYY` | Fecha efectiva del cambio o inicio/término laboral. |
| 3 | `Cedula` | Numérico | 11 dígitos | Cédula dominicana limpia (11 dígitos). |
| 4 | `Nombres` | Alfanumérico | Mayúsculas | Nombres del trabajador sanitizados. |
| 5 | `Apellidos` | Alfanumérico | Mayúsculas | Apellidos del trabajador sanitizados. |
| 6 | `Sexo` | Carácter | `M` o `F` | Sexo biológico. |
| 7 | `Nacionalidad` | Alfanumérico | Mayúsculas | Nacionalidad legal. |
| 8 | `CargoActual` | Alfanumérico | Mayúsculas | Cargo vigente tras el movimiento (o cargo al momento de la baja). |
| 9 | `CargoAnterior` | Alfanumérico | Mayúsculas | Cargo anterior (aplica para `P`, vacío en otros). |
| 10 | `SalarioActual` | Decimal | `XXXXXX.XX` | Salario ordinario mensual vigente resultante. |
| 11 | `SalarioAnterior` | Decimal | `XXXXXX.XX` | Salario anterior (aplica para `S`, vacío en otros). |
| 12 | `CausaBaja` | Alfanumérico | Texto descriptivo | Causa legal de la terminación (solo para `B`, ej: `DESAHUCIO PATRONAL ART. 75 CT`). |

### 5.3 Reglas de Sanitización de Inyecciones CSV (RFC 4180 + Excel Defense)

En `sirla-engine.ts`, todo valor de columna de tipo texto pasa por la siguiente función de sanitización determinista:

```typescript
// Sanitización contra CSV Injection (Formula Injection)
export function sanitizeCsvField(value: string | number | null | undefined): string {
  if (value === null || value === undefined) return '';
  let str = String(value).trim();

  // Si inicia con caracteres de ejecución de fórmulas (=, +, -, @, \t, \r), prefijar con comilla simple '
  if (/^[=+\-@\t\r]/.test(str)) {
    str = `'${str}`;
  }

  // Si contiene comas, comillas dobles o saltos de línea, envolver entre comillas y duplicar comillas
  if (/[",\n\r]/.test(str)) {
    str = `"${str.replace(/"/g, '""')}"`;
  }

  return str;
}
```

### 5.4 Contratos de Server Actions (`src/app/admin/reportes/dgt/actions.ts`)

```typescript
// Server Action: Consulta y validación de vista previa
export async function getSirlaPreviewDataAction(input: {
  planillaType: 'DGT3' | 'DGT4';
  year: number;
  month?: number; // Obligatorio para DGT4 (1-12)
  branchId?: string; // Opcional para filtrar por sucursal
}): Promise<{
  success: boolean;
  data?: SirlaPreviewDataPayload;
  error?: string;
}>;
```

### 5.5 Contratos de Endpoints de Streaming HTTP (Route Handlers)

#### 1. Descarga de Archivo CSV SIRLA
- **Ruta**: `GET /api/admin/reportes/dgt/[type]/csv` (donde `type` es `dgt3` o `dgt4`)
- **Query Params**:
  - `year`: número entero (ej. `2027`)
  - `month`: número entero (1-12, requerido si `type === 'dgt4'`)
  - `branchId`: string UUID opcional
- **Headers de Respuesta**:
  - `Content-Type: text/csv; charset=utf-8`
  - `Content-Disposition: attachment; filename="DGT3_131123456_2027.csv"`
  - `Cache-Control: no-store, max-age=0`
- **Códigos HTTP**:
  - `200 OK`: Archivo CSV generado correctamente.
  - `400 Bad Request`: Parámetros inválidos o validación pre-vuelo fallida con errores críticos bloqueantes.
  - `401 Unauthorized`: Sesión no iniciada.
  - `403 Forbidden`: Usuario sin rol `ADMIN` o `HR`.
  - `404 Not Found`: No se encontraron registros de la empresa.

#### 2. Descarga de Resumen Ejecutivo en PDF
- **Ruta**: `GET /api/admin/reportes/dgt/[type]/pdf`
- **Query Params**: idénticos al endpoint CSV.
- **Headers de Respuesta**:
  - `Content-Type: application/pdf`
  - `Content-Disposition: inline; filename="Resumen_DGT3_131123456_2027.pdf"`
  - `X-Sirla-File-SHA256`: Hash criptográfico SHA-256 del contenido CSV asociado.

---

## 6. Seguridad, Aislamiento Multi-Tenant y Compliance

1. **Aislamiento Multi-Tenant Estricto**:
   - `companyId` se extrae exclusivamente del contexto de la sesión de autenticación validada (`const session = await auth(); const companyId = session.user.companyId;`).
   - Ningún parámetro de URL o body puede suministrar o sobreescribir el `companyId`.
   - Si un usuario intenta consultar datos de otra empresa, el sistema responde con HTTP 404 (ocultamiento de existencia de recursos ajenos).
2. **Autorización Basada en Roles (RBAC)**:
   - Acceso restringido exclusivamente a roles `ADMIN` y `HR` (`requireRole(['ADMIN', 'HR'])`).
   - Roles de `SUPERVISOR` y `EMPLOYEE` son rechazados con HTTP 403 Forbidden.
3. **Protección de Datos Personales y Salarios (Ley 172-13)**:
   - Los datos salariales y de identificación son procesados en memoria del servidor sin quedar expuestos en logs de consola ni en cachés públicas.
   - Las conexiones de descarga se efectúan exclusivamente sobre TLS 1.3 con cabeceras `Cache-Control: no-store`.
4. **No-Repudio y Auditoría Integral**:
   - Cada descarga de archivo CSV y PDF genera un registro en la tabla `AuditLog` detallando: `userId`, `companyId`, `action: 'DGT_EXPORT'`, `metadata: { type: 'DGT3', year: 2027, recordsCount: 45, sha256: '...' }`.
   - El hash SHA-256 impreso en el PDF garantiza que la empresa pueda demostrar ante un inspector de trabajo que el resumen físico coincide exactamente con el archivo binario depositado en SIRLA.

---

## 7. Plan de Implementación Ordenado y Asignación de Roles

La implementación se ejecuta en 4 fases ordenadas y sin dependencias circulares:

```mermaid
flowchart LR
    F1["Fase 1: Capa de Dominio\n(sirla-types, validator, engine, pdf)"] --> F2["Fase 2: Server Actions y Handlers\n(actions.ts, streaming endpoints)"]
    F2 --> F3["Fase 3: Interfaz Baseline\n(DgtReportShell, Bento Tabs, Dialog)"]
    F3 --> F4["Fase 4: Certificación y QA\n(Unit tests, E2E, legacy-scan)"]
```

### Tareas Asignadas a `backend-dev`
- [ ] **T-BE-01**: Crear `src/lib/domain/dgt/sirla-types.ts` con todas las interfaces de datos, enums y tipos de inconsistencias.
- [ ] **T-BE-02**: Implementar `src/lib/domain/dgt/sirla-validator.ts` integrando la validación de Cédula Dominicana (`src/lib/domain/cedula-rd.ts` - Módulo 10 JCE), integridad de salarios (`salaryAmount > 0`), puestos (`JobPosition` o `jobTitle`), fechas de ingreso y reglas temporales.
- [ ] **T-BE-03**: Implementar `src/lib/domain/dgt/sirla-engine.ts` con la lógica de serialización de líneas CSV, normalización a mayúsculas, remoción de acentos y función de neutralización de inyecciones de fórmulas CSV conforme a RFC 4180.
- [ ] **T-BE-04**: Implementar `src/lib/domain/dgt/sirla-summary-pdf.ts` utilizando PDFKit: tamaño Letter, membrete institucional, RNC patronal, desglose de masa salarial, casilla de sello ministerial y cálculo de hash SHA-256.
- [ ] **T-BE-05**: Crear Server Actions en `src/app/admin/reportes/dgt/actions.ts` (`getSirlaPreviewDataAction`) con consultas optimizadas en Prisma filtrando empleados activos para DGT-3 y `TerminationNovedad` + cambios para DGT-4.
- [ ] **T-BE-06**: Implementar Route Handlers de streaming en `src/app/api/admin/reportes/dgt/[type]/csv/route.ts` y `src/app/api/admin/reportes/dgt/[type]/pdf/route.ts` con validación estricta de sesión multi-tenant y auditoría en `AuditLog`.

### Tareas Asignadas a `frontend-dev`
- [ ] **T-FE-01**: Diseñar y maquetar el layout principal en `src/app/admin/reportes/dgt/page.tsx` (`DgtReportShell`) con Bento Grid responsivo, breadcrumb y selector superior de planilla.
- [ ] **T-FE-02**: Construir el componente de pestañas interactivas `SirlaPreviewTabs` con View Transitions API nativa para navegar entre las vistas de DGT-3 y los 4 tipos de movimientos de DGT-4 (Altas, Bajas, Salarios, Puestos) con badges numéricos.
- [ ] **T-FE-03**: Implementar el modal accesible `<dialog>` nativo (`SirlaErrorsModal`) para la auditoría interactiva de inconsistencias pre-vuelo con enlaces de navegación directa para corregir la ficha del empleado afectado.
- [ ] **T-FE-04**: Implementar la barra de acciones fijada `SirlaActionBar` con estados reactivos (`disabled` si existen inconsistencias críticas) y botones de descarga directa con spinners accesibles durante la compilación.
- [ ] **T-FE-05**: Aplicar Container Queries (`@container`) en las tarjetas Bento de métricas salariales para visualización óptima en pantallas móviles, tablets y monitores de escritorio.

### Tareas Asignadas a `qa-engineer`
- [ ] **T-QA-01**: Desarrollar suite de pruebas unitarias para `sirla-validator.ts` verificando:
  - Detección precisa de cédulas falsas o con Módulo 10 erróneo.
  - Bloqueo ante salarios nulos o cero.
  - Validación de fechas de novedades en DGT-4.
- [ ] **T-QA-02**: Desarrollar pruebas unitarias para `sirla-engine.ts` evaluando casos extremos de CSV Injection (valores que inician con `=`, `+`, `-`, `@`, comillas embebidas y caracteres especiales).
- [ ] **T-QA-03**: Pruebas de integración de endpoints de descarga verificando encabezados HTTP, aislamiento multi-tenant cruzado (intento de descarga con ID ajeno -> 404/403) y tiempo de respuesta (< 50 ms para 1,000 registros).
- [ ] **T-QA-04**: Ejecutar escaneo obligatorio con `npx modern-web-guidance@latest legacy-scan .` para certificar la ausencia de librerías JS obsoletas y documentar el informe en `Implementacion/Certificado-Doble-QA.md`.

---

## 8. Riesgos, Mitigaciones y Consecuencias

### Consecuencias Positivas
- **Cumplimiento Legal Dominicano Automatizado**: Mitigación total del riesgo de sanciones por presentación tardía o defectuosa ante el Ministerio de Trabajo bajo los Arts. 620+ y 675+ del Código de Trabajo.
- **Ahorro de Tiempo Radical**: Disminución superior al 90% en la carga operativa de RRHH al erradicar la transcripción manual de nóminas a planillas de Excel para SIRLA.
- **Calidad de Datos Garantizada**: El motor de Pre-flight Validation garantiza que el 100% de los archivos descargados sean sintácticamente válidos antes de su depósito en el portal SIRLA.
- **Rendimiento de Vanguardia y Arquitectura Limpia**: Adopción de estándares Baseline de la plataforma web sin librerías superfluas en el cliente.
- **No-Repudio Patronal**: Respaldo documental sellado en PDF con huella criptográfica SHA-256 para archivo físico e inspecciones laborales.

### Consecuencias Negativas y Mitigaciones
- **Riesgo 1: Colaboradores extranjeros con pasaporte que no poseen Cédula Dominicana**:
  - *Impacto*: El validador Módulo 10 rechazaría a colaboradores extranjeros con permiso legal de trabajo.
  - *Mitigación*: `sirla-validator.ts` clasifica la ausencia de cédula con Módulo 10 como advertencia informativa (`WARNING`) en caso de que el colaborador esté tipificado explícitamente como extranjero con documento de identidad alternativo registrado, emitiendo una guía contextual para la carga ministerial de pasaportes.
- **Riesgo 2: Variaciones en la parametrización de delimitadores en SIRLA (coma vs punto y coma)**:
  - *Impacto*: Algunas versiones de navegadores o configuraciones regionales en SIRLA pueden interpretar mejor el punto y coma (`;`).
  - *Mitigación*: Se incorpora un switch de configuración rápida en la cabecera de exportación de CheckIn que permite alternar entre delimitador por coma (`,`) y punto y coma (`;`), persistiendo la preferencia en la configuración de la empresa.
- **Riesgo 3: Modificaciones de salario ocurridas a mitad de mes**:
  - *Impacto*: Duda sobre qué salario reflejar en el DGT-4.
  - *Mitigación*: Conforme a la práctica laboral y los Reglamentos del Ministerio de Trabajo, se toma el salario ordinario mensual fijo vigente pactado al cierre del período de reporte.

---

## 9. Registro de Aprobación y Gobernanza

- **Arquitecto de Software**: Equipo-Dev (Tête Creative Agency)
- **Metodología**: RESPIRA® (Etapa S - Sistema) / Directrices TÊTE 360
- **Aprobación de Arquitectura**: Pendiente de Aprobación Formal del Dueño / CEO
