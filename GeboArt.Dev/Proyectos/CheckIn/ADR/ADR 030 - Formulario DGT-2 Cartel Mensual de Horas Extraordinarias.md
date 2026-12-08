---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "030"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
p1_backlog: 7
normativa_laboral: "Arts. 203, 204 y 205 del Codigo de Trabajo de la Republica Dominicana (Ley 16-92); Reglamento 258-93 (Art. 34); Resoluciones Ministeriales DGT-2; Ley 172-13 sobre Proteccion de Datos Personales"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Formulario-DGT-2-Horas-Extras]]"
---

# ADR 030: Formulario DGT-2 — Cartel Mensual de Horas Extraordinarias (Arts. 203, 204 y 205 del Código de Trabajo RD)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P1]]
- **Dominio**: Cumplimiento Laboral Dominicano, Horas Suplementarias y Extraordinarias, Formulario DGT-2, Portal SIRLA (MT), Sanitización CSV RFC 4180, Generación Vectorial PDF con Hash SHA-256
- **Especificación Funcional**: [[Spec - Formulario-DGT-2-Horas-Extras]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Código de Trabajo de la República Dominicana (Ley 16-92) en sus Artículos 203, 204 y 205, en articulación con el Reglamento de Aplicación 258-93 (Art. 34), regula imperativamente el régimen de compensación y publicidad del trabajo suplementario y extraordinario:
  - **Art. 203 CT**: Las horas laboradas en exceso de la jornada pactada o legal ordinaria (hasta 68 horas a la semana) se consideran horas suplementarias y deben pagarse con un recargo del **treinta y cinco por ciento (35%)** sobre el valor de la hora normal ordinaria (`VHN * 1.35`).
  - **Art. 204 CT**: El trabajo suplementario nocturno (21:00 a 07:00) combina el recargo nocturno del 15% con el extraordinario (factor `1.35 * 1.15 = 1.5525`). Cuando la jornada sobrepase las 68 horas semanales, las horas excedentes devengan un recargo del **cien por ciento (100%)** sobre el valor de la hora normal (`VHN * 2.00`).
  - **Art. 205 CT**: Las horas prestadas durante los días de descanso semanal obligatorio o en días declarados legalmente como feriados no laborables se compensan indefectiblemente con un aumento del **cien por ciento (100%)** sobre el valor de la hora normal (`VHN * 2.00`).
- `[Seguro]` El factor divisor legal obligatorio según el Reglamento 258-93 para determinar el Valor Hora Normal (VHN) a partir del salario mensual ordinario es `23.83` días comerciales por `8` horas de jornada normal diaria, totalizando **190.64 horas/mes** (`VHN = SalarioMensual / 190.64`), implementado ya en `src/lib/domain/rd-rules.ts`.
- `[Seguro]` La Dirección General de Trabajo (DGT) y el Ministerio de Trabajo exigen a todo empleador la elaboración y fijación mensual en cartelera visible (así como su depósito cuando sea requerido o reportado a través del portal SIRLA) del **Formulario DGT-2: Cartel Mensual de Horas Extraordinarias**, contentivo de la nómina de colaboradores que devengaron recargos por horas suplementarias o extraordinarias en el mes calendario anterior.
- `[Seguro]` La persistencia de datos en CheckIn registra de manera desacoplada los marcajes fácticos (`Punch`) y la liquidación contable en nómina (`PayrollPeriod` y `PayrollItem`), donde ya se calculan con exactitud los campos `overtime35Hours`, `overtime35Amount`, `overtime100Hours`, `overtime100Amount`, `holidayHours` y `holidayAmount`.
- `[Seguro]` Las exportaciones a hojas de cálculo masivas conllevan el riesgo de **Inyección de Fórmulas CSV (CSV Injection / Formula Injection)** cuando los campos alfanuméricos inician con `=`, `+`, `-`, `@`. Se requiere neutralización bajo RFC 4180 mediante prefijado de comilla simple (`'`).
- `[Probable]` La ausencia de una herramienta unificada para generar el Formulario DGT-2 obliga a los encargados de Recursos Humanos a invertir entre 2 y 4 horas mensuales en consolidar quincenas de nómina en Excel, incurriendo frecuentemente en diferencias de redondeo o multas administrativas tipificadas en el Art. 675 del Código de Trabajo.
- `[Especulando]` Centralizar la emisión de DGT-2 en `/admin/reportes/dgt` con Bento Grid interactivo y exportación dual (CSV estandarizado para SIRLA y PDF imprimible con casilla de sello) garantizará 100% de cumplimiento patronal ante inspecciones de trabajo in situ.

---

## 2. Decisión Arquitectónica

Se aprueba el diseño y construcción del subsistema integral para el **Formulario DGT-2: Cartel Mensual de Horas Extraordinarias**, desacoplado en cuatro capas: Capa de Presentación Baseline Web, Capa de Acciones y Route Handlers HTTP, Capa de Dominio Puro DGT-2 y Capa de Persistencia Prisma / PostgreSQL.

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación (Admin UI / Baseline Modern Web)"]
        DGT_SHELL["/admin/reportes/dgt (DgtReportShell)\n- Segmented Control: DGT-3 | DGT-4 | DGT-2\n- Selectores de Período: Año y Mes Calendario\n- Filtro reactivo por Sucursal"]
        BENTO_GRID["Dgt2BentoGrid (@container CSS Queries)\n- Card 1: Colaboradores con Horas Extras\n- Card 2: Total Horas Suplementarias (35%)\n- Card 3: Total Horas Extraordinarias/Feriados (100%)\n- Card 4: Masa Salarial Total de Horas Extras (RD$)"]
        DATA_TABLE["Dgt2DataTable (CSS Subgrid & Virtual Filtering)\n- Columnas: Cédula, Nombre, Cargo, Salario Ord., H35%, $35%, H100%, $100%, Total RD$\n- Búsqueda en tiempo real (< 100 ms) sin re-fetch"]
        ACTIONS_BAR["Dgt2ActionBar\n- Botón Descargar CSV (SIRLA / DGT RFC 4180)\n- Botón Descargar Reporte PDF (Letter, SHA-256, Sello DGT)"]
    end

    subgraph Actions ["2. Capa de Acciones y Handlers HTTP (Next.js App Router)"]
        SA_PREVIEW["actions.ts: getDgt2PreviewDataAction()\n- Extracción multi-tenant por companyId de sesión\n- Consolidación en memoria de nóminas del mes (< 50 ms)\n- Detección de nóminas DRAFT / preliminares"]
        ROUTE_CSV["GET /api/admin/reportes/dgt/dgt-2/csv\n- Streaming plano text/csv con cabeceras estrictas\n- Sanitización RFC 4180 anti-inyección de fórmulas"]
        ROUTE_PDF["GET /api/admin/reportes/dgt/dgt-2/pdf\n- Generación vectorial PDF (Letter con PDFKit)\n- Membrete, RNC, No. DGT, desglose, SHA-256 y casilla ministerial"]
    end

    subgraph Domain ["3. Capa de Dominio Puro (Determinista e Inmutable)"]
        D2_TYPES["dgt2-types.ts\n- Interfaces Dgt2Record, Dgt2Summary, Dgt2Filter\n- Contratos de payload serializable para RSC"]
        D2_ENGINE["dgt2-engine.ts\n- Extractor y consolidador mensual de PayrollItem\n- Conversión de factores RD (190.64 h/mes, recargos 35% y 100%)\n- Compilador CSV con neutralización (=, +, -, @)"]
        D2_PDF["dgt2-pdf.ts\n- Motor PDFKit para Cartel Oficial de Horas Extras\n- Resumen ejecutivo, tabla tabulada y casilla de recepción DGT"]
    end

    subgraph DB ["4. Capa de Persistencia (PostgreSQL / Prisma Multi-Tenant)"]
        COMPANY[("Company\n- id, name, rnc, address, phone")]
        PERIOD[("PayrollPeriod\n- companyId, startDate, endDate, status, frequency")]
        ITEM[("PayrollItem\n- employeeId, baseSalary, hourlyRate\n- overtime35Hours, overtime35Amount\n- overtime100Hours, overtime100Amount\n- holidayHours, holidayAmount")]
        EMPLOYEE[("Employee\n- cedula, firstName, lastName, jobTitle, salaryAmount")]
        AUDIT[("AuditLog\n- Trazabilidad inmutable de exportaciones")]
    end

    DGT_SHELL --> BENTO_GRID
    BENTO_GRID --> DATA_TABLE
    DATA_TABLE --> ACTIONS_BAR

    DGT_SHELL --> SA_PREVIEW
    ACTIONS_BAR --> ROUTE_CSV
    ACTIONS_BAR --> ROUTE_PDF

    SA_PREVIEW --> D2_ENGINE
    ROUTE_CSV --> D2_ENGINE
    ROUTE_PDF --> D2_PDF

    D2_ENGINE --> D2_TYPES
    D2_PDF --> D2_TYPES

    SA_PREVIEW --> COMPANY
    SA_PREVIEW --> PERIOD
    PERIOD --> ITEM
    ITEM --> EMPLOYEE
    ROUTE_CSV --> AUDIT
    ROUTE_PDF --> AUDIT
```

### 2.1 Flujo Secuencial: Consulta, Previsualización y Descarga Segura de DGT-2

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrador / Encargado RRHH
    participant UI as /admin/reportes/dgt (UI)
    participant SA as Server Action (getDgt2PreviewDataAction)
    participant Eng as dgt2-engine.ts
    participant DB as Prisma / PostgreSQL
    participant RouteCSV as GET /api/admin/reportes/dgt/dgt-2/csv
    participant RoutePDF as GET /api/admin/reportes/dgt/dgt-2/pdf
    participant PDFEng as dgt2-pdf.ts

    Admin->>UI: Selecciona pestaña "DGT-2: Horas Extras" (Mes: 10, Año: 2026)
    UI->>SA: getDgt2PreviewDataAction({ year: 2026, month: 10, branchId: 'all' })
    Note over SA: multi-tenant estricto: companyId forzado desde sesión
    SA->>DB: Consulta PayrollPeriods que intersecan Octubre 2026 con items de horas extras
    DB-->>SA: Lote de PayrollItems vinculados a Employee, Branch y JobPosition
    SA->>Eng: consolidateDgt2MonthlyRecords(payrollItems, year, month)
    Note over Eng: Consolidación por colaborador, cómputo VHN legal y suma de 35% y 100% (< 50 ms)
    Eng-->>SA: { records: Dgt2Record[], summary: Dgt2Summary }
    SA-->>UI: Payload de previsualización serializable (RSC)
    UI->>UI: Renderiza Bento Grid de 4 KPIs y tabla reactiva

    alt Descarga de Archivo Delimitado CSV (SIRLA / DGT)
        Admin->>UI: Clic en "Descargar CSV (SIRLA)"
        UI->>RouteCSV: GET /api/admin/reportes/dgt/dgt-2/csv?year=2026&month=10
        RouteCSV->>DB: Consulta companyId de sesión + re-extracción
        RouteCSV->>Eng: generateDgt2Csv(records)
        Note over Eng: Sanitización RFC 4180 anti-formula injection (< 20 ms)
        Eng-->>RouteCSV: Contenido CSV UTF-8 sin BOM
        RouteCSV-->>Admin: Descarga DGT2_131123456_202610.csv (Cache-Control: no-store)
    else Descarga de Cartel Oficial Imprimible PDF
        Admin->>UI: Clic en "Descargar Resumen PDF"
        UI->>RoutePDF: GET /api/admin/reportes/dgt/dgt-2/pdf?year=2026&month=10
        RoutePDF->>DB: Consulta datos patronales + re-extracción
        RoutePDF->>PDFEng: generateDgt2Pdf(company, period, records, summary)
        Note over PDFEng: Compilación Letter, cálculo hash SHA-256 y casilla de sello DGT (< 800 ms)
        PDFEng-->>RoutePDF: Buffer PDF binario
        RoutePDF-->>Admin: Descarga DGT2_131123456_202610.pdf (application/pdf)
    end
```

### 2.2 Componentes Afectados y Archivos a Crear / Modificar

| Acción | Archivo | Responsabilidad Arquitectónica |
|---|---|---|
| **Crear** | `src/lib/domain/dgt/dgt2-types.ts` | Definición de tipos inmutables (`Dgt2Record`, `Dgt2Summary`, `Dgt2PreviewPayload`, filtros). |
| **Crear** | `src/lib/domain/dgt/dgt2-engine.ts` | Extracción de períodos, consolidación mensual multi-nómina, factor VHN 190.64 y generador CSV RFC 4180. |
| **Crear** | `src/lib/domain/dgt/dgt2-pdf.ts` | Generador vectorial de Cartel Mensual PDFKit tamaño Letter con huella SHA-256 y casillas oficiales de sello. |
| **Crear** | `src/app/api/admin/reportes/dgt/dgt-2/csv/route.ts` | Endpoint HTTP streaming de descarga CSV con sanitización y cabeceras de no-caché. |
| **Crear** | `src/app/api/admin/reportes/dgt/dgt-2/pdf/route.ts` | Endpoint HTTP streaming de descarga PDF oficial con auditoría en `AuditLog`. |
| **Modificar** | `src/app/admin/reportes/dgt/actions.ts` | Adición de `getDgt2PreviewDataAction` y soporte unificado de tipo `'DGT2'` en la acción de previsualización. |
| **Modificar** | `src/app/admin/reportes/dgt/sirla-dashboard.tsx` | Inclusión de tab "DGT-2: Horas Extras", Bento Grid de 4 métricas `@container` y tabla analítica interactiva. |
| **Modificar** | `src/app/admin/reportes/dgt/page.tsx` | Ajuste de metadatos, textos del encabezado y prefetching inicial. |

---

## 3. Decisión de Stack Visual, UI Baseline y Contratos de Rendimiento

Siguiendo el estándar de modernización visual de CheckIn y la directriz `[HV-FE-001]`, la arquitectura de frontend se fundamenta en las capacidades nativas de la web moderna (Baseline: Widely Available):

### 3.1 Stack Visual Autorizado

- **Librería de Componentes y Estilos**: **FlyonUI** + **Tailwind CSS v3.4+**. Preserva la coherencia visual con el Design System adoptado en los ADRs 016, 019, 024 y 026.
- **Suite de Iconografía Vectorial**: **Lucide React** (`lucide-react`), autorizada expresamente para métricas y acciones:
  - `Clock`, `Coins`, `Users`, `FileSpreadsheet`, `FileText`, `AlertCircle`, `CheckCircle2`, `Download`, `Search`, `Building2`.
- **Primitivas Nativas Baseline (Sin dependencias externas JS)**:
  1. **CSS Container Queries (`@container`)**: El Bento Grid de 4 tarjetas de horas extras utiliza `@container (min-width: 520px)` y `@container (min-width: 900px)` para transicionar orgánicamente de 1 a 4 columnas según el ancho del panel sin acoplamiento a media queries de ventana.
  2. **`<dialog>` Nativo**: Modal accesible para detalles de auditoría o avisos de nóminas en borrador (`isPreliminary`).
  3. **CSS Subgrid (`grid-template-columns: subgrid`)**: Alineación matemática estricta de las 10 columnas numéricas del cartel de horas extras.
  4. **View Transitions API**: Transición suave al alternar entre DGT-3, DGT-4 y DGT-2 con fallback elegante para navegadores sin soporte.

### 3.2 Layout Shell Bento Grid en DGT-2

El módulo en `/admin/reportes/dgt` incorpora:
- **Selector de Planilla Segmentado**: Tres opciones accesibles mediante teclado:
  1. `DGT-3: Personal Fijo` (Anual)
  2. `DGT-4: Novedades de Personal` (Mensual)
  3. `DGT-2: Horas Extras` (Mensual)
- **Barra de Filtros**: Selector de Año, Selector de Mes calendario (Enero a Diciembre) y Selector de Sucursal.
- **Bento Grid de 4 Tarjetas Métricas**:
  1. **Colaboradores Beneficiarios**: Total de empleados únicos con horas extras > 0 en el mes.
  2. **Total Horas Suplementarias (35%)**: Sumatoria de horas diurnas al 35% (formato `XX.XX h`).
  3. **Total Horas Extraordinarias / Feriados (100%)**: Sumatoria de horas al 100% (exceso de 68h + feriados laborados).
  4. **Masa Salarial Horas Extras (RD$)**: Suma total devengada en RD$, formateada según estándar monetario local.
- **Tabla Analítica con Búsqueda Inmediata**: Búsqueda reactiva por Cédula, Nombres o Cargo resolviendo en < 100 ms en memoria del cliente sin petición de red adicional.

### 3.3 Contratos de Rendimiento y Latency Budget

- `[Seguro]` **Extracción y Consolidación en Memoria**: < **50 ms** para procesar hasta 500 colaboradores con múltiples nóminas quincenales en el mes calendario (`dgt2-engine.ts`).
- `[Seguro]` **Streaming Plano CSV**: < **20 ms** para generar y transmitir el archivo CSV sanitizado RFC 4180.
- `[Seguro]` **Compilación Vectorial PDF**: < **800 ms** para compilar el documento en PDFKit con membrete patronal, tabla paginada y huella SHA-256.
- `[Seguro]` **Tiempo de Respuesta en UI (INP / LCP)**: < **150 ms** al cambiar de período o filtrar sucursales.

---

## 4. Alternativas Descartadas

### Alternativa 1: Computar horas extras directamente desde ponches brutos (`Punch`) al momento de generar el DGT-2
- **Descripción**: Ignorar las nóminas liquidadas y recalcular en tiempo de ejecución las horas extras analizando todos los marcajes de entrada y salida del mes.
- **Justificación de Descarte**: `[Seguro]`. La nómina cerrada (`PayrollPeriod` y `PayrollItem`) es el registro contable y probatorio legal vinculante de la empresa. En nómina ocurren procesos de aprobación, justificaciones, tolerancias y revisiones supervisoras que pueden diferir de los marcajes crudos. Recalcular horas extras al vuelo provocaría un desfase financiero y fiscal entre lo efectivamente pagado en la nómina bancaria / TSS y lo reportado a la DGT. La única fuente de verdad contable para el DGT-2 es la agregación de `PayrollItem`, manteniendo `Punch` como respaldo de auditoría subyacente.

### Alternativa 2: Almacenar archivos pre-compilados de DGT-2 en Supabase Storage
- **Descripción**: Al cerrar una nómina mensual, compilar y guardar físicamente los archivos `.csv` y `.pdf` en almacenamiento S3.
- **Justificación de Descarte**: `[Grounding Memoria: ADR 026]`. Provoca "data drift" y almacenamiento zombi. Si un período es reabierto (`REOPENED`) y recalculado por auditoría, el archivo físico almacenado quedaría desfasado. La generación on-demand en memoria es extremadamente rápida (< 50 ms), garantizando frescura y veracidad matemática al 100% sin costo de almacenamiento.

### Alternativa 3: Forzar integración telemática por API con el Ministerio de Trabajo
- **Descripción**: Conectar CheckIn directamente por Webhook o API REST con los servidores del Ministerio de Trabajo / SIRLA para transmisión desatendida.
- **Justificación de Descarte**: `[Seguro]`. El Ministerio de Trabajo no ofrece APIs públicas para el Formulario DGT-2. Toda transmisión no reglamentada o intento de scraping violaría la Ley 126-02 y pondría en riesgo la seguridad patronal. El medio legalmente reconocido es la carga de archivos CSV por el usuario y el depósito del cartel físico sellado.

---

## 5. Contratos Técnicos de Dominio, API y Archivos

### 5.1 Capa de Dominio (`src/lib/domain/dgt/dgt2-types.ts`)

```typescript
// src/lib/domain/dgt/dgt2-types.ts

export interface Dgt2Record {
  no: number;
  employeeId: string;
  cedula: string;
  cleanCedula: string;
  nombres: string;
  apellidos: string;
  cargo: string;
  salarioMensual: number;
  horas35: number;
  monto35: number;
  horas100: number;
  monto100: number;
  totalMontoExtras: number;
  sucursal: string;
  branchId?: string;
}

export interface Dgt2Summary {
  totalColaboradores: number;
  totalHoras35: number;
  totalMonto35: number;
  totalHoras100: number;
  totalMonto100: number;
  totalMontoExtras: number;
  isPreliminary: boolean; // true si alguna nómina del mes está en DRAFT o IN_REVIEW
  periodosNombres: string[];
}

export interface Dgt2PreviewPayload {
  tipo: 'DGT-2';
  year: number;
  month: number;
  periodLabel: string;
  branchId?: string;
  companyInfo: {
    id: string;
    name: string;
    rnc: string;
    dgtRegistrationNumber: string;
    address?: string;
    phone?: string;
  };
  summary: Dgt2Summary;
  records: Dgt2Record[];
}

export interface GetDgt2PreviewInput {
  year: number;
  month: number;
  branchId?: string;
}

export interface GetDgt2PreviewResult {
  success: boolean;
  data?: Dgt2PreviewPayload;
  error?: string;
}
```

### 5.2 Lógica de Extracción y Fórmulas (`src/lib/domain/dgt/dgt2-engine.ts`)

```typescript
// Regla Legal RD (rd-rules.ts & Reglamento 258-93)
// Divisor mensual legal: 23.83 días * 8 horas = 190.64 horas/mes
export const VHN_MONTHLY_DIVISOR = 190.64;

/**
 * Calcula el Valor de Hora Normal (VHN) a partir del salario mensual ordinario.
 */
export function calculateVhn(salarioMensual: number): number {
  if (!salarioMensual || salarioMensual <= 0) return 0;
  return salarioMensual / VHN_MONTHLY_DIVISOR;
}

/**
 * Normaliza y sanitiza campos alfanuméricos contra CSV Injection.
 */
export function sanitizeDgt2CsvField(value: string | number | null | undefined): string {
  if (value === null || value === undefined) return '';
  let str = String(value);
  if (/^[=+\-@\t\r]/.test(str)) {
    str = `'${str}`;
  }
  if (/[",\n\r]/.test(str)) {
    str = `"${str.replace(/"/g, '""')}"`;
  }
  return str;
}
```

### 5.3 Contrato de Endpoint HTTP: Streaming CSV DGT-2

- **Ruta**: `GET /api/admin/reportes/dgt/dgt-2/csv`
- **Autenticación**: Sesión activa con roles de gestión (`ADMIN`, `HR`, `SUPER_ADMIN`).
- **Query Parameters**:
  - `year`: Entero obligatorio (ej. `2026`).
  - `month`: Entero obligatorio entre 1 y 12 (ej. `10`).
  - `branchId`: Opcional (`'all'` o UUID de sucursal).

#### Respuestas HTTP Tipadas:

##### 200 OK (Descarga de Archivo Delimitado)
- **Headers**:
  - `Content-Type`: `text/csv; charset=utf-8`
  - `Content-Disposition`: `attachment; filename="DGT2_131123456_202610.csv"`
  - `Cache-Control`: `no-store, no-cache, must-revalidate, proxy-revalidate`
- **Estructura CSV**:
```csv
Cedula,Nombres,Apellidos,Cargo,SalarioMensualOrdinario,HorasExtras35,MontoExtras35,HorasExtras100,MontoExtras100,TotalPagarHorasExtras,Sucursal
40223456789,JUAN ALBERTO,PEREZ ROSARIO,SUPERVISOR DE OPERACIONES,35000.00,12.50,2871.91,4.00,1468.74,4340.65,Sede Central
00198765432,MARIA ELENA,RODRIGUEZ DIAZ,ANALISTA CONTABLE,28000.00,8.00,1586.24,0.00,0.00,1586.24,Sucursal Santiago
```

##### 400 Bad Request
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "properties": {
    "error": { "type": "string", "example": "Parámetro 'month' inválido (debe ser entre 1 y 12)" }
  },
  "required": ["error"]
}
```

##### 401 Unauthorized
```json
{
  "error": "No autorizado. Sesión no válida o expirada."
}
```

##### 403 Forbidden
```json
{
  "error": "Acceso denegado. Se requiere rol de gestión (ADMIN o HR)."
}
```

### 5.4 Contrato de Endpoint HTTP: Generación de Cartel Oficial PDF

- **Ruta**: `GET /api/admin/reportes/dgt/dgt-2/pdf`
- **Query Parameters**: `year`, `month`, `branchId` (opcional).
- **Headers**:
  - `Content-Type`: `application/pdf`
  - `Content-Disposition`: `attachment; filename="DGT2_131123456_202610.pdf"`
  - `Cache-Control`: `no-store, max-age=0`
- **Especificaciones Visuales del Documento**:
  - Tamaño: Carta (`Letter`, 8.5 x 11 pulgadas, 612 x 792 pt).
  - Orientación: Horizontal (`Landscape`) para acomodar holgadamente las 10 columnas sin truncamiento tipográfico.
  - Encabezado: Membrete de la empresa, RNC, No. DGT, título legal ministerial y período declarado.
  - Resumen Bento Ejecutivo: Bloque de 4 KPIs consolidados.
  - Tabla Formal: Filas alternadas, importes numéricos tabulares alineados a la derecha y fila de "TOTALES GENERALES" destacada.
  - Pie de Página:
    - Hash SHA-256 de integridad calculado sobre el dataset consolidado.
    - Timestamp de emisión y usuario emisor.
    - **Bloque Izquierdo**: Casilla para "Firma y Sello del Empleador o Representante Legal".
    - **Bloque Derecho**: Casilla oficial para "Sello y Acuse de Recibo — Dirección General de Trabajo (DGT) / SIRLA".

---

## 6. Seguridad, Aislamiento Multi-Tenant y Cumplimiento Legal

1. **Aislamiento Multi-Tenant Inviolable**:
   - Toda consulta en Prisma (`findMany`, `findUnique`) filtra estrictamente por `companyId` proveniente de la sesión autenticada (`requireManager()`). Prohibido recibir `companyId` como parámetro manipulable por el cliente.
2. **Defensa contra CSV / Formula Injection**:
   - Todo campo alfanumérico que comience con `=`, `+`, `-`, `@`, `\t` o `\r` es sanitizado anteponiendo una comilla simple (`'`), neutralizando la ejecución automática de macros en Excel y Calc.
3. **Inmutabilidad y Trazabilidad Probatoria**:
   - Cada exportación genera un registro auditable en la tabla `AuditLog` (`action: "EXPORT_DGT2_CSV" | "EXPORT_DGT2_PDF"`, `entity: "PayrollPeriod"`, `entityId: periodoMes`).
   - El documento PDF incorpora un Hash SHA-256 calculado sobre los registros consolidados, permitiendo a inspectores laborales y auditores validar que el cartel impreso coincide unívocamente con el archivo electrónico generado.
4. **Cumplimiento de la Ley 172-13 sobre Protección de Datos Personales**:
   - No se exponen números de cuentas bancarias ni deducciones personales del trabajador en el cartel de horas extras, restringiéndose estrictamente a las columnas laborales obligatorias según el Código de Trabajo.

---

## 7. Plan de Implementación y Asignación de Responsabilidades

```mermaid
gantt
    title Plan de Implementación ADR 030: Formulario DGT-2 Horas Extras
    dateFormat  YYYY-MM-DD
    section Backend
    Tipos de Dominio y Extractor (dgt2-types, dgt2-engine) :b1, 2026-11-19, 1d
    Motor PDFKit y Casilla Ministerial (dgt2-pdf)          :b2, after b1, 1d
    Server Actions y Endpoints Streaming CSV/PDF           :b3, after b2, 1d
    section Frontend
    Dashboard DGT-2, Bento Grid @container y Tabla Subgrid :f1, after b2, 2d
    Integración de Búsqueda Reactiva y Descargas           :f2, after f1, 1d
    section QA & Review
    Pruebas Unitarias de Fórmulas y Factor 190.64 h/mes    :q1, after b3, 1d
    Verificación de Inyección CSV y Compatibilidad SIRLA   :q2, after f2, 1d
    Code Review y Certificado de Calidad                   :q3, after q2, 1d
```

### Asignación Atómica de Tareas:

- **`backend-dev`**:
  1. Crear `src/lib/domain/dgt/dgt2-types.ts` con todos los contratos de tipos serializables.
  2. Implementar `src/lib/domain/dgt/dgt2-engine.ts` con la función `consolidateDgt2MonthlyRecords()`, divisor 190.64, recargos al 35% y 100%, y formateador CSV sanitizado RFC 4180.
  3. Desarrollar `src/lib/domain/dgt/dgt2-pdf.ts` en PDFKit horizontal con membrete, tabla paginada, hash SHA-256 y casilla formal DGT.
  4. Implementar Server Action `getDgt2PreviewDataAction` en `src/app/admin/reportes/dgt/actions.ts`.
  5. Crear los Route Handlers `src/app/api/admin/reportes/dgt/dgt-2/csv/route.ts` y `src/app/api/admin/reportes/dgt/dgt-2/pdf/route.ts` con cabeceras `no-store` y registro en `AuditLog`.

- **`frontend-dev`**:
  1. Actualizar `src/app/admin/reportes/dgt/sirla-dashboard.tsx` para incorporar el segmented control de planillas (`DGT-3`, `DGT-4`, `DGT-2`).
  2. Construir el componente Bento Grid de 4 tarjetas métricas con Container Queries (`@container`).
  3. Crear la tabla de previsualización con CSS Subgrid, ordenamiento por columnas y buscador en tiempo real (< 100 ms).
  4. Incorporar alertas visuales cuando el mes incluya nóminas en estado `DRAFT` (datos preliminares).
  5. Vincular los botones de descarga de archivo CSV y documento PDF con feedback de estado (`Spinner`, estados `disabled`).

- **`qa-engineer`**:
  1. Diseñar e implementar pruebas unitarias para `dgt2-engine.ts`:
     - Verificación matemática del divisor `190.64` y recargos exactos `1.35` y `2.00`.
     - Prueba de consolidación multi-período (empleado con 2 quincenas en el mismo mes).
     - Validación de neutralización de inyecciones CSV (`=1+1`, `@SUM`, `-5`).
  2. Ejecutar prueba de rendimiento en memoria: extracción y consolidación de 500 colaboradores en < 50 ms.
  3. Validar accesibilidad del selector y tabla bajo WCAG 2.1 AA (contraste, foco y lectura por screen readers).
  4. Emitir el certificado de aseguramiento de calidad en `<vault>/GeboArt.Dev/Proyectos/CheckIn/QA/QA - Formulario-DGT-2-Horas-Extras.md`.

---

## 8. Riesgos, Consecuencias y Mitigaciones

### Consecuencias Positivas
- **Alineación Legal Absoluta**: Cumplimiento automático y riguroso de los Arts. 203, 204 y 205 del Código de Trabajo y resoluciones del Ministerio de Trabajo.
- **Ahorro Operativo**: Reducción drástica del tiempo de preparación del cartel mensual de horas extras de varias horas a un clic instantáneo.
- **Seguridad Probatoria**: La presencia del hash SHA-256 y el membrete patronal en el PDF mitiga disputas en fiscalizaciones laborales in situ.
- **Rendimiento Excepcional**: Arquitectura en memoria sin almacenamiento físico intermedio, con latencias de respuesta < 50 ms.

### Consecuencias Negativas y Mitigaciones
- **Riesgo 1 (Períodos de nómina en estado Borrador)**: Un usuario podría generar el DGT-2 cuando la última quincena del mes no ha sido aprobada contablemente.
  - *Mitigación*: Se incorpora el indicador `isPreliminary: boolean`. La interfaz exhibirá un banner amarillo de advertencia: *"Aviso: El período contiene nóminas en borrador. Los importes y horas tienen carácter preliminar hasta el cierre definitivo"*.
- **Riesgo 2 (Inyección de fórmulas en lectores de CSV)**: Nombres de colaboradores o cargos con caracteres `=` o `@` podrían disparar código malicioso en Excel.
  - *Mitigación*: Sanitización RFC 4180 incondicional en `dgt2-engine.ts`, anteponiendo `'` a cualquier entrada sospechosa.
- **Riesgo 3 (Semanas partidas entre meses calendario)**: Horas suplementarias que caen en días pertenecientes a meses distintos al cierre semanal.
  - *Mitigación*: La consolidación del DGT-2 respeta las fechas de inicio y fin del `PayrollPeriod` legalmente liquidado en el mes calendario correspondiente.

---

Documento preparado por el Arquitecto de Software bajo la Metodología Oficial RESPIRA® y gobernanza TÊTE 360.
Listo para revisión técnica y pase a fase de implementación.
